<?php

namespace Tests\Feature;

use App\Exports\Report;
use App\Models\Bill;
use App\Models\BillItem;
use App\Models\CashTransaction;
use App\Models\Customer;
use App\Models\CustomerVehicle;
use App\Models\Expense;
use App\Models\ExpenseCategory;
use App\Models\Invoice;
use App\Models\JobOrder;
use App\Models\JobOrderSublet;
use App\Models\PaymentTerm;
use App\Models\Purchase;
use App\Models\Sales;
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

class ReportAndBackfillTest extends TestCase
{
    private User $user;
    private Customer $customer;
    private CustomerVehicle $customerVehicle;
    private Supplier $partSupplier;
    private Supplier $subletVendor;
    private ExpenseCategory $mealCategory;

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
            'name' => 'Admin Finance',
            'email' => 'finance@example.com',
            'password' => bcrypt('password'),
        ]);
        $this->actingAs($this->user);

        $this->customer = Customer::create([
            'name' => 'Siti Aminah',
            'email' => 'siti@example.com',
            'phone' => '081298765432',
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

        $this->partSupplier = Supplier::create([
            'name' => 'PT Part Jaya',
            'phone' => '021555111',
            'address' => 'Jakarta',
            'type' => 'sparepart',
        ]);

        $this->subletVendor = Supplier::create([
            'name' => 'Bengkel Bubut Maju',
            'phone' => '021555222',
            'address' => 'Bekasi',
            'type' => 'sublet',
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

        Schema::create('expenses', function (Blueprint $table) {
            $table->id();
            $table->date('date');
            $table->string('invoice_number')->nullable();
            $table->unsignedBigInteger('expense_category_id')->nullable();
            $table->double('amount')->default(0);
            $table->text('description')->nullable();
            $table->string('payment_method')->nullable();
            $table->unsignedBigInteger('recorded_by')->nullable();
            $table->timestamps();
            $table->softDeletes();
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
        ];

        foreach ($files as $file) {
            $migration = require database_path("migrations/{$file}");
            $migration->up();
        }
    }

    public function test_profit_loss_report_and_excel_sheets_reflect_cash_flow_ar_ap_and_sublet_profit(): void
    {
        $today = now()->format('Y-m-d');
        $yesterday = now()->subDay()->format('Y-m-d');

        $wo = JobOrder::create([
            'customer_vehicle_id' => $this->customerVehicle->id,
            'km' => 25000,
            'service_at' => $today . ' 09:00:00',
            'status' => 'completed',
            'subtotal' => 800000,
            'total' => 800000,
            'notes' => 'Servis Besar + Bubut',
        ]);

        $so = Sales::create([
            'customer_id' => $this->customer->id,
            'customer_name' => $this->customer->name,
            'sales_date' => $today . ' 11:00:00',
            'subtotal' => 200000,
            'total' => 200000,
        ]);

        // Active Sublet in period (cost 200k, sell 350k, profit 150k)
        $sublet = JobOrderSublet::create([
            'job_order_id' => $wo->id,
            'supplier_id' => $this->subletVendor->id,
            'service_name' => 'Bubut Cakram',
            'quantity' => 1,
            'vendor_cost' => 200000,
            'vendor_total' => 200000,
            'markup_type' => 'nominal',
            'markup_value' => 150000,
            'selling_price' => 350000,
            'profit' => 150000,
            'status' => 'completed',
        ]);

        // Cancelled sublet must be excluded
        JobOrderSublet::create([
            'job_order_id' => $wo->id,
            'supplier_id' => $this->subletVendor->id,
            'service_name' => 'Las Batal',
            'quantity' => 1,
            'vendor_cost' => 100000,
            'vendor_total' => 100000,
            'markup_type' => 'nominal',
            'markup_value' => 50000,
            'selling_price' => 150000,
            'profit' => 50000,
            'status' => 'cancelled',
        ]);

        // Paid WO invoice (Cash IN 500k)
        $invWo = Invoice::create([
            'tipe' => 'services',
            'reference_id' => $wo->id,
            'customer_id' => $this->customer->id,
            'customer_name' => $this->customer->name,
            'status' => 'unpaid',
            'payment_type' => 'cash',
            'subtotal' => 500000,
            'total' => 500000,
            'date' => $today . ' 10:00:00',
        ]);

        // Paid SO invoice (Cash IN 200k)
        $invSo = Invoice::create([
            'tipe' => 'sales',
            'reference_id' => $so->id,
            'customer_id' => $this->customer->id,
            'customer_name' => $this->customer->name,
            'status' => 'unpaid',
            'payment_type' => 'cash',
            'subtotal' => 200000,
            'total' => 200000,
            'date' => $today . ' 11:30:00',
        ]);

        // Unpaid overdue AR invoice with installment term (total 400k, paid 100k -> remaining 300k)
        $invAr = Invoice::create([
            'tipe' => 'services',
            'reference_id' => $wo->id,
            'customer_id' => $this->customer->id,
            'customer_name' => $this->customer->name,
            'status' => 'unpaid',
            'payment_type' => 'installment',
            'subtotal' => 400000,
            'total' => 400000,
            'date' => $today . ' 12:00:00',
        ]);
        $dpTerm = PaymentTerm::create([
            'payable_type' => 'invoice',
            'payable_id' => $invAr->id,
            'sequence' => 1,
            'name' => 'DP',
            'amount' => 100000,
            'paid_amount' => 0,
            'due_date' => $yesterday,
            'status' => 'unpaid',
        ]);
        PaymentTerm::create([
            'payable_type' => 'invoice',
            'payable_id' => $invAr->id,
            'sequence' => 2,
            'name' => 'Pelunasan',
            'amount' => 300000,
            'paid_amount' => 0,
            'due_date' => $yesterday,
            'status' => 'unpaid',
        ]);

        // Unbilled PO must NOT appear in Cash OUT
        Purchase::create([
            'invoice_number' => 'PO-UNBILLED',
            'supplier_id' => $this->partSupplier->id,
            'purchase_date' => $today,
            'total' => 999000,
            'status' => 'received',
        ]);

        // PO Bill paid 120k
        $poBill = Bill::create([
            'source_type' => 'purchase',
            'supplier_id' => $this->partSupplier->id,
            'bill_date' => $today,
            'payment_type' => 'cash',
            'total' => 120000,
            'paid_amount' => 0,
            'status' => 'unpaid',
        ]);

        // Sublet Bill partially paid 80k of 200k, overdue (remaining 120k)
        $subletBill = Bill::create([
            'source_type' => 'sublet',
            'supplier_id' => $this->subletVendor->id,
            'bill_date' => $yesterday,
            'due_date' => $yesterday,
            'payment_type' => 'tempo',
            'total' => 200000,
            'paid_amount' => 0,
            'status' => 'unpaid',
        ]);
        BillItem::create([
            'bill_id' => $subletBill->id,
            'item_type' => 'sublet',
            'item_id' => $sublet->id,
            'description' => 'Bubut Cakram',
            'amount' => 200000,
        ]);

        /** @var CashTransactionService $cashService */
        $cashService = app(CashTransactionService::class);
        $cashService->recordCashIn([
            'reference_id' => $invWo->id,
            'amount' => 500000,
            'transaction_date' => $today,
            'payment_method' => 'bank_transfer',
            'description' => 'Lunas WO',
            'recorded_by' => $this->user->id,
        ]);
        $cashService->recordCashIn([
            'reference_id' => $invSo->id,
            'amount' => 200000,
            'transaction_date' => $today,
            'payment_method' => 'qris',
            'description' => 'Lunas SO',
            'recorded_by' => $this->user->id,
        ]);
        $cashService->recordCashIn([
            'reference_id' => $invAr->id,
            'payment_term_id' => $dpTerm->id,
            'amount' => 100000,
            'transaction_date' => $today,
            'payment_method' => 'cash',
            'description' => 'DP Instalment',
            'recorded_by' => $this->user->id,
        ]);

        $cashService->recordCashOut([
            'bill_id' => $poBill->id,
            'amount' => 120000,
            'transaction_date' => $today,
            'payment_method' => 'bank_transfer',
            'description' => 'Bayar PO',
            'recorded_by' => $this->user->id,
        ]);
        $cashService->recordCashOut([
            'bill_id' => $subletBill->id,
            'amount' => 80000,
            'transaction_date' => $today,
            'payment_method' => 'cash',
            'description' => 'Cicil Sublet',
            'recorded_by' => $this->user->id,
        ]);
        $cashService->recordCashOut([
            'expense_category_id' => $this->mealCategory->id,
            'amount' => 50000,
            'transaction_date' => $today,
            'payment_method' => 'cash',
            'description' => 'Makan siang mekanik',
            'recorded_by' => $this->user->id,
        ]);

        $response = $this->get(route('reports.profit-loss', [
            'start_date' => $today,
            'end_date' => $today,
        ]));

        $response->assertOk();
        // Cash IN = 500k + 100k (WO) + 200k (SO) = 800k
        $this->assertEquals(600000.0, $response->viewData('cashInWo'));
        $this->assertEquals(200000.0, $response->viewData('cashInSo'));
        $this->assertEquals(800000.0, $response->viewData('totalIncome'));

        // Cash OUT = 120k (PO) + 80k (Sublet) + 50k (Ops) = 250k
        $this->assertEquals(120000.0, $response->viewData('cashOutPurchase'));
        $this->assertEquals(80000.0, $response->viewData('cashOutSublet'));
        $this->assertEquals(50000.0, $response->viewData('cashOutOperational'));
        $this->assertEquals(250000.0, $response->viewData('totalExpenses'));
        $this->assertEquals(550000.0, $response->viewData('profitLoss'));

        // Operational by category
        $opsByCat = $response->viewData('operationalByCategory');
        $this->assertCount(1, $opsByCat);
        $this->assertEquals('Konsumsi / Makan Karyawan', $opsByCat[0]['name']);
        $this->assertEquals(50000.0, $opsByCat[0]['total']);

        // 30-day trend chart last entry matches today
        $this->assertEquals(800000.0, last($response->viewData('incomeData')));
        $this->assertEquals(250000.0, last($response->viewData('expenseData')));
        $this->assertEquals(550000.0, last($response->viewData('profitData')));

        // AR / AP monitoring
        $this->assertEquals(300000.0, $response->viewData('totalReceivable'));
        $this->assertEquals(1, $response->viewData('overdueReceivablesCount'));
        $this->assertEquals(120000.0, $response->viewData('totalPayable'));
        $this->assertEquals(0.0, $response->viewData('payablePo'));
        $this->assertEquals(120000.0, $response->viewData('payableSublet'));
        $this->assertEquals(1, $response->viewData('overduePayablesCount'));

        // Sublet profit summary (cancelled excluded)
        $this->assertEquals(350000.0, $response->viewData('subletRevenue'));
        $this->assertEquals(200000.0, $response->viewData('subletVendorCost'));
        $this->assertEquals(150000.0, $response->viewData('subletProfit'));

        // Export Excel sheets output check
        $reportExport = new Report(
            $response->viewData('cashInRows'),
            $response->viewData('cashOutRows'),
            $response->viewData('receivables'),
            $response->viewData('payables'),
            $response->viewData('sublets')
        );
        $sheets = $reportExport->sheets();
        $this->assertSame(['Cash IN', 'Cash OUT', 'Piutang & Utang', 'Keuntungan Sublet'], array_keys($sheets));

        $cashInArray = $sheets['Cash IN']->array();
        $this->assertCount(4, $cashInArray); // 3 rows + TOTAL
        $this->assertEquals('TOTAL', $cashInArray[3][0]);
        $this->assertEquals(800000.0, $cashInArray[3][7]);

        $cashOutArray = $sheets['Cash OUT']->array();
        $this->assertCount(4, $cashOutArray); // 3 rows + TOTAL
        $this->assertEquals('TOTAL', $cashOutArray[3][0]);
        $this->assertEquals(250000.0, $cashOutArray[3][8]);

        $arapArray = $sheets['Piutang & Utang']->array();
        $this->assertCount(2, $arapArray);
        $this->assertEquals('Piutang (AR)', $arapArray[0][0]);
        $this->assertEquals(300000.0, $arapArray[0][8]);
        $this->assertEquals('Jatuh Tempo (Overdue)', $arapArray[0][10]);
        $this->assertEquals('Utang (AP)', $arapArray[1][0]);
        $this->assertEquals(120000.0, $arapArray[1][8]);

        $subletArray = $sheets['Keuntungan Sublet']->array();
        $this->assertCount(2, $subletArray); // 1 row + TOTAL
        $this->assertEquals(200000.0, $subletArray[1][5]);
        $this->assertEquals(350000.0, $subletArray[1][6]);
        $this->assertEquals(150000.0, $subletArray[1][7]);

        // Export route responds 200 (xlsx download)
        $this->get(route('reports.export-excel', [
            'start_date' => $today,
            'end_date' => $today,
        ]))->assertOk();
    }

    public function test_backfill_command_dry_run_idempotency_reconciliation_and_status_conversion(): void
    {
        // Legacy supplier with empty type
        $legacySupplierId = DB::table('suppliers')->insertGetId([
            'name' => 'Supplier Lama',
            'phone' => '0811111111',
            'address' => 'Bandung',
            'type' => '',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        // Legacy paid invoice & unpaid invoice
        $paidInv = Invoice::create([
            'tipe' => 'services',
            'reference_id' => 1,
            'customer_id' => $this->customer->id,
            'customer_name' => $this->customer->name,
            'status' => 'paid',
            'payment_type' => 'cash',
            'paid_amount' => 0,
            'subtotal' => 450000,
            'total' => 450000,
            'date' => '2026-10-10 10:00:00',
        ]);
        $unpaidInv = Invoice::create([
            'tipe' => 'sales',
            'reference_id' => 2,
            'customer_id' => $this->customer->id,
            'customer_name' => $this->customer->name,
            'status' => 'unpaid',
            'payment_type' => 'cash',
            'paid_amount' => 0,
            'subtotal' => 150000,
            'total' => 150000,
            'date' => '2026-10-11 10:00:00',
        ]);

        // Legacy purchases: draft, unpaid, paid
        $draftPo = Purchase::create([
            'invoice_number' => 'PO-LEGACY-DRAFT',
            'supplier_id' => $legacySupplierId,
            'purchase_date' => '2026-10-08',
            'total' => 90000,
            'status' => 'draft',
        ]);
        $unpaidPo = Purchase::create([
            'invoice_number' => 'PO-LEGACY-UNPAID',
            'supplier_id' => $legacySupplierId,
            'purchase_date' => '2026-10-09',
            'total' => 300000,
            'status' => 'unpaid',
        ]);
        $paidPo = Purchase::create([
            'invoice_number' => 'PO-LEGACY-PAID',
            'supplier_id' => $legacySupplierId,
            'purchase_date' => '2026-10-09',
            'payment_date' => '2026-10-10',
            'total' => 250000,
            'status' => 'paid',
        ]);

        // Legacy expenses: active credit (mapped to other), active cash, and soft-deleted (ignored)
        $creditExp = Expense::create([
            'date' => '2026-10-12',
            'expense_category_id' => $this->mealCategory->id,
            'amount' => 75000,
            'description' => 'Makan lembur',
            'payment_method' => 'credit',
            'recorded_by' => $this->user->id,
        ]);
        Expense::create([
            'date' => '2026-10-12',
            'expense_category_id' => $this->mealCategory->id,
            'amount' => 25000,
            'description' => 'Parkir kurir',
            'payment_method' => 'cash',
            'recorded_by' => $this->user->id,
        ]);
        $deletedExp = Expense::create([
            'date' => '2026-10-12',
            'expense_category_id' => $this->mealCategory->id,
            'amount' => 99999,
            'description' => 'Dihapus',
            'payment_method' => 'cash',
            'recorded_by' => $this->user->id,
        ]);
        $deletedExp->delete();

        // 1. Dry-run writes 0 records
        $this->artisan('finance:backfill-v2', ['--dry-run' => true])->assertSuccessful();
        $this->assertEquals(0, CashTransaction::count());
        $this->assertEquals(0, Bill::count());
        $this->assertSame('', DB::table('suppliers')->where('id', $legacySupplierId)->value('type'));

        // 2. Live run backfills everything & passes 3-way reconciliation
        $this->artisan('finance:backfill-v2')->assertSuccessful();

        $this->assertEquals('sparepart', DB::table('suppliers')->where('id', $legacySupplierId)->value('type'));
        $this->assertEquals(450000.0, (float) $paidInv->fresh()->paid_amount);
        $this->assertEquals(0.0, (float) $unpaidInv->fresh()->paid_amount);

        $invTx = CashTransaction::where('legacy_source', "invoice:{$paidInv->id}")->first();
        $this->assertNotNull($invTx);
        $this->assertEquals('in', $invTx->type);
        $this->assertEquals('2026-10-10', $invTx->transaction_date->format('Y-m-d'));
        $this->assertEquals(450000.0, (float) $invTx->amount);

        $this->assertEquals(2, Bill::count()); // unpaidPo + paidPo (not draftPo)
        $poTx = CashTransaction::where('legacy_source', "purchase:{$paidPo->id}")->first();
        $this->assertNotNull($poTx);
        $this->assertEquals('out', $poTx->type);
        $this->assertEquals('bill', $poTx->reference_type);
        $this->assertEquals('2026-10-10', $poTx->transaction_date->format('Y-m-d'));
        $this->assertEquals(250000.0, (float) $poTx->amount);

        $creditTx = CashTransaction::where('legacy_source', "expense:{$creditExp->id}")->first();
        $this->assertNotNull($creditTx);
        $this->assertEquals('other', $creditTx->payment_method);
        $this->assertNull($creditTx->reference_type);
        $this->assertNull(CashTransaction::where('legacy_source', "expense:{$deletedExp->id}")->first());

        $this->assertEquals(4, CashTransaction::count()); // 1 inv + 1 po + 2 active expenses

        // 3. Re-running is idempotent (0 new records)
        $this->artisan('finance:backfill-v2')->assertSuccessful();
        $this->assertEquals(4, CashTransaction::count());
        $this->assertEquals(2, Bill::count());

        // 4. --convert-purchase-status converts unpaid/paid -> received, preserves draft
        $this->artisan('finance:backfill-v2', ['--convert-purchase-status' => true])->assertSuccessful();
        $this->assertEquals('draft', $draftPo->fresh()->status);
        $this->assertEquals('received', $unpaidPo->fresh()->status);
        $this->assertEquals('received', $paidPo->fresh()->status);

        // Re-running after status conversion still succeeds reconciliation
        $this->artisan('finance:backfill-v2')->assertSuccessful();
    }

    public function test_reminder_shows_service_invoice_paid_via_cash_transaction_service(): void
    {
        $wo = JobOrder::create([
            'customer_vehicle_id' => $this->customerVehicle->id,
            'km' => 12000,
            'service_at' => '2026-11-01 08:00:00',
            'status' => 'completed',
            'subtotal' => 300000,
            'total' => 300000,
            'notes' => 'Servis Rutin',
        ]);

        $invoice = Invoice::create([
            'tipe' => 'services',
            'reference_id' => $wo->id,
            'customer_id' => $this->customer->id,
            'customer_name' => $this->customer->name,
            'status' => 'unpaid',
            'payment_type' => 'cash',
            'subtotal' => 300000,
            'total' => 300000,
            'date' => '2026-11-15 09:00:00',
        ]);

        // Not visible before paid
        $this->get(route('reminders.index'))
            ->assertOk()
            ->assertDontSee($invoice->unique_id);

        app(CashTransactionService::class)->recordCashIn([
            'reference_id' => $invoice->id,
            'amount' => 300000,
            'transaction_date' => '2026-11-16',
            'payment_method' => 'cash',
            'description' => 'Bayar servis',
            'recorded_by' => $this->user->id,
        ]);

        $this->assertEquals('paid', $invoice->fresh()->status);

        $this->get(route('reminders.index'))
            ->assertOk()
            ->assertSee($invoice->unique_id)
            ->assertSee('15/11/2026'); // uses invoice.date
    }
}
