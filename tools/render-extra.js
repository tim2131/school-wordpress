const A=require('./art.js'),fs=require('fs');const {chromium}=require('playwright');const {execFileSync}=require('child_process');
const OUT=process.argv[2]||'../media/a';
const V={day:['court','run','bus','court'],fair:['fair','cook','fair','award'],lib:['lib','book','lib','pc'],robot:['robot','pc','robot','stage']};
(async()=>{const b=await chromium.launch(),p=await b.newPage();
const shot=async(svg,w,h,f)=>{await p.setViewportSize({width:w,height:h});await p.setContent(`<body style="margin:0">${svg.replace('<svg',`<svg width="${w}" height="${h}" style="display:block"`)}</body>`);await p.screenshot({path:f})};
const webp=async(n,svg)=>{const f=`${OUT}/${n}.webp`;if(fs.existsSync(f))return;await shot(svg,1200,780,'/tmp/claude-0/r.png');execFileSync('python3',['-c',`from PIL import Image;Image.open('/tmp/claude-0/r.png').convert('RGB').save('${f}',quality=82,method=4)`])};
for(const [n,s] of [['court',31],['fair',32],['lib',33],['robot',34],['bus',9],['visit',3]])await webp(`${n}-${s}`,A.scene(n,s));
fs.mkdirSync('/tmp/claude-0/vid',{recursive:true});
for(const [k,list] of Object.entries(V)){for(let i=0;i<list.length;i++)await shot(A.scene(list[i],60+i*3,i),1600,1040,`/tmp/claude-0/vid/${k}${i}.png`)}
await b.close()})()
