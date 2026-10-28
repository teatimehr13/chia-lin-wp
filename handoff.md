# 交接（2026-10-28）

## 環境

- **主題原始碼**：`C:\Users\a5432\projects\chia-lin-wp\chia-lin`（junction 到 Local 站 `chia-lin-new`，https://chia-lin-new.local）
- **詢價外掛**：`site-inquiry`（junction 到 plugins）。通用外掛，原始版本在 `dev-tools/plugins/site-inquiry/`，改外掛時兩邊同步。負責送出處理、通知信、後台詢價紀錄、LINE；主題只負責表單外觀，嘉林的設定在 `inc/site-info.php` 的 filter（詢價清單接受藥品、品牌名稱與顏色）。
- **型錄資料外掛**：`site-catalog`（junction 到 plugins）。藥品 `drug`、分類 `drug_category`、ACF 欄位群組「產品資訊」都存在 `site-catalog/acf-json/`，取代 CPT UI；相簿欄位 `extra_images` 寫在 `site-catalog/config.php`，取代 custom-gallery-metabox。改結構時在 ACF 後台修改，JSON 會自動更新，記得 commit。通用版在 `dev-tools/plugins/site-catalog/`。
- **git**：repo 是 `C:\Users\a5432\projects\chia-lin-wp`，分支 main（最新 commit 用 `git log -1` 看）
  - commit 時用 `git -c core.autocrlf=false commit`
- **建置**：`npm run build`（`wp-scripts` 加 `--experimental-modules`，`webpack.config.js` 另外加了共用模組 `src/modules/*.js`）
- **wp-cli**：
  - Local 的 PHP 8.2 要加 `-d extension=mysqli` 等參數，並指定 `mysqli.default_port=10091`
  - 首頁是 post 447，聯絡我們是 post 555
- **注意**：本機 `wp-config.php` 有設定 LINE 推播（`SITE_INQUIRY_LINE_TOKEN`、`SITE_INQUIRY_LINE_TO`）。實際送出詢價表單會推播到真的 LINE，測試時先用 mu-plugin 攔下 `pre_http_request`（api.line.me）與 `pre_wp_mail`，測完刪掉。

## 檢查工具（2026-10-27 接上新版）

- 帳號：Local 網站的管理員 `wp-check`（使用者 ID 6），帳密在專案根目錄 `.wp-check.json`（不進 git）。上線前刪掉這個帳號。
- 執行（在 dev-tools 資料夾）：`node parity-run.mjs <嘉林>/chia-lin/theme-check.json --parallel 1`、`node interact-check.mjs <嘉林>/chia-lin/theme-check.json`。兩個不要同時跑，Local 會逾時（502）。
- 2026-10-27 結果：parity 全部一致；interact-check 只有「手機選單」失敗，因為嘉林的手機選單是舊的 offcanvas 寫法，工具找的是起手專案的 popover（`data-nav` 結構不同），不是壞掉。
- `theme-check.json` 的 `parity.frontOnly`：只在前台出現的元素（詢價圖示、通知、「前往詢價」、品項列、搜尋列、錯誤提示、行動呼籲的整塊連結、燈箱按鈕）。各目標的略過與 `frontSetup` 都寫了原因；首頁量測時把管理列高度當 0（主視覺高度用 100vh 減管理列）。
- 沒有設定 `modules`：嘉林的 class 名稱和 dev-tools 模組不同，模組的互動檢查不適用。

## 合作方式

- **文案、設計**：修改前先跟使用者討論，確認後才改。
- **網站上的修改**：不用截圖，使用者自己重新整理看。比較多個版本時，才用模擬圖（只在瀏覽器臨時套用，不改主題）。
- **省 token**：圖片用 `Start-Process` 打開給使用者看；自己確認時優先用程式量數值。
- **斷點**：只用 991、767、478。例外是 `header.css` 的 600，那是 WordPress 管理列的斷點。

## 這輪完成的（10/20～10/21）

- **首頁**：重新設計各區塊，桌機和手機都調整過。
  - 區塊留白：桌機 120px、手機 48px；最新品項下方 9rem。
  - 背景藥丸浮水印：`assets/images/pills.svg`，在服務區左上。
- **最新品項輪播**：
  - 改用 Swiper 11（`assets/lib/swiper`），設定照 FTL：無限循環、每 3 秒、1 秒 ease。
  - 只在有這個區塊的頁面載入（`render.php` 呼叫 `wp_enqueue_script('chln-slider')`）。
