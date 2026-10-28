"""依允許清單打包主題 ZIP（供 `composer build` 或 `python scripts/build.py` 使用）。

有 package.json 時先執行 `npm run build`，再打包。
只收主題執行檔案與素材，不收 vendor、node_modules、JSX 原始碼、開發設定、docs、scripts 或測試檔。
預設輸出位置：
- 主題位於 WordPress 的 wp-content/themes 內時，輸出到網站資料夾（Local 為 app 的上一層）的 dist/，
  避免在 themes 目錄內產生 WordPress 會掃描到的資料夾。
- 其他位置則輸出到主題資料夾旁的 dist/。
可用 --out 指定其他資料夾，--skip-npm 略過 npm build。
"""

from __future__ import annotations

import argparse
import re
import shutil
import subprocess
import sys
import zipfile
from pathlib import Path

THEME_DIR = Path(__file__).resolve().parent.parent
SLUG = THEME_DIR.name

# 主題執行需要的檔案與資料夾；存在才打包。新增執行檔案或資料夾時在此加入。
REQUIRED_FILES = ["style.css"]
ALLOW_FILES = [
    "style.css",
    "functions.php",
    "theme.json",
    "index.php",
    "header.php",
    "footer.php",
    "front-page.php",
    "page.php",
    "singular.php",
    "single.php",
    "home.php",
    "archive.php",
    "archive-drug.php",
    "single-drug.php",
    "taxonomy.php",
    "search.php",
    "404.php",
    "screenshot.png",
    "screenshot.jpg",
    "readme.txt",
]
ALLOW_DIRS = [
    "assets",
    "build",
    "inc",
    "languages",
    "parts",
    "patterns",
    "templates",
    "page-templates",
    "template-parts",
]
EXCLUDE_NAMES = {".DS_Store", "Thumbs.db", "desktop.ini"}


def default_out_dir() -> Path:
    parts = [p.lower() for p in THEME_DIR.parts]
    for index in range(len(parts) - 1):
        if parts[index] == "wp-content" and parts[index + 1] == "themes":
            wp_root = THEME_DIR.parents[len(parts) - index - 1]
            # Local 的結構為 <site>/app/public/wp-content，dist 放在 <site>/dist。
            site_root = wp_root.parent.parent if wp_root.name == "public" and wp_root.parent.name == "app" else wp_root.parent
            return site_root / "dist"
    return THEME_DIR.parent / "dist"


def theme_version() -> str:
    header = (THEME_DIR / "style.css").read_text(encoding="utf-8")[:4096]
    match = re.search(r"^\s*\*?\s*Version:\s*(.+)$", header, re.MULTILINE)
    return match.group(1).strip() if match else "dev"


def npm_build() -> None:
    if not (THEME_DIR / "package.json").is_file():
        return
    npm = shutil.which("npm")
    if not npm:
        raise SystemExit("有 package.json 但找不到 npm；請安裝 Node.js，或以 --skip-npm 略過")
    subprocess.run([npm, "run", "build"], cwd=THEME_DIR, check=True)


def collect() -> list[Path]:
    missing = [name for name in REQUIRED_FILES if not (THEME_DIR / name).is_file()]
    if missing:
        raise SystemExit("缺少必要檔案：" + "、".join(missing))
    files = [THEME_DIR / name for name in ALLOW_FILES if (THEME_DIR / name).is_file()]
    for folder in ALLOW_DIRS:
        root = THEME_DIR / folder
        if root.is_dir():
            files.extend(p for p in sorted(root.rglob("*")) if p.is_file() and p.name not in EXCLUDE_NAMES)
    return files


def main() -> int:
    # Windows 終端預設編碼可能不是 UTF-8，避免中文訊息亂碼。
    if hasattr(sys.stdout, "reconfigure"):
        sys.stdout.reconfigure(encoding="utf-8")
    parser = argparse.ArgumentParser(description="依允許清單打包主題 ZIP")
    parser.add_argument("--out", type=Path, help="輸出資料夾（預設見檔頭說明）")
    parser.add_argument("--skip-npm", action="store_true", help="不執行 npm run build")
    args = parser.parse_args()

    if not args.skip_npm:
        npm_build()
    out_dir = (args.out or default_out_dir()).resolve()
    out_dir.mkdir(parents=True, exist_ok=True)
    target = out_dir / f"{SLUG}-{theme_version()}.zip"

    files = collect()
    with zipfile.ZipFile(target, "w", zipfile.ZIP_DEFLATED) as archive:
        for path in files:
            archive.write(path, Path(SLUG) / path.relative_to(THEME_DIR))

    print(f"已打包 {len(files)} 個檔案：{target}")
    return 0


if __name__ == "__main__":
    sys.exit(main())
