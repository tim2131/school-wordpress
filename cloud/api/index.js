// 試用模式的入口：決定這次用哪一份資料庫，再交給 PHP（WordPress）處理。
// 一般瀏覽不會進來這裡（vercel.json 直接給靜態頁）；只有按了「進後台試用」、帶著試用 cookie 的人才會。
const fs = require('node:fs'), fsp = fs.promises, path = require('node:path'), crypto = require('node:crypto');
const php = require('serverlesswp');
const store = require('../lib/store.js');

const ROOT = path.resolve(__dirname, '..'), DB = '/tmp/hk', HOURS = 2, COOKIE = 'hk_demo', VER = 'hk_v';
const SECRET = fs.readFileSync(path.join(ROOT, 'data/secret'), 'utf8').trim(), SECURE = process.env.VERCEL ? '; Secure' : '';
const sign = (id) => crypto.createHmac('sha256', SECRET).update(id).digest('hex').slice(0, 32);
const born = (id) => parseInt(id.split('-')[0], 36) * 1000, file = (id) => `${DB}/sb-${id}.sqlite`;
const local = new Map(); // 這台主機上每一份資料的版本
// PHP 拿不到儲存空間的權杖
store.init(); for (const k of Object.keys(process.env)) if (/^BLOB_|TOKEN|SECRET/.test(k)) delete process.env[k];

let ready; const prepare = () => (ready ||= (async () => { await fsp.mkdir(DB, { recursive: true }); await fsp.copyFile(path.join(ROOT, 'data/base.sqlite'), `${DB}/base.sqlite`) })());
const cookies = (h) => Object.fromEntries(String(h.cookie || h.Cookie || '').split(/;\s*/).filter(Boolean).map((c) => [c.slice(0, c.indexOf('=')), c.slice(c.indexOf('=') + 1)]));
const valid = (v) => { const [id, s] = String(v || '').split('.'); return id && s && /^[a-z0-9]+-[a-f0-9]{24}$/.test(id) && s.length === 32 && crypto.timingSafeEqual(Buffer.from(s), Buffer.from(sign(id))) && Date.now() - born(id) < HOURS * 36e5 ? id : null };
const go = (to, set = []) => ({ statusCode: 302, headers: { location: to, 'cache-control': 'no-store', 'set-cookie': set }, body: '' });
const page = (code, title, text) => ({ statusCode: code, headers: { 'content-type': 'text/html; charset=utf-8', 'cache-control': 'no-store' }, body: `<!doctype html><html lang="zh-Hant"><meta charset="utf-8"><meta name="viewport" content="width=device-width"><meta name="robots" content="noindex"><title>${title}</title><body style="font:18px/1.8 system-ui,sans-serif;max-width:32em;margin:18vh auto;padding:0 24px;color:#1b2430"><h1 style="font-size:26px;margin:0 0 8px">${title}</h1><p>${text}</p><p><a href="/demo" style="color:#0b5cad">重新開始試用</a>　<a href="/" style="color:#0b5cad">回網站首頁</a></p>` });

// 準備這位訪客的資料庫：這台主機有最新的就直接用，沒有就從儲存空間拿，再沒有就是全新的一份
async function open(id, want, oidc) {
  const f = file(id), have = local.get(id) ?? -1;
  if (have >= want && fs.existsSync(f)) return;
  if (want > 0) { const d = await store.get(id, oidc).catch((e) => { console.error('讀取失敗', e.message); return null }); if (d) { await fsp.writeFile(f, d.data); local.set(id, d.ver); return } if (fs.existsSync(f)) return; console.error('找不到先前儲存的內容，改用新的一份', id) }
  if (!fs.existsSync(f)) { await fsp.copyFile(`${DB}/base.sqlite`, f); local.set(id, 0) }
}
async function sweep() { for (const n of await fsp.readdir(DB)) { const m = /^(?:sb|up|dirty)-([a-z0-9]+-[a-f0-9]{24})/.exec(n); if (m && Date.now() - born(m[1]) > HOURS * 36e5) { local.delete(m[1]); await fsp.rm(`${DB}/${n}`, { recursive: true, force: true }) } } }