- **卡片**：首頁、列表、相關產品都是同一種樣式：白底細框（滑過不變，只有圖片放大）、名稱一行加省略號，被截斷時滑過會顯示提示框（`assets/js/drug-card.js`）。
- **產品內頁**：規格改成「欄位｜內容」表格，加了「加入詢價」按鈕。
- **詢價清單（詢價車）**：用 Interactivity API 做。
  - store 是 `chln/inquiry`（`src/modules/inquiry.js`），載入方式在 `inc/interactivity.php`。
  - 清單存在 localStorage。
  - 頁首有圖示、數量，滑過時顯示清單預覽；加入時右下角跳通知。
  - 表單送出 `items[ID]=數量`，伺服器驗證後寫進通知信、LINE、後台紀錄。
  - 表單裡超過 3 項會收合。
- **聯絡我們**：改成 FTL 風格。
  - 左欄：說明加聯絡資訊（有項目符號）（不固定，跟著頁面捲動）。
  - 右欄：「欄位｜輸入」表單，詢價品項是第一列，「*必填」用藍字。
  - 拿掉了四張卡片（`contact-info` 區塊已刪除）和大地圖。

## 這輪完成的（10/22）

- **詢價通知**：LINE 卡片與通知信的品項改成「縮圖＋名稱 × 數量」（LINE 最多列 10 項，只接受 https 的 JPG／PNG）。
- **詢價表單**：焦點藍框；必填沒填或 Email 格式錯誤時紅框＋欄位下方提示（`src/blocks/inquiry/view.js`）。
- **聯絡我們**：左欄 sticky 拿掉。
- **頁首選單**：有網址的父項目（產品介紹）文字連到該頁（/products/），旁邊的箭頭展開子選單；手機版兩者並排。
- **產品列表頁改版**：
  - 標題區與聯絡我們共用 `.page-heading-inner`（麵包屑、PRODUCTS、產品介紹、細線）；標題到細線固定 2rem，細線到內容是 `--chln-heading-gap`（桌機 3rem、767px 以下 2rem）。
  - 側欄拿掉外框與搜尋框；最上面「全部產品」。各分類後面的品項數已拿掉（`chln_drug_term_total()` 一併刪除）。
  - 頁首到麵包屑的距離和產品內頁相同：`--chln-crumb-top`（桌機 2.5rem、767px 以下 1.25rem，`base.css`）。
  - 件數「共 N 項產品」＋排序同一列；每頁 24 項。
  - 卡片底部「加入詢價」（只在列表頁，對齊卡片底部、滑過按鈕才實心）；產品卡片滑過時框線、陰影都不變，只有圖片放大（2026-10-27 拿掉滑過的藍框與陰影）。
  - 手機分類列：原生橫向捲動、滑鼠拖曳、左右淡出。
- **產品內頁改版**（`src/blocks/drug-single`）：
  - 圖片 55%｜摘要 45%（991px 以下上下排列），麵包屑到內容 2.5rem。
  - 左：主圖和卡片圖片同做法：4:3 灰底框（`--wp--preset--color--surface`），圖片縮在框內 85%（卡片 75%）；縮圖也是灰底，只有目前顯示的那張藍框（滑過不變）；有相簿時縮圖直排在左側（767px 以下移到主圖下方），點縮圖換主圖：store `chln/drug-media`（`view.js`，伺服器端初始值在 `render.php` 的 `wp_interactivity_state()`）。原本的兩欄相簿已拿掉。
  - 放大：主圖輸出成 core/image 區塊並開啟 WordPress 內建燈箱（點擊後展開，所有圖片都能點），半透明黑底、白色按鈕（`drug.css` 最後）。同一產品共用 galleryId，燈箱內可切換上一張／下一張。原本全站載入的 `assets/js/lightbox.js` 已刪除。
  - 右（無底無框，991px 以上 sticky）：分類眉標、名稱、規格／健保碼、滿版「加入詢價」（加入清單後下方顯示「前往詢價」）。
  - 下方「產品資訊」：主成分、適應症、其他、詳細介紹，全寬「欄位｜內容」。
  - 新增區塊欄位 `detailsHeading`。
