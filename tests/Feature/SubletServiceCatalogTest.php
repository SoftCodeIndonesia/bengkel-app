<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\CustomerVehicle;
use App\Models\JobOrder;
use App\Models\Product;
use App\Models\SubletServiceVendor;
use App\Models\Supplier;
use App\Models\User;
use App\Models\Vehicle;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Schema;
use Spatie\Permission\Middleware\PermissionMiddleware;
use Tests\TestCase;

class SubletServiceCatalogTest extends TestCase
{
    private User $user;
    private CustomerVehicle $customerVehicle;
    private Supplier $partSupplier;
    private Supplier $vendorA;
    private Supplier $vendorB;

    protected function setUp(): void
    {
        parent::setUp();

        Config::set('database.default', 'sqlite');
        Config::set('database.connections.sqlite.database', ':memory:');
        Config::set('database.connections.sqlite.foreign_key_constraints', false);
        DB::purge('sqlite');
        DB::reconnect('sqlite');

        $this->createBaseSchema();
        $this->runFinanceV2Migrations();

        $this->withoutMiddleware(PermissionMiddleware::class);
        Gate::before(fn () => true);

        $this->user = User::create([
            'name' => 'Admin Sublet',
            'email' => 'sublet@example.com',
            'password' => bcrypt('password'),
        ]);
        $this->actingAs($this->user);

        $customer = Customer::create([
            'name' => 'Andi Wijaya',
            'email' => 'andi@example.com',
            'phone' => '081200001111',
            'address' => 'Jl. Merdeka No. 5',
        ]);

        $vehicle = Vehicle::create([
            'merk' => 'Nissan',
            'tipe' => 'Livina',
            'no_pol' => 'B9999ZZZ',
        ]);

        CustomerVehicle::create([
            'customer_id' => $customer->id,
            'vehicle_id' => $vehicle->id,
        ]);
        $this->customerVehicle = CustomerVehicle::where('customer_id', $customer->id)
            ->where('vehicle_id', $vehicle->id)
            ->firstOrFail();

        $this->partSupplier = Supplier::create([
            'name' => 'Toko Part Sejahtera',
            'phone' => '0211000001',
            'address' => 'Jakarta Barat',
            'type' => 'sparepart',
        ]);

        $this->vendorA = Supplier::create([
            'name' => 'Bengkel Bubut Alpha',
            'phone' => '0211000002',
            'address' => 'Tangerang',
            'type' => 'sublet',
        ]);

        $this->vendorB = Supplier::create([
            'name' => 'Bengkel Bubut Beta',
            'phone' => '0211000003',
            'address' => 'Depok',
            'type' => 'both',
        ]);
    }

    private function createBaseSchema(): void
    {
        Schema::create('users', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('email')->unique();
            $table->timestamp('email_verified_at')->nullable();
            $table->string('password');
            $table->boolean('menu_access_configured')->default(false);
            $table->rememberToken();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('roles', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('guard_name');
            $table->timestamps();
        });

        Schema::create('permissions', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('guard_name');
            $table->timestamps();
        });

        Schema::create('model_has_roles', function (Blueprint $table) {
            $table->unsignedBigInteger('role_id');
            $table->string('model_type');
            $table->unsignedBigInteger('model_id');
        });

        Schema::create('model_has_permissions', function (Blueprint $table) {
            $table->unsignedBigInteger('permission_id');
            $table->string('model_type');
            $table->unsignedBigInteger('model_id');
        });

        Schema::create('role_has_permissions', function (Blueprint $table) {
            $table->unsignedBigInteger('permission_id');
            $table->unsignedBigInteger('role_id');
        });

