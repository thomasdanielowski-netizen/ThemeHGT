#!/usr/bin/env bash
# Lokale Entwicklungsumgebung (Cloud-Container): MariaDB + WordPress 7.1.5 und 6.8.13.
#
#   tools/dev-umgebung.sh einrichten   – einmalig: Pakete, Datenbanken, WordPress, Verlinkung, Demoimport
#   tools/dev-umgebung.sh starten      – Datenbank und PHP-Server (Port 8071 / 8068) starten
#   tools/dev-umgebung.sh stoppen      – PHP-Server beenden
#
# Zugang lokal: admin / admin (nur Entwicklung).
set -euo pipefail

REPO="$(cd "$(dirname "$0")/.." && pwd)"
BASIS="${HGT_DEV_BASIS:-/home/user/wp-dev}"
WP="$BASIS/bin/wp --allow-root"
declare -A VERSIONEN=( [wp71]=7.1.5 [wp68]=6.8.13 )
declare -A PORTS=( [wp71]=8071 [wp68]=8068 )

datenbank_starten() {
	if ! command -v mariadb >/dev/null; then
		apt-get update -q && DEBIAN_FRONTEND=noninteractive apt-get install -y -q mariadb-server
	fi
	service mariadb start >/dev/null 2>&1 || true
	for db in wp71 wp68 wptests; do
		mariadb -e "CREATE DATABASE IF NOT EXISTS $db CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"
	done
	mariadb -e "CREATE USER IF NOT EXISTS 'wp'@'localhost' IDENTIFIED BY 'wp'; GRANT ALL ON *.* TO 'wp'@'localhost'; FLUSH PRIVILEGES;"
}

einrichten() {
	datenbank_starten
	mkdir -p "$BASIS/bin"
	if [ ! -x "$BASIS/bin/wp" ]; then
		curl -sSL -o "$BASIS/bin/wp" https://raw.githubusercontent.com/wp-cli/builds/gh-pages/phar/wp-cli.phar
		chmod +x "$BASIS/bin/wp"
	fi
	for ziel in wp71 wp68; do
		pfad="$BASIS/$ziel"
		if [ ! -f "$pfad/wp-load.php" ]; then
			$WP core download --path="$pfad" --version="${VERSIONEN[$ziel]}" --locale=de_DE
		fi
		if [ ! -f "$pfad/wp-config.php" ]; then
			$WP config create --path="$pfad" --dbname="$ziel" --dbuser=wp --dbpass=wp --dbhost=localhost --locale=de_DE \
				--extra-php <<'PHP'
define( 'WP_DEBUG', true );
define( 'WP_DEBUG_LOG', true );
define( 'WP_DEBUG_DISPLAY', false );
define( 'SCRIPT_DEBUG', false );
define( 'WP_ENVIRONMENT_TYPE', 'local' );
define( 'WP_DEVELOPMENT_MODE', 'all' );
// Keine automatischen Updates: die Testmatrix braucht genau diese WordPress-Version.
define( 'AUTOMATIC_UPDATER_DISABLED', true );
define( 'WP_AUTO_UPDATE_CORE', false );
PHP
		fi
		if ! $WP core is-installed --path="$pfad" 2>/dev/null; then
			$WP core install --path="$pfad" --url="http://localhost:${PORTS[$ziel]}" --title="Hundegesundheit" \
				--admin_user=admin --admin_password=admin --admin_email=admin@example.org --skip-email
		fi
		ln -sfn "$REPO/theme/hundegesundheit" "$pfad/wp-content/themes/hundegesundheit"
		ln -sfn "$REPO/plugin/hundegesundheit-praxis" "$pfad/wp-content/plugins/hundegesundheit-praxis"
		mkdir -p "$pfad/wp-content/mu-plugins"
		ln -sfn "$REPO/tools/mu-plugins/hgt-mailprotokoll.php" "$pfad/wp-content/mu-plugins/hgt-mailprotokoll.php"
		$WP --path="$pfad" rewrite structure '/%postname%/' >/dev/null
		$WP --path="$pfad" theme activate hundegesundheit
		$WP --path="$pfad" plugin activate hundegesundheit-praxis
		$WP --path="$pfad" plugin deactivate akismet hello >/dev/null 2>&1 || true
	done
	echo "Eingerichtet. Beispielinhalte: $WP --path=$BASIS/wp71 hgp demo importieren --startseite-setzen"
}

starten() {
	datenbank_starten
	for ziel in wp71 wp68; do
		port="${PORTS[$ziel]}"
		if ! (exec 3<>"/dev/tcp/127.0.0.1/$port") 2>/dev/null; then
			nohup php -d memory_limit=512M -S "0.0.0.0:$port" -t "$BASIS/$ziel" "$REPO/tools/router.php" >"$BASIS/server-$ziel.log" 2>&1 &
		fi
	done
	sleep 1
	echo "WordPress 7.1.5: http://localhost:8071  ·  WordPress 6.8.13: http://localhost:8068"
}

stoppen() {
	pkill -f -- "-S 0.0.0.0:80" || true
}

case "${1:-}" in
	einrichten) einrichten ;;
	starten) starten ;;
	stoppen) stoppen ;;
	*) echo "Aufruf: $0 einrichten|starten|stoppen" >&2; exit 1 ;;
esac
