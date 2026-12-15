/* Data stok gudang bersama untuk mockup: gudang_raw_material.html, gudang_finish_good.html, report_stock_value.html.
   Sumber: coil hasil Incoming dari ROS (Mock.ros.stock, butuh ros.js) + beberapa baris CONTOH stok Finish Good (ilustrasi hasil produksi).
   Nilai: harga per kg = cost book material dari ROS (Total Inventory / Kg); untuk baris contoh memakai harga contoh. */
(function (w) {
  var M = w.Mock;
  var FG_CONTOH = [
    {idm:'I2500776', lot:'FG-2612-0001', nm:'SPH270C-OD-0-None-1.60-360-1219-HOT ROLLED', sup:'PT.MICS STEEL INDONESIA', w:360, l:1219, th:1.6, bentuk:'SHEET', qty:120, berat:5.51, sheet:120, ket:'SPK-2612-0007', cust:'PT CONTOH OTOMOTIF', tgl:'2026-12-02', harga:16500, ref:'PRD-261202'},
    {idm:'I2000003', lot:'FG-2612-0002', nm:'COPPER-C1100-1/2H-0.50', sup:'SIAM POONGSAN METAL CO.LTD', w:45, th:0.5, len:420, bentuk:'ROLL', qty:3, berat:61.67, sheet:0, ket:'SPK-2612-0009', cust:'PT CONTOH ELEKTRONIK', tgl:'2026-12-04', harga:165000, ref:'PRD-261204'}
  ];
  /* Panjang lembar Sheet (mm) dari Master Material (dimensi LENGTH), cadangan data material PR */
  function lenSheet(c) {
    if (c.bentuk !== 'SHEET') return 0;
    var mm = (M.seed.material || []).filter(function (x) { return x.id === c.idm; })[0];
    if (mm && mm.dim && +mm.dim.LENGTH) return +mm.dim.LENGTH;
    var p = ((M.seedP && M.seedP.material) || []).filter(function (x) { return x.id === c.idm; })[0];
    return p ? +p.l || 0 : 0;
  }
  /* Coil Gudang Raw Material: satu baris per coil */
  function raw() {
    return M.ros.stock().filter(function (c) { return c.gudang === 'MAT'; }).map(function (c) {
      return {gudang:'RAW', idm:c.idm, nm:c.nm, lot:c.lot, coil:c.no, pack:c.pack, bpm:c.bpm, bentuk:c.bentuk, qty:1, sheet:c.sheet, cust:c.cust || '', berat:c.nw, total:c.nw, gw:c.gw, len:c.len, harga:c.cost_book, nilai:c.nilai, tgl:c.tgl, ref:c.inc, qc:c.qc, src:'inc', c:c};
    });
  }
  /* Lot Gudang Finish Good */
  function fg() {
    var l = M.ros.stock().filter(function (c) { return c.gudang === 'FG'; }).map(function (c) {
      return {gudang:'FG', idm:c.idm, lot:c.lot, coil:c.no, nm:c.nm, sup:c.maker || c.sup, w:c.w, l:lenSheet(c), th:c.th, bentuk:c.bentuk, qty:1, berat:c.nw, sheet:c.sheet, ket:c.surat, cust:c.cust || '', tgl:c.tgl, harga:c.cost_book, ref:c.inc, pack:c.pack, bpm:c.bpm, gw:c.gw, len:c.len, qc:c.qc, src:'inc'};
    });
    FG_CONTOH.forEach(function (x) { var y = Object.assign({gudang:'FG', src:'contoh', qc:'OK', pack:'-', bpm:'', gw:0, len:0}, x); l.push(y); });
    l.forEach(function (x) { x.total = x.berat * x.qty; x.nilai = x.total * x.harga; });
    return l;
  }
  M.stock = {raw: raw, fg: fg, lenSheet: lenSheet, NAMA: {RAW: 'Gudang Raw Material', FG: 'Gudang Finish Good'}};
})(window);
