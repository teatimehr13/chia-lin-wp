# 交接（2026-10-28）

2026-10-28 濃縮過：10/20～10/27 的完成細節改成下方「功能在哪裡」的索引，原文在 git（`git log -p handoff.md`）。

**下次從這裡開始（2026-10-29）**：**已上正式站**（見待辦 4）。上線項目都確認完了。剩下：伺服器要不要升級或刪 app 還沒決定；嘉林做過的東西收回 dev-tools（主要的已收回，見待辦 5）。以下是 10/29 上線前的紀錄——測試站已啟用 FluentSMTP，送詢價表單後 Gmail 收到通知信、產品縮圖正常；通知信標題列改成主色藍（`inc/site-info.php` 的 `email_color`）。LINE 常數也設好了（從 Local 的 `wp-config.php` 複製，值沒經過對話），LINE 推播與縮圖正常。效能也測了（PageSpeed API 的免費額度沒帶金鑰時常是用完的，改用本機 `npx lighthouse@12 <網址> --only-categories=performance --form-factor=mobile`，評分方式相同）：手機版首頁 99、產品列表 95～98、產品內頁 99，CLS 都是 0。但 Google PageSpeed 網頁版實測首頁手機 57（FCP 8.4 秒），本機也偶爾出現 57，**不是偶發**：分數在 57 與 95+ 之間跳。原因是字體（21 個切片約 1.3MB）：Lighthouse 用「第一次繪製前下載的檔案」換算慢速 4G，測試機若在字體開始下載後才畫出畫面，1.3MB 字體就被算進去（擋掉字體後本機 98～99）。**10/29 使用者決定維持現狀**：Noto 切片是常見做法（worldftl.com 同做法手機 56），對真實訪客影響小、不影響排名（作品集沒有真實使用者數據）。評估過的選項：A 字體延後載入（不做，晚換字更突兀）；B 縮成一個檔約 412KB（慢速手機換字 8.7→3.7 秒，要多一套產生流程、新字先用系統字體）；C 中文改系統字體（Seiko、kanemitsu.co.jp 的做法，最快；但 Windows 是微軟正黑體，標題變細、標點靠下，對照圖看過，外觀打折）。之後想讓分數穩定時優先考慮 B。剩下的建議都是小的：JPG 沒轉 WebP（刻意的）、列表卡片圖比顯示尺寸大（約省 400KB，但在畫面下方、延遲載入，不影響分數），先不處理。待辦 2 完成。

**SSH 操作方式（使用者選的）**：Claude 不直接 SSH 進伺服器，而是給指令（附一句白話說明），由使用者在提示框用 `! ` 執行。

**2026-12-06 資安檢查**（外部檢查清單 17 項，逐項對過程式與正式站）：**程式已部署到測試站與正式站並實測（users API 404、作者頁 301 回首頁、送留言 403）**——主題新增 `inc/security.php`：關留言與 pingback（`comments_open`／`pings_open` 回 false，`wp-comments-post.php` 回 403）、未登入拿掉 `/wp/v2/users`（登入後編輯器照常）、網站地圖不列作者、作者頁與 `?author=` 301 回首頁；`site-inquiry` 通知信 Reply-To 只放 Email（`wp_mail()` 先用逗號切開再解析名稱，加引號沒用）。**還沒做（要在後台／主機操作）**，照順序：~~① 正式站管理員（ID 2）改名~~（12-07 完成：顯示名稱、暱稱「嘉林藥品」，nicename `chialin`；登入帳號仍是 email，WordPress 不能改；RSS、oEmbed、文章 API、網站地圖都查過沒有 email）；~~② Cloudflare 登入挑戰~~（早就有：網域 itsmehenry.com 的自訂規則「Protect WordPress Login」，URI Path 等於 `/wp-login.php` → Managed Challenge，沒限定網址，嘉林也受保護；12-07 實測登入頁 403＋`Cf-Mitigated: challenge`）；③ **12-07 使用者決定先不換**（作品集；檔案只公開幾分鐘、檔名難猜；LINE token 只能發給好友、Turnstile secret 不能用來繞過、salt 還要資料庫雜湊、資料庫不對外。LINE 收到不明訊息，或這組 LINE、Brevo 要給真的客戶用時再換）。原本的換法：換 LINE token、Turnstile secret，兩站 salt 一起換——正式站與測試站的 `LOGGED_IN_KEY`／`_SALT` 相同（10/29 資料庫推到正式站、wp-config 沒覆蓋，Brevo 金鑰照樣解得開），所以 11/24 外洩的測試站備份也含正式站 salt；FluentSMTP 用這兩組加密，換完兩站都要重填 Brevo 金鑰、寄測試信。有空再做：UptimeRobot 監控。不做：Varnish 排除、XML-RPC、`DISALLOW_FILE_EDIT`（都已做）、nonce 改靠 Turnstile、JSON-LD、GA、個資、頻率限制、LINE log 節流。

