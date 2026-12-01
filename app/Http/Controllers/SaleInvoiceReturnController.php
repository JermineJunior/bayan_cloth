<?php

namespace App\Http\Controllers;

use App\Models\Stock;
use App\Models\Tree4;
use App\Models\Product;
use Illuminate\View\View;
use App\Models\Restriction;
use App\Models\StockDetail;
use Illuminate\Http\Request;
use App\Models\SaleInvoice;
use App\Models\SaleInvoiceReturn;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;
use Illuminate\Http\RedirectResponse;
use App\Http\Requests\SaleInvoice\UpdateSaleInvoiceRequest;
use App\Http\Requests\SaleInvoiceReturn\StoreSaleInvoiceReturnRequest;

class SaleInvoiceReturnController extends Controller
{
    public function index()
    {
        $sale_invoice_returns = SaleInvoiceReturn::visible()
            ->where('branch_id', session('branch_id'))
            ->withExists(['repCutRecovery as rep_cut_recovered'])
            ->orderByDesc('invoice_number')
            ->get();
        return view('sale_return.index', compact('sale_invoice_returns'));
    }
    public function create(Request $request): View
    {
        $invoice_number = SaleInvoiceReturn::where('branch_id', session('branch_id'))->max('invoice_number') + 1;
        $customers = Tree4::whereTree3_code(1205)->orWhere('tree3_code','2301')->get();
        $representatives = Tree4::where('tree3_code', '1206')->get();
        $stocks = Stock::get();
        $safes = Tree4::where('tree3_code', '1202')->get();
        $banks = Tree4::where('tree3_code', '1203')->get();
        $products = Product::with('stocks', 'units')->take(7)->inRandomOrder()->get();
        $saleType = $request->input('type') === 'retail' ? 'retail' : 'wholesale';
        return view('sale_return.create', compact('customers', 'representatives', 'invoice_number', 'stocks', 'safes', 'banks', 'products', 'saleType'));
    }

