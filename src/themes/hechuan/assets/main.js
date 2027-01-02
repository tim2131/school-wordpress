/* 前台互動：選單、輪播、頁籤（記住位置）、載入更多、手機橫軸、相簿放大、影片、表單 */
(() => {
	const $ = (s, r = document) => r.querySelector(s);
	const $$ = (s, r = document) => [...r.querySelectorAll(s)];
	const en = document.documentElement.lang.startsWith('en');
	const calm = matchMedia('(prefers-reduced-motion: reduce)');
	const T = en
		? { close: 'Close', prev: 'Previous photo', next: 'Next photo', zoom: 'Zoom', full: 'Full screen', end: 'That is everything', busy: 'Loading…', fail: 'Could not load. Check your connection and try again.' }
		: { close: '關閉', prev: '上一張', next: '下一張', zoom: '放大', full: '全螢幕', end: '已經是全部了', busy: '載入中…', fail: '載入失敗，請檢查網路後再試一次。' };
	const icon = (d) => `<svg class="ic" viewBox="0 0 24 24" aria-hidden="true">${d}</svg>`;

	/* ── 頁首：選單、搜尋 ── */
	const head = $('.site-head');
	const setH = () => document.documentElement.style.setProperty('--hh', head.getBoundingClientRect().bottom + 'px');
	const nav = $('#main-nav'), burger = $('.burger'), sBtn = $('[data-open=search]'), sBox = $('#site-search');
	const label = burger?.getAttribute('aria-label');
	const full = nav?.classList.contains('over'); // 全螢幕選單：任何寬度都用漢堡按鈕打開
	const menu = (on) => {
		setH();
		nav.classList.toggle('open', on);
		burger.setAttribute('aria-expanded', on);
		if (!full) burger.setAttribute('aria-label', on ? burger.dataset.close : label);
		document.body.classList.toggle('menu-open', on);
		if (full) { $('.head-in', head).inert = on; $('#main').inert = on; $$('.rel, .site-foot').forEach((x) => { x.inert = on; }); }
		if (on) search(false);
	};
	const search = (on) => {
		if (!sBox) return;
		sBox.hidden = !on;
		sBtn.setAttribute('aria-expanded', on);
		if (on) { menu(false); $('input', sBox).focus(); }
	};
	burger?.addEventListener('click', () => { menu(!nav.classList.contains('open')); if (full) $('[data-nav-close]').focus(); });
	sBtn?.addEventListener('click', () => search(sBox.hidden));
	$('[data-nav-close]')?.addEventListener('click', () => { menu(false); burger.focus(); });
	const shut = (li) => { li.classList.remove('open'); $(':scope > .sub-btn', li)?.setAttribute('aria-expanded', 'false'); };
	nav?.addEventListener('click', (e) => {
		const b = e.target.closest('.sub-btn');
		if (b) {
			const li = b.parentElement, on = !li.classList.contains('open');
			$$(':scope > .open', li.parentElement).forEach(shut);
			li.classList.toggle('open', on);
			b.setAttribute('aria-expanded', on);
			return;
		}
		// 點到同一頁的連結（只換頁籤）時，選單要收起來
		if (e.target.closest('a')) menu(false);
		else if (full && !e.target.closest('.over-in')) menu(false);
	});
	document.addEventListener('click', (e) => { if (!full && !e.target.closest('.main-nav')) $$('.menu .open').forEach(shut); });
	document.addEventListener('keydown', (e) => {
		if (e.key !== 'Escape') return;
		const li = document.activeElement?.closest?.('.menu .open');
		if (li) { shut(li); $(':scope > .sub-btn', li).focus(); return; }
		if (nav?.classList.contains('open')) { menu(false); burger.focus(); }
		if (sBox && !sBox.hidden) { search(false); sBtn.focus(); }
	});
	if (!full) matchMedia('(min-width:1181px)').addEventListener('change', () => menu(false));
	let stuck = false;
	const small = () => { const on = scrollY > 60; if (on !== stuck) { stuck = on; head.classList.toggle('stuck', on); } };
	addEventListener('scroll', small, { passive: true });
	small();
	const top = $('.to-top');
	// 頁首會黏在畫面上，連到它的錨點只會捲一點點，所以直接捲到 0
	top?.addEventListener('click', (e) => { e.preventDefault(); scrollTo({ top: 0, behavior: calm.matches ? 'auto' : 'smooth' }); $('.logo', head)?.focus({ preventScroll: true }); });
	const onScroll = () => top?.classList.toggle('on', scrollY > 700);
	addEventListener('scroll', onScroll, { passive: true });
	onScroll();

	/* ── 輪播 ── */
	const slider = (el) => {
		if (el.dataset.ready) return;
		el.dataset.ready = 1;
		const it = $$('.sl-i', el), dots = $$('.dots [data-to]', el), pz = $('.pz', el);
		if (it.length < 2) return;
		let i = 0, t, paused = calm.matches, hold = false;
		const show = (n) => {
			i = (n + it.length) % it.length;
			it.forEach((x, k) => { x.classList.toggle('on', k === i); x.inert = k !== i; });
			dots.forEach((x, k) => (k === i ? x.setAttribute('aria-current', 'true') : x.removeAttribute('aria-current')));
			run();
		};
		const run = () => { clearTimeout(t); if (!paused && !hold && !document.hidden) t = setTimeout(() => show(i + 1), el.dataset.sec * 1000); };
		const mark = () => { pz.setAttribute('aria-pressed', paused); pz.setAttribute('aria-label', paused ? pz.dataset.play : pz.dataset.pause); };
		el.addEventListener('click', (e) => {
			const b = e.target.closest('button');
			if (!b) return;
			if (b.dataset.go) show(i + +b.dataset.go);
			else if (b.dataset.to) show(+b.dataset.to);
			else if (b === pz) { paused = !paused; mark(); run(); }
		});
		el.addEventListener('mouseenter', () => { hold = true; run(); });
		el.addEventListener('mouseleave', () => { hold = false; run(); });
		el.addEventListener('focusin', () => { hold = true; run(); });
		el.addEventListener('focusout', () => { hold = false; run(); });
		let x0 = null, y0;
		el.addEventListener('touchstart', (e) => { x0 = e.touches[0].clientX; y0 = e.touches[0].clientY; }, { passive: true });
		el.addEventListener('touchend', (e) => {
			if (x0 === null) return;
			const dx = e.changedTouches[0].clientX - x0, dy = e.changedTouches[0].clientY - y0;
			if (Math.abs(dx) > 46 && Math.abs(dx) > Math.abs(dy) * 1.4) show(i + (dx < 0 ? 1 : -1));
			x0 = null;
		});
		document.addEventListener('visibilitychange', run);
		mark();
		run();
	};

	/* ── 頁籤：手機可以左右滑，也可以拖下面的橫軸；選到的自動移到中間 ── */
	const tabs = (el) => {
		if (el.dataset.ready) return;
		el.dataset.ready = 1;
		const box = $('.tabs-in', el), bar = $('.tabs-bar', el), th = $('i', bar);
		const sync = () => {
			const over = box.scrollWidth - box.clientWidth;
			bar.hidden = over < 4;
			if (over < 4) return;
			const w = bar.clientWidth, tw = Math.max(56, w * box.clientWidth / box.scrollWidth);
			th.style.width = tw + 'px';
			th.style.transform = `translateX(${(w - tw) * box.scrollLeft / over}px)`;
		};
		el.center = (smooth) => {
			const on = $('.on', box);
			if (on) box.scrollTo({ left: on.offsetLeft - box.offsetLeft - (box.clientWidth - on.offsetWidth) / 2, behavior: smooth && !calm.matches ? 'smooth' : 'auto' });
			sync();
		};
		box.addEventListener('scroll', sync, { passive: true });
		new ResizeObserver(sync).observe(box);
		const to = (e) => {
			const r = bar.getBoundingClientRect(), tw = th.offsetWidth;
			box.scrollLeft = (e.clientX - r.left - tw / 2) / (r.width - tw) * (box.scrollWidth - box.clientWidth);
		};
		bar.addEventListener('pointerdown', (e) => {
			bar.setPointerCapture(e.pointerId);
			to(e);
			bar.onpointermove = to;
		});
		bar.addEventListener('pointerup', () => { bar.onpointermove = null; });
		bar.addEventListener('pointercancel', () => { bar.onpointermove = null; });
		requestAnimationFrame(() => el.center(false));
	};

	/* ── 影片列 ── */
	const rail = (el) => {
		if (el.dataset.ready) return;
		el.dataset.ready = 1;
		const l = $('.vd-l', el), b = $$('[data-rail-go]', el);
		const sync = () => {
			const over = l.scrollWidth - l.clientWidth;
			el.classList.toggle('fit', over < 6);
			b[0].disabled = l.scrollLeft < 4;
			b[1].disabled = l.scrollLeft > over - 4;
		};
		b.forEach((x) => x.addEventListener('click', () => l.scrollBy({ left: +x.dataset.railGo * ($('li', l).offsetWidth + 22), behavior: calm.matches ? 'auto' : 'smooth' })));
		l.addEventListener('scroll', sync, { passive: true });
		new ResizeObserver(sync).observe(l);
	};

	/* ── 換頁籤、換頁、換月份：只換這一塊，網址跟著變，返回鍵會回到原本的頁籤和頁數 ── */
	// 靜態版網站沒有伺服器可以讀 ?tab=，匯出時把這些網址存成資料夾
	const flat = (u) => {
		if (!window.HK_STATIC) return u;
		const x = new URL(u), q = [...x.searchParams].map(([k, v]) => `${k}-${v}`).join('_');
		if (!q) return u;
		x.search = '';
		x.pathname = x.pathname.replace(/\/$/, '') + '/_' + q + '/';
		return x.href;
	};
	let turn = 0;
	const swap = async (id, url, { push = true, append = false } = {}) => {
		const el = $(`[data-hk="${id}"]`);
		const part = $('[data-part]', el);
		if (!part) return;
		const my = ++turn;
		part.classList.add('busy');
		part.setAttribute('aria-busy', 'true');
		try {
			const r = await fetch(flat(url), { headers: { 'X-Requested-With': 'fetch' } });
			if (!r.ok) throw new Error(r.status);
			const doc = new DOMParser().parseFromString(await r.text(), 'text/html');
			if (my !== turn) return;
			const from = doc.querySelector(`[data-hk="${id}"]`);
			const next = from && $('[data-part]', from);
			if (!next) throw new Error('part');
			if (append) {
				const list = $('[data-list]', part), add = $$('[data-list] > li', next);
				list.append(...add);
				const m = $('[data-more]', next), old = $('[data-more]', part);
				if (m) old.href = m.href;
				else old.closest('p').textContent = T.end;
				$('a', add[0])?.focus({ preventScroll: true });
			} else {
				part.replaceChildren(...next.childNodes);
				const a = $('.tabs-in', el), b = $('.tabs-in', from);
				if (a && b) $$('a', b).forEach((n, k) => {
					const o = a.children[k], on = n.classList.contains('on');
					o.className = on ? 'on' : '';
					on ? o.setAttribute('aria-current', 'true') : o.removeAttribute('aria-current');
				});
				$('[data-tabs]', el)?.center?.(true);
			}
			if (push) history.pushState({ hk: id }, '', url);
			el.dataset.at = url;
			boot(el);
		} catch (e) {
			if (my !== turn) return;
			let n = $('.load-err', el);
			if (!n) { n = document.createElement('p'); n.className = 'none load-err'; n.setAttribute('role', 'alert'); part.after(n); }
			n.textContent = T.fail;
		} finally {
			if (my === turn) { part.classList.remove('busy'); part.removeAttribute('aria-busy'); }
		}
	};
	document.addEventListener('click', (e) => {
		if (e.ctrlKey || e.metaKey || e.shiftKey || e.button) return;
		const a = e.target.closest('[data-tab], [data-more], [data-part] .pager a, .cal-h .cb');
		const el = a?.closest('[data-hk]');
		if (!a || !el) return;
		e.preventDefault();
		$('.load-err', el)?.remove();
		const more = 'more' in a.dataset;
		if (!history.state?.hk) history.replaceState({ hk: el.dataset.hk }, '');
		swap(el.dataset.hk, a.href, { append: more, push: !more }).then(() => {
			if (a.closest('.pager')) {
				const y = el.getBoundingClientRect().top + scrollY - head.offsetHeight - 14;
				if (y < scrollY) scrollTo({ top: y, behavior: calm.matches ? 'auto' : 'smooth' });
				$('.pager .on', el)?.setAttribute('tabindex', '-1');
				$('.pager .on', el)?.focus({ preventScroll: true });
			}
		});
	});
	addEventListener('popstate', (e) => { if (e.state?.hk) swap(e.state.hk, location.href, { push: false }); });
	// 靜態版：直接打開帶 ?tab= 的網址時，補上正確的頁籤
	if (window.HK_STATIC && /[?&](tab|pg|dept|mon)=/.test(location.search)) {
		const el = $$('[data-hk]').find((x) => $('[data-part]', x) && ($('[data-tabs]', x) || $('.pager', x) || $('.cal', x)));
		if (el) swap(el.dataset.hk, location.href, { push: false });
	}

	/* ── 視窗：相簿放大、影片 ── */
	let dlg, back;
	const open = (html) => {
		back = document.activeElement;
		dlg = document.createElement('dialog');
		dlg.className = 'lb';
		dlg.innerHTML = `<div class="lb-box">${html}</div>`;
		document.body.append(dlg);
		dlg.addEventListener('close', () => { dlg.remove(); dlg = null; back?.focus?.(); });
		dlg.showModal();
		document.body.classList.add('menu-open');
		dlg.addEventListener('close', () => document.body.classList.remove('menu-open'));
		return dlg;
	};
	const X = `<button type="button" data-x aria-label="${T.close}">${icon('<path d="M5 5l14 14M19 5 5 19"/>')}</button>`;
	const photos = (list, start) => {
		let i = start;
		const d = open(`<div class="lb-top"><span class="lb-n" aria-live="polite"></span><button type="button" data-z aria-label="${T.zoom}">${icon('<circle cx="10.5" cy="10.5" r="6.5"/><path d="M15.5 15.5 21 21M10.5 8v5M8 10.5h5"/>')}</button><button type="button" data-f aria-label="${T.full}">${icon('<path d="M4 9V4h5M20 9V4h-5M4 15v5h5M20 15v5h-5"/>')}</button>${X}</div><div class="lb-im"><img alt=""></div><p class="lb-c"></p><button type="button" class="arw l" data-s="-1" aria-label="${T.prev}">${icon('<path d="M15 5l-7 7 7 7"/>')}</button><button type="button" class="arw r" data-s="1" aria-label="${T.next}">${icon('<path d="M9 5l7 7-7 7"/>')}</button>`);
		const im = $('.lb-im', d), img = $('img', im);
		if (list.length < 2) $$('.arw', d).forEach((b) => b.remove());
		if (!document.fullscreenEnabled) $('[data-f]', d).remove();
		const show = (n) => {
			i = (n + list.length) % list.length;
			im.classList.remove('z');
			img.src = list[i].src;
			img.alt = list[i].cap || `${i + 1} / ${list.length}`;
			$('.lb-n', d).textContent = `${i + 1} / ${list.length}`;
			$('.lb-c', d).textContent = list[i].cap;
			new Image().src = list[(i + 1) % list.length].src;
		};
		const zoom = () => im.classList.toggle('z');
		d.addEventListener('click', (e) => {
			const b = e.target.closest('button');
			if (e.target === img) return zoom();
			if (!b) return e.target === im && d.close();
			if ('x' in b.dataset) d.close();
			if ('z' in b.dataset) zoom();
			// <dialog> 本身不能全螢幕（瀏覽器規定），所以放大的是裡面那一層
			if ('f' in b.dataset) (document.fullscreenElement ? document.exitFullscreen() : $('.lb-box', d).requestFullscreen()).catch(() => {});
			if (b.dataset.s) show(i + +b.dataset.s);
		});
		d.addEventListener('keydown', (e) => {
			if (e.key === 'ArrowLeft') show(i - 1);
			if (e.key === 'ArrowRight') show(i + 1);
			if (e.key === '+' || e.key === '=') zoom();
		});
		let x0 = null;
		im.addEventListener('touchstart', (e) => { x0 = e.touches.length === 1 && !im.classList.contains('z') ? e.touches[0].clientX : null; }, { passive: true });
		im.addEventListener('touchend', (e) => { if (x0 === null) return; const dx = e.changedTouches[0].clientX - x0; if (Math.abs(dx) > 46) show(i + (dx < 0 ? 1 : -1)); });
		show(i);
	};
	document.addEventListener('click', (e) => {
		const a = e.target.closest('.wp-block-gallery a, .wp-block-image a[href$=".webp"], .wp-block-image a[href$=".jpg"], .wp-block-image a[href$=".png"]');
		if (a && !e.ctrlKey && !e.metaKey) {
			e.preventDefault();
			const all = $$('.wp-block-gallery a', a.closest('.prose')), list = all.length ? all : [a];
			photos(list.map((x) => ({ src: x.href, cap: x.closest('figure')?.querySelector('figcaption')?.textContent.trim() || '' })), Math.max(0, list.indexOf(a)));
			return;
		}
		const v = e.target.closest('[data-video]');
		if (v) {
			const u = v.dataset.video, frame = /youtube|vimeo/.test(u);
			const d = open(`<div class="lb-top"><span class="lb-n"></span>${X}</div><div class="lb-im"></div>`);
			$('.lb-n', d).textContent = v.dataset.title;
			const m = document.createElement(frame ? 'iframe' : 'video');
			if (frame) { m.allow = 'autoplay; fullscreen'; m.title = v.dataset.title; }
			else {
				m.controls = true; m.autoplay = true; m.playsInline = true;
				if (v.dataset.vtt) { const k = document.createElement('track'); Object.assign(k, { kind: 'captions', src: v.dataset.vtt, default: true, srclang: en ? 'en' : 'zh-Hant', label: en ? 'English' : '中文' }); m.append(k); }
			}
			m.src = u;
			$('.lb-im', d).append(m);
			d.addEventListener('click', (x) => { if (x.target.closest('[data-x]')) d.close(); });
		}
	});

	/* ── 表單 ── */
	document.addEventListener('submit', async (e) => {
		const f = e.target.closest('[data-form]');
		if (!f) return;
		e.preventDefault();
		const say = $('.fm-s', f), btn = $('[type=submit]', f), v = Object.fromEntries(new FormData(f));
		const errs = (o) => {
			$$('.er', f).forEach((x) => { x.hidden = true; });
			$$('[aria-invalid]', f).forEach((x) => x.removeAttribute('aria-invalid'));
			let first;
			for (const [k, t] of Object.entries(o)) {
				const i = f.elements[k];
				if (!i) { say.textContent = t; continue; }
				i.setAttribute('aria-invalid', 'true');
				const m = i.closest('.f').querySelector('.er');
				m.textContent = t; m.hidden = false;
				first ??= i;
			}
			first?.focus();
		};
		const bad = {};
		if (!v.name.trim()) bad.name = en ? 'Please add your name' : '請填姓名';
		if (!/^[^\s@]+@[^\s@]+\.[^\s@]{2,}$/.test(v.email)) bad.email = en ? 'That email does not look right, e.g. name@example.com' : '信箱格式不對，例：name@example.com';
		if (!v.text.trim()) bad.text = en ? 'Please write your message' : '請寫一下想問的內容';
		errs(bad);
		if (Object.keys(bad).length) return;
		btn.disabled = true;
		say.textContent = f.dataset.wait;
		const done = (t) => {
			const p = document.createElement('p');
			p.className = 'fm-ok'; p.tabIndex = -1; p.setAttribute('role', 'status'); p.textContent = t;
			f.replaceWith(p); p.focus();
		};
		if (window.HK_STATIC) { setTimeout(() => done(f.dataset.ok + (en ? ' (Demo site: nothing was sent.)' : '（示範網站，不會真的寄出。）')), 500); return; }
		try {
			const r = await fetch(f.action, { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify(v) });
			const j = await r.json();
			if (j.ok) return done(f.dataset.ok);
			say.textContent = '';
			errs(j.errors || { form: f.dataset.fail });
		} catch (x) { say.textContent = f.dataset.fail; }
		btn.disabled = false;
	});

	/* ── Google 日曆：捲到附近才載入 ── */
	const lazy = new IntersectionObserver((l) => l.forEach((x) => { if (x.isIntersecting) { x.target.src = x.target.dataset.src; lazy.unobserve(x.target); } }), { rootMargin: '400px' });

	/* ── 日期：靜態頁是某一天匯出的，打開時用今天的日期重算「已截止」、月曆和年份 ── */
	const now = new Date(), two = (n) => String(n).padStart(2, '0');
	const ymd = (d) => `${d.getFullYear()}-${two(d.getMonth() + 1)}-${two(d.getDate())}`;
	const today = ymd(now), thisMon = today.slice(0, 7);
	const dates = (r) => {
		$$('.due[data-due]', r).forEach((x) => {
			const over = x.dataset.due < today;
			x.classList.toggle('off', over);
			x.classList.toggle('soon', !over && x.dataset.due <= ymd(new Date(now.getFullYear(), now.getMonth(), now.getDate() + 7)));
			if (over) { x.textContent = en ? 'Closed' : '已截止'; x.removeAttribute('data-due'); }
		});
		$$('.foot-c, .ft-end p', r).forEach((x) => { if (/© 20\d\d/.test(x.textContent)) x.textContent = x.textContent.replace(/© 20\d\d/, `© ${now.getFullYear()}`); });
		$$('.cal[data-mon]', r).forEach((c) => {
			$$('.cal-g .now', c).forEach((x) => { x.classList.remove('now'); x.removeAttribute('aria-current'); });
			if (c.dataset.mon === thisMon) {
				const td = $$('.cal-g .n', c)[now.getDate() - 1]?.parentElement;
				td?.classList.add('now');
				td?.setAttribute('aria-current', 'date');
			}
			// 匯出時是上個月的月曆就換成這個月。自己翻到的月份不動
			const el = c.closest('[data-hk]'), to = thisMon < c.dataset.max ? thisMon : c.dataset.max, a = $('.cal-h a.cb', c);
			if (!window.HK_STATIC || !el || !a || /mon[-=]/.test(el.dataset.at || location.href)) return;
			if (c.dataset.mon < to) swap(el.dataset.hk, a.href.replace(/mon([-=])\d{4}-\d\d/, `mon$1${to}`), { push: false });
		});
	};
	const boot = (r = document) => {
		dates(r);
		$$('.sl', r).forEach(slider);
		$$('[data-tabs]', r).forEach(tabs);
		$$('[data-rail]', r).forEach(rail);
		$$('.gcal iframe[data-src]', r).forEach((x) => lazy.observe(x));
	};
	boot();
	// Elementor 編輯器裡改設定時，重新啟動該元件
	addEventListener('elementor/frontend/init', () => window.elementorFrontend?.hooks.addAction('frontend/element_ready/global', ($el) => boot($el[0])));
})();