**2026-11-24 Cloudflare Turnstile**（本機、測試站、正式站都啟用）：外掛 `site-inquiry` 新增 `includes/turnstile.php`，主題詢價區塊在送出鈕前呼叫 `site_inquiry_captcha()`、`view.js` 在 token 空的時候先擋（用法、測試金鑰、上線步驟見 `site-inquiry/README.md`）。三站共用一個 widget（Hostname：`chia-lin-new.local`、`wordpress-1490966-6754328.cloudwaysapps.com`、`chia-lin.itsmehenry.com`），金鑰 `SITE_INQUIRY_TURNSTILE_SITE_KEY`／`_SECRET` 寫在各站 `wp-config.php`（不進 git）。英文聯絡頁 2523 的 `captchaMessage`、`captchaPending` 三站都補了（資料庫，不隨部署）。測試站、正式站的 `wp-config.php` 改前備份在各 app 的 `private_html/wp-config.php.bak-before-turnstile`。測試站備份一度放在 `public_html`、可被下載約幾分鐘（已移走並清 Varnish）；換不換測試站資料庫密碼與 LINE token 使用者還沒決定。實測：正式金鑰的 token 約 294 秒過期、欄位變空，約 60 秒後自動換新。正式站送出整個流程（信、LINE、後台紀錄）由使用者自己送一筆確認。

**2026-11-10 code review 小項**：主視覺檔名 `ChatGPT-Image-2026年7月28日-下午02_26_51.webp` → `hero-pharmacy.webp`（附件 2166，本機與正式站都改，用 dev-tools `rename-media.php`，ID 不變、頁面不用動；正式站已清 Varnish。測試站沒改）。同一份 review 的其他項使用者決定不做：列表頁 `/products/`、`/news/` 的 description 用預設那句；`twitter:card` 維持 `summary_large_image`（不分享到 X，LINE、FB 不看這個標籤）；首頁標題只有「嘉林藥品」；不加 Organization JSON-LD（會告訴搜尋引擎這是官方網站，和頁尾「非官方網站」矛盾）。沒用到的 ChatGPT 圖 1139、2162 在本機與正式站都刪了（本機 Windows 刪附件時中文檔名的縮圖沒跟著刪，手動清掉；正式站正常）。

**2026-11-05 上線收尾**（本機、測試站、正式站都完成）：網站標題 `chia-lin` → 「嘉林藥品」（英文在 Polylang 翻譯字串設 “Chia Lin Pharmaceutical”）；中文聯絡頁 555 標題 `contact` → 「聯絡我們」；新增 `inc/seo.php`（meta description、OG、預設分享圖 `assets/images/share.jpg`（使用者決定用網站圖示：600×600 正方形、圖示佔九成，白底；試過 1200×630 主視覺＋文字、1200×630 圖示置中，後者在 LINE 預覽白邊太多。圖示原檔只有 68px，放大有點糊，使用者接受。網址帶 `?v=<檔案修改時間>`，因為 Cloudflare 會快取舊圖）、沒設網站圖示時用 `assets/images/favicon.ico`）；產品主圖替代文字沒寫時用「名稱 圖片 N」（卡片圖刻意 `alt=""`＋`aria-hidden`，不改）；頁尾加「作品集展示，非官方網站。」（`site-footer/render.php`，固定文字）。正式站 ACF 6.8.11、FluentSMTP 2.4.5 已更新，Twenty Twenty-Five 兩站都刪了。聯絡資訊維持真實資料（使用者決定）。這些檢查已寫進 dev-tools `新案子流程.md` 第 8 步。

