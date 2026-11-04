# 主題 CSS 規則：斷點、間距與字級

嘉林主題（`chia-lin/`）寫 CSS 時照這份規則。2026-11-04 定的，同一天收回 dev-tools：通用的規則在 `dev-tools/scaffold/project/docs/mock-rules.md`、`starter-theme/STARTER.md`，公式用 `dev-tools/clamp.py` 算（`python clamp.py 48 120`）。這份多了嘉林自己的變數名稱與目前的共用值。
（`docs/design-css-rules.md` 是給設計專案的設計稿撰寫規範，對象不同，斷點也不同。）

## 斷點

只用 `max-width` 的 991、767、478。例外：`header.css` 的 600 是 WordPress 管理列的斷點。

## 間距與字級怎麼隨寬度變

1. **排版不變、只是變大變小的間距與標題字級，用流動的（clamp）**：767px 以下固定最小值，768px 起放大，1440px 寬到最大值（標題 2～4 是 1280px）。
   - 起點跟著「手機版排版的斷點」走：嘉林的手機版切在 767，所以從 768 開始放大。別的案子手機版切在別處，起點就跟著改。
   - 公式用 `python <dev-tools>/clamp.py <最小px> <最大px>` 算；原理：斜率 = (最大 - 最小) ÷ (1440 - 768)；`clamp(最小, 最小 - 斜率 × 768px, 最大)`，其中 `斜率 × 100` 就是 vw 的係數。
   - 例：48px → 120px：斜率 = 72 ÷ 672 = 0.107143 → `clamp(3rem, -2.1429rem + 10.7143vw, 7.5rem)`。
2. **流動的值做成共用變數**，各區塊直接用，不要各寫各的 clamp：間距在 `base.css` 的 `--chln-*`，字級在 `theme.json`。公式只有一份。
3. **排版在斷點換了，間距才直接寫在斷點裡切換**：例如兩欄變一欄、選單變手機選單、表單標籤從左邊移到上方。
4. **內文字級（例如 17 → 15px）與差 8px 以內的小間距，可以直接切換**，不用做成流動的。

不要在 767 以下另外把流動變數蓋成固定值：clamp 的最小值本來就會在 767 以下生效，另外蓋值反而會在 768 跳一下。

`composer check`（theme-check）會抓這兩種錯：clamp 不是從 768 開始放大（`css-fluid-start`）、流動的值在斷點被蓋掉（`css-fluid-override`）。刻意的例外（桌機選單間距、最新消息兩欄間距）寫在 `chia-lin/theme-check.json` 的 `ignore`，附原因。

## 值放在哪裡：theme.json 與 base.css

- **`theme.json`**：顏色、字體、字級（CSS 用 `--wp--preset--color--*`、`--wp--preset--font-size--*`），以及後台編輯器功能的開關。
- **`base.css` 的 `--chln-*`**：間距、寬度、在斷點直接切換的值。

為什麼這樣分（2026-11-04 查過一般 hybrid theme 的做法）：

- `theme.json` 放的是後台編輯器要給使用者選的東西。字級要出現在編輯器的字級選單，所以放 `theme.json`。
- 嘉林在 `theme.json` 關掉了間距選單（`spacing.margin`、`padding`、`customSpacingSize` 都是 `false`）。首頁、產品、消息都是自訂區塊，間距寫在主題 CSS 裡，所以間距變數放 `base.css`。
- `theme.json` 不能寫斷點，直接切換的值（例如 `--chln-gutter`）只能放 CSS。

### 之後要讓客戶在後台自己排版時（例如自己做活動頁）

1. 在 `theme.json` 打開 `spacing.padding`、`margin`，需要的話加 `blockGap`。
2. 在 `spacing.spacingSizes` 加幾個「小／中／大」的選項，值直接指向現有變數，不要在 `theme.json` 重寫公式：
   ```json
   { "slug": "section", "name": "區塊留白", "size": "var(--chln-section-space)" }
   ```
3. 編輯器也讀得到這些變數：`base.css` 在前台與編輯器都會載入（`inc/assets.php` 的 `enqueue_block_assets`）。

## 目前的共用值

間距（`base.css`）：

| 變數 | 767 以下 | 最大（1440px 寬） | 用在哪 |
|---|---|---|---|
| `--chln-section-space` | 48px | 120px | 首頁各區塊上下留白、聯絡我們表單下方 |
| `--chln-space-16` | 32px | 64px | 最新品項標題到輪播、產品內頁各區段、消息內頁標題上下、一般頁面下方 |
| `--chln-space-24` | 48px | 96px | CTA 上下、產品與消息列表下方、消息內頁底部與上一則／下一則、隱私權等文字頁下方 |
| `--chln-heading-gap` | 32px | 48px | 頁面標題到內容、服務項目標題到卡片 |
| `--chln-crumb-top` | 20px | 40px | 頁首到麵包屑（產品、消息的列表與內頁） |
| `--chln-crumb-gap` | 24px | 40px | 產品內頁麵包屑到照片、摘要 |
| `--chln-gutter` | 16px | 20px（767 直接切換） | 左右頁邊距 |

自己的 clamp（只有一個地方用，沒做成變數）：首頁「關於嘉林」上方 48 → 160px、「最新消息」下方 48 → 144px、頁面標題上方 48 → 80px（1080px 寬到最大）。

字級（`theme.json`）：`xs`～`l`（13～19px）固定；`heading-1`～`4`、`page-title` 流動（767 以下 39.3／29／24／22／30px）。主視覺標語（30 → 50.8px）、首頁數字（18.4 → 28px）是 `home.css` 自己的 clamp。
