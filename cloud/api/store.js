// 試用資料的儲存空間：有 Vercel Blob 就用 Blob（換主機也找得到），沒有就只留在這台主機
// 身分驗證用 Vercel 每次要求附上的短效權杖（OIDC），不存長期金鑰；也支援 BLOB_READ_WRITE_TOKEN
// HK_STORE_DIR＝本機與自動測試用資料夾代替
const zlib = require('node:zlib'), fs = require('node:fs'), P = 'sandbox/'; let token, storeId, blob;
const folder = (dir) => ({
  put: async (p, d) => { fs.mkdirSync(dir + '/sandbox', { recursive: true }); fs.writeFileSync(`${dir}/${p}`, d) },
  get: async (p) => (fs.existsSync(`${dir}/${p}`) ? { statusCode: 200, stream: fs.readFileSync(`${dir}/${p}`) } : null),
  list: async () => ({ blobs: fs.existsSync(dir + '/sandbox') ? fs.readdirSync(dir + '/sandbox').map((n) => ({ pathname: P + n, url: P + n })) : [] }),
  del: async (L) => L.forEach((p) => fs.rmSync(`${dir}/${p}`, { force: true })),
});
exports.init = () => { if (process.env.HK_STORE_DIR) { token = 'local'; blob = folder(process.env.HK_STORE_DIR) } else { token = process.env.BLOB_READ_WRITE_TOKEN; storeId = process.env.BLOB_STORE_ID; if (token || storeId) blob = require('@vercel/blob') } };
const auth = (oidc) => (token ? { token } : { storeId, oidcToken: oidc }), off = (oidc) => !blob || !(token || (storeId && oidc));
exports.get = async (id, oidc) => {
  if (off(oidc)) return null; const r = await blob.get(`${P}${id}.gz`, { access: 'private', useCache: false, ...auth(oidc) }); if (!r || r.statusCode !== 200) return null;
  const b = Buffer.from(await new Response(r.stream).arrayBuffer()), ver = b.readUInt32BE(0); return { ver, data: zlib.gunzipSync(b.subarray(4)) };
};
exports.put = async (id, ver, data, oidc) => {
  if (off(oidc)) return; const h = Buffer.alloc(4); h.writeUInt32BE(ver);
  await blob.put(`${P}${id}.gz`, Buffer.concat([h, zlib.gzipSync(data, { level: 5 })]), { access: 'private', allowOverwrite: true, addRandomSuffix: false, contentType: 'application/gzip', ...auth(oidc) });
};
exports.sweep = async (old, oidc) => {
  if (off(oidc)) return; const { blobs } = await blob.list({ prefix: P, limit: 1000, ...auth(oidc) }), L = blobs.filter((b) => old(b.pathname.slice(P.length, -3))).map((b) => b.url); if (L.length) await blob.del(L, auth(oidc));
};
