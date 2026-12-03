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

### Textkarte im Einstieg

Varianten „Weiß“, „Farbig“ und „Transparent“ (`inc/class-textkarte.php`) sind Sätze von Layout-Tokens unter
`settings.custom.layout.hero`. Das Token `textkarte-deckend` (1/0) schaltet im CSS Fläche, Schatten,
Innenabstand und Überlappung gemeinsam – ohne Fläche liegt Text nie auf dem Foto. Die Farbe der Variante
„Farbig“ ist der Palettenslug `textkarte` und damit auch im Website-Editor einstellbar.

### Bekannte Grenzen

- Der Website-Editor hat keinen eigenen Konfliktschutz: Speichert er mit veraltetem Stand, gewinnt er.
  Abgefedert durch Revisionen und die Anzeige „Zuletzt geändert am … von …“.
- Speichert eine Person **ohne** die Berechtigung `unfiltered_html` die globalen Stile (z. B. Website-Admins in
  einer Multisite), entfernt WordPress alle Werte unter `settings.custom`. Die Textkarte fällt dann auf die
  Vorgabe des Designs zurück; Palettenfarben bleiben erhalten.
