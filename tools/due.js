// 今天有沒有新文章該上架：有就更新 cloud/refresh.txt，推上去後兩個網站會重新建置。
// 用法：node tools/due.js          （每天由 .github/workflows/refresh.yml 執行）
//       node tools/due.js 2027-03-02 （假裝今天是這一天）
const fs = require('fs'), path = require('path');
const FILE = path.join(__dirname, '../cloud/refresh.txt');
const today = process.argv[2] || new Date(Date.now() + 8 * 36e5).toISOString().slice(0, 10);
const last = fs.existsSync(FILE) ? fs.readFileSync(FILE, 'utf8').trim() : '2026-12-31';
const due = ['content-zh', 'content-en', 'b-content-zh', 'b-content-en']
	.flatMap((f) => require('./' + f).posts)
	.filter((p) => p.d > last && p.d <= today);
if (due.length) {
	fs.writeFileSync(FILE, today + '\n');
	console.log(`上架 ${due.length} 篇：${due.map((p) => p.t).join('、')}`);
} else console.log('今天沒有要上架的文章');
