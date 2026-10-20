=== Chia Lin ===
Requires at least: 6.6
Tested up to: 7.1
Requires PHP: 8.0
Stable tag: 1.0.0
License: GPLv2 or later

嘉林藥品網站主題（由 Bricks Builder 版本轉換）：PHP 模板 + 自訂區塊 + 樣板組件 +「外觀 → 選單」。

== 需要的外掛 ==

* Custom Post Type UI：藥品（drug）與藥品分類（drug_category）。
* Advanced Custom Fields：藥品欄位（成份、規格、健保碼、適應症、其他、詳細介紹、產品ID）。
* Custom Gallery Metabox：藥品相簿（選用）。
* 嘉林藥品詢價（chia-lin-inquiry，dist/chia-lin-inquiry-1.0.0.zip）：詢價紀錄（inquiry）與 LINE 推播，接收主題的 chln_inquiry_submitted。
  LINE 設定寫在 wp-config.php：CHLN_LINE_TOKEN、CHLN_LINE_TO（多個收件者以逗號分隔）。

== 安裝與設定 ==

1. 上傳並啟用主題，到「設定 → 永久連結」按一次儲存（啟用 /products/ 全部產品列表）。
2. 外觀 → 自訂 → 網站識別：上傳網站 Logo（Header、Footer 共用）。
3. 首頁：新增頁面並插入「首頁」版面（Pattern），在「設定 → 閱讀」指定為首頁。
4. 聯絡我們：新增頁面（網址 contact），插入「聯絡我們」版面，模板選「設計版面」。
5. 外觀 → 選單：
   - 主選單：關於我們（/#about）、產品介紹（/products/，子項目為各藥品分類）、服務項目（/#service）、聯絡我們。
   - Footer 選單：第一層為群組標題（關於嘉林、服務與支援，網址填 #），第二層為連結。
6. 安裝並啟用「嘉林藥品詢價」外掛，在 wp-config.php 加上 CHLN_LINE_TOKEN、CHLN_LINE_TO；
   原本的 WPCode 片段「line notify + 詢價cpt」與三個 Bricks 片段要停用（不然詢價會記錄、推播兩次），之後可停用 WPCode。

== 內容維護 ==

* 首頁、聯絡頁：各區段為自訂區塊，文字直接在畫面上編輯，圖片、連結在右側設定面板。
* 聯絡資訊（電話、傳真、Email、地址）：在 Footer 或聯絡頁任一處修改，兩邊同步；地圖以地址定位。
* 詢價通知信收件人、成功訊息：聯絡頁「詢價表單與地圖」區塊的右側設定。
* 藥品列表、藥品內頁、404 的固定文字：外觀 → 編輯器 → 樣板組件。
* 首頁「近期品項」、藥品列表與相關產品自動顯示藥品；數據「在庫品項」可設為自動顯示藥品數量。
* 圖片以媒體庫附件儲存；未選擇圖片時顯示主題內建的預設圖。
