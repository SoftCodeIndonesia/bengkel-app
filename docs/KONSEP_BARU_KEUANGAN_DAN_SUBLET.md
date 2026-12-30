# Konsep Baru Keuangan 1 Pintu, Pembayaran Bertahap, dan Fitur Sublet

> Dokumen spesifikasi arsitektur & rencana implementasi untuk aplikasi **bengkel-app** (Laravel 10).
> Status: **Finalisasi Konsep (Belum Ada Perubahan Kode)**
> Tanggal: `2026-12-29`

---

## 1. Ringkasan Eksekutif & Tujuan Perubahan

Saat ini, pencatatan uang masuk dan uang keluar di `bengkel-app` masih tersebar di beberapa tabel dan logika laporan yang berbeda:

- Pendapatan dihitung bercampur antara `invoices` (`status = paid`), `job_orders` (`status = completed`), dan `sales` di `ReportController` (`profitLoss`, grafik harian, dan export Excel).
- Pembayaran ke supplier dicatat langsung sebagai kolom status (`draft` / `unpaid` / `paid`) di tabel `purchases`.
- Pengeluaran operasional dicatat terpisah di tabel `expenses`.
- Status `invoices` dapat diubah menjadi `paid` secara manual tanpa adanya bukti transaksi uang masuk.
- Belum tersedia skema pembayaran **Tempo** maupun **Bertahap (Termin)** dengan rincian nama tahapan & nominal.
- Belum tersedia pencatatan **Jasa Sublet** (pekerjaan yang dialihkan ke vendor eksternal beserta markup harga untuk keuntungan bengkel).

Perubahan ini memisahkan aplikasi menjadi **3 lapisan tegas**:

1. **Lapisan Data Operasional**: `PO` (`purchases`), `SO` (`sales`), dan `WO` (`job_orders` termasuk `job_order_sublets`) **murni menjadi data operasional**, bukan pencatatan kas.
2. **Lapisan Dokumen Tagihan (Piutang & Utang)**: `Invoice` (AR, dari SO/WO) dan `Tagihan / Bill` (AP, dari PO/Sublet) dengan dukungan skema pembayaran **`CASH`**, **`TEMPO`**, dan **`BERTAHAP` (`installment`)**.
3. **Lapisan Arus Kas 1 Pintu**: `Cash IN / OUT` (`cash_transactions`) sebagai **satu-satunya sumber kebenaran (*single source of truth*)** untuk semua uang masuk dan uang keluar, termasuk pengeluaran operasional harian tanpa referensi.

---

## 2. Keputusan Desain yang Disepakati

| No | Area | Keputusan Final |
|---|---|---|
| 1 | Data Operasional | Semua transaksi utama (`PO`, `SO`, `WO`) murni menjadi data operasional dan tidak lagi langsung dianggap uang masuk/keluar. |
| 2 | Menu `Data Pengeluaran` (`expenses`) | **Dilebur** ke `Cash IN / OUT` sebagai **Cash OUT tanpa referensi** (wajib memilih `expense_category_id`). Menu Keuangan menjadi lebih ringkas: `Invoice`, `Tagihan (PO & Sublet)`, `Cash IN/OUT`, `Laporan Keuangan`. |
| 3 | Master Vendor Sublet | **Digabung** ke master `suppliers` yang sudah ada dengan menambahkan kolom `type` (`sparepart`, `sublet`, `both`). |
| 4 | Pembuatan Tagihan (`bills`) | Dibuat **manual** via tombol **"Buat Tagihan"** (pola mirip *Buat Invoice*), baik dari **PO** maupun dari **1 atau beberapa item Sublet** milik vendor yang sama (melalui `bill_items`). |
| 5 | Pembayaran `BERTAHAP` | User memilih **jumlah tahapan** (mis. `3`), lalu muncul baris input dinamis berisi: **Nama Pembayaran** (mis. `DP`, `Progress 50%`, `Pelunasan`), **Nominal (`amount`)**, dan **Tanggal Jatuh Tempo** (opsional). Total semua tahapan wajib sama persis dengan total Invoice/Bill. |
| 6 | Metode Pembayaran Cash IN/OUT | Cukup mencatat **metode bayar** (`cash`, `bank_transfer`, `qris`, `other`) tanpa manajemen saldo per rekening kas/bank. |
| 7 | Data Lama di Database | Menggunakan **backfill otomatis yang idempotent** dari `invoices`, `purchases`, dan `expenses` agar histori Laporan Keuangan lama tetap utuh. |
| 8 | Fitur Jasa Sublet | Jasa di dalam WO yang dialihkan ke vendor eksternal, memiliki `vendor_cost`, `markup_type` (`nominal`/`percentage`), `markup_value`, `selling_price`, dan `profit`. Customer hanya melihat `selling_price`; Tagihan vendor hanya menagih `vendor_cost`. |

---

## 3. Arsitektur 3 Lapisan

