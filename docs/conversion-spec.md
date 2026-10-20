# 靜態設計轉 WordPress 注意事項

轉換時要做到的事，以及容易出錯的地方。

## 結構

- **區塊實作**：內建區塊只用在「直接套用就能還原設計」的地方，其餘做成自訂區塊（`block.json` + `render.php` + JSX `edit.js`）。判斷標準：內建區塊不需覆寫它的預設樣式、不需處理編輯器差異（如 Core Image 的 inline 高度、Query Loop 的佔位文字、layout 間距）就能做到，才用內建區塊加 Pattern；需要上述任何一項才能還原，或需要內建區塊輸出不了的結構、可增減的自訂項目、互動時，直接用自訂區塊，不要在內建區塊上補丁。文章內文、一般內頁等讓客戶自由排版的內容區域用內建區塊。CSS 依區塊實際輸出的結構撰寫，編輯器與前台沿用同一份區塊結構。互動元件（選單開關、遮罩、圖示）由自訂區塊的 `render.php` 輸出。不要在前台改寫 DOM。交付報告列出各區段採用內建或自訂區塊，以及判斷理由。
- **保護結構**：版面固定的 Pattern 用 `templateLock: "contentOnly"`，讓客戶只能改文字與圖片；會增減的項目做成子區塊，父區塊以 `allowedBlocks` 限定。不要用 `templateLock: "all"`，會讓項目無法增減。
- **新增項目**：可增減的項目要讓「新增」直接帶出完整結構（子區塊的 `template`，或自訂子區塊），不要讓客戶只能靠複製既有項目。
- **樣式 class**：CSS 依賴的 class 不能放在客戶刪得掉的地方（「額外 CSS class」欄位），否則客戶刪掉就會跑版。
  - 自訂區塊：class 由 `render.php` 輸出（`get_block_wrapper_attributes()` 與內部元素），`block.json` 設 `"customClassName": false`。不要為了掛樣式替自訂區塊註冊區塊樣式。
  - Pattern 中的內建區塊（`core/group`、`core/heading` 等）：樣式掛在 `register_block_style()` 註冊的區塊樣式（`is-style-*`），CSS 只認這類 class。
- **選單與文章類內容**：選單用 `register_nav_menus()` +「外觀 → 選單」，以自訂 walker 輸出設計需要的 DOM；消息、部落格用文章查詢。不要寫死在頁面裡。查詢要限定範圍（分類、文章類型或標籤），不要只抓最新文章，否則 WordPress 預設文章或其他無關文章會混進來。
  - 顯示篇數一律可調，不必在轉換前決定：`block.json` 加 `postsToShow`（`number`，預設 5），`render.php` 用 `max( 1, min( 12, (int) $attributes['postsToShow'] ) )` 當 `posts_per_page`；`edit.js` 側欄放「顯示篇數」`RangeControl`（1～12），預覽查詢的 `per_page` 用同一個值。示範文章（`demo/posts.json`）的篇數照設計稿，比對才會一致。
- **衍生內容**（手機版按鈕、手機選單的 Logo、無縫循環的第二組）：依同一份欄位輸出，不要讓客戶維護兩份。Header 與 Footer 都出現的內容（例如 Logo）也一樣只有一個來源（Logo 用網站標題、標語與網站 Logo），不要在兩個樣板組件各放一組欄位。
- **狀態 class**（`is-active`、`is-open`）：由 JS 執行時加上，不要存進內容。
- **依斷點換位置**：由 `render.php` 輸出在正確位置，或用 CSS 處理，不要用 JS 搬動元素。
- **Header、Footer**：放在樣板組件（`parts/header.html`、`parts/footer.html`），由所有頁面模板共用，在後台的樣板組件編輯；不要放在首頁內容裡，否則其他頁面沒有頁首頁尾，也無法共用。
- **可見文字**：都要能在後台維護（區塊、樣板組件、選單），不要寫死在 PHP 模板。
- **未填的連結**：不輸出連結，改為 disabled 或不顯示，不要輸出 `href=""`。
- **內頁**：設計稿有 `index.html` 以外的頁面時，每個設計好的內頁是一個 WordPress 頁面，以該頁的 Pattern 建立、套用「設計版面」模板（不加頁面標題）；和首頁相同的區段沿用同一個區塊，不要複製成另一個區塊。選單、按鈕連到內頁用頁面網址（預設內容寫 `/<slug>/`，主題程式中以 `home_url()` 產生），不要寫 `about.html` 這類靜態檔名。驗收時每個內頁都是一個比對目標，編輯操作檢查也涵蓋每一頁。
- **頁內錨點**：選單、按鈕、頁尾連到首頁區段時，預設內容用連回首頁的網址（如 `/#products`，主題程式中以 `home_url( '/#products' )` 產生），不要只寫 `#products`，否則在其他頁面點了沒有作用。「回到頂端」這類只在同一頁使用的連結維持 `#id`。

