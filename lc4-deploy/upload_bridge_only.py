#!/usr/bin/env python3
"""Upload Woodmart bridge + one-shot updater via cPanel (small files only)."""
import json
import subprocess
from pathlib import Path

ROOT = Path(__file__).resolve().parent
FILES = [
    (ROOT / "wp-content/mu-plugins/lc4-woodmart-update-bridge.php", "/public_html/wp-content/mu-plugins"),
    (ROOT / "lc4-woodmart-update.php", "/public_html"),
]


def curl(args: list[str], timeout: int = 120) -> str:
    return subprocess.check_output(
        ["curl", "-sk", *args],
        text=True,
        timeout=timeout,
    )


def login() -> str:
    out = curl(
        [
            "-c",
            "/tmp/lc4-cp.jar",
            "https://lc4.ir:2083/login/?login_only=1",
            "-d",
            "user=lcir&pass=Lavasani%401351",
        ],
        timeout=60,
    )
    data = json.loads(out)
    if data.get("status") != 1:
        raise SystemExit(f"login failed: {data}")
    return data["security_token"].strip("/")


def save_file(token: str, remote_dir: str, filename: str, content: str) -> dict:
    r = subprocess.run(
        [
            "curl",
            "-sk",
            "-b",
            "/tmp/lc4-cp.jar",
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
    return json.loads(r.stdout)


def main() -> None:
    token = login()
    for path, remote_dir in FILES:
        content = path.read_text(encoding="utf-8")
        res = save_file(token, remote_dir, path.name, content)
        ok = res.get("status") == 1
        print(f"{'OK' if ok else 'FAIL'} {remote_dir}/{path.name}", res.get("errors"))


if __name__ == "__main__":
    main()