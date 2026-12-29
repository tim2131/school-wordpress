// 功能測試：選單、輪播、頁籤、上一頁、載入更多、相簿、影片、表單、行事曆、鍵盤
const {chromium}=require('playwright');const H=process.argv[2]||'http://localhost',B=/acc(t|ounting)|8082/.test(H),LIFE=B?'/':'/life/',FAQ=B?'/courses/':'/faq/';
(async()=>{const b=await chromium.launch();let bad=0;const ok=(n,c,x='')=>{if(!c)bad++;console.log(c?'✓':'✗ 失敗',n,c?'':x)};
for(const [w,h] of [[1440,900],[820,1180],[390,844]])for(const L of ['','/en']){const c=await b.newContext({viewport:{width:w,height:h},hasTouch:w<1000}),p=await c.newPage();await c.route(/maps\.google|google\.com\/maps/,r=>r.abort());const err=[];p.on('pageerror',e=>err.push(e.message));const T=`[${w}${L}] `;
 await p.goto(H+L+'/',{waitUntil:'networkidle'});
 // 輪播
 const cur=()=>p.evaluate(()=>[...document.querySelectorAll('.sl-i')].findIndex(x=>x.classList.contains('on')));
 await p.click('.sl .arw.r');ok(T+'輪播下一張',await cur()===1);await p.click('.sl .arw.l');ok(T+'輪播上一張',await cur()===0);await p.click('.dots [data-to="2"]');ok(T+'輪播圓點',await cur()===2);
 // 選單
 const over=await p.$('.main-nav.over');const useBurger=await p.isVisible('.burger');
 if(useBurger){await p.click('.burger');await p.waitForTimeout(300);ok(T+'選單打開',await p.isVisible('#main-nav .menu > li > a'));const s=await p.$('#main-nav .menu > li.has-sub > .sub-btn');await s.click();ok(T+'子選單展開',await p.isVisible('#main-nav .menu > li.open > .sub-menu a'));await p.keyboard.press('Escape');await p.keyboard.press('Escape');await p.waitForTimeout(300);ok(T+'Esc 關閉選單',!(await p.isVisible('#main-nav .menu > li > a'))||!over&&w>1180);
  await p.click('.burger');await p.waitForTimeout(250);await p.click('#main-nav .menu > li > a[href$="/news/"]');await p.waitForLoadState('networkidle');ok(T+'選單連結',p.url().includes('/news/'),p.url());}
 else{await p.hover('#main-nav .menu > li.has-sub');await p.waitForTimeout(300);ok(T+'滑過展開子選單',await p.isVisible('#main-nav .menu > li.has-sub .sub-menu a'));await p.goto(H+L+'/news/',{waitUntil:'networkidle'})}
 // 頁籤與上一頁
 const nws='.hk-news';await p.click(nws+' .tabs-in a[data-tab]:nth-child(2)');await p.waitForFunction(()=>!document.querySelector('.part.busy')&&/tab[=-]/.test(location.href));const u2=p.url();ok(T+'切換頁籤網址',/tab[=-]/.test(u2));ok(T+'頁籤標示',await p.evaluate(()=>document.querySelector('.hk-news .tabs-in a:nth-child(2)').classList.contains('on')));const h2=await p.textContent(nws+' .part h2, '+nws+' .part li h3');
 await p.goBack();await p.waitForTimeout(600);ok(T+'上一頁回到第一個頁籤',await p.evaluate(()=>document.querySelector('.hk-news .tabs-in a:nth-child(1)').classList.contains('on')));
 await p.goto(u2,{waitUntil:'networkidle'});ok(T+'直接開帶頁籤網址',await p.evaluate(()=>document.querySelector('.hk-news .tabs-in a:nth-child(2)').classList.contains('on'))&&(await p.textContent(nws+' .part h2, '+nws+' .part li h3'))===h2);
 // 換頁
 const nx=await p.$(nws+' .pager .nx')||await (async()=>{await p.goto(H+L+'/news/',{waitUntil:'networkidle'});return p.$(nws+' .pager .nx')})();if(nx){const a=await p.textContent(nws+' .part li h3');await nx.click();await p.waitForFunction(()=>/pg[=-]2/.test(location.href)&&!document.querySelector('.part.busy'));await p.waitForTimeout(100);ok(T+'換到第 2 頁',(await p.textContent(nws+' .part li h3'))!==a)}else console.log('－',T+'這一站公告只有一頁');
 // 從列表第 2 頁點文章，「回到列表」要回到第 2 頁
 {await p.goto(H+L+'/news/',{waitUntil:'networkidle'});const n2=await p.$(nws+' .pager .nx');if(n2){await n2.click();await p.waitForFunction(()=>!document.querySelector('.part.busy')&&/pg[=-]2/.test(location.href));const u3=p.url();await p.click(nws+' [data-list] a.cover');await p.waitForLoadState('networkidle');await p.click('.art .center a.btn.line');await p.waitForLoadState('networkidle');await p.waitForTimeout(500);ok(T+'回到列表的同一頁',p.url()===u3,p.url()+' ≠ '+u3)}}
 // 分類標籤 → 分類頁
 // 載入更多
 await p.goto(H+L+LIFE,{waitUntil:'networkidle'});const n0=await p.$$eval('.hk-news [data-list]>li',x=>x.length);const m=await p.$('[data-more]');if(m){await m.scrollIntoViewIfNeeded();await m.click();await p.waitForFunction(n=>document.querySelectorAll('.hk-news [data-list]>li').length>n,n0);ok(T+'載入更多',true);const cl=await p.evaluate(()=>{const l=document.querySelectorAll('.hk-news [data-list]>li>*');return l[0].className===l[l.length-1].className});ok(T+'載入後樣式一致',cl)}
 // 影片
 const v=await p.$('[data-video]');if(v){await v.scrollIntoViewIfNeeded();await v.click();await p.waitForSelector('dialog video');await p.waitForTimeout(700);ok(T+'影片播放',await p.evaluate(()=>{const v=document.querySelector('dialog video');return v.readyState>=2&&v.textTracks.length===1}));await p.keyboard.press('Escape');await p.waitForTimeout(100);ok(T+'關閉影片',!(await p.$('dialog')))}
 // 相簿
 await p.goto(H+L+'/gallery/',{waitUntil:'networkidle'});await p.click('.al a');await p.waitForLoadState('networkidle');await p.click('.wp-block-gallery a');await p.waitForSelector('dialog.lb img');const t1=await p.textContent('.lb-n');await p.keyboard.press('ArrowRight');const t2=await p.textContent('.lb-n');ok(T+'相簿放大換張',t1!==t2,t1+t2);await p.click('[data-z]');ok(T+'相簿縮放',await p.$('.lb-im.z')!==null);await p.click('dialog [data-x]');await p.waitForTimeout(100);ok(T+'關閉相簿',!(await p.$('dialog')));
 // 行事曆
 await p.goto(H+L+'/calendar/',{waitUntil:'networkidle'});const c1=await p.textContent('.cal-h h3');await p.click('.cal-h a.cb:last-of-type');await p.waitForFunction(x=>document.querySelector('.cal-h h3').textContent!==x,c1);ok(T+'行事曆換月',/mon[=-]/.test(p.url()));
 // 手風琴
 await p.goto(H+L+FAQ,{waitUntil:'networkidle'});await p.click('.ac details:nth-child(2) summary');ok(T+'手風琴',await p.evaluate(()=>document.querySelector('.ac details:nth-child(2)').open));
 // 表單
 await p.goto(H+L+'/contact/',{waitUntil:'networkidle'});await p.click('form.fm [type=submit]');ok(T+'表單空白會提醒',(await p.$$eval('.fm .er:not([hidden])',x=>x.length))===3);await p.fill('.fm [name=name]','Test');await p.fill('.fm [name=email]','a@b');await p.fill('.fm [name=text]','hello '+w+L);await p.click('form.fm [type=submit]');ok(T+'信箱格式',(await p.$$eval('.fm .er:not([hidden])',x=>x.length))===1);
 await p.fill('.fm [name=email]','test@example.com');await p.click('form.fm [type=submit]');await p.waitForTimeout(1200);const done=await p.$('.fm-ok');ok(T+'表單送出',!!done||/太快|too/i.test(await p.textContent('.fm-s').catch(()=>'')),await p.textContent('.fm-s').catch(()=>''));
 // 回到最上面：從頁面最下面按，要真的回到最頂端；頁尾地圖要是 Google 地圖
 await p.goto(H+L+'/',{waitUntil:'load'});await p.evaluate(()=>scrollTo({top:1e6,behavior:'instant'}));await p.waitForTimeout(500);ok(T+'頁尾有地圖',await p.evaluate(()=>/google\.com\/maps/.test(document.querySelector('.site-foot .gmap iframe')?.src||'')));await p.click('.to-top');await p.waitForFunction(()=>scrollY<2,null,{timeout:6000}).catch(()=>{});ok(T+'回到最上面',await p.evaluate(()=>scrollY<2),await p.evaluate(()=>scrollY));
 // 語言切換：去到對應頁
 await p.goto(H+L+'/calendar/');await p.click('.lang >> visible=true').catch(async()=>{await p.click('.burger');await p.waitForTimeout(250);await p.click('.lang >> visible=true')});await p.waitForLoadState();ok(T+'語言切換到同一頁',p.url()===H+(L?'':'/en')+'/calendar/',p.url());
 // 搜尋
 if(over){await p.goto(H+L+'/');await p.click('.burger');await p.waitForTimeout(250);await p.fill('#main-nav [name=s]',L?'bus':'交通車');await p.keyboard.press('Enter');await p.waitForLoadState('networkidle')}else{await p.goto(H+L+'/');await p.click('[data-open=search]');await p.fill('#site-search [name=s]',L?'tax':'稅務');await p.keyboard.press('Enter');await p.waitForLoadState('networkidle')}
 ok(T+'搜尋有結果',(await p.$$('.rows li')).length>0);ok(T+'沒有程式錯誤',!err.length,err.join());await c.close()}
console.log(bad?'失敗 '+bad+' 項':'全部通過');await b.close()})()
