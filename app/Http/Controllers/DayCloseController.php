<?php

namespace App\Http\Controllers;

use App\Models\DayClosing;
use App\Models\Restriction;
use App\Models\RevenueAllocation;
use App\Models\SaleInvoice;
use App\Models\SaleInvoiceReturn;
use App\Models\Tree4;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\QueryException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class DayCloseController extends Controller
{
    public function index(Request $request): View
    {
        abort_unless(auth()->user()->can('إقفال اليوم') || auth()->user()->can('عرض إقفالات اليوم'), 403);

        $date = $this->resolveDate($request);
        $userId = $this->resolveUserId($request);
        $branchId = session('branch_id');

        $data = $this->collectDay($userId, $date, $branchId);
        $closing = DayClosing::where('user_id', $userId)
            ->where('branch_id', $branchId)
            ->whereDate('date', $date)
            ->first();
        $totals = $closing ? $this->totalsFromSnapshot($closing->snapshot) : $data['totals'];
        $canConfirm = ! $closing
            && (int) $userId === (int) Auth::id()
            && auth()->user()->can('إقفال اليوم');
        $users = auth()->user()->can('عرض إقفالات اليوم')
            ? User::orderBy('name')->get(['id', 'name'])
            : collect();

        return view('day-close.index', array_merge($data, compact(
            'date',
            'userId',
            'closing',
            'totals',
            'canConfirm',
            'users'
        )));
    }

    public function confirm(Request $request): RedirectResponse
    {
        abort_unless(auth()->user()->can('إقفال اليوم'), 403);

        $request->validate(['date' => ['required', 'date']]);
        $date = Carbon::parse($request->input('date'))->toDateString();
        abort_if($date > today()->toDateString(), 403, 'لا يمكن إقفال يوم في المستقبل.');
        abort_if($request->filled('user_id') && (int) $request->input('user_id') !== (int) Auth::id(), 403);

        $userId = (int) Auth::id();
        $branchId = session('branch_id');

        if (DayClosing::where('user_id', $userId)->where('branch_id', $branchId)->whereDate('date', $date)->exists()) {
            return back()->withErrors(['error' => 'تم إقفال هذا اليوم بالفعل.']);
        }

        $totals = $this->collectDay($userId, $date, $branchId)['totals'];

        try {
            DayClosing::create([
                'user_id' => $userId,
                'branch_id' => $branchId,
                'date' => $date,
                'confirmed_by' => $userId,
                'confirmed_at' => now(),
                'sales_total' => $totals['sales_total'],
                'returns_total' => $totals['returns_total'],
                'credit_total' => $totals['credit_total'],
                'cash_net' => $totals['cash_net'],
                'bank_net' => $totals['bank_net'],
                'snapshot' => $totals,
            ]);
        } catch (QueryException $exception) {
            if (! str_contains($exception->getMessage(), 'Duplicate')) {
                throw $exception;
            }

            return back()->withErrors(['error' => 'تم إقفال هذا اليوم بالفعل.']);
        }

        return back()->with('success_created', 'تم إقفال اليوم بنجاح.');
    }

    public function unconfirm(DayClosing $dayClosing): RedirectResponse
    {
        abort_unless(auth()->user()->can('إلغاء إقفال اليوم'), 403);
        abort_unless((int) $dayClosing->branch_id === (int) session('branch_id'), 403);

        $dayClosing->delete();

        return back()->with('success_deleted', 'تم إلغاء إقفال اليوم بنجاح.');
    }

    public function list(Request $request): View
    {
        abort_unless(auth()->user()->can('عرض إقفالات اليوم'), 403);

        $userId = $request->filled('user_id') ? (int) $request->input('user_id') : null;
        $dateFrom = $request->filled('date_from') && strtotime($request->input('date_from')) !== false
            ? Carbon::parse($request->input('date_from'))->toDateString()
            : null;
        $dateTo = $request->filled('date_to') && strtotime($request->input('date_to')) !== false
            ? Carbon::parse($request->input('date_to'))->toDateString()
            : null;

        $closings = DayClosing::with(['user', 'confirmedBy'])
            ->where('branch_id', session('branch_id'))
            ->when($userId, fn ($query) => $query->where('user_id', $userId))
            ->when($dateFrom, fn ($query) => $query->whereDate('date', '>=', $dateFrom))
            ->when($dateTo, fn ($query) => $query->whereDate('date', '<=', $dateTo))
            ->orderByDesc('date')
            ->orderByDesc('id')
            ->get();

        $users = User::orderBy('name')->get(['id', 'name']);

        return view('day-close.list', compact('closings', 'users', 'userId', 'dateFrom', 'dateTo'));
    }

    private function resolveDate(Request $request): string
    {
        $date = $request->input('date') ?: today()->toDateString();
        abort_unless(strtotime($date) !== false, 400);

        $date = Carbon::parse($date)->toDateString();
        abort_if($date > today()->toDateString(), 403, 'لا يمكن عرض يوم في المستقبل.');

        return $date;
    }

    private function resolveUserId(Request $request): int
    {
        if ($request->filled('user_id') && auth()->user()->can('عرض إقفالات اليوم')) {
            return (int) User::findOrFail($request->input('user_id'))->id;
        }

        return (int) Auth::id();
    }

    private function collectDay(int $userId, string $date, int $branchId): array
    {
        $invoiceRows = SaleInvoice::where('branch_id', $branchId)
            ->where('user_id', $userId)
            ->whereDate('date', $date)
            ->orderBy('invoice_number')
            ->get();
        $returnRows = SaleInvoiceReturn::where('branch_id', $branchId)
            ->where('user_id', $userId)
            ->whereDate('date', $date)
            ->orderBy('invoice_number')
            ->get();
        $customerIds = $invoiceRows->pluck('customer_id')
            ->concat($returnRows->pluck('customer_id'))
            ->filter()
            ->unique()
            ->all();
        $customerNames = Tree4::whereIn('id', $customerIds)->pluck('tree4_name', 'id');

        $sales = $invoiceRows->map(fn (SaleInvoice $invoice) => [
            'id' => (int) $invoice->id,
            'invoice_number' => $invoice->invoice_number,
            'customer' => $invoice->customer_id ? ($customerNames->get($invoice->customer_id) ?? '-') : '-',
            'total_amount' => round((float) $invoice->total_amount, 2),
            'cash_account_id' => $invoice->cash_name ? (int) $invoice->cash_name : null,
            'bank_account_id' => $invoice->bank_name ? (int) $invoice->bank_name : null,
            'cash_amount' => round((float) ($invoice->cash_amount_total ?? 0), 2),
            'bank_amount' => round((float) ($invoice->bank_amount_total ?? 0), 2),
            'credit' => round(
                (float) $invoice->total_amount
                - (float) ($invoice->cash_amount_total ?? 0)
                - (float) ($invoice->bank_amount_total ?? 0),
                2
            ),
        ])->values();

        $returns = $returnRows->map(fn (SaleInvoiceReturn $return) => [
            'id' => (int) $return->id,
            'invoice_number' => $return->invoice_number,
            'customer' => $return->customer_id ? ($customerNames->get($return->customer_id) ?? '-') : '-',
            'total_amount' => round((float) $return->total_amount, 2),
            'cash_account_id' => $return->cash_name ? (int) $return->cash_name : null,
            'bank_account_id' => $return->bank_name ? (int) $return->bank_name : null,
            'cash_amount' => round((float) ($return->cash_amount_total ?? 0), 2),
            'bank_amount' => round((float) ($return->bank_amount_total ?? 0), 2),
            'credit' => round(
                (float) $return->total_amount
                - (float) ($return->cash_amount_total ?? 0)
                - (float) ($return->bank_amount_total ?? 0),
                2
            ),
        ])->values();

        $salesIds = $sales->pluck('id')->all();

        $debitRows = fn () => Restriction::query()
            ->join('tree4s', 'tree4s.id', '=', 'restrictions.tree4_id')
            ->select('restrictions.*', 'tree4s.tree4_name as account_name', 'tree4s.tree3_code as account_type')
            ->where('restrictions.branch_id', $branchId)
            ->where('restrictions.user_id', $userId)
            ->whereDate('restrictions.date', $date)
            ->where('restrictions.madin', '>', 0)
            ->where('restrictions.dain', 0)
            ->whereIn('tree4s.tree3_code', [1202, 1203]);

        $payRows = $debitRows()
            ->where('restrictions.type', 1)
            ->whereIn('restrictions.node', [
                'فاتورة مبيعات تم الدفع بالكاش عن طريق عميل',
                'فاتورة مبيعات تم الدفع بالبنك عن طريق عميل',
            ])
            ->whereNotNull('restrictions.sale_invoice_id')
            ->when($salesIds !== [], fn ($query) => $query->whereNotIn('restrictions.sale_invoice_id', $salesIds))
            ->get();

        $receiptRows = $debitRows()
            ->where('restrictions.type', 8)
            ->whereNotNull('restrictions.revenue_id')
            ->whereIn('restrictions.revenue_id', RevenueAllocation::query()->select('revenue_id'))
            ->when($salesIds !== [], function ($query) use ($salesIds) {
                $query->whereNotIn(
                    'restrictions.revenue_id',
                    RevenueAllocation::query()->whereIn('sale_invoice_id', $salesIds)->select('revenue_id')
                );
            })
            ->get();

        $payments = $payRows->concat($receiptRows)
            ->map(fn (Restriction $row) => [
                'id' => (int) $row->id,
                'account_id' => (int) $row->tree4_id,
                'account_name' => $row->account_name,
                'kind' => (int) $row->account_type === 1202 ? 'cash' : 'bank',
                'amount' => round((float) $row->madin, 2),
                'description' => $row->node ?? '',
                'sale_invoice_id' => $row->sale_invoice_id ? (int) $row->sale_invoice_id : null,
            ])
            ->sortBy('id')
            ->values();

        $accountIds = $sales->pluck('cash_account_id')
            ->concat($sales->pluck('bank_account_id'))
            ->concat($returns->pluck('cash_account_id'))
            ->concat($returns->pluck('bank_account_id'))
            ->concat($payments->pluck('account_id'))
            ->filter()
            ->unique()
            ->values()
            ->all();
        $accounts = Tree4::whereIn('id', $accountIds)->get()->keyBy('id');

        $accountRows = [];
        foreach ([1202 => 'cash', 1203 => 'bank'] as $tree3Code => $kind) {
            $accountRows[$kind] = $accounts
                ->filter(fn (Tree4 $account) => (int) $account->tree3_code === $tree3Code)
                ->map(function (Tree4 $account) use ($sales, $returns, $payments, $kind) {
                    $accountId = (int) $account->id;
                    $accountField = $kind.'_account_id';
                    $amountField = $kind.'_amount';
                    $saleTotal = round($sales->where($accountField, $accountId)->sum($amountField), 2);
                    $returnTotal = round($returns->where($accountField, $accountId)->sum($amountField), 2);
                    $paymentTotal = round($payments->where('account_id', $accountId)->where('kind', $kind)->sum('amount'), 2);

                    return [
                        'account_id' => $accountId,
                        'name' => $account->tree4_name,
                        'sales' => $saleTotal,
                        'returns' => $returnTotal,
                        'payments' => $paymentTotal,
                        'net' => round($saleTotal - $returnTotal + $paymentTotal, 2),
                    ];
                })
                ->values()
                ->all();
        }

        $totals = [
            'sales_total' => round($sales->sum('total_amount'), 2),
            'returns_total' => round($returns->sum('total_amount'), 2),
            'credit_total' => round($sales->sum('credit'), 2),
            'cash_net' => round(collect($accountRows['cash'])->sum('net'), 2),
            'bank_net' => round(collect($accountRows['bank'])->sum('net'), 2),
            'accounts' => $accountRows,
        ];

        return compact('sales', 'returns', 'payments', 'totals');
    }

    private function totalsFromSnapshot(array $snapshot): array
    {
        return [
            'sales_total' => round((float) ($snapshot['sales_total'] ?? 0), 2),
            'returns_total' => round((float) ($snapshot['returns_total'] ?? 0), 2),
            'credit_total' => round((float) ($snapshot['credit_total'] ?? 0), 2),
            'cash_net' => round((float) ($snapshot['cash_net'] ?? 0), 2),
            'bank_net' => round((float) ($snapshot['bank_net'] ?? 0), 2),
            'accounts' => [
                'cash' => $snapshot['accounts']['cash'] ?? [],
                'bank' => $snapshot['accounts']['bank'] ?? [],
            ],
        ];
    }
}