    public function store(StoreSaleInvoiceReturnRequest $request): RedirectResponse
    {
        if (dayIsClosed(Auth::id(), today())) {
            return back()->withInput()->withErrors(['error' => 'تم إقفال اليوم، يجب إلغاء الإقفال أولاً']);
        }

        $saleType = $request->input('sale_type') === 'retail' ? 'retail' : 'wholesale';
        $allowedOriginal = [];

        if ($request->filled('sale_invoice_id')) {
            $sourceInvoice = SaleInvoice::with('details')
                ->where('branch_id', session('branch_id'))
                ->find($request->input('sale_invoice_id'));

            if ($sourceInvoice) {
                $allowedOriginal = $sourceInvoice->details->mapWithKeys(
                    fn ($item) => [$item->product_id . '_' . $item->unit_id => (float) $item->price]
                )->all();
            }
        }

        $violation = priceViolation(
            $request->input('product_id', []),
            $request->input('unit_id', []),
            $request->input('price', []),
            'sale',
            $saleType,
            $allowedOriginal
        );

        if ($violation) {
            return back()->withInput()->withErrors(['error' => 'ليس لديك صلاحية تعديل سعر المنتج: ' . $violation]);
        }

        try {
            DB::beginTransaction();
            $invoice_number = SaleInvoiceReturn::where('branch_id', session('branch_id'))->lockForUpdate()->max('invoice_number') + 1;
            $invoice_status = $request->deferend_amount != '' ? 0 : 1;
            $transaction_no = (float) str_replace(',', '', $request->bank_amount_total ?? '') > 0 ? $request->transaction_no : null;
            $representativeId = auth()->user()->invoiceRepresentative($request->representative_id);

            $sale_invoice_return = SaleInvoiceReturn::create(
                attributes: [
                    'customer_id' => $request->get('customer_id'),
                    'representative_id' => $representativeId,
                    'invoice_number' => $invoice_number,
                    'date' => $request->get('date'),
                    'stock_id' => $request->get('stock_id'),
                    'sub_total_amount' => $request->get('sub_total'),
                    'discount_amount' => $request->get('discount'),
                    'tax_amount' => $request->get('tax'),
                    'tax_status' => $request->get('tax_status') ? 1 : 0,
                    'total_amount' => $request->get('total'),
                    'delivery_cost' => branchSetting('enable_delivery_cost') ? ($request->get('delivery_cost') ?: 0) : 0,
                    'rep_cut_amount' => 0,
                    'status' => 1,
                    'cash_name' => $request->get('cash_name'),
                    'bank_name' => $request->get('bank_name'),
                    'cash_amount_total' => $request->get('cash_amount_total'),
                    'bank_amount_total' => $request->get('bank_amount_total'),
                    'transaction_no' => $transaction_no,
                    'process_no' => $request->get('process_no'),
                    'deferend_amount' => $request->get('deferend_amount'),
                    'invoice_status' => $invoice_status,
                    'note' => $request->note,
                    'branch_id' => session('branch_id'),
                    'user_id' => Auth::id(),
                    'sale_invoice_id' => $request->sale_invoice_id,
                    'sale_type' => $saleType,
                ],
            );

            $repCut = 0;
            foreach ($request->product_id as $index => $product_id) {
                $sale_invoice_return->details()->create(
                    attributes: [
                        'product_id' => $product_id,
                        'qty' => $request->qty[$index],
                        'bounce' => $request->bounce[$index] ?? 0,
                        // EXPIRY-HIDDEN
                        // 'expire_date' => $request->expire_date[$index],
                        'price' => $request->price[$index],
                        'unit_id' => $request->unit_id[$index],
                        'row_sub_total' => $request->row_sub_total[$index],
                    ],
                );

                $product = Product::whereId($product_id)->first();
                $product_unit = $product->units()->where('unit_id', $request->unit_id[$index])->first();
                $unitRepCut = $saleType === 'retail'
                    ? ($product_unit->pivot->retail_rep_cut ?? 0)
                    : ($product_unit->pivot->rep_cut ?? 0);
                $repCut += (float) $request->qty[$index] * (float) $unitRepCut;
                $qty = ($request->qty[$index] + $request->bounce[$index]) * $product_unit->pivot->conversion_factor;

                $productStock = $product->stocks()->where('stock_id', $request->stock_id)->first();

                StockDetail::create([
                    'product_id' => $product_id,
                    'unit_id' => $request->unit_id[$index],
                    'stock_id' => $request->stock_id,
                    'wared' => $qty,
                    'user_id' => Auth::id(),
                    'type' => 3,
                    'branch_id' => session('branch_id'),
                    'sale_invoice_return_id' => $sale_invoice_return->id,
                ]);

                if ($productStock) {
                    $newQuantity = $productStock->pivot->quantity + $qty;
                    $product->stocks()->syncWithoutDetaching([
                        $request->stock_id => ['quantity' => $newQuantity],
                    ]);
                }
            }

            $last_constant_number = Restriction::where('branch_id', session('branch_id'))->max('constant_number');

            $constant_number = $last_constant_number ? $last_constant_number + 1 : 1;

            if (empty($request->supplier_id)) {
                if (!empty($request->cash_amount_total)) {
                    $cash = Tree4::find($request->cash_name);

                    $this->restriction(4, 520100001, $request->cash_amount_total, 0, $constant_number, $sale_invoice_return, 'فاتورة مشتريات تم الدفع عن طريق الكاش', $sale_invoice_return->date);

                    $this->restriction($cash->id, $cash->tree4_code, 0, $request->cash_amount_total, $constant_number, $sale_invoice_return, 'فاتورة مشتريات تم الدفع عن طريق الكاش', $sale_invoice_return->date);
                }

                if (!empty($request->bank_amount_total)) {
                    $bank = Tree4::find($request->bank_name);

                    $this->restriction(4, 520100001, $request->bank_amount_total, 0, $constant_number, $sale_invoice_return, 'فاتورة مشتريات تم الدفع عن طريق البنك', $sale_invoice_return->date, $transaction_no);

                    $this->restriction($bank->id, $bank->tree4_code, 0, $request->bank_amount_total, $constant_number, $sale_invoice_return, 'فاتورة مشتريات تم الدفع عن طريق البنك', $sale_invoice_return->date, $transaction_no);
                }
            } else {
                $supplier = Tree4::find($request->supplier_id);

                $this->restriction(4, 520100001, $request->total, 0, $constant_number, $sale_invoice_return, 'فاتورة مشتريات', $sale_invoice_return->date);

                $this->restriction($supplier->id, $supplier->tree4_code, 0, $request->total, $constant_number, $sale_invoice_return, 'فاتورة مشتريات', $sale_invoice_return->date);

                if (!empty($request->cash_amount_total)) {
                    $cash = Tree4::find($request->cash_name);

                    $this->restriction($cash->id, $cash->tree4_code, 0, $request->cash_amount_total, $constant_number, $sale_invoice_return, 'سداد كاش للمورد', $sale_invoice_return->date);

                    $this->restriction($supplier->id, $supplier->tree4_code, $request->cash_amount_total, 0, $constant_number, $sale_invoice_return, 'سداد كاش للمورد', $sale_invoice_return->date);
                }

                if (!empty($request->bank_amount_total)) {
                    $bank = Tree4::find($request->bank_name);

                    $this->restriction($bank->id, $bank->tree4_code, 0, $request->bank_amount_total, $constant_number, $sale_invoice_return, 'سداد بنك للمورد', $sale_invoice_return->date, $transaction_no);

                    $this->restriction($supplier->id, $supplier->tree4_code, $request->bank_amount_total, 0, $constant_number, $sale_invoice_return, 'سداد بنك للمورد', $sale_invoice_return->date, $transaction_no);
                }
            }

            if ($representativeId && branchSetting('enable_rep_cut')) { $sale_invoice_return->update(['rep_cut_amount' => round($repCut, 2)]); }
            DB::commit();

            return redirect()->route('sale_invoice_return.show', $sale_invoice_return->id);
        } catch (\Exception $exception) {
            DB::rollback();
            $message = (int) $exception->getCode() === 23000 || str_contains($exception->getMessage(), 'Duplicate entry')
                ? 'تعذر حفظ الفاتورة بسبب تزامن العمليات، حاول مرة اخرى.'
                : $exception->getMessage();
            return redirect()
                ->route('sale_invoice_return.create', ['type' => $saleType])
                ->withErrors(['error' => $message])
                ->withInput();
        }
    }

