<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('product_units', function (Blueprint $table) {
            if (Schema::hasColumn('product_units', 'retail_price')) {
                $table->dropColumn('retail_price');
            }
        });
    }

    public function down(): void
    {
        Schema::table('product_units', function (Blueprint $table) {
            if (!Schema::hasColumn('product_units', 'retail_price')) {
                $table->decimal('retail_price', 15, 2)->nullable();
            }
        });
    }
};
