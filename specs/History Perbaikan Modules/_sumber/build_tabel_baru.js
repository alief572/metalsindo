// Pembuat "History Tabel Baru.docx" dari tabel_baru_data.js. Pakai: node build_tabel_baru.js (butuh paket npm "docx")
const fs = require('fs');
const path = require('path');
const { Document, Packer, Paragraph, TextRun, HeadingLevel } = require('docx');
const data = require('./tabel_baru_data.js');
const out = path.join(__dirname, '..', 'History Tabel Baru.docx');
const children = [
  new Paragraph({ heading: HeadingLevel.TITLE, children: [new TextRun({ text: 'History Tabel Baru - Metalsindo' })] }),
  new Paragraph({ spacing: { after: 200 }, children: [new TextRun({ font: 'Arial', size: 22,
    text: 'Berisi query tabel baru dan perubahan tabel di database lokal. Salin query di bawah untuk dijalankan di database utama sesuai urutan.' })] }),
];
data.forEach((e, i) => {
  children.push(new Paragraph({ heading: HeadingLevel.HEADING_2, spacing: { before: 280 },
    children: [new TextRun({ text: `${i + 1}. ${e.judul} (${e.tanggal})` })] }));
  e.query.split('\n').forEach(l => children.push(new Paragraph({ spacing: { after: 0 },
    children: [new TextRun({ text: l, font: 'Courier New', size: 20 })] })));
});
const doc = new Document({ sections: [{ properties: { page: { size: { width: 11906, height: 16838 },
  margin: { top: 1134, bottom: 1134, left: 1134, right: 1134 } } }, children }] });
Packer.toBuffer(doc).then(b => { fs.writeFileSync(out, b); console.log('OK ->', out); });
