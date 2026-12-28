/* Elementor 編輯器裡直接拖拉相簿：放開就儲存，首頁和相簿頁一起更新 */
(() => {
	const toast = (t) => {
		document.querySelector('.hk-toast')?.remove();
		const d = document.createElement('div');
		d.className = 'hk-toast';
		d.textContent = t;
		document.body.append(d);
		setTimeout(() => d.remove(), 2200);
	};
	const save = async (ul) => {
		const li = [...ul.children];
		try {
			const r = await fetch(HKE.url, {
				method: 'POST',
				headers: { 'Content-Type': 'application/json', 'X-WP-Nonce': HKE.nonce },
				body: JSON.stringify({ order: li.map((x) => +x.dataset.id), pin: li.filter((x) => x.dataset.pin).map((x) => +x.dataset.id) }),
			});
			toast(r.ok ? HKE.saved : HKE.fail);
		} catch (e) { toast(HKE.fail); }
	};
	const pinsFirst = (ul) => { [...ul.children].filter((x) => x.dataset.pin).reverse().forEach((x) => ul.prepend(x)); };
	const setup = (ul) => {
		if (ul.dataset.ready) return;
		ul.dataset.ready = '1';
		for (const li of ul.children) {
			const b = document.createElement('button');
			b.type = 'button';
			b.className = 'hk-pin';
			b.textContent = li.dataset.pin ? HKE.unpin : HKE.pin;
			b.addEventListener('click', (e) => {
				e.preventDefault(); e.stopPropagation();
				if (li.dataset.pin) delete li.dataset.pin; else { li.dataset.pin = '1'; ul.prepend(li); }
				b.textContent = li.dataset.pin ? HKE.unpin : HKE.pin;
				pinsFirst(ul); save(ul);
			});
			li.append(b);
		}
		let item, ghost, dx, dy, moved;
		// Elementor 4 把整個元件設成 draggable，瀏覽器會接手拖曳、中斷這裡的排序；正在拖相簿時擋掉
		document.addEventListener('dragstart', (e) => { if (item) { e.preventDefault(); e.stopImmediatePropagation(); } }, true);
		ul.addEventListener('pointerdown', (e) => {
			const li = e.target.closest('.al');
			if (!li || e.button || e.target.closest('.hk-pin')) return;
			const r = li.getBoundingClientRect();
			item = li; dx = e.clientX - r.left; dy = e.clientY - r.top; moved = false;
			const sx = e.clientX, sy = e.clientY;
			const move = (m) => {
				if (!moved && Math.hypot(m.clientX - sx, m.clientY - sy) < 6) return;
				if (!moved) {
					moved = true;
					ghost = li.cloneNode(true);
					ghost.className = 'al hk-ghost';
					Object.assign(ghost.style, { width: r.width + 'px', height: r.height + 'px' });
					document.body.append(ghost);
					li.classList.add('lift');
				}
				m.preventDefault();
				ghost.style.left = m.clientX - dx + 'px';
				ghost.style.top = m.clientY - dy + 'px';
				if (m.clientY < 60) scrollBy(0, -14);
				if (m.clientY > innerHeight - 60) scrollBy(0, 14);
				const t = document.elementsFromPoint(m.clientX, m.clientY).map((x) => x.closest && x.closest('.al')).find((x) => x && x !== item && x.parentNode === ul);
				if (t) {
					const list = [...ul.children];
					list.indexOf(t) > list.indexOf(item) ? t.after(item) : t.before(item);
				}
			};
			const up = () => {
				removeEventListener('pointermove', move);
				removeEventListener('pointerup', up);
				removeEventListener('pointercancel', up);
				item.classList.remove('lift');
				ghost?.remove(); ghost = null; item = null;
				if (moved) {
					pinsFirst(ul); save(ul);
					addEventListener('click', (c) => { c.stopPropagation(); c.preventDefault(); }, { capture: true, once: true });
				}
			};
			addEventListener('pointermove', move, { passive: false });
			addEventListener('pointerup', up);
			addEventListener('pointercancel', up);
		});
	};
	const scan = () => document.querySelectorAll('.hk-gallery .ga').forEach(setup);
	new MutationObserver(scan).observe(document.body, { childList: true, subtree: true });
	scan();
})();
