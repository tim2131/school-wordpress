# 兩套學校 WordPress 網站

兩個 WordPress 多站台，各有中文站與英文站（共 4 個網站）。同一個自製外掛，兩個主題：

| | 禾川高級中學 | 澄遠大學會計學系 |
|---|---|---|
| 線上網站 | [中文](https://hechuan-highschool.vercel.app)・[English](https://hechuan-highschool.vercel.app/en/) | [中文](https://chengyuan-accounting.vercel.app)・[English](https://chengyuan-accounting.vercel.app/en/) |
| 試用後台 | [一鍵進入](https://hechuan-highschool.vercel.app/demo)，不用帳號 | [一鍵進入](https://chengyuan-accounting.vercel.app/demo)，不用帳號 |
| 主題 | `hechuan`（OceanWP 子主題） | `chengyuan`（OceanWP 子主題，版型和 `hechuan` 共用） |
| 內容 | 36 頁、38 則消息、8 本相簿（中英各一份） | 26 頁、25 則消息、14 本相簿（中英各一份） |

學校、人物、照片與內容皆為虛構，插圖都是為這個專案重新畫的。試用後台時，每位訪客改的是自己那一份，兩小時後清除；想長期編輯，用下面的 Docker 在自己的電腦啟動。

> 設計延伸自我做過的學校網站經驗，程式從頭重寫。開發過程使用 AI（Claude）協作：我決定需求、設計方向與驗收，AI 協助寫程式與測試。

## 啟動（Docker）

```bash
docker compose up --build
```

第一次約 5–10 分鐘，會自動安裝 WordPress、中文語言包、OceanWP、Elementor，並匯入示範內容。

Windows 可以直接按兩下 `啟動網站.bat`：會先打開 Docker Desktop，網站好了自動開瀏覽器；不用時按兩下 `停止網站.bat`。

| | 網站 | 後台 |
|---|---|---|
| 高中 | http://localhost:8081　／　http://localhost:8081/en/ | http://localhost:8081/wp-admin/ |
| 會計系 | http://localhost:8082　／　http://localhost:8082/en/ | http://localhost:8082/wp-admin/ |

後台帳號 `editor`，密碼 `demo-local-only`（只有這台電腦連得到）。
`docker compose stop` 停止，內容會留著；`docker compose down -v` 全部清掉重來。

主題和外掛直接掛載 `src/`，改完重新整理就看得到。

## 雲端試用版（Vercel）

`cloud/` 把同樣的主題、外掛、內容放上 Vercel，不用安裝就能進後台：

```
一般瀏覽 ──→ 靜態頁（不啟動 PHP，直接開）
/demo ─────→ 發一份試用資料 → WordPress 後台（自動登入）
               ├ 每位訪客一個 SQLite 檔，互相看不到
               ├ 內容真的有改才存檔（Vercel Blob），換主機也找得到
               └ 兩小時後清除；不寄信、不連外、不能裝外掛
```

- 建置時從官方網站下載 WordPress、Elementor、SQLite 驅動，安裝多站台、匯入內容、匯出靜態頁，全部在 `cloud/build.sh`。
- PHP 由 [ServerlessWP](https://github.com/mitchmac/serverlesswp-node) 提供。
- 本機測試：`cd cloud && npm ci && SITE=a HK_HOST=localhost:3000 HK_SCHEME=http npm run build && npm start`，另開視窗 `node test.js`。
- 部署：在 Vercel 匯入這個專案兩次，Root Directory 選 `cloud`，環境變數 `SITE` 分別填 `a`、`b`，再連一個 Blob 儲存空間。

## 開啟速度

- 中文字型只打包網站用到的字（`python3 tools/fonts.py`）：首頁字型從 18 個檔、1,082 KB 降到 5 個檔、374 KB。編輯打了沒有的字，會自動補下載，不會缺字。
- 一般瀏覽是靜態頁，不啟動 PHP；圖片用 WebP，畫面外的圖捲到才下載。

## 只用 Elementor 免費版

Elementor Pro 才有的頁籤、輪播、文章列表、表單，改用自製外掛 `hechuan-kit` 的 16 個 Elementor 元件：

| 元件 | 重點 |
|---|---|
| 公告 | 頁籤、分頁、載入更多。網址會記住頁籤與頁數，按上一頁不會跳回第一個頁籤 |
| 頁籤列 | 手機可以左右滑，下面有橫軸可以拖，選到的自動移到中間 |
| 相簿 | 文章發布後自動出現；可以拖拉排序、置頂，在 Elementor 編輯器裡也能直接拖 |
| 輪播 | 箭頭、圓點、暫停、手機滑動、鍵盤；文字是真的文字，不是圖片 |
| 行事曆 | 後台新增活動就會出現，可以下載 .ics |
| 表單 | 送出後存在後台「收件匣」，不寄到外部服務 |
| 自訂程式碼 | 對應 Elementor Pro 的 Custom Code：選「放在哪裡」「套用到哪些頁面」，不用改主題檔案 |
| 其他 | 卡片、快速連結、師資、手風琴、時間軸、影片與字幕、圖文、影音專區、網站導覽 |

頁尾的地圖用 Elementor 內建的「Google 地圖」元件（免費，不用申請金鑰）：到「範本 → 頁尾地圖」改地點、縮放和高度，每一頁一起換。捲到頁尾才載入，不影響開頁速度。

另外有「發布前檢查」：文章列表會標出沒有封面、還沒有英文版、連結打不開，或看起來像測試的文章。

顏色在「外觀 → 自訂 → 學校網站設定」可以改，整個網站一起換；個別的外觀微調寫在「附加 CSS」。

父主題 OceanWP 只當底：它的樣式、程式和選項頁這裡用不到，由 `src/themes/hechuan/inc/oceanwp.php` 全部關掉，頁面比較輕，後台也沒有按了沒反應的設定。

## 資料夾

```
src/themes/hechuan      高中主題（兩套共用的版型結構在 base.css，外觀在 skin.css）
src/themes/chengyuan    會計系主題，只放不一樣的地方
src/plugins/hechuan-kit 16 個 Elementor 元件、相簿、行事曆、表單、自訂程式碼、後台檢查
src/custom/             附加 CSS 與自訂程式碼的內容，安裝時匯入後台
tools/                  示範內容（*-zh.js、*-en.js）、匯入、匯出、檢查程式
media/                  插圖、影片、字幕、PDF
docker/                 安裝腳本
cloud/                  雲端試用版（Vercel）
```

## 檢查

```bash
cd tools
npm i playwright && npx playwright install chromium
node check.js http://localhost:8081    # 11 種寬度逐頁檢查：跑版、文字重疊、被切掉、孤字、空區塊、壞連結
node act.js http://localhost:8081      # 桌機、平板、手機 × 中英文的功能測試
```

改了示範內容之後，在 `tools/` 執行 `node build-seed.js pages-zh.js content-zh.js pages-en.js content-en.js ../media/seed-a`（會計系是 `b-` 開頭的四個檔案、`../media/seed-b`），再 `docker compose down -v && docker compose up`。

### 日期不會過期

- 文章照日期上架：`tools/content-*.js` 可以先寫好之後的文章，WordPress 後台會顯示「已排程」。`.github/workflows/refresh.yml` 每天看一次，到日期才重新建置（`node tools/due.js`）。
- 靜態頁打開時用今天的日期重算：月曆翻到這個月、標出今天，過了截止日顯示「已截止」，頁尾年份跟著換（`main.js` 的「日期」那一段）。
- 首頁輪播和各頁的時程只寫「1 月上旬」這種每年都適用的說法，確切日期寫在文章和行事曆。

每次推上 GitHub，會自動用 Docker 從頭安裝、檢查，再把匯出的展示版發布到 GitHub Pages。

## 授權

主題與外掛以 GPL-2.0-or-later 授權（與 WordPress、OceanWP 相同）；OceanWP、Elementor 在安裝時從 WordPress.org 下載，不放在這個專案裡。字型 Noto Sans TC、Roboto、Roboto Slab、Stardos Stencil 為 SIL OFL 1.1／Apache 2.0，授權文件在 `src/themes/hechuan/assets/fonts/`。
