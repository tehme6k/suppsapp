<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('label_items', function (Blueprint $table) {
            $table->decimal('cost_per_label', 12, 4)->nullable()->after('low_stock_threshold');
        });

        Schema::table('label_inventory_transactions', function (Blueprint $table) {
            $table->decimal('cost_per_label_snapshot', 12, 4)->nullable()->after('estimated');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('label_inventory_transactions', function (Blueprint $table) {
            $table->dropColumn('cost_per_label_snapshot');
        });

        Schema::table('label_items', function (Blueprint $table) {
            $table->dropColumn('cost_per_label');
        });
    }
};
