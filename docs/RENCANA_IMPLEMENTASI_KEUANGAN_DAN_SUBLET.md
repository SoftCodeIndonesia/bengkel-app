# Rencana Implementasi: Keuangan 1 Pintu, Pembayaran Bertahap, dan Fitur Sublet

> Dokumen rencana eksekusi teknis bertahap untuk aplikasi **bengkel-app** (Laravel 10).
> Referensi desain & aturan bisnis: [KONSEP_BARU_KEUANGAN_DAN_SUBLET.md](./KONSEP_BARU_KEUANGAN_DAN_SUBLET.md)
> Status: **Siap Dieksekusi (Belum Ada Perubahan Kode)**
> Tanggal: `2026-12-31`

---

## Ringkasan Urutan Fase

| Fase | Fokus | Output Utama | Test / Gate |
|---|---|---|---|
| **Fase 0** | Persiapan & Baseline | Commit baseline bugfix + branch `feat/finance-v2-sublet` | `git status` bersih & strategi ENUM MySQL siap |
| **Fase 1** | Pondasi DB, Model, & Core Services | 6 migrasi, 5 model baru, update 4 model, 2 domain service | `FinanceCoreTest` lulus |
| **Fase 2** | Supplier (Tipe) & Sublet di WO | Filter tipe supplier, CRUD & kalkulasi server-side sublet, print customer aman | `SubletTest` / feature test WO lulus |
| **Fase 3** | Upgrade Invoice (`CASH`/`TEMPO`/`BERTAHAP`) | Skema bayar + builder termin dinamis + matikan status manual | Feature test Invoice & print lulus |
| **Fase 4** | Modul Tagihan (`Bills`) & Pembersihan PO | CRUD Bill PO/multi-sublet, anti double-billing, status PO operasional | `BillTest` lulus |
| **Fase 5** | Modul 1 Pintu `Cash IN / OUT` & Sidebar | `CashTransactionController`, form dinamis, lebur `expenses`, redirect route lama | Feature test E2E Cash IN/OUT lulus |
| **Fase 6** | Laporan Keuangan, Excel, Backfill & Cutover | `ReportController` 1 pintu, 4 sheet Excel, `finance:backfill-v2`, rekonsiliasi | Rekonsiliasi selisih `0` & semua test lulus |

---

## Fase 0 — Persiapan & Pengamanan Baseline

- [ ] Commit perubahan baseline saat ini di branch `master` (5 perbaikan bug + `tests/Feature/WorkshopBugFixesTest.php` + dokumen konsep di `docs/`). Jangan ikut men-stage `.playwright-mcp/`.
- [ ] Buat branch kerja baru:
  ```bash
  git checkout -b feat/finance-v2-sublet
  ```
- [ ] Pastikan backup database produksi/staging tersedia (`mysqldump`) sebelum nantinya menjalankan migrasi atau backfill.
- [ ] **Strategi MySQL `ENUM` → `VARCHAR(30)`**:
  - Kolom `invoices.status` dan `purchases.status` saat ini bertipe `ENUM` di MySQL.
  - Migrasi harus mendeteksi driver (`DB::getDriverName() === 'mysql'`) untuk menjalankan `ALTER TABLE ... MODIFY` ke `VARCHAR(30)` sehingga aman di MySQL produksi maupun SQLite `:memory:` saat automated testing.

---

## Fase 1 — Pondasi Database, Model, & Core Services

### 1.1 Migrasi Database (Non-Destruktif)
Buat 6 file migrasi baru di `database/migrations/`:

- [ ] `add_type_to_suppliers_table.php`
  - Tambah `type` (`string(20)`, default `'sparepart'`, indexed).
  - Nilai valid: `sparepart`, `sublet`, `both`.
- [ ] `upgrade_invoices_for_payment_types.php`
  - Ubah `invoices.status` ke `VARCHAR(30)` (default `'unpaid'`).
  - Tambah `payment_type` (`string(20)`, default `'cash'`).
  - Tambah `due_date` (`date`, nullable).
  - Tambah `paid_amount` (`decimal(15,2)`, default `0`).
  - Tambah composite index `['tipe', 'status', 'due_date']`.
- [ ] `expand_purchases_status_column.php`
  - Ubah `purchases.status` ke `VARCHAR(30)` (default `'draft'`) agar menampung status operasional (`draft`, `ordered`, `received`, `cancelled`) dan nilai lama (`unpaid`, `paid`) selama proses backfill.
