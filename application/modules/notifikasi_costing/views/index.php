<?php /* Notifikasi - mockup notifikasi.html */ ?>
<div class="box box-primary">
    <div class="box-header with-border"><h3 class="box-title">Notifikasi</h3>
        <button type="button" class="btn btn-default btn-sm pull-right" id="btnAll">Tandai semua dibaca</button></div>
    <div class="box-body">
        <table class="table table-bordered">
            <thead><tr><th>Status</th><th>Tanggal</th><th>Modul Tujuan</th><th>Pesan</th><th>Tindak lanjut</th><th></th></tr></thead>
            <tbody>
                <?php if (!$rows) : ?><tr><td colspan="6" class="text-center text-muted">Tidak ada notifikasi.</td></tr><?php endif; ?>
                <?php foreach ($rows as $r) : ?>
                    <tr<?= $r['dibaca'] ? '' : ' class="warning"' ?>>
                        <td><?= $r['dibaca'] ? '<span class="label label-default">Dibaca</span>' : '<span class="label label-warning">Baru</span>' ?></td>
                        <td><?= date('d-m-Y', strtotime($r['tgl'])) ?></td>
                        <td><?= htmlspecialchars($r['modul']) ?></td>
                        <td><?= htmlspecialchars($r['pesan']) ?></td>
                        <td><?= $r['link'] ? '<a href="' . site_url($r['link']) . '">Buka ' . htmlspecialchars($r['modul']) . '</a>' : '' ?></td>
                        <td><?= $r['dibaca'] ? '' : '<button class="btn btn-xs btn-default btnRead" data-id="' . (int) $r['id'] . '">Tandai dibaca</button>' ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
<script>
    $(function () {
        $('.btnRead').on('click', function () { $.post(siteurl + 'notifikasi_costing/baca/' + $(this).data('id'), {}, function () { location.reload(); }); });
        $('#btnAll').on('click', function () { $.post(siteurl + 'notifikasi_costing/baca_semua', {}, function () { location.reload(); }); });
    });
</script>