- **按鈕共用樣式**（`base.css`）：`.button` 實心（滑過底色加深）、`.button-outline` 外框（滑過變實心）、`.button-arrow` 右側箭頭，可組合；實心與外框都有 1px 邊框，高度一致。原本的 `.button-light` 改名 `.button-outline`，按鈕上的 `.arrow-link` 改成 `.button-arrow`（`.arrow-link` 只留給非按鈕的文字連結）。聯絡我們的送出鈕也改用 `.button`。
- **theme.json**：顏色、字級都在 theme.json，CSS 直接用 `--wp--preset--color--*`、`--wp--preset--font-size--*`（xs、s、m、l、heading-1～4、page-title）。間距、寬度、會隨斷點改變的值留在 `base.css` 的 `--chln-*`。色票 slug 避開 WordPress 通用 class：`text`→`body-text`、`heading`→`heading-text`、`border`→`divider`（`has-text-color` 等是 WordPress 自己會加的 class）；字級 slug 不要「字母＋數字」（`h1` 會被轉成 `h-1`）。
- **首頁服務項目改成卡片**（參考 FTL 的 feature，不做滑動）：標題組在上（右側說明 2026-10-27 拿掉，`summary` 預設空白，留空不顯示），下方四張卡片（991px 以下兩欄、767px 以下一欄；白底、無框線、灰陰影 `0 0.375rem 1rem` 黑色 8%，卡片不能點所以沒有滑過效果；圓角同產品卡片）；左上角英文小標（`eyebrow` 欄位，留空不顯示）；卡片右上角插圖超出上緣，插圖是 `assets/images/services/*.svg`（distribution、supplement、weight、oem；2026-10-27 照 FTL feature 插圖風格重畫：主體淡藍白漸層、無外框與底影，點綴用 `#1956af`→`#124688` 漸層，手寫 SVG），由 `chln/service-item` 的 `icon` 欄位選。
- **最新消息**（WordPress 原生文章）：列表 `/news/`（`home.php` → `parts/news-archive.html`，`chln/news-archive`）、單篇（`single.php` → `parts/news-single.html`，`chln/news-single`：日期、標題、內文、上一則｜回列表｜下一則）、首頁區塊 `chln/recent-news`（最新 5 則，沒有文章時整段不顯示）。共用輸出在 `inc/news.php`，樣式在 `assets/css/news.css`。純文字列表、不分類。首頁「下方接行動呼籲的較大留白」從最新品項移到最新消息。文章網址目前是 `/%postname%/`（例如 `/news-sample-3/`）。
- **Header 搜尋改放大鏡**（2026-10-23）：一排 Logo｜選單｜中文 / EN（相連的兩顆直角按鈕，目前語言實心）｜放大鏡｜詢價清單（清單空的時候隱藏，放最右邊才不會讓其他項目位移），放大鏡與詢價清單用線條圖示 `chln_line_icon()`（同聯絡資訊），選單間距 30→44px 隨寬度放大。放大鏡用原生 `popover`（`popovertarget="header-search"`），Header 正下方展開搜尋列，開關、Esc、點外面關閉、焦點都由瀏覽器處理，不用腳本；輸入框 `autofocus`（`chln_search_form()` 第 4 個參數）；滑入動畫用 `@starting-style`（motion.css）。991px 以下：Header 為 Logo｜放大鏡｜詢價清單｜選單按鈕（三個同為線條圖示 28px、線寬 1.25），語言切換移到 offcanvas 選單底部（`.offcanvas-lang`），offcanvas 裡原本的搜尋框拿掉（改用放大鏡）。600px 以下登入時管理列不固定，搜尋列固定在 5rem，頁面最上方未捲動時會蓋到 Header 一點（只影響登入狀態）。Safari 17 以前不支援 popover（點了沒反應），可接受。
- **多語言（進行中，Polylang 免費版）**：中文預設（網址不變）、英文 `/en/`。`inc/i18n.php`：`chln_template_part()` 依語言挑 `parts/*-en.html`、`chln_url()` 把站內路徑換成目前語言的頁面、`chln_home_url()`、頁首語言切換 `chln_language_switcher()`。程式字串英文在 `languages/en_US.po`（改完跑 `wp i18n make-mo languages && wp i18n make-php languages`）。地址、詢價成功訊息在「語言 → 翻譯字串」。通知信與 LINE 強制中文、品名用中文版。`chln_drug_count()` 只算目前語言。
  - 已完成：語言設定、英文樣板組件、英文首頁（2522）／聯絡（2523，/en/contact-us/）／消息頁（2524，/en/latest-news/）、英文選單（211、212）、43 個英文藥品分類、5 篇英文示範消息、175 項藥品英文版（網址 /en/drug/…，名稱為「廠牌拼音＋學名＋劑型」，圖片、分類、排序照中文版）。
  - 英文頁面的殘留中文已清掉：產品附圖替代文字改「名稱 image N」、CPT 名稱與分類名稱在英文頁面改用翻譯、頁尾 QR code 替代文字、聯絡頁全形標點。手機 390px 無橫向捲軸（英文數據說明在手機縮成 13px 並可斷字）。
  - 詢價清單：品項記錄加入時的語言，在另一個語言的頁面開啟時，透過 `/wp-json/chln/v1/inquiry-items` 換成該語言的產品（ID、名稱、網址、縮圖），相同產品合併數量；通知信仍用中文品名。
  - 藥品英文是示範稿（醫藥內容、廠牌英文名稱沒有經過確認）。這個網站是作品集，2026-10-27 決定不做英文內容的確認；對照表留在 `backups/db-content-2026-10/drugs-translation-review.csv`。新增藥品時要在後台另外建立英文版（Polylang「+」）。
  - 後台編輯器（已檢查）：藥品、頁面、消息、分類、選單、網站編輯器的中英文版都正常。Polylang 免費版的 REST 不認 `?lang=`，`inc/i18n.php` 補上過濾，編輯器的最新消息／產品預覽只列同語言；頁首頁尾的選單預覽依範本組件語言（`header-en` → 英文選單）；其他語言的地址、詢價成功訊息在編輯器顯示翻譯且唯讀（存的是中文原文，翻譯到「語言 → 翻譯字串」改）。編輯器的藥品預覽 API（/chln/v1/drugs、drug-categories）帶 `lang`，數據區的藥品數只算該語言；消息預覽帶 `chln_lang`（網站編輯器中 Polylang 會再附加 lang=預設語言蓋掉 lang）。編輯器內主題寫死的字（例如地圖上的「三重總部」、螢幕閱讀器用的標籤）跟後台語言顯示中文，前台是英文。
