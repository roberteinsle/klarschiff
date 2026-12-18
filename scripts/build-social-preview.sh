#!/usr/bin/env bash
# Render the social preview (GitHub "Social preview", README image and default Open Graph
# image) from resources/brand/social-preview.svg to public/images/social-preview.png
# (1280×640). The SVG has its text outlined, so no fonts are needed.
#
# Usage: scripts/build-social-preview.sh
# Needs rsvg-convert (Debian/Ubuntu: apt install librsvg2-bin, macOS: brew install librsvg).
#
# After a change, upload the PNG again under Settings → General → Social preview on GitHub.
set -euo pipefail

root="$(cd "$(dirname "$0")/.." && pwd)"
command -v rsvg-convert >/dev/null || { echo "rsvg-convert is missing (package librsvg2-bin)" >&2; exit 1; }

mkdir -p "$root/public/images"
rsvg-convert --width 1280 --height 640 \
    --output "$root/public/images/social-preview.png" "$root/resources/brand/social-preview.svg"

echo "Written public/images/social-preview.png"
