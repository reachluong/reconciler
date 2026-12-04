<?php

namespace App\Services;

use Illuminate\Http\UploadedFile;
use App\Models\MerchantDirectory;
use App\Models\QbData;
use App\Models\BankData;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;

class ReconciliationService
{
    /**
     * Create a new class instance.
     */
    public function __construct()
    {
        //
    }

    /**
     * Import CSV data into the database.
     */
    public function importCsv(UploadedFile $file, string $target): int
    {
        // Implement CSV import logic here
        $handle = fopen($file->getRealPath(), 'r');
        fgetcsv($handle, 1000, ','); // Skip the header row

        $rowCount = 0;

        DB::transaction(function () use ($handle, $target, &$rowCount) {
            while (($data = fgetcsv($handle, 1000, ',')) !== false) {
                if (in_array($target, ['checking', 'credit'])) {
                    if (empty(trim($data[0] ?? ''))) {
                        continue; // Skip empty rows
                    }   

                    $amount = $this->parseAmount($data[2] ?? '0');
                    
                    BankData::create([
                        'account_type' => $target,
                        'txn_date' => Carbon::parse(trim($data[0]))->format('Y-m-d'),
                        'description' => $data[1] ?? null,
                        'amount' => $amount,
                        'status' => 'pending',
                    ]);
                } else {
                    if (count($data) < 6 || empty(trim($data[1] ?? ''))) {
                        continue; // Skip rows with insufficient data or empty first column
                    }

                    $rawSource = strtoUpper(trim($data[0]));
                    $source = match ($rawSource) {
                        'QB' => 'QuickBooks',
                        'B' => 'Banks',
                        default => $rawSource,
                    };

                    QbData::create([
                        'source'        => $source,
                        'txn_date'      => Carbon::parse(trim($data[1]))->format('Y-m-d'),
                        'txn_type'      => trim($data[2] ?? 'Expense'),
                        'description'   => trim($data[3] ?? ''),
                        'category'      => trim($data[4] ?? 'uncategorized'),
                        'amount'        => $this->parseAmount($data[5] ?? '0'),
                    ]);
                }
                $rowCount++;
            }
        });
        fclose($handle);

        // Run reconciliation after import
        $this->reconcilePNCTransactions();

        return $rowCount;
    }

    private function parseAmount(string $raw): float
    {
        $raw = trim($raw);
        $isNegative = str_contains($raw, '(') || str_contains($raw, '-');
        $clean = (float) preg_replace('/[^0-9.]/', '', $raw);

        return $isNegative ? -abs($clean) : $clean;
    }

    /**
     * Auto-reconcile PNC transactions.
     * - 100% match on txn_date and amount with QuickBooks data: mark as 'excluded'.
     * - If no match, mark as 'pending' except approved transactions which remain unchanged.
     */
    public function reconcilePNCTransactions(): void
    {
        $bankRows = BankData::orderBy('txn_date')->orderBy('id')->get();

        $qbCounts = QbData::selectRaw('txn_date, amount, COUNT(*) as total')
            ->groupBy('txn_date', 'amount')
            ->get()
            ->keyBy(fn($item) => $item->txn_date->format('Y-m-d') . '_' . (float) $item->amount);

        $seenBank = [];
        
        foreach ($bankRows as $row) {
            $key = $row->txn_date->format('Y-m-d') . '_' . (float) $row->amount;
            $seenBank[$key] = ($seenBank[$key] ?? 0) + 1;

            $qbTotal = $qbCounts[$key]->total ?? 0;

            if ($seenBank[$key] <= $qbTotal) {
                if ($row->status !== 'excluded') {
                    $row->update(['status' => 'excluded']);
                }
            } else {
                if ($row->status !== 'excluded') {
                    $row->update(['status' => 'pending']);
                }
            }
        }
    }

    /**
     * Auto-categorize PNC transactions based on merchant directory suggestions.
     *
     * @return integer
     */
    public function autoCategorizePNC(): int
    {
        $merchants = MerchantDirectory::whereNotNull('suggested_category')
            ->where('suggested_category', '!=', '')
            ->get();

        if ($merchants->isEmpty()) {
            return 0; // No merchants to process
        }

        $rows = BankData::whereIn('status', ['pending', 'approved'])
            ->where(fn ($q) => $q->whereNull('category')->orWhere('category', ''))
            ->get();
        
        $updated = 0;

        foreach ($rows as $row) {
            foreach ($merchants as $merchant) {
                if (stripos($row->description, $merchant->merchant_name) !== false) {
                    $row->update(['category' => $merchant->suggested_category]);
                    $updated++;
                    break; // Stop checking other merchants once a match is found
                }
            }
        }

        return $updated;
    }
}
