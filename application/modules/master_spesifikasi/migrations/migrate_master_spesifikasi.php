<?php
/**
 * Migration: master_spesifikasi
 * ============================================================
 * Jalankan file ini dari CLI sebelum deploy ke server live:
 *
 *   php migrate_master_spesifikasi.php [--env=production]
 *
 * Opsi:
 *   --env=production   Gunakan kredensial production (default: development)
 *   --dry-run          Tampilkan SQL tanpa benar-benar mengeksekusi
 *   --seed-only        Lewati CREATE TABLE, langsung ke seed data
 *   --no-seed          Hanya buat tabel, tidak insert seed
 *
 * Yang dikerjakan script ini:
 *   1. Buat tabel ms_spesifikasi jika belum ada (CREATE TABLE IF NOT EXISTS)
 *   2. Tambah index idx_spek_alloy jika belum ada
 *   3. Insert seed data 219 spesifikasi (hanya baris yang belum ada / IGNORE)
 *
 * Dependensi: tabel ms_inventory_category2 harus sudah ada di DB tujuan.
 * ============================================================
 */

defined('STDIN') or die("Jalankan dari CLI: php migrate_master_spesifikasi.php\n");

// ── Konfigurasi koneksi ──────────────────────────────────────────────────────

$configs = [
    'development' => [
        'host'   => 'localhost',
        'user'   => 'root',
        'pass'   => '',
        'dbname' => 'metalsindo_dev',
        'port'   => 3306,
    ],
    'production' => [
        'host'   => 'localhost',
        'user'   => 'metalsindo',
        'pass'   => '2026Mtlsd@',
        'dbname' => 'metalsindo_live',
        'port'   => 3306,
    ],
];

// ── Parse argumen CLI ────────────────────────────────────────────────────────

$env      = 'development';
$dryRun   = false;
$seedOnly = false;
$noSeed   = false;

foreach (array_slice($argv, 1) as $arg) {
    if (strpos($arg, '--env=') === 0)  { $env      = substr($arg, 6); }
    if ($arg === '--dry-run')           { $dryRun   = true; }
    if ($arg === '--seed-only')         { $seedOnly = true; }
    if ($arg === '--no-seed')           { $noSeed   = true; }
}

if (!isset($configs[$env])) {
    die("Environment '$env' tidak dikenal. Gunakan: development atau production\n");
}

$cfg = $configs[$env];
echo "======================================================\n";
echo " Migration: master_spesifikasi\n";
echo " Environment : $env\n";
echo " Database    : {$cfg['dbname']} @ {$cfg['host']}\n";
echo " Mode        : " . ($dryRun ? 'DRY-RUN (tidak ada perubahan)' : 'EXECUTE') . "\n";
echo "======================================================\n\n";

// ── Koneksi database ─────────────────────────────────────────────────────────

