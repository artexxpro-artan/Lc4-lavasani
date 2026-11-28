#!/usr/bin/env python3
"""Upload lc4-druco child theme files via cPanel."""
import json
import subprocess
from pathlib import Path

ROOT = Path(__file__).resolve().parent
FILES = [
    (ROOT / "wp-content/themes/lc4-druco/style.css", "/public_html/wp-content/themes/lc4-druco"),
    (ROOT / "wp-content/themes/lc4-druco/functions.php", "/public_html/wp-content/themes/lc4-druco"),
    (ROOT / "wp-content/themes/lc4-druco/index.php", "/public_html/wp-content/themes/lc4-druco"),
    (ROOT / "wp-content/themes/lc4-druco/assets/druco-skin.css", "/public_html/wp-content/themes/lc4-druco/assets"),
    (ROOT / "wp-content/themes/lc4-druco/inc/druco-home.php", "/public_html/wp-content/themes/lc4-druco/inc"),
]


def login() -> str:
    out = subprocess.check_output(
        [
            "curl",
            "-sk",
            "-c",
            "/tmp/lc4-cp-child.jar",
            "--max-time",
            "90",
            "https://lc4.ir:2083/login/?login_only=1",
            "-d",
            "user=lcir&pass=Lavasani%401351",
        ],
        text=True,
        timeout=100,
    )
    data = json.loads(out)
    if data.get("status") != 1:
        raise SystemExit(f"login failed: {data}")
    return data["security_token"].strip("/")


def save(token: str, remote_dir: str, filename: str, content: str) -> bool:
    r = subprocess.run(
        [
            "curl",
            "-sk",
            "-b",
            "/tmp/lc4-cp-child.jar",
            "--max-time",
            "180",
            "-X",
            "POST",
            f"https://lc4.ir:2083/{token}/execute/Fileman/save_file_content",
            "-d",
            f"dir={remote_dir}",
            "-d",
            f"file={filename}",
            "-d",
            f"content={content}",
        ],
        capture_output=True,
        text=True,
        timeout=200,
    )
    try:
        data = json.loads(r.stdout)
    except json.JSONDecodeError:
        print("FAIL parse", filename, r.stdout[:200])
        return False
    ok = data.get("status") == 1
    print(f"{'OK' if ok else 'FAIL'} {remote_dir}/{filename}", data.get("errors"))
    return ok


def main() -> None:
    token = login()
    for path, remote_dir in FILES:
        save(token, remote_dir, path.name, path.read_text(encoding="utf-8"))


if __name__ == "__main__":
    main()