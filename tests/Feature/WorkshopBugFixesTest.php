<?php

namespace Tests\Feature;

use App\Models\Bill;
use App\Models\Breakdown;
use App\Models\CashTransaction;
use App\Models\Customer;
use App\Models\CustomerVehicle;
use App\Models\Invoice;
use App\Models\JobOrder;
use App\Models\JobOrderSublet;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\Purchase;
use App\Models\Supplier;
use App\Models\User;
use App\Models\Vehicle;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Schema;
use Spatie\Permission\Middleware\PermissionMiddleware;
use Tests\TestCase;

class WorkshopBugFixesTest extends TestCase
{
    private User $user;
    private Customer $customer;
    private CustomerVehicle $customerVehicle;
    private Product $sparepart;

    protected function setUp(): void
    {
        parent::setUp();

        // Always isolate tests on an in-memory SQLite database.
        Config::set('database.default', 'sqlite');
        Config::set('database.connections.sqlite.database', ':memory:');
        Config::set('database.connections.sqlite.foreign_key_constraints', false);
        DB::purge('sqlite');
        DB::reconnect('sqlite');

        $this->createSchema();
        $this->withoutMiddleware(PermissionMiddleware::class);
        Gate::before(fn () => true);

        $this->user = User::create([
            'name' => 'Admin Test',
            'email' => 'admin@example.com',
            'password' => bcrypt('password'),
        ]);
        $this->actingAs($this->user);

        $this->customer = Customer::create([
            'name' => 'Budi Santoso',
            'email' => 'budi@example.com',
            'phone' => '081234567890',
            'address' => 'Jl. Melati No. 1',
        ]);

        $vehicle = Vehicle::create([
            'merk' => 'Toyota',
            'tipe' => 'Avanza',
            'no_pol' => 'B1234XYZ',
        ]);

        CustomerVehicle::create([
            'customer_id' => $this->customer->id,
            'vehicle_id' => $vehicle->id,
        ]);
        $this->customerVehicle = CustomerVehicle::where('customer_id', $this->customer->id)
            ->where('vehicle_id', $vehicle->id)
            ->firstOrFail();

        $this->sparepart = Product::create([
            'name' => 'Oli Mesin',
            'tipe' => 'barang',
            'unit_price' => 100000,
            'buying_price' => 70000,
            'stok' => 10,
            'grade' => 'Genuine',
        ]);
    }

    private function createSchema(): void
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