## 編輯器

- **外觀一致**：編輯器與前台外觀相同；`editor.css` 只放選取外框之類的編輯操作樣式，不要另做一套「靜態版」版面。
- **收合與捲動元件**：下拉、offcanvas 預設收合，選取區塊時以 `isSelected` 展開（含子區塊被選取時，`hasSelectedInnerBlock`）；跑馬燈、輪播這類項目超出畫面寬度的元件，選取時同樣展開成換行排列，讓每個項目都能點選、排序並出現新增按鈕，不選取時與前台相同，不要用 `:hover`、`:has()` 模擬；sticky、捲動切換的場景在編輯器依序展開，展開後的排列（留白、間距）沿用前台「減少動態」偏好時的排列（`prefers-reduced-motion` 的樣式），設計稿沒有減少動態的排列時先補上，讓減少動態的訪客與編輯器看到相同的依序排列。
- **Gutenberg 干擾**：注意區塊外框的 `position: relative` 會蓋掉 `absolute`、Core Image 會在 `img` 加 inline `height: auto`、富文本會保留原始碼空白、頁面編輯器會顯示頁面標題、layout 與 `blockGap` 會自動加 class 與間距。從結構或 `theme.json` 設定避開，不要用 `!important` 或 CSS 對抗。
- **固定尺寸的圖片**：Core Image 在編輯器的 inline `height: auto` 會蓋掉 CSS 設定的高度，圖片改照原始比例顯示。在 `img` 上設 `width: 100%`、`aspect-ratio` 與 `object-fit` 決定尺寸（`height: auto` 時高度由 `aspect-ratio` 算出），不要用 `img` 的 `height`；inline 樣式優先於 CSS，`height: 100%` 也會被蓋掉。
- **Query Loop**：編輯器會多渲染預覽用的項目、摘要等元件的結構與間距也和前台不同。使用 Query Loop 的區段要特別比對。
- **編輯器佔位文字**：部分內建區塊在編輯器會顯示前台沒有的佔位文字（如文章摘要的「閱讀全文」連結文字），撐高版面。先用區塊設定處理；無法關閉時才在 `editor.css` 隱藏該佔位元素，並註明原因。
- **全寬區段**：編輯器會依 `theme.json` 的內容寬度限制頂層區塊，前台全寬的區段在編輯器會被縮窄。頂層區段要設定 `align: full`（區塊支援 `align`），或調整 `theme.json` 的 layout，讓編輯器與前台寬度相同。
- **編輯控制項**（換圖按鈕等）：放在區塊工具列（`BlockControls`）或側欄（`InspectorControls`），不要在設計的 DOM 外多包一層。

## CSS

