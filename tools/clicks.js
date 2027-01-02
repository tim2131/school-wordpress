// 每一種按鈕和連結真的按一次（給 GitHub 自動執行）：有沒有反應、有沒有錯誤、打開的是不是連結上寫的那一頁
// node clicks.js <主機> <輸出資料夾>
const { chromium } = require('playwright');
const fs = require('node:fs');
const [, , HOST = 'http://localhost:3000', OUT = 'clicks'] = process.argv;
const SIZES = { 桌機: [1440, 900], 手機: [390, 844] }, STARTS = { 中文: '/', English: '/en/' };
const SEL = 'a[href],button,summary,[role=button],[role=tab],input[type=checkbox],input[type=radio],select';
fs.mkdirSync(OUT, { recursive: true });
const log = []; const say = (...a) => { const s = a.join(' '); log.push(s); console.log(s); fs.writeFileSync(`${OUT}/clicks.txt`, log.join('\n') + '\n'); };

/** 在頁面裡跑：列出看得到、按得到的東西（有視窗開著時只看視窗裡） */
const list = (sel) => {
	const shown = (e) => { for (let n = e; n && n.nodeType === 1; n = n.parentElement) { const c = getComputedStyle(n); if (c.display === 'none' || c.visibility !== 'visible' || +c.opacity < 0.05) return false; } return true; };
	const box = [...document.querySelectorAll('dialog[open],[aria-modal=true]')].filter((e) => shown(e) && e.getClientRects().length).pop(), out = [];
	const cls = (x) => (typeof x?.className === 'string' ? x.className.replace(/\b(on|active|open|is-\w+|current[\w-]*|\w*\d[\w-]*)\b/g, '').trim().split(/\s+/).slice(0, 2).join('.') : '');
	document.querySelectorAll('[data-ca]').forEach((e) => e.removeAttribute('data-ca'));
	[...(box || document).querySelectorAll(sel)].forEach((e, i) => {
		const r = e.getBoundingClientRect(); if (e.disabled || e.closest('[inert],[aria-hidden=true]') || (e.closest('details:not([open])') && !e.closest('summary')) || r.width < 4 || r.height < 4 || !shown(e)) return;
		e.dataset.ca = String(i); let p = e.parentElement, path = ''; for (let k = 0; k < 3 && p; k++, p = p.parentElement) path += '<' + p.tagName.toLowerCase() + '.' + cls(p);
		const head = [...e.querySelectorAll('h1,h2,h3,h4,b,strong,[class*=title]')].map((q) => q.innerText?.trim()).find((q) => q && q.length > 2 && !/^[\d\s/.,:-]+$/.test(q)) || '';
		out.push({ i, tag: e.tagName.toLowerCase(), t: (e.getAttribute('aria-label') || e.innerText || e.value || e.title || '').replace(/\s+/g, ' ').trim().slice(0, 50), head: head.slice(0, 30), c: cls(e), path, href: e.getAttribute('href') || '', cur: !!(e.getAttribute('aria-current') || e.getAttribute('aria-selected') === 'true' || e.getAttribute('aria-pressed') === 'true' || /\b(on|active)\b/.test(e.className)) });
	});
	return { L: out, box: !!box };
};
const watch = () => { window.__m = 0; window.__o?.disconnect(); window.__o = new MutationObserver((L) => { window.__m += L.length; }); window.__o.observe(document, { subtree: true, childList: true, attributes: true, characterData: true }); window.__s = [scrollY, location.href]; window.__v = [...document.querySelectorAll('input,select')].map((e) => (/checkbox|radio/.test(e.type) ? e.checked : e.value)).join(); };
const moved = () => window.__m > 0 || !!document.fullscreenElement || !window.__s || scrollY !== window.__s[0] || location.href !== window.__s[1] || window.__v !== [...document.querySelectorAll('input,select')].map((e) => (/checkbox|radio/.test(e.type) ? e.checked : e.value)).join();

