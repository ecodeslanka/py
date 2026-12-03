const router = require('express').Router();
const ExcelJS = require('exceljs');
const PDFDocument = require('pdfkit');
const db = require('../db');
const r2 = require('../r2');
const settings = require('../settings');
const { ah, HttpError, isDate, toId, fmtMoney } = require('../util');

async function loadReport(q) {
  const where = ['1=1'];
  const params = [];
  let company = null;
  if (q.company_id && q.company_id !== 'all') {
    const cid = toId(q.company_id);
    [company] = await db.query('SELECT id, name FROM companies WHERE id = ?', [cid]);
    if (!company) throw new HttpError(404, 'Company not found');
    where.push('e.company_id = ?'); params.push(cid);
  }
  const from = isDate(q.from) ? q.from : null;
  const to = isDate(q.to) ? q.to : null;
  if (from) { where.push('e.expense_date >= ?'); params.push(from); }
  if (to) { where.push('e.expense_date <= ?'); params.push(to); }
  let category = null;
  if (q.category_id && q.category_id !== 'all') {
    const id = toId(q.category_id);
    [category] = await db.query('SELECT id, name FROM categories WHERE id = ?', [id]);
    where.push('e.category_id = ?'); params.push(id);
  }
  const items = await db.query(`
    SELECT e.id, e.expense_date, e.amount, e.description, co.name AS company_name,
      COALESCE(c.name, 'Uncategorized') AS category_name, COALESCE(c.color, '#94a3b8') AS category_color
    FROM expenses e JOIN companies co ON co.id = e.company_id
    LEFT JOIN categories c ON c.id = e.category_id
    WHERE ${where.join(' AND ')}
    ORDER BY e.expense_date ASC, e.id ASC`, params);
  const ids = items.map((i) => i.id);
  const atts = ids.length
    ? await db.query('SELECT * FROM attachments WHERE expense_id IN (?) ORDER BY id', [ids]) : [];
  const byExp = new Map();
  for (const a of atts) {
    if (!byExp.has(a.expense_id)) byExp.set(a.expense_id, []);
    byExp.get(a.expense_id).push(a);
  }
  for (const i of items) i.attachments = byExp.get(i.id) || [];

  const cats = new Map();
  for (const i of items) {
    const c = cats.get(i.category_name) || { name: i.category_name, color: i.category_color, count: 0, total: 0 };
    c.count += 1; c.total += Number(i.amount);
    cats.set(i.category_name, c);
  }
  const total = items.reduce((s, i) => s + Number(i.amount), 0);
  const currency = (await settings.get('currency')) || '';
  return {
    company, category, from, to, items, currency,
    total: Math.round(total * 100) / 100,
    fileCount: atts.length,
    byCategory: [...cats.values()].sort((a, b) => b.total - a.total),
  };
}

const periodText = (r) => (r.from || r.to)
  ? `${r.from || 'Beginning'}  to  ${r.to || 'Today'}` : 'All dates';
const fileSafe = (s) => String(s).replace(/[^\w\-]+/g, '_').replace(/_+/g, '_').slice(0, 60);
const reportName = (r, ext) =>
  `Expenses_${fileSafe(r.company ? r.company.name : 'All_Companies')}_${r.from || 'start'}_${r.to || 'today'}.${ext}`;

async function linkFor(a) {
  try { return await r2.urlFor(a.storage_key, 604800, a.file_name); } catch { return null; }
}

router.get('/summary', ah(async (req, res) => {
  const r = await loadReport(req.query);
  res.json({ total: r.total, count: r.items.length, files: r.fileCount, byCategory: r.byCategory, currency: r.currency });
}));