- [ ] `create_job_order_sublets_table.php`
  - Kolom: `id`, `job_order_id` (FK `job_orders` cascade), `supplier_id` (FK `suppliers`), `service_name`, `description` (nullable), `quantity` (`decimal(10,2)` default `1`), `vendor_cost` (`decimal(15,2)`), `vendor_total` (`decimal(15,2)`), `markup_type` (`string(20)` default `'nominal'`), `markup_value` (`decimal(15,2)`), `selling_price` (`decimal(15,2)`), `profit` (`decimal(15,2)`), `status` (`string(20)` default `'pending'`), `timestamps`, `softDeletes`.
  - Index: `['job_order_id', 'status']`, `['supplier_id', 'status']`.
- [ ] `create_bills_and_bill_items_tables.php`
  - `bills`: `id`, `bill_number` (unique), `source_type` (`string(20)`), `supplier_id` (FK `suppliers`), `supplier_invoice_number` (nullable), `bill_date` (`date`), `due_date` (`date` nullable), `payment_type` (`string(20)` default `'cash'`), `total` (`decimal(15,2)`), `paid_amount` (`decimal(15,2)` default `0`), `status` (`string(20)` default `'unpaid'`), `notes` (nullable), `attachment` (nullable), `original_filename` (nullable), `created_by` (FK `users` nullable), `timestamps`, `softDeletes`.
  - Index `bills`: `['source_type', 'status', 'due_date']`, `supplier_id`.
  - `bill_items`: `id`, `bill_id` (FK `bills` cascade), `item_type` (`string(20)`), `item_id` (`unsignedBigInteger`), `description`, `amount` (`decimal(15,2)`), `timestamps`.
  - Index `bill_items`: `['item_type', 'item_id']`.
- [ ] `create_payment_terms_and_cash_transactions_tables.php`
  - `payment_terms`: `id`, `payable_type` (`string(20)`), `payable_id` (`unsignedBigInteger`), `sequence` (`unsignedSmallInteger`), `name`, `amount` (`decimal(15,2)`), `paid_amount` (`decimal(15,2)` default `0`), `due_date` (`date` nullable), `status` (`string(20)` default `'unpaid'`), `timestamps`.
  - Index `payment_terms`: `['payable_type', 'payable_id', 'sequence']`.
  - `cash_transactions`: `id`, `transaction_number` (unique), `type` (`string(10)` — `in`/`out`), `transaction_date` (`date`), `payment_method` (`string(20)` default `'cash'`), `amount` (`decimal(15,2)`), `reference_type` (`string(20)` nullable), `reference_id` (`unsignedBigInteger` nullable), `payment_term_id` (FK `payment_terms` nullable), `expense_category_id` (FK `expense_categories` nullable), `description` (nullable), `attachment` (nullable), `original_filename` (nullable), `recorded_by` (FK `users` nullable), `legacy_source` (`string` nullable unique), `timestamps`, `softDeletes`.
  - Index `cash_transactions`: `['type', 'transaction_date']`, `['reference_type', 'reference_id']`.

### 1.2 Morph Map & Model Eloquent
- [ ] `app/Providers/AppServiceProvider.php`: daftarkan `Relation::morphMap()`:
  ```php
  Relation::morphMap([
      'invoice' => Invoice::class,
      'bill' => Bill::class,
      'purchase' => Purchase::class,
      'sublet' => JobOrderSublet::class,
  ]);
  ```
- [ ] Buat 5 model baru di `app/Models/`:
  - `JobOrderSublet.php`: relasi `jobOrder()`, `supplier()`, `activeBillItem()`, helper `calculatePricing(...)`, method `isBilled(): bool`.
  - `Bill.php`: `SoftDeletes`, relasi `supplier()`, `items()`, `paymentTerms()`, `cashTransactions()`, accessor `remaining_amount`, auto-generate `bill_number` (`BILL/dd/mm/yy/0001`).
  - `BillItem.php`: relasi `bill()`, `item()` (`morphTo`).
  - `PaymentTerm.php`: relasi `payable()` (`morphTo`), `cashTransactions()`, accessor `remaining_amount`.
  - `CashTransaction.php`: `SoftDeletes`, relasi `reference()` (`morphTo`), `paymentTerm()`, `expenseCategory()`, `recorder()`, auto-generate `transaction_number` (`CIN/dd/mm/yy/0001` atau `COUT/dd/mm/yy/0001`).
- [ ] Perbarui 4 model lama:
  - `app/Models/Supplier.php`: tambah `'type'` ke `$fillable`, scope `scopeSparepart()`, `scopeSublet()`, relasi `sublets()` dan `bills()`.
  - `app/Models/Invoice.php`: tambah `'payment_type'`, `'due_date'`, `'paid_amount'` ke `$fillable` dan `$casts`, relasi `paymentTerms()` dan `cashTransactions()`, accessor `remaining_amount`, helper `hasPayments(): bool`.
  - `app/Models/JobOrder.php`: tambah relasi `sublets()`, update `recalculateTotals()` agar menjumlahkan `orderItems.price_after_diskon` + `sublets.selling_price` (kecuali sublet berstatus `cancelled`).
  - `app/Models/Purchase.php`: tambah relasi `activeBillItem()`, update `$statusText` & `$statusColors` untuk `draft`, `ordered`, `received`, `cancelled` (+ fallback kompatibel sementara untuk `unpaid`/`paid`).