## 環境

- **主題原始碼**：`C:\Users\a5432\projects\chia-lin-wp\chia-lin`（junction 到 Local 站 `chia-lin-new`，https://chia-lin-new.local）
- **詢價外掛** `site-inquiry`、**型錄資料外掛** `site-catalog`：都 junction 到 plugins，通用版在 `dev-tools/plugins/`，改外掛時兩邊同步。
  - site-inquiry：送出處理、通知信、後台詢價紀錄、LINE；主題只負責表單外觀，嘉林的設定在 `inc/site-info.php` 的 filter。
  - site-catalog：藥品 `drug`、分類 `drug_category`、ACF 欄位群組存在 `site-catalog/acf-json/`（在 ACF 後台改，JSON 自動更新，記得 commit）；相簿欄位 `extra_images` 在 `site-catalog/config.php`。
- **git**：repo `C:\Users\a5432\projects\chia-lin-wp`，分支 main；commit 用 `git -c core.autocrlf=false commit`。push 到 main 且改到主題或外掛時會自動部署到測試站。
- **建置**：`npm run build`（`wp-scripts` 加 `--experimental-modules`，`webpack.config.js` 另外加了共用模組 `src/modules/*.js`）。`build/` 有 commit，部署不重新建置，**改 `src/` 後要先 build 再 commit**。`assets/` 的 CSS、JS 不打包（評估過：壓縮合併只省約 19KB，不值得）。
- **wp-cli**：Local 的 PHP 8.2 要加 `-d extension=mysqli` 等參數並指定 `mysqli.default_port=10091`。首頁 post 447，聯絡我們 555。
- **注意**：本機 `wp-config.php` 有 LINE 推播常數，實際送出詢價表單會推播到真的 LINE；測試時先用 mu-plugin 攔下 `pre_http_request`（api.line.me）與 `pre_wp_mail`，測完刪掉。

## 檢查工具

- 帳號：Local 管理員 `wp-check`（ID 6），帳密在專案根目錄 `.wp-check.json`（不進 git）。
- 執行（在 dev-tools）：`node parity-run.mjs <嘉林>/chia-lin/theme-check.json --parallel 1`、`node interact-check.mjs <嘉林>/chia-lin/theme-check.json`，兩個不要同時跑（Local 會 502）。
- 2026-10-29 結果（選單、輪播改新寫法後）：parity 全部一致、interact-check 全部通過（39 項）。跑之前若產品分類頁、`/en/` 在本機是 404，是本機網址規則過期：`python dev-tools/wp.py --site chia-lin-new rewrite flush`（等同後台「永久連結」按儲存）。
- `theme-check.json` 的 `parity.frontOnly` 列出只在前台出現的元素，各目標的略過都寫了原因；沒設 `modules`（class 名稱和 dev-tools 模組不同）。

## 合作方式

- **文案、設計**：修改前先跟使用者討論，確認後才改。
- **網站上的修改**：不用截圖，使用者自己重新整理看。比較多個版本時才用模擬圖（只在瀏覽器臨時套用）。
- **省 token**：圖片用 `Start-Process` 打開給使用者看；自己確認時優先用程式量數值。
- **斷點、間距與字級怎麼隨寬度變、`theme.json` 與 `base.css` 怎麼分**：見 `docs/css-rules.md`（斷點只用 991、767、478；767 以下固定、768 起流動）。
- 使用者不熟伺服器、快取這類原理：解釋用白話＋比喻，先給結論和建議；回答前先查證或實測，不要被質疑就改答案。

## 功能在哪裡（10/20～10/27 完成，細節看程式註解與 git）

- **設計規則**：顏色、字級在 `theme.json`，間距、寬度在 `base.css` 的 `--chln-*`（規則與共用值見 `docs/css-rules.md`）。
  - 色票 slug 避開 WordPress 通用 class（`body-text`、`heading-text`、`divider`），字級 slug 不要「字母＋數字」。按鈕 `.button`／`.button-outline`／`.button-arrow`（`base.css`）。
