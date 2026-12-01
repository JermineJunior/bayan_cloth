<?php

namespace App\Http\Controllers;

use App\Models\RepCutRecovery;
use App\Models\SaleInvoiceReturn;
use App\Models\Tree4;
use Carbon\Carbon;
use Illuminate\Database\QueryException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class RepCutRecoveryController extends Controller
{
    public function index(Request $request): View
    {
        abort_unless(auth()->user()->can('تأكيد استرداد عمولة المندوب'), 403);

        $representativeId = $request->filled('representative_id') ? (int) $request->input('representative_id') : null;
        $dateFrom = $this->resolveDate($request, 'date_from');
        $dateTo = $this->resolveDate($request, 'date_to');
        $status = $request->input('status', 'pending');
        $status = in_array($status, ['pending', 'recovered', 'all'], true) ? $status : 'pending';
        $repCutEnabled = branchSetting('enable_rep_cut');

        $representatives = Tree4::where('tree3_code', '1206')->orderBy('tree4_name')->get();

        $returns = collect();
        if ($repCutEnabled) {
            $returns = SaleInvoiceReturn::query()
                ->where('branch_id', session('branch_id'))
                ->whereNotNull('representative_id')
                ->where('rep_cut_amount', '>', 0)
                ->when($representativeId, fn ($query) => $query->where('representative_id', $representativeId))
                ->when($dateFrom, fn ($query) => $query->whereDate('date', '>=', $dateFrom))
                ->when($dateTo, fn ($query) => $query->whereDate('date', '<=', $dateTo))
                ->when($status === 'recovered', fn ($query) => $query->whereHas('repCutRecovery'))
                ->when($status === 'pending', fn ($query) => $query->whereDoesntHave('repCutRecovery'))
                ->with(['customer', 'repCutRecovery.confirmedBy'])
                ->withExists(['repCutRecovery as recovered'])
                ->orderBy('date')
                ->orderBy('invoice_number')
                ->get();
        }

        $representativeIds = $returns->pluck('representative_id')->filter()->unique()->all();
        $representativeNames = Tree4::whereIn('id', $representativeIds)->pluck('tree4_name', 'id');

        $recoveredTotal = round($returns->filter(fn ($return) => $return->recovered)
            ->sum(fn ($return) => (float) ($return->repCutRecovery?->amount ?? 0)), 2);
        $totals = [
            'total' => round((float) $returns->sum('rep_cut_amount'), 2),
            'recovered' => $recoveredTotal,
            'pending' => round((float) $returns->sum('rep_cut_amount') - $recoveredTotal, 2),
        ];

        return view('rep-cut-recovery.index', compact(
            'returns',
            'representatives',
            'representativeId',
            'representativeNames',
            'dateFrom',
            'dateTo',
            'status',
            'repCutEnabled',
            'totals'
        ));
    }

    public function confirm(SaleInvoiceReturn $sale_invoice_return, Request $request): RedirectResponse
    {
        abort_unless(auth()->user()->can('تأكيد استرداد عمولة المندوب'), 403);
        abort_unless(branchSetting('enable_rep_cut'), 403);
        abort_unless((int) $sale_invoice_return->branch_id === (int) session('branch_id'), 403);
        abort_unless($sale_invoice_return->representative_id && (float) $sale_invoice_return->rep_cut_amount > 0, 403);

        $data = $request->validate([
            'method' => ['required', Rule::in(['cash', 'deduct'])],
            'note' => ['nullable', 'string'],
        ]);

        if (RepCutRecovery::where('sale_invoice_return_id', $sale_invoice_return->id)->exists()) {
            return back()->withErrors(['error' => 'تم تأكيد استرداد عمولة هذا المردود بالفعل.']);
        }

        try {
            RepCutRecovery::create([
                'sale_invoice_return_id' => $sale_invoice_return->id,
                'branch_id' => $sale_invoice_return->branch_id,
                'amount' => $sale_invoice_return->rep_cut_amount,
                'method' => $data['method'],
                'note' => $data['note'] ?? null,
                'confirmed_by' => Auth::id(),
                'confirmed_at' => now(),
            ]);
        } catch (QueryException $exception) {
            if (! str_contains($exception->getMessage(), 'Duplicate')) {
                throw $exception;
            }

            return back()->withErrors(['error' => 'تم تأكيد استرداد عمولة هذا المردود بالفعل.']);
        }

        return back()->with('success_created', 'تم تأكيد استرداد العمولة بنجاح.');
    }

    public function unconfirm(RepCutRecovery $repCutRecovery): RedirectResponse
    {
        abort_unless(auth()->user()->can('إلغاء تأكيد استرداد العمولة'), 403);
        abort_unless((int) $repCutRecovery->branch_id === (int) session('branch_id'), 403);

        $repCutRecovery->delete();

        return back()->with('success_deleted', 'تم إلغاء تأكيد استرداد العمولة بنجاح.');
    }

    private function resolveDate(Request $request, string $key): ?string
    {
        if (! $request->filled($key) || strtotime($request->input($key)) === false) {
            return null;
        }

        return Carbon::parse($request->input($key))->toDateString();
    }
}