- **列表頁不重載換頁**：Interactivity Router（`src/blocks/drug-archive/view.js`）。點分類、分頁、排序只換掉列表區塊；每次點擊都向伺服器取最新的頁面，滑鼠移過時先預載；在頁尾點分頁會捲回列表開頭。原本全站載入的 `assets/js/drug-archive.js` 已刪除。

## 這輪完成的（10/27）

- **檢查工具接上新版**：見上方「檢查工具」。為了讓編輯器和前台一致，改了幾處編輯器的預覽（前台不變）：
  - Header 編輯器預覽補上語言切換（桌機與 offcanvas）。語言清單由 `chln_editor_languages()` 傳給編輯器（`window.chlnEditor.languages`），顯示文字共用 `chln_language_label()`（`inc/i18n.php`）。
  - 聯絡資訊：編輯器的隱藏標籤補上冒號；前台沒有連結的值包一層 `<span>`（看不見，只是讓結構和編輯器相同）。
  - `assets/css/editor.css`：產品內頁右欄在編輯器不 sticky；主視覺沒有徽章時，未選取不顯示空的徽章區（選取時顯示新增區）。注意：`add_editor_style` 會自動加 `.editor-styles-wrapper`，選擇器不要自己加，`:not()` 裡也不要用逗號（要寫成 `:not(.a):not(.b)`）。
  - 詢價品項列的編輯器說明縮短為「（前台列出訪客加入的產品，清單空時不顯示）」。
- **服務項目**：插圖照 FTL 風格重畫；卡片拿掉框線改灰陰影、沒有滑過效果；拿掉標題右側說明（英文首頁的資料庫內容也改了，見下方）。
- **隱私權政策**（參考 heavypowertw.com 的做法，照網站實際運作寫）：
  - 頁面：WordPress 預設的隱私權頁（ID 3，`/privacy-policy/`）換上新內容並發佈，模板「設計版面」，內容是頁面標題區塊＋群組區塊（class `page-prose`，`pages.css`；內文樣式與最新消息內頁共用，`news.css` 的 `:is(.news-single-content, .page-prose)`）。
  - 英文版：3508（`/en/privacy/`；Polylang 免費版不能兩個語言用同一個代稱，所以不是 privacy-policy），是 3 的翻譯，模板同樣是「設計版面」。
  - 頁尾：版權文字左側「隱私權政策」／「Privacy Policy」連結（`.footer-legal`），連到目前語言的政策頁；「設定 → 隱私權」沒有已發佈頁面時不顯示。英文字串在 `languages/en_US.po`。
  - 詢價表單：送出鈕下方說明（`privacyNote` 欄位），文字中的「隱私權政策」由 `chln_privacy_note()`（`inc/blocks.php`）換成連結。英文聯絡頁（2523）的 `privacyNote` 是英文說明，「Privacy Policy」會連到英文政策頁。
