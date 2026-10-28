"""重新產生主題內的網頁字體（assets/fonts）：`python scripts/fonts.py`。

從 Google Fonts 取得字體的切片（中文字體依字元範圍切成上百個小檔，頁面用到哪些字才下載哪幾個），
下載到 assets/fonts/，並寫出 fonts.css（inc/assets.php 載入）。放在主題內自己提供，不用連到 Google。
Google 的 CSS 對可變字體的每個字重各寫一條 @font-face，但檔案是同一個；這裡合併成一條、font-weight 用範圍，
CSS 約小三分之二（這個檔案會擋住畫面直到載完，所以大小有差）。
要加字重或換字體時改 FAMILIES 後重新執行；用不到的舊字體檔會刪除。
"""

from __future__ import annotations

import hashlib
import re
import urllib.request
from pathlib import Path

# Google Fonts css2 的 family 參數；字重只列實際用到的（瀏覽器只會下載用到的字重，但 CSS 大小與字重數有關）.
FAMILIES = [
    "Noto+Sans+TC:wght@400;500;700",
    "Roboto+Condensed:wght@400;500",
]

FONTS_DIR = Path(__file__).resolve().parent.parent / "assets" / "fonts"
# Google 依瀏覽器回傳不同格式；用新版 Chrome 的 User-Agent 取得 woff2 與 unicode-range 切片.
USER_AGENT = "Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/141.0.0.0 Safari/537.36"


def fetch(url: str) -> bytes:
    request = urllib.request.Request(url, headers={"User-Agent": USER_AGENT})
    with urllib.request.urlopen(request, timeout=60) as response:
        return response.read()


def file_name(family: str, url: str) -> str:
    """字體檔名：字體名稱＋網址的雜湊（同一個網址永遠同一個檔名，重新執行不會重複下載）."""
    return f"{family.lower().replace(' ', '-')}-{hashlib.md5(url.encode()).hexdigest()[:10]}.woff2"


def main() -> None:
    query = "&".join(f"family={family}" for family in FAMILIES)
    css = fetch(f"https://fonts.googleapis.com/css2?{query}&display=swap").decode("utf-8")
    blocks = re.findall(r"@font-face\s*\{([^}]*)\}", css)
    if not blocks:
        raise SystemExit("Google Fonts 沒有回傳 @font-face，檢查 FAMILIES。")

    # 同一個字體檔（可變字體的各字重）合併成一條規則.
    faces: dict[tuple[str, str], dict] = {}
    for body in blocks:
        prop = lambda name: re.search(name + r":\s*([^;]+);", body).group(1).strip()  # noqa: E731
        url = re.search(r"url\((https://[^)]+)\)", body).group(1)
        key = (prop("font-family").strip("'\""), url)
        face = faces.setdefault(key, {"range": prop("unicode-range"), "weights": set()})
        if face["range"] != prop("unicode-range"):
            raise SystemExit(f"同一個檔案的字元範圍不一致：{url}")
        face["weights"].add(int(prop("font-weight")))

    FONTS_DIR.mkdir(parents=True, exist_ok=True)
    used = set()
    lines = [
        "/* 由 scripts/fonts.py 產生，不要手改。Google Fonts 的切片，放在主題內自己提供（授權 SIL OFL 1.1）。"
        "可變字體，同一個檔案涵蓋各字重，每個切片只寫一條 @font-face、font-weight 用範圍。 */"
    ]
    downloaded = 0
    for (family, url), face in faces.items():
        name = file_name(family, url)
        used.add(name)
        target = FONTS_DIR / name
        if not target.exists():
            target.write_bytes(fetch(url))
            downloaded += 1
        weights = f"{min(face['weights'])} {max(face['weights'])}"
        unicode_range = face["range"].replace(", ", ",")
        lines.append(
            f"@font-face{{font-family:'{family}';font-style:normal;font-weight:{weights};font-display:swap;"
            f"src:url({name}) format('woff2');unicode-range:{unicode_range}}}"
        )
    (FONTS_DIR / "fonts.css").write_text("\n".join(lines) + "\n", encoding="utf-8", newline="\n")

    removed = [path for path in FONTS_DIR.glob("*.woff2") if path.name not in used]
    for path in removed:
        path.unlink()
    size = sum((FONTS_DIR / name).stat().st_size for name in used) / 1024 / 1024
    print(f"{len(faces)} 個切片（新下載 {downloaded}、刪除 {len(removed)}），字體檔共 {size:.1f} MB")


if __name__ == "__main__":
    main()
