<?php

namespace Tests\Feature;

use App\Models\Bill;
use App\Models\BillItem;
use App\Models\Customer;
use App\Models\CustomerVehicle;
use App\Models\JobOrder;
use App\Models\JobOrderSublet;
use App\Models\Product;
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

class SupplierAndSubletTest extends TestCase
{
    private User $user;
    private CustomerVehicle $customerVehicle;
    private Supplier $sparepartSupplier;
    private Supplier $subletSupplier;
    private Supplier $bothSupplier;
    private Product $sparepart;

    private array $newMigrations = [
        'database/migrations/2026_12_31_000001_add_type_to_suppliers_table.php',
        'database/migrations/2026_12_31_000002_upgrade_invoices_for_payment_types.php',
        'database/migrations/2026_12_31_000003_expand_purchases_status_column.php',
        'database/migrations/2026_12_31_000004_create_job_order_sublets_table.php',
        'database/migrations/2026_12_31_000005_create_bills_and_bill_items_tables.php',
        'database/migrations/2026_12_31_000006_create_payment_terms_and_cash_transactions_tables.php',
        'database/migrations/2026_12_31_000007_create_sublet_service_catalog_tables.php',
        'database/migrations/2026_12_31_000008_add_frt_to_sublet_service_vendors_table.php',
    ];