- **卡片滑過效果**：全站拿掉滑過的藍框。產品卡片滑過只有圖片放大（沒有陰影）；服務卡片不能點，沒有滑過效果；產品內頁縮圖只有目前那張藍框。

## 這輪完成的（10/28）

- **最新品項輪播**：拖到最左、最右時卡片會重播進場淡入。原因是 Swiper 循環會把卡片搬到另一端（重新插入 DOM），CSS 動畫跟著重播。改成卡片進場動畫播完就加 `is-entered`（`assets/js/slider.js` 監聽 `animationend`），`motion.css` 對 `.is-entered` 設 `animation: none`。第一次進場的順序不變。
- **自動化部署設定**：加上 `.github/workflows/deploy.yml`（照 `dev-tools/scaffold/site` 的範本，主題 `chia-lin`，外掛 `site-catalog`、`site-inquiry`）。push 到 main 而且改到主題或外掛時自動部署到測試站；正式站在 GitHub Actions 手動按。已設定並跑通（2026-10-28，第一次實際在 GitHub＋Cloudways 跑，27 秒，Varnish 有清）：
  - 測試站：Cloudways staging app `cjrqwucfxd`（https://wordpress-1490966-6754328.cloudwaysapps.com，從正式站 `hhzpxwwatb` chia-lin.itsmehenry.com 複製）。同一台伺服器 152.42.190.91 還有個人網站的 app，部署只碰 `WP_CONTENT_PATH` 底下的主題與兩個外掛資料夾。
  - SSH：部署專用金鑰在本機 `~/.ssh/chia-lin-deploy`，公鑰加在 Cloudways 的 Master Credentials（label `chia-lin-wp deploy`），用 master 帳號 `master_gfysnxwrxs`。
  - GitHub Secrets：repository 的 `SSH_PRIVATE_KEY`、`SSH_KNOWN_HOSTS`、`SSH_HOST`、`SSH_USER`；environment `staging` 的 `WP_CONTENT_PATH`。正式站的 environment `production` 還沒建。
  - **內容已搬到 staging**（2026-10-28）：Local 用 All-in-One WP Migration 匯出（不含主題），staging 匯入。伺服器的 Upload Size 為此從 30MB 調到 400MB（Cloudways 伺服器層級設定，同一台的其他網站也受影響）。匯入後主題 `chia-lin` 自動接上；中英文首頁、產品列表與內頁、分類、隱私權、消息、搜尋、聯絡頁都檢查過（200、無 PHP 錯誤、內容沒有 Local 網址）。
  - staging 已刪：Bricks、bricks-child、Twenty Twenty-Three／Four，WP All Import Pro、WordPress Importer、Wordfence、Custom Gallery Meta Box、CPT UI、WPCode、WPvivid；檢查帳號 `wp-check`。留著：ACF Pro、Akismet、FluentSMTP、Object Cache Pro（停用）、All-in-One WP Migration（之後可刪）。「不讓搜尋引擎索引」是勾的。staging 登入用 Local 的帳號。
  - **頁面快取（Varnish）**：Polylang 每次回應都設 `pll_language` cookie，Varnish 因此從不快取（每頁 1～5 秒）。staging 的 `wp-config.php` 加了 `define( 'PLL_COOKIE', false );`（語言看網址、瀏覽器語言偵測是關的，所以用不到這個 cookie；修改前備份在伺服器上），之後看過的頁面約 0.4 秒。Varnish 排除 `/contact/`、`/en/contact-us/`（詢價表單的 nonce 會過期）。**正式站上線時兩項都要設**（wp-config 與 Cloudways 的 Varnish 排除都是 app 各自的設定）。測速度要用無痕視窗（登入時不走快取）。
  - **改內容後自動清 Varnish：用 Proxy Cache Purge**（`varnish-http-purge` 5.12.3，2026-10-28 實測）。Cloudways 的 Varnish 自己不知道內容改了，要外掛通知。先試過 Cloudways 推的 Breeze，不採用：它的清除排進 Action Scheduler，要等有沒快取的請求才執行（實測 30 秒以上或一直卡著），而且不清自訂分類（產品分類頁一直是舊的），已移除。Proxy Cache Purge 設定是在 `wp-config.php` 加 `define( 'VHP_VARNISH_IP', '127.0.0.1:8080' );`（修改前備份 `~/wp-config.cjrqwucfxd.before-vhp.php`）。實測改產品名稱後，產品頁、分類頁、`/products/`、首頁都當下更新。注意：
    - 它預設當下清除；`DISABLE_WP_CRON`（Cron Optimizer）不會讓它變背景執行（readme 寫的是舊行為，原始碼第 403 行起已改）。staging 已經是 `DISABLE_WP_CRON true`。
    - 每次都清整站：Cloudways 的 VCL（`/etc/varnish/recv/wordpress.vcl`）收到 `PURGE` 一律 ban 整個 host，只清單頁要用 `URLPURGE`，外掛的 method 寫死不能改。代價是改完後每頁第一個訪客沒快取（1～5 秒）；嘉林不常改，接受。
    - 只改選單、只改分類本身（名稱等）不會觸發，要按後台頂端的「Purge Cache」。
    - **正式站上線時也要裝並設 `VHP_VARNISH_IP`**；不要再裝 Breeze（兩個都會清 Varnish）。
  - **聯絡頁維持不快取，不做「打洞」**（2026-10-28 使用者決定）：聯絡頁從台灣打開約 1.1～1.9 秒（伺服器上產生約 0.4～0.5 秒，和其他沒快取的頁面一樣，不是表單程式慢），其他頁走快取約 0.4～0.6 秒。評估過「整頁快取、送出前另外抓新 nonce」：只省約 1 秒，卻在最重要的詢價表單多一個可能壞掉的環節，不值得。對照 chia-lin.com.tw（CodeIgniter）：整站都不快取，表單用每次不同的 CSRF token＋圖片驗證碼；它快是因為主機在台灣、框架輕，不是快取技巧。要變快的方向是主機（地點、規格），不是改表單。
  - **Cron Optimizer 已開**（2026-10-28）：staging 的 `wp-config.php` 有 `DISABLE_WP_CRON true`，但 Cron Optimizer 原本沒開、也沒有系統排程，WordPress 排程完全沒跑（卡了 2.5 小時，預約發佈不會發）。打開後補跑完成。XMLRPC 與 Direct PHP Files Access 的開關維持關（關＝已封鎖，實測 `xmlrpc.php` 被斷線、直接開 PHP 檔 403）；Object Cache Pro 開關沒開，但 Redis 其實已在用，實測開關 Redis 對前台速度沒有可量到的差別，維持現狀。**正式站也要確認 Cron Optimizer。**
  - 伺服器只有 1 核、1GB，跑 4 個 WordPress，可用記憶體約 64MB；沒有快取時的頁面慢。要不要刪空的 app 或升級，使用者還沒決定。
  - Local 是 PHP 8.2、staging 是 8.3，之後可把 Local 切成 8.3 再跑一次檢查工具。
  - staging 的 `wp-config.php` 沒有 LINE 常數（舊站的 token 在 WPCode 片段裡），搬完要新增 `SITE_INQUIRY_LINE_TOKEN`、`SITE_INQUIRY_LINE_TO`。
