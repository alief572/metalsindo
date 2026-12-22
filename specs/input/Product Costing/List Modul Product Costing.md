# List Modul Product Costing

Status per 22 Desember 2026, dicek di aplikasi lokal (database `metalsindo_live`, folder `application/modules`). Belum diuji di browser. Rencana tahap A0-A6 dikerjakan 15 Desember 2026 dan disetujui user. Tahap A7 (uji user) belum berjalan.

Costing dihitung per material (tanpa BOM).

## 1. Modul inti

| No | Modul | Fungsi | Folder | Menu | Permission |
|----|-------|--------|--------|------|------------|
| 1 | Price Reference Purchase | Harga acuan pembelian material | `price_reference_purchase` | id 374, aktif | Price_Reference_Costing (View/Manage) |
| 2 | Price Reference Costing | Turunan dari Price Reference Purchase, hanya bisa dibaca | `price_reference_costing` | id 373, aktif | Price_Reference_Costing (View/Manage) |
| 3 | Master Rate Umum | Rate per versi, per tipe Ferrous / Non Ferrous (tabel `pc_rate_versi`, `pc_rate_nilai`) | `master_rate_umum` | id 375, aktif | Master_Rate_Umum (View/Manage) |
| 4 | Flow Process | Alur proses produksi untuk perhitungan biaya | `flow_process` | id 376, aktif | Flow_Process (View/Manage) |
| 5 | Product Costing | Hitung costing per material, tombol Update Costing semua material | `product_costing` | id 377, aktif | Product_Costing (View/Manage) |
| 6 | Report Costing Detail | Laporan rincian costing per material | `report_costing` | id 378, aktif | Report_Costing.View |
| 7 | Notifikasi Costing | Notifikasi dan lonceng bila ada perubahan harga atau rate | `notifikasi_costing` | id 379, aktif | Notifikasi_Costing.View |
| 8 | Pricelist Dasar | Pricelist hasil Update Costing, dirilis parsial | `pricelist_dasar` | id 380, **tersembunyi (status 0)** | Pricelist_Dasar (View/Manage) |
| 9 | Approval Pricelist | Approval Management untuk rilis pricelist | `pricelist_dasar` (`/approval`) | id 381, **tersembunyi (status 0)** | Pricelist_Dasar.Approve |
| 10 | Penawaran (Price Quotation) | Harga dari Pricelist yang sudah dirilis, pembulatan Rp 100 | `penawaran`, `penawaran_slitting`, `penawaran_shearing` | id 197, 204, 238 | Penawaran.View/Manage, Penawaran_Slitting.View, Approval_Revisi_Penawaran.View |
| 11 | Approval Diskon Penawaran | Approval diskon Direktur | `penawaran` (`/approval_diskon`) | id 386, aktif | Memakai Penawaran.Manage (id 602), belum punya permission khusus |

Menu induk: **Product Costing** (id 370, ikon kalkulator, urutan 8), memakai permission Product_Costing.View.

## 2. Modul pendukung yang sudah ada
- **Master Rate lama:** `master_rate`, `master_rate_slitting`. Menu lama Master Rate Ferrous dan Non Ferrous (id 199, 172) sudah disembunyikan.
- **Pricelist lama:** `pricelist`, `pricelist_f`, `pricelist_nf`, `set_bottom_price`. Mockup menandainya "digantikan". Menu 196 dan 135 sudah disembunyikan.
- **Price Reference lama:** `price_ref` (menu id 157 disembunyikan).
- **Sumber biaya:** `costbook`, `costbook_stock`, `cost_center`, `package_cost`, `proses_cost`, `slitting_cost`, `master_forwarding_cost`.

## 3. Catatan
- Menu Pricelist (380) dan Approval Pricelist (381) masih tersembunyi. Penawaran harus mengambil harga dari Pricelist hasil Update Costing, jadi menu ini perlu diaktifkan untuk uji alur penuh. Belum diaktifkan, menunggu persetujuan user.
- Menu Approval Diskon Penawaran belum punya permission khusus. Saran: tambahkan `Penawaran_Diskon.Approve`. Belum dikerjakan, menunggu persetujuan user.
- Tabel `group_permissions` hanya berisi 3 baris. Untuk group selain admin, semua permission Product Costing harus diberikan lewat menu Group Permission.
- Pembatasan akses controller Penawaran, Penawaran Slitting, dan Penawaran Shearing belum dicek karena tidak memakai pola `viewPermission`.
- Panel diskon Direktur belum ada di detail Penawaran Slitting.
- Delivery ekuivalen menunggu penyelesaian Product Costing.

## 4. Sumber mockup
`specs/ui-mockup/product_costing.html`, `price_reference_costing.html`, `report_costing.html`, dan logika di `specs/ui-mockup/assets/costing.js`, `pcui.js`, `pen.js`.
