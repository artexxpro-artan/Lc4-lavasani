#!/usr/bin/env python3
"""Upload lc4-deploy files to lc4.ir via cPanel Fileman API."""
import json
import subprocess
import sys
from pathlib import Path

ROOT = Path(__file__).resolve().parent
REMOTE_PREFIX = {
    "lc4-core-update.php": "/public_html",
    "lc4-activate-theme.php": "/public_html",
    "lc4-woodmart-update.php": "/public_html",
    "wp-content": "/public_html/wp-content",
}

FILES = [
    ROOT / "lc4-core-update.php",
    ROOT / "lc4-activate-theme.php",
    ROOT / "lc4-woodmart-update.php",
    ROOT / "wp-content/mu-plugins/index.php",
    ROOT / "wp-content/mu-plugins/lc4-theme-rollback.php",
    ROOT / "wp-content/mu-plugins/lc4-deploy-agent.php",
    ROOT / "wp-content/mu-plugins/lc4-woodmart-update-bridge.php",
    ROOT / "wp-content/lc4-backups/ROLLBACK.txt",
    ROOT / "wp-content/themes/lc4-druco/style.css",
    ROOT / "wp-content/themes/lc4-druco/functions.php",
    ROOT / "wp-content/themes/lc4-druco/index.php",
    ROOT / "wp-content/themes/lc4-druco/README.md",
    ROOT / "wp-content/themes/lc4-druco/assets/druco-skin.css",
    ROOT / "wp-content/themes/lc4-druco/inc/druco-home.php",
]


def login():
    out = subprocess.check_output(
        [
            "curl",
            "-sk",
            "-c",
            "/tmp/lc4-cp.jar",
            "https://lc4.ir:2083/login/?login_only=1",
            "-d",
            "user=lcir&pass=Lavasani%401351",
        ],
        text=True,
    )
    data = json.loads(out)
    if data.get("status") != 1:
        raise SystemExit(f"login failed: {data}")
    return data["security_token"].strip("/")


def save_file(token: str, remote_dir: str, filename: str, content: str) -> dict:
    cmd = [
        "curl",
        "-sk",
        "-b",
        "/tmp/lc4-cp.jar",
        "-G",
        f"https://lc4.ir:2083/{token}/execute/Fileman/save_file_content",
        "--data-urlencode",
        f"dir={remote_dir}",
        "--data-urlencode",
        f"file={filename}",
        "--data-urlencode",
        f"content={content}",
    ]
    out = subprocess.check_output(cmd, text=True)
    return json.loads(out)


def main():
    token = login()
    for path in FILES:
        rel = path.relative_to(ROOT)
        if rel.parts[0] == "wp-content":
            remote_dir = "/public_html/wp-content/" + "/".join(rel.parts[1:-1])
        else:
            remote_dir = "/public_html"
        fname = path.name
        content = path.read_text(encoding="utf-8")
        res = save_file(token, remote_dir, fname, content)
        ok = res.get("status") == 1
        print(f"{'OK' if ok else 'FAIL'} {remote_dir}/{fname}", res.get("errors"))
        if not ok:
            sys.exit(1)
    print("upload complete")


if __name__ == "__main__":
    main()