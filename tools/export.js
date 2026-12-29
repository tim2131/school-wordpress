// 把跑起來的 WordPress 匯出成不用伺服器的網站（放 GitHub Pages）。
// 用法：node export.js <網站網址> <公開路徑> <輸出資料夾>
//   例：node export.js http://localhost:8081 /school-wordpress/highschool dist/highschool
// 網站網址和實際連線的位置不同時（雲端建置）：EXPORT_FETCH=http://127.0.0.1:8123
// 做的事：逐頁抓下來（含頁籤、分頁、月份、處室），換成公開路徑；?tab=x&pg=2 存成 /_tab-x_pg-2/；搜尋改成在瀏覽器裡找
const fs = require('fs'), path = require('path');
const [, , HOST, BASE, OUT] = process.argv, PUB = BASE.replace(/\/$/, '');
const ASSET = /\.(css|js|svg|png|jpe?g|gif|webp|woff2?|ttf|mp4|webm|vtt|pdf|ico|json)$/i, Q = ['tab', 'pg', 'dept', 'mon'];
const ent = (s) => s.replace(/&#0?38;|&amp;/g, '&'), esc = HOST.replace(/[.*+?^${}()|[\]\\]/g, '\\$&');
const pages = new Map(), assets = new Set(), bad = [], docs = [];
const save = (f, d) => { const p = path.join(OUT, decodeURIComponent(f)); fs.mkdirSync(path.dirname(p), { recursive: true }); fs.writeFileSync(p, d) };
// 網站內網址 → 匯出後的位置
const where = (u) => {
  const x = new URL(ent(u), HOST), p = x.pathname.replace(/^\/en\/(wp-content|wp-includes)\//, '/$1/');
  if (/\/search\/$/.test(p)) return { page: 1, done: 1, to: p };
  if (x.searchParams.has('hk_ics')) { const v = x.searchParams.get('hk_ics'); return { ics: 1, to: p + (v === '1' ? 'calendar.ics' : `event-${v}.ics`), get: p + x.search } }
  if (ASSET.test(p)) return { asset: 1, to: p, get: p + x.search, ver: x.search }; // 版本號留著：內容有改，瀏覽器才會重抓
  if (/^\/(en\/)?(wp-json|wp-login|wp-admin|xmlrpc|feed|comments|wp-includes)/.test(p) || x.searchParams.has('s') || x.searchParams.has('p')) return null;
  const q = Q.filter((k) => x.searchParams.get(k)).map((k) => `${k}-${x.searchParams.get(k)}`).join('_');
  const s = Q.filter((k) => x.searchParams.get(k)).map((k) => `${k}=${encodeURIComponent(x.searchParams.get(k))}`).join('&');
  return { page: 1, to: p.replace(/\/?$/, '/') + (q ? `_${q}/` : ''), get: p + (s ? '?' + s : ''), hash: x.hash };
};
const get = async (u) => { for (let i = 0; ; i++) { try { return await fetch((process.env.EXPORT_FETCH || HOST) + u, { redirect: process.env.EXPORT_FETCH ? 'manual' : 'follow' }) } catch (e) { if (i > 3) throw e; await new Promise((r) => setTimeout(r, 500)) } } };
const swap = (t, from) => t
  .replace(new RegExp(esc + '(/[^\\s"\'<>)\\\\]*)?', 'g'), (m) => {
    if (m === HOST) return PUB || '/';
    const tail = /[,;]$/.exec(m)?.[0] === ',' ? ',' : '', w = where(tail ? m.slice(0, -1) : m);
    if (!w) return PUB + m.slice(HOST.length);
    if (w.page) { if (!w.done && !pages.has(w.to)) pages.set(w.to, { get: w.get, from }) } else assets.add(w.ics ? 'ICS ' + w.get + ' ' + w.to : w.get);
    return PUB + w.to + (w.ver || '') + (w.hash || '') + tail;
  })
  .replaceAll(HOST.replaceAll('/', '\\/'), PUB.replaceAll('/', '\\/')).replaceAll(PUB.replaceAll('/', '\\/') + '\\/en\\/wp-', PUB.replaceAll('/', '\\/') + '\\/wp-');
const clean = (h) => h
  .replace(/<meta name='robots'[^>]*>/, '').replace(/<link rel='dns-prefetch'[^>]*>\s*/g, '').replace(/<link rel="(alternate|EditURI|https:\/\/api\.w\.org\/)"[^>]*(json|xml)[^>]*>/gi, '').replace(/<link rel='shortlink'[^>]*>\s*/g, '').replace(/<link rel="canonical"[^>]*>\s*/g, '').replace(/<meta name="generator"[^>]*>\s*/g, '')
  .replace(/(<form role="search"[^>]*action=")([^"]*)"/g, (m, a, u) => `${a}${u}search/"`)
  .replace('</title>', '</title>\n<meta name="robots" content="noindex,nofollow">\n<script>window.HK_STATIC=1</script>');
const text = (h) => (/<main[\s\S]*<\/main>/.exec(h)?.[0] || '').replace(/<(script|style|nav)[\s\S]*?<\/\1>/g, ' ').replace(/<i class="nw">|<\/i>/g, '').replace(/<[^>]+>/g, ' ').replace(/&#?\w+;/g, ' ').replace(/\s+/g, ' ').trim();

(async () => {
  for (const l of ['', '/en']) {
    pages.set(l + '/', { get: l + '/' });
    // 搜尋：把每一筆結果的樣子先存起來，瀏覽器裡再比對文字
    const rows = [];
    for (let n = 1; n < 60; n++) {
      const r = await get(`${l}/?s=${n > 1 ? '&paged=' + n : ''}`), h = r.ok ? await r.text() : '', it = [...h.matchAll(/<li>(<article class="rw">[\s\S]*?<\/article>)<\/li>/g)].map((m) => m[1]);
      if (!it.length) break; rows.push(...it);
    }
    docs.push({ l, rows });
    const h = await (await get(`${l}/?s=zzzz`)).text();
    save(`${l}/search/index.html`, swap(clean(h).replace('</body>', `<script src="${PUB}/search.js"></script></body>`), 'search'));
  }
  const full = {};
  for (const [to, p] of pages) {
    const r = await get(p.get); if (!r.ok) { bad.push(`${r.status} ${p.get} ← ${p.from}`); continue }
    const h = await r.text(); full[to] = text(h); save(to + 'index.html', swap(clean(h), p.get));
  }
  for (const { l, rows } of docs) {
    const J = rows.map((h) => { const u = where(/class="cover" href="([^"]+)"/.exec(h)[1]).to; return { t: h.replace(/<svg[\s\S]*?<\/svg>/g, '').replace(/<i class="nw">|<\/i>/g, '').match(/<h3[^>]*>([\s\S]*?)<\/h3>/)[1].replace(/<[^>]+>/g, ''), x: full[u] || '', h: swap(h, 'search') } });
    save(`${l}/search.json`, JSON.stringify(J));
  }
  save('search.js', fs.readFileSync(path.join(__dirname, 'static-search.js')));
  for (const l of ['', '/en']) save(`${l}/404/index.html`, swap(clean(await (await get(l + '/no-such-page/')).text()), '404'));
  for (const a of assets) {
    const [g, to] = a.startsWith('ICS ') ? a.slice(4).split(' ') : [a, a.split('?')[0]], r = await get(g);
    if (!r.ok) { bad.push(`${r.status} ${g}`); continue }
    if (/\.css$/.test(to)) {
      const css = await r.text(); save(to, swap(css, to));
      for (const m of css.matchAll(/url\(\s*['"]?([^'")]+)['"]?\s*\)/g)) if (!/^(data:|#|https?:)/.test(m[1])) { const u = new URL(m[1], HOST + to); assets.add(u.pathname) }
    } else {
      const d = Buffer.from(await r.arrayBuffer()); save(to, d);
      // Elementor 前台用到才下載的程式片段
      if (/webpack\.runtime/.test(to)) for (const m of new Set(d.toString().match(/[\w-]+\.[0-9a-f]{16,}\.bundle(\.min)?\.js/g) || [])) assets.add(path.posix.dirname(to) + '/' + m);
    }
  }
  console.log(`${HOST} → ${OUT}：${pages.size} 頁、${assets.size} 個檔案、可搜尋 ${docs.map((d) => d.rows.length).join('＋')} 筆`);
  if (bad.length) { console.log('抓不到：\n' + bad.join('\n')); process.exit(1) }
})();
