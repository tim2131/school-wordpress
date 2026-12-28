# 把截圖拼成一張：python3 sheet2.py 輸出 寬度(每張) 檔案…
import sys
from PIL import Image,ImageDraw
out,w=sys.argv[1],int(sys.argv[2]);fs=sys.argv[3:]
ims=[]
for f in fs:
    im=Image.open(f).convert('RGB');im=im.resize((w,int(im.height*w/im.width)));ims.append((f.split('/')[-1],im))
H=max(i.height for _,i in ims)+20
W=Image.new('RGB',(len(ims)*(w+12),min(H,4000)),'#888');d=ImageDraw.Draw(W)
for k,(n,i) in enumerate(ims):W.paste(i,(k*(w+12),18));d.text((k*(w+12)+4,3),n,fill='white')
W.save(out)