### 1.3 Core Domain Services
- [ ] `app/Services/PaymentTermService.php`
  - `syncTerms(Model $payable, string $paymentType, float $total, array $terms = []): void`
  - Validasi untuk `installment`:
    - Minimal 2 baris termin.
    - Setiap `name` wajib diisi (non-empty string) dan `amount > 0`.
    - `abs(SUM(terms.amount) - $total) <= 0.01`.
  - Blokir perubahan struktur termin jika `$payable->paid_amount > 0`.
  - Hapus termin lama saat beralih dari `installment` ke `cash`/`tempo` (selama `paid_amount == 0`).
- [ ] `app/Services/CashTransactionService.php`
  - Satu-satunya pintu mutasi kas (wajib di dalam `DB::transaction()` + `lockForUpdate()` pada dokumen induk dan termin):
    - `recordCashIn(array $data): CashTransaction` — wajib `reference_type = 'invoice'`, tolak `expense_category_id`.
    - `recordCashOut(array $data): CashTransaction` — mode Bill (`reference_type = 'bill'`) atau mode Non-Referensi (`reference_type = null`, wajib `expense_category_id` & `description`).
    - `deleteTransaction(CashTransaction $transaction): void` — soft delete lalu hitung ulang dokumen induk & termin.
    - `recalculatePayableStatus(Model $payable, ?PaymentTerm $term = null): void` — sinkronisasi `paid_amount` dan `status` (`unpaid` / `partial` / `paid`) dari `SUM(cash_transactions.amount)` aktif.
  - Anti over-payment guard (`amount <= remaining_amount` pada termin maupun dokumen induk).

### 1.4 Verifikasi Fase 1
- [ ] Buat `tests/Feature/FinanceCoreTest.php` (SQLite `:memory:` terisolasi):
  - Test `PaymentTermService` validasi `< 2` termin, nama kosong, selisih nominal, simpan 3 termin (`DP`, `Progress 50%`, `Pelunasan`).
  - Test `CashTransactionService` untuk Cash IN bertahap (status `unpaid` → `partial` → `paid`), Cash OUT Bill, Cash OUT non-referensi, anti over-payment, dan rollback status saat transaksi kas dihapus.
- [ ] Jalankan `php artisan test tests/Feature/FinanceCoreTest.php`.

---

## Fase 2 — Master Supplier (Tipe) & Fitur Jasa Sublet di WO

### 2.1 Master Supplier & API Filter
- [ ] `app/Http/Controllers/SupplierController.php`:
  - Validasi `type` (`required|in:sparepart,sublet,both`) pada `store()`, `update()`, dan `quickCreate()` (default `'sparepart'` jika kosong pada quick create).
  - Tambahkan filter `?type=` dan kolom badge tipe pada `data()`.
- [ ] `app/Http/Controllers/Api/SupplierController.php`:
  - Dukung query parameter `?type=` (mis. `type=sublet` mengembalikan supplier bertipe `sublet` atau `both`; `type=sparepart` mengembalikan `sparepart` atau `both`).
- [ ] Blade views `resources/views/suppliers/`:
  - `index.blade.php`: tambah kolom `Tipe` dan dropdown filter tipe.
  - `create.blade.php` & `edit.blade.php`: tambah input select `Tipe Supplier` (`Sparepart`, `Vendor Sublet`, `Keduanya`).

### 2.2 Jasa Sublet di Work Order
- [ ] Buat `app/Http/Controllers/JobOrderSubletController.php` + routes di `routes/web.php` (middleware `permission:manage workshop`):
  - `POST /job-orders/{jobOrder}/sublets` (`job-orders.sublets.store`)
  - `PUT /job-order-sublets/{sublet}` (`job-order-sublets.update`)
  - `DELETE /job-order-sublets/{sublet}` (`job-order-sublets.destroy`)
