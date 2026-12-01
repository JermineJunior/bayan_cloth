<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RepCutRecovery extends Model
{
    protected $fillable = [
        'sale_invoice_return_id',
        'branch_id',
        'amount',
        'method',
        'note',
        'confirmed_by',
        'confirmed_at',
    ];

    protected $casts = [
        'amount' => 'decimal:2',
        'confirmed_at' => 'datetime',
    ];

    public function saleInvoiceReturn(): BelongsTo
    {
        return $this->belongsTo(SaleInvoiceReturn::class);
    }

    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }

    public function confirmedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'confirmed_by');
    }
}
