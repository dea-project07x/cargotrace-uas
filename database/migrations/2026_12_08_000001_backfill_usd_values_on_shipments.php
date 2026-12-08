<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::table('shipments')
            ->whereNull('declared_value_usd')
            ->orderBy('id')
            ->each(function (object $shipment): void {
                $kg = (float) $shipment->weight_kg;

                DB::table('shipments')
                    ->where('id', $shipment->id)
                    ->update([
                        'declared_value_usd' => round($kg * 4.5, 2),
                        'freight_cost_usd' => $shipment->freight_cost_usd ?? round(650 + ($kg * 0.18), 2),
                    ]);
            });
    }

    public function down(): void
    {
        // Data backfill migration: no destructive rollback.
    }
};