- **首頁**：各區塊在 `src/blocks/`；輪播 Swiper 11（Script Module `src/modules/slider.js`，Swiper 由 npm 打包、只帶 A11y＋Autoplay；最新品項區塊呼叫 `chln_use_slider()` 才載入）；服務卡片插圖 `assets/images/services/*.svg`；最新消息區塊 `chln/recent-news`。
- **產品**：卡片 `chln_drug_card()`（`inc/drug.php`）；列表頁不重載換頁用 Interactivity Router（`src/blocks/drug-archive/view.js`）；內頁 `src/blocks/drug-single`（縮圖換主圖 store `chln/drug-media`、WordPress 內建燈箱）。
- **詢價清單**：Interactivity API store `chln/inquiry`（`src/modules/inquiry.js`、`inc/interactivity.php`），存在 localStorage；換語言時透過 `/wp-json/chln/v1/inquiry-items` 換成該語言的產品。表單 `src/blocks/inquiry`，送出由 site-inquiry 處理。
- **最新消息**：WordPress 原生文章，列表 `/news/`、單篇，共用輸出 `inc/news.php`、樣式 `news.css`。
- **Header**：放大鏡與 991px 以下的手機選單都是原生 `popover`（開關、Esc、點外面關閉由瀏覽器處理，遮罩是 `::backdrop`，滑入動畫在 `motion.css`）；下拉由 `src/blocks/site-header/view.js`（Script Module，跟著 Header 區塊載入）處理；語言切換在手機選單底部。
- **多語言（Polylang 免費版）**：中文預設、英文 `/en/`。`inc/i18n.php`（`chln_template_part()`、`chln_url()`、語言切換、REST 的語言過濾）；程式字串在 `languages/en_US.po`（改完跑 `wp i18n make-mo languages && wp i18n make-php languages`）；地址、詢價成功訊息在「語言 → 翻譯字串」。通知信與 LINE 強制中文。英文藥品是示範稿，作品集不做內容確認；新增藥品要另外建英文版。
  - **改內容時哪些要兩邊各改**（2026-11-02 查 Polylang「同步」設定：分類、主圖、頁面順序）：分類、主圖、排序改一邊就好；標題、內文、藥品欄位（成份、規格…）、**相簿 `extra_images`**、首頁與其他頁面的區塊內容，要切到另一個語言再改一次（欄位不同步是刻意的，同步會把英文蓋成中文）；顏色、版面在主題，跟語言無關。
- **隱私權政策**：中文 3（`/privacy-policy/`）、英文 3508（`/en/privacy/`），模板「設計版面」；頁尾連結 `.footer-legal`；表單下方說明 `chln_privacy_note()`。
- **配色切換**（2026-11-02，測試站、正式站都已部署；已收回 dev-tools 的 `color-schemes` 模組）：後台「外觀 → 配色」選平常的配色，或排期間（例如節日）自動換、到期換回。配色定義在 `inc/color-schemes.php`（預設藍、新年紅金、聖誕綠紅、綠色系），只換品牌色 `primary`、`primary-dark`、`accent`、`navy`、`hero-badge`，用 `:root:root` 蓋過色票變數，前台與編輯器一起換。新增色票 `accent`（強調色）：區段小標、服務卡片小標、首頁數字用它，平常等於主色（數字原本是深灰，使用者決定改藍）。服務卡片插圖改成 inline SVG（`chln_service_icon()`，`inc/icons.php`；編輯器用 `chlnEditor.serviceIcons`），檔案裡的藍改成主色的深淺（CSS 變數帶原色當預設，單獨開檔仍是藍色），漸層 id 加檔名前綴。換配色時透過 Proxy Cache Purge 的 `varnish_http_purge_events` 清整站，排程的起日、迄日隔天 0 點由 WP-Cron 再清一次。**測試站驗證過**（11/02）：後台存檔後全站換色並清 Varnish（`HIT`→`MISS`）；排程期間內自動用排程配色；伺服器排好迄日隔天 0 點的事件，用 `wp eval "do_action( 'chln_color_scheme_changed' );"` 觸發確認會清快取。**11/02 修正**：Proxy Cache Purge 的清除函式一定要一個參數，WP-Cron 執行沒參數的事件會 Fatal error（手動 `wp cron event schedule` 沒帶參數時踩到）；改成排程事件 `chln_color_scheme_switch` → `chln_color_scheme_purge()` 一律帶參數觸發 `chln_color_scheme_changed`。**排程也驗證完**（11/02，不用等到 11/04）：排程過期時自動用平常的配色（後台把期間改成昨天 → 馬上變回藍）；Cloudways 的 Cron Optimizer 約 1 分鐘內就執行到期的 `chln_color_scheme_switch`，快取 `HIT`→`MISS`。正式站 11/02 部署，沒有設配色（預設藍）。設計過程：模擬時發現只有主色像「單色換色」，加強調色讓節日有雙色感；金色用 `#9a6b14`（亮金 `#b8862b` 白底對比只有 3.2）。之後要抽回 dev-tools。
- **編輯器**：為了和前台一致改過預覽（`assets/css/editor.css` 等）；`add_editor_style` 會自動加 `.editor-styles-wrapper`，選擇器不要自己加，`:not()` 裡不要用逗號。

