#!/usr/bin/env python3
"""Build the GitHub wiki from handbuch/.

The wiki is generated, never edited by hand. Every handbuch/<Page>.md becomes
the wiki page <Page>; links like [Text](Page.md) become [Text](Page). The first
"# Title" line is dropped, because GitHub shows the page name as the title.
handbuch/_Sidebar.md and handbuch/_Footer.md are used when present; otherwise
the sidebar lists all pages and the footer is a generated note.

Usage:
    python3 scripts/build-wiki.py WIKI_DIR [--push]

WIKI_DIR is a checkout of <repo>.wiki.git. If it does not exist, it is cloned
from the wiki URL derived from the origin remote. With --push the result is
committed and pushed (only if something changed).
"""

import argparse
import re
import shutil
import subprocess
import sys
from pathlib import Path

ROOT = Path(__file__).resolve().parent.parent
SOURCE = ROOT / "handbuch"
GENERATED_NOTE = "Generated from `handbuch/` in the main repository. Do not edit the wiki directly."
SPECIAL = ("_Sidebar", "_Footer")
LINK = re.compile(r"\]\(([A-Za-z0-9_-]+)\.md(#[^)]*)?\)")


def git(*args: str, cwd: Path) -> str:
    return subprocess.run(["git", *args], cwd=cwd, check=True, capture_output=True, text=True).stdout.strip()


def wiki_url() -> str:
    origin = git("remote", "get-url", "origin", cwd=ROOT)
    return re.sub(r"(\.git)?/?$", "", origin) + ".wiki.git"


def title_of(text: str, fallback: str) -> str:
    for line in text.splitlines():
        if line.startswith("# "):
            return line[2:].strip()
    return fallback.replace("-", " ")


def convert_links(text: str) -> str:
    return LINK.sub(lambda m: f"]({m.group(1)}{m.group(2) or ''})", text)


def drop_title(text: str) -> str:
    lines = text.splitlines(keepends=True)
    if lines and lines[0].startswith("# "):
        lines = lines[1:]
        while lines and not lines[0].strip():
            lines = lines[1:]
    return "".join(lines)


def build(wiki: Path) -> None:
    pages = sorted(p for p in SOURCE.glob("*.md") if p.stem not in SPECIAL)
    if not any(p.stem == "Home" for p in pages):
        sys.exit("handbuch/Home.md is missing")

    # Remove every previously generated page, keep the git metadata.
    for old in wiki.glob("*.md"):
        old.unlink()

    sidebar = ["**[Home](Home)**", ""]
    for page in pages:
        text = page.read_text(encoding="utf-8")
        (wiki / page.name).write_text(convert_links(drop_title(text)), encoding="utf-8")
        if page.stem != "Home":
            sidebar.append(f"- [{title_of(text, page.stem)}]({page.stem})")

    custom_sidebar = SOURCE / "_Sidebar.md"
    custom_footer = SOURCE / "_Footer.md"
    (wiki / "_Sidebar.md").write_text(
        convert_links(custom_sidebar.read_text(encoding="utf-8")) if custom_sidebar.exists() else "\n".join(sidebar) + "\n",
        encoding="utf-8",
    )
    (wiki / "_Footer.md").write_text(
        convert_links(custom_footer.read_text(encoding="utf-8")) if custom_footer.exists() else GENERATED_NOTE + "\n",
        encoding="utf-8",
    )
    print(f"Built {len(pages)} pages into {wiki}")


def push(wiki: Path) -> None:
    git("add", "-A", cwd=wiki)
    if not git("status", "--porcelain", cwd=wiki):
        print("Wiki unchanged, nothing to push")
        return
    revision = git("rev-parse", "--short", "HEAD", cwd=ROOT)
    git("commit", "-m", f"Update wiki from handbuch ({revision})", cwd=wiki)
    git("push", cwd=wiki)
    print("Wiki pushed")


def main() -> None:
    parser = argparse.ArgumentParser(description=__doc__, formatter_class=argparse.RawDescriptionHelpFormatter)
    parser.add_argument("wiki_dir", type=Path)
    parser.add_argument("--push", action="store_true", help="commit and push the wiki")
    args = parser.parse_args()

    wiki = args.wiki_dir.resolve()
    if not wiki.exists():
        subprocess.run(["git", "clone", wiki_url(), str(wiki)], check=True)
    if not (wiki / ".git").exists():
        sys.exit(f"{wiki} is not a git checkout of the wiki")

    build(wiki)
    if args.push:
        push(wiki)


if __name__ == "__main__":
    main()
