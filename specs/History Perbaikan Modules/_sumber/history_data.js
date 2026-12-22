// SUMBER DATA HISTORY PERBAIKAN. Tambah entri BARU di PALING BAWAH array.
// Lalu jalankan: node build_history.js  (lihat README.txt)
module.exports = [
  {
    tanggal: '2026-12-02', modul: 'Metode Pembelian (PR)',
    problem: 'Halaman /metode_pembelian//pr error: Unknown column \'a.app_3_by\' in where clause (query UNION).',
    penyebab: 'Query UNION memakai nama kolom app_3_by untuk 3 tabel. Tabel tran_pr_header ternyata memakai nama lain: app_by_3 (app_by_1..3). Dua tabel lain (material_planning_base_on_produksi, rutin_non_planning_header) memang memakai app_3_by.',
    perbaikan: 'Hanya bagian tran_pr_header yang diganti menjadi a.app_by_3 IS NOT NULL (sekitar baris 468). Baris 416 dan 442 tetap app_3_by.',
    file: 'application/modules/metode_pembelian/models/Metode_pembelian_model.php',
  },
  {
    tanggal: '2026-12-02', modul: 'E-Faktur (wt_invoicing)',
    problem: 'DataTables Ajax error di /wt_invoicing/e_faktur. Tabel yang dibutuhkan tidak ada di database lokal.',
    penyebab: 'Database lokal belum selengkap database yang sudah berjalan (beberapa tabel belum dibuat).',
    perbaikan: 'Navicat > Structure Synchronization (sumber: database berjalan, tujuan: lokal). Hanya mencentang "Object To Be Created" (23 objek). Yang Modified dan To Be Deleted tidak dicentang agar data/struktur lokal aman.',
    file: 'Database lokal (Navicat)',
  },
  {
    tanggal: '2026-12-02', modul: 'Database (umum)',
    problem: 'Error 1055: expression not in GROUP BY (sql_mode only_full_group_by).',
    penyebab: 'MySQL 8 lokal memakai sql_mode ONLY_FULL_GROUP_BY yang ketat, sedangkan query lama ditulis untuk mode yang lebih longgar.',
    perbaikan: 'sql_mode MySQL lokal dilonggarkan (Opsi A: menghilangkan ONLY_FULL_GROUP_BY). Query tidak diubah. Server produksi cukup dicek sql_mode-nya.',
    file: 'Pengaturan MySQL lokal (Laragon)',
  },
  {
    tanggal: '2026-12-02', modul: 'Receive Invoice (purchase_order_payment)',
    problem: 'Halaman /purchase_order_payment error: Unknown column \'inv.status\'.',
    penyebab: 'Kode sudah memakai kolom baru di tabel tr_invoice_po, tetapi kolomnya belum ditambahkan di database lokal (6 kolom).',
    perbaikan: 'ALTER TABLE tr_invoice_po ditambah 6 kolom yang dipakai kode (termasuk status). Dijalankan manual di database lokal (bukan di HFG Dev). Catatan: nama kolom di kode berbeda dengan draft migrasi di specs/docs/handover/receive-invoice/ (tipe_invoice, nilai_dpp, no_request_payment) - perlu diselaraskan.',
    file: 'Tabel tr_invoice_po',
  },
  {
    tanggal: '2026-12-02', modul: 'Receive Invoice / Request Payment',
    problem: 'Kolom masih kurang: 9 kolom di request_payment dan 2 kolom di tr_incoming.',
    penyebab: 'Sama seperti sebelumnya: struktur tabel lokal tertinggal dari kode.',
    perbaikan: 'ALTER TABLE request_payment (9 kolom) dan tr_incoming (2 kolom), dijalankan di database lokal.',
    file: 'Tabel request_payment, tr_incoming',
  },
  {
    tanggal: '2026-12-02', modul: 'Request Payment - Checker',
    problem: '/request_payment/approval_payment_checker/?type=po&id=11 tampil kosong; isi dari Receive Invoice tidak muncul.',
    penyebab: 'Halaman approval hanya mengenal tipe lama (PR, kasbon, dll). Untuk type=po tidak ada cabang yang mengambil data dari tr_invoice_po.',
    perbaikan: '(1) Controller approval_payment_checker: tambah cabang type po yang membaca tr_invoice_po (by no_doc, cadangan ids_inv) lalu data_detail. (2) View detail_approve_checker: tambah blok header dan baris untuk po (DPP, PPN, kurs, nilai pengajuan, net payment, link dokumen). (3) save_approval_checker: untuk tipe po status invoice menjadi waiting_management. (4) Tombol dan alasan Reject disembunyikan untuk po.',
    file: 'request_payment/controllers/Request_payment.php; request_payment/views/detail_approve_checker.php',
  },
  {
    tanggal: '2026-12-02', modul: 'Request Payment - Reject (aturan bisnis)',
    problem: 'Perlu keputusan: apakah Receive Invoice boleh di-reject?',
    penyebab: 'Jurnal otomatis Receive Invoice akan dibuat saat invoice disimpan. Reject memaksa jurnal ulang dan itu dihindari.',
    perbaikan: 'Keputusan: TIDAK ADA reject untuk tipe po, baik di Checker maupun Management. Controller reject_approval menolak tipe po (mengembalikan save=0). Koreksi invoice salah dilakukan programmer langsung di database. Pembuatan jurnal otomatis ditunda.',
    file: 'request_payment/controllers/Request_payment.php (reject_approval)',
  },
  {
    tanggal: '2026-12-02', modul: 'Request Payment - Management',
    problem: 'Receive Invoice yang sudah lolos Checker tidak muncul di /request_payment/list_approve_management.',
    penyebab: 'Daftar Management belum punya kategori untuk tipe po.',
    perbaikan: 'list_approve_management.php: tambah penghitung $count_invoice_po, kartu "Pembayaran Invoice PO", panel list_invoice_po (tombol Approve ke approval_payment/?type=po&id=..., tombol lihat Receive Invoice), dan JS agar panel lain disembunyikan saat kartu ini dipilih.',
    file: 'request_payment/views/list_approve_management.php',
  },
  {
    tanggal: '2026-12-02', modul: 'Request Payment / Payment Approve',
    problem: 'Perlu menyimpan referensi invoice di request_payment dan payment_approve.',
    penyebab: 'Kolom ids_inv dan no_invoice belum ada di kedua tabel itu (kolom ids kosong untuk po sehingga pencarian harus lewat no_doc + tipe).',
    perbaikan: 'ALTER TABLE request_payment dan payment_approve masing-masing +2 kolom (ids_inv, no_invoice), dijalankan di database lokal.',
    file: 'Tabel request_payment, payment_approve',
  },
  {
    tanggal: '2026-12-02', modul: 'Request Payment - Management (detail dan simpan)',
    problem: '/request_payment/approval_payment/?type=po&id=11 tampil kosong, dan approval Management belum bisa memproses tipe po.',
    penyebab: 'Sama dengan Checker: tidak ada cabang type po di detail, dan save_approval belum mengenal po.',
    perbaikan: 'Controller approval_payment: cabang po baca tr_invoice_po. View detail_approve.php: header dan baris po, tombol Reject disembunyikan. save_approval(): (4a) header diambil dari request_payment by no_doc+tipe; (4b) detail payment dibentuk dari tr_invoice_po; (4c) insert payment_approve_details, request_payment.status=2, tr_invoice_po.status=waiting_payment.',
    file: 'request_payment/controllers/Request_payment.php; request_payment/views/detail_approve.php',
  },
  {
    tanggal: '2026-12-03', modul: 'Pembayaran Material (daftar Payment)',
    problem: 'Invoice berstatus waiting_payment tidak muncul di /pembayaran_material/list_request_payment/1 saat Add Payment.',
    penyebab: 'list_request_payment hanya menyaring tipe po_material. Tipe baru po belum ikut disaring, dan di jenis 2 (Non PR) tipe po bisa ikut tercampur.',
    perbaikan: 'Pembayaran_material::list_request_payment: where_in(a.tipe, [po_material, po]) untuk jenis 1, dan ditambah where(a.tipe <>, po) pada rantai jenis 2. Uji browser jenis 1/2 dan form_payment_new masih menunggu hasil.',
    file: 'pembayaran_material/controllers/Pembayaran_material.php (list_request_payment)',
  },
  {
    tanggal: '2026-12-03', modul: 'Incoming Departemen',
    problem: 'Saat proses incoming PO Departemen (process_incoming) muncul TypeError: Unsupported operand types: int + string di Incoming_departemen.php baris 285.',
    penyebab: 'Kolom Qty Diterima yang kosong (barang sudah diterima penuh atau tidak diisi) terkirim sebagai teks kosong. Kode lama (PHP 7) menganggapnya 0, tetapi PHP 8 menolak menjumlahkan angka dengan teks kosong.',
    perbaikan: 'Baris 283 diubah menjadi $qtyIN = (float) str_replace(koma, kosong, qty_in); sehingga teks kosong menjadi 0. Sudah diuji berhasil di browser. Catatan: kode lain di fungsi ini ditulis untuk PHP 7 dan bisa menimbulkan error serupa.',
    file: 'application/modules/incoming_departemen/controllers/Incoming_departemen.php',
  },
  {
    tanggal: '2026-12-03', modul: 'Pembayaran Material (Payment List)',
    problem: 'Di /pembayaran_material/payment_list, invoice IV-202612-00001 (dari Pembayaran PR) masuk ke tab Non PR, bukan tab PR.',
    penyebab: 'Tab PR hanya mengambil tipe po_material (dan expense), jadi tipe baru po tidak masuk. Tab Non PR mengambil semua dokumen yang nomornya bukan INV- dan bukan PI-. Nomor invoice memakai IV- (satu N) sehingga lolos ke Non PR.',
    perbaikan: 'Pembayaran_material::payment_list: query tab PR (sekitar baris 351) diganti where_in(a.tipe, [po_material, po]); query tab Non PR (sekitar baris 357) ditambah AND (a.tipe IS NULL OR a.tipe <> po).',
    file: 'application/modules/pembayaran_material/controllers/Pembayaran_material.php (payment_list)',
  },
  {
    tanggal: '2026-12-03', modul: 'Pembayaran Material / Receive Invoice',
    problem: 'Setelah invoice dibayar lewat Payment, status di /purchase_order_payment tetap waiting_payment (seharusnya paid).',
    penyebab: 'Fungsi save_payment hanya mengubah payment_approve (status 2, nomor payment) dan membuat jurnal. Fungsi ini tidak menyentuh tabel tr_invoice_po.',
    perbaikan: 'Pembayaran_material::save_payment: setelah update payment_approve (sekitar baris 2647) ditambah blok yang mencari baris payment_approve bertipe po lalu mengubah tr_invoice_po.status dari waiting_payment menjadi paid, di dalam transaksi yang sama. Data lama diperbaiki sekali lewat SQL: UPDATE tr_invoice_po SET status paid untuk invoice IV-202612-00001. Catatan: jurnal Receive Invoice (hutang) masih ditunda, sedangkan jurnal pembayaran sudah dibuat oleh save_payment.',
    file: 'application/modules/pembayaran_material/controllers/Pembayaran_material.php (save_payment); tabel tr_invoice_po',
  },
  {
    tanggal: '2026-12-03', modul: 'Purchase Order Non Material',
    problem: 'Daftar PO (/purchase_order_non_material) untuk PO-001/MP/12/2026 menampilkan 4 item dari 2 nomor PR (PRN26010003 dan PRN26120001), padahal seharusnya hanya 2 item dari PRN26120001.',
    penyebab: 'Nomor PO dibuat dari MAX(no_po) di tabel header tr_purchase_order_non_material (Pr_model::generate_code). Di database lokal header PO lama tidak ada, tetapi baris detailnya masih ada di dt_trans_po_non_material. PO baru mendapat nomor P2600001, yang sudah dipakai detail lama (id 281 dan 282, milik PO Januari dari PRN26010003), sehingga detail lama ikut menempel. Ternyata hampir semua header PO 2026 (sekitar P2600002 sampai P2600055) juga tidak ada di lokal, sehingga masalah yang sama akan berulang pada PO berikutnya.',
    perbaikan: 'Dikerjakan langsung di database lokal (tanpa perubahan kode): (1) DELETE detail id 281 dan 282 dari dt_trans_po_non_material untuk no_po P2600001; (2) DELETE dua baris warehouse_adjustment_detail (id_po_detail 281 dan 282, kode_trans TRS26120001, qty_oke 0) sisa uji incoming. KOREKSI 2026-12-04: pada query pengecekan, kedua baris ini masih ada, jadi langkah (2) belum terbukti dijalankan. Perlu dikonfirmasi atau dijalankan; (3) DELETE detail yatim P26 yang headernya tidak ada (WHERE no_po LIKE P26 AND no_po NOT IN header). Hasil sesuai jumlah baris yang dicek. Catatan untuk programmer: generate_code hanya melihat tabel header. Jika header PO pernah terhapus tetapi detailnya tertinggal, nomor bisa bentrok lagi. Pertimbangkan membuat generate_code juga memeriksa tabel detail. Juga di Purchase_order_non_material::index kolom harga_po memakai dua JOIN ke dt_trans_po_non_material (alias c dan j) lalu SUM, sehingga nilainya bisa terhitung berlipat.',
    file: 'Database lokal: dt_trans_po_non_material, warehouse_adjustment_detail. Referensi kode: purchase_order_non_material/models/Pr_model.php (generate_code), controllers/Purchase_order_non_material.php (index)',
  },
  {
    tanggal: '2026-12-03', modul: 'Receive Invoice (purchase_order_payment) - tab Incoming',
    problem: 'Saat membuka Receive Invoice Incoming muncul popup: DataTables warning: table id=DataTables_Table_1 - Requested unknown parameter 1 for row 0, column 1.',
    penyebab: 'Di views/list_inc.php, kalau tidak ada incoming yang belum di-invoice, kode menambahkan satu baris pesan dengan colspan 7 di dalam tbody. DataTables versi 2.0.7 tidak mendukung baris dengan colspan dan membacanya sebagai data, sehingga muncul peringatan. Daftar kosong itu sendiri benar: incoming TRS26120001 (category incoming non rutin) sudah punya invoice IV-202612 (tipe Incoming, src nm, status waiting_checker), sehingga memang disembunyikan dari daftar belum di-invoice.',
    perbaikan: 'views/list_inc.php: (1) baris if empty ... tr colspan 7 ... endif dihapus (3 baris); (2) inisialisasi DataTable diberi opsi language emptyTable dengan teks Tidak ada incoming yang belum di-invoice. Popup sudah hilang setelah perbaikan. Berlaku juga untuk view lain di modul ini bila memakai pola colspan yang sama dan DataTables 2.',
    file: 'application/modules/purchase_order_payment/views/list_inc.php',
  },
  {
    tanggal: '2026-12-04', modul: 'Receive Invoice (purchase_order_payment) - Daftar Invoice',
    problem: 'Memilih radio Daftar Invoice di /purchase_order_payment memunculkan popup DataTables warning: Ajax error (tn/7). Response get_invoice_list di tab Network: Database Error 1054 Unknown column rp.sts_reject in field list.',
    penyebab: 'Query Purchase_order_payment_model::get_invoice_list membaca kolom request_payment yang belum ada di database lokal: sts_reject, sts_reject_manage, reject_reason. Lima kolom lain yang dipakai modul (id, no_request, status, app_checker, tanggal) sudah ada. Kolom reject tetap dibutuhkan walau Receive Invoice tidak punya fungsi reject, karena query daftar dan halaman detail tetap membacanya.',
    perbaikan: 'Dijalankan di database lokal: ALTER TABLE request_payment ADD COLUMN sts_reject TINYINT NOT NULL DEFAULT 0, ADD COLUMN sts_reject_manage TINYINT NOT NULL DEFAULT 0, ADD COLUMN reject_reason TEXT NULL. Dicek lewat information_schema: kedelapan kolom yang dipakai modul kini ada. Berhasil. CATATAN MIGRASI SERVER: ALTER yang sama harus dijalankan di server (bersama kolom ids_inv dan no_invoice di request_payment dan payment_approve, serta kolom tr_invoice_po dan request_payment yang dicatat pada entri sebelumnya).',
    file: 'Tabel request_payment. Referensi: purchase_order_payment/models/Purchase_order_payment_model.php (get_invoice_list)',
  },
  {
    tanggal: '2026-12-04', modul: 'Request Payment - Approval Management (tipe po)',
    problem: 'Klik Approve di Approval Management untuk invoice IV-202612-00002 gagal. Response save_approval: Database Error 1054 Unknown column sts_reject in field list, pada INSERT INTO payment_approve.',
    penyebab: 'save_approval() menyalin seluruh baris request_payment ke payment_approve. Setelah kolom sts_reject, sts_reject_manage, dan reject_reason ditambahkan ke request_payment (lihat entri sebelumnya), salinan itu ikut membawa ketiga kolom tersebut, sedangkan payment_approve belum memilikinya.',
    perbaikan: 'Dijalankan di database lokal: ALTER TABLE payment_approve ADD COLUMN sts_reject TINYINT NOT NULL DEFAULT 0, ADD COLUMN sts_reject_manage TINYINT NOT NULL DEFAULT 0, ADD COLUMN reject_reason TEXT NULL. Dicek lewat information_schema: ketiga kolom ada. Tidak ada perubahan kode. CATATAN MIGRASI SERVER: ALTER ini harus dijalankan juga di server dan urutannya setelah ALTER request_payment yang menambah kolom yang sama.',
    file: 'Tabel payment_approve. Referensi: request_payment/controllers/Request_payment.php (save_approval)',
  },
  {
    tanggal: '2026-12-04', modul: 'Pembayaran Material - Form Payment (supplier tidak muncul)',
    problem: 'Di /pembayaran_material/form_payment_new/?id_payment=BK--1226-0002 (invoice Incoming IV-202612-00002) kotak Supplier kosong dan kolom Supplier di daftar request payment juga kosong. Nilai supplier_input yang ikut tersimpan saat pembayaran akan kosong.',
    penyebab: 'Pencarian supplier untuk invoice dari Incoming Non Material tidak jalan karena tiga hal: (1) pengenal nomor incoming memakai strpos(no_po, TRS1), padahal nomor Des 2026 adalah TRS2612xxxx sehingga tidak cocok; (2) pencarian PO membandingkan no_ipp dengan kolom no_po, padahal no_ipp berisi no_surat (PO-001/MP/12/2026) sedangkan no_po berisi P2600001; (3) nomor PO dicari dari tabel tr_incoming_check, padahal incoming departemen menyimpan datanya di warehouse_adjustment (insert ke tabel check di Incoming_departemen sudah dikomentari). Terbukti lewat SQL: tr_incoming_check kosong untuk TRS26120001, sedangkan warehouse_adjustment berisi kode TRS26120001 dengan no_ipp PO-001/MP/12/2026.',
    perbaikan: 'Di tiga view modul pembayaran_material, pada lima blok yang sama (form_payment_new baris 13 dan 228 beserta blok SQL-nya, list_request_payment baris 34, view_payment_new baris 16 dan 191): (a) strpos(no_po, TRS1) !== false diganti strpos(no_po, TRS) === 0; (b) query no_surat ditambah OR a.no_surat IN (...) selain a.no_po IN (...); (c) from(tr_incoming_check a) diganti from(warehouse_adjustment a). Total 15 baris diganti. Supplier sekarang muncul otomatis. CATATAN UNTUK PROGRAMMER: tr_incoming_check mungkin dipakai alur lama, sehingga invoice lama di server yang masih bergantung padanya perlu diperiksa sebelum perubahan ini dipindahkan. Disarankan juga menyepakati isi no_ipp (nomor PO atau nomor surat) di seluruh modul.',
    file: 'application/modules/pembayaran_material/views/form_payment_new.php; list_request_payment.php; view_payment_new.php',
  },
  {
    tanggal: '2026-12-04', modul: 'Incoming Departemen - Qty Belum Dikirim',
    problem: 'Pada incoming kedua untuk PO yang sama, barang perbaikan mesin produksi tetap menampilkan Qty Belum Dikirim 1.00 padahal sudah diinput di incoming TRS26120001 (qty_oke 1 tersimpan benar di warehouse_adjustment_detail).',
    penyebab: 'Di views/modal_incoming.php baris 58, jumlah incoming sebelumnya dicari dengan b.no_ipp = valx no_po, yaitu a.no_po (P2600001). Sedangkan saat incoming disimpan, warehouse_adjustment.no_ipp berisi nomor surat PO (PO-001/MP/12/2026). Dua nilai itu tidak pernah sama sehingga incoming sebelumnya tidak pernah terhitung dan Qty Belum Dikirim selalu sama dengan Qty PO. process_incoming sendiri memakai nomor surat sehingga hanya tampilan modal yang tidak konsisten.',
    perbaikan: 'views/modal_incoming.php baris 58 diganti menjadi where_in b.no_ipp dengan array_merge([valx no_po], (array) no_po). Variabel no_po di view berupa array (dipakai implode di baris 3). Pencarian kini cocok untuk nomor PO maupun nomor surat. Hasil uji: sesuai (barang yang sudah diterima penuh terkunci).',
    file: 'application/modules/incoming_departemen/views/modal_incoming.php',
  },
  {
    tanggal: '2026-12-04', modul: 'Request Payment - halaman index (database view)',
    problem: 'Halaman /request_payment/index error. Response get_data_req_payment dan get_summary_cards: Database Error 1449 The user specified as a definer (alief@_gateway) does not exist, pada query ke v_request_payment.',
    penyebab: 'View MySQL v_request_payment dibuat di server oleh user alief dari host _gateway. Saat struktur disalin ke database lokal (Navicat Structure Sync), nama pembuat (DEFINER) ikut tersalin, tetapi MySQL lokal tidak punya user tersebut. Tidak hanya satu view: sedikitnya 13 view (v_kasbon_list, v_nota_retur, v_request_payment, v_retur_incoming, v_stock_lot_realtime, view_control_po, view_efaktur_invoice, dan lainnya) memakai definer yang sama.',
    perbaikan: 'Dijalankan di MySQL lokal (bukan di repo): CREATE USER alief@_gateway ACCOUNT LOCK; GRANT SELECT ON *.* TO alief@_gateway. Pilihan ini menggantikan rencana mengubah definer satu per satu agar isi view tetap identik dengan server. User terkunci sehingga tidak bisa dipakai login. Hasil uji: SELECT dari v_request_payment dan halaman index berhasil. Berlaku untuk database lokal saja; di server tidak perlu tindakan.',
    file: 'MySQL lokal (user alief@_gateway). Referensi: request_payment/models/Request_payment_model.php (query v_request_payment)',
  },
  {
    tanggal: '2026-12-04', modul: 'Inventory (inventory_4) - Master Material ROLL: Spesifikasi',
    problem: 'Pada Add dan Edit master material ROLL (inventory_4/detail/B2000001), kolom Spesifikasi masih berupa input teks bebas, belum memilih dari Master Spesifikasi (master_spesifikasi). Form Sheet sudah memilih dari master.',
    penyebab: 'Form ROLL (add_inventory.php dan edit_inventory.php) memakai input teks nm_inventory, dan saveNewInventory serta saveEditInventory hanya menyimpan teks itu ke kolom spek tanpa mengisi id_spesifikasi. Akibatnya spesifikasi tidak terhubung ke master, penulisan bisa berbeda-beda, dan Material Ekuivalen ROLL (yang membandingkan id_spesifikasi) tidak bisa cocok untuk ROLL yang dibuat lewat form ini.',
    perbaikan: 'Form dibuat sama dengan Sheet. (1) View Add dan Edit: input teks diganti dropdown id_spesifikasi yang terisi dari ms_spesifikasi sesuai Type Alloy (memakai endpoint yang sudah ada inventory_4/sheet_opsi, level spek), ditambah input tersembunyi nm_inventory berisi nama spesifikasi agar pembuat Nama Material tetap jalan; fungsi load_spek dan handler change ditambahkan; id_spek Material Ekuivalen mengikuti dropdown. Pada Edit, Nama Material hanya disusun ulang bila user sendiri yang mengganti spesifikasi (cek originalEvent), sehingga membuka form tidak mengubah nama lama. (2) Controller: saveNewInventory dan saveEditInventory memvalidasi spesifikasi (wajib, sesuai rantai Type, Ferous, Type Alloy lewat validasi_hierarki), lalu menyimpan spek dari master dan mengisi id_spesifikasi. (3) editInventory: ROLL lama yang id_spesifikasi-nya kosong dicocokkan otomatis lewat nama spesifikasi dan Type Alloy yang sama; bila tidak ada yang cocok, user memilih manual. (4) Dropdown Spesifikasi memakai Chosen (kotak pencarian, pencarian mencocokkan sebagian nama) agar pemilihan lebih cepat; atribut required dilepas dari dropdown karena kontrol yang disembunyikan Chosen membuat browser gagal memvalidasi, validasi wajib pilih dilakukan di controller. Pada Edit, penanda pemuatan awal (_spekLoading) dipakai menggantikan cek originalEvent karena Chosen memicu change tanpa originalEvent. Hasil uji: Add dan Edit ROLL berhasil, kotak pencarian spesifikasi berfungsi, dan kolom id_spesifikasi di ms_inventory_category3 terisi setelah simpan.',
    file: 'application/modules/inventory_4/controllers/Inventory_4.php; application/modules/inventory_4/views/add_inventory.php; application/modules/inventory_4/views/edit_inventory.php',
  },
  {
    tanggal: '2026-12-04', modul: 'Inventory (inventory_4) - Master Material SHEET: kotak pencarian Spesifikasi',
    problem: 'Dropdown Spesifikasi pada Add, Edit, dan Copy master material SHEET (inventory_4/detail/B2000002) belum punya kotak pencarian, sehingga memilih dari daftar spesifikasi yang panjang lambat. Permintaan user: samakan dengan form ROLL.',
    penyebab: 'Dropdown Spesifikasi (f_spek) di views/sheet_form.php berupa select biasa dan library Chosen belum dimuat di halaman ini (form ROLL memuatnya sendiri di add_inventory.php dan edit_inventory.php).',
    perbaikan: 'views/sheet_form.php: memuat CSS dan JS Chosen 1.8.7 (sumber yang sama dengan form ROLL), mengaktifkan Chosen pada f_spek dengan pencarian sebagian nama (search_contains) dan teks Spesifikasi tidak ditemukan, serta menambahkan pemicu chosen:updated pada fungsi load() supaya daftar ikut diperbarui saat Type Alloy diganti. Tidak ada perubahan controller maupun database. Hasil uji: kotak pencarian Spesifikasi berfungsi pada form SHEET, dikonfirmasi user.',
    file: 'application/modules/inventory_4/views/sheet_form.php',
  },
  {
    tanggal: '2026-12-04', modul: 'Inventory (inventory_4) - Material Ekuivalen (ROLL dan SHEET): thickness harus sama',
    problem: 'Pada detail, Add, dan Edit material ROLL (B2000001) maupun SHEET (B2000002), daftar Material Ekuivalen masih menampilkan material dengan thickness berbeda (contoh: SHEET thickness 1.40 menampilkan material ROLL thickness 0.35 dan 0.50 berelasi Manual).',
    penyebab: 'Syarat thickness sama hanya diterapkan pada ekuivalen otomatis (spesifikasi sama dan thickness sama). Relasi manual dan relasi berantai (A=B dan B=C berarti A=C) di Inventory_4_model::eq_calc ditampilkan tanpa memeriksa thickness, dan pencarian untuk menambah manual (eq_cari) juga menampilkan material dengan thickness berapa pun.',
    perbaikan: 'models/Inventory_4_model.php: eq_calc kini menyaring thickness untuk relasi manual dan berantai (rantai tidak diteruskan lewat material yang thickness-nya berbeda); eq_cari menerima parameter thickness sehingga hanya menawarkan material dengan thickness sama. Bila thickness material yang sedang dibuka belum diisi, filter belum berlaku. controllers/Inventory_4.php: ekuivalen_cari meneruskan thickness ke eq_cari; teks keterangan di eq_html diperbarui (material dengan thickness berbeda tidak ditampilkan). Catatan: pasangan manual lama yang beda thickness tetap ada di tabel ms_material_ekuivalen tetapi tidak tampil; pada saat material disimpan ulang, pasangan yang tidak tampil itu ikut terhapus karena penyimpanan mengikuti daftar yang tampil. Hasil uji: daftar Material Ekuivalen pada ROLL dan SHEET hanya menampilkan thickness yang sama, dikonfirmasi user. Pembersihan data (dijalankan user di MySQL lokal): DELETE pada ms_material_ekuivalen untuk pasangan tipe manual yang thickness kedua materialnya berbeda (hanya thickness berisi angka), Affected rows: 2 (sesuai dua pasangan ROLL 0.35 dan 0.50 terhadap SHEET 1.40 pada contoh). Pasangan dengan thickness kosong atau bukan angka sengaja tidak disentuh. Bila dijalankan di server, mulai dari query SELECT pemeriksaan terlebih dahulu.',
    file: 'application/modules/inventory_4/models/Inventory_4_model.php; application/modules/inventory_4/controllers/Inventory_4.php',
  },
  {
    tanggal: '2026-12-11',
    modul: 'Incoming Departemen (incoming_departemen) - incoming parsial belum bisa',
    problem: 'Di halaman incoming_departemen, penerimaan sebagian (qty diterima lebih kecil dari Qty Belum Dikirim) sering ditolak dengan pesan Please make sure all qty are not exceeding the limit, padahal di mockup (incoming_departemen.html) incoming parsial bisa. Terima penuh justru lolos.',
    penyebab: 'Validasi JavaScript tombol Save (views/index.php) membandingkan qty diterima dengan sisa qty sebagai teks, bukan angka: misalnya 5 dibanding 10 dibaca seperti urutan kamus sehingga 5 dianggap lebih besar dari 10. Selain itu cek qty wajib diisi tidak pernah berjalan (syarat value kosong dan null sekaligus), dan controller tetap menyimpan baris barang yang tidak diterima dengan qty 0.',
    perbaikan: 'views/index.php (#saveINMaterial): qty diterima dan sisa diubah ke angka (parseFloat, koma ribuan dibuang) sebelum dibandingkan; wajib minimal satu barang dengan qty lebih dari 0 (pesan: Isi Qty Diterima minimal satu barang), sama dengan mockup. controllers/Incoming_departemen.php process_incoming: barang dengan qty diterima 0 atau kosong dilewati (tidak disimpan ke warehouse_adjustment_detail), dan simpan ditolak bila total qty diterima 0. Bagian Incoming Asset tidak diubah. Dikerjakan langsung oleh Claude atas izin sementara user; lolos php -l. Catatan terbuka: bila lebih dari satu PO dicentang sekaligus, no_ipp tersimpan gabungan (A,B) sehingga sisa qty dan daftar PO tidak mengenali incoming itu; sementara lakukan incoming satu PO per transaksi.',
    file: 'application/modules/incoming_departemen/views/index.php; application/modules/incoming_departemen/controllers/Incoming_departemen.php',
  },
  {
    tanggal: '2026-12-11',
    modul: 'Receive Invoice (purchase_order_payment) - error 1054 Unknown column no_jurnal saat simpan invoice',
    problem: 'Saat menyimpan Receive Invoice (contoh: tipe Incoming, invoice Inv-DP-Inc1, incoming TRS26120003, PT.CYGNUS CYRUS CEMERLANG) muncul A Database Error Occurred: Error Number 1054, Unknown column no_jurnal in field list, UPDATE tr_invoice_po SET no_jurnal = 101-AJV2600009 WHERE id = IV-202612-00004.',
    penyebab: 'Purchase_order_payment_model::save_invoice_with_request menyimpan nomor jurnal otomatis (JV009 DP, JV011/JV008 Incoming) ke kolom tr_invoice_po.no_jurnal, dan kodenya menyebut migrasi 003_invoice_po_no_jurnal.sql, tetapi file migrasi itu belum pernah dibuat sehingga kolomnya tidak ada. Efek samping: invoice batal tersimpan (InnoDB, rollback), tetapi header jurnal di acc_javh (tabel MyISAM, tidak ikut rollback) tertinggal tanpa detail: 101-AJV2600008 dan 101-AJV2600009 (dua kali percobaan, masing-masing Rp 2.156.000).',
    perbaikan: 'Dibuat specs/docs/handover/receive-invoice/migrations/003_invoice_po_no_jurnal.sql (+ .down.sql): ALTER TABLE tr_invoice_po ADD COLUMN no_jurnal VARCHAR(25) NULL setelah id_request_payment + index idx_invpo_no_jurnal. Dijalankan Claude di metalsindo_live lokal atas instruksi langsung user (2026-12-11), setelah backup tr_invoice_po dan dua header jurnal yatim ke C:/Users/sensi/Downloads/backup_migrasi_ros_2026-12-11/backup_fix_invoice_po_no_jurnal.sql. Dua header yatim 101-AJV2600008 dan 101-AJV2600009 dihapus dari acc_javh (hanya yang tanpa baris acc_jurnal; 2 baris). Hasil cek: tidak ada lagi header acc_javh tanpa detail; kolom tr_invoice_po lain yang dipakai modul sudah ada. Kode PHP tidak diubah. Langkah user: simpan ulang invoice yang tadi gagal. Nomor jurnal diambil dari nomor terbesar + 1, jadi setelah dua header yatim dihapus nomor 101-AJV2600008 akan dipakai lagi (tidak ada nomor loncat).',
    file: 'specs/docs/handover/receive-invoice/migrations/003_invoice_po_no_jurnal.sql; 003_invoice_po_no_jurnal.down.sql; tabel tr_invoice_po, acc_javh (database lokal)',
  },
  {
    tanggal: '2026-12-11',
    modul: 'Pembayaran Material (pembayaran_material) - error 1054 Unknown column no_jurnal saat Save Payment',
    problem: 'Di form_payment_new (pembayaran_material), tombol Save Payment (save_payment) gagal: A Database Error Occurred, Error Number 1054, Unknown column no_jurnal in field list, UPDATE tr_payment_paid SET no_jurnal = 101-ABK2600006 WHERE id = BK--1226-0003. Nilai pembayaran Rp 2.156.000.',
    penyebab: 'Pembayaran_material::_insert_jurnal_payment menyimpan nomor jurnal BUK ke kolom tr_payment_paid.no_jurnal (dipakai juga untuk menampilkan jurnal pembayaran), tetapi kolom itu belum pernah dibuat di tabel tr_payment_paid (hanya id, bank_charge, created_by, created_on). Efek samping dua kali percobaan: data pembayaran batal (InnoDB, rollback), tetapi tabel MyISAM tidak ikut batal: header jurnal acc_japh 101-ABK2600005 dan 101-ABK2600006 tanpa detail, 4 baris jurnaltras (nomor BUK007BK--1226-0003257 dan BUK007BK--1226-0003397), dan counter acc_pastibisa_tb_cabang.nobuk cabang 101 naik 2 (218 ke 220).',
    perbaikan: 'Dibuat application/modules/pembayaran_material/migrations/001_payment_paid_no_jurnal.sql (+ .down.sql): ALTER TABLE tr_payment_paid ADD COLUMN no_jurnal VARCHAR(25) NULL setelah bank_charge + index idx_paid_no_jurnal. Dijalankan Claude di metalsindo_live lokal atas instruksi langsung user (2026-12-11), setelah backup tr_payment_paid dan baris sisa ke C:/Users/sensi/Downloads/backup_migrasi_ros_2026-12-11/backup_fix_payment_paid_no_jurnal.sql. Pembersihan: hapus 2 header acc_japh yatim (hanya yang tanpa baris acc_jurnal), hapus 4 baris jurnaltras sisa, nobuk cabang 101 dikembalikan 220 ke 218. Kolom tabel lain yang ditulis save_payment sesudahnya (tr_kartu_hutang, jurnaltras, acc_japh) sudah dicek ada. Kode PHP tidak diubah. Catatan terbuka: acc_japh 101-ABK2600003 (2026-12-10, Rp 4.109.560, TES FAT PEMBAYARAN DP A) dan 101-ABK2600004 (Pelunasan Asset FAT) sudah ada sebelumnya dengan detail jurnal tetapi tanpa baris tr_payment_paid; karena nomor pembayaran diambil dari tr_payment_paid, pembayaran berikutnya kembali memakai BK--1226-0003 sehingga no_reff jurnal lama dan baru sama. Tidak disentuh; perlu dicek user apakah jurnal 03 dan 04 itu sisa uji FAT yang harus dihapus.',
    file: 'application/modules/pembayaran_material/migrations/001_payment_paid_no_jurnal.sql; 001_payment_paid_no_jurnal.down.sql; tabel tr_payment_paid, acc_japh, jurnaltras, acc_pastibisa_tb_cabang (database lokal)',
  },
  {
    tanggal: '2026-12-11',
    modul: 'Purchase Order Material dan Non Material - nomor sistem PO (no_po) bisa bentrok',
    problem: 'Nomor sistem PO (format P + tahun + 5 digit) untuk PO Material baru bisa sama dengan nomor yang sudah dipakai: tr_purchase_order kosong sehingga PO Material berikutnya mendapat P2600001, padahal P2600001 dan P2600002 sudah dipakai PO Non Material (termin di tr_top_po ikut terbaca), dan dt_trans_po masih menyimpan detail PO lama tanpa header P2600691-P2601011 (321 PO, dipakai 16.867 baris dt_incoming dan 16.918 baris stock_material). PO baru bisa mewarisi detail atau termin DP milik PO lain.',
    penyebab: 'generate_code di purchase_order/models/Pr_model.php hanya mengambil MAX(no_po) dari tr_purchase_order, dan generate_code di purchase_order_non_material/models/Pr_model.php hanya dari tr_purchase_order_non_material, padahal kedua jenis PO berbagi format nomor dan tabel tr_top_po (dikunci no_po saja), serta header PO Material lama sudah terhapus sementara detailnya tidak.',
    perbaikan: 'Dibuat application/helpers/po_nomor_helper.php fungsi po_nomor_berikut(tahun): nomor berikutnya = nomor terbesar di kedua tabel header PO (tahun yang sama) + 1, lalu dilompati selama nomor sudah dipakai di tr_purchase_order, tr_purchase_order_non_material, dt_trans_po, atau tr_top_po. Kedua generate_code memanggil helper ini (Non Material: parameter tanggal kini opsional, kosong = hari ini). Detail PO lama tidak dihapus karena masih dipakai incoming dan stok. Uji: nomor berikutnya P2600004; simulasi bila urutan sudah sampai P2600690, nomor melompati blok detail lama dan mendapat nomor kosong pertama (P2601005, celah yang tidak dipakai di dt_trans_po, dt_incoming, stock_material). Data contoh PO Import diganti nomornya dari P2601012 menjadi P2600003 (tr_purchase_order, dt_trans_po no_po dan id_dt_po, tr_top_po; belum dipakai ROS atau invoice), dan file ros/migrations/003_contoh_po_import(.down).sql disesuaikan. Backup: C:/Users/sensi/Downloads/backup_migrasi_ros_2026-12-11/backup_ganti_nomor_po_contoh.sql. Dikerjakan langsung oleh Claude atas izin user.',
    file: 'application/helpers/po_nomor_helper.php (baru); application/modules/purchase_order/models/Pr_model.php; application/modules/purchase_order_non_material/models/Pr_model.php; application/modules/ros/migrations/003_contoh_po_import.sql dan .down.sql; tabel tr_purchase_order, dt_trans_po, tr_top_po (data contoh)',
  },
  {
    tanggal: '2026-12-11',
    modul: 'Database lokal metalsindo_live - kolom ROS dan HS Code hilang setelah Navicat Structure Synchronization (HFG Dev ke Lokal)',
    problem: 'User belajar membandingkan database lokal dengan server HFG Dev memakai Navicat Structure Synchronization dan menekan Start dengan arah Source HFG Dev (metalsindo_dev) ke Target Local (metalsindo_live). Navicat menyamakan struktur lokal dengan Dev: kolom tambahan yang belum ada di Dev ikut dihapus. Proses berhenti di 4630/4647 dengan 1 error (1050: view MASTER MATERIAL NAMA SUPPLIER already exists).',
    penyebab: 'Structure Synchronization membuat Target sama persis dengan Source, termasuk ALTER TABLE ... DROP COLUMN untuk kolom yang hanya ada di Target. Kolom hasil migrasi ROS Tahap 2-6 dan inventory_4 belum ada di server Dev. Yang hilang: ms_inventory_category3.nm_alias dan hscode (beserta isinya); 38 kolom tambahan tr_ros; 10 kolom tambahan tr_ros_detail (price_unit kembali DECIMAL(20,2)); tr_ros_custom_pib.no_ref; dan index tambahannya. Tabel yang hanya ada di lokal (hscode, master_forwarding_cost, tr_ros_coil, dll.) tidak terhapus karena opsi delete tidak dicentang. Data menu/permission tidak terpengaruh. tr_ros masih kosong sehingga tidak ada data ROS yang hilang. Error 1050 terjadi karena MySQL Windows memakai lower_case_table_names = 1 sehingga nama view huruf besar dan kecil dianggap sama. Temuan lain: 8 view (asset_jurnal, asset_nilai, master_material_supplier, material_baru, material_supplier, ms_material_kategori3, stock_lv2, stock_lv3) berisi definisi sementara (select 1 AS ...) dan di server Dev pun sama, sehingga sinkron ulang view hanya untuk view tersebut (8 OK, 0 error) tidak memperbaikinya; yang aktif dipakai hanya asset_jurnal/asset_nilai (modul Asset). Definisi asli perlu diambil dari server produksi (SHOW CREATE VIEW) oleh programmer.',
    perbaikan: 'Backup ms_inventory_category3, tr_ros, tr_ros_detail, tr_ros_custom_pib ke C:/Users/sensi/Downloads/backup_migrasi_ros_2026-12-11/backup_pemulihan_kolom_setelah_navicat.sql. Dijalankan ulang hanya bagian ALTER TABLE dari inventory_4/001, ros/001, ros/002, incoming_from_ros/001, finalize_incoming/001 (INSERT menu/permission tidak diulang karena masih ada), lalu HS Code dan nm_alias 2 material contoh (I2601436 HSC26-00007, I2601423 HSC26-00001) diisi lagi. Verifikasi: tr_ros 59 kolom (21 + 38), tr_ros_detail 27 (17 + 10), tr_ros_custom_pib 7, price_unit DECIMAL(20,6), semua index kembali, permission 1252-1259 dan menu 367/368 masih ada. Pelajaran: di Structure Synchronization cukup Compare untuk melihat; jangan Start tanpa membaca Deployment Script (cari DROP COLUMN / DROP TABLE), dan jangan sinkron struktur tabel dari Dev ke lokal selama kolom modul baru belum ada di Dev. Dikerjakan langsung oleh Claude atas izin user.',
    file: 'Tabel ms_inventory_category3, tr_ros, tr_ros_detail, tr_ros_custom_pib (struktur dipulihkan dari file migrasi); tidak ada file kode yang diubah',
  },
  {
    "tanggal": "2026-12-14",
    "modul": "Receive Invoice (DP, Progress, Incoming) - Nilai Invoice kurang 1/12",
    "problem": "Nilai Invoice dihitung DPP (11/12) + PPN. Contoh nilai 2.754.000 menjadi 2.827.440, seharusnya 3.056.940. Request Payment ikut kurang, dan Unbilled Purchase tersisa 1/12.",
    "penyebab": "DPP nilai lain 11/12 adalah dasar pajak, bukan harga yang dibayar, tetapi dipakai sebagai pokok invoice dan debit jurnal.",
    "perbaikan": "Atas izin user (Accounting sudah konfirmasi 14 Des 2026): total = nilai + PPN; jurnal memakai nilai sebelum PPN (total invoice - PPN). Diuji dengan database tiruan (JV005/008/009/011 balance), tanpa menulis ke database. Belum diuji Save di aplikasi oleh user. Invoice yang sudah tersimpan tidak diubah.",
    "file": "application/modules/purchase_order_payment/controllers/Purchase_order_payment.php; models/Jurnal_model.php; views/add.php; specs/ui-mockup/assets/proc_fin.js"
  },
  {
    "tanggal": "2026-12-14",
    "modul": "Receive Invoice (DP, Progress, Incoming) - PO Material Import tanpa PPN",
    "problem": "Invoice untuk PO Import menambahkan PPN (hanya Incoming dari ROS yang tanpa PPN). Form Progress juga selalu mengirim src=nm walaupun PO Material.",
    "penyebab": "Pengecekan tanpa PPN hanya berdasarkan tr_ros. views/add_pro.php mengunci input src ke \"nm\".",
    "perbaikan": "Atas instruksi user: PO Material berjenis Import (tr_purchase_order.loi) tanpa PPN pada DP, Progress, dan Incoming; Faktur Pajak tidak wajib; add_pro.php mengirim src sesuai PO. Diuji dengan objek tiruan (Import dan Lokal), tanpa menulis ke database. Belum diuji Save di aplikasi oleh user.",
    "file": "application/modules/purchase_order_payment: controllers/Purchase_order_payment.php; models/Purchase_order_payment_model.php; views/add.php, add_pro.php, add_inc.php, view.php"
  },
  {
    "tanggal": "2026-12-15",
    "modul": "Master Jurnal (BUK004, JV008, BUK010, JV007) dan qty PO Non Material",
    "problem": "BUK004 2108-01-04 tertulis Kredit; JV008 mendebit 2106-01-01 untuk Import; BUK010 biaya admin ke 7401-01-02 Interest Income; JV007 p2 tertulis Debit; qty PO Non Material bertipe int sehingga 0,5 tidak tersimpan.",
    "penyebab": "Data template jurnal dan tipe kolom di database lokal.",
    "perbaikan": "Atas izin user, di database lokal: BUK004 p3 = D; JV008 p1 = 2106-01-02; BUK010 p2 = 7401-01-03; JV007 p2 = K; migrasi purchase_order_non_material/001_qty_desimal.sql dijalankan (jumlah data tidak berubah). Backup C:/Users/sensi/Downloads/backup_2026-12-15/backup_sebelum_perbaikan.sql. Server lain perlu perubahan yang sama."
  },
  {
    "tanggal": "2026-12-16",
    "modul": "Expense: Approval Expense By Management",
    "problem": "Halaman expense/list_expense_approval_manage menampilkan Database Error 1054: Unknown column 'a.sts_finance'.",
    "penyebab": "Tabel tr_expense belum punya kolom approval Finance yang dipakai kode (ada di database acuan hfg_dev).",
    "perbaikan": "Migrasi expense/migrations/001_tr_expense_approval_finance.sql (+down) menambah total_kasbon, sts_finance, app_finance_date, reject_reason_finance. Sudah dijalankan di database lokal; server lain perlu dijalankan juga."
  },
  {
    "tanggal": "2026-12-20",
    "modul": "Expense: Approval Expense (tombol Approve tidak merespons)",
    "problem": "Di Approval Expense dan Approval Expense Management, klik Approve pada form detail tidak memunculkan popup dan tidak ada respons.",
    "penyebab": "index_approval.php dan index_approval_manage.php memuat SweetAlert2 v11 dari CDN, yang menimpa fungsi swal() bawaan aplikasi. Form detail (form.php) memakai cara panggil lama swal({...}, callback) sehingga tidak berjalan.",
    "perbaikan": "Baris pemuatan sweetalert2@11 dihapus dari kedua view; satu pemanggilan Swal.fire di index_approval_manage.php diganti swal() bawaan. Belum diuji di browser."
  },
  {
    "tanggal": "2026-12-20",
    "modul": "Migrasi pengajuan_rutin/001 dan request_payment/001: sintaks MySQL",
    "problem": "Kedua migrasi memakai ADD COLUMN/KEY IF NOT EXISTS (hanya MariaDB) sehingga error di MySQL 8.",
    "penyebab": "Migrasi ditulis untuk MariaDB 10.4.",
    "perbaikan": "Kata IF NOT EXISTS pada ADD COLUMN/KEY dihapus; file kini cocok untuk MySQL dan MariaDB tetapi harus dijalankan sekali (tidak idempotent). Di database lokal sudah terpasang lewat skrip bantu; lima migrasi hasil git pull 20 Des (expense 002, pengajuan_rutin 001, request_mutasi 001, request_payment 001 dan 002) sudah dijalankan di lokal."
  },
  {
    "tanggal": "2026-12-20",
    "modul": "Expense: Approval Finance petty cash (form_pc)",
    "problem": "Pada Approval Expense By Finance untuk expense petty cash (contoh ER-2026-00044), tombol Approve dan Reject tidak bisa diklik.",
    "penyebab": "form_pc.php memakai $(\"#frm_data :input\").prop(\"disabled\", true) pada mode approval; selector :input ikut mencakup <button>, sehingga tombol Approve/Reject ikut dinonaktifkan (form.php sudah mengecualikan tombol).",
    "perbaikan": "Selector diubah menjadi .not(\"button\") pada mode view dan approval. Pustaka SweetAlert2 form_pc juga dipindah dari CDN ke assets/plugins/sweetalert2. Sudah diuji user (20 Des 2026): tombol Approve dapat diklik dan berfungsi."
  },
  {
    "tanggal": "2026-12-20",
    "modul": "Purchase Request dari Material Planning (purchase_request/add_pr)",
    "problem": "Tombol Create PR di Material Planning (contoh SPK MKT-SPK/26/XII/0002) membuka form yang tampilan dan kolomnya berbeda dari purchase_request/add (tidak ada Qty Sheet dan Weight / Sheet, urutan kolom Material dulu baru Bentuk).",
    "penyebab": "Update 15-17 Des 2026 (Bentuk dulu baru Material, Qty Sheet, Weight / Sheet, lebar kolom) hanya diterapkan ke Add.php; Addpr.php (form add_pr) tidak ikut diperbarui.",
    "perbaikan": "Addpr.php disamakan dengan Add.php. Baris material tetap terisi otomatis dari detail SPK Marketing (Bentuk dipilih, Material dimuat, lalu width/length/supplier terisi lewat CariProperties). Tambahan 20 Des 2026: kebutuhan dari SPK ikut terisi otomatis (Total Weight, Qty Sheet terhitung dari berat per lembar, Width, Length, Tanggal Dibutuhkan) dan tetap bisa diedit; datanya langsung dari dt_spkmarketing (view_material_planning menggandakan baris I2500979 karena tabel tr_spk_marketing punya dua header dengan id_spkmarketing P2600001 yang sama, sehingga form sempat muncul 2 baris). Link Create PR kini membawa ?m=kode material (Inventory_4_model.php) supaya hanya baris yang diklik yang dimuat, karena di data lokal dua baris SPK MKT-SPK/26/XII/0002 memakai id_dt_spkmarketing yang sama (P2600001-1). Belum diuji di browser."
  },
  {
    "tanggal": "2026-12-20",
    "modul": "SPK Marketing: kode SPK kembar (P2600001 dipakai dua SPK)",
    "problem": "SPK MKT-SPK/26/XII/0002 memakai id_spkmarketing P2600001 yang sama dengan MKT-SPK/26/XII/0001, sehingga detailnya bertumpuk dan Material Planning serta form PR menampilkan baris ganda.",
    "penyebab": "Inventory_4_model::generate_code() memakai MAX(id_spkmarketing) sebagai teks. Data uji TESTFAT01 / TESTEKV01 lebih besar dari P26..., angka urut terbaca 0 sehingga kode selalu P2600001. Tabel tr_spk_marketing juga tidak punya kunci unik.",
    "perbaikan": "generate_code() kini hanya menghitung id berpola P + 7 angka dan mengulang naik bila kode sudah ada. Data lokal: SPK 0002 dipindah ke P2600002 (tr_spk_marketing, dt_spkmarketing id 33165 menjadi P2600002-1, dt_spkmarketing_loading id 33109 menjadi P2600002-1). Indeks unik uq_tr_spk_marketing_id ditambahkan (query ada di History Tabel Baru). Di database lain: cek dulu kode kembar sebelum menambah indeks. Belum diuji di browser."
  },
  {
    "tanggal": "2026-12-20",
    "modul": "Purchase Order Material: supplier bebas dipilih (purchase_order add, add_sheet, edit, edit_sheet)",
    "problem": "Pilihan Supplier di PO Material dibatasi supplier bawaan material pada PR; PR dan baris material juga hanya muncul bila supplier PR sama dengan supplier PO.",
    "penyebab": "Daftar supplier diambil dari dt_trans_pr.suplier; getPR() dan AddMaterial_Direct() memfilter PR / baris menurut supplier itu; po_multi_pr.php melepas PR saat supplier diganti.",
    "perbaikan": "Daftar supplier kini semua master_supplier yang belum dihapus (urut nama, tetap bisa disaring Lokal / Import lewat pilihan Local-Import). getPR() dan AddMaterial_Direct() tidak lagi memfilter menurut supplier; mengganti supplier tidak lagi melepas PR yang sudah dipilih. Supplier bawaan material di PR tetap tersimpan sebagai informasi. Belum diuji di browser."
  },
  {
    "tanggal": "2026-12-20",
    "modul": "ROS: upload Packing List PO Lokal, Coil No. kosong (ros/parse_packing_list)",
    "problem": "Bila kolom Coil No. di file packing list PO Lokal dikosongkan, sistem mengisinya otomatis (001, 002, ...).",
    "penyebab": "parse_packing_list memberi nomor urut otomatis untuk Coil No. kosong pada PO Lokal.",
    "perbaikan": "Coil No. kosong dibiarkan kosong (baris tetap dibaca selama N.W. terisi). Internal Code untuk baris tanpa Coil No. menjadi inisial-urut (mis. MSI-001). PO Import tetap wajib Coil No. Belum diuji di browser."
  },
  {
    "tanggal": "2026-12-20",
    "modul": "ROS (Lokal dan Import): kolom Internal Code disembunyikan (ros add.php dan view.php)",
    "problem": "Kolom Internal Code pada Coil Detail ROS PO Lokal tidak diperlukan.",
    "penyebab": "Kolom tampil untuk semua tipe PO.",
    "perbaikan": "Kolom Internal Code disembunyikan di tabel review upload, Coil Detail (form) dan tampilan ROS untuk PO Lokal; PO Import juga disembunyikan (permintaan user, 20 Des 2026). Data internal_code tetap tersimpan di database. Teks petunjuk Coil No. diperbarui (tidak lagi otomatis). Belum diuji di browser."
  },
  {
    "tanggal": "2026-12-20",
    "modul": "ROS: popup Review Packing List, kolom Match Material disembunyikan",
    "problem": "Kolom Match Material (nama material PO yang cocok dengan Original Name) dinilai tidak perlu di popup review upload.",
    "penyebab": "Kolom ditampilkan sebagai bantuan pencocokan.",
    "perbaikan": "Kolom dihapus dari tampilan popup; status Matched / Not Match dan validasi pencocokan tetap berjalan. Belum diuji di browser."
  },
  {
    "tanggal": "2026-12-20",
    "modul": "Incoming from ROS: label Pack / Coil No. dirapikan (form.php, print_qr.php)",
    "problem": "Untuk coil tanpa Coil No. (PO Lokal), label tampil \"PK-01 / \" dengan garis miring menggantung.",
    "penyebab": "Label selalu digabung Pack + \" / \" + Coil No. walau Coil No. kosong.",
    "perbaikan": "Label hanya menampilkan Pack bila Coil No. kosong (tabel palet, pesan toleransi Qty Sheet, ringkasan alasan, dan cetak QR). Belum diuji di browser."
  },
  {
    "tanggal": "2026-12-20",
    "modul": "Incoming from ROS: kolom Internal Code disembunyikan di halaman view",
    "problem": "Halaman view Incoming from ROS (contoh ROS-12-26000003) masih menampilkan kolom Internal Code.",
    "penyebab": "Penyembunyian di modul ROS tidak mencakup view.php milik incoming_from_ros.",
    "perbaikan": "Kolom Internal Code dihapus dari tabel pada incoming_from_ros/views/view.php. Data tetap tersimpan. Belum diuji di browser."
  },
  {
    "tanggal": "2026-12-20",
    "modul": "Incoming from ROS (halaman view): label Pack/Pallet, kolom Isi Pack dan No. Isi disembunyikan",
    "problem": "Halaman view memakai label Pack Code dan Pack, serta menampilkan kolom Isi Pack dan No. Isi yang tidak diperlukan.",
    "penyebab": "Permintaan penyesuaian tampilan (user 20 Des 2026).",
    "perbaikan": "Pada incoming_from_ros/views/view.php: Pack Code dan Pack diganti Pack/Pallet; kolom Isi Pack (tabel Pack dan Gudang Tujuan) dan No. Isi (tabel Data ROS per Pack) dihapus. Form Incoming (form.php) dan cetak belum diubah. Belum diuji di browser."
  },
  {
    "tanggal": "2026-12-20",
    "modul": "Incoming from ROS (form input): label Pack/Pallet, kolom Isi Pack dan No. Isi disembunyikan",
    "problem": "Form Incoming masih memakai label Pack Code / Pack / Pack / No. dan menampilkan kolom Isi Pack serta No. Isi.",
    "penyebab": "Penyesuaian tampilan halaman view (20 Des 2026) belum diterapkan ke form input.",
    "perbaikan": "incoming_from_ros/views/form.php: Pack Code, Pack, dan Pack / No. diganti Pack/Pallet; kolom Isi Pack (tabel Pack dan Gudang Tujuan, ringkasan konfirmasi) dan No. Isi (popup Detail) dihapus; label Isi Pack QC NG menjadi Pack/Pallet QC NG. Cetak PL (print_pl.php) belum diubah. Belum diuji di browser."
  },
  {
    "tanggal": "2026-12-20",
    "modul": "Stock Finish Good: Total sheet mengikuti Qty Sheet aktual dari Incoming (stock_material/GudangFinishGood)",
    "problem": "Setelah Incoming ROS (Sheet), Total sheet di Stok Finish Good tampil 56 dan 56, padahal Qty Sheet aktual yang diinput di Incoming adalah 57 dan 55.",
    "penyebab": "Warehouse_stock_date_model::values() menghitung Total sheet dari totalweight dibagi berat per lembar master (dibulatkan) dan mengabaikan stock_material.qty_sheet yang sudah diisi saat Incoming.",
    "perbaikan": "Kolom qty_sheet kini ikut dibaca; bila lebih dari 0 dipakai sebagai Total sheet, bila kosong tetap dihitung dari berat seperti sebelumnya. Tidak ada perubahan tabel (kolom qty_sheet sudah ada). Berlaku juga untuk Export Excel halaman ini. Belum diuji di browser."
  },
  {
    "tanggal": "2026-12-20",
    "modul": "Report Stock Value: judul kolom Roll diganti Pack/Pallet",
    "problem": "Kolom Roll pada tab Gudang Raw Material dan Finish Good dinilai tidak sesuai istilah yang dipakai.",
    "penyebab": "Judul kolom mengikuti mockup awal.",
    "perbaikan": "Judul kolom menjadi Pack/Pallet (report_stock_value/views/index.php). Satuan di tombol (lot / palet / roll) belum diubah. Belum diuji di browser."
  },
  {
    "tanggal": "2026-12-20",
    "modul": "Report Stock Value: Download Excel dua sheet (ringkasan + detail Pack/Pallet)",
    "problem": "Download Excel hanya berisi satu tabel ringkasan; tidak ada rincian per pack/pallet beserta jumlah lembar.",
    "penyebab": "Ekspor lama dibuat di browser (HTML .xls) dari tabel yang tampil, jadi hanya satu sheet.",
    "perbaikan": "Ekspor dipindah ke server: endpoint Report_stock_value::export_excel (PHPExcel, .xlsx) untuk tab Gudang Raw Material, Gudang Finish Good dan History Per Days. Sheet 1 'Stock Value' = ringkasan per material (Pack/Pallet, Jumlah Lembar, Qty, Harga Avg, Total Value, Grand Total). Sheet 2 'Detail Pack-Pallet' = satu baris per pack/pallet (tgl masuk, no. transaksi, pack/pallet, lot, coil, jumlah lembar, berat, panjang, value, Grand Total). Model: method detail_semua(). Tab History Periode masih memakai unduhan lama satu sheet. Tidak ada perubahan tabel. Belum diuji di browser."
  },
  {
    "tanggal": "2026-12-20",
    "modul": "Report Stock Value: kolom Coil Count diganti Lot (History Per Days)",
    "problem": "Kolom Coil Count pada tab History Per Days dan popup History Stok dinilai tidak sesuai istilah.",
    "penyebab": "Judul kolom mengikuti mockup awal.",
    "perbaikan": "Judul kolom menjadi Lot pada tabel History Per Days dan popup History Stok (report_stock_value/views/index.php). Belum diuji di browser."
  },
  {
    "tanggal": "2026-12-20",
    "modul": "Report Stock Value: Download Excel tab History Periode dua sheet",
    "problem": "Download Excel tab History Periode hanya satu sheet tanpa rincian pack/pallet.",
    "penyebab": "Ekspor lama dibuat di browser dari tabel yang tampil.",
    "perbaikan": "Endpoint baru Report_stock_value::export_periode (.xlsx). Sheet 1 Stock Value Periode = Saldo Awal, Masuk, Keluar, Saldo Akhir, Price Avg per material (plus Pack/Pallet dan Jumlah Lembar). Sheet 2 Detail Pack-Pallet = pack/pallet pembentuk Saldo Akhir dengan kolom Posisi (Saldo Awal atau Masuk Periode), lot, coil, jumlah lembar, berat, value. Keluar tetap 0 (belum ada pencatatan keluar). Tidak ada perubahan tabel. Belum diuji di browser."
  },
  {
    "tanggal": "2026-12-20",
    "modul": "Report Stock Value: satuan Roll/Coil diganti Pack/Pallet",
    "problem": "Tombol jumlah dan judul popup masih memakai istilah lot/palet/roll/coil.",
    "penyebab": "Judul kolom mengikuti mockup awal.",
    "perbaikan": "Tombol jumlah kini berbunyi N pack/pallet; judul popup menjadi Detail Pack/Pallet dan Detail Pack/Pallet Transaksi (report_stock_value/views/index.php). Belum diuji di browser."
  },
  {
    "tanggal": "2026-12-20",
    "modul": "Report Stock Value: kolom Coil / Lot popup mutasi diganti Pack/Pallet",
    "problem": "Kolom Coil / Lot pada popup mutasi History Periode berisi jumlah, bukan nomor.",
    "penyebab": "Judul kolom mengikuti mockup awal.",
    "perbaikan": "Judul kolom menjadi Pack/Pallet (report_stock_value/views/index.php). Belum diuji di browser."
  },
  {
    "tanggal": "2026-12-20",
    "modul": "Incoming from ROS: Print Packing List disamakan (Pack/Pallet, No. Isi dihapus)",
    "problem": "Print Packing List per Gudang masih memakai label Pack dan kolom No. Isi, berbeda dari form dan view Incoming.",
    "penyebab": "Print_pl belum ikut disamakan pada perubahan sebelumnya.",
    "perbaikan": "incoming_from_ros/views/print_pl.php: kolom Pack menjadi Pack/Pallet, ringkasan pack menjadi pack/pallet, kolom No. Isi dihapus (colspan total disesuaikan). Belum diuji di browser."
  },
  {
    "tanggal": "2026-12-20",
    "modul": "Receive Invoice Incoming: pilih supplier dengan kotak pencarian",
    "problem": "Daftar supplier di form Add Receive Invoice Incoming panjang dan sulit dicari.",
    "penyebab": "Dropdown supplier memakai select biasa tanpa pencarian.",
    "perbaikan": "purchase_order_payment/views/add_inc_multi.php: dropdown supplier memakai Select2 (kotak pencarian di atas daftar, dropdownParent modal). Belum diuji di browser."
  },
  {
    "tanggal": "2026-12-20",
    "modul": "Receive Invoice Incoming: supplier terhapus tidak lagi tampil di daftar",
    "problem": "Daftar supplier di form Add Receive Invoice Incoming menampilkan nama kembar (CV. OHARA TEKNIK MANDIRI, JASA SLITTING, dll).",
    "penyebab": "Query master_supplier tanpa filter deleted, sehingga supplier yang sudah dihapus (deleted=1) ikut tampil; datanya tidak kembar di master aktif.",
    "perbaikan": "Purchase_order_payment::add_inc_multi hanya mengambil supplier deleted NULL atau 0. Data master_supplier tidak diubah. Belum diuji di browser."
  },
  {
    "tanggal": "2026-12-20",
    "modul": "Receive Invoice Incoming: nilai material sheet memakai berat aktual",
    "problem": "Jurnal Receive Invoice (101-AJV2600015) mendebet Unbilled 1.001.280.000, padahal Unbilled saat Incoming (101-AJV2600014) 1.000.000.000.",
    "penyebab": "calc_incoming_material_value() untuk sheet memakai qty lembar x harga x berat teoretis per lembar master (112 x 8,94 = 1.001,28 kg), sedangkan Incoming memakai berat aktual diterima 1.000 kg.",
    "perbaikan": "Purchase_order_payment_model::calc_incoming_material_value kini harga x width_recive (berat aktual) untuk coil dan sheet. Data IV-202612-00008 dikoreksi di DB lokal: tr_invoice_po (value_dp, total_pembelian, total_invoice, dpp = 1000000000), acc_jurnal 101-AJV2600015 (debet Unbilled dan kredit AP = 1000000000), acc_javh jml = 1000000000. Query: UPDATE tr_invoice_po SET value_dp=1000000000,total_pembelian=1000000000,total_invoice=1000000000,dpp=1000000000 WHERE id='IV-202612-00008'; UPDATE acc_jurnal SET debet=1000000000 WHERE nomor='101-AJV2600015' AND id=977; UPDATE acc_jurnal SET kredit=1000000000 WHERE nomor='101-AJV2600015' AND id=979; UPDATE acc_javh SET jml=1000000000 WHERE nomor='101-AJV2600015';"
  },
  {
    "tanggal": "2026-12-22",
    "modul": "Users: error kolom password_changed_on tidak ada saat ganti password",
    "problem": "Halaman users/profile/password error 1054: Unknown column password_changed_on.",
    "penyebab": "Kode kebijakan masa berlaku password (hasil git pull) memakai kolom users.password_changed_on yang belum ada di DB lokal dan tidak punya file migrasi.",
    "perbaikan": "Kolom ditambahkan di DB lokal (DATETIME NULL, dibiarkan kosong sehingga semua user wajib ganti password saat login berikutnya). File migrasi users/migrations/001_users_password_changed_on(.down).sql dibuat; query ada di History Tabel Baru. Belum diuji di browser."
  }
];
