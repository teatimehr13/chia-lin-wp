<?php
/**
 * Title: 首頁
 * Slug: chln/home
 * Description: 首頁完整版面：主視覺、數據、關於嘉林、服務項目、最新品項、行動呼籲.
 * Categories: chln
 * Keywords: 首頁, home
 * Block Types: core/post-content
 * Post Types: page
 * Viewport Width: 1440
 *
 * 預設內容的位置：
 * - 本檔：可增減的項目（數據、服務；主視覺標章目前不使用，可在主視覺區塊新增）.
 * - 各區塊 block.json 的預設值：固定欄位的文字與圖片.
 * - Logo：「網站 Logo」；聯絡資訊：網站設定（Footer、聯絡頁共用）；選單：「外觀 → 選單」；最新品項：藥品（drug）最新上架.
 *
 * 示意內容清單：無（全部沿用原網站的正式內容）.
 *
 * @package chia-lin
 */

defined( 'ABSPATH' ) || exit;
?>
<!-- wp:chln/hero {"lock":{"move":true,"remove":true}} -->
<!-- /wp:chln/hero -->

<!-- wp:chln/stats {"lock":{"move":true,"remove":true}} -->
<!-- wp:chln/stat {"value":"20+","label":"年專業經驗"} /-->
<!-- wp:chln/stat {"value":"176+","label":"項在庫品項","autoCount":true} /-->
<!-- wp:chln/stat {"value":"GDP","label":"優良運銷認證"} /-->
<!-- wp:chln/stat {"value":"PIC/S","label":"藥廠委託代工"} /-->
<!-- /wp:chln/stats -->

<!-- wp:chln/about {"lock":{"move":true,"remove":true}} /-->

<!-- wp:chln/services {"lock":{"move":true,"remove":true}} -->
<!-- wp:chln/service-item {"title":"學名藥經銷","summary":"處方調劑、基礎三高、藥膏針劑等品項，為眾多藥廠指定經銷商。"} /-->
<!-- wp:chln/service-item {"title":"保健食品販售","summary":"代理優質保健食品，為藥局與通路提供多元產品選擇。"} /-->
<!-- wp:chln/service-item {"title":"減重食品販售","summary":"提供經認證的減重相關食品，滿足市場健康管理需求。"} /-->
<!-- wp:chln/service-item {"title":"保健藥品OEM","summary":"接受品牌委託代工，從配方到生產一站式服務。"} /-->
<!-- /wp:chln/services -->

<!-- wp:chln/recent-products {"lock":{"move":true,"remove":true}} /-->

<!-- wp:chln/cta {"lock":{"move":true,"remove":true}} /-->
