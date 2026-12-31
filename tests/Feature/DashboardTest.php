<?php

namespace Tests\Feature;

use App\Models\Appointment;
use App\Models\Bill;
use App\Models\BillItem;
use App\Models\CashTransaction;
use App\Models\Customer;
use App\Models\Invoice;
use App\Models\JobOrder;
use App\Models\JobOrderSublet;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\Purchase;
use App\Models\Sales;
use App\Models\SalesItem;
use App\Models\Supplier;
use App\Models\Supply;
use App\Models\User;
use App\Models\Vehicle;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Schema;
use Spatie\Permission\Middleware\PermissionMiddleware;
use Tests\TestCase;

class DashboardTest extends TestCase
{
    private User $user;

    protected function setUp(): void
    {
        parent::setUp();

        Config::set('database.default', 'sqlite');
        Config::set('database.connections.sqlite.database', ':memory:');
        Config::set('database.connections.sqlite.foreign_key_constraints', false);
        DB::purge('sqlite');
        DB::reconnect('sqlite');

        $this->createSchema();
        $this->withoutMiddleware(PermissionMiddleware::class);
        Gate::before(fn () => true);

        $this->user = User::create([
            'name' => 'Owner Bengkel',
            'email' => 'owner@bengkel.test',
            'password' => bcrypt('password'),
        ]);
        $this->actingAs($this->user);
    }

    private function createSchema(): void
    {
        Schema::create('users', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('email')->unique();
            $table->string('password');
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('permissions', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('guard_name');
            $table->timestamps();
        });
        Schema::create('roles', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('guard_name');
            $table->timestamps();
        });
        Schema::create('model_has_permissions', function (Blueprint $table) {
            $table->unsignedBigInteger('permission_id');
            $table->string('model_type');
            $table->unsignedBigInteger('model_id');
        });
        Schema::create('model_has_roles', function (Blueprint $table) {
            $table->unsignedBigInteger('role_id');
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
            $table->softDeletes();
        });

        Schema::create('vehicles', function (Blueprint $table) {
            $table->id();
            $table->string('merk');
            $table->string('tipe')->nullable();
            $table->string('no_pol')->unique();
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
            $table->string('phone')->nullable();
            $table->string('email')->nullable();
            $table->text('address')->nullable();
            $table->string('type', 20)->default('sparepart');
            $table->timestamps();
        });

