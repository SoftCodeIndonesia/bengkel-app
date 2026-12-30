<?php

namespace Tests\Feature;

use App\Models\Bill;
use App\Models\CashTransaction;
use App\Models\Customer;
use App\Models\CustomerVehicle;
use App\Models\ExpenseCategory;
use App\Models\Invoice;
use App\Models\JobOrder;
use App\Models\JobOrderSublet;
use App\Models\Supplier;
use App\Models\User;
use App\Models\Vehicle;
use App\Services\PaymentTermService;
use Database\Seeders\ExpenseCategoriesTableSeeder;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Schema;
use Spatie\Permission\Middleware\PermissionMiddleware;
use Tests\TestCase;

class CashTransactionFlowTest extends TestCase
{
    private User $user;
    private Customer $customer;
    private CustomerVehicle $customerVehicle;
    private Supplier $subletVendor;
    private ExpenseCategory $mealCategory;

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
            'name' => 'Cashier Admin',
            'email' => 'cash@example.com',
            'password' => bcrypt('password'),
        ]);
        $this->actingAs($this->user);

        $this->customer = Customer::create([
            'name' => 'Eko Prasetyo',
            'phone' => '081288889999',
            'address' => 'Jl. Ahmad Yani 12',
        ]);
        $vehicle = Vehicle::create([
            'merk' => 'Mitsubishi',
            'tipe' => 'Xpander',
            'no_pol' => 'B3333XPN',
        ]);
        CustomerVehicle::create([
            'customer_id' => $this->customer->id,
            'vehicle_id' => $vehicle->id,
        ]);
        $this->customerVehicle = CustomerVehicle::where('customer_id', $this->customer->id)
            ->where('vehicle_id', $vehicle->id)
            ->firstOrFail();

        $this->subletVendor = Supplier::create([
            'name' => 'Vendor AC Jaya',
            'phone' => '085566667777',
            'address' => 'Jakarta',
            'type' => Supplier::TYPE_SUBLET,
        ]);

        $this->mealCategory = ExpenseCategory::create([
            'name' => 'Konsumsi / Makan Karyawan',
            'type' => 'operational',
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
            $table->string('tipe')->default('barang');
            $table->double('unit_price')->default(0);
            $table->double('buying_price')->default(0);
            $table->integer('stok')->default(0);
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
            $table->string('status')->default('completed');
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
            $table->string('status')->default('received');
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

    public function test_end_to_end_cash_in_and_cash_out_installments_plus_delete_rollback(): void
    {
        $jo = JobOrder::create([
            'customer_vehicle_id' => $this->customerVehicle->id,
            'km' => 50000,
            'service_at' => '2026-12-29 08:00:00',
            'status' => 'completed',
            'subtotal' => 300000,
            'diskon_unit' => 'nominal',
            'diskon_value' => 0,
            'total' => 300000,
        ]);

        JobOrderSublet::create([
            'job_order_id' => $jo->id,
            'supplier_id' => $this->subletVendor->id,
            'service_name' => 'Service AC',
            'quantity' => 1,
            'vendor_cost' => 200000,
            'vendor_total' => 200000,
            'markup_type' => 'nominal',
            'markup_value' => 100000,
            'selling_price' => 300000,
            'profit' => 100000,
            'status' => 'completed',
        ]);

        $invoice = Invoice::create([
            'tipe' => 'services',
            'reference_id' => $jo->id,
            'customer_id' => $this->customer->id,
            'customer_name' => $this->customer->name,
            'customer_address' => $this->customer->address,
            'status' => 'unpaid',
            'payment_type' => 'installment',
            'subtotal' => 300000,
            'diskon_unit' => 'nominal',
            'diskon_value' => 0,
            'total' => 300000,
            'paid_amount' => 0,
            'date' => '2026-12-30 10:00:00',
        ]);
        app(PaymentTermService::class)->syncTerms($invoice, 'installment', 300000, [
            ['name' => 'DP', 'amount' => 50000],
            ['name' => 'Progress 50%', 'amount' => 100000],
            ['name' => 'Pelunasan', 'amount' => 150000],
        ]);
        [$dp, $progress, $pelunasan] = $invoice->paymentTerms()->get()->all();

        // Reference endpoint lists unpaid invoice with 3 terms
        $this->getJson(route('cash-transactions.references.invoices'))
            ->assertOk()
            ->assertJsonCount(1)
            ->assertJsonCount(3, '0.terms');

        // Pay DP, Progress, Pelunasan via HTTP POST
        foreach ([[$dp, 50000, 'cash'], [$progress, 100000, 'bank_transfer'], [$pelunasan, 150000, 'qris']] as [$term, $amount, $method]) {
            $this->post(route('cash-transactions.store'), [
                'type' => 'in',
                'invoice_id' => $invoice->id,
                'payment_term_id' => $term->id,
                'transaction_date' => '2026-12-30',
                'payment_method' => $method,
                'amount' => $amount,
            ])->assertRedirect();
        }

        $this->assertSame('paid', $invoice->fresh()->status);
        $this->assertEquals(300000, $invoice->fresh()->paid_amount);

        // Paid invoice disappears from reference endpoint
        $this->getJson(route('cash-transactions.references.invoices'))
            ->assertOk()
            ->assertJsonCount(0);

        // Delete final Cash IN -> invoice rolls back to partial
        $lastTx = CashTransaction::where('payment_term_id', $pelunasan->id)->firstOrFail();
        $this->delete(route('cash-transactions.destroy', $lastTx->id))
            ->assertRedirect(route('cash-transactions.index'));
        $this->assertSame('partial', $invoice->fresh()->status);
        $this->assertEquals(150000, $invoice->fresh()->paid_amount);

        // Bill Cash OUT installment flow
        $bill = Bill::create([
            'source_type' => 'sublet',
            'supplier_id' => $this->subletVendor->id,
            'bill_date' => '2026-12-30',
            'payment_type' => 'installment',
            'total' => 200000,
            'paid_amount' => 0,
            'status' => 'unpaid',
            'created_by' => $this->user->id,
        ]);
        app(PaymentTermService::class)->syncTerms($bill, 'installment', 200000, [
            ['name' => 'DP Vendor', 'amount' => 80000],
            ['name' => 'Pelunasan Vendor', 'amount' => 120000],
        ]);
        [$bDp, $bEnd] = $bill->paymentTerms()->get()->all();

        $this->getJson(route('cash-transactions.references.bills'))
            ->assertOk()
            ->assertJsonCount(1)
            ->assertJsonCount(2, '0.terms');

        $this->post(route('cash-transactions.store'), [
            'type' => 'out',
            'out_mode' => 'bill',
            'bill_id' => $bill->id,
            'payment_term_id' => $bDp->id,
            'transaction_date' => '2026-12-30',
            'payment_method' => 'bank_transfer',
            'amount' => 80000,
        ])->assertRedirect();
        $this->assertSame('partial', $bill->fresh()->status);

        $this->post(route('cash-transactions.store'), [
            'type' => 'out',
            'out_mode' => 'bill',
            'bill_id' => $bill->id,
            'payment_term_id' => $bEnd->id,
            'transaction_date' => '2026-12-31',
            'payment_method' => 'cash',
            'amount' => 120000,
        ])->assertRedirect();
        $this->assertSame('paid', $bill->fresh()->status);
    }

    public function test_operational_cash_out_legacy_redirects_and_idempotent_seeder(): void
    {
        // Rejects missing category
        $this->post(route('cash-transactions.store'), [
            'type' => 'out',
            'out_mode' => 'operational',
            'transaction_date' => '2026-12-30',
            'payment_method' => 'cash',
            'amount' => 60000,
            'description' => 'Makan siang karyawan',
        ])->assertSessionHasErrors('expense_category_id');

        // Valid operational Cash OUT without reference
        $this->post(route('cash-transactions.store'), [
            'type' => 'out',
            'out_mode' => 'operational',
            'expense_category_id' => $this->mealCategory->id,
            'transaction_date' => '2026-12-30',
            'payment_method' => 'cash',
            'amount' => 60000,
            'description' => 'Pembelian makan siang karyawan',
        ])->assertRedirect();

        $this->assertDatabaseHas('cash_transactions', [
            'type' => 'out',
            'reference_type' => null,
            'reference_id' => null,
            'expense_category_id' => $this->mealCategory->id,
            'amount' => 60000,
        ]);

        // Legacy expenses routes redirect to cash-transactions
        $this->get('/expenses')
            ->assertRedirect(route('cash-transactions.index', ['type' => 'out']));
        $this->get('/expenses/create')
            ->assertRedirect(route('cash-transactions.create', ['type' => 'out', 'mode' => 'operational']));

        // Seeder is idempotent
        $seeder = new ExpenseCategoriesTableSeeder();
        $seeder->run();
        $countAfterFirst = ExpenseCategory::count();
        $seeder->run();
        $this->assertSame($countAfterFirst, ExpenseCategory::count());
        $this->assertSame(1, ExpenseCategory::where('name', 'Konsumsi / Makan Karyawan')->count());
    }
}
