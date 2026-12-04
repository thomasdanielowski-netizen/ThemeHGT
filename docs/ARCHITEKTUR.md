# Architektur (Auszug, wird fortgeschrieben)

## Gestaltungsdaten: eine Datenbasis

Alle Gestaltungsdaten liegen ausschließlich im Global-Styles-Eintrag (`wp_global_styles`) – derselbe Eintrag,
den der Website-Editor bearbeitet. Außerhalb des Website-Editors schreibt nur der Farbdienst
`Hundegesundheit\Theme\Globale_Stile` (`theme/hundegesundheit/inc/class-globale-stile.php`).

- **Konfliktschutz:** Formulare übergeben die Kennung des Eintrags beim Laden (Änderungszeit + Inhalt).
  Weicht sie beim Speichern ab, wird nicht gespeichert; „Design & Farben“ stellt Eingabe und aktuellen Stand gegenüber.
- **Revisionen:** Gespeichert wird mit `wp_update_post`, damit die Revisionen des Website-Editors greifen.
- **Paletten:** Eine Benutzerpalette ersetzt die Theme-Palette vollständig. Der Farbdienst übernimmt deshalb
  beim Ändern einer Farbe immer die ganze wirksame Palette.

## Designs (Stilvariationen)

Die Designs sind theme.json-Stilvariationen in `theme/hundegesundheit/styles/`. Jede setzt
`settings.custom.design` (`klar`, `klar-panorama`, `klar-schlicht`, `hell`, `warm`); Klar ist zugleich das Grunddesign aus `theme.json`.

| Design | Schriften | Einstieg (Desktop) | Formen |
|---|---|---|---|
| Klar | Inter | Foto rechts bis zum Fensterrand, weiße Textkarte überlappt auf Salbeifläche | runde Schaltflächen, mittlere Radien |
| Klar Panorama | Inter | Foto über die volle Breite (12 : 5), weiße Textkarte überlappt den unteren Fotorand | wie Klar |
| Klar Schlicht | Inter | kein Foto: weiße Karte links (51,5 % der Inhaltsbreite) auf Salbeiverlauf mit Kreisen | wie Klar; Kopf ohne Schaltfläche, breiterer Seitenrand, Überschrift „riesig“ höchstens 3,125 rem |
| Hell | Fraunces (Überschriften), Source Sans 3 | Foto über die volle Breite (21 : 8), Text darunter ohne Karte | kleine Radien, eckige Schaltflächen |
| Warm | Nunito (Überschriften), Nunito Sans | geteilt 1 : 1, Text links, Foto rechts mit organischer Form | große Radien, Kartenschatten |

- Unterschiede entstehen nur über Paletten, Schriften, `settings.custom.radius`, `settings.custom.schrift` und
  Layout-Tokens unter `settings.custom.layout.*`. `komponenten.css` liest ausschließlich diese Tokens; deshalb
  sehen Editor und Frontend je Design gleich aus (E2E-Test `designs.spec.js` vergleicht berechnete Stile).
- Fußbereich: Tokens `fuss.*` schalten zwischen Spalten (Standard) und einzeiliger Fassung (Klar Schlicht) um;
  beide Fassungen stehen im Muster, ausgeblendet wird per `display`.
- Sichtbarkeit per Token: `hero.bild-anzeige` und `kopf.aktion-anzeige` (`none` blendet Einstiegsfoto bzw. die
  Schaltfläche im Kopf aus; das Markup bleibt gleich).
- Kartenbilder sitzen in allen Designs mit Abstand zum Kartenrand in der Karte (`karte.bild-abstand`; Rundung
  `karte.bild-radius` passend zur Kartenecke). Ob sie erscheinen, hängt bewusst nicht vom Design ab, nur vom Attribut `bilder` des Blocks `hgp/angebote`
  (`anzeigen` | `ausblenden`, Rolle `content`, damit der Block in `contentOnly`-Abschnitten auswählbar bleibt).
  `ausblenden` gibt kein Bild aus. Die Wahl liegt in der Werkzeugleiste (`BlockControls` Gruppe `other`, in
  gesperrten Abschnitten sichtbar) und in der Seitenleiste. Das ältere Attribut `bilderZeigen = false` gilt weiter
  als `ausblenden`.
- Alle Paletten haben dieselben Slugs. `npm run kontraste` prüft jede Palette gegen die verwendeten
  Farbpaare (AA: 4,5 : 1 für Text, 3 : 1 für Linien und Fokusrahmen).
- Ein Wechsel ändert nur den Global-Styles-Eintrag. Kein Beitrag, keine Seite, kein Bild wird verändert
  (PHPUnit-Test: Inhalts-Hash nach Klar → Hell → Warm → Klar unverändert).
