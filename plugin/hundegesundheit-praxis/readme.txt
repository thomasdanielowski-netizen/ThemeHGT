=== Hundegesundheit Praxis ===
Contributors: hundegesundheit-projekt
Tags: hunde, angebote, kurse, kontaktformular, galerie
Requires at least: 6.8
Tested up to: 7.1
Requires PHP: 8.1
Stable tag: 1.0.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Angebote, Kurse, Galerien und Anfragen für Websites im Bereich Hundegesundheit.

== Description ==

Ergänzt das Theme „Hundegesundheit“ und funktioniert auch mit anderen Block-Themes. Inhalte bleiben bei einem Themewechsel erhalten.

* Angebote mit Dauer, Preis, Ablauf, Leistungsumfang und Arbeitsort; Sortierung per Ziehen oder Tastatur.
* Kurse mit Terminen. Vergangene Termine werden automatisch ausgeblendet.
* Galerien mit Kategorien, Fokuspunkten, mehreren Layouts und großer Bildansicht.
* Anfrageformular ohne Fremddienst: funktioniert ohne JavaScript und mit Seiten-Cache, mehrstufiger Spamschutz, Doppelversand-Schutz, Verwaltung mit Status und Löschfristen.
* Testmodus: Anfragen werden gespeichert, aber nicht gemailt. Besucher sehen einen deutlichen Hinweis.
* Einrichtungsassistent und optionale Beispielinhalte, die sich wieder entfernen lassen.
* Datenschutz-Werkzeuge: Export und Löschung von Anfragen per E-Mail-Adresse.

Eine ausführliche Anleitung steht in docs/ANLEITUNG.md im Projektarchiv.

== Installation ==

1. Plugin-ZIP unter „Plugins → Installieren → Plugin hochladen“ installieren und aktivieren.
2. Dem Hinweis „Einrichtung starten“ folgen oder „Praxis → Einrichtung“ öffnen.

== Frequently Asked Questions ==

= Was passiert beim Löschen des Plugins? =

Deaktivieren löscht nie etwas. Beim Löschen werden Angebote, Kurse, Galerien, Anfragen und Einstellungen nur entfernt, wenn unter „Praxis → Einstellungen“ ausdrücklich „Alle Daten des Plugins beim Löschen endgültig entfernen“ gewählt ist. Seiten, Beiträge und Bilder bleiben immer erhalten.

= Werden E-Mails zuverlässig zugestellt? =

Das Plugin nutzt wp_mail(). Für eine zuverlässige Zustellung wird ein SMTP-Plugin empfohlen. Jede Anfrage wird vor dem Versand gespeichert, sodass nichts verloren geht.

== Changelog ==

= 1.0.0 =
* Erste vollständige Fassung.
* Angebote, Kurse mit Terminen, Galerien mit großer Bildansicht und Wissensbereich.
* Anfrageformular mit Spamschutz, Verwaltung, Löschfristen, Datenschutz-Werkzeugen und Testmodus.
* Einrichtungsassistent und entfernbare Beispielinhalte.
* Block „Angebote“: Bilder je Block anzeigen oder ausblenden.

= 0.1.0 =
* Entwicklungsstand.

== Copyright ==

Beispielbilder in demo/bilder: CC0 1.0, Nachweis je Bild in demo/bilder/nachweis.json.
