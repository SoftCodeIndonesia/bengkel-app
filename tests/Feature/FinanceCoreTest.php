<?php

namespace Tests\Feature;

use App\Models\Bill;
use App\Models\BillItem;
use App\Models\CashTransaction;
use App\Models\Customer;
use App\Models\CustomerVehicle;
use App\Models\ExpenseCategory;
use App\Models\Invoice;
use App\Models\JobOrder;
use App\Models\JobOrderSublet;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\Purchase;
use App\Models\Supplier;
use App\Models\User;
use App\Models\Vehicle;
use App\Services\CashTransactionService;
use App\Services\PaymentTermService;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class FinanceCoreTest extends TestCase
{
    private User $user;
    private Customer $customer;
    private CustomerVehicle $customerVehicle;
    private Supplier $sparepartSupplier;
    private Supplier $subletSupplier;
    private Supplier $bothSupplier;
    private Product $sparepart;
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

        // Always isolate tests on an in-memory SQLite database.
        Config::set('database.default', 'sqlite');
        Config::set('database.connections.sqlite.database', ':memory:');
        Config::set('database.connections.sqlite.foreign_key_constraints', true);
        DB::purge('sqlite');
        DB::reconnect('sqlite');

        $this->createBaseSchema();
        $this->runNewMigrations('up');

        $this->user = User::create([
            'name' => 'Finance Admin',
            'email' => 'finance@example.com',
            'password' => bcrypt('password'),
        ]);
        $this->actingAs($this->user);

        $this->customer = Customer::create([
            'name' => 'Siti Aminah',
            'phone' => '081299988877',
            'address' => 'Jl. Sudirman No. 10',
        ]);

        $vehicle = Vehicle::create([
            'merk' => 'Honda',
            'tipe' => 'Brio',
            'no_pol' => 'B5678ABC',
        ]);

        CustomerVehicle::create([
            'customer_id' => $this->customer->id,
            'vehicle_id' => $vehicle->id,
        ]);
        $this->customerVehicle = CustomerVehicle::where('customer_id', $this->customer->id)
            ->where('vehicle_id', $vehicle->id)
            ->firstOrFail();

        $this->sparepartSupplier = Supplier::create([
            'name' => 'Toko Part Jaya',
            'phone' => '0811111111',
            'address' => 'Jakarta',
            'type' => Supplier::TYPE_SPAREPART,
        ]);

        $this->subletSupplier = Supplier::create([
            'name' => 'Bengkel Bubut Maju',
            'phone' => '0822222222',
            'address' => 'Bekasi',
            'type' => Supplier::TYPE_SUBLET,
        ]);

        $this->bothSupplier = Supplier::create([
            'name' => 'Mitra Otomotif',
            'phone' => '0833333333',
            'address' => 'Depok',
            'type' => Supplier::TYPE_BOTH,
        ]);

        $this->sparepart = Product::create([
            'name' => 'Kampas Rem',
            'tipe' => 'barang',
            'unit_price' => 200000,
            'buying_price' => 140000,
            'stok' => 10,
            'grade' => 'Genuine',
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

    private function runNewMigrations(string $method): void
    {
        $files = $method === 'down' ? array_reverse($this->newMigrations) : $this->newMigrations;

        foreach ($files as $file) {
            $migration = require base_path($file);
            $migration->{$method}();
        }
    }

    private function makeJobOrder(): JobOrder
    {
        return JobOrder::create([
            'customer_vehicle_id' => $this->customerVehicle->id,
            'km' => 25000,
            'service_at' => '2026-12-30 10:00:00',
            'status' => 'progress',
            'subtotal' => 0,
            'diskon_unit' => 'nominal',
            'diskon_value' => 0,
            'total' => 0,
        ]);
    }

    private function makeInvoice(float $total = 300000, string $paymentType = 'installment'): Invoice
    {
        return Invoice::create([
            'tipe' => 'services',
            'reference_id' => $this->makeJobOrder()->id,
            'customer_id' => $this->customer->id,
            'customer_name' => $this->customer->name,
            'customer_address' => $this->customer->address,
            'status' => 'unpaid',
            'payment_type' => $paymentType,
            'subtotal' => $total,
            'diskon_unit' => 'nominal',
            'diskon_value' => 0,
            'total' => $total,
            'paid_amount' => 0,
            'date' => '2026-12-30 10:00:00',
        ]);
    }

    private function makeBill(float $total = 300000, string $paymentType = 'installment', string $sourceType = 'purchase'): Bill
    {
        return Bill::create([
            'source_type' => $sourceType,
            'supplier_id' => $sourceType === 'sublet' ? $this->subletSupplier->id : $this->sparepartSupplier->id,
            'bill_date' => '2026-12-30',
            'payment_type' => $paymentType,
            'total' => $total,
            'paid_amount' => 0,
            'status' => 'unpaid',
            'created_by' => $this->user->id,
        ]);
    }

    public function test_supplier_scopes_and_purchase_operational_statuses(): void
    {
        $sparepartIds = Supplier::sparepart()->pluck('id')->all();
        $subletIds = Supplier::sublet()->pluck('id')->all();

        $this->assertContains($this->sparepartSupplier->id, $sparepartIds);
        $this->assertContains($this->bothSupplier->id, $sparepartIds);
        $this->assertNotContains($this->subletSupplier->id, $sparepartIds);

        $this->assertContains($this->subletSupplier->id, $subletIds);
        $this->assertContains($this->bothSupplier->id, $subletIds);
        $this->assertNotContains($this->sparepartSupplier->id, $subletIds);

        $purchase = Purchase::create([
            'invoice_number' => 'PO-001',
            'supplier_id' => $this->sparepartSupplier->id,
            'purchase_date' => '2026-12-30',
            'total' => 500000,
            'status' => 'received',
        ]);

        $this->assertSame('Diterima', $purchase->statusText());
        $this->assertFalse($purchase->isBilled());

        $bill = $this->makeBill(500000, 'cash', 'purchase');
        BillItem::create([
            'bill_id' => $bill->id,
            'item_type' => 'purchase',
            'item_id' => $purchase->id,
            'description' => 'PO-001',
            'amount' => 500000,
        ]);

        $this->assertTrue($purchase->isBilled());
        $bill->delete();
        $this->assertFalse($purchase->fresh()->isBilled());
    }

    public function test_sublet_pricing_and_job_order_recalculate_totals(): void
    {
        $percent = JobOrderSublet::calculatePricing(2, 150000, 'percentage', 25);
        $this->assertSame(300000.0, $percent['vendor_total']);
        $this->assertSame(375000.0, $percent['selling_price']);
        $this->assertSame(75000.0, $percent['profit']);

        $nominal = JobOrderSublet::calculatePricing(1, 200000, 'nominal', 50000);
        $this->assertSame(200000.0, $nominal['vendor_total']);
        $this->assertSame(250000.0, $nominal['selling_price']);
        $this->assertSame(50000.0, $nominal['profit']);

        $jobOrder = $this->makeJobOrder();

        OrderItem::create([
            'order_id' => $jobOrder->id,
            'product_id' => $this->sparepart->id,
            'quantity' => 1,
            'unit_price' => 200000,
            'total_price' => 200000,
            'diskon_value' => 10,
            'price_after_diskon' => 180000,
        ]);

        JobOrderSublet::create([
            'job_order_id' => $jobOrder->id,
            'supplier_id' => $this->subletSupplier->id,
            'service_name' => 'Bubut Cakram',
            'quantity' => 2,
            'vendor_cost' => 150000,
            'vendor_total' => $percent['vendor_total'],
            'markup_type' => 'percentage',
            'markup_value' => 25,
            'selling_price' => $percent['selling_price'],
            'profit' => $percent['profit'],
            'status' => 'pending',
        ]);

        // Cancelled sublet must be excluded from WO totals
        JobOrderSublet::create([
            'job_order_id' => $jobOrder->id,
            'supplier_id' => $this->subletSupplier->id,
            'service_name' => 'Cat Bumper (Batal)',
            'quantity' => 1,
            'vendor_cost' => 500000,
            'vendor_total' => 500000,
            'markup_type' => 'nominal',
            'markup_value' => 100000,
            'selling_price' => 600000,
            'profit' => 100000,
            'status' => 'cancelled',
        ]);

        $jobOrder->recalculateTotals();
        $jobOrder->refresh();

        $this->assertEquals(575000, $jobOrder->subtotal);
        $this->assertEquals(20000, $jobOrder->diskon_value);
        $this->assertEquals(555000, $jobOrder->total);
    }

    public function test_payment_term_service_validates_and_syncs_installment_terms(): void
    {
        $service = app(PaymentTermService::class);
        $invoice = $this->makeInvoice(300000, 'installment');

        // Rejects fewer than 2 terms
        try {
            $service->syncTerms($invoice, 'installment', 300000, [
                ['name' => 'Sekali Bayar', 'amount' => 300000],
            ]);
            $this->fail('Expected ValidationException for < 2 terms.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('terms', $e->errors());
        }

        // Rejects mismatched sum
        try {
            $service->syncTerms($invoice, 'installment', 300000, [
                ['name' => 'DP', 'amount' => 50000],
                ['name' => 'Pelunasan', 'amount' => 200000],
            ]);
            $this->fail('Expected ValidationException for mismatched sum.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('terms', $e->errors());
        }

        // Rejects empty name
        try {
            $service->syncTerms($invoice, 'installment', 300000, [
                ['name' => '', 'amount' => 100000],
                ['name' => 'Pelunasan', 'amount' => 200000],
            ]);
            $this->fail('Expected ValidationException for empty term name.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('terms.0.name', $e->errors());
        }

        // Accepts valid 3-term schedule
        $service->syncTerms($invoice, 'installment', 300000, [
            ['name' => 'DP', 'amount' => 50000, 'due_date' => '2026-12-30'],
            ['name' => 'Progress 50%', 'amount' => 100000, 'due_date' => '2027-01-05'],
            ['name' => 'Pelunasan', 'amount' => 150000, 'due_date' => null],
        ]);

        $terms = $invoice->paymentTerms()->get();
        $this->assertCount(3, $terms);
        $this->assertSame('DP', $terms[0]->name);
        $this->assertEquals(50000, $terms[0]->amount);
        $this->assertSame('invoice', $terms[0]->payable_type);

        // Record payment then verify terms cannot be modified
        app(CashTransactionService::class)->recordCashIn([
            'reference_id' => $invoice->id,
            'payment_term_id' => $terms[0]->id,
            'transaction_date' => '2026-12-30',
            'payment_method' => 'cash',
            'amount' => 50000,
        ]);

        $this->expectException(ValidationException::class);
        $service->syncTerms($invoice->fresh(), 'cash', 300000);
    }

    public function test_cash_in_installment_lifecycle_validations_and_rollback(): void
    {
        $termService = app(PaymentTermService::class);
        $cashService = app(CashTransactionService::class);

        $invoice = $this->makeInvoice(300000, 'installment');
        $termService->syncTerms($invoice, 'installment', 300000, [
            ['name' => 'DP', 'amount' => 50000],
            ['name' => 'Progress 50%', 'amount' => 100000],
            ['name' => 'Pelunasan', 'amount' => 150000],
        ]);
        [$dp, $progress, $pelunasan] = $invoice->paymentTerms()->get()->all();

        // Rejects expense_category_id on Cash IN
        try {
            $cashService->recordCashIn([
                'reference_id' => $invoice->id,
                'payment_term_id' => $dp->id,
                'expense_category_id' => $this->mealCategory->id,
                'transaction_date' => '2026-12-30',
                'payment_method' => 'cash',
                'amount' => 50000,
            ]);
            $this->fail('Expected ValidationException for expense_category_id on Cash IN.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('expense_category_id', $e->errors());
        }

        // Rejects missing payment_term_id for installment invoice
        try {
            $cashService->recordCashIn([
                'reference_id' => $invoice->id,
                'transaction_date' => '2026-12-30',
                'payment_method' => 'cash',
                'amount' => 50000,
            ]);
            $this->fail('Expected ValidationException for missing payment_term_id.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('payment_term_id', $e->errors());
        }

        // Rejects overpayment exceeding total remaining invoice balance
        try {
            $cashService->recordCashIn([
                'reference_id' => $invoice->id,
                'payment_term_id' => $dp->id,
                'transaction_date' => '2026-12-30',
                'payment_method' => 'cash',
                'amount' => 350000,
            ]);
            $this->fail('Expected ValidationException for invoice overpayment.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('amount', $e->errors());
        }

        // Overpayment on term within total invoice balance overflows to next term & rolls back on delete
        $overflowTx = $cashService->recordCashIn([
            'reference_id' => $invoice->id,
            'payment_term_id' => $dp->id,
            'transaction_date' => '2026-12-30',
            'payment_method' => 'cash',
            'amount' => 80000,
        ]);
        $this->assertSame('paid', $dp->fresh()->status);
        $this->assertEquals(50000, (float) $dp->fresh()->paid_amount);
        $this->assertSame('partial', $progress->fresh()->status);
        $this->assertEquals(30000, (float) $progress->fresh()->paid_amount);
        $this->assertEquals(80000, (float) $invoice->fresh()->paid_amount);
        $cashService->deleteTransaction($overflowTx);
        $this->assertSame('unpaid', $dp->fresh()->status);
        $this->assertEquals(0, (float) $dp->fresh()->paid_amount);
        $this->assertSame('unpaid', $progress->fresh()->status);
        $this->assertEquals(0, (float) $progress->fresh()->paid_amount);
        $this->assertEquals(0, (float) $invoice->fresh()->paid_amount);

        // Pay all 3 terms
        $tx1 = $cashService->recordCashIn([
            'reference_id' => $invoice->id,
            'payment_term_id' => $dp->id,
            'transaction_date' => '2026-12-30',
            'payment_method' => 'cash',
            'amount' => 50000,
        ]);
        $this->assertStringStartsWith('CIN/', $tx1->transaction_number);
        $this->assertSame('paid', $dp->fresh()->status);
        $this->assertSame('partial', $invoice->fresh()->status);
        $this->assertEquals(50000, $invoice->fresh()->paid_amount);

        $cashService->recordCashIn([
            'reference_id' => $invoice->id,
            'payment_term_id' => $progress->id,
            'transaction_date' => '2027-01-05',
            'payment_method' => 'bank_transfer',
            'amount' => 100000,
        ]);
        $this->assertSame('partial', $invoice->fresh()->status);

        $tx3 = $cashService->recordCashIn([
            'reference_id' => $invoice->id,
            'payment_term_id' => $pelunasan->id,
            'transaction_date' => '2027-01-12',
            'payment_method' => 'qris',
            'amount' => 150000,
        ]);
        $this->assertSame('paid', $pelunasan->fresh()->status);
        $this->assertSame('paid', $invoice->fresh()->status);
        $this->assertEquals(0, $invoice->fresh()->remaining_amount);

        // Delete final payment -> rolls back to partial
        $cashService->deleteTransaction($tx3);
        $this->assertSame('unpaid', $pelunasan->fresh()->status);
        $this->assertSame('partial', $invoice->fresh()->status);
        $this->assertEquals(150000, $invoice->fresh()->paid_amount);
    }

    public function test_cash_out_for_bill_and_non_reference_expense(): void
    {
        $termService = app(PaymentTermService::class);
        $cashService = app(CashTransactionService::class);

        // Cash OUT for installment Bill
        $bill = $this->makeBill(300000, 'installment', 'sublet');
        $this->assertStringStartsWith('BILL/', $bill->bill_number);

        $termService->syncTerms($bill, 'installment', 300000, [
            ['name' => 'DP Vendor', 'amount' => 100000],
            ['name' => 'Pelunasan Vendor', 'amount' => 200000],
        ]);
        [$dp, $pelunasan] = $bill->paymentTerms()->get()->all();

        $tx = $cashService->recordCashOut([
            'reference_type' => 'bill',
            'reference_id' => $bill->id,
            'payment_term_id' => $dp->id,
            'transaction_date' => '2026-12-30',
            'payment_method' => 'bank_transfer',
            'amount' => 100000,
        ]);
        $this->assertStringStartsWith('COUT/', $tx->transaction_number);
        $this->assertSame('paid', $dp->fresh()->status);
        $this->assertSame('partial', $bill->fresh()->status);

        // Reject overpayment on remaining bill term
        try {
            $cashService->recordCashOut([
                'reference_type' => 'bill',
                'reference_id' => $bill->id,
                'payment_term_id' => $pelunasan->id,
                'transaction_date' => '2026-12-31',
                'payment_method' => 'cash',
                'amount' => 250000,
            ]);
            $this->fail('Expected ValidationException for bill overpayment.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('amount', $e->errors());
        }

        $cashService->recordCashOut([
            'reference_type' => 'bill',
            'reference_id' => $bill->id,
            'payment_term_id' => $pelunasan->id,
            'transaction_date' => '2026-12-31',
            'payment_method' => 'cash',
            'amount' => 200000,
        ]);
        $this->assertSame('paid', $bill->fresh()->status);

        // Non-reference Cash OUT requires category & description
        try {
            $cashService->recordCashOut([
                'transaction_date' => '2026-12-30',
                'payment_method' => 'cash',
                'amount' => 75000,
                'description' => 'Makan siang',
            ]);
            $this->fail('Expected ValidationException for missing expense_category_id.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('expense_category_id', $e->errors());
        }

        $expenseTx = $cashService->recordCashOut([
            'transaction_date' => '2026-12-30',
            'payment_method' => 'cash',
            'amount' => 75000,
            'expense_category_id' => $this->mealCategory->id,
            'description' => 'Pembelian makan siang karyawan',
        ]);
        $this->assertNull($expenseTx->reference_type);
        $this->assertNull($expenseTx->reference_id);
        $this->assertEquals($this->mealCategory->id, $expenseTx->expense_category_id);
    }

    public function test_new_migrations_rollback_cleanly(): void
    {
        $this->runNewMigrations('down');

        $this->assertFalse(Schema::hasColumn('suppliers', 'type'));
        $this->assertFalse(Schema::hasColumn('invoices', 'payment_type'));
        $this->assertFalse(Schema::hasColumn('invoices', 'due_date'));
        $this->assertFalse(Schema::hasColumn('invoices', 'paid_amount'));
        $this->assertFalse(Schema::hasTable('job_order_sublets'));
        $this->assertFalse(Schema::hasTable('bills'));
        $this->assertFalse(Schema::hasTable('bill_items'));
        $this->assertFalse(Schema::hasTable('payment_terms'));
        $this->assertFalse(Schema::hasTable('cash_transactions'));
    }
}
