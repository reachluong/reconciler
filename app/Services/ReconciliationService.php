<?php

namespace App\Services;

use App\Enums\BankAccountType;
use App\Enums\TransactionStatus;
use App\Models\BankTransaction;
use App\Models\MerchantDirectory;
use App\Models\QuickbooksTransaction;
use Carbon\Carbon;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;

class ReconciliationService
{
    public function importCsv(UploadedFile $file, string $target): int
    {
        $handle = fopen($file->getRealPath(), 'r');
        fgetcsv($handle, 1000, ',');

        $rowCount = 0;

        DB::transaction(function () use ($handle, $target, &$rowCount) {
            while (($data = fgetcsv($handle, 1000, ',')) !== false) {
                if (in_array($target, ['checking', 'credit'], true)) {
                    if (empty(trim($data[0] ?? ''))) {
                        continue;
                    }

                    $bankRows = [];
                    $now = now()->toDateTimeString();

                    // Create $bankRows[] with all the records to be inserted, then insert them in bulk after the loop
                    $bankRows[] = [
                        'account_type' => BankAccountType::from($target),
                        'txn_date'     => Carbon::parse(trim($data[0]))->format('Y-m-d'),
                        'description'  => trim($data[1] ?? ''),
                        'amount'       => $this->parseAmount($data[2] ?? '0'),
                        'status'       => TransactionStatus::Pending,
                        'created_at'   => $now,
                        'updated_at'   => $now,
                    ];
                    
                    // Insert all records
                    foreach (array_chunk($bankRows, 1000) as $chunk) {
                        BankTransaction::insert($chunk);
                    }
                } else {
                    if (count($data) < 6 || empty(trim($data[1] ?? ''))) {
                        continue;
                    }
                    
                    $qbRows = [];
                    $now = now()->toDateTimeString();

                    // Determine the source based on the first column of the CSV
                    $rawSource = strtoupper(trim($data[0]));
                    $source = match ($rawSource) {
                        'B'     => 'Banks',
                        'QB'    => 'Quickbooks',
                        default => $rawSource,
                    };

                    // Create $records[] with all the records to be inserted, then insert them in bulk after the loop
                    $qbRows[] = [
                        'source'      => $source,
                        'txn_date'    => Carbon::parse(trim($data[1]))->format('Y-m-d'),
                        'txn_type'    => trim($data[2] ?? 'Expense'),
                        'description' => trim($data[3] ?? ''),
                        'category'    => trim($data[4] ?? 'Uncategorized'),
                        'amount'      => $this->parseAmount($data[5] ?? '0'),
                        'created_at'  => $now,
                        'updated_at'  => $now,
                    ];

                    // End of the loop, insert all records in bulk
                    foreach (array_chunk($qbRows, 1000) as $chunk) {
                        QuickbooksTransaction::insert($chunk);
                    }
                }

                $rowCount++;
            }
        });

        fclose($handle);
        $this->reconcileBankTransactions();

        return $rowCount;
    }

    public function reconcileBankTransactions(): void
    {
        $bankRows = BankTransaction::orderBy('txn_date')->orderBy('id')->get();

        $qbCounts = QuickbooksTransaction::selectRaw('txn_date, amount, COUNT(*) as total')
            ->groupBy('txn_date', 'amount')
            ->get()
            ->keyBy(fn ($item) => $item->txn_date->format('Y-m-d') . '_' . (float) $item->amount);

        $seenBank = [];

        foreach ($bankRows as $row) {
            $key = $row->txn_date->format('Y-m-d') . '_' . (float) $row->amount;
            $seenBank[$key] = ($seenBank[$key] ?? 0) + 1;

            $qbTotal = $qbCounts[$key]->total ?? 0;

            if ($seenBank[$key] <= $qbTotal) {
                if ($row->status !== TransactionStatus::Excluded) {
                    $row->update(['status' => TransactionStatus::Excluded]);
                }
            } elseif ($row->status === TransactionStatus::Excluded) {
                $row->update(['status' => TransactionStatus::Pending]);
            }
        }
    }

    public function autoCategorize(): int
    {
        $merchants = MerchantDirectory::whereNotNull('suggested_category')
            ->where('suggested_category', '!=', '')
            ->get();

        if ($merchants->isEmpty()) {
            return 0;
        }

        $rows = BankTransaction::actionable()
            ->where(fn ($q) => $q->whereNull('category')->orWhere('category', ''))
            ->get();

        $updated = 0;

        foreach ($rows as $row) {
            foreach ($merchants as $merchant) {
                if (stripos($row->description, $merchant->name) !== false) {
                    $row->update(['category' => $merchant->suggested_category]);
                    $updated++;
                    break;
                }
            }
        }

        return $updated;
    }

    private function parseAmount(string $raw): float
    {
        $raw = trim($raw);
        $isNegative = str_contains($raw, '(') || str_contains($raw, '-');
        $clean = (float) preg_replace('/[^0-9.]/', '', $raw);

        return $isNegative ? -abs($clean) : $clean;
    }
}