    public function show(SaleInvoiceReturn $sale_invoice_return)
    {
        $sale_invoice_return = $sale_invoice_return->load('details', 'saleInvoice');
        return view('sale_return.print', compact('sale_invoice_return'));
    }

    public function edit(SaleInvoiceReturn $sale_invoice_return): View|RedirectResponse
    {
        if (dayIsClosed($sale_invoice_return->user_id, $sale_invoice_return->date)) {
            return back()->withErrors(['error' => 'تم إقفال اليوم لهذه الفاتورة، يجب إلغاء الإقفال أولاً']);
        }

        if ($this->repCutRecovered($sale_invoice_return)) {
            return back()->withErrors(['error' => 'تم تأكيد استرداد عمولة هذا المردود، يجب إلغاء التأكيد أولاً']);
        }

        $sale_invoice_return->loadMissing('saleInvoice');
        $customers = Tree4::whereTree3_code(1205)->orWhere('tree3_code','2301')->get();
        $stocks = Stock::get();
        $representatives = Tree4::where('tree3_code', '1206')->get();
        $safes = Tree4::where('tree3_code', '1202')->get();
        $banks = Tree4::where('tree3_code', '1203')->get();
        $products = Product::with('stocks', 'units')->take(7)->inRandomOrder()->get();
        $productIds = $sale_invoice_return->details()->pluck('product_id')->toArray();
        return view('sale_return.edit', compact('sale_invoice_return', 'customers', 'stocks', 'representatives', 'safes', 'banks', 'products', 'productIds'));
    }