- [ ] Perbarui `app/Http/Controllers/JobOrderController.php`:
  - Terima array opsional `sublets[]` pada `store()` dan `update()` (mendukung prefix `delete_` seperti `items[]` dan `breakdowns[]`).
  - Hitung `vendor_total`, `selling_price`, dan `profit` **di sisi server** (abaikan kalkulasi client).
  - Tambahkan `selling_price` sublet non-`cancelled` ke `subtotal` dan `total` WO.
  - Jaga integritas: WO `completed`/`cancelled` tetap terkunci; sublet yang sudah `isBilled()` tidak boleh diubah `supplier_id`, `quantity`, `vendor_cost`, atau dihapus.
  - Eager-load `sublets.supplier` & `sublets.activeBillItem.bill` pada `show()`, `edit()`, dan `print()`.
- [ ] Perbarui views WO:
  - `resources/views/job-orders/create.blade.php` & `edit.blade.php`: seksi dinamis **Jasa Sublet** (dropdown Vendor Sublet, Nama Jasa, Qty, Harga Modal Vendor, Jenis Markup `Rp`/`%`, Nilai Markup → live preview Harga Jual & Profit Bengkel → otomatis dijumlahkan ke Grand Total WO).
  - `resources/views/job-orders/show.blade.php`: tabel internal **Jasa Sublet** (menampilkan Vendor, Nama Jasa, Qty, Modal Vendor, Markup, Harga Jual, Profit, Status Tagihan) + tombol **"Buat Tagihan Sublet"** menuju `bills.create-from-sublets` untuk sublet yang belum ditagih.
  - `resources/views/job-orders/print.blade.php`: tampilkan baris Sublet **hanya `service_name`, `quantity`, kategori `Jasa Sublet`, dan `selling_price`** (**tidak boleh** menampilkan `vendor_cost`, `markup`, atau `profit`).
- [ ] Perbarui `routes/api.php`:
  - Endpoint `/invoice-references/{tipe}/{id}` dan `/invoice-reference/search` untuk `tipe = services` wajib eager-load `sublets` agar form Invoice menampilkan item & total WO lengkap termasuk sublet.

### 2.3 Verifikasi Fase 2
- [ ] Buat/lengkapi test: kalkulasi markup nominal & persentase, total WO = sparepart + jasa + sublet, print WO bebas kata/angka modal vendor & profit, blokir ubah/hapus sublet yang sudah memiliki `Bill` aktif.

---

## Fase 3 — Upgrade Invoice (`CASH`, `TEMPO`, `BERTAHAP`)

### 3.1 Komponen Reusable Termin Pembayaran
- [ ] Buat `resources/views/components/payment-terms-builder.blade.php` (dipakai bersama oleh form Invoice dan Bill):
  - Dropdown `payment_type`: `Cash`, `Tempo`, `Bertahap`.
  - Input `due_date` (wajib tampil saat `Tempo`).
  - Saat `Bertahap`:
    - Input **Jumlah Tahapan** (angka `>= 2`, contoh `3`).
    - Auto-generate baris dinamis: **Nama Pembayaran** (placeholder `DP`, `Progress 50%`, `Pelunasan`), **Nominal (`amount`)**, dan **Jatuh Tempo (opsional)**.
    - Pertahankan nilai baris lama saat jumlah tahapan berubah (atau saat validasi gagal via `old()`).
    - Ringkasan live: `Total Tagihan`, `Total Tahapan`, `Selisih` (indikator merah jika selisih ≠ 0, hijau jika valid).

### 3.2 Controller & Views Invoice
- [ ] `app/Http/Controllers/InvoiceController.php`:
  - `store()` & `update()`:
    - Ganti input `status` manual dengan `payment_type` (`cash|tempo|installment`), `due_date` (`required_if:payment_type,tempo`), `terms[]` (`required_if:payment_type,installment`).
    - Hitung total server-side dari `Sales::total` atau `JobOrder::total` (dikurangi `diskon_value` invoice bila ada).
    - Panggil `PaymentTermService::syncTerms(...)`.
    - Opsi `pay_now` + `payment_method` khusus `payment_type = cash` saat `store()`: bila dicentang, langsung panggil `CashTransactionService::recordCashIn()` di dalam `DB::transaction()`.
  - `status()` (`PUT invoices/status/{id}`): blokir / redirect error agar perubahan lunas hanya lewat `Cash IN`.
  - `edit()`, `update()`, `destroy()`: blokir edit struktur pembayaran dan hapus jika `$invoice->hasPayments()` (`paid_amount > 0` atau ada `cash_transactions` aktif).
  - `index()` DataTables: tambah kolom `Tipe Bayar`, `Terbayar`, `Sisa`, `Jatuh Tempo`, dan badge `Unpaid` / `Partial` / `Paid`.
  - `show()` & `print()`: eager-load `paymentTerms`, `cashTransactions`, dan untuk `services` ikut load `orderItems.product` + `sublets`.
