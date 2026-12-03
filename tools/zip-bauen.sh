#!/usr/bin/env bash
# Baut installierbare ZIPs nach dist/: hundegesundheit.zip (Theme) und hundegesundheit-praxis.zip (Plugin).
# Ausgeschlossen wird, was in .distignore steht.
set -euo pipefail
REPO="$(cd "$(dirname "$0")/.." && pwd)"
DIST="$REPO/dist"
ARBEIT="$(mktemp -d)"
trap 'rm -rf "$ARBEIT"' EXIT
mkdir -p "$DIST"

paket() {
	local quelle="$1" name="$2"
	rsync -a --exclude-from="$REPO/.distignore" "$REPO/$quelle/" "$ARBEIT/$name/"
	rm -f "$DIST/$name.zip"
	(cd "$ARBEIT" && zip -qr "$DIST/$name.zip" "$name")
	echo "$DIST/$name.zip ($(du -h "$DIST/$name.zip" | cut -f1))"
}

paket theme/hundegesundheit hundegesundheit
paket plugin/hundegesundheit-praxis hundegesundheit-praxis
