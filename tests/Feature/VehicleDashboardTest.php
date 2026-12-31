<?php

namespace Tests\Feature;

use App\Models\Appointment;
use App\Models\Breakdown;
use App\Models\CashTransaction;
use App\Models\Customer;
use App\Models\CustomerVehicle;
use App\Models\FollowUp;
use App\Models\Invoice;
use App\Models\JobOrder;
use App\Models\JobOrderSublet;
use App\Models\OrderItem;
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

class VehicleDashboardTest extends TestCase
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
            'name' => 'Service Advisor',
            'email' => 'sa@bengkel.test',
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

        Schema::create('suppliers', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('phone')->nullable();
            $table->string('email')->nullable();
            $table->text('address')->nullable();
            $table->string('type', 20)->default('sublet');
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
            $table->string('payment_method', 30)->default('cash');
            $table->decimal('amount', 15, 2)->default(0);
            $table->string('reference_type', 30)->nullable();
            $table->unsignedBigInteger('reference_id')->nullable();
            $table->unsignedBigInteger('payment_term_id')->nullable();
            $table->unsignedBigInteger('expense_category_id')->nullable();
            $table->text('description')->nullable();
            $table->string('attachment')->nullable();
            $table->string('original_filename')->nullable();
            $table->unsignedBigInteger('recorded_by')->nullable();
            $table->string('legacy_source')->nullable();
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
            $table->string('status')->default('pending');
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
    }

    public function test_vehicle_dashboard_displays_full_vehicle_history_and_isolates_other_vehicles(): void
    {
        $customer = Customer::create([
            'name' => 'Budi Santoso',
            'email' => 'budi@example.com',
            'phone' => '081234567890',
            'address' => 'Jakarta Selatan',
        ]);

        $v1 = Vehicle::create([
            'merk' => 'Toyota',
            'tipe' => 'Avanza',
            'no_pol' => 'B 1234 ABC',
        ]);
        $v2 = Vehicle::create([
            'merk' => 'Honda',
            'tipe' => 'Brio',
            'no_pol' => 'B 9999 XYZ',
        ]);

        $cv1Id = DB::table('customer_vehicle')->insertGetId([
            'customer_id' => $customer->id,
            'vehicle_id' => $v1->id,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $cv2Id = DB::table('customer_vehicle')->insertGetId([
            'customer_id' => $customer->id,
            'vehicle_id' => $v2->id,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $cv1 = (object) ['id' => $cv1Id];
        $cv2 = (object) ['id' => $cv2Id];

        $oli = Product::create(['name' => 'Oli Mesin 5W-30', 'tipe' => 'barang', 'grade' => 'Genuine', 'unit_price' => 150000]);
        $jasa = Product::create(['name' => 'Tune Up Mesin', 'tipe' => 'jasa', 'grade' => '-', 'unit_price' => 200000]);
        $secretPart = Product::create(['name' => 'B9999-SECRET-PART', 'tipe' => 'barang', 'grade' => 'OEM 1', 'unit_price' => 500000]);
        $vendor = Supplier::create(['name' => 'Vendor Bubut Internal', 'phone' => '0811111', 'address' => 'Bekasi', 'type' => 'sublet']);

        // Vehicle 1: 2 completed WOs, 1 active WO, 1 estimation
        $wo1 = JobOrder::create([
            'customer_vehicle_id' => $cv1->id,
            'km' => 10000,
            'service_at' => '2026-10-01 09:00:00',
            'status' => 'completed',
            'subtotal' => 350000,
            'total' => 350000,
            'notes' => 'Servis pertama rutin',
        ]);
        OrderItem::create([
            'order_id' => $wo1->id,
            'product_id' => $oli->id,
            'quantity' => 1,
            'unit_price' => 150000,
            'total_price' => 150000,
            'price_after_diskon' => 150000,
        ]);
        OrderItem::create([
            'order_id' => $wo1->id,
            'product_id' => $jasa->id,
            'quantity' => 1,
            'unit_price' => 200000,
            'total_price' => 200000,
            'price_after_diskon' => 200000,
        ]);

        $this->travel(1)->seconds();
        $wo2 = JobOrder::create([
            'customer_vehicle_id' => $cv1->id,
            'km' => 15500,
            'service_at' => '2026-12-20 10:00:00',
            'status' => 'completed',
            'subtotal' => 300000,
            'total' => 300000,
            'notes' => 'Getar saat pengereman',
        ]);
        Breakdown::create(['order_id' => $wo2->id, 'name' => 'Cek rem depan bergetar']);
        JobOrderSublet::create([
            'job_order_id' => $wo2->id,
            'supplier_id' => $vendor->id,
            'service_name' => 'Bubut Piringan Rem',
            'quantity' => 1,
            'vendor_cost' => 180000,
            'vendor_total' => 180000,
            'markup_type' => 'nominal',
            'markup_value' => 120000,
            'selling_price' => 300000,
            'profit' => 120000,
            'status' => 'completed',
        ]);

        $this->travel(1)->seconds();
        $woActive = JobOrder::create([
            'customer_vehicle_id' => $cv1->id,
            'km' => 0,
            'service_at' => '2026-12-30 11:00:00',
            'status' => 'progress',
            'subtotal' => 100000,
            'total' => 100000,
        ]);

        $this->travel(1)->seconds();
        $est = JobOrder::create([
            'customer_vehicle_id' => $cv1->id,
            'km' => 15500,
            'service_at' => '2026-12-21 14:00:00',
            'status' => 'estimation',
            'subtotal' => 800000,
            'total' => 800000,
        ]);
        DB::table('job_orders')->where('id', $est->id)->update(['unique_id' => 'EST/31/12/26/0001']);
        $est->refresh();

        // Invoices for Vehicle 1
        $inv1 = Invoice::create([
            'tipe' => 'services',
            'reference_id' => $wo1->id,
            'customer_id' => $customer->id,
            'customer_name' => $customer->name,
            'status' => 'paid',
            'payment_type' => 'cash',
            'paid_amount' => 350000,
            'subtotal' => 350000,
            'total' => 350000,
            'date' => '2026-10-01',
        ]);
        $tx1 = CashTransaction::create([
            'type' => 'in',
            'transaction_date' => '2026-10-01',
            'payment_method' => 'cash',
            'amount' => 350000,
            'reference_type' => 'invoice',
            'reference_id' => $inv1->id,
            'recorded_by' => $this->user->id,
        ]);

        $inv2 = Invoice::create([
            'tipe' => 'services',
            'reference_id' => $wo2->id,
            'customer_id' => $customer->id,
            'customer_name' => $customer->name,
            'status' => 'partial',
            'payment_type' => 'installment',
            'paid_amount' => 100000,
            'subtotal' => 300000,
            'total' => 300000,
            'date' => '2026-12-20',
        ]);
        $tx2 = CashTransaction::create([
            'type' => 'in',
            'transaction_date' => '2026-12-20',
            'payment_method' => 'bank_transfer',
            'amount' => 100000,
            'reference_type' => 'invoice',
            'reference_id' => $inv2->id,
            'recorded_by' => $this->user->id,
        ]);

        Appointment::create([
            'customer_id' => $customer->id,
            'vehicle_id' => $v1->id,
            'date' => '2027-01-15',
            'time' => '10:00',
            'service_request' => 'Spooring & Balancing',
            'status' => 'scheduled',
            'notes' => 'Bawa pagi',
            'created_by' => $this->user->id,
        ]);

        FollowUp::create([
            'customer_vehicle_id' => $cv1->id,
            'last_service_date' => '2026-12-20',
            'contacted' => true,
            'contact_date' => '2026-12-25',
            'contact_method' => 'whatsapp',
            'response_status' => 'puas',
            'notes' => 'Rem sudah halus kembali',
            'job_order_id' => $wo2->id,
        ]);

        // Vehicle 2: belongs to SAME customer, must NOT leak into Vehicle 1 dashboard
        $this->travel(1)->seconds();
        $woOther = JobOrder::create([
            'customer_vehicle_id' => $cv2->id,
            'km' => 50000,
            'service_at' => '2026-12-28 08:00:00',
            'status' => 'completed',
            'subtotal' => 500000,
            'total' => 500000,
        ]);
        OrderItem::create([
            'order_id' => $woOther->id,
            'product_id' => $secretPart->id,
            'quantity' => 1,
            'unit_price' => 500000,
            'total_price' => 500000,
            'price_after_diskon' => 500000,
        ]);

        $response = $this->get(route('vehicles.show', $v1->id))->assertOk();
        $html = $response->getContent();

        $this->assertStringContainsString('B 1234 ABC', $html);
        $this->assertStringContainsString('15.500 km', $html);
        $this->assertStringContainsString('+5.500 km', $html);
        $this->assertStringContainsString('Oli Mesin 5W-30', $html);
        $this->assertStringContainsString('Tune Up Mesin', $html);
        $this->assertStringContainsString('Bubut Piringan Rem', $html);
        $this->assertStringContainsString('Cek rem depan bergetar', $html);
        $this->assertStringContainsString('Getar saat pengereman', $html);
        $this->assertStringContainsString($woActive->unique_id, $html);
        $this->assertStringContainsString($est->unique_id, $html);
        $this->assertStringContainsString($tx1->transaction_number, $html);
        $this->assertStringContainsString($tx2->transaction_number, $html);
        $this->assertStringContainsString('Spooring &amp; Balancing', $html);
        $this->assertStringContainsString('Rem sudah halus kembali', $html);
        $this->assertStringContainsString('Rp 200.000', $html); // outstanding remaining amount

        // Verify no leakage from Vehicle 2 and no internal vendor cost or print service book
        $this->assertStringNotContainsString($woOther->unique_id, $html);
        $this->assertStringNotContainsString('B9999-SECRET-PART', $html);
        $this->assertStringNotContainsString('Vendor Bubut Internal', $html);
        $this->assertStringNotContainsString('Service Book', $html);
        $this->assertStringNotContainsString('Progres Odometer', $html);
        $this->assertStringNotContainsString('odometerChart', $html);
    }

    public function test_vehicle_search_endpoint_finds_by_plate_and_owner_without_route_conflict(): void
    {
        $customer = Customer::create([
            'name' => 'Rina Kartika',
            'phone' => '081299998888',
            'address' => 'Depok',
        ]);
        $vehicle = Vehicle::create([
            'merk' => 'Mitsubishi',
            'tipe' => 'Xpander',
            'no_pol' => 'B 1234 XYZ',
        ]);
        CustomerVehicle::create(['customer_id' => $customer->id, 'vehicle_id' => $vehicle->id]);

        $byPlate = $this->getJson(route('vehicles.search', ['q' => '1234']))->assertOk();
        $this->assertCount(1, $byPlate->json());
        $this->assertSame('B 1234 XYZ', $byPlate->json('0.no_pol'));
        $this->assertSame(route('vehicles.show', $vehicle->id), $byPlate->json('0.url'));

        $byOwner = $this->getJson(route('vehicles.search', ['q' => 'Rina']))->assertOk();
        $this->assertCount(1, $byOwner->json());
        $this->assertSame('Rina Kartika', $byOwner->json('0.customer_name'));
    }

    public function test_vehicle_dashboard_handles_empty_history_and_missing_customer_gracefully(): void
    {
        $vehicle = Vehicle::create([
            'merk' => 'Suzuki',
            'tipe' => 'Ertiga',
            'no_pol' => 'D 4567 KLM',
        ]);

        $this->get(route('vehicles.show', $vehicle->id))
            ->assertOk()
            ->assertSee('D 4567 KLM')
            ->assertSee('Belum ada data KM')
            ->assertSee('Belum ada riwayat Work Order untuk kendaraan ini.');
    }
}
