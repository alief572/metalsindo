/* Builder Purchase Request dan Purchase Order (as-is). Add/Edit berupa halaman penuh; View berupa modal; hasil Add/Edit/Approve/Delete/Copy tersimpan (localStorage lewat M.saveFlow/M.delFlow). */
(function (M) {
  'use strict';
  var P = M.seedP, S = M.seedS, esc = M.esc, fmt = M.fmt;
  var SHEET = 'B2000002';
  var today = function () { return new Date().toISOString().slice(0, 10); };
  var pad = function (n, l) { return String(n).padStart(l, '0'); };
  var addD = function (s, d) { var x = new Date(s + 'T00:00:00Z'); x.setUTCDate(x.getUTCDate() + d); return x.toISOString().slice(0, 10); };
  var up = function (s) { return String(s || '').toUpperCase(); };
  function matOf(id) { return P.material.filter(function (m) { return m.id === id; })[0] || null; }
  /* Width / Length dari Master Material (Level 4, dimensi WIDTH / LENGTH), seperti CariProperties di aplikasi (child_inven_dimensi id_dimensi 32 / 33).
     Bentuk ROLL hanya punya dimensi THICKNESS, jadi width / length tetap 0 dan diisi manual. Bila material tidak ada di Master Material mockup, pakai data seed PR. */
  function dimWL(id, nm) {
    var mm = ((M.seed && M.seed.material) || []).filter(function (x) { return x.id === id; })[0], d = mm && mm.dim;
    if (d) return {w: +d.WIDTH || 0, l: +d.LENGTH || 0};
    return {w: nm ? +nm.w || 0 : 0, l: nm ? +nm.l || 0 : 0};
  }
  /* PR Sheet: isi Qty Sheet ATAU Total Weight; pasangannya dihitung dari berat standar per lembar di Master Material */
  function ws2tw(qs, ws) { return ws > 0 ? Math.round(qs * ws * 100) / 100 : 0; }
  function tw2qs(tw, ws) { return ws > 0 ? Math.round(tw / ws) : 0; }
  function qsOf(d) { var m = matOf(d.idm); return d.qs > 0 ? d.qs : tw2qs(d.tw, d.ws || (m && m.tw) || 0); }
  function supOf(id) { return P.supplier.filter(function (s) { return s.id === id; })[0] || null; }
  function supName(id) { var s = supOf(id); return s ? s.nama : (id || '-'); }
  function maxNo(rows) { return rows.reduce(function (a, r) { return Math.max(a, parseInt(String(r.no).slice(-5), 10) || 0); }, 0); }
  function matLabel(m) { return m.id + '|' + m.nm + '-' + (m.maker || ''); }
  function inp(attr, val, extra) { return '<input type="text" class="form-control" ' + attr + ' value="' + esc(val == null ? '' : val) + '"' + (extra || '') + '>'; }
  function btn(cls, a, id, ic, ttl) { return ' <button class="btn btn-sm ' + cls + '" data-a="' + a + '" data-id="' + esc(id) + '" title="' + ttl + '">' + ic + '</button>'; }
  var num = function (v, d) { return fmt(v || 0, d == null ? 2 : d); };
  var money2 = function (el, cb) { M.money.bind(el, cb); };

  /* ---------- kurs & LME (dari Master Kurs / Master LME) ---------- */
  function kursInfo() {
    var h = S.kurs.slice().sort(function (a, b) { return a.tgl < b.tgl ? 1 : a.tgl > b.tgl ? -1 : (b.id - a.id); });
    function avg(days) { var d0 = new Date(h[0].tgl + 'T00:00:00Z'); d0.setUTCDate(d0.getUTCDate() - days); var lim = d0.toISOString().slice(0, 10), r = h.filter(function (x) { return x.tgl >= lim; }); return r.reduce(function (a, x) { return a + x.nominal; }, 0) / r.length; }
    return {spot:h[0].nominal, d10:avg(10), d30:avg(30)};
  }
  var ELM = ['Cu', 'Zn', 'Sn', 'Ni', 'Ag', 'Al'];
  function lmeInfo() { // Rate saat ini = harga terbaru; H-10 = rata-rata 14 hari sebelumnya; H-30 = rata-rata sisanya
    var h = S.lme.slice().sort(function (a, b) { return a.tgl < b.tgl ? 1 : -1; }), now = h[0], r10 = h.slice(1, 11), r30 = h.slice(11);
    var avg = function (rows, e) { return rows.length ? rows.reduce(function (a, x) { return a + (x.v[e] || 0); }, 0) / rows.length : 0; };
    var o = {}; ELM.forEach(function (e) { o[e] = {now:now.v[e] || 0, d10:avg(r10, e), d30:avg(r30, e)}; }); return o;
  }
  function comp(m) { var n = up(m && m.nm); if (/BSR|C2[0-9]{3}/.test(n)) return {Cu:65, Zn:35}; if (/PBS|C5[0-9]{3}/.test(n)) return {Cu:92, Sn:8}; if (/\bNS\b|C7[0-9]{3}/.test(n)) return {Cu:65, Ni:18, Zn:17}; return {Cu:100}; }
  function alloyPrice(m, rate) { // USD/Kg = sum(LME komposisi x kandungan) / 1000
    var L = lmeInfo(), k = {'Hari Ini':'now', 'H-10':'d10', 'H-30':'d30'}[rate]; if (!k) return 0; var c = comp(m), s = 0;
    Object.keys(c).forEach(function (e) { s += L[e][k] * c[e] / 100; }); return Math.round(s) / 1000;
  }
  function kursTables() {
    var k = kursInfo(), L = lmeInfo();
    return '<table class="tbl" style="max-width:560px"><thead><tr><th style="text-align:center">Kurs On The Spot</th><th style="text-align:center">Kurs 10 Hari</th><th style="text-align:center">Kurs 30 Hari</th></tr></thead><tbody><tr>' +
      [k.spot, k.d10, k.d30].map(function (v) { return '<td style="text-align:center">Rp. ' + fmt(v, 2) + ' ,-</td>'; }).join('') + '</tr></tbody></table>' +
      '<div style="height:10px"></div><table class="tbl" style="max-width:560px"><thead><tr><th width="5">#</th><th>Komposisi</th><th>Rate H-30</th><th>Rate H-10</th><th>Rate Saat Ini</th></tr></thead><tbody>' +
      ELM.map(function (e, i) { return '<tr><td>' + (i + 1) + '</td><td>' + e + '</td><td>$ ' + fmt(L[e].d30, 2) + '</td><td>$ ' + fmt(L[e].d10, 2) + '</td><td>$ ' + fmt(L[e].now, 2) + '</td></tr>'; }).join('') + '</tbody></table>';
  }

  /* =====================================================================
     PURCHASE REQUEST  (modul purchase_request)
     ===================================================================== */
  function buildPR(page) {
    var root = document.createElement('div'); page.appendChild(root);
    var BENTUK = P.material.reduce(function (a, m) { if (m.bentuk && a.indexOf(m.bentuk) < 0) a.push(m.bentuk); return a; }, []).sort();
    function nextSurat(d) { var y = d.slice(0, 4), mx = 0; P.pr.forEach(function (r) { if (String(r.tanggal).slice(0, 4) === y) mx = Math.max(mx, parseInt(String(r.no_surat).slice(-4), 10) || 0); }); return 'PR' + y + d.slice(5, 7) + '-' + pad(mx + 1, 4); }
    var nextCode = function () { return 'P26' + pad(maxNo(P.pr) + 1, 5); };
    var badge = function (r) { return r.status === 2 ? M.pill('Approved', 'ok') : M.pill('Waiting', 'warn'); };

    function list() {
      root.innerHTML = '<div class="box primary"><div class="box-header"><span id="addw"></span></div><div class="box-body" id="tbl"></div></div>';
      function addBtn() { M.$('#addw').innerHTML = M.perm.Add ? '<button class="btn btn-success btn-sm" id="add">＋ Create</button>' : ''; if (M.perm.Add) M.$('#add').onclick = function () { form(null); }; }
      addBtn(); M.onPerm(addBtn);
      var t = M.table(M.$('#tbl'), {rows:function () { return P.pr.slice().sort(function (a, b) { return a.no_surat < b.no_surat ? 1 : -1; }); }, cols:[
        {key:'no_surat', label:'No.PR'}, {key:'tanggal', label:'Tanggal PR', html:function (r) { return M.dstr(r.tanggal); }, text:function (r) { return r.tanggal; }}, {key:'requestor', label:'Requestor'},
        {label:'Progress PR', html:badge, text:function (r) { return r.status === 2 ? 'Approved' : 'Waiting'; }},
        {label:'Action', html:function (r) { var x = '';
          if (M.perm.View) x += btn('btn-primary', 'view', r.no, '👁', 'View');
          if (r.status === 1) { if (M.perm.Manage) x += btn('btn-success', 'edit', r.no, '✎', 'Edit'); if (M.perm.Delete) x += btn('btn-success', 'apv', r.no, '✓', 'Approve'); }
          if (M.perm.Add) x += btn('btn-primary', 'copy', r.no, '⎘', 'Copy PR');
          return x; }, text:function () { return ''; }}],
        onAction:function (a, id) { var r = P.pr.filter(function (x) { return x.no === id; })[0];
          if (a === 'view') view(r); else if (a === 'edit') form(r);
          else if (a === 'apv') M.saveFlow({text:'P.R. Akan Diapprove!', okText:'Ya, Approve!', done:'P.R Approved.', save:function () { r.status = 2; t.refresh(); }});
          else M.saveFlow({text:'PR ini akan disalin menjadi PR baru (status Waiting, tanggal hari ini).', okText:'Ya, Salin!', done:'Berhasil menyalin PR.', save:function () {
            var code = nextCode(), d = today(); P.pr.push({no:code, no_surat:nextSurat(d), tanggal:d, requestor:'admin', status:1, det:r.det.map(function (x, i) { var c = JSON.parse(JSON.stringify(x)); c.id = code + '-' + (i + 1); return c; })}); t.refresh(); }}); }});
      root.insertAdjacentHTML('beforeend', '<div class="note">Alur: PR dibuat → <b>Waiting</b> (masih bisa diedit) → <b>Approve</b> → <b>Approved</b> (terkunci; muncul di <a href="metode_pembelian_pr.html">Metode Pembelian - PR</a> sebagai sumber Purchase Order). <b>Copy PR</b> membuat PR baru berstatus Waiting dengan item yang sama. Di aplikasi tombol Approve juga tampil pada PR Approved tanpa efek; di mockup hanya pada PR Waiting.</div>');
    }
    function detTable(det, withSheetCols) {
      var cols = [{label:'Material', html:function (d) { return esc(d.nm); }}, {label:'Bentuk', html:function (d) { return esc(d.bentuk); }},
        {label:'ID', cls:'num', html:function (d) { return d.bentuk === 'SHEET' ? '' : esc(d.idm_); }}, {label:'OD', cls:'num', html:function (d) { return d.bentuk === 'SHEET' ? '' : num(d.od); }}];
      if (withSheetCols) cols.push({label:'Qty Sheet', cls:'num', html:function (d) { return d.bentuk === 'SHEET' ? fmt(qsOf(d), 0) : ''; }}, {label:'Weight Sheet', cls:'num', html:function (d) { return d.bentuk === 'SHEET' ? num(d.ws) : ''; }});
      cols.push({label:'Total Weight', cls:'num', html:function (d) { return num(d.tw); }}, {label:'Width', cls:'num', html:function (d) { return num(d.w); }}, {label:'Length', cls:'num', html:function (d) { return num(d.l); }},
        {label:'Supplier', html:function (d) { return esc(supName(d.sup)); }}, {label:'Tanggal Dibutuhkan', html:function (d) { return M.dstr(d.tgl); }}, {label:'Keterangan', html:function (d) { return esc(d.ket || '-'); }});
      return M.stable(cols, det);
    }
    function view(r) {
      M.modal('Purchase Request', '<dl class="dl"><dt>NO.PR</dt><dd>' + esc(r.no_surat) + ' <small>(' + esc(r.no) + ')</small></dd><dt>Tanggal PR</dt><dd>' + M.dstr(r.tanggal) + '</dd><dt>Requestor</dt><dd>' + esc(r.requestor) + '</dd><dt>Status</dt><dd>' + badge(r) + '</dd></dl><div class="sect">Material</div>' +
        detTable(r.det, r.det.some(function (d) { return d.bentuk === 'SHEET'; })), {size:'xl'});
    }

    /* ----- halaman Add / Edit ----- */
    function form(r) {
      var edit = !!r, d0 = edit ? r.tanggal : today();
      var cur = edit ? r : {no:nextCode(), no_surat:nextSurat(d0), tanggal:d0, requestor:''};
      var items = (edit ? r.det : []).map(function (d) { var mm = matOf(d.idm); return {bt:mm ? mm.bentuk : (d.bentuk || ''), idm:d.idm, idd:String(d.idm_ || 500), od:d.od, qs:d.qs, tw:d.tw, w:d.w, l:d.l, sup:d.sup, tgl:d.tgl, ket:d.ket}; });
      root.innerHTML = '<div class="box primary"><div class="box-body"><div style="text-align:center"><h3 style="margin:4px 0 14px">Purchase Request</h3></div><form novalidate><div class="grid2">' +
        M.fg('NO.PR', '<input type="text" readonly value="' + esc(cur.no_surat) + '">') + '<div></div>' +
        M.fg('Tanggal PR', '<input type="text" readonly value="' + esc(cur.tanggal) + '">') + '<div></div>' +
        M.fg('Requestor', '<input type="text" name="requestor" required value="' + esc(cur.requestor) + '">') + '</div>' +
        '<div style="margin:10px 0"><button type="button" class="btn btn-success btn-sm" id="addm">＋ Add</button></div><div id="grid"></div>' +
        '<div class="form-actions"><button class="btn btn-primary" type="submit">💾 Save</button><button class="btn btn-default" type="button" id="back">Back</button></div></form></div></div>';
      var f = root.querySelector('form'); M.$('#back').onclick = list;
      M.$('#addm').onclick = function () { items.push({bt:'', idm:'', idd:'500', od:0, qs:0, tw:0, w:0, l:0, sup:'', tgl:'', ket:''}); grid(); };
      function grid() {
        items.forEach(function (it) { var m = matOf(it.idm); if (m && m.bentuk === 'SHEET' && !(it.qs > 0) && it.tw > 0) it.qs = tw2qs(it.tw, m.tw); });
        var any = items.some(function (it) { var m = matOf(it.idm); return m && m.bentuk === 'SHEET'; });
        var h = '<div class="tbl-wrap"><table class="tbl"><thead><tr class="bg-blue"><th>Bentuk</th><th>Material</th><th>ID</th><th>OD</th>' + (any ? '<th>Qty Sheet</th><th>Weight / Sheet</th>' : '') + '<th>Total Weight</th><th>Width</th><th>Length</th><th>Supplier</th><th>Tanggal Dibutuhkan</th><th>Keterangan</th><th>Aksi</th></tr></thead><tbody>';
        if (!items.length) h += '<tr><td class="empty" colspan="' + (any ? 13 : 11) + '">Belum ada material. Klik Add untuk menambah baris.</td></tr>';
        items.forEach(function (it, i) {
          var m = matOf(it.idm), sh = m && m.bentuk === 'SHEET', ws = sh ? m.tw : 0;
          h += '<tr data-i="' + i + '"><td style="min-width:110px"><select data-k="bt"><option value="">Pilih</option>' + BENTUK.map(function (b) { return '<option' + (b === it.bt ? ' selected' : '') + '>' + esc(b) + '</option>'; }).join('') + '</select></td>' +
            '<td style="min-width:260px">' + (it.bt ? '<select data-k="idm"><option value="">Pilih</option>' + P.material.filter(function (x) { return x.bentuk === it.bt; }).map(function (x) { return '<option value="' + esc(x.id) + '"' + (x.id === it.idm ? ' selected' : '') + '>' + esc(matLabel(x)) + '</option>'; }).join('') + '</select>' : '<select disabled><option>Pilih Bentuk terlebih dahulu</option></select>') + '</td>' +
            '<td style="min-width:80px">' + (sh ? '' : '<select data-k="idd">' + ['200', '250', '300', '400', '500'].map(function (v) { return '<option' + (v === String(it.idd) ? ' selected' : '') + '>' + v + '</option>'; }).join('') + '</select>') + '</td>' +
            '<td style="min-width:90px">' + (sh ? '' : inp('data-m="od"', it.od ? M.money.fmt(it.od) : '', ' style="text-align:right"')) + '</td>' +
            (any ? '<td style="min-width:90px">' + (sh ? inp('data-m="qs"', it.qs ? M.money.fmt(it.qs) : '', ' style="text-align:right"') : '') + '</td><td style="min-width:90px">' + (sh ? inp('readonly', num(ws), ' style="text-align:right"') : '') + '</td>' : '') +
            '<td style="min-width:110px">' + inp('data-m="tw"', it.tw ? M.money.fmt(it.tw) : '', ' style="text-align:right"') + '</td>' +
            '<td style="min-width:90px">' + inp('data-m="w"', it.w ? M.money.fmt(it.w) : '', ' style="text-align:right"') + '</td><td style="min-width:90px">' + inp('data-m="l"', it.l ? M.money.fmt(it.l) : '', ' style="text-align:right"') + '</td>' +
            '<td style="min-width:200px"><select data-k="sup">' + (m ? '<option value="">Pilih</option>' + m.sup.map(function (s) { return '<option value="' + esc(s) + '"' + (s === it.sup ? ' selected' : '') + '>' + esc(supName(s)) + '</option>'; }).join('') : '<option value="">Empty</option>') + '</select></td>' +
            '<td><input type="date" data-k="tgl" value="' + esc(it.tgl) + '"></td><td style="min-width:140px">' + inp('data-k="ket"', it.ket) + '</td>' +
            '<td><button type="button" class="btn btn-sm btn-danger" data-del="' + i + '" title="Hapus Data">✕</button></td></tr>';
        });
        var g = M.$('#grid'); g.innerHTML = h + '</tbody></table></div>';
        g.querySelectorAll('tr[data-i]').forEach(function (tr) {
          var it = items[+tr.dataset.i], m = matOf(it.idm);
          tr.querySelectorAll('[data-k]').forEach(function (el) {
            el.onchange = el.oninput = function () { var k = el.dataset.k; it[k] = el.value;
              if (k === 'bt') { var om = matOf(it.idm); if (!om || om.bentuk !== it.bt) { it.idm = ''; it.w = 0; it.l = 0; it.sup = ''; it.qs = 0; it.tw = 0; } grid(); return; }
              if (k === 'idm') { var nm = matOf(el.value), wl = dimWL(el.value, nm); it.w = wl.w; it.l = wl.l; it.sup = nm && nm.sup.length === 1 ? nm.sup[0] : ''; if (nm && nm.bentuk === 'SHEET') { it.qs = 0; it.tw = 0; } grid(); } }; });
          tr.querySelectorAll('[data-m]').forEach(function (el) { var k = el.dataset.m;
            money2(el, function () { it[k] = M.money.val(el); var sh = m && m.bentuk === 'SHEET', ws = sh ? m.tw : 0; if (!sh) return;
              var lain = k === 'qs' ? 'tw' : k === 'tw' ? 'qs' : ''; if (!lain || !(ws > 0)) return;
              it[lain] = k === 'qs' ? ws2tw(it.qs, ws) : tw2qs(it.tw, ws);
              var t = tr.querySelector('[data-m="' + lain + '"]'); if (t) t.value = it[lain] ? M.money.fmt(it[lain]) : ''; }); });
          tr.querySelector('[data-del]').onclick = function () { items.splice(+tr.dataset.i, 1); grid(); };
          if (it.bt) M.searchSelect(tr.querySelector('select[data-k="idm"]'), {placeholder:'Cari ID / nama material / maker...', minWidth:420});
        });
      }
      grid();
      f.onsubmit = function (e) {
        e.preventDefault(); if (!M.validate(f)) return;
        if (!items.length) return M.swal({title:'Peringatan !', text:'Tambahkan minimal satu material dengan tombol Add.', type:'warning'});
        for (var i = 0; i < items.length; i++) { var it = items[i], m = matOf(it.idm), no = ' (baris ' + (i + 1) + ')';
          if (!it.bt) return M.swal({title:'Peringatan !', text:'Bentuk belum dipilih' + no + '.', type:'warning'});
          if (!m) return M.swal({title:'Peringatan !', text:'Material belum dipilih' + no + '.', type:'warning'});
          if (m.bentuk === 'SHEET' && !(it.tw > 0)) return M.swal({title:'Peringatan !', text:'Isi Qty Sheet atau Total Weight' + no + '.', type:'warning'});
          if (!(it.tw > 0)) return M.swal({title:'Peringatan !', text:'Total Weight wajib diisi' + no + '.', type:'warning'});
          if (!it.sup) return M.swal({title:'Peringatan !', text:'Supplier belum dipilih' + no + '.', type:'warning'});
          if (!it.tgl) return M.swal({title:'Peringatan !', text:'Tanggal Dibutuhkan wajib diisi' + no + '.', type:'warning'}); }
        M.saveFlow({text:'You will not be able to process again this data!', okText:'Yes, Process it!', done:'Data Purchase Request berhasil disimpan.', save:function () {
          var det = items.map(function (it, i) { var m = matOf(it.idm), sh = m.bentuk === 'SHEET';
            return {id:cur.no + '-' + (i + 1), idm:m.id, nm:m.nm, bentuk:m.bentuk, idb:m.id_bentuk, idm_:sh ? 0 : +it.idd, od:sh ? 0 : it.od, tw:it.tw, w:it.w, l:it.l, sup:it.sup, tgl:it.tgl, ket:it.ket || '', qs:sh ? it.qs : 0, ws:sh ? m.tw : 0}; });
          if (edit) { r.requestor = f.requestor.value.trim(); r.det = det; }
          else P.pr.push({no:cur.no, no_surat:cur.no_surat, tanggal:cur.tanggal, requestor:f.requestor.value.trim(), status:1, det:det}); }, after:list});
      };
    }
    list();
  }

  /* =====================================================================
     PURCHASE ORDER  (modul purchase_order)
     ===================================================================== */
  /* Term of Payment seperti aplikasi (tr_top_po): Group, Tipe, Progress (%), Value, Keterangan; total wajib 100%.
     Uang Muka ditagih sebagai DP; Progress ditagih di Receive Invoice berdasarkan barang yang diterima (Incoming). */
  var TOP_GROUP = [{v:'DP', t:'UANG MUKA'}, {v:'Incoming', t:'PROGRESS'}];
  var TOP_TIPE = ['CBD', '2 Minggu', '30 Hari', '45 Hari', '60 Hari'];
  function topLabel(g) { return TOP_GROUP.filter(function (x) { return x.v === g; }).map(function (x) { return x.t; })[0] || g; }
  function topView(o, c) {
    if (!o.top || !o.top.length) return '<small>TOP belum diisi (data lama).</small>';
    return M.stable([{label:'Group TOP', html:function (t) { return topLabel(t.group); }}, {label:'Tipe TOP', html:function (t) { return esc(t.tipe || '-'); }}, {label:'Progress (%)', cls:'num', html:function (t) { return num(t.persen); }}, {label:'Value (' + c + ')', cls:'num', html:function (t) { return num(o.subtotal * t.persen / 100, 2); }}, {label:'Keterangan', html:function (t) { return esc(t.ket || '-'); }}], o.top);
  }
  function prsOf(o) { return o.prs || (o.no_pr ? [o.no_pr] : []); }
  function buildPO(page) {
    function prAsal(o) { return prsOf(o).map(function (no) { return (M.seedP.pr.filter(function (r) { return r.no === no; })[0] || {}).no_surat || no; }).join(', ') || '-'; }
    var root = document.createElement('div'); page.appendChild(root);
    var ROM = ['I', 'II', 'III', 'IV', 'V', 'VI', 'VII', 'VIII', 'IX', 'X', 'XI', 'XII'];
    function nextSurat(d) { var yy = d.slice(2, 4), mx = 0; P.po.forEach(function (o) { if (String(o.no_surat).indexOf('/' + yy + '/') > -1) mx = Math.max(mx, parseInt(String(o.no_surat).slice(-4), 10) || 0); }); return 'PO-MP/' + yy + '/' + ROM[+d.slice(5, 7) - 1] + '/' + pad(mx + 1, 4); }
    var nextCode = function () { return 'P26' + pad(maxNo(P.po) + 1, 5); };
    var badge = function (o) { return o.status === 1 ? M.pill('Waiting', 'info') : o.status === 2 ? M.pill('Approved', 'ok') : M.pill('Closed', 'off'); };
    var stTxt = function (o) { return o.status === 1 ? 'Waiting' : o.status === 2 ? 'Approved' : 'Closed'; };
    var cur = function (o) { return o.matauang === 'usd' ? 'USD' : o.matauang === 'yen' ? 'JPY' : 'Rp'; };

    function list() {
      root.innerHTML = '<div class="box primary"><div class="box-header"><span id="addw"></span></div><div class="box-body" id="tbl"></div></div>';
      function addBtn() { M.$('#addw').innerHTML = M.perm.Add ? '<button class="btn btn-success btn-sm" id="add">＋ Create</button>' : ''; if (M.perm.Add) M.$('#add').onclick = pickBentuk; }
      addBtn(); M.onPerm(addBtn);
      var t = M.table(M.$('#tbl'), {rows:function () { return P.po.slice().sort(function (a, b) { return a.no < b.no ? 1 : -1; }); }, cols:[
        {key:'no_surat', label:'No PO'}, {label:'Nomor PR Asal', html:function (o) { return esc(prAsal(o)); }, text:function (o) { return prAsal(o); }}, {label:'Tanggal PO', html:function (o) { return M.dstr(o.tanggal); }, text:function (o) { return o.tanggal; }},
        {label:'Supplier', html:function (o) { return esc(up(supName(o.id_suplier))); }, text:function (o) { return supName(o.id_suplier); }},
        {label:'Progress PR', html:badge, text:stTxt},
        {label:'Penerimaan (ROS)', html:function (o) { if (o.status === 1) return '-'; var rs = M.ros ? M.ros.forPo(o.no) : []; return (rs.length ? rs.map(function (r) { return '<a href="new_ros.html">' + M.pill(r.id + ' - ' + r.text, r.color) + '</a>'; }).join(' ') : '') + (o.status === 2 ? ' <a href="new_ros.html" class="btn btn-sm btn-success">＋ ROS</a>' : ''); }, text:function (o) { return o.loi; }},
        {label:'Action', html:function (o) { var x = '';
          if (M.perm.View) x += btn('btn-warning', 'view', o.no, '👁', 'View') + btn('btn-primary', 'print', o.no, '🖶', 'Print');
          if (o.status === 2 && M.perm.Manage) x += btn('btn-default', 'close', o.no, '🔒 Closed PO', 'Closed PO: PO tidak dapat dipakai lagi di ROS');
          if (o.status === 1) { if (M.perm.Manage) x += btn('btn-info', 'edit', o.no, '✎', 'Edit') + btn('btn-success', 'apv', o.no, '✓', 'Approval PO'); if (M.perm.Delete) x += btn('btn-danger', 'del', o.no, '🗑', 'Delete PO'); }
          return x; }, text:function () { return ''; }}],
        onAction:function (a, id) { var o = P.po.filter(function (x) { return x.no === id; })[0];
          if (a === 'view') view(o); else if (a === 'print') M.toast('Cetak PO ' + o.no_surat + ' (PDF, simulasi)'); else if (a === 'edit') form(o, o.sheet);
          else if (a === 'apv') approval(o, t);
          else if (a === 'close') closePo(o, t);
          else if (o.det.some(function (d) { return d.inc; })) M.swal({title:'Error', text:'PO tidak dapat dihapus karena sudah memiliki data Incoming (Penerimaan Barang) di gudang!', type:'error'});
          else M.delFlow('Data Purchase Order ini akan dihapus!', 'Purchase Order berhasil dihapus.', function () { P.po.splice(P.po.indexOf(o), 1); t.refresh(); }); }});
      root.insertAdjacentHTML('beforeend', '<div class="box" style="margin-top:14px"><div class="box-header"><h3 class="box-title">Riwayat Closed PO</h3></div><div class="box-body" id="hist"></div></div>');
      M.table(M.$('#hist'), {rows:function () { return P.po.filter(function (o) { return o.close; }).sort(function (a, b) { return a.close.date < b.close.date ? 1 : -1; }); }, cols:[
        {label:'No PO', key:'no_surat'}, {label:'Nomor PR Asal', html:function (o) { return esc(prAsal(o)); }, text:function (o) { return prAsal(o); }}, {label:'Supplier', html:function (o) { return esc(up(supName(o.id_suplier))); }, text:function (o) { return supName(o.id_suplier); }}, {label:'Local / Import', key:'loi'},
        {label:'Tanggal Closed', html:function (o) { return esc(o.close.date); }, text:function (o) { return o.close.date; }}, {label:'Closed oleh', html:function (o) { return esc(o.close.by); }, text:function (o) { return o.close.by; }}, {label:'Alasan', html:function (o) { return esc(o.close.reason); }, text:function (o) { return o.close.reason; }}]});
      root.insertAdjacentHTML('beforeend', '<div class="note"><b>Penerimaan barang:</b> PO Material <b>Import</b> dan <b>Lokal</b> yang Approved diterima lewat <a href="new_ros.html">ROS (Packing List)</a> → <a href="incoming_from_ros.html">Incoming Based on ROS</a>. ROS <b>Lokal</b> hanya untuk upload packing list (tanpa PIB, LS, Insurance, Others). Menu Incoming lama tidak lagi menerima PO Material.</div>');
      root.insertAdjacentHTML('beforeend', '<div class="note">Alur: PO dibuat dari <b>PR Approved</b> milik satu supplier → <b>Waiting</b> (bisa diedit/dihapus) → <b>Approval PO</b> (menampilkan referensi Last Purchase per item) → <b>Approved</b>. <b>Closed</b> diset oleh proses penerimaan barang (Incoming). PR yang sudah dipakai PO tidak muncul lagi pada pilihan PR. Bentuk <b>Sheet</b> memakai form tanpa kolom Rate LME / Alloy Price / Fab Cost.</div>');
    }
    function pickBentuk() {
      var b = M.modal('Purchase Order', '<div class="fg"><label>Bentuk Material</label><div class="fc"><select id="tp">' + M.opts(S.bentukList, '', 'id', 'nama', '- Pilih Bentuk Material -') + '</select></div></div>', {footer:false});
      b.insertAdjacentHTML('beforeend', '<div class="form-actions"><button class="btn btn-success" id="go">⚙ Process</button><button class="btn btn-default" id="cl">Close</button></div>');
      b.querySelector('#cl').onclick = M.close;
      b.querySelector('#go').onclick = function () { var v = b.querySelector('#tp').value; if (!v) return M.swal({title:'Peringatan !', text:'Tipe bentuk material harus dipilih !', type:'warning'}); M.close(); form(null, v === SHEET); };
    }

    /* ----- perhitungan baris ----- */
    function unit(o, it, sheet) { return (o.loi === 'Import' && !sheet) ? (it.alloy || 0) + (it.fab || 0) : (it.hs || 0); }
    function totals(o, items, sheet) {
      var h = 0, d = 0, t = 0; items.forEach(function (it) { var a = unit(o, it, sheet) * (it.tw || 0); h += a; d += a * (it.disc || 0) / 100; t += a * (it.tax || 0) / 100; });
      return {h:h, d:d, t:t, s:h - d + t};
    }

    /* Last Purchase = harga PO terakhir material yang sama yang sudah incoming (bukan PO yang sedang diperiksa); dibandingkan hanya bila mata uangnya sama */
    function lastPurchase(o, it) {
      var best = null;
      P.po.forEach(function (x) { if (x.no === o.no) return;
        x.det.forEach(function (d) { if (d.idm !== it.idm || !d.inc || !(d.hs > 0)) return; if (!best || x.tanggal > best.tgl || (x.tanggal === best.tgl && x.no > best.no)) best = {no:x.no, surat:x.no_surat, tgl:x.tanggal, hs:d.hs, mu:x.matauang}; }); });
      return best;
    }
    function approval(o, t) {
      var sheet = o.sheet, c = cur(o), d3 = function (v) { return num(v, o.matauang === 'usd' ? 3 : 2); }, n = 0, naik = 0;
      var rows = o.det.map(function (d) { var lp = lastPurchase(o, d), u = d.hs, sel = lp && lp.mu === o.matauang ? (u - lp.hs) / lp.hs * 100 : null; if (lp) n++; if (sel != null && sel > 0) naik++; return {d:d, lp:lp, sel:sel}; });
      var b = M.modal('Approval PO ' + o.no_surat, '<dl class="dl"><dt>Nomor PR Asal</dt><dd>' + esc(prAsal(o)) + '</dd><dt>Supplier</dt><dd>' + esc(supName(o.id_suplier)) + '</dd><dt>Local / Import</dt><dd>' + esc(o.loi) + '</dd><dt>Tanggal PO</dt><dd>' + M.dstr(o.tanggal) + '</dd><dt>Total Order</dt><dd><b>' + c + ' ' + num(o.subtotal) + '</b></dd></dl>' +
        '<div class="sect">Referensi Last Purchase</div>' +
        M.stable([{label:'Item', html:function (r) { return esc(r.d.nm); }}].concat(sheet ? [{label:'Qty Sheet', cls:'num', html:function (r) { return fmt(qsOf(r.d), 0); }}] : [], [{label:'Total Weight', cls:'num', html:function (r) { return num(r.d.tw); }},
          {label:'Unit Price PO', cls:'num', html:function (r) { return '<b>' + d3(r.d.hs) + '</b>'; }},
          {label:'Last Purchase', cls:'num', html:function (r) { return r.lp ? d3(r.lp.hs) + (r.lp.mu !== o.matauang ? ' <small>(' + esc(up(r.lp.mu)) + ')</small>' : '') : '<span class="hint">Belum ada riwayat</span>'; }},
          {label:'Selisih', cls:'num', html:function (r) { return r.sel == null ? '-' : '<span style="color:' + (r.sel > 0 ? '#dd4b39' : '#00a65a') + ';font-weight:700">' + (r.sel > 0 ? '▲ +' : r.sel < 0 ? '▼ ' : '') + num(r.sel) + '%</span>'; }},
          {label:'PO Terakhir', html:function (r) { return r.lp ? esc(r.lp.surat) + ' <small>(' + M.dstr(r.lp.tgl) + ')</small>' : '-'; }}]), rows) +
        '<div class="note">Last Purchase diambil dari PO terakhir untuk material yang sama yang <b>sudah incoming</b>' + (sheet ? '' : ' (Roll: per Maker karena Maker melekat pada material)') + '. Selisih dibandingkan hanya bila mata uangnya sama. ' + (n ? naik + ' dari ' + rows.length + ' item lebih mahal dari Last Purchase.' : 'Tidak ada riwayat pembelian sebelumnya.') + ' Hanya referensi; tidak membatasi Approval.</div>' + '<div class="sect">Term of Payment</div>' + topView(o, c) +
        '<div class="form-actions"><button class="btn btn-success" id="apvgo">✓ Approve</button><button class="btn btn-default" id="apvcl">Close</button></div>', {size:'xl', footer:false});
      b.querySelector('#apvcl').onclick = M.close;
      b.querySelector('#apvgo').onclick = function () { M.saveFlow({text:'P.O. Akan Diapprove!', okText:'Ya, Approve!', done:'P.O Approved.', save:function () { o.status = 2; t.refresh(); }}); };
    }
    function closePo(o, t) { /* Closed PO: PO tidak dapat dipilih lagi di ROS; alasan dan riwayat tersimpan */
      var rcv = o.det.reduce(function (a, d) { return a + (d.recv || 0); }, 0), tw = o.det.reduce(function (a, d) { return a + d.tw; }, 0), ros = M.ros ? M.ros.forPo(o.no) : [];
      var b = M.modal('Closed PO - ' + o.no_surat, '<form novalidate><dl class="dl"><dt>PO Number</dt><dd>' + esc(o.no_surat) + '</dd><dt>Supplier</dt><dd>' + esc(supName(o.id_suplier)) + ' (' + esc(o.loi) + ')</dd><dt>Currency</dt><dd>' + esc(up(o.matauang)) + '</dd><dt>Total PO</dt><dd>' + cur(o) + ' ' + num(o.subtotal) + '</dd><dt>Qty diterima</dt><dd>' + num(rcv, 0) + ' / ' + num(tw, 0) + ' Kg (' + (tw ? Math.round(rcv / tw * 100) : 0) + '%)</dd></dl>' +
        (ros.length ? '<div class="note">PO ini sudah punya ROS: ' + ros.map(function (r) { return esc(r.id) + ' (' + esc(r.text) + ')'; }).join(', ') + '. ROS yang sudah ada tetap berjalan; setelah Closed, <b>ROS baru tidak dapat dibuat</b> dari PO ini.</div>' : '<div class="note">Setelah Closed, PO ini <b>tidak dapat dipakai lagi di ROS</b>. Closed PO tidak dapat dibatalkan.</div>') +
        M.fg('Alasan Closed PO <span class="text-danger">*</span>', '<textarea name="reason" rows="3" required placeholder="Contoh: sisa qty dibatalkan supplier"></textarea>') + '<div class="form-actions"><button class="btn btn-danger" type="submit">🔒 Closed PO</button> <button type="button" class="btn btn-default x">Batal</button></div></form>', {footer:false});
      b.querySelector('.x').onclick = M.close;
      b.querySelector('form').onsubmit = function (e) { e.preventDefault(); if (!M.validate(e.target)) return; var why = e.target.reason.value.trim();
        M.saveFlow({text:'PO ' + o.no_surat + ' akan di-Closed dan tidak dapat dipakai lagi di ROS.', okText:'Ya, Closed PO!', done:'PO berhasil di-Closed. Riwayat dan alasan tersimpan.', save:function () { o.status = 3; o.close = {by:'Rama', date:new Date().toISOString().slice(0, 16).replace('T', ' '), reason:why}; }, after:function () { list(); }}); };
    }
    function view(o) {
      var sheet = o.sheet, imp = o.loi === 'Import', c = cur(o);
      M.modal('Purchase Order', '<dl class="dl"><dt>Supplier</dt><dd>' + esc(supName(o.id_suplier)) + '</dd><dt>Local / Import</dt><dd>' + esc(o.loi) + '</dd><dt>NO.PO</dt><dd>' + esc(o.no_surat) + ' <small>(' + esc(o.no) + ')</small></dd><dt>Kurs</dt><dd>' + num(o.nominal_kurs) + '</dd>' +
        '<dt>Tanggal PO</dt><dd>' + M.dstr(o.tanggal) + '</dd><dt>Mata Uang</dt><dd>' + esc(up(o.matauang)) + '</dd><dt>Expect Date</dt><dd>' + M.dstr(o.expect_tanggal) + '</dd><dt>Payment Term</dt><dd>' + esc(o.term) + '</dd>' +
        '<dt>Nomor PR Asal</dt><dd>' + esc(prAsal(o)) + '</dd><dt>Price Method</dt><dd>' + esc(o.cif) + '</dd><dt>Delivery Date</dt><dd>' + M.dstr(o.delivery_date) + '</dd><dt>PIC</dt><dd>' + esc(o.receiving_person || '-') + '</dd><dt>Status</dt><dd>' + badge(o) + '</dd>' + (o.close ? '<dt>Closed oleh</dt><dd>' + esc(o.close.by) + ' - ' + esc(o.close.date) + '</dd><dt>Alasan Closed</dt><dd>' + esc(o.close.reason) + '</dd>' : '') + '</dl>' +
        '<div class="sect">Kurs dan Rate LME</div>' + kursTables() + '<div class="sect">Item</div>' +
        M.stable([{label:'Item', html:function (d) { return esc(d.nm); }}, {label:'Description', html:function (d) { return esc(d.desc || '-'); }}].concat(sheet ? [{label:'Width', cls:'num', html:function (d) { return num(d.w); }}, {label:'Length', cls:'num', html:function (d) { return num(d.l); }}, {label:'Qty Sheet', cls:'num', html:function (d) { return fmt(qsOf(d), 0); }}] : [],
          [{label:'Total Weight', cls:'num', html:function (d) { return num(d.tw); }}],
          imp && !sheet ? [{label:'Rate LME', html:function (d) { return esc(d.rate || '-'); }}, {label:'Alloy Price', cls:'num', html:function (d) { return num(d.alloy, 3); }}, {label:'Fab Cost', cls:'num', html:function (d) { return num(d.fab, 3); }}] : [],
          [{label:'Unit Price', cls:'num', html:function (d) { return num(d.hs, 3); }}, {label:'Discount %', cls:'num', html:function (d) { return num(d.disc); }}, {label:'Tax', cls:'num', html:function (d) { return num(d.tax); }},
           {label:'Amount', cls:'num', html:function (d) { return num(d.hs * d.tw, 2); }}, {label:'Note', html:function (d) { return esc(d.note || '-'); }}]), o.det) +
        '<dl class="dl" style="margin-top:12px"><dt>Note</dt><dd>' + esc(o.note || '-') + '</dd><dt>Sub Total</dt><dd>' + c + ' ' + num(o.hargatotal) + '</dd><dt>Discount</dt><dd>' + c + ' ' + num(o.diskontotal) + '</dd><dt>TAX</dt><dd>' + c + ' ' + num(o.taxtotal) + '</dd><dt>Total Order</dt><dd><b>' + c + ' ' + num(o.subtotal) + '</b></dd></dl>' + '<div class="sect">Term of Payment</div>' + topView(o, c), {size:'xl'});
    }

    /* ----- halaman Add / Edit (sheet = form tanpa Rate LME, Alloy Price, Fab Cost) ----- */
    function form(o, sheet) {
      var edit = !!o, d0 = today(), k = kursInfo();
      var h = edit ? JSON.parse(JSON.stringify(o)) : {no:nextCode(), no_surat:nextSurat(d0), id_suplier:'', loi:'', nominal_kurs:Math.round(k.d30 * 100) / 100, tanggal:d0, matauang:'idr', expect_tanggal:'', term:'', no_pr:'', cif:'', delivery_date:'', receiving_person:'', note:''};
      var items = edit ? h.det.map(function (d) { return JSON.parse(JSON.stringify(d)); }) : [];
      var tops = JSON.parse(JSON.stringify((edit && h.top) || []));
      h.prs = edit ? prsOf(h).slice() : [];
      var others = P.po.filter(function (x) { return !edit || x.no !== o.no; });
      function prUsable(r) { return r.status === 2 && !others.some(function (x) { return prsOf(x).indexOf(r.no) > -1; }) && r.det.some(function (d) { return (d.idb === SHEET) === sheet; }); }
      function suppliers() { var ids = {}; P.pr.filter(prUsable).forEach(function (r) { r.det.forEach(function (d) { if ((d.idb === SHEET) === sheet) ids[d.sup] = 1; }); });
        if (edit && h.id_suplier) ids[h.id_suplier] = 1; return P.supplier.filter(function (s) { return ids[s.id]; }); }
      function prList() { return P.pr.filter(function (r) { return prUsable(r) && h.prs.indexOf(r.no) < 0 && r.det.some(function (d) { return d.sup === h.id_suplier; }); }); }
      root.innerHTML = '<div class="box primary"><div class="box-body"><div style="text-align:center"><h3 style="margin:4px 0 14px">Purchase Order' + (sheet ? ' (Sheet)' : '') + '</h3></div><form novalidate><div class="grid2">' +
        M.fg('Supplier', '<select name="sup" required></select>') + M.fg('Local / Import', '<select name="loi" required>' + M.opts(['Import', 'Lokal'], h.loi) + '</select>') +
        M.fg('NO.PO', '<input type="text" readonly value="' + esc(h.no_surat) + '">') + M.fg('Kurs', '<input type="text" name="kurs" required value="' + esc(M.money.fmt(h.nominal_kurs)) + '">') +
        M.fg('Tanggal PO', '<input type="date" name="tgl" required value="' + esc(h.tanggal) + '"' + (edit ? ' readonly' : '') + '>') + M.fg('Mata Uang', '<select name="mu">' + M.opts([{v:'idr', t:'IDR'}, {v:'usd', t:'USD'}, {v:'yen', t:'YEN'}], h.matauang, 'v', 't', '').replace('<option value="">', '<option value="" hidden>') + '</select>') +
        M.fg('Expect Date', '<input type="date" name="exp" required value="' + esc(h.expect_tanggal) + '">') + '<div></div>' +
        M.fg('Payment Term', '<input type="text" name="term" required value="' + esc(h.term) + '">') + M.fg('PR', '<select name="pr"></select><div id="prs" style="margin-top:6px"></div>', 'Bisa lebih dari satu PR dari supplier yang sama') +
        M.fg('Price Method', '<select name="cif" required>' + M.opts(['CIF', 'FOB', 'LOCO', 'DDU', 'FRANCO'], h.cif) + '</select>') + '<div></div>' +
        M.fg('Delivery Date', '<input type="date" name="dlv" value="' + esc(h.delivery_date) + '">') + M.fg('PIC', '<input type="text" name="pic" value="' + esc(h.receiving_person) + '">') + '</div>' +
        '<div class="sect">Kurs dan Rate LME</div>' + kursTables() + '<div class="sect">Item</div><div id="grid"></div>' +
        '<div class="grid2" style="margin-top:12px">' + M.fg('Note', '<input type="text" name="note" value="' + esc(h.note) + '">') + '<div></div>' +
        M.fg('Sub Total', '<input type="text" readonly id="t_h">') + '<div></div>' + M.fg('Discount', '<input type="text" readonly id="t_d">') + '<div></div>' + M.fg('TAX', '<input type="text" readonly id="t_t">') + '<div></div>' + M.fg('Total Order', '<input type="text" readonly id="t_s">') + '</div>' +
        '<div class="sect">Term of Payment (TOP)</div><button type="button" class="btn btn-sm btn-primary" id="addtop">＋ Add TOP</button><div id="top" style="margin-top:8px"></div>' +
        '<div class="form-actions"><button class="btn btn-success" type="submit">💾 Simpan</button><button class="btn btn-default" type="button" id="back">Back</button></div></form></div></div>';
      var f = root.querySelector('form'); M.$('#back').onclick = list;
      function fillSup() { f.sup.innerHTML = M.opts(suppliers(), h.id_suplier, 'id', 'nama', '--Pilih--'); }
      function fillPr() {
        f.pr.innerHTML = '<option value="">' + (prList().length ? (h.prs.length ? '+ Tambah PR' : 'Pilih PR') : 'List Empty') + '</option>' + prList().map(function (r) { return '<option value="' + esc(r.no) + '">' + esc(r.no_surat) + '</option>'; }).join('');
        M.$('#prs').innerHTML = h.prs.map(function (no) { var r = P.pr.filter(function (x) { return x.no === no; })[0] || {}; return '<span style="display:inline-block;margin:0 6px 4px 0;white-space:nowrap">' + esc(r.no_surat || no) + ' <button type="button" class="btn btn-sm btn-danger" data-delpr="' + esc(no) + '" title="Lepas PR ini">✕</button></span>'; }).join('');
      }
      function sums() { var t = totals(h, items, sheet); M.$('#t_h').value = num(t.h); M.$('#t_d').value = num(t.d); M.$('#t_t').value = num(t.t); M.$('#t_s').value = num(t.s);
        root.querySelectorAll('#top tr[data-t]').forEach(function (tr) { var el = tr.querySelector('[data-n]'); if (el !== document.activeElement) el.value = num(t.s * (tops[+tr.dataset.t].persen || 0) / 100, 2); }); }
      function drawTop() {
        var sel = function (k, list, v) { return '<select data-s="' + k + '" style="width:100%">' + list.map(function (x) { return '<option value="' + x.v + '"' + (x.v === v ? ' selected' : '') + '>' + x.t + '</option>'; }).join('') + '</select>'; };
        var tipe = [{v:'', t:'- Tipe TOP -'}].concat(TOP_TIPE.map(function (x) { return {v:x, t:x}; }));
        M.$('#top').innerHTML = '<div class="tbl-wrap"><table class="tbl"><thead><tr class="bg-blue"><th>Group TOP</th><th>Tipe TOP</th><th>Progress (%)</th><th>Value</th><th>Keterangan</th><th>Action</th></tr></thead><tbody>' + (tops.length ? tops.map(function (r, i) {
          return '<tr data-t="' + i + '"><td>' + sel('group', TOP_GROUP, r.group) + '</td><td>' + sel('tipe', tipe, r.tipe) + '</td><td>' + inp('data-p="1"', r.persen ? M.money.fmt(r.persen) : '', ' style="text-align:right"') + '</td><td>' + inp('data-n="1"', '', ' style="text-align:right"') + '</td><td>' + inp('data-s="ket"', r.ket) + '</td><td><button type="button" class="btn btn-sm btn-danger" data-x="1">✕</button></td></tr>'; }).join('') : '<tr><td class="empty" colspan="6">Belum ada TOP</td></tr>') + '</tbody></table></div>';
        root.querySelectorAll('#top tr[data-t]').forEach(function (tr) {
          var r = tops[+tr.dataset.t];
          tr.querySelectorAll('[data-s]').forEach(function (el) { el.oninput = el.onchange = function () { r[el.dataset.s] = el.value; }; });
          var pe = tr.querySelector('[data-p]'), ne = tr.querySelector('[data-n]');
          M.money.bind(pe, function () { r.persen = M.money.val(pe); sums(); });
          M.money.bind(ne, function () { var s = totals(h, items, sheet).s; r.persen = s > 0 ? Math.round(M.money.val(ne) / s * 10000) / 100 : 0; pe.value = r.persen ? M.money.fmt(r.persen) : ''; });
          tr.querySelector('[data-x]').onclick = function () { tops.splice(+tr.dataset.t, 1); drawTop(); };
        });
        sums();
      }
      function grid() {
        var imp = h.loi === 'Import', roll = !sheet, c = h.matauang === 'usd' ? 3 : 3;
        if (sheet) items.forEach(function (it) { var m = matOf(it.idm); if (!(it.qs > 0) && m) it.qs = tw2qs(it.tw, m.tw); });
        var hd = '<th>Item</th><th>Description</th><th>Width</th><th>Length</th>' + (sheet ? '<th>Qty Sheet</th>' : '') + '<th>Total Weight</th>' + (roll ? '<th>Rate LME</th><th>Alloy Price</th><th>Fab Cost</th>' : '') + '<th>Unit Price</th><th>Disc %</th><th>Tax</th><th>Amount</th><th>Note</th><th>#</th>';
        var b = '';
        if (!items.length) b = '<tr><td class="empty" colspan="' + (roll ? 14 : 12) + '">Tidak ada daftar material</td></tr>';
        items.forEach(function (it, i) {
          var unitRo = roll && imp, abRo = !imp;
          b += '<tr data-i="' + i + '"><td style="min-width:240px">' + esc(it.nm) + '</td><td>' + inp('data-k="desc"', it.desc) + '</td><td>' + inp('data-m="w"', it.w ? M.money.fmt(it.w) : '', ' style="text-align:right"') + '</td><td>' + inp('data-m="l"', it.l ? M.money.fmt(it.l) : '', ' style="text-align:right"') + '</td>' + (sheet ? '<td>' + inp('data-m="qs"', it.qs ? M.money.fmt(it.qs) : '', ' style="text-align:right"') + '</td>' : '') + '<td>' + inp('data-m="tw"', it.tw ? M.money.fmt(it.tw) : '', ' style="text-align:right"') + '</td>' +
            (roll ? '<td><select data-k="rate">' + M.opts([{v:'Hari Ini', t:'Hari ini'}, {v:'H-10', t:'H-10'}, {v:'H-30', t:'H-30'}], it.rate, 'v', 't', '-Pilih-') + '</select></td>' +
              '<td>' + inp('data-m="alloy"', it.alloy ? M.money.fmt(it.alloy) : '', (abRo ? ' readonly' : '') + ' style="text-align:right"') + '</td><td>' + inp('data-m="fab"', it.fab ? M.money.fmt(it.fab) : '', (abRo ? ' readonly' : '') + ' style="text-align:right"') + '</td>' : '') +
            '<td>' + inp('data-m="hs"', unit(h, it, sheet) ? M.money.fmt(unit(h, it, sheet)) : '', (unitRo ? ' readonly' : '') + ' style="text-align:right"') + '</td><td>' + inp('data-m="disc"', it.disc ? M.money.fmt(it.disc) : '', ' style="text-align:right"') + '</td><td>' + inp('data-m="tax"', it.tax ? M.money.fmt(it.tax) : '', ' style="text-align:right"') + '</td>' +
            '<td>' + inp('readonly data-amt="1"', num(unit(h, it, sheet) * it.tw, 3), ' style="text-align:right"') + '</td><td>' + inp('data-k="note"', it.note) + '</td><td><button type="button" class="btn btn-sm btn-danger" data-del="1" title="Hapus Data">✕</button></td></tr>';
        });
        var g = M.$('#grid'); g.innerHTML = '<div class="tbl-wrap"><table class="tbl"><thead><tr class="bg-blue">' + hd + '</tr></thead><tbody>' + b + '</tbody></table></div>';
        g.querySelectorAll('tr[data-i]').forEach(function (tr) {
          var it = items[+tr.dataset.i], m = matOf(it.idm);
          function refresh() { if (h.loi === 'Import' && !sheet) { var hs = tr.querySelector('[data-m="hs"]'); it.hs = (it.alloy || 0) + (it.fab || 0); if (hs) hs.value = it.hs ? M.money.fmt(Math.round(it.hs * 1000) / 1000) : ''; }
            tr.querySelector('[data-amt]').value = num(unit(h, it, sheet) * it.tw, 3); sums(); }
          tr.querySelectorAll('[data-k]').forEach(function (el) { el.onchange = el.oninput = function () { it[el.dataset.k] = el.value;
            if (el.dataset.k === 'rate') { it.alloy = alloyPrice(m, el.value); var a = tr.querySelector('[data-m="alloy"]'); if (a) a.value = it.alloy ? M.money.fmt(it.alloy) : ''; refresh(); } }; });
          tr.querySelectorAll('[data-m]').forEach(function (el) { if (el.readOnly) return; var kk = el.dataset.m; M.money.bind(el, function () { it[kk] = M.money.val(el);
            if (sheet && m && (kk === 'qs' || kk === 'tw')) { /* Qty Sheet dan Total Weight saling menghitung, sama seperti PR */
              var lain = kk === 'qs' ? 'tw' : 'qs'; it[lain] = kk === 'qs' ? ws2tw(it.qs, m.tw) : tw2qs(it.tw, m.tw); var x = tr.querySelector('[data-m="' + lain + '"]'); if (x) x.value = it[lain] ? M.money.fmt(it[lain]) : ''; }
            refresh(); }); });
          tr.querySelector('[data-del]').onclick = function () { items.splice(+tr.dataset.i, 1); grid(); };
        });
        sums();
      }
      function addPr(no) { // item PR ditambahkan ke daftar; jumlah dan pajak awal mengikuti Lokal / Import
        var r = P.pr.filter(function (x) { return x.no === no; })[0]; if (!r) return;
        h.prs.push(no);
        items = items.concat(r.det.filter(function (d) { return d.sup === h.id_suplier || !h.id_suplier; }).map(function (d) {
          return {idpr:d.id, idm:d.idm, nm:d.nm, desc:d.ket || '', w:d.w, l:d.l, tw:Math.round(d.tw), qs:sheet ? qsOf(d) : 0, rate:'', alloy:0, fab:0, hs:0, disc:0, tax:h.loi === 'Import' ? 0 : 11, note:''}; }));
        fillPr(); grid();
      }
      function delPr(no) {
        var r = P.pr.filter(function (x) { return x.no === no; })[0], ids = r ? r.det.map(function (d) { return d.id; }) : [];
        h.prs = h.prs.filter(function (x) { return x !== no; });
        items = items.filter(function (it) { return ids.indexOf(it.idpr) < 0; });
        fillPr(); grid();
      }
      fillSup(); fillPr(); grid(); drawTop();
      M.$('#addtop').onclick = function () { tops.push({group:tops.some(function (t) { return t.group === 'DP'; }) ? 'Incoming' : 'DP', tipe:'', persen:0, ket:''}); drawTop(); };
      f.sup.onchange = function () { h.id_suplier = f.sup.value; var s = supOf(h.id_suplier);
        if (s) { h.loi = s.loc; f.loi.value = s.loc; h.matauang = s.loc === 'Import' ? 'usd' : 'idr'; f.mu.value = h.matauang; if (!f.term.value && s.pay) f.term.value = s.pay; if (!f.cif.value) f.cif.value = s.loc === 'Import' ? 'CIF' : 'LOCO'; }
        h.prs = []; items = []; fillPr(); grid(); };
      f.loi.onchange = function () { h.loi = f.loi.value; h.matauang = h.loi === 'Import' ? 'usd' : 'idr'; f.mu.value = h.matauang; items.forEach(function (it) { it.tax = h.loi === 'Import' ? 0 : 11; if (h.loi === 'Import') it.hs = (it.alloy || 0) + (it.fab || 0); }); grid(); };
      f.mu.onchange = function () { h.matauang = f.mu.value; };
      f.pr.onchange = function () { if (f.pr.value) addPr(f.pr.value); };
      M.$('#prs').onclick = function (e) { var b = e.target.closest('[data-delpr]'); if (b) delPr(b.dataset.delpr); };
      M.money.bind(f.kurs, function () { h.nominal_kurs = M.money.val(f.kurs); });
      f.onsubmit = function (e) {
        e.preventDefault(); if (!M.validate(f)) return;
        if (!items.length) return M.swal({title:'Peringatan !', text:'PR belum dipilih atau tidak ada daftar material.', type:'warning'});
        for (var i = 0; i < items.length; i++) { var it = items[i], no = ' (baris ' + (i + 1) + ')';
          if (!(it.tw > 0)) return M.swal({title:'Peringatan !', text:'Total Weight wajib diisi' + no + '.', type:'warning'});
          if (!(unit(h, it, sheet) > 0)) return M.swal({title:'Peringatan !', text:(h.loi === 'Import' && !sheet ? 'Alloy Price / Fab Cost' : 'Unit Price') + ' wajib diisi' + no + '.', type:'warning'}); }
        var warn = function (t) { return M.swal({title:'Peringatan !', text:t, type:'warning'}); };
        if (tops.some(function (t) { return !(t.persen > 0); })) return warn('Input TOP harus berupa angka yang valid dan tidak boleh minus/kosong.');
        var tot = Math.round(tops.reduce(function (a, t) { return a + t.persen; }, 0) * 100) / 100;
        if (!tot) return warn('Total TOP tidak boleh 0 atau kosong.');
        if (tot !== 100) return warn(tot > 100 ? 'Total TOP tidak boleh lebih dari 100%.' : 'Total TOP harus pas 100%.');
        M.saveFlow({text:'Data Purchase Order akan disimpan.', done:'Data Purchase Order berhasil disimpan.', save:function () {
          var t = totals(h, items, sheet), pr = P.pr.filter(function (x) { return x.no === h.prs[0]; })[0];
          var det = items.map(function (it, i) { return {id:h.no + '-' + (i + 1), idpr:it.idpr, idm:it.idm, nm:it.nm, desc:it.desc, w:it.w, l:it.l, tw:it.tw, qs:sheet ? it.qs || 0 : 0, rate:sheet ? '' : it.rate, alloy:sheet ? 0 : it.alloy, fab:sheet ? 0 : it.fab, hs:unit(h, it, sheet), disc:it.disc, tax:it.tax, jml:unit(h, it, sheet) * it.tw, note:it.note || '', recv:0, inc:0}; });
          var rec = {no:h.no, no_surat:h.no_surat, id_suplier:f.sup.value, loi:f.loi.value, nominal_kurs:M.money.val(f.kurs), tanggal:f.tgl.value, matauang:f.mu.value, expect_tanggal:f.exp.value, term:f.term.value, no_pr:h.prs[0] || '', prs:h.prs.slice(), cif:f.cif.value, delivery_date:f.dlv.value, receiving_person:f.pic.value, note:f.note.value,
            hargatotal:t.h, diskontotal:t.d, taxtotal:t.t, subtotal:t.s, status:1, sheet:sheet, det:det, top:tops.map(function (t) { return {group:t.group, tipe:t.tipe, persen:t.persen, ket:t.ket || ''}; })};
          if (edit) { rec.status = o.status; P.po[P.po.indexOf(o)] = rec; } else P.po.push(rec); }, after:list});
      };
    }
    list();
    /* dari Metode Pembelian - PR: ?pr=NO_PR membuka form PO dengan supplier dan PR terpilih */
    var qp = (location.search.match(/[?&]pr=([^&]+)/) || [])[1];
    if (qp) { qp = decodeURIComponent(qp); var pr0 = P.pr.filter(function (r) { return r.no_surat === qp || r.no === qp; })[0];
      if (pr0 && pr0.status === 2) { form(null, pr0.det[0].idb === SHEET); var ff = root.querySelector('form'); ff.sup.value = pr0.det[0].sup; ff.sup.dispatchEvent(new Event('change')); ff.pr.value = pr0.no; ff.pr.dispatchEvent(new Event('change')); } }
  }
  M.po = {buildPR:buildPR, buildPO:buildPO};
})(Mock);
