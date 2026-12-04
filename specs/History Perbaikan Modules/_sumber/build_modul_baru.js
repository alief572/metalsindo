// Pembuat "History modul baru.docx" dari modul_baru_data.js
// Pakai: node build_history.js   (butuh paket npm "docx", lihat README.txt)
const fs = require('fs');
const path = require('path');
const { Document, Packer, Paragraph, TextRun, Table, TableRow, TableCell, HeadingLevel,
  WidthType, ShadingType, BorderStyle } = require('docx');
const data = require('./modul_baru_data.js');
const FONT = 'Arial';
const out = path.join(__dirname, '..', 'History modul baru.docx');
const bd = { style: BorderStyle.SINGLE, size: 4, color: 'BFBFBF' };
const borders = { top: bd, bottom: bd, left: bd, right: bd };
const cell = (label, text, w, head) => new TableCell({
  width: { size: w, type: WidthType.DXA }, borders,
  margins: { top: 80, bottom: 80, left: 120, right: 120 },
  shading: head ? { type: ShadingType.CLEAR, fill: 'DCE6F1', color: 'auto' } : undefined,
  children: [new Paragraph({ spacing: { after: 0, line: 280 },
    children: [new TextRun({ text, bold: head, font: FONT, size: 20 })] })],
});
const row = (a, b) => new TableRow({ cantSplit: true, children: [cell('', a, 2000, true), cell('', b, 7638, false)] });
const children = [
  new Paragraph({ heading: HeadingLevel.TITLE, children: [new TextRun({ text: 'History Modul Baru - Metalsindo' })] }),
  new Paragraph({ spacing: { after: 200 }, children: [new TextRun({ font: FONT, size: 22,
    text: 'Ditulis untuk: programmer yang melanjutkan pekerjaan. Berisi pengembangan modul atau halaman BARU: kebutuhan, keputusan desain, file yang dibuat, dan catatan. Perbaikan masalah ada di file History Perbaikan Modules. Entri terbaru ada di paling bawah.' })] }),
];
data.forEach((e, i) => {
  children.push(new Paragraph({ heading: HeadingLevel.HEADING_2, spacing: { before: 280 },
    children: [new TextRun({ text: `${i + 1}. ${e.modul} (${e.tanggal})` })] }));
  children.push(new Table({ width: { size: 9638, type: WidthType.DXA }, columnWidths: [2000, 7638], rows: [
    row('Status', e.status), row('Kebutuhan', e.kebutuhan), row('Keputusan desain', e.keputusan), row('Yang dibuat', e.dibuat), row('Catatan', e.catatan) ] }));
});
const doc = new Document({ sections: [{ properties: { page: { size: { width: 11906, height: 16838 },
  margin: { top: 1134, bottom: 1134, left: 1134, right: 1134 } } }, children }] });
Packer.toBuffer(doc).then(b => { fs.writeFileSync(out, b); console.log('OK ->', out); });
