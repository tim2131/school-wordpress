#!/usr/bin/env python3
"""把網站實際用到的中文字做成小字型檔，第一次打開只下載一份，不用下載十幾段。

用法：python3 tools/fonts.py <NotoSansTC[wght].ttf>      （字型來源：github.com/google/fonts 的 ofl/notosanstc）
需要：pip install fonttools brotli

輸出（每個主題各一組，放在 <主題>/assets/fonts/）：
  tc-1.woff2   首頁和多數頁面都會用到的字
  tc-2.woff2   其他頁面才會用到的字
  tc-en.woff2  英文站偶爾出現的中文（例如「繁體中文」）
編輯在後台打了這裡沒有的字，會自動改用 fonts-more.css 的完整字型分段，不會缺字。
改了示範內容之後重跑一次，再重新發布。
"""
import hashlib, collections, glob, json, os, re, subprocess, sys

ROOT = os.path.dirname(os.path.dirname(os.path.abspath(__file__)))
os.chdir(ROOT)
SRC = sys.argv[1]
KEEP = '「」『』，。、；：？！（）【】《》〈〉…—～·・％＋－／＆　'


def cjk(s):
    return {c for c in s if ord(c) > 0x2E7F or c in '…—‘’“”'}


def plain(html):
    return re.sub(r'<script[\s\S]*?</script>|<style[\s\S]*?</style>|<[^>]+>', ' ', html)


def php_text(*dirs):
    out = ''
    for d in dirs:
        for f in glob.glob(f'{d}/**/*.php', recursive=True):
            out += re.sub(r'/\*[\s\S]*?\*/|(?<!:)//[^\n]*', '', open(f, encoding='utf8').read())
    return out


def subset(chars, out):
    u = ','.join(f'U+{ord(c):04X}' for c in sorted(chars))
    subprocess.run([sys.executable, '-m', 'fontTools.subset', SRC, f'--unicodes={u}', '--flavor=woff2', '--layout-features=*', f'--output-file={out}'], check=True)
    return u, os.path.getsize(out)


for seed, theme, used in (('a', 'hechuan', ['src/themes/hechuan']), ('b', 'chengyuan', ['src/themes/hechuan', 'src/themes/chengyuan'])):
    zh = json.load(open(f'media/seed-{seed}/zh.json', encoding='utf8'))
    ui = cjk(php_text('src/plugins/hechuan-kit/widgets', 'src/plugins/hechuan-kit/inc', *used))
    every = cjk(json.dumps(zh, ensure_ascii=False)) | ui
    # 一個字出現在幾頁／幾篇：四個以上，或出現在首頁、選單、頁尾，就放第一份
    count = collections.Counter()
    for item in zh['pages'] + zh.get('posts', []):
        count.update(cjk(plain(json.dumps(item, ensure_ascii=False))))
    first = {c for c, n in count.items() if n >= 4} | cjk(json.dumps(zh['pages'][0], ensure_ascii=False)) | set(KEEP)
    for k in ('name', 'menu', 'foot', 'links', 'mods', 'cats'):
        first |= cjk(json.dumps(zh.get(k), ensure_ascii=False))
    first &= every | set(KEEP)
    first |= set('首頁搜尋回到列表上下一則看全部更多載入中文年月日星期一二三四五六張截止')
    en = json.dumps(json.load(open(f'media/seed-{seed}/en.json', encoding='utf8')), ensure_ascii=False)
    out = f'src/themes/{theme}/assets'
    os.makedirs(f'{out}/fonts', exist_ok=True)
    css = '/* 由 tools/fonts.py 產生，不要手動改 */\n'
    for name, family, chars in (('tc-2', 'Noto Sans TC Variable', every - first), ('tc-1', 'Noto Sans TC Variable', first), ('tc-en', 'TC EN', cjk(en) | set('繁體中文，。、「」'))):
        u, size = subset(chars, f'{out}/fonts/{name}.woff2')
        ver = hashlib.md5(open(f'{out}/fonts/{name}.woff2', 'rb').read()).hexdigest()[:8]  # 字型有重做，網址就跟著換
        css += f'@font-face{{font-family:"{family}";src:url(fonts/{name}.woff2?v={ver}) format("woff2");font-weight:100 900;font-display:swap;unicode-range:{u}}}\n'
        print(theme, name, len(chars), '字', round(size / 1024), 'KB')
    open(f'{out}/fonts-site.css', 'w', encoding='utf8').write(css)
