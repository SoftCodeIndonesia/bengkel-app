<?php

namespace Tests\Feature;

use App\Models\CashTransaction;
use App\Models\Customer;
use App\Models\CustomerVehicle;
use App\Models\Invoice;
use App\Models\JobOrder;
use App\Models\JobOrderSublet;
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

class InvoicePaymentTypesTest extends TestCase
{
    private User $user;
    private Customer $customer;
    private CustomerVehicle $customerVehicle;
    private Supplier $subletSupplier;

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
            'name' => 'Invoice Admin',
            'email' => 'invoice@example.com',
            'password' => bcrypt('password'),
        ]);
        $this->actingAs($this->user);

        $this->customer = Customer::create([
            'name' => 'Dewi Lestari',
            'email' => 'dewi@example.com',
            'phone' => '081200001122',
            'address' => 'Jl. Diponegoro No. 9',
        ]);
        $vehicle = Vehicle::create([
            'merk' => 'Nissan',
            'tipe' => 'Livina',
            'no_pol' => 'B1111NSP',
        ]);
        CustomerVehicle::create([
            'customer_id' => $this->customer->id,
            'vehicle_id' => $vehicle->id,
        ]);
        $this->customerVehicle = CustomerVehicle::where('customer_id', $this->customer->id)
            ->where('vehicle_id', $vehicle->id)
            ->firstOrFail();

        $this->subletSupplier = Supplier::create([
            'name' => 'Vendor Cat Rahasia',
            'phone' => '081355556666',
            'address' => 'Bogor',
            'type' => Supplier::TYPE_SUBLET,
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
        Schema::create('sales', function (Blueprint $table) {
            $table->id();
            $table->string('unique_id')->unique();
            $table->unsignedBigInteger('customer_id')->nullable();
            $table->string('customer_name')->nullable();
            $table->text('customer_address')->nullable();
            $table->timestamp('sales_date');
            $table->double('subtotal')->default(0);
            $table->string('diskon_unit')->nullable();
            $table->double('diskon_value')->nullable();
            $table->double('total')->default(0);
            $table->text('notes')->nullable();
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

    private function makeCompletedJoWithSublet(): JobOrder
    {
        $jo = JobOrder::create([
            'customer_vehicle_id' => $this->customerVehicle->id,
            'km' => 45000,
            'service_at' => '2026-12-28 09:00:00',
            'status' => 'completed',
            'subtotal' => 300000,
            'diskon_unit' => 'nominal',
            'diskon_value' => 0,
            'total' => 300000,
        ]);

        JobOrderSublet::create([
            'job_order_id' => $jo->id,
            'supplier_id' => $this->subletSupplier->id,
            'service_name' => 'Repaint Bumper Belakang',
            'quantity' => 1,
            'vendor_cost' => 220000,
            'vendor_total' => 220000,
            'markup_type' => 'nominal',
            'markup_value' => 80000,
            'selling_price' => 300000,
            'profit' => 80000,
            'status' => 'completed',
        ]);

        return $jo;
    }

    public function test_cash_invoice_without_and_with_pay_now(): void
    {
        $jo1 = $this->makeCompletedJoWithSublet();
        $this->post(route('invoices.store'), [
            'tipe' => 'services',
            'reference_id' => $jo1->id,
            'customer_id' => $this->customer->id,
            'date' => '2026-12-30',
            'payment_type' => 'cash',
        ])->assertRedirect();

        $inv1 = Invoice::latest('id')->firstOrFail();
        $this->assertSame('cash', $inv1->payment_type);
        $this->assertSame('unpaid', $inv1->status);
        $this->assertEquals(0, $inv1->paid_amount);
        $this->assertCount(0, $inv1->cashTransactions);

        // With pay_now=1 creates CashTransaction and marks paid
        $jo2 = $this->makeCompletedJoWithSublet();
        $this->post(route('invoices.store'), [
            'tipe' => 'services',
            'reference_id' => $jo2->id,
            'customer_id' => $this->customer->id,
            'date' => '2026-12-30',
            'payment_type' => 'cash',
            'pay_now' => '1',
            'payment_method' => 'bank_transfer',
        ])->assertRedirect();

        $inv2 = Invoice::latest('id')->firstOrFail();
        $this->assertSame('paid', $inv2->status);
        $this->assertEquals(300000, $inv2->paid_amount);
        $tx = CashTransaction::where('reference_type', 'invoice')->where('reference_id', $inv2->id)->first();
        $this->assertNotNull($tx);
        $this->assertSame('bank_transfer', $tx->payment_method);
        $this->assertStringStartsWith('CIN/', $tx->transaction_number);
    }

    public function test_tempo_invoice_requires_due_date_and_blocks_manual_status_update(): void
    {
        $jo = $this->makeCompletedJoWithSublet();

        $this->post(route('invoices.store'), [
            'tipe' => 'services',
            'reference_id' => $jo->id,
            'customer_id' => $this->customer->id,
            'date' => '2026-12-30',
            'payment_type' => 'tempo',
        ])->assertSessionHasErrors('due_date');

        $this->post(route('invoices.store'), [
            'tipe' => 'services',
            'reference_id' => $jo->id,
            'customer_id' => $this->customer->id,
            'date' => '2026-12-30',
            'payment_type' => 'tempo',
            'due_date' => '2027-01-30',
        ])->assertRedirect();

        $inv = Invoice::firstOrFail();
        $this->assertSame('tempo', $inv->payment_type);
        $this->assertSame('2027-01-30', $inv->due_date->format('Y-m-d'));
        $this->assertSame('unpaid', $inv->status);

        // Manual status change must be rejected
        $this->put(route('invoice-status-update', $inv->id), ['status' => 'paid'])
            ->assertRedirect(route('invoices.show', $inv->id))
            ->assertSessionHas('error');
        $this->assertSame('unpaid', $inv->fresh()->status);
    }

    public function test_installment_invoice_guards_partial_mutations_and_hides_sublet_cost_in_print(): void
    {
        $jo = $this->makeCompletedJoWithSublet();

        // Rejects mismatched term sum
        $this->post(route('invoices.store'), [
            'tipe' => 'services',
            'reference_id' => $jo->id,
            'customer_id' => $this->customer->id,
            'date' => '2026-12-30',
            'payment_type' => 'installment',
            'terms' => [
                ['name' => 'DP', 'amount' => 50000],
                ['name' => 'Pelunasan', 'amount' => 200000],
            ],
        ])->assertSessionHasErrors('terms');

        // Valid 3-term installment invoice
        $this->post(route('invoices.store'), [
            'tipe' => 'services',
            'reference_id' => $jo->id,
            'customer_id' => $this->customer->id,
            'date' => '2026-12-30',
            'payment_type' => 'installment',
            'terms' => [
                ['name' => 'DP', 'amount' => 50000, 'due_date' => '2026-12-30'],
                ['name' => 'Progress 50%', 'amount' => 100000, 'due_date' => '2027-01-05'],
                ['name' => 'Pelunasan', 'amount' => 150000, 'due_date' => '2027-01-12'],
            ],
        ])->assertRedirect();

        $inv = Invoice::firstOrFail();
        $this->assertSame('installment', $inv->payment_type);
        $this->assertSame('2027-01-12', $inv->due_date->format('Y-m-d'));
        $this->assertCount(3, $inv->paymentTerms);

        // Print view includes sublet selling price & terms, hides vendor cost/profit/name
        $printHtml = $this->get(route('invoices.print', $inv->id))
            ->assertOk()
            ->assertSee('Repaint Bumper Belakang')
            ->assertSee('300.000')
            ->assertSee('DP')
            ->assertSee('Progress 50%')
            ->assertSee('Pelunasan')
            ->assertDontSee('Vendor Cat Rahasia')
            ->assertDontSee('220.000')
            ->getContent();
        $this->assertSame(0, preg_match('/(?<!\d)80\.000/', $printHtml));
        $this->assertStringNotContainsString('Jasa Sublet', $printHtml);

        // Pay term 1 -> partial invoice blocks edit, update, and destroy
        $dp = $inv->paymentTerms()->firstOrFail();
        app(CashTransactionService::class)->recordCashIn([
            'reference_id' => $inv->id,
            'payment_term_id' => $dp->id,
            'transaction_date' => '2026-12-30',
            'payment_method' => 'cash',
            'amount' => 50000,
        ]);

        $this->assertSame('partial', $inv->fresh()->status);

        $this->get(route('invoices.edit', $inv->id))
            ->assertRedirect(route('invoices.show', $inv->id))
            ->assertSessionHas('error');

        $this->delete(route('invoices.destroy', $inv->id))
            ->assertSessionHas('error');
        $this->assertNotNull(Invoice::find($inv->id));

        $showHtml = $this->get(route('invoices.show', $inv->id))
            ->assertOk()
            ->assertSee('Repaint Bumper Belakang (Jasa)')
            ->assertDontSee('Jasa Sublet')
            ->assertDontSee('Jadwal Tahapan Pembayaran')
            ->assertSee('DP')
            ->assertSee('CIN/')
            ->assertDontSee('to-paid-button', false)
            ->assertDontSee('Vendor Cat Rahasia')
            ->assertDontSee('220.000')
            ->getContent();

        $posItems = strpos($showHtml, 'Item Invoice');
        $posPembayaran = strpos($showHtml, '>Pembayaran<');
        $posRiwayat = strpos($showHtml, '>Riwayat Pembayaran<');
        $posSubtotal = strpos($showHtml, 'Subtotal:');
        $this->assertNotFalse($posItems);
        $this->assertNotFalse($posPembayaran);
        $this->assertNotFalse($posRiwayat);
        $this->assertNotFalse($posSubtotal);
        $this->assertTrue($posItems < $posPembayaran && $posPembayaran < $posRiwayat && $posRiwayat < $posSubtotal);
    }

    public function test_invoices_index_renders_action_dropdown_by_status(): void
    {
        $unpaid = Invoice::create([
            'tipe' => 'sales',
            'reference_id' => 1,
            'customer_id' => $this->customer->id,
            'customer_name' => $this->customer->name,
            'customer_address' => 'Jakarta',
            'status' => 'unpaid',
            'subtotal' => 100000,
            'total' => 100000,
            'date' => '2026-12-28',
            'payment_type' => 'cash',
            'paid_amount' => 0,
        ]);
        $partial = Invoice::create([
            'tipe' => 'sales',
            'reference_id' => 1,
            'customer_id' => $this->customer->id,
            'customer_name' => $this->customer->name,
            'customer_address' => 'Jakarta',
            'status' => 'unpaid',
            'subtotal' => 200000,
            'total' => 200000,
            'date' => '2026-12-29',
            'payment_type' => 'tempo',
            'due_date' => '2027-01-10',
            'paid_amount' => 0,
        ]);
        app(CashTransactionService::class)->recordCashIn([
            'reference_id' => $partial->id,
            'transaction_date' => '2026-12-29',
            'payment_method' => 'cash',
            'amount' => 50000,
        ]);
        $paid = Invoice::create([
            'tipe' => 'sales',
            'reference_id' => 1,
            'customer_id' => $this->customer->id,
            'customer_name' => $this->customer->name,
            'customer_address' => 'Jakarta',
            'status' => 'unpaid',
            'subtotal' => 150000,
            'total' => 150000,
            'date' => '2026-12-30',
            'payment_type' => 'cash',
            'paid_amount' => 0,
        ]);
        app(CashTransactionService::class)->recordCashIn([
            'reference_id' => $paid->id,
            'transaction_date' => '2026-12-30',
            'payment_method' => 'cash',
            'amount' => 150000,
        ]);

        $response = $this->getJson(route('invoices.index'), ['X-Requested-With' => 'XMLHttpRequest'])->assertOk();
        $rows = collect($response->json('data'))->keyBy('id');

        $unpaidAction = $rows[$unpaid->id]['action'];
        $this->assertStringContainsString('action-dropdown-toggle', $unpaidAction);
        $this->assertStringContainsString('action-dropdown-menu', $unpaidAction);
        $this->assertStringContainsString('Detail', $unpaidAction);
        $this->assertStringContainsString('Catat Cash IN', $unpaidAction);
        $this->assertStringContainsString(route('invoices.edit', $unpaid->id), $unpaidAction);
        $this->assertStringContainsString('Cetak', $unpaidAction);
        $this->assertStringContainsString('name="_method" value="DELETE"', $unpaidAction);

        $partialAction = $rows[$partial->id]['action'];
        $this->assertStringContainsString('action-dropdown-toggle', $partialAction);
        $this->assertStringContainsString('action-dropdown-menu', $partialAction);
        $this->assertStringContainsString('Detail', $partialAction);
        $this->assertStringContainsString('Catat Cash IN', $partialAction);
        $this->assertStringContainsString('Cetak', $partialAction);
        $this->assertStringNotContainsString(route('invoices.edit', $partial->id), $partialAction);
        $this->assertStringNotContainsString('name="_method" value="DELETE"', $partialAction);

        $paidAction = $rows[$paid->id]['action'];
        $this->assertStringContainsString('action-dropdown-toggle', $paidAction);
        $this->assertStringContainsString('action-dropdown-menu', $paidAction);
        $this->assertStringContainsString('Detail', $paidAction);
        $this->assertStringContainsString('Cetak', $paidAction);
        $this->assertStringNotContainsString('Catat Cash IN', $paidAction);
        $this->assertStringNotContainsString(route('invoices.edit', $paid->id), $paidAction);
        $this->assertStringNotContainsString('name="_method" value="DELETE"', $paidAction);
    }
}