- **網頁字體改放主題內**（bdef5c1，2026-10-28）：Google Fonts 的 CSS 約 100KB 又擋畫面，慢速手機首頁要等 4.7 秒。改成切片放 `assets/fonts/`、CSS 合併、不擋畫面載入，測試站首頁 2.1 秒、產品頁 1.5 秒（原本 2.2 秒），版面不跳動。**改字體或字重時執行 `python chia-lin/scripts/fonts.py`**，不要手改 `fonts.css`。
- **打包清單修正**（`chia-lin/scripts/build.py`，部署和交付 ZIP 共用）：原本漏了 `languages/`（英文翻譯）和 `archive-drug.php`、`single-drug.php`、`taxonomy.php`、`search.php`，用舊清單上傳的話英文字串會變回中文、產品與分類頁會改用通用樣板。`dist/` 裡舊的 ZIP 是用舊清單打包的，不要用。起手專案的 `dev-tools/theme-template/scripts/build.py` 也沒有 `languages`，有 i18n 的案子會遇到同樣問題（還沒改）。

## 待辦（依優先順序）

1. ~~詢價表單送出後的完成畫面~~（已完成，8ae2fbe）
2. ~~輸入框狀態~~（已完成：焦點藍框、必填未填紅框＋提示，`src/blocks/inquiry/view.js`）
3. ~~聯絡我們的標題區~~（已決定：維持原本留白、不加浮水印；左欄 sticky 已拿掉）
4. **需要使用者提供內容的**：
   - 欄位範例提示的文案
   - 左欄的服務時間、LINE QR code
   - ~~隱私權同意勾選~~：作品集，不做勾選；改成隱私權政策頁＋頁尾連結＋送出鈕下方說明，中英文都有（2026-10-27，見「這輪完成的」）。
