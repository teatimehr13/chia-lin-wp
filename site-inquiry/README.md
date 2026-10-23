# 詢價表單（site-inquiry）

詢價／聯絡表單的送出處理。表單外觀由主題的區塊負責，外掛處理：

- 驗證（必填、Email 格式、防機器人欄位、nonce）
- 後台「詢價」紀錄：列表、詳細資料可修改、狀態（快速編輯也能改）、內部備註
- 通知信：寄到設定的收件人，Reply-To 是詢價者，直接回覆就能回給客戶
- LINE 推播（Messaging API，選用）
- 詢價清單（選用）：訪客把產品加入清單後一起詢價，通知裡列出縮圖、名稱 × 數量

## 安裝

把整個資料夾複製到網站的 `wp-content/plugins/site-inquiry/`，然後啟用。

LINE 推播要在 `wp-config.php` 加上設定（不要寫進程式碼或資料庫）。沒有設定時，只寄信並建立紀錄：

```php
define( 'SITE_INQUIRY_LINE_TOKEN', 'Messaging API 的 Channel access token' );
define( 'SITE_INQUIRY_LINE_TO', '收件的 userId 或 groupId，多個以逗號分隔' );
```

## 主題的表單

```php
<?php if ( function_exists( 'site_inquiry_fields' ) ) : ?>
<?php $status = site_inquiry_status(); // sent、invalid、error 或空字串 ?>
<?php if ( 'sent' === $status ) : ?>
	<div id="inquiry-form"><?php echo esc_html( site_inquiry_settings()['success'] ); ?></div>
<?php else : ?>
	<form id="inquiry-form" method="post" action="<?php echo esc_url( site_inquiry_form_action() ); ?>">
		<?php site_inquiry_form_fields(); ?>
		<?php foreach ( site_inquiry_fields() as $name => $field ) : ?>
			<?php // 依 $field['type']、['required']、['autocomplete'] 輸出 name="<?php echo $name ?>" 的欄位 ?>
		<?php endforeach; ?>
		<button type="submit">送出</button>
	</form>
<?php endif; ?>
<?php endif; ?>
```

- 送出後導回原頁面，網址帶 `?inquiry=sent|invalid|error#inquiry-form`。表單或完成區塊要有 `id="inquiry-form"`。
- 詢價清單：表單每個品項送出 `items[產品 ID]=數量`。
- 編輯器：設定是網站設定 `site_inquiry`（`recipient`、`success`），用 `useEntityProp( 'root', 'site', 'site_inquiry' )` 讀寫。

## 設定與調整

收件人與成功訊息存在網站設定 `site_inquiry`，主題的區塊可直接在編輯器修改。收件人預設是網站管理員 Email。

有 Polylang 時，成功訊息在「語言 → 翻譯字串」翻譯。詢價清單的品名用預設語言，因為通知是給網站管理者看的。

其他都用 filter 調整（寫在主題的 functions 裡）：

| filter | 預設 | 用途 |
| --- | --- | --- |
| `site_inquiry_fields` | 單位名稱（選填）、姓名、聯絡電話、Email、留言內容 | 欄位：`label`、`type`（text／tel／email／textarea）、`required`、`autocomplete`、`list`（後台列表顯示）。欄位名稱不要用 `items`、`status`、`note`、`time`、`source` |
| `site_inquiry_item_post_types` | `array()`（沒有詢價清單） | 詢價清單接受的產品文章類型，例如 `array( 'product' )` |
| `site_inquiry_item_limits` | 50 項、每項最多 9999 | 詢價清單上限 |
| `site_inquiry_brand` | 網站標題、灰色 | 通知信與 LINE 的品牌：`name`、`email_color`、`line_color` |
| `site_inquiry_defaults` | 管理員 Email、「已收到您的訊息，我們將盡快回覆。」 | 設定的預設值 |
| `site_inquiry_statuses` | 待回覆、已回覆、已成交、無效詢價 | 狀態選項，第一個是新詢價的狀態 |
| `site_inquiry_is_valid` | 欄位檢查結果 | 額外驗證，例如至少要有一項品項 |

送出完成後會觸發 `do_action( 'site_inquiry_submitted', $data, $post_id )`，可以接其他通知（例如 CRM）。

## 資料

詢價紀錄存在文章類型 `inquiry`，各欄位是 meta `inquiry_{欄位名稱}`，另外還有：

- `inquiry_items`：品項的一行文字
- `inquiry_status`
- `inquiry_note`
- `inquiry_time`
- `inquiry_source`：送出頁面

停用外掛後紀錄仍留在資料庫，重新啟用即可看到。
