// 試用資料的儲存空間：有 Vercel Blob 就用 Blob（換主機也找得到），沒有就只留在這台主機
// HK_STORE_DIR＝本機與自動測試用資料夾代替
const zlib = require('node:zlib'), fs = require('node:fs'), P = 'sandbox/'; let token, blob;
const folder = (dir) => ({
  put: async (p, d) => { fs.mkdirSync(dir + '/sandbox', { recursive: true }); fs.writeFileSync(`${dir}/${p}`, d) },
  get: async (p) => (fs.existsSync(`${dir}/${p}`) ? { statusCode: 200, stream: fs.readFileSync(`${dir}/${p}`) } : null),
  list: async () => ({ blobs: fs.existsSync(dir + '/sandbox') ? fs.readdirSync(dir + '/sandbox').map((n) => ({ pathname: P + n, url: P + n })) : [] }),
  del: async (L) => L.forEach((p) => fs.rmSync(`${dir}/${p}`, { force: true })),
});
exports.init = () => { if (process.env.HK_STORE_DIR) { token = 'local'; blob = folder(process.env.HK_STORE_DIR) } else { token = process.env.BLOB_READ_WRITE_TOKEN; if (token) blob = require('@vercel/blob') } };
exports.enabled = () => !!token;
exports.get = async (id) => {
  if (!token) return null; const r = await blob.get(`${P}${id}.gz`, { access: 'private', useCache: false, token }); if (!r || r.statusCode !== 200) return null;
  const b = Buffer.from(await new Response(r.stream).arrayBuffer()), ver = b.readUInt32BE(0); return { ver, data: zlib.gunzipSync(b.subarray(4)) };
};
exports.put = async (id, ver, data) => {
  if (!token) return; const h = Buffer.alloc(4); h.writeUInt32BE(ver);
  await blob.put(`${P}${id}.gz`, Buffer.concat([h, zlib.gzipSync(data, { level: 5 })]), { access: 'private', allowOverwrite: true, addRandomSuffix: false, contentType: 'application/gzip', token });
};
exports.sweep = async (old) => {
  if (!token) return; const { blobs } = await blob.list({ prefix: P, limit: 1000, token }), L = blobs.filter((b) => old(b.pathname.slice(P.length, -3))).map((b) => b.url); if (L.length) await blob.del(L, { token });
};
