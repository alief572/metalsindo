<style>
    .main-table {
        width: 100%;
        border-collapse: collapse;
        font-size: 13px;
    }

    .main-table td {
        border: 1px solid black;
        padding: 5px;
    }

    .no-border {
        border: none !important;
    }

    .main-table_2 {
        width: 100%;
        border-collapse: collapse;
        font-size: 13px;
    }

    .bold {
        font-weight: bold;
    }

    .middle {
        vertical-align: middle;
    }

    .center {
        text-align: center;
    }

    .footer-print {
        display: none;
    }

    @media print {
        .footer-print {
            display: block;
            position: fixed;
            bottom: 0;
            width: 100%;
            text-align: left;
            font-size: 10pt;
            border-top: 1px solid #ccc;
        }

        body {
            margin-bottom: 50px;
        }
    }
</style>

<table border="0" width="100%" style="border-collapse: collapse;">
    <tr>
        <th width="11%" style="padding: 5px;">
            <img src="<?= base_url('assets/images/logo_metalsindo.jpeg') ?>" style="display: block; width: 100%;" alt="">
        </th>
        <th style="text-align: left; vertical-align: middle;">
            <h3 style="margin: 0; padding: 0;">PT. METALSINDO PACIFIC</h3>
        </th>
        <th style="text-align: right; vertical-align: middle;">
            <h2 style="margin: 0; padding: 0;">DEBIT NOTE</h2>
        </th>
    </tr>
</table>
<table border="0" width="100%">
    <tr>
        <td width="15%" style="vertical-align: top;">
            Address :
        </td>
        <td width="45%" style="text-align: justify;">
            Kawasan Industri Jababeka <br>
            Jl. Jababeka XIV Blok J No. 10H <br>
            Cikarang Utara - Bekasi 17530
        </td>
        <td></td>
    </tr>
    <tr>
        <td width="10%">
        <td width="65%">
            Phone : (62-21) 89831726/34 Fax No : (62-21) 89831866
        </td>
        <td></td>
    </tr>
</table>
<br>
<table class="main-table">
    <tr>
        <td width="15%" style="border-right: none; vertical-align: top;">
            <span style="font-weight: bold;">SOLD TO :</span>
        </td>
        <td width="38%" style="border-left: none;">
            <span style="font-weight: bold;"><?= $header->nm_supplier ?></span> <br>
            <?= $supplier->address_office ?> <br>
            <span>Telp : <?= $supplier->telephone ?> / Fax : <?= $supplier->fax ?></span> <br>
            <span>ATTN : FINANCE</span>
        </td>
        <td style="text-align: right; border-top: none; border-bottom: none;">
            DEBIT NOTE NUMBER <br>
            DEBIT NOTE DATE <br>
            INVOICE NUMBER REF <br>
            INVOICE NUMBER DATE REF
        </td>
        <td style="font-weight: bold; border-top: none; border-bottom: none; border-right: none;">
            <?= $header->no_surat ?> <br>
            <?= date('d-M-Y', strtotime($header->tgl_retur)) ?> <br>
            <?= $retur_header->no_ref_invoice ?> <br>
            <?= date('d-M-Y', strtotime($retur_header->tgl_invoice)) ?>
        </td>
    </tr>
</table>
<br>
<table class="main-table" border="0">
    <tr>
        <td style="border-right: none; vertical-align: top;" width="17%">
            <span style="font-weight: bold;">DELIVERED TO :</span>
        </td>
        <td width="36%" style="text-align: center; border-left: none; vertical-align: middle; height: 40px; line-height: 40px;">
            AS AN ORDER
        </td>
        <td class="no-border"></td>
        <td class="no-border"></td>
        <td class="no-border"></td>
        <td class="no-border"></td>
    </tr>
</table>
<br>

