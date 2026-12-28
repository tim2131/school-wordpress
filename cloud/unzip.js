// 解壓縮（建置主機不一定有 unzip）：node unzip.js 檔案.zip 目的資料夾
const fs = require('fs'), path = require('path'), zlib = require('zlib'), [, , zip, out] = process.argv, b = fs.readFileSync(zip);
let e = b.length - 22; while (b.readUInt32LE(e) !== 0x06054b50) e--;
let p = b.readUInt32LE(e + 16), n = b.readUInt16LE(e + 10); const root = path.resolve(out);
for (; n--;) {
  const m = b.readUInt16LE(p + 10), size = b.readUInt32LE(p + 20), nl = b.readUInt16LE(p + 28), xl = b.readUInt16LE(p + 30), cl = b.readUInt16LE(p + 32), at = b.readUInt32LE(p + 42), name = b.toString('utf8', p + 46, p + 46 + nl);
  const f = path.resolve(root, name); if (!f.startsWith(root + path.sep)) throw new Error('不安全的路徑 ' + name);
  if (name.endsWith('/')) fs.mkdirSync(f, { recursive: true });
  else { const s = at + 30 + b.readUInt16LE(at + 26) + b.readUInt16LE(at + 28), d = b.subarray(s, s + size); fs.mkdirSync(path.dirname(f), { recursive: true }); fs.writeFileSync(f, m ? zlib.inflateRawSync(d) : d) }
  p += 46 + nl + xl + cl;
}