(async () => {
	const b = await chromium.launch(), ext = new Set(); let bad = 0;
	for (const [dev, [w, h]] of Object.entries(SIZES)) for (const [lang, start] of Object.entries(STARTS)) {
		const c = await b.newContext({ viewport: { width: w, height: h }, isMobile: w < 700, hasTouch: w < 700, locale: 'zh-TW', reducedMotion: 'reduce', acceptDownloads: true }), p = await c.newPage(); p.setDefaultTimeout(8000);
		let errs = [], pop = 0, dl = 0;
		await c.route((u) => !u.href.startsWith(HOST) && !/^(data|blob)/.test(u.protocol), (r) => { if (r.request().isNavigationRequest()) pop++; return r.abort(); });
		p.on('pageerror', (e) => errs.push('程式錯誤 ' + e.message.slice(0, 120))); p.on('response', (r) => { if (r.status() >= 400 && r.url().startsWith(HOST)) errs.push(r.status() + ' ' + r.url().replace(HOST, '').slice(0, 90)); }); p.on('dialog', (d) => d.accept().catch(() => {})); p.on('download', () => dl++);
		c.on('page', (q) => { if (q !== p) { pop++; setTimeout(() => q.close().catch(() => {}), 100); } });
		const open = async (u) => { await p.goto(HOST + u, { timeout: 20000 }).catch(() => {}); await p.waitForTimeout(350); };
		const shape = (u) => u.split('#')[0].replace(/\/[^/]+\/?$/, '/:頁'), sig = (x) => x.tag + '|' + x.c + '|' + x.path + '|' + (x.href.startsWith('/') || x.href.startsWith(HOST) ? 'L' : x.t.replace(/\d+/g, '#').slice(0, 20));
		const done = {}, seen = new Set(), Q = [start]; let clicks = 0, n0 = bad;
		const local = (u) => u.replace(HOST, '').split('#')[0];
		const say1 = (t, u, x) => { bad++; say(`✗ ${dev} ${lang} ${t} ← ${u} ${x.tag}「${x.t.slice(0, 26)}」 ${x.c}`); };
		while (Q.length && seen.size < 140) {
			const u = Q.shift(); if (seen.has(u)) continue; seen.add(u); errs = []; await open(u); for (const t of new Set(errs)) { bad++; say(`✗ ${dev} ${lang} ${t} ← 打開 ${u}`); }
			const { L } = await p.evaluate(list, SEL);
			for (const x of L) { const u2 = local(x.href); if (/^\/(?!\/)/.test(u2) && !/wp-(admin|login|content)|\/demo|_pg-|\.\w{2,4}$/.test(u2) && u2.startsWith('/en/') === (lang === 'English')) Q.push(u2); }
			for (const x of L) {
				const s = sig(x); if ((done[s] = (done[s] || 0) + 1) > (/\|L$/.test(s) ? 3 : 1)) continue;
				if (/^(https?:|mailto:|tel:)/.test(x.href) && !x.href.startsWith(HOST)) { ext.add(x.href); continue; } if (/wp-(admin|login)|\/demo/.test(x.href) || /跳至|跳到|skip/i.test(x.t)) continue;
				const act = async (x1, where) => {
					errs = []; pop = 0; dl = 0; const el = p.locator(`[data-ca="${x1.i}"]`).first(); if (!(await el.count())) return false; await el.evaluate((e) => e.removeAttribute('target')); await p.evaluate(watch);
					try { if (x1.tag === 'select') { const v = await el.locator('option').evaluateAll((E) => E.map((e) => e.value)), now = await el.inputValue(), to = v.find((q) => q !== now); if (to === undefined) return true; await el.selectOption(to); } else await el.click({ timeout: 2500 }); } catch (e) { say1('按不到 ' + (/<([^>]{0,80})>[^<]*intercepts/.exec(e.message.replace(/\s+/g, ' '))?.[1] || ''), where, x1); return false; }
					clicks++; await p.waitForTimeout(450); let ok = pop || dl || (await p.evaluate(moved).catch(() => true)); if (!ok) { await p.waitForTimeout(800); ok = pop || dl || (await p.evaluate(moved).catch(() => true)); }
					if (!ok && !x1.cur && local(x1.href) !== u) say1('沒反應', where, x1); for (const t of new Set(errs)) say1(t, where, x1);
					if (x1.tag === 'a' && /^\//.test(local(x1.href)) && !dl && !pop) { const now = p.url().replace(HOST, '').split(/[?#]/)[0], want = local(x1.href).split('?')[0]; if (decodeURI(now) !== decodeURI(want) && !/\.\w{2,4}$|_pg-/.test(want)) say1('開到別頁 ' + decodeURI(now) + '，應該是 ' + decodeURI(want), where, x1); else if (x1.head) { const has = await p.evaluate((k) => (document.title + document.body.innerText).replace(/\s/g, '').includes(k), x1.head.replace(/\s/g, '').slice(0, 10)); if (!has) say1('打開的頁面沒有「' + x1.head + '」', where, x1); } }
					return ok;
				};
				await open(u); let now = (await p.evaluate(list, SEL)).L, y = now.find((q) => q.i === x.i && sig(q) === s) || now.find((q) => sig(q) === s && q.t === x.t); if (!y) continue; if (!(await act(y, u))) continue;
				const d = await p.evaluate(list, SEL).catch(() => ({})); if (!d.box) continue; // 打開的視窗：裡面的也按
				for (const z of d.L) { const s2 = '窗' + sig(z); if (done[s2]) continue; done[s2] = 1; if (/^(https?:|mailto:|tel:)/.test(z.href) && !z.href.startsWith(HOST)) continue; await open(u); now = (await p.evaluate(list, SEL)).L; const y2 = now.find((q) => q.i === x.i && sig(q) === s); if (!y2) break; await p.locator(`[data-ca="${y2.i}"]`).first().click().catch(() => {}); await p.waitForTimeout(450); const z2 = ((await p.evaluate(list, SEL).catch(() => ({}))).L || []).find((q) => sig(q) === sig(z)); if (z2) await act(z2, u + ' [' + x.t.slice(0, 12) + ']'); }
			}
		}
		say(`## ${dev} ${lang}：${seen.size} 頁，按了 ${clicks} 次，${bad - n0} 個問題`); await c.close();
	}
	say('對外連結 ' + [...ext].join(' ; ')); say(`全部 ${bad} 個問題`); await b.close();
})();