## 測試站與上線設定（10/28）

- **測試站**：Cloudways staging app `cjrqwucfxd`（https://wordpress-1490966-6754328.cloudwaysapps.com，從正式站 `hhzpxwwatb` chia-lin.itsmehenry.com 複製），伺服器 152.42.190.91（同台還有個人網站的 app）。內容已用 All-in-One WP Migration 從 Local 整站搬過去（不含主題）；用不到的佈景與外掛已刪，`wp-check` 已刪，「不讓搜尋引擎索引」有勾。staging 登入用 Local 的帳號。
- **自動部署**：`.github/workflows/deploy.yml`，rsync 上傳主題（依 `scripts/build.py` 的清單）與兩個外掛，完成後清 Varnish；約 30 秒。正式站在 GitHub Actions 手動按，environment `production` 還沒建。
  - SSH 金鑰在本機 `~/.ssh/chia-lin-deploy`（Cloudways Master Credentials，帳號 `master_gfysnxwrxs`）；GitHub Secrets：`SSH_PRIVATE_KEY`、`SSH_KNOWN_HOSTS`、`SSH_HOST`、`SSH_USER`，environment `staging` 的 `WP_CONTENT_PATH`。
  - `build.py` 已補上 `languages/` 與 drug、taxonomy、search 樣板；`dist/` 裡舊的 ZIP 不要用。
- **頁面快取（Varnish）**：
  - `wp-config.php` 加了 `define( 'PLL_COOKIE', false );`（Polylang 的 cookie 會讓 Varnish 從不快取）。看過的頁面約 0.4 秒。測速度用無痕視窗。
  - Varnish 排除 `/contact/`、`/en/contact-us/`（表單 nonce 會過期）。**聯絡頁維持不快取**（使用者決定）：從台灣約 1～2 秒，評估過「整頁快取、送出前抓新 nonce」，只省約 1 秒卻讓表單多一個會壞的環節，不做。
  - **Varnish 排除是每個 app 各自的設定，Cloudways Push 不會帶過去**：10/30 發現正式站聯絡頁被快取約 15 小時（`x-cache: HIT`），補設排除後確認不再快取。檢查方式：`curl -sI <聯絡頁>` 不應出現 `x-cache`／`Age`；nonce 是否有效可 POST `action=site_inquiry&site_inquiry_nonce=<值>&website=probe` 到 `admin-post.php`（填了防機器人欄位，只驗 nonce，不建紀錄、不寄信）：導回 `inquiry=sent` 是有效，`error` 是失效。主題也會讓有詢價區塊的頁面送出 `nocache_headers()`（`inc/site-info.php`，10/30 已部署到正式站）；Cloudways 的 Varnish 會不會只靠這個 header 就不快取還沒測（要暫時拿掉後台排除才測得出來），排除照樣保留。
  - 改內容後自動清快取用 **Proxy Cache Purge**（`wp-config.php` 的 `VHP_VARNISH_IP` 設 `127.0.0.1:8080`），當下清除、包含自訂分類頁。不用 Breeze（清除要等排程、不清自訂分類，已移除）。在 Cloudways 上每次都清整站，改完後每頁第一個訪客沒快取（伺服器上約 0.4～0.8 秒）。只改選單、分類名稱時要按後台頂端的「Purge Cache」。