    public function update(UpdateSaleInvoiceRequest $request, SaleInvoiceReturn $sale_invoice_return): RedirectResponse
    {
        if (dayIsClosed($sale_invoice_return->user_id, $sale_invoice_return->date)) {
            return back()->withInput()->withErrors(['error' => 'تم إقفال اليوم لهذه الفاتورة، يجب إلغاء الإقفال أولاً']);
        }

        if ($this->repCutRecovered($sale_invoice_return)) {
            return back()->withInput()->withErrors(['error' => 'تم تأكيد استرداد عمولة هذا المردود، يجب إلغاء التأكيد أولاً']);
        }

        $originalSaleType = $sale_invoice_return->sale_type ?: 'wholesale';
        $allowedOriginal = $sale_invoice_return->details->mapWithKeys(
            fn ($item) => [$item->product_id . '_' . $item->unit_id => (float) $item->price]
        )->all();
        $violation = priceViolation(
            $request->input('product_id', []),
            $request->input('unit_id', []),
            $request->input('price', []),
            'sale',
            $originalSaleType,
            $allowedOriginal
        );

        if ($violation) {
            return back()->withInput()->withErrors(['error' => 'ليس لديك صلاحية تعديل سعر المنتج: ' . $violation]);
        }

        try {
            DB::beginTransaction();
            $invoice_status = $request->deferend_amount != '' ? 0 : 1;
            $transaction_no = (float) str_replace(',', '', $request->bank_amount_total ?? '') > 0 ? $request->transaction_no : null;

            $oldDetails = $sale_invoice_return->details;

            foreach ($oldDetails as $item) {
                $product = Product::with(['stocks', 'units'])->find($item->product_id);
                if (!$product) {
                    continue;
                }

                $unit = $product->units()->where('unit_id', $item->unit_id)->first();
                $stock = $product->stocks()->where('stock_id', $sale_invoice_return->stock_id)->first();

                if (!$unit || !$stock) {
                    continue;
                }

                $qtyBack = ($item->qty + ($item->bounce ?? 0)) * $unit->pivot->conversion_factor;

                $product->stocks()->updateExistingPivot($sale_invoice_return->stock_id, ['quantity' => $stock->pivot->quantity - $qtyBack]);
            }

            StockDetail::where('sale_invoice_return_id', $sale_invoice_return->id)->where('branch_id', session('branch_id'))->delete();

            $originalDeliveryCost = $sale_invoice_return->delivery_cost;
            $originalRepresentativeId = $sale_invoice_return->representative_id;
            $originalUserId = $sale_invoice_return->user_id;
            $originalSaleInvoiceId = $sale_invoice_return->sale_invoice_id;
            $invoice_number = $sale_invoice_return->invoice_number;
            $sale_invoice_return->delete();

            $representativeId = auth()->user()->invoiceRepresentative($request->representative_id, true, $originalRepresentativeId);

            $sale_invoice_return = SaleInvoiceReturn::create(
                attributes: [
                    'customer_id' => $request->get('customer_id'),
                    'representative_id' => $representativeId,
                    'invoice_number' => $invoice_number,
                    'date' => $request->get('date'),
                    'stock_id' => $request->get('stock_id'),
                    'sub_total_amount' => $request->get('sub_total'),
                    'discount_amount' => $request->get('discount'),
                    'tax_amount' => $request->get('tax'),
                    'tax_status' => $request->get('tax_status') ? 1 : 0,
                    'total_amount' => $request->get('total'),
                    'delivery_cost' => branchSetting('enable_delivery_cost') ? ($request->get('delivery_cost') ?: 0) : $originalDeliveryCost,
                    'rep_cut_amount' => 0,
                    'payment_status' => $request->get('payment_status'),
                    'status' => 1,
                    'cash_name' => $request->get('cash_name'),
                    'bank_name' => $request->get('bank_name'),
                    'cash_amount_total' => $request->get('cash_amount_total'),
                    'bank_amount_total' => $request->get('bank_amount_total'),
                    'transaction_no' => $transaction_no,
                    'process_no' => $request->get('process_no'),
                    'deferend_amount' => $request->get('deferend_amount'),
                    'invoice_status' => $invoice_status,
                    'note' => $request->note,
                    'user_id' => $originalUserId,
                    'branch_id' => session('branch_id'),
                    'sale_invoice_id' => $originalSaleInvoiceId,
                    'sale_type' => $originalSaleType,
                ],
            );

            $repCut = 0;
            foreach ($request->product_id as $index => $product_id) {
                $sale_invoice_return->details()->create(
                    attributes: [
                        'product_id' => $product_id,
                        'qty' => $request->qty[$index],
                        'bounce' => $request->bounce[$index] ?? 0,
                        // EXPIRY-HIDDEN
                        // 'expire_date' => $request->expire_date[$index],
                        'price' => $request->price[$index],
                        'unit_id' => $request->unit_id[$index],
                        'row_sub_total' => $request->row_sub_total[$index],
                    ],
                );

                $product = Product::whereId($product_id)->first();
                $unit = $product->units()->where('unit_id', $request->unit_id[$index])->first();
                $unitRepCut = $originalSaleType === 'retail'
                    ? ($unit->pivot->retail_rep_cut ?? 0)
                    : ($unit->pivot->rep_cut ?? 0);
                $repCut += (float) $request->qty[$index] * (float) $unitRepCut;
                $stock = $product->stocks()->where('stock_id', $request->stock_id)->first();

                $qty = ($request->qty[$index] + $request->bounce[$index]) * $unit->pivot->conversion_factor;

                $product->stocks()->updateExistingPivot($request->stock_id, ['quantity' => $stock->pivot->quantity + $qty]);

                StockDetail::create([
                    'product_id' => $product_id,
                    'unit_id' => $request->unit_id[$index],
                    'stock_id' => $request->stock_id,
                    'wared' => $qty,
                    'user_id' => Auth::id(),
                    'type' => 3,
                    'branch_id' => session('branch_id'),
                    'sale_invoice_return_id' => $sale_invoice_return->id,
                ]);
            }

            $last_constant_number = Restriction::where('branch_id', session('branch_id'))->max('constant_number');

            $constant_number = $last_constant_number ? $last_constant_number + 1 : 1;

            if (empty($request->supplier_id)) {
                if (!empty($request->cash_amount_total)) {
                    $cash = Tree4::find($request->cash_name);

                    $this->restriction(4, 520100001, $request->cash_amount_total, 0, $constant_number, $sale_invoice_return, 'فاتورة مشتريات تم الدفع عن طريق الكاش', $sale_invoice_return->date);

                    $this->restriction($cash->id, $cash->tree4_code, 0, $request->cash_amount_total, $constant_number, $sale_invoice_return, 'فاتورة مشتريات تم الدفع عن طريق الكاش', $sale_invoice_return->date);
                }

                if (!empty($request->bank_amount_total)) {
                    $bank = Tree4::find($request->bank_name);

                    $this->restriction(4, 520100001, $request->bank_amount_total, 0, $constant_number, $sale_invoice_return, 'فاتورة مشتريات تم الدفع عن طريق البنك', $sale_invoice_return->date, $transaction_no);

                    $this->restriction($bank->id, $bank->tree4_code, 0, $request->bank_amount_total, $constant_number, $sale_invoice_return, 'فاتورة مشتريات تم الدفع عن طريق البنك', $sale_invoice_return->date, $transaction_no);
                }
            } else {
                $supplier = Tree4::find($request->supplier_id);

                $this->restriction(4, 520100001, $request->total, 0, $constant_number, $sale_invoice_return, 'فاتورة مشتريات', $sale_invoice_return->date);

                $this->restriction($supplier->id, $supplier->tree4_code, 0, $request->total, $constant_number, $sale_invoice_return, 'فاتورة مشتريات', $sale_invoice_return->date);

                if (!empty($request->cash_amount_total)) {
                    $cash = Tree4::find($request->cash_name);

                    $this->restriction($cash->id, $cash->tree4_code, 0, $request->cash_amount_total, $constant_number, $sale_invoice_return, 'سداد كاش للمورد', $sale_invoice_return->date);

                    $this->restriction($supplier->id, $supplier->tree4_code, $request->cash_amount_total, 0, $constant_number, $sale_invoice_return, 'سداد كاش للمورد', $sale_invoice_return->date);
                }

                if (!empty($request->bank_amount_total)) {
                    $bank = Tree4::find($request->bank_name);

                    $this->restriction($bank->id, $bank->tree4_code, 0, $request->bank_amount_total, $constant_number, $sale_invoice_return, 'سداد بنك للمورد', $sale_invoice_return->date, $transaction_no);

                    $this->restriction($supplier->id, $supplier->tree4_code, $request->bank_amount_total, 0, $constant_number, $sale_invoice_return, 'سداد بنك للمورد', $sale_invoice_return->date, $transaction_no);
                }
            }

            if ($representativeId && branchSetting('enable_rep_cut')) { $sale_invoice_return->update(['rep_cut_amount' => round($repCut, 2)]); }
            DB::commit();

            return redirect()->route('sale_invoice_return.index')->with('success_created', 'Product created successfully.');
        } catch (\Exception $exception) {
            DB::rollback();
            $message = (int) $exception->getCode() === 23000 || str_contains($exception->getMessage(), 'Duplicate entry')
                ? 'تعذر حفظ الفاتورة بسبب تزامن العمليات، حاول مرة اخرى.'
                : $exception->getMessage();
            return back()
                ->withErrors(['error' => $message])
                ->withInput();
        }
    }

