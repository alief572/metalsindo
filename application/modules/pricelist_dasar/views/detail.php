<?php /* Detail Pricelist - mockup pricelist_dasar.html */
$lbl = ['DRAFT' => 'default', 'DIAJUKAN' => 'warning', 'DIRILIS' => 'success'];
$has_draft = count(array_filter($p['lines'], function ($l) { return $l['status'] === 'DRAFT'; })) > 0;
$names = function ($csv) use ($nm) { $o = []; foreach (array_filter(explode(',', $csv)) as $i) { $o[] = $nm[$i] ?? $i; } return $o ? htmlspecialchars(implode(', ', $o)) : '-'; };
?>
<div class="box box-primary">
    <div class="box-header with-border"><a href="<?= site_url('pricelist_dasar') ?>" class="btn btn-default btn-sm">&larr; Back</a>
        <?php if ($can_manage && $has_draft) : ?><a href="<?= site_url('pricelist_dasar/ajukan/' . $p['id']) ?>" class="btn btn-primary btn-sm" onclick="return confirm('Baris berstatus DRAFT akan diajukan ke Management. Lanjutkan?')"><i class="fa fa-send"></i> Ajukan Approval</a><?php endif; ?>
        <span class="pull-right label label-<?= $lbl[$p['status']] ?>"><?= $p['status'] ?></span></div>
    <div class="box-body">
        <p><b>No. Pricelist:</b> <?= htmlspecialchars($p['no_pl']) ?> &nbsp; <b>Tanggal:</b> <?= date('d-m-Y', strtotime($p['tgl'])) ?> &nbsp; <b>Disusun oleh:</b> <?= htmlspecialchars($p['created_by']) ?></p>
        <table class="table table-bordered table-condensed"><thead><tr><th>Material</th><th>Bentuk</th><th>Tipe</th><th class="text-right">Pricelist (Rp/Kg)</th><th>Status Baris</th></tr></thead><tbody>
            <?php foreach ($p['lines'] as $l) : ?><tr><td><?= htmlspecialchars($l['nama']) ?></td><td><?= htmlspecialchars($l['bentuk']) ?></td><td><?= $l['tipe_lbl'] ?></td><td class="text-right"><?= number_format($l['bottom'], 2) ?></td>
                <td><span class="label label-<?= $lbl[$l['status']] ?>"><?= $l['status'] ?></span></td></tr><?php endforeach; ?>
        </tbody></table>
        <?php if ($p['appr']) : ?><h4>Riwayat Keputusan Management</h4>
            <table class="table table-bordered table-condensed"><thead><tr><th>Tanggal</th><th>Keputusan</th><th>Disetujui</th><th>Tidak disetujui (kembali DRAFT)</th><th>Catatan</th></tr></thead><tbody>
                <?php foreach ($p['appr'] as $a) : ?><tr><td><?= date('d-m-Y', strtotime($a['tgl'])) ?></td><td><?= htmlspecialchars($a['keputusan']) ?></td><td><?= $names($a['setuju']) ?></td><td><?= $names($a['tolak']) ?></td><td><?= htmlspecialchars($a['catatan'] ?: '-') ?></td></tr><?php endforeach; ?>
            </tbody></table><?php endif; ?>
    </div>
</div>
