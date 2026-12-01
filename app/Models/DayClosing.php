<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DayClosing extends Model
{
    protected $fillable = [
        'user_id',
        'branch_id',
        'date',
        'confirmed_by',
        'confirmed_at',
        'sales_total',
        'returns_total',
        'credit_total',
        'cash_net',
        'bank_net',
        'snapshot',
    ];

    protected $casts = [
        'date' => 'date',
        'confirmed_at' => 'datetime',
        'sales_total' => 'decimal:2',
        'returns_total' => 'decimal:2',
        'credit_total' => 'decimal:2',
        'cash_net' => 'decimal:2',
        'bank_net' => 'decimal:2',
        'snapshot' => 'array',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function confirmedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'confirmed_by');
    }

    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }
}