async function handle(event) {
  await prepare();
  const H = event.headers = event.headers || {}, oidc = H['x-vercel-oidc-token'] || H['X-Vercel-Oidc-Token'] || process.env.VERCEL_OIDC_TOKEN; for (const k of Object.keys(H)) if (/^x-hk-|^x-serverlesswp|^x-vercel-oidc/i.test(k)) delete H[k];
  const url = new URL(event.path || '/', 'http://x'), p = url.pathname, method = event.httpMethod || 'GET', c = cookies(H); let id = valid(c[COOKIE]); const want = parseInt(c[VER], 10) || 0;
  if (p === '/demo/exit') return go('/', [`${COOKIE}=; Path=/; Max-Age=0`, `${VER}=; Path=/; Max-Age=0`]);
  const start = p === '/demo' || p === '/demo/';
  if (start || (!id && /^\/(en\/)?(wp-admin|wp-login\.php)/.test(p))) {
    if (!id) { id = Math.floor(Date.now() / 1000).toString(36) + '-' + crypto.randomBytes(12).toString('hex'); sweep().catch(() => {}); store.sweep((x) => Date.now() - born(x) > HOURS * 36e5, oidc).catch((e) => console.error('清除過期資料失敗', e.message)) }
    const to = url.searchParams.get('to'), target = start ? (/^\/(?!\/)[\w\-/.?=&%]*$/.test(to || '') ? to : '/wp-admin/') : event.path;
    return go(target, [`${COOKIE}=${id}.${sign(id)}; Path=/; HttpOnly; SameSite=Lax; Max-Age=${HOURS * 3600}${SECURE}`, ...(c[VER] && !valid(c[COOKIE]) ? [`${VER}=0; Path=/; Max-Age=0`] : [])]);
  }
  if (c[COOKIE] && !id && method !== 'GET') return page(410, '這次試用已經結束', '試用資料兩小時後會自動清除，剛才的內容沒有存起來。');
  if (id) { await open(id, want, oidc); H['x-hk-sandbox'] = id; H['x-hk-db'] = path.basename(file(id)) } else H['x-hk-db'] = 'base.sqlite';
  if (c[COOKIE]) H.cookie = Object.entries(c).filter(([k]) => k !== COOKIE && k !== VER).map(([k, v]) => `${k}=${v}`).join('; ');
  const f = id && file(id), mark = `${DB}/dirty-${id}`; if (id) await fsp.rm(mark, { force: true });
  const r = await php({ docRoot: path.join(ROOT, 'wp'), routerScript: path.join(ROOT, 'php/router.php'), event, skipCacheControl: true });
  r.headers = r.headers || {}; if (!r.headers['cache-control']) r.headers['cache-control'] = 'no-store'; if (id && /html|json/.test(r.headers['content-type'] || '')) r.headers['cache-control'] = 'private, no-store';
  // 內容真的有改（WordPress 會留記號）才存；單純看頁面不寫
  if (id && fs.existsSync(mark)) {
    const ver = Math.max(local.get(id) || 0, want) + 1;
    try { await store.put(id, ver, await fsp.readFile(f), oidc); local.set(id, ver); const sc = r.headers['set-cookie']; r.headers['set-cookie'] = [...(sc ? [].concat(sc) : []), `${VER}=${ver}; Path=/; HttpOnly; SameSite=Lax; Max-Age=${HOURS * 3600}${SECURE}`] } catch (e) { console.error('儲存失敗，先留在這台主機', e.message) }
  }
  return r;
}

// PHP 內建伺服器一次處理一個要求，所以排隊進去：資料庫存檔時也不會有人正在寫
let line = Promise.resolve();
const handler = (event) => { const r = line.then(() => handle(event)).catch((e) => { console.error(e); return page(500, '暫時無法使用', '請稍後再試一次。') }); line = r.catch(() => {}); return r };
module.exports = handler; module.exports.handler = handler; module.exports.forget = () => local.clear(); // 測試用：當成換了一台主機