        Schema::create('customers', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('email')->nullable();
            $table->string('phone')->nullable();
            $table->text('address')->nullable();
            $table->timestamps();
        });

        Schema::create('vehicles', function (Blueprint $table) {
            $table->id();
            $table->string('merk');
            $table->string('tipe');
            $table->string('no_pol');
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('customer_vehicle', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('customer_id');
            $table->unsignedBigInteger('vehicle_id');
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('suppliers', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('phone');
            $table->string('email')->nullable();
            $table->text('address');
            $table->timestamps();
        });

        Schema::create('products', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('part_number')->nullable();
            $table->text('description')->nullable();
            $table->double('margin')->default(0);
            $table->double('buying_price')->default(0);
            $table->string('tipe')->default('barang');
            $table->double('unit_price')->default(0);
            $table->double('stok')->default(0);
            $table->unsignedBigInteger('supplier_id')->nullable();
            $table->string('barcode')->nullable();
            $table->string('slug')->nullable()->unique();
            $table->string('grade')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('service_packages', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->text('description')->nullable();
            $table->double('total_price')->default(0);
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('job_orders', function (Blueprint $table) {
            $table->id();
            $table->string('unique_id')->unique();
            $table->unsignedBigInteger('customer_vehicle_id');
            $table->double('km')->default(0);
            $table->timestamp('service_at');
            $table->string('status')->default('draft');
            $table->double('subtotal')->default(0);
            $table->string('diskon_unit')->nullable();
            $table->double('diskon_value')->nullable();
            $table->double('total')->default(0);
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('order_items', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('order_id');
            $table->unsignedBigInteger('product_id');
            $table->double('buying_price')->default(0);
            $table->double('quantity')->default(1);
            $table->double('unit_price')->default(0);
            $table->double('total_price')->default(0);
            $table->double('diskon_value')->default(0);
            $table->double('price_after_diskon')->default(0);
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('breakdowns', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('order_id');
            $table->string('name');
            $table->timestamps();
        });

        Schema::create('invoices', function (Blueprint $table) {
            $table->id();
            $table->string('unique_id')->unique();
            $table->string('tipe')->default('services');
            $table->unsignedBigInteger('reference_id');
            $table->unsignedBigInteger('customer_id');
            $table->string('customer_name');
            $table->text('customer_address')->nullable();
            $table->string('status')->default('unpaid');
            $table->double('subtotal')->default(0);
            $table->string('diskon_unit')->nullable();
            $table->double('diskon_value')->nullable();
            $table->double('total')->default(0);
            $table->timestamp('date');
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('purchases', function (Blueprint $table) {
            $table->id();
            $table->string('invoice_number')->nullable();
            $table->unsignedBigInteger('supplier_id')->nullable();
            $table->date('purchase_date');
            $table->double('total')->default(0);
            $table->text('notes')->nullable();
            $table->string('status')->default('draft');
            $table->string('source_documents')->nullable();
            $table->string('original_filename')->nullable();
            $table->date('payment_date')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('expense_categories', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('type')->default('operational');
            $table->text('description')->nullable();
            $table->timestamps();
        });
    }

    private function runFinanceV2Migrations(): void
    {
        $files = [
            '2026_12_31_000001_add_type_to_suppliers_table.php',
            '2026_12_31_000002_upgrade_invoices_for_payment_types.php',
            '2026_12_31_000003_expand_purchases_status_column.php',
            '2026_12_31_000004_create_job_order_sublets_table.php',
            '2026_12_31_000005_create_bills_and_bill_items_tables.php',
            '2026_12_31_000006_create_payment_terms_and_cash_transactions_tables.php',
            '2026_12_31_000007_create_sublet_service_catalog_tables.php',
            '2026_12_31_000008_add_frt_to_sublet_service_vendors_table.php',
        ];

        foreach ($files as $file) {
            $migration = require database_path("migrations/{$file}");
            $migration->up();
        }
    }

    public function test_regular_and_multi_vendor_sublet_service_crud_with_frt(): void
    {
        // 1. Create regular service (jasa)
        $this->post(route('services.store'), [
            'tipe' => 'jasa',
            'name' => 'Tune Up Mesin',
            'stok' => 1.5,
            'unit_price' => 150000,
        ])->assertRedirect(route('services.index'));

        $regularService = Product::where('name', 'Tune Up Mesin')->firstOrFail();
        $this->assertEquals('jasa', $regularService->tipe);
        $this->assertFalse($regularService->isSublet());

        // 2. Reject duplicate vendor in sublet service
        $this->post(route('services.store'), [
            'tipe' => 'sublet',
            'name' => 'Bubut Cakram',
            'vendors' => [
                ['supplier_id' => $this->vendorA->id, 'vendor_cost' => 100000, 'frt' => 1.5, 'selling_price' => 150000],
                ['supplier_id' => $this->vendorA->id, 'vendor_cost' => 110000, 'frt' => 2, 'selling_price' => 200000],
            ],
        ])->assertSessionHasErrors('vendors.0.supplier_id');

        // 3. Reject sparepart-only supplier
        $this->post(route('services.store'), [
            'tipe' => 'sublet',
            'name' => 'Bubut Cakram',
            'vendors' => [
                ['supplier_id' => $this->partSupplier->id, 'vendor_cost' => 100000, 'frt' => 1.5, 'selling_price' => 150000],
            ],
        ])->assertSessionHasErrors('vendors.0.supplier_id');

        // 4. Create multi-vendor sublet service using manual selling_price (NOT overwritten by FRT * 100k)
        $this->post(route('services.store'), [
            'tipe' => 'sublet',
            'name' => 'Bubut Cakram',
            'description' => 'Bubut piringan rem depan/belakang',
            'vendors' => [
                ['supplier_id' => $this->vendorA->id, 'vendor_cost' => 120000, 'frt' => 1, 'selling_price' => 180000, 'notes' => '1 hari'],
                ['supplier_id' => $this->vendorB->id, 'vendor_cost' => 150000, 'frt' => 2.5, 'selling_price' => 275000, 'notes' => 'Express'],
            ],
        ])->assertRedirect(route('services.index'));

        $subletService = Product::with('subletVendors')->where('name', 'Bubut Cakram')->firstOrFail();
        $this->assertTrue($subletService->isSublet());
        $this->assertEquals(120000.0, (float) $subletService->buying_price);
        $this->assertEquals(180000.0, (float) $subletService->unit_price);
        $this->assertCount(2, $subletService->subletVendors);

        $alpha = $subletService->subletVendors->where('supplier_id', $this->vendorA->id)->first();
        $beta = $subletService->subletVendors->where('supplier_id', $this->vendorB->id)->first();
        $this->assertEquals(1.0, (float) $alpha->frt);
        $this->assertEquals(180000.0, (float) $alpha->selling_price);
        $this->assertEquals(60000.0, $alpha->profit);
        $this->assertEquals(2.5, (float) $beta->frt);
        $this->assertEquals(275000.0, (float) $beta->selling_price);
        $this->assertEquals(125000.0, $beta->profit);

        // 5. Index AJAX returns 1 row per vendor with Vendor column & individual price/FRT
        $subletOnly = $this->getJson(route('services.index', [
            'category' => 'sublet',
            'draw' => 1,
            'start' => 0,
            'length' => 10,
        ]), ['X-Requested-With' => 'XMLHttpRequest']);

        $subletOnly->assertOk();
        $rows = $subletOnly->json('data');
        $this->assertCount(2, $rows);
        $byVendor = collect($rows)->keyBy('vendor_name');
        $this->assertTrue($byVendor->has('Bengkel Bubut Alpha'));
        $this->assertTrue($byVendor->has('Bengkel Bubut Beta'));
        $this->assertEquals('1', $byVendor['Bengkel Bubut Alpha']['formatted_frt']);
        $this->assertStringContainsString('180.000', $byVendor['Bengkel Bubut Alpha']['formatted_price']);
        $this->assertEquals('2.5', $byVendor['Bengkel Bubut Beta']['formatted_frt']);
        $this->assertStringContainsString('275.000', $byVendor['Bengkel Bubut Beta']['formatted_price']);

        // 6. Update syncs vendors (update Alpha manual selling_price, drop Beta)
        $this->put(route('services.update', $subletService->id), [
            'tipe' => 'sublet',
            'name' => 'Bubut Cakram Pro',
            'vendors' => [
                ['supplier_id' => $this->vendorA->id, 'vendor_cost' => 130000, 'frt' => 2.0, 'selling_price' => 225000, 'notes' => 'Update'],
            ],
        ])->assertRedirect(route('services.index'));

        $subletService->refresh()->load('subletVendors');
        $this->assertEquals('Bubut Cakram Pro', $subletService->name);
        $this->assertCount(1, $subletService->subletVendors);
        $this->assertEquals(2.0, (float) $subletService->subletVendors->first()->frt);
        $this->assertEquals(225000.0, (float) $subletService->subletVendors->first()->selling_price);
        $this->assertEquals(95000.0, $subletService->subletVendors->first()->profit);

        // 7. Create/edit views render cleanly with FRT column
        $this->get(route('services.create'))->assertOk()->assertSee('Jasa Sublet (Multi-Vendor)');
        $this->get(route('services.edit', $subletService->id))->assertOk()->assertSee('Bubut Cakram Pro');
    }

    public function test_api_sublet_catalog_includes_frt_and_sparepart_modal_excludes_sublet(): void
    {
        Product::create([
            'name' => 'Oli Transmisi',
            'tipe' => 'barang',
            'unit_price' => 85000,
            'buying_price' => 60000,
            'stok' => 10,
        ]);

        Product::create([
            'name' => 'Spooring Reguler',
            'tipe' => 'jasa',
            'unit_price' => 100000,
            'stok' => 1,
        ]);

        $sublet = Product::create([
            'name' => 'Bubut Tromol',
            'tipe' => 'sublet',
            'buying_price' => 80000,
            'unit_price' => 150000,
            'stok' => 0,
        ]);

        SubletServiceVendor::create([
            'product_id' => $sublet->id,
            'supplier_id' => $this->vendorA->id,
            'vendor_cost' => 80000,
            'frt' => 1.5,
            'selling_price' => 150000,
        ]);
        SubletServiceVendor::create([
            'product_id' => $sublet->id,
            'supplier_id' => $this->vendorB->id,
            'vendor_cost' => 95000,
            'frt' => 2.0,
            'selling_price' => 200000,
        ]);

        // Product search for jasa excludes sublet
        $jasaSearch = $this->getJson(route('api.product.search', ['tipe' => 'jasa', 'q' => '']))->assertOk();
        $jasaTexts = collect($jasaSearch->json())->pluck('text')->all();
        $this->assertContains('Spooring Reguler', $jasaTexts);
        $this->assertNotContains('Bubut Tromol', $jasaTexts);

        // Sparepart modal DataTables endpoint excludes sublet
        $barangList = $this->getJson(route('api.product.list', [
            'tipe' => 'barang',
            'draw' => 1,
            'start' => 0,
            'length' => 20,
        ]), ['X-Requested-With' => 'XMLHttpRequest'])->assertOk();
        $barangNames = collect($barangList->json('data'))->pluck('name')->all();
        $this->assertContains('Oli Transmisi', $barangNames);
        $this->assertNotContains('Bubut Tromol', $barangNames);

        // Sublet catalog returns 1 row per vendor including frt
        $catalog = $this->getJson(route('api.sublet-catalog'))->assertOk()->json();
        $this->assertCount(2, $catalog);
        $this->assertEquals(1.5, $catalog[0]['frt']);
        $this->assertEquals(70000.0, $catalog[0]['profit']);
        $this->assertEquals(2.0, $catalog[1]['frt']);
        $this->assertEquals(105000.0, $catalog[1]['profit']);

        // Search by vendor name
        $filtered = $this->getJson(route('api.sublet-catalog', ['q' => 'Beta']))->assertOk()->json();
        $this->assertCount(1, $filtered);
        $this->assertEquals('Bengkel Bubut Beta', $filtered[0]['supplier_name']);
        $this->assertEquals(200000.0, $filtered[0]['selling_price']);
    }

    public function test_wo_modal_selects_regular_and_sublet_frt_with_discount_only_edit_and_hidden_print_cost(): void
    {
        $regularJasa = Product::create([
            'name' => 'Ganti Kampas Rem',
            'tipe' => 'jasa',
            'unit_price' => 100000,
            'stok' => 1,
        ]);

        $sublet = Product::create([
            'name' => 'Cat Bumper',
            'tipe' => 'sublet',
            'buying_price' => 120000,
            'unit_price' => 300000,
            'stok' => 0,
        ]);

        SubletServiceVendor::create([
            'product_id' => $sublet->id,
            'supplier_id' => $this->vendorA->id,
            'vendor_cost' => 120000,
            'frt' => 2.0,
            'selling_price' => 360000,
        ]);
        SubletServiceVendor::create([
            'product_id' => $sublet->id,
            'supplier_id' => $this->vendorB->id,
            'vendor_cost' => 150000,
            'frt' => 3.0,
            'selling_price' => 300000,
        ]);

        // WO create page has Jasa & Sublet tabs INSIDE modal, no inline vendor price editing inputs
        $createHtml = $this->get(route('job-orders.create'))->assertOk()->getContent();
        $this->assertStringContainsString('id="modal-tab-btn-jasa"', $createHtml);
        $this->assertStringContainsString('id="modal-tab-btn-sublet"', $createHtml);
        $this->assertStringContainsString('id="modal-sublet-list"', $createHtml);
        $this->assertStringContainsString('Bengkel Bubut Alpha', $createHtml);
        $this->assertStringContainsString('Bengkel Bubut Beta', $createHtml);
        $this->assertStringContainsString('360.000', $createHtml);
        $this->assertStringContainsString('300.000', $createHtml);
        $this->assertStringNotContainsString('sublet-unit-selling', $createHtml);
        $this->assertStringNotContainsString('class="sublet-cost', $createHtml);

        // Submit WO combining regular Jasa (FRT 1 = 100k) + Sublet with custom rate 180k/FRT * FRT 2 = 360k, discount 10% (= 324k)
        // Vendor cost stays FLAT at 120k (NOT multiplied by FRT 2)!
        $response = $this->post(route('job-orders.store'), [
            'customer_vehicle_id' => $this->customerVehicle->id,
            'km' => 40000,
            'service_at' => '2026-12-30T10:00',
            'total' => 0, // ignored; recalculated server-side
            'items' => [
                [
                    'product_id' => $regularJasa->id,
                    'quantity' => 1,
                    'diskon_value' => 0,
                ],
            ],
            'sublets' => [
                [
                    'pricing_mode' => 'frt',
                    'product_id' => $sublet->id,
                    'supplier_id' => $this->vendorA->id,
                    'service_name' => 'Cat Bumper',
                    'quantity' => 2,
                    'vendor_cost' => 120000,
                    'unit_selling_price' => 180000,
                    'diskon_value' => 10,
                ],
            ],
        ]);

        $wo = JobOrder::with(['orderItems', 'sublets'])->firstOrFail();
        $response->assertRedirect(route('job-orders.show', $wo->id));
        // Total = 100.000 (jasa) + 324.000 (sublet after 10% discount) = 424.000
        $this->assertEquals(424000.0, (float) $wo->total);
        $this->assertCount(1, $wo->orderItems);
        $this->assertCount(1, $wo->sublets);

        // WO show displays 3 summary cards and removes Status column from sublet table
        $showHtml = $this->get(route('job-orders.show', $wo->id))->assertOk()->getContent();
        $this->assertStringContainsString('Total Jasa (Tanpa Sublet)', $showHtml);
        $this->assertStringContainsString('Total Sparepart', $showHtml);
        $this->assertStringContainsString('Total Sublet', $showHtml);
        $this->assertStringNotContainsString('<th class="px-4 py-3">Status</th>', $showHtml);

        $savedSublet = $wo->sublets->first();
        $this->assertEquals($sublet->id, (int) $savedSublet->product_id);
        $this->assertEquals($this->vendorA->id, (int) $savedSublet->supplier_id);
        $this->assertEquals(2.0, (float) $savedSublet->quantity);
        $this->assertEquals(120000.0, (float) $savedSublet->vendor_total);
        $this->assertEquals(324000.0, (float) $savedSublet->selling_price);
        $this->assertEquals(204000.0, (float) $savedSublet->profit);

        // WO edit renders tabs inside modal, sublet row inside main service table with FRT=2 & Diskon=10
        $editHtml = $this->get(route('job-orders.edit', $wo->id))->assertOk()->getContent();
        $this->assertStringContainsString('id="modal-tab-btn-jasa"', $editHtml);
        $this->assertStringContainsString('id="modal-tab-btn-sublet"', $editHtml);
        $this->assertStringContainsString('id="modal-sublet-list"', $editHtml);
        $this->assertStringContainsString('class="sublet-frt', $editHtml);
        $this->assertStringContainsString('class="sublet-diskon', $editHtml);
        $this->assertStringContainsString('value="2"', $editHtml);
        $this->assertStringContainsString('value="10"', $editHtml);
        $this->assertStringNotContainsString('sublet-unit-selling', $editHtml);
        $this->assertStringNotContainsString('class="sublet-cost', $editHtml);

        // Print hides vendor cost, vendor name, profit, and shows "Jasa" (not "Jasa Sublet")
        $printHtml = $this->get(route('job-orders.print', $wo->id))->assertOk()->getContent();
        $this->assertStringContainsString('Cat Bumper', $printHtml);
        $this->assertStringContainsString('324.000', $printHtml);
        $this->assertStringNotContainsString('Jasa Sublet', $printHtml);
        $this->assertStringNotContainsString('Bengkel Bubut Alpha', $printHtml);
        $this->assertSame(0, preg_match('/(?<!\d)120\.000/', $printHtml));
        $this->assertSame(0, preg_match('/(?<!\d)204\.000/', $printHtml));
    }

    public function test_migrations_000008_and_000007_roll_back_cleanly(): void
    {
        $mig8 = require database_path('migrations/2026_12_31_000008_add_frt_to_sublet_service_vendors_table.php');
        $mig7 = require database_path('migrations/2026_12_31_000007_create_sublet_service_catalog_tables.php');

        $this->assertTrue(Schema::hasColumn('sublet_service_vendors', 'frt'));
        $mig8->down();
        $this->assertFalse(Schema::hasColumn('sublet_service_vendors', 'frt'));

        $mig7->down();
        $this->assertFalse(Schema::hasTable('sublet_service_vendors'));
        $this->assertFalse(Schema::hasColumn('job_order_sublets', 'product_id'));

        $mig7->up();
        $mig8->up();
        $this->assertTrue(Schema::hasColumn('sublet_service_vendors', 'frt'));
    }
}
