/* Mockup UI Metalsindo - helper bersama + data contoh (tanpa backend, data hanya di memori) */
(function (w) {
  'use strict';
  var $ = function (s, r) { return (r || document).querySelector(s); };
  var esc = function (v) { return String(v == null ? '' : v).replace(/[&<>"']/g, function (c) { return {'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]; }); };

  /* ---------- Data contoh (fiktif) ---------- */
  /* Data contoh: diambil (hanya SELECT) dari database lokal, baris terpilih per modul */
  var seed = {
    "type": [
    {
    "id": "I2000001",
    "nama": "MATERIAL",
    "aktif": "aktif"
    },
    {
    "id": "I2000002",
    "nama": "ATK & HOUSEHOLD",
    "aktif": "aktif"
    },
    {
    "id": "I2000003",
    "nama": "CONSUMABLE",
    "aktif": "aktif"
    },
    {
    "id": "I2000004",
    "nama": "SPAREPART MESIN",
    "aktif": "aktif"
    }
    ],
    "cat1": [
    {
    "id": "I2000001",
    "id_type": "I2000001",
    "nama": "FERROUS",
    "aktif": "aktif",
    "komposisi": [
    "C",
    "Cr",
    "Ni",
    "Fe",
    "Mg"
    ]
    },
    {
    "id": "I2000002",
    "id_type": "I2000001",
    "nama": "NON FERROUS",
    "aktif": "aktif",
    "komposisi": [
    "Cu",
    "Zn",
    "Sn",
    "Ni",
    "Ag",
    "Al"
    ]
    }
    ],
    "cat2": [
    {
    "id": "I2000001",
    "id_cat1": "I2000002",
    "nama": "BSR",
    "coretax": "740000",
    "aktif": "aktif"
    },
    {
    "id": "I2000002",
    "id_cat1": "I2000002",
    "nama": "COPPER",
    "coretax": "740000",
    "aktif": "aktif"
    },
    {
    "id": "I2000003",
    "id_cat1": "I2000002",
    "nama": "PBS",
    "coretax": "740000",
    "aktif": "aktif"
    },
    {
    "id": "I2000004",
    "id_cat1": "I2000001",
    "nama": "SUS",
    "coretax": "722000",
    "aktif": "aktif"
    },
    {
    "id": "I2000005",
    "id_cat1": "I2000002",
    "nama": "AL",
    "coretax": "760000",
    "aktif": "aktif"
    },
    {
    "id": "I2000006",
    "id_cat1": "I2000001",
    "nama": "HOT ROLLED",
    "coretax": "720000",
    "aktif": "aktif"
    },
    {
    "id": "I2000007",
    "id_cat1": "I2000001",
    "nama": "COLD ROLLED",
    "coretax": "720000",
    "aktif": "aktif"
    },
    {
    "id": "I2000011",
    "id_cat1": "I2000002",
    "nama": "NICKEL SILVER",
    "coretax": "740000",
    "aktif": "aktif"
    }
    ],
    "surface": [
    {
    "id": "I2000001",
    "nama": "BA"
    },
    {
    "id": "I2000002",
    "nama": "B"
    },
    {
    "id": "I2000003",
    "nama": "2B"
    },
    {
    "id": "I2000004",
    "nama": "MIROR"
    },
    {
    "id": "I2000005",
    "nama": "HAIRLINE"
    },
    {
    "id": "I2000007",
    "nama": "TIN PLATING"
    },
    {
    "id": "I2000008",
    "nama": "Ag PLATING"
    },
    {
    "id": "I2000009",
    "nama": "Cu PLATING"
    },
    {
    "id": "I2200013",
    "nama": "None"
    },
    {
    "id": "I2300014",
    "nama": "45"
    }
    ],
    "bentuk": [
    {
    "id": "B2000001",
    "nama": "ROLL",
    "dimensi": [
    "THICKNESS"
    ]
    },
    {
    "id": "B2000002",
    "nama": "SHEET",
    "dimensi": [
    "THICKNESS",
    "WIDTH",
    "LENGTH"
    ]
    },
    {
    "id": "B2000003",
    "nama": "ROUND BAR",
    "dimensi": [
    "DIAMETER"
    ]
    },
    {
    "id": "B2000004",
    "nama": "SQUARE BAR",
    "dimensi": [
    "SISI-1",
    "SISI-2"
    ]
    },
    {
    "id": "B2000005",
    "nama": "HEXAGON BAR",
    "dimensi": [
    "SISI"
    ]
    },
    {
    "id": "B2000006",
    "nama": "OKTAGON BAR",
    "dimensi": [
    "SISI"
    ]
    },
    {
    "id": "B2000007",
    "nama": "TUBE",
    "dimensi": [
    "OUT DIAMETER",
    "IN DIAMETER"
    ]
    },
    {
    "id": "B2000009",
    "nama": "PENTAGON BAR",
    "dimensi": [
    "SISI"
    ]
    }
    ],
    "supplier": [
    "SIAM POONGSAN METAL CO.LTD",
    "PT. WALSIN PRECISION TECHNOLOGY SDN BHD",
    "PT. HALIM INTI CEMERLANG",
    "PT.MICS STEEL INDONESIA",
    "JEIL INDUSTRIAL CO.LTD",
    "PT. TISCO DC WORX"
    ],
    "dimensiOpsi": [
    "HARDNESS",
    "THICKNESS",
    "COIL",
    "WIDTH",
    "LENGTH",
    "DIAMETER",
    "SISI",
    "SISI-1",
    "SISI-2",
    "OD",
    "ID",
    "OUT DIAMETER",
    "IN DIAMETER"
    ],
    "material": [
    {
    "id": "I2000002",
    "id_bentuk": "B2000001",
    "id_cat2": "I2000001",
    "nama": "BSR-C2680-1/2H-0.35",
    "spek": "C2680",
    "maker": "SIAM POONGSAN METAL CO.LTD",
    "negara": "SIAM POONGSAN",
    "density": "8.47",
    "hardness": "1/2H",
    "surface": "I2200013",
    "dim": {
    "THICKNESS": "0.35"
    },
    "komp": {
    "Cu": "65",
    "Zn": "35"
    },
    "forecast": "",
    "safety": "",
    "order": "",
    "max": "",
    "sup": [
    {
    "s": "SIAM POONGSAN METAL CO.LTD",
    "lead": "",
    "min": ""
    }
    ],
    "aktif": "aktif"
    },
    {
    "id": "I2000003",
    "id_bentuk": "B2000001",
    "id_cat2": "I2000002",
    "nama": "COPPER-C1100-1/2H-0.50",
    "spek": "C1100",
    "maker": "SIAM POONGSAN METAL CO.LTD",
    "negara": "SIAM POONGSAN",
    "density": "8.94",
    "hardness": "1/2H",
    "surface": "I2200013",
    "dim": {
    "THICKNESS": "0.5"
    },
    "komp": {
    "Cu": "100"
    },
    "forecast": "",
    "safety": "",
    "order": "",
    "max": "",
    "sup": [
    {
    "s": "SIAM POONGSAN METAL CO.LTD",
    "lead": "",
    "min": ""
    }
    ],
    "aktif": "aktif"
    },
    {
    "id": "I2000071",
    "id_bentuk": "B2000001",
    "id_cat2": "I2000003",
    "nama": "PBS-C5191-1/2H-0.80",
    "spek": "C5191",
    "maker": "SIAM POONGSAN METAL CO.LTD",
    "negara": "SIAM POONGSAN",
    "density": "8.80",
    "hardness": "1/2H",
    "surface": "I2200013",
    "dim": {
    "THICKNESS": "0.8"
    },
    "komp": {
    "Cu": "65",
    "Zn": "35"
    },
    "forecast": "",
    "safety": "",
    "order": "",
    "max": "",
    "sup": [
    {
    "s": "SIAM POONGSAN METAL CO.LTD",
    "lead": "",
    "min": ""
    }
    ],
    "aktif": "aktif"
    },
    {
    "id": "I2000031",
    "id_bentuk": "B2000001",
    "id_cat2": "I2000004",
    "nama": "SUS-304-3/4H-0.20",
    "spek": "304",
    "maker": "WALSIN PRECISION TECHNOLOGY SDN BHD",
    "negara": "WALSIN PRECISION TECHNOLOGY SDN BHD",
    "density": "7.93",
    "hardness": "3/4H",
    "surface": "I2200013",
    "dim": {
    "THICKNESS": "0.2"
    },
    "komp": {
    "Cr": "18-20",
    "Fe": "REM",
    "Ni": "8-10"
    },
    "forecast": "",
    "safety": "",
    "order": "",
    "max": "",
    "sup": [
    {
    "s": "PT. WALSIN PRECISION TECHNOLOGY SDN BHD",
    "lead": "",
    "min": ""
    }
    ],
    "aktif": "aktif"
    },
    {
    "id": "I2000072",
    "id_bentuk": "B2000001",
    "id_cat2": "I2000005",
    "nama": "AL-A1100-H14-0.80",
    "spek": "A1100",
    "maker": "STARMAS",
    "negara": "STARMAS",
    "density": "2.70",
    "hardness": "H14",
    "surface": "I2200013",
    "dim": {
    "THICKNESS": "0.8"
    },
    "komp": {},
    "forecast": "",
    "safety": "",
    "order": "",
    "max": "",
    "sup": [
    {
    "s": "PT. HALIM INTI CEMERLANG",
    "lead": "",
    "min": ""
    }
    ],
    "aktif": "aktif"
    },
    {
    "id": "I2000040",
    "id_bentuk": "B2000001",
    "id_cat2": "I2000006",
    "nama": "HOT ROLLED-SPHC-PO-0-2.00",
    "spek": "SPHC-PO",
    "maker": "PT.MICS STEEL INDONESIA",
    "negara": "CHINA STEEL",
    "density": "7.85",
    "hardness": "0",
    "surface": "I2200013",
    "dim": {
    "THICKNESS": "2.0"
    },
    "komp": {
    "Fe": "100",
    "Ni": "0"
    },
    "forecast": "",
    "safety": "",
    "order": "",
    "max": "",
    "sup": [
    {
    "s": "PT.MICS STEEL INDONESIA",
    "lead": "",
    "min": ""
    }
    ],
    "aktif": "aktif"
    },
    {
    "id": "I2000044",
    "id_bentuk": "B2000001",
    "id_cat2": "I2000007",
    "nama": "COLD ROLLED-SPCC-0-0.50",
    "spek": "SPCC",
    "maker": "PT.MICS STEEL INDONESIA",
    "negara": "POSCO",
    "density": "7.85",
    "hardness": "0",
    "surface": "I2200013",
    "dim": {
    "THICKNESS": "0.5"
    },
    "komp": {
    "Fe": "100",
    "Ni": "0"
    },
    "forecast": "",
    "safety": "",
    "order": "",
    "max": "",
    "sup": [
    {
    "s": "PT.MICS STEEL INDONESIA",
    "lead": "",
    "min": ""
    }
    ],
    "aktif": "aktif"
    },
    {
    "id": "I2500765",
    "id_bentuk": "B2000002",
    "id_cat2": "I2000007",
    "nama": "SPCC-SD-0-None-1.40-COLD ROLLED",
    "spek": "SPCC-SD",
    "maker": "PT.MICS STEEL INDONESIA",
    "negara": "POSCO",
    "density": "7.85",
    "hardness": "0",
    "surface": "I2200013",
    "dim": {
    "WIDTH": "166",
    "LENGTH": "1650",
    "THICKNESS": "1.40"
    },
    "komp": {},
    "forecast": "",
    "safety": "",
    "order": "",
    "max": "",
    "sup": [
    {
    "s": "PT.MICS STEEL INDONESIA",
    "lead": "3 DAYS",
    "min": "1000"
    }
    ],
    "aktif": "aktif"
    },
    {
    "id": "I2500776",
    "id_bentuk": "B2000002",
    "id_cat2": "I2000006",
    "nama": "SPH270C-OD-0-None-1.60-360-1219-HOT ROLLED",
    "spek": "SPH270C-OD",
    "maker": "PT.MICS STEEL INDONESIA",
    "negara": "POSCO",
    "density": "7.85",
    "hardness": "0",
    "surface": "I2200013",
    "dim": {
    "WIDTH": "360",
    "LENGTH": "1219",
    "THICKNESS": "1.60"
    },
    "komp": {},
    "forecast": "",
    "safety": "",
    "order": "",
    "max": "",
    "sup": [
    {
    "s": "PT.MICS STEEL INDONESIA",
    "lead": "3 DAYS",
    "min": "1000"
    }
    ],
    "aktif": "aktif"
    },
    {
    "id": "I2500979",
    "id_bentuk": "B2000002",
    "id_cat2": "I2000002",
    "nama": "C1100-1/4H-None-1.00-1000-1000-COPPER",
    "spek": "C1100",
    "maker": "JEIL INDUSTRIAL CO.LTD",
    "negara": "CHINA",
    "density": "8.94",
    "hardness": "1/4H",
    "surface": "I2200013",
    "dim": {
    "WIDTH": "1000",
    "LENGTH": "1000",
    "THICKNESS": "1.00"
    },
    "komp": {},
    "forecast": "",
    "safety": "",
    "order": "",
    "max": "",
    "sup": [
    {
    "s": "JEIL INDUSTRIAL CO.LTD",
    "lead": "2 MONTH",
    "min": "3000"
    }
    ],
    "aktif": "aktif"
    },
    {
    "id": "I2501143",
    "id_bentuk": "B2000002",
    "id_cat2": "I2000004",
    "nama": "304-0-2B-0.5-405-2440-SUS",
    "spek": "304",
    "maker": "PT. TISCO DC WORX",
    "negara": "dowoon",
    "density": "7.93",
    "hardness": "0",
    "surface": "I2000003",
    "dim": {
    "WIDTH": "405",
    "LENGTH": "2440",
    "THICKNESS": "0.5"
    },
    "komp": {},
    "forecast": "",
    "safety": "",
    "order": "",
    "max": "",
    "sup": [
    {
    "s": "PT. TISCO DC WORX",
    "lead": "",
    "min": ""
    }
    ],
    "aktif": "aktif"
    }
    ]
    };

  /* Master Spesifikasi (usulan baru): nilai awal diambil dari spek yang sudah dipakai di material, per Type Alloy (Level 3) */
  (function () {
    var src = {
      I2000001:['C2680','C2600','C2801'], I2000002:['C1100','C1020','C1100R'], I2000003:['C5191','C5210'],
      I2000004:['304','301','430','316L'], I2000005:['A1100','A1050','A5052'],
      I2000006:['SPHC-PO','SPH270C-OD','SPH440','SPH440-OD','SAPH440-PO','SPH590-OD','JSH270C','SS400'],
      I2000007:['SPC270C','SPCC-SD','SCGA270C-45','SPCC','SPC270D','JSC270C','SPC440','SECC','SPCD','JSC270D']
    }, n = 0; seed.spesifikasi = [];
    Object.keys(src).forEach(function (a) { src[a].forEach(function (nm) { n++; seed.spesifikasi.push({id:'I20' + String(n).padStart(5, '0'), id_cat2:a, nama:nm, aktif:'aktif'}); }); });
    /* Material tambahan (data asli) untuk contoh spesifikasi sama / ekuivalen */
    Array.prototype.push.apply(seed.material, [{"id":"I2100112","id_bentuk":"B2000001","id_cat2":"I2000007","nama":"COLD ROLLED-SPC270C-0-1.20","spek":"SPC270C","maker":"PT.MICS STEEL INDONESIA","density":"7.85","hardness":"0","surface":"I2200013","dim":{"THICKNESS":"1.2"},"komp":{},"forecast":"","safety":"","order":"","max":"","sup":[{"s":"PT.MICS STEEL INDONESIA","lead":"","min":""}],"aktif":"aktif"},{"id":"I2200239","id_bentuk":"B2000001","id_cat2":"I2000007","nama":"COLD ROLLED-SPC270C-0-0.7-None","spek":"SPC270C","maker":"PT. POSCO - IJPC","density":"7.85","hardness":"0","surface":"I2200013","dim":{"THICKNESS":"0.7"},"komp":{},"forecast":"","safety":"","order":"","max":"","sup":[{"s":"PT. POSCO - IJPC","lead":"7 Days","min":"1000"}],"aktif":"aktif"},{"id":"I2300383","id_bentuk":"B2000001","id_cat2":"I2000007","nama":"COLD ROLLED-JSC270C-0-2.0-None","spek":"JSC270C","maker":"PT.MICS STEEL INDONESIA","density":"7.85","hardness":"0","surface":"I2200013","dim":{"THICKNESS":"2.0"},"komp":{},"forecast":"","safety":"","order":"","max":"","sup":[{"s":"PT.MICS STEEL INDONESIA","lead":"7 Days","min":"1000"}],"aktif":"aktif"},{"id":"I2300504","id_bentuk":"B2000001","id_cat2":"I2000007","nama":"COLD ROLLED-SPC270C-0-1.0-None","spek":"SPC270C","maker":"PT. TT METALS INDONESIA","density":"7.85","hardness":"0","surface":"I2200013","dim":{"THICKNESS":"1.0"},"komp":{},"forecast":"","safety":"","order":"","max":"","sup":[{"s":"PT. TT METALS INDONESIA","lead":"7 Days","min":"1000"}],"aktif":"aktif"}]);
    [...new Set(seed.material.flatMap(function (m) { return m.sup.map(function (x) { return x.s; }); }))].forEach(function (n) { if (seed.supplier.indexOf(n) < 0) seed.supplier.push(n); });
    seed.material.forEach(function (m) {
      var sp = seed.spesifikasi.filter(function (x) { return x.id_cat2 === m.id_cat2 && x.nama === m.spek; })[0]; m.id_spek = sp ? sp.id : '';
    });
  })();

  /* ---------- Util ---------- */
  var perm = {Add:true, View:true, Manage:true, Delete:true, Accounting:false};
  var permCbs = [];
  function nextId(prefix, rows) {
    var max = 0; rows.forEach(function (r) { var n = parseInt(String(r.id).slice(-5), 10); if (n > max) max = n; });
    return prefix + String(max + 1).padStart(5, '0');
  }
  function badge(a) { return a === 'aktif' ? '<span class="lbl ok">Aktif</span>' : '<span class="lbl off">Non Aktif</span>'; }
  function fmt(n, d) { return Number(n).toLocaleString('en-US', {minimumFractionDigits: d || 0, maximumFractionDigits: d == null ? 2 : d}); }

  /* ---------- Shell (topbar + sidebar) ---------- */
  var MENU = [
    {hdr:'Inventory'},
    {key:'inventory_1', href:'inventory_1.html', icon:'①', label:'Level 1 - Type'},
    {key:'inventory_2', href:'inventory_2.html', icon:'②', label:'Level 2 - Ferrous / Non Ferrous'},
    {key:'inventory_3', href:'inventory_3.html', icon:'③', label:'Level 3 - Alloy'},
    {key:'inventory_4', href:'inventory_4.html', icon:'④', label:'Level 4 - Material'},
    {hdr:'Master'},
    {key:'master_bentuk', href:'master_bentuk.html', icon:'▭', label:'Master Bentuk'},
    {key:'master_spesifikasi', href:'master_spesifikasi.html', icon:'≡', label:'Master Spesifikasi'},
    {key:'master_surface', href:'master_surface.html', icon:'▦', label:'Master Surface'},
    {key:'master_hscode', href:'master_hscode.html', icon:'#', label:'Master HS Code'},
    {key:'master_forwarding_cost', href:'master_forwarding_cost.html', icon:'⇄', label:'Master Forwarding Cost'},
    {hdr:'Master Data'},
    {key:'master_suplier', href:'master_suplier.html', icon:'⌂', label:'Master Supplier'},
    {key:'master_lme', href:'master_lme.html', icon:'Ⓜ', label:'Master LME'},
    {key:'master_kurs', href:'master_kurs.html', icon:'$', label:'Master Kurs'},
    {key:'bookprice_material', href:'bookprice_material.html', icon:'▤', label:'Bookprice Material'},
    {hdr:'Asset'},
    {key:'asset_category', href:'asset_category.html', icon:'▥', label:'Asset Category'},
    {key:'asset', href:'asset.html', icon:'⚙', label:'Asset'},
    {hdr:'Price Reference'},
    {key:'price_reference_purchase', href:'price_reference_purchase.html', icon:'⇩', label:'Price Reference Purchase'},
    {key:'price_reference_costing', href:'price_reference_costing.html', icon:'⇨', label:'Price Reference Costing'},
    {hdr:'Rate'},
    {key:'master_rate_umum', href:'master_rate_umum.html', icon:'%', label:'Master Rate Umum'},
    {hdr:'Product Costing'},
    {key:'flow_process', href:'flow_process.html', icon:'⇉', label:'Flow Process'},
    {key:'product_costing', href:'product_costing.html', icon:'∑', label:'Product Costing'},
    {key:'report_costing', href:'report_costing.html', icon:'▤', label:'Report Costing Detail'},
    {key:'notifikasi', href:'notifikasi.html', icon:'🔔', label:'Notifikasi Costing'},
    {key:'reset_pc', href:'#reset', icon:'↺', label:'Reset data mockup'},
    {hdr:'Pricelist Dasar'},
    {key:'pricelist_dasar', href:'pricelist_dasar.html', icon:'≣', label:'Pricelist'},
    {key:'pricelist_approval', href:'pricelist_approval.html', icon:'✔', label:'Approval Pricelist'},
    {hdr:'Purchasing'},
    {key:'purchase_request', href:'purchase_request.html', icon:'☷', label:'Purchase Request'},
    {key:'purchase_order', href:'purchase_order.html', icon:'☰', label:'Purchase Order'},
    {hdr:'Pengadaan Non Material'},
    {key:'flow_pengadaan', href:'flow_pengadaan.html', icon:'⇢', label:'Peta Alur Pengadaan'},
    {key:'non_rutin_index', href:'non_rutin_index.html', icon:'☷', label:'PR Departemen'},
    {key:'non_rutin_approval_head', href:'non_rutin_approval_head.html', icon:'✔', label:'  Approval Head Dept'},
    {key:'non_rutin_approval_cost_control', href:'non_rutin_approval_cost_control.html', icon:'✔', label:'  Approval Cost Control'},
    {key:'non_rutin_approval_management', href:'non_rutin_approval_management.html', icon:'✔', label:'  Approval Management'},
    {key:'asset_planning_index_asset', href:'asset_planning_index_asset.html', icon:'▥', label:'Planning Asset'},
    {key:'asset_planning_index_asset_approve', href:'asset_planning_index_asset_approve.html', icon:'✔', label:'  Approval Planning Asset'},
    {key:'pr_asset_pr', href:'pr_asset_pr.html', icon:'☷', label:'PR Asset'},
    {key:'pr_asset_approval_head', href:'pr_asset_approval_head.html', icon:'✔', label:'  Approval Head'},
    {key:'pr_asset_approval_cost_control', href:'pr_asset_approval_cost_control.html', icon:'✔', label:'  Approval Cost Control'},
    {key:'pr_asset_approval_management', href:'pr_asset_approval_management.html', icon:'✔', label:'  Approval Management'},
    {key:'app_pr_stock_approval_head', href:'app_pr_stock_approval_head.html', icon:'✔', label:'PR Stock - Approval Head'},
    {key:'app_pr_stock_approval_cost_control', href:'app_pr_stock_approval_cost_control.html', icon:'✔', label:'PR Stock - Approval Cost Control'},
    {key:'app_pr_stock_approval_management', href:'app_pr_stock_approval_management.html', icon:'✔', label:'PR Stock - Approval Management'},
    {key:'metode_pembelian_pr', href:'metode_pembelian_pr.html', icon:'☰', label:'Metode Pembelian - PR'},
    {key:'purchase_order_non_material', href:'purchase_order_non_material.html', icon:'☰', label:'PO Non Material'},
    {key:'approval_po_non_material', href:'approval_po_non_material.html', icon:'✔', label:'Approval PO Non Material'},
    {hdr:'Penerimaan & Hutang'},
    {key:'incoming_departemen', href:'incoming_departemen.html', icon:'⇩', label:'Incoming Departemen'},
    {key:'incoming_asset_asset', href:'incoming_asset_asset.html', icon:'⇩', label:'Incoming Asset'},
    {key:'new_ros', href:'new_ros.html', icon:'⛴', label:'ROS (Packing List)'},
    {key:'incoming_from_ros', href:'incoming_from_ros.html', icon:'⇩', label:'Incoming Based on ROS'},
    {key:'gudang_raw_material', href:'gudang_raw_material.html', icon:'▥', label:'Stock Raw Material'},
    {key:'gudang_finish_good', href:'gudang_finish_good.html', icon:'▦', label:'Stock Finish Good'},
    {key:'report_stock_value', href:'report_stock_value.html', icon:'₪', label:'Report Stock Value'},
    {key:'purchase_order_payment', href:'purchase_order_payment.html', icon:'▤', label:'Receive Invoice'},
    {key:'kartu_hutang', href:'kartu_hutang.html', icon:'▤', label:'Kartu Hutang'},
    {key:'request_payment_index', href:'request_payment_index.html', icon:'$', label:'Dashboard Pembayaran (Finance)'},
    {key:'request_payment_list_approve_checker', href:'request_payment_list_approve_checker.html', icon:'✔', label:'Request Payment - Checker'},
    {key:'request_payment_list_approve_management', href:'request_payment_list_approve_management.html', icon:'✔', label:'Request Payment - Management'},
    {key:'pembayaran_material_payment_list', href:'pembayaran_material_payment_list.html', icon:'$', label:'Payment List'},
    {hdr:'Penjualan'},
    {key:'transaksi_inquiry', href:'transaksi_inquiry.html', icon:'?', label:'Inquiry (CRCL)'},
    {key:'pricelist', href:'pricelist.html', icon:'≣', label:'Pricelist (lama, digantikan)'},
    {key:'penawaran', href:'penawaran.html', icon:'✉', label:'Penawaran Material'},
    {key:'index_approval', href:'index_approval.html', icon:'✔', label:'Approval Revisi Penawaran'},
    {key:'approval_diskon', href:'approval_diskon.html', icon:'%', label:'Approval Diskon Penawaran'},
    {key:'penawaran_slitting', href:'penawaran_slitting.html', icon:'✂', label:'Penawaran Slitting'},
    {key:'spk_marketing', href:'spk_marketing.html', icon:'☰', label:'SPK Marketing'},
    {key:'index_slitting', href:'index_slitting.html', icon:'☰', label:'SPK Marketing Slitting'}
  ];
  function shell(opt) {
    var side = '<div class="side-search"><input type="search" id="msq" placeholder="Cari menu..." autocomplete="off" aria-label="Cari menu"></div><a href="index.html" class="mi"><i>⌂</i>Daftar Mockup</a>';
    MENU.forEach(function (m) {
      side += m.hdr ? '<div class="hdr">' + m.hdr + '</div>'
        : '<a class="mi sub' + (m.key === opt.key ? ' active' : '') + '" href="' + m.href + '"><i>' + m.icon + '</i>' + m.label + '</a>';
    });
    document.body.insertAdjacentHTML('afterbegin',
      '<header class="topbar"><div class="brand"><b>Metals</b>indo</div>' +
      '<button class="toggle" id="tg" aria-label="Menu">☰</button>' +
      '<div class="top-right">' + (w.Mock && w.Mock.pc ? '<div class="bell" id="bell"><button type="button" aria-label="Notifikasi">🔔<span class="bc" id="bc"></span></button><div class="bell-pop" id="bp"></div></div>' : '') + '<button type="button" class="guide-btn" id="guide" title="Panduan halaman ini">❓ Panduan</button><div class="perm" id="perm"><button type="button">Simulasi hak akses ▾</button><div class="perm-pop"><h5>has_permission()</h5>' +
      ['Add','View','Manage','Delete'].map(function (p) { return '<label><input type="checkbox" data-p="' + p + '" checked> Level_X.' + p + '</label>'; }).join('') + (opt.key === 'incoming_from_ros' ? '<label><input type="checkbox" data-p="Accounting"> Accounting (nilai &amp; jurnal)</label>' : '') +
      '</div></div></div></header>' +
      '<aside class="sidebar">' + side + '</aside>');
    document.getElementById('guide').onclick = function () { if (w.Mock.guide) return w.Mock.guide.start(); var sc = document.createElement('script'); sc.src = 'assets/guide.js'; sc.onload = function () { w.Mock.guide.start(); }; document.head.appendChild(sc); };
    var msq = document.getElementById('msq');
    msq.oninput = function () {
      var q = msq.value.trim().toLowerCase(), hdr = null, any = false, shown = 0;
      var kids = document.querySelectorAll('.sidebar > .hdr, .sidebar > a.mi, .sidebar > .side-empty');
      kids.forEach(function (el) {
        if (el.classList.contains('side-empty')) { el.style.display = 'none'; return; }
        if (el.classList.contains('hdr')) { if (hdr) hdr.style.display = any || !q ? '' : 'none'; hdr = el; any = false; return; }
        var ok = !q || el.textContent.toLowerCase().indexOf(q) > -1 || (hdr && hdr.textContent.toLowerCase().indexOf(q) > -1);
        el.style.display = ok ? '' : 'none'; if (ok) { any = true; shown++; }
      });
      if (hdr) hdr.style.display = any || !q ? '' : 'none';
      var em = document.querySelector('.side-empty');
      if (!em) { em = document.createElement('div'); em.className = 'side-empty'; em.textContent = 'Menu tidak ditemukan'; document.querySelector('.sidebar').appendChild(em); }
      em.style.display = q && !shown ? 'block' : 'none';
    };
    var rs = document.querySelector('.sidebar a[href="#reset"]'); if (rs) rs.onclick = function (e) { e.preventDefault(); if (w.Mock.pc) { w.Mock.pc.reset(); try { localStorage.removeItem('metalsindo_pen_disc_v1'); localStorage.removeItem('metalsindo_mock_data_v1'); localStorage.removeItem('metalsindo_ros_v1'); } catch (x) {} location.reload(); } else { try { localStorage.removeItem('metalsindo_pen_disc_v1'); localStorage.removeItem('metalsindo_mock_data_v1'); localStorage.removeItem('metalsindo_ros_v1'); } catch (x) {} location.reload(); } };
    var c = $('#app');
    c.innerHTML = '<div class="content-wrap"><section class="content-header"><h1>' + esc(opt.title) + ' <small>' + esc(opt.sub || '') + '</small></h1>' +
      '<div class="crumb">' + esc(opt.crumb || 'Inventory') + ' &raquo; ' + esc(opt.title) + '</div></section>' +
      '<section class="content"><div class="mock-banner">' + (w.Mock && w.Mock.pc ? 'Mockup statis - data contoh (workbook dan DB lokal) tersimpan di <b>localStorage browser</b> agar alur rate → costing → pricelist → penawaran terlihat lintas halaman; gunakan menu "Reset data costing" untuk mengembalikan. Halaman: <code>' + esc(opt.module) + '</code>' : 'Mockup statis - data contoh dari database lokal, hasil Add/Edit/Approve/Delete tersimpan di <b>localStorage browser</b> (tetap ada setelah reload; menu "Reset data mockup" mengembalikan data awal). Sumber: <code>application/modules/' + esc(opt.module) + '</code>') + '</div>' +
      '<div id="page"></div></section><footer class="footer">Metalsindo - mockup UI (HTML/CSS/JS)</footer></div>';
    if (w.Mock && w.Mock.pc) { bellInit(); }
    $('#tg').onclick = function () { document.body.classList.toggle(innerWidth <= 800 ? 'open-side' : 'collapsed'); };
    $('#perm>button').onclick = function (e) { e.stopPropagation(); $('#perm').classList.toggle('open'); };
    document.addEventListener('click', function (e) { if (!e.target.closest('#perm')) $('#perm').classList.remove('open'); });
    document.querySelectorAll('#perm input').forEach(function (i) {
      i.onchange = function () { perm[i.dataset.p] = i.checked; permCbs.forEach(function (f) { f(); }); };
    });
    return $('#page');
  }

  function bellInit() {
    var P = w.Mock.pc;
    function draw() { var n = P.st.ntf.filter(function (x) { return !x.dibaca; }); var bc = $('#bc'); bc.textContent = n.length || ''; bc.style.display = n.length ? 'inline-block' : 'none';
      $('#bp').innerHTML = '<h5>Notifikasi</h5>' + (P.st.ntf.length ? P.st.ntf.slice(0, 5).map(function (x) { return '<div class="bn' + (x.dibaca ? '' : ' un') + '">' + esc(x.pesan) + '<small>' + esc(x.tgl) + ' · ' + esc(x.modul) + '</small></div>'; }).join('') : '<div class="bn">Tidak ada notifikasi</div>') + '<a href="notifikasi.html">Lihat semua notifikasi</a>'; }
    draw(); $('#bell>button').onclick = function (e) { e.stopPropagation(); $('#bell').classList.toggle('open'); };
    document.addEventListener('click', function (e) { if (!e.target.closest('#bell')) $('#bell').classList.remove('open'); });
    w.Mock.bellRefresh = draw;
  }

  /* ---------- Modal / confirm / toast ---------- */
  var ovEl;
  function ov() {
    if (!ovEl) {
      ovEl = document.createElement('div'); ovEl.className = 'ov';
      ovEl.addEventListener('mousedown', function (e) { if (e.target === ovEl && ovEl._dismiss !== false) closeModal(); });
      document.body.appendChild(ovEl);
    }
    return ovEl;
  }
  function openModal(title, body, o) {
    o = o || {}; var e = ov();
    e.innerHTML = '<div class="md ' + (o.size || '') + '" role="dialog" aria-modal="true"><div class="md-h"><h4>' + esc(title) + '</h4><button class="x" aria-label="Tutup">&times;</button></div>' +
      '<div class="md-b"></div>' + (o.footer === false ? '' : '<div class="md-f"><button class="btn btn-danger x">✕ Close</button></div>') + '</div>';
    var b = e.querySelector('.md-b'); if (typeof body === 'string') b.innerHTML = body; else b.appendChild(body);
    e.querySelectorAll('.x').forEach(function (x) { x.onclick = closeModal; });
    e.classList.add('show'); e._dismiss = true; return b;
  }
  function closeModal() { if (ovEl) { ovEl.classList.remove('show'); ovEl.innerHTML = ''; } }
  function swal(o, cb) {
    var e = document.createElement('div'); e.className = 'ov show'; e.style.zIndex = 150;
    var ic = {warning:'!', success:'✓', error:'✕', info:'i'}[o.type || 'warning'] || '!';
    e.innerHTML = '<div class="sw"><div class="ic ' + (o.type || '') + '">' + ic + '</div><h2>' + esc(o.title) + '</h2><p>' + esc(o.text || '') + '</p><div class="row"></div></div>';
    var row = e.querySelector('.row'); document.body.appendChild(e);
    function done(v) { e.remove(); if (cb) cb(v); }
    if (o.confirm) {
      row.innerHTML = '<button class="btn btn-default" data-v="0">' + esc(o.cancelText || 'Batal') + '</button><button class="btn ' + (o.danger ? 'btn-danger' : 'btn-primary') + '" data-v="1">' + esc(o.okText || 'Ya') + '</button>';
      row.querySelectorAll('button').forEach(function (b) { b.onclick = function () { done(b.dataset.v === '1'); }; });
    } else { row.innerHTML = '<button class="btn btn-primary">OK</button>'; row.firstChild.onclick = function () { done(true); }; }
  }
  function toast(msg, type) {
    var t = document.createElement('div'); t.className = 'toast ' + (type || 'ok'); t.textContent = msg; document.body.appendChild(t);
    requestAnimationFrame(function () { t.classList.add('show'); });
    setTimeout(function () { t.classList.remove('show'); setTimeout(function () { t.remove(); }, 250); }, 2200);
  }

  /* ---------- Data table (cari, urut, paging, aksi) ---------- */
  function dataTable(host, cfg) {
    var st = {q:'', sort:-1, dir:1, page:1, size:10};
    host.innerHTML = '<div class="dt-top"><label>Show <select class="sz"><option>10</option><option>25</option><option>50</option></select> entries</label>' +
      '<label>Search: <input type="search" class="qq"></label></div><div class="tbl-wrap"><table class="tbl"></table></div><div class="dt-bot"><span class="info"></span><div class="pager"></div></div>';
    var tbl = $('table', host);
    function cols() { var c = cfg.cols.slice(); if (cfg.actions && (perm.View || perm.Manage || perm.Delete)) c.push({label:'Action', act:true, width:'150px'}); return c; }
    function val(r, c) { return c.text ? String(c.text(r)) : String(r[c.key] == null ? '' : r[c.key]); }
    function render() {
      var cs = cols(), rows = cfg.rows().slice();
      if (st.q) { var q = st.q.toLowerCase(); rows = rows.filter(function (r) { return cs.some(function (c) { return !c.act && val(r, c).toLowerCase().indexOf(q) > -1; }) || (cfg.searchText && String(cfg.searchText(r) || '').toLowerCase().indexOf(q) > -1); }); } /* cfg.searchText: teks tambahan yang ikut dicari tetapi tidak tampil */
      if (st.sort >= 0) { var sc = cs[st.sort]; rows.sort(function (a, b) { return val(a, sc).localeCompare(val(b, sc), undefined, {numeric:true}) * st.dir; }); }
      var total = rows.length, pages = Math.max(1, Math.ceil(total / st.size)); if (st.page > pages) st.page = pages;
      var from = (st.page - 1) * st.size, part = rows.slice(from, from + st.size);
      var h = '<thead><tr><th width="5">#</th>' + cs.map(function (c, i) {
        return '<th' + (c.act ? '' : ' class="sortable" data-i="' + i + '"') + (c.width ? ' style="width:' + c.width + '"' : '') + '>' + esc(c.label) +
          (st.sort === i ? (st.dir > 0 ? ' ▲' : ' ▼') : '') + '</th>'; }).join('') + '</tr></thead><tbody>';
      if (!part.length) h += '<tr><td class="empty" colspan="' + (cs.length + 1) + '">Tidak ada data</td></tr>';
      part.forEach(function (r, n) {
        h += '<tr><td>' + (from + n + 1) + '</td>' + cs.map(function (c) {
          if (c.act) {
            var a = cfg.actions, x = '<td class="act">';
            if (a.view && perm.View) x += '<button class="btn btn-sm btn-primary" title="' + (typeof a.view === 'string' ? 'Detail' : 'View') + '" data-a="view" data-id="' + esc(r.id) + '">' + (typeof a.view === 'string' ? esc(a.view) : '👁') + '</button>';
            if (a.edit && perm.Manage) x += '<button class="btn btn-sm btn-success" title="Edit" data-a="edit" data-id="' + esc(r.id) + '">✎</button>';
            if (a.del && perm.Delete) x += '<button class="btn btn-sm btn-danger" title="Delete" data-a="del" data-id="' + esc(r.id) + '">🗑</button>';
            return x + '</td>';
          }
          return '<td>' + (c.html ? c.html(r) : esc(val(r, c))) + '</td>'; }).join('') + '</tr>';
      });
      tbl.innerHTML = h + '</tbody>';
      $('.dt-bot .info', host).textContent = total ? 'Showing ' + (from + 1) + ' to ' + (from + part.length) + ' of ' + total + ' entries' : 'Showing 0 entries';
      var p = '<button data-p="' + (st.page - 1) + '"' + (st.page <= 1 ? ' disabled' : '') + '>Previous</button>';
      for (var i = 1; i <= pages; i++) p += '<button data-p="' + i + '" class="' + (i === st.page ? 'on' : '') + '">' + i + '</button>';
      $('.pager', host).innerHTML = p + '<button data-p="' + (st.page + 1) + '"' + (st.page >= pages ? ' disabled' : '') + '>Next</button>';
    }
    host.addEventListener('click', function (e) {
      var th = e.target.closest('th.sortable'); if (th) { var i = +th.dataset.i; st.dir = st.sort === i ? -st.dir : 1; st.sort = i; render(); return; }
      var pb = e.target.closest('.pager button'); if (pb && !pb.disabled) { st.page = +pb.dataset.p; render(); return; }
      var ab = e.target.closest('button[data-a]'); if (ab && cfg.onAction) cfg.onAction(ab.dataset.a, ab.dataset.id);
    });
    $('.qq', host).oninput = function (e) { st.q = e.target.value; st.page = 1; render(); };
    $('.sz', host).onchange = function (e) { st.size = +e.target.value; st.page = 1; render(); };
    permCbs.push(render); render();
    return {refresh: render};
  }

  /* ---------- Form helpers ---------- */
  function fg(label, control, hint) { return '<div class="fg"><label>' + label + '</label><div class="fc">' + control + (hint ? '<div class="hint">' + hint + '</div>' : '') + '</div></div>'; }
  function opts(list, val, valKey, txtKey, ph) {
    return '<option value="">' + esc(ph || '-- Pilih --') + '</option>' + list.map(function (o) {
      var v = valKey ? o[valKey] : o, t = txtKey ? o[txtKey] : o; return '<option value="' + esc(v) + '"' + (v === val ? ' selected' : '') + '>' + esc(t) + '</option>'; }).join('');
  }
  function validate(form) {
    var ok = true; form.querySelectorAll('.ferr').forEach(function (x) { x.remove(); });
    form.querySelectorAll('[required]').forEach(function (f) {
      f.classList.remove('err');
      if (!String(f.value).trim()) { ok = false; f.classList.add('err'); f.parentNode.insertAdjacentHTML('beforeend', '<div class="ferr">Wajib diisi</div>'); }
    });
    return ok;
  }
  function saveFlow(o) { // konfirmasi -> simpan -> sukses
    swal({title:'Anda Yakin?', text:o.text, type:'warning', confirm:true, okText:o.okText || 'Ya, Simpan!', cancelText:'Batal'}, function (ok) {
      if (!ok) return; o.save(); persistSave(); closeModal();
      swal({title:'Sukses', text:o.done, type:'success'}, o.after);
    });
  }
  function delFlow(text, done, cb) {
    swal({title:'Anda Yakin?', text:text, type:'warning', confirm:true, danger:true, okText:'Ya, Hapus!', cancelText:'Batal'}, function (ok) {
      if (!ok) return; cb(); persistSave(); toast(done, 'ok');
    });
  }

  /* ---------- Util tambahan (modul penjualan & master data) ---------- */
  function tabs(host, list) { // list: [{id,label,render(el)}]
    host.innerHTML = '<ul class="tabs">' + list.map(function (t, i) { return '<li><a href="#" data-i="' + i + '" class="' + (i ? '' : 'on') + '">' + esc(t.label) + '</a></li>'; }).join('') + '</ul><div class="tab-pane"></div>';
    var pane = host.querySelector('.tab-pane');
    function go(i) { host.querySelectorAll('.tabs a').forEach(function (a) { a.classList.toggle('on', +a.dataset.i === i); }); pane.innerHTML = ''; list[i].render(pane); }
    host.querySelector('.tabs').onclick = function (e) { var a = e.target.closest('a'); if (a) { e.preventDefault(); go(+a.dataset.i); } };
    go(0); return {go: go};
  }
  function idr(n) { return 'Rp ' + fmt(n, 0); }
  function pill(t, c) { return '<span class="lbl ' + (c || 'info') + '">' + esc(t) + '</span>'; }
  function dstr(s) { if (!s) return '-'; var d = new Date(String(s).slice(0, 10) + 'T00:00:00'); if (isNaN(d)) return esc(s);
    return ('0' + d.getDate()).slice(-2) + ' ' + ['Jan','Feb','Mar','Apr','Mei','Jun','Jul','Agu','Sep','Okt','Nov','Des'][d.getMonth()] + ' ' + d.getFullYear(); }
  function table(cols, rows, foot) { // tabel statis sederhana
    return '<div class="tbl-wrap"><table class="tbl"><thead><tr>' + cols.map(function (c) { return '<th' + (c.cls ? ' class="' + c.cls + '"' : '') + '>' + esc(c.label) + '</th>'; }).join('') + '</tr></thead><tbody>' +
      (rows.length ? rows.map(function (r, i) { return '<tr>' + cols.map(function (c) { var v = c.html ? c.html(r, i) : esc(r[c.key] == null || r[c.key] === '' ? '-' : r[c.key]); return '<td' + (c.cls ? ' class="' + c.cls + '"' : '') + '>' + v + '</td>'; }).join('') + '</tr>'; }).join('') : '<tr><td class="empty" colspan="' + cols.length + '">Tidak ada data</td></tr>') +
      '</tbody>' + (foot || '') + '</table></div>';
  }

  /* ---------- Persistensi hasil Add / Edit / Delete (localStorage) agar hasil input tetap terlihat setelah reload dan lintas halaman ---------- */
  var PERS = 'metalsindo_mock_data_v1', SIG = {};
  function pall() { try { return JSON.parse(localStorage.getItem(PERS)) || {}; } catch (e) { return {}; } }
  function persistRestore(name) {
    var tgt = w.Mock && w.Mock[name]; if (!tgt) return;
    try {
      SIG[name] = String(JSON.stringify(tgt).length); // tanda versi data awal: bila data contoh berubah, snapshot lama dibuang
      var all = pall(), src = all[name]; if (!src || all[name + '_sig'] !== SIG[name]) return;
      Object.keys(src).forEach(function (k) {
        var t = tgt[k], v = src[k];
        if (Array.isArray(t) && Array.isArray(v)) { t.length = 0; Array.prototype.push.apply(t, v); }
        else if (t && typeof t === 'object' && !Array.isArray(t) && v && typeof v === 'object') { Object.keys(t).forEach(function (x) { delete t[x]; }); Object.assign(t, v); }
        else tgt[k] = v;
      });
    } catch (e) {}
  }
  function persistSave() {
    try {
      var all = pall();
      ['seed', 'seedS', 'seedA', 'seedP', 'seedR'].forEach(function (n) {
        var s = w.Mock[n]; if (!s || SIG[n] == null) return; var o = {};
        Object.keys(s).forEach(function (k) { try { o[k] = JSON.parse(JSON.stringify(s[k])); } catch (e) {} });
        all[n] = o; all[n + '_sig'] = SIG[n];
      });
      localStorage.setItem(PERS, JSON.stringify(all));
    } catch (e) {}
  }
  /* Input uang dengan pemisah ribuan saat mengetik; nilai angka lewat money.val(el) */
  var money = {
    fmt: function (v) { v = String(v == null ? '' : v).replace(/[^0-9.]/g, ''); var p = v.split('.'); var i = p[0].replace(/^0+(?=\d)/, '').replace(/\B(?=(\d{3})+(?!\d))/g, ','); return p.length > 1 ? i + '.' + p.slice(1).join('').slice(0, 3) : i; },
    val: function (el) { return parseFloat(String(el.value).replace(/,/g, '')) || 0; },
    bind: function (el, cb) { el.oninput = function () { var pos = el.selectionStart, len = el.value.length; el.value = money.fmt(el.value); var np = Math.max(0, pos + el.value.length - len); try { el.setSelectionRange(np, np); } catch (e) {} if (cb) cb(); }; }
  };
  /* Dropdown dengan kotak pencarian. Select asli disembunyikan tetapi tetap menyimpan nilai;
     memilih opsi mengirim event change ke select asli, jadi handler yang sudah ada tetap jalan.
     Pencarian per kata (urutan bebas, huruf besar/kecil diabaikan). Panel position:fixed agar tidak terpotong tabel. */
  function searchSelect(sel, o) {
    if (!sel || sel._ss) return; o = o || {}; sel._ss = true;
    var btn = document.createElement('button'); btn.type = 'button'; btn.className = 'ss-btn';
    sel.style.display = 'none'; sel.parentNode.insertBefore(btn, sel.nextSibling);
    var pop = null, act = -1;
    function label() { var op = sel.options[sel.selectedIndex]; btn.textContent = op ? op.text : ''; btn.title = btn.textContent; btn.classList.toggle('ss-ph', !sel.value); }
    function onScroll(e) { if (pop && !pop.contains(e.target)) close(); }
    function outside(e) { if (pop && !pop.contains(e.target) && e.target !== btn) close(); }
    function close() {
      if (!pop) return; pop.remove(); pop = null;
      document.removeEventListener('mousedown', outside, true); window.removeEventListener('scroll', onScroll, true); window.removeEventListener('resize', close);
    }
    function open() {
      if (pop) return close();
      pop = document.createElement('div'); pop.className = 'ss-pop';
      pop.innerHTML = '<input type="text" class="ss-q" placeholder="' + esc(o.placeholder || 'Ketik untuk mencari...') + '"><div class="ss-list"></div>';
      document.body.appendChild(pop);
      var r = btn.getBoundingClientRect(), wd = Math.max(r.width, o.minWidth || 360), below = window.innerHeight - r.bottom;
      pop.style.width = wd + 'px'; pop.style.left = Math.max(8, Math.min(r.left, window.innerWidth - wd - 8)) + 'px';
      if (below < 300 && r.top > below) pop.style.bottom = (window.innerHeight - r.top + 2) + 'px'; else pop.style.top = (r.bottom + 2) + 'px';
      var q = pop.querySelector('.ss-q'), list = pop.querySelector('.ss-list');
      function items() { return list.querySelectorAll('.ss-opt'); }
      function hi(k) { var it = items(); if (!it.length) { act = -1; return; } if (it[act]) it[act].classList.remove('act'); act = Math.max(0, Math.min(it.length - 1, k)); it[act].classList.add('act'); it[act].scrollIntoView({block:'nearest'}); }
      function render() {
        var words = q.value.toLowerCase().split(/\s+/).filter(Boolean), h = '', n = 0, cur = 0;
        Array.prototype.forEach.call(sel.options, function (op, i) {
          var t = op.text.toLowerCase();
          if (!words.every(function (x) { return t.indexOf(x) >= 0; })) return;
          if (op.value === sel.value) cur = n;
          h += '<div class="ss-opt' + (op.value === sel.value ? ' sel' : '') + '" data-i="' + i + '">' + esc(op.text) + '</div>'; n++;
        });
        list.innerHTML = n ? h : '<div class="ss-empty">Tidak ditemukan</div>';
        act = -1; hi(words.length ? 0 : cur);
      }
      function pick(i) { close(); if (sel.selectedIndex !== i) { sel.selectedIndex = i; label(); sel.dispatchEvent(new Event('change', {bubbles:true})); } }
      q.oninput = render;
      q.onkeydown = function (e) {
        if (e.key === 'ArrowDown') { e.preventDefault(); hi(act + 1); }
        else if (e.key === 'ArrowUp') { e.preventDefault(); hi(act - 1); }
        else if (e.key === 'Enter') { e.preventDefault(); var a = items()[act]; if (a) pick(+a.dataset.i); }
        else if (e.key === 'Escape' || e.key === 'Tab') { close(); btn.focus(); }
      };
      list.onmousedown = function (e) { var a = e.target.closest('.ss-opt'); if (a) { e.preventDefault(); pick(+a.dataset.i); } };
      render(); q.focus();
      document.addEventListener('mousedown', outside, true); window.addEventListener('scroll', onScroll, true); window.addEventListener('resize', close);
    }
    btn.onclick = open;
    btn.onkeydown = function (e) { if (e.key === 'ArrowDown' || e.key === 'Enter' || e.key === ' ') { e.preventDefault(); open(); } };
    sel.addEventListener('change', label);
    label();
    return {refresh:label, close:close};
  }
  w.Mock = {tabs:tabs, idr:idr, pill:pill, dstr:dstr, stable:table, seed:seed, perm:perm, $:$, esc:esc, nextId:nextId, badge:badge, fmt:fmt, shell:shell, modal:openModal, close:closeModal,
    persistSave:persistSave, persistRestore:persistRestore, money:money, swal:swal, toast:toast, table:dataTable, fg:fg, opts:opts, validate:validate, saveFlow:saveFlow, delFlow:delFlow, searchSelect:searchSelect,
    onPerm:function (f) { permCbs.push(f); }};
  persistRestore('seed');
  /* Material yang dipakai mockup Product Costing tetapi belum ada di Master Material (Level 4). Ditambahkan SESUDAH persistRestore
     (hanya bila ID belum ada) agar data mockup yang tersimpan di browser tidak ter-reset. I2601456 dan I2601454 = data aplikasi (PR);
     I2690001 = CONTOH (BSR-C2600 maker LEEKU dari workbook costing, ID mockup). */
  [{id:'I2690001', contoh:true, id_bentuk:'B2000001', id_cat2:'I2000001', nama:'BSR-C2600-1/2H-0.64', spek:'C2600', maker:'LEEKU', negara:'KOREA', density:'8.55', hardness:'1/2H', surface:'I2200013', dim:{THICKNESS:'0.64'}, komp:{Cu:'70', Zn:'30'}, sup:[{s:'LEEKU', lead:'', min:''}]},
   {id:'I2601456', id_bentuk:'B2000002', id_cat2:'I2000007', nama:'SPC270D-0-None-1.00-214-180-COLD ROLLED', spek:'SPC270D', maker:'PT.MICS STEEL INDONESIA', negara:'INDONESIA', density:'7.85', hardness:'0', surface:'I2200013', dim:{WIDTH:'214', LENGTH:'180', THICKNESS:'1.00'}, komp:{}, sup:[{s:'PT.MICS STEEL INDONESIA', lead:'', min:''}]},
   {id:'I2601454', id_bentuk:'B2000002', id_cat2:'I2000007', nama:'JSC270OD-0-None-0.80-515-1300-COLD ROLLED', spek:'JSC270OD', maker:'PT.MICS STEEL INDONESIA', negara:'INDONESIA', density:'7.85', hardness:'0', surface:'I2200013', dim:{WIDTH:'515', LENGTH:'1300', THICKNESS:'0.80'}, komp:{}, sup:[{s:'PT.MICS STEEL INDONESIA', lead:'', min:''}]}
  ].forEach(function (m) {
    if (seed.material.some(function (x) { return x.id === m.id; })) return;
    var sp = seed.spesifikasi.filter(function (x) { return x.id_cat2 === m.id_cat2 && x.nama === m.spek; })[0];
    seed.material.push(Object.assign({forecast:'', safety:'', order:'', max:'', aktif:'aktif', id_spek:sp ? sp.id : ''}, m));
    m.sup.forEach(function (x) { if (seed.supplier.indexOf(x.s) < 0) seed.supplier.push(x.s); });
  });
  /* Material yang dipakai data contoh PR / PO / ROS / Gudang (seed_po.js) dan Penjualan (seed_sales.js matList) tetapi belum ada di Master Material.
     Data aplikasi (ID dan nama dari ms_inventory_category3); spek, hardness, dimensi diurai dari nama. Ditambahkan SESUDAH persistRestore dengan guard ID
     agar data mockup yang tersimpan di browser tidak ter-reset. Aturan: semua data contoh mockup harus ada di master (alur migrasi ERP). */
  JSON.parse('[{"id":"I2000010","id_bentuk":"B2000001","id_cat2":"I2000001","nama":"BSR-C2680-1/2H-0.50","spek":"C2680","maker":"SIAM POONGSAN METAL CO.LTD","density":"8.47","hardness":"1/2H","dim":{"THICKNESS":"0.5"},"sup":[{"s":"SIAM POONGSAN METAL CO.LTD","lead":"","min":""}]},{"id":"I2400536","id_bentuk":"B2000001","id_cat2":"I2000002","nama":"COPPER-C1100-1/2H-0.5-None","spek":"C1100","maker":"JEIL INDUSTRIAL CO.LTD","density":"8.94","hardness":"1/2H","dim":{"THICKNESS":"0.5"},"sup":[{"s":"JEIL INDUSTRIAL CO.LTD","lead":"","min":""}]},{"id":"I2400617","id_bentuk":"B2000001","id_cat2":"I2000006","nama":"HOT ROLLED-MJSH270C-OP-0-1.6-None","spek":"MJSH270C-OP","maker":"PT.MICS STEEL INDONESIA","density":"7.85","hardness":"0","dim":{"THICKNESS":"1.6"},"sup":[{"s":"PT.MICS STEEL INDONESIA","lead":"","min":""}]},{"id":"I2500731","id_bentuk":"B2000001","id_cat2":"I2000006","nama":"HOT ROLLED-JSH270C-0-1.60-None","spek":"JSH270C","maker":"PT.MICS STEEL INDONESIA","density":"7.85","hardness":"0","dim":{"THICKNESS":"1.60"},"sup":[{"s":"PT.MICS STEEL INDONESIA","lead":"","min":""}]},{"id":"I2500733","id_bentuk":"B2000001","id_cat2":"I2000007","nama":"COLD ROLLED-JSC270C-0-1.40-None","spek":"JSC270C","maker":"PT.MICS STEEL INDONESIA","density":"7.85","hardness":"0","dim":{"THICKNESS":"1.40"},"sup":[{"s":"PT.MICS STEEL INDONESIA","lead":"","min":""}]},{"id":"I2500738","id_bentuk":"B2000001","id_cat2":"I2000006","nama":"HOT ROLLED-SPH590-0-2.30-None","spek":"SPH590","maker":"PT.MICS STEEL INDONESIA","density":"7.85","hardness":"0","dim":{"THICKNESS":"2.30"},"sup":[{"s":"PT.MICS STEEL INDONESIA","lead":"","min":""}]},{"id":"I2500739","id_bentuk":"B2000001","id_cat2":"I2000006","nama":"HOT ROLLED-SPH590-0-2.00-None","spek":"SPH590","maker":"PT.MICS STEEL INDONESIA","density":"7.85","hardness":"0","dim":{"THICKNESS":"2.00"},"sup":[{"s":"PT.MICS STEEL INDONESIA","lead":"","min":""}]},{"id":"I2500740","id_bentuk":"B2000001","id_cat2":"I2000006","nama":"HOT ROLLED-SPH440-0-2.60-None","spek":"SPH440","maker":"PT.MICS STEEL INDONESIA","density":"7.85","hardness":"0","dim":{"THICKNESS":"2.60"},"sup":[{"s":"PT.MICS STEEL INDONESIA","lead":"","min":""}]},{"id":"I2500748","id_bentuk":"B2000001","id_cat2":"I2000006","nama":"HOT ROLLED-SAPH440-OD-0-2.30-None","spek":"SAPH440-OD","maker":"PT.MICS STEEL INDONESIA","density":"7.85","hardness":"0","dim":{"THICKNESS":"2.30"},"sup":[{"s":"PT.MICS STEEL INDONESIA","lead":"","min":""}]},{"id":"I2500754","id_bentuk":"B2000001","id_cat2":"I2000006","nama":"HOT ROLLED-SPH440-0-2.00-None","spek":"SPH440","maker":"PT.MICS STEEL INDONESIA","density":"7.85","hardness":"0","dim":{"THICKNESS":"2.00"},"sup":[{"s":"PT.MICS STEEL INDONESIA","lead":"","min":""}]},{"id":"I2500783","id_bentuk":"B2000002","id_cat2":"I2000006","nama":"SPH270C-OD-0-None-2.00-220-550-HOT ROLLED","spek":"SPH270C-OD","maker":"PT.MICS STEEL INDONESIA","density":"7.85","hardness":"0","dim":{"WIDTH":"220","LENGTH":"550","THICKNESS":"2.00"},"sup":[{"s":"PT.MICS STEEL INDONESIA","lead":"","min":""}]},{"id":"I2500787","id_bentuk":"B2000002","id_cat2":"I2000006","nama":"SPH590-OD-0-None-1.60-280-1530-HOT ROLLED","spek":"SPH590-OD","maker":"PT.MICS STEEL INDONESIA","density":"7.85","hardness":"0","dim":{"WIDTH":"280","LENGTH":"1530","THICKNESS":"1.60"},"sup":[{"s":"PT.MICS STEEL INDONESIA","lead":"","min":""}]},{"id":"I2500788","id_bentuk":"B2000002","id_cat2":"I2000006","nama":"SPH590-OD-0-None-1.80-250-1195-HOT ROLLED","spek":"SPH590-OD","maker":"PT.MICS STEEL INDONESIA","density":"7.85","hardness":"0","dim":{"WIDTH":"250","LENGTH":"1195","THICKNESS":"1.80"},"sup":[{"s":"PT.MICS STEEL INDONESIA","lead":"","min":""}]},{"id":"I2500799","id_bentuk":"B2000002","id_cat2":"I2000007","nama":"SPC440X-0-None-1.00-325-945-COLD ROLLED","spek":"SPC440X","maker":"PT.MICS STEEL INDONESIA","density":"7.85","hardness":"0","dim":{"WIDTH":"325","LENGTH":"945","THICKNESS":"1.00"},"sup":[{"s":"PT.MICS STEEL INDONESIA","lead":"","min":""}]},{"id":"I2500800","id_bentuk":"B2000002","id_cat2":"I2000006","nama":"SPH590-OD-0-None-1.80-325-365-HOT ROLLED","spek":"SPH590-OD","maker":"PT.MICS STEEL INDONESIA","density":"7.85","hardness":"0","dim":{"WIDTH":"325","LENGTH":"365","THICKNESS":"1.80"},"sup":[{"s":"PT.MICS STEEL INDONESIA","lead":"","min":""}]},{"id":"I2500803","id_bentuk":"B2000002","id_cat2":"I2000007","nama":"SCGA270C-45-0-None-1.60-1219-285-COLD ROLLED","spek":"SCGA270C-45","maker":"PT.MICS STEEL INDONESIA","density":"7.85","hardness":"0","dim":{"WIDTH":"1219","LENGTH":"285","THICKNESS":"1.60"},"sup":[{"s":"PT.MICS STEEL INDONESIA","lead":"","min":""}]},{"id":"I2500814","id_bentuk":"B2000002","id_cat2":"I2000006","nama":"SPH270C-PO-0-None-1.60-1219-2438-HOT ROLLED","spek":"SPH270C-PO","maker":"PT.MICS STEEL INDONESIA","density":"7.85","hardness":"0","dim":{"WIDTH":"1219","LENGTH":"2438","THICKNESS":"1.60"},"sup":[{"s":"PT.MICS STEEL INDONESIA","lead":"","min":""}]},{"id":"I2500819","id_bentuk":"B2000002","id_cat2":"I2000006","nama":"SPH440-0-None-1.60-1219-2438-HOT ROLLED","spek":"SPH440","maker":"PT.MICS STEEL INDONESIA","density":"7.85","hardness":"0","dim":{"WIDTH":"1219","LENGTH":"2438","THICKNESS":"1.60"},"sup":[{"s":"PT.MICS STEEL INDONESIA","lead":"","min":""}]},{"id":"I2500837","id_bentuk":"B2000002","id_cat2":"I2000007","nama":"SPC270DX-0-None-0.90-525-770-COLD ROLLED","spek":"SPC270DX","maker":"PT.MICS STEEL INDONESIA","density":"7.85","hardness":"0","dim":{"WIDTH":"525","LENGTH":"770","THICKNESS":"0.90"},"sup":[{"s":"PT.MICS STEEL INDONESIA","lead":"","min":""}]},{"id":"I2500838","id_bentuk":"B2000002","id_cat2":"I2000007","nama":"SCG270C-45-0-None-1.00-573-536.5-COLD ROLLED","spek":"SCG270C-45","maker":"PT.MICS STEEL INDONESIA","density":"7.85","hardness":"0","dim":{"WIDTH":"573","LENGTH":"536.5","THICKNESS":"1.00"},"sup":[{"s":"PT.MICS STEEL INDONESIA","lead":"","min":""}]},{"id":"I2500974","id_bentuk":"B2000001","id_cat2":"I2000006","nama":"HOT ROLLED-SAPH440-PO-0-3.20-None","spek":"SAPH440-PO","maker":"PT.MICS STEEL INDONESIA","density":"7.85","hardness":"0","dim":{"THICKNESS":"3.20"},"sup":[{"s":"PT.MICS STEEL INDONESIA","lead":"","min":""}]},{"id":"I2500976","id_bentuk":"B2000001","id_cat2":"I2000006","nama":"HOT ROLLED-SPH590-OD-0-2.30-None","spek":"SPH590-OD","maker":"PT.MICS STEEL INDONESIA","density":"7.85","hardness":"0","dim":{"THICKNESS":"2.30"},"sup":[{"s":"PT.MICS STEEL INDONESIA","lead":"","min":""}]},{"id":"I2500985","id_bentuk":"B2000001","id_cat2":"I2000007","nama":"COLD ROLLED-MJSC270C-OD-0-1.40-None","spek":"MJSC270C-OD","maker":"PT.MICS STEEL INDONESIA","density":"7.85","hardness":"0","dim":{"THICKNESS":"1.40"},"sup":[{"s":"PT.MICS STEEL INDONESIA","lead":"","min":""}]},{"id":"I2500988","id_bentuk":"B2000001","id_cat2":"I2000006","nama":"HOT ROLLED-MJSH440W-OP-0-1.60-None","spek":"MJSH440W-OP","maker":"PT.MICS STEEL INDONESIA","density":"7.85","hardness":"0","dim":{"THICKNESS":"1.60"},"sup":[{"s":"PT.MICS STEEL INDONESIA","lead":"","min":""}]},{"id":"I2501031","id_bentuk":"B2000001","id_cat2":"I2000006","nama":"HOT ROLLED-MJSH440W-OP-0-2.60-None","spek":"MJSH440W-OP","maker":"PT.MICS STEEL INDONESIA","density":"7.85","hardness":"0","dim":{"THICKNESS":"2.60"},"sup":[{"s":"PT.MICS STEEL INDONESIA","lead":"","min":""}]},{"id":"I2501032","id_bentuk":"B2000001","id_cat2":"I2000006","nama":"HOT ROLLED-MJSH270-OP-0-2.30-None","spek":"MJSH270-OP","maker":"PT.MICS STEEL INDONESIA","density":"7.85","hardness":"0","dim":{"THICKNESS":"2.30"},"sup":[{"s":"PT.MICS STEEL INDONESIA","lead":"","min":""}]},{"id":"I2501043","id_bentuk":"B2000001","id_cat2":"I2000002","nama":"COPPER-C1100-1/2H-0.80-None","spek":"C1100","maker":"JEIL INDUSTRIAL CO.LTD","density":"8.94","hardness":"1/2H","dim":{"THICKNESS":"0.80"},"sup":[{"s":"JEIL INDUSTRIAL CO.LTD","lead":"","min":""}]},{"id":"I2501097","id_bentuk":"B2000002","id_cat2":"I2000007","nama":"JSC270CC-0-None-1.00-225-235-COLD ROLLED","spek":"JSC270CC","maker":"PT.MICS STEEL INDONESIA","density":"7.85","hardness":"0","dim":{"WIDTH":"225","LENGTH":"235","THICKNESS":"1.00"},"sup":[{"s":"PT.MICS STEEL INDONESIA","lead":"","min":""}]},{"id":"I2501118","id_bentuk":"B2000001","id_cat2":"I2000007","nama":"COLD ROLLED-MJSC440W-OD-0-1.20-None","spek":"MJSC440W-OD","maker":"PT.MICS STEEL INDONESIA","density":"7.85","hardness":"0","dim":{"THICKNESS":"1.20"},"sup":[{"s":"PT.MICS STEEL INDONESIA","lead":"","min":""}]},{"id":"I2501123","id_bentuk":"B2000002","id_cat2":"I2000007","nama":"MJSC440W-OD-0-None-1.40-179-267-COLD ROLLED","spek":"MJSC440W-OD","maker":"PT.MICS STEEL INDONESIA","density":"7.85","hardness":"0","dim":{"WIDTH":"179","LENGTH":"267","THICKNESS":"1.40"},"sup":[{"s":"PT.MICS STEEL INDONESIA","lead":"","min":""}]},{"id":"I2501221","id_bentuk":"B2000001","id_cat2":"I2000007","nama":"COLD ROLLED-JSC270-0-1.40-None","spek":"JSC270","maker":"PT.MICS STEEL INDONESIA","density":"7.85","hardness":"0","dim":{"THICKNESS":"1.40"},"sup":[{"s":"PT.MICS STEEL INDONESIA","lead":"","min":""}]},{"id":"I2501224","id_bentuk":"B2000001","id_cat2":"I2000007","nama":"COLD ROLLED-JSC270C-0-1.20-None","spek":"JSC270C","maker":"PT.MICS STEEL INDONESIA","density":"7.85","hardness":"0","dim":{"THICKNESS":"1.20"},"sup":[{"s":"PT.MICS STEEL INDONESIA","lead":"","min":""}]},{"id":"I2601257","id_bentuk":"B2000001","id_cat2":"I2000007","nama":"COLD ROLLED-JSC270C-0-1.60-None","spek":"JSC270C","maker":"PT.MICS STEEL INDONESIA","density":"7.85","hardness":"0","dim":{"THICKNESS":"1.60"},"sup":[{"s":"PT.MICS STEEL INDONESIA","lead":"","min":""}]},{"id":"I2601271","id_bentuk":"B2000001","id_cat2":"I2000006","nama":"HOT ROLLED-SPFH590-PO-0-1.60-None","spek":"SPFH590-PO","maker":"PT.MICS STEEL INDONESIA","density":"7.85","hardness":"0","dim":{"THICKNESS":"1.60"},"sup":[{"s":"PT.MICS STEEL INDONESIA","lead":"","min":""}]},{"id":"I2601301","id_bentuk":"B2000001","id_cat2":"I2000006","nama":"HOT ROLLED-SPH270C-0-2.00-None","spek":"SPH270C","maker":"PT.MICS STEEL INDONESIA","density":"7.85","hardness":"0","dim":{"THICKNESS":"2.00"},"sup":[{"s":"PT.MICS STEEL INDONESIA","lead":"","min":""}]},{"id":"I2601302","id_bentuk":"B2000001","id_cat2":"I2000006","nama":"HOT ROLLED-SPH270C-0-2.30-None","spek":"SPH270C","maker":"PT.MICS STEEL INDONESIA","density":"7.85","hardness":"0","dim":{"THICKNESS":"2.30"},"sup":[{"s":"PT.MICS STEEL INDONESIA","lead":"","min":""}]},{"id":"I2601321","id_bentuk":"B2000001","id_cat2":"I2000006","nama":"HOT ROLLED-SPH270C-45-0-2.00-None","spek":"SPH270C-45","maker":"PT.MICS STEEL INDONESIA","density":"7.85","hardness":"0","dim":{"THICKNESS":"2.00"},"sup":[{"s":"PT.MICS STEEL INDONESIA","lead":"","min":""}]},{"id":"I2601338","id_bentuk":"B2000002","id_cat2":"I2000006","nama":"MJSH400J-OP-0-None-1.60-1200-558-HOT ROLLED","spek":"MJSH400J-OP","maker":"PT.MICS STEEL INDONESIA","density":"7.85","hardness":"0","dim":{"WIDTH":"1200","LENGTH":"558","THICKNESS":"1.60"},"sup":[{"s":"PT.MICS STEEL INDONESIA","lead":"","min":""}]},{"id":"I2601361","id_bentuk":"B2000001","id_cat2":"I2000007","nama":"COLD ROLLED-SPCD-0-0.40-None","spek":"SPCD","maker":"PT.MICS STEEL INDONESIA","density":"7.85","hardness":"0","dim":{"THICKNESS":"0.40"},"sup":[{"s":"PT.MICS STEEL INDONESIA","lead":"","min":""}]},{"id":"I2601415","id_bentuk":"B2000001","id_cat2":"I2000006","nama":"HOT ROLLED-JSH440W-OP-0-1.60-None","spek":"JSH440W-OP","maker":"PT.MICS STEEL INDONESIA","density":"7.85","hardness":"0","dim":{"THICKNESS":"1.6"},"sup":[{"s":"PT.MICS STEEL INDONESIA","lead":"","min":""}]},{"id":"I2601416","id_bentuk":"B2000001","id_cat2":"I2000006","nama":"HOT ROLLED-JSH440W-OP-0-2.00-None","spek":"JSH440W-OP","maker":"PT.MICS STEEL INDONESIA","density":"7.85","hardness":"0","dim":{"THICKNESS":"2"},"sup":[{"s":"PT.MICS STEEL INDONESIA","lead":"","min":""}]},{"id":"I2601418","id_bentuk":"B2000001","id_cat2":"I2000007","nama":"COLD ROLLED-SPC270D-0-1.80-None","spek":"SPC270D","maker":"PT.MICS STEEL INDONESIA","density":"7.85","hardness":"0","dim":{"THICKNESS":"1.8"},"sup":[{"s":"PT.MICS STEEL INDONESIA","lead":"","min":""}]},{"id":"I2601419","id_bentuk":"B2000001","id_cat2":"I2000006","nama":"HOT ROLLED-MJSH270C-OP-0-2.60-None","spek":"MJSH270C-OP","maker":"PT.MICS STEEL INDONESIA","density":"7.85","hardness":"0","dim":{"THICKNESS":"2.6"},"sup":[{"s":"PT.MICS STEEL INDONESIA","lead":"","min":""}]},{"id":"I2601421","id_bentuk":"B2000001","id_cat2":"I2000007","nama":"COLD ROLLED-JSC270C-0-0.70-None","spek":"JSC270C","maker":"PT.MICS STEEL INDONESIA","density":"7.85","hardness":"0","dim":{"THICKNESS":"0.7"},"sup":[{"s":"PT.MICS STEEL INDONESIA","lead":"","min":""}]},{"id":"I2601422","id_bentuk":"B2000001","id_cat2":"I2000007","nama":"COLD ROLLED-SPC270CX-0-0.90-None","spek":"SPC270CX","maker":"PT.MICS STEEL INDONESIA","density":"7.85","hardness":"0","dim":{"THICKNESS":"0.9"},"sup":[{"s":"PT.MICS STEEL INDONESIA","lead":"","min":""}]},{"id":"I2601423","id_bentuk":"B2000001","id_cat2":"I2000002","nama":"COPPER-C1100-1/2H-0.30-None","spek":"C1100","maker":"SIAM POONGSAN METAL CO.LTD","density":"8.94","hardness":"1/2H","dim":{"THICKNESS":"0.3"},"sup":[{"s":"SIAM POONGSAN METAL CO.LTD","lead":"","min":""}]},{"id":"I2601424","id_bentuk":"B2000002","id_cat2":"I2000006","nama":"SPH440-0-None-1.80-170-565-HOT ROLLED","spek":"SPH440","maker":"PT.MICS STEEL INDONESIA","density":"7.85","hardness":"0","dim":{"WIDTH":"170","LENGTH":"565","THICKNESS":"1.80"},"sup":[{"s":"PT.MICS STEEL INDONESIA","lead":"","min":""}]},{"id":"I2601425","id_bentuk":"B2000002","id_cat2":"I2000006","nama":"SPH440-0-None-1.80-200-561-HOT ROLLED","spek":"SPH440","maker":"PT.MICS STEEL INDONESIA","density":"7.85","hardness":"0","dim":{"WIDTH":"200","LENGTH":"561","THICKNESS":"1.80"},"sup":[{"s":"PT.MICS STEEL INDONESIA","lead":"","min":""}]},{"id":"I2601426","id_bentuk":"B2000001","id_cat2":"I2000007","nama":"COLD ROLLED-MJSC270C-OD-0-0.70-None","spek":"MJSC270C-OD","maker":"PT.MICS STEEL INDONESIA","density":"7.85","hardness":"0","dim":{"THICKNESS":"0.7"},"sup":[{"s":"PT.MICS STEEL INDONESIA","lead":"","min":""}]},{"id":"I2601427","id_bentuk":"B2000001","id_cat2":"I2000006","nama":"HOT ROLLED-JSH440W-0-2.00-None","spek":"JSH440W","maker":"PT.MICS STEEL INDONESIA","density":"7.85","hardness":"0","dim":{"THICKNESS":"2"},"sup":[{"s":"PT.MICS STEEL INDONESIA","lead":"","min":""}]},{"id":"I2601429","id_bentuk":"B2000002","id_cat2":"I2000006","nama":"SPH440-0-None-2.60-1176-2438-HOT ROLLED","spek":"SPH440","maker":"PT.MICS STEEL INDONESIA","density":"7.85","hardness":"0","dim":{"WIDTH":"1176","LENGTH":"2438","THICKNESS":"2.60"},"sup":[{"s":"PT.MICS STEEL INDONESIA","lead":"","min":""}]},{"id":"I2601431","id_bentuk":"B2000002","id_cat2":"I2000007","nama":"SCGA270D-0-None-1.20-322-1219-COLD ROLLED","spek":"SCGA270D","maker":"PT.MICS STEEL INDONESIA","density":"7.85","hardness":"0","dim":{"WIDTH":"322","LENGTH":"1219","THICKNESS":"1.20"},"sup":[{"s":"PT.MICS STEEL INDONESIA","lead":"","min":""}]},{"id":"I2601432","id_bentuk":"B2000002","id_cat2":"I2000007","nama":"SCGA270D-0-None-1.20-380-370-COLD ROLLED","spek":"SCGA270D","maker":"PT.MICS STEEL INDONESIA","density":"7.85","hardness":"0","dim":{"WIDTH":"380","LENGTH":"370","THICKNESS":"1.20"},"sup":[{"s":"PT.MICS STEEL INDONESIA","lead":"","min":""}]},{"id":"I2601434","id_bentuk":"B2000001","id_cat2":"I2000006","nama":"HOT ROLLED-JSH270C-PO-0-4.50-None","spek":"JSH270C-PO","maker":"PT.MICS STEEL INDONESIA","density":"7.85","hardness":"0","dim":{"THICKNESS":"4.5"},"sup":[{"s":"PT.MICS STEEL INDONESIA","lead":"","min":""}]},{"id":"I2601435","id_bentuk":"B2000001","id_cat2":"I2000006","nama":"HOT ROLLED-SPFH590-P-0-1.60-None","spek":"SPFH590-P","maker":"PT.MICS STEEL INDONESIA","density":"7.85","hardness":"0","dim":{"THICKNESS":"1.6"},"sup":[{"s":"PT.MICS STEEL INDONESIA","lead":"","min":""}]},{"id":"I2601436","id_bentuk":"B2000001","id_cat2":"I2000007","nama":"COLD ROLLED-SPCC-0-0.80-None","spek":"SPCC","maker":"PT.MICS STEEL INDONESIA","density":"7.85","hardness":"0","dim":{"THICKNESS":"0.8"},"sup":[{"s":"PT.MICS STEEL INDONESIA","lead":"","min":""}]},{"id":"I2601437","id_bentuk":"B2000001","id_cat2":"I2000007","nama":"COLD ROLLED-SPCC-0-0.70-None","spek":"SPCC","maker":"PT.MICS STEEL INDONESIA","density":"7.85","hardness":"0","dim":{"THICKNESS":"0.7"},"sup":[{"s":"PT.MICS STEEL INDONESIA","lead":"","min":""}]},{"id":"I2601438","id_bentuk":"B2000001","id_cat2":"I2000006","nama":"HOT ROLLED-JSH370-0-2.90-None","spek":"JSH370","maker":"PT.MICS STEEL INDONESIA","density":"7.85","hardness":"0","dim":{"THICKNESS":"2.9"},"sup":[{"s":"PT.MICS STEEL INDONESIA","lead":"","min":""}]},{"id":"I2601439","id_bentuk":"B2000001","id_cat2":"I2000006","nama":"HOT ROLLED-SAPH310-0-3.20-None","spek":"SAPH310","maker":"PT.MICS STEEL INDONESIA","density":"7.85","hardness":"0","dim":{"THICKNESS":"3.2"},"sup":[{"s":"PT.MICS STEEL INDONESIA","lead":"","min":""}]},{"id":"I2601440","id_bentuk":"B2000001","id_cat2":"I2000006","nama":"HOT ROLLED-SPFH540-0-6.00-None","spek":"SPFH540","maker":"PT.MICS STEEL INDONESIA","density":"7.85","hardness":"0","dim":{"THICKNESS":"6"},"sup":[{"s":"PT.MICS STEEL INDONESIA","lead":"","min":""}]},{"id":"I2601441","id_bentuk":"B2000001","id_cat2":"I2000007","nama":"COLD ROLLED-SECC-0-0.60-None","spek":"SECC","maker":"PT.MICS STEEL INDONESIA","density":"7.85","hardness":"0","dim":{"THICKNESS":"0.6"},"sup":[{"s":"PT.MICS STEEL INDONESIA","lead":"","min":""}]},{"id":"I2601442","id_bentuk":"B2000001","id_cat2":"I2000007","nama":"COLD ROLLED-SPCC-SD-0-2.30-None","spek":"SPCC-SD","maker":"PT.MICS STEEL INDONESIA","density":"7.85","hardness":"0","dim":{"THICKNESS":"2.3"},"sup":[{"s":"PT.MICS STEEL INDONESIA","lead":"","min":""}]},{"id":"I2601443","id_bentuk":"B2000001","id_cat2":"I2000006","nama":"HOT ROLLED-SPH590-0-1.60-None","spek":"SPH590","maker":"PT.MICS STEEL INDONESIA","density":"7.85","hardness":"0","dim":{"THICKNESS":"1.6"},"sup":[{"s":"PT.MICS STEEL INDONESIA","lead":"","min":""}]},{"id":"I2601445","id_bentuk":"B2000002","id_cat2":"I2000006","nama":"SPH440-0-None-2.60-1134-2438-HOT ROLLED","spek":"SPH440","maker":"PT.MICS STEEL INDONESIA","density":"7.85","hardness":"0","dim":{"WIDTH":"1134","LENGTH":"2438","THICKNESS":"2.60"},"sup":[{"s":"PT.MICS STEEL INDONESIA","lead":"","min":""}]},{"id":"I2601446","id_bentuk":"B2000001","id_cat2":"I2000006","nama":"HOT ROLLED-SAPH440-P/O-0-2.00-None","spek":"SAPH440-P/O","maker":"PT.MICS STEEL INDONESIA","density":"7.85","hardness":"0","dim":{"THICKNESS":"2"},"sup":[{"s":"PT.MICS STEEL INDONESIA","lead":"","min":""}]},{"id":"I2601447","id_bentuk":"B2000001","id_cat2":"I2000006","nama":"HOT ROLLED-SAPH440-P/O-0-4.00-None","spek":"SAPH440-P/O","maker":"PT.MICS STEEL INDONESIA","density":"7.85","hardness":"0","dim":{"THICKNESS":"4"},"sup":[{"s":"PT.MICS STEEL INDONESIA","lead":"","min":""}]},{"id":"I2601449","id_bentuk":"B2000001","id_cat2":"I2000006","nama":"HOT ROLLED-SPHC-P/O-0-4.00-None","spek":"SPHC-P/O","maker":"PT.MICS STEEL INDONESIA","density":"7.85","hardness":"0","dim":{"THICKNESS":"4"},"sup":[{"s":"PT.MICS STEEL INDONESIA","lead":"","min":""}]},{"id":"I2601450","id_bentuk":"B2000001","id_cat2":"I2000006","nama":"HOT ROLLED-SPHC-P/O-0-2.00-None","spek":"SPHC-P/O","maker":"PT.MICS STEEL INDONESIA","density":"7.85","hardness":"0","dim":{"THICKNESS":"2"},"sup":[{"s":"PT.MICS STEEL INDONESIA","lead":"","min":""}]},{"id":"I2601451","id_bentuk":"B2000002","id_cat2":"I2000007","nama":"MJSC270D-0-None-1.00-1500-650-COLD ROLLED","spek":"MJSC270D","maker":"PT.MICS STEEL INDONESIA","density":"7.85","hardness":"0","dim":{"WIDTH":"1500","LENGTH":"650","THICKNESS":"1.00"},"sup":[{"s":"PT.MICS STEEL INDONESIA","lead":"","min":""}]},{"id":"I2601452","id_bentuk":"B2000002","id_cat2":"I2000006","nama":"MJSH270C-0-None-2.00-640-780-HOT ROLLED","spek":"MJSH270C","maker":"PT.MICS STEEL INDONESIA","density":"7.85","hardness":"0","dim":{"WIDTH":"640","LENGTH":"780","THICKNESS":"2.00"},"sup":[{"s":"PT.MICS STEEL INDONESIA","lead":"","min":""}]},{"id":"I2601453","id_bentuk":"B2000002","id_cat2":"I2000006","nama":"MJSH270C-0-None-2.30-420-1358-HOT ROLLED","spek":"MJSH270C","maker":"PT.MICS STEEL INDONESIA","density":"7.85","hardness":"0","dim":{"WIDTH":"420","LENGTH":"1358","THICKNESS":"2.30"},"sup":[{"s":"PT.MICS STEEL INDONESIA","lead":"","min":""}]},{"id":"I2601455","id_bentuk":"B2000001","id_cat2":"I2000007","nama":"COLD ROLLED-MJSC440W-OD-0-1.60-None","spek":"MJSC440W-OD","maker":"PT.MICS STEEL INDONESIA","density":"7.85","hardness":"0","dim":{"THICKNESS":"1.6"},"sup":[{"s":"PT.MICS STEEL INDONESIA","lead":"","min":""}]},{"id":"I2601457","id_bentuk":"B2000001","id_cat2":"I2000007","nama":"COLD ROLLED-SPC270-OD-0-1.20-None","spek":"SPC270-OD","maker":"PT.MICS STEEL INDONESIA","density":"7.85","hardness":"0","dim":{"THICKNESS":"1.20"},"sup":[{"s":"PT.MICS STEEL INDONESIA","lead":"","min":""}]},{"id":"I2601458","id_bentuk":"B2000001","id_cat2":"I2000006","nama":"HOT ROLLED-SPHC-P/O-0-1.40-None","spek":"SPHC-P/O","maker":"PT.MICS STEEL INDONESIA","density":"7.85","hardness":"0","dim":{"THICKNESS":"1.40"},"sup":[{"s":"PT.MICS STEEL INDONESIA","lead":"","min":""}]},{"id":"I2601459","id_bentuk":"B2000001","id_cat2":"I2000006","nama":"HOT ROLLED-SPH590-PO-0-4.00-None","spek":"SPH590-PO","maker":"PT.MICS STEEL INDONESIA","density":"7.85","hardness":"0","dim":{"THICKNESS":"4.00"},"sup":[{"s":"PT.MICS STEEL INDONESIA","lead":"","min":""}]},{"id":"I2601462","id_bentuk":"B2000001","id_cat2":"I2000006","nama":"HOT ROLLED-JSH270C-OP-0-1.60-None","spek":"JSH270C-OP","maker":"PT.MICS STEEL INDONESIA","density":"7.85","hardness":"0","dim":{"THICKNESS":"1.60"},"sup":[{"s":"PT.MICS STEEL INDONESIA","lead":"","min":""}]},{"id":"I2601463","id_bentuk":"B2000001","id_cat2":"I2000006","nama":"HOT ROLLED-JSH270C-OP-0-2.00-None","spek":"JSH270C-OP","maker":"PT.MICS STEEL INDONESIA","density":"7.85","hardness":"0","dim":{"THICKNESS":"2.00"},"sup":[{"s":"PT.MICS STEEL INDONESIA","lead":"","min":""}]},{"id":"I2601461","id_bentuk":"B2000001","id_cat2":"I2000003","nama":"PBS-C5210-H-0.60-None","spek":"C5210","maker":"JASA SLITTING","density":"7.85","hardness":"H","dim":{"THICKNESS":"0.60"},"sup":[{"s":"JASA SLITTING","lead":"","min":""}]},{"id":"I2601444","id_bentuk":"B2000001","id_cat2":"I2000004","nama":"SUS-304-2B-1.20-None","spek":"304","maker":"JASA SLITTING","density":"7.85","hardness":"2B","dim":{"THICKNESS":"1.20"},"sup":[{"s":"JASA SLITTING","lead":"","min":""}]},{"id":"I2601389","id_bentuk":"B2000002","id_cat2":"I2000006","nama":"SPHC -0-None-2.30-155-1219-HOT ROLLED","spek":"SPHC ","maker":"PT.MICS STEEL INDONESIA","density":"7.85","hardness":"0","dim":{"THICKNESS":"2.30","WIDTH":"155","LENGTH":"1219"},"sup":[{"s":"PT.MICS STEEL INDONESIA","lead":"","min":""}]},{"id":"I2601388","id_bentuk":"B2000002","id_cat2":"I2000007","nama":"SPCC-0-None-1.20-1219-2438-COLD ROLLED","spek":"SPCC","maker":"PT.MICS STEEL INDONESIA","density":"7.85","hardness":"0","dim":{"THICKNESS":"1.20","WIDTH":"1219","LENGTH":"2438"},"sup":[{"s":"PT.MICS STEEL INDONESIA","lead":"","min":""}]},{"id":"I2601369","id_bentuk":"B2000002","id_cat2":"I2000006","nama":"SPH270C-OD-0-None-2.00-252-1219-HOT ROLLED","spek":"SPH270C-OD","maker":"PT.MICS STEEL INDONESIA","density":"7.85","hardness":"0","dim":{"THICKNESS":"2.00","WIDTH":"252","LENGTH":"1219"},"sup":[{"s":"PT.MICS STEEL INDONESIA","lead":"","min":""}]},{"id":"I2601366","id_bentuk":"B2000002","id_cat2":"I2000007","nama":"SCGA270D-0-None-1.20-270-370-COLD ROLLED","spek":"SCGA270D","maker":"PT.MICS STEEL INDONESIA","density":"7.85","hardness":"0","dim":{"THICKNESS":"1.20","WIDTH":"270","LENGTH":"370"},"sup":[{"s":"PT.MICS STEEL INDONESIA","lead":"","min":""}]},{"id":"I2601364","id_bentuk":"B2000002","id_cat2":"I2000007","nama":"MJSC270D-OC-0-None-1.20-1393-470-COLD ROLLED","spek":"MJSC270D-OC","maker":"PT.MICS STEEL INDONESIA","density":"7.85","hardness":"0","dim":{"THICKNESS":"1.20","WIDTH":"1393","LENGTH":"470"},"sup":[{"s":"PT.MICS STEEL INDONESIA","lead":"","min":""}]},{"id":"I2601363","id_bentuk":"B2000002","id_cat2":"I2000006","nama":"MJSH270C-OP-0-None-1.60-1200-460-HOT ROLLED","spek":"MJSH270C-OP","maker":"PT.MICS STEEL INDONESIA","density":"7.85","hardness":"0","dim":{"THICKNESS":"1.60","WIDTH":"1200","LENGTH":"460"},"sup":[{"s":"PT.MICS STEEL INDONESIA","lead":"","min":""}]},{"id":"I2601326","id_bentuk":"B2000002","id_cat2":"I2000007","nama":"SPC270D-0-None-1.20-175-1219-COLD ROLLED","spek":"SPC270D","maker":"PT.MICS STEEL INDONESIA","density":"7.85","hardness":"0","dim":{"THICKNESS":"1.20","WIDTH":"175","LENGTH":"1219"},"sup":[{"s":"PT.MICS STEEL INDONESIA","lead":"","min":""}]},{"id":"I2601316","id_bentuk":"B2000002","id_cat2":"I2000006","nama":"SAPH440-P-0-None-2.90-315-1219-HOT ROLLED","spek":"SAPH440-P","maker":"PT.MICS STEEL INDONESIA","density":"7.85","hardness":"0","dim":{"THICKNESS":"2.90","WIDTH":"315","LENGTH":"1219"},"sup":[{"s":"PT.MICS STEEL INDONESIA","lead":"","min":""}]},{"id":"I2601300","id_bentuk":"B2000002","id_cat2":"I2000006","nama":"SPH270C-PO-0-None-4.00-1260-2438-HOT ROLLED","spek":"SPH270C-PO","maker":"PT.MICS STEEL INDONESIA","density":"7.85","hardness":"0","dim":{"THICKNESS":"4.00","WIDTH":"1260","LENGTH":"2438"},"sup":[{"s":"PT.MICS STEEL INDONESIA","lead":"","min":""}]},{"id":"I2601280","id_bentuk":"B2000002","id_cat2":"I2000007","nama":"SPC270D-0-None-1.80-165-1219-COLD ROLLED","spek":"SPC270D","maker":"PT.MICS STEEL INDONESIA","density":"7.85","hardness":"0","dim":{"THICKNESS":"1.80","WIDTH":"165","LENGTH":"1219"},"sup":[{"s":"PT.MICS STEEL INDONESIA","lead":"","min":""}]}]').forEach(function (m) {
    if (seed.material.some(function (x) { return x.id === m.id; })) return;
    var sp = seed.spesifikasi.filter(function (x) { return x.id_cat2 === m.id_cat2 && x.nama === m.spek; })[0];
    seed.material.push(Object.assign({negara:'', surface:'I2200013', komp:{}, forecast:'', safety:'', order:'', max:'', aktif:'aktif', id_spek:sp ? sp.id : ''}, m));
    m.sup.forEach(function (x) { if (x.s && seed.supplier.indexOf(x.s) < 0) seed.supplier.push(x.s); });
  });
  /* Material yang hanya disebut NAMA-nya di data contoh Penawaran, Penawaran Slitting, Inquiry, SPK, SPK Slitting, Pricelist lama (seed_sales.js).
     ID MOCKUP I2690002 dst. (bukan ID database; keputusan user 2026-12-10, sementara) dan ditandai contoh:true. Spek, hardness, dimensi diurai dari nama;
     density = contoh material lain dengan alloy sama. Ganti dengan ID asli ms_inventory_category3 bila sudah tersedia. */
  JSON.parse('[{"id":"I2690002","id_bentuk":"B2000001","id_cat2":"I2000005","nama":"AL-A1050-H14-2.0-None","spek":"A1050","maker":"PT. HALIM INTI CEMERLANG","density":"2.70","hardness":"H14","dim":{"THICKNESS":"2.0"},"sup":[{"s":"PT. HALIM INTI CEMERLANG","lead":"","min":""}],"contoh":true},{"id":"I2690003","id_bentuk":"B2000001","id_cat2":"I2000001","nama":"BSR-C2680-1/2H-0.50-None","spek":"C2680","maker":"JASA SLITTING","density":"8.47","hardness":"1/2H","dim":{"THICKNESS":"0.50"},"sup":[{"s":"JASA SLITTING","lead":"","min":""}],"contoh":true},{"id":"I2690004","id_bentuk":"B2000001","id_cat2":"I2000001","nama":"BSR-C2680-1/2H-0.80","spek":"C2680","maker":"SIAM POONGSAN METAL CO.LTD","density":"8.47","hardness":"1/2H","dim":{"THICKNESS":"0.80"},"sup":[{"s":"SIAM POONGSAN METAL CO.LTD","lead":"","min":""}],"contoh":true},{"id":"I2690005","id_bentuk":"B2000001","id_cat2":"I2000001","nama":"BSR-C2680-1/2H-0.80-None","spek":"C2680","maker":"JASA SLITTING","density":"8.47","hardness":"1/2H","dim":{"THICKNESS":"0.80"},"sup":[{"s":"JASA SLITTING","lead":"","min":""}],"contoh":true},{"id":"I2690006","id_bentuk":"B2000001","id_cat2":"I2000001","nama":"BSR-C2680-1/2H-0.80-Tin Plating","spek":"C2680","maker":"","density":"8.47","hardness":"1/2H","dim":{"THICKNESS":"0.80"},"sup":[],"contoh":true},{"id":"I2690007","id_bentuk":"B2000001","id_cat2":"I2000001","nama":"BSR-C2680-1/2H-1.00","spek":"C2680","maker":"","density":"8.47","hardness":"1/2H","dim":{"THICKNESS":"1.00"},"sup":[],"contoh":true},{"id":"I2690008","id_bentuk":"B2000001","id_cat2":"I2000001","nama":"BSR-C2680-1/2H-1.20","spek":"C2680","maker":"","density":"8.47","hardness":"1/2H","dim":{"THICKNESS":"1.20"},"sup":[],"contoh":true},{"id":"I2690009","id_bentuk":"B2000001","id_cat2":"I2000001","nama":"BSR-C2680-1/2H-2.25","spek":"C2680","maker":"","density":"8.47","hardness":"1/2H","dim":{"THICKNESS":"2.25"},"sup":[],"contoh":true},{"id":"I2690010","id_bentuk":"B2000001","id_cat2":"I2000001","nama":"BSR-C2680-1/4H-1.20","spek":"C2680","maker":"","density":"8.47","hardness":"1/4H","dim":{"THICKNESS":"1.20"},"sup":[],"contoh":true},{"id":"I2690011","id_bentuk":"B2000001","id_cat2":"I2000001","nama":"BSR-C2680-1/4H-1.60","spek":"C2680","maker":"","density":"8.47","hardness":"1/4H","dim":{"THICKNESS":"1.60"},"sup":[],"contoh":true},{"id":"I2690012","id_bentuk":"B2000001","id_cat2":"I2000001","nama":"BSR-C2680-EH-2.20","spek":"C2680","maker":"","density":"8.47","hardness":"EH","dim":{"THICKNESS":"2.20"},"sup":[],"contoh":true},{"id":"I2690013","id_bentuk":"B2000001","id_cat2":"I2000001","nama":"BSR-C2680-EH-2.80","spek":"C2680","maker":"","density":"8.47","hardness":"EH","dim":{"THICKNESS":"2.80"},"sup":[],"contoh":true},{"id":"I2690014","id_bentuk":"B2000001","id_cat2":"I2000001","nama":"BSR-KUNINGAN-0-0.5-None","spek":"KUNINGAN","maker":"JASA SLITTING","density":"8.47","hardness":"0","dim":{"THICKNESS":"0.5"},"sup":[{"s":"JASA SLITTING","lead":"","min":""}],"contoh":true},{"id":"I2690015","id_bentuk":"B2000001","id_cat2":"I2000001","nama":"BSR-KUNINGAN-0-0.6-None","spek":"KUNINGAN","maker":"JASA SLITTING","density":"8.47","hardness":"0","dim":{"THICKNESS":"0.6"},"sup":[{"s":"JASA SLITTING","lead":"","min":""}],"contoh":true},{"id":"I2690016","id_bentuk":"B2000001","id_cat2":"I2000007","nama":"COLD ROLLED-JSC270C-0-1.00-None","spek":"JSC270C","maker":"PT.MICS STEEL INDONESIA","density":"7.85","hardness":"0","dim":{"THICKNESS":"1.00"},"sup":[{"s":"PT.MICS STEEL INDONESIA","lead":"","min":""}],"contoh":true},{"id":"I2690017","id_bentuk":"B2000001","id_cat2":"I2000007","nama":"COLD ROLLED-JSC440WN-0-1.40-None","spek":"JSC440WN","maker":"PT.MICS STEEL INDONESIA","density":"7.85","hardness":"0","dim":{"THICKNESS":"1.40"},"sup":[{"s":"PT.MICS STEEL INDONESIA","lead":"","min":""}],"contoh":true},{"id":"I2690018","id_bentuk":"B2000001","id_cat2":"I2000007","nama":"COLD ROLLED-JSC590RN-0-1.20-None","spek":"JSC590RN","maker":"PT.MICS STEEL INDONESIA","density":"7.85","hardness":"0","dim":{"THICKNESS":"1.20"},"sup":[{"s":"PT.MICS STEEL INDONESIA","lead":"","min":""}],"contoh":true},{"id":"I2690019","id_bentuk":"B2000001","id_cat2":"I2000007","nama":"COLD ROLLED-MJSC270C-OD-0-1.20-None","spek":"MJSC270C-OD","maker":"PT.MICS STEEL INDONESIA","density":"7.85","hardness":"0","dim":{"THICKNESS":"1.20"},"sup":[{"s":"PT.MICS STEEL INDONESIA","lead":"","min":""}],"contoh":true},{"id":"I2690020","id_bentuk":"B2000001","id_cat2":"I2000007","nama":"COLD ROLLED-MJSC270D-OD-0-0.65-None","spek":"MJSC270D-OD","maker":"PT.MICS STEEL INDONESIA","density":"7.85","hardness":"0","dim":{"THICKNESS":"0.65"},"sup":[{"s":"PT.MICS STEEL INDONESIA","lead":"","min":""}],"contoh":true},{"id":"I2690021","id_bentuk":"B2000001","id_cat2":"I2000007","nama":"COLD ROLLED-MJSC440W-OD-0-1.40-None","spek":"MJSC440W-OD","maker":"PT.MICS STEEL INDONESIA","density":"7.85","hardness":"0","dim":{"THICKNESS":"1.40"},"sup":[{"s":"PT.MICS STEEL INDONESIA","lead":"","min":""}],"contoh":true},{"id":"I2690022","id_bentuk":"B2000001","id_cat2":"I2000007","nama":"COLD ROLLED-MJSC590R-OD-0-1.20-None","spek":"MJSC590R-OD","maker":"PT.MICS STEEL INDONESIA","density":"7.85","hardness":"0","dim":{"THICKNESS":"1.20"},"sup":[{"s":"PT.MICS STEEL INDONESIA","lead":"","min":""}],"contoh":true},{"id":"I2690023","id_bentuk":"B2000001","id_cat2":"I2000007","nama":"COLD ROLLED-SGCC-0-0.80","spek":"SGCC","maker":"","density":"7.85","hardness":"0","dim":{"THICKNESS":"0.80"},"sup":[],"contoh":true},{"id":"I2690024","id_bentuk":"B2000001","id_cat2":"I2000007","nama":"COLD ROLLED-SPC270CX-0-1.00-None","spek":"SPC270CX","maker":"PT.MICS STEEL INDONESIA","density":"7.85","hardness":"0","dim":{"THICKNESS":"1.00"},"sup":[{"s":"PT.MICS STEEL INDONESIA","lead":"","min":""}],"contoh":true},{"id":"I2690025","id_bentuk":"B2000001","id_cat2":"I2000007","nama":"COLD ROLLED-SPCC-SD-0-0.80","spek":"SPCC-SD","maker":"","density":"7.85","hardness":"0","dim":{"THICKNESS":"0.80"},"sup":[],"contoh":true},{"id":"I2690026","id_bentuk":"B2000001","id_cat2":"I2000007","nama":"COLD ROLLED-SPCC-SD-0-1.00","spek":"SPCC-SD","maker":"","density":"7.85","hardness":"0","dim":{"THICKNESS":"1.00"},"sup":[],"contoh":true},{"id":"I2690027","id_bentuk":"B2000001","id_cat2":"I2000007","nama":"COLD ROLLED-SPCC-SD-0-1.00-None","spek":"SPCC-SD","maker":"JASA SLITTING","density":"7.85","hardness":"0","dim":{"THICKNESS":"1.00"},"sup":[{"s":"JASA SLITTING","lead":"","min":""}],"contoh":true},{"id":"I2690028","id_bentuk":"B2000001","id_cat2":"I2000007","nama":"COLD ROLLED-SPCC-SD-0-1.20","spek":"SPCC-SD","maker":"","density":"7.85","hardness":"0","dim":{"THICKNESS":"1.20"},"sup":[],"contoh":true},{"id":"I2690029","id_bentuk":"B2000001","id_cat2":"I2000007","nama":"COLD ROLLED-SPCC-SD-0-1.6-None","spek":"SPCC-SD","maker":"JASA SLITTING","density":"7.85","hardness":"0","dim":{"THICKNESS":"1.6"},"sup":[{"s":"JASA SLITTING","lead":"","min":""}],"contoh":true},{"id":"I2690030","id_bentuk":"B2000001","id_cat2":"I2000007","nama":"COLD ROLLED-SPCC-SD-0-1.60","spek":"SPCC-SD","maker":"","density":"7.85","hardness":"0","dim":{"THICKNESS":"1.60"},"sup":[],"contoh":true},{"id":"I2690031","id_bentuk":"B2000001","id_cat2":"I2000007","nama":"COLD ROLLED-SPCC-SD-0-2.00","spek":"SPCC-SD","maker":"","density":"7.85","hardness":"0","dim":{"THICKNESS":"2.00"},"sup":[],"contoh":true},{"id":"I2690032","id_bentuk":"B2000001","id_cat2":"I2000007","nama":"COLD ROLLED-SPCC-SD-0-2.30","spek":"SPCC-SD","maker":"","density":"7.85","hardness":"0","dim":{"THICKNESS":"2.30"},"sup":[],"contoh":true},{"id":"I2690033","id_bentuk":"B2000001","id_cat2":"I2000002","nama":"COPPER-C1100-0-0.50","spek":"C1100","maker":"","density":"8.94","hardness":"0","dim":{"THICKNESS":"0.50"},"sup":[],"contoh":true},{"id":"I2690034","id_bentuk":"B2000001","id_cat2":"I2000002","nama":"COPPER-C1100-0-0.60","spek":"C1100","maker":"","density":"8.94","hardness":"0","dim":{"THICKNESS":"0.60"},"sup":[],"contoh":true},{"id":"I2690035","id_bentuk":"B2000001","id_cat2":"I2000002","nama":"COPPER-C1100-1/2H-0.64-Ag Plating","spek":"C1100","maker":"","density":"8.94","hardness":"1/2H","dim":{"THICKNESS":"0.64"},"sup":[],"contoh":true},{"id":"I2690036","id_bentuk":"B2000001","id_cat2":"I2000002","nama":"COPPER-C1100-1/2H-0.80","spek":"C1100","maker":"SIAM POONGSAN METAL CO.LTD","density":"8.94","hardness":"1/2H","dim":{"THICKNESS":"0.80"},"sup":[{"s":"SIAM POONGSAN METAL CO.LTD","lead":"","min":""}],"contoh":true},{"id":"I2690037","id_bentuk":"B2000001","id_cat2":"I2000002","nama":"COPPER-C1100-1/2H-1.5-None","spek":"C1100","maker":"JEIL INDUSTRIAL CO.LTD","density":"8.94","hardness":"1/2H","dim":{"THICKNESS":"1.5"},"sup":[{"s":"JEIL INDUSTRIAL CO.LTD","lead":"","min":""}],"contoh":true},{"id":"I2690038","id_bentuk":"B2000001","id_cat2":"I2000002","nama":"COPPER-C1100-1/2H-1.50","spek":"C1100","maker":"SIAM POONGSAN METAL CO.LTD","density":"8.94","hardness":"1/2H","dim":{"THICKNESS":"1.50"},"sup":[{"s":"SIAM POONGSAN METAL CO.LTD","lead":"","min":""}],"contoh":true},{"id":"I2690039","id_bentuk":"B2000001","id_cat2":"I2000002","nama":"COPPER-C1100-1/4H-1.00","spek":"C1100","maker":"","density":"8.94","hardness":"1/4H","dim":{"THICKNESS":"1.00"},"sup":[],"contoh":true},{"id":"I2690040","id_bentuk":"B2000002","id_cat2":"I2000007","nama":"GALVANIL-0-None-1.20-1219-3000-COLD ROLLED","spek":"GALVANIL","maker":"PT.MICS STEEL INDONESIA","density":"7.85","hardness":"0","dim":{"WIDTH":"1219","LENGTH":"3000","THICKNESS":"1.20"},"sup":[{"s":"PT.MICS STEEL INDONESIA","lead":"","min":""}],"contoh":true},{"id":"I2690041","id_bentuk":"B2000001","id_cat2":"I2000006","nama":"HOT ROLLED-JSH590RN-P-0-2.00-None","spek":"JSH590RN-P","maker":"PT.MICS STEEL INDONESIA","density":"7.85","hardness":"0","dim":{"THICKNESS":"2.00"},"sup":[{"s":"PT.MICS STEEL INDONESIA","lead":"","min":""}],"contoh":true},{"id":"I2690042","id_bentuk":"B2000001","id_cat2":"I2000006","nama":"HOT ROLLED-JSH590RN-P-0-2.60-None","spek":"JSH590RN-P","maker":"PT.MICS STEEL INDONESIA","density":"7.85","hardness":"0","dim":{"THICKNESS":"2.60"},"sup":[{"s":"PT.MICS STEEL INDONESIA","lead":"","min":""}],"contoh":true},{"id":"I2690043","id_bentuk":"B2000001","id_cat2":"I2000006","nama":"HOT ROLLED-MJSH270C-OP-0-3.20-None","spek":"MJSH270C-OP","maker":"PT.MICS STEEL INDONESIA","density":"7.85","hardness":"0","dim":{"THICKNESS":"3.20"},"sup":[{"s":"PT.MICS STEEL INDONESIA","lead":"","min":""}],"contoh":true},{"id":"I2690044","id_bentuk":"B2000001","id_cat2":"I2000006","nama":"HOT ROLLED-MJSH440W-OP-0-1.80-None","spek":"MJSH440W-OP","maker":"PT.MICS STEEL INDONESIA","density":"7.85","hardness":"0","dim":{"THICKNESS":"1.80"},"sup":[{"s":"PT.MICS STEEL INDONESIA","lead":"","min":""}],"contoh":true},{"id":"I2690045","id_bentuk":"B2000001","id_cat2":"I2000006","nama":"HOT ROLLED-MJSH440W-OP-0-2.00-None","spek":"MJSH440W-OP","maker":"PT.MICS STEEL INDONESIA","density":"7.85","hardness":"0","dim":{"THICKNESS":"2.00"},"sup":[{"s":"PT.MICS STEEL INDONESIA","lead":"","min":""}],"contoh":true},{"id":"I2690046","id_bentuk":"B2000001","id_cat2":"I2000006","nama":"HOT ROLLED-MJSH590R-OP-0-2.00-None","spek":"MJSH590R-OP","maker":"PT.MICS STEEL INDONESIA","density":"7.85","hardness":"0","dim":{"THICKNESS":"2.00"},"sup":[{"s":"PT.MICS STEEL INDONESIA","lead":"","min":""}],"contoh":true},{"id":"I2690047","id_bentuk":"B2000001","id_cat2":"I2000006","nama":"HOT ROLLED-MJSH590R-OP-0-2.30-None","spek":"MJSH590R-OP","maker":"PT.MICS STEEL INDONESIA","density":"7.85","hardness":"0","dim":{"THICKNESS":"2.30"},"sup":[{"s":"PT.MICS STEEL INDONESIA","lead":"","min":""}],"contoh":true},{"id":"I2690048","id_bentuk":"B2000001","id_cat2":"I2000006","nama":"HOT ROLLED-S60CM-0-0.40","spek":"S60CM","maker":"","density":"7.85","hardness":"0","dim":{"THICKNESS":"0.40"},"sup":[],"contoh":true},{"id":"I2690049","id_bentuk":"B2000001","id_cat2":"I2000006","nama":"HOT ROLLED-SAPH-440-0-2.00","spek":"SAPH-440","maker":"","density":"7.85","hardness":"0","dim":{"THICKNESS":"2.00"},"sup":[],"contoh":true},{"id":"I2690050","id_bentuk":"B2000001","id_cat2":"I2000006","nama":"HOT ROLLED-SPH440-OD-0-2.0-None","spek":"SPH440-OD","maker":"PT.MICS STEEL INDONESIA","density":"7.85","hardness":"0","dim":{"THICKNESS":"2.0"},"sup":[{"s":"PT.MICS STEEL INDONESIA","lead":"","min":""}],"contoh":true},{"id":"I2690051","id_bentuk":"B2000001","id_cat2":"I2000006","nama":"HOT ROLLED-SPHC-PO-0-1.60","spek":"SPHC-PO","maker":"PT.MICS STEEL INDONESIA","density":"7.85","hardness":"0","dim":{"THICKNESS":"1.60"},"sup":[{"s":"PT.MICS STEEL INDONESIA","lead":"","min":""}],"contoh":true},{"id":"I2690052","id_bentuk":"B2000001","id_cat2":"I2000006","nama":"HOT ROLLED-SPHC-PO-0-3.20","spek":"SPHC-PO","maker":"","density":"7.85","hardness":"0","dim":{"THICKNESS":"3.20"},"sup":[],"contoh":true},{"id":"I2690053","id_bentuk":"B2000001","id_cat2":"I2000006","nama":"HOT ROLLED-SVNBR-0-0.57-None","spek":"SVNBR","maker":"JASA SLITTING","density":"7.85","hardness":"0","dim":{"THICKNESS":"0.57"},"sup":[{"s":"JASA SLITTING","lead":"","min":""}],"contoh":true},{"id":"I2690054","id_bentuk":"B2000001","id_cat2":"I2000003","nama":"PBS-C5191-1/2H-0.35-None","spek":"C5191","maker":"JASA SLITTING","density":"8.8","hardness":"1/2H","dim":{"THICKNESS":"0.35"},"sup":[{"s":"JASA SLITTING","lead":"","min":""}],"contoh":true},{"id":"I2690055","id_bentuk":"B2000002","id_cat2":"I2000007","nama":"SCGA270C-45-0-None-1.40-169-413-COLD ROLLED","spek":"SCGA270C-45","maker":"PT.MICS STEEL INDONESIA","density":"7.85","hardness":"0","dim":{"WIDTH":"169","LENGTH":"413","THICKNESS":"1.40"},"sup":[{"s":"PT.MICS STEEL INDONESIA","lead":"","min":""}],"contoh":true},{"id":"I2690056","id_bentuk":"B2000002","id_cat2":"I2000007","nama":"SCGA270CX-45-0-None-1.00-1205-276-COLD ROLLED","spek":"SCGA270CX-45","maker":"PT.MICS STEEL INDONESIA","density":"7.85","hardness":"0","dim":{"WIDTH":"1205","LENGTH":"276","THICKNESS":"1.00"},"sup":[{"s":"PT.MICS STEEL INDONESIA","lead":"","min":""}],"contoh":true},{"id":"I2690057","id_bentuk":"B2000002","id_cat2":"I2000007","nama":"SCGA270CX-45-0-None-1.00-1205-285-COLD ROLLED","spek":"SCGA270CX-45","maker":"PT.MICS STEEL INDONESIA","density":"7.85","hardness":"0","dim":{"WIDTH":"1205","LENGTH":"285","THICKNESS":"1.00"},"sup":[{"s":"PT.MICS STEEL INDONESIA","lead":"","min":""}],"contoh":true},{"id":"I2690058","id_bentuk":"B2000002","id_cat2":"I2000007","nama":"SCGA270CX-45-0-None-1.20-255-1115-COLD ROLLED","spek":"SCGA270CX-45","maker":"PT.MICS STEEL INDONESIA","density":"7.85","hardness":"0","dim":{"WIDTH":"255","LENGTH":"1115","THICKNESS":"1.20"},"sup":[{"s":"PT.MICS STEEL INDONESIA","lead":"","min":""}],"contoh":true},{"id":"I2690059","id_bentuk":"B2000002","id_cat2":"I2000007","nama":"SCGA270CX-45-0-None-1.20-260-1150-COLD ROLLED","spek":"SCGA270CX-45","maker":"PT.MICS STEEL INDONESIA","density":"7.85","hardness":"0","dim":{"WIDTH":"260","LENGTH":"1150","THICKNESS":"1.20"},"sup":[{"s":"PT.MICS STEEL INDONESIA","lead":"","min":""}],"contoh":true},{"id":"I2690060","id_bentuk":"B2000002","id_cat2":"I2000007","nama":"SPC270C-0-None-0.70-180-1148-COLD ROLLED","spek":"SPC270C","maker":"PT.MICS STEEL INDONESIA","density":"7.85","hardness":"0","dim":{"WIDTH":"180","LENGTH":"1148","THICKNESS":"0.70"},"sup":[{"s":"PT.MICS STEEL INDONESIA","lead":"","min":""}],"contoh":true},{"id":"I2690061","id_bentuk":"B2000002","id_cat2":"I2000007","nama":"SPC270C-0-None-0.80-380-1730-COLD ROLLED","spek":"SPC270C","maker":"PT.MICS STEEL INDONESIA","density":"7.85","hardness":"0","dim":{"WIDTH":"380","LENGTH":"1730","THICKNESS":"0.80"},"sup":[{"s":"PT.MICS STEEL INDONESIA","lead":"","min":""}],"contoh":true},{"id":"I2690062","id_bentuk":"B2000002","id_cat2":"I2000007","nama":"SPC270C-0-None-1.00-780-1540-COLD ROLLED","spek":"SPC270C","maker":"PT.MICS STEEL INDONESIA","density":"7.85","hardness":"0","dim":{"WIDTH":"780","LENGTH":"1540","THICKNESS":"1.00"},"sup":[{"s":"PT.MICS STEEL INDONESIA","lead":"","min":""}],"contoh":true},{"id":"I2690063","id_bentuk":"B2000002","id_cat2":"I2000007","nama":"SPC440-0-None-1.00-1080-269-COLD ROLLED","spek":"SPC440","maker":"PT.MICS STEEL INDONESIA","density":"7.85","hardness":"0","dim":{"WIDTH":"1080","LENGTH":"269","THICKNESS":"1.00"},"sup":[{"s":"PT.MICS STEEL INDONESIA","lead":"","min":""}],"contoh":true},{"id":"I2690064","id_bentuk":"B2000002","id_cat2":"I2000007","nama":"SPC440X-0-None-1.20-375-830-COLD ROLLED","spek":"SPC440X","maker":"PT.MICS STEEL INDONESIA","density":"7.85","hardness":"0","dim":{"WIDTH":"375","LENGTH":"830","THICKNESS":"1.20"},"sup":[{"s":"PT.MICS STEEL INDONESIA","lead":"","min":""}],"contoh":true},{"id":"I2690065","id_bentuk":"B2000002","id_cat2":"I2000006","nama":"SPH270C-OD-0-None-1.80-332-1219-HOT ROLLED","spek":"SPH270C-OD","maker":"PT.MICS STEEL INDONESIA","density":"7.85","hardness":"0","dim":{"WIDTH":"332","LENGTH":"1219","THICKNESS":"1.80"},"sup":[{"s":"PT.MICS STEEL INDONESIA","lead":"","min":""}],"contoh":true},{"id":"I2690066","id_bentuk":"B2000002","id_cat2":"I2000006","nama":"SPH270C-OD-0-None-1.80-340-610-HOT ROLLED","spek":"SPH270C-OD","maker":"PT.MICS STEEL INDONESIA","density":"7.85","hardness":"0","dim":{"WIDTH":"340","LENGTH":"610","THICKNESS":"1.80"},"sup":[{"s":"PT.MICS STEEL INDONESIA","lead":"","min":""}],"contoh":true},{"id":"I2690067","id_bentuk":"B2000002","id_cat2":"I2000006","nama":"SPH270C-OD-0-None-2.00-165-610-HOT ROLLED","spek":"SPH270C-OD","maker":"PT.MICS STEEL INDONESIA","density":"7.85","hardness":"0","dim":{"WIDTH":"165","LENGTH":"610","THICKNESS":"2.00"},"sup":[{"s":"PT.MICS STEEL INDONESIA","lead":"","min":""}],"contoh":true},{"id":"I2690068","id_bentuk":"B2000002","id_cat2":"I2000006","nama":"SPH270C-OD-0-None-3.20-320-1219-HOT ROLLED","spek":"SPH270C-OD","maker":"PT.MICS STEEL INDONESIA","density":"7.85","hardness":"0","dim":{"WIDTH":"320","LENGTH":"1219","THICKNESS":"3.20"},"sup":[{"s":"PT.MICS STEEL INDONESIA","lead":"","min":""}],"contoh":true},{"id":"I2690069","id_bentuk":"B2000001","id_cat2":"I2000004","nama":"SUS-301-3/4H-0.20","spek":"301","maker":"","density":"7.93","hardness":"3/4H","dim":{"THICKNESS":"0.20"},"sup":[],"contoh":true},{"id":"I2690070","id_bentuk":"B2000001","id_cat2":"I2000004","nama":"SUS-301-3/4H-0.40","spek":"301","maker":"","density":"7.93","hardness":"3/4H","dim":{"THICKNESS":"0.40"},"sup":[],"contoh":true},{"id":"I2690071","id_bentuk":"B2000001","id_cat2":"I2000004","nama":"SUS-301-3/4H-0.50","spek":"301","maker":"WALSIN PRECISION TECHNOLOGY SDN BHD","density":"7.93","hardness":"3/4H","dim":{"THICKNESS":"0.50"},"sup":[{"s":"WALSIN PRECISION TECHNOLOGY SDN BHD","lead":"","min":""}],"contoh":true},{"id":"I2690072","id_bentuk":"B2000001","id_cat2":"I2000004","nama":"SUS-301-3/4H-0.60","spek":"301","maker":"","density":"7.93","hardness":"3/4H","dim":{"THICKNESS":"0.60"},"sup":[],"contoh":true},{"id":"I2690073","id_bentuk":"B2000001","id_cat2":"I2000004","nama":"SUS-301-3/4H-0.70-BA","spek":"301","maker":"","density":"7.93","hardness":"3/4H","dim":{"THICKNESS":"0.70"},"sup":[],"contoh":true},{"id":"I2690074","id_bentuk":"B2000001","id_cat2":"I2000004","nama":"SUS-301-H-0.30","spek":"301","maker":"","density":"7.93","hardness":"H","dim":{"THICKNESS":"0.30"},"sup":[],"contoh":true},{"id":"I2690075","id_bentuk":"B2000001","id_cat2":"I2000004","nama":"SUS-304-0-1.50-BA","spek":"304","maker":"","density":"7.93","hardness":"0","dim":{"THICKNESS":"1.50"},"sup":[],"contoh":true},{"id":"I2690076","id_bentuk":"B2000001","id_cat2":"I2000004","nama":"SUS-310S-0-1.00-2B","spek":"310S","maker":"JEIL INDUSTRIAL CO.LTD","density":"7.89","hardness":"0","dim":{"THICKNESS":"1.00"},"sup":[{"s":"JEIL INDUSTRIAL CO.LTD","lead":"","min":""}],"contoh":true},{"id":"I2690077","id_bentuk":"B2000001","id_cat2":"I2000004","nama":"SUS-430-0-0.25","spek":"430","maker":"","density":"7.93","hardness":"0","dim":{"THICKNESS":"0.25"},"sup":[],"contoh":true},{"id":"I2690078","id_bentuk":"B2000001","id_cat2":"I2000004","nama":"SUS-430-0-0.40-BA","spek":"430","maker":"JASA SLITTING","density":"7.7","hardness":"0","dim":{"THICKNESS":"0.40"},"sup":[{"s":"JASA SLITTING","lead":"","min":""}],"contoh":true},{"id":"I2690079","id_bentuk":"B2000001","id_cat2":"I2000004","nama":"SUS-430-0-0.40-None","spek":"430","maker":"JASA SLITTING","density":"7.93","hardness":"0","dim":{"THICKNESS":"0.40"},"sup":[{"s":"JASA SLITTING","lead":"","min":""}],"contoh":true},{"id":"I2690080","id_bentuk":"B2000001","id_cat2":"I2000004","nama":"SUS-430-0-1.50-Mirror","spek":"430","maker":"","density":"7.93","hardness":"0","dim":{"THICKNESS":"1.50"},"sup":[],"contoh":true}]').forEach(function (m) {
    if (seed.material.some(function (x) { return x.id === m.id; })) return;
    var sp = seed.spesifikasi.filter(function (x) { return x.id_cat2 === m.id_cat2 && x.nama === m.spek; })[0];
    seed.material.push(Object.assign({negara:'', surface:'I2200013', komp:{}, forecast:'', safety:'', order:'', max:'', aktif:'aktif', id_spek:sp ? sp.id : ''}, m));
    m.sup.forEach(function (x) { if (x.s && seed.supplier.indexOf(x.s) < 0) seed.supplier.push(x.s); });
  });
  /* Master HS Code (modul hscode: tabel hscode, hscode_origin, hscode_bm_origin, hscode_requirement, countries) dan
     Master Forwarding Cost (modul master_forwarding_cost: tabel master_forwarding_cost).
     Ditambahkan SESUDAH persistRestore agar data mockup yang sudah tersimpan di browser tidak ikut ter-reset.
     Kode HS dan tarif di bawah adalah DATA CONTOH; isi sesuai BTKI yang berlaku. */
  if (!seed.countries) seed.countries = [
    {id:1, country_code:'CHN', name:'China'}, {id:2, country_code:'JPN', name:'Japan'}, {id:3, country_code:'KOR', name:'Korea, Republic of'},
    {id:4, country_code:'THA', name:'Thailand'}, {id:5, country_code:'MYS', name:'Malaysia'}, {id:6, country_code:'TWN', name:'Taiwan'},
    {id:7, country_code:'VNM', name:'Viet Nam'}, {id:8, country_code:'IND', name:'India'}, {id:9, country_code:'AUS', name:'Australia'}, {id:10, country_code:'SGP', name:'Singapore'}
  ];
  function hsRow(n, local, desc, type, mfn, origins) {
    return {id:'HSC26-' + String(n).padStart(5, '0'), local_code:local, origin_code:local.slice(0, 7), description:desc, brand:type, lartas:'', ls:'N',
      bm_mfn:mfn, ppn:'Y', ppn_rate:11, ppn_bm:0, pph_api:2.5, pph_napi:7.5, cukai:'', unit_cukai:'kg', uom:'KGS', kuota_internal:'',
      bmad:0, unit_bmad:'percent', bmtp:'', unit_bmtp:'percent', bm_im:'', bk:'', dana_sawit:'', dhe_sda:'', status:'1',
      origins:origins, req:[], modified_at:'2026-12-10 09:00:00'};
  }
  if (!seed.hs) seed.hs = [
    hsRow(1, '7409.11.00', 'Pelat, lembaran dan strip tembaga murni, dalam gulungan', 'Copper Strip', 5, [{origin_id:3, details:[{bm_name:'AKFTA', bm_value:0, bm_document:'Form AK'}]}, {origin_id:2, details:[{bm_name:'IJEPA', bm_value:0, bm_document:'Form IJEPA'}]}]),
    hsRow(2, '7409.21.00', 'Pelat, lembaran dan strip paduan tembaga-seng (kuningan), dalam gulungan', 'Brass Strip', 5, [{origin_id:4, details:[{bm_name:'ATIGA', bm_value:0, bm_document:'Form D'}]}]),
    hsRow(3, '7409.31.00', 'Pelat, lembaran dan strip paduan tembaga-timah (perunggu), dalam gulungan', 'Phosphor Bronze Strip', 5, [{origin_id:4, details:[{bm_name:'ATIGA', bm_value:0, bm_document:'Form D'}]}]),
    hsRow(4, '7220.20.90', 'Produk canai datar baja tahan karat, lebar < 600 mm, canai dingin', 'Stainless Steel Strip', 10, [{origin_id:5, details:[{bm_name:'ATIGA', bm_value:0, bm_document:'Form D'}]}, {origin_id:1, details:[{bm_name:'ACFTA', bm_value:5, bm_document:'Form E'}]}]),
    hsRow(5, '7606.11.00', 'Pelat, lembaran dan strip aluminium tidak dipadu, segi empat', 'Aluminium Strip', 10, []),
    hsRow(6, '7208.39.90', 'Produk canai datar besi/baja bukan paduan, canai panas, dalam gulungan', 'Hot Rolled Coil', 12.5, [{origin_id:3, details:[{bm_name:'AKFTA', bm_value:5, bm_document:'Form AK'}]}]),
    hsRow(7, '7209.17.00', 'Produk canai datar besi/baja bukan paduan, canai dingin, dalam gulungan', 'Cold Rolled Coil', 12.5, [{origin_id:3, details:[{bm_name:'AKFTA', bm_value:5, bm_document:'Form AK'}]}])
  ];
  if (!seed.fwdcost) seed.fwdcost = [
    {id:1, tipe:'import', value_cost:200, remark:'PO Material Import (dipakai ROS)', create_by:'Admin', create_date:'2026-12-01 08:00:00', update_date:'2026-12-01 08:00:00', is_delete:'0'},
    {id:2, tipe:'lokal', value_cost:300, remark:'PO Material Lokal', create_by:'Admin', create_date:'2026-12-01 08:00:00', update_date:'2026-12-01 08:00:00', is_delete:'0'}
  ];
  /* HS Code bawaan data contoh, ditebak dari nama material. Hanya dipakai bila material belum pernah diisi HS Code-nya (undefined). */
  (seed.material || []).forEach(function (m) {
    if (m.id_spek || !m.spek) return;
    var nm = String(m.spek).trim().toUpperCase(), sp = seed.spesifikasi.filter(function (x) { return x.id_cat2 === m.id_cat2 && x.nama.toUpperCase() === nm; })[0];
    if (!sp) { var n = seed.spesifikasi.reduce(function (a, x) { return Math.max(a, parseInt(x.id.slice(3), 10) || 0); }, 0) + 1; sp = {id:'I20' + String(n).padStart(5, '0'), id_cat2:m.id_cat2, nama:nm, aktif:'aktif'}; seed.spesifikasi.push(sp); }
    m.id_spek = sp.id;
  });
  var HS_GUESS = [[/NICKEL SILVER/, ''], [/^(ROLL )?(BSR|BRASS)/, '7409.21.00'], [/^(ROLL )?(PBS|BRONZE)/, '7409.31.00'], [/^(ROLL )?COPPER|C1100/, '7409.11.00'], [/SUS|STAINLESS/, '7220.20.90'], [/^(ROLL )?AL-|ALUMINIUM/, '7606.11.00'], [/HOT ROLLED/, '7208.39.90'], [/COLD ROLLED/, '7209.17.00']];
  function hsFind(v) { return v ? seed.hs.filter(function (h) { return h.status === '1' && (h.id === v || h.local_code === v); })[0] : null; }
  /* Material menyimpan id HS Code (seperti kolom hscode di tabel material = hscode.id) */
  function hsOfMat(m) {
    if (!m) return '';
    if (m.hscode !== undefined) { var h0 = hsFind(m.hscode); return h0 ? h0.id : ''; }
    var n = String(m.nama || m.nm || '').toUpperCase(), g = HS_GUESS.filter(function (x) { return x[0].test(n); })[0], h = g && hsFind(g[1]);
    return h ? h.id : '';
  }
  /* BM % untuk ROS, meniru New_ros_model::get_bm_persen: HS Code material -> hscode_origin pertama -> hscode_bm_origin pertama -> bm_value; tidak ada = 0 */
  function hsBmOf(h) {
    var o = h && h.origins[0], d = o && o.details[0];
    if (!d) return {bm:0, src:'Tidak ada BM With SKA'};
    var c = seed.countries.filter(function (x) { return x.id === +o.origin_id; })[0];
    return {bm:+d.bm_value || 0, src:(c ? c.country_code : '?') + ' - ' + (d.bm_name || 'BM')};
  }
  function hsInfo(idm) {
    var m = seed.material.filter(function (x) { return x.id === idm; })[0] || ((w.Mock.seedP || {}).material || []).filter(function (x) { return x.id === idm; })[0];
    var h = hsFind(hsOfMat(m));
    if (!h) return {hs:'', id:'', uraian:'', bm:null};
    var b = hsBmOf(h);
    return {id:h.id, hs:h.local_code, uraian:h.description, bm:b.bm, src:b.src};
  }
  function fwdRate(tipe) { var f = seed.fwdcost.filter(function (x) { return x.is_delete === '0' && x.tipe === String(tipe || 'import').toLowerCase(); })[0]; return f ? +f.value_cost : 0; }
  w.Mock.hsFind = hsFind; w.Mock.hsBmOf = hsBmOf;
  w.Mock.hsOfMat = hsOfMat; w.Mock.hsInfo = hsInfo; w.Mock.fwdRate = fwdRate;
})(window);
