/**
 * Build USER_GUIDE.pdf from the markdown guide + screenshots.
 */
const { chromium } = require('playwright-core');
const fs = require('fs');
const path = require('path');

const ROOT = path.join(__dirname, '..');
const GUIDE_DIR = path.join(ROOT, 'docs', 'user-guide');
const MD_PATH = path.join(GUIDE_DIR, 'USER_GUIDE.md');
const OUT_HTML = path.join(GUIDE_DIR, '_print.html');
const OUT_PDF = path.join(GUIDE_DIR, 'USER_GUIDE.pdf');
const CHROME = process.env.CHROME_PATH
  || 'C:\\Program Files\\Google\\Chrome\\Application\\chrome.exe';

function escapeHtml(text) {
  return String(text)
    .replace(/&/g, '&amp;')
    .replace(/</g, '&lt;')
    .replace(/>/g, '&gt;');
}

function inlineImage(relPath) {
  const abs = path.join(GUIDE_DIR, relPath.replace(/\//g, path.sep));
  if (!fs.existsSync(abs)) {
    return `<p class="missing">[Gambar tidak ditemukan: ${escapeHtml(relPath)}]</p>`;
  }
  const b64 = fs.readFileSync(abs).toString('base64');
  const ext = path.extname(abs).toLowerCase().replace('.', '') || 'png';
  const mime = ext === 'jpg' || ext === 'jpeg' ? 'image/jpeg' : `image/${ext}`;
  return `<figure class="shot"><img src="data:${mime};base64,${b64}" alt="${escapeHtml(path.basename(relPath))}" /></figure>`;
}

function mdToHtml(md) {
  const lines = md.replace(/\r\n/g, '\n').split('\n');
  let html = '';
  let inUl = false;
  let inOl = false;
  let inTable = false;
  let inCode = false;
  let codeBuf = [];

  const closeLists = () => {
    if (inUl) { html += '</ul>'; inUl = false; }
    if (inOl) { html += '</ol>'; inOl = false; }
  };
  const closeTable = () => {
    if (inTable) { html += '</tbody></table>'; inTable = false; }
  };

  const inline = (text) => {
    let t = escapeHtml(text);
    t = t.replace(/`([^`]+)`/g, '<code>$1</code>');
    t = t.replace(/\*\*([^*]+)\*\*/g, '<strong>$1</strong>');
    t = t.replace(/\*([^*]+)\*/g, '<em>$1</em>');
    t = t.replace(/\[([^\]]+)\]\(([^)]+)\)/g, '<a href="$2">$1</a>');
    return t;
  };

  for (let i = 0; i < lines.length; i++) {
    const line = lines[i];

    if (line.startsWith('```')) {
      if (inCode) {
        html += `<pre><code>${escapeHtml(codeBuf.join('\n'))}</code></pre>`;
        codeBuf = [];
        inCode = false;
      } else {
        closeLists();
        closeTable();
        inCode = true;
      }
      continue;
    }
    if (inCode) {
      codeBuf.push(line);
      continue;
    }

    const img = line.match(/^!\[([^\]]*)\]\(([^)]+)\)\s*$/);
    if (img) {
      closeLists();
      closeTable();
      const caption = img[1] ? `<figcaption>${inline(img[1])}</figcaption>` : '';
      html += inlineImage(img[2]).replace('</figure>', `${caption}</figure>`);
      continue;
    }

    if (line.startsWith('|') && line.includes('|')) {
      // skip separator |---|
      if (/^\|\s*-+/.test(line)) continue;
      const cells = line.split('|').slice(1, -1).map((c) => c.trim());
      if (!inTable) {
        closeLists();
        html += '<table><thead><tr>' + cells.map((c) => `<th>${inline(c)}</th>`).join('') + '</tr></thead><tbody>';
        inTable = true;
        // next non-separator row is body; if this was header, continue
        continue;
      }
      html += '<tr>' + cells.map((c) => `<td>${inline(c)}</td>`).join('') + '</tr>';
      continue;
    } else {
      closeTable();
    }

    if (/^---+$/.test(line.trim())) {
      closeLists();
      html += '<hr />';
      continue;
    }

    if (line.startsWith('# ')) {
      closeLists();
      html += `<h1>${inline(line.slice(2))}</h1>`;
      continue;
    }
    if (line.startsWith('## ')) {
      closeLists();
      html += `<h2>${inline(line.slice(3))}</h2>`;
      continue;
    }
    if (line.startsWith('### ')) {
      closeLists();
      html += `<h3>${inline(line.slice(4))}</h3>`;
      continue;
    }
    if (line.startsWith('#### ')) {
      closeLists();
      html += `<h4>${inline(line.slice(5))}</h4>`;
      continue;
    }

    const ul = line.match(/^[-*] (.+)$/);
    if (ul) {
      if (inOl) { html += '</ol>'; inOl = false; }
      if (!inUl) { html += '<ul>'; inUl = true; }
      html += `<li>${inline(ul[1])}</li>`;
      continue;
    }

    const ol = line.match(/^\d+\. (.+)$/);
    if (ol) {
      if (inUl) { html += '</ul>'; inUl = false; }
      if (!inOl) { html += '<ol>'; inOl = true; }
      html += `<li>${inline(ol[1])}</li>`;
      continue;
    }

    if (line.trim() === '') {
      closeLists();
      continue;
    }

    // blockquote-ish tip lines starting with >
    if (line.startsWith('> ')) {
      closeLists();
      html += `<blockquote>${inline(line.slice(2))}</blockquote>`;
      continue;
    }

    closeLists();
    html += `<p>${inline(line)}</p>`;
  }

  closeLists();
  closeTable();
  return html;
}

