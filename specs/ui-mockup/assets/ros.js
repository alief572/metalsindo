/* Mockup modul ROS (new_ros) -> Incoming dari ROS (incoming_from_ros) -> Finalize Incoming (finalize_incoming).
   Data ILUSTRATIF (tabel tr_ros_* belum ada di DB lokal); state disimpan di localStorage agar alur lintas halaman terlihat.
   Status mengikuti kode: status 0 (draft) / 1 (closed); status_incoming null|open -> saved -> submitted -> closed; status_payment proses_payment | close. */
(function (w) {
  var M = w.Mock, $ = M.$, esc = M.esc, fmt = M.fmt, KEY = 'metalsindo_ros_v1', S;
  var GUDANG = [{id: 1, kd: 'PRO', nm: 'Gudang Produksi'}, {id: 2, kd: 'SLI', nm: 'Gudang Slitting'}];
  var BANK = ['BCA', 'Mandiri', 'BNI', 'BRI'];
  var PO = []; /* diisi dari Mock.seedP: hanya PO Material IMPORT yang Approved/Closed (PO Lokal tidak lewat ROS) */
  function initPO() {
    var P = M.seedP; PO.length = 0; if (!P) return;
    var sup = function (id) { return P.supplier.filter(function (x) { return x.id === id; })[0] || {}; };
    P.po.forEach(function (o) {
      if (o.loi !== 'Import' || o.status < 2) return;
      PO.push({no: o.no, surat: o.no_surat, sup: o.id_suplier, nm: sup(o.id_suplier).nama || o.id_suplier, loi: 'Import', st: o.status, dp: o.no === 'P2601062' ? 30 : 0, term: o.term,
        mat: o.det.map(function (d) { return {id: d.id, erp: d.nm, alias: d.nm.replace(/^ROLL /, '').replace(/^(\S+) \1-/, '$1-').replace(/ 1\/2H [0-9.]+$/, ''), kg: d.tw, usd: d.hs}; })});
    });
  }
  var FC = [['cost_bm', 'BM'], ['cost_bm_kite', 'BM Kite'], ['cost_bmt', 'BMT'], ['cost_cukai', 'Excise Duty'], ['cost_ppn', 'PPN'], ['cost_ppnbm', 'PPnBM'], ['cost_pph_import', 'PPH Import']];
  function surat(r) { return (r.pos || []).map(function (n) { return (poOf(n) || {}).surat || n; }).join(', '); }
  function poOf(no) { return PO.filter(function (p) { return p.no === no; })[0]; }
  function gd(id) { return GUDANG.filter(function (g) { return g.id === +id; })[0]; }
  function today() { return new Date().toISOString().slice(0, 10); }
  function now() { return new Date().toISOString().slice(0, 16).replace('T', ' '); }

  /* ---------- seed ---------- */
  function coils(prefix, start, n, nw, mid, pack) {
    var a = []; for (var i = 0; i < n; i++) a.push({no: prefix + String(start + i).padStart(3, '0'), mid: mid, nw: nw, gw: nw + 12, len: Math.round(nw * 1.9), bpm: 'B' + (start + i), pack: pack, baby: 0, gudang: 0, qc: 'OK'});
    return a;
  }
  function mkRos(id, no_po, st, over) {
    var pos = [].concat(no_po), po = poOf(pos[0]), r = {id: id, no_po: pos.join(','), pos: pos, id_supplier: po.sup, nm_supplier: po.nm, loi: po.loi, status: st, status_incoming: null, status_payment: null,
      no_submission: 'SUB-' + id.slice(-4), no_billing: 'BIL-' + id.slice(-4), tgl_billing: '2026-11-0' + (1 + (+id.slice(-1) % 8)), pib_file: 'pib_' + id + '.pdf',
      kurs: 17950, closed_date: '', gross_pib: 0, net_pib: 0, bm_pct: 5, cost: {cost_bm: 0, cost_bm_kite: 0, cost_bmt: 0, cost_cukai: 0, cost_ppn: 0, cost_ppnbm: 0, cost_pph_import: 0},
      ls_no: '', ls: 0, ppn_ls: 0, pph_ls: 0, ins_no: '', ins: 0, others: [], mats: [].concat.apply([], pos.map(function (n) { return poOf(n).mat.map(function (m) { return {mid: m.id, po: n, erp: m.erp, alias: m.alias, kg: m.kg, usd: m.usd, ls: 'N', fwd: 0}; }); })),
      coils: [], payments: [], note_rev: '', inc: null, tgl_incoming: '', file_inc: ''};
    { r.cost = {cost_bm: 38500000, cost_bm_kite: 0, cost_bmt: 0, cost_cukai: 0, cost_ppn: 92400000, cost_ppnbm: 0, cost_pph_import: 21000000}; r.ls = 15000000; r.ppn_ls = 1650000; r.pph_ls = 300000; r.ls_no = 'LS-' + id.slice(-4); r.ins = 4200000; r.ins_no = 'INS-' + id.slice(-4);
      r.others = [{ref: 'DO-01', ket: 'Delivery Order Fee', nilai: 2500000}]; r.mats.forEach(function (m) { m.fwd = 3000000; }); r.mats[0].ls = 'Y'; }
    Object.keys(over || {}).forEach(function (k) { r[k] = over[k]; });
    var kg = r.mats.reduce(function (s, m) { return s + m.kg; }, 0); r.gross_pib = kg + 90; r.net_pib = kg;
    return r;
  }
  function setKg(r) { r.mats.forEach(function (m) { var k = r.coils.filter(function (c) { return c.mid === m.mid; }).reduce(function (a, c) { return a + c.nw; }, 0); if (k) m.kg = k; }); var kg = r.mats.reduce(function (a, m) { return a + m.kg; }, 0); r.gross_pib = kg + 90; r.net_pib = kg; }
  function genPayments(r, st) {
    calc(r); var pid = 1, out = [], add = function (t, k, n) { if (n > 0) out.push({id: pid++, type: t, ket: k, nominal: Math.round(n), status: st || 'belum_diajukan'}); };
    add('bm', 'Pembayaran BM', r.calc.fc); add('ls', 'Pembayaran LS (Surveyor)', r.calc.lsTot); add('insurance', 'Pembayaran Insurance', +r.ins); r.others.forEach(function (o) { add('other_cost', o.ket || 'Other Cost', +o.nilai); }); return out;
  }
  /* Jurnal ROS (diagram: Db Gd In Transit; Cr Unbill, Cr DP, Cr BM, Forwarding Cost, LS, Others) */
  function jvRos(r) {
    calc(r); var sum = function (k) { return r.mats.reduce(function (a, m) { return a + (m[k] || 0); }, 0); }, rp = r.calc.pib_rp, dp = Math.round(r.mats.reduce(function (a, m) { return a + m.rp * ((poOf(m.po) || {}).dp || 0) / 100; }, 0));
    var lines = [{coa: 'Gudang In Transit (Persediaan Bahan Baku Intransit)', d: r.calc.total_inv, k: 0}, {coa: 'Unbill (Hutang Belum Tertagih)', d: 0, k: rp - dp}];
    if (dp) lines.push({coa: 'DP (Advance Purchase)', d: 0, k: dp});
    lines.push({coa: 'BM (Bea Masuk dibayar dimuka)', d: 0, k: sum('bm')}, {coa: 'Forwarding Cost', d: 0, k: sum('fwd')}, {coa: 'LS (Surveyor)', d: 0, k: sum('pls')}, {coa: 'Others (Insurance dan biaya lain)', d: 0, k: sum('pins') + sum('poth')});
    return lines.filter(function (l) { return l.d || l.k; });
  }
  function seed() {
    var s = {v: 4, seq: {ros: 5, inc: 1}, ros: []}, P = M.seedP || {po: []};
    var a = mkRos('ROS-2611-0001', 'P2600991', 0); a.coils = coils('SP', 1, 2, 1000, 'P2600991-1', 'PK-01').concat(coils('SP', 3, 2, 1000, 'P2600991-2', 'PK-02'));
    var b = mkRos('ROS-2611-0002', 'P2601062', 1, {status_incoming: 'open', status_payment: 'proses_payment', closed_date: '2026-11-18'}); b.coils = coils('JE', 1, 3, 1000, 'P2601062-1', 'PK-01').concat(coils('JE', 4, 3, 1000, 'P2601062-2', 'PK-02'));
    var c = mkRos('ROS-2611-0003', 'P2600969', 1, {status_incoming: 'saved', status_payment: 'proses_payment', tgl_incoming: '2026-11-20', closed_date: '2026-11-12'});
    c.coils = coils('SQ', 1, 2, 1000, 'P2600969-1', 'PK-01'); c.coils.forEach(function (x, i) { x.gudang = i ? 2 : 1; });
    var d = mkRos('ROS-2611-0004', 'P2600969', 1, {status_incoming: 'submitted', status_payment: 'close', tgl_incoming: '2026-11-22', closed_date: '2026-11-05', submitted_by: 'Rama', submitted_date: '2026-11-23 09:10'});
    d.coils = coils('TD', 1, 1, 1000, 'P2600969-1', 'PK-01'); d.coils.forEach(function (x) { x.gudang = 1; });
    var e = mkRos('ROS-2611-0005', 'P2600969', 1, {status_incoming: 'closed', status_payment: 'close', tgl_incoming: '2026-11-10', closed_date: '2026-10-28', inc: {kode: 'INC-2611-000000', tgl: '2026-11-12', nilai: 0}});
    e.coils = coils('OK', 1, 1, 1000, 'P2600969-1', 'PK-01'); e.coils.forEach(function (x) { x.gudang = 1; });
    [a, b, c, d, e].forEach(function (r) { setKg(r); calc(r); if (r.status === 1) { r.jv = jvRos(r); r.payments = genPayments(r, r.status_payment === 'close' ? 'lunas' : 'belum_diajukan'); } s.ros.push(r); });
    c.payments.forEach(function (p, i) { if (i < 2) p.status = 'diajukan'; });
    e.inc.nilai = e.calc.total_inv; s.seq.inc = 1;
    return s;
  }
  function save() { try { localStorage.setItem(KEY, JSON.stringify(S)); } catch (e) {} }
  function load() { try { S = JSON.parse(localStorage.getItem(KEY)); } catch (e) { S = null; } initPO(); if (!S || S.v !== 4) { S = seed(); save(); } }
  function reset() { try { localStorage.removeItem(KEY); } catch (e) {} initPO(); S = seed(); save(); }
  function byId(id) { return S.ros.filter(function (r) { return r.id === id; })[0]; }

  /* ---------- perhitungan nilai inventory (meniru recalculate() di add.php) ---------- */
  function calc(r) {
    var kg = r.mats.reduce(function (s, m) { return s + (+m.kg || 0); }, 0) || 1;
    var lsKgTotal = r.mats.reduce(function (s, m) { return s + (m.ls === 'Y' ? +m.kg : 0); }, 0);
    var lsTot = (+r.ls || 0) + (+r.ppn_ls || 0) - (+r.pph_ls || 0), oth = r.others.reduce(function (s, o) { return s + (+o.nilai || 0); }, 0);
    var tot = 0; r.mats.forEach(function (m) {
      m.usd_tot = m.kg * m.usd; m.rp = m.usd_tot * r.kurs; m.bm = m.rp * (+r.bm_pct || 0) / 100; m.pls = lsKgTotal && m.ls === 'Y' ? lsTot * m.kg / lsKgTotal : 0;
      m.pins = (+r.ins || 0) * m.kg / kg; m.poth = oth * m.kg / kg; m.inv = m.rp + m.bm + m.pls + (+m.fwd || 0) + m.pins + m.poth; m.cost_book = m.kg ? m.inv / m.kg : 0; tot += m.inv; });
    var fc = FC.reduce(function (s, f) { return s + (+r.cost[f[0]] || 0); }, 0);
    r.calc = {total_inv: tot, fc: fc, lsTot: lsTot, oth: oth, pib_rp: r.mats.reduce(function (s, m) { return s + m.rp; }, 0), kg: kg};
    return r.calc;
  }
  function flow(o) { var f = o.save; o.save = function () { f(); save(); }; M.saveFlow(o); } /* simpan state ROS ke localStorage setelah tiap aksi */
  function jvTable(jv) { return M.stable([{label: 'Akun', key: 'coa'}, {label: 'Debit', cls: 'num', html: function (x) { return x.d ? fmt(x.d) : ''; }}, {label: 'Kredit', cls: 'num', html: function (x) { return x.k ? fmt(x.k) : ''; }}], jv, '<tfoot><tr><td><b>Total</b></td><td class="num"><b>' + fmt(jv.reduce(function (a, x) { return a + x.d; }, 0)) + '</b></td><td class="num"><b>' + fmt(jv.reduce(function (a, x) { return a + x.k; }, 0)) + '</b></td></tr></tfoot>'); }
  function pushReq(r, p, f) { /* masuk ke Request Payment (tipe direct payment) milik modul Pembayaran */
    var R = M.seedR; if (!R || !R.reqPay) return ''; var n = R.reqPay.length + 1, id = 'RP2611' + String(900 + n).slice(-3);
    R.reqPay.push({id: id, no_doc: id, tipe: 'direct_payment', ref: '', no_invoice: r.no_billing, supplier: r.nm_supplier, requester: R.me || 'Rama', tgl: today(), keperluan: p.ket + ' - ' + r.id + ' (PO ' + surat(r) + ') - ' + f.bank.value + ' ' + f.acc.value + ' a.n. ' + f.nm.value, jumlah: p.nominal, tgl_bayar: today(), ket_po: 'ROS ' + r.id, chk: null, mgm: null, rej: null, pay_id: ''});
    try { M.persistSave(); } catch (e) {} return id; }
  function pibRp(r) { return r.mats.reduce(function (s, m) { return s + m.kg * m.usd * r.kurs; }, 0); }
  function stLabel(r) {
    if (r.status === 0) return M.pill('Draft', 'warn');
    return M.pill('Closed', 'ok');
  }
  function incLabel(r) {
    var s = r.status_incoming || 'open';
    return M.pill({open: 'Open', saved: 'Saved (Draft)', submitted: 'Submitted', closed: 'Closed'}[s], {open: 'info', saved: 'warn', submitted: 'purple', closed: 'ok'}[s]);
  }
  function payLabel(r) { return r.status_payment === 'close' ? M.pill('Close', 'ok') : (r.status_payment === 'proses_payment' ? M.pill('Proses Payment', 'warn') : '-'); }
  function flowbar(step, links) {
    var st = ['ROS (Draft)', 'ROS Closed (status_incoming = open)', 'Incoming: Saved', 'Incoming: Submitted', 'Finalize: Closed'];
    return '<div class="flowbar"><b>Alur ROS → Incoming → Finalize</b><div><ul class="steps">' + st.map(function (t, i) { return '<li class="' + (i < step ? 'done' : (i === step ? 'on' : '')) + '">' + t + '</li>'; }).join('') + '</ul></div>' +
      '<div style="margin-top:6px">' + links + '</div></div>';
  }
  var LINKS = '<a href="new_ros.html">ROS (Packing List)</a> → <a href="incoming_from_ros.html">Incoming Based on ROS</a> → <a href="finalize_incoming.html">Finalize Incoming</a>';
  function summary(r) { // kumpulan coil per pack
    var packs = {}; r.coils.forEach(function (c) { var p = packs[c.pack] = packs[c.pack] || {code: c.pack, coils: [], nw: 0, gw: 0, mats: {}}; p.coils.push(c); p.nw += c.nw; p.gw += c.gw; p.mats[c.mid] = 1; });
    return Object.keys(packs).sort().map(function (k) { return packs[k]; });
  }
  function matName(r, mid) { var m = r.mats.filter(function (x) { return x.mid === mid; })[0]; return m ? m.alias : mid; }
  function qcStat(cs) { var ng = cs.filter(function (c) { return c.qc === 'NG'; }).length; return M.pill('OK ' + (cs.length - ng), 'ok') + (ng ? ' ' + M.pill('NG ' + ng, 'off') : ''); }
  function packTable(r, opt) { // opt: {edit}
    var ps = summary(r), h = '<div class="tbl-wrap"><table class="tbl"><thead><tr><th>No</th><th>Pack Code</th><th>Materials</th><th class="num">Coil</th><th class="num">Total N.W. (Kg)</th><th class="num">Total G.W. (Kg)</th><th>Status QC</th><th>Detail</th><th class="ros-g3" style="min-width:190px">Dest. Warehouse</th></tr></thead><tbody>';
    ps.forEach(function (p, i) {
      var g = p.coils[0].gudang, sel = opt.edit ? '<select class="gsel" data-pack="' + esc(p.code) + '" style="width:100%"><option value="">-- Pilih Gudang --</option>' + GUDANG.map(function (x) { return '<option value="' + x.id + '"' + (+g === x.id ? ' selected' : '') + '>' + x.kd + ' - ' + x.nm + '</option>'; }).join('') + '</select>' : (g ? '<b>' + gd(g).kd + '</b> - ' + gd(g).nm : '<i>belum dipilih</i>');
      h += '<tr><td>' + (i + 1) + '</td><td class="nw"><b>' + esc(p.code) + '</b></td><td>' + Object.keys(p.mats).map(function (m) { return esc(matName(r, m)); }).join('<br>') + '</td><td class="num">' + p.coils.length + '</td><td class="num">' + fmt(p.nw, 2) + '</td><td class="num">' + fmt(p.gw, 2) + '</td><td class="nw">' + qcStat(p.coils) + '</td><td><button type="button" class="btn btn-sm btn-info" data-pk="' + esc(p.code) + '">Detail</button></td><td>' + sel + '</td></tr>'; });
    return h + '</tbody></table></div>';
  }
  function packDetail(r, code, edit) {
    var cs = r.coils.filter(function (c) { return c.pack === code; });
    var h = '<div class="tbl-wrap"><table class="tbl"><thead><tr><th>No</th><th>Coil No.</th><th>Material</th><th class="num">N.W. (Kg)</th><th class="num">G.W. (Kg)</th><th class="num">Length (M)</th><th>Status QC</th></tr></thead><tbody>';
    cs.forEach(function (c, i) { h += '<tr><td>' + (i + 1) + '</td><td class="nw">' + esc(c.no) + (c.baby ? ' <small>(baby)</small>' : '') + '</td><td>' + esc(matName(r, c.mid)) + '</td><td class="num">' + fmt(c.nw, 2) + '</td><td class="num">' + fmt(c.gw, 2) + '</td><td class="num">' + fmt(c.len) + '</td><td>' +
      (edit ? '<select class="qcsel" data-no="' + esc(c.no) + '"><option' + (c.qc === 'OK' ? ' selected' : '') + '>OK</option><option' + (c.qc === 'NG' ? ' selected' : '') + '>NG</option></select>' : M.pill(c.qc, c.qc === 'OK' ? 'ok' : 'off')) + '</td></tr>'; });
    return h + '</tbody></table></div>';
  }
  function stack(title, html, size) { /* modal bertumpuk: tidak menimpa modal di bawahnya */
    var e = document.createElement('div'); e.className = 'ov show'; e.style.zIndex = 120;
    e.innerHTML = '<div class="md ' + (size || '') + '" role="dialog" aria-modal="true"><div class="md-h"><h4>' + esc(title) + '</h4><button class="x" aria-label="Tutup">&times;</button></div><div class="md-b"></div><div class="md-f"><button class="btn btn-default x">Tutup</button></div></div>';
    document.body.appendChild(e); var b = e.querySelector('.md-b'); b.innerHTML = html; b._ov = e; return b;
  }
  function showPack(r, code, edit, done) {
    var b = stack('Pack Detail - ' + code, packDetail(r, code, edit), '');
    function bye() { b._ov.remove(); if (done) done(); }
    b._ov.querySelectorAll('.x').forEach(function (x) { x.onclick = bye; }); b._ov.addEventListener('mousedown', function (e) { if (e.target === b._ov) bye(); });
    b.querySelectorAll('.qcsel').forEach(function (s) { s.onchange = function () { r.coils.forEach(function (c) { if (c.no === s.dataset.no) c.qc = s.value; }); }; });
  }


  /* ---------- Packing List Excel (meniru New_ros::download_template dan parse_packing_list) ---------- */
  var PL_HEAD = ['COIL NO.', 'Alias Name', 'Original Name', 'N.W.\n(KGS)', 'G.W.\n(KGS)', 'LENGTH\n(M)', 'BPM', 'Qty\nRoll', 'Pack'];
  function xlsxOk() { if (w.XLSX) return true; M.swal({title: 'Pustaka Excel belum termuat', text: 'File assets/vendor/xlsx.full.min.js tidak ditemukan.', type: 'error'}); return false; }
  function inisial(nm) { return String(nm).split(/[^A-Za-z]+/).filter(function (x) { return x.length > 2 && !/^(ltd|corp|inc)$/i.test(x); }).map(function (x) { return x[0].toUpperCase(); }).join('').slice(0, 5) || 'SUP'; }
  function stamp() { var d = new Date(), p = function (n) { return String(n).padStart(2, '0'); }; return d.getFullYear() + p(d.getMonth() + 1) + p(d.getDate()) + '_' + p(d.getHours()) + p(d.getMinutes()) + p(d.getSeconds()); }
  function templateDialog(r) {
    if (!r.mats.length) return M.swal({title: 'Notice', text: 'Please select a PO first to load material data.', type: 'warning'});
    if (!xlsxOk()) return;
    var h = '<p class="hint">Tentukan jumlah baris coil per material yang disiapkan di template Excel.</p><div class="tbl-wrap"><table class="tbl"><thead><tr><th>Alias Name</th><th>Item Name</th><th class="num" width="110">Coil Count</th></tr></thead><tbody>' +
      r.mats.map(function (m, i) { return '<tr><td>' + esc(m.alias) + '</td><td>' + esc(m.erp) + '</td><td><input type="number" id="cc' + i + '" value="1" min="1" max="500" style="width:80px;text-align:center"></td></tr>'; }).join('') + '</tbody></table></div>' +
      '<div class="form-actions"><button class="btn btn-success" id="dltpl">⬇ Download</button> <button class="btn btn-default x">Cancel</button></div>';
    var b = M.modal('Coil Count per Material', h, {size: 'xl', footer: false}); b.querySelector('.x').onclick = M.close;
    b.querySelector('#dltpl').onclick = function () {
      var aoa = [PL_HEAD.slice()];
      r.mats.forEach(function (m, i) { var n = Math.max(1, parseInt(document.getElementById('cc' + i).value, 10) || 1); for (var c = 0; c < n; c++) aoa.push(['', m.alias, m.erp, '', '', '', '', '', '']); if (i < r.mats.length - 1) aoa.push([]); });
      var ws = XLSX.utils.aoa_to_sheet(aoa); ws['!cols'] = [20, 40, 40, 12, 12, 12, 10, 12, 10].map(function (x) { return {wch: x}; }); ws['!rows'] = [{hpt: 30}];
      var wb = XLSX.utils.book_new(); XLSX.utils.book_append_sheet(wb, ws, 'Packing List'); XLSX.writeFile(wb, 'Template_Packing_List_' + stamp() + '.xlsx');
      M.close(); M.toast('Template diunduh: Template_Packing_List_' + stamp() + '.xlsx');
    };
  }
  function parsePL(buf, inis, existing) { /* mengembalikan baris coil; qty_roll > 1 menghasilkan mother coil + baby coil */
    var wb = XLSX.read(buf, {type: 'array'}), sh = wb.Sheets[wb.SheetNames[0]], rows = XLSX.utils.sheet_to_json(sh, {header: 1, raw: true, defval: ''});
    var col = {coil: 0, alias: 1, nm: 2, nw: 3, gw: 4, len: 5, bpm: 6, qty: 7, pack: 8}, start = 1;
    for (var i = 0; i < Math.min(rows.length, 10); i++) {
      var a = String(rows[i][0] == null ? '' : rows[i][0]).toLowerCase().trim(), b = String(rows[i][1] == null ? '' : rows[i][1]).toLowerCase().trim();
      if (a.indexOf('coil no') > -1) { start = i + 1; break; }
      if (b.indexOf('coil no') > -1) { col = {coil: 1, alias: 2, nm: 3, nw: 4, gw: 5, len: 6, bpm: 7, qty: 8, pack: 9}; start = i + 1; break; }
    }
    var counter = existing + 1, out = [], pad = function (n, l) { return String(n).padStart(l, '0'); }, num = function (v) { return parseFloat(String(v).replace(/,/g, '')) || 0; }, txt = function (v) { return String(v == null ? '' : v).trim(); };
    for (var k = start; k < rows.length; k++) {
      var x = rows[k], coil = txt(x[col.coil]), alias = txt(x[col.alias]), nm = txt(x[col.nm]);
      if (!coil || coil.toLowerCase() === 'total' || coil.toLowerCase().indexOf('error') > -1) continue;
      if (!alias && !nm) continue;
      var nw = num(x[col.nw]), gw = num(x[col.gw]), len = num(x[col.len]), bpm = num(x[col.bpm]), qr = Math.max(1, parseInt(x[col.qty], 10) || 1), pk = txt(x[col.pack]) !== '' ? parseInt(x[col.pack], 10) : null;
      var base = {alias: alias, nm: nm, len: len, bpm: bpm, pack_no: pk};
      var mk = function (o) { var c = {}; Object.keys(base).forEach(function (q) { c[q] = base[q]; }); Object.keys(o).forEach(function (q) { c[q] = o[q]; }); return c; };
      if (qr > 1) {
        out.push(mk({no: coil, parent: null, baby: 0, qty_roll: qr, nw: nw, gw: gw, kode: inis + '-' + coil + '-' + pad(counter++, 3)}));
        for (var bc = 1; bc <= qr; bc++) { var bn = coil + '-' + pad(bc, 2); out.push(mk({no: bn, parent: coil, baby: 1, qty_roll: 1, nw: Math.round(nw / qr * 10000) / 10000, gw: Math.round(gw / qr * 10000) / 10000, kode: inis + '-' + bn + '-' + pad(counter++, 3)})); }
      } else out.push(mk({no: coil, parent: null, baby: 0, qty_roll: 1, nw: nw, gw: gw, kode: inis + '-' + coil + '-' + pad(counter++, 3)}));
    }
    return out;
  }
  function matchMat(r, name) { /* alias dahulu, lalu nama asli / ERP (tidak peka huruf besar-kecil) */
    var l = String(name || '').toLowerCase().trim(); if (!l) return null;
    var m = r.mats.filter(function (x) { return String(x.alias).toLowerCase().trim() === l; })[0] || r.mats.filter(function (x) { return String(x.erp).toLowerCase().trim() === l; })[0];
    return m || null;
  }
  function dpPaid(no) { /* meniru New_ros::check_dp_status: invoice DP PO sudah dibayar (Request Payment punya nomor pembayaran) */
    var R = M.seedR; if (!R || !R.invoice) return false;
    return R.invoice.some(function (v) { var l = v.lines && v.lines[0]; if (v.tipe !== 'DP' || !l || l.src !== 'mat' || l.no_po !== no) return false; var rq = v.requested ? R.reqPay.filter(function (x) { return x.id === v.requested; })[0] : null; return !!(rq && rq.pay_id); });
  }
  function css() { if (document.getElementById('ros-css')) return; var st = document.createElement('style'); st.id = 'ros-css'; st.textContent = "\n.ros-how{margin:10px 0;background:#f4f8fb;border-left:3px solid var(--blue);padding:8px 12px;font-size:13px;color:#456}\n.ros-how summary{cursor:pointer;font-weight:700;color:var(--blue-d)}\n.ros-how p{margin:8px 0 0}\ntable.tbl td.num,table.tbl th.num,.rn{text-align:right;white-space:nowrap}\n.nw{white-space:nowrap}\n.ros-sum{display:grid;grid-template-columns:repeat(auto-fit,minmax(190px,1fr));gap:10px;margin:0 0 14px}\n.ros-sum>div{background:#fff;border:1px solid #e3eaf0;border-top:3px solid var(--blue);border-radius:3px;padding:8px 12px}\n.ros-sum small{display:block;color:var(--mut);font-size:12px}\n.ros-sum b{font-size:17px}\n.ros-sum .g{border-top-color:var(--green)} .ros-sum .y{border-top-color:var(--yellow)} .ros-sum .p{border-top-color:#605ca8}\n.ros-step{border:1px solid #e3eaf0;border-radius:3px;margin:14px 0;background:#fff}\n.ros-step-h{display:flex;align-items:center;gap:10px;padding:9px 14px;background:#f4f8fb;border-bottom:1px solid #e3eaf0;font-weight:700;color:var(--blue-d);font-size:15px}\n.ros-step-h .n{width:24px;height:24px;border-radius:50%;background:var(--blue);color:#fff;display:inline-flex;align-items:center;justify-content:center;font-size:13px;flex:none}\n.ros-step-h small{font-weight:400;color:var(--mut);margin-left:auto}\n.ros-step-b{padding:12px 14px}\n.ros-form .fc input:not([type=checkbox]):not([type=file]):not([type=radio]),.ros-form .fc select{width:100%;max-width:300px;border:1px solid #d2d6de;padding:6px 10px;height:34px;font-family:inherit;font-size:14px;background:#fff}\n.ros-form .fc input[readonly]:not([type=x]){background:#eee}\n.ros-form .fc input.r:not([type=x]){text-align:right}\n.ros-form td input:not([type=checkbox]){width:100%;border:1px solid #d2d6de;padding:5px 8px;height:30px;font-family:inherit;font-size:14px}\n.ros-form td input.r{text-align:right}\n.ros-bar{position:sticky;bottom:0;background:#fff;border-top:1px solid #ddd;padding:10px 14px;margin:14px -14px -14px;display:flex;gap:8px;z-index:5}\n.ros-mat{min-width:0;font-size:13px}\n.ros-mat th,.ros-mat td{padding:6px 5px!important}\n.ros-mat td.nm{min-width:190px}\ntable.tbl.ros-mat thead th{white-space:normal;line-height:1.15;text-align:center;vertical-align:middle;padding:6px 4px}\n.ros-mat tfoot td{background:#f4f8fb;font-weight:700}\n.ros-g1{background:#e6f0f7!important} .ros-g2{background:#fdf3e1!important} .ros-g3{background:#e6f6ec!important}\n.ros-po{display:block;padding:3px 0}\n.ros-two{display:grid;grid-template-columns:1fr 1fr;gap:14px}\n.ros-two .box{margin:0}\n.ros-two .dl{grid-template-columns:150px 1fr;max-width:none}\n@media(max-width:900px){.ros-two{grid-template-columns:1fr}}\n"; document.head.appendChild(st); }
  function R(v, d) { return '<div class="rn">' + fmt(v, d == null ? 0 : d) + '</div>'; }
  function sumCards(list) { return '<div class="ros-sum">' + list.map(function (x) { return '<div class="' + (x[2] || '') + '"><small>' + x[0] + '</small><b>' + x[1] + '</b></div>'; }).join('') + '</div>'; }
  function step(n, title, hint, body) { return '<div class="ros-step"><div class="ros-step-h">' + (n ? '<span class="n">' + n + '</span>' : '') + title + (hint ? '<small>' + hint + '</small>' : '') + '</div><div class="ros-step-b">' + body + '</div></div>'; }
  function matTable(r) {
    var T = {kg: 0, usd: 0, rp: 0, bm: 0, pls: 0, fwd: 0, pins: 0, poth: 0, inv: 0}; r.mats.forEach(function (m) { T.kg += m.kg; T.usd += m.usd_tot; T.rp += m.rp; T.bm += m.bm; T.pls += m.pls; T.fwd += +m.fwd || 0; T.pins += m.pins; T.poth += m.poth; T.inv += m.inv; });
    var h = '<div class="tbl-wrap"><table class="tbl ros-mat"><thead><tr><th rowspan="2">No</th><th rowspan="2">Material (PO)</th><th colspan="4" class="ros-g1">Nilai Barang</th><th colspan="5" class="ros-g2">Biaya Dibebankan (Rp)</th><th colspan="2" class="ros-g3">Hasil</th></tr><tr><th class="ros-g1">Kg Unit</th><th class="ros-g1">Unit Price (U$)</th><th class="ros-g1">Total (U$)</th><th class="ros-g1">Total (Rp)</th><th class="ros-g2">BM</th><th class="ros-g2">Prorate LS</th><th class="ros-g2">Forwarding</th><th class="ros-g2">Prorate Insurance</th><th class="ros-g2">Prorate Other</th><th class="ros-g3">Total Inventory (Rp)</th><th class="ros-g3">Cost Book (Rp/Kg)</th></tr></thead><tbody>';
    r.mats.forEach(function (m, i) { h += '<tr><td>' + (i + 1) + '</td><td class="nm"><b>' + esc(m.alias) + '</b><br><small class="nw">' + esc((poOf(m.po) || {}).surat || '') + '</small></td><td class="num">' + fmt(m.kg) + '</td><td class="num">' + fmt(m.usd, 2) + '</td><td class="num">' + fmt(m.usd_tot, 2) + '</td><td class="num">' + fmt(m.rp) + '</td><td class="num">' + fmt(m.bm) + '</td><td class="num">' + fmt(m.pls) + '</td><td class="num">' + fmt(m.fwd) + '</td><td class="num">' + fmt(m.pins) + '</td><td class="num">' + fmt(m.poth) + '</td><td class="num"><b>' + fmt(m.inv) + '</b></td><td class="num">' + fmt(m.cost_book) + '</td></tr>'; });
    return h + '</tbody><tfoot><tr><td colspan="2">Total</td><td class="num">' + fmt(T.kg) + '</td><td></td><td class="num">' + fmt(T.usd, 2) + '</td><td class="num">' + fmt(T.rp) + '</td><td class="num">' + fmt(T.bm) + '</td><td class="num">' + fmt(T.pls) + '</td><td class="num">' + fmt(T.fwd) + '</td><td class="num">' + fmt(T.pins) + '</td><td class="num">' + fmt(T.poth) + '</td><td class="num">' + fmt(T.inv) + '</td><td class="num">' + fmt(T.kg ? T.inv / T.kg : 0) + '</td></tr></tfoot></table></div>';
  }

  /* ================= 1. NEW ROS ================= */
  function newRos(page) {
    load(); var tab = 0;
    function list() {
      css(); var belum = 0, belumRp = 0; S.ros.forEach(function (r) { r.payments.forEach(function (p) { if (p.status === 'belum_diajukan') { belum++; belumRp += p.nominal; } }); });
      page.innerHTML = flowbar(0, LINKS) + sumCards([['ROS Draft', S.ros.filter(function (r) { return r.status === 0; }).length], ['Pembayaran PIB belum diajukan', belum + ' baris (Rp ' + fmt(belumRp) + ')', 'y'], ['Closed, menunggu Incoming', S.ros.filter(function (r) { return r.status === 1 && (r.status_incoming || 'open') === 'open'; }).length, 'p'], ['Selesai (Incoming Closed)', S.ros.filter(function (r) { return r.status_incoming === 'closed'; }).length, 'g']]) +
        '<div class="box primary"><div class="box-header"><h3 class="box-title">ROS List</h3><div class="pull-right" id="addw"></div></div><div class="box-body"><div id="tb"></div></div></div>' +
        '<details class="ros-how"><summary>Cara kerja modul ROS</summary><p>ROS hanya untuk <b>PO Material Import</b> (<a href="purchase_order.html">Purchase Order</a> Approved, barang sudah datang). PO <b>Lokal</b> tidak lewat ROS: packing list diterima dari supplier lokal dan langsung ke Warehouse Material.</p>' +
        '<p>Alur Purchasing: <b>Add</b> (Supplier → PO sesuai packing list → dokumen PIB → Kurs → nilai PIB → LS → Insurance dan biaya lain → upload Packing List per coil) → <b>Save</b> (Draft) → <b>Close ROS</b>. Setelah Close, tiga proses berjalan paralel: <b>(1)</b> Packing List otomatis terkirim ke <a href="incoming_from_ros.html">Incoming</a>, <b>(2)</b> jurnal ROS diposting Accounting, <b>(3)</b> Purchasing <b>Ajukan Pembayaran PIB</b> di tab Payment Process.</p>' +
        '<p><b>Catatan as-is:</b> tidak ada callback dari Payment List yang mengubah <code>status_payment</code> menjadi <i>close</i>; tombol <b>Simulasi Lunas</b> hanya peragaan.</p></details>';
      if (M.perm.Add) { $('#addw').innerHTML = '<button class="btn btn-success btn-sm" id="add">＋ Add ROS</button>'; $('#add').onclick = function () { form(null); }; }
      var cnt = S.ros.reduce(function (n, r) { return n + r.payments.filter(function (p) { return p.status === 'belum_diajukan'; }).length; }, 0);
      M.tabs($('#tb'), [{label: 'Open', render: function (el) { tabOpen(el); }}, {label: 'Payment Process ' + (cnt ? '(' + cnt + ')' : ''), render: tabPay}, {label: 'Payment Completed', render: tabDone}]).go(tab);
    }
    function pibCol(r) { return R(pibRp(r)); }
    function tabOpen(el) {
      M.table(el, {rows: function () { return S.ros.filter(function (r) { return r.status === 0; }); },
        cols: [{label: 'ROS Number', html: function (r) { return '<b class="nw">' + r.id + '</b>'; }, text: function (r) { return r.id; }}, {label: 'PO Number', html: function (r) { return surat(r).split(', ').map(function (x) { return '<span class="nw">' + esc(x) + '</span>'; }).join('<br>'); }, text: function (r) { return surat(r); }}, {label: 'Supplier', key: 'nm_supplier'}, {label: 'Coil', html: function (r) { return R(r.coils.length); }, text: function (r) { return r.coils.length; }}, {label: 'PIB Value (Rp)', html: pibCol, text: function (r) { return pibRp(r); }}, {label: 'Status', html: stLabel, text: function () { return 'Draft'; }},
          {label: 'Action', html: function (r) { var x = ''; if (M.perm.View) x += '<button class="btn btn-sm btn-primary" data-a="view" data-id="' + r.id + '" title="View">👁</button> '; if (M.perm.Manage) x += '<button class="btn btn-sm btn-success" data-a="edit" data-id="' + r.id + '" title="Edit">✎</button> <button class="btn btn-sm btn-warning" data-a="close" data-id="' + r.id + '" title="Close ROS">✔ Close</button> '; if (M.perm.Delete) x += '<button class="btn btn-sm btn-danger" data-a="del" data-id="' + r.id + '" title="Delete">🗑</button>'; return '<span class="nw">' + x + '</span>'; }, text: function () { return ''; }}],
        onAction: function (a, id) { var r = byId(id); if (a === 'view') detail(r); if (a === 'edit') form(r); if (a === 'close') closePreview(r); if (a === 'del') M.delFlow('ROS ' + id + ' akan dihapus.', 'ROS dihapus', function () { S.ros = S.ros.filter(function (x) { return x.id !== id; }); save(); list(); }); }});
    }
    function tabPay(el) {
      var rows = []; S.ros.forEach(function (r) { r.payments.forEach(function (p) { rows.push({r: r, p: p, id: r.id + '#' + p.id}); }); });
      var rank = {belum_diajukan: 0, diajukan: 1, lunas: 2}; rows.sort(function (x, y) { return (rank[x.p.status] - rank[y.p.status]) || (x.r.id < y.r.id ? 1 : x.r.id > y.r.id ? -1 : x.p.id - y.p.id); }); /* yang perlu diajukan tampil paling atas */
      var agg = function (st) { var x = rows.filter(function (q) { return q.p.status === st; }); return x.length + ' baris (Rp ' + fmt(x.reduce(function (a, q) { return a + q.p.nominal; }, 0)) + ')'; };
      el.innerHTML = sumCards([['Belum diajukan', agg('belum_diajukan'), 'y'], ['Diajukan (menunggu Checker/Management)', agg('diajukan')], ['Lunas', agg('lunas'), 'g']]) + '<div class="note">Setiap komponen biaya PIB (BM, LS, Insurance, Other Cost) diajukan <b>sendiri-sendiri</b>. <b>Ajukan</b> membuat baris di <a href="request_payment_list_approve_checker.html">Request Payment</a> (muncul di Checker sebagai Direct Payment).</div><div id="pt"></div>';
      M.table($('#pt'), {rows: function () { return rows; }, cols: [{label: 'ROS Number', html: function (x) { return '<b class="nw">' + x.r.id + '</b>'; }, text: function (x) { return x.r.id; }}, {label: 'PO', html: function (x) { return '<span class="nw">' + esc(x.r.pos.join(', ')) + '</span>'; }, text: function (x) { return x.r.pos.join(', '); }}, {label: 'Supplier', text: function (x) { return x.r.nm_supplier; }},
        {label: 'Jenis', html: function (x) { return M.pill(({bm: 'BM', ls: 'LS', insurance: 'Insurance', other_cost: 'Other'})[x.p.type], 'blue'); }, text: function (x) { return x.p.type; }}, {label: 'Keterangan', text: function (x) { return x.p.ket; }}, {label: 'Nominal (Rp)', html: function (x) { return R(x.p.nominal); }, text: function (x) { return x.p.nominal; }},
        {label: 'Status', html: function (x) { return x.p.status === 'belum_diajukan' ? M.pill('Belum Diajukan', 'gray') : (x.p.status === 'diajukan' ? M.pill('Diajukan', 'info') : M.pill('Lunas', 'ok')); }, text: function (x) { return x.p.status; }},
        {label: 'Action', html: function (x) { return x.p.status === 'belum_diajukan' ? '<button class="btn btn-sm btn-primary" data-aj="' + x.id + '">Ajukan</button>' : (x.p.status === 'diajukan' ? '<button class="btn btn-sm btn-default nw" data-lunas="' + x.id + '" title="Simulasi">Simulasi Lunas</button>' : '-'); }, text: function () { return ''; }}]});
      el.onclick = function (e) {
        var a = e.target.closest('[data-aj]'), l = e.target.closest('[data-lunas]'); if (!a && !l) return;
        var key = (a || l).dataset.aj || (a || l).dataset.lunas, ref = rows.filter(function (x) { return x.id === key; })[0];
        if (l) { ref.p.status = 'lunas'; if (ref.r.payments.every(function (p) { return p.status === 'lunas'; })) ref.r.status_payment = 'close'; save(); M.toast('Payment lunas (simulasi)'); return list(); }
        var b = M.modal('Ajukan Payment - ' + ref.p.ket, '<form id="fp" class="ros-form"><div class="note">Nominal <b>Rp ' + fmt(ref.p.nominal) + '</b> untuk ' + ref.r.id + ' (' + esc(ref.r.nm_supplier) + ')</div>' + M.fg('Bank <span class="text-danger">*</span>', '<select required name="bank">' + M.opts(BANK, '') + '</select>') + M.fg('No. Rekening <span class="text-danger">*</span>', '<input required name="acc">') + M.fg('Atas Nama <span class="text-danger">*</span>', '<input required name="nm" value="' + esc(ref.r.nm_supplier) + '">') +
          '<div class="form-actions"><button class="btn btn-primary" type="submit">Ajukan</button> <button type="button" class="btn btn-default x">Batal</button></div></form>', {footer: false, size: 'sm'});
        b.querySelector('.x').onclick = M.close;
        b.querySelector('#fp').onsubmit = function (ev) { ev.preventDefault(); if (!M.validate(ev.target)) return; ref.p.status = 'diajukan'; ref.p.rp = pushReq(ref.r, ref.p, ev.target); save(); M.close(); M.swal({title: 'Sukses', text: 'Payment berhasil diajukan ke Request Payment (menunggu Checker).', type: 'success'}, function () { tab = 1; list(); }); };
      };
    }
    function tabDone(el) {
      M.table(el, {rows: function () { return S.ros.filter(function (r) { return r.status === 1 && r.status_payment === 'close'; }); }, actions: {view: true},
        cols: [{label: 'ROS Number', html: function (r) { return '<b class="nw">' + r.id + '</b>'; }, text: function (r) { return r.id; }}, {label: 'PO Number', text: function (r) { return surat(r); }}, {label: 'Supplier', key: 'nm_supplier'}, {label: 'PIB Value (Rp)', html: pibCol, text: function (r) { return pibRp(r); }}, {label: 'Status Incoming', html: incLabel, text: function (r) { return r.status_incoming; }}],
        onAction: function (a, id) { detail(byId(id)); }});
    }
    function closePreview(r) {
      css(); calc(r); if (!r.coils.length) return M.swal({title: 'Packing list belum diunggah', text: 'Upload packing list (coil) sebelum Close ROS.', type: 'error'});
      var jv = jvRos(r);
      var h = sumCards([['PIB Value (Rp)', fmt(r.calc.pib_rp)], ['F&C Estimation (Rp)', fmt(r.calc.fc)], ['Total Inventory Value (Rp)', fmt(r.calc.total_inv), 'g'], ['Jumlah Coil / Net Kg', r.coils.length + ' / ' + fmt(r.coils.reduce(function (a, c) { return a + c.nw; }, 0)), 'p']]) +
        step('', 'Nilai Inventory per Material', '', matTable(r)) + step('', 'Jurnal ROS', 'diposting Accounting', jvTable(jv)) +
        step('', 'Setelah Close, tiga proses berjalan paralel', '', sumCards([['1. Sistem', 'Packing List → Incoming (Gudang)'], ['2. Accounting', 'Posting Jurnal ROS'], ['3. Purchasing', 'Ajukan Pembayaran PIB']]) + '<div class="note" style="margin:0">Status ROS = Closed, <code>status_incoming</code> = <b>open</b>, <code>status_payment</code> = <b>proses_payment</b>. Baris pembayaran BM, LS, Insurance, dan Other Cost terbentuk di tab <b>Payment Process</b>.</div>') +
        '<div class="form-actions"><button class="btn btn-success" id="doclose">✔ Close ROS</button> <button class="btn btn-default x">Batal</button></div>';
      var b = M.modal('Close ROS ' + r.id, h, {size: 'xl', footer: false}); b.querySelector('.x').onclick = M.close;
      b.querySelector('#doclose').onclick = function () { flow({text: 'ROS ' + r.id + ' akan di-Close dan tersedia di Incoming.', okText: 'Ya, Close!', done: 'ROS closed. Jurnal ROS diposting, packing list terkirim ke Incoming, pembayaran PIB siap diajukan.', save: function () {
        r.status = 1; r.status_incoming = 'open'; r.status_payment = 'proses_payment'; r.closed_date = today(); r.jv = jv; r.payments = genPayments(r); }, after: function () { tab = 0; list(); }}); };
    }
    function detail(r) {
      css(); calc(r); var kgc = r.coils.reduce(function (a, c) { return a + c.nw; }, 0);
      var h = flowbar(r.status === 0 ? 0 : ({open: 1, saved: 2, submitted: 3, closed: 4}[r.status_incoming || 'open']), LINKS) +
        sumCards([['PIB Value (Rp)', fmt(r.calc.pib_rp)], ['F&C Estimation (Rp)', fmt(r.calc.fc)], ['Total Inventory Value (Rp)', fmt(r.calc.total_inv), 'g'], ['Coil / Net Kg', r.coils.length + ' / ' + fmt(kgc), 'p']]) +
        '<div class="box primary"><div class="box-header"><h3 class="box-title">View ROS - ' + r.id + '</h3></div><div class="box-body">' +
        '<div class="ros-two"><div class="ros-step" style="margin:0"><div class="ros-step-h">Informasi ROS</div><div class="ros-step-b"><dl class="dl"><dt>Supplier</dt><dd>' + esc(r.nm_supplier) + ' (' + r.loi + ')</dd><dt>No. PO</dt><dd>' + surat(r).split(', ').map(esc).join('<br>') + '</dd><dt>Status ROS</dt><dd>' + stLabel(r) + '</dd><dt>Status Incoming</dt><dd>' + (r.status === 1 ? incLabel(r) : '-') + '</dd><dt>Status Payment</dt><dd>' + payLabel(r) + '</dd></dl></div></div>' +
        '<div class="ros-step" style="margin:0"><div class="ros-step-h">Dokumen PIB</div><div class="ros-step-b"><dl class="dl"><dt>No. Submission</dt><dd>' + esc(r.no_submission) + '</dd><dt>No. Billing</dt><dd>' + esc(r.no_billing) + ' (' + M.dstr(r.tgl_billing) + ')</dd><dt>Doc PIB</dt><dd><a href="#" onclick="return false">' + esc(r.pib_file) + '</a></dd><dt>PIB Exchange Rate</dt><dd>' + fmt(r.kurs) + '</dd><dt>Net / Gross Kg PIB</dt><dd>' + fmt(r.net_pib) + ' / ' + fmt(r.gross_pib) + '</dd></dl></div></div></div>' +
        step('', 'Biaya (F&C, LS, Insurance, Other)', '', '<div class="tbl-wrap"><table class="tbl" style="max-width:620px"><thead><tr><th>Cost Item</th><th class="num">Cost (Rp)</th></tr></thead><tbody>' + FC.map(function (f) { return [f[1], r.cost[f[0]]]; }).concat([['LS Cost (Cost + PPN - PPH)', r.calc.lsTot], ['Insurance', +r.ins], ['Other Costs', r.calc.oth]]).map(function (x) { return '<tr><td>' + x[0] + '</td><td class="num">' + fmt(x[1]) + '</td></tr>'; }).join('') + '</tbody></table></div>') +
        step('', 'PO Data & Inventory Value Calculation', '', matTable(r)) + (r.status === 1 ? step('', 'Jurnal ROS', '', jvTable(r.jv || jvRos(r))) : '') +
        step('', 'Coil Detail (' + r.coils.length + ' coil)', '', M.stable([{label: 'Coil No.', key: 'no'}, {label: 'Material', html: function (c) { return esc(matName(r, c.mid)); }}, {label: 'Pack', key: 'pack'}, {label: 'N.W. (Kg)', cls: 'num', html: function (c) { return fmt(c.nw, 2); }}, {label: 'G.W. (Kg)', cls: 'num', html: function (c) { return fmt(c.gw, 2); }}, {label: 'Length (M)', cls: 'num', html: function (c) { return fmt(c.len); }}, {label: 'Dest. Warehouse', html: function (c) { return c.gudang ? gd(c.gudang).kd : '-'; }}], r.coils)) +
        '<div class="ros-bar"><button class="btn btn-default" id="bk">← Back</button> ' + (r.status === 0 ? '<button class="btn btn-warning" id="ed">✎ Edit</button> <button class="btn btn-success" id="cl">✔ Close ROS</button> ' : '') + '<button class="btn btn-info" id="qr">Print QR Label</button></div></div></div>';
      page.innerHTML = h; $('#bk').onclick = list; if ($('#ed')) { $('#ed').onclick = function () { form(r); }; $('#cl').onclick = function () { closePreview(r); }; } $('#qr').onclick = function () { qrModal(r); };
    }
    function form(src) { /* halaman penuh Add/Edit: 5 langkah */
      var r = src ? JSON.parse(JSON.stringify(src)) : mkRos('', 'P2600991', 0), isNew = !src; if (isNew) { r.id = ''; r.cost = {cost_bm: 0, cost_bm_kite: 0, cost_bmt: 0, cost_cukai: 0, cost_ppn: 0, cost_ppnbm: 0, cost_pph_import: 0}; r.ls = r.ppn_ls = r.pph_ls = r.ins = 0; r.others = []; r.mats = []; r.no_po = ''; r.pos = []; r.id_supplier = ''; r.coils = []; r.kurs = 17950; r.gross_pib = r.net_pib = 0; r.ls_no = r.ins_no = ''; }
      var sups = []; PO.forEach(function (p) { if (p.st === 2 && !sups.some(function (s) { return s.id === p.sup; })) sups.push({id: p.sup, nm: p.nm}); });
      var h = '<div class="box primary"><div class="box-header"><h3 class="box-title">' + (isNew ? 'New' : 'Edit') + ' ROS — Import Material Cost Calculation</h3></div><div class="box-body"><form id="fr" class="ros-form">' +
        '<div class="ros-sum" id="fsum"></div>' +
        step('', 'Supplier dan PO', 'sesuai packing list yang diterima', '<div class="grid2">' + M.fg('No. ROS', '<input readonly value="' + esc(r.id || '(otomatis saat simpan)') + '">') + M.fg('Supplier <span class="text-danger">*</span>', '<select id="sup" required>' + M.opts(sups, r.id_supplier, 'id', 'nm') + '</select>') + '</div>' + M.fg('No. PO <span class="text-danger">*</span>', '<select id="po" required></select>', 'PO Material Import Approved milik supplier yang barangnya sudah datang (Control PO). PO yang sudah <b>Closed PO</b> (menu Purchase Order) tidak ditampilkan. Satu ROS untuk satu PO; satu PO boleh punya beberapa ROS (pengiriman bertahap). PO ber-DP wajib sudah dibayar.') + '<div id="dpw"></div>') +
        step(1, 'PIB Data', 'dokumen PIB, kurs, nilai PIB', '<div class="grid2">' + M.fg('No. Submission', '<input id="subm" value="' + esc(r.no_submission) + '">') + M.fg('No. Billing', '<input value="' + esc(r.no_billing) + '">') + M.fg('Tgl. Billing', '<input type="date" value="' + r.tgl_billing + '">') + M.fg('Doc PIB', '<input type="file">', 'Tersimpan: ' + esc(r.pib_file)) +
        M.fg('PIB Exchange Rate <span class="text-danger">*</span>', '<input id="kurs" required value="' + fmt(r.kurs) + '" class="r">') + M.fg('BM % (ke material)', '<input id="bmp" value="' + r.bm_pct + '" class="r">') + M.fg('PO Value (U$) <small>CIF / C&F</small>', '<input id="pousd" readonly class="r">') + M.fg('PO PIB Value (Rp)', '<input id="pibrp" readonly class="r">') + M.fg('Total Gross KG PIB', '<input id="gw" value="' + fmt(r.gross_pib) + '" class="r">') + M.fg('Total Net KG PIB <span class="text-danger">*</span>', '<input id="nw" required value="' + fmt(r.net_pib) + '" class="r">') + '</div>' +
        '<h4 style="margin:12px 0 6px">F&C Estimation</h4><div class="tbl-wrap"><table class="tbl" style="max-width:640px"><thead><tr><th width="50">No</th><th>Cost Item</th><th width="230" class="num">Cost (Rp)</th></tr></thead><tbody>' + FC.map(function (f, i) { return '<tr><td>' + (i + 1) + '</td><td>' + f[1] + '</td><td><input class="fcc r" data-k="' + f[0] + '" value="' + fmt(r.cost[f[0]]) + '"></td></tr>'; }).join('') + '</tbody><tfoot><tr><td></td><td><b>Total F&C</b></td><td class="num" id="fctot"></td></tr></tfoot></table></div>') +
        step(2, 'LS Cost (Surveyor)', 'dan material yang dibebankan LS', '<div class="grid2">' + M.fg('No. Invoice LS', '<input value="' + esc(r.ls_no) + '">') + M.fg('LS Cost', '<input class="lsf r" data-k="ls" value="' + fmt(r.ls) + '">') + M.fg('PPN LS', '<input class="lsf r" data-k="ppn_ls" value="' + fmt(r.ppn_ls) + '">') + M.fg('PPH LS', '<input class="lsf r" data-k="pph_ls" value="' + fmt(r.pph_ls) + '">') + M.fg('Total Biaya LS', '<input id="lstot" readonly class="r">', 'LS Cost + PPN - PPH') + '</div><div id="lsw"></div>') +
        step(3, 'Insurance', 'jika ada', '<div class="grid2">' + M.fg('No. Insurance', '<input value="' + esc(r.ins_no) + '">') + M.fg('Insurance Value', '<input class="lsf r" data-k="ins" value="' + fmt(r.ins) + '">') + '</div>') +
        step(4, 'Other Costs', 'jika ada; diprorata ke material', '<div id="otw"></div>') +
        step('', 'Hasil Perhitungan Nilai Inventory', 'PO Data & Inventory Value Calculation', '<div style="margin-bottom:8px"><button type="button" class="btn btn-info btn-sm" id="rc">Recalculate</button> <button type="button" class="btn btn-default btn-sm" id="tpl">⬇ Download Excel Template</button></div><div id="pow"></div>') +
        step(5, 'Upload Packing List (Coil Data)', 'per coil via Excel', '<div id="plw"></div>') +
        '<div class="ros-bar"><button class="btn btn-default" type="button" id="bk">← Back</button> <button class="btn btn-success" type="submit">💾 Save</button></div></form></div></div>';
      css(); page.innerHTML = h; var f = $('#fr');
      function num(v) { return parseFloat(String(v).replace(/,/g, '')) || 0; }
      function drawPO() { var sp = $('#sup').value; $('#po').innerHTML = M.opts(PO.filter(function (p) { return p.sup === sp && (p.st === 2 || r.pos.indexOf(p.no) > -1); }), r.pos[0] || '', 'no', 'surat', '-- Pilih PO --'); }
      function loadMats() {
        var no = $('#po').value, p = no ? poOf(no) : null, blocked = !!(p && p.dp && !dpPaid(no)), want = p && !blocked ? [no] : [];
        if (want.join() !== r.pos.join()) { r.pos = want; r.no_po = want.join(','); r.coils = []; r.mats = want.length ? p.mat.map(function (m) { return {mid: m.id, po: no, erp: m.erp, alias: m.alias, kg: m.kg, usd: m.usd, ls: 'N', fwd: 0}; }) : []; }
        $('#dpw').innerHTML = blocked ? '<div class="warnbox" style="margin:6px 0 0"><b>PO ' + esc(p.surat) + ' memiliki term DP ' + p.dp + '% yang belum dibayar.</b> Silakan proses pembayaran DP terlebih dahulu: buat invoice di <a href="purchase_order_payment.html">Receive Invoice (DP)</a>, setujui di <a href="request_payment_list_approve_checker.html">Request Payment</a>, lalu bayar di <a href="pembayaran_material_payment_list.html">Payment List</a>. Material PO belum dimuat.</div>'
          : (p ? '<div class="note" style="margin:6px 0 0"><b>' + esc(p.surat) + '</b>: ' + (p.dp ? 'DP ' + p.dp + '% sudah dibayar (dikredit sebagai DP pada jurnal ROS, sisanya Unbill).' : 'tanpa termin DP (seluruhnya Unbill pada jurnal ROS).') + '</div>' : ''); draw(); }
      function draw() {
        r.kurs = num($('#kurs').value) || 1; r.bm_pct = num($('#bmp').value); f.querySelectorAll('.fcc').forEach(function (i) { r.cost[i.dataset.k] = num(i.value); }); f.querySelectorAll('.lsf').forEach(function (i) { r[i.dataset.k] = num(i.value); });
        calc(r); $('#fctot').textContent = fmt(r.calc.fc); $('#lstot').value = fmt(r.calc.lsTot); $('#pousd').value = fmt(r.mats.reduce(function (s, m) { return s + m.kg * m.usd; }, 0), 2); $('#pibrp').value = fmt(r.calc.pib_rp); $('#fsum').innerHTML = [['PIB Value (Rp)', fmt(r.calc.pib_rp), ''], ['F&C Estimation (Rp)', fmt(r.calc.fc), ''], ['Total Biaya LS (Rp)', fmt(r.calc.lsTot), 'y'], ['Total Inventory Value (Rp)', fmt(r.calc.total_inv), 'g'], ['Net Kg Material', fmt(r.calc.kg), 'p']].map(function (x) { return '<div class="' + x[2] + '"><small>' + x[0] + '</small><b>' + x[1] + '</b></div>'; }).join('');
        $('#lsw').innerHTML = r.mats.length ? '<h4 style="margin:12px 0 6px">LS Prorate Calculation</h4>' + M.stable([{label: 'Material (PO)', html: function (m) { return '<b>' + esc(m.alias) + '</b><br><small>' + esc((poOf(m.po) || {}).surat || '') + '</small>'; }}, {label: 'Net Weight (Kg)', cls: 'num', html: function (m) { return fmt(m.kg); }}, {label: 'LS (Yes/No)', html: function (m) { return '<select class="lsy" data-m="' + m.mid + '"><option' + (m.ls === 'Y' ? ' selected' : '') + ' value="Y">Yes</option><option' + (m.ls === 'N' ? ' selected' : '') + ' value="N">No</option></select>'; }}, {label: 'Prorate LS (Rp)', cls: 'num', html: function (m) { return fmt(m.pls); }}], r.mats) : '';
        $('#pow').innerHTML = r.mats.length ? matTable(r) : '<div class="note" style="margin:0">Pilih supplier dan PO untuk memuat material.</div>';
        $('#lsw').querySelectorAll('.lsy').forEach(function (s) { s.onchange = function () { r.mats.forEach(function (m) { if (m.mid === s.dataset.m) m.ls = s.value; }); draw(); }; });
      }
      function drawOth() { $('#otw').innerHTML = '<div class="tbl-wrap"><table class="tbl"><thead><tr><th>No</th><th>No. Ref</th><th>Description</th><th>Amount (Rp)</th><th>Act</th></tr></thead><tbody>' + r.others.map(function (o, i) { return '<tr><td>' + (i + 1) + '</td><td><input data-o="' + i + '" data-k="ref" value="' + esc(o.ref) + '"></td><td><input data-o="' + i + '" data-k="ket" value="' + esc(o.ket) + '"></td><td><input data-o="' + i + '" data-k="nilai" class="r" value="' + fmt(o.nilai) + '"></td><td><button type="button" class="btn btn-sm btn-danger" data-do="' + i + '">✕</button></td></tr>'; }).join('') + '</tbody><tfoot><tr><td colspan="4"></td><td><button type="button" class="btn btn-sm btn-success" id="ao">＋</button></td></tr></tfoot></table></div>';
        $('#otw').onclick = function (e) { if (e.target.id === 'ao') { r.others.push({ref: '', ket: '', nilai: 0}); drawOth(); draw(); } var d = e.target.closest('[data-do]'); if (d) { r.others.splice(+d.dataset.do, 1); drawOth(); draw(); } };
        $('#otw').oninput = function (e) { var i = e.target.dataset.o; if (i != null) { r.others[i][e.target.dataset.k] = e.target.dataset.k === 'nilai' ? num(e.target.value) : e.target.value; draw(); } }; }
      function drawPL() {
        var n = r.coils.length; $('#plw').innerHTML = '<div class="grid2"><div class="fg"><label>Packing List (.xlsx)</label><div class="fc"><input type="file" id="plf" accept=".xlsx,.xls"> <button type="button" class="btn btn-sm btn-primary" id="up">⬆ Upload</button> <button type="button" class="btn btn-sm btn-default" id="tpl2">⬇ Download Template</button><div class="hint">Pilih PO dahulu. Unduh template, isi per coil (COIL NO., N.W., G.W., LENGTH, BPM, Qty Roll, Pack), lalu upload. Hasil dibaca dan ditampilkan untuk review sebelum disimpan. Qty Roll &gt; 1 dipecah menjadi baby coil.</div></div></div></div>' +
          (n ? '<h4 style="margin:6px 0">Coil Detail per Material — ' + n + ' coil</h4>' + M.stable([{label: 'Alias Name', html: function (c) { return esc(matName(r, c.mid)); }}, {label: 'Coil No.', key: 'no'}, {label: 'Internal Code', html: function (c) { return esc(c.kode || ('IC-' + c.no)); }}, {label: 'N.W. (Kg)', cls: 'num', html: function (c) { return fmt(c.nw, 2); }}, {label: 'G.W. (Kg)', cls: 'num', html: function (c) { return fmt(c.gw, 2); }}, {label: 'Length (M)', cls: 'num', html: function (c) { return fmt(c.len); }}, {label: 'BPM', key: 'bpm'}, {label: 'Pack', key: 'pack'}, {label: 'Baby', html: function (c) { return c.baby ? 'Y (' + esc(c.parent) + ')' : 'N'; }}], r.coils) : '<div class="note" style="margin:8px 0 0">Belum ada coil. Unduh template, isi, lalu upload packing list (Excel).</div>');
        $('#tpl2').onclick = function () { templateDialog(r); };
        $('#up').onclick = function () {
          var fi = $('#plf'); if (!fi.files || !fi.files.length) return M.swal({title: 'Notice', text: 'Please select an Excel packing list file.', type: 'warning'});
          if (!r.mats.length) return M.swal({title: 'Notice', text: 'Please select a PO first before uploading the packing list.', type: 'warning'});
          if (!xlsxOk()) return;
          var rd = new FileReader(); rd.onerror = function () { M.swal({title: 'Error', text: 'Failed to upload file.', type: 'error'}); };
          rd.onload = function () {
            var coils; try { coils = parsePL(new Uint8Array(rd.result), inisial(r.nm_supplier || (poOf(r.pos[0]) || {}).nm), r.coils.length); } catch (e) { return M.swal({title: 'Failed', text: 'Failed to read Excel file: ' + e.message, type: 'error'}); }
            if (!coils.length) return M.swal({title: 'Info', text: 'No coil data could be read from the file.', type: 'info'});
            review(coils, fi.files[0].name);
          };
          rd.readAsArrayBuffer(fi.files[0]);
        };
      }
      function review(coils, fname) {
        var nwTot = 0, counted = 0, matched = 0, poKg = r.mats.reduce(function (a, m) { return a + m.kg; }, 0), shown = [];
        coils.forEach(function (c) { var m = matchMat(r, c.alias) || matchMat(r, c.nm); c._m = m; if (!c.baby && c.qty_roll > 1) return; counted++; if (m) matched++; nwTot += c.nw; shown.push(c); });
        var ok = Math.abs(nwTot - poKg) < 0.01;
        var h = '<div class="' + (ok ? 'okbox' : 'warnbox') + '"><b>Total Net Weight Excel:</b> ' + fmt(nwTot, 2) + ' Kg &nbsp; <b>Total Kg Unit PO:</b> ' + fmt(poKg, 2) + ' Kg &nbsp; ' + M.pill(ok ? 'Match' : 'Not Match', ok ? 'ok' : 'off') + '</div>' +
          (ok ? '' : '<div class="note">Total Net Weight Excel harus sama dengan total Kg Unit PO. Perbaiki file lalu upload ulang; <b>Confirm &amp; Save</b> dinonaktifkan selama belum cocok.</div>') +
          '<small>File ' + esc(fname) + ': ' + counted + ' coil terbaca, ' + matched + ' cocok dengan material PO, ' + (counted - matched) + ' tidak cocok.</small>' +
          M.stable([{label: 'Coil No.', key: 'no'}, {label: 'Alias Name', html: function (c) { return esc(c.alias); }}, {label: 'Original Name', html: function (c) { return esc(c.nm || '-'); }}, {label: 'Match Material', html: function (c) { return c._m ? esc(c._m.alias) : '<span style="color:#dd4b39">-</span>'; }}, {label: 'Internal Code', html: function (c) { return '<small>' + esc(c.kode) + '</small>'; }}, {label: 'N.W.', cls: 'num', html: function (c) { return fmt(c.nw, 2); }}, {label: 'G.W.', cls: 'num', html: function (c) { return fmt(c.gw, 2); }}, {label: 'Length', cls: 'num', html: function (c) { return fmt(c.len, 2); }}, {label: 'Pack', html: function (c) { return c.pack_no ? M.pill(c.pack_no, 'info') : '-'; }}, {label: 'Baby', html: function (c) { return c.baby ? M.pill('baby', 'warn') : '-'; }}, {label: 'Status', html: function (c) { return c._m ? M.pill('Matched', 'ok') : M.pill('Not Match', 'off'); }}], shown) +
          '<div class="form-actions"><button class="btn btn-success" id="cf"' + (ok ? '' : ' disabled') + '>✔ Confirm &amp; Save</button> <button class="btn btn-default x">Cancel</button></div>';
        var b = M.modal('Review Packing List Data', h, {size: 'xl', footer: false}); b.querySelector('.x').onclick = M.close;
        b.querySelector('#cf').onclick = function () {
          var aff = {}; coils.forEach(function (c) { if (c._m) aff[c._m.mid] = 1; }); r.coils = r.coils.filter(function (c) { return !aff[c.mid]; });
          var added = 0; coils.forEach(function (c) { if (!c._m || (!c.baby && c.qty_roll > 1)) return; added++; r.coils.push({no: c.no, mid: c._m.mid, nw: c.nw, gw: c.gw, len: c.len, bpm: c.bpm, pack: 'PK-' + String(c.pack_no || 0).padStart(2, '0'), baby: c.baby, parent: c.parent, qty_roll: c.qty_roll, kode: c.kode, gudang: 0, qc: 'OK'}); });
          M.close(); M.toast('Successfully saved ' + added + ' coils.'); drawPL();
        };
      }
      drawPO(); drawOth(); loadMats(); drawPL();
      $('#sup').onchange = function () { r.no_po = ''; r.pos = []; r.mats = []; drawPO(); loadMats(); drawPL(); }; $('#po').onchange = function () { loadMats(); drawPL(); };
      f.querySelectorAll('.fcc,.lsf,#kurs,#bmp,#nw,#gw').forEach(function (i) { M.money.bind(i, draw); }); $('#rc').onclick = function () { draw(); M.toast('Recalculated'); }; $('#tpl').onclick = function () { templateDialog(r); };
      $('#bk').onclick = list;
      f.onsubmit = function (e) { e.preventDefault(); if (!M.validate(f)) return; if (!r.pos.length) return M.swal({title: 'PO belum dipilih', text: 'Pilih PO sesuai packing list (PO ber-DP harus sudah dibayar DP-nya).', type: 'warning'});
        flow({text: 'Data ROS akan disimpan sebagai Draft.', done: 'ROS data saved successfully.', save: function () { draw(); r.net_pib = num($('#nw').value); r.gross_pib = num($('#gw').value); r.id_supplier = $('#sup').value; r.nm_supplier = poOf(r.pos[0]).nm; r.loi = 'Import'; r.no_po = r.pos.join(','); r.no_submission = $('#subm').value;
          if (isNew) { S.seq.ros++; r.id = 'ROS-2611-' + String(S.seq.ros).padStart(4, '0'); S.ros.push(r); } else { S.ros[S.ros.indexOf(byId(r.id))] = r; } }, after: function () { tab = 0; list(); }}); };
    }
    list();
  }

  /* ---------- QR label & Packing List per gudang (peragaan cetak) ---------- */
  function qrModal(r) {
    var h = '<div class="note">Label QR per coil (cetak 1 label per coil).</div><div style="display:grid;grid-template-columns:repeat(auto-fill,minmax(170px,1fr));gap:8px">' + r.coils.map(function (c) { return '<div class="printdoc" style="border:1px solid #999;padding:8px;text-align:center;font-size:12px"><div style="width:64px;height:64px;margin:0 auto 4px;background:repeating-linear-gradient(45deg,#222 0 4px,#fff 4px 8px)"></div><b>' + esc(c.no) + '</b><br>' + esc(matName(r, c.mid)) + '<br>N.W. ' + fmt(c.nw) + ' Kg<br>' + (c.gudang ? gd(c.gudang).kd : '-') + '</div>'; }).join('') + '</div>';
    M.modal('Print QR Label - ' + r.id, h, {size: 'lg'});
  }
  function plModal(r) {
    var by = {}; r.coils.forEach(function (c) { (by[c.gudang || 0] = by[c.gudang || 0] || []).push(c); });
    var h = '<div class="note">Packing List dikelompokkan per gudang tujuan.</div>' + Object.keys(by).map(function (g) { var cs = by[g]; return '<div class="sect">' + (+g ? gd(g).kd + ' - ' + gd(g).nm : 'Belum ada gudang') + ' (' + cs.length + ' coil, ' + fmt(cs.reduce(function (s, c) { return s + c.nw; }, 0)) + ' Kg)</div>' + M.stable([{label: 'Pack', key: 'pack'}, {label: 'Coil No.', key: 'no'}, {label: 'Material', html: function (c) { return esc(matName(r, c.mid)); }}, {label: 'N.W.', cls: 'num', html: function (c) { return fmt(c.nw, 2); }}, {label: 'G.W.', cls: 'num', html: function (c) { return fmt(c.gw, 2); }}], cs); }).join('');
    M.modal('Print Packing List per Gudang - ' + r.id, h, {size: 'lg'});
  }

  /* ================= 2. INCOMING BASED ON ROS ================= */
  function kgOf(r) { return r.coils.reduce(function (a, c) { return a + c.nw; }, 0); }
  function gwOf(r) { return r.coils.reduce(function (a, c) { return a + c.gw; }, 0); }
  function incoming(page) {
    load(); css();
    var openSt = function (r) { return r.status === 1 && (!r.status_incoming || r.status_incoming === 'open' || r.status_incoming === 'saved'); };
    function list() {
      var open = S.ros.filter(function (r) { return r.status === 1 && (r.status_incoming || 'open') === 'open'; }), saved = S.ros.filter(function (r) { return r.status_incoming === 'saved'; }), sub = S.ros.filter(function (r) { return r.status_incoming === 'submitted'; });
      page.innerHTML = flowbar(1, LINKS) + sumCards([['Open (menunggu gudang)', open.length], ['Saved (draft gudang)', saved.length, 'y'], ['Submitted (menunggu Finalize)', sub.length, 'p'], ['Net Kg menunggu proses gudang', fmt(open.concat(saved).reduce(function (a, r) { return a + kgOf(r); }, 0)) + ' Kg', 'g']]) +
        '<div class="box primary"><div class="box-header"><h3 class="box-title">Incoming Based on ROS</h3></div><div class="box-body"><div id="tb"></div></div></div>' +
        '<details class="ros-how"><summary>Cara kerja Incoming dari ROS</summary><p>Daftar terisi <b>otomatis</b> dari <a href="new_ros.html">ROS</a> yang sudah <b>Closed</b> (Purchasing menutup ROS, packing list terkirim ke gudang). Gudang <b>tidak input ulang</b> packing list: coil, berat, dan pack sudah tertarik dari ROS.</p><p>Tugas gudang: pilih <b>gudang tujuan</b> tiap pack, periksa <b>status QC</b> tiap coil, lalu <b>Save Draft</b> atau <b>Save &amp; Submit</b>. ROS <b>Submitted</b> berpindah ke <a href="finalize_incoming.html">Finalize Incoming</a>; bila Finalize meminta <b>Revisi</b>, ROS kembali ke Saved beserta catatan. PO <b>Lokal</b> tidak lewat halaman ini: packing list lokal diterima gudang langsung.</p></details>';
      M.table($('#tb'), {rows: function () { return S.ros.filter(openSt); },
        cols: [{label: 'ROS No.', html: function (r) { return '<b class="nw">' + r.id + '</b>'; }, text: function (r) { return r.id; }}, {label: 'PO / Letter No.', html: function (r) { return '<span class="nw">' + esc(surat(r)) + '</span>'; }, text: function (r) { return surat(r); }}, {label: 'Supplier', key: 'nm_supplier'}, {label: 'ROS Closed', html: function (r) { return '<span class="nw">' + M.dstr(r.closed_date) + '</span>'; }, text: function (r) { return r.closed_date; }},
          {label: 'Coil', html: function (r) { return R(r.coils.length); }, text: function (r) { return r.coils.length; }}, {label: 'Net Kg', html: function (r) { return R(kgOf(r)); }, text: function (r) { return kgOf(r); }},
          {label: 'Status', html: function (r) { return '<span class="nw">' + incLabel(r) + '</span>' + (r.note_rev ? '<br><small style="color:#b26a00" title="' + esc(r.note_rev) + '">Revisi: ' + esc(r.note_rev.slice(0, 40)) + (r.note_rev.length > 40 ? '…' : '') + '</small>' : ''); }, text: function (r) { return r.status_incoming; }},
          {label: 'Action', html: function (r) { return '<span class="nw">' + (r.status_incoming === 'saved' ? '<button class="btn btn-sm btn-warning" data-a="edit" data-id="' + r.id + '">✎ Edit Draft</button> <button class="btn btn-sm btn-success" data-a="sub" data-id="' + r.id + '">Submit</button> <button class="btn btn-sm btn-primary" data-a="view" data-id="' + r.id + '" title="View">👁</button>' : '<button class="btn btn-sm btn-primary" data-a="add" data-id="' + r.id + '">⇩ Incoming</button>') + '</span>'; }, text: function () { return ''; }}],
        onAction: function (a, id) { var r = byId(id); if (a === 'add' || a === 'edit') form(r); if (a === 'view') view(r); if (a === 'sub') submit(r); }});
    }
    function submit(r) {
      if (r.coils.some(function (c) { return !c.gudang; })) return M.swal({title: 'Gagal', text: 'Some coils have not been assigned a destination warehouse! Please edit first.', type: 'error'});
      flow({text: 'Draft ROS ' + r.id + ' akan diajukan ke Finalize Incoming.', okText: 'Ya, Submit!', done: 'Draft submitted to Finalize Incoming successfully.', save: function () { r.status_incoming = 'submitted'; r.submitted_by = 'Rama'; r.submitted_date = now(); r.note_rev = ''; }, after: list});
    }
    function view(r) {
      calc(r); page.innerHTML = flowbar(2, LINKS) + sumCards([['Coil', r.coils.length], ['Total N.W. (Kg)', fmt(kgOf(r), 2)], ['Total G.W. (Kg)', fmt(gwOf(r), 2), 'p'], ['Status QC', qcStat(r.coils), 'g']]) +
        '<div class="box primary"><div class="box-header"><h3 class="box-title">View Incoming - ' + r.id + '</h3></div><div class="box-body">' +
        step('', 'Informasi Penerimaan', '', '<dl class="dl"><dt>No PO</dt><dd>' + esc(surat(r)) + '</dd><dt>Supplier</dt><dd>' + esc(r.nm_supplier) + '</dd><dt>Receipt Date</dt><dd>' + M.dstr(r.tgl_incoming) + '</dd><dt>Dokumen Incoming</dt><dd>' + esc(r.file_inc || '-') + '</dd><dt>Status</dt><dd>' + incLabel(r) + '</dd></dl>') +
        step('', 'Pack dan Gudang Tujuan', '', packTable(r, {edit: false})) +
        step('', 'Data ROS (Packing List) per Coil', '', M.stable([{label: 'Product Name', html: function (c) { return esc(matName(r, c.mid)); }}, {label: 'No. Coil', key: 'no'}, {label: 'Gross Weight', cls: 'num', html: function (c) { return fmt(c.gw, 2); }}, {label: 'Net Weight', cls: 'num', html: function (c) { return fmt(c.nw, 2); }}, {label: 'Length', cls: 'num', html: function (c) { return fmt(c.len); }}, {label: 'Status QC', html: function (c) { return M.pill(c.qc, c.qc === 'OK' ? 'ok' : 'off'); }}, {label: 'Dest. Warehouse', html: function (c) { return c.gudang ? gd(c.gudang).kd : '-'; }}], r.coils)) +
        '<div class="ros-bar"><button class="btn btn-default" id="bk">← Back</button> <button class="btn btn-info" id="qr">Print QR Label</button> <button class="btn btn-info" id="pl">Print PL by Warehouse</button></div></div></div>';
      $('#bk').onclick = list; $('#qr').onclick = function () { qrModal(r); }; $('#pl').onclick = function () { plModal(r); };
      $('#page').querySelectorAll('[data-pk]').forEach(function (b) { b.onclick = function () { showPack(r, b.dataset.pk, false); }; });
    }
    function form(src) {
      var r = JSON.parse(JSON.stringify(src)), editDraft = r.status_incoming === 'saved';
      page.innerHTML = flowbar(editDraft ? 2 : 1, LINKS) + '<div class="box primary"><div class="box-header"><h3 class="box-title">' + (editDraft ? 'Edit Draft Incoming' : 'Incoming Based on ROS') + ' - ' + r.id + '</h3></div><div class="box-body"><form id="fi" class="ros-form">' +
        (r.note_rev ? '<div class="warnbox"><b>Dikembalikan dari Finalize (Revisi):</b> ' + esc(r.note_rev) + '</div>' : '') + '<div class="ros-sum" id="isum"></div>' +
        step('', 'Informasi ROS', 'packing list otomatis tertarik dari ROS', '<div class="grid2">' + M.fg('Supplier', '<input readonly value="' + esc(r.nm_supplier) + '">') + M.fg('No. PO', '<input readonly value="' + esc(surat(r)) + '">') + M.fg('No. ROS', '<input readonly value="' + esc(r.id) + '">', 'ROS Closed ' + M.dstr(r.closed_date)) + M.fg('Receipt Date <span class="text-danger">*</span>', '<input type="date" id="tgl" required value="' + (r.tgl_incoming || today()) + '">') + M.fg('Upload Document', '<input type="file" id="fl">', r.file_inc ? 'Tersimpan: ' + esc(r.file_inc) : 'Opsional: surat jalan / foto penerimaan') + '</div>') +
        step(1, 'Gudang Tujuan per Pack', 'wajib semua coil terisi sebelum Submit', '<div id="body"></div>') +
        '<div class="ros-bar"><button class="btn btn-default" type="button" id="bk">← Back</button> <button class="btn btn-primary" type="button" id="sd">💾 Save Draft</button> <button class="btn btn-success" type="button" id="ss">✔ Save &amp; Submit</button></div></form></div></div>';
      var cur = r;
      function isum() { var g = cur.coils.filter(function (c) { return c.gudang; }).length, ng = cur.coils.filter(function (c) { return c.qc === 'NG'; }).length; $('#isum').innerHTML = [['Coil', cur.coils.length, ''], ['Total N.W. (Kg)', fmt(kgOf(cur), 2), 'p'], ['Gudang terisi', g + ' / ' + cur.coils.length + ' coil', g === cur.coils.length ? 'g' : 'y'], ['Coil QC NG', ng, ng ? 'y' : '']].map(function (x) { return '<div class="' + x[2] + '"><small>' + x[0] + '</small><b>' + x[1] + '</b></div>'; }).join(''); }
      function dbody() {
        $('#body').innerHTML = '<div class="radio-row" style="margin-bottom:10px"><b>Assign All to Warehouse:</b> ' + GUDANG.map(function (g) { return '<label style="margin-left:14px"><input type="radio" name="all" value="' + g.id + '"> ' + g.kd + ' - ' + g.nm + '</label>'; }).join('') + '</div>' + packTable(cur, {edit: true}) + '<div class="note" style="margin:10px 0 0">Klik <b>Detail</b> untuk melihat nomor coil dan mengubah <b>Status QC</b> (OK / NG) tiap coil.</div>';
        $('#body').querySelectorAll('[name=all]').forEach(function (rd) { rd.onchange = function () { cur.coils.forEach(function (c) { c.gudang = +rd.value; }); dbody(); }; });
        $('#body').querySelectorAll('.gsel').forEach(function (s) { s.onchange = function () { cur.coils.forEach(function (c) { if (c.pack === s.dataset.pack) c.gudang = +s.value || 0; }); isum(); }; });
        $('#body').querySelectorAll('[data-pk]').forEach(function (b) { b.onclick = function () { showPack(cur, b.dataset.pk, true, dbody); }; });
        isum();
      }
      dbody(); $('#bk').onclick = list;
      function persist(submit) {
        if (!M.validate($('#fi'))) return; if (cur.coils.some(function (c) { return !c.gudang; })) return M.swal({title: 'Gagal', text: 'Semua coil harus dipilih gudang tujuannya!', type: 'error'});
        var real = byId(cur.id); real.coils = cur.coils; real.status_incoming = 'saved'; real.tgl_incoming = $('#tgl').value; real.draft_by = 'Rama'; real.draft_date = now(); if ($('#fl').files && $('#fl').files[0]) real.file_inc = $('#fl').files[0].name; else if (!real.file_inc) real.file_inc = 'dokumen_incoming_' + real.id + '.pdf';
        if (submit) { real.status_incoming = 'submitted'; real.submitted_by = 'Rama'; real.submitted_date = now(); real.note_rev = ''; } save();
        var b = M.modal(submit ? 'Submitted!' : 'Draft Saved!', '<div class="okbox">' + (submit ? 'Draft submitted to Finalize Incoming successfully.' : 'Draft saved successfully!') + '</div><p><b>Pilih aksi selanjutnya:</b></p><div class="form-actions"><button class="btn btn-info" id="a1">Print QR Label</button> <button class="btn btn-info" id="a2">Print PL by Warehouse</button> <button class="btn btn-primary" id="a3">Kembali ke daftar</button></div>', {footer: false, size: 'sm'});
        b.querySelector('#a1').onclick = function () { qrModal(real); }; b.querySelector('#a2').onclick = function () { plModal(real); }; b.querySelector('#a3').onclick = function () { M.close(); list(); }; }
      $('#sd').onclick = function () { persist(false); }; $('#ss').onclick = function () { persist(true); };
    }
    list();
  }

  /* ================= 3. FINALIZE INCOMING ================= */
  function finalize(page) {
    load(); css();
    function list() {
      var sub = S.ros.filter(function (r) { return r.status_incoming === 'submitted'; }), cls = S.ros.filter(function (r) { return r.status_incoming === 'closed'; });
      page.innerHTML = flowbar(3, LINKS) + sumCards([['Menunggu Finalize', sub.length, 'p'], ['Net Kg menunggu', fmt(sub.reduce(function (a, r) { return a + kgOf(r); }, 0)) + ' Kg', 'y'], ['Sudah Finalized', cls.length, 'g']]) +
        '<div class="box primary"><div class="box-header"><h3 class="box-title">Finalize Incoming</h3></div><div class="box-body"><div id="tb"></div></div></div>' +
        '<details class="ros-how"><summary>Apa yang diproses saat Finalize</summary><p>Stok per gudang (<code>warehouse_stock</code>, <code>warehouse_stock_coil</code>, <code>warehouse_pack</code>), <code>kartu_stok</code>, <code>history_purchase</code>, qty PO (<code>dt_trans_po.qty_in</code>), <code>tr_incoming_header/detail</code>, dan jurnal. Status ROS menjadi <b>Closed</b>.</p><p><b>Revisi</b> mengembalikan ROS ke <a href="incoming_from_ros.html">Incoming Based on ROS</a> (status Saved) beserta catatan. Finalize tidak menunggu pembayaran PIB lunas.</p></details>';
      M.tabs($('#tb'), [{label: 'Draft (Submitted)' + (sub.length ? ' (' + sub.length + ')' : ''), render: tabDraft}, {label: 'Closed', render: tabClosed}]);
    }
    function tabDraft(el) {
      M.table(el, {rows: function () { return S.ros.filter(function (r) { return r.status_incoming === 'submitted'; }); },
        cols: [{label: 'ROS No.', html: function (r) { return '<b class="nw">' + r.id + '</b>'; }, text: function (r) { return r.id; }}, {label: 'PO / Letter No.', html: function (r) { return '<span class="nw">' + esc(surat(r)) + '</span>'; }, text: function (r) { return surat(r); }}, {label: 'Supplier', key: 'nm_supplier'}, {label: 'Coil', html: function (r) { return R(r.coils.length); }, text: function (r) { return r.coils.length; }}, {label: 'Net Kg', html: function (r) { return R(kgOf(r)); }, text: function (r) { return kgOf(r); }}, {label: 'Submitted', html: function (r) { return '<span class="nw">' + esc(r.submitted_date || '') + '</span><br><small>' + esc(r.submitted_by || '') + '</small>'; }, text: function (r) { return r.submitted_date || ''; }}, {label: 'Status', html: function (r) { return incLabel(r); }, text: function () { return 'submitted'; }},
          {label: 'Action', html: function (r) { return '<span class="nw">' + (M.perm.Manage ? '<button class="btn btn-sm btn-success" data-f="' + r.id + '">✔ Finalize</button> <button class="btn btn-sm btn-warning" data-r="' + r.id + '">↺ Revisi</button> ' : '') + '<button class="btn btn-sm btn-info" data-q="' + r.id + '">QR</button></span>'; }, text: function () { return ''; }}]});
      el.onclick = function (e) { var f = e.target.closest('[data-f]'), v = e.target.closest('[data-r]'), q = e.target.closest('[data-q]'); if (f) fin(byId(f.dataset.f)); if (v) rev(byId(v.dataset.r)); if (q) qrModal(byId(q.dataset.q)); };
    }
    function tabClosed(el) {
      M.table(el, {rows: function () { return S.ros.filter(function (r) { return r.status_incoming === 'closed'; }); },
        cols: [{label: 'Incoming Code', html: function (r) { return '<b class="nw">' + esc(r.inc ? r.inc.kode : '') + '</b>'; }, text: function (r) { return r.inc ? r.inc.kode : ''; }}, {label: 'ROS No.', html: function (r) { return '<span class="nw">' + r.id + '</span>'; }, text: function (r) { return r.id; }}, {label: 'PO / Letter No.', html: function (r) { return '<span class="nw">' + esc(surat(r)) + '</span>'; }, text: function (r) { return surat(r); }}, {label: 'Supplier', key: 'nm_supplier'}, {label: 'Finalize Date', html: function (r) { return '<span class="nw">' + M.dstr(r.inc && r.inc.tgl) + '</span>'; }, text: function (r) { return r.inc ? r.inc.tgl : ''; }}, {label: 'Nilai Persediaan (Rp)', html: function (r) { return R(r.inc ? r.inc.nilai : 0); }, text: function (r) { return r.inc ? r.inc.nilai : 0; }}, {label: 'Status', html: function () { return M.pill('Finalized', 'ok'); }, text: function () { return 'Finalized'; }},
          {label: 'Action', html: function (r) { return '<span class="nw"><button class="btn btn-sm btn-primary" data-v="' + r.id + '" title="View">👁</button> <button class="btn btn-sm btn-info" data-q="' + r.id + '">QR</button></span>'; }, text: function () { return ''; }}]});
      el.onclick = function (e) { var v = e.target.closest('[data-v]'), q = e.target.closest('[data-q]'); if (v) closedView(byId(v.dataset.v)); if (q) qrModal(byId(q.dataset.q)); };
    }
    function closedView(r) {
      calc(r); var b = M.modal('Incoming ' + (r.inc ? r.inc.kode : '') + ' - ' + r.id, sumCards([['Incoming Code', esc(r.inc.kode)], ['Finalize Date', M.dstr(r.inc.tgl)], ['Nilai Persediaan', M.idr(r.inc.nilai), 'g'], ['Coil / Net Kg', r.coils.length + ' / ' + fmt(kgOf(r)), 'p']]) + step('', 'Pack dan Gudang Tujuan', '', packTable(r, {edit: false})), {size: 'xl'});
      b.querySelectorAll('[data-pk]').forEach(function (x) { x.onclick = function () { showPack(r, x.dataset.pk, false); }; });
    }
    function rev(r) {
      var b = M.modal('Revisi - ' + r.id, '<form id="frv" class="ros-form"><p>ROS dikembalikan ke Incoming (status Saved) untuk diperbaiki gudang.</p>' + M.fg('Catatan Revisi <span class="text-danger">*</span>', '<textarea required name="n" rows="3" style="width:100%"></textarea>') + '<div class="form-actions"><button class="btn btn-warning" type="submit">Kirim Revisi</button> <button type="button" class="btn btn-default x">Batal</button></div></form>', {footer: false, size: 'sm'});
      b.querySelector('.x').onclick = M.close; b.querySelector('#frv').onsubmit = function (e) { e.preventDefault(); if (!M.validate(e.target)) return; r.status_incoming = 'saved'; r.note_rev = e.target.n.value; r.revised_date = now(); save(); M.close(); M.swal({title: 'Sukses', text: 'Data has been returned to Incoming for revision.', type: 'success'}, list); };
    }
    function fin(r) {
      calc(r); var cp = JSON.parse(JSON.stringify(r));
      var warn = r.status_payment === 'proses_payment' ? '<div class="note" style="margin:0 0 10px"><b>Pembayaran ROS Import belum lunas</b> (status <i>Proses Payment</i>). Finalize <b>tidak diblokir</b>; pembayaran PIB berjalan paralel dengan penerimaan barang.</div>' : '';
      var h = warn + '<div id="fsum"></div><div class="ros-two" style="margin-bottom:12px"><div class="ros-step" style="margin:0"><div class="ros-step-h">Informasi ROS</div><div class="ros-step-b"><dl class="dl"><dt>ROS No.</dt><dd>' + r.id + '</dd><dt>PO / Letter No.</dt><dd>' + esc(surat(r)) + '</dd><dt>Supplier</dt><dd>' + esc(r.nm_supplier) + '</dd></dl></div></div><div class="ros-step ros-form" style="margin:0"><div class="ros-step-h">Tanggal Incoming</div><div class="ros-step-b">' + M.fg('Incoming Date', '<input type="date" id="fd" value="' + (r.tgl_incoming || today()) + '">', 'Tanggal ini menjadi tanggal stok masuk dan jurnal.') + '</div></div></div>' +
        '<div id="fpk"></div><div class="form-actions"><button class="btn btn-success" id="cf">✔ Finalize</button> <button class="btn btn-default x">Batal</button></div>';
      var b = M.modal('Finalize Incoming - ' + r.id, h, {size: 'xl', footer: false}); b.querySelector('.x').onclick = M.close;
      function draw() {
        var ng = cp.coils.filter(function (c) { return c.qc === 'NG'; }).length;
        b.querySelector('#fsum').innerHTML = sumCards([['Total Coil', cp.coils.length], ['Total N.W. (Kg)', fmt(kgOf(cp), 2), 'p'], ['Total Nilai Inventory', M.idr(r.calc.total_inv), 'g'], ['Coil QC NG', ng, ng ? 'y' : '']]);
        b.querySelector('#fpk').innerHTML = step('', 'Pack dan Gudang Tujuan', 'Detail: periksa / ubah Status QC. Coil NG tidak menambah stok bebas', packTable(cp, {edit: false}));
        b.querySelectorAll('[data-pk]').forEach(function (x) { x.onclick = function () { showPack(cp, x.dataset.pk, true, draw); }; });
      }
      draw();
      b.querySelector('#cf').onclick = function () { flow({text: 'Stok, jurnal, dan data incoming untuk ROS ' + r.id + ' akan diproses.', okText: 'Ya, Finalize!', done: 'Finalize Incoming berhasil.', save: function () {
        r.coils = cp.coils; var kode = 'INC-2611-' + String(S.seq.inc++).padStart(6, '0'); r.inc = {kode: kode, tgl: $('#fd') ? $('#fd').value : today(), nilai: r.calc.total_inv}; r.status_incoming = 'closed'; r.note_rev = ''; recvToPo(r); }, after: function () { hasil(r); }}); };
    }
    function hasil(r) {
      calc(r); var ok = r.coils.filter(function (c) { return c.qc === 'OK'; }), byG = {}; ok.forEach(function (c) { byG[c.gudang] = (byG[c.gudang] || 0) + c.nw; });
      var jv = [{c: '1105-01-01 PERSEDIAAN BAHAN BAKU', d: r.calc.total_inv, k: 0}, {c: '1105-01-03 PERSEDIAAN BAHAN BAKU INTRANSIT', d: 0, k: r.calc.total_inv}];
      M.modal('Hasil Finalize - ' + r.inc.kode, '<div class="okbox" style="margin-top:0">ROS <b>' + r.id + '</b> ditutup. Kode incoming <b>' + r.inc.kode + '</b>.</div>' +
        '<div class="ros-two"><div class="ros-step" style="margin:0"><div class="ros-step-h">Penambahan Stok</div><div class="ros-step-b">' + M.stable([{label: 'Gudang', key: 'g'}, {label: 'Qty Masuk (Kg)', cls: 'num', html: function (x) { return fmt(x.q, 2); }}], Object.keys(byG).map(function (g) { return {g: gd(g).kd + ' - ' + gd(g).nm, q: byG[g]}; })) + '</div></div>' +
        '<div class="ros-step" style="margin:0"><div class="ros-step-h">Jurnal Incoming (GL Interface)<small>contoh ilustratif</small></div><div class="ros-step-b">' + jvTable(jv) + '</div></div></div>' +
        '<div class="okbox"><b>Data Incoming</b> ' + r.inc.kode + ' kini tersedia untuk Pembayaran (<a href="purchase_order_payment.html">Receive Invoice</a>, tipe Incoming: nilai aktual diterima dikurangi potongan DP proporsional).</div><div class="form-actions"><button class="btn btn-primary" id="ok">OK</button></div>', {size: 'xl', footer: false}).querySelector('#ok').onclick = function () { M.close(); list(); };
    }
    list();
  }

  load();
  function recvToPo(r) { /* Data Incoming mengalir ke Pembayaran: qty diterima (coil QC OK) dicatat di PO Material; Receive Invoice tipe Incoming membacanya */
    var P = M.seedP; if (!P) return; var tot = {}; r.coils.forEach(function (c) { if (c.qc === 'OK') tot[c.mid] = (tot[c.mid] || 0) + c.nw; });
    (r.pos || []).forEach(function (n) { var o = P.po.filter(function (x) { return x.no === n; })[0]; if (!o) return; var items = {}; o.det.forEach(function (d) { if (tot[d.id]) { items[d.id] = tot[d.id]; d.recv = (d.recv || 0) + tot[d.id]; d.inc = 1; } }); if (Object.keys(items).length) { (o.rcv = o.rcv || []).push({kode: r.inc.kode, tgl: r.inc.tgl, sj: 'Finalize Incoming ' + r.id, items: items}); } });
    try { M.persistSave(); } catch (e) {} }
  function forPo(no) { load(); return S.ros.filter(function (r) { return (r.pos || []).indexOf(no) > -1; }).map(function (r) { var t = r.status === 0 ? ['ROS Draft', 'warn'] : ({open: ['Incoming Open', 'info'], saved: ['Incoming Saved', 'warn'], submitted: ['Menunggu Finalize', 'purple'], closed: ['Incoming Closed', 'ok']}[r.status_incoming || 'open']); return {id: r.id, text: t[0], color: t[1]}; }); }
  M.ros = {forPo: forPo, newRos: newRos, incoming: incoming, finalize: finalize, reset: function () { reset(); location.reload(); }};
})(window);
