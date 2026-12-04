# Projektanweisungen: Hundegesundheit (Theme + Plugin)

Wiederverwendbares WordPress-System für Anbieter im Bereich Hundegesundheit.
Erster Einsatz: „Eefje – Hundegesundheit“. Anbieterdaten stehen **nie** im Code.

## Aufbau
- `theme/hundegesundheit/` – Block-Theme. Verantwortet nur Gestaltung und Darstellung.
- `plugin/hundegesundheit-praxis/` – Zusatzplugin. Verwaltet Angebote, Kurse, Galerien, Anfragen und Einstellungen.
- `docs/` – Anleitung, Architektur, Prüfprotokoll, Bildnachweis.
- `tools/` – Entwicklungsumgebung, Screenshots, ZIP-Bau, Farbprüfung.
- `tests/` – PHPUnit (`tests/phpunit`) und Playwright (`tests/e2e`).

## Verbindliche Regeln
- **Sprache:** Alle sichtbaren Texte und Admin-Beschriftungen sind deutsch, Code-Bezeichner ebenfalls deutsch (ohne Umlaute).
- **Präfixe:** Theme `hgt_` / `Hundegesundheit\Theme`; Plugin `hgp_` / `Hundegesundheit\Praxis`; Blöcke `hgp/…`.
- **Farben:** Feste Farbwerte (Hex, `rgb()`, `hsl()`) gibt es nur in `theme.json` und `styles/*.json`. CSS nutzt
  ausschließlich `var(--wp--preset--color--…)` bzw. `var(--wp--custom--…)`. Prüfung: `npm run farben`.
- **Designs:** Unterschiede zwischen Hell, Klar und Warm entstehen nur über Tokens der Stilvariationen
  (`settings.custom.layout.*`). Keine designabhängigen Body-Klassen für Kernlayouts.
- **Reihenfolge:** Die DOM-Reihenfolge entspricht der Lese- und Tab-Reihenfolge. Layout-Tokens dürfen
  interaktive Elemente nicht optisch vor vorhergehende verschieben. Überlappende Elemente dürfen keinen Fokus verdecken.
- **Theme ohne Plugin:** Abschnitte mit Plugin-Daten tragen die Klasse `hgt-braucht-praxis`. Gebundene Blöcke
  (`metadata.bindings` mit Quelle `hgp/*`) haben leere Ersatzinhalte. Der Render-Schutz entfernt sie, wenn die
  Datenquelle fehlt.
- **Keine erfundenen Angaben:** keine Qualifikationen, Bewertungen, Heilversprechen oder Arbeitsorte in Demoinhalten.
- **Bilder:** nur mit nachweisbarer Lizenz (CC0/Public Domain), Nachweis in `docs/BILDNACHWEIS.md` und
  `plugin/hundegesundheit-praxis/demo/bilder/nachweis.json`.
- **Skripte:** Frontend-JS wird nur über Blöcke geladen (`viewScriptModule`), kein jQuery im Frontend.
- **Git:** Arbeit auf Branch `entwicklung`. Zusammenführung nach `main` nur auf ausdrücklichen Wunsch.
- **Version:** Semantische Versionierung (Korrektur 1.0.1, neue Funktion 1.1.0). Bei jeder Auslieferung erhöhen, und
  zwar überall: Theme `style.css`, `HGT_VERSION` (functions.php), `readme.txt` (Stable tag + Changelog); Plugin-Kopf,
  `HGP_VERSION`, `readme.txt`. Der Test `version-test.php` und `npm run zip` prüfen die Übereinstimmung.

## Entwicklungsumgebung (Cloud-Container)
- `tools/dev-umgebung.sh einrichten` – MariaDB starten, WordPress 7.1.5 (Port 8071) und 6.8.13 (Port 8068) unter
  `/home/user/wp-dev` installieren, Theme und Plugin verlinken.
- `tools/dev-umgebung.sh starten` – Datenbank und PHP-Server starten.
- WP-CLI: `/home/user/wp-dev/bin/wp --allow-root --path=/home/user/wp-dev/wp71 …`
- Zugang lokal: `admin` / `admin` (nur Entwicklung).

## Prüfbefehle
- `composer lint` – PHPCS (WordPress Coding Standards)
- `composer test` – PHPUnit (Datenbank `wptests`)
- `npm run farben` – Prüfung auf feste Farbwerte
- `npm run kontraste` – Kontrastprüfung aller Paletten (AA)
- `npm run css` – minifizierte CSS-Dateien erzeugen (nach jeder Änderung an `komponenten.css` / `bloecke.css`;
  ausgeliefert wird `*.min.css`, mit `SCRIPT_DEBUG` die Quelle)
- `npm run lighthouse` – Lighthouse mobil je Design nach `artefakte/lighthouse/`
- `npm run screenshots` – Screenshots Desktop/Mobil/Editor nach `artefakte/`
- `npm run zip` – installierbare ZIPs nach `dist/` (`hundegesundheit-<version>.zip`, `hundegesundheit-praxis-<version>.zip`;
  bricht ab, wenn die Versionsangaben nicht übereinstimmen)