- **Cloudways 開關**：Cron Optimizer 已開（`DISABLE_WP_CRON true` 時一定要開，不然排程完全不跑）。XMLRPC、Direct PHP Files Access 維持「關」（關＝已封鎖，實測過）。Object Cache Pro 開關沒開，但 Redis 已在用，實測開關對前台速度沒差，維持現狀。
- **資安（2026-11-02）**：正式站、測試站 `wp-config.php` 都加了 `DISALLOW_FILE_EDIT true`（後台檔案編輯器關閉）。正式站管理員只有使用者的帳號（ID 2），沒有應用程式密碼；`parts/` 沒被後台覆蓋（`wp_template_part`／`wp_template` 沒資料）。
- **伺服器**：1 核、1GB、跑 4 個 WordPress，偶爾負載高；要不要刪空的 app 或升級，使用者還沒決定。PHP 8.3（Local 是 8.2，之後可切 8.3 再跑檢查工具）。
- **網頁字體**：放在主題內（`assets/fonts/`，Google Fonts 的切片），CSS 合併、不擋畫面載入。慢速手機下測試站首頁 4.7 → 2.1 秒、產品頁 2.2 → 1.5 秒，版面不跳動。**改字體或字重時執行 `python chia-lin/scripts/fonts.py`**，不要手改 `fonts.css`。

## 圖片優化（2026-10-28 完成，本機與測試站都已套用）

- **PNG 改存 WebP**：`inc/images.php` 的 `chln_png_to_webp`。上傳 PNG 時另存 WebP 當原尺寸（PNG 留在主機，附件的 `original_image`），各尺寸也是 WebP；**thumbnail 維持 PNG**（詢價通知信、LINE 用，LINE 不支援 WebP）。JPG 不轉（已經夠小，卡片用的約 10～50KB）。
  - 測試站（Imagick）35 張產品 PNG 已 `wp media regenerate`：卡片實際用到的原尺寸 4485KB → 1267KB、medium_large 7156 → 1059KB、large 4525 → 601KB、medium 1265 → 379KB。正式站沿用測試站資料庫與 uploads，推上去就是轉好的。
  - **GD 的限制**：索引色（調色盤）PNG 用 GD 存 WebP 會寫出 0 位元組的檔案、WordPress 不會發現（`chln_is_gd_palette_png` 擋掉，這種圖原尺寸維持 PNG）。Local 用 GD，所以本機 22 張產品圖原尺寸是 PNG、13 張是 WebP；測試站與正式站用 Imagick，全部是 WebP。
  - 改之前確認過：資料庫沒有內文或設定引用這些 PNG 的檔名。
- **首頁輪播延遲載入**：卡片改成 lazy，`assets/js/slider.js` 在輪播接近畫面（一個畫面高）時全部改成立即載入。慢速 4G 手機：主視覺下載完 3.0 → 1.7 秒、LCP 3.2 → 1.8 秒；往下捲到輪播與自動輪播時沒有空白卡片（手機、桌機都測過）。
- 產品 PNG 的附件 ID（要重新產生時用）：`401 395 383 381 379 377 373 363 361 359 357 355 353 351 349 343 337 333 331 323 321 319 317 265 259 257 255 253 1137 249 1136 243 1135 121 101`。SSH 進測試站：`ssh -i ~/.ssh/chia-lin-deploy master_gfysnxwrxs@152.42.190.91`，WordPress 在 `/home/master/applications/cjrqwucfxd/public_html`。
- **字體（評估過，先不做）**：手機首頁下載約 1.3MB 字體（21 個切片、只用到 317 字）。實測改成「全站用字做成一個檔」（1346 字、三字重 412KB）：LCP 1.9 → 1.7 秒、字體換上 8.7 → 3.7 秒；因為字體不擋畫面，差別只在晚幾秒換字形，不值得多一套產生流程與新字備援。測試站 PageSpeed 明確點名字體時再處理。
- 量測方式：本機 Chrome（playwright-core，`channel: 'chrome'`）模擬慢速 4G（150ms、1.6Mbps）＋CPU 4 倍降速，看 FCP／LCP 與各類型下載量；Google PageSpeed API 的免費額度一天會用完。