- **先清理再轉換**：設計稿的 CSS 用指令複製進主題，再做局部修改，不要整份重新撰寫。清掉靜態期累積的樣式：重複定義、沒有對應 HTML 的 class、參考校準用樣式、開發歷程註解；所有 CSS 檔都用展開格式。之後修改回原規則改，不要在檔尾加覆寫。
- **分區**：依頁面順序分區，每區開頭有中文標題註解，該區段的 `@media` 放在區段內。不要把 `@media` 跨區段合併，也不要在檔尾另加適配段落。
- **斷點**：先定斷點表，寫進主題根目錄 `theme-check.json` 的 `breakpoints`；所有 CSS 檔（含動效 CSS）只用表上的值。斷點表要精簡（通常 3～4 個，如 1199／1023／767），相距 50px 以內的斷點只留一個；靜態頁原本的斷點若彼此相近，轉換時先合併再寫表，不要照現有用法全部列入。max-width 的 N 與 min-width 的 N+1 視為同一個斷點。
- **色彩**：只來自 `theme.json` preset；不要在 CSS 覆寫 theme.json 的值，也不要定義用不到的變數。
- **動效 CSS**：只處理動畫狀態，不要改變元素靜止時的外觀。
- **管理列**：固定或絕對定位的頁首、sticky 元素，要處理登入時的管理列（`body.admin-bar`），避免被遮住。

## 字體與素材

- **字體**：只在 `theme.json` 設定。指定網頁字體就要實際載入，中文字體用 Google Fonts 或子集化，不要直接自架完整檔；不載入就只列系統字體。
- **圖片載入**：首屏主圖不延遲載入，其餘圖片 `loading="lazy"`。
- **圖片儲存**：存附件 ID，以 `wp_get_attachment_image()` 輸出，alt 可在區塊中編輯；主題內建圖只作為沒有附件時的預設。不要把圖片網址寫進內容，搬網域或改主題資料夾會失效。

## 內容

- **預設內容**：只放一處（`block.json` 預設值或 Pattern），已編輯的內容以資料庫為準。
- **示意內容**：列在預設內容檔的清單中，示意圖片的 alt 以「示意：」開頭；畫面上的文字維持原樣，不要加「示意」前綴。
- **欄位命名**：`block.json` 欄位依內容意義命名（`summary`、`ctaLabel`），每個名稱唯一；不要依順序命名（`body`、`bodySecondary`）。

## 語意與 WordPress 設定

- **標題層級**：單一 h1，區段標題 h2，卡片 h3，標語、眉標、說明用 p。
- **設計介面**：`theme.json` 關閉客戶的自訂顏色、漸層、Duotone、字級、字重、行高、間距。

## 驗收

