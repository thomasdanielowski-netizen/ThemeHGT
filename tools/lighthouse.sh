#!/usr/bin/env bash
# Lighthouse (mobil) je Design für Start-, Angebots- und Galerieseite.
#   bash tools/lighthouse.sh [basis-url]   → artefakte/lighthouse/<design>-<seite>.json + Übersicht
# Setzt das Design über die Theme-Schnittstelle und am Ende wieder auf Klar.
set -euo pipefail
REPO="$(cd "$(dirname "$0")/.." && pwd)"
BASIS="${1:-http://localhost:8071}"
WP_PFAD="${HGT_WP_PFAD:-/home/user/wp-dev/wp71}"
WP="${HGT_WP_CLI:-/home/user/wp-dev/bin/wp} --allow-root --path=$WP_PFAD"
ZIEL="$REPO/artefakte/lighthouse"
export CHROME_PATH="${CHROME_PATH:-/opt/pw-browsers/chromium-1243/chrome-linux64/chrome}"
mkdir -p "$ZIEL"

design() {
	$WP eval "\$r = apply_filters( 'hgt_design_anwenden', null, '$1', \\Hundegesundheit\\Theme\\Globale_Stile::kennung() ); echo is_wp_error( \$r ) ? \$r->get_error_message() : 'ok';" >/dev/null
}

for d in klar klar-panorama klar-schlicht hell warm; do
	design "$d"
	for seite in /:start /angebote/gesundheitstraining/:angebot /galerie/:galerie; do
		pfad="${seite%%:*}"; name="${seite##*:}"
		npx --yes lighthouse@13.7.0 "$BASIS$pfad" --quiet --output=json --output-path="$ZIEL/$d-$name.json" \
			--only-categories=performance,accessibility,best-practices,seo \
			--chrome-flags="--headless=new --no-sandbox" >/dev/null 2>&1 || echo "Fehler: $d $name"
	done
done
design klar

node -e '
const fs = require( "fs" ), dir = process.argv[1];
console.log( "Design         Seite     Perf  A11y  BP   SEO   LCP     CLS    TBT" );
for ( const f of fs.readdirSync( dir ).filter( ( f ) => f.endsWith( ".json" ) ).sort() ) {
	const r = JSON.parse( fs.readFileSync( dir + "/" + f ) );
	const c = r.categories, a = r.audits, p = ( k ) => String( Math.round( c[ k ].score * 100 ) ).padStart( 4 );
	const name = f.replace( ".json", "" ), i = name.lastIndexOf( "-" ), d = name.slice( 0, i ), s = name.slice( i + 1 );
	console.log( d.padEnd( 14 ), s.padEnd( 8 ), p( "performance" ), p( "accessibility" ), p( "best-practices" ), p( "seo" ),
		a[ "largest-contentful-paint" ].displayValue.padStart( 7 ), a[ "cumulative-layout-shift" ].displayValue.padStart( 6 ), a[ "total-blocking-time" ].displayValue.padStart( 7 ) );
}' "$ZIEL"
