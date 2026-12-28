// 逐頁檢查跑版：水平捲動、文字重疊、文字被切掉、文字超出畫面、孤字、英文站殘留中文、壞圖、壞連結
// node check.js <主機> <寬度…> [--only=路徑片段]
const {chromium}=require('playwright');const host=process.argv[2]||'http://localhost';const W=(process.argv[3]||'320,360,390,430,600,768,834,1024,1280,1440,1920').split(',').map(Number);const only=(process.argv.find(a=>a.startsWith('--only='))||'').slice(7);
(async()=>{const b=await chromium.launch();const seen=new Set(),q=['/','/en/'],bad=[];const p0=await b.newPage();
while(q.length){const u=q.shift();if(seen.has(u))continue;seen.add(u);const r=await p0.goto(host+u,{waitUntil:'domcontentloaded'});if(r.status()>=400){bad.push(u+' '+r.status());continue}
 const ls=await p0.evaluate(()=>[...document.querySelectorAll('a[href]')].map(a=>a.href).concat([...document.querySelectorAll('[data-video],[data-vtt]')].flatMap(x=>[x.dataset.video,x.dataset.vtt])));
 for(const l of ls){if(!l||!l.startsWith(host))continue;const x=l.slice(host.length).split('#')[0];if(/\.(pdf|webp|mp4|vtt)$/.test(x)||x.includes('hk_ics')){if(!seen.has(x)){seen.add(x);const s=await p0.request.get(host+x);if(s.status()>=400)bad.push(x+' '+s.status()+' ← '+u)}continue}
  const m=x.match(/[?&]m=(\d{4}-\d\d)/);if(m&&(m[1]<'2026-11'||m[1]>'2027-04'))continue;if(!seen.has(x))q.push(x)}}
const pages=[...seen].filter(u=>!/\.(pdf|webp|mp4|vtt)$/.test(u)&&!u.includes('hk_ics')).filter(u=>!only||u.includes(only)).concat(only?[]:['/?s='+encodeURIComponent('學校'),'/?s=zzzz','/en/?s=bus','/no-such-page/','/en/no-such-page/']);
console.log('頁數',pages.length,'壞連結',bad);
const N=6,jobs=[];for(const w of W)for(const u of pages)jobs.push([w,u]);let n=0;const out={};
await Promise.all([...Array(N)].map(async()=>{const c=await b.newContext({reducedMotion:'reduce'});const p=await c.newPage();let cur='';p.on('pageerror',e=>{(out['JS '+e.message]??=[]).push(cur)});
 while(jobs.length){const [w,u]=jobs.shift();cur=w+' '+u;await p.setViewportSize({width:w,height:w<768?844:900});await p.goto(host+u,{waitUntil:'load'});await p.evaluate(()=>document.fonts.ready);
 const r=await p.evaluate(en=>{const R=[],vw=document.documentElement.clientWidth;const D=document.documentElement;if(D.scrollWidth>vw+1)R.push('水平捲動 '+D.scrollWidth);
  const vis=e=>{if(!e.checkVisibility({checkOpacity:true,checkVisibilityCSS:true}))return false;const dt=e.closest('details:not([open])');if(dt&&!e.closest('summary'))return false;for(let x=e;x&&x!==document;x=x.parentElement){const s=getComputedStyle(x);if(s.visibility==='hidden'||s.display==='none'||+s.opacity===0)return false;if(x.classList.contains('sr')||x.classList.contains('skip')||x.classList.contains('hp'))return false}return true};
  const T=[],w=document.createTreeWalker(document.body,NodeFilter.SHOW_TEXT);while(w.nextNode()){const t=w.currentNode;if(!t.data.trim())continue;const e=t.parentElement;if(/^(SCRIPT|STYLE|NOSCRIPT|OPTION)$/.test(e.tagName)||!vis(e))continue;const g=document.createRange();g.selectNodeContents(t);const rs=[...g.getClientRects()].filter(r=>r.width>1&&r.height>1);if(rs.length)T.push({t,e,rs,s:t.data.trim()})}
  const clipBy=(e)=>{const o=[];for(let x=e.parentElement;x&&x!==document.body;x=x.parentElement){const s=getComputedStyle(x);if(/(hidden|clip|auto|scroll)/.test(s.overflowX+s.overflowY))o.push([x.getBoundingClientRect(),s])}return o};
  for(const x of T){const cl=clipBy(x.e);const scr=cl.some(([,s])=>/(auto|scroll)/.test(s.overflowX));
   for(const r of x.rs){if(!scr&&(r.right>vw+1||r.left<-1)&&!x.e.closest('dialog'))R.push('超出畫面「'+x.s.slice(0,16)+'」');if(!scr)for(const [c,s] of cl){if(/(hidden|clip)/.test(s.overflowX)&&(r.right>c.right+1.5||r.left<c.left-1.5))R.push('被切掉「'+x.s.slice(0,16)+'」');if(/(hidden|clip)/.test(s.overflowY)&&(r.bottom>c.bottom+3||r.top<c.top-3))R.push('上下被切「'+x.s.slice(0,16)+'」')}}
   // 孤字：中文最後一行只剩一個字
   const lines=[...new Set(x.rs.map(r=>Math.round(r.top)))];if(lines.length>1&&/[\u4e00-\u9fff]/.test(x.s)&&x.t.nextSibling===null){const l=x.rs[x.rs.length-1],fs=parseFloat(getComputedStyle(x.e).fontSize);if(l.width<fs*1.6&&/H[1-4]|B|A|SPAN|EM/.test(x.e.tagName))R.push('孤字「'+x.s.slice(-12)+'」')}
   // 英文單字被拆成兩行
   if(x.rs.length>1){for(const m of x.t.data.matchAll(/[A-Za-z][A-Za-z’']{3,}/g)){const q=document.createRange();q.setStart(x.t,m.index);q.setEnd(x.t,m.index+m[0].length);const y=[...q.getClientRects()].filter(r=>r.width>1);if(new Set(y.map(r=>Math.round(r.top))).size>1){R.push('單字被拆開「'+m[0]+'」');break}}}
   if(en&&/[\u3400-\u9fff]/.test(x.s)&&!x.e.closest('.lang'))R.push('英文站有中文「'+x.s.slice(0,16)+'」')}
  // 文字超出自己的方塊（沒有被切掉，但凸出去）
  for(const x of T){let e=x.e;while(e&&getComputedStyle(e).display==='inline')e=e.parentElement;if(!e||e.closest('.tabs-in,dialog,.tbl,.wp-block-table'))continue;if(e.scrollWidth>e.clientWidth+2&&e.clientWidth>0)R.push('文字凸出方塊「'+x.s.slice(0,16)+'」');
   for(let y=e;y&&y!==document.body;y=y.parentElement){const c=getComputedStyle(y);if(parseFloat(c.borderLeftWidth)>0&&parseFloat(c.borderRightWidth)>0){const q=y.getBoundingClientRect();if(x.rs.some(r=>r.right>q.right-3||r.left<q.left+3))R.push('文字貼到框線「'+x.s.slice(0,16)+'」');break}}}
  // 只有標題、下面沒有內容的區塊
  for(const k of document.querySelectorAll('.elementor-widget')){if(!vis(k))continue;const q=k.getBoundingClientRect(),y=[...k.children].map(x=>x.getBoundingClientRect()).filter(x=>x.height).map(x=>x.bottom);if(y.length&&Math.abs(q.bottom-Math.max(...y))>6)R.push('元件高度和內容差 '+Math.round(q.bottom-Math.max(...y))+'px「'+(k.dataset.widget_type||'')+'」')}
  for(const k of document.querySelectorAll('.elementor-widget')){if(!vis(k))continue;const b=k.querySelector('.elementor-widget-container')||k,h=b.querySelector('h2,h3');const rest=(b.innerText||'').replace(h?h.innerText:'','').replace(/\s+/g,'');if(k.className.includes('hk-')&&rest.length<12&&!b.querySelector('img,svg.map,table,form'))R.push('空的區塊「'+(h?h.innerText:k.className.match(/hk-\w+/)[0])+'」')}
  const B=T.flatMap(x=>x.rs.map(r=>({x,r}))).sort((a,b)=>a.r.top-b.r.top);const fixed=e=>{for(let y=e;y&&y!==document;y=y.parentElement)if(/fixed|sticky/.test(getComputedStyle(y).position))return true;return false};
  for(let i=0;i<B.length;i++)for(let j=i+1;j<B.length&&B[j].r.top<B[i].r.bottom;j++){const a=B[i],c=B[j];if(a.x===c.x)continue;const ox=Math.min(a.r.right,c.r.right)-Math.max(a.r.left,c.r.left),oy=Math.min(a.r.bottom,c.r.bottom)-Math.max(a.r.top,c.r.top);if(ox>2&&oy>Math.min(a.r.height,c.r.height)*.35&&!fixed(a.x.e)&&!fixed(c.x.e))R.push('文字重疊「'+a.x.s.slice(0,10)+'」「'+c.x.s.slice(0,10)+'」')}
  // 按鈕、輸入框互相重疊
  const E=[...document.querySelectorAll('main a,main button,main input,main select,main textarea,main summary')].filter(e=>vis(e)&&!e.classList.contains('cover')&&!e.closest('dialog')).map(e=>({e,r:e.getBoundingClientRect()})).filter(x=>x.r.width);
  for(let i=0;i<E.length;i++)for(let j=i+1;j<E.length;j++){const a=E[i],c=E[j];if(a.e.contains(c.e)||c.e.contains(a.e))continue;const ox=Math.min(a.r.right,c.r.right)-Math.max(a.r.left,c.r.left),oy=Math.min(a.r.bottom,c.r.bottom)-Math.max(a.r.top,c.r.top);if(ox>2&&oy>2&&!a.e.closest('.vd')&&!(a.e.closest('.sl')&&c.e.closest('.sl')&&(a.e.closest('.arw')||c.e.closest('.arw'))&&false))R.push('按鈕重疊「'+(a.e.textContent.trim()||a.e.getAttribute('aria-label')||'').slice(0,10)+'」「'+(c.e.textContent.trim()||c.e.getAttribute('aria-label')||'').slice(0,10)+'」')}
  for(const i of document.images){const q=i.getBoundingClientRect();if(vis(i)&&(q.height<8||q.width<8))R.push('圖片被壓扁 '+i.src.split('/').pop())}
  for(const i of document.images)if(i.complete&&!i.naturalWidth&&i.getAttribute('src'))R.push('壞圖 '+i.src);
  if(en){for(const e of document.querySelectorAll('[aria-label],[alt],[title],[placeholder]'))for(const k of ['aria-label','alt','title','placeholder']){const v=e.getAttribute(k);if(v&&/[\u3400-\u9fff]/.test(v)&&!e.closest('.lang'))R.push('英文站屬性有中文 '+k+' '+v)}if(/[\u3400-\u9fff]/.test(document.title))R.push('英文標題有中文')}
  return [...new Set(R)]},u.startsWith('/en/'));
 for(const x of r)(out[x]??=[]).push(cur);n++}}));
const k=Object.entries(out).sort((a,b)=>b[1].length-a[1].length);console.log('檢查',n,'問題種類',k.length);for(const [x,l] of k.slice(0,90))console.log(x,'×'+l.length,l.slice(0,3).join(' , '));await b.close()})()
