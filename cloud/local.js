// 本機測試：模擬 Vercel 的分流（靜態頁／WordPress 靜態檔／試用模式）
const http = require('node:http'), fs = require('node:fs'), path = require('node:path'), handler = require('./api/index.js'), conf = require('./vercel.json');
const T = { '.html': 'text/html; charset=utf-8', '.css': 'text/css', '.js': 'text/javascript', '.json': 'application/json', '.svg': 'image/svg+xml', '.webp': 'image/webp', '.png': 'image/png', '.jpg': 'image/jpeg', '.woff2': 'font/woff2', '.woff': 'font/woff', '.pdf': 'application/pdf', '.vtt': 'text/vtt', '.ics': 'text/calendar', '.mp4': 'video/mp4', '.gif': 'image/gif' };
const ROOT = path.join(__dirname, 'dist'), file = (p) => { for (const f of [p, path.join(p, 'index.html')]) { const a = path.join(ROOT, f); if (a.startsWith(ROOT + path.sep) && fs.existsSync(a) && fs.statSync(a).isFile()) return a } };
http.createServer((q, s) => {
  const chunks = []; q.on('data', (d) => chunks.push(d)).on('end', async () => {
    const u = new URL(q.url, 'http://x'), ck = q.headers.cookie || ''; let p = decodeURIComponent(u.pathname), code = 200; if (p === '/__forget') { handler.forget(); return s.end('ok') }
    for (const r of conf.routes) {
      if (r.handle === 'filesystem') { const a = file(p); if (a) { s.writeHead(200, { 'content-type': T[path.extname(a)] || 'application/octet-stream' }); return fs.createReadStream(a).pipe(s) } continue }
      if (r.has && !r.has.every((h) => new RegExp(`(^|; )${h.key}=`).test(ck))) continue; const m = new RegExp(r.src.startsWith('^') ? r.src : `^${r.src}$`).exec(p); if (!m) continue; if (!r.dest) continue;
      const d = r.dest.replace(/\$(\d)/g, (_, i) => m[i] || ''); if (r.status) code = r.status;
      if (d.startsWith('/api/')) { const body = Buffer.concat(chunks), r2 = await handler({ path: q.url, httpMethod: q.method, headers: { ...q.headers }, body: body.length ? body.toString('base64') : '', isBase64Encoded: !!body.length }); s.writeHead(r2.statusCode, r2.headers); return s.end(r2.isBase64Encoded ? Buffer.from(r2.body, 'base64') : r2.body) }
      p = d; const a = file(p); if (a) { s.writeHead(code, { 'content-type': T[path.extname(a)] || 'application/octet-stream' }); return fs.createReadStream(a).pipe(s) }
    }
    s.writeHead(404); s.end('404');
  });
}).listen(+process.env.PORT || 3000, () => console.log('http://localhost:' + (process.env.PORT || 3000)));
