/* 後台相簿排序：拖拉、上移下移、置頂，改完自動儲存 */
(() => {
	const ol = document.getElementById('hk-al');
	if (!ol) return;
	const msg = document.getElementById('hk-al-msg');
	const say = (t) => { msg.textContent = t; };
	let timer;
	const save = () => {
		clearTimeout(timer);
		say('儲存中…');
		timer = setTimeout(async () => {
			const li = [...ol.children];
			try {
				const r = await fetch(ol.dataset.url, {
					method: 'POST',
					headers: { 'Content-Type': 'application/json', 'X-WP-Nonce': ol.dataset.nonce },
					body: JSON.stringify({ order: li.map((x) => +x.dataset.id), pin: li.filter((x) => x.dataset.pin).map((x) => +x.dataset.id) }),
				});
				if (!r.ok) throw new Error(r.status);
				say('已儲存，前台馬上看得到。');
			} catch (e) {
				say('沒有存成功，請重新整理再試一次。');
			}
		}, 350);
	};
	const pinsFirst = () => { [...ol.children].filter((x) => x.dataset.pin).reverse().forEach((x) => ol.prepend(x)); };
	ol.addEventListener('click', (e) => {
		const b = e.target.closest('button[data-a]');
		if (!b) return;
		const li = b.closest('li');
		if (b.dataset.a === 'up' && li.previousElementSibling) li.previousElementSibling.before(li);
		if (b.dataset.a === 'down' && li.nextElementSibling) li.nextElementSibling.after(li);
		if (b.dataset.a === 'pin') {
			if (li.dataset.pin) delete li.dataset.pin; else { li.dataset.pin = '1'; ol.prepend(li); }
			b.setAttribute('aria-pressed', li.dataset.pin ? 'true' : 'false');
		}
		pinsFirst();
		b.focus();
		save();
	});
	let d = null;
	ol.addEventListener('dragstart', (e) => { d = e.target.closest('li'); d.classList.add('drag'); e.dataTransfer.effectAllowed = 'move'; });
	ol.addEventListener('dragover', (e) => {
		e.preventDefault();
		const t = e.target.closest('li');
		if (!t || t === d) return;
		const r = t.getBoundingClientRect();
		e.clientY < r.top + r.height / 2 ? t.before(d) : t.after(d);
	});
	ol.addEventListener('dragend', () => { d.classList.remove('drag'); d = null; pinsFirst(); save(); });
})();
