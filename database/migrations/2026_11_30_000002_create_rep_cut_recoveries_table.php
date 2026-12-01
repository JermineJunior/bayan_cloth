<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('rep_cut_recoveries', function (Blueprint $table) {
            $table->id();
            $table->foreignId('sale_invoice_return_id')->constrained('sale_invoice_returns')->cascadeOnDelete();
            $table->foreignId('branch_id')->constrained('branches');
            $table->decimal('amount', 15, 2);
            $table->string('method');
            $table->text('note')->nullable();
            $table->foreignId('confirmed_by')->constrained('users');
            $table->timestamp('confirmed_at');
            $table->timestamps();

            $table->unique('sale_invoice_return_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('rep_cut_recoveries');
    }
};
