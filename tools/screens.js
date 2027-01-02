// 畫面檢查與截圖（給 GitHub 自動執行）：每一頁、每種寬高，從最上面捲到最下面，看字和按鈕有沒有被別的東西蓋住；順便留下作品集用的截圖
// node screens.js <主機> <輸出資料夾>
const { chromium } = require('playwright');
const fs = require('node:fs');
const [, , HOST = 'http://localhost:3000', OUT = 'shots'] = process.argv;
const SIZES = [[1440, 900], [1280, 577], [1536, 695], [1024, 600], [1920, 940], [390, 664], [360, 560], [320, 568], [844, 390], [667, 375], [768, 1024], [834, 1112]];

/** 在頁面裡跑：目前捲動位置看得到的字和控制項，有沒有被蓋住 */
const probe = (stage) => {
	const W = innerWidth, H = innerHeight, out = []
	const pe = document.createElement('style'); pe.textContent = '*{pointer-events:auto!important}'; document.head.append(pe)
	const num = (s) => parseFloat(s) || 0
	const alpha = (c) => { const m = c.match(/rgba?\(([^)]+)\)/); if (!m) return /^(color|oklab|oklch|lab|lch)/.test(c) ? 1 : 0; const p = m[1].split(/[ ,/]+/); return p.length > 3 ? parseFloat(p[3]) : 1 }
	const fixedOf = (el) => { for (let n = el; n && n !== document.documentElement; n = n.parentElement) { const p = getComputedStyle(n).position; if (p === 'fixed' || p === 'sticky') return n } return null }
	const shown = (el) => { for (let n = el; n && n.nodeType === 1; n = n.parentElement) { const c = getComputedStyle(n); if (c.display === 'none' || c.visibility !== 'visible' || +c.opacity < 0.15) return false } return true }
	const name = (el) => { const t = (el.innerText || el.getAttribute('aria-label') || el.alt || '').replace(/\s+/g, ' ').trim().slice(0, 16); return el.tagName.toLowerCase() + (typeof el.className === 'string' && el.className ? '.' + el.className.trim().split(/\s+/).slice(0, 2).join('.') : '') + (t ? `「${t}」` : '') }
	// 這個元素在這一點真的有畫東西嗎（透明的點擊範圍不算）
	const paints = (el, x, y) => {
		const c = getComputedStyle(el)
		if (/^(IMG|VIDEO|CANVAS|INPUT|SELECT|TEXTAREA)$/.test(el.tagName)) return true
		if (+c.opacity < 0.5) return false
		if (alpha(c.backgroundColor) > 0.45 || (c.backgroundImage !== 'none' && !/^(linear|radial)-gradient\([^)]*transparent/.test(c.backgroundImage))) return true
		if (el.ownerSVGElement && c.fill !== 'none') return true
		for (const n of el.childNodes) if (n.nodeType === 3 && n.nodeValue.trim()) { const r = document.createRange(); r.selectNodeContents(n); for (const q of r.getClientRects()) if (x >= q.left && x <= q.right && y >= q.top + 2 && y <= q.bottom - 2) return true }
		return false
	}
	const hitTest = (el, x, y) => {
		if (x < 1 || y < 1 || x > W - 1 || y > H - 1) return null
		for (const t of document.elementsFromPoint(x, y)) {
			if (t === el || el.contains(t) || t.contains(el)) return null
			if (paints(t, x, y)) return t
		}
		return null
	}
	// 看得到的那一塊：超出捲動容器或遮罩的部分去掉；整塊都看不到就回傳 null
	const clip = (el, r) => {
		const d = el.closest('details:not([open])'); if (d && !el.closest('summary')) return null
		let L = r.left, R = r.right, T = r.top, B = r.bottom
		for (let n = el; n && n !== document.body; n = n.parentElement) {
			const c = getComputedStyle(n)
			if (/rect\(0|inset\(50/.test(c.clip + c.clipPath)) return null
			if (/(auto|scroll|hidden|clip)/.test(c.overflowX + c.overflowY)) { const q = n.getBoundingClientRect(); L = Math.max(L, q.left); R = Math.min(R, q.right); T = Math.max(T, q.top); B = Math.min(B, q.bottom) }
			if (c.position === 'fixed') break
		}
		return R - L > 3 && B - T > (r.height > 24 ? 12 : r.height * 0.6) ? { left: L, right: R, top: T, bottom: B, width: R - L, height: B - T } : null
	}
	/** 黏著的東西是跟著整頁黏，還是只在自己的捲動容器裡 */
	const inner = (el) => { for (let n = el.parentElement; n && n !== document.body && n !== window.__big; n = n.parentElement) if (/(auto|scroll|hidden)/.test(getComputedStyle(n).overflowX + getComputedStyle(n).overflowY)) return true; return false }
	const modal = [...document.querySelectorAll('dialog[open],[aria-modal=true]')].find((m) => shown(m) && m.getBoundingClientRect().width)
	const root = modal || document.body
	const items = []
	const tw = document.createTreeWalker(root, 4)
	while (tw.nextNode()) { const n = tw.currentNode, el = n.parentElement; if (!n.nodeValue.trim() || /^(SCRIPT|STYLE|NOSCRIPT|OPTION|TITLE)$/.test(el.tagName)) continue; const r = document.createRange(); r.selectNodeContents(n); for (const q of r.getClientRects()) if (q.width > 3 && q.height > 6 && q.bottom > 0 && q.top < H && q.right > 0 && q.left < W) items.push([el, q, n.nodeValue.trim().slice(0, 14)]) }
	for (const el of root.querySelectorAll('button,a[href],input:not([type=hidden]),select,textarea,[role=button],[role=tab]')) for (const q of el.getClientRects()) { if (q.width > 8 && q.height > 8 && q.bottom > 0 && q.top < H && q.right > 0 && q.left < W) items.push([el, q, '']) }
	const cache = new Map(), vis = (el) => { if (!cache.has(el)) cache.set(el, shown(el)); return cache.get(el) }
	// 有些站是裡面那一塊在捲，不是整頁
	const big = window.__big?.isConnected ? window.__big : null
	const maxS = big ? big.scrollHeight - big.clientHeight : document.documentElement.scrollHeight - H
	for (const [el, q0, t] of items) {
		if (!vis(el)) continue
		const q = clip(el, q0)
		if (!q) continue
		const c = getComputedStyle(el); if (c.clipPath !== 'none' && /inset\(50%|circle\(0/.test(c.clipPath)) continue
		const at = (a, b) => [q.left + q.width * a, q.top + q.height * b]
		const e = Math.min(0.15, 5 / q.width), pts = [at(0.5, 0.5), at(e, 0.5), at(1 - e, 0.5), at(0.5, 0.22), at(0.5, 0.78)]
		let by = null
		for (const [x, y] of pts) if ((by = hitTest(el, x, y))) break
		if (!by) continue
		if (!t && q.height > 90) { const r = by.getBoundingClientRect(), ix = Math.min(r.right, q.right) - Math.max(r.left, q.left), iy = Math.min(r.bottom, q.bottom) - Math.max(r.top, q.top); if (ix * iy < 0.4 * q.width * q.height) continue } // 大張圖片的一角
		const out0 = (n) => big && !big.contains(n) ? n : null // 裡面那塊在捲的時候，外面的東西等於固定
		const fe = fixedOf(el) ?? out0(el), fb = fixedOf(by) ?? out0(by)
		if (fb && !fe) {
			// 內容被固定的東西蓋住：捲得開就沒關係。最上面只看上半部，最下面只看下半部
			const y = (q.top + q.bottom) / 2
			const sticky = getComputedStyle(fb).position === 'sticky'
			if (sticky && fb.contains(el)) continue
			if (!((stage === 'top' && y < H / 2) || (stage === 'end' && y > H / 2) || maxS < 4)) continue
			if (stage === 'top' && maxS >= 4 && y > fb.getBoundingClientRect().bottom) continue
		}
		if (fe && fb && fe !== fb && getComputedStyle(fe).position === 'sticky') {
			if (inner(fe) && stage !== 'top') continue
			// 黏著的欄位捲到盡頭會被推到頁首下面，那是正常捲動；只有「停住的位置」就壓到才算
			const f = getComputedStyle(fe), g = fb.getBoundingClientRect()
			if (g.top < 8 && g.width > W * 0.6 && (f.top === 'auto' || num(f.top) >= g.bottom - 1 || fe.getBoundingClientRect().top < num(f.top) - 2)) continue
			if (g.bottom > H - 8 && stage !== 'end' && maxS > 4) continue
		}
		out.push(`[${stage}] ${name(el)}${t ? '字：' + t : ''} ← ${by.tagName === 'IMG' && !by.alt ? '[裝飾]' : ''}${name(by)}`)
	}
	const wide = document.documentElement.scrollWidth - document.documentElement.clientWidth
	if (wide > 1) out.push('整頁左右捲 ' + wide)
	pe.remove()
	return [...new Set(out)].slice(0, 14)
}

const crawl = async (page) => {
	const seen = new Set(), todo = ['/', '/en/'];
	let posts = 0, months = 0;
	while (todo.length) {
		const u = todo.shift();
		if (seen.has(u)) continue;
		if (/\/news\/[^/]+\//.test(u) && ++posts > 6) continue; // 文章版面都一樣，看幾篇就好
		if (/\d{4}-\d{2}(\/|$)/.test(u) && ++months > 3) continue; // 行事曆可以一直往後翻，看三個月就好
		const r = await page.goto(HOST + u, { waitUntil: 'domcontentloaded' });
		if (r.status() >= 400) continue;
		seen.add(u);
		for (const l of await page.evaluate(() => [...document.querySelectorAll('a[href]')].map((a) => a.href)))
			if (l.startsWith(HOST)) { const x = l.slice(HOST.length).split(/[?#]/)[0]; if (!/\.\w+$|wp-|\/demo/.test(x) && !seen.has(x)) todo.push(x); }
	}
	return [...seen];
};

const look = async (page) => {
	const found = new Set(), at = async (stage) => (await page.evaluate(probe, stage)).forEach((x) => found.add(x));
	const [full, h] = await page.evaluate(() => (scrollTo(0, 0), [document.documentElement.scrollHeight, innerHeight]));
	await page.waitForTimeout(200);
	await at('top');
	if (full - h > 4) {
		for (let y = h * 0.8; y < full - h; y += h * 0.8) { await page.evaluate((y) => scrollTo(0, y), y); await page.waitForTimeout(60); await at('mid'); }
		await page.evaluate(() => scrollTo(0, 1e7));
		await page.waitForTimeout(500);
		await at('end');
	}
	return [...found];
};

(async () => {
	fs.mkdirSync(OUT, { recursive: true });
	const b = await chromium.launch(), p0 = await b.newPage(), pages = await crawl(p0), bad = new Map(), jobs = [];
	for (const s of SIZES) for (const u of pages) jobs.push([s, u]);
	// 分成好幾台同時跑：SHARD=第幾份/共幾份
	const [part, parts] = (process.env.SHARD || '1/1').split('/').map(Number);
	const mine = jobs.filter((_, i) => i % parts === part - 1); jobs.length = 0; jobs.push(...mine);
	console.log('頁數', pages.length, '畫面', jobs.length);
	// 一張畫面最多看 90 秒：卡住的那一頁記下來、換一個新分頁繼續，不會拖住後面全部
	const stuck = [], LIMIT = 90_000;
	const late = () => new Promise((_, no) => setTimeout(() => no(new Error('太久')), LIMIT).unref());
	await Promise.all([1, 2, 3, 4].map(async () => {
		const open = async () => {
			const c = await b.newContext({ reducedMotion: 'reduce', locale: 'zh-TW', timezoneId: 'Asia/Taipei' });
			await c.route(/google\.com\/maps|maps\.google/, (r) => r.abort());
			return c.newPage();
		};
		const see = async (p, [[w, h], u]) => {
			await p.setViewportSize({ width: w, height: h });
			await p.goto(HOST + u, { waitUntil: 'load' }).catch(() => {});
			await p.evaluate(() => document.fonts.ready);
			for (const x of await look(p)) { if (!bad.has(x)) bad.set(x, new Set()); bad.get(x).add(`${w}×${h} ${u}`); }
		};
		let p = await open();
		for (let j; (j = jobs.shift());) {
			try { await Promise.race([see(p, j), late()]); } catch (e) {
				stuck.push(`${j[0].join('×')} ${j[1]}　${e.message.slice(0, 60)}`);
				console.log('看不完', stuck.at(-1));
				p.context().close().catch(() => {});
				p = await open();
			}
		}
	}));
	const report = [...bad].sort((a, b) => b[1].size - a[1].size).map(([x, s]) => `${x}　［${s.size}］${[...s].slice(0, 5).join('、')}`);
	fs.writeFileSync(`${OUT}/report.txt`, [`${pages.length} 頁 × ${SIZES.length} 種畫面，${bad.size} 種重疊，${stuck.length} 張看不完`, ...report, ...stuck.map((x) => '看不完：' + x), ''].join('\n'));
	console.log(fs.readFileSync(`${OUT}/report.txt`, 'utf8'));

	if (part > 1) { await b.close(); process.exit(bad.size || stuck.length ? 1 : 0); }
	// 截圖：電腦 1440×900、手機 390×844，兩倍解析度
	const names = { '/': 'home', '/en/': 'home-en' };
	for (const [k, w, h, mobile] of [['d', 1440, 900, false], ['p', 390, 844, true]]) {
		const c = await b.newContext({ viewport: { width: w, height: h }, deviceScaleFactor: 2, isMobile: mobile, hasTouch: mobile, reducedMotion: 'reduce', locale: 'zh-TW', timezoneId: 'Asia/Taipei' });
		const p = await c.newPage();
		for (const u of pages.filter((x) => !/\/news\/[^/]+\//.test(x))) {
			await p.goto(HOST + u, { waitUntil: 'networkidle' }).catch(() => {});
			await p.evaluate(async () => { for (let y = 0; y < document.body.scrollHeight; y += 500) { scrollTo(0, y); await new Promise((r) => setTimeout(r, 40)); } scrollTo(0, 0); });
			await p.waitForTimeout(400);
			await p.screenshot({ path: `${OUT}/${k}-${names[u] ?? u.replace(/^\/|\/$/g, '').replace(/[^\w-]+/g, '_')}.jpg`, type: 'jpeg', quality: 88, fullPage: true });
		}
	}
	await b.close();
	process.exit(bad.size ? 1 : 0);
})();
