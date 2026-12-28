// 後台檢查與截圖：登入、控制台、文章列表（發布前檢查）、相簿排序、行事曆、Elementor 編輯器
// 用法：node admin.js <網站網址> <輸出資料夾> [英文站=1]   密碼用環境變數 WP_ADMIN_PASSWORD（預設是 Docker 的本機密碼）
const { chromium } = require('playwright'), fs = require('fs');
const H = process.argv[2] || 'http://localhost:8081', S = process.argv[3] || 'shots', B = /8082|acct/.test(H), PW = process.env.WP_ADMIN_PASSWORD || 'demo-local-only';
(async () => {
  fs.mkdirSync(S, { recursive: true });
  const b = await chromium.launch(), c = await b.newContext({ viewport: { width: 1440, height: 900 }, deviceScaleFactor: 2, locale: 'zh-TW' }), p = await c.newPage(), err = [];
  p.on('pageerror', (e) => err.push(p.url().slice(-50) + ' ' + e.message.slice(0, 140)));
  const shot = async (n) => { await p.waitForTimeout(600); await p.screenshot({ path: `${S}/${n}.png` }); console.log('✓', n) };
  await p.goto(H + '/wp-login.php'); await p.fill('#user_login', 'editor'); await p.fill('#user_pass', PW); await p.click('#wp-submit'); await p.waitForLoadState('networkidle');
  if (!p.url().includes('wp-admin')) throw new Error('沒有登入成功 ' + p.url());
  await p.evaluate(() => { for (const x of document.querySelectorAll('.notice,.update-nag,.welcome-panel')) x.remove() });
  for (const L of ['', '/en']) {
    const k = L ? 'en-' : 'zh-', go = async (u) => { await p.goto(H + L + '/wp-admin/' + u, { waitUntil: 'networkidle' }); await p.evaluate(() => { for (const x of document.querySelectorAll('.notice,.update-nag,.welcome-panel,.e-notice')) x.remove() }) };
    await go('index.php'); await shot(k + 'dashboard');
    await go('edit.php'); await shot(k + 'posts');
    // 發布前檢查：先放兩篇有問題的文章，拍完就刪掉
    const bad = await p.evaluate(async ([H, en]) => {
      const N = (await (await fetch(H + '/wp-admin/admin-ajax.php?action=rest-nonce')).text()).trim(), J = { 'X-WP-Nonce': N, 'Content-Type': 'application/json' }, ids = [];
      for (const x of en ? [['Library opening hours', '<p>See the <a href="' + H + '/library-hours/">new hours</a>.</p>'], ['校慶路跑開始報名', '<p>Sign up by Friday.</p>']] : [['圖書館寒假開放時間', '<p>開放時間請看<a href="' + H + '/library-hours/">這一頁</a>。</p>'], ['測試 校慶路跑報名', '<p>報名到星期五。</p>']]) ids.push((await (await fetch(H + '/wp-json/wp/v2/posts', { method: 'POST', headers: J, body: JSON.stringify({ title: x[0], content: x[1], status: 'publish' }) })).json()).id);
      return ids }, [H + L, !!L]);
    await go('edit.php'); await shot(k + 'check'); await go('index.php'); await shot(k + 'dashboard-check');
    await p.evaluate(async ([H, ids]) => { const N = (await (await fetch(H + '/wp-admin/admin-ajax.php?action=rest-nonce')).text()).trim(); for (const id of ids) await fetch(`${H}/wp-json/wp/v2/posts/${id}?force=true`, { method: 'DELETE', headers: { 'X-WP-Nonce': N } }) }, [H + L, bad]);
    await go('edit.php?page=hk-albums'); await shot(k + 'albums');
    await go('edit.php?post_type=hk_event'); await shot(k + 'events');
    await go('edit.php?post_type=hk_staff'); await shot(k + 'staff');
    await go('edit.php?post_type=hk_mail'); await shot(k + 'inbox');
    await go('edit.php?post_type=hk_code'); await shot(k + 'code');
    await p.click('.row-title'); await p.waitForSelector('#hk_code_box .CodeMirror'); await shot(k + 'code-edit');
    // 首頁＋自製元件清單
    const hid = await p.evaluate(async (u) => (await (await fetch(u)).json())[0].id, `${H}${L}/wp-json/wp/v2/pages?slug=home`);
    await p.goto(`${H}${L}/wp-admin/post.php?post=${hid}&action=elementor`, { waitUntil: 'load' });
    await p.waitForFunction(() => { const x = document.querySelector('#elementor-loading'); return window.elementor && x && getComputedStyle(x).display === 'none' }, null, { timeout: 120000 });
    await p.evaluate(() => { for (const x of document.querySelectorAll('#e-checklist,[id*=checklist],.e-notice-bar,#elementor-panel-get-pro-elements-sticky')) x.remove() ; try { window.$e.run('navigator/close') } catch (e) {} });
    await p.waitForTimeout(2500); await shot(k + 'editor-home');
    // 相簿牆在哪一頁：會計系英文站在首頁，其他在相簿頁
    const slug = B && L ? 'home' : 'gallery', id = await p.evaluate(async (u) => (await (await fetch(u)).json())[0].id, `${H}${L}/wp-json/wp/v2/pages?slug=${slug}`);
    const t0 = Date.now(); await p.goto(`${H}${L}/wp-admin/post.php?post=${id}&action=elementor`, { waitUntil: 'load' });
    await p.waitForFunction(() => { const x = document.querySelector('#elementor-loading'); return window.elementor && x && getComputedStyle(x).display === 'none' }, null, { timeout: 120000 });
    const f = p.frames().find((x) => x.url().includes('elementor-preview')); await f.waitForSelector('.hk-gallery .al'); console.log('  編輯器開啟', Date.now() - t0, 'ms');
    await p.evaluate(() => { try { window.$e.run('navigator/close') } catch (e) {} for (const x of document.querySelectorAll('#e-checklist,[id*=checklist],.e-notice-bar,#elementor-panel-get-pro-elements-sticky')) x.remove() });
    await f.evaluate(() => document.querySelector('.hk-gallery').scrollIntoView({ block: 'center' })); await p.waitForTimeout(1500); await shot(k + 'editor');
    // 直接在編輯畫面拖相簿：第 6 本拖到第 1 本前面，放開後要存起來
    const first = () => f.evaluate(() => [...document.querySelectorAll('.hk-gallery .al')].map((x) => x.dataset.id).slice(0, 7).join());
    const a = await first(), q = (await f.$$('.hk-gallery .al'))[5], t = (await f.$$('.hk-gallery .al'))[0], A = await q.boundingBox(), T = await t.boundingBox();
    await p.mouse.move(A.x + A.width / 2, A.y + 40); await p.mouse.down(); await p.mouse.move(A.x + A.width / 2 - 30, A.y + 44, { steps: 4 }); await p.mouse.move((A.x + T.x) / 2 + 60, (A.y + T.y) / 2 + 60, { steps: 6 }); await p.waitForTimeout(200); await shot(k + 'editor-drag');
    await p.mouse.move(T.x + T.width / 2, T.y + 60, { steps: 8 }); await p.mouse.up(); await p.waitForTimeout(1500); const z = await first();
    console.log(a === z ? '✗ 拖拉後順序沒變' : '✓ 拖拉後順序改變', a, '→', z); if (a === z) process.exitCode = 1;
    await shot(k + 'editor-after');
    const g = await (await c.newPage()); await g.goto(H + L + '/gallery/'); const w = await g.evaluate(() => [...document.querySelectorAll('.al')].map((x) => x.dataset.id || '').slice(0, 7).join()); console.log(w && w !== z ? '✗ 前台順序不同 ' + w : '✓ 前台順序一致'); await g.close();
  }
  if (err.length) console.log('程式錯誤：\n' + [...new Set(err)].join('\n'));
  await b.close();
})();