- [ ] Views Invoice (`resources/views/invoices/`):
  - `create.blade.php` & `createFrom.blade.php`: perbaiki bug `value="date('Y-d-')"`, pasang `<x-payment-terms-builder />`, opsi centang *"Langsung Catat Cash IN (Lunas)"* untuk tipe `cash`, dan render item sublet (`selling_price`) pada preview WO.
  - `edit.blade.php`: pasang `<x-payment-terms-builder />` dengan data termin existing (`paid_amount == 0`).
  - `show.blade.php`: hapus tombol manual *"Tandai sebagai Lunas"*, ganti dengan tombol **"Catat Cash IN"** (link ke `cash-transactions.create?type=in&invoice_id={id}` selama status ≠ `paid`), tampilkan tabel **Jadwal Tahapan Pembayaran** & **Riwayat Cash IN**, serta item Sublet (`selling_price`).
  - `print.blade.php`: tampilkan baris Sublet (`selling_price` saja — tanpa modal/markup/profit), info metode bayar (`CASH`/`TEMPO`/`BERTAHAP`), jatuh tempo, dan ringkasan tabel termin jika `installment`.

### 3.3 Verifikasi Fase 3
- [ ] Test create Invoice `cash` (tanpa & dengan `pay_now`), `tempo` (wajib `due_date`), `installment` (validasi total 3 termin == total invoice).
- [ ] Test blokir endpoint `PUT invoices/status/{id}`, blokir edit/delete saat `partial` atau `paid`, dan print Invoice tidak menampilkan `vendor_cost`/`profit`.

---

## Fase 4 — Modul Tagihan (`Bills`) untuk PO & Sublet + Pembersihan PO

### 4.1 Controller & Routes Tagihan (`Bills`)
- [ ] Buat `app/Http/Controllers/BillController.php` + daftarkan route di `routes/web.php` (dalam middleware `permission:manage finance`):
  - `Route::resource('bills', BillController::class)`
  - `GET /bills/create-from-purchase/{purchase}` (`bills.create-from-purchase`)
  - `GET /bills/create-from-sublets` (`bills.create-from-sublets`)
  - `GET /bills/unbilled-sublets/{supplier}` (`bills.unbilled-sublets` — JSON daftar item sublet belum ditagih milik vendor tersebut)
- [ ] Logika bisnis `BillController`:
  - `index()`: DataTables dengan filter `source_type` (`purchase`/`sublet`), `status` (`unpaid`/`partial`/`paid`), `supplier_id`, dan `overdue`.
  - `store()`:
    - Jika `source_type = 'purchase'`: wajib 1 `purchase_id` yang belum punya `bill_items` aktif; `total = purchase.total`.
    - Jika `source_type = 'sublet'`: terima array `sublet_ids[]` (`>= 1`), semua wajib milik `supplier_id` yang sama, status ≠ `cancelled`, dan belum punya `bill_items` aktif; `total = SUM(vendor_total)`.
    - Simpan `Bill`, `BillItem[]`, panggil `PaymentTermService::syncTerms(...)`, dan dukung opsi `pay_now` khusus `cash` → `CashTransactionService::recordCashOut()`.
  - `edit()`, `update()`, `destroy()`: blokir jika `$bill->hasPayments()` (`paid_amount > 0`).

### 4.2 Views Tagihan (`Bills`)
- [ ] Buat `resources/views/bills/`:
  - `index.blade.php` (filter + tabel DataTables + tombol *"Buat Tagihan"* dropdown PO / Sublet).
  - `create.blade.php` (pilih sumber PO atau Vendor + checklist 1..N Sublet + `<x-payment-terms-builder />` + opsi `pay_now` untuk `cash` + lampiran nota supplier opsional).
  - `edit.blade.php` (edit info tagihan & termin bila `paid_amount == 0`).
  - `show.blade.php` (detail sumber PO/Sublet, jadwal termin, riwayat Cash OUT, tombol **"Catat Cash OUT"** → `cash-transactions.create?type=out&bill_id={id}`, tombol hapus hanya bila `paid_amount == 0`).

### 4.3 Pembersihan PO (`purchases`) ke Data Operasional
- [ ] `app/Http/Controllers/PurchaseController.php`:
  - Ubah validasi `status` ke `in:draft,ordered,received,cancelled`.
  - Hapus kewajiban validasi `payment_date` (karena pembayaran dipindah ke `Bill` → `Cash OUT`).
  - Eager-load `activeBillItem.bill` pada `show()`.
- [ ] Views `resources/views/purchases/`:
  - `create.blade.php` & `edit.blade.php`: dropdown status menjadi `Draft`, `Dipesan (Ordered)`, `Diterima (Received)`, `Dibatalkan (Cancelled)`; sembunyikan/hapus input wajib `payment_date`.
  - `show.blade.php`: tampilkan badge status operasional + tombol **"Buat Tagihan PO"** (menuju `bills.create-from-purchase`) jika belum ditagih, atau link ke `bills.show` jika sudah ditagih.
  - `index.blade.php`: perbarui filter & badge status.

