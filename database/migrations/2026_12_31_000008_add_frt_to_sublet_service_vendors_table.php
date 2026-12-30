<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasColumn('sublet_service_vendors', 'frt')) {
            Schema::table('sublet_service_vendors', function (Blueprint $table) {
                $table->decimal('frt', 10, 2)->default(1)->after('vendor_cost');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('sublet_service_vendors', 'frt')) {
            Schema::table('sublet_service_vendors', function (Blueprint $table) {
                $table->dropColumn('frt');
            });
        }
    }
};