if (!$dryRun) {
    $pdo = new PDO(
        "mysql:host={$cfg['host']};port={$cfg['port']};dbname={$cfg['dbname']};charset=utf8",
        $cfg['user'],
        $cfg['pass'],
        [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
    );
    echo "[OK] Koneksi ke database berhasil.\n\n";
}

// ── Helper ───────────────────────────────────────────────────────────────────

function run(PDO $pdo = null, string $sql, bool $dryRun): void
{
    if ($dryRun) {
        echo "[DRY-RUN] " . trim(preg_replace('/\s+/', ' ', $sql)) . "\n";
        return;
    }
    $pdo->exec($sql);
}

function section(string $title): void
{
    echo "\n── $title " . str_repeat('─', max(0, 54 - strlen($title))) . "\n";
}

// ── STEP 1: Buat tabel ms_spesifikasi ────────────────────────────────────────

if (!$seedOnly) {
    section('STEP 1: CREATE TABLE ms_spesifikasi');

    $createTable = "
CREATE TABLE IF NOT EXISTS `ms_spesifikasi` (
  `id_spesifikasi` varchar(15)  NOT NULL,
  `id_category2`   varchar(15)  NOT NULL,
  `nama`           varchar(50)  NOT NULL,
  `aktif`          varchar(25)  NOT NULL DEFAULT 'aktif',
  `created_by`     varchar(50)  DEFAULT NULL,
  `created_on`     datetime     DEFAULT NULL,
  `modified_by`    varchar(50)  DEFAULT NULL,
  `modified_on`    datetime     DEFAULT NULL,
  `deleted`        int(11)      NOT NULL DEFAULT 0,
  `deleted_by`     int(11)      DEFAULT NULL,
  PRIMARY KEY (`id_spesifikasi`),
  KEY `idx_spek_alloy` (`id_category2`, `deleted`)
) ENGINE=InnoDB DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci
";
    run($dryRun ? null : $pdo, $createTable, $dryRun);
    echo "[OK] Tabel ms_spesifikasi siap.\n";

    // Tambah index jika tabel sudah ada tapi index belum ada (idempotent)
    $addIndex = "
ALTER TABLE `ms_spesifikasi`
  ADD KEY `idx_spek_alloy` (`id_category2`, `deleted`)
";
    if (!$dryRun) {
        // Cek apakah index sudah ada
        $exists = $pdo->query(
            "SELECT COUNT(*) FROM information_schema.STATISTICS
             WHERE table_schema = DATABASE()
               AND table_name   = 'ms_spesifikasi'
               AND index_name   = 'idx_spek_alloy'"
        )->fetchColumn();
        if (!$exists) {
            $pdo->exec($addIndex);
            echo "[OK] Index idx_spek_alloy ditambahkan.\n";
        } else {
            echo "[SKIP] Index idx_spek_alloy sudah ada.\n";
        }
    } else {
        echo "[DRY-RUN] ADD KEY idx_spek_alloy (jika belum ada)\n";
    }
}

// ── STEP 2: Seed data ms_spesifikasi ─────────────────────────────────────────

if (!$noSeed) {
    section('STEP 2: SEED DATA ms_spesifikasi (219 baris)');

    $now = date('Y-m-d H:i:s');

    // Seed: id_spesifikasi | id_category2 | nama | aktif
    // id_category2 merujuk ke ms_inventory_category2:
    //   I2000001 = BSR        I2000005 = AL
    //   I2000002 = COPPER     I2000006 = HOT ROLLED
    //   I2000003 = PBS        I2000007 = COLD ROLLED
    //   I2000004 = SUS        I2000011 = NICKEL SILVER
    $seeds = [
        // ── BSR (I2000001) ──
        ['I2000001','I2000001','C2600','aktif'],
        ['I2000002','I2000001','C2680','aktif'],
        ['I2000003','I2000001','C2680R','aktif'],
        ['I2000004','I2000001','C2720','aktif'],
        ['I2000005','I2000001','C2801','aktif'],
        ['I2000006','I2000001','HEX TUBE','aktif'],
        ['I2000007','I2000001','HEXA','aktif'],
        ['I2000008','I2000001','KUNINGAN','aktif'],
        ['I2000009','I2000001','MSP-8','aktif'],
        ['I2000010','I2000001','ROD','aktif'],
        // ── COPPER (I2000002) ──
        ['I2000011','I2000002','BUSBAR','aktif'],
        ['I2000012','I2000002','C1020','aktif'],
        ['I2000013','I2000002','C1020R','aktif'],
        ['I2000014','I2000002','C1070','aktif'],
        ['I2000015','I2000002','C1100','aktif'],
        ['I2000016','I2000002','C1100R','aktif'],
        ['I2000017','I2000002','C1441','aktif'],
        ['I2000018','I2000002','C19025H','aktif'],
        ['I2000019','I2000002','FLAT BAR','aktif'],
        ['I2000020','I2000002','MSP-8','aktif'],
        ['I2000021','I2000002','MSP1','aktif'],
        ['I2000022','I2000002','MSP1 RSGF','aktif'],
        ['I2000023','I2000002','MSP8','aktif'],
        ['I2000024','I2000002','PLAT STRIP','aktif'],
        // ── PBS (I2000003) ──
        ['I2000025','I2000003','C5191','aktif'],
        ['I2000026','I2000003','C5210','aktif'],
        // ── SUS (I2000004) ──
        ['I2000027','I2000004','201','aktif'],
        ['I2000028','I2000004','301','aktif'],
        ['I2000029','I2000004','304','aktif'],
        ['I2000030','I2000004','310','aktif'],
        ['I2000031','I2000004','310S','aktif'],
        ['I2000032','I2000004','316L','aktif'],
        ['I2000033','I2000004','410','aktif'],
        ['I2000034','I2000004','430','aktif'],
        ['I2000035','I2000004','SS316L','aktif'],
        ['I2000036','I2000004','SUS304','aktif'],
        ['I2000037','I2000004','SUS430','aktif'],
        ['I2000038','I2000004','TES MATERIAL CUSTOMER','aktif'],
        // ── AL (I2000005) ──
        ['I2000039','I2000005','1050','aktif'],
        ['I2000040','I2000005','3003','aktif'],
        ['I2000041','I2000005','A1050','aktif'],
        ['I2000042','I2000005','A1050P','aktif'],
        ['I2000043','I2000005','A1060','aktif'],
        ['I2000044','I2000005','A1100','aktif'],
        ['I2000045','I2000005','A1100-H14','aktif'],
        ['I2000046','I2000005','A2017-T3','aktif'],
        ['I2000047','I2000005','A3004','aktif'],
        ['I2000048','I2000005','A5052','aktif'],
        ['I2000049','I2000005','A5052-H34','aktif'],
        ['I2000050','I2000005','A6063','aktif'],
        ['I2000051','I2000005','ALUMINIUM FOIL','aktif'],
        ['I2000052','I2000005','AZ150','aktif'],
        ['I2000053','I2000005','STRIP (PLATE)','aktif'],
        // ── HOT ROLLED (I2000006) ──
        ['I2000054','I2000006','JSH270C','aktif'],
        ['I2000055','I2000006','JSH270C-OD','aktif'],
        ['I2000056','I2000006','JSH270C-OP','aktif'],
        ['I2000057','I2000006','JSH270C-P','aktif'],
        ['I2000058','I2000006','JSH270C-PO','aktif'],
        ['I2000059','I2000006','JSH270CN-P','aktif'],
        ['I2000060','I2000006','JSH370','aktif'],
        ['I2000061','I2000006','JSH440','aktif'],
        ['I2000062','I2000006','JSH440W','aktif'],
        ['I2000063','I2000006','JSH440W-OP','aktif'],
        ['I2000064','I2000006','JSH440WN','aktif'],
        ['I2000065','I2000006','JSH440WN-P','aktif'],
        ['I2000066','I2000006','JSH440WNN','aktif'],
        ['I2000067','I2000006','JSH590R','aktif'],
        ['I2000068','I2000006','JSH590RN-P','aktif'],
        ['I2000069','I2000006','MJSC270D-OC','aktif'],
        ['I2000070','I2000006','MJSH270-OP','aktif'],
        ['I2000071','I2000006','MJSH270C','aktif'],
        ['I2000072','I2000006','MJSH270C-OP','aktif'],
        ['I2000073','I2000006','MJSH400J-OP','aktif'],
        ['I2000074','I2000006','MJSH440W-OP','aktif'],
        ['I2000075','I2000006','MJSH590R-OP','aktif'],
        ['I2000076','I2000006','PLAT HITAM','aktif'],
        ['I2000077','I2000006','PLAT HITAM SS400','aktif'],
        ['I2000078','I2000006','PLAT SPHC','aktif'],
        ['I2000079','I2000006','PLAT SPHC-SCRAP','aktif'],
        ['I2000080','I2000006','S55C','aktif'],
        ['I2000081','I2000006','S60C','aktif'],
        ['I2000082','I2000006','S60CM','aktif'],
        ['I2000083','I2000006','S65C','aktif'],
        ['I2000084','I2000006','SAPH','aktif'],
        ['I2000085','I2000006','SAPH-400','aktif'],
        ['I2000086','I2000006','SAPH-440','aktif'],
        ['I2000087','I2000006','SAPH310','aktif'],
        ['I2000088','I2000006','SAPH310PO','aktif'],
        ['I2000089','I2000006','SAPH370','aktif'],
        ['I2000090','I2000006','SAPH370-PO','aktif'],
        ['I2000091','I2000006','SAPH400','aktif'],
        ['I2000092','I2000006','SAPH400-PO','aktif'],
        ['I2000093','I2000006','SAPH440','aktif'],
        ['I2000094','I2000006','SAPH440-OD','aktif'],
        ['I2000095','I2000006','SAPH440-P','aktif'],
        ['I2000096','I2000006','SAPH440-P/O','aktif'],
        ['I2000097','I2000006','SAPH440-PO','aktif'],
        ['I2000098','I2000006','SCM415PA','aktif'],
        ['I2000099','I2000006','SGHC','aktif'],
        ['I2000100','I2000006','SHGA270C','aktif'],
        ['I2000101','I2000006','SHGA270C-45','aktif'],
        ['I2000102','I2000006','SHGA270C-OD45','aktif'],
        ['I2000103','I2000006','SHGA270D -45','aktif'],
        ['I2000104','I2000006','SHGA270D-45','aktif'],
        ['I2000105','I2000006','SHGA440-45','aktif'],
        ['I2000106','I2000006','SHGA440C-45','aktif'],
        ['I2000107','I2000006','SK5','aktif'],
        ['I2000108','I2000006','SK5/S85','aktif'],
        ['I2000109','I2000006','SK85','aktif'],
        ['I2000110','I2000006','SPFH540','aktif'],
        ['I2000111','I2000006','SPFH540-PO','aktif'],
        ['I2000112','I2000006','SPFH590','aktif'],
        ['I2000113','I2000006','SPFH590-P','aktif'],
        ['I2000114','I2000006','SPFH590-PO','aktif'],
        ['I2000115','I2000006','SPH 440','aktif'],
        ['I2000116','I2000006','SPH270-OD','aktif'],
        ['I2000117','I2000006','SPH270C','aktif'],
        ['I2000118','I2000006','SPH270C-45','aktif'],
        ['I2000119','I2000006','SPH270C-OD','aktif'],
        ['I2000120','I2000006','SPH270C-PO','aktif'],
        ['I2000121','I2000006','SPH270CX','aktif'],
        ['I2000122','I2000006','SPH440','aktif'],
        ['I2000123','I2000006','SPH440-OD','aktif'],
        ['I2000124','I2000006','SPH590','aktif'],
        ['I2000125','I2000006','SPH590-OD','aktif'],
        ['I2000126','I2000006','SPH590-PO','aktif'],
        ['I2000127','I2000006','SPHC','aktif'],
        ['I2000128','I2000006','SPHC-P','aktif'],
        ['I2000129','I2000006','SPHC-P/O','aktif'],
        ['I2000130','I2000006','SPHC-PO','aktif'],
        ['I2000131','I2000006','SPHD-PO','aktif'],
        ['I2000132','I2000006','SPTE','aktif'],
        ['I2000133','I2000006','SS400','aktif'],
        ['I2000134','I2000006','SS400-PO','aktif'],
        ['I2000135','I2000006','SVNBR','aktif'],
        // ── COLD ROLLED (I2000007) ──
        ['I2000136','I2000007','GALVANIL','aktif'],
        ['I2000137','I2000007','GALVANIZED','aktif'],
        ['I2000138','I2000007','JAC270C-45','aktif'],
        ['I2000139','I2000007','JAC270C-45/45','aktif'],
        ['I2000140','I2000007','JAC270D-45/45','aktif'],
        ['I2000141','I2000007','JSC20D','aktif'],
        ['I2000142','I2000007','JSC270','aktif'],
        ['I2000143','I2000007','JSC270C','aktif'],
        ['I2000144','I2000007','JSC270CC','aktif'],
        ['I2000145','I2000007','JSC270CN','aktif'],
        ['I2000146','I2000007','JSC270CX','aktif'],
        ['I2000147','I2000007','JSC270D','aktif'],
        ['I2000148','I2000007','JSC270D-SD','aktif'],
        ['I2000149','I2000007','JSC270DU','aktif'],
        ['I2000150','I2000007','JSC270E','aktif'],
        ['I2000151','I2000007','JSC270OD','aktif'],
        ['I2000152','I2000007','JSC440','aktif'],
        ['I2000153','I2000007','JSC440WN','aktif'],
        ['I2000154','I2000007','JSC590RN','aktif'],
        ['I2000155','I2000007','MJSC270-OD','aktif'],
        ['I2000156','I2000007','MJSC270C-OD','aktif'],
        ['I2000157','I2000007','MJSC270D','aktif'],
        ['I2000158','I2000007','MJSC270D-OC','aktif'],
        ['I2000159','I2000007','MJSC270D-OD','aktif'],
        ['I2000160','I2000007','MJSC440W','aktif'],
        ['I2000161','I2000007','MJSC440W-OD','aktif'],
        ['I2000162','I2000007','MJSC590R-OD','aktif'],
        ['I2000163','I2000007','S35C','aktif'],
        ['I2000164','I2000007','S50CM','aktif'],
        ['I2000165','I2000007','SAE1065','aktif'],
        ['I2000166','I2000007','SCG270C-45','aktif'],
        ['I2000167','I2000007','SCGA 270C-45','aktif'],
        ['I2000168','I2000007','SCGA270C','aktif'],
        ['I2000169','I2000007','SCGA270C-45','aktif'],
        ['I2000170','I2000007','SCGA270CX-45','aktif'],
        ['I2000171','I2000007','SCGA270D','aktif'],
        ['I2000172','I2000007','SCGA270D-45','aktif'],
        ['I2000173','I2000007','SCGA270D-O','aktif'],
        ['I2000174','I2000007','SCGA270DX-45','aktif'],
        ['I2000175','I2000007','SCGA270DX-O','aktif'],
        ['I2000176','I2000007','SCGA270DX-O-45','aktif'],
        ['I2000177','I2000007','SCGA270E-45','aktif'],
        ['I2000178','I2000007','SCGA340HR-O-45','aktif'],
        ['I2000179','I2000007','SCGA440-45','aktif'],
        ['I2000180','I2000007','SCGA440-O-45','aktif'],
        ['I2000181','I2000007','SCGA440X-45','aktif'],
        ['I2000182','I2000007','SCGA590-45','aktif'],
        ['I2000183','I2000007','SCGA590X-45','aktif'],
        ['I2000184','I2000007','SECC','aktif'],
        ['I2000185','I2000007','SECC-AF','aktif'],
        ['I2000186','I2000007','SECC-JN','aktif'],
        ['I2000187','I2000007','SGCC','aktif'],
        ['I2000188','I2000007','SGCC Z08 (120)','aktif'],
        ['I2000189','I2000007','SGCC-Z08','aktif'],
        ['I2000190','I2000007','SGCC-Z22','aktif'],
        ['I2000191','I2000007','SILICON STEEL','aktif'],
        ['I2000192','I2000007','SK-5','aktif'],
        ['I2000193','I2000007','SK85','aktif'],
        ['I2000194','I2000007','SK85M','aktif'],
        ['I2000195','I2000007','SLC36-JSC270E','aktif'],
        ['I2000196','I2000007','SPC 270D 45','aktif'],
        ['I2000197','I2000007','SPC270-OD','aktif'],
        ['I2000198','I2000007','SPC270C','aktif'],
        ['I2000199','I2000007','SPC270C-OD','aktif'],
        ['I2000200','I2000007','SPC270CX','aktif'],
        ['I2000201','I2000007','SPC270D','aktif'],
        ['I2000202','I2000007','SPC270D45','aktif'],
        ['I2000203','I2000007','SPC270DX','aktif'],
        ['I2000204','I2000007','SPC270E','aktif'],
        ['I2000205','I2000007','SPC440','aktif'],
        ['I2000206','I2000007','SPC440X','aktif'],
        ['I2000207','I2000007','SPC590','aktif'],
        ['I2000208','I2000007','SPC980DUB','aktif'],
        ['I2000209','I2000007','SPCC','aktif'],
        ['I2000210','I2000007','SPCC-SD','aktif'],
        ['I2000211','I2000007','SPCC/BJDC/JSC270C','aktif'],
        ['I2000212','I2000007','SPCC270','aktif'],
        ['I2000213','I2000007','SPCD','aktif'],
        ['I2000214','I2000007','SPCE','aktif'],
        ['I2000215','I2000007','SPH270C-OD','aktif'],
        ['I2000216','I2000007','SPRC340','aktif'],
        ['I2000217','I2000007','SPRC440','aktif'],
        ['I2000218','I2000007','SPTE','aktif'],
        ['I2000219','I2000007','TSPFC','aktif'],
    ];

    $inserted = 0;
    $skipped  = 0;

    if ($dryRun) {
        echo "[DRY-RUN] Akan INSERT IGNORE " . count($seeds) . " baris ke ms_spesifikasi\n";
    } else {
        $stmt = $pdo->prepare(
            "INSERT IGNORE INTO `ms_spesifikasi`
                (id_spesifikasi, id_category2, nama, aktif, created_by, created_on, deleted)
             VALUES (?, ?, ?, ?, 'migration', ?, 0)"
        );

        $pdo->beginTransaction();
        try {
            foreach ($seeds as [$id, $cat2, $nama, $aktif]) {
                $stmt->execute([$id, $cat2, $nama, $aktif, $now]);
                if ($stmt->rowCount() > 0) {
                    $inserted++;
                } else {
                    $skipped++;
                }
            }
            $pdo->commit();
        } catch (Exception $e) {
            $pdo->rollBack();
            die("[ERROR] Seed gagal, rollback dilakukan.\nDetail: " . $e->getMessage() . "\n");
        }

        echo "[OK] Seed selesai: $inserted baris diinsert, $skipped baris dilewati (sudah ada).\n";
    }
}

// ── STEP 3: Verifikasi ───────────────────────────────────────────────────────

if (!$dryRun) {
    section('STEP 3: VERIFIKASI');

    $total = $pdo->query("SELECT COUNT(*) FROM ms_spesifikasi WHERE deleted = 0")->fetchColumn();
    echo "[OK] Total baris aktif di ms_spesifikasi: $total\n";

    $perAlloy = $pdo->query(
        "SELECT c.nama AS alloy, COUNT(*) AS jumlah
         FROM ms_spesifikasi s
         LEFT JOIN ms_inventory_category2 c ON c.id_category2 = s.id_category2
         WHERE s.deleted = 0
         GROUP BY s.id_category2
         ORDER BY c.nama"
    )->fetchAll(PDO::FETCH_ASSOC);

    echo "\n  Alloy              | Jumlah Spesifikasi\n";
    echo "  " . str_repeat('-', 40) . "\n";
    foreach ($perAlloy as $row) {
        printf("  %-18s | %d\n", $row['alloy'] ?? '(unknown)', $row['jumlah']);
    }
}

echo "\n======================================================\n";
echo " Migration selesai.\n";
echo "======================================================\n";
