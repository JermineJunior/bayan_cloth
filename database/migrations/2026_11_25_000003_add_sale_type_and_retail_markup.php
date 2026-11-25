<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('branches', function (Blueprint $table) {
            if (!Schema::hasColumn('branches', 'retail_markup')) {
                $table->decimal('retail_markup', 15, 2)->default(0);
            }
        });

        foreach (['sale_invoices', 'sale_invoice_returns'] as $tableName) {
            Schema::table($tableName, function (Blueprint $table) use ($tableName) {
                if (!Schema::hasColumn($tableName, 'sale_type')) {
                    $table->string('sale_type')->default('wholesale');
                }
            });
        }
    }

    public function down(): void
    {
        foreach (['sale_invoices', 'sale_invoice_returns'] as $tableName) {
            Schema::table($tableName, function (Blueprint $table) use ($tableName) {
                if (Schema::hasColumn($tableName, 'sale_type')) {
                    $table->dropColumn('sale_type');
                }
            });
        }

        Schema::table('branches', function (Blueprint $table) {
            if (Schema::hasColumn('branches', 'retail_markup')) {
                $table->dropColumn('retail_markup');
            }
        });
    }
};
