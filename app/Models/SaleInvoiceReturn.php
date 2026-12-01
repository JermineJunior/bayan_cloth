<?php

namespace App\Models;

use App\Models\Concerns\VisibleToOwner;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

class SaleInvoiceReturn extends Model
{
    use VisibleToOwner;

    protected $fillable = ['customer_id', 'representative_id', 'user_id', 'date', 'stock_id', 'invoice_number', 'total_amount', 'sub_total_amount', 'tax_amount', 'tax_status', 'discount_amount', 'status', 'bank_name', 'cash_name', 'cash_amount_total', 'bank_amount_total', 'transaction_no', 'process_no', 'deferend_amount', 'branch_id', 'invoice_status', 'note', 'delivery_cost', 'rep_cut_amount', 'sale_invoice_id', 'sale_type'];

    public function details(): HasMany
    {
        return $this->hasMany(SaleReturnDetail::class, 'sale_invoice_return_id');
    }

    public function operations(): HasMany
    {
        return $this->hasMany(Operation::class);
    }

    public function restrictions(): HasMany
    {
        return $this->hasMany(Restriction::class);
    }

    public function saleInvoice(): BelongsTo
    {
        return $this->belongsTo(SaleInvoice::class, 'sale_invoice_id');
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Tree4::class, 'customer_id');
    }

    public function tree4(): BelongsTo
    {
        return $this->belongsTo(Tree4::class, 'customer_id');
    }

    public function representative(): BelongsTo
    {
        return $this->belongsTo(Tree4::class, 'representatvie_id');
    }

    public function repCutRecovery(): HasOne
    {
        return $this->hasOne(RepCutRecovery::class);
    }

    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }

    public function getDisplayNumberAttribute()
    {
        return ($this->branch?->code ? $this->branch->code . '-' : '') . $this->invoice_number;
    }
}
