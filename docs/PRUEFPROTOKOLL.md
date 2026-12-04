# Prüfprotokoll

Stand: 4. Dezember 2026, Version 1.0.0 (Theme und Plugin), Branch `entwicklung`.

Geprüft wurde in einem Cloud-Container: PHP 8.3.6, MariaDB, Node 22, Chromium (Playwright), WP-CLI 3.0.1.
Zusätzlich läuft eine GitHub-Actions-Matrix mit PHP 8.1 und 8.3 × WordPress 6.8.13 und 7.1.5.
**Bildschirmleser und echte Mobilgeräte standen nicht zur Verfügung.** Dazu siehe „Grenzen“ am Ende.

## 1. Automatisierte Prüfungen

| Prüfung | Befehl | Ergebnis |
|---|---|---|
| Codestil (WordPress Coding Standards) | `composer lint` | ohne Befund |
| PHPUnit (108 Tests) | `composer test` | bestanden auf WP 7.1.5 und 6.8.13; CI: PHP 8.1 und 8.3 × WP 6.8.13 und 7.1.5 bestanden |
| Feste Farbwerte außerhalb der Designdateien | `npm run farben` | keine |
| Kontraste aller Paletten (AA) | `npm run kontraste` | Klar, Klar Panorama, Klar Schlicht, Hell, Warm: alle Paare in Ordnung |
| End-to-End (Playwright, axe; 108 Tests) | `npm run test:e2e` | bestanden auf WP 7.1.5 und 6.8.13 |
| Abnahme in frischer Installation aus den ZIPs (`hundegesundheit-1.0.0.zip`, `hundegesundheit-praxis-1.0.0.zip`) | `tools/frische-installation.sh` + `npx playwright test -c tests/frisch` | WP 7.1.5: 5/5, WP 6.8.13: 5/5 bestanden |
| Plugin Check | `wp plugin check hundegesundheit-praxis` | keine Fehler im Code (siehe 4) |
| Theme Check | Theme-Check-Plugin | keine Fehler oder Warnungen |

**Korrektur zur Testumgebung (4. Dezember 2026):** Die lokale Entwicklungsinstallation „WordPress 6.8.13“ wurde
am 3. Dezember 2026 um 15:29 Uhr durch die automatische Hintergrund-Aktualisierung von WordPress auf 7.1.5
gehoben. Lokale End-to-End-Läufe „auf 6.8.13“ zwischen diesem Zeitpunkt und dem 4. Dezember liefen daher
tatsächlich gegen 7.1.5. In dieser Zeit lief echtes 6.8.13 nur in der CI (PHPUnit) und in der Abnahme aus den
ZIPs. Aufgefallen ist das an einem CI-Fehler (Untermenü-Einstellung `submenuVisibility` gibt es erst ab 6.9;
behoben). Die Installation wurde auf 6.8.13 zurückgesetzt, automatische Updates sind in allen Test-
installationen abgeschaltet, und alle 107 End-to-End-Tests wurden auf echtem 6.8.13 wiederholt und bestanden.

### Was die End-to-End-Tests abdecken
- **Barrierefreiheit:** axe (WCAG 2.0 A/AA, 2.1 AA, 2.2 AA) auf allen Seitentypen, je Design, Desktop und Mobil,
  sowie auf den Verwaltungsseiten des Assistenten, der Beispielinhalte, von „Design & Farben“, „Menü“ und „Startseite“.
- **Menü und Startseite:** Einträge und Abschnitte ein-/ausblenden, ordnen (Tastatur und ohne JavaScript),
  Untermenüs bilden; Untermenü öffnet per Klick, auf dem Handy im aufgeklappten Menü; Konfliktschutz;
  ausgeblendete Abschnitte fehlen auf der Website und laden im Editor als gültiges Blockmarkup.
- **Bilder auf den Angebotskacheln:** in allen fünf Designs gleich (Voreinstellung mit Bild), überall mit
  Abstand zum Kartenrand und runden Ecken; „Bilder ausblenden“
  über die Werkzeugleiste im gesperrten Startseiten-Abschnitt wirkt in jedem Design; ein Klick auf eine Karte im
  Editor wählt den Block aus, ohne Fehler.
- **Tastatur:** Tab-Reihenfolge im Einstieg je Design und Viewport gleich der DOM-Reihenfolge; Fokus sichtbar und
  nie verdeckt; mobiles Menü (Öffnen, Fokusführung, Esc, Fokusrückgabe); große Bildansicht (Esc, Pfeiltasten,
  Pos1/Ende, Fokusrückgabe); Aktiv-Schalter und Reihenfolge der Angebote ohne JavaScript bedienbar.
- **Formular:** ohne JavaScript; aus veraltetem Seiten-Cache; Doppelklick und parallele Absendungen → eine Anfrage
  und eine Mail; Honigtopf; Ratenbegrenzung; Spamverdacht; Mailfehler mit „Erneut senden“; schnelles Ausfüllen
  wird angenommen; Testmodus-Texte für Besucher.
- **Designs:** Editor = Frontend (berechnete Stile) je Design; Wechsel und Farbgedächtnis über „Design & Farben“
  und per REST wie im Website-Editor; Konfliktschutz.