- Die DOM-Reihenfolge ist in allen Designs gleich (Bild, dann Text); Tokens ordnen nur so um, dass die
  Tab-Reihenfolge der optischen Reihenfolge nicht widerspricht.

### Farbgedächtnis

`inc/class-farbgedaechtnis.php` speichert beim Verlassen eines Designs dessen angepasste Farben
(Abweichungen von den Vorlagenfarben) als Schnappschuss in der Option `hgt_farbgedaechtnis`. Der Schnappschuss
entsteht im Hook `post_updated` des Global-Styles-Eintrags und damit bei **jedem** Wechsel – über „Design &
Farben“, den Assistenten oder den Website-Editor.

- Schnappschüsse sind nie aktive Werte. Übernommen werden sie nur auf Wunsch: Checkbox „Meine gespeicherten
  Farben für dieses Design verwenden“ beim Wechsel oder „Gespeicherte Farben wiederherstellen“ auf der Seite
  „Design & Farben“ (z. B. nach einem Wechsel im Website-Editor).
- „Vorlagenfarben wiederherstellen“ setzt die Palette auf die Werte des **aktiven** Designs zurück.
- Ein Wechsel ohne angepasste Farben überschreibt einen vorhandenen Schnappschuss nicht.
- Haben zwei Designs dieselbe Farbvorlage (Klar und Klar Panorama) und gibt es für das Ziel keinen Schnappschuss,
  übernimmt der Haken die aktuell angepassten Farben direkt.

### Textkarte im Einstieg

Varianten „Weiß“, „Farbig“, „Transparent“ und „Im Bild“ (`inc/class-textkarte.php`) sind Sätze von Layout-Tokens unter
`settings.custom.layout.hero`. Das Token `textkarte-deckend` (1/0) schaltet im CSS Fläche, Schatten,
Innenabstand und Überlappung gemeinsam – ohne Fläche liegt Text nie auf dem Foto. Die Farbe der Variante
„Farbig“ ist der Palettenslug `textkarte` und damit auch im Website-Editor einstellbar. Jedes Design bringt
eine eigene Voreinstellung mit (Klar und Klar Panorama: Weiß, Hell und Warm: Transparent); ein Designwechsel setzt sie zurück.

„Im Bild“ setzt den Text per Token in dieselbe Rasterzelle wie das Foto (`text-spalte`/`text-zeile` verweisen auf
`bild-spalte`/`bild-zeile`), unten ausgerichtet; das Foto wächst bei Bedarf mit (`bild-lage: stretch`). Das Feld
ist `flaeche-kontrast` mit 85 % Deckkraft, die Schrift `text-kontrast`; geprüft wird der ungünstigste Fall (Feld über
einem weißen Bildbereich). Wechselt man zurück, setzt `Textkarte::eintragen()` alle Layout-Tokens auf die Werte
des aktiven Designs zurück. Der Fokusrahmen im Einstieg folgt dem Token `text-fokus` (hier weiß).

### Hintergrund des Einstiegs und eigene Kartenfarben

- `inc/class-einstieg-hintergrund.php`: „Foto als Hintergrund“ setzt `bild-position: absolute`, `bild-inset: 0`,
  `bild-verhaeltnis: auto` und `bild-hintergrund: 1`; das CSS multipliziert alle Überlappungen der Karte mit
  `(1 − bild-hintergrund)`. „Wie im Design“ stellt die Werte des aktiven Designs wieder her.
- Variante „Eigene Farben“ (Slug `farbig`): Palettenfarben `textkarte` (Hintergrund) und `textkarte-text` (Schrift),
  Deckkraft als Token `textkarte-deckkraft` (`color-mix(… X%, transparent)`). `Textkarte::kontraste()` mischt die
  Kartenfarbe mit dem Untergrund – Farben der Einstiegsfläche, auf Fotos die Extreme Weiß und Schwarz – und meldet
  den ungünstigsten Wert.

### Logo im Einstieg

`inc/class-einstieg-logo.php` speichert Bild (`logo-bild` als `url("…")` aus der Mediathek, Zeichen wie `"` und `)`
kodiert), Position (`logo-x`, `logo-y` in %) und Breite (`logo-breite`, `logo-breite-mobil`). Ausgegeben wird es als
Hintergrund von `.hgt-hero::after` (z-index 0) im Inhaltsbereich – über Fläche und Foto, unter der Textkarte
(z-index 1). Es ist Schmuck und erscheint nicht im Bedienungsbaum. `hgt_design_anwenden()` übernimmt die Logo-Tokens
beim Designwechsel.