## 待辦

1. ~~**需要使用者提供內容的**~~（10/29 使用者決定不做：作品集，沒有客戶提供內容）：欄位範例提示的文案；聯絡頁左欄的服務時間、LINE QR code。
2. **測試站還沒做的**：~~啟用 FluentSMTP 送一次表單~~（10/29 完成，Brevo 金鑰在測試站能解密，信與縮圖正常）；~~新增 LINE 常數~~（10/29 完成，手機 LINE 縮圖正常。**電腦版 LINE 在測試站看不到縮圖**，只有灰底：測過是測試站網址 `*.cloudwaysapps.com` 的憑證（SSL.com TLS ECC Root CA 2022，新的根憑證）電腦版 LINE 不認得，同一張圖用正式站網址（Let's Encrypt）就有圖、LINE 官方範例圖也有。程式不用改，上正式站後電腦版也要再確認一次） `SITE_INQUIRY_LINE_TOKEN`、`SITE_INQUIRY_LINE_TO`（token 由使用者自己貼進伺服器，不要貼在對話裡）；~~PageSpeed Insights 測首頁、產品列表、產品內頁~~（10/29 完成，見最上方）。
3. ~~**dev-tools**：嘉林改成起手專案的新寫法（選單、輪播）~~（10/29 完成，見上方 Header、首頁）。
4. ~~**上正式站**~~（2026-10-29 完成）：
   - 先備份正式站，再用 Cloudways 從 staging 推到正式站（檔案＋整個資料庫）。推送沒有覆蓋正式站的 `wp-config.php`，所以推之前就先加好 `PLL_COOKIE`、`VHP_VARNISH_IP`、LINE 常數（`DISABLE_WP_CRON` 原本就有）。
   - 推完確認：各頁 200、網址都換成正式站、外掛都啟用、FluentSMTP 測試信成功（Brevo 金鑰在正式站也解得開）。
   - Cloudways 後台（使用者設定）：Cron Optimizer 開、Varnish 排除 `/contact/` 與 `/en/contact-us/`、Upload Size 調回 30MB（伺服器層級，三個 app 都受影響）。
   - All-in-One WP Migration 已從正式站刪除（**測試站的還在**，可刪）。
   - GitHub environment `production` 已建（`WP_CONTENT_PATH`＝`/home/master/applications/hhzpxwwatb/public_html/wp-content`），已手動部署過一次。之後部署正式站：`gh workflow run deploy.yml -f target=production`（Claude 執行會被權限擋，由使用者執行）。
   - **使用者決定**：示範消息留著（作品集展示用）；詢價通知信收件人維持使用者的 Gmail；**「不讓搜尋引擎索引」維持勾選**（作品集不需要搜尋；用了嘉林藥品的名稱，避免被誤認成官方網站而收到真的詢價）。之後可考慮頁尾加「作品集展示，非官方網站」，文字要先討論。
   - 正式站送詢價表單：Gmail、手機與**電腦版 LINE 的縮圖都正常**（10/29 確認；測試站電腦版看不到是憑證問題，見待辦 2）。
   - **Cloudflare**：正式站網域在 Cloudflare 後面（DNS 也在 Cloudflare）。靜態檔案由台北節點快取，實測每個檔案比直連伺服器快約 3 倍；HTML 不快取（`DYNAMIC`），由 Varnish 處理。**不要開 Cache Everything**（Proxy Cache Purge 清不到 Cloudflare，聯絡頁 nonce 也會過期）。SSL 用 Full (strict)；寄信的 DNS 紀錄要保持「僅 DNS」。對外憑證是 Let's Encrypt。
   - 正式站 PageSpeed 手機（有 Cloudflare）：首頁 96、57（還是會跳，字體原因不變）、產品列表 99、產品內頁 95。
   - 登入後台時 Varnish 不給快取，每頁都由伺服器現做（1～2 秒，偶爾很久）；體驗速度要用無痕視窗。產品列表換頁加了載入提示（點的分類先變色、等超過 0.2 秒列表變淡，`src/blocks/drug-archive/view.js` 的 `go()`）。
   - **評估過、決定不做**（10/29，在瀏覽器實際看過）：最新品項的「目前那張放大」效果（參考 twn.brighteyesclinic.com 的患者回饋；適合人像照片，不適合產品）；最新品項左側加灰色色塊，連卡片改成服務項目外型（白底＋陰影）一起看過，使用者覺得不好看；色塊改成框線（灰、藍、四邊完整）也看過，不做。最新品項維持原樣，進度條、箭頭、大字浮水印都提過、沒採用。手機版最新品項改成靠左、露出下一張（已上線）。