```mermaid
flowchart TD
    subgraph L1["1. Lapisan Data Operasional (Bukan Uang)"]
        PO["PO / Purchases (Pesan & Terima Sparepart)"]
        SO["SO / Sales (Penjualan Sparepart)"]
        WO["WO / Job Orders (Sparepart + Jasa Bengkel + Sublet)"]
        SUB["Job Order Sublets (Vendor + Modal + Markup)"]
        WO --> SUB
    end

    subgraph L2["2. Lapisan Tagihan (AR & AP + Termin)"]
        INV["Invoice / Piutang (Wajib dari SO atau WO)"]
        BILL["Tagihan / Bill / Utang (Dari PO atau 1..N Sublet)"]
        TERM["Payment Terms (Jadwal Termin untuk Pembayaran Bertahap)"]
        SO --> INV
        WO --> INV
        PO --> BILL
        SUB --> BILL
        INV -. "jika installment" .-> TERM
        BILL -. "jika installment" .-> TERM
    end

    subgraph L3["3. Lapisan Arus Kas 1 Pintu"]
        CIN["Cash IN (Wajib Referensi Invoice)"]
        COUT_REF["Cash OUT Dengan Referensi (Wajib Referensi Bill)"]
        COUT_FREE["Cash OUT Tanpa Referensi (Operasional + Kategori)"]
        EXP_CAT["Expense Categories (Makan, Listrik, Gaji, dll.)"]
        INV --> CIN
        BILL --> COUT_REF
        EXP_CAT --> COUT_FREE
    end

    subgraph L4["4. Pelaporan & Otomasi"]
        REP["Laporan Keuangan (Arus Kas, AR, AP, Profit Sublet)"]
        REM["Reminder Service (Invoice Services Lunas)"]
        CIN --> REP
        COUT_REF --> REP
        COUT_FREE --> REP
        INV --> REM
    end
```

---

## 4. Rancangan Skema Database

> Semua perubahan skema wajib bersifat **non-destruktif** agar migrasi dan backfill data lama berjalan aman.

### 4.1 Tabel Lama yang Diperluas / Diubah

#### A. `suppliers` (tambah tipe vendor)
| Kolom Baru | Tipe | Default | Keterangan |
|---|---|---|---|
| `type` | `enum('sparepart','sublet','both')` | `'sparepart'` | Menentukan apakah supplier menyediakan sparepart, jasa sublet, atau keduanya. |

- **Index**: `index('type')`.
- Data supplier lama otomatis terisi `'sparepart'` (bisa diubah manual ke `'both'` / `'sublet'` bila diperlukan).

#### B. `purchases` (murni operasional PO)
| Kolom | Status Perubahan | Nilai / Keterangan |
|---|---|---|
| `status` | Transisi nilai ke status operasional | Status baru: `draft`, `ordered`, `received`, `cancelled`. Nilai lama `unpaid`/`paid` dikonversi setelah backfill ke `bills` & `cash_transactions`. |
| `payment_date` | Deprecated (dipertahankan sementara untuk histori) | Pembayaran selanjutnya dicatat di `cash_transactions`. |

#### C. `invoices` (dukungan `CASH`, `TEMPO`, `BERTAHAP`)
| Kolom Baru | Tipe | Default | Keterangan |
|---|---|---|---|
| `payment_type` | `enum('cash','tempo','installment')` | `'cash'` | Skema pembayaran invoice. |
| `due_date` | `date` nullable | `null` | Jatuh tempo utama (wajib diisi jika `tempo`; opsional/otomatis dari termin terakhir jika `installment`). |
| `paid_amount` | `decimal(15,2)` | `0` | Akumulasi uang masuk dari `cash_transactions` (`type = 'in'`). |
| `status` | Perluasan enum | `'unpaid'` | Diperluas menjadi: `unpaid`, `partial`, `paid`. Dihitung **otomatis** dari `paid_amount` vs `total`. |

- **Sisa tagihan** (accessor di model `Invoice`): `remaining_amount = max(0, total - paid_amount)`.
- **Index**: `index(['tipe', 'status', 'due_date'])`.

---

### 4.2 Tabel Baru