- **Ohne Plugin:** gespeicherte Seiten, Vorlagen und Teile; keine leeren Links, keine Plugin-Abschnitte.
- **Robustheit je Design:** 320 px Breite (entspricht 400 % Zoom bei 1280 px) ohne waagerechtes Scrollen auf allen
  Seitentypen, sehr langer Angebotstitel ohne Überlauf, Angebot ohne Bild ohne leere Bildelemente.
- **Ladeverhalten:** Seiten ohne Galerie und Formular laden nur die Module der Kern-Navigation, kein jQuery;
  eigenes CSS ≤ 60 KB; Galerie ohne Layoutverschiebung.

## 2. Lighthouse (mobil)

`npm run lighthouse`. Gemessen gegen den PHP-Entwicklungsserver, also ohne Komprimierung und ohne Browser-Cache.
Auf einem üblichen Webserver mit gzip/Brotli sind die Ladezeiten kürzer.

| Design | Seite | Performance | Barrierefreiheit | Best Practices | SEO | LCP | CLS | TBT |
|---|---|---|---|---|---|---|---|---|
| Klar | Start | 93 | 100 | 100 | 92 | 2,9 s | 0 | 20 ms |
| Klar | Angebot | 96 | 100 | 100 | 92 | 2,6 s | 0 | 0 ms |
| Klar | Galerie | 97 | 100 | 100 | 92 | 2,6 s | 0 | 0 ms |
| Klar Panorama | Start | 92 | 100 | 100 | 92 | 3,1 s | 0 | 0 ms |
| Klar Panorama | Angebot | 96 | 100 | 100 | 92 | 2,6 s | 0 | 0 ms |
| Klar Panorama | Galerie | 97 | 100 | 100 | 92 | 2,6 s | 0 | 0 ms |
| Klar Schlicht | Start | 98 | 100 | 100 | 92 | 2,0 s | 0 | 0 ms |
| Klar Schlicht | Angebot | 96 | 100 | 100 | 92 | 2,6 s | 0 | 0 ms |
| Klar Schlicht | Galerie | 97 | 100 | 100 | 92 | 2,6 s | 0 | 0 ms |
| Hell | Start | 93 | 100 | 100 | 92 | 3,1 s | 0 | 0 ms |
| Hell | Angebot | 100 | 100 | 100 | 92 | 1,5 s | 0 | 0 ms |
| Hell | Galerie | 96 | 100 | 100 | 92 | 2,8 s | 0 | 0 ms |
| Warm | Start | 93 | 100 | 100 | 92 | 2,9 s | 0 | 0 ms |
| Warm | Angebot | 97 | 100 | 100 | 92 | 2,6 s | 0 | 0 ms |
| Warm | Galerie | 97 | 100 | 100 | 92 | 2,6 s | 0 | 0 ms |

Ziele erreicht: Performance ≥ 90 und Barrierefreiheit ≥ 95 auf allen gemessenen Seiten.
SEO 92: Es fehlt eine Meta-Beschreibung. Das ist bewusst Aufgabe eines SEO-Plugins und nicht des Themes.

**CSS:** eigenes CSS minifiziert 41 KB (Theme) + 7 KB (Plugin) = 48 KB (mit gzip etwa 8 KB). Dazu kommen die
Stile von WordPress selbst (globale Stile und Blockstile), die je nach Seite inline ausgegeben werden.

## 3. Manuelle und halbautomatische Prüfungen

| Prüfpunkt | Vorgehen | Ergebnis |
|---|---|---|
| Screenshot-Matrix | 3 Designs × Desktop (1440), Tablet (820), Mobil (390) × 10 Seitentypen + Editor (`npm run screenshots`) | gesichtet; Kopfbereich auf Tablet-Breite einzeilig gemacht |
| Zoom 200 % / 400 % | als Viewport 640 px bzw. 320 px emuliert (E2E „Robustheit“) | kein waagerechtes Scrollen, Inhalte vollständig |
| Lange Texte | Angebotstitel mit sehr langen Wörtern (E2E) | kein Überlauf der Überschriften |
| Fehlende Bilder | Angebot ohne Beitragsbild (E2E) | Karte und Detailseite ohne leeres Bildelement |
| Leere Bereiche | Arbeitsweise „noch offen“, leere Kontaktdaten, keine Kurse, keine Artikel | Abschnitte und Links werden entfernt (E2E) |
| Frische Installation | ZIPs installiert, Angebot der Beispielinhalte nach der Aktivierung angenommen, Assistent durchlaufen, Testmodus vorausgewählt, Formular im Testbetrieb, Plugin deaktiviert, Plugin ohne Zustimmung gelöscht | bestanden auf WP 6.8.13 und 7.1.5 |
| PHP-Meldungen | `debug.log` nach allen Abnahmeschritten | keine Meldungen aus Theme oder Plugin |
| SMTP-Stichprobe | – | **nicht geprüft** (kein Mailserver im Container); Versand über `wp_mail()` ist mit Mailprotokoll und simulierten Fehlern getestet |

## 4. Bewusste Abweichungen von Prüfwerkzeugen

