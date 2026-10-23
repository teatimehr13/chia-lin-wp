# 型錄資料（site-catalog）

網站的資料結構：產品等文章類型、分類、自訂欄位，加上相簿欄位。取代 CPT UI＋另外裝的相簿外掛。

- **結構用 ACF 管理**（免費版即可）：在 ACF 後台建立或修改文章類型、分類、欄位群組，存檔時會寫進本外掛的 `acf-json/`，可以跟著 git 版本控制。
- **放外掛不放主題**：換主題時資料結構不變。
- **相簿欄位**：ACF 免費版沒有相簿，由本外掛提供。可從媒體庫多選、拖拉排序、移除，存成附件 ID 陣列。這個格式和 `dev-tools/wp-import` 的 gallery 相同。

## 每個案子

1. 把整個資料夾複製到網站的 `wp-content/plugins/site-catalog/`，或複製到專案 repo 再 junction 過去。啟用前要先裝好並啟用 ACF。
2. 在 ACF 後台建立文章類型、分類、欄位群組。`acf-json/` 會自動產生對應的 JSON 檔，要 commit。
3. 需要相簿時，寫在 `config.php` 的 `galleries`（`post_type`、`meta_key`、`label`）。
4. 主題讀取資料：
   - 一般欄位：`get_post_meta()`，或 ACF 的 `get_field()`
   - 相簿：`site_catalog_gallery_ids( $post_id, $meta_key )`，或直接讀 meta 的 ID 陣列

`acf-json/` 和 `config.php` 是每個案子各自的內容；其他檔案是共用程式，改了要同步回 dev-tools。

## 上線

- 正式站只要有 `acf-json/` 就會註冊文章類型、分類與欄位，資料庫裡不需要 ACF 的設定。
- 第一次上線或新增文章類型後，到「設定 → 永久連結」按儲存，重建網址規則。
- 要在正式站後台修改結構時，先到 ACF 的列表按「同步」，把 JSON 匯入資料庫，再修改。改完一樣會寫回 JSON，記得把檔案帶回 repo。

## 從 CPT UI 轉過來

ACF 有內建的轉換。以嘉林為例，用 wp-cli 執行：

```php
$pt   = acf_get_internal_post_type_instance( 'acf-post-type' );
$args = $pt->import_cptui_post_type( get_option( 'cptui_post_types' )['drug'] );
acf_update_internal_post_type( $args, 'acf-post-type' );   // 寫進資料庫與 acf-json/
// 分類：acf_get_internal_post_type_instance( 'acf-taxonomy' )->import_cptui_taxonomy( … )
// 欄位群組：acf_update_field_group( acf_get_field_group( 'group_…' ) ) 會寫出 JSON
```

轉換時注意：

- 停用 CPT UI 後再轉換。
- 轉完比對 `get_post_type_object()` 和網址規則：ACF 會把訂閱網址（rewrite → feeds）設成關閉，原本有開的話要打開。
- 主題原本用 filter 改的設定（例如 `has_archive`），要搬進 ACF 的設定裡。