#### A. `job_order_sublets` (Jasa Sublet di dalam WO)
| Kolom | Tipe | Null | Default | Keterangan |
|---|---|---|---|---|
| `id` | `bigint unsigned` PK | No | AI | Primary key. |
| `job_order_id` | `foreignId` → `job_orders.id` | No | - | WO induk (`onDelete('cascade')`). |
| `supplier_id` | `foreignId` → `suppliers.id` | No | - | Vendor sublet (`type IN ('sublet','both')`). |
| `service_name` | `string` | No | - | Nama pekerjaan, mis. *Bubut Cakram*, *Cat Bumper*. |
| `description` | `text` | Yes | `null` | Detail teknis / catatan pengerjaan ke vendor. |
| `quantity` | `decimal(10,2)` | No | `1` | Jumlah unit pekerjaan. |
| `vendor_cost` | `decimal(15,2)` | No | `0` | Harga modal satuan dari vendor. |
| `vendor_total` | `decimal(15,2)` | No | `0` | `quantity * vendor_cost` (nilai utang ke vendor). |
| `markup_type` | `enum('nominal','percentage')` | No | `'nominal'` | Jenis markup bengkel. |
| `markup_value` | `decimal(15,2)` | No | `0` | Nilai markup (Rp atau %). |
| `selling_price` | `decimal(15,2)` | No | `0` | Harga jual total ke customer (disimpan ke subtotal/total WO). |
| `profit` | `decimal(15,2)` | No | `0` | Keuntungan bengkel: `selling_price - vendor_total`. |
| `status` | `enum('pending','in_progress','completed','cancelled')` | No | `'pending'` | Status operasional pengerjaan vendor. |
| `created_at` / `updated_at` | `timestamps` | Yes | `null` | Audit waktu. |
| `deleted_at` | `softDeletes` | Yes | `null` | Soft delete. |

- **Index**: `index(['job_order_id', 'status'])`, `index(['supplier_id', 'status'])`.

#### B. `bills` (Dokumen Tagihan / Utang untuk PO & Sublet)
| Kolom | Tipe | Null | Default | Keterangan |
|---|---|---|---|---|
| `id` | `bigint unsigned` PK | No | AI | Primary key. |
| `bill_number` | `string` unique | No | - | Nomor unik otomatis, mis. `BILL/dd/mm/yy/0001`. |
| `source_type` | `enum('purchase','sublet')` | No | - | Jenis sumber tagihan (`PO` atau `Sublet`). |
| `supplier_id` | `foreignId` → `suppliers.id` | No | - | Supplier/vendor penerima pembayaran. |
| `supplier_invoice_number` | `string` | Yes | `null` | Nomor nota/invoice asli dari supplier/vendor. |
| `bill_date` | `date` | No | - | Tanggal tagihan. |
| `due_date` | `date` | Yes | `null` | Tanggal jatuh tempo (wajib untuk `tempo`). |
| `payment_type` | `enum('cash','tempo','installment')` | No | `'cash'` | Skema pembayaran tagihan. |
| `total` | `decimal(15,2)` | No | `0` | Total nilai tagihan (PO total atau SUM `vendor_total` sublet). |
| `paid_amount` | `decimal(15,2)` | No | `0` | Akumulasi uang keluar dari `cash_transactions` (`type = 'out'`). |
| `status` | `enum('unpaid','partial','paid')` | No | `'unpaid'` | Dihitung **otomatis** dari `paid_amount` vs `total`. |
| `notes` | `text` | Yes | `null` | Catatan tambahan. |
| `attachment` | `string` | Yes | `null` | Path file bukti tagihan supplier (opsional). |
| `original_filename` | `string` | Yes | `null` | Nama file asli lampiran. |
| `created_by` | `foreignId` → `users.id` | Yes | `null` | User pembuat tagihan. |
| `created_at` / `updated_at` | `timestamps` | Yes | `null` | Audit waktu. |
| `deleted_at` | `softDeletes` | Yes | `null` | Soft delete. |

- **Index**: `index(['source_type', 'status', 'due_date'])`, `index('supplier_id')`.

#### C. `bill_items` (Menghubungkan 1 Bill ke PO atau 1..N Item Sublet)
| Kolom | Tipe | Null | Default | Keterangan |
|---|---|---|---|---|
| `id` | `bigint unsigned` PK | No | AI | Primary key. |
| `bill_id` | `foreignId` → `bills.id` | No | - | Tagihan induk (`onDelete('cascade')`). |
| `item_type` | `enum('purchase','sublet')` | No | - | Sumber baris tagihan. |
| `item_id` | `unsignedBigInteger` | No | - | ID `purchases` (bila `purchase`) atau ID `job_order_sublets` (bila `sublet`). |
| `description` | `string` | No | - | Snapshot deskripsi (mis. nomor PO atau nama jasa sublet + nomor WO). |
| `amount` | `decimal(15,2)` | No | `0` | Nilai baris (`purchase.total` atau `job_order_sublets.vendor_total`). |
| `created_at` / `updated_at` | `timestamps` | Yes | `null` | Audit waktu. |

- **Unique Constraint**: `unique(['item_type', 'item_id'])` (atau dijaga pada level aplikasi untuk baris `bill` yang tidak soft-deleted agar **1 PO / 1 item sublet tidak bisa ditagih dua kali** / *anti double-billing*).

