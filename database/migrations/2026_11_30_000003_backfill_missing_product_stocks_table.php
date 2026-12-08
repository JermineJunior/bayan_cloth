<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $stockIds = DB::table('stocks')->pluck('id');
        if ($stockIds->isEmpty()) {
            return;
        }

        $now = now();

        DB::table('products')->orderBy('id')->chunkById(200, function ($products) use ($stockIds, $now) {
            $productIds = $products->pluck('id')->all();

            $firstUnits = DB::table('product_units')
                ->whereIn('product_id', $productIds)
                ->orderBy('id')
                ->get()
                ->groupBy('product_id')
                ->map(fn ($rows) => $rows->first()->unit_id);

            $existing = DB::table('product_stocks')
                ->whereIn('product_id', $productIds)
                ->get(['product_id', 'stock_id'])
                ->groupBy('product_id')
                ->map(fn ($rows) => $rows->pluck('stock_id')->flip());

            $rows = [];
            foreach ($products as $product) {
                $unitId = $firstUnits->get($product->id);
                if (! $unitId) {
                    continue;
                }

                foreach ($stockIds as $stockId) {
                    if (isset($existing[$product->id][$stockId])) {
                        continue;
                    }

                    $rows[] = [
                        'product_id' => $product->id,
                        'stock_id' => $stockId,
                        'quantity' => 0,
                        'unit_stock' => $unitId,
                        'created_at' => $now,
                        'updated_at' => $now,
                    ];
                }
            }

            if ($rows !== []) {
                DB::table('product_stocks')->insert($rows);
            }
        });
    }

    public function down(): void
    {
    }
};
