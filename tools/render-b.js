// 會計系的圖片
const B=require('./art-b.js'),fs=require('fs');const {chromium}=require('playwright');const {execFileSync}=require('child_process');
const O='../media/b',Z=require('./b-content-zh.js'),E=require('./b-content-en.js'),J=JSON.stringify([require('./b-pages-zh.js'),require('./b-pages-en.js')]);
(async()=>{fs.mkdirSync(O,{recursive:true});const b=await chromium.launch(),p=await b.newPage();
const shot=async(svg,w,h,f)=>{await p.setViewportSize({width:w,height:h});await p.setContent(`<body style="margin:0">${svg.replace('<svg',`<svg width="${w}" height="${h}" style="display:block"`)}</body>`);await p.screenshot({path:f})};
const webp=async(n,svg,w=1200,h=780,q=82)=>{const f=`${O}/${n}.webp`;if(fs.existsSync(f))return;await shot(svg,w,h,'/tmp/claude-0/rb.png');execFileSync('python3',['-c',`from PIL import Image;Image.open('/tmp/claude-0/rb.png').convert('RGB').save('${f}',quality=${q},method=4)`])};
const one=(n,s)=>B.rooms.includes(n)?B.room(n,s):B.scene(n,s+200);
const need=new Set([...Z.posts,...E.posts].map(x=>x.img.join('-')));for(const m of J.matchAll(/"\$img":"([a-z]+)-(\d+)"/g))if(!/^(al|bposter|face)/.test(m[1]))need.add(m[1]+'-'+m[2]);
for(const k of need){const [n,s]=k.split('-');await webp(k,one(n,+s))}
for(const a of Z.albums)for(let i=0;i<a.n;i++)await webp(`al-${a.k}-${i+1}`,B.scene(a.k,(i>>1)+221,i%3===0?0:i+20));
for(let k=0;k<4;k++)await webp('bposter-'+k,B.poster(k),1920,768,84);
await webp('bg-window',B.paleWin(),1920,840,70);await webp('bg-library',B.paleLib(),1920,840,70);await webp('face-w1',B.face(1),1000,1000);
for(const k of [0,1,2,3,7,8,9,10,11,12,14,18])await webp('face-'+k,B.face(k),480,600);
fs.mkdirSync('/tmp/claude-0/vidb',{recursive:true});const V={acct:['lounge','ledger','study','firm'],show:['poster','hall','ledger','pass']};
for(const [k,l] of Object.entries(V))for(let i=0;i<4;i++)await shot(one(l[i],60+i*3),1600,1040,`/tmp/claude-0/vidb/${k}${i}.png`);
await b.close();console.log(fs.readdirSync(O).length)})()