    protected function setUp(): void
    {
        parent::setUp();

        Config::set('database.default', 'sqlite');
        Config::set('database.connections.sqlite.database', ':memory:');
        Config::set('database.connections.sqlite.foreign_key_constraints', true);
        DB::purge('sqlite');
        DB::reconnect('sqlite');

        $this->createBaseSchema();
        foreach ($this->newMigrations as $file) {
            (require base_path($file))->up();
        }

        $this->withoutMiddleware(PermissionMiddleware::class);
        Gate::before(fn () => true);

        $this->user = User::create([
            'name' => 'Workshop Admin',
            'email' => 'workshop@example.com',
            'password' => bcrypt('password'),
        ]);
        $this->actingAs($this->user);

        $customer = Customer::create([
            'name' => 'Andi Wijaya',
            'phone' => '081234000111',
            'address' => 'Jl. Merdeka 5',
        ]);
        $vehicle = Vehicle::create([
            'merk' => 'Suzuki',
            'tipe' => 'Ertiga',
            'no_pol' => 'B9999ZZZ',
        ]);
        CustomerVehicle::create([
            'customer_id' => $customer->id,
            'vehicle_id' => $vehicle->id,
        ]);
        $this->customerVehicle = CustomerVehicle::where('customer_id', $customer->id)
            ->where('vehicle_id', $vehicle->id)
            ->firstOrFail();

        $this->sparepartSupplier = Supplier::create([
            'name' => 'Supplier Sparepart Only',
            'phone' => '0811000001',
            'address' => 'Jakarta',
            'type' => Supplier::TYPE_SPAREPART,
        ]);
        $this->subletSupplier = Supplier::create([
            'name' => 'Vendor Bubut Rahasia',
            'phone' => '0811000002',
            'address' => 'Bekasi',
            'type' => Supplier::TYPE_SUBLET,
        ]);
        $this->bothSupplier = Supplier::create([
            'name' => 'Mitra Keduanya',
            'phone' => '0811000003',
            'address' => 'Tangerang',
            'type' => Supplier::TYPE_BOTH,
        ]);

        $this->sparepart = Product::create([
            'name' => 'Filter Oli',
            'tipe' => 'barang',
            'unit_price' => 100000,
            'buying_price' => 60000,
            'stok' => 20,
            'grade' => 'Genuine',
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
            $table->integer('stok')->default(0);
            $table->unsignedBigInteger('supplier_id')->nullable();
            $table->string('barcode')->nullable();
            $table->string('slug')->nullable();
            $table->string('grade')->nullable();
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
        Schema::create('supplies', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('job_order_id')->nullable();
            $table->string('status')->default('pending');
            $table->timestamps();
        });
        Schema::create('purchases', function (Blueprint $table) {
            $table->id();
            $table->string('invoice_number')->nullable();
            $table->unsignedBigInteger('supplier_id');
            $table->date('purchase_date');
            $table->decimal('total', 12, 2)->default(0);
            $table->text('notes')->nullable();
            $table->string('source_documents')->nullable();
            $table->string('original_filename')->nullable();
            $table->date('payment_date')->nullable();
            $table->string('status')->default('draft');
            $table->timestamps();
            $table->softDeletes();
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
        Schema::create('expense_categories', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('type')->default('operational');
            $table->text('description')->nullable();
            $table->timestamps();
        });
    }

    public function test_supplier_crud_and_type_filtering(): void
    {
        $this->post(route('suppliers.store'), [
            'name' => 'Vendor Cat Baru',
            'phone' => '0899887766',
            'email' => 'cat@example.com',
            'address' => 'Bandung',
            'type' => 'sublet',
        ])->assertRedirect(route('suppliers.index'));

        $this->assertDatabaseHas('suppliers', [
            'name' => 'Vendor Cat Baru',
            'type' => 'sublet',
        ]);

        $resp = $this->getJson(route('suppliers.data', [
            'type' => 'sublet',
            'draw' => 1,
            'start' => 0,
            'length' => 20,
        ]), ['X-Requested-With' => 'XMLHttpRequest']);

        $resp->assertOk();
        $names = collect($resp->json('data'))->pluck('name')->all();
        $this->assertContains('Vendor Bubut Rahasia', $names);
        $this->assertContains('Mitra Keduanya', $names);
        $this->assertContains('Vendor Cat Baru', $names);
        $this->assertNotContains('Supplier Sparepart Only', $names);
    }

    public function test_wo_store_with_sublets_computes_server_totals_and_hides_vendor_cost_in_print(): void
    {
        $response = $this->post(route('job-orders.store'), [
            'customer_vehicle_id' => $this->customerVehicle->id,
            'km' => 12000,
            'service_at' => '2026-12-30T10:00',
            'items' => [
                ['product_id' => $this->sparepart->id, 'quantity' => 1, 'diskon_value' => 10],
            ],
            'sublets' => [
                [
                    'supplier_id' => $this->subletSupplier->id,
                    'service_name' => 'Bubut Cakram Depan',
                    'quantity' => 2,
                    'vendor_cost' => 150000,
                    'markup_type' => 'percentage',
                    'markup_value' => 25,
                ],
                [
                    'supplier_id' => $this->bothSupplier->id,
                    'service_name' => 'Spooring Balancing',
                    'quantity' => 1,
                    'vendor_cost' => 200000,
                    'markup_type' => 'nominal',
                    'markup_value' => 50000,
                ],
            ],
            'total' => 1, // Deliberately bogus client value; server must recalculate.
        ]);

        $jo = JobOrder::firstOrFail();
        $response->assertRedirect(route('job-orders.show', $jo->id));
        // Sparepart: 100k (diskon 10k -> 90k)
        // Sublet 1: vendor 300k + 25% = 375k (profit 75k)
        // Sublet 2: vendor 200k + 50k = 250k (profit 50k)
        $this->assertEquals(725000, $jo->subtotal);
        $this->assertEquals(10000, $jo->diskon_value);
        $this->assertEquals(715000, $jo->total);

        // Internal show page shows vendor, modal, and profit
        $this->get(route('job-orders.show', $jo->id))
            ->assertOk()
            ->assertSee('Vendor Bubut Rahasia')
            ->assertSee('300.000')
            ->assertSee('75.000')
            ->assertSee('375.000');

        // Customer print page hides vendor name, vendor cost, and profit
        $printResponse = $this->get(route('job-orders.print', $jo->id));
        $printResponse->assertOk()
            ->assertSee('Bubut Cakram Depan')
            ->assertSee('375.000')
            ->assertSee('250.000')
            ->assertDontSee('Vendor Bubut Rahasia')
            ->assertDontSee('300.000')
            ->assertDontSee('150.000');

        // Standalone profit figure (75.000) must not appear (selling price 375.000 is allowed)
        $this->assertSame(0, preg_match('/(?<!\d)75\.000/', $printResponse->getContent()));
    }

    public function test_sublet_controller_guards_completed_wo_non_sublet_vendor_and_billed_sublet(): void
    {
        $jo = JobOrder::create([
            'customer_vehicle_id' => $this->customerVehicle->id,
            'km' => 10000,
            'service_at' => '2026-12-30 09:00:00',
            'status' => 'progress',
            'subtotal' => 0,
            'diskon_unit' => 'nominal',
            'diskon_value' => 0,
            'total' => 0,
        ]);

        // Rejects sparepart-only supplier as sublet vendor
        $this->post(route('job-orders.sublets.store', $jo->id), [
            'supplier_id' => $this->sparepartSupplier->id,
            'service_name' => 'Test Invalid Vendor',
            'quantity' => 1,
            'vendor_cost' => 100000,
            'markup_type' => 'nominal',
            'markup_value' => 25000,
        ])->assertSessionHasErrors('supplier_id');

        // Valid sublet creation
        $this->post(route('job-orders.sublets.store', $jo->id), [
            'supplier_id' => $this->subletSupplier->id,
            'service_name' => 'Kalibrasi Injektor',
            'quantity' => 1,
            'vendor_cost' => 250000,
            'markup_type' => 'nominal',
            'markup_value' => 75000,
        ])->assertRedirect(route('job-orders.show', $jo->id));

        $sublet = JobOrderSublet::firstOrFail();
        $this->assertEquals(325000, $jo->fresh()->total);

        // Attach active bill to sublet
        $bill = Bill::create([
            'source_type' => 'sublet',
            'supplier_id' => $this->subletSupplier->id,
            'bill_date' => '2026-12-30',
            'payment_type' => 'cash',
            'total' => 250000,
            'paid_amount' => 0,
            'status' => 'unpaid',
            'created_by' => $this->user->id,
        ]);
        BillItem::create([
            'bill_id' => $bill->id,
            'item_type' => 'sublet',
            'item_id' => $sublet->id,
            'description' => 'Kalibrasi Injektor',
            'amount' => 250000,
        ]);

        // Cannot modify vendor_cost or delete billed sublet
        $this->put(route('job-order-sublets.update', $sublet->id), [
            'supplier_id' => $this->subletSupplier->id,
            'service_name' => 'Kalibrasi Injektor',
            'quantity' => 1,
            'vendor_cost' => 300000,
            'markup_type' => 'nominal',
            'markup_value' => 75000,
        ])->assertSessionHas('error');

        $this->delete(route('job-order-sublets.destroy', $sublet->id))
            ->assertSessionHas('error');
        $this->assertNotNull(JobOrderSublet::find($sublet->id));

        // Cannot add sublet to completed WO
        $jo->update(['status' => 'completed']);
        $this->post(route('job-orders.sublets.store', $jo->id), [
            'supplier_id' => $this->subletSupplier->id,
            'service_name' => 'Tambahan Setelah Selesai',
            'quantity' => 1,
            'vendor_cost' => 100000,
            'markup_type' => 'nominal',
            'markup_value' => 20000,
        ])->assertSessionHas('error');
    }
}