// ------------------------------ EXCEL ------------------------------
router.get('/excel', ah(async (req, res) => {
  const r = await loadReport(req.query);
  const wb = new ExcelJS.Workbook();
  wb.creator = 'Director Expenses';
  wb.created = new Date();
  const blue = { type: 'pattern', pattern: 'solid', fgColor: { argb: 'FF2563EB' } };
  const light = { type: 'pattern', pattern: 'solid', fgColor: { argb: 'FFEFF6FF' } };
  const money = '#,##0.00';
  const styleHeader = (row) => row.eachCell((c) => {
    c.fill = blue; c.font = { bold: true, color: { argb: 'FFFFFFFF' } };
    c.alignment = { vertical: 'middle' };
  });

  // Expenses sheet
  const ws = wb.addWorksheet('Expenses', { views: [{ state: 'frozen', ySplit: 5 }] });
  ws.mergeCells('A1:G1');
  ws.getCell('A1').value = 'Director Expenses — Expense Report';
  ws.getCell('A1').font = { bold: true, size: 16, color: { argb: 'FF1D4ED8' } };
  ws.getCell('A2').value = `Company: ${r.company ? r.company.name : 'All companies'}`;
  ws.getCell('A3').value = `Period: ${periodText(r)}${r.category ? `   |   Category: ${r.category.name}` : ''}`;
  ws.getRow(5).values = ['#', 'Date', 'Company', 'Category', 'Description', `Amount${r.currency ? ` (${r.currency})` : ''}`, 'Files'];
  styleHeader(ws.getRow(5));
  ws.columns = [
    { key: 'n', width: 6 }, { key: 'date', width: 13 }, { key: 'company', width: 24 },
    { key: 'cat', width: 20 }, { key: 'desc', width: 48 }, { key: 'amount', width: 16 }, { key: 'files', width: 10 },
  ];
  r.items.forEach((i, idx) => {
    const row = ws.addRow({
      n: idx + 1, date: i.expense_date, company: i.company_name, cat: i.category_name,
      desc: i.description || '', amount: Number(i.amount), files: i.attachments.length,
    });
    row.getCell('amount').numFmt = money;
    row.getCell('desc').alignment = { wrapText: true, vertical: 'top' };
    if (idx % 2) row.eachCell((c) => { c.fill = light; });
  });
  const tot = ws.addRow({ desc: 'TOTAL', amount: r.total, files: r.fileCount });
  tot.font = { bold: true };
  tot.getCell('amount').numFmt = money;
  tot.eachCell((c) => { c.border = { top: { style: 'double', color: { argb: 'FF2563EB' } } }; });

  // Summary sheet
  const ss = wb.addWorksheet('By Category');
  ss.columns = [{ width: 28 }, { width: 12 }, { width: 18 }, { width: 12 }];
  ss.addRow(['Category', 'Count', `Total${r.currency ? ` (${r.currency})` : ''}`, '%']);
  styleHeader(ss.getRow(1));
  for (const c of r.byCategory) {
    const row = ss.addRow([c.name, c.count, c.total, r.total ? c.total / r.total : 0]);
    row.getCell(3).numFmt = money; row.getCell(4).numFmt = '0.0%';
  }
  const st = ss.addRow(['TOTAL', r.items.length, r.total, 1]);
  st.font = { bold: true }; st.getCell(3).numFmt = money; st.getCell(4).numFmt = '0.0%';

  // Files sheet
  const fs = wb.addWorksheet('Files');
  fs.columns = [{ width: 13 }, { width: 24 }, { width: 40 }, { width: 34 }, { width: 18 }];
  fs.addRow(['Date', 'Company', 'Description', 'File', 'Link']);
  styleHeader(fs.getRow(1));
  for (const i of r.items) {
    for (const a of i.attachments) {
      const url = await linkFor(a);
      const row = fs.addRow([i.expense_date, i.company_name, i.description || '', a.file_name, '']);
      if (url) {
        row.getCell(5).value = { text: 'Open file', hyperlink: url };
        row.getCell(5).font = { color: { argb: 'FF2563EB' }, underline: true };
      }
    }
  }
  const cfg = await r2.config();
  if (!cfg.publicUrl && r.fileCount) fs.addRow([]).getCell(1).value = '';
  if (!cfg.publicUrl && r.fileCount) fs.addRow(['Note: links expire after 7 days. Set a Public URL in Cloud Storage settings for permanent links.']);

  res.setHeader('Content-Type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
  res.setHeader('Content-Disposition', `attachment; filename="${reportName(r, 'xlsx')}"`);
  await wb.xlsx.write(res);
  res.end();
}));

// ------------------------------ PDF ------------------------------
function imageKind(buf) {
  if (buf[0] === 0xff && buf[1] === 0xd8) return 'jpg';
  if (buf[0] === 0x89 && buf[1] === 0x50 && buf[2] === 0x4e && buf[3] === 0x47) return 'png';
  return null;
}

async function mapLimit(list, limit, fn) {
  const out = new Array(list.length);
  let idx = 0;
  await Promise.all(Array.from({ length: Math.min(limit, list.length) }, async () => {
    while (idx < list.length) { const i = idx++; out[i] = await fn(list[i], i); }
  }));
  return out;
}

const clean = (s) => String(s || '').replace(/[^\x09\x0A\x0D\x20-\x7E -ÿ–—‘’“”•]/g, '');

router.get('/pdf', ah(async (req, res) => {
  const r = await loadReport(req.query);
  const withImages = req.query.images !== '0';
  const MAX_IMAGES = 400;

  // Pre-fetch images (in parallel) & links
  const allAtts = r.items.flatMap((i) => i.attachments);
  const images = new Map();
  if (withImages) {
    const imgs = allAtts.filter((a) => /^image\//.test(a.mime_type)).slice(0, MAX_IMAGES);
    await mapLimit(imgs, 8, async (a) => {
      try {
        const buf = await r2.getBuffer(a.storage_key);
        if (imageKind(buf)) images.set(a.id, buf);
      } catch (e) { console.warn('[pdf] image fetch failed', a.id, e.message); }
    });
  }
  const links = new Map();
  await mapLimit(allAtts, 10, async (a) => links.set(a.id, await linkFor(a)));

  const doc = new PDFDocument({ size: 'A4', margin: 36, bufferPages: true, info: { Title: 'Expense Report', Author: 'Director Expenses' } });
  res.setHeader('Content-Type', 'application/pdf');
  res.setHeader('Content-Disposition', `attachment; filename="${reportName(r, 'pdf')}"`);
  doc.pipe(res);

  const W = doc.page.width; const M = 36; const CW = W - M * 2;
  const bottom = () => doc.page.height - M - 20;
  const C = { blue: '#2563eb', dark: '#0f172a', muted: '#64748b', line: '#e2e8f0', soft: '#eff6ff' };
  const money = (n) => fmtMoney(n, r.currency);

  // Header band
  const g = doc.linearGradient(0, 0, W, 120);
  g.stop(0, '#1e40af').stop(0.55, '#2563eb').stop(1, '#06b6d4');
  doc.rect(0, 0, W, 120).fill(g);
  doc.fillColor('#ffffff').font('Helvetica-Bold').fontSize(10).text('DIRECTOR EXPENSES', M, 28, { characterSpacing: 2 });
  doc.fontSize(24).text('Expense Report', M, 44);
  doc.font('Helvetica').fontSize(11)
    .text(clean(r.company ? r.company.name : 'All companies'), M, 78)
    .text(`Period: ${periodText(r)}${r.category ? `   •   ${clean(r.category.name)}` : ''}`, M, 94);

  // Summary cards
  let y = 140;
  const cards = [['Total amount', money(r.total)], ['Expenses', String(r.items.length)], ['Receipts / files', String(r.fileCount)]];
  const cw = (CW - 20) / 3;
  cards.forEach(([label, val], i) => {
    const x = M + i * (cw + 10);
    doc.roundedRect(x, y, cw, 58, 10).fill(C.soft);
    doc.fillColor(C.muted).font('Helvetica').fontSize(9).text(label.toUpperCase(), x + 12, y + 12, { width: cw - 24 });
    doc.fillColor(C.blue).font('Helvetica-Bold').fontSize(i === 0 ? 15 : 18).text(val, x + 12, y + 28, { width: cw - 24 });
  });
  y += 80;

  // By category
  if (r.byCategory.length) {
    doc.fillColor(C.dark).font('Helvetica-Bold').fontSize(13).text('By category', M, y); y += 22;
    for (const c of r.byCategory) {
      if (y > bottom() - 20) { doc.addPage(); y = M; }
      const pct = r.total ? c.total / r.total : 0;
      doc.circle(M + 5, y + 6, 4).fill(c.color || C.blue);
      doc.fillColor(C.dark).font('Helvetica').fontSize(10).text(clean(c.name), M + 16, y, { width: 170, lineBreak: false, ellipsis: true });
      doc.fillColor(C.muted).text(`${c.count}`, M + 190, y, { width: 30, align: 'right' });
      doc.roundedRect(M + 232, y + 2, 150, 8, 4).fill(C.line);
      if (pct > 0) doc.roundedRect(M + 232, y + 2, Math.max(8, 150 * pct), 8, 4).fill(c.color || C.blue);
      doc.fillColor(C.muted).text(`${(pct * 100).toFixed(1)}%`, M + 388, y, { width: 40, align: 'right' });
      doc.fillColor(C.dark).font('Helvetica-Bold').text(money(c.total), M + 430, y, { width: CW - 430, align: 'right' });
      y += 20;
    }
    y += 14;
  }

  // Expense table
  const cols = [
    { k: 'n', t: '#', w: 24 }, { k: 'date', t: 'Date', w: 64 },
    ...(r.company ? [] : [{ k: 'company', t: 'Company', w: 90 }]),
    { k: 'cat', t: 'Category', w: 86 }, { k: 'desc', t: 'Description', w: 0 },
    { k: 'files', t: 'Files', w: 40, align: 'center' }, { k: 'amount', t: 'Amount', w: 88, align: 'right' },
  ];
  const fixed = cols.reduce((s, c) => s + c.w, 0);
  cols.find((c) => c.k === 'desc').w = CW - fixed;

  const drawHead = () => {
    doc.roundedRect(M, y, CW, 22, 6).fill(C.blue);
    let x = M;
    doc.fillColor('#fff').font('Helvetica-Bold').fontSize(9);
    for (const c of cols) { doc.text(c.t, x + 6, y + 7, { width: c.w - 12, align: c.align || 'left' }); x += c.w; }
    y += 26;
  };
  if (y > bottom() - 60) { doc.addPage(); y = M; }
  doc.fillColor(C.dark).font('Helvetica-Bold').fontSize(13).text('Expenses', M, y); y += 22;
  drawHead();
  doc.font('Helvetica').fontSize(9);
  r.items.forEach((i, idx) => {
    const vals = {
      n: String(idx + 1), date: i.expense_date, company: clean(i.company_name), cat: clean(i.category_name),
      desc: clean(i.description) || '-', files: i.attachments.length ? String(i.attachments.length) : '', amount: money(i.amount),
    };
    doc.font('Helvetica').fontSize(9);
    const h = Math.max(...cols.map((c) => doc.heightOfString(vals[c.k], { width: c.w - 12 }))) + 10;
    if (y + h > bottom()) { doc.addPage(); y = M; drawHead(); }
    if (idx % 2) doc.rect(M, y - 2, CW, h).fill('#f8fafc');
    let x = M;
    for (const c of cols) {
      doc.fillColor(c.k === 'amount' ? C.dark : (c.k === 'n' ? C.muted : '#334155'))
        .font(c.k === 'amount' ? 'Helvetica-Bold' : 'Helvetica')
        .text(vals[c.k], x + 6, y + 3, { width: c.w - 12, align: c.align || 'left' });
      x += c.w;
    }
    y += h;
  });
  if (y + 34 > bottom()) { doc.addPage(); y = M; }
  doc.moveTo(M, y + 4).lineTo(M + CW, y + 4).lineWidth(1.5).strokeColor(C.blue).stroke();
  doc.fillColor(C.dark).font('Helvetica-Bold').fontSize(11)
    .text('TOTAL', M + 6, y + 12).text(money(r.total), M, y + 12, { width: CW - 6, align: 'right' });

  // Attachments
  const withFiles = r.items.filter((i) => i.attachments.length);
  if (withFiles.length) {
    doc.addPage(); y = M;
    doc.fillColor(C.dark).font('Helvetica-Bold').fontSize(16).text('Receipts & Documents', M, y); y += 28;
    const gap = 12; const cellW = (CW - gap) / 2; const cellH = 290;
    for (const i of withFiles) {
      if (y + 60 > bottom()) { doc.addPage(); y = M; }
      doc.roundedRect(M, y, CW, 34, 8).fill(C.soft);
      doc.fillColor(C.blue).font('Helvetica-Bold').fontSize(10)
        .text(`${i.expense_date}  •  ${clean(i.category_name)}${r.company ? '' : `  •  ${clean(i.company_name)}`}`, M + 10, y + 6, { width: CW - 130 });
      doc.text(money(i.amount), M, y + 6, { width: CW - 10, align: 'right' });
      doc.fillColor(C.muted).font('Helvetica').fontSize(9)
        .text(clean(i.description) || '-', M + 10, y + 20, { width: CW - 20, height: 11, ellipsis: true });
      y += 42;

      const imgs = i.attachments.filter((a) => images.has(a.id));
      const others = i.attachments.filter((a) => !images.has(a.id));
      for (let k = 0; k < imgs.length; k += 2) {
        if (y + cellH > bottom()) { doc.addPage(); y = M; }
        for (let j = 0; j < 2 && k + j < imgs.length; j++) {
          const a = imgs[k + j];
          const x = M + j * (cellW + gap);
          try {
            const img = doc.openImage(images.get(a.id));
            const s = Math.min(cellW / img.width, cellH / img.height, 1);
            const w = img.width * s; const h = img.height * s;
            doc.image(img, x + (cellW - w) / 2, y + (cellH - h) / 2, { width: w, height: h });
            const link = links.get(a.id);
            if (link) doc.link(x + (cellW - w) / 2, y + (cellH - h) / 2, w, h, link);
          } catch (e) {
            doc.fillColor(C.muted).fontSize(9).text(`[Could not render ${clean(a.file_name)}]`, x, y + 10, { width: cellW });
          }
        }
        y += cellH + gap;
      }
      for (const a of others) {
        if (y + 18 > bottom()) { doc.addPage(); y = M; }
        const link = links.get(a.id);
        const label = a.mime_type === 'application/pdf' ? 'PDF document' : 'File';
        doc.fillColor(C.blue).font('Helvetica-Bold').fontSize(9.5)
          .text(`${label}: ${clean(a.file_name)}  — tap to open`, M + 10, y, { link: link || undefined, underline: !!link, width: CW - 20 });
        y += 16;
      }
      y += 10;
    }
  }

  // Footer with page numbers
  const range = doc.bufferedPageRange();
  const stamp = new Date().toISOString().slice(0, 16).replace('T', ' ');
  for (let p = range.start; p < range.start + range.count; p++) {
    doc.switchToPage(p);
    const old = doc.page.margins.bottom;
    doc.page.margins.bottom = 0;
    doc.fillColor('#94a3b8').font('Helvetica').fontSize(8)
      .text(`Director Expenses  •  Generated ${stamp}`, M, doc.page.height - 28, { lineBreak: false })
      .text(`Page ${p + 1} of ${range.count}`, M, doc.page.height - 28, { width: CW, align: 'right', lineBreak: false });
    doc.page.margins.bottom = old;
  }
  doc.end();
}));

module.exports = router;
