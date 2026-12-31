<?php

namespace Tests\Feature;

use App\Models\Bill;
use App\Models\CashTransaction;
use App\Models\Customer;
use App\Models\CustomerVehicle;
use App\Models\JobOrder;
use App\Models\JobOrderSublet;
use App\Models\Product;
use App\Models\Purchase;
use App\Models\Supplier;
use App\Models\User;
use App\Models\Vehicle;
use App\Services\CashTransactionService;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Schema;
use Spatie\Permission\Middleware\PermissionMiddleware;
use Tests\TestCase;

class BillAndPurchaseTest extends TestCase
{
    private User $user;
    private CustomerVehicle $customerVehicle;
    private Supplier $sparepartSupplier;
    private Supplier $subletVendorA;
    private Supplier $subletVendorB;
    private Product $sparepart;

    private array $newMigrations = [
        'database/migrations/2026_12_31_000001_add_type_to_suppliers_table.php',
        'database/migrations/2026_12_31_000002_upgrade_invoices_for_payment_types.php',
        'database/migrations/2026_12_31_000003_expand_purchases_status_column.php',
        'database/migrations/2026_12_31_000004_create_job_order_sublets_table.php',
        'database/migrations/2026_12_31_000005_create_bills_and_bill_items_tables.php',
        'database/migrations/2026_12_31_000006_create_payment_terms_and_cash_transactions_tables.php',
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
            'name' => 'Finance Admin',
            'email' => 'bill@example.com',
            'password' => bcrypt('password'),
        ]);
        $this->actingAs($this->user);

        $customer = Customer::create([
            'name' => 'Rudi Hartono',
            'phone' => '081277778888',
            'address' => 'Jl. Veteran 3',
        ]);
        $vehicle = Vehicle::create([
            'merk' => 'Toyota',
            'tipe' => 'Innova',
            'no_pol' => 'B2222INV',
        ]);
        CustomerVehicle::create([
            'customer_id' => $customer->id,
            'vehicle_id' => $vehicle->id,
        ]);
        $this->customerVehicle = CustomerVehicle::where('customer_id', $customer->id)
            ->where('vehicle_id', $vehicle->id)
            ->firstOrFail();

        $this->sparepartSupplier = Supplier::create([
            'name' => 'Distributor Part A',
            'phone' => '0811111000',
            'address' => 'Jakarta',
            'type' => Supplier::TYPE_SPAREPART,
        ]);
        $this->subletVendorA = Supplier::create([
            'name' => 'Vendor Bubut A',
            'phone' => '0822222000',
            'address' => 'Bekasi',
            'type' => Supplier::TYPE_SUBLET,
        ]);
        $this->subletVendorB = Supplier::create([
            'name' => 'Vendor Cat B',
            'phone' => '0833333000',
            'address' => 'Depok',
            'type' => Supplier::TYPE_BOTH,
        ]);
        $this->sparepart = Product::create([
            'name' => 'BusIridium',
            'tipe' => 'barang',
            'unit_price' => 150000,
            'buying_price' => 100000,
            'stok' => 10,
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
        Schema::create('purchase_items', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('purchase_id');
            $table->unsignedBigInteger('product_id');
            $table->integer('quantity');
            $table->decimal('unit_price', 12, 2);
            $table->decimal('total_price', 12, 2);
            $table->string('status')->default('draft');
            $table->timestamps();
            $table->softDeletes();
        });
        Schema::create('movement_items', function (Blueprint $table) {
            $table->id();
            $table->string('move')->nullable();
            $table->string('reference')->nullable();
            $table->unsignedBigInteger('reference_id')->nullable();
            $table->unsignedBigInteger('product_id')->nullable();
            $table->string('item_name')->nullable();
            $table->string('name')->nullable();
            $table->text('item_description')->nullable();
            $table->integer('quantity')->default(0);
            $table->double('buying_price')->default(0);
            $table->double('selling_price')->default(0);
            $table->double('total_price')->default(0);
            $table->double('discount')->default(0);
            $table->double('grand_total')->default(0);
            $table->unsignedBigInteger('created_by')->nullable();
            $table->string('status')->nullable();
            $table->integer('est_quantity')->default(0);
            $table->text('note')->nullable();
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

    private function makeJo(): JobOrder
    {
        return JobOrder::create([
            'customer_vehicle_id' => $this->customerVehicle->id,
            'km' => 30000,
            'service_at' => '2026-12-29 10:00:00',
            'status' => 'progress',
            'subtotal' => 0,
            'diskon_unit' => 'nominal',
            'diskon_value' => 0,
            'total' => 0,
        ]);
    }

    public function test_purchase_bill_pay_now_anti_double_billing_and_re_bill_after_soft_delete(): void
    {
        $purchase = Purchase::create([
            'invoice_number' => 'PO-2026-001',
            'supplier_id' => $this->sparepartSupplier->id,
            'purchase_date' => '2026-12-30',
            'total' => 400000,
            'status' => 'received',
        ]);

        // Unbilled PO shows "Buat Tagihan PO"
        $this->get(route('purchases.show', $purchase->id))
            ->assertOk()
            ->assertSee('Diterima')
            ->assertSee('Buat Tagihan PO');

        // Create cash bill without pay_now
        $this->post(route('bills.store'), [
            'source_type' => 'purchase',
            'purchase_id' => $purchase->id,
            'bill_date' => '2026-12-30',
            'payment_type' => 'cash',
        ])->assertRedirect();

        $bill = Bill::firstOrFail();
        $this->assertEquals(400000, $bill->total);
        $this->assertSame('unpaid', $bill->status);

        // PO show now displays "Lihat Tagihan"
        $this->get(route('purchases.show', $purchase->id))
            ->assertOk()
            ->assertSee('Lihat Tagihan')
            ->assertDontSee('Buat Tagihan PO');

        // Duplicate billing blocked
        $this->post(route('bills.store'), [
            'source_type' => 'purchase',
            'purchase_id' => $purchase->id,
            'bill_date' => '2026-12-30',
            'payment_type' => 'cash',
        ])->assertSessionHasErrors('purchase_id');

        // Delete unpaid bill -> can re-bill with pay_now=1
        $this->delete(route('bills.destroy', $bill->id))
            ->assertRedirect(route('bills.index'));

        $this->post(route('bills.store'), [
            'source_type' => 'purchase',
            'purchase_id' => $purchase->id,
            'bill_date' => '2026-12-30',
            'payment_type' => 'cash',
            'pay_now' => '1',
            'payment_method' => 'bank_transfer',
        ])->assertRedirect();

        $reBill = Bill::latest('id')->firstOrFail();
        $this->assertSame('paid', $reBill->status);
        $this->assertEquals(400000, $reBill->paid_amount);
        $tx = CashTransaction::where('reference_type', 'bill')->where('reference_id', $reBill->id)->first();
        $this->assertNotNull($tx);
        $this->assertStringStartsWith('COUT/', $tx->transaction_number);
    }

    public function test_combined_sublet_bill_validations_and_partial_lock(): void
    {
        $jo1 = $this->makeJo();
        $jo2 = $this->makeJo();

        $sub1 = JobOrderSublet::create([
            'job_order_id' => $jo1->id,
            'supplier_id' => $this->subletVendorA->id,
            'service_name' => 'Bubut Cakram',
            'quantity' => 1,
            'vendor_cost' => 150000,
            'vendor_total' => 150000,
            'markup_type' => 'nominal',
            'markup_value' => 50000,
            'selling_price' => 200000,
            'profit' => 50000,
            'status' => 'completed',
        ]);
        $sub2 = JobOrderSublet::create([
            'job_order_id' => $jo2->id,
            'supplier_id' => $this->subletVendorA->id,
            'service_name' => 'Bubut Tromol',
            'quantity' => 1,
            'vendor_cost' => 250000,
            'vendor_total' => 250000,
            'markup_type' => 'nominal',
            'markup_value' => 50000,
            'selling_price' => 300000,
            'profit' => 50000,
            'status' => 'completed',
        ]);
        $subOtherVendor = JobOrderSublet::create([
            'job_order_id' => $jo1->id,
            'supplier_id' => $this->subletVendorB->id,
            'service_name' => 'Cat Spion',
            'quantity' => 1,
            'vendor_cost' => 100000,
            'vendor_total' => 100000,
            'markup_type' => 'nominal',
            'markup_value' => 30000,
            'selling_price' => 130000,
            'profit' => 30000,
            'status' => 'completed',
        ]);
        $subCancelled = JobOrderSublet::create([
            'job_order_id' => $jo1->id,
            'supplier_id' => $this->subletVendorA->id,
            'service_name' => 'Batal',
            'quantity' => 1,
            'vendor_cost' => 50000,
            'vendor_total' => 50000,
            'markup_type' => 'nominal',
            'markup_value' => 10000,
            'selling_price' => 60000,
            'profit' => 10000,
            'status' => 'cancelled',
        ]);

        // Reject combining different vendors
        $this->post(route('bills.store'), [
            'source_type' => 'sublet',
            'supplier_id' => $this->subletVendorA->id,
            'sublet_ids' => [$sub1->id, $subOtherVendor->id],
            'bill_date' => '2026-12-30',
            'payment_type' => 'cash',
        ])->assertSessionHasErrors('sublet_ids');

        // Reject cancelled sublet
        $this->post(route('bills.store'), [
            'source_type' => 'sublet',
            'supplier_id' => $this->subletVendorA->id,
            'sublet_ids' => [$subCancelled->id],
            'bill_date' => '2026-12-30',
            'payment_type' => 'cash',
        ])->assertSessionHasErrors('sublet_ids');

        // Valid combined installment bill (total vendor_total = 400,000)
        $this->post(route('bills.store'), [
            'source_type' => 'sublet',
            'supplier_id' => $this->subletVendorA->id,
            'sublet_ids' => [$sub1->id, $sub2->id],
            'bill_date' => '2026-12-30',
            'payment_type' => 'installment',
            'terms' => [
                ['name' => 'DP Vendor', 'amount' => 150000, 'due_date' => '2026-12-30'],
                ['name' => 'Pelunasan Vendor', 'amount' => 250000, 'due_date' => '2027-01-10'],
            ],
        ])->assertRedirect();

        $bill = Bill::firstOrFail();
        $this->assertEquals(400000, $bill->total);
        $this->assertCount(2, $bill->items);
        $this->assertCount(2, $bill->paymentTerms);
        $this->assertSame('2027-01-10', $bill->due_date->format('Y-m-d'));

        // Reject double-billing sub1
        $this->post(route('bills.store'), [
            'source_type' => 'sublet',
            'supplier_id' => $this->subletVendorA->id,
            'sublet_ids' => [$sub1->id],
            'bill_date' => '2026-12-30',
            'payment_type' => 'cash',
        ])->assertSessionHasErrors('sublet_ids');

        // Pay term 1 -> partial bill blocks edit & delete
        $dp = $bill->paymentTerms()->firstOrFail();
        app(CashTransactionService::class)->recordCashOut([
            'reference_type' => 'bill',
            'reference_id' => $bill->id,
            'payment_term_id' => $dp->id,
            'transaction_date' => '2026-12-30',
            'payment_method' => 'cash',
            'amount' => 150000,
        ]);

        $this->assertSame('partial', $bill->fresh()->status);

        $this->get(route('bills.edit', $bill->id))
            ->assertRedirect(route('bills.show', $bill->id))
            ->assertSessionHas('error');

        $this->delete(route('bills.destroy', $bill->id))
            ->assertSessionHas('error');
        $this->assertNotNull(Bill::find($bill->id));

        // Verify bills.index AJAX renders action dropdown with Detail & Catat Cash OUT and hides Edit/DELETE for partial bill
        $ajaxResponse = $this->getJson(route('bills.index'), ['X-Requested-With' => 'XMLHttpRequest'])->assertOk();
        $rows = collect($ajaxResponse->json('data'))->keyBy('id');
        $actionHtml = $rows[$bill->id]['action'];
        $this->assertStringContainsString('action-dropdown-toggle', $actionHtml);
        $this->assertStringContainsString('action-dropdown-menu', $actionHtml);
        $this->assertStringContainsString('Detail', $actionHtml);
        $this->assertStringContainsString('Catat Cash OUT', $actionHtml);
        $this->assertStringNotContainsString(route('bills.edit', $bill->id), $actionHtml);
        $this->assertStringNotContainsString('name="_method" value="DELETE"', $actionHtml);
    }

    public function test_purchase_store_rejects_legacy_paid_status_and_accepts_operational_status(): void
    {
        $this->post(route('purchases.store'), [
            'supplier_id' => $this->sparepartSupplier->id,
            'supplier_name' => $this->sparepartSupplier->name,
            'status' => 'paid',
            'purchase_date' => '2026-12-30',
            'items' => [
                ['product_id' => $this->sparepart->id, 'quantity' => 1, 'unit_price' => 100000, 'selling_price' => 150000, 'margin' => 50],
            ],
        ])->assertSessionHasErrors('status');

        $this->post(route('purchases.store'), [
            'supplier_id' => $this->sparepartSupplier->id,
            'supplier_name' => $this->sparepartSupplier->name,
            'status' => 'ordered',
            'purchase_date' => '2026-12-30',
            'invoice_number' => 'PO-OPS-001',
            'items' => [
                ['product_id' => $this->sparepart->id, 'quantity' => 2, 'unit_price' => 100000, 'selling_price' => 150000, 'margin' => 50],
            ],
        ])->assertRedirect();

        $this->assertDatabaseHas('purchases', [
            'invoice_number' => 'PO-OPS-001',
            'status' => 'ordered',
            'total' => 200000,
        ]);
    }

    public function test_migration_000009_adds_and_drops_deleted_at_on_purchase_items(): void
    {
        $migration = require database_path('migrations/2026_12_31_000009_add_deleted_at_to_purchase_items_table.php');

        $this->assertTrue(\Illuminate\Support\Facades\Schema::hasColumn('purchase_items', 'deleted_at'));
        $migration->down();
        $this->assertFalse(\Illuminate\Support\Facades\Schema::hasColumn('purchase_items', 'deleted_at'));

        // Re-running up() restores the missing column cleanly.
        $migration->up();
        $this->assertTrue(\Illuminate\Support\Facades\Schema::hasColumn('purchase_items', 'deleted_at'));
    }
}
