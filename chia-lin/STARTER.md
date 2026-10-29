# 起手專案說明

這個主題由 dev-tools 的起手專案產生，已經包含與設計無關的基礎設施。轉換時**只做這個網站專屬的部分**，基礎設施照用。
起手專案「零外觀」：不帶任何設計樣式、不帶設計的 HTML 結構，畫面完全由設計稿決定。

## 不要改（除非有明確理由，並在交付報告說明）

| 檔案 | 內容 |
| --- | --- |
| `inc/assets.php` | 載入 `main.css`（前台與編輯器共用）、前台腳本（加在 `$scripts`）、檔案修改時間當版本號 |
| `inc/images.php` | `chln_image()`：附件優先，沒有附件時用 `assets/images/` 的預設圖 |
| `inc/blocks.php` | 自動註冊 `build/blocks/*`；`chln_text()`、`chln_has_text()` |
| `inc/setup.php` | theme support、選單位置（`primary`、`footer`） |
| `functions.php`、`header.php`、`footer.php`、`front-page.php` | 主題外框與首頁 |
| `src/shared/*` | 編輯器共用：`BlockImage`／`ImageSettings`（側欄換圖與替代文字）／`ImageToolbar`（工具列換圖）／`ImageToolbarMenu`（多張圖的工具列下拉換圖）／`useImageSource`（圖片）、`useMenuTree`（選單）、`plainText`（RichText 純文字） |
| `src/blocks/site-header/view.js` | 下拉選單（Script Module，跟著 Header 區塊載入）；手機選單是原生 popover，開關、Escape、點外面關閉由瀏覽器處理；只認 `data-nav-*` 屬性，用法寫在檔頭 |

## 要做的

1. **`theme.json`**：`palette`、`fontFamilies` 換成設計稿的顏色與字體。其餘設定是關閉 WordPress 自動注入的樣式，保留。
2. **`assets/css/main.css`**：**不要整份重打 CSS**。用指令把設計稿的 CSS 接在既有段落後面（多個 CSS 檔依序接上）：
   `cat <設計稿>/styles.css >> assets/css/main.css`
   接著只做局部修改：色碼換成 `theme.json` preset 變數、選擇器配合區塊實際輸出的結構、依 theme-check 的輸出清掉重複定義與沒用到的 class。
   要寫入整份大檔案時用寫檔工具，不要用 shell 的 heredoc（指令太長會失敗）。`assets/css/editor.css` 只放編輯操作需要的樣式。sticky、捲動切換的場景在編輯器依序展開時，直接沿用 `main.css` 中 `prefers-reduced-motion` 段落的排列（同樣的留白與間距），比對設定用 `frontReducedMotion` 而不是 `ignoreRules`（用法見 `parity-run.mjs` 檔頭）。跑馬燈、輪播這類項目會超出畫面的可增減元件：選取區塊或其中的子區塊時（`isSelected || hasSelectedInnerBlock`）加上 `is-expanded`，在 `editor.css` 改成換行排列、隱藏無縫循環的複製組，並顯示新增按鈕（`renderAppender`）；不選取時與前台相同，比對不受影響。
   編輯器和前台的「預設樣式」不同：沒寫 CSS 的地方，前台用瀏覽器預設，編輯器用 WordPress 的預設。設計稿若依賴瀏覽器預設（連結顏色、`body` 行高、按鈕字體），要在 `main.css` 明確寫出（例如 `a { color: … }`、`body { line-height: … }`、`button { font: inherit; }`），否則比對會出現差異。
3. **Header／Footer**（`src/blocks/site-header`、`site-footer`）：`render.php` 的 HTML 是骨架，換成設計稿的結構與 class；保留 `data-nav-*` 與 aria 屬性；`edit.js` 同步改成相同結構。選單的 class 由 `wp_nav_menu()` 的 `item_classes` 傳入（可用位置寫在 `inc/navigation.php`）；設計的選單結構差很多時，改寫 walker 即可。
4. **區段區塊**：每個區段複製 `src/blocks/example-section` 改名：
   - `block.json`：`name`、`title`，欄位依內容意義命名（規範「欄位命名」）。
   - `render.php`：貼上設計稿該區段的 HTML，文字換成 `chln_text( $attributes['…'] )`，圖片換成 `chln_image( $attributes['…'] )`，選填欄位留空時不輸出元素。
   - 換圖：只有一張圖的區塊同時放 `ImageToolbar`（選取區塊後工具列直接出現「替換圖片」）與側欄的 `ImageSettings`（替代文字、還原預設圖）；有多張圖的區塊用 `ImageToolbarMenu`（工具列「替換圖片 ▾」逐張列出，例如「第 1 幕主圖」；選填的圖片加 `optional: true`，有內容才列出，不要依設計稿寫死哪幾張）加側欄的 `ImageSettings`。範例見 `example-section/edit.js`。
   - `edit.js`：輸出與 `render.php` 相同的結構；選填欄位有內容或選取時才顯示。`render.php` 中 inline 元素之間的換行會產生空白，`edit.js` 要在相同位置補 `{ ' ' }`（範例見 `site-header/edit.js`）。