### 4.4 Verifikasi Fase 4
- [ ] Buat `tests/Feature/BillAndSubletTest.php`:
  - Buat Bill dari PO (anti double-billing PO).
  - Buat 1 Bill gabungan 2 item sublet dari vendor sama (lintas WO).
  - Tolak penggabungan sublet dari vendor berbeda & tolak sublet `cancelled` atau sudah ditagih.
  - Uji pembayaran bertahap pada Bill & blokir delete Bill yang sudah dibayar sebagian.

---

## Fase 5 — Modul 1 Pintu `Cash IN / OUT` & Pembaruan Sidebar

### 5.1 Controller & Routes `Cash IN / OUT`
- [ ] Buat `app/Http/Controllers/CashTransactionController.php` + routes di `routes/web.php` (middleware `permission:manage finance`):
  - `Route::resource('cash-transactions', CashTransactionController::class)->only(['index', 'create', 'store', 'show', 'destroy'])`
  - `GET /cash-transactions/references/invoices` (`cash-transactions.references.invoices`) → JSON daftar Invoice `unpaid`/`partial` lengkap dengan `remaining_amount` dan `payment_terms` yang belum `paid`.
  - `GET /cash-transactions/references/bills` (`cash-transactions.references.bills`) → JSON daftar Bill `unpaid`/`partial` lengkap dengan `remaining_amount` dan `payment_terms` yang belum `paid`.
- [ ] `index()`: DataTables + filter (`type`, `start_date`, `end_date`, `payment_method`, `reference_type`, `expense_category_id`) + summary cards (`Total Cash IN`, `Total Cash OUT`, `Net Cash Flow`).
- [ ] `store()`: panggil `CashTransactionService::recordCashIn()` atau `recordCashOut()`; simpan lampiran bukti ke disk `public` (`cash-transactions/`).
- [ ] `destroy()`: panggil `CashTransactionService::deleteTransaction()` sehingga `paid_amount` & `status` termin/Invoice/Bill otomatis kembali turun.

### 5.2 Views `Cash IN / OUT`
- [ ] Buat `resources/views/cash-transactions/`:
  - `index.blade.php`: ringkasan kas, filter lengkap, tabel DataTables, tombol `Catat Cash IN` & `Catat Cash OUT`.
  - `create.blade.php`: mendukung pre-fill via query `?type=in&invoice_id=...` atau `?type=out&bill_id=...`:
    - Jika `type = in`: wajib pilih **Invoice** → bila `installment`, muncul dropdown **Tahapan Pembayaran** yang belum lunas → auto-fill nominal sisa.
    - Jika `type = out`: toggle **Bayar Tagihan (PO / Sublet)** vs **Pengeluaran Operasional (Tanpa Referensi)**:
      - Mode Tagihan: pilih **Bill** → bila `installment`, muncul dropdown **Tahapan Pembayaran** → auto-fill nominal sisa.
      - Mode Tanpa Referensi: wajib pilih **Kategori Pengeluaran** & isi **Keterangan** (mis. *Beli makan siang karyawan*).
  - `show.blade.php`: detail transaksi, link ke dokumen referensi (Invoice/Bill), preview/download lampiran, tombol batal/hapus transaksi.

### 5.3 Peleburan `Data Pengeluaran` & Sidebar
- [ ] `resources/views/components/sidebar.blade.php`:
  - Perbarui submenu **Management Keuangan** menjadi:
    1. `Invoice` (`invoices.index`)
    2. `Tagihan (PO & Sublet)` (`bills.index`)
    3. `Cash IN / OUT` (`cash-transactions.index`)
    4. `Laporan Keuangan` (`reports.profit-loss`)
  - Hapus link `Data Pengeluaran` (`expenses.index`).
  - Perbarui label menu Pembelian menjadi `Data PO Sparepart` & `Data Supplier & Vendor`, dan Penjualan menjadi `Data SO Sparepart`.
- [ ] `routes/web.php`: arahkan route lama `GET /expenses` (redirect `302`) ke `route('cash-transactions.index', ['type' => 'out'])` agar bookmark lama tetap aman.
- [ ] `database/seeders/ExpenseCategoriesTableSeeder.php`: gunakan `firstOrCreate()` dan tambahkan kategori `Konsumsi / Makan Karyawan`.

