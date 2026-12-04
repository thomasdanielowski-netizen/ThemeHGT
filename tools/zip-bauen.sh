#!/usr/bin/env bash
# Baut installierbare ZIPs nach dist/: hundegesundheit-<version>.zip (Theme) und
# hundegesundheit-praxis-<version>.zip (Plugin). Die Version stammt aus dem Kopf von style.css bzw. der
# Plugin-Hauptdatei; weichen Konstante (HGT_VERSION/HGP_VERSION) oder „Stable tag“ davon ab, bricht das Skript ab.
# Ausgeschlossen wird, was in .distignore steht.
set -euo pipefail
REPO="$(cd "$(dirname "$0")/.." && pwd)"
DIST="$REPO/dist"
ARBEIT="$(mktemp -d)"
trap 'rm -rf "$ARBEIT"' EXIT
mkdir -p "$DIST"

# version <datei> – Wert der Kopfzeile „Version:“.
version() {
	sed -n 's/^[ *]*Version:[[:space:]]*\([0-9][0-9.]*\)[[:space:]]*$/\1/p' "$1" | head -n 1
}

# pruefen <name> <version> <datei> <muster> – die Version muss in <datei> in der Form <muster> vorkommen.
pruefen() {
	if ! grep -qF "$4" "$3"; then
		echo "Versionen passen nicht zusammen ($1 $2): in $3 fehlt „$4“." >&2
		exit 1
	fi
}

paket() {
	local quelle="$1" name="$2" ver="$3"
	rsync -a --exclude-from="$REPO/.distignore" "$REPO/$quelle/" "$ARBEIT/$name/"
	rm -f "$DIST/$name.zip" "$DIST/$name"-[0-9]*.zip
	(cd "$ARBEIT" && zip -qr "$DIST/$name-$ver.zip" "$name")
	echo "$DIST/$name-$ver.zip ($(du -h "$DIST/$name-$ver.zip" | cut -f1))"
}

THEME="$REPO/theme/hundegesundheit"
PLUGIN="$REPO/plugin/hundegesundheit-praxis"
THEME_VERSION="$(version "$THEME/style.css")"
PLUGIN_VERSION="$(version "$PLUGIN/hundegesundheit-praxis.php")"
[ -n "$THEME_VERSION" ] && [ -n "$PLUGIN_VERSION" ] || { echo "Version nicht gefunden." >&2; exit 1; }

pruefen Theme "$THEME_VERSION" "$THEME/functions.php" "define( 'HGT_VERSION', '$THEME_VERSION' );"
pruefen Theme "$THEME_VERSION" "$THEME/readme.txt" "Stable tag: $THEME_VERSION"
pruefen Plugin "$PLUGIN_VERSION" "$PLUGIN/hundegesundheit-praxis.php" "define( 'HGP_VERSION', '$PLUGIN_VERSION' );"
pruefen Plugin "$PLUGIN_VERSION" "$PLUGIN/readme.txt" "Stable tag: $PLUGIN_VERSION"

paket theme/hundegesundheit hundegesundheit "$THEME_VERSION"
paket plugin/hundegesundheit-praxis hundegesundheit-praxis "$PLUGIN_VERSION"
