<?php

namespace App\Http\Controllers;

use App\Enums\TransactionStatus;
use App\Http\Requests\ImportCsvRequest;
use App\Http\Requests\UpdateBankTransactionRequest;
use App\Models\BankTransaction;
use App\Models\Category;
use App\Models\QuickbooksTransaction;
use App\Services\ReconciliationService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ReconciliationController extends Controller
{
    public function __construct(private ReconciliationService $service) {}

    public function index(Request $request)
    {
        $from = $request->query('from_date');
        $to   = $request->query('to_date');

        $categories = Category::orderBy('name')->pluck('name');

        $diffCondition = in_array(DB::getDriverName(), ['sqlite', 'd1'])
            ? 'ABS(julianday(q.txn_date) - julianday(bank_transactions.txn_date)) = 1'
            : 'ABS(DATEDIFF(q.txn_date, bank_transactions.txn_date)) = 1';

        $pncRows = BankTransaction::actionable()
            ->select('bank_transactions.*')
            ->selectSub(function ($q) use ($diffCondition) {
                $q->from('quickbooks_transactions as q')
                    ->select('q.txn_date')
                    ->whereColumn('q.amount', 'bank_transactions.amount')
                    ->whereRaw($diffCondition)
                    ->limit(1);
            }, 'near_match_date')
            ->when($from, fn ($q) => $q->whereDate('txn_date', '>=', $from))
            ->when($to, fn ($q) => $q->whereDate('txn_date', '<=', $to))
            ->orderByDesc('txn_date')
            ->orderBy('id')
            ->get();

        $stats = [
            'qb_count'       => QuickbooksTransaction::count(),
            'excluded_count' => BankTransaction::where('status', TransactionStatus::Excluded)->count(),
            'pending_count'  => BankTransaction::where('status', TransactionStatus::Pending)->count(),
            'approved_count' => BankTransaction::where('status', TransactionStatus::Approved)->count(),
        ];

        return view('reconciliation.index', compact('pncRows', 'categories', 'stats', 'from', 'to'));
    }

    public function import(ImportCsvRequest $request)
    {
        $count = $this->service->importCsv(
            $request->file('csv_file'),
            $request->validated('upload_target')
        );

        return redirect()->route('dashboard')
            ->with('success', "Đã import {$count} dòng và tự động đối soát trùng lặp.");
    }

    public function updatePnc(UpdateBankTransactionRequest $request, BankTransaction $bankTransaction)
    {
        $validated = $request->validated();
        $bankTransaction->update($validated);

        if (array_key_exists('txn_date', $validated)) {
            $this->service->reconcileBankTransactions();
            $bankTransaction->refresh();
        }

        return response()->json([
            'status' => 'success',
            'record' => $bankTransaction,
        ]);
    }

    public function autoCategorize()
    {
        return response()->json([
            'updated' => $this->service->autoCategorize(),
        ]);
    }

    public function approveAllClean()
    {
        $diffCondition = in_array(DB::getDriverName(), ['sqlite', 'd1'])
            ? 'ABS(julianday(q.txn_date) - julianday(bank_transactions.txn_date)) = 1'
            : 'ABS(DATEDIFF(q.txn_date, bank_transactions.txn_date)) = 1';

        $count = BankTransaction::where('status', TransactionStatus::Pending)
            ->whereNotNull('category')
            ->where('category', '!=', '')
            ->whereNotExists(function ($q) use ($diffCondition) {
                $q->from('quickbooks_transactions as q')
                    ->whereColumn('q.amount', 'bank_transactions.amount')
                    ->whereRaw($diffCondition);
            })
            ->update(['status' => TransactionStatus::Approved]);

        return response()->json(['approved' => $count]);
    }

    public function exportQuickBooks(Request $request)
    {
        $onlyUnapproved = $request->boolean('only_unapproved');

        $rows = BankTransaction::query()
            ->where('status', $onlyUnapproved ? TransactionStatus::Pending : TransactionStatus::Approved)
            ->when($request->from_date, fn ($q, $d) => $q->whereDate('txn_date', '>=', $d))
            ->when($request->to_date, fn ($q, $d) => $q->whereDate('txn_date', '<=', $d))
            ->orderBy('txn_date')
            ->get(['txn_date', 'description', 'category', 'amount']);

        $prefix   = $onlyUnapproved ? 'QB_Import_Unapproved_' : 'QB_Import_';
        $filename = $prefix . now()->format('Ymd_His') . '.csv';

        return response()->streamDownload(function () use ($rows) {
            $handle = fopen('php://output', 'w');
            fputcsv($handle, ['Date', 'Description', 'Category', 'Amount']);

            foreach ($rows as $row) {
                fputcsv($handle, [
                    $row->txn_date->format('m/d/Y'),
                    $row->description,
                    $row->category ?: 'Uncategorized',
                    $row->amount,
                ]);
            }

            fclose($handle);
        }, $filename, ['Content-Type' => 'text/csv']);
    }

    public function clearWorkspace(Request $request)
    {
        $target = $request->validate(['target' => ['required', 'in:qb,bank,all']])['target'];

        if (in_array($target, ['qb', 'all'], true)) {
            QuickbooksTransaction::truncate();
        }
        if (in_array($target, ['bank', 'all'], true)) {
            BankTransaction::truncate();
        }

        return redirect()->route('dashboard')->with('success', 'Đã dọn sạch dữ liệu đối soát.');
    }
}