#### D. `payment_terms` (Jadwal Termin Pembayaran Bertahap untuk Invoice & Bill)
| Kolom | Tipe | Null | Default | Keterangan |
|---|---|---|---|---|
| `id` | `bigint unsigned` PK | No | AI | Primary key. |
| `payable_type` | `enum('invoice','bill')` | No | - | Dokumen induk (gunakan `Relation::morphMap`). |
| `payable_id` | `unsignedBigInteger` | No | - | ID `invoices` atau `bills`. |
| `sequence` | `unsignedSmallInteger` | No | `1` | Urutan tahapan (`1`, `2`, `3`, ...). |
| `name` | `string` | No | - | Nama pembayaran, mis. `DP`, `Progress 50%`, `Pelunasan`. |
| `amount` | `decimal(15,2)` | No | `0` | Target nominal tahapan ini. |
| `paid_amount` | `decimal(15,2)` | No | `0` | Akumulasi transaksi kas yang dialokasikan ke tahapan ini. |
| `due_date` | `date` | Yes | `null` | Tanggal jatuh tempo tahapan (opsional). |
| `status` | `enum('unpaid','partial','paid')` | No | `'unpaid'` | Status tahapan (otomatis dari `paid_amount` vs `amount`). |
| `created_at` / `updated_at` | `timestamps` | Yes | `null` | Audit waktu. |

- **Index**: `index(['payable_type', 'payable_id', 'sequence'])`.