### 5.4 Verifikasi Fase 5
- [ ] Test E2E alur penuh:
  - WO (+ Sublet) → Invoice Bertahap (3 termin: `DP`, `Progress 50%`, `Pelunasan`) → 3x Cash IN per termin → status berubah `unpaid` → `partial` → `paid`.
  - PO & Sublet → Bill Bertahap → Cash OUT per termin → status berubah `unpaid` → `partial` → `paid`.
  - Cash OUT tanpa referensi (`Konsumsi / Makan Karyawan`).
  - Delete 1 transaksi Cash IN/OUT → verifikasi status termin dan Invoice/Bill kembali `partial`/`unpaid`.

---

## Fase 6 — Laporan Keuangan 1 Pintu, Export Excel, Backfill Command & Cutover

### 6.1 Laporan Keuangan (`ReportController`)
- [ ] Perbarui `app/Http/Controllers/ReportController.php` (`profitLoss()` & `exportExcel()`):
  - **100% Arus Kas dari `cash_transactions`** (filter `transaction_date` dalam rentang `start_date`..`end_date`, `deleted_at IS NULL`):
    - `cashInWo`: `type = 'in'`, referensi `invoice` dengan `tipe = 'services'`.
    - `cashInSo`: `type = 'in'`, referensi `invoice` dengan `tipe = 'sales'`.
    - `cashOutPurchase`: `type = 'out'`, referensi `bill` dengan `source_type = 'purchase'`.
    - `cashOutSublet`: `type = 'out'`, referensi `bill` dengan `source_type = 'sublet'`.
    - `cashOutOperational`: `type = 'out'`, `reference_type IS NULL` (termasuk breakdown per `expense_category_id`).
    - `netCashFlow = totalCashIn - totalCashOut`.
  - **Grafik Trend 30 Hari**: harian langsung dari `cash_transactions` (`in`, `out`, `in - out`).
  - **Monitoring Piutang (AR) & Utang (AP)**:
    - Total sisa tagihan `invoices` (`unpaid`/`partial`) + jumlah/nominal jatuh tempo (cek `invoices.due_date` dan `payment_terms.due_date`).
    - Total sisa tagihan `bills` (`unpaid`/`partial`) + jumlah/nominal jatuh tempo (terpisah PO & Sublet).
  - **Rekap Profit Sublet**: total `selling_price`, `vendor_total`, dan `profit` dari `job_order_sublets` non-`cancelled` dalam periode filter.
- [ ] Perbarui `resources/views/report/profit-loss.blade.php` untuk menampilkan seluruh ringkasan di atas.
- [ ] Perbarui `app/Exports/Report.php` dengan 4 sheet baru di `app/Exports/`:
  - `CashInSheet.php` (No. Transaksi, Tanggal, No. Invoice, Sumber WO/SO, Tahapan Termin, Customer, Metode, Nominal).
  - `CashOutSheet.php` (No. Transaksi, Tanggal, Sumber Bill PO/Sublet atau Kategori Operasional, Supplier/Vendor, Tahapan Termin, Metode, Nominal).
  - `ReceivablePayableSheet.php` (Jenis AR/AP, No. Dokumen, Pihak Terkait, Tipe Bayar, Termin, Jatuh Tempo, Sisa Tagihan, Status Overdue).
  - `SubletProfitSheet.php` (No. WO, Vendor, Jasa Sublet, Modal Vendor, Harga Jual, Profit Bengkel).
- [ ] Pastikan `ReminderController` tetap berjalan tanpa perubahan kontrak (hanya mengambil Invoice `services` berstatus `paid` dengan tanggal dari `invoice.date`).

