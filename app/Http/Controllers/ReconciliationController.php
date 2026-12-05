<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Services\ReconciliationService;
use App\Models\BankData;
use App\Models\QbData;
use App\Models\Category;
use Illuminate\Support\Facades\DB;

class ReconciliationController extends Controller
{
    public function __construct(private ReconciliationService $service) {}

    public function index(Request $request)
    {
        $from = $request->query('from_date');
        $to = $request->query('to_date');

        $categories = Category::orderBy('category_name')->pluck('category_name');
        
        // Subquery to find ±1 day difference matches for QuickBooks data
        $diffCondition =DB::getDriverName() === 'sqlite' 
            ? 'ABS(julianday(q.txn_date) - julianday(bank_data.txn_date)) = 1' 
            : 'ABS(DATEDIFF(q.txn_date, bank_data.txn_date)) = 1';
        $pncRows = BankData::whereIn('status', ['pending', 'approved'])
            ->select('bank_data.*')
            ->selectSub(function ($query) use ($diffCondition) {
                $query->from('qb_data as q')
                    ->selectRaw('q.txn_date')
                    ->whereColumn('q.amount', 'bank_data.amount')
                    ->whereRaw($diffCondition)
                    ->limit(1);
            }, 'near_match_date')
            ->when($from, fn($query) => $query->whereDate('txn_date', '>=', $from))
            ->when($to, fn($query) => $query->whereDate('txn_date', '<=', $to))
            ->orderByDesc('txn_date')
            ->orderBy('id')
            ->get();
        
        $stats = [
            'qb_count' => QbData::count(),
            'excluded_count' => BankData::where('status', 'excluded')->count(),
            'pending_count' => BankData::where('status', 'pending')->count(),
            'approved_count' => BankData::where('status', 'approved')->count(),
        ];

        return view('reconciliation.index', compact('pncRows', 'stats', 'categories', 'from', 'to'));
    }

    public function import(Request $request)
    {
        $request->validate([
            'csv_file' => ['required', 'file', 'mimes:csv,txt'],
            'upload_target' => ['required', 'in:qb,checking,credit'],
        ]);

        $count = $this->service->importCsv(
            $request->file('csv_file'), 
            $request->input('upload_target')
        );

        return redirect()->route('dashboard')->with('success', 'Bank data imported successfully and auto-reconciled.');
    }

    public function updatePnc(Request $request, BankData $bankData)
    {
        $validated = $request->validate([
            'txn_date'    => ['sometimes', 'date'],
            'description' => ['sometimes', 'nullable', 'string'],
            'category'    => ['sometimes', 'nullable', 'string', 'max:100'],
            'status'      => ['sometimes', 'in:pending,approved,excluded'],
        ]);

        $bankData->update($validated);

        // Nếu sửa ngày thì tự động đối soát lại xem có khớp 100% với QB không
        if (array_key_exists('txn_date', $validated)) {
            $this->service->reconcilePncTransactions();
            $bankData->refresh();
        }

        return response()->json([
            'status' => 'success',
            'record' => $bankData,
        ]);
    }

    public function autoCategorize()
    {
        $updated = $this->service->autoCategorizePnc();

        return response()->json(['updated' => $updated]);
    }

    public function approveAllClean()
    {
        $diffCondition = DB::getDriverName() === 'sqlite'
            ? 'ABS(julianday(q.txn_date) - julianday(bank_data.txn_date)) = 1'
            : 'ABS(DATEDIFF(q.txn_date, bank_data.txn_date)) = 1';

        $count = BankData::where('status', 'pending')
            ->whereNotNull('category')
            ->where('category', '!=', '')
            ->whereNotExists(function ($q) use ($diffCondition) {
                $q->from('qb_data as q')
                    ->whereColumn('q.amount', 'bank_data.amount')
                    ->whereRaw($diffCondition);
            })
            ->update(['status' => 'approved']);

        return response()->json(['approved' => $count]);
    }

    public function exportQuickBooks(Request $request)
    {
        $rows = BankData::where('status', 'approved')
            ->when($request->from_date, fn ($q, $d) => $q->whereDate('txn_date', '>=', $d))
            ->when($request->to_date, fn ($q, $d) => $q->whereDate('txn_date', '<=', $d))
            ->orderBy('txn_date')
            ->get(['txn_date', 'description', 'category', 'amount']);

        $filename = 'QB_Import_' . now()->format('Ymd_His') . '.csv';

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

        if (in_array($target, ['qb', 'all'])) {
            QbData::truncate();
        }
        if (in_array($target, ['bank', 'all'])) {
            BankData::truncate();
        }

        return redirect()->route('dashboard')->with('success', 'Đã dọn sạch dữ liệu đối soát.');
    }
}