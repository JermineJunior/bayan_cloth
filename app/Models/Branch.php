<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Branch extends Model
{
    protected $fillable = ['name', 'code', 'enable_delivery_cost', 'enable_rep_cut', 'retail_markup'];

    protected $casts = [
        'enable_delivery_cost' => 'boolean',
        'enable_rep_cut' => 'boolean',
        'retail_markup' => 'decimal:2',
    ];

    public function users()
    {
        return $this->belongsToMany(User::class,'branch_user', 'branch_id', 'user_id');
    }

    public function stocks()
    {
        return $this->belongsToMany(Stock::class, 'branch_stock');
    }
}
