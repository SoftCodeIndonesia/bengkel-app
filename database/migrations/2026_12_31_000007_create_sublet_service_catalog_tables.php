<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $driver = DB::getDriverName();
        if (in_array($driver, ['mysql', 'mariadb'], true)) {
            DB::statement("ALTER TABLE products MODIFY COLUMN tipe VARCHAR(30) NOT NULL DEFAULT 'barang'");
        }

        if (!Schema::hasTable('sublet_service_vendors')) {
            Schema::create('sublet_service_vendors', function (Blueprint $table) {
                $table->id();
                $table->foreignId('product_id')->constrained('products')->cascadeOnDelete();
                $table->foreignId('supplier_id')->constrained('suppliers')->cascadeOnDelete();
                $table->decimal('vendor_cost', 15, 2)->default(0);
                $table->decimal('selling_price', 15, 2)->default(0);
                $table->string('notes')->nullable();
                $table->timestamps();

                $table->unique(['product_id', 'supplier_id'], 'sublet_service_vendors_product_supplier_unique');
            });
        }

        if (!Schema::hasColumn('job_order_sublets', 'product_id')) {
            Schema::table('job_order_sublets', function (Blueprint $table) {
                $table->foreignId('product_id')->nullable()->after('supplier_id')->constrained('products')->nullOnDelete();
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('job_order_sublets', 'product_id')) {
            $driver = DB::getDriverName();
            Schema::table('job_order_sublets', function (Blueprint $table) use ($driver) {
                if ($driver === 'sqlite') {
                    $table->dropColumn('product_id');
                } else {
                    $table->dropConstrainedForeignId('product_id');
                }
            });
        }

        Schema::dropIfExists('sublet_service_vendors');
    }
};
