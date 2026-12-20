# Rekap Pekerjaan 20 Desember 2026

Rekap modul baru, perbaikan modul, dan perubahan database lokal (`metalsindo_live`). Rincian lengkap ada di tiga file Word di folder ini: History Perbaikan Modules, History modul baru, dan History Tabel Baru.

Status pengujian: semua kode lolos `php -l`. Kecuali yang tertulis "sudah diuji user", belum diuji di browser.

## 1. Modul Baru / Pengembangan

| No | Modul | Isi pekerjaan | Status |
|----|-------|---------------|--------|
| 1 | **Report Stock Value** (`report_stock_value`, menu Warehouse Material > Report Stock Value) | Modul baru dari mockup `report_stock_value.html`. Empat tab: Gudang Raw Material, Gudang Finish Good, History Per Days, History Periode. Ada popup detail Pack/Pallet, History Stok, dan Mutasi. | Selesai, belum diuji di browser |
| 2 | **Download Excel Report Stock Value** | File `.xlsx` dengan 2 sheet. Sheet 1 berisi ringkasan, sheet 2 berisi detail per Pack/Pallet beserta jumlah lembar. Berlaku untuk keempat tab (History Periode lewat endpoint tersendiri, kolom Posisi Saldo Awal / Masuk Periode). | Selesai |
| 3 | **ROS PO Lokal dan Incoming from ROS** | Surat Jalan Supplier (wajib), Pack/Pallet, dan Qty Sheet diinput di Incoming. Perubahan ada di `Ros.php`, `add.php`, dan form Incoming. | Selesai, belum diuji di browser |
| 4 | **Receive Invoice Incoming** (`purchase_order_payment`) | Form Add baru yang bisa memuat banyak Incoming sekaligus, mengikuti `receive_invoice_ap`. Ada aturan syarat DP lunas dan aturan gabung PO. | Selesai, belum diuji di browser |
| 5 | **Mockup** (`specs/ui-mockup`) | Pembaruan mockup ROS dan Receive Invoice (contoh kasus Import, kurs invoice manual, syarat DP). Hanya mockup. | Selesai |

## 2. Perbaikan Modul

### Purchase dan Planning
- **Purchase Request dari Material Planning** (`add_pr`): form disamakan dengan `purchase_request/add`. Total Weight, Qty Sheet, Width, Length, dan Tgl Dibutuhkan terisi otomatis dari SPK Marketing dan tetap bisa diedit.
- **SPK Marketing, kode kembar**: penyebabnya `generate_code()` ikut membaca ID uji `TESTFAT01` dan `TESTEKV01`, sehingga kode selalu `P2600001`. Kini hanya ID berpola `P` + 7 angka yang dihitung, dengan pengecekan agar tidak bentrok. Data lokal SPK 0002 dipindah ke `P2600002`.
- **PO Material**: supplier bebas dipilih (lokal atau import), tidak lagi mengikuti supplier bawaan material. Berlaku di add, add_sheet, edit, dan edit_sheet.
- **PO-MP/26/XII/0005**: status dikembalikan ke belum Approved atas permintaan user.

### ROS dan Incoming from ROS
- **Upload Packing List PO Lokal**: Coil No. yang kosong tetap kosong.
- **Internal Code** disembunyikan di ROS (add dan view, Lokal dan Import), di popup Review Packing List, dan di halaman Incoming. Datanya tetap tersimpan karena dipakai QR.
- **Match Material** disembunyikan di popup Review.
- **Label dan kolom Incoming** (form, view, print QR, dan Print Packing List):
  - "Pack" / "Pack Code" / "Coil No." menjadi **Pack/Pallet**.
  - Kolom **Isi Pack** dan **No. Isi** disembunyikan.
- **Stock Finish Good**: Total sheet kini mengikuti Qty Sheet aktual dari Incoming (sebelumnya dua-duanya 56).

### Report Stock Value
- Kolom "Roll" menjadi Pack/Pallet.
- Kolom "Coil Count" di History Per Days dan popup History Stok menjadi Lot.
- Satuan tombol (lot/palet/roll) dan judul popup menjadi Pack/Pallet.
- Kolom "Coil / Lot" di popup mutasi History Periode menjadi Pack/Pallet.

