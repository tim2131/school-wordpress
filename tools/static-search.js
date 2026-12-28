/* 展示版的搜尋：沒有伺服器，直接在瀏覽器裡比對標題與內文 */
(async () => {
	const q = (new URLSearchParams(location.search).get('s') || '').trim(), en = document.documentElement.lang.startsWith('en');
	const box = document.querySelector('.list-page'), form = box?.querySelector('.sform');
	if (!form) return;
	form.querySelector('input').value = q;
	const h1 = document.querySelector('main h1');
	h1.textContent = !q ? (en ? 'Search' : '搜尋') : en ? `Results for “${q}”` : `「${q}」的搜尋結果`;
	document.title = h1.textContent + document.title.replace(/^[^|–|]*/, ' ');
	const words = q.toLowerCase().split(/\s+/).filter(Boolean);
	const all = await (await fetch('../search.json')).json();
	const has = (t) => words.every((w) => t.toLowerCase().includes(w));
	const a = q ? all.filter((d) => has(d.t)) : [], b = q ? all.filter((d) => !has(d.t) && has(d.t + ' ' + d.x)) : [], list = [...a, ...b];
	if (!list.length) return;
	box.querySelector('.empty')?.remove();
	const p = document.createElement('p'), ul = document.createElement('ul');
	p.className = 'found';
	p.textContent = en ? `${list.length} result${list.length > 1 ? 's' : ''}` : `共 ${list.length} 筆`;
	ul.className = 'rows';
	ul.innerHTML = list.map((d) => `<li>${d.h}</li>`).join('');
	form.after(p, ul);
})();
