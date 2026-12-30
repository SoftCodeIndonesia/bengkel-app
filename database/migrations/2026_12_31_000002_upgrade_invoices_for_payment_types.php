<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        if (DB::getDriverName() === 'mysql') {
            DB::statement("ALTER TABLE invoices MODIFY status VARCHAR(30) NOT NULL DEFAULT 'unpaid'");
        }

        Schema::table('invoices', function (Blueprint $table) {
            $table->string('payment_type', 20)->default('cash');
            $table->date('due_date')->nullable();
            $table->decimal('paid_amount', 15, 2)->default(0);
            $table->index(['tipe', 'status', 'due_date'], 'invoices_tipe_status_due_date_idx');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('invoices', function (Blueprint $table) {
            $table->dropIndex('invoices_tipe_status_due_date_idx');
            $table->dropColumn(['payment_type', 'due_date', 'paid_amount']);
        });
    }
};