- **Plugin Check – Präfixe:** Es meldet Warnungen zu Präfixen, weil es Präfixe aus dem Plugin-Namen ableitet.
  Das Projekt verwendet verbindlich die kurzen Präfixe `hgp_` (Plugin) und `hgt_` (Theme). Die gemeinsame
  Schnittstelle zwischen Theme und Plugin läuft über `hgt_*`-Filter.
- **Plugin Check – Readme auf Deutsch:** Für das Plugin-Verzeichnis auf WordPress.org wäre eine englische Readme
  Pflicht. Das Plugin ist nicht für WordPress.org vorgesehen; alle Texte sind deutsch.
- **`load_plugin_textdomain()`:** bleibt erhalten, damit mitgelieferte Übersetzungen auch außerhalb von WordPress.org geladen werden.
- **WordPress selbst** meldet unter PHP 8.3 „Deprecated“-Hinweise im Dashboard-Newsfeed, wenn kein Netzwerkzugang
  besteht (`wp-includes/widgets.php`). Diese stammen nicht aus Theme oder Plugin.

## 5. Behobene Befunde dieser Prüfrunde

- Ein Klick auf eine Angebotskarte im Editor öffnete in WordPress 7.1.5 die Angebotsseite im Editorrahmen; der Editor
  meldete daraufhin „Im Editor ist ein unerwarteter Fehler aufgetreten“. Die Vorschau des Blocks „Angebote“ ist im
  Editor jetzt wie bei den übrigen Plugin-Blöcken nicht bedienbar; ein Klick wählt den Block aus. Mit Test abgedeckt.

- Die Erkennung „frische Installation“ hat die deutsche Beispielseite (`beispielseite`) und vorhandene Anfragen mit
  internen Status nicht berücksichtigt. Dadurch war der Testmodus auf frischen Installationen nicht vorausgewählt,
  und auf Websites mit vorhandenen Anfragen hätte er vorausgewählt sein können. Jetzt korrigiert und mit Tests abgedeckt.
- Layoutverschiebung beim Einblenden des Galerie-Filters (CLS bis 0,078) → Platz wird freigehalten, CLS 0.
- Emoji-Skript von WordPress auf jeder Seite → im Theme abgeschaltet (per Filter `hgt_emoji_skript` wieder aktivierbar).
- Kopfbereich brach auf Tablet-Breite (600–780 px) in Klar und Warm zweizeilig um → einzeilig.

## 6. Code-Review (Pull Request „Phasen 1–9“)

Ein Review der Bereiche mit dem höchsten Risiko ergab zehn Befunde. Alle sind behoben und durch Tests abgedeckt
(`tests/phpunit/korrekturen-test.php`, `tests/e2e/korrekturen.spec.js`):

1. Beim Entfernen der Beispielinhalte wurden in der Seitenleiste bearbeitete Elemente (Galeriebilder, Preise,
   Termine) als unverändert behandelt; Galerien wurden endgültig gelöscht. Jetzt zählen auch diese Felder,
   Galerien kommen in den Papierkorb, ältere Importe gelten vorsichtshalber als bearbeitet.
2. Beispielbilder wurden gelöscht, obwohl sie in eigenen Galerien, als Logo oder Website-Icon verwendet wurden.
3. Stand das Formular in einem synchronisierten Muster oder einer Vorlage, wurde die Anfrage nicht gespeichert.
4. Ein Designwechsel über „Design & Farben“ oder den Assistenten verwarf „Zusätzliches CSS“ aus dem Website-Editor.
5. Nachrichten mit vielen Absätzen wurden wegen CRLF-Zeilenumbrüchen fälschlich als zu lang abgelehnt.
6. Ein inzwischen vergangener Kurstermin (Formular aus einer gecachten Seite) wurde still zur „Allgemeinen Frage“;
   jetzt bleibt der Kurs mit dem Hinweis „gewählter Termin nicht mehr verfügbar“ erkennbar.
7. Sammelaktionen änderten Test- und Spamverdacht-Anfragen (falsche Löschfristen, nie gemailte „offene“ Anfragen).
8. Mehrzeilige Adressen verloren ihre Zeilenumbrüche.
9. Der Aktiv-Schalter veröffentlichte private oder zur Prüfung eingereichte Angebote.
10. Eine Sammelaktion ohne Auswahl führte auf eine Fehlerseite.

## 7. Grenzen

- **WCAG 2.2 AA ist Entwicklungsziel; eine Konformität wird nicht behauptet.** Automatische Prüfungen (axe,
  Lighthouse) finden nur einen Teil möglicher Probleme. Ein Test mit Bildschirmlesern (NVDA, VoiceOver, TalkBack)
  und auf echten Mobilgeräten steht aus und wird vor dem Live-Betrieb empfohlen.
- Rechtstexte sind Platzhalter und ersetzen keine Rechtsberatung.
- Der Spamschutz kommt ohne Fremddienst aus und hält einfache Bots ab. Verdachtsfälle werden zurückgehalten, nicht verworfen.
- Der Website-Editor hat keinen eigenen Konfliktschutz für globale Stile (siehe ARCHITEKTUR.md).