<table class="main-table_2">
    <thead>
        <tr>
            <th colspan="2" style="border: 1px solid black; text-align: center;">QUANTITY</th>
            <th style="border: 1px solid black; text-align: center;">DESCRIPTION</th>
            <th style="border: 1px solid black; text-align: center;">WIDTH</th>
            <th style="border: 1px solid black; text-align: center;">LENGTH</th>
            <th style="border: 1px solid black; text-align: center;">PER Piece</th>
            <th style="border: 1px solid black; text-align: center;">AMOUNT</th>
        </tr>
    </thead>
    <tbody>
        <tr>
            <td style="border-left: 1px solid black;"></td>
            <td style="border-left: 1px solid black;"></td>
            <td style="border-left: 1px solid black; height: 60px;">
                <span style="font-weight: bold; text-decoration: underline;">RETURN MATERIAL</span>
            </td>
            <td style="border-left: 1px solid black;"></td>
            <td style="border-left: 1px solid black;"></td>
            <td style="border-left: 1px solid black;"></td>
            <td style="border-right: 1px solid black; border-left: 1px solid black;"></td>
        </tr>
        <?php
        $no = 0;
        $grand_ttl = 0;
        foreach ($detail as $idx_detail => $item_detail) {
            $no++;

            $width_val  = (isset($item_detail->width) && $item_detail->width !== '') ? number_format((float) $item_detail->width, 2) : '';
            $length_val = isset($detail_lengths[$idx_detail]) && $detail_lengths[$idx_detail] !== null ? number_format((float) $detail_lengths[$idx_detail], 2) : '';

            // Qty retur: gunakan print_retur/print_unit dari sj_data jika tersedia (memperhitungkan sheet vs kgs).
            if (isset($detail_print_retur[$idx_detail]) && $detail_print_retur[$idx_detail] !== null) {
                $qty_retur = $detail_print_retur[$idx_detail];
                $satuan    = isset($detail_print_unit[$idx_detail]) ? strtoupper($detail_print_unit[$idx_detail]) : 'KGS';
            } else {
                $get_material = $this->db->get_where('ms_inventory_category3', ['id_category3' => $item_detail->id_material])->row();
                $satuan       = ($get_material && $get_material->id_bentuk === 'B2000002') ? 'SHEETS' : 'KGS';
                $qty_retur    = (float) $item_detail->qty;
            }
            $qty_decimals = (strtoupper($satuan) === 'SHEETS') ? 0 : 2;

            echo '<tr>
                    <td style="border-left: 1px solid black; text-align: right">' . number_format($qty_retur, $qty_decimals) . '</td>
                    <td style="border-left: 1px solid black; text-align: center">' . $satuan . '</td>
                    <td style="border-left: 1px solid black; text-align: left;">' . wordwrap($item_detail->nama_material, 45, "<br>\n", true) . '</td>
                    <td style="border-left: 1px solid black; text-align: right;">' . $width_val . '</td>
                    <td style="border-left: 1px solid black; text-align: right;">' . $length_val . '</td>
                    <td style="border-left: 1px solid black; text-align: right;">' . strtoupper($po->matauang) . ' ' . number_format($item_detail->unit_price) . '</td>
                    <td style="border-left: 1px solid black; border-right: 1px solid black; text-align: right;">' . strtoupper($po->matauang) . ' ' . number_format($item_detail->grand_total) . '</td>
                </tr>';

            $grand_ttl += $item_detail->grand_total;
        }
        ?>
        <tr>
            <td style="border-left: 1px solid black; height: 120px;"></td>
            <td style="border-left: 1px solid black; height: 120px;"></td>
            <td style="border-left: 1px solid black; height: 120px;"></td>
            <td style="border-left: 1px solid black; height: 120px;"></td>
            <td style="border-left: 1px solid black; height: 120px;"></td>
            <td style="border-left: 1px solid black; height: 120px;"></td>
            <td style="border-right: 1px solid black; border-left: 1px solid black; height: 120px;"></td>
        </tr>
    </tbody>
    <tfoot>
        <?php
        $cur = strtoupper($po->matauang);
        $dn_subtotal = isset($header->subtotal) && (float) $header->subtotal > 0 ? (float) $header->subtotal : $grand_ttl;
        $dn_ppn = isset($header->nilai_ppn) ? (float) $header->nilai_ppn : 0;
        $dn_total = isset($header->grand_total) && (float) $header->grand_total > 0 ? (float) $header->grand_total : $dn_subtotal + $dn_ppn;
        $ppn_persen = isset($retur_header->ppn_persen) && (float) $retur_header->ppn_persen > 0 ? (float) $retur_header->ppn_persen : ($dn_subtotal > 0 ? round($dn_ppn / $dn_subtotal * 100) : 0);
        $dpp_nilai_lain = round($dn_subtotal * 11 / 12);
        ?>
        <tr>
            <th colspan="6" style="border: 1px solid black; text-align: right;">SUB TOTAL</th>
            <th style="border: 1px solid black; text-align: right;"><?= $cur . ' ' . number_format($dn_subtotal, 2) ?></th>
        </tr>
        <tr>
            <th colspan="6" style="border: 1px solid black; text-align: right;">DPP NILAI LAIN</th>
            <th style="border: 1px solid black; text-align: right;"><?= $cur . ' ' . number_format($dpp_nilai_lain, 0) ?></th>
        </tr>
        <tr>
            <th colspan="6" style="border: 1px solid black; text-align: right;">PPN <?= rtrim(rtrim(number_format($ppn_persen, 2), '0'), '.') ?>%</th>
            <th style="border: 1px solid black; text-align: right;"><?= $cur . ' ' . number_format($dn_ppn, 2) ?></th>
        </tr>
        <tr>
            <th colspan="6" style="border: 1px solid black; text-align: center;">PAY THIS SIDE AMOUNT</th>
            <th style="border: 1px solid black; text-align: right;"><?= $cur . ' ' . number_format($dn_total, 2) ?></th>
        </tr>
    </tfoot>
</table>

<br>

<table width="100%" border="0" style="font-size: 13px;">
    <tr>
        <td rowspan="2" style="vertical-align: top;">
            <span class="bold">PLEASE TRANSFER TO OUR BANK ACCOUNT :</span> <br>
            <span>PT. BANK OCBC NISP On Behalf of PT. METALSINDO PACIFIC</span> <br>
            <span>Ruko Plaza Menteng B/1, Thamrin, Lippo Cikarang</span> <br>
            <span>A/C: 103810048480 (Multi Currency)</span>
        </td>
        <td class="">
            BEST REGARDS,
        </td>
    </tr>
    <tr>
        <td style="text-align: left; height: 120px; vertical-align: bottom;">
            <span>Devi Riana</span> <br>
            <span>Finance & Accounting Dept</span>
        </td>
    </tr>
</table>

<div class="footer-print">
    <span>No. Doc : RC - PP - 07 - 02</span> <br>
    <span>Code : F</span> <br>
</div>

<script>
    window.print();
</script>