const css = `
  @page { size: A4; margin: 14mm 12mm 16mm 12mm; }
  * { box-sizing: border-box; }
  body {
    font-family: "Segoe UI", Tahoma, Arial, sans-serif;
    font-size: 10.5pt;
    line-height: 1.45;
    color: #1f2937;
  }
  h1 { color: #6E0323; font-size: 20pt; margin: 0 0 8px; page-break-after: avoid; }
  h2 {
    color: #6E0323;
    font-size: 14pt;
    border-bottom: 2px solid #6E0323;
    padding-bottom: 4px;
    margin: 22px 0 10px;
    page-break-after: avoid;
  }
  h3 { color: #14B8B1; font-size: 12pt; margin: 16px 0 8px; page-break-after: avoid; }
  h4 { font-size: 11pt; margin: 12px 0 6px; page-break-after: avoid; }
  p { margin: 0 0 8px; }
  ul, ol { margin: 0 0 10px; padding-left: 22px; }
  li { margin-bottom: 3px; }
  hr { border: 0; border-top: 1px solid #e5e7eb; margin: 16px 0; }
  code {
    font-family: Consolas, "Courier New", monospace;
    background: #f3f4f6;
    padding: 1px 4px;
    border-radius: 3px;
    font-size: 9.5pt;
  }
  pre {
    background: #111827;
    color: #f9fafb;
    padding: 10px 12px;
    border-radius: 6px;
    overflow: hidden;
    font-size: 8.5pt;
    page-break-inside: avoid;
  }
  pre code { background: transparent; color: inherit; padding: 0; }
  table {
    width: 100%;
    border-collapse: collapse;
    margin: 0 0 12px;
    font-size: 9.5pt;
    page-break-inside: avoid;
  }
  th, td {
    border: 1px solid #d1d5db;
    padding: 5px 7px;
    vertical-align: top;
    text-align: left;
  }
  th { background: #6E0323; color: #fff; }
  tr:nth-child(even) td { background: #f9fafb; }
  blockquote {
    margin: 8px 0 12px;
    padding: 8px 12px;
    border-left: 4px solid #14B8B1;
    background: #f0fdfa;
  }
  figure.shot {
    margin: 8px 0 16px;
    page-break-inside: avoid;
  }
  figure.shot img {
    width: 100%;
    max-height: 170mm;
    object-fit: contain;
    object-position: top;
    border: 1px solid #e5e7eb;
    border-radius: 4px;
  }
  figcaption {
    font-size: 9pt;
    color: #6b7280;
    margin-top: 4px;
    text-align: center;
  }
  .cover {
    text-align: center;
    padding: 40mm 10mm 20mm;
    page-break-after: always;
  }
  .cover .brand {
    display: inline-block;
    width: 56px; height: 56px;
    line-height: 56px;
    border-radius: 14px;
    background: #6E0323;
    color: #fff;
    font-weight: 700;
    font-size: 18pt;
    margin-bottom: 18px;
  }
  .cover h1 { font-size: 24pt; margin-bottom: 6px; }
  .cover .sub { color: #4b5563; font-size: 12pt; margin-bottom: 24px; }
  .cover .meta { color: #6b7280; font-size: 10pt; }
  a { color: #0f766e; text-decoration: none; }
`;

async function main() {
  const md = fs.readFileSync(MD_PATH, 'utf8');
  const body = mdToHtml(md);

  const html = `<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="utf-8" />
  <title>Manual Book — DIKLAT RSUD Daya</title>
  <style>${css}</style>
</head>
<body>
  <section class="cover">
    <div class="brand">RD</div>
    <h1>Manual Book</h1>
    <p class="sub"><strong>DIKLAT RSUD Daya</strong><br/>
    Sistem Pengelolaan Izin Penelitian &amp; Pengambilan Data</p>
    <p class="meta">Bidang Pendidikan dan Pelatihan<br/>
    RSUD Daya Kota Makassar<br/><br/>
    Versi 1.0 — Agustus 2026</p>
  </section>
  ${body}
</body>
</html>`;

  fs.writeFileSync(OUT_HTML, html, 'utf8');
  console.log('HTML', OUT_HTML);

  const browser = await chromium.launch({
    executablePath: CHROME,
    headless: true,
  });
  const page = await browser.newPage();
  await page.goto('file:///' + OUT_HTML.replace(/\\/g, '/'), { waitUntil: 'load' });
  await page.pdf({
    path: OUT_PDF,
    format: 'A4',
    printBackground: true,
    margin: { top: '12mm', right: '10mm', bottom: '14mm', left: '10mm' },
  });
  await browser.close();

  // cleanup temp html
  fs.unlinkSync(OUT_HTML);

  const sizeKb = Math.round(fs.statSync(OUT_PDF).size / 1024);
  console.log('PDF', OUT_PDF, `(${sizeKb} KB)`);
}

main().catch((err) => {
  console.error(err);
  process.exit(1);
});