5. **整理回 dev-tools 起手專案**：大部分已在 2026-10-23 完成（Swiper 改 npm＋Script Module、`STARTER.md` 與規範、固定的顏色／字級 slug 與命名規則），細節見 `dev-tools/更新紀錄.md`。還沒做的：
   - ~~parity／interact-check 處理只在前台出現的元素~~（dev-tools 已做；嘉林已接上，見下方「檢查工具」）。
   - 嘉林自己要不要改成起手專案的新寫法（選單、輪播）：還沒決定。
6. **上測試站**（先開測試站，照 `dev-tools/新案子流程.md` 第 8 步）：決定從正式站（Cloudways）開 staging（內容會被 Local 蓋掉；選它是因為最後可用 Cloudways 推到正式站並先備份，網域與 SSL 不用動）。搬內容用 All-in-One WP Migration，匯出時**不要匯出主題**：Local 的 `themes/chia-lin`、`plugins/site-catalog`、`plugins/site-inquiry` 是連到 repo 的連結，會把 node_modules、vendor 一起打包；這三個由部署上傳。搬完刪掉 bricks、bricks-child、Wordfence、WP All Import Pro 等用不到的。流程：Cloudways 開站 → SSH 金鑰與 GitHub Secrets → push 部署、後台啟用主題和外掛 → 整站搬內容（資料庫＋uploads）→ 刪 `wp-check`、勾「不讓搜尋引擎索引」→ 啟用 FluentSMTP 送一次表單、PageSpeed 測速度。下面「上正式站前」的項目大多在測試站做。
7. **上正式站前**：
   - 搬資料庫內容（見下方）。
   - 換 LINE token。
   - 快取設定照測試站：`PLL_COOKIE false`、Varnish 排除聯絡頁、Proxy Cache Purge＋`VHP_VARNISH_IP`、Cron Optimizer（見「這輪完成的（10/28）」）。
   - **啟用 FluentSMTP**（Brevo，寄件人 noreply@mail.itsmehenry.com）。本機刻意不啟用，所以 `wp_mail` 的信會被 Local 的 Mailpit 攔下，Gmail 收不到；上線後要實際送出一次表單，確認 Gmail 有收到，並確認信裡和 LINE 的產品縮圖都正常顯示（本機的 .local 圖片外部抓不到）。
   - 詢價通知信收件人改成公司信箱（目前是 itsmehenryleee@gmail.com）。
   - 打包 ZIP 前跑完整的 parity 和 interact-check（`--parallel 1`，兩個分開跑）。
   - 刪掉檢查用帳號 `wp-check`（使用者 ID 6）。
   - **刪掉示範消息**（中文 2512～2516、2729，英文 2547～2551、2730，標題開頭「【示範】」／「[Sample]」），換成實際公告；沒有公告時首頁最新消息區段會自動隱藏。

## 資料庫裡的修改（不在 git，上線時要搬）

- **詢價外掛換成 site-inquiry（2026-10-23）**：正式站若已裝舊的 `chia-lin-inquiry`，上線時要：
  1. 停用並刪除 `chia-lin-inquiry`，上傳並啟用 `site-inquiry`。
  2. `wp-config.php` 的 `CHLN_LINE_TOKEN`／`CHLN_LINE_TO` 改名為 `SITE_INQUIRY_LINE_TOKEN`／`SITE_INQUIRY_LINE_TO`（值不變）。
  3. 舊詢價紀錄的品項欄位改名：postmeta `inquiry_drug` → `inquiry_items`（只限 post_type `inquiry`）。
  4. 設定改存在網站設定 `site_inquiry`（`recipient`、`success`）；本機已設好，搬資料庫時一起帶過去，或在聯絡頁區塊側欄重新填。
