#!/usr/bin/env bash
# Frische WordPress-Installation mit Theme und Plugin aus den ZIPs (dist/) – für den Abnahmetest.
#
#   bash tools/frische-installation.sh 7.1.5 8171
#   bash tools/frische-installation.sh 6.8.13 8168
#   HGT_BASIS=http://localhost:8171 npx playwright test -c tests/frisch --trace off
#
# Legt jeweils eine neue Datenbank und ein neues Verzeichnis unter /home/user/wp-dev/frisch-<version> an
# (vorhandene werden ersetzt). Kein Demoimport, keine Entwicklungs-Erweiterungen.
set -euo pipefail
VERSION="${1:?WordPress-Version angeben}"
PORT="${2:?Port angeben}"
REPO="$(cd "$(dirname "$0")/.." && pwd)"
BASIS="${HGT_DEV_BASIS:-/home/user/wp-dev}"
WP="$BASIS/bin/wp --allow-root"
NAME="frisch_${VERSION//./_}"
PFAD="$BASIS/frisch-$VERSION"

bash "$REPO/tools/zip-bauen.sh" > /dev/null
THEME_ZIP="$(ls -t "$REPO"/dist/hundegesundheit-[0-9]*.zip | head -n 1)"
PLUGIN_ZIP="$(ls -t "$REPO"/dist/hundegesundheit-praxis-[0-9]*.zip | head -n 1)"
pkill -f -- "-S 0.0.0.0:$PORT" 2>/dev/null || true
rm -rf "$PFAD"
mariadb -e "DROP DATABASE IF EXISTS $NAME; CREATE DATABASE $NAME CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"

$WP core download --path="$PFAD" --version="$VERSION" --locale=de_DE --quiet
$WP config create --path="$PFAD" --dbname="$NAME" --dbuser=wp --dbpass=wp --dbhost=localhost --locale=de_DE --quiet \
	--extra-php <<'PHP'
define( 'WP_DEBUG', true );
define( 'WP_DEBUG_LOG', true );
define( 'WP_DEBUG_DISPLAY', false );
// Keine automatischen Updates: die Testmatrix braucht genau diese WordPress-Version.
define( 'AUTOMATIC_UPDATER_DISABLED', true );
define( 'WP_AUTO_UPDATE_CORE', false );
PHP
$WP core install --path="$PFAD" --url="http://localhost:$PORT" --title="Meine Website" \
	--admin_user=admin --admin_password=admin --admin_email=admin@example.org --skip-email --quiet
$WP --path="$PFAD" rewrite structure '/%postname%/' --quiet
$WP --path="$PFAD" plugin delete akismet hello --quiet || true
$WP --path="$PFAD" theme install "$THEME_ZIP" --activate --quiet
$WP --path="$PFAD" plugin install "$PLUGIN_ZIP" --activate --quiet

# Ausgehende Mails nicht versenden, aber zählen (nur für den Abnahmetest).
mkdir -p "$PFAD/wp-content/mu-plugins"
cat > "$PFAD/wp-content/mu-plugins/abnahme-mails.php" <<'PHP'
<?php
// Abnahmetest: Mails werden nicht versendet, sondern in wp-content/abnahme-mails.log gezählt.
add_filter( 'pre_wp_mail', static function ( $ergebnis, $mail ) {
	file_put_contents( WP_CONTENT_DIR . '/abnahme-mails.log', wp_json_encode( array( 'an' => $mail['to'], 'betreff' => $mail['subject'] ) ) . "\n", FILE_APPEND );
	return true;
}, 10, 2 );
PHP

nohup php -d memory_limit=512M -S "0.0.0.0:$PORT" -t "$PFAD" >"$BASIS/server-frisch-$VERSION.log" 2>&1 &
sleep 1
echo "WordPress $VERSION (frisch): http://localhost:$PORT  ·  Pfad: $PFAD"
