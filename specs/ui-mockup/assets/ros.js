/* Mockup modul ROS (new_ros) -> Incoming dari ROS (incoming_from_ros, satu langkah: stok + jurnal).
   Data ILUSTRATIF (tabel tr_ros_* belum ada di DB lokal); state disimpan di localStorage agar alur lintas halaman terlihat.
   Status mengikuti kode: status 0 (draft) / 1 (closed); status_incoming null|open -> saved -> closed; status_payment proses_payment | close. */
(function (w) {
  var M = w.Mock, $ = M.$, esc = M.esc, fmt = M.fmt, KEY = 'metalsindo_ros_v1', S;
  var GUDANG = [{id: 1, kd: 'MAT', nm: 'Gudang Material'}, {id: 2, kd: 'FG', nm: 'Gudang Finish Good'}];
  var BANK = ['BCA', 'Mandiri', 'BNI', 'BRI'];
  /* diisi dari Mock.seedP: PO Material Import DAN Lokal yang Approved/Closed.
     Import: ROS lengkap (PIB, LS, Insurance, Others, packing list). Lokal: ROS hanya untuk upload packing list, supaya rute
     Incoming dari ROS sama; harga PO sudah Rupiah, Kg = sisa PO yang belum diterima. */
  var PO = [];
  function lok(r) { return (r && r.loi) === 'Lokal'; }
  function initPO() {
    var P = M.seedP; PO.length = 0; if (!P) return;
    var sup = function (id) { return P.supplier.filter(function (x) { return x.id === id; })[0] || {}; };
    P.po.forEach(function (o) {
      if ((o.loi !== 'Import' && o.loi !== 'Lokal') || o.status < 2) return;
      var L = o.loi === 'Lokal', mat = o.det.map(function (d) { return {id: d.id, idm: d.idm, w: d.w, erp: d.nm, alias: d.nm.replace(/^(ROLL|SHEET) /, '').replace(/^(\S+) \1-/, '$1-').replace(/ 1\/2H [0-9.]+$/, '').replace(/-None.*$/, ''), kg: L ? Math.max(0, d.tw - (d.recv || 0)) : d.tw, usd: d.hs}; });
      var habis = false; if (L) { var sisa = mat.filter(function (m) { return m.kg > 0; }); habis = !sisa.length; if (!habis) mat = sisa; } /* PO Lokal yang sudah diterima penuh tidak bisa dibuatkan ROS baru, tetapi datanya tetap dipakai daftar dan stok */
      PO.push({no: o.no, surat: o.no_surat, sup: o.id_suplier, nm: sup(o.id_suplier).nama || o.id_suplier, loi: o.loi, st: o.status, dp: o.top && o.top.length ? o.top.filter(function (t) { return t.group === 'DP'; }).reduce(function (a, t) { return a + t.persen; }, 0) : o.no === 'P2601062' ? 30 : 0, dpRows: (o.top || []).filter(function (t) { return t.group === 'DP'; }).length || 1, mu: String(o.matauang || 'idr').toLowerCase(), term: o.term, mat: mat, habis: habis});
    });
  }
  var FC = [['cost_bm', 'BM'], ['cost_bm_kite', 'BM Kite'], ['cost_bmt', 'BMT'], ['cost_cukai', 'Excise Duty'], ['cost_ppn', 'PPN'], ['cost_ppnbm', 'PPnBM'], ['cost_pph_import', 'PPH Import']];
  function surat(r) { return (r.pos || []).map(function (n) { return (poOf(n) || {}).surat || n; }).join(', '); }
  function sjList(r) { return (r.sj || []).filter(function (x) { return String(x).trim(); }); }
  function poOf(no) { return PO.filter(function (p) { return p.no === no; })[0]; }
  /* Tautan material ROS -> Level 4 / HS Code. BM % default dari Master HS Code (baris Umum); bila material belum punya HS Code dipakai nilai cadangan. */
  function idmOf(m) { if (m.idm) return m.idm; var x = ((poOf(m.po) || {}).mat || []).filter(function (a) { return a.id === m.mid; })[0]; return x ? x.idm : ''; }
  function hsBm(idm, dflt) { var h = M.hsInfo ? M.hsInfo(idm) : {bm: null}; return h.bm != null ? h.bm : dflt; }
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
      ls_no: '', ls: 0, ppn_ls: 0, pph_ls: 0, ins_no: '', ins: 0, others: [], mats: [].concat.apply([], pos.map(function (n) { return poOf(n).mat.map(function (m) { return {mid: m.id, idm: m.idm, po: n, erp: m.erp, alias: m.alias, kg: m.kg, usd: m.usd, bmp: hsBm(m.idm, 5), ls: 'N', fwd: 0}; }); })),
      coils: [], payments: [], inc: null, tgl_incoming: '', file_inc: ''};
    if (lok(r)) { r.kurs = 1; r.no_submission = r.no_billing = r.tgl_billing = r.pib_file = ''; r.bm_pct = 0; r.mats.forEach(function (m) { m.bmp = 0; }); }
    else { r.cost = {cost_bm: 38500000, cost_bm_kite: 0, cost_bmt: 0, cost_cukai: 0, cost_ppn: 92400000, cost_ppnbm: 0, cost_pph_import: 21000000}; r.ls = 15000000; r.ppn_ls = 1650000; r.pph_ls = 300000; r.ls_no = 'LS-' + id.slice(-4); r.ins = 4200000; r.ins_no = 'INS-' + id.slice(-4);
      r.others = [{ref: 'DO-01', ket: 'Delivery Order Fee', nilai: 2500000}]; r.mats.forEach(function (m) { m.fwd = 3000000; }); r.mats[0].ls = 'Y'; }
    Object.keys(over || {}).forEach(function (k) { r[k] = over[k]; });
    var kg = r.mats.reduce(function (s, m) { return s + m.kg; }, 0); r.gross_pib = kg + 90; r.net_pib = kg;
    return r;
  }
  function setKg(r) { r.mats.forEach(function (m) { var k = r.coils.filter(function (c) { return c.mid === m.mid; }).reduce(function (a, c) { return a + c.nw; }, 0); if (k) m.kg = k; }); var kg = r.mats.reduce(function (a, m) { return a + m.kg; }, 0); r.gross_pib = kg + 90; r.net_pib = kg; }
  function genPayments(r, st) {
    if (lok(r)) return []; /* Lokal: tidak ada biaya PIB yang dibayar lewat ROS */
    calc(r); var pid = 1, out = [], add = function (t, k, n) { if (n > 0) out.push({id: pid++, type: t, ket: k, nominal: Math.round(n), status: st || 'belum_diajukan'}); };
    add('bm', 'Pembayaran BM', r.calc.fc); add('ls', 'Pembayaran LS (Surveyor)', r.calc.lsTot); add('insurance', 'Pembayaran Insurance', +r.ins); r.others.forEach(function (o) { add('other_cost', o.ket || 'Other Cost', +o.nilai); }); return out;
  }
  /* Jurnal ROS (diagram: Db Gd In Transit; Cr Unbill, Cr DP, Cr BM, Forwarding Cost, LS, Others) */
  function jvRos(r) {
    if (lok(r)) return []; /* Lokal: tidak ada jurnal ROS (tanpa In Transit); jurnal dibuat saat Submit Incoming memakai JV002 */
    calc(r); var sum = function (k) { return r.mats.reduce(function (a, m) { return a + (m[k] || 0); }, 0); }, rp = r.calc.pib_rp, dp = Math.round(r.mats.reduce(function (a, m) { return a + m.rp * ((poOf(m.po) || {}).dp || 0) / 100; }, 0));
    var lines = [{coa: 'Gudang In Transit (Persediaan Bahan Baku Intransit)', d: r.calc.total_inv, k: 0}, {coa: (poOf(r.mats[0].po) || {}).mu === 'yen' ? 'JV006 · 2106-01-03 UNBILLED PURCHASE - TRADE JPY' : 'JV006 · 2106-01-02 UNBILLED PURCHASE - TRADE US$', d: 0, k: rp - dp}];
    if (dp) lines.push({coa: 'DP (Advance Purchase)', d: 0, k: dp});
    lines.push({coa: 'BM (Bea Masuk dibayar dimuka)', d: 0, k: sum('bm')}, {coa: 'Forwarding Cost', d: 0, k: sum('fwd')}, {coa: 'LS (Surveyor)', d: 0, k: sum('pls')}, {coa: 'Others (Insurance dan biaya lain)', d: 0, k: sum('pins') + sum('poth')});
    return lines.filter(function (l) { return l.d || l.k; });
  }
  function seed() {
    var s = {v: 9, seq: {ros: 8, inc: 2}, ros: []}, P = M.seedP || {po: []};
    var a = mkRos('ROS-2611-0001', 'P2600991', 0); a.coils = coils('SP', 1, 2, 1000, 'P2600991-1', 'PK-01').concat(coils('SP', 3, 2, 1000, 'P2600991-2', 'PK-02'));
    /* contoh Import untuk Receive Invoice Incoming: PO P2601062 (JEIL, USD, DP 30%), Incoming sudah Closed */
    var b = mkRos('ROS-2611-0002', 'P2601062', 1, {status_incoming: 'closed', status_payment: 'proses_payment', tgl_incoming: '2026-11-24', closed_date: '2026-11-18', inc: {kode: 'INC-2611-000001', tgl: '2026-11-24', nilai: 0}}); b.coils = coils('JE', 1, 3, 1000, 'P2601062-1', 'PK-01').concat(coils('JE', 4, 3, 1000, 'P2601062-2', 'PK-02')); b.coils.forEach(function (x) { x.gudang = 1; x.lot = 'LOT-2611-002'; x.qc = 'OK'; });
    var c = mkRos('ROS-2611-0003', 'P2600969', 1, {status_incoming: 'saved', status_payment: 'proses_payment', tgl_incoming: '2026-11-20', closed_date: '2026-11-12'});
    c.coils = coils('SQ', 1, 2, 1000, 'P2600969-1', 'PK-01'); c.coils.forEach(function (x, i) { x.gudang = i ? 2 : 1; });
    var d = mkRos('ROS-2611-0004', 'P2600969', 1, {status_incoming: 'saved', status_payment: 'close', tgl_incoming: '2026-11-22', closed_date: '2026-11-05'});
    d.coils = coils('TD', 1, 1, 1000, 'P2600969-1', 'PK-01'); d.coils.forEach(function (x) { x.gudang = 1; x.lot = 'LOT-2611-004'; });
    var e = mkRos('ROS-2611-0005', 'P2600969', 1, {status_incoming: 'closed', status_payment: 'close', tgl_incoming: '2026-11-10', closed_date: '2026-10-28', inc: {kode: 'INC-2611-000000', tgl: '2026-11-12', nilai: 0}});
    e.coils = coils('OK', 1, 1, 1000, 'P2600969-1', 'PK-01'); e.coils.forEach(function (x) { x.gudang = 1; x.lot = 'LOT-2611-001'; });
    /* contoh PO Lokal: f = Draft (packing list sudah diunggah), g = Closed dan menunggu Incoming */
    var f = mkRos('ROS-2611-0006', 'P2601009', 0); f.coils = coils('LK', 1, 2, 858, 'P2601009-1', 'PK-01');
    var g = mkRos('ROS-2611-0007', 'P2601004', 1, {status_incoming: 'open', closed_date: '2026-11-25'}); g.coils = coils('LT', 1, 1, 3619, 'P2601004-4', 'PK-01'); g.sj = ['SJ-3321/XI/2026'];
    /* contoh Sheet: PO Lokal, 2 palet, 2 Surat Jalan Supplier; Qty Sheet baru diinput saat Incoming */
    var h = mkRos('ROS-2611-0008', 'P2601000', 1, {status_incoming: 'open', closed_date: '2026-11-26'}); h.coils = coils('001', 1, 2, 90, 'P2601000-1', 'PK-01'); h.coils.forEach(function (x, i) { x.no = '00' + (i + 1); x.pack = 'PK-0' + (i + 1); x.len = 0; }); h.sj = ['SJ-0457/XI/2026', 'SJ-0458/XI/2026'];
    [a, b, c, d, e, f, g, h].forEach(function (r) { setKg(r); calc(r); if (r.status === 1) { r.jv = jvRos(r); r.payments = genPayments(r, r.status_payment === 'close' ? 'lunas' : 'belum_diajukan'); } s.ros.push(r); });
    c.payments.forEach(function (p, i) { if (i < 2) p.status = 'diajukan'; });
    e.inc.nilai = e.calc.total_inv; b.inc.nilai = b.calc.total_inv; s.seq.inc = 2;
    return s;
  }
  function save() { try { localStorage.setItem(KEY, JSON.stringify(S)); } catch (e) {} }
  function load() { try { S = JSON.parse(localStorage.getItem(KEY)); } catch (e) { S = null; } initPO(); if (!S || S.v !== 9) { S = seed(); save(); } }
  function reset() { try { localStorage.removeItem(KEY); } catch (e) {} initPO(); S = seed(); save(); }
  function byId(id) { return S.ros.filter(function (r) { return r.id === id; })[0]; }

  /* ---------- perhitungan nilai inventory (meniru recalculate() di add.php) ---------- */
  function calc(r) {
    var kg = r.mats.reduce(function (s, m) { return s + (+m.kg || 0); }, 0) || 1;
    var lsKgTotal = r.mats.reduce(function (s, m) { return s + (m.ls === 'Y' ? +m.kg : 0); }, 0);
    var lsTot = (+r.ls || 0) + (+r.ppn_ls || 0) - (+r.pph_ls || 0), oth = r.others.reduce(function (s, o) { return s + (+o.nilai || 0); }, 0);
    if (lok(r)) { r.kurs = 1; r.fwd_rate = 0; r.mats.forEach(function (m) { m.bmp = 0; m.ls = 'N'; }); } /* Lokal: harga PO sudah Rupiah; tanpa BM, LS, Insurance, Others, Forwarding (JV002 tidak punya akun biaya) */
    else if (!+r.status && M.fwdRate) r.fwd_rate = M.fwdRate(r.loi || 'Import'); /* Forwarding = tarif Master Forwarding Cost x Kg (New_ros.php:716) */
    if (!+r.status && !lok(r)) r.mats.forEach(function (m) { m.bmp = hsBm(idmOf(m), 0); }); /* BM % dari HS Code material (get_bm_persen); ROS draft selalu ikut master, ROS closed memakai nilai tersimpan */
    var tot = 0; r.mats.forEach(function (m) {
      if (!+r.status && r.fwd_rate != null) m.fwd = r.fwd_rate * (+m.kg || 0);
      m.usd_tot = m.kg * m.usd; m.rp = m.usd_tot * r.kurs; m.bm = m.rp * (+(m.bmp != null ? m.bmp : r.bm_pct) || 0) / 100; m.pls = lsKgTotal && m.ls === 'Y' ? lsTot * m.kg / lsKgTotal : 0;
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
    return M.pill({open: 'Open', saved: 'Saved (Draft)', closed: 'Closed'}[s], {open: 'info', saved: 'warn', closed: 'ok'}[s]);
  }
  function payLabel(r) { return r.status_payment === 'close' ? M.pill('Close', 'ok') : (r.status_payment === 'proses_payment' ? M.pill('Proses Payment', 'warn') : '-'); }
  function flowbar(step, links) {
    var st = ['ROS (Draft)', 'ROS Closed (status_incoming = open)', 'Incoming: Saved', 'Incoming: Closed (stok + jurnal)'];
    return '<div class="flowbar"><b>Alur ROS → Incoming</b><div><ul class="steps">' + st.map(function (t, i) { return '<li class="' + (i < step ? 'done' : (i === step ? 'on' : '')) + '">' + t + '</li>'; }).join('') + '</ul></div>' +
      '<div style="margin-top:6px">' + links + '</div></div>';
  }
  var LINKS = '<a href="new_ros.html">ROS (Packing List)</a> → <a href="incoming_from_ros.html">Incoming Based on ROS</a>';
  function summary(r) { // kumpulan coil per pack
    var packs = {}; r.coils.forEach(function (c) { var p = packs[c.pack] = packs[c.pack] || {code: c.pack, coils: [], nw: 0, gw: 0, mats: {}}; p.coils.push(c); p.nw += c.nw; p.gw += c.gw; p.mats[c.mid] = 1; });
    return Object.keys(packs).sort().map(function (k) { return packs[k]; });
  }
  function matName(r, mid) { var m = r.mats.filter(function (x) { return x.mid === mid; })[0]; return m ? m.erp : mid; }
  function qcStat(cs) { var ng = cs.filter(function (c) { return c.qc === 'NG'; }).length; return M.pill('OK ' + (cs.length - ng), 'ok') + (ng ? ' ' + M.pill('NG ' + ng, 'off') : ''); }
  function nPack(cs) { var x = {}; cs.forEach(function (c) { x[c.pack] = 1; }); return Object.keys(x).length; }
  /* Customer per pack (pilihan, boleh kosong = stok umum); ikut tersimpan ke stok gudang */
  function custList() { return (((M.seedS || {}).customer) || []).map(function (x) { return String(x.nama).trim(); }).sort(); }
  function packTable(r, opt) { // opt: {edit}
    var ps = summary(r), h = '<div class="tbl-wrap"><table class="tbl"><thead><tr><th>No</th><th>Pack Code</th><th>Materials</th><th class="num">Isi Pack</th><th class="num">Total N.W. (Kg)</th><th class="num">Total G.W. (Kg)</th><th>Status QC</th><th>Detail</th><th style="min-width:180px">Nomor Lot' + (opt.edit ? ' *' : '') + '</th><th style="min-width:200px">Customer</th><th class="ros-g3" style="min-width:190px">Dest. Warehouse</th></tr></thead><tbody>';
    ps.forEach(function (p, i) {
      var g = p.coils[0].gudang, sel = opt.edit ? '<select class="gsel" data-pack="' + esc(p.code) + '" style="width:100%"><option value="">-- Pilih Gudang --</option>' + GUDANG.map(function (x) { return '<option value="' + x.id + '"' + (+g === x.id ? ' selected' : '') + '>' + x.kd + ' - ' + x.nm + '</option>'; }).join('') + '</select>' : (g ? '<b>' + gd(g).kd + '</b> - ' + gd(g).nm : '<i>belum dipilih</i>');
      h += '<tr><td>' + (i + 1) + '</td><td class="nw"><b>' + esc(p.code) + '</b></td><td>' + Object.keys(p.mats).map(function (m) { return esc(matName(r, m)); }).join('<br>') + '</td><td class="num">' + p.coils.length + '</td><td class="num">' + fmt(p.nw, 2) + '</td><td class="num">' + fmt(p.gw, 2) + '</td><td class="nw">' + qcStat(p.coils) + '</td><td><button type="button" class="btn btn-sm btn-info" data-pk="' + esc(p.code) + '">Detail</button></td><td>' + (opt.edit ? '<input type="text" class="lotin" data-pack="' + esc(p.code) + '" value="' + esc(p.coils[0].lot || '') + '" maxlength="50" placeholder="Ketik Nomor Lot" style="width:100%">' : (p.coils[0].lot ? '<b>' + esc(p.coils[0].lot) + '</b>' : '<i>belum diisi</i>')) + '</td><td>' + (opt.edit ? '<select class="csel" data-pack="' + esc(p.code) + '" style="width:100%"><option value="">-- Tanpa Customer --</option>' + custList().map(function (n) { return '<option' + (n === p.coils[0].cust ? ' selected' : '') + '>' + esc(n) + '</option>'; }).join('') + '</select>' : esc(p.coils[0].cust || '-')) + '</td><td>' + sel + '</td></tr>'; });
    return h + '</tbody></table></div>';
  }
  function packDetail(r, code, edit) {
    var cs = r.coils.filter(function (c) { return c.pack === code; });
    var h = '<div class="tbl-wrap"><table class="tbl"><thead><tr><th>No</th><th>No. Isi</th><th>Material</th><th class="num">N.W. (Kg)</th><th class="num">G.W. (Kg)</th><th class="num">Length (M)</th><th>Status QC</th></tr></thead><tbody>';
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


  /* ---------- Sheet: konversi Kg packing list ke jumlah lembar ----------
     kg per lembar = tebal x lebar x panjang (mm) x density / 1.000.000. Hasil hitung dibulatkan ke bilangan terdekat.
     Qty diterima memakai angka DO supplier bila ada, bila kosong memakai hasil hitung. Satu baris packing list = satu palet. */
  function sheetSpec(r, mid) {
    var m = r.mats.filter(function (x) { return x.mid === mid; })[0]; if (!m) return null;
    var x = ((M.seedP || {}).material || []).filter(function (a) { return a.id === idmOf(m); })[0]; if (!x || x.bentuk !== 'SHEET') return null;
    var n = /-(\d+\.\d+)-(\d+(?:\.\d+)?)-(\d+(?:\.\d+)?)-/.exec(x.nm) || [], th = +x.th || +n[1] || 0, w = +x.w || +n[2] || 0, l = +x.l || +n[3] || 0, dens = +x.dens || 7.85;
    return th && w && l ? {th: th, w: w, l: l, dens: dens, kg: th * w * l * dens / 1e6} : null;
  }
  function sheetHit(r, c) { var s = sheetSpec(r, c.mid); return s ? c.nw / s.kg : null; }
  function sheetTol(h) { return Math.max(1, Math.round(h) * 0.01); } /* toleransi: 1 lembar atau 1%, mana yang lebih besar */
  function sheetLuar(r, c) { var h = sheetHit(r, c); return h != null && c.sheet > 0 && Math.abs(c.sheet - Math.round(h)) > sheetTol(h); }
  function sheetIsi(r) { if (lok(r)) return; r.coils.forEach(function (c) { var h = sheetHit(r, c); if (h != null && c.sheet == null) c.sheet = c.sheet_do || Math.round(h); }); } /* Import: Qty Sheet default dari Qty DO / hitungan; PO Lokal diinput manual */
  function adaSheet(r) { return r.coils.some(function (c) { return sheetSpec(r, c.mid); }); }
  function totSheet(list) { return list.reduce(function (a, c) { return a + (+c.sheet || 0); }, 0); }

  /* ---------- Packing List Excel (meniru New_ros::download_template dan parse_packing_list) ---------- */
  var PL_HEAD = ['COIL NO.', 'Original Name', 'N.W.\n(KGS)', 'G.W.\n(KGS)', 'LENGTH\n(M)', 'BPM', 'Qty\nRoll', 'Pack/Pallet'], PL_HEAD_IMP = PL_HEAD.concat(['Qty\nSheet']); /* Qty Sheet di template hanya untuk Import; PO Lokal diinput di Incoming */
  function xlsxOk() { if (w.XLSX) return true; M.swal({title: 'Pustaka Excel belum termuat', text: 'File assets/vendor/xlsx.full.min.js tidak ditemukan.', type: 'error'}); return false; }
  function inisial(nm) { return String(nm).split(/[^A-Za-z]+/).filter(function (x) { return x.length > 2 && !/^(ltd|corp|inc)$/i.test(x); }).map(function (x) { return x[0].toUpperCase(); }).join('').slice(0, 5) || 'SUP'; }
  function stamp() { var d = new Date(), p = function (n) { return String(n).padStart(2, '0'); }; return d.getFullYear() + p(d.getMonth() + 1) + p(d.getDate()) + '_' + p(d.getHours()) + p(d.getMinutes()) + p(d.getSeconds()); }
  function templateDialog(r) {
    if (!r.mats.length) return M.swal({title: 'Notice', text: 'Please select a PO first to load material data.', type: 'warning'});
    if (!xlsxOk()) return;
    var h = '<p class="hint">Tentukan jumlah baris coil/pallet per material yang disiapkan di template Excel.</p><div class="tbl-wrap"><table class="tbl"><thead><tr><th>Original Name</th><th class="num" width="140">Coil/Pallet Count</th></tr></thead><tbody>' +
      r.mats.map(function (m, i) { return '<tr><td>' + esc(m.erp) + '</td><td><input type="number" id="cc' + i + '" value="1" min="1" max="500" style="width:80px;text-align:center"></td></tr>'; }).join('') + '</tbody></table></div>' +
      '<div class="form-actions"><button class="btn btn-success" id="dltpl">⬇ Download</button> <button class="btn btn-default x">Cancel</button></div>';
    var b = M.modal('Coil/Pallet Count per Material', h, {size: 'xl', footer: false}); b.querySelector('.x').onclick = M.close;
    b.querySelector('#dltpl').onclick = function () {
      var aoa = [(lok(r) ? PL_HEAD : PL_HEAD_IMP).slice()];
      r.mats.forEach(function (m, i) { var n = Math.max(1, parseInt(document.getElementById('cc' + i).value, 10) || 1); for (var c = 0; c < n; c++) aoa.push(lok(r) ? ['', m.erp, '', '', '', '', '', ''] : ['', m.erp, '', '', '', '', '', '', '']); if (i < r.mats.length - 1) aoa.push([]); });
      var ws = XLSX.utils.aoa_to_sheet(aoa); ws['!cols'] = [20, 40, 40, 12, 12, 12, 10, 12, 10, 12].map(function (x) { return {wch: x}; }); ws['!rows'] = [{hpt: 30}];
      var wb = XLSX.utils.book_new(); XLSX.utils.book_append_sheet(wb, ws, 'Packing List'); XLSX.writeFile(wb, 'Template_Packing_List_' + stamp() + '.xlsx');
      M.close(); M.toast('Template diunduh: Template_Packing_List_' + stamp() + '.xlsx');
    };
  }
  function parsePL(buf, inis, existing, lokal) { /* mengembalikan baris coil; qty_roll > 1 menghasilkan mother coil + baby coil. lokal: Coil No. boleh kosong, dibuat otomatis berurutan */
    var wb = XLSX.read(buf, {type: 'array'}), sh = wb.Sheets[wb.SheetNames[0]], rows = XLSX.utils.sheet_to_json(sh, {header: 1, raw: true, defval: ''});
    var col = {coil: 0, alias: -1, nm: 1, nw: 2, gw: 3, len: 4, bpm: 5, qty: 6, pack: 7}, start = 1;
    if (!lokal) col.sheet = 8;
    var judul = {coil: 'coil no', alias: 'alias', nm: 'original name', nw: 'n.w', gw: 'g.w', len: 'length', bpm: 'bpm', qty: 'roll', pack: 'pack'};
    if (!lokal) judul.sheet = 'sheet';
    for (var i = 0; i < Math.min(rows.length, 10); i++) {
      var hd = rows[i].map(function (v) { return String(v == null ? '' : v).toLowerCase(); }), cari = function (t) { for (var j = 0; j < hd.length; j++) if (hd[j].indexOf(t) > -1) return j; return -1; };
      if (cari('coil no') < 0) continue;
      Object.keys(judul).forEach(function (q) { col[q] = cari(judul[q]); }); start = i + 1; break;
    }
    var counter = existing + 1, auto = existing, out = [], pad = function (n, l) { return String(n).padStart(l, '0'); }, num = function (v) { return parseFloat(String(v).replace(/,/g, '')) || 0; }, txt = function (v) { return String(v == null ? '' : v).trim(); };
    for (var k = start; k < rows.length; k++) {
      var x = rows[k], coil = txt(x[col.coil]), alias = txt(x[col.alias]), nm = txt(x[col.nm]);
      if (coil.toLowerCase() === 'total' || coil.toLowerCase().indexOf('error') > -1) continue;
      if (!alias && !nm) continue;
      if (!coil) { if (!lokal || !(num(x[col.nw]) > 0)) continue; coil = pad(++auto, 3); } /* Lokal tanpa Coil No.: nomor urut otomatis; baris tanpa N.W. diabaikan */
      var nw = num(x[col.nw]), gw = num(x[col.gw]), len = num(x[col.len]), bpm = num(x[col.bpm]), sh = lokal ? 0 : Math.round(num(x[col.sheet])), qr = sh > 0 ? 1 : Math.max(1, parseInt(x[col.qty], 10) || 1), pk = txt(x[col.pack]) !== '' ? parseInt(x[col.pack], 10) : null;
      var base = {alias: alias, nm: nm, len: len, bpm: bpm, pack_no: pk, sheet_do: sh > 0 ? sh : null};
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
    var po = poOf(no), perlu = (po && po.dpRows) || 1;
    return R.invoice.filter(function (v) { var l = v.lines && v.lines[0]; if (v.tipe !== 'DP' || !l || l.src !== 'mat' || l.no_po !== no) return false; /* DP harus lunas: seluruh cicilannya sudah dibayar */
      var lunas = R.reqPay.filter(function (x) { return x.tipe === 'po' && x.ref === v.id && x.pay_id && !x.rej; }).reduce(function (a, x) { return a + (x.valas != null ? x.valas : x.jumlah / (v.kurs || 1)); }, 0); return lunas >= v.value - 0.01; }).length >= perlu;
  }
  function css() { if (document.getElementById('ros-css')) return; var st = document.createElement('style'); st.id = 'ros-css'; st.textContent = "\n.ros-how{margin:10px 0;background:#f4f8fb;border-left:3px solid var(--blue);padding:8px 12px;font-size:13px;color:#456}\n.ros-how summary{cursor:pointer;font-weight:700;color:var(--blue-d)}\n.ros-how p{margin:8px 0 0}\ntable.tbl td.num,table.tbl th.num,.rn{text-align:right;white-space:nowrap}\n.nw{white-space:nowrap}\n.ros-sum{display:grid;grid-template-columns:repeat(auto-fit,minmax(190px,1fr));gap:10px;margin:0 0 14px}\n.ros-sum>div{background:#fff;border:1px solid #e3eaf0;border-top:3px solid var(--blue);border-radius:3px;padding:8px 12px}\n.ros-sum small{display:block;color:var(--mut);font-size:12px}\n.ros-sum b{font-size:17px}\n.ros-sum .g{border-top-color:var(--green)} .ros-sum .y{border-top-color:var(--yellow)} .ros-sum .p{border-top-color:#605ca8}\n.ros-step{border:1px solid #e3eaf0;border-radius:3px;margin:14px 0;background:#fff}\n.ros-step-h{display:flex;align-items:center;gap:10px;padding:9px 14px;background:#f4f8fb;border-bottom:1px solid #e3eaf0;font-weight:700;color:var(--blue-d);font-size:15px}\n.ros-step-h .n{width:24px;height:24px;border-radius:50%;background:var(--blue);color:#fff;display:inline-flex;align-items:center;justify-content:center;font-size:13px;flex:none}\n.ros-step-h small{font-weight:400;color:var(--mut);margin-left:auto}\n.ros-step-b{padding:12px 14px}\n.ros-form .fc input:not([type=checkbox]):not([type=file]):not([type=radio]),.ros-form .fc select{width:100%;max-width:300px;border:1px solid #d2d6de;padding:6px 10px;height:34px;font-family:inherit;font-size:14px;background:#fff}\n.ros-form .fc input[readonly]:not([type=x]){background:#eee}\n.ros-form .fc input.r:not([type=x]){text-align:right}\n.ros-form td input:not([type=checkbox]){width:100%;border:1px solid #d2d6de;padding:5px 8px;height:30px;font-family:inherit;font-size:14px}\n.ros-form td input.r{text-align:right}\n.ros-bar{position:sticky;bottom:0;background:#fff;border-top:1px solid #ddd;padding:10px 14px;margin:14px -14px -14px;display:flex;gap:8px;z-index:5}\n.ros-mat{min-width:0;font-size:13px}\n.ros-mat th,.ros-mat td{padding:6px 5px!important}\n.ros-mat td.nm{min-width:190px}\ntable.tbl.ros-mat thead th{white-space:normal;line-height:1.15;text-align:center;vertical-align:middle;padding:6px 4px}\n.ros-mat tfoot td{background:#f4f8fb;font-weight:700}\n.ros-g1{background:#e6f0f7!important} .ros-g2{background:#fdf3e1!important} .ros-g3{background:#e6f6ec!important} .ros-dd{position:relative;max-width:300px} .ros-dd-b{width:100%;height:34px;text-align:left;border:1px solid #d2d6de;background:#fff;padding:6px 26px 6px 10px;font:inherit;font-size:14px;cursor:pointer;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;position:relative} .ros-dd-b:after{content:'▾';position:absolute;right:9px;top:6px;color:#666} .ros-dd-b.ph{color:#777} .ros-dd-p{position:absolute;left:0;right:0;top:100%;z-index:50;background:#fff;border:1px solid #aaa;box-shadow:0 4px 10px rgba(0,0,0,.15)} .ros-dd-p input{display:block;width:calc(100% - 12px)!important;max-width:none!important;margin:6px!important;height:30px!important} .ros-dd-p ul{list-style:none;margin:0;padding:0;max-height:220px;overflow-y:auto} .ros-dd-p li{padding:6px 10px;cursor:pointer;font-size:14px} .ros-dd-p li:hover{background:#3c8dbc;color:#fff} .ros-dd-p li.on{background:#e6f0f7} .ros-dd-p li.no{color:#888;cursor:default}\n.ros-po{display:block;padding:3px 0}\n.ros-two{display:grid;grid-template-columns:1fr 1fr;gap:14px}\n.ros-two .box{margin:0}\n.ros-two .dl{grid-template-columns:150px 1fr;max-width:none}\n@media(max-width:900px){.ros-two{grid-template-columns:1fr}}\n"; document.head.appendChild(st); }
  function R(v, d) { return '<div class="rn">' + fmt(v, d == null ? 0 : d) + '</div>'; }
  function sumCards(list) { return '<div class="ros-sum">' + list.map(function (x) { return '<div class="' + (x[2] || '') + '"><small>' + x[0] + '</small><b>' + x[1] + '</b></div>'; }).join('') + '</div>'; }
  function step(n, title, hint, body) { return '<div class="ros-step"><div class="ros-step-h">' + (n ? '<span class="n">' + n + '</span>' : '') + title + (hint ? '<small>' + hint + '</small>' : '') + '</div><div class="ros-step-b">' + body + '</div></div>'; }
  function tipe(r) { return lok(r) ? M.pill('Lokal', 'gray') : M.pill('Import', 'blue'); }
  function matTable(r) {
    if (lok(r)) { /* Lokal: nilai inventory = Kg x harga PO (Rp), tanpa biaya dibebankan */
      var tk = 0, tv = 0; r.mats.forEach(function (m) { tk += m.kg; tv += m.inv; });
      return '<div class="tbl-wrap"><table class="tbl ros-mat"><thead><tr><th>No</th><th>Material (PO)</th><th class="ros-g1">Kg Unit (sisa PO)</th><th class="ros-g1">Unit Price (Rp)</th><th class="ros-g3">Total Inventory (Rp)</th><th class="ros-g3">Cost Book (Rp/Kg)</th></tr></thead><tbody>' +
        r.mats.map(function (m, i) { return '<tr><td>' + (i + 1) + '</td><td class="nm"><b>' + esc(m.erp) + '</b><br><small class="nw">' + esc((poOf(m.po) || {}).surat || '') + '</small></td><td class="num">' + fmt(m.kg) + '</td><td class="num">' + fmt(m.usd, 2) + '</td><td class="num"><b>' + fmt(m.inv) + '</b></td><td class="num">' + fmt(m.cost_book) + '</td></tr>'; }).join('') +
        '</tbody><tfoot><tr><td colspan="2">Total</td><td class="num">' + fmt(tk) + '</td><td></td><td class="num">' + fmt(tv) + '</td><td class="num">' + fmt(tk ? tv / tk : 0) + '</td></tr></tfoot></table></div>';
    }
    var T = {kg: 0, usd: 0, rp: 0, bm: 0, pls: 0, fwd: 0, pins: 0, poth: 0, inv: 0}; r.mats.forEach(function (m) { T.kg += m.kg; T.usd += m.usd_tot; T.rp += m.rp; T.bm += m.bm; T.pls += m.pls; T.fwd += +m.fwd || 0; T.pins += m.pins; T.poth += m.poth; T.inv += m.inv; });
    var h = '<div class="tbl-wrap"><table class="tbl ros-mat"><thead><tr><th rowspan="2">No</th><th rowspan="2">Material (PO)</th><th colspan="4" class="ros-g1">Nilai Barang</th><th colspan="5" class="ros-g2">Biaya Dibebankan (Rp)</th><th colspan="2" class="ros-g3">Hasil</th></tr><tr><th class="ros-g1">Kg Unit</th><th class="ros-g1">Unit Price (U$)</th><th class="ros-g1">Total (U$)</th><th class="ros-g1">Total (Rp)</th><th class="ros-g2">BM</th><th class="ros-g2">Prorate LS</th><th class="ros-g2">Forwarding</th><th class="ros-g2">Prorate Insurance</th><th class="ros-g2">Prorate Other</th><th class="ros-g3">Total Inventory (Rp)</th><th class="ros-g3">Cost Book (Rp/Kg)</th></tr></thead><tbody>';
    r.mats.forEach(function (m, i) { h += '<tr><td>' + (i + 1) + '</td><td class="nm"><b>' + esc(m.erp) + '</b><br><small class="nw">' + esc((poOf(m.po) || {}).surat || '') + '</small></td><td class="num">' + fmt(m.kg) + '</td><td class="num">' + fmt(m.usd, 2) + '</td><td class="num">' + fmt(m.usd_tot, 2) + '</td><td class="num">' + fmt(m.rp) + '</td><td class="num">' + fmt(m.bm) + '<br><small>' + (+(m.bmp != null ? m.bmp : r.bm_pct) || 0) + '%</small></td><td class="num">' + fmt(m.pls) + '</td><td class="num">' + fmt(m.fwd) + '</td><td class="num">' + fmt(m.pins) + '</td><td class="num">' + fmt(m.poth) + '</td><td class="num"><b>' + fmt(m.inv) + '</b></td><td class="num">' + fmt(m.cost_book) + '</td></tr>'; });
    return h + '</tbody><tfoot><tr><td colspan="2">Total</td><td class="num">' + fmt(T.kg) + '</td><td></td><td class="num">' + fmt(T.usd, 2) + '</td><td class="num">' + fmt(T.rp) + '</td><td class="num">' + fmt(T.bm) + '</td><td class="num">' + fmt(T.pls) + '</td><td class="num">' + fmt(T.fwd) + '</td><td class="num">' + fmt(T.pins) + '</td><td class="num">' + fmt(T.poth) + '</td><td class="num">' + fmt(T.inv) + '</td><td class="num">' + fmt(T.kg ? T.inv / T.kg : 0) + '</td></tr></tfoot></table></div>';
  }

  /* ================= 1. NEW ROS ================= */
  function newRos(page) {
    load(); var tab = 0;
    function list() {
      css(); var belum = 0, belumRp = 0; S.ros.forEach(function (r) { r.payments.forEach(function (p) { if (p.status === 'belum_diajukan') { belum++; belumRp += p.nominal; } }); });
      page.innerHTML = flowbar(0, LINKS) + sumCards([['ROS Draft', S.ros.filter(function (r) { return r.status === 0; }).length], ['Pembayaran PIB belum diajukan', belum + ' baris (Rp ' + fmt(belumRp) + ')', 'y'], ['Closed, menunggu Incoming', S.ros.filter(function (r) { return r.status === 1 && (r.status_incoming || 'open') === 'open'; }).length, 'p'], ['Selesai (Incoming Closed)', S.ros.filter(function (r) { return r.status_incoming === 'closed'; }).length, 'g']]) +
        '<div class="box primary"><div class="box-header"><h3 class="box-title">ROS List</h3><div class="pull-right" id="addw"></div></div><div class="box-body"><div id="tb"></div></div></div>' +
        '<details class="ros-how"><summary>Cara kerja modul ROS</summary><p>ROS dipakai untuk <b>PO Material Import</b> dan <b>PO Material Lokal</b> (<a href="purchase_order.html">Purchase Order</a> Approved, barang sudah datang), supaya rute penerimaan sama: ROS → <a href="incoming_from_ros.html">Incoming</a>. Untuk <b>Lokal</b> cukup pilih PO dan <b>upload Packing List</b>: tanpa PIB, LS, Insurance, dan Others; tanpa jurnal ROS dan tanpa pembayaran PIB. Nilai inventory Lokal = Kg × harga PO (Rp). Menu Incoming lama tidak lagi menerima PO Material.</p>' +
        '<p>Alur Purchasing (Import): <b>Add</b> (Supplier → PO sesuai packing list → dokumen PIB → Kurs → nilai PIB → LS → Insurance dan biaya lain → upload Packing List per coil) → <b>Save</b> (Draft) → <b>Close ROS</b>. Setelah Close, tiga proses berjalan paralel: <b>(1)</b> Packing List otomatis terkirim ke <a href="incoming_from_ros.html">Incoming</a>, <b>(2)</b> jurnal ROS diposting Accounting, <b>(3)</b> Purchasing <b>Ajukan Pembayaran PIB</b> di tab Payment Process. ROS <b>Lokal</b> setelah Close hanya mengirim Packing List ke Incoming.</p>' +
        '<p><b>Catatan as-is:</b> tidak ada callback dari Payment List yang mengubah <code>status_payment</code> menjadi <i>close</i>; tombol <b>Simulasi Lunas</b> hanya peragaan.</p></details>';
      if (M.perm.Add) { $('#addw').innerHTML = '<button class="btn btn-success btn-sm" id="add">＋ Add ROS</button>'; $('#add').onclick = function () { form(null); }; }
      var cnt = S.ros.reduce(function (n, r) { return n + r.payments.filter(function (p) { return p.status === 'belum_diajukan'; }).length; }, 0);
      M.tabs($('#tb'), [{label: 'Open', render: function (el) { tabOpen(el); }}, {label: 'Closed (' + S.ros.filter(function (r) { return r.status === 1; }).length + ')', render: tabClosedRos}, {label: 'Payment Process ' + (cnt ? '(' + cnt + ')' : ''), render: tabPay}, {label: 'Payment Completed', render: tabDone}]).go(tab);
    }
    function pibCol(r) { return R(pibRp(r)); }
    function tabOpen(el) {
      M.table(el, {rows: function () { return S.ros.filter(function (r) { return r.status === 0; }); },
        cols: [{label: 'ROS Number', html: function (r) { return '<b class="nw">' + r.id + '</b>'; }, text: function (r) { return r.id; }}, {label: 'PO Number', html: function (r) { return surat(r).split(', ').map(function (x) { return '<span class="nw">' + esc(x) + '</span>'; }).join('<br>'); }, text: function (r) { return surat(r); }}, {label: 'Supplier', key: 'nm_supplier'}, {label: 'Tipe', html: tipe, text: function (r) { return r.loi; }}, {label: 'Coil', html: function (r) { return R(r.coils.length); }, text: function (r) { return r.coils.length; }}, {label: 'PIB / PO Value (Rp)', html: pibCol, text: function (r) { return pibRp(r); }}, {label: 'Status', html: stLabel, text: function () { return 'Draft'; }},
          {label: 'Action', html: function (r) { var x = ''; if (M.perm.View) x += '<button class="btn btn-sm btn-primary" data-a="view" data-id="' + r.id + '" title="View">👁</button> '; if (M.perm.Manage) x += '<button class="btn btn-sm btn-success" data-a="edit" data-id="' + r.id + '" title="Edit">✎</button> <button class="btn btn-sm btn-warning" data-a="close" data-id="' + r.id + '" title="Close ROS">✔ Close</button> '; if (M.perm.Delete) x += '<button class="btn btn-sm btn-danger" data-a="del" data-id="' + r.id + '" title="Delete">🗑</button>'; return '<span class="nw">' + x + '</span>'; }, text: function () { return ''; }}],
        onAction: function (a, id) { var r = byId(id); if (a === 'view') detail(r); if (a === 'edit') form(r); if (a === 'close') closePreview(r); if (a === 'del') M.delFlow('ROS ' + id + ' akan dihapus.', 'ROS dihapus', function () { S.ros = S.ros.filter(function (x) { return x.id !== id; }); save(); list(); }); }});
    }
    function tabClosedRos(el) {
      M.table(el, {rows: function () { return S.ros.filter(function (r) { return r.status === 1; }); }, actions: {view: true},
        cols: [{label: 'ROS Number', html: function (r) { return '<b class="nw">' + r.id + '</b>'; }, text: function (r) { return r.id; }}, {label: 'PO Number', html: function (r) { return surat(r).split(', ').map(function (x) { return '<span class="nw">' + esc(x) + '</span>'; }).join('<br>'); }, text: function (r) { return surat(r); }}, {label: 'Supplier', key: 'nm_supplier'}, {label: 'Tipe', html: tipe, text: function (r) { return r.loi; }}, {label: 'Coil', html: function (r) { return R(r.coils.length); }, text: function (r) { return r.coils.length; }}, {label: 'PIB / PO Value (Rp)', html: pibCol, text: function (r) { return pibRp(r); }}, {label: 'Closed', html: function (r) { return '<span class="nw">' + M.dstr(r.closed_date) + '</span>'; }, text: function (r) { return r.closed_date; }}, {label: 'Status Incoming', html: incLabel, text: function (r) { return r.status_incoming; }}, {label: 'Status Payment', html: payLabel, text: function (r) { return r.status_payment; }}],
        onAction: function (a, id) { detail(byId(id)); }});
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
        b.querySelector('#fp').onsubmit = function (ev) { ev.preventDefault(); if (!M.validate(ev.target)) return; ref.p.status = 'diajukan'; ref.p.rp = pushReq(ref.r, ref.p, ev.target); save(); M.close(); M.swal({title: 'Sukses', text: 'Payment berhasil diajukan ke Request Payment (menunggu Checker).', type: 'success'}, function () { tab = 2; list(); }); };
      };
    }
    function tabDone(el) {
      M.table(el, {rows: function () { return S.ros.filter(function (r) { return r.status === 1 && r.status_payment === 'close'; }); }, actions: {view: true},
        cols: [{label: 'ROS Number', html: function (r) { return '<b class="nw">' + r.id + '</b>'; }, text: function (r) { return r.id; }}, {label: 'PO Number', text: function (r) { return surat(r); }}, {label: 'Supplier', key: 'nm_supplier'}, {label: 'PIB Value (Rp)', html: pibCol, text: function (r) { return pibRp(r); }}, {label: 'Status Incoming', html: incLabel, text: function (r) { return r.status_incoming; }}],
        onAction: function (a, id) { detail(byId(id)); }});
    }
    function closePreview(r) {
      css(); calc(r); if (!r.coils.length) return M.swal({title: 'Packing list belum diunggah', text: 'Upload packing list (coil) sebelum Close ROS.', type: 'error'});
      if (lok(r) && !sjList(r).length) return M.swal({title: 'Surat Jalan Supplier belum diisi', text: 'PO Lokal: edit ROS dan isi minimal satu Surat Jalan Supplier sebelum Close ROS.', type: 'error'});
      var jv = jvRos(r), L = lok(r), kgc = r.coils.reduce(function (a, c) { return a + c.nw; }, 0);
      var h = (L ? sumCards([['PO Value (Rp)', fmt(r.calc.pib_rp)], ['Total Inventory Value (Rp)', fmt(r.calc.total_inv), 'g'], ['Jumlah Coil / Net Kg', r.coils.length + ' / ' + fmt(kgc), 'p']])
          : sumCards([['PIB Value (Rp)', fmt(r.calc.pib_rp)], ['F&C Estimation (Rp)', fmt(r.calc.fc)], ['Total Inventory Value (Rp)', fmt(r.calc.total_inv), 'g'], ['Jumlah Coil / Net Kg', r.coils.length + ' / ' + fmt(kgc), 'p']])) +
        step('', 'Nilai Inventory per Material', '', matTable(r)) + (L ? '' : step('', 'Jurnal ROS', 'diposting Accounting', jvTable(jv))) +
        (L ? step('', 'Setelah Close (PO Lokal)', '', '<div class="note" style="margin:0">Hanya <b>Packing List → Incoming (Gudang)</b>. Tidak ada jurnal ROS (barang lokal tidak melewati In Transit) dan tidak ada pembayaran PIB. Jurnal dibuat saat <b>Submit Incoming</b> memakai template <b>JV002</b> (D Inventory Raw Material / K Unbilled Purchase IDR), sama dengan jurnal Incoming PO Lokal yang sekarang.</div>')
          : step('', 'Setelah Close, tiga proses berjalan paralel', '', sumCards([['1. Sistem', 'Packing List → Incoming (Gudang)'], ['2. Accounting', 'Posting Jurnal ROS'], ['3. Purchasing', 'Ajukan Pembayaran PIB']]) + '<div class="note" style="margin:0">Status ROS = Closed, <code>status_incoming</code> = <b>open</b>, <code>status_payment</code> = <b>proses_payment</b>. Baris pembayaran BM, LS, Insurance, dan Other Cost terbentuk di tab <b>Payment Process</b>.</div>')) +
        '<div class="form-actions"><button class="btn btn-success" id="doclose">✔ Close ROS</button> <button class="btn btn-default x">Batal</button></div>';
      var b = M.modal('Close ROS ' + r.id + (L ? ' (Lokal)' : ''), h, {size: 'xl', footer: false}); b.querySelector('.x').onclick = M.close;
      b.querySelector('#doclose').onclick = function () { flow({text: 'ROS ' + r.id + ' akan di-Close dan tersedia di Incoming.', okText: 'Ya, Close!', done: L ? 'ROS closed. Packing list terkirim ke Incoming.' : 'ROS closed. Jurnal ROS diposting, packing list terkirim ke Incoming, pembayaran PIB siap diajukan.', save: function () {
        r.status = 1; r.status_incoming = 'open'; r.status_payment = L ? null : 'proses_payment'; r.closed_date = today(); r.jv = jv; r.payments = genPayments(r); }, after: function () { tab = 0; list(); }}); };
    }
    function detail(r) {
      css(); calc(r); var kgc = r.coils.reduce(function (a, c) { return a + c.nw; }, 0), L = lok(r);
      var h = flowbar(r.status === 0 ? 0 : ({open: 1, saved: 2, closed: 4}[r.status_incoming || 'open']), LINKS) +
        (L ? sumCards([['PO Value (Rp)', fmt(r.calc.pib_rp)], ['Total Inventory Value (Rp)', fmt(r.calc.total_inv), 'g'], ['Coil / Net Kg', r.coils.length + ' / ' + fmt(kgc), 'p']])
          : sumCards([['PIB Value (Rp)', fmt(r.calc.pib_rp)], ['F&C Estimation (Rp)', fmt(r.calc.fc)], ['Total Inventory Value (Rp)', fmt(r.calc.total_inv), 'g'], ['Coil / Net Kg', r.coils.length + ' / ' + fmt(kgc), 'p']])) +
        '<div class="box primary"><div class="box-header"><h3 class="box-title">View ROS - ' + r.id + '</h3></div><div class="box-body">' +
        '<div class="ros-two"><div class="ros-step" style="margin:0"><div class="ros-step-h">Informasi ROS</div><div class="ros-step-b"><dl class="dl"><dt>Supplier</dt><dd>' + esc(r.nm_supplier) + ' (' + r.loi + ')</dd><dt>No. PO</dt><dd>' + surat(r).split(', ').map(esc).join('<br>') + '</dd>' + (L ? '<dt>Surat Jalan Supplier</dt><dd>' + (sjList(r).map(esc).join('<br>') || '-') + '</dd>' : '') + '<dt>Status ROS</dt><dd>' + stLabel(r) + '</dd><dt>Status Incoming</dt><dd>' + (r.status === 1 ? incLabel(r) : '-') + '</dd><dt>Status Payment</dt><dd>' + payLabel(r) + '</dd></dl></div></div>' +
        (L ? '<div class="ros-step" style="margin:0"><div class="ros-step-h">PO Lokal</div><div class="ros-step-b"><div class="note" style="margin:0">ROS Lokal hanya untuk <b>Packing List</b>: tanpa PIB, LS, Insurance, Others, jurnal ROS, dan pembayaran PIB. Nilai inventory = Kg × harga PO (Rp); jurnal saat Submit Incoming memakai <b>JV002</b>.</div></div></div></div>' + step('', 'PO Data & Inventory Value Calculation', '', matTable(r)) : '') +
        (L ? '' : '<div class="ros-step" style="margin:0"><div class="ros-step-h">Dokumen PIB</div><div class="ros-step-b"><dl class="dl"><dt>No. Submission</dt><dd>' + esc(r.no_submission) + '</dd><dt>No. Billing</dt><dd>' + esc(r.no_billing) + ' (' + M.dstr(r.tgl_billing) + ')</dd><dt>Doc PIB</dt><dd><a href="#" onclick="return false">' + esc(r.pib_file) + '</a></dd><dt>PIB Exchange Rate</dt><dd>' + fmt(r.kurs) + '</dd><dt>Net / Gross Kg PIB</dt><dd>' + fmt(r.net_pib) + ' / ' + fmt(r.gross_pib) + '</dd></dl></div></div></div>' +
        step('', 'Biaya (F&C, LS, Insurance, Other)', '', '<div class="tbl-wrap"><table class="tbl" style="max-width:620px"><thead><tr><th>Cost Item</th><th class="num">Cost (Rp)</th></tr></thead><tbody>' + FC.map(function (f) { return [f[1], r.cost[f[0]]]; }).concat([['LS Cost (Cost + PPN - PPH)', r.calc.lsTot], ['Insurance', +r.ins], ['Other Costs', r.calc.oth]]).map(function (x) { return '<tr><td>' + x[0] + '</td><td class="num">' + fmt(x[1]) + '</td></tr>'; }).join('') + '</tbody></table></div>') +
        step('', 'PO Data & Inventory Value Calculation', '', matTable(r)) + (r.status === 1 ? step('', 'Jurnal ROS', '', jvTable(r.jv || jvRos(r))) : '')) +
        step('', 'Coil Detail (' + r.coils.length + ' coil)', '', M.stable([{label: 'Coil No.', key: 'no'}, {label: 'Material', html: function (c) { return esc(matName(r, c.mid)); }}, {label: 'Pack', key: 'pack'}, {label: 'N.W. (Kg)', cls: 'num', html: function (c) { return fmt(c.nw, 2); }}, {label: 'G.W. (Kg)', cls: 'num', html: function (c) { return fmt(c.gw, 2); }}, {label: 'Length (M)', cls: 'num', html: function (c) { return fmt(c.len); }}, {label: 'Dest. Warehouse', html: function (c) { return c.gudang ? gd(c.gudang).kd : '-'; }}], r.coils)) +
        '<div class="ros-bar"><button class="btn btn-default" id="bk">← Back</button> ' + (r.status === 0 ? '<button class="btn btn-warning" id="ed">✎ Edit</button> <button class="btn btn-success" id="cl">✔ Close ROS</button> ' : '') + '<button class="btn btn-info" id="qr">Print QR Label</button></div></div></div>';
      page.innerHTML = h; $('#bk').onclick = list; if ($('#ed')) { $('#ed').onclick = function () { form(r); }; $('#cl').onclick = function () { closePreview(r); }; } $('#qr').onclick = function () { qrModal(r); };
    }
    function form(src) { /* halaman penuh Add/Edit: 5 langkah */
      var r = src ? JSON.parse(JSON.stringify(src)) : mkRos('', 'P2600991', 0), isNew = !src; if (isNew) { r.id = ''; r.cost = {cost_bm: 0, cost_bm_kite: 0, cost_bmt: 0, cost_cukai: 0, cost_ppn: 0, cost_ppnbm: 0, cost_pph_import: 0}; r.ls = r.ppn_ls = r.pph_ls = r.ins = 0; r.others = []; r.mats = []; r.no_po = ''; r.pos = []; r.id_supplier = ''; r.coils = []; r.kurs = 17950; r.gross_pib = r.net_pib = 0; r.ls_no = r.ins_no = ''; }
      var sups = []; PO.forEach(function (p) { if (p.st === 2 && !sups.some(function (s) { return s.id === p.sup; })) sups.push({id: p.sup, nm: p.nm + ' (' + p.loi + ')'}); });
      var h = '<div class="box primary"><div class="box-header"><h3 class="box-title">' + (isNew ? 'New' : 'Edit') + ' ROS — <span id="ttl">' + (lok(r) ? 'PO Material Lokal (Packing List)' : 'Import Material Cost Calculation') + '</span></h3></div><div class="box-body"><form id="fr" class="ros-form">' +
        '<div class="ros-sum" id="fsum"></div>' +
        step('', 'Supplier dan PO', 'sesuai packing list yang diterima', '<div class="grid2">' + M.fg('No. ROS', '<input readonly value="' + esc(r.id || '(otomatis saat simpan)') + '">') + M.fg('Supplier <span class="text-danger">*</span>', '<select id="sup" required>' + M.opts(sups, r.id_supplier, 'id', 'nm') + '</select>') + '</div>' + M.fg('No. PO <span class="text-danger">*</span>', '<select id="po" required></select>', 'PO Material Import atau Lokal Approved milik supplier yang barangnya sudah datang (Control PO). PO <b>Lokal</b>: cukup upload Packing List (langkah PIB, LS, Insurance, Others tidak tampil). PO yang sudah <b>Closed PO</b> (menu Purchase Order) tidak ditampilkan. Satu ROS untuk satu PO; satu PO boleh punya beberapa ROS (pengiriman bertahap). PO ber-DP wajib sudah dibayar.') + '<div id="dpw"></div>') +
        '<div id="impw">' + step(1, 'PIB Data', 'dokumen PIB, kurs, nilai PIB', '<div class="grid2">' + M.fg('No. Submission', '<input id="subm" value="' + esc(r.no_submission) + '">') + M.fg('No. Billing', '<input value="' + esc(r.no_billing) + '">') + M.fg('Tgl. Billing', '<input type="date" value="' + r.tgl_billing + '">') + M.fg('Doc PIB', '<input type="file">', 'Tersimpan: ' + esc(r.pib_file)) +
        M.fg('PIB Exchange Rate <span class="text-danger">*</span>', '<input id="kurs" required value="' + fmt(r.kurs) + '" class="r">') + M.fg('PO Value (U$) <small>CIF / C&F</small>', '<input id="pousd" readonly class="r">') + M.fg('PO PIB Value (Rp)', '<input id="pibrp" readonly class="r">') + M.fg('Total Gross KG PIB', '<input id="gw" value="' + fmt(r.gross_pib) + '" class="r">') + M.fg('Total Net KG PIB <span class="text-danger">*</span>', '<input id="nw" required value="' + fmt(r.net_pib) + '" class="r">') + '</div>' +
        '<div id="bmw"></div><h4 style="margin:12px 0 6px">F&C Estimation</h4><div class="tbl-wrap"><table class="tbl" style="max-width:640px"><thead><tr><th width="50">No</th><th>Cost Item</th><th width="230" class="num">Cost (Rp)</th></tr></thead><tbody>' + FC.map(function (f, i) { return '<tr><td>' + (i + 1) + '</td><td>' + f[1] + '</td><td><input class="fcc r" data-k="' + f[0] + '" value="' + fmt(r.cost[f[0]]) + '"></td></tr>'; }).join('') + '</tbody><tfoot><tr><td></td><td><b>Total F&C</b></td><td class="num" id="fctot"></td></tr></tfoot></table></div>') +
        step(2, 'LS Cost (Surveyor)', 'dan material yang dibebankan LS', '<div class="grid2">' + M.fg('No. Invoice LS', '<input value="' + esc(r.ls_no) + '">') + M.fg('LS Cost', '<input class="lsf r" data-k="ls" value="' + fmt(r.ls) + '">') + M.fg('PPN LS', '<input class="lsf r" data-k="ppn_ls" value="' + fmt(r.ppn_ls) + '">') + M.fg('PPH LS', '<input class="lsf r" data-k="pph_ls" value="' + fmt(r.pph_ls) + '">') + M.fg('Total Biaya LS', '<input id="lstot" readonly class="r">', 'LS Cost + PPN - PPH') + '</div><div id="lsw"></div>') +
        step(3, 'Insurance', 'jika ada', '<div class="grid2">' + M.fg('No. Insurance', '<input value="' + esc(r.ins_no) + '">') + M.fg('Insurance Value', '<input class="lsf r" data-k="ins" value="' + fmt(r.ins) + '">') + '</div>') +
        step(4, 'Other Costs', 'jika ada; diprorata ke material', '<div id="otw"></div>') + '</div>' +
        step('', 'Hasil Perhitungan Nilai Inventory', 'PO Data & Inventory Value Calculation', '<div style="margin-bottom:8px"><button type="button" class="btn btn-info btn-sm" id="rc">Recalculate</button> <button type="button" class="btn btn-default btn-sm" id="tpl">⬇ Download Excel Template</button></div><div id="pow"></div>') +
        '<div id="plstep">' + step(5, 'Upload Packing List (Coil Data)', 'per coil via Excel', '<div id="plw"></div>') + '</div>' +
        '<div class="ros-bar"><button class="btn btn-default" type="button" id="bk">← Back</button> <button class="btn btn-success" type="submit">💾 Save</button></div></form></div></div>';
      css(); page.innerHTML = h; var f = $('#fr');
      function num(v) { return parseFloat(String(v).replace(/,/g, '')) || 0; }
      function srch(sel, ph) {
        var w = sel._w, btn, pan, inp, ul;
        if (!w) {
          w = sel._w = document.createElement('div'); w.className = 'ros-dd'; sel.parentNode.insertBefore(w, sel); w.appendChild(sel);
          sel.style.cssText = 'position:absolute;left:0;top:0;width:100%;height:100%;opacity:0;pointer-events:none'; sel.tabIndex = -1;
          btn = w._b = document.createElement('button'); btn.type = 'button'; btn.className = 'ros-dd-b'; w.appendChild(btn);
          pan = w._p = document.createElement('div'); pan.className = 'ros-dd-p'; pan.style.display = 'none';
          inp = w._i = document.createElement('input'); inp.type = 'text'; inp.autocomplete = 'off'; inp.placeholder = ph; ul = w._u = document.createElement('ul');
          pan.appendChild(inp); pan.appendChild(ul); w.appendChild(pan);
          var fill = function () { var q = inp.value.toLowerCase().trim(); ul.innerHTML = ''; var n = 0;
            [].forEach.call(sel.options, function (o) { if (!o.value || (q && o.text.toLowerCase().indexOf(q) < 0)) return; n++; var li = document.createElement('li'); li.textContent = o.text; li.dataset.v = o.value; if (o.value === sel.value) li.className = 'on'; ul.appendChild(li); });
            if (!n) { var e = document.createElement('li'); e.className = 'no'; e.textContent = 'Tidak ditemukan'; ul.appendChild(e); } };
          var close = function () { pan.style.display = 'none'; document.removeEventListener('mousedown', out); };
          var out = function (e) { if (!w.contains(e.target)) close(); };
          var pick = function (v) { sel.value = v; close(); sel._sync(); sel.dispatchEvent(new Event('change')); };
          btn.onclick = function () { if (pan.style.display !== 'none') return close(); inp.value = ''; fill(); pan.style.display = 'block'; inp.focus(); document.addEventListener('mousedown', out); var on = ul.querySelector('.on'); if (on) on.scrollIntoView({block: 'nearest'}); };
          inp.oninput = fill;
          inp.onkeydown = function (e) { if (e.key === 'Escape') { close(); btn.focus(); } else if (e.key === 'Enter') { e.preventDefault(); var f = ul.querySelector('li[data-v]'); if (f) pick(f.dataset.v); } };
          ul.onclick = function (e) { var li = e.target.closest('li[data-v]'); if (li) pick(li.dataset.v); };
          sel._sync = function () { var o = sel.options[sel.selectedIndex]; btn.textContent = o && o.value ? o.text : (o ? o.text : ph); btn.className = 'ros-dd-b' + (o && o.value ? '' : ' ph'); };
        }
        sel._sync();
      }
      function drawPO() { var sp = $('#sup').value; $('#po').innerHTML = M.opts(PO.filter(function (p) { return p.sup === sp && ((p.st === 2 && !p.habis) || r.pos.indexOf(p.no) > -1); }), r.pos[0] || '', 'no', 'surat', '-- Pilih PO --'); srch($('#po'), 'Cari nomor PO...'); }
      function mode() { /* Import: semua langkah; Lokal: hanya Supplier/PO, Hasil, dan Upload Packing List */
        var L = lok(r); $('#impw').style.display = L ? 'none' : ''; $('#kurs').required = !L; $('#nw').required = !L;
        $('#ttl').textContent = L ? 'PO Material Lokal (Packing List)' : 'Import Material Cost Calculation'; var n = $('#plstep .n'); if (n) n.textContent = L ? '1' : '5';
      }
      function drawBM() {
        $('#bmw').innerHTML = r.mats.length && !lok(r) ? '<h4 style="margin:12px 0 6px">Bea Masuk (BM) per Material</h4><div class="tbl-wrap"><table class="tbl" style="max-width:640px"><thead><tr><th width="50">No</th><th>Material (PO)</th><th>HS Code (Level 4)</th><th class="num">Net Weight (Kg)</th><th width="130" class="num">BM %</th></tr></thead><tbody>' + r.mats.map(function (m, i) { var h = M.hsInfo ? M.hsInfo(idmOf(m)) : {}; return '<tr><td>' + (i + 1) + '</td><td><b>' + esc(m.erp) + '</b><br><small>' + esc((poOf(m.po) || {}).surat || '') + '</small></td><td>' + (h.hs ? esc(h.hs) + '<br><small>' + esc(h.src) + '</small>' : '<span style="color:#c0392b">Belum ada HS Code</span><br><small>pilih di Level 4</small>') + '</td><td class="num">' + fmt(m.kg) + '</td><td class="num"><b>' + fmt(m.bmp != null ? m.bmp : 0) + '%</b></td></tr>'; }).join('') + '</tbody></table></div><div class="note" style="margin:6px 0 0;max-width:640px">BM % diambil otomatis dari HS Code yang dipilih di <a href="inventory_4.html" target="_blank">Level 4 - Material</a> (BM With SKA pertama di <a href="master_hscode.html" target="_blank">Master HS Code</a>) dan tidak bisa diubah di ROS, sama seperti aplikasi. Forwarding Cost = <b>Rp ' + fmt(M.fwdRate ? M.fwdRate(r.loi || 'Import') : 0, 2) + '/Kg</b> × Kg (<a href="master_forwarding_cost.html" target="_blank">Master Forwarding Cost</a>, ' + esc(r.loi || 'Import') + ').</div>' : '';
      }
      function loadMats() {
        var no = $('#po').value, p = no ? poOf(no) : null, blocked = !!(p && p.dp && !dpPaid(no)), want = p && !blocked ? [no] : [];
        if (p) r.loi = p.loi; mode();
        if (want.join() !== r.pos.join()) { r.pos = want; r.no_po = want.join(','); r.coils = []; r.mats = want.length ? p.mat.map(function (m) { return {mid: m.id, idm: m.idm, po: no, erp: m.erp, alias: m.alias, kg: m.kg, usd: m.usd, bmp: lok(r) ? 0 : hsBm(m.idm, 0), ls: 'N', fwd: 0}; }) : []; }
        $('#dpw').innerHTML = blocked ? '<div class="warnbox" style="margin:6px 0 0"><b>PO ' + esc(p.surat) + ' memiliki term DP ' + p.dp + '% yang belum lunas.</b> Silakan proses pembayaran DP terlebih dahulu: buat invoice di <a href="purchase_order_payment.html">Receive Invoice (DP)</a>, setujui di <a href="request_payment_list_approve_checker.html">Request Payment</a>, lalu bayar di <a href="pembayaran_material_payment_list.html">Payment List</a>. Material PO belum dimuat.</div>'
          : (p ? '<div class="note" style="margin:6px 0 0"><b>' + esc(p.surat) + '</b>: ' + (lok(r) ? '<b>PO Lokal</b>: cukup upload Packing List. Kg per material = sisa PO yang belum diterima; nilai = Kg × harga PO (Rp). Tanpa jurnal ROS; jurnal dibuat saat Submit Incoming (JV002).' : (p.dp ? 'DP ' + p.dp + '% sudah lunas (dikredit sebagai DP pada jurnal ROS, sisanya Unbill).' : 'tanpa termin DP (seluruhnya Unbill pada jurnal ROS).')) + '</div>' : ''); drawBM(); draw(); }
      function draw() {
        r.kurs = lok(r) ? 1 : (num($('#kurs').value) || 1); f.querySelectorAll('.fcc').forEach(function (i) { r.cost[i.dataset.k] = num(i.value); }); f.querySelectorAll('.lsf').forEach(function (i) { r[i.dataset.k] = num(i.value); });
        calc(r); $('#fctot').textContent = fmt(r.calc.fc); $('#lstot').value = fmt(r.calc.lsTot); $('#pousd').value = fmt(r.mats.reduce(function (s, m) { return s + m.kg * m.usd; }, 0), 2); $('#pibrp').value = fmt(r.calc.pib_rp); $('#fsum').innerHTML = (lok(r) ? [['PO Value (Rp)', fmt(r.calc.pib_rp), ''], ['Total Inventory Value (Rp)', fmt(r.calc.total_inv), 'g'], ['Net Kg Material', fmt(r.calc.kg), 'p']] : [['PIB Value (Rp)', fmt(r.calc.pib_rp), ''], ['F&C Estimation (Rp)', fmt(r.calc.fc), ''], ['Total Biaya LS (Rp)', fmt(r.calc.lsTot), 'y'], ['Total Inventory Value (Rp)', fmt(r.calc.total_inv), 'g'], ['Net Kg Material', fmt(r.calc.kg), 'p']]).map(function (x) { return '<div class="' + x[2] + '"><small>' + x[0] + '</small><b>' + x[1] + '</b></div>'; }).join('');
        $('#lsw').innerHTML = r.mats.length ? '<h4 style="margin:12px 0 6px">LS Prorate Calculation</h4>' + M.stable([{label: 'Material (PO)', html: function (m) { return '<b>' + esc(m.erp) + '</b><br><small>' + esc((poOf(m.po) || {}).surat || '') + '</small>'; }}, {label: 'Net Weight (Kg)', cls: 'num', html: function (m) { return fmt(m.kg); }}, {label: 'LS (Yes/No)', html: function (m) { return '<select class="lsy" data-m="' + m.mid + '"><option' + (m.ls === 'Y' ? ' selected' : '') + ' value="Y">Yes</option><option' + (m.ls === 'N' ? ' selected' : '') + ' value="N">No</option></select>'; }}, {label: 'Prorate LS (Rp)', cls: 'num', html: function (m) { return fmt(m.pls); }}], r.mats) : '';
        $('#pow').innerHTML = r.mats.length ? matTable(r) : '<div class="note" style="margin:0">Pilih supplier dan PO untuk memuat material.</div>';
        $('#lsw').querySelectorAll('.lsy').forEach(function (s) { s.onchange = function () { r.mats.forEach(function (m) { if (m.mid === s.dataset.m) m.ls = s.value; }); draw(); }; });
      }
      function drawOth() { $('#otw').innerHTML = '<div class="tbl-wrap"><table class="tbl"><thead><tr><th>No</th><th>No. Ref</th><th>Description</th><th>Amount (Rp)</th><th>Act</th></tr></thead><tbody>' + r.others.map(function (o, i) { return '<tr><td>' + (i + 1) + '</td><td><input data-o="' + i + '" data-k="ref" value="' + esc(o.ref) + '"></td><td><input data-o="' + i + '" data-k="ket" value="' + esc(o.ket) + '"></td><td><input data-o="' + i + '" data-k="nilai" class="r" value="' + fmt(o.nilai) + '"></td><td><button type="button" class="btn btn-sm btn-danger" data-do="' + i + '">✕</button></td></tr>'; }).join('') + '</tbody><tfoot><tr><td colspan="4"></td><td><button type="button" class="btn btn-sm btn-success" id="ao">＋</button></td></tr></tfoot></table></div>';
        $('#otw').onclick = function (e) { if (e.target.id === 'ao') { r.others.push({ref: '', ket: '', nilai: 0}); drawOth(); draw(); } var d = e.target.closest('[data-do]'); if (d) { r.others.splice(+d.dataset.do, 1); drawOth(); draw(); } };
        $('#otw').oninput = function (e) { var i = e.target.dataset.o; if (i != null) { r.others[i][e.target.dataset.k] = e.target.dataset.k === 'nilai' ? num(e.target.value) : e.target.value; draw(); } }; }
      /* Surat Jalan Supplier (PO Lokal): teks bebas, boleh lebih dari satu; muncul setelah packing list diunggah */
      function drawSJ() {
        var w = $('#sjw'); if (!w) return; if (!r.sj || !r.sj.length) r.sj = [''];
        w.innerHTML = '<h4 style="margin:6px 0">Surat Jalan Supplier <span class="text-danger">*</span></h4>' + r.sj.map(function (v, i) { return '<div class="fc" style="margin-bottom:6px"><input type="text" class="sji" data-i="' + i + '" value="' + esc(v) + '" placeholder="No. Surat Jalan Supplier" style="max-width:320px"> <button type="button" class="btn btn-sm btn-danger sjd" data-i="' + i + '" title="Hapus"' + (r.sj.length < 2 ? ' disabled' : '') + '>✖</button></div>'; }).join('') +
          '<button type="button" class="btn btn-sm btn-default" id="sja">+ Tambah Surat Jalan</button><div class="hint"><b>Wajib diisi minimal satu.</b> Ketik nomor surat jalan dari supplier (teks bebas). Satu pengiriman bisa memiliki lebih dari satu surat jalan.</div>';
        w.querySelectorAll('.sji').forEach(function (x) { x.oninput = function () { r.sj[+x.dataset.i] = x.value; }; });
        w.querySelectorAll('.sjd').forEach(function (x) { x.onclick = function () { r.sj.splice(+x.dataset.i, 1); drawSJ(); }; });
        $('#sja').onclick = function () { r.sj.push(''); drawSJ(); };
      }
      function drawPL() {
        var n = r.coils.length; $('#plw').innerHTML = '<div class="grid2"><div class="fg"><label>Packing List (.xlsx)</label><div class="fc"><input type="file" id="plf" accept=".xlsx,.xls"> <button type="button" class="btn btn-sm btn-primary" id="up">⬆ Upload</button> <button type="button" class="btn btn-sm btn-default" id="tpl2">⬇ Download Template</button><div class="hint">Pilih PO dahulu. Unduh template, isi per coil (COIL NO., N.W., G.W., LENGTH, BPM, Qty Roll, Pack/Pallet' + (lok(r) ? '' : ', Qty Sheet') + '), lalu upload. <b>Material Sheet:</b> 1 baris = 1 palet, kosongkan Qty Roll. ' + (lok(r) ? '<b>PO Lokal: Qty Sheet tidak ada di template</b>, baru diinput saat Incoming.' : 'Isi Qty Sheet sesuai DO supplier (boleh kosong, akan dihitung dari berat saat Incoming).') + ' Hasil dibaca dan ditampilkan untuk review sebelum disimpan. Qty Roll &gt; 1 dipecah menjadi baby coil.' + (lok(r) ? ' <b>PO Lokal: COIL NO. boleh dikosongkan</b>, nomor dibuat otomatis berurutan; isi minimal N.W. per roll.' : '') + '</div></div></div></div>' +
          (n ? '<h4 style="margin:6px 0">Coil Detail per Material — ' + n + ' coil</h4>' + M.stable([{label: 'Original Name', html: function (c) { return esc(matName(r, c.mid)); }}, {label: 'Coil No.', key: 'no'}, {label: 'Internal Code', html: function (c) { return esc(c.kode || ('IC-' + c.no)); }}, {label: 'N.W. (Kg)', cls: 'num', html: function (c) { return fmt(c.nw, 2); }}, {label: 'G.W. (Kg)', cls: 'num', html: function (c) { return fmt(c.gw, 2); }}, {label: 'Length (M)', cls: 'num', html: function (c) { return fmt(c.len); }}, {label: 'BPM', key: 'bpm'}, {label: 'Pack', key: 'pack'}, {label: 'Baby', html: function (c) { return c.baby ? 'Y (' + esc(c.parent) + ')' : 'N'; }}], r.coils) : '<div class="note" style="margin:8px 0 0">Belum ada coil. Unduh template, isi, lalu upload packing list (Excel).</div>') + (lok(r) && n ? '<div id="sjw" style="margin-top:14px"></div>' : '');
        $('#tpl2').onclick = function () { templateDialog(r); }; drawSJ();
        $('#up').onclick = function () {
          var fi = $('#plf'); if (!fi.files || !fi.files.length) return M.swal({title: 'Notice', text: 'Please select an Excel packing list file.', type: 'warning'});
          if (!r.mats.length) return M.swal({title: 'Notice', text: 'Please select a PO first before uploading the packing list.', type: 'warning'});
          if (!xlsxOk()) return;
          var rd = new FileReader(); rd.onerror = function () { M.swal({title: 'Error', text: 'Failed to upload file.', type: 'error'}); };
          rd.onload = function () {
            var coils; try { coils = parsePL(new Uint8Array(rd.result), inisial(r.nm_supplier || (poOf(r.pos[0]) || {}).nm), r.coils.length, lok(r)); } catch (e) { return M.swal({title: 'Failed', text: 'Failed to read Excel file: ' + e.message, type: 'error'}); }
            if (!coils.length) return M.swal({title: 'Info', text: lok(r) ? 'No packing list rows could be read. Fill in at least the N.W. (Kg) for each roll.' : 'No coil data could be read from the file. Make sure every row has a COIL NO.', type: 'info'});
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
          M.stable([{label: 'Coil No.', key: 'no'}, {label: 'Original Name', html: function (c) { return esc(c.nm || c.alias || '-'); }}, {label: 'Match Material', html: function (c) { return c._m ? esc(c._m.erp) : '<span style="color:#dd4b39">-</span>'; }}, {label: 'Internal Code', html: function (c) { return '<small>' + esc(c.kode) + '</small>'; }}, {label: 'N.W.', cls: 'num', html: function (c) { return fmt(c.nw, 2); }}, {label: 'G.W.', cls: 'num', html: function (c) { return fmt(c.gw, 2); }}, {label: 'Length', cls: 'num', html: function (c) { return fmt(c.len, 2); }}, {label: 'Pack', html: function (c) { return c.pack_no ? M.pill(c.pack_no, 'info') : '-'; }}, {label: 'Baby', html: function (c) { return c.baby ? M.pill('baby', 'warn') : '-'; }}, {label: 'Status', html: function (c) { return c._m ? M.pill('Matched', 'ok') : M.pill('Not Match', 'off'); }}].concat(lok(r) ? [] : [{label: 'Qty Sheet (DO)', cls: 'num', html: function (c) { return c.sheet_do ? fmt(c.sheet_do) : '-'; }}]), shown) +
          '<div class="form-actions"><button class="btn btn-success" id="cf"' + (ok ? '' : ' disabled') + '>✔ Confirm &amp; Save</button> <button class="btn btn-default x">Cancel</button></div>';
        var b = M.modal('Review Packing List Data', h, {size: 'xl', footer: false}); b.querySelector('.x').onclick = M.close;
        b.querySelector('#cf').onclick = function () {
          var aff = {}; coils.forEach(function (c) { if (c._m) aff[c._m.mid] = 1; }); r.coils = r.coils.filter(function (c) { return !aff[c.mid]; });
          var added = 0; coils.forEach(function (c) { if (!c._m || (!c.baby && c.qty_roll > 1)) return; added++; r.coils.push({no: c.no, mid: c._m.mid, nw: c.nw, gw: c.gw, len: c.len, bpm: c.bpm, pack: 'PK-' + String(c.pack_no || 0).padStart(2, '0'), baby: c.baby, parent: c.parent, qty_roll: c.qty_roll, kode: c.kode, sheet_do: c.sheet_do, gudang: 0, qc: 'OK'}); });
          M.close(); M.toast('Successfully saved ' + added + ' coils.'); drawPL();
        };
      }
      srch($('#sup'), 'Cari supplier...'); drawPO(); drawOth(); loadMats(); drawPL();
      $('#sup').onchange = function () { r.no_po = ''; r.pos = []; r.mats = []; drawPO(); loadMats(); drawPL(); }; $('#po').onchange = function () { loadMats(); drawPL(); };
      f.querySelectorAll('.fcc,.lsf,#kurs,#nw,#gw').forEach(function (i) { M.money.bind(i, draw); }); $('#rc').onclick = function () { draw(); M.toast('Recalculated'); }; $('#tpl').onclick = function () { templateDialog(r); };
      $('#bk').onclick = list;
      f.onsubmit = function (e) { e.preventDefault(); if (!M.validate(f)) return; if (!r.pos.length) return M.swal({title: 'PO belum dipilih', text: 'Pilih PO sesuai packing list (PO ber-DP harus sudah dibayar DP-nya).', type: 'warning'});
        if (lok(r) && r.coils.length && !sjList(r).length) return M.swal({title: 'Surat Jalan Supplier wajib diisi', text: 'PO Lokal: isi minimal satu Surat Jalan Supplier setelah packing list diupload.', type: 'warning'});
        flow({text: 'Data ROS akan disimpan sebagai Draft.', done: 'ROS data saved successfully.', save: function () { draw(); r.net_pib = num($('#nw').value); r.gross_pib = num($('#gw').value); r.id_supplier = $('#sup').value; r.nm_supplier = poOf(r.pos[0]).nm; r.loi = poOf(r.pos[0]).loi; if (lok(r)) { r.kurs = 1; r.no_submission = ''; } r.no_po = r.pos.join(','); r.sj = (r.sj || []).map(function (x) { return String(x).trim(); }).filter(Boolean); if (!lok(r)) r.no_submission = $('#subm').value;
          if (isNew) { S.seq.ros++; r.id = 'ROS-2611-' + String(S.seq.ros).padStart(4, '0'); S.ros.push(r); } else { S.ros[S.ros.indexOf(byId(r.id))] = r; } }, after: function () { tab = 0; list(); }}); };
    }
    list();
  }

  /* ---------- QR label & Packing List per gudang (peragaan cetak) ---------- */
  function qrModal(r) {
    var h = '<div class="note">Label QR per isi pack (1 label per baris packing list).</div><div style="display:grid;grid-template-columns:repeat(auto-fill,minmax(170px,1fr));gap:8px">' + r.coils.map(function (c) { return '<div class="printdoc" style="border:1px solid #999;padding:8px;text-align:center;font-size:12px"><div style="width:64px;height:64px;margin:0 auto 4px;background:repeating-linear-gradient(45deg,#222 0 4px,#fff 4px 8px)"></div><b>' + esc(c.pack + ' / ' + c.no) + '</b><br>Lot: <b>' + esc(c.lot || '-') + '</b><br>' + (c.cust ? 'Customer: ' + esc(c.cust) + '<br>' : '') + esc(matName(r, c.mid)) + '<br>N.W. ' + fmt(c.nw) + ' Kg<br>' + (c.sheet ? 'Qty: <b>' + fmt(c.sheet) + ' lembar</b><br>' : '') + (c.gudang ? gd(c.gudang).kd : '-') + '</div>'; }).join('') + '</div>';
    M.modal('Print QR Label - ' + r.id, h, {size: 'lg'});
  }
  function plModal(r) {
    var by = {}; r.coils.forEach(function (c) { (by[c.gudang || 0] = by[c.gudang || 0] || []).push(c); });
    var h = '<div class="note">Packing List dikelompokkan per gudang tujuan.</div>' + Object.keys(by).map(function (g) { var cs = by[g]; return '<div class="sect">' + (+g ? gd(g).kd + ' - ' + gd(g).nm : 'Belum ada gudang') + ' (' + nPack(cs) + ' pack, ' + fmt(cs.reduce(function (s, c) { return s + c.nw; }, 0)) + ' Kg)</div>' + M.stable([{label: 'Pack', key: 'pack'}, {label: 'Nomor Lot', html: function (c) { return esc(c.lot || '-'); }}, {label: 'No. Isi', key: 'no'}, {label: 'Customer', html: function (c) { return esc(c.cust || '-'); }}, {label: 'Material', html: function (c) { return esc(matName(r, c.mid)); }}, {label: 'N.W.', cls: 'num', html: function (c) { return fmt(c.nw, 2); }}, {label: 'G.W.', cls: 'num', html: function (c) { return fmt(c.gw, 2); }}].concat(adaSheet(r) ? [{label: 'Qty Sheet', cls: 'num', html: function (c) { return c.sheet ? fmt(c.sheet) : '-'; }}] : []), cs); }).join('');
    M.modal('Print Packing List per Gudang - ' + r.id, h, {size: 'lg'});
  }

  /* ================= 2. INCOMING BASED ON ROS (satu langkah) =================
     Gudang memilih gudang tujuan per pack, mengisi Nomor Lot per pack, lalu Submit.
     Submit langsung memproses stok, qty PO diterima, jurnal incoming, dan kode incoming (tidak ada lagi Finalize Incoming). */
  function kgOf(r) { return r.coils.reduce(function (a, c) { return a + c.nw; }, 0); }
  function gwOf(r) { return r.coils.reduce(function (a, c) { return a + c.gw; }, 0); }
  function perPack(r) { // ringkasan per pack: Nomor Lot diinput per pack
    return summary(r).map(function (p) { return {pack: p.code, nama: Object.keys(p.mats).map(function (m) { return matName(r, m); }).join(', '), lot: p.coils.every(function (c) { return c.lot; }) ? p.coils[0].lot : '', cust: p.coils[0].cust || '', coil: p.coils.length, nw: p.nw, gw: p.gw, sheet: p.coils.reduce(function (a, c) { return a + (+c.sheet || 0); }, 0)}; });
  }
  function perGudang(r) {
    var by = {}, out = [];
    r.coils.forEach(function (c) { var x = by[c.gudang]; if (!x) { x = by[c.gudang] = {g: c.gudang, coil: 0, packs: {}, nw: 0, sheet: 0}; out.push(x); } x.sheet += +c.sheet || 0; x.coil++; x.packs[c.pack] = 1; x.nw += c.nw; });
    return out;
  }
  function gudangLabel(id) { return id ? gd(id).kd + ' - ' + gd(id).nm : 'Belum ada gudang'; }
  function jvIncoming(r) {
    return lok(r) ? [{coa: 'JV002 · 1105-01-01 INVENTORY - RAW MATERIAL', d: r.calc.total_inv, k: 0}, {coa: 'JV002 · 2106-01-01 UNBILLED PURCHASE - TRADE IDR', d: 0, k: r.calc.total_inv}]
      : [{coa: 'JV007 · 1105-01-01 INVENTORY - RAW MATERIAL', d: r.calc.total_inv, k: 0}, {coa: 'JV007 · 1105-01-02 INVENTORY IN TRANSIT', d: 0, k: r.calc.total_inv}];
  }
  function accBlock(r) { // nilai persediaan dan jurnal: hanya untuk hak akses Accounting
    if (!M.perm.Accounting) return '<div class="note" style="margin:0 0 10px">Nilai Rupiah dan jurnal hanya tampil untuk hak akses <b>Accounting</b> (lihat "Simulasi hak akses"). Nilai persediaan juga tersedia di <a href="report_stock_value.html">Report Stock Value</a>.</div>';
    calc(r);
    return step('', 'Jurnal Incoming (GL Interface)', 'Nilai persediaan ' + M.idr(r.inc ? r.inc.nilai : r.calc.total_inv) + ' (contoh ilustratif)', jvTable(jvIncoming(r)));
  }
  function incoming(page) {
    load(); css();
    var tabIdx = 0, current = list;
    M.onPerm(function () { current(); });
    var openSt = function (r) { return r.status === 1 && r.status_incoming !== 'closed'; };
    var colsDasar = [{label: 'ROS No.', html: function (r) { return '<b class="nw">' + r.id + '</b>'; }, text: function (r) { return r.id; }}, {label: 'PO / Letter No.', html: function (r) { return '<span class="nw">' + esc(surat(r)) + '</span>'; }, text: function (r) { return surat(r); }}, {label: 'Supplier', key: 'nm_supplier'}, {label: 'Tipe', html: tipe, text: function (r) { return r.loi; }},
      {label: 'Pack', html: function (r) { return R(nPack(r.coils)); }, text: function (r) { return nPack(r.coils); }}, {label: 'Net Kg', html: function (r) { return R(kgOf(r)); }, text: function (r) { return kgOf(r); }}];
    function list() {
      current = list;
      var open = S.ros.filter(function (r) { return r.status === 1 && (r.status_incoming || 'open') === 'open'; }), saved = S.ros.filter(function (r) { return r.status_incoming === 'saved'; }), cls = S.ros.filter(function (r) { return r.status_incoming === 'closed'; });
      page.innerHTML = flowbar(1, LINKS) + sumCards([['Open (menunggu gudang)', open.length], ['Saved (draft gudang)', saved.length, 'y'], ['Closed (sudah masuk stok)', cls.length, 'p'], ['Net Kg menunggu proses gudang', fmt(open.concat(saved).reduce(function (a, r) { return a + kgOf(r); }, 0)) + ' Kg', 'g']]) +
        '<div class="box primary"><div class="box-header"><h3 class="box-title">Incoming Based on ROS</h3></div><div class="box-body"><div id="tb"></div></div></div>' +
        '<details class="ros-how"><summary>Cara kerja Incoming dari ROS</summary><p>Daftar terisi <b>otomatis</b> dari <a href="new_ros.html">ROS</a> yang sudah <b>Closed</b> (Purchasing menutup ROS, packing list terkirim ke gudang). Gudang <b>tidak input ulang</b> packing list: pack, nomor, dan berat sudah tertarik dari ROS.</p><p>Tugas gudang: pilih <b>gudang tujuan</b> tiap pack, isi <b>Nomor Lot</b> tiap material, pilih <b>customer</b> bila pack sudah dipesan (boleh kosong), periksa <b>status QC</b> isi pack, lalu <b>Save Draft</b> atau <b>Submit</b>.</p><p><b>Submit adalah langkah terakhir</b>: stok masuk, qty PO diterima, jurnal incoming (Import: JV007, D Inventory Raw Material / K In Transit; Lokal: JV002, D Inventory Raw Material / K Unbilled Purchase IDR), dan kode incoming terbit sekaligus. Setelah Submit data tidak dapat diubah. Submit tidak menunggu pembayaran PIB lunas. PO Material Lokal juga lewat ROS; menu Incoming lama tidak lagi menerima PO Material.</p></details>';
      var mau = tabIdx, tabs = M.tabs($('#tb'), [{label: 'Open' + (open.length + saved.length ? ' (' + (open.length + saved.length) + ')' : ''), render: tabOpen}, {label: 'Closed', render: tabClosed}]); /* render tab pertama mengubah tabIdx, jadi disimpan dulu */
      if (mau === 1) tabs.go(1);
    }
    function tabOpen(el) {
      tabIdx = 0;
      M.table(el, {rows: function () { return S.ros.filter(openSt); },
        cols: colsDasar.concat([{label: 'ROS Closed', html: function (r) { return '<span class="nw">' + M.dstr(r.closed_date) + '</span>'; }, text: function (r) { return r.closed_date; }},
          {label: 'Status', html: function (r) { return '<span class="nw">' + incLabel(r) + '</span>'; }, text: function (r) { return r.status_incoming || 'open'; }},
          {label: 'Action', html: function (r) { return '<span class="nw">' + (r.status_incoming === 'saved' ? '<button class="btn btn-sm btn-warning" data-a="edit" data-id="' + r.id + '">✎ Edit Draft</button> <button class="btn btn-sm btn-success" data-a="sub" data-id="' + r.id + '">Submit</button> <button class="btn btn-sm btn-primary" data-a="view" data-id="' + r.id + '" title="View">👁</button>' : '<button class="btn btn-sm btn-primary" data-a="add" data-id="' + r.id + '">⇩ Incoming</button>') + '</span>'; }, text: function () { return ''; }}]),
        onAction: function (a, id) { var r = byId(id); if (a === 'add' || a === 'edit') form(r); if (a === 'view') view(r); if (a === 'sub') submit(JSON.parse(JSON.stringify(r))); }});
    }
    function tabClosed(el) {
      tabIdx = 1;
      M.table(el, {rows: function () { return S.ros.filter(function (r) { return r.status_incoming === 'closed'; }); },
        cols: [{label: 'Incoming Code', html: function (r) { return '<b class="nw">' + esc(r.inc ? r.inc.kode : '') + '</b>'; }, text: function (r) { return r.inc ? r.inc.kode : ''; }}].concat(colsDasar, [{label: 'Incoming Date', html: function (r) { return '<span class="nw">' + M.dstr(r.inc && r.inc.tgl) + '</span>'; }, text: function (r) { return r.inc ? r.inc.tgl : ''; }},
          {label: 'Status', html: function (r) { return incLabel(r); }, text: function () { return 'Closed'; }},
          {label: 'Action', html: function (r) { return '<span class="nw"><button class="btn btn-sm btn-primary" data-a="view" data-id="' + r.id + '" title="View">👁</button> <button class="btn btn-sm btn-info" data-a="qr" data-id="' + r.id + '">QR</button></span>'; }, text: function () { return ''; }}]),
        onAction: function (a, id) { var r = byId(id); if (a === 'view') view(r); if (a === 'qr') qrModal(r); }});
    }
    function lotTable(r) {
      return M.stable([{label: 'Pack', html: function (x) { return '<b>' + esc(x.pack) + '</b>'; }}, {label: 'Material', html: function (x) { return esc(x.nama); }}, {label: 'Nomor Lot', html: function (x) { return x.lot ? '<b>' + esc(x.lot) + '</b>' : '<i>belum diisi</i>'; }}, {label: 'Isi Pack', cls: 'num', html: function (x) { return fmt(x.coil); }}, {label: 'Customer', html: function (x) { return esc(x.cust || '-'); }}, {label: 'N.W. (Kg)', cls: 'num', html: function (x) { return fmt(x.nw, 2); }}, {label: 'G.W. (Kg)', cls: 'num', html: function (x) { return fmt(x.gw, 2); }}].concat(adaSheet(r) ? [{label: 'Qty Sheet (lembar)', cls: 'num', html: function (x) { return x.sheet ? '<b>' + fmt(x.sheet) + '</b>' : '-'; }}] : []), perPack(r));
    }
    function gudangTable(r) {
      return M.stable([{label: 'Gudang', html: function (x) { return esc(gudangLabel(x.g)); }}, {label: 'Pack', cls: 'num', html: function (x) { return fmt(Object.keys(x.packs).length); }}, {label: 'Qty Masuk (Kg)', cls: 'num', html: function (x) { return fmt(x.nw, 2); }}].concat(adaSheet(r) ? [{label: 'Lembar', cls: 'num', html: function (x) { return x.sheet ? fmt(x.sheet) : '-'; }}] : []), perGudang(r));
    }
    function view(r) {
      current = function () { view(r); };
      var closed = r.status_incoming === 'closed';
      page.innerHTML = flowbar(closed ? 4 : 2, LINKS) + sumCards([['Pack', nPack(r.coils)], ['Total N.W. (Kg)', fmt(kgOf(r), 2)], ['Total G.W. (Kg)', fmt(gwOf(r), 2), 'p'], ['Status QC', qcStat(r.coils), 'g']]) +
        '<div class="box primary"><div class="box-header"><h3 class="box-title">View Incoming - ' + r.id + (closed ? ' (' + esc(r.inc.kode) + ')' : '') + '</h3></div><div class="box-body">' +
        step('', 'Informasi Penerimaan', '', '<dl class="dl"><dt>No PO</dt><dd>' + esc(surat(r)) + '</dd>' + (lok(r) ? '<dt>Surat Jalan Supplier</dt><dd>' + (sjList(r).map(esc).join('<br>') || '-') + '</dd>' : '') + '<dt>Supplier</dt><dd>' + esc(r.nm_supplier) + '</dd><dt>Receipt Date</dt><dd>' + M.dstr(closed ? r.inc.tgl : r.tgl_incoming) + '</dd><dt>Dokumen Incoming</dt><dd>' + esc(r.file_inc || '-') + '</dd><dt>Status</dt><dd>' + incLabel(r) + '</dd></dl>') +
        step('', 'Pack dan Gudang Tujuan', '', packTable(r, {edit: false})) +
        step('', 'Data ROS (Packing List) per Pack', '', M.stable([{label: 'Product Name', html: function (c) { return esc(matName(r, c.mid)); }}, {label: 'Nomor Lot', html: function (c) { return esc(c.lot || '-'); }}, {label: 'Pack', key: 'pack'}, {label: 'No. Isi', key: 'no'}, {label: 'Gross Weight', cls: 'num', html: function (c) { return fmt(c.gw, 2); }}, {label: 'Net Weight', cls: 'num', html: function (c) { return fmt(c.nw, 2); }}, {label: 'Length', cls: 'num', html: function (c) { return fmt(c.len); }}, {label: 'Status QC', html: function (c) { return M.pill(c.qc, c.qc === 'OK' ? 'ok' : 'off'); }}, {label: 'Dest. Warehouse', html: function (c) { return c.gudang ? gd(c.gudang).kd : '-'; }}].concat(adaSheet(r) ? [{label: 'Qty Sheet diterima', cls: 'num', html: function (c) { return c.sheet ? '<b>' + fmt(c.sheet) + '</b>' : '-'; }}, {label: 'Alasan selisih', html: function (c) { return esc(c.sheet_note || '-'); }}] : []), r.coils)) +
        (closed ? accBlock(r) : '') +
        '<div class="ros-bar"><button class="btn btn-default" id="bk">← Back</button> <button class="btn btn-info" id="qr">Print QR Label</button> <button class="btn btn-info" id="pl">Print PL by Warehouse</button></div></div></div>';
      $('#bk').onclick = list; $('#qr').onclick = function () { qrModal(r); }; $('#pl').onclick = function () { plModal(r); };
      $('#page').querySelectorAll('[data-pk]').forEach(function (b) { b.onclick = function () { showPack(r, b.dataset.pk, false); }; });
    }
    /* Pemeriksaan wajib sebelum Submit */
    function belumLengkap(r) {
      if (!r.tgl_incoming) return 'Receipt Date wajib diisi.';
      var dpb = (r.pos || []).filter(function (n) { var p = poOf(n); return p && p.dp > 0 && !dpPaid(n); }); if (dpb.length) return 'DP PO ' + dpb.map(function (n) { return surat({pos: [n]}); }).join(', ') + ' belum lunas. Selesaikan pembayaran DP dahulu sebelum Incoming.';
      if (r.coils.some(function (c) { return !c.gudang; })) return 'Semua pack harus dipilih gudang tujuannya.';
      if (r.coils.some(function (c) { return sheetSpec(r, c.mid) && !(c.sheet > 0); })) return 'Qty Sheet diterima wajib diisi untuk semua palet.';
      var tanpa = r.coils.filter(function (c) { return sheetLuar(r, c) && !(c.sheet_note || '').trim(); });
      if (tanpa.length) return 'Qty Sheet di luar toleransi, isi alasan untuk: ' + tanpa.map(function (c) { return c.pack + ' / ' + c.no; }).join(', ') + '.';
      var kosong = perPack(r).filter(function (x) { return !x.lot; });
      if (kosong.length) return 'Nomor Lot belum diisi untuk: ' + kosong.map(function (x) { return x.pack; }).join(', ') + '.';
      return '';
    }
    /* Pop-up konfirmasi: rincian jumlah yang akan diinput ke stok */
    function submit(r) {
      var err = belumLengkap(r); if (err) return M.swal({title: 'Belum lengkap', text: err, type: 'error'});
      var ng = r.coils.filter(function (c) { return c.qc === 'NG'; }).length;
      var h = '<div class="warnbox" style="margin-top:0"><b>Periksa jumlah di bawah ini.</b> Setelah Submit, stok langsung masuk, jurnal incoming terbentuk, dan data <b>tidak dapat diubah atau dibatalkan</b>.</div>' +
        sumCards([['Total Pack', nPack(r.coils)], ['Total N.W. masuk (Kg)', fmt(kgOf(r), 2), 'g'], ['Total G.W. (Kg)', fmt(gwOf(r), 2), 'p'], ['Isi Pack QC NG', ng, ng ? 'y' : '']].concat(adaSheet(r) ? [['Total Lembar (Sheet)', fmt(totSheet(r.coils)), 'g']] : [])) +
        (r.coils.some(function (c) { return sheetLuar(r, c); }) ? '<div class="warnbox"><b>Qty Sheet di luar toleransi:</b><br>' + r.coils.filter(function (c) { return sheetLuar(r, c); }).map(function (c) { return esc(c.pack + ' / ' + c.no) + ': diterima ' + fmt(c.sheet) + ', hitungan ' + fmt(Math.round(sheetHit(r, c))) + ' (alasan: ' + esc(c.sheet_note) + ')'; }).join('<br>') + '</div>' : '') +
        '<dl class="dl"><dt>ROS / PO</dt><dd>' + esc(r.id) + ' / ' + esc(surat(r)) + '</dd><dt>Supplier</dt><dd>' + esc(r.nm_supplier) + '</dd><dt>Receipt Date</dt><dd>' + M.dstr(r.tgl_incoming) + ' (tanggal stok masuk dan jurnal)</dd></dl>' +
        step('', 'Per Pack dan Nomor Lot', '', lotTable(r)) +
        step('', 'Per Gudang Tujuan', '', gudangTable(r)) +
        (ng ? '<div class="note">' + ng + ' isi pack berstatus <b>NG</b>: tetap dicatat di stok dengan status NG, tetapi tidak dihitung sebagai qty PO yang diterima.</div>' : '') +
        '<div class="form-actions"><button class="btn btn-default x" type="button">← Periksa lagi</button> <button class="btn btn-success" type="button" id="yes">✔ Ya, Submit ' + nPack(r.coils) + ' pack (' + fmt(kgOf(r), 2) + ' Kg' + (adaSheet(r) ? ', ' + fmt(totSheet(r.coils)) + ' lembar' : '') + ')</button></div>';
      var b = M.modal('Konfirmasi Submit Incoming - ' + r.id, h, {size: 'lg', footer: false});
      b.querySelector('.x').onclick = M.close;
      b.querySelector('#yes').onclick = function () { M.close(); proses(r); };
    }
    function proses(src) {
      var r = byId(src.id); if (!r || r.status_incoming === 'closed') return list();
      ['coils', 'tgl_incoming', 'file_inc'].forEach(function (k) { r[k] = src[k]; });
      calc(r); r.inc = {kode: 'INC-2611-' + String(S.seq.inc++).padStart(6, '0'), tgl: r.tgl_incoming, nilai: r.calc.total_inv};
      r.status_incoming = 'closed'; r.submitted_by = 'Rama'; r.submitted_date = now(); recvToPo(r); save(); hasil(r);
    }
    function hasil(r) {
      tabIdx = 1; list();
      var b = M.modal('Incoming Berhasil - ' + r.inc.kode, '<div class="okbox" style="margin-top:0">ROS <b>' + r.id + '</b> selesai diterima. Kode incoming <b>' + r.inc.kode + '</b>.</div>' +
        step('', 'Stok Masuk per Gudang', '', gudangTable(r)) +
        accBlock(r) +
        '<div class="okbox"><b>Data Incoming</b> ' + r.inc.kode + ' tersedia untuk <a href="purchase_order_payment.html">Receive Invoice</a> (tipe Incoming).</div>' +
        '<div class="form-actions"><button class="btn btn-info" id="a1">Print QR Label</button> <button class="btn btn-info" id="a2">Print PL by Warehouse</button> <button class="btn btn-primary" id="ok">OK</button></div>', {size: 'lg', footer: false});
      b.querySelector('#a1').onclick = function () { qrModal(r); }; b.querySelector('#a2').onclick = function () { plModal(r); }; b.querySelector('#ok').onclick = M.close;
    }
    function form(src) {
      var r = JSON.parse(JSON.stringify(src)), editDraft = r.status_incoming === 'saved'; sheetIsi(r);
      current = function () {}; /* jangan gambar ulang form (isian belum tersimpan) saat hak akses diubah */
      page.innerHTML = flowbar(editDraft ? 2 : 1, LINKS) + '<div class="box primary"><div class="box-header"><h3 class="box-title">' + (editDraft ? 'Edit Draft Incoming' : 'Incoming Based on ROS') + ' - ' + r.id + '</h3></div><div class="box-body"><form id="fi" class="ros-form" novalidate><div class="ros-sum" id="isum"></div>' +
        step('', 'Informasi ROS', 'packing list otomatis tertarik dari ROS', '<div class="grid2">' + M.fg('Supplier', '<input readonly value="' + esc(r.nm_supplier) + '">') + M.fg('No. PO', '<input readonly value="' + esc(surat(r)) + '">') + M.fg('No. ROS', '<input readonly value="' + esc(r.id) + '">', 'ROS Closed ' + M.dstr(r.closed_date)) + (lok(r) ? M.fg('Surat Jalan Supplier', '<input readonly value="' + esc(sjList(r).join(', ') || '-') + '">', 'diisi di ROS') : '') + M.fg('Receipt Date <span class="text-danger">*</span>', '<input type="date" id="tgl" required value="' + (r.tgl_incoming || today()) + '">') + M.fg('Upload Document', '<input type="file" id="fl">', r.file_inc ? 'Tersimpan: ' + esc(r.file_inc) : 'Opsional: surat jalan / foto penerimaan') + '</div>') +
        step(1, 'Gudang Tujuan dan Nomor Lot per Pack', 'keduanya wajib diisi sebelum Submit', '<div id="body"></div>') +
        (adaSheet(r) ? step(2, lok(r) ? 'Input Qty Sheet per Palet' : 'Konversi Qty Sheet per Palet', lok(r) ? 'diisi saat Incoming (tidak ada di template packing list)' : 'lembar tertumpuk dalam palet, tidak dihitung fisik', '<div id="sht"></div>') : '') +
        '<div class="ros-bar"><button class="btn btn-default" type="button" id="bk">← Back</button> <button class="btn btn-primary" type="button" id="sd">💾 Save Draft</button> <button class="btn btn-success" type="button" id="ss">✔ Submit</button></div></form></div></div>';
      function isum() { var g = nPack(r.coils.filter(function (c) { return c.gudang; })), m = perPack(r), l = m.filter(function (x) { return x.lot; }).length, ng = r.coils.filter(function (c) { return c.qc === 'NG'; }).length; $('#isum').innerHTML = [['Pack', m.length, ''], ['Total N.W. (Kg)', fmt(kgOf(r), 2), 'p'], ['Gudang terisi', g + ' / ' + m.length + ' pack', g === m.length ? 'g' : 'y'], ['Nomor Lot terisi', l + ' / ' + m.length + ' pack', l === m.length ? 'g' : 'y'], ['Isi Pack QC NG', ng, ng ? 'y' : '']].concat(adaSheet(r) ? [['Total Lembar (Sheet)', fmt(totSheet(r.coils)), 'g']] : []).map(function (x) { return '<div class="' + x[2] + '"><small>' + x[0] + '</small><b>' + x[1] + '</b></div>'; }).join(''); }
      function dbody() {
        $('#body').innerHTML = '<div class="radio-row" style="margin-bottom:10px"><b>Assign All to Warehouse:</b> ' + GUDANG.map(function (g) { return '<label style="margin-left:14px"><input type="radio" name="all" value="' + g.id + '"> ' + g.kd + ' - ' + g.nm + '</label>'; }).join('') + '</div>' + packTable(r, {edit: true}) + '<div class="note" style="margin:10px 0 0">Klik <b>Detail</b> untuk melihat isi pack dan mengubah <b>Status QC</b> (OK / NG). <b>Customer</b> boleh dikosongkan (stok umum).</div>';
        $('#body').querySelectorAll('[name=all]').forEach(function (rd) { rd.onchange = function () { r.coils.forEach(function (c) { c.gudang = +rd.value; }); dbody(); }; });
        $('#body').querySelectorAll('.gsel').forEach(function (s) { s.onchange = function () { r.coils.forEach(function (c) { if (c.pack === s.dataset.pack) c.gudang = +s.value || 0; }); isum(); }; });
        $('#body').querySelectorAll('.lotin').forEach(function (i) { i.oninput = function () { var v = i.value.trim(); r.coils.forEach(function (c) { if (c.pack === i.dataset.pack) c.lot = v; }); isum(); }; });
        $('#body').querySelectorAll('.csel').forEach(function (s) { s.onchange = function () { r.coils.forEach(function (c) { if (c.pack === s.dataset.pack) c.cust = s.value; }); }; });
        $('#body').querySelectorAll('[data-pk]').forEach(function (b) { b.onclick = function () { showPack(r, b.dataset.pk, true, dbody); }; });
        isum();
      }
      function tanda(c) { return sheetLuar(r, c) ? M.pill('Selisih ' + (c.sheet > Math.round(sheetHit(r, c)) ? '+' : '') + fmt(c.sheet - Math.round(sheetHit(r, c))), 'off') : (c.sheet > 0 ? M.pill('Sesuai', 'ok') : M.pill('Belum diisi', 'warn')); }
      function sheetTable() {
        var list = r.coils.filter(function (c) { return sheetSpec(r, c.mid); });
        $('#sht').innerHTML = M.stable([{label: 'Pack / No.', html: function (c) { return '<span class="nw">' + esc(c.pack) + ' / ' + esc(c.no) + '</span>'; }}, {label: 'Material', html: function (c) { var p = sheetSpec(r, c.mid); return esc(matName(r, c.mid)) + '<br><small>' + p.th + ' x ' + p.w + ' x ' + p.l + ' mm, density ' + p.dens + '</small>'; }}, {label: 'N.W. (Kg)', cls: 'num', html: function (c) { return fmt(c.nw, 2); }}, {label: 'Kg / lembar', cls: 'num', html: function (c) { return fmt(sheetSpec(r, c.mid).kg, 4); }}, {label: 'Hitungan', cls: 'num', html: function (c) { var h = sheetHit(r, c); return '<b>' + fmt(Math.round(h)) + '</b><br><small>' + fmt(h, 2) + '</small>'; }},
          {label: 'Qty DO', dropLok: 1, html: function (c) { return '<input type="number" min="0" step="1" class="shdo" data-i="' + r.coils.indexOf(c) + '" value="' + (c.sheet_do || '') + '" style="width:90px;text-align:right">'; }},
          {label: 'Qty Sheet diterima *', html: function (c) { return '<input type="number" min="0" step="1" class="shqt" data-i="' + r.coils.indexOf(c) + '" value="' + (c.sheet || '') + '" style="width:100px;text-align:right">'; }},
          {label: 'Cek', html: function (c) { return '<span class="shck" data-i="' + r.coils.indexOf(c) + '">' + tanda(c) + '</span><br><input type="text" class="shnt" data-i="' + r.coils.indexOf(c) + '" value="' + esc(c.sheet_note || '') + '" placeholder="Alasan selisih (wajib)" style="width:190px;margin-top:4px' + (sheetLuar(r, c) ? '' : ';display:none') + '">'; }}].filter(function (k) { return !(k.dropLok && lok(r)); }), list) +
          '<div class="note" style="margin:10px 0 0"><b>Kg per lembar</b> = tebal x lebar x panjang x density / 1.000.000. Hasil hitung dibulatkan ke bilangan <b>terdekat</b>. ' + (lok(r) ? '<b>Qty Sheet diisi manual</b> per palet (lihat Surat Jalan Supplier / hitung fisik); kolom Hitungan hanya pembanding.' : 'Qty diterima mengikuti <b>Qty DO</b> supplier bila ada.') + ' Toleransi terhadap hitungan: 1 lembar atau 1% (mana yang lebih besar). Nilai persediaan, jurnal, dan qty PO tetap memakai <b>Kg</b>.</div>';
        function segar(i) { var c = r.coils[i]; $('#sht').querySelector('.shck[data-i="' + i + '"]').innerHTML = tanda(c); $('#sht').querySelector('.shnt[data-i="' + i + '"]').style.display = sheetLuar(r, c) ? '' : 'none'; isum(); }
        function bulat(v) { var n = Math.round(+v); return n > 0 ? n : 0; }
        if (!lok(r)) $('#sht').querySelectorAll('.shdo').forEach(function (x) { x.oninput = function () { var i = +x.dataset.i, c = r.coils[i]; c.sheet_do = bulat(x.value) || null; c.sheet = c.sheet_do || Math.round(sheetHit(r, c)); $('#sht').querySelector('.shqt[data-i="' + i + '"]').value = c.sheet; segar(i); }; });
        $('#sht').querySelectorAll('.shqt').forEach(function (x) { x.oninput = function () { r.coils[+x.dataset.i].sheet = bulat(x.value); segar(+x.dataset.i); }; });
        $('#sht').querySelectorAll('.shnt').forEach(function (x) { x.oninput = function () { r.coils[+x.dataset.i].sheet_note = x.value; }; });
      }
      dbody(); if (adaSheet(r)) sheetTable(); $('#bk').onclick = list; $('#fi').onsubmit = function (e) { e.preventDefault(); };
      function ambil() { r.tgl_incoming = $('#tgl').value; if ($('#fl').files && $('#fl').files[0]) r.file_inc = $('#fl').files[0].name; }
      $('#sd').onclick = function () {
        ambil(); if (!M.validate($('#fi'))) return;
        if (r.coils.some(function (c) { return !c.gudang; })) return M.swal({title: 'Gagal', text: 'Semua pack harus dipilih gudang tujuannya!', type: 'error'});
        var real = byId(r.id); real.coils = JSON.parse(JSON.stringify(r.coils)); real.tgl_incoming = r.tgl_incoming; real.file_inc = r.file_inc; real.status_incoming = 'saved'; real.draft_by = 'Rama'; real.draft_date = now(); save();
        var b = M.modal('Draft Saved!', '<div class="okbox" style="margin-top:0">Draft tersimpan. Stok dan jurnal belum terbentuk sampai Submit.</div><div class="form-actions"><button class="btn btn-info" id="a1">Print QR Label</button> <button class="btn btn-info" id="a2">Print PL by Warehouse</button> <button class="btn btn-primary" id="a3">Kembali ke daftar</button></div>', {size: 'sm', footer: false});
        tabIdx = 0; list(); /* daftar digambar di belakang pop-up */
        b.querySelector('#a1').onclick = function () { qrModal(real); }; b.querySelector('#a2').onclick = function () { plModal(real); }; b.querySelector('#a3').onclick = M.close;
      };
      $('#ss').onclick = function () { ambil(); submit(r); };
    }
    list();
  }

  load();
  function recvToPo(r) { /* Data Incoming mengalir ke Pembayaran: qty diterima (coil QC OK) dicatat di PO Material; Receive Invoice tipe Incoming membacanya */
    var P = M.seedP; if (!P) return; var tot = {}; r.coils.forEach(function (c) { if (c.qc === 'OK') tot[c.mid] = (tot[c.mid] || 0) + c.nw; });
    (r.pos || []).forEach(function (n) { var o = P.po.filter(function (x) { return x.no === n; })[0]; if (!o) return; var items = {}; o.det.forEach(function (d) { if (tot[d.id]) { items[d.id] = tot[d.id]; d.recv = (d.recv || 0) + tot[d.id]; d.inc = 1; } }); if (Object.keys(items).length) { (o.rcv = o.rcv || []).push({kode: r.inc.kode, tgl: r.inc.tgl, sj: 'Incoming ' + r.id, items: items}); } });
    try { M.persistSave(); } catch (e) {} }
  function forPo(no) { load(); return S.ros.filter(function (r) { return (r.pos || []).indexOf(no) > -1; }).map(function (r) { var t = r.status === 0 ? ['ROS Draft', 'warn'] : ({open: ['Incoming Open', 'info'], saved: ['Incoming Saved', 'warn'], closed: ['Incoming Closed', 'ok']}[r.status_incoming || 'open']); return {id: r.id, text: t[0], color: t[1]}; }); }
  /* Stok hasil Incoming (status_incoming = closed), per coil, untuk halaman gudang (gudang_raw_material.html dan gudang_finish_good.html).
     Aturan mengikuti proses stok di aplikasi: SEMUA coil fisik masuk stok (status QC ikut tersimpan), nilai = berat bersih x cost book material. */
  function stock() {
    load(); var out = [];
    S.ros.filter(function (r) { return r.status_incoming === 'closed'; }).forEach(function (r) {
      calc(r);
      r.coils.forEach(function (c) {
        var m = r.mats.filter(function (x) { return x.mid === c.mid; })[0] || {}, g = gd(c.gudang) || {}, po = poOf(m.po) || {}, pm = (po.mat || []).filter(function (x) { return x.id === c.mid; })[0] || {};
        var mm = ((M.seedP || {}).material || []).filter(function (x) { return x.id === idmOf(m); })[0] || {};
        out.push({ros: r.id, po: m.po || '', surat: po.surat || '', sup: po.nm || '', maker: mm.maker || '', bentuk: mm.bentuk || 'ROLL', w: +pm.w || +mm.w || 0, th: +mm.th || (sheetSpec(r, c.mid) || {}).th || 0, inc: (r.inc || {}).kode || '', tgl: (r.inc || {}).tgl || r.tgl_incoming || '',
          idm: idmOf(m), nm: m.erp || matName(r, c.mid), alias: m.alias || '', no: c.no, lot: c.lot || c.no, bpm: c.bpm || '', pack: c.pack,
          sheet: +c.sheet || 0, cust: c.cust || '', nw: +c.nw || 0, gw: +c.gw || 0, len: +c.len || 0, qc: c.qc || 'OK', baby: !!c.baby, gudang: g.kd || '', nm_gudang: g.nm || '', cost_book: +m.cost_book || 0, nilai: (+c.nw || 0) * (+m.cost_book || 0)});
      });
    });
    return out;
  }
  M.ros = {forPo: forPo, newRos: newRos, incoming: incoming, stock: stock, gudang: GUDANG, reset: function () { reset(); location.reload(); }};
})(window);