- **靜態檢查**：轉換過程中與交付前，對主題資料夾與交付 ZIP 各執行一次 `python C:\Users\a5432\dev-tools\theme-check.py <路徑>`（規則說明寫在檔頭；重複定義、死 class、色碼、`!important`、單位、圖片大小與檔名、打包內容、npm 版本等由工具檢查，本文件不重複）。error 要修到 0；warning 逐項修正，或在交付報告說明不修的原因。需要例外時寫進主題根目錄的 `theme-check.json` 並附原因，不可用例外掩蓋問題。交付報告附上最後一次的輸出。
- **PHP 檢查**：以 `new-theme.py` 建立的主題已帶入開發設定並替換佔位字；其他主題要把 `C:\Users\a5432\dev-tools\theme-template\` 的開發設定複製到主題資料夾（主題已有的檔案以主題為準），替換 `composer.json`、`phpcs.xml.dist` 中的佔位字（`VENDOR/THEME_SLUG`、`TEXT_DOMAIN`、`PREFIX`）。執行 `composer install` 後 `composer check` 要通過（PHP 語法、WordPress Coding Standards、PHPStan level 5、theme-check）。PATH 找不到時，PHP 與 Composer 在 `C:\Users\a5432\bin\php.cmd`、`C:\Users\a5432\bin\composer.cmd`。PHPCS 可自動修正的項目先執行 `composer phpcbf`；不可用 `phpcs:ignore` 或排除規則掩蓋問題，確有必要的例外要附原因。開發設定與 `vendor` 不打包。
- **驗收環境**：編輯器比對與編輯操作需要實際運作的 WordPress 與可操作的瀏覽器，這是必做項目，不因環境沒有 WordPress 而略過。沒有可用的測試站時，用 WordPress Playground 臨時架站（只需 Node.js，在記憶體中執行，用完即棄）：
  `node C:\Users\a5432\dev-tools\playground.mjs <主題資料夾>`（背景執行；自動啟用主題、以首頁 Pattern 建立首頁、依主題 `demo/` 建立內頁、選單與示範文章，輸出 `READY` 後即可使用）。不要自行另寫 Playground 啟動腳本。不得為了驗收修改既有的開發站或客戶站。真的無法取得瀏覽器時，交付報告要寫明原因與嘗試過的方法。
- **編輯器與前台並排比對**：桌面、平板、手機三種預覽，各與同寬前台並排截圖，比對位置、尺寸與外觀；只檢查區塊有效與前台響應式不算通過。
- **比對工具**：以自動比對腳本執行，不要用瀏覽器擴充逐步操作：
  `node C:\Users\a5432\dev-tools\parity-run.mjs <主題>\theme-check.json --site <測試站網址>`（帳密用環境變數 `WP_USER`、`WP_PASS`；Playground 為 admin／password；用法與設定格式寫在檔頭）。
  比對目標寫在主題 `theme-check.json` 的 `parity`：首頁內容、每個設計好的內頁各一個，以及 Header、Footer 樣板組件各一個目標；`sections` 依頁面順序列出所有區段。比對以第一個區段為原點，量不到區段以外、只出現在編輯器的元素（例如頁面編輯器的頁面標題），這類差異要看並排截圖確認。腳本一次完成三種預覽與同寬前台的量測、前台水平溢位、無效區塊與 Console 錯誤檢查，輸出摘要與並排截圖。修正後重跑腳本，不要改用手動量測。
  差異要清零；無法消除的差異只限本規範允許的項目，列入已知差異並寫明原因。sticky、捲動切換的場景在比對目標設定 `frontReducedMotion`（例如 `{ "minWidth": 1024, "reason": "…" }`），讓前台以減少動態的排列和編輯器比對，不要用 `ignoreRules` 整段略過（整段略過會連留白、間距的錯誤一起漏掉）。`ignoreRules` 每條都要有 `reason`，不可用忽略規則掩蓋差異。
- **比對時不改編輯器**：`parity.css`（及 `frontSetup`）只能讓前台呈現靜止狀態（停止進場動畫、跑馬燈、transition）；編輯器端一律量測原本的樣子，不得注入樣式、執行腳本或改變狀態。若量測時必須改動編輯器才能一致，代表主題本身沒有做到，要回頭修主題（例如編輯器中跑馬燈不播放，應寫在主題的編輯器樣式或區塊裡）。
- **前台**：360、768、1280、1440px 無水平溢位、圖片裁切正確；鍵盤、選單 Escape／遮罩關閉、減少動態偏好正常。
- **編輯操作**：實際修改文字與圖片、新增與刪除項目，儲存並重新載入後查看前台，沒有無效區塊，Console 沒有錯誤。
  以 `node C:\Users\a5432\dev-tools\interact-check.mjs <主題>\theme-check.json --site <測試站網址>` 一次檢查編輯操作與上一條的前台互動（選單、Escape／遮罩、鍵盤、減少動態），測試後自動還原內容。腳本略過或失敗的項目才手動確認，並寫進交付報告。
- **與設計稿比對**：以 `node C:\Users\a5432\dev-tools\static-compare.mjs <主題>\theme-check.json --site <測試站網址>` 比對設計稿（靜態網站）與前台的整頁截圖（設定在 `theme-check.json` 的 `staticCompare`）。每頁、每個寬度的整頁高度要相同；摘要列出的差異區塊要看並排裁切圖確認，只能是圖片重新壓縮、抗鋸齒這類零星差異，其他差異要修正或在交付報告說明。
- **交付報告**：以 `python C:\Users\a5432\dev-tools\report.py` 產生初稿（自動填入檢查與比對結果），再補上標示「（待填）」的段落。附上以上比對與操作的結果、實際使用的工具設定與並排截圖（比對部分附 `parity-run.mjs` 最後一次的 `summary.md`，截圖附輸出資料夾路徑）；沒做的檢查要寫明沒做。以下情況不算通過：沒有執行比對工具、忽略規則沒有原因、量測時改動了編輯器端、只附數字沒有設定或截圖。