        Schema::create('products', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('tipe')->default('barang');
            $table->string('grade')->nullable();
            $table->double('unit_price')->default(0);
            $table->double('buying_price')->default(0);
            $table->integer('stok')->default(0);
            $table->string('slug')->nullable();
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

        Schema::create('job_order_sublets', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('job_order_id');
            $table->unsignedBigInteger('supplier_id');
            $table->unsignedBigInteger('product_id')->nullable();
            $table->string('service_name');
            $table->text('description')->nullable();
            $table->decimal('quantity', 10, 2)->default(1);
            $table->decimal('vendor_cost', 15, 2)->default(0);
            $table->decimal('vendor_total', 15, 2)->default(0);
            $table->string('markup_type', 20)->default('nominal');
            $table->decimal('markup_value', 15, 2)->default(0);
            $table->decimal('selling_price', 15, 2)->default(0);
            $table->decimal('profit', 15, 2)->default(0);
            $table->string('status', 20)->default('pending');
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('sales', function (Blueprint $table) {
            $table->id();
            $table->string('unique_id')->unique();
            $table->unsignedBigInteger('customer_id')->nullable();
            $table->string('customer_name')->nullable();
            $table->timestamp('sales_date');
            $table->double('subtotal')->default(0);
            $table->string('diskon_unit')->nullable();
            $table->double('diskon_value')->default(0);
            $table->double('total')->default(0);
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('sales_items', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('sales_id');
            $table->unsignedBigInteger('product_id');
            $table->double('quantity')->default(1);
            $table->double('unit_price')->default(0);
            $table->double('total_price')->default(0);
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('invoices', function (Blueprint $table) {
            $table->id();
            $table->string('unique_id')->unique();
            $table->string('tipe')->default('services');
            $table->unsignedBigInteger('reference_id');
            $table->unsignedBigInteger('customer_id')->nullable();
            $table->string('customer_name');
            $table->text('customer_address')->nullable();
            $table->string('status')->default('unpaid');
            $table->string('payment_type', 20)->default('cash');
            $table->date('due_date')->nullable();
            $table->decimal('paid_amount', 15, 2)->default(0);
            $table->double('subtotal')->default(0);
            $table->string('diskon_unit')->nullable();
            $table->double('diskon_value')->default(0);
            $table->double('total')->default(0);
            $table->timestamp('date');
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('purchases', function (Blueprint $table) {
            $table->id();
            $table->string('invoice_number')->nullable();
            $table->unsignedBigInteger('supplier_id');
            $table->date('purchase_date');
            $table->double('total')->default(0);
            $table->string('status')->default('draft');
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('bills', function (Blueprint $table) {
            $table->id();
            $table->string('bill_number')->unique();
            $table->string('source_type', 20)->default('purchase');
            $table->unsignedBigInteger('supplier_id');
            $table->date('bill_date');
            $table->date('due_date')->nullable();
            $table->string('payment_type', 20)->default('cash');
            $table->decimal('total', 15, 2)->default(0);
            $table->decimal('paid_amount', 15, 2)->default(0);
            $table->string('status', 20)->default('unpaid');
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('bill_items', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('bill_id');
            $table->string('item_type', 30);
            $table->unsignedBigInteger('item_id');
            $table->string('description')->nullable();
            $table->decimal('amount', 15, 2)->default(0);
            $table->timestamps();
        });

        Schema::create('cash_transactions', function (Blueprint $table) {
            $table->id();
            $table->string('transaction_number')->unique();
            $table->string('type', 10);
            $table->date('transaction_date');
            $table->string('payment_method', 30)->default('cash');
            $table->decimal('amount', 15, 2)->default(0);
            $table->string('reference_type', 30)->nullable();
            $table->unsignedBigInteger('reference_id')->nullable();
            $table->unsignedBigInteger('payment_term_id')->nullable();
            $table->unsignedBigInteger('expense_category_id')->nullable();
            $table->text('description')->nullable();
            $table->unsignedBigInteger('recorded_by')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('supplies', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('job_order_id')->nullable();
            $table->unsignedBigInteger('sales_id')->nullable();
            $table->string('status')->default('pending');
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('appointments', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('customer_id');
            $table->unsignedBigInteger('vehicle_id');
            $table->date('date');
            $table->string('time')->nullable();
            $table->string('service_request');
            $table->string('status')->default('scheduled');
            $table->text('notes')->nullable();
            $table->unsignedBigInteger('created_by')->nullable();
            $table->timestamps();
        });

        Schema::create('follow_ups', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('customer_vehicle_id');
            $table->date('last_service_date')->nullable();
            $table->boolean('contacted')->default(false);
            $table->date('contact_date')->nullable();
            $table->text('notes')->nullable();
            $table->string('contact_method')->nullable();
            $table->string('response_status')->nullable();
            $table->unsignedBigInteger('job_order_id')->nullable();
            $table->timestamps();
        });
    }

    public function test_dashboard_renders_finance_v2_kpis_alerts_reminders_and_inventory_without_after_service_table(): void
    {
        $today = Carbon::today();
        $monthStart = $today->copy()->startOfMonth();

        $customer = Customer::create(['name' => 'Andi Wijaya', 'phone' => '0812000111', 'address' => 'Jakarta']);
        $vehicle = Vehicle::create(['merk' => 'Honda', 'tipe' => 'Civic', 'no_pol' => 'B 5678 DEF']);
        $cvId = DB::table('customer_vehicle')->insertGetId([
            'customer_id' => $customer->id,
            'vehicle_id' => $vehicle->id,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $supplier = Supplier::create(['name' => 'Supplier Jaya', 'phone' => '0813000222', 'address' => 'Bandung', 'type' => 'sparepart']);
        $vendor = Supplier::create(['name' => 'Vendor Bubut', 'phone' => '0814000333', 'address' => 'Bekasi', 'type' => 'sublet']);

        // Products: 2 barang (low stock & fast moving), 1 jasa (stok 0 must NOT appear), 1 sublet (stok 0 must NOT appear)
        $oliLow = Product::create(['name' => 'Oli Transmisi Kritis', 'tipe' => 'barang', 'grade' => 'Genuine', 'unit_price' => 100000, 'stok' => 0]);
        $filterFast = Product::create(['name' => 'Filter Udara Fast', 'tipe' => 'barang', 'grade' => 'OEM 1', 'unit_price' => 50000, 'stok' => 3]);
        $jasa = Product::create(['name' => 'Jasa Tune Up Rahasia', 'tipe' => 'jasa', 'grade' => '-', 'unit_price' => 250000, 'stok' => 0]);
        $subletSvc = Product::create(['name' => 'Sublet Bubut Rahasia', 'tipe' => 'sublet', 'grade' => '-', 'unit_price' => 300000, 'stok' => 0]);

        // Cash IN / OUT (today & earlier this month)
        CashTransaction::create(['type' => 'in', 'transaction_date' => $today->toDateString(), 'payment_method' => 'cash', 'amount' => 200000, 'recorded_by' => $this->user->id]);
        CashTransaction::create(['type' => 'in', 'transaction_date' => $monthStart->toDateString(), 'payment_method' => 'bank_transfer', 'amount' => 300000, 'recorded_by' => $this->user->id]);
        CashTransaction::create(['type' => 'out', 'transaction_date' => $today->toDateString(), 'payment_method' => 'cash', 'amount' => 50000, 'recorded_by' => $this->user->id]);
        CashTransaction::create(['type' => 'out', 'transaction_date' => $monthStart->toDateString(), 'payment_method' => 'bank_transfer', 'amount' => 100000, 'recorded_by' => $this->user->id]);

        // Work Orders
        $woActive = JobOrder::create([
            'customer_vehicle_id' => $cvId,
            'km' => 12000,
            'service_at' => $today->copy()->setTime(9, 0),
            'status' => 'progress',
            'subtotal' => 100000,
            'total' => 100000,
        ]);

        $this->travel(1)->seconds();
        $woCompletedUnbilled = JobOrder::create([
            'customer_vehicle_id' => $cvId,
            'km' => 12500,
            'service_at' => $today->copy()->setTime(10, 0),
            'status' => 'completed',
            'subtotal' => 350000,
            'total' => 350000,
        ]);
        OrderItem::create([
            'order_id' => $woCompletedUnbilled->id,
            'product_id' => $filterFast->id,
            'quantity' => 4,
            'unit_price' => 50000,
            'total_price' => 200000,
            'price_after_diskon' => 200000,
        ]);
        OrderItem::create([
            'order_id' => $woCompletedUnbilled->id,
            'product_id' => $jasa->id,
            'quantity' => 1,
            'unit_price' => 250000,
            'total_price' => 250000,
            'price_after_diskon' => 250000,
        ]);

        $this->travel(1)->seconds();
        $woOldFollowUp = JobOrder::create([
            'customer_vehicle_id' => $cvId,
            'km' => 9000,
            'service_at' => $today->copy()->subMonths(4),
            'status' => 'completed',
            'subtotal' => 150000,
            'total' => 150000,
        ]);

        // Unbilled sublet & billed sublet
        JobOrderSublet::create([
            'job_order_id' => $woActive->id,
            'supplier_id' => $vendor->id,
            'service_name' => 'Bubut Unbilled',
            'quantity' => 1,
            'vendor_cost' => 100000,
            'vendor_total' => 100000,
            'selling_price' => 150000,
            'profit' => 50000,
            'status' => 'pending',
        ]);

        // Sales item (contributes to fast moving barang)
        $sale = Sales::create([
            'unique_id' => 'SO-DASH-001',
            'customer_id' => $customer->id,
            'customer_name' => $customer->name,
            'sales_date' => $today,
            'subtotal' => 100000,
            'total' => 100000,
        ]);
        SalesItem::create([
            'sales_id' => $sale->id,
            'product_id' => $filterFast->id,
            'quantity' => 2,
            'unit_price' => 50000,
            'total_price' => 100000,
        ]);

        // Supplies & Purchases
        Supply::create(['job_order_id' => $woActive->id, 'status' => 'pending']);
        Purchase::create(['invoice_number' => 'PO-ORD-1', 'supplier_id' => $supplier->id, 'purchase_date' => $today->toDateString(), 'total' => 250000, 'status' => 'ordered']);

        // Invoices: 1 overdue, 1 due in 3 days, 1 due in 20 days, 1 paid
        $invOverdue = Invoice::create([
            'tipe' => 'services',
            'reference_id' => $woOldFollowUp->id,
            'customer_id' => $customer->id,
            'customer_name' => 'Pelanggan Overdue',
            'status' => 'unpaid',
            'payment_type' => 'tempo',
            'due_date' => $today->copy()->subDays(2)->toDateString(),
            'total' => 400000,
            'paid_amount' => 0,
            'date' => $today->copy()->subDays(10),
        ]);
        $invDueSoon = Invoice::create([
            'tipe' => 'services',
            'reference_id' => $woActive->id,
            'customer_id' => $customer->id,
            'customer_name' => 'Pelanggan H-3',
            'status' => 'partial',
            'payment_type' => 'installment',
            'due_date' => $today->copy()->addDays(3)->toDateString(),
            'total' => 500000,
            'paid_amount' => 200000,
            'date' => $today,
        ]);
        $invFar = Invoice::create([
            'tipe' => 'services',
            'reference_id' => $woActive->id,
            'customer_id' => $customer->id,
            'customer_name' => 'Pelanggan Jauh',
            'status' => 'unpaid',
            'payment_type' => 'tempo',
            'due_date' => $today->copy()->addDays(20)->toDateString(),
            'total' => 100000,
            'paid_amount' => 0,
            'date' => $today,
        ]);
        $invPaid = Invoice::create([
            'tipe' => 'services',
            'reference_id' => $woOldFollowUp->id,
            'customer_id' => $customer->id,
            'customer_name' => 'Pelanggan Lunas',
            'status' => 'paid',
            'payment_type' => 'cash',
            'due_date' => $today->copy()->subDays(1)->toDateString(),
            'total' => 250000,
            'paid_amount' => 250000,
            'date' => $today,
        ]);

        // Bills: 1 overdue, 1 due in 20 days, 1 paid
        $billOverdue = Bill::create([
            'source_type' => 'purchase',
            'supplier_id' => $supplier->id,
            'bill_date' => $today->copy()->subDays(5)->toDateString(),
            'due_date' => $today->copy()->subDays(1)->toDateString(),
            'payment_type' => 'tempo',
            'total' => 600000,
            'paid_amount' => 100000,
            'status' => 'partial',
        ]);
        $billFar = Bill::create([
            'source_type' => 'purchase',
            'supplier_id' => $supplier->id,
            'bill_date' => $today->toDateString(),
            'due_date' => $today->copy()->addDays(20)->toDateString(),
            'payment_type' => 'tempo',
            'total' => 200000,
            'paid_amount' => 0,
            'status' => 'unpaid',
        ]);
        $billPaid = Bill::create([
            'source_type' => 'purchase',
            'supplier_id' => $supplier->id,
            'bill_date' => $today->toDateString(),
            'due_date' => $today->toDateString(),
            'payment_type' => 'cash',
            'total' => 100000,
            'paid_amount' => 100000,
            'status' => 'paid',
        ]);

        // Appointments: 1 upcoming, 1 cancelled, 1 past
        Appointment::create([
            'customer_id' => $customer->id,
            'vehicle_id' => $vehicle->id,
            'date' => $today->copy()->addDays(2)->toDateString(),
            'time' => '10:00',
            'service_request' => 'Servis Rutin Upcoming',
            'status' => 'scheduled',
        ]);
        Appointment::create([
            'customer_id' => $customer->id,
            'vehicle_id' => $vehicle->id,
            'date' => $today->copy()->addDays(1)->toDateString(),
            'time' => '11:00',
            'service_request' => 'Booking Cancelled Hidden',
            'status' => 'cancelled',
        ]);
        Appointment::create([
            'customer_id' => $customer->id,
            'vehicle_id' => $vehicle->id,
            'date' => $today->copy()->subDays(2)->toDateString(),
            'time' => '09:00',
            'service_request' => 'Booking Past Hidden',
            'status' => 'scheduled',
        ]);

        $response = $this->get(route('dashboard'))->assertOk();
        $html = $response->getContent();

        // KPI view data
        $response->assertViewHas('todayCashIn', 200000.0);
        $response->assertViewHas('monthCashIn', 500000.0);
        $response->assertViewHas('todayCashOut', 50000.0);
        $response->assertViewHas('monthCashOut', 150000.0);
        $response->assertViewHas('monthNetCashFlow', 350000.0);
        $response->assertViewHas('activeWoCount', 1);
        $response->assertViewHas('todayJobOrders', 2);
        $response->assertViewHas('totalReceivables', 800000.0); // 400k + 300k + 100k
        $response->assertViewHas('openInvoicesCount', 3);
        $response->assertViewHas('overdueInvoicesCount', 1);
        $response->assertViewHas('totalPayables', 700000.0); // 500k + 200k
        $response->assertViewHas('openBillsCount', 2);
        $response->assertViewHas('overdueBillsCount', 1);

        // Action counters
        $response->assertViewHas('woCompletedUnbilledCount', 1);
        $response->assertViewHas('unbilledSubletsCount', 1);
        $response->assertViewHas('pendingSuppliesCount', 1);
        $response->assertViewHas('orderedPurchasesCount', 1);
        $response->assertViewHas('lowStockCount', 2); // only barang (oliLow & filterFast)

        // Reminders HTML checks
        $this->assertStringNotContainsString('Follow Up After Service', $html);
        $this->assertStringNotContainsString('Appointment Mendatang', $html);
        $this->assertStringNotContainsString('Reminder Servis Berkala', $html);
        $this->assertStringNotContainsString('followUpModal', $html);
        $this->assertStringContainsString('Invoice Pelanggan Jatuh Tempo', $html);
        $this->assertStringContainsString('Tagihan Vendor Jatuh Tempo', $html);
        $this->assertStringContainsString('Pelanggan Overdue', $html);
        $this->assertStringContainsString('Pelanggan H-3', $html);
        $this->assertStringNotContainsString('Pelanggan Jauh', $html);
        $this->assertStringNotContainsString('Pelanggan Lunas', $html);
        $this->assertStringContainsString($billOverdue->bill_number, $html);
        $this->assertStringNotContainsString($billFar->bill_number, $html);
        $this->assertStringNotContainsString($billPaid->bill_number, $html);
        $this->assertStringNotContainsString('Servis Rutin Upcoming', $html);
        $this->assertStringNotContainsString('Booking Cancelled Hidden', $html);
        $this->assertStringNotContainsString('Booking Past Hidden', $html);

        // Inventory checks: only barang
        $this->assertStringContainsString('Oli Transmisi Kritis', $html);
        $this->assertStringContainsString('Filter Udara Fast', $html);
        $this->assertStringNotContainsString('Jasa Tune Up Rahasia', $html);
        $this->assertStringNotContainsString('Sublet Bubut Rahasia', $html);

        $fast = $response->viewData('fastMovingProducts');
        $this->assertCount(1, $fast);
        $this->assertSame('Filter Udara Fast', $fast->first()->name);
        $this->assertEquals(6.0, $fast->first()->total_sold); // 4 from WO + 2 from Sales
        $this->assertEquals(300000.0, $fast->first()->total_revenue);
    }
}
