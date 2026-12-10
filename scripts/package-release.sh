#!/usr/bin/env bash
# Builds a distributable zip honouring .gitattributes export-ignore.
set -euo pipefail
cd "$(dirname "$0")/.."
slug=titanworks-seo-enhancer-plus
version=$(sed -n 's/^ \* Version: *//p' "$slug.php")
mkdir -p releases
git archive --format=zip --prefix="$slug/" -o "releases/$slug-$version.zip" HEAD
echo "releases/$slug-$version.zip"