    public function destroy(SaleInvoiceReturn $sale_invoice_return): RedirectResponse
    {
        if (dayIsClosed($sale_invoice_return->user_id, $sale_invoice_return->date)) {
            return back()->withErrors(['error' => 'تم إقفال اليوم لهذه الفاتورة، يجب إلغاء الإقفال أولاً']);
        }

        if ($this->repCutRecovered($sale_invoice_return)) {
            return back()->withErrors(['error' => 'تم تأكيد استرداد عمولة هذا المردود، يجب إلغاء التأكيد أولاً']);
        }

        foreach ($sale_invoice_return->details as $item) {
            $product = Product::with('stocks', 'units')->find($item->product_id);
            $product_unit = $product->units()->where('unit_id', $item->unit_id)->first();
            $producStock = $product->stocks()->where('stock_id', $sale_invoice_return->stock_id)->first();
            $qty = ($item->qty + $item->bounce) * $product_unit->pivot->conversion_factor;
            $newQuantity = $producStock->pivot->quantity - $qty;
            $product->stocks()->syncWithoutDetaching([
                $sale_invoice_return->stock_id => ['quantity' => $newQuantity],
            ]);
        }

        $sale_invoice_return->delete();
        return back()->with('success_deleted', 'تم الحذف بنجاح ');
    }

    private function repCutRecovered(SaleInvoiceReturn $sale_invoice_return): bool
    {
        return $sale_invoice_return->repCutRecovery()->exists();
    }

    private function restriction($tree_id, $tree4_code, $madin, $dain, $constant_number, $sale_invoice_return, $node, $date, $transactionNo = null): Restriction
    {
        return Restriction::create(
            attributes: [
                'tree4_id' => $tree_id,
                'tree4_code' => $tree4_code,
                'madin' => $madin,
                'dain' => $dain,
                'date' => $date,
                'node' => $node,
                'constant_number' => $constant_number,
                'transaction_no' => $transactionNo,
                'type' => 3,
                'sale_invoice_return_id' => $sale_invoice_return->id,
                'branch_id' => session('branch_id'),
                'user_id' => Auth::id(),
            ],
        );
    }
}
