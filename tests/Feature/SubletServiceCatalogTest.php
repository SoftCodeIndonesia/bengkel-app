<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\CustomerVehicle;
use App\Models\JobOrder;
use App\Models\JobOrderSublet;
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
        ];

        foreach ($files as $file) {
            $migration = require database_path("migrations/{$file}");
            $migration->up();
        }
    }

    public function test_regular_and_multi_vendor_sublet_service_crud_and_validations(): void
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
                ['supplier_id' => $this->vendorA->id, 'vendor_cost' => 100000, 'selling_price' => 150000],
                ['supplier_id' => $this->vendorA->id, 'vendor_cost' => 110000, 'selling_price' => 160000],
            ],
        ])->assertSessionHasErrors('vendors.0.supplier_id');

        // 3. Reject sparepart-only supplier
        $this->post(route('services.store'), [
            'tipe' => 'sublet',
            'name' => 'Bubut Cakram',
            'vendors' => [
                ['supplier_id' => $this->partSupplier->id, 'vendor_cost' => 100000, 'selling_price' => 150000],
            ],
        ])->assertSessionHasErrors('vendors.0.supplier_id');

        // 4. Create multi-vendor sublet service
        $this->post(route('services.store'), [
            'tipe' => 'sublet',
            'name' => 'Bubut Cakram',
            'description' => 'Bubut piringan rem depan/belakang',
            'vendors' => [
                ['supplier_id' => $this->vendorA->id, 'vendor_cost' => 120000, 'selling_price' => 180000, 'notes' => '1 hari'],
                ['supplier_id' => $this->vendorB->id, 'vendor_cost' => 150000, 'selling_price' => 230000, 'notes' => 'Express'],
            ],
        ])->assertRedirect(route('services.index'));

        $subletService = Product::with('subletVendors')->where('name', 'Bubut Cakram')->firstOrFail();
        $this->assertTrue($subletService->isSublet());
        $this->assertEquals(120000.0, (float) $subletService->buying_price);
        $this->assertEquals(180000.0, (float) $subletService->unit_price);
        $this->assertCount(2, $subletService->subletVendors);

        // 5. Index AJAX filtering by category
        $subletOnly = $this->getJson(route('services.index', [
            'category' => 'sublet',
            'draw' => 1,
            'start' => 0,
            'length' => 10,
        ]), ['X-Requested-With' => 'XMLHttpRequest']);

        $subletOnly->assertOk();
        $rows = $subletOnly->json('data');
        $this->assertCount(1, $rows);
        $this->assertEquals('Bubut Cakram', $rows[0]['name']);
        $this->assertStringContainsString('Bengkel Bubut Alpha', $rows[0]['formatted_frt']);
        $this->assertStringContainsString('Bengkel Bubut Beta', $rows[0]['formatted_frt']);
        $this->assertStringContainsString('180.000', $rows[0]['formatted_price']);
        $this->assertStringContainsString('230.000', $rows[0]['formatted_price']);

        // 6. Update syncs vendors (update Alpha, drop Beta)
        $this->put(route('services.update', $subletService->id), [
            'tipe' => 'sublet',
            'name' => 'Bubut Cakram Pro',
            'vendors' => [
                ['supplier_id' => $this->vendorA->id, 'vendor_cost' => 130000, 'selling_price' => 200000, 'notes' => 'Update'],
            ],
        ])->assertRedirect(route('services.index'));

        $subletService->refresh()->load('subletVendors');
        $this->assertEquals('Bubut Cakram Pro', $subletService->name);
        $this->assertCount(1, $subletService->subletVendors);
        $this->assertEquals(130000.0, (float) $subletService->subletVendors->first()->vendor_cost);
        $this->assertEquals(200000.0, (float) $subletService->subletVendors->first()->selling_price);
        $this->assertEquals(70000.0, $subletService->subletVendors->first()->profit);

        // 7. Create/edit views render cleanly
        $this->get(route('services.create'))->assertOk()->assertSee('Jasa Sublet (Multi-Vendor)');
        $this->get(route('services.edit', $subletService->id))->assertOk()->assertSee('Bubut Cakram Pro');
    }

    public function test_api_sublet_catalog_and_product_search_separation(): void
    {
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
            'unit_price' => 140000,
            'stok' => 0,
        ]);

        SubletServiceVendor::create([
            'product_id' => $sublet->id,
            'supplier_id' => $this->vendorA->id,
            'vendor_cost' => 80000,
            'selling_price' => 140000,
        ]);
        SubletServiceVendor::create([
            'product_id' => $sublet->id,
            'supplier_id' => $this->vendorB->id,
            'vendor_cost' => 95000,
            'selling_price' => 165000,
        ]);

        // Product search for jasa MUST exclude sublet
        $jasaSearch = $this->getJson(route('api.product.search', ['tipe' => 'jasa', 'q' => '']))->assertOk();
        $jasaTexts = collect($jasaSearch->json())->pluck('text')->all();
        $this->assertContains('Spooring Reguler', $jasaTexts);
        $this->assertNotContains('Bubut Tromol', $jasaTexts);

        // Sublet catalog returns 1 row per vendor
        $catalog = $this->getJson(route('api.sublet-catalog'))->assertOk()->json();
        $this->assertCount(2, $catalog);
        $this->assertEquals(60000.0, $catalog[0]['profit']);
        $this->assertEquals(70000.0, $catalog[1]['profit']);

        // Search by vendor name
        $filtered = $this->getJson(route('api.sublet-catalog', ['q' => 'Beta']))->assertOk()->json();
        $this->assertCount(1, $filtered);
        $this->assertEquals('Bengkel Bubut Beta', $filtered[0]['supplier_name']);
        $this->assertEquals(165000.0, $filtered[0]['selling_price']);
    }

    public function test_job_order_tabs_pick_sublet_with_direct_selling_price_and_print_hides_cost(): void
    {
        $sublet = Product::create([
            'name' => 'Cat Bumper',
            'tipe' => 'sublet',
            'buying_price' => 250000,
            'unit_price' => 400000,
            'stok' => 0,
        ]);

        SubletServiceVendor::create([
            'product_id' => $sublet->id,
            'supplier_id' => $this->vendorA->id,
            'vendor_cost' => 250000,
            'selling_price' => 400000,
        ]);
        SubletServiceVendor::create([
            'product_id' => $sublet->id,
            'supplier_id' => $this->vendorB->id,
            'vendor_cost' => 290000,
            'selling_price' => 480000,
        ]);

        // WO create page displays Jasa & Sublet tabs and BOTH vendor prices
        $createRes = $this->get(route('job-orders.create'))->assertOk();
        $createRes->assertSee('id="tab-btn-jasa"', false);
        $createRes->assertSee('id="tab-btn-sublet"', false);
        $createRes->assertSee('Bengkel Bubut Alpha');
        $createRes->assertSee('Bengkel Bubut Beta');
        $createRes->assertSee('400.000');
        $createRes->assertSee('480.000');

        // Store WO using catalog product_id + supplier_id + unit_selling_price (qty 2)
        $this->post(route('job-orders.store'), [
            'customer_vehicle_id' => $this->customerVehicle->id,
            'km' => 40000,
            'service_at' => '2026-12-30T10:00',
            'total' => 0, // ignored; recalculated server-side
            'sublets' => [
                [
                    'product_id' => $sublet->id,
                    'supplier_id' => $this->vendorB->id,
                    'service_name' => 'Cat Bumper',
                    'quantity' => 2,
                    'vendor_cost' => 290000,
                    'unit_selling_price' => 480000,
                ],
            ],
        ])->assertRedirect();

        $wo = JobOrder::with('sublets')->firstOrFail();
        $this->assertEquals(960000.0, (float) $wo->total);
        $this->assertCount(1, $wo->sublets);

        $savedSublet = $wo->sublets->first();
        $this->assertEquals($sublet->id, (int) $savedSublet->product_id);
        $this->assertEquals($this->vendorB->id, (int) $savedSublet->supplier_id);
        $this->assertEquals(580000.0, (float) $savedSublet->vendor_total);
        $this->assertEquals(960000.0, (float) $savedSublet->selling_price);
        $this->assertEquals(380000.0, (float) $savedSublet->profit);

        // WO edit renders tabs and existing unit selling price (480000)
        $editRes = $this->get(route('job-orders.edit', $wo->id))->assertOk();
        $editRes->assertSee('id="tab-btn-jasa"', false);
        $editRes->assertSee('id="tab-btn-sublet"', false);
        $editRes->assertSee('value="480000"', false);

        // Print hides vendor cost, vendor name, and profit
        $printHtml = $this->get(route('job-orders.print', $wo->id))->assertOk()->getContent();
        $this->assertStringContainsString('Cat Bumper', $printHtml);
        $this->assertStringContainsString('960.000', $printHtml);
        $this->assertStringNotContainsString('Bengkel Bubut Beta', $printHtml);
        $this->assertSame(0, preg_match('/(?<!\d)290\.000/', $printHtml));
        $this->assertSame(0, preg_match('/(?<!\d)380\.000/', $printHtml));
    }

    public function test_migration_000007_rolls_back_cleanly(): void
    {
        $migration = require database_path('migrations/2026_12_31_000007_create_sublet_service_catalog_tables.php');
        $this->assertTrue(Schema::hasTable('sublet_service_vendors'));
        $this->assertTrue(Schema::hasColumn('job_order_sublets', 'product_id'));

        $migration->down();
        $this->assertFalse(Schema::hasTable('sublet_service_vendors'));
        $this->assertFalse(Schema::hasColumn('job_order_sublets', 'product_id'));

        // Re-apply to keep tearDown consistent
        $migration->up();
        $this->assertTrue(Schema::hasTable('sublet_service_vendors'));
    }
}