- **型錄資料改用 site-catalog（2026-10-23）**：上傳並啟用 `site-catalog`（要先啟用 ACF），停用並刪除 Custom Post Type UI、Custom Gallery Meta Box，然後到「設定 → 永久連結」按儲存。資料（文章、欄位值、相簿）都不用搬，鍵名沒變。
  - 本機的 CPT UI、custom-gallery-metabox 已刪除（2026-10-27）。兩個外掛都沒有解除安裝程式，刪除不會動到資料；刪除後藥品 350 篇、相簿欄位 `extra_images` 213 筆都還在。

- **首頁（447）**：
  - 數據說明改成：年經驗、在庫品項、運銷認證、藥廠代工
  - about 主圖改用附件 2503（`delivery-truck.webp`）
  - 區塊順序已調整
- **英文首頁（2522）**：服務項目的說明（summary）拿掉（2026-10-27；中文版用區塊預設值，預設值已改成空白，不用搬）。修改前備份 `backups/db-content-2026-10/home-en-2522-before-services-summary.html`。
- **隱私權政策（3）**：發佈、標題改「隱私權政策」、模板「設計版面」、語言設為中文（2026-10-27）。修改前備份 `backups/db-content-2026-10/privacy-3-before.html`。
- **英文隱私權政策（3508）**：新建，英文、是 3 的翻譯，代稱 `privacy`，模板「設計版面」（2026-10-27）。
- **英文聯絡我們（2523）**：詢價區塊加英文的 `privacyNote`（2026-10-27）。修改前備份 `backups/db-content-2026-10/contact-en-2523-before-privacy-note.html`。
- **聯絡我們（555）**：拿掉 `chln/contact-info` 區塊。
- **最新消息**：
  - 新頁面「最新消息」（2510，slug `news`），「設定 → 閱讀」的文章頁設為它（`page_for_posts`）。
  - 首頁（447）在最新品項與行動呼籲之間插入 `<!-- wp:chln/recent-news /-->`（修改前備份 `backups/db-content-2026-10/home-447-before-news.html`）。
  - 主選單（59）在「關於我們」後加「最新消息」；頁尾選單（60）「關於嘉林」下、「產品介紹」後加「最新消息」。
  - 首頁四個服務卡片加了 `icon`、`eyebrow`（DISTRIBUTION、SUPPLEMENTS、WEIGHT CARE、OEM）欄位（修改前備份 `backups/db-content-2026-10/home-447-before-service-icons.html`）。
  - Polylang：設定（語言 zh／en、網址、要翻譯的內容）、英文頁面 2522～2524、英文選單 211／212、43 個英文分類、5 篇英文消息、175 項英文藥品、翻譯字串（地址、詢價成功訊息）。上線時整個資料庫一起搬最省事；只搬部分時以上都要包含。
  - 「Hello world!」（1）移到垃圾桶；示範消息（中 2512～2516、2729，英 2547～2551、2730）上線前刪除。
  - 藥品、藥品分類的後台標籤填入中文（2026-10-23，當時在 CPT UI，現已轉到 site-catalog 的 ACF JSON；原本空白，後台顯示「Edit 藥品」這類英文）；Polylang 設定精靈提示已關閉。都存在資料庫，搬資料庫時一併帶過去。
  - 「設定 → 閱讀」每頁篇數改為 5（2026-10-23）：消息列表每頁 5 則，超過時出現分頁；藥品列表的每頁篇數由主題另外指定，不受影響。搬資料庫時一併帶過去。
- **備份**：修改前的內容在 `backups/db-content-2026-10/`（不進 git）。
- **主視覺說明的新文案**：只改了區塊的預設值（`hero/block.json`），首頁本身用預設值，不用搬資料庫。

## 起手專案規則（已和使用者確認）

- 前端腳本用 Script Module，跟著區塊載入。
- 有共用狀態的互動（清單、篩選、跨區塊 UI）用 Interactivity API；單純的效果（輪播、動畫、開關）用原生 JS 或套件。
- 外部套件用 npm 引入，打包進模組。
- 通知（Toast）、彈出框（Popover）自己寫，不另外裝套件。
- 畫面一律由 PHP（`render.php`）產生；需要不重載換頁（分類、分頁、篩選）時用 Interactivity Router：在 PHP 標出 `data-wp-router-region`，view module 只決定攔哪些連結，不在 JS 組畫面。
- 橫向捲動的標籤列（分類 pill 等）用原生捲動，不用輪播套件。
