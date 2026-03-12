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
        Schema::create('label_work_orders', function (Blueprint $table) {
            $table->id();
            $table->string('number')->unique();
            $table->string('name');
            $table->string('status')->default('open');
            $table->text('notes')->nullable();
            $table->timestamps();
        });

        Schema::table('label_inventory_transactions', function (Blueprint $table) {
            $table->foreignId('work_order_id')->nullable()->after('label_item_id')->constrained('label_work_orders')->nullOnDelete();
            $table->string('reason')->nullable()->after('estimated');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('label_inventory_transactions', function (Blueprint $table) {
            $table->dropConstrainedForeignId('work_order_id');
            $table->dropColumn('reason');
        });

        Schema::dropIfExists('label_work_orders');
    }
};