        Schema::create('invoices', function (Blueprint $table) {
            $table->id();
            $table->string('unique_id')->unique();
            $table->string('tipe')->default('services');
            $table->unsignedBigInteger('reference_id');
            $table->unsignedBigInteger('customer_id');
            $table->string('customer_name');
            $table->text('customer_address')->nullable();
            $table->string('status')->default('unpaid');
            $table->string('payment_type', 20)->default('cash');
            $table->date('due_date')->nullable();
            $table->decimal('paid_amount', 15, 2)->default(0);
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

        Schema::create('payment_terms', function (Blueprint $table) {
            $table->id();
            $table->string('payable_type', 20);
            $table->unsignedBigInteger('payable_id');
            $table->unsignedSmallInteger('sequence')->default(1);
            $table->string('name');
            $table->decimal('amount', 15, 2)->default(0);
            $table->decimal('paid_amount', 15, 2)->default(0);
            $table->date('due_date')->nullable();
            $table->string('status', 20)->default('unpaid');
            $table->timestamps();
        });

        Schema::create('cash_transactions', function (Blueprint $table) {
            $table->id();
            $table->string('transaction_number')->unique();
            $table->string('type', 10);
            $table->date('transaction_date');
            $table->string('payment_method', 20)->default('cash');
            $table->decimal('amount', 15, 2)->default(0);
            $table->string('reference_type', 20)->nullable();
            $table->unsignedBigInteger('reference_id')->nullable();
            $table->unsignedBigInteger('payment_term_id')->nullable();
            $table->unsignedBigInteger('expense_category_id')->nullable();
            $table->text('description')->nullable();
            $table->string('attachment')->nullable();
            $table->string('original_filename')->nullable();
            $table->unsignedBigInteger('recorded_by')->nullable();
            $table->string('legacy_source')->nullable()->unique();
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

        Schema::create('suppliers', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('phone');
            $table->string('email')->nullable();
            $table->text('address');
            $table->string('type', 20)->default('sparepart');
            $table->timestamps();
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

        Schema::create('sublet_service_vendors', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('product_id');
            $table->unsignedBigInteger('supplier_id');
            $table->decimal('vendor_cost', 15, 2)->default(0);
            $table->decimal('frt', 10, 2)->default(1);
            $table->decimal('selling_price', 15, 2)->default(0);
            $table->string('notes')->nullable();
            $table->timestamps();
            $table->unique(['product_id', 'supplier_id']);
        });

        Schema::create('bills', function (Blueprint $table) {
            $table->id();
            $table->string('bill_number')->unique();
            $table->string('source_type', 20);
            $table->unsignedBigInteger('supplier_id');
            $table->string('supplier_invoice_number')->nullable();
            $table->date('bill_date');
            $table->date('due_date')->nullable();
            $table->string('payment_type', 20)->default('cash');
            $table->decimal('total', 15, 2)->default(0);
            $table->decimal('paid_amount', 15, 2)->default(0);
            $table->string('status', 20)->default('unpaid');
            $table->text('notes')->nullable();
            $table->string('attachment')->nullable();
            $table->string('original_filename')->nullable();
            $table->unsignedBigInteger('created_by')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('bill_items', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('bill_id');
            $table->string('item_type', 20);
            $table->unsignedBigInteger('item_id');
            $table->string('description');
            $table->decimal('amount', 15, 2)->default(0);
            $table->timestamps();
        });
    }

    private function makeJobOrder(string $status, string $serviceAt = '2026-10-15 09:30:00', ?string $notes = 'Servis Berkala'): JobOrder
    {
        return JobOrder::create([
            'customer_vehicle_id' => $this->customerVehicle->id,
            'km' => 15000,
            'service_at' => $serviceAt,
            'status' => $status,
            'subtotal' => 100000,
            'diskon_unit' => 'nominal',
            'diskon_value' => 0,
            'total' => 100000,
            'notes' => $notes,
        ]);
    }

    private function makeInvoice(string $tipe, int $referenceId, string $status, string $date = '2026-11-20 10:00:00'): Invoice
    {
        return Invoice::create([
            'tipe' => $tipe,
            'reference_id' => $referenceId,
            'customer_id' => $this->customer->id,
            'customer_name' => $this->customer->name,
            'customer_address' => $this->customer->address,
            'status' => $status,
            'subtotal' => 100000,
            'diskon_unit' => 'nominal',
            'diskon_value' => 0,
            'total' => 100000,
            'date' => $date,
        ]);
    }

    public function test_completed_work_order_cannot_be_edited_or_mutated(): void
    {
        $jobOrder = $this->makeJobOrder('completed', '2026-10-15 09:30:00');
        $item = OrderItem::create([
            'order_id' => $jobOrder->id,
            'product_id' => $this->sparepart->id,
            'quantity' => 1,
            'unit_price' => 100000,
            'total_price' => 100000,
            'diskon_value' => 0,
            'price_after_diskon' => 100000,
        ]);
        $breakdown = Breakdown::create([
            'order_id' => $jobOrder->id,
            'name' => 'Ganti Oli',
        ]);

        // edit & update blocked
        $this->get(route('job-orders.edit', $jobOrder->id))
            ->assertRedirect(route('job-orders.show', $jobOrder->id))
            ->assertSessionHas('error');

        $this->put(route('job-orders.update', $jobOrder->id), [
            'customer_vehicle_id' => $this->customerVehicle->id,
            'km' => 99999,
            'service_at' => '2026-12-01T12:00',
            'items' => [['id' => $item->id, 'product_id' => $this->sparepart->id, 'quantity' => 2, 'diskon_value' => 0]],
            'total' => 200000,
        ])
            ->assertRedirect(route('job-orders.show', $jobOrder->id))
            ->assertSessionHas('error');

        $this->assertEquals(15000, $jobOrder->fresh()->km);

        // deleteItems, deleteBreakdowns, deleteProduct blocked
        $this->delete(route('job-orders.delete-items', $jobOrder->id), ['items' => [$item->id]])
            ->assertSessionHas('error');
        $this->assertNotNull(OrderItem::find($item->id));

        $this->delete(route('job-orders.delete-breakdowns', $jobOrder->id), ['breakdowns' => [$breakdown->id]])
            ->assertSessionHas('error');
        $this->assertNotNull(Breakdown::find($breakdown->id));

        $this->get(route('job-orders.deleteProduct', ['id' => $item->id, 'joID' => $jobOrder->id]))
            ->assertRedirect(route('job-orders.show', $jobOrder->id))
            ->assertSessionHas('error');
        $this->assertNotNull(OrderItem::find($item->id));

        // index AJAX hides edit link for completed WO
        $ajaxResponse = $this->getJson(route('job-orders.index', [
            'start_date' => '2026-10-01',
            'end_date' => '2026-10-31',
            'columns' => [
                ['data' => 'DT_RowIndex', 'name' => 'DT_RowIndex', 'searchable' => 'false', 'orderable' => 'false'],
            ],
            'order' => [['column' => 0, 'dir' => 'desc']],
            'draw' => 1,
            'start' => 0,
            'length' => 10,
        ]), ['X-Requested-With' => 'XMLHttpRequest']);

        $ajaxResponse->assertOk();
        $actionHtml = $ajaxResponse->json('data.0.action');
        $this->assertIsString($actionHtml, json_encode($ajaxResponse->json()));
        $this->assertStringNotContainsString(route('job-orders.edit', $jobOrder->id), $actionHtml);

        // show hides delete checkboxes & buttons for completed WO
        $showResponse = $this->get(route('job-orders.show', $jobOrder->id));
        $showResponse->assertOk();
        $showResponse->assertDontSee('id="delete-selected"', false);
        $showResponse->assertDontSee('id="delete-selected-breakdowns"', false);
        $showResponse->assertDontSee('class="item-checkbox', false);
        $showResponse->assertDontSee('class="breakdown-checkbox', false);
    }

    public function test_paid_invoice_cannot_be_deleted_but_unpaid_can(): void
    {
        $jobOrder = $this->makeJobOrder('completed');
        $paidInvoice = $this->makeInvoice('services', $jobOrder->id, 'paid');
        $unpaidInvoice = $this->makeInvoice('services', $jobOrder->id, 'unpaid');

        // Backend blocks deleting paid invoice
        $this->delete(route('invoices.destroy', $paidInvoice->id))
            ->assertSessionHas('error');
        $this->assertNotNull(Invoice::find($paidInvoice->id));

        // Detail view hides delete button for paid invoice
        $this->get(route('invoices.show', $paidInvoice->id))
            ->assertOk()
            ->assertDontSee('name="_method" value="DELETE"', false);

        // Index AJAX hides delete form for paid invoice, shows it for unpaid
        $ajaxResponse = $this->getJson(route('invoices.index', [
            'draw' => 1,
            'start' => 0,
            'length' => 10,
        ]), ['X-Requested-With' => 'XMLHttpRequest']);

        $ajaxResponse->assertOk();
        $rows = collect($ajaxResponse->json('data'))->keyBy('id');
        $this->assertStringNotContainsString('name="_method" value="DELETE"', $rows[$paidInvoice->id]['action']);
        $this->assertStringContainsString('name="_method" value="DELETE"', $rows[$unpaidInvoice->id]['action']);
        $this->assertStringContainsString('action="' . route('invoices.destroy', $unpaidInvoice->id) . '"', $rows[$unpaidInvoice->id]['action']);

        // Unpaid invoice remains deletable
        $this->delete(route('invoices.destroy', $unpaidInvoice->id))
            ->assertRedirect(route('invoices.index'))
            ->assertSessionHas('success');
        $this->assertNull(Invoice::find($unpaidInvoice->id));
    }

    public function test_job_order_edit_preserves_service_at_without_js_overwrite(): void
    {
        $jobOrder = $this->makeJobOrder('draft', '2026-08-21 14:45:00');

        $response = $this->get(route('job-orders.edit', $jobOrder->id));
        $response->assertOk();
        $response->assertSee('value="2026-08-21T14:45"', false);
        $response->assertDontSee("document.getElementById('service_at').value = new Date().toISOString().slice(0, 16);", false);
    }

    public function test_reminders_use_only_paid_service_invoices_and_invoice_date_in_webhook(): void
    {
        Config::set('services.reminder.url', 'https://example.test/webhook');
        Config::set('services.reminder.header_name', 'X-Test-Key');
        Config::set('services.reminder.header_value', 'secret');
        Http::fake(['https://example.test/webhook' => Http::response(['ok' => true], 200)]);

        $jobOrder = $this->makeJobOrder('completed', '2026-10-05 08:00:00', 'Ganti Oli + Tune Up');
        $paidServiceInvoice = $this->makeInvoice('services', $jobOrder->id, 'paid', '2026-11-22 13:00:00');
        $unpaidServiceInvoice = $this->makeInvoice('services', $jobOrder->id, 'unpaid', '2026-11-23 13:00:00');
        $paidSalesInvoice = $this->makeInvoice('sales', 999, 'paid', '2026-11-24 13:00:00');

        // Relation fix check: JobOrder::invoice() finds 'services' invoice
        $this->assertEquals($paidServiceInvoice->id, $jobOrder->invoice()->where('status', 'paid')->first()?->id);

        // Index only shows paid service invoice
        $indexResponse = $this->get(route('reminders.index'));
        $indexResponse->assertOk();
        $indexResponse->assertSee($paidServiceInvoice->unique_id);
        $indexResponse->assertSee('22/11/2026');
        $indexResponse->assertDontSee($unpaidServiceInvoice->unique_id);
        $indexResponse->assertDontSee($paidSalesInvoice->unique_id);

        // Send rejects unpaid and sales invoices
        $this->post(route('reminders.send'), [
            'invoice_ids' => [$unpaidServiceInvoice->id],
            'queue_type' => 'reminder',
        ])->assertSessionHasErrors('invoice_ids.0');

        $this->post(route('reminders.send'), [
            'invoice_ids' => [$paidSalesInvoice->id],
            'queue_type' => 'reminder',
        ])->assertSessionHasErrors('invoice_ids.0');

        // Send accepts paid service invoice and uses invoice.date for tanggal_service
        $this->post(route('reminders.send'), [
            'invoice_ids' => [$paidServiceInvoice->id],
            'queue_type' => 'reminder',
        ])
            ->assertRedirect(route('reminders.index'))
            ->assertSessionHas('success');

        Http::assertSent(function ($request) use ($jobOrder) {
            $data = $request->data();
            $payload = $data['payload'][0] ?? [];

            return $request->url() === 'https://example.test/webhook'
                && $data['type'] === 'Reminder'
                && ($payload['no_wo'] ?? null) === $jobOrder->unique_id
                && ($payload['nama_customer'] ?? null) === 'Budi Santoso'
                && ($payload['whatsapp'] ?? null) === '081234567890'
                && ($payload['kendaraan'] ?? null) === 'Toyota Avanza'
                && ($payload['nomor_polisi'] ?? null) === 'B1234XYZ'
                && ($payload['tanggal_service'] ?? null) === '22/11/2026'
                && ($payload['paket_service'] ?? null) === 'Ganti Oli + Tune Up';
        });
    }

    public function test_draft_and_unpaid_purchases_are_excluded_from_profit_loss_summary_and_chart(): void
    {
        $today = now()->format('Y-m-d');

        Purchase::create([
            'invoice_number' => 'PUR-DRAFT-1',
            'supplier_id' => 1,
            'purchase_date' => $today,
            'total' => 500000,
            'status' => 'draft',
        ]);

        Purchase::create([
            'invoice_number' => 'PUR-ORDERED-1',
            'supplier_id' => 1,
            'purchase_date' => $today,
            'total' => 300000,
            'status' => 'ordered',
        ]);

        Purchase::create([
            'invoice_number' => 'PUR-RECEIVED-UNBILLED-1',
            'supplier_id' => 1,
            'purchase_date' => $today,
            'total' => 250000,
            'status' => 'received',
        ]);

        // Only a paid Bill recorded through Cash OUT enters the Cash Flow report.
        $paidBill = Bill::create([
            'source_type' => 'purchase',
            'supplier_id' => 1,
            'bill_date' => $today,
            'payment_type' => 'cash',
            'total' => 150000,
            'paid_amount' => 150000,
            'status' => 'paid',
        ]);

        CashTransaction::create([
            'type' => 'out',
            'transaction_date' => $today,
            'payment_method' => 'bank_transfer',
            'amount' => 150000,
            'reference_type' => 'bill',
            'reference_id' => $paidBill->id,
            'description' => 'Bayar tagihan PO',
        ]);

        $response = $this->get(route('reports.profit-loss', [
            'start_date' => $today,
            'end_date' => $today,
        ]));

        $response->assertOk();
        $this->assertEquals(150000, $response->viewData('purchaseExpenses'));
        $this->assertEquals(150000, $response->viewData('totalExpenses'));

        $expenseData = $response->viewData('expenseData');
        $this->assertNotEmpty($expenseData);
        $this->assertEquals(150000, end($expenseData));
    }

    public function test_job_order_show_sublet_table_uses_vendor_label_and_hides_markup_column(): void
    {
        $vendor = Supplier::create([
            'name' => 'Vendor Bubut Jaya',
            'phone' => '08111111111',
            'address' => 'Bandung',
            'type' => 'sublet',
        ]);

        $jobOrder = $this->makeJobOrder('progress');
        JobOrderSublet::create([
            'job_order_id' => $jobOrder->id,
            'supplier_id' => $vendor->id,
            'service_name' => 'Bubut Disc Brake',
            'quantity' => 1,
            'vendor_cost' => 100000,
            'vendor_total' => 100000,
            'markup_type' => 'nominal',
            'markup_value' => 50000,
            'selling_price' => 150000,
            'profit' => 50000,
            'status' => 'pending',
        ]);

        $response = $this->get(route('job-orders.show', $jobOrder->id));
        $response->assertOk();
        $html = $response->getContent();

        $this->assertStringContainsString('>Vendor<', $html);
        $this->assertStringNotContainsString('Modal Vendor', $html);
        $this->assertStringNotContainsString('>Markup<', $html);
        $this->assertStringContainsString('Rp 100.000', $html);
        $this->assertStringContainsString('Rp 150.000', $html);
        $this->assertStringContainsString('Rp 50.000', $html);
    }

    public function test_job_orders_index_splits_active_and_history_tabs_correctly(): void
    {
        $woDraft = $this->makeJobOrder('draft');
        $this->travel(1)->seconds();
        $woProgress = $this->makeJobOrder('progress');
        $this->travel(1)->seconds();
        $woCompletedNoInvoice = $this->makeJobOrder('completed');
        $this->travel(1)->seconds();
        $woCompletedDeletedInvoice = $this->makeJobOrder('completed');
        $deletedInvoice = $this->makeInvoice('services', $woCompletedDeletedInvoice->id, 'unpaid');
        $deletedInvoice->delete();

        $this->travel(1)->seconds();
        $woHistoryUnpaid = $this->makeJobOrder('completed');
        $this->makeInvoice('services', $woHistoryUnpaid->id, 'unpaid');

        $this->travel(1)->seconds();
        $woHistoryPartial = $this->makeJobOrder('completed');
        $this->makeInvoice('services', $woHistoryPartial->id, 'partial');

        $this->travel(1)->seconds();
        $woHistoryPaid = $this->makeJobOrder('completed');
        $this->makeInvoice('services', $woHistoryPaid->id, 'paid');

        // Default page render includes initial tab badges
        $this->get(route('job-orders.index'))
            ->assertOk()
            ->assertSee('WO Aktif')
            ->assertSee('History')
            ->assertViewHas('activeCount', 4)
            ->assertViewHas('historyCount', 3);

        // Active tab (explicit and default)
        $activeResponse = $this->getJson(route('job-orders.index', [
            'start_date' => '2026-10-01',
            'end_date' => '2026-10-31',
            'tab' => 'active',
            'draw' => 1,
            'start' => 0,
            'length' => 25,
        ]), ['X-Requested-With' => 'XMLHttpRequest'])->assertOk();

        $activeIds = collect($activeResponse->json('data'))->pluck('id')->sort()->values()->all();
        $expectedActiveIds = collect([
            $woDraft->id,
            $woProgress->id,
            $woCompletedNoInvoice->id,
            $woCompletedDeletedInvoice->id,
        ])->sort()->values()->all();

        $this->assertSame($expectedActiveIds, $activeIds);
        $this->assertSame(4, $activeResponse->json('active_count'));
        $this->assertSame(3, $activeResponse->json('history_count'));

        // Default (no tab param) matches active tab
        $defaultResponse = $this->getJson(route('job-orders.index', [
            'start_date' => '2026-10-01',
            'end_date' => '2026-10-31',
            'draw' => 1,
            'start' => 0,
            'length' => 25,
        ]), ['X-Requested-With' => 'XMLHttpRequest'])->assertOk();
        $defaultIds = collect($defaultResponse->json('data'))->pluck('id')->sort()->values()->all();
        $this->assertSame($expectedActiveIds, $defaultIds);

        // History tab contains completed WOs with active invoice (unpaid, partial, paid)
        $historyResponse = $this->getJson(route('job-orders.index', [
            'start_date' => '2026-10-01',
            'end_date' => '2026-10-31',
            'tab' => 'history',
            'draw' => 1,
            'start' => 0,
            'length' => 25,
        ]), ['X-Requested-With' => 'XMLHttpRequest'])->assertOk();

        $historyIds = collect($historyResponse->json('data'))->pluck('id')->sort()->values()->all();
        $expectedHistoryIds = collect([
            $woHistoryUnpaid->id,
            $woHistoryPartial->id,
            $woHistoryPaid->id,
        ])->sort()->values()->all();

        $this->assertSame($expectedHistoryIds, $historyIds);
        $this->assertSame(4, $historyResponse->json('active_count'));
        $this->assertSame(3, $historyResponse->json('history_count'));

        $activeRows = collect($activeResponse->json('data'))->keyBy('id');
        $this->assertStringContainsString('Belum Invoice', $activeRows[$woCompletedNoInvoice->id]['invoice_status_badge']);
        $this->assertStringNotContainsString('Invoice:', $activeRows[$woCompletedNoInvoice->id]['status_badge']);

        $historyRows = collect($historyResponse->json('data'))->keyBy('id');
        $this->assertStringContainsString('Unpaid', $historyRows[$woHistoryUnpaid->id]['invoice_status_badge']);
        $this->assertStringContainsString('Partial', $historyRows[$woHistoryPartial->id]['invoice_status_badge']);
        $this->assertStringContainsString('Paid', $historyRows[$woHistoryPaid->id]['invoice_status_badge']);
        $this->assertStringNotContainsString('Invoice:', $historyRows[$woHistoryUnpaid->id]['status_badge']);
        $this->assertStringNotContainsString('Invoice:', $historyRows[$woHistoryPartial->id]['status_badge']);
        $this->assertStringNotContainsString('Invoice:', $historyRows[$woHistoryPaid->id]['status_badge']);
    }
}