5. **`patterns/home.php`**：依設計稿順序列出各區段區塊，列出示意內容。刪除 `example-section`（區塊與 Pattern 中的使用）。
   **設計稿有內頁時**（`index.html` 以外的 HTML 頁面）：每個內頁一個 `patterns/page-<slug>.php`（檔頭照 `home.php`，`Slug` 改為 `<前綴>/page-<slug>`），區段一樣做成區塊，和首頁共用的區段直接沿用同一個區塊。內頁套用起手專案的「設計版面」模板（`page-templates/design.php`，只輸出內容、不加頁面標題），一般內頁（文章、隱私權政策等讓客戶自由排版的頁面）不套用。
6. **預設圖**：設計稿的圖片已符合規範（WebP 或 SVG、300KB 以內、檔名小寫英數與連字號）時，只把有引用的圖直接複製到 `assets/images/`，不要重新轉檔（WebP 再壓一次只會變差）；不符合時才用 `images.mjs` 轉檔（見下方指令）。`block.json` 預設值的 `image.fallback` 填檔名。
7. **示範資料**（測試站用，不會打包）：`demo/site.json` 寫網站標題、標語與區塊查詢用的分類（含 slug），`demo/menus.json` 寫設計稿的主選單與頁尾選單，有消息類區段時 `demo/posts.json` 寫示範文章。有內頁時 `demo/pages.json` 列出各內頁（標題、slug、Pattern），選單連到內頁用 `/<slug>/`。格式見 `playground.mjs` 檔頭。
8. **`theme-check.json`**：`breakpoints` 填設計稿的斷點；`parity` 的 `sections` 填實際的區段（`PAGE_ID` 由 `playground.mjs` 自動填入）。區段選擇器用 `render.php` 外層輸出的 class；設計稿的區段沒有自己的 class 時（例如只有 `<section aria-labelledby>`），在 `get_block_wrapper_attributes()` 加上一個，不要等比對找不到區段才補。有內頁時每個內頁加一個目標（照 `home` 的格式）：`name` 用 `page-<slug>`，`edit` 用 `/wp-admin/post.php?post=PAGE_ID:<slug>&action=edit`，`front` 用 `/<slug>/`，`sections` 列出該頁的區段；`PAGE_ID:<slug>` 也由 `playground.mjs` 自動填入。`interact-check.mjs` 會對每個頁面目標做編輯操作檢查。另外加 `staticCompare`：`{ "source": "../<設計稿資料夾>" }`（有內頁時加 `pages`，每頁對應 `static` 檔名與 `front` 網址），`static-compare.mjs` 用它比對設計稿與前台的整頁截圖；格式見工具檔頭。

## 指令

dev-tools 的工具直接執行，用法如下，**不要讀工具的原始碼**。

- 比對有差異、修正後重跑時，只跑受影響的目標並跳過溢位檢查：`--only header --skip-overflow`（目標名稱見 `theme-check.json`）。全部修完後再完整跑一次。
- 用 Python 或其他腳本寫檔時指定 LF 換行（Python：`open(..., 'w', encoding='utf-8', newline='\n')`），Windows 預設的 CRLF 會被 PHPCS 擋下。
- 寫程式時先避開這三個常見的檢查錯誤，省掉 composer check 的重跑：
  - PHP 註解區塊的第二段（長說明）若以英文開頭，第一個字母要大寫（PHPCS `LongNotCapital`）；直接用中文開頭最簡單。
  - 不要寫一定成立的判斷，例如迴圈裡再檢查迴圈外已確認過的變數（PHPStan 會報 always true）。
  - CSS 用到的 class 要在 PHP／JS 裡寫出完整名稱，不要用變數拼接（例如 `'strip-' . $position`），否則 theme-check 會判成沒用到的 class。

```
npm install && npm run build                       # 區塊建置（src → build）
composer install
node C:\Users\a5432\projects\dev-tools\images.mjs <設計稿>/assets --out assets/images --used <設計稿>/index.html <設計稿>/*.css   # 只在圖片不符合規範時
composer phpcbf; composer check                    # 先自動修正格式，再檢查
node C:\Users\a5432\projects\dev-tools\playground.mjs .     # 背景執行，等輸出 READY http://127.0.0.1:9400 home=<ID>
node C:\Users\a5432\projects\dev-tools\parity-run.mjs theme-check.json --site http://127.0.0.1:9400 --out ../parity-out
node C:\Users\a5432\projects\dev-tools\interact-check.mjs theme-check.json --site http://127.0.0.1:9400 --out ../parity-out
node C:\Users\a5432\projects\dev-tools\static-compare.mjs theme-check.json --site http://127.0.0.1:9400 --out ../parity-out
composer build                                     # 交付 ZIP（輸出到專案資料夾的 dist/）
python C:\Users\a5432\projects\dev-tools\report.py . --zip <ZIP> --parity ../parity-out --out ../交付報告.md
```