„Mittig im Kreis“: Klar Schlicht definiert seinen Kreis über die Tokens `kreis-x`, `kreis-y` und `kreis-radius`;
derselbe Wert erzeugt den Kreis im Verlauf (`deko`) und die Logo-Box (`logo-oben`, `logo-links`, `logo-box-breite` …
als `calc()` daraus, Bild per `contain` zentriert). Kreis und Logo bleiben dadurch bei jeder Fensterbreite
deckungsgleich. Wechselt man zu einem Design ohne Kreis, wird daraus „frei“ (`Einstieg_Logo::fuer_design()`).

### Menüs (Design → Menü)

`Hundegesundheit\Theme\Menue` liest und schreibt die Navigationsmenüs (`wp_navigation`) mit den
Kurzbezeichnungen `hauptmenue` und `rechtliches` – dieselben Beiträge, die der Website-Editor bearbeitet und
die Kopf- und Fußbereich über `navigation.php` finden. Fehlt ein Menü, legt das erste Speichern es an.
- Einträge: vorhandene oberste Blöcke (`block-<n>`), dazu veröffentlichte Seiten (`seite-<ID>`) und Übersichten
  öffentlicher Beitragstypen mit Archiv (`archiv-<typ>`), die noch nicht im Menü stehen. Seitenlinks werden über
  `id` oder die Adresse erkannt.
- Vorhandene Blöcke werden beim Speichern unverändert übernommen (nur `label` bei Links und Untermenüs ist
  änderbar); neue Seiten werden als `core/navigation-link` mit `type: page` eingetragen, Übersichten „Angebote“
  und „Kurse“ mit den Render-Schutz-Klassen `hgt-braucht-angebote` / `hgt-braucht-kurse`.
- Konfliktschutz: Kennung aus ID, Inhalt und Änderungszeit; weicht sie ab, wird nicht gespeichert.
- Untermenüs: Einträge haben eine Ebene (0/1); beim Speichern werden Unterpunkte dem vorhergehenden Hauptpunkt
  zugeordnet. Ein Hauptpunkt mit Unterpunkten wird `core/navigation-submenu`, ohne wieder `core/navigation-link`;
  eine Überschrift ohne Ziel (`navigation-submenu` ohne `url`) entfällt ohne Unterpunkte.
- Das Hauptmenü öffnet Untermenüs per Klick (`openSubmenusOnClick`, das 6.8 und neuere Versionen verstehen; für gespeicherte Kopfbereiche ohne Angabe
  über `render_block_data`). Weil der Hauptpunkt dabei nur Schaltfläche ist, fügt `hgt_untermenue_mit_hauptseite()`
  seine Seite als ersten Eintrag ins Untermenü ein.
- Filter `hgt_menue_eintrag_hinweis` ergänzt Hinweise je Eintrag (das Plugin nutzt ihn für die Wissensseite).

### Startseite (Design → Startseite)

`Hundegesundheit\Theme\Startseite` arbeitet auf der unter Einstellungen → Lesen gewählten Startseite. Abschnitte
sind ihre obersten Blöcke. Ausgeblendet wird über die Blocksichtbarkeit des Kerns (`metadata.blockVisibility =
false`, ab WordPress 6.9; in 6.8 entfernt `render-schutz.php` solche Blöcke, der Editor zeigt sie dort aber
weiter an); Viewport-Angaben aus dem Editor
bleiben erhalten. Neue Abschnitte stammen aus den Mustern der Kategorie „Hundegesundheit – Abschnitte“
(verschachtelte Muster werden selbst aufgelöst, damit die kurzen Abschnittsnamen erhalten bleiben).
„Startseite anlegen“ erzeugt eine Seite aus `hundegesundheit/seite-startseite` (Vorlage `page-ohne-titel`) und
setzt `show_on_front`/`page_on_front`. Konfliktschutz wie beim Menü; jede Änderung legt eine Revision an.

### Bekannte Grenzen

- Der Website-Editor hat keinen eigenen Konfliktschutz: Speichert er mit veraltetem Stand, gewinnt er.
  Abgefedert durch Revisionen und die Anzeige „Zuletzt geändert am … von …“.
- Speichert eine Person **ohne** die Berechtigung `unfiltered_html` die globalen Stile (z. B. Website-Admins in
  einer Multisite), entfernt WordPress alle Werte unter `settings.custom`. Die Textkarte fällt dann auf die
  Vorgabe des Designs zurück; Palettenfarben bleiben erhalten.
  Dabei geht auch die Kennung `settings.custom.design` verloren; das Farbgedächtnis ordnet einen solchen
  Stand dem Grunddesign Klar zu.