#### E. `cash_transactions` (1 Pintu Arus Kas: Cash IN / OUT)
| Kolom | Tipe | Null | Default | Keterangan |
|---|---|---|---|---|
| `id` | `bigint unsigned` PK | No | AI | Primary key. |
| `transaction_number` | `string` unique | No | - | Nomor unik otomatis: `CIN/dd/mm/yy/0001` atau `COUT/dd/mm/yy/0001`. |
| `type` | `enum('in','out')` | No | - | `in` = Uang Masuk, `out` = Uang Keluar. |
| `transaction_date` | `date` | No | - | Tanggal uang benar-benar diterima/dibayarkan. |
| `payment_method` | `enum('cash','bank_transfer','qris','other')` | No | `'cash'` | Metode pembayaran (tanpa saldo rekening). |
| `amount` | `decimal(15,2)` | No | `0` | Nominal transaksi (wajib `> 0`). |
| `reference_type` | `enum('invoice','bill')` | Yes | `null` | Wajib `'invoice'` jika `in`; boleh `'bill'` atau `null` jika `out`. |
| `reference_id` | `unsignedBigInteger` | Yes | `null` | ID `invoices` atau `bills` (`null` untuk Cash OUT tanpa referensi). |
| `payment_term_id` | `foreignId` → `payment_terms.id` | Yes | `null` | Wajib jika Invoice/Bill bertipe `installment` (bertahap). |
| `expense_category_id` | `foreignId` → `expense_categories.id` | Yes | `null` | Wajib jika `type = 'out'` dan `reference_type IS NULL`. |
| `description` | `text` | Yes | `null` | Keterangan (mis. *Pembelian makan siang karyawan*, *DP Inv #...*). |
| `attachment` | `string` | Yes | `null` | Path bukti transfer/struk/nota (opsional). |
| `original_filename` | `string` | Yes | `null` | Nama file asli lampiran. |
| `recorded_by` | `foreignId` → `users.id` | Yes | `null` | User pencatat transaksi. |
| `legacy_source` | `string` | Yes | `null` | Penanda idempotency backfill, mis. `invoice:12`, `purchase:7`, `expense:45`. |
| `created_at` / `updated_at` | `timestamps` | Yes | `null` | Audit waktu. |
| `deleted_at` | `softDeletes` | Yes | `null` | Soft delete (memicu hitung ulang `paid_amount` & `status`). |

- **Index**: `index(['type', 'transaction_date'])`, `index(['reference_type', 'reference_id'])`, `unique('legacy_source')`.

---

### 4.3 Tabel Lama yang Dipertahankan / Diarsipkan

- **`expense_categories`**: **tetap dipakai** sebagai master kategori untuk `Cash OUT` tanpa referensi (makan karyawan, listrik, air, internet, gaji, sewa, dll.). Seed awal dapat ditambahkan kategori *Konsumsi / Makan Karyawan*.
- **`expenses`**: **dipertahankan sementara sebagai arsip read-only** setelah backfill selesai (tidak lagi menerima input baru) agar aman untuk audit/rollback.

---

## 5. Alur Kerja & Aturan Bisnis (Business Rules)

### 5.1 Data Operasional (`PO`, `SO`, `WO`)
- **PO (`purchases`)**: hanya mencatat pemesanan & penerimaan sparepart. Tidak boleh memengaruhi laporan laba rugi/arus kas secara langsung. Status operasional: `draft` → `ordered` → `received` (atau `cancelled`).
- **SO (`sales`)**: hanya mencatat penjualan sparepart dan supply barang keluar. Uang masuk hanya tercatat melalui `Invoice` → `Cash IN`.
- **WO (`job_orders`)**: mencatat sparepart + jasa bengkel + **jasa sublet**.
  - Total WO = `SUM(order_items.price_after_diskon) + SUM(job_order_sublets.selling_price)`.
  - Selama WO belum `completed`/`cancelled`, item & sublet dapat ditambah/diubah/dihapus.

### 5.2 Perhitungan & Privasi Harga Jasa Sublet
Diberikan `quantity`, `vendor_cost`, `markup_type`, dan `markup_value`:

```text
vendor_total = quantity * vendor_cost

Jika markup_type == 'nominal':
    selling_price = vendor_total + markup_value
Jika markup_type == 'percentage':
    selling_price = vendor_total + (vendor_total * markup_value / 100)

profit = selling_price - vendor_total
```

**Contoh Kasus:**
- Jasa: *Bubut Cakram* ke Vendor *Bengkel Bubut Jaya*
- `quantity = 2`, `vendor_cost = Rp 150.000` → `vendor_total = Rp 300.000`
- Markup: `percentage = 25%` → `selling_price = Rp 375.000`, `profit = Rp 75.000`
- **Yang muncul di cetak WO / Invoice Customer**: hanya *Bubut Cakram — Rp 375.000* (**harga modal vendor & markup bengkel tidak pernah ditampilkan ke customer**).
- **Yang masuk ke Tagihan (`bills`) untuk Vendor**: *Rp 300.000* (`vendor_total`).

**Aturan anti double-billing sublet:**
- 1 item `job_order_sublets` hanya boleh masuk ke 1 `Bill` aktif.
- Saat membuat `Bill` dari Sublet, user dapat mencentang **1 atau beberapa item sublet** dari **vendor (`supplier_id`) yang sama** (bahkan lintas WO jika diperlukan) untuk digabung ke 1 Tagihan.
- Sublet yang berstatus `cancelled` atau sudah masuk ke `Bill` aktif tidak boleh muncul di daftar pemilihan tagihan baru.
- Sublet yang sudah masuk ke `Bill` aktif tidak boleh diubah `vendor_cost` / `supplier_id` / dihapus sebelum `Bill` tersebut dibatalkan/dihapus (dan `Bill` hanya bisa dihapus jika belum ada `Cash OUT`).

### 5.3 Skema Pembayaran `CASH`, `TEMPO`, dan `BERTAHAP` (Invoice & Bill)

| Skema | Nilai `payment_type` | `due_date` | `payment_terms` | Perilaku Awal |
|---|---|---|---|---|
| **Cash** | `cash` | Opsional (default hari transaksi) | Tidak ada | `paid_amount = 0`, `status = unpaid`. Dapat menyediakan aksi pintas *"Simpan & Catat Cash IN/OUT"* dalam 1 form (tetap menulis ke `cash_transactions`). |
| **Tempo** | `tempo` | **Wajib** diisi | Tidak ada | `paid_amount = 0`, `status = unpaid`. Muncul di daftar piutang/utang & penanda jatuh tempo. |
| **Bertahap** | `installment` | Opsional (atau otomatis dari `due_date` termin terakhir) | **Wajib** (`>= 2` baris) | User memilih jumlah tahapan → isi **Nama Pembayaran**, **Nominal**, dan **Jatuh Tempo (opsional)**. |

**Contoh Konkret Pembayaran Bertahap (Total Invoice/Bill = Rp 300.000, 3 Tahapan):**

| Urutan | Nama Pembayaran | Nominal (`amount`) | Jatuh Tempo (opsional) | Status Awal |
|---|---|---|---|---|
| 1 | `DP` | `Rp 50.000` | `29/12/2026` | `unpaid` |
| 2 | `Progress 50%` | `Rp 100.000` | `05/01/2027` | `unpaid` |
| 3 | `Pelunasan` | `Rp 150.000` | `12/01/2027` | `unpaid` |
| **Total** | | **`Rp 300.000`** | | **Selisih: `Rp 0` (Valid)** |

**Aturan validasi & sinkronisasi:**
- Untuk `installment`:
  - Minimal `2` tahapan, setiap `name` wajib diisi, setiap `amount > 0`.
  - Validasi server-side: `SUM(terms.amount)` wajib sama persis dengan `total` dokumen induk (bandingkan dengan toleransi pembulatan `<= 0.01`).
  - Form menampilkan ringkasan real-time: `Total Tagihan`, `Total Tahapan`, dan `Selisih` (tombol simpan nonaktif jika selisih ≠ 0).
- Saat mengubah `payment_type` / jadwal termin: hanya diizinkan selama dokumen **belum memiliki transaksi kas (`paid_amount == 0`)**.
- Tombol manual **"Tandai sebagai Lunas"** pada Invoice (`PUT invoices/status/{id}`) **dinonaktifkan/dihapus** agar setiap pelunasan wajib melalui `Cash IN`.

### 5.4 Aturan 1 Pintu `Cash IN / OUT`
Semua mutasi kas wajib melalui `CashTransactionService` di dalam `DB::transaction()` + `lockForUpdate()` pada dokumen induk/termin:

1. **Cash IN (`type = 'in'`)**:
   - **Wajib** memilih `reference_type = 'invoice'` dan `reference_id` (Invoice berasal dari `SO` atau `WO`).
   - Jika Invoice bertipe `installment`: **wajib** memilih `payment_term_id` milik Invoice tersebut yang belum `paid`. Input `amount` otomatis terisi sisa nominal tahapan (namun user tetap boleh mengubah bila bayar sebagian dari tahapan, tidak boleh melebihi sisa tahapan).
   - Jika Invoice bertipe `cash` atau `tempo`: `amount` otomatis terisi sisa Invoice (`remaining_amount`), tidak boleh melebihi `remaining_amount`.
   - Tidak boleh mengisi `expense_category_id`.

2. **Cash OUT (`type = 'out'`)**:
   - **Mode A — Dengan Referensi Tagihan (`reference_type = 'bill'`)**:
     - Wajib memilih `Bill` (yang berasal dari `PO` atau `Sublet`) yang belum `paid`.
     - Jika `Bill` bertipe `installment`: wajib memilih `payment_term_id` yang belum `paid`.
     - Validasi anti over-payment terhadap sisa `Bill` / sisa termin.
     - Tidak boleh mengisi `expense_category_id`.
   - **Mode B — Tanpa Referensi (`reference_type = null`)**:
     - Digunakan untuk pengeluaran operasional harian (contoh: *beli makan karyawan*, *token listrik*, *air*, *gaji*, *ATK*, dll.).
     - **Wajib** memilih `expense_category_id` dan mengisi `description`.

3. **Sinkronisasi Otomatis Status (setiap create/update/soft-delete `cash_transactions`)**:
   - Hitung ulang `payment_term.paid_amount` dari `SUM(cash_transactions.amount)` aktif (`deleted_at IS NULL`) untuk termin tersebut:
     - `0` → `unpaid`
     - `0 < paid_amount < amount` → `partial`
     - `paid_amount >= amount` → `paid`
   - Hitung ulang `invoice.paid_amount` / `bill.paid_amount` dari `SUM(cash_transactions.amount)` aktif untuk dokumen tersebut:
     - `0` → `unpaid`
     - `0 < paid_amount < total` → `partial`
     - `paid_amount >= total` → `paid`

4. **Proteksi Penghapusan (Integrity Guards)**:
   - `Invoice` tidak boleh dihapus jika `paid_amount > 0` atau masih memiliki `cash_transactions` aktif.
   - `Bill` tidak boleh dihapus jika `paid_amount > 0` atau masih memiliki `cash_transactions` aktif.
   - Membatalkan/menghapus `cash_transactions` wajib otomatis mengurangi `paid_amount` dan mengembalikan status `payment_term` serta `Invoice`/`Bill` ke `partial` atau `unpaid`.

---

## 6. Perubahan Struktur Menu, Route, & Permission

### 6.1 Sidebar Baru (Bagian Relevan)
- **Pembelian**
  - `Data PO Sparepart` (`purchases.index`)
  - `Data Supplier & Vendor` (`suppliers.index` — filter tipe: *Sparepart / Vendor Sublet / Keduanya*)
- **Workshop**
  - `Buat Work Order` (`job-orders.create`)
  - `Daftar Work Order` (`job-orders.index` — mendukung tab/section **Jasa Sublet**)
  - `Reminder` (`reminders.index`)
  - `Daftar Estimasi` (`estimation.index`)
  - `Paket Service` (`service-packages.index`)
- **Penjualan**
  - `Data SO Sparepart` (`sales.index`)
- **Management Keuangan** *(disederhanakan)*
  - `Invoice (SO & WO)` (`invoices.index`)
  - `Tagihan (PO & Sublet)` (`bills.index`) — **BARU**
  - `Cash IN / OUT` (`cash-transactions.index`) — **BARU** *(menggantikan menu `Data Pengeluaran`)*
  - `Laporan Keuangan` (`reports.profit-loss`)

### 6.2 Ringkasan Route Baru
- `bills`: `Route::resource('bills', BillController::class)` + route pemilihan sumber:
  - `GET /bills/create-from-purchase/{purchase}` (`bills.create-from-purchase`)
  - `GET /bills/create-from-sublets` (`bills.create-from-sublets`)
- `cash-transactions`: `Route::resource('cash-transactions', CashTransactionController::class)` + endpoint AJAX untuk form dinamis:
  - `GET /cash-transactions/references/invoices` (daftar invoice `unpaid`/`partial` beserta `payment_terms`)
  - `GET /cash-transactions/references/bills` (daftar bill `unpaid`/`partial` beserta `payment_terms`)
- `job-order-sublets`: aksi CRUD sublet di dalam WO (`POST /job-orders/{jobOrder}/sublets`, `PUT/DELETE /job-order-sublets/{sublet}`).
- **Route lama `expenses.*`**: diarahkan (redirect) ke `cash-transactions.index?type=out&mode=non_reference` agar bookmark lama tidak langsung error 404.

### 6.3 Permission (Spatie)
- Tetap memakai `manage invoices`, `manage finance`, `view reports`, `manage purchases`, `manage workshop`.
- Opsional penambahan permission granular bila diperlukan nanti: `manage bills`, `manage cash transactions`, `delete cash transactions`.

---

## 7. Konsep Laporan Keuangan, Export Excel, & Reminder

### 7.1 Laporan Keuangan (`ReportController`)
Seluruh angka kas masuk & keluar bersumber dari **1 pintu (`cash_transactions`)** agar kartu ringkasan, grafik harian, dan export Excel selalu konsisten:

1. **Ringkasan Arus Kas (Cash Flow — Berbasis Kas Masuk/Keluar Aktual)**
   - **Total Cash IN**: `SUM(amount)` dari `cash_transactions` dengan `type = 'in'` pada periode filter.
     - Breakdown: Cash IN dari Invoice WO vs Invoice SO.
   - **Total Cash OUT**: `SUM(amount)` dari `cash_transactions` dengan `type = 'out'` pada periode filter.
     - Breakdown: Cash OUT Tagihan PO, Cash OUT Tagihan Sublet, dan Cash OUT Tanpa Referensi (per `expense_category_id`).
   - **Arus Kas Bersih (Net Cash Flow)**: `Total Cash IN - Total Cash OUT`.
   - **Grafik Trend 30 Hari**: harian langsung dari `cash_transactions` (`in`, `out`, `in - out`).

2. **Ringkasan Piutang & Utang (Monitoring Tempo & Bertahap)**
   - **Total Piutang (AR)**: `SUM(total - paid_amount)` dari `invoices` berstatus `unpaid` / `partial`.
     - Highlight **Jatuh Tempo / Overdue** (berdasarkan `invoices.due_date` dan `payment_terms.due_date`).
   - **Total Utang (AP)**: `SUM(total - paid_amount)` dari `bills` berstatus `unpaid` / `partial`.
     - Highlight **Jatuh Tempo / Overdue** (terpisah PO & Sublet).

3. **Rekap Keuntungan Sublet**
   - Total `selling_price`, total `vendor_total`, dan total `profit` dari `job_order_sublets` non-`cancelled` pada periode filter.

4. **Export Excel**
   - Sheet 1: `Cash IN` (beserta sumber Invoice SO/WO & nama tahapan jika bertahap).
   - Sheet 2: `Cash OUT` (beserta sumber Tagihan PO/Sublet atau kategori operasional).
   - Sheet 3: `Piutang & Utang` (Invoice & Bill yang masih `unpaid`/`partial` + termin jatuh tempo).
   - Sheet 4: `Keuntungan Sublet` (WO, Vendor, Jasa, Modal, Harga Jual, Profit).

### 7.2 Dampak ke Fitur Reminder (`ReminderController`)
- Tetap mengambil `Invoice` dengan `tipe = 'services'`, `status = 'paid'`, dan memiliki `jobOrder` (dengan tanggal dari `invoice.date`).
- Dengan konsep baru, status `paid` tersebut kini otomatis terjamin berasal dari **uang masuk yang sudah benar-benar lunas** di `cash_transactions`.

---

## 8. Strategi Migrasi & Backfill Data Lama

> **Wajib dilakukan backup database terlebih dahulu** sebelum menjalankan migrasi/backfill di server produksi (`mysqldump`).

### 8.1 Urutan Langkah
1. **Jalankan Backup DB** produksi.
2. **Jalankan Migrasi Skema (non-destruktif)**: tambah kolom baru pada `suppliers` & `invoices`, lalu buat tabel `job_order_sublets`, `bills`, `bill_items`, `payment_terms`, dan `cash_transactions`.
3. **Jalankan Artisan Command Backfill yang Idempotent** (mis. `php artisan finance:backfill-legacy --dry-run` terlebih dahulu untuk audit angka, lalu jalankan tanpa `--dry-run`):

| Data Sumber Lama | Kondisi | Target Backfill | `legacy_source` (Anti Duplikat) |
|---|---|---|---|
| `suppliers` | Semua data | Set `type = 'sparepart'` | - |
| `invoices` | `status = 'paid'` | Update `payment_type = 'cash'`, `paid_amount = total`; buat `cash_transactions` (`type = 'in'`, `reference_type = 'invoice'`, `transaction_date = invoice.date`, `amount = invoice.total`, `payment_method = 'cash'`) | `invoice:{id}` |
| `invoices` | `status = 'unpaid'` | Update `payment_type = 'cash'`, `paid_amount = 0` | - |
| `purchases` | `status IN ('unpaid','paid')` | Buat `bills` (`source_type = 'purchase'`, `bill_date = purchase.purchase_date`, `total = purchase.total`, `supplier_id`) + `bill_items` (`item_type = 'purchase'`). Jika `paid`, buat `cash_transactions` (`type = 'out'`, `reference_type = 'bill'`, `transaction_date = payment_date ?? purchase_date`, `amount = total`) dan set `bills.paid_amount = total`, `status = 'paid'` | `purchase:{id}` |
| `expenses` | Semua aktif (`deleted_at IS NULL`) | Buat `cash_transactions` (`type = 'out'`, `reference_type = null`, `expense_category_id`, `transaction_date = expense.date`, `payment_method`, `amount`, `description`, `recorded_by`) | `expense:{id}` |

4. **Transisi Status `purchases`** (setelah rekonsiliasi angka cocok 100%):
   - Mapping lama `unpaid` / `paid` → `received` (karena barang sudah diterima/ditagih), `draft` tetap `draft`.

### 8.2 Checklist Rekonsiliasi Pasca-Backfill
Setelah backfill dijalankan, pastikan keempat persamaan berikut **cocok persis (`selisih = 0`)**:
- `SUM(invoices.total WHERE status='paid')` == `SUM(cash_transactions.amount WHERE type='in' AND reference_type='invoice')`
- `SUM(purchases.total WHERE status='paid')` == `SUM(cash_transactions.amount WHERE type='out' AND reference_type='bill' AND source_type='purchase')`
- `SUM(expenses.amount WHERE deleted_at IS NULL)` == `SUM(cash_transactions.amount WHERE type='out' AND reference_type IS NULL)`
- Menjalankan command backfill kedua kalinya menghasilkan **0 record baru** (terbukti idempotent).

---

## 9. Roadmap Implementasi Bertahap (6 Fase)

| Fase | Lingkup Pekerjaan | Kriteria Selesai / Test Wajib |
|---|---|---|
| **Fase 1: Pondasi DB & Model** | Migrasi non-destruktif (`suppliers.type`, perluasan `invoices`, tabel `job_order_sublets`, `bills`, `bill_items`, `payment_terms`, `cash_transactions`), model Eloquent + `morphMap`, serta `CashTransactionService` & `PaymentTermService`. | Migrasi jalan bersih; unit/feature test hitung ulang status `unpaid` → `partial` → `paid` dan anti over-payment lulus. |
| **Fase 2: Fitur Sublet di WO & Supplier** | Tambah filter/input `type` pada `suppliers`; UI & CRUD `job_order_sublets` di `job-orders` (kalkulasi markup nominal/persentase, `profit`); update total WO & pastikan `print` WO/Invoice **hanya** menampilkan `selling_price`. | Test kalkulasi markup nominal & persentase, total WO termasuk sublet, dan modal vendor tersembunyi di print customer. |
| **Fase 3: Pembayaran Invoice (`CASH`/`TEMPO`/`BERTAHAP`)** | Perbarui `InvoiceController` & view create/edit/show/print untuk `payment_type`, `due_date`, input dinamis jumlah tahapan (`name`, `amount`, `due_date`); matikan tombol manual "Tandai Lunas"; cegah hapus jika `paid_amount > 0`. | Test validasi total termin == total invoice, simpan 3 termin (`DP`, `Progress 50%`, `Pelunasan`), dan blokir hapus saat sudah ada pembayaran. |
| **Fase 4: Modul Tagihan / Bill (PO & Sublet)** | `BillController`, view `bills.*`, tombol "Buat Tagihan" di PO & pemilihan multi-sublet per vendor, dukungan `CASH`/`TEMPO`/`BERTAHAP`, proteksi anti double-billing, serta transisi status operasional PO. | Test 1 Bill dari PO, 1 Bill gabungan multi-sublet vendor sama, blokir sublet beda vendor & anti double-billing. |
| **Fase 5: Modul 1 Pintu `Cash IN/OUT` & Sidebar** | `CashTransactionController`, view `cash-transactions.*` (form dinamis pilih Invoice/Bill + termin atau Cash OUT tanpa referensi + kategori), lebur menu `Data Pengeluaran`, redirect route lama `expenses.*`. | Test Cash IN per termin memperbarui `payment_terms` + `invoices`, Cash OUT Bill & tanpa referensi, serta soft-delete kas membalik status. |
| **Fase 6: Laporan Keuangan, Backfill & Cutover** | Perbarui `ReportController` & Export Excel ke `cash_transactions` + AR/AP + Rekap Profit Sublet; buat command `finance:backfill-legacy` (`--dry-run`); jalankan rekonsiliasi data produksi & test end-to-end. | Rekonsiliasi backfill selisih `0`, command idempotent, seluruh angka ringkasan/grafik/Excel konsisten, dan `WorkshopBugFixesTest` tetap lulus. |