### Receive Invoice Incoming
- Dropdown supplier punya kotak pencarian (Select2).
- Supplier yang sudah dihapus tidak lagi tampil di daftar, sehingga nama kembar hilang. Penyebabnya query tanpa filter `deleted`. Data master tidak diubah.
- **Nilai material sheet memakai berat aktual** (harga × berat diterima). Sebelumnya memakai berat teoretis master (112 lembar × 8,94 kg = 1.001,28 kg), sedangkan Incoming 1.000 kg. Akibatnya Unbilled di invoice (Rp 1.001.280.000) berbeda dari Unbilled saat Incoming (Rp 1.000.000.000).
- **Koreksi data** IV-202612-00008 dan jurnal 101-AJV2600015: nilai debet Unbilled dan kredit AP menjadi Rp 1.000.000.000.

### Expense dan Migrasi
- **Approval Expense dan Approval Expense Management**: tombol Approve tidak merespons. Muatan SweetAlert2 ganda dihapus.
- **Approval Finance petty cash** (`form_pc`): tombol Approve dan Reject tidak bisa diklik. Sudah diuji user dan berfungsi.
- **Migrasi `pengajuan_rutin/001` dan `request_payment/001`**: sintaks `IF NOT EXISTS` (hanya MariaDB) dihapus agar jalan di MySQL 8.

## 3. Perubahan Tabel dan Database

Semua dijalankan di DB lokal. Query lengkap ada di History Tabel Baru, dan koreksi data invoice ada di History Perbaikan Modules.

| No | Objek | Perubahan | File migrasi |
|----|-------|-----------|--------------|
| 1 | `tr_ros` | Tambah kolom `no_sj_supplier` TEXT NULL (Surat Jalan Supplier PO Lokal) | `ros/migrations/005_ros_surat_jalan_supplier(.down).sql` |
| 2 | `tr_invoice_po` | `no_po` diperlebar menjadi VARCHAR(1000) (banyak Incoming dalam satu invoice) | `purchase_order_payment/migrations/002_invoice_po_no_po_panjang(.down).sql` |
| 3 | `tr_spk_marketing` | Indeks unik `uq_tr_spk_marketing_id` pada `id_spkmarketing` (cegah kode kembar) | `spk_marketing/migrations/001_unique_id_spkmarketing(.down).sql` |
| 4 | `permissions` dan `menus` | Permission `Report_Stock_Value.View` (id 1340) dan menu id 395 di bawah Warehouse Material. Tanpa tabel baru. | `report_stock_value/migrations/001_menu_report_stock_value(.down).sql` |

**Koreksi data (bukan perubahan struktur):**
- SPK 0002 dipindah ke `P2600002` pada tabel `tr_spk_marketing`, `dt_spkmarketing`, dan `dt_spkmarketing_loading`.
- Invoice IV-202612-00008 dan jurnal 101-AJV2600015 dikoreksi pada tabel `tr_invoice_po`, `acc_jurnal`, dan `acc_javh`.
- Status PO-MP/26/XII/0005 dikembalikan dari 2 ke 1.

## 4. Catatan untuk Database Lain
Query pada bagian 3 perlu dijalankan juga di database lain (dev / live). Indeks unik SPK hanya boleh dijalankan bila tidak ada `id_spkmarketing` kembar. Koreksi data pada bagian 3 bersifat khusus data lokal dan tidak otomatis berlaku di database lain.

## 5. Catatan Terbuka
- Kolom **Keluar** di Report Stock Value masih 0, karena `stock_material` belum mencatat tanggal keluar. Perlu keputusan terpisah dan persetujuan user.
- Akun jurnal LS, Insurance, dan Other Cost ROS belum ada di JV006 dan perlu ditambahkan nanti.
- Receive Invoice lain yang daftar suppliernya belum difilter `deleted` (di luar form Add Incoming) belum disamakan.
- Hampir semua perubahan hari ini belum diuji di browser. Disarankan tes alur ROS, Incoming, Receive Invoice, Report Stock Value, dan Download Excel.
