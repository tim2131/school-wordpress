// 把內容整理成一份 JSON 給 seed.php 匯入。用法：node build-seed.js <中文頁面> <中文內容> <英文頁面> <英文內容> <輸出資料夾>
const fs=require('fs'),[,,pz,cz,pe,ce,out]=process.argv;
const Z=[require('./'+pz),require('./'+cz)],E=[require('./'+pe),require('./'+ce)];
const back={zh:{},en:{}};
const link=(a,b,k)=>{for(const x of [...a.posts,...a.albums])if(x.alt)back[k][x.alt.split('/')[2]]??='/news/'+x.s+'/'};
link(E[1],Z[1],'zh');link(Z[1],E[1],'en');
const pathOf=p=>p.front?'/':'/'+(p.up?p.up+'/':'')+p.s+'/';
for(const[a,b]of[[Z[0],E[0]],[E[0],Z[0]]]){const has=new Set(b.pages.map(pathOf));for(const p of a.pages){p.alt??=has.has(pathOf(p))?pathOf(p):b.pages.find(q=>q.alt===pathOf(p))&&pathOf(b.pages.find(q=>q.alt===pathOf(p)));if(!p.alt)console.log('沒有對應頁',pathOf(p))}}
const build=([P,C],lang)=>{
 const posts=new Set([...C.posts,...C.albums].map(x=>x.s));
 const fix=u=>{u=u.replace(/^\/en\//,'/');const m=u.match(/^\/([a-z0-9-]+)\/$/);return m&&posts.has(m[1])?'/news'+u:u};
 const deep=v=>Array.isArray(v)?v.map(deep):v&&typeof v==='object'?Object.fromEntries(Object.entries(v).map(([k,x])=>[k,k==='url'?fix(x):deep(x)])):typeof v==='string'?v.replace(/(href=")(\/[^"]*)/g,(_,a,b)=>a+'{home}'+fix(b)).replace(/｜(\/[^\n]*)/g,(_,b)=>'｜'+fix(b)):v;
 for(const x of [...C.posts,...C.albums])x.alt=x.alt||back[lang][x.s]||'';
 return{lang,name:P.name,mods:P.mods,map:P.map,menu:P.menu,links:P.links?.map(([t,u])=>[t,fix(u)]),foot:P.foot,cats:P.cats,pages:deep(P.pages),posts:deep(C.posts),albums:C.albums,staff:C.staff,events:C.events}};
fs.mkdirSync(out,{recursive:true});
fs.writeFileSync(out+'/zh.json',JSON.stringify(build(Z,'zh')));fs.writeFileSync(out+'/en.json',JSON.stringify(build(E,'en')));
