# 靜態網站轉 WordPress 主題

## 整套流程

**1. 做設計（用 Codex）**
請 Codex 做好靜態網站，得到一個資料夾（`index.html`、CSS、JS、圖片）。
開始前把 `docs/design-css-rules.md` 的撰寫規範貼進設計專案的 `AGENTS.md`，CSS 與結構一開始就寫乾淨，轉換時才能直接沿用（CSS 是轉換最花時間的地方）。

**2. 轉成 WordPress 主題**
1. 複製本資料夾（`C:\Users\a5432\dev-tools\conversion-kit`）到放專案的地方，改成新專案的名字（例如 `acme-corp-wp`）。**專案要放在 `dev-tools` 以外**（例如 `C:\Users\a5432\projects\`），不然會混進工具箱的 repo。本資料夾是範本，保持乾淨，不要直接在這裡轉換。
2. 把靜態網站的資料夾整個拉進複製出來的資料夾，資料夾名稱不限：
   ```
   acme-corp-wp/
   ├─ acme-design/          ← 靜態網站（index.html、CSS、JS、圖片）
   ├─ docs/
   └─ 轉換 prompt.md
   ```
   只放一個靜態網站資料夾，AI 會以裡面的 `index.html` 為首頁；有其他 HTML 頁面時會一併轉成內頁。
3. 在這個資料夾打開 Claude（或 Codex），貼上下方框框裡的文字，只改最上面兩行：
   - **主題資料夾**：英文小寫、單字之間用 `-`，例如 `acme-corp`
   - **主題名稱**：WordPress 後台看到的名稱，例如 `Acme Corp`

   其他名稱 AI 會自己決定。
4. AI 會先問幾個內容問題（例如產品會不會增加、消息是不是常常更新），用白話回答就好。回答後存成 `docs/content-decisions.md`。
5. 之後 AI 會自己轉換、檢查、修正，等它完成。過程中 AI 會：
   1. 執行 `new-theme.py`，從起手專案建立主題。
   2. 讀主題裡的 `STARTER.md`，做這個網站專屬的部分：顏色字體、CSS、Header／Footer、各區段區塊、首頁版面。
   3. 建置後執行 `composer check`（PHP 語法、程式碼規範、PHPStan、theme-check）。
   4. 用 WordPress Playground 架臨時測試站（不會動到 Local 的網站）。
   5. 執行 `parity-run.mjs`，比對編輯器和前台三種寬度，修到 0 差異。
   6. 執行 `interact-check.mjs`，自動檢查編輯操作（改文字、換圖、新增刪除項目、存檔後看前台）和前台互動（選單、鍵盤、減少動態）。
   7. 打包 ZIP，寫交付報告。
6. 完成後資料夾裡會有：
   - 主題資料夾（例如 `acme-corp/`）：主題原始碼，之後要修改就在這裡改
   - `dist/` 裡的 ZIP（例如 `acme-corp-1.0.0.zip`）：安裝檔
   - 交付報告

想讓 Claude 和 Codex 都轉一次來比較：步驟 2 完成後，把資料夾再複製一份，兩邊各用一份。

**3. 看結果**
打開交付報告，確認檢查都有通過、有沒有寫「未執行」的項目。不確定時，把報告丟給 Claude 請它幫忙看。

**4. 裝起來用**
1. 在 Local 開一個新網站。
2. 把主題裝進去並啟用，照主題附的說明（readme）建立示範內容。
3. 打開網站和後台，看畫面、試著改文字和圖片。

之後要修改，在主題資料夾打開 Claude，直接說要改什麼。改完重新打包 ZIP 更新到網站；專案資料夾是正本，要保留。

**省 token 的提醒**
轉換完如果隔很久（超過一小時）才回來問問題或修改，開新的對話，不要接在原本的長對話後面。長對話的內容每一步都要重讀一次，隔太久還要重新載入，成本會明顯增加。

## 要貼的 prompt

```
主題資料夾：acme-corp
主題名稱：Acme Corp

請把這個資料夾中的靜態首頁轉成 WordPress 主題，使用上面的主題資料夾與主題名稱；其他名稱（PHP 函式、區塊、class 的前綴）由你依主題資料夾決定。

- 來源：本資料夾中的靜態網站資料夾（含 index.html 的子資料夾），以 index.html（首頁）、同資料夾中其他設計好的 HTML 頁面（內頁），及其引用的 CSS、JS、圖片為準
- 轉換規範：docs/conversion-spec.md
請先完整讀過規範。

第一步：內容決定
- 如果已有 docs/content-decisions.md，讀過後直接進入第二步。
- 如果沒有，先列出靜態網站有哪些頁面（index.html 以外的 HTML 頁面就是內頁），再依 docs/content-decisions.template.md 起草：列出每個區段的可編輯欄位、是否可增減、資料來源，以及你的建議和理由；用白話列出需要我決定的問題。先停下來等我回答，確認後存成 docs/content-decisions.md，再進入第二步。

第二步：轉換
產出（都放在本資料夾內）：
- 主題：主題資料夾
- 交付 ZIP：dist/ 內（以 composer build 產生）

做法：
1. 以起手專案建立主題：在本資料夾執行
   python C:\Users\a5432\dev-tools\new-theme.py <主題資料夾> --prefix <前綴> --name "<主題名稱>"
   前綴由你決定：取主題資料夾的小寫英文縮寫，英文開頭、只用小寫英數、至少 4 個字元（例如 acme-corp → acme、hp-connecter → hpcon）。
2. 讀主題資料夾的 STARTER.md，依「要做的」完成轉換；「不要改」的基礎設施照用，需要改時在交付報告說明理由。
3. 起手專案未涵蓋的部分依轉換規範處理。
4. 檢查與驗收照 STARTER.md「指令」段的順序執行：預設圖（圖片已符合規範就直接複製，不符合才用 images.mjs）→ composer phpcbf、composer check → 測試站（playground.mjs，背景執行）→ 比對（parity-run.mjs，差異修到 0）→ 編輯操作與前台互動（interact-check.mjs，失敗項目修到通過）→ 與設計稿比對（static-compare.mjs，整頁高度相同、差異區塊確認過）→ composer build → 交付報告初稿（report.py），補上標示「（待填）」的段落。

要求：
- dev-tools 的工具直接照 STARTER.md 的指令執行，不要讀工具的原始碼（theme-check.py、parity-run.mjs 等），也不要自己另寫替代的腳本。
- 只使用本資料夾的內容與 C:\Users\a5432\dev-tools 的起手專案和工具，不要參考電腦上其他版本的主題、轉換腳本或文件。
- 不要用瀏覽器擴充逐步操作來比對編輯器與前台或檢查編輯操作，一律用 parity-run.mjs 與 interact-check.mjs；只有腳本略過或回報失敗的項目才手動確認。
- 不要修改 C:\Users\a5432\Local Sites 底下的任何網站與資料庫。


進度回報：
- 依下列階段，完成一個就回報一次，回報後直接繼續，不用等我回覆：
  1. 主題建立、CSS 複製並調整完成
  2. 所有區塊完成，composer check 通過
  3. 測試站 READY
  4. parity-run 差異歸零
  5. interact-check 全部通過
  6. ZIP 與交付報告完成
- 每次回報用 2～3 行：目前時間、完成了什麼、這階段遇到的問題或重跑的次數。
- 只有遇到需要我決定的事、或同一個問題試了 3 次還解決不了，才停下來問我。
- 全部完成後，在交付報告最後附一張表：每個階段的開始與結束時間、花費時間、主要卡關點。
```
