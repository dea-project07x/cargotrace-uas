<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('shipments', function (Blueprint $table) {
            $table->decimal('declared_value_usd', 14, 2)->nullable()->after('volume_cbm');
            $table->decimal('freight_cost_usd', 12, 2)->nullable()->after('declared_value_usd');
        });
    }

    public function down(): void
    {
        Schema::table('shipments', function (Blueprint $table) {
            $table->dropColumn(['declared_value_usd', 'freight_cost_usd']);
        });
    }
};