### 6.2 Command Backfill Idempotent (`finance:backfill-v2`)
- [ ] Buat `app/Console/Commands/BackfillFinanceV2.php`:
  - Signature: `php artisan finance:backfill-v2 {--dry-run} {--convert-purchase-status}`.
  - `--dry-run`: hitung & cetak tabel preview jumlah record serta total nominal tanpa menulis ke DB.
  - Backfill di dalam `DB::transaction()` (saat bukan dry-run):
    1. `suppliers`: pastikan `type` terisi (`'sparepart'` bila null/kosong).
    2. `invoices`:
       - `status = 'paid'` → set `payment_type = 'cash'`, `paid_amount = total`; buat `cash_transactions` (`type = 'in'`, `reference_type = 'invoice'`, `transaction_date = invoice.date`, `payment_method = 'cash'`, `amount = total`, `legacy_source = 'invoice:{id}'`).
       - `status = 'unpaid'` → set `payment_type = 'cash'`, `paid_amount = 0`.
    3. `purchases` (`status IN ('unpaid', 'paid')`):
       - Buat `bills` (`source_type = 'purchase'`, `bill_date = purchase_date`, `supplier_id`, `supplier_invoice_number = invoice_number`, `total`, `payment_type = 'cash'`) + `bill_items` (`item_type = 'purchase'`, `item_id = purchase.id`).
       - Khusus `status = 'paid'`: buat `cash_transactions` (`type = 'out'`, `reference_type = 'bill'`, `transaction_date = payment_date ?? purchase_date`, `payment_method = 'cash'`, `amount = total`, `legacy_source = 'purchase:{id}'`), set `bills.paid_amount = total`, `bills.status = 'paid'`.
    4. `expenses` (`deleted_at IS NULL`):
       - Buat `cash_transactions` (`type = 'out'`, `reference_type = null`, `expense_category_id`, `transaction_date = date`, `payment_method`, `amount`, `description`, `recorded_by`, `legacy_source = 'expense:{id}'`).
  - **Rekonsiliasi Otomatis** (cetak hasil perbandingan):
    - `SUM(invoices.total WHERE status='paid')` == `SUM(cash_transactions.amount WHERE type='in' AND legacy_source LIKE 'invoice:%')`
    - `SUM(purchases.total WHERE status='paid')` == `SUM(cash_transactions.amount WHERE type='out' AND legacy_source LIKE 'purchase:%')`
    - `SUM(expenses.amount WHERE deleted_at IS NULL)` == `SUM(cash_transactions.amount WHERE type='out' AND legacy_source LIKE 'expense:%')`
    - `COUNT` idempotency check (eksekusi ke-2 wajib menghasilkan `0` record baru).
  - Flag `--convert-purchase-status`: jalankan **hanya jika rekonsiliasi 100% MATCH** — ubah `purchases.status` dari `unpaid`/`paid` menjadi `received` (`draft` tetap `draft`).

### 6.3 Verifikasi Akhir & Cutover Produksi
- [ ] Jalankan syntax check & Blade compile check:
  ```bash
  find app -name '*.php' -exec php -l {} \;
  php artisan view:cache && php artisan view:clear
  ```
- [ ] Jalankan seluruh test suite terisolasi SQLite `:memory:`:
  - `WorkshopBugFixesTest`
  - `FinanceCoreTest`
  - `BillAndSubletTest`
  - `CashFlowAndReportTest`
  - `BackfillFinanceV2Test`
- [ ] Uji coba migrasi + `php artisan finance:backfill-v2 --dry-run` + eksekusi penuh + eksekusi ke-2 (uji idempotency) pada database staging hasil restore `bengkel_2026-10-25.sql`.
- [ ] Urutan cutover di produksi:
  1. Backup DB produksi (`mysqldump`).
  2. Aktifkan mode maintenance (`php artisan down`).
  3. Deploy kode & jalankan `php artisan migrate --force`.
  4. Jalankan `php artisan db:seed --class=ExpenseCategoriesTableSeeder --force`.
  5. Jalankan `php artisan finance:backfill-v2 --dry-run` → audit hasil.
  6. Jalankan `php artisan finance:backfill-v2 --convert-purchase-status` → pastikan semua rekonsiliasi `MATCH (selisih = 0)`.
  7. Clear cache (`optimize:clear`) & matikan mode maintenance (`php artisan up`).

---

## Risiko, Pitfall & Rencana Rollback

| Risiko / Pitfall | Mitigasi |
|---|---|
| `phpunit.xml` tidak mengaktifkan SQLite `:memory:` secara default | Semua test baru wajib memaksa `Config::set('database.default', 'sqlite')` + `:memory:` di `setUp()`, jangan pernah menjalankan `RefreshDatabase` ke DB `.env` MySQL. |
| `CustomerVehicle` extends `Pivot` (`incrementing = false`) | Saat membuat record di test atau code, selalu re-fetch `CustomerVehicle::where(...)->firstOrFail()` untuk mendapatkan `id`. |
| `Invoice::reference()` mengembalikan relasi kondisional `tipe` | Untuk query dengan eager loading (`with(...)`) atau `whereHas(...)`, gunakan relasi eksplisit `jobOrder()` (sudah ada) dan pertimbangkan `sale()` bila diperlukan untuk `tipe = 'sales'`. |
| Pembulatan nominal pecahan pada termin bertahap | Gunakan tipe `decimal(15,2)` di semua kolom uang dan toleransi perbandingan `<= 0.01` saat validasi `SUM(terms.amount) == total`. |
| Data lama tidak cocok saat backfill | Gunakan `--dry-run` lebih dulu dan biarkan tabel `expenses` tetap utuh sebagai arsip read-only. |
| Perlu rollback setelah cutover | Karena migrasi bersifat non-destruktif dan `expenses` tidak dihapus, rollback darurat dapat dilakukan dengan restore kode sebelumnya + restore backup `mysqldump` bila diperlukan. |
