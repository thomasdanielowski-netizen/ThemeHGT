# Hundegesundheit – Block-Theme und Plugin für WordPress

Wiederverwendbares System für Websites im Bereich Hundegesundheit: Gesundheitstraining, Ernährungsberatung,
Seniorenfitness, Physiotherapie und Kurse.

| Paket | Inhalt |
|---|---|
| [`theme/hundegesundheit`](theme/hundegesundheit) | Block-Theme mit fünf Designs (Klar, Klar Panorama, Klar Schlicht, Hell, Warm), Abschnittsmustern und der Seite „Design & Farben“ |
| [`plugin/hundegesundheit-praxis`](plugin/hundegesundheit-praxis) | Angebote, Kurse, Galerien, Anfrageformular mit Verwaltung, Einrichtungsassistent und Beispielinhalte |

- **Installieren:** `npm run zip` erzeugt `dist/hundegesundheit.zip` und `dist/hundegesundheit-praxis.zip`.
- **Anleitung:** [docs/ANLEITUNG.md](docs/ANLEITUNG.md)
- **Prüfprotokoll:** [docs/PRUEFPROTOKOLL.md](docs/PRUEFPROTOKOLL.md)
- **Architektur:** [docs/ARCHITEKTUR.md](docs/ARCHITEKTUR.md)
- **Schnittstelle für einen Praxisplaner:** [docs/SCHNITTSTELLE-PRAXISPLANER.md](docs/SCHNITTSTELLE-PRAXISPLANER.md)
- **Bildnachweis:** [docs/BILDNACHWEIS.md](docs/BILDNACHWEIS.md)

Voraussetzungen: WordPress 6.8 oder neuer, PHP 8.1 oder neuer. Lizenz: GPL-2.0-or-later. Schriften: SIL Open Font
License 1.1. Beispielbilder: CC0 1.0.

## Entwicklung

Befehle und Regeln stehen in [CLAUDE.md](CLAUDE.md). Kurzfassung:

```bash
composer install && npm ci
```

```bash
composer lint && composer test && npm run farben && npm run kontraste && npm run test:e2e
```