5. **收回 dev-tools**（10/29 比對過；**(1)、(2) 與文件已收回**，dev-tools commit `d6b9f67`，還沒在新主題實際跑過；(3)～(5) 先不做，記在 dev-tools `更新紀錄.md`）：
   - 程式：(1) PNG 上傳存成 WebP、縮圖維持 PNG、擋 GD 調色盤 PNG（`inc/images.php`）；(2) 產品列表換頁載入提示（`drug-archive/view.js` 的 `go()`、`drug.css`，catalog 模組同一套 router）；(3) 輪播卡片圖延遲載入、接近畫面才全部載入（`src/modules/slider.js`）；(4) 手機選單開著時頁面不捲、滑入動畫、點下拉連結收合（`base.css`、`motion.css`、`site-header/view.js`）；(5) 自己提供網頁字體（`scripts/fonts.py`、`inc/assets.php`）。
   - 文件（`新案子流程.md`）：Cloudflare 注意事項；電腦版 LINE 讀不到 `cloudwaysapps.com` 的圖（在正式網域確認縮圖）；Cloudways Push 不覆蓋 `wp-config.php`（推之前先加設定、推完寄測試信確認 SMTP 金鑰）；PageSpeed 手機分數因中文字體切片在 57／95+ 間跳、登入時沒快取（測速用無痕）；本機分類頁或 `/en/` 404 時 `wp rewrite flush`。

## 資料庫裡的修改（不在 git）

Local 的資料庫已整個搬到測試站，從測試站推到正式站時會一起帶過去。只在「只搬部分內容」或「正式站沿用舊資料庫」時才需要逐項處理：

- 詢價外掛：舊的 `chia-lin-inquiry` 換成 `site-inquiry`；`wp-config.php` 的 `CHLN_LINE_*` 改名 `SITE_INQUIRY_LINE_*`；postmeta `inquiry_drug` → `inquiry_items`（post_type `inquiry`）；設定在 option `site_inquiry`。
- 型錄：啟用 `site-catalog`（先啟用 ACF），刪 CPT UI、Custom Gallery Meta Box，到「設定 → 永久連結」按儲存；資料不用搬。
- 內容：首頁 447（數據說明、about 主圖 2503、區塊順序、最新消息區塊、服務卡片 icon／eyebrow）、英文首頁 2522、聯絡 555／2523、隱私權 3／3508、最新消息頁 2510（`page_for_posts`）、主選單 59／頁尾選單 60、Polylang 設定與所有英文內容、藥品後台標籤、「設定 → 閱讀」每頁 5 篇。
- 修改前的備份在 `backups/db-content-2026-10/`（不進 git）。

## 起手專案規則（已和使用者確認）

- 前端腳本用 Script Module，跟著區塊載入。
- 有共用狀態的互動（清單、篩選、跨區塊 UI）用 Interactivity API；單純的效果（輪播、動畫、開關）用原生 JS 或套件。
- 外部套件用 npm 引入，打包進模組。
- 通知（Toast）、彈出框（Popover）自己寫，不另外裝套件。
- 畫面一律由 PHP（`render.php`）產生；需要不重載換頁時用 Interactivity Router：PHP 標出 `data-wp-router-region`，view module 只決定攔哪些連結。
- 橫向捲動的標籤列用原生捲動，不用輪播套件。
