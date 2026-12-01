<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('day_closings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users');
            $table->foreignId('branch_id')->constrained('branches');
            $table->date('date');
            $table->foreignId('confirmed_by')->constrained('users');
            $table->timestamp('confirmed_at');
            $table->decimal('sales_total', 15, 2);
            $table->decimal('returns_total', 15, 2);
            $table->decimal('credit_total', 15, 2);
            $table->decimal('cash_net', 15, 2);
            $table->decimal('bank_net', 15, 2);
            $table->json('snapshot');
            $table->timestamps();

            $table->unique(['user_id', 'branch_id', 'date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('day_closings');
    }
};
