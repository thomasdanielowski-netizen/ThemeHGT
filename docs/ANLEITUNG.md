# Anleitung: Theme „Hundegesundheit“ und Plugin „Hundegesundheit Praxis“

Diese Anleitung richtet sich an alle, die eine Website mit Theme und Plugin einrichten und pflegen.
Technische Hintergründe stehen in [ARCHITEKTUR.md](ARCHITEKTUR.md). Was geprüft wurde, steht in
[PRUEFPROTOKOLL.md](PRUEFPROTOKOLL.md).

## 1. Anforderungen

| Bereich | Anforderung |
|---|---|
| WordPress | 6.8 oder neuer (getestet mit 6.8.13 und 7.1.5) |
| PHP | 8.1 oder neuer (getestet mit 8.1 und 8.3); Erweiterungen wie für WordPress üblich, empfohlen `intl` und `gd` oder `imagick` |
| Datenbank | MySQL 8 oder MariaDB 10.5 oder neuer |
| Speicherplatz | etwa 1 MB Theme, 5 MB Plugin (davon 4,7 MB Beispielbilder) und etwa 12 MB in der Mediathek für die importierten Beispielbilder samt Bildgrößen |
| Benutzerrechte | Einrichtung durch eine Person mit Administratorrechten; für „Design & Farben“ ist zusätzlich das Recht `unfiltered_html` nötig, das Administratoren einer Einzel-Website standardmäßig haben |
| E-Mail | WordPress verschickt Mails mit `wp_mail()`. **Empfohlen ist ein SMTP-Plugin**, sonst landen Anfragen leicht im Spam. Jede Anfrage wird vor dem Versand gespeichert, es geht nichts verloren. |
| Zeitgesteuerte Aufgaben | Die automatische Löschung von Anfragen läuft über WP-Cron, das nur bei Seitenaufrufen startet. Für genaue Fristen einen Server-Cron einrichten, der `wp-cron.php` regelmäßig aufruft. |
| Seiten-Cache | Das Anfrageformular funktioniert mit jedem Seiten-Cache, es sind keine Ausnahmen nötig. |

## 2. Installation

1. **Theme:** Design → Themes → Theme hinzufügen → Theme hochladen → `hundegesundheit-1.0.0.zip` → Aktivieren.
2. **Plugin:** Plugins → Installieren → Plugin hochladen → `hundegesundheit-praxis-1.0.0.zip` → Aktivieren.
   Die Zahl im Dateinamen ist die Version; sie steht auch unter „Design → Themes“ bzw. „Plugins“. Für ein
   Update laden Sie die neuere ZIP-Datei genauso hoch und bestätigen, dass die installierte Version ersetzt wird.
3. Beim **ersten Aktivieren auf einer neuen Installation** erscheint der Hinweis „Willkommen bei Hundegesundheit
   Praxis“ mit der Schaltfläche **„Beispielinhalte anlegen“**. Ein Klick füllt die Website mit Beispielseiten,
   Angeboten, Kursen, Galerie und Menü und öffnet danach den Assistenten. „Nein, danke“ blendet das Angebot aus;
   der Import bleibt unter **Praxis → Beispielinhalte** jederzeit möglich. Auf einer bestehenden Website und bei
   späterem erneuten Aktivieren erscheint das Angebot nicht – ungefragt wird nie etwas angelegt.
4. Danach führt der Hinweis **„Einrichtung starten“** zum Assistenten unter **Praxis → Einrichtung**.

Das Theme funktioniert auch ohne Plugin. Bereiche, die Angebote, Kurse, Galerien oder das Formular brauchen,
werden dann ausgeblendet. Umgekehrt funktioniert das Plugin auch mit anderen Block-Themes.

## 3. Einrichtung mit dem Assistenten

Jeder Schritt lässt sich überspringen und später unter **Praxis → Einrichtung** wiederholen.

1. **Design:** Klar, Klar Panorama, Klar Schlicht, Hell oder Warm. Inhalte bleiben beim Wechsel unverändert.
2. **Name, Logo und Farben:** Name und Untertitel der Website, Logo (optional) und die fünf wichtigsten Farben.
   Bei zu wenig Kontrast warnt der Assistent und bleibt auf dem Schritt.
3. **Kontakt und Arbeitsweise:** Telefon, öffentliche E-Mail-Adresse und Arbeitsweise. Voreingestellt ist
   „Noch offen“: Dann erscheinen weder Praxisadresse noch Einsatzgebiet oder Fahrtkosten, auch wenn die Felder gefüllt sind.
4. **Anfragen und Testmodus:** Empfängeradresse und Testmodus, siehe Abschnitt 6.
5. **Beispielinhalte:** optional, siehe Abschnitt 9.

## 4. Inhalte pflegen

### Seiten
Seiten bestehen aus fertig gestalteten Abschnitten. Texte, Bilder, Links und Listen sind direkt bearbeitbar;
Layout und Abstände sind geschützt. Weitere Abschnitte fügen Sie über **+ → Vorlagen → „Hundegesundheit – Abschnitte“** ein.
Ganze Abschnitte lassen sich verschieben oder entfernen.

### Startseite (Design → Startseite)
Hier legen Sie fest, welche Abschnitte die Startseite zeigt und in welcher Reihenfolge.
- **Anzeige:** „Anzeigen“, „Ausblenden“ oder „Entfernen“. Ausgeblendete Abschnitte behalten Texte und Bilder und
  lassen sich jederzeit wieder einblenden; im Editor erscheinen sie als ausgeblendet. „Entfernen“ löscht den
  Abschnitt; über die Revisionen der Seite lässt er sich zurückholen.
- **Reihenfolge:** mit „Nach oben“ und „Nach unten“ (auch per Tastatur), ohne JavaScript über Positionsnummern.
- **Abschnitt hinzufügen:** Häkchen bei den gewünschten Abschnitten (z. B. „Häufige Fragen“, „Preise im Überblick“,
  „Kurse mit kommenden Terminen“). Sie werden mit Beispieltexten am Ende angefügt; die Texte passen Sie im Editor an.
- Hinweise in der Tabelle zeigen, wann ein Abschnitt auf der Website nicht erscheint (z. B. „Angebote“ ohne
  veröffentlichte Angebote). Der „Einstieg“ enthält die Hauptüberschrift der Seite und sollte sichtbar bleiben;
  fehlt sie nach dem Speichern, erscheint ein Hinweis.
- Ist noch keine Startseite eingerichtet, legt **„Startseite anlegen“** eine gestaltete Startseite an und wählt sie
  unter Einstellungen → Lesen als Startseite aus. Ihre Beiträge bleiben erhalten.
- Hat jemand die Startseite zwischenzeitlich im Editor geändert, wird nicht gespeichert; Sie sehen den aktuellen
  Stand und nehmen Ihre Änderung erneut vor.

### Menü (Design → Menü)
Hier legen Sie fest, welche Seiten im **Hauptmenü** (Kopfbereich, auf dem Handy hinter der Menü-Schaltfläche)
und im Menü **„Rechtliches“** (Fußbereich) erscheinen, in welcher Reihenfolge und mit welcher Bezeichnung.
- **Im Menü:** Häkchen setzen oder entfernen. Ein neu eingeblendeter Eintrag steht zunächst am Ende des Menüs.
- **Reihenfolge:** mit „Nach oben“ und „Nach unten“ (auch per Tastatur). Ein Hauptpunkt wandert mit seinen
  Unterpunkten. Ohne JavaScript tragen Sie stattdessen eine Positionsnummer ein.
- **Untermenüs:** „Einrücken“ macht einen Eintrag zum Unterpunkt des Hauptpunkts darüber, „Ausrücken“ macht ihn
  wieder zum Hauptpunkt (ohne JavaScript: Feld „Ebene“). Es gibt eine Ebene. Auf der Website öffnet ein Klick
  auf den Hauptpunkt das Untermenü; hat der Hauptpunkt eine eigene Seite, steht sie dort als erster Eintrag.
  Auf dem Handy erscheinen die Unterpunkte eingerückt im aufgeklappten Menü.
- **Überschrift ohne eigene Seite** (z. B. „Über uns“): In der letzten Zeile eine Bezeichnung eintragen, einblenden
  und Seiten darunter einrücken. Ohne Unterpunkt wird sie nicht übernommen.
- **Bezeichnung:** frei wählbar, z. B. „Wer ich bin“ statt „Über mich“. Die Seite selbst ändert sich nicht.
- Zur Auswahl stehen alle veröffentlichten Seiten und die Übersichten „Angebote“ und „Kurse“. Die Übersichten
  erscheinen auf der Website nur, solange es Angebote bzw. Kurse mit kommenden Terminen gibt; die Seite „Wissen“
  erst, wenn ein eigener Artikel veröffentlicht ist. Die Tabelle weist darauf hin.
- Links zu anderen Websites legen Sie im **Website-Editor** an (Design → Editor → Navigation). Hier bleiben sie
  unverändert erhalten und lassen sich verschieben und einrücken. Blenden Sie einen solchen Eintrag aus, wird er
  aus dem Menü entfernt.
- Hat jemand das Menü zwischenzeitlich im Website-Editor geändert, wird nicht gespeichert; Sie sehen den
  aktuellen Stand und nehmen Ihre Änderung erneut vor. Jede Speicherung legt eine Revision an.

### Angebote (Menü „Angebote“)
- Titel, Beitragsbild und Text wie bei einer Seite. In der Seitenleiste unter „Angebot“: Kurzbeschreibung,
  Zielgruppe, Dauer, Preis (fest, ab, auf Anfrage oder keine Angabe), Ablauf, Leistungsumfang, Ort und Anfrage-Schaltfläche.
- **Aktiv** heißt veröffentlicht. In der Liste schaltet „Aktivieren/Deaktivieren“ um, ohne das Angebot zu öffnen.
- **Reihenfolge:** Ziehen in der Liste oder die Pfeil-Schaltflächen. Die Reihenfolge gilt überall auf der Website.
- **Bereiche** gruppieren Angebote, zum Beispiel für eine gefilterte Liste.
- **Bilder auf den Angebotskacheln:** Das Bild einer Kachel ist das Beitragsbild des Angebots. Alle Designs zeigen
  die Bilder gleich an; ob sie erscheinen, legen Sie je Block „Angebote“ fest: Block im Editor anklicken, dann in der
  Werkzeugleiste über dem Block das Bild-Symbol **„Bilder auf den Karten“** wählen: **Bilder anzeigen**
  (Voreinstellung) oder **Bilder ausblenden**. Das geht auch auf der Startseite, deren Abschnitte sonst gesperrt sind.
  In frei bearbeitbaren Seiten steht dieselbe Wahl zusätzlich in der Seitenleiste. Die Wahl bleibt beim Designwechsel
  erhalten. Das Bild sitzt in allen Designs mit etwas Abstand zum Rand und mit runden Ecken in der Kachel; Bildformat
  und Rundung folgen dem Design. Angebote ohne Beitragsbild erscheinen
  ohne Bild, nicht mit einem Platzhalter.

### Kurse (Menü „Kurse“)
- Termine mit Beginn, Ende, Ort, Verfügbarkeit, freien Plätzen und Stand-Datum. Vergangene Termine verschwinden automatisch.
- „Zu diesem Termin anfragen“ öffnet das Formular mit vorausgewähltem Kurs und Termin. Besucher sehen den Hinweis,
  dass eine Anfrage noch keine verbindliche Anmeldung ist.

### Galerien (Menü „Galerien“)
- Bilder in der Seitenleiste hinzufügen, sortieren, mit Bildunterschrift versehen und Kategorien zuordnen.
  Bilder ohne Alternativtext werden markiert. Den Alternativtext bitte in der Mediathek ergänzen.
- **Fokuspunkt:** legt fest, welcher Bildteil bei beschnittenen Layouts sichtbar bleibt.
- Auf Seiten erscheint eine Galerie über den Block **„Galerie“**, wahlweise in den Layouts natürlich, Raster, Reihe, Hauptbild oder Mosaik.

### Wissen (Beiträge)
- Artikel sind normale Beiträge. Unter „Passende Angebote“ verknüpfen Sie sie mit Angeboten; die Angebotsseite zeigt sie dann an.
- **Solange kein eigener Artikel veröffentlicht ist,** bleibt die Wissensseite für Besucher verborgen, ebenso ihre
  Menüeinträge und Hinweise auf der Startseite. Angemeldete Redakteure sehen die Seite mit einem Hinweis.
  Beispielartikel und „Hallo Welt!“ zählen nicht.

### Anfragen (Menü „Praxis → Anfragen“)
- Liste mit Datum, Name, Bezug, Status und Versand. Filter: offen, erledigt, Spamverdacht, Test.
- Aktionen: erledigt, wieder öffnen, endgültig löschen; bei Spamverdacht „Kein Spam – zustellen“; bei
  fehlgeschlagenem Versand „Erneut senden“.
- Die Zahl am Menü zeigt offene Anfragen. Die Rolle **„Praxisteam“** darf Anfragen und Inhalte bearbeiten,
  aber keine Einstellungen ändern.

## 5. Design & Farben (Menü „Design → Design & Farben“)

- **Design wählen:** Klar, Klar Panorama, Klar Schlicht, Hell oder Warm. „Klar Schlicht“ zeigt im Einstieg kein Foto,
  sondern die weiße Textkarte links auf einer Salbeifläche mit Verlauf und weichen Kreisen; der Kopfbereich erscheint
  ohne Schaltfläche „Anfrage stellen“, der Fußbereich einzeilig (Urheberhinweis, Impressum,
  Datenschutz, „Anmeldung für das Praxisteam“). Beim Wechsel merkt sich das Theme Ihre angepassten Farben des bisherigen
  Designs. Mit dem Haken **„Meine gespeicherten Farben für dieses Design verwenden“** kommen sie bei einer Rückkehr wieder.
- **Farben:** die fünf wichtigsten Farben. Daneben steht jeweils der Vorlagenwert. Hinweise warnen bei zu wenig Kontrast.
- **Vorlagenfarben wiederherstellen:** setzt die Farben auf die Werte des aktiven Designs zurück.
- **Gespeicherte Farben wiederherstellen:** erscheint, wenn für das aktive Design früher angepasste Farben gespeichert sind,
  zum Beispiel nach einem Designwechsel im Website-Editor.
- **Hintergrund des Einstiegs:** „Wie im Design“ oder **„Foto als Hintergrund“**: Das Foto des Einstiegs füllt
  dann den ganzen Bereich, die Karte liegt darauf. So lässt sich z. B. bei Klar Schlicht die grüne Fläche durch ein
  Foto ersetzen. Das Foto selbst wählen Sie auf der Startseite im Abschnitt „Einstieg“.
- **Logo im Einstieg:** zeigt ein Logo auf dem Hintergrund des Einstiegs – auf der Fläche ebenso wie auf einem
  Foto. Voreinstellung ist das Logo der Website; über „Bild wählen“ lässt sich ein anderes Bild nehmen (z. B. eine
  helle Fassung für dunkle Fotos). Position waagerecht und senkrecht per Regler (0 % = links bzw. oben, 100 % =
  rechts bzw. unten) und Breite in Pixeln – getrennt für **Desktop** (ab 900 px Fensterbreite) und **Handy/Tablet
  hochkant** (unter 900 px). Die Position bezieht sich auf den Inhaltsbereich; auf anderen Bildschirmbreiten rückt
  das Logo deshalb etwas mit. In Designs mit einem Kreis im Einstieg (Klar Schlicht) gibt es für Desktop zusätzlich
  **„Mittig im Kreis des Designs“**: Das Logo steht dann bei jeder Bildschirmbreite mittig im Kreis und wächst mit
  ihm; „Größe im Kreis“ legt den Anteil am Kreisdurchmesser fest. Bei schmaleren Fenstern reicht die Karte in den
  Kreis hinein – eine Größe um 50–60 % hält das Logo frei. Die Textkarte liegt immer über
  dem Logo; der Name im Kopfbereich bleibt. Beim Designwechsel bleibt das Logo erhalten.
  Die **Vorschau** darunter zeigt den Einstieg der Startseite – in der Breite Ihres Browserfensters („Ihr
  Bildschirm“, wie Sie die Website sehen), als Laptop (1280 px) oder als Handy (390 px) – und übernimmt jede
  Änderung an Bild, Position und Größe sofort – gespeichert wird erst mit „Änderungen speichern“.
- **Textkarte im Einstieg:** Weiß, **Eigene Farben**, Transparent oder **Im Bild**.
  - **Eigene Farben:** Hintergrundfarbe, Schriftfarbe und Deckkraft (100 % bis 0 % = durchsichtig) frei wählbar.
    Die Lesbarkeitsprüfung rechnet mit dem, was unter der Karte liegt; liegt die Karte auf einem Foto, mit dem
    ungünstigsten Fall (sehr heller und sehr dunkler Bildbereich) und warnt bei zu wenig Kontrast.
  - **Im Bild:** Überschrift, Text und Schaltflächen liegen unten im Foto auf einem dunklen, halbtransparenten Feld
    in weißer Schrift – auf jedem Foto lesbar.
  Verdeckt die Karte ein wichtiges Bilddetail, verschieben Sie im Editor den Fokuspunkt des Fotos.
- Alle Werte liegen an derselben Stelle wie im **Website-Editor** (Design → Editor → Stile). Hat dort jemand
  zwischenzeitlich gespeichert, wird nichts überschrieben. Stattdessen sehen Sie Ihre Eingabe und den aktuellen Stand nebeneinander.

## 6. Testmodus

- Im Testmodus werden Anfragen gespeichert (Status „Test“, Löschung nach 7 Tagen), aber **nicht** gemailt.
- Besucher sehen über dem Formular: *„Testbetrieb: Ihre Eingaben werden zu Testzwecken gespeichert, aber nicht per
  E-Mail versendet. Für eine echte Anfrage nutzen Sie bitte Telefon oder E-Mail.“*
- Bei einer **frischen Installation** schlägt der Assistent den Testmodus vor. Auf einer bestehenden Website ist er
  nicht vorausgewählt. Ein Demoimport schaltet ihn nie ein.
- Ausschalten: **Praxis → Einstellungen → Anfragen**. Danach am besten eine Probe-Anfrage senden und den Eingang prüfen.

## 7. Rechtliches und Datenschutz

- Impressum und Datenschutzerklärung aus den Beispielinhalten sind **Platzhalter, keine geprüften Rechtstexte**.
  Ein Hinweis im Dashboard bleibt, bis die Platzhalter ersetzt sind.
- Das Formular speichert Name, E-Mail, optional Telefon, Bezug und Nachricht, aber **keine IP-Adresse**.
  Für die Ratenbegrenzung wird kurzzeitig nur ein gesalzener Hashwert verwendet.
- **Löschfristen** (Praxis → Einstellungen → Anfragen): erledigte Anfragen standardmäßig nach 180 Tagen,
  Spamverdacht nach 30 Tagen, Testanfragen nach 7 Tagen.
- **Auskunft und Löschung:** Werkzeuge → Personenbezogene Daten exportieren bzw. löschen (Suche nach E-Mail-Adresse).
- Einstellungen → Datenschutz → Leitfaden enthält einen **Textvorschlag** für die Datenschutzerklärung.

## 8. Themewechsel, Plugin deaktivieren, Plugin löschen

- **Themewechsel:** Angebote, Kurse, Galerien und Anfragen bleiben erhalten. Das Plugin bringt eigene Vorlagen für
  Angebote und Kurse mit, die in jedem Block-Theme funktionieren.
- **Plugin deaktivieren:** löscht nichts. Die Website bleibt erreichbar; Bereiche mit Plugin-Daten werden ausgeblendet.
- **Plugin löschen:** Daten werden **nur** entfernt, wenn unter **Praxis → Einstellungen → Beim Löschen des Plugins**
  der Haken gesetzt ist. Seiten, Beiträge und Bilder bleiben in jedem Fall erhalten.

## 9. Beispielinhalte

- Import über das Angebot nach dem ersten Aktivieren, im Assistenten oder unter **Praxis → Beispielinhalte**.
  Das Häkchen **„Beispiel-Startseite als Startseite festlegen“** steht an allen drei Stellen zur Verfügung, solange
  noch keine Startseite festgelegt ist. Es wirkt auch, wenn die Beispielinhalte schon vorhanden sind. Ohne
  festgelegte Startseite zeigt WordPress auf der Startseite die neuesten Beiträge. Umstellen lässt sich das
  jederzeit unter **Einstellungen → Lesen → „Eine statische Seite“**. Bereits vorhandene Elemente werden übersprungen;
  eine eigene Seite mit gleichem Namen bleibt unverändert und wird gemeldet.
- Die Liste zeigt je Element „unverändert“ oder „bearbeitet“. **Entfernen** verschiebt in den Papierkorb.
  Bearbeitete Elemente werden nur mit Zusatzbestätigung entfernt, Bilder nur, wenn sie nirgends mehr verwendet werden.
- Alle Beispielbilder sind gemeinfrei (CC0); Nachweis in [BILDNACHWEIS.md](BILDNACHWEIS.md).
  Für den Live-Betrieb werden eigene Fotos empfohlen.

## 10. Häufige Fragen

**Es kommen keine Anfragen per E-Mail an.**
Prüfen Sie zuerst, ob der Testmodus aus ist. Unter Praxis → Anfragen zeigt die Spalte „Versand“, ob WordPress die
Mail angenommen hat. „Angenommen“ heißt nicht „zugestellt“; ein SMTP-Plugin schafft hier Klarheit.

**Eine Farbe lässt sich nicht speichern („Nicht gespeichert“).**
Die Gestaltung wurde zwischenzeitlich anderswo geändert, etwa im Website-Editor. Prüfen Sie die Gegenüberstellung und speichern Sie erneut.

**Nach dem Designwechsel sind meine Farben weg.**
Unter Design & Farben „Gespeicherte Farben wiederherstellen“ wählen oder beim Wechsel den Haken für gespeicherte Farben setzen.

**Ich habe eine Vorlage im Website-Editor angepasst; der Designwechsel ändert sie nicht vollständig.**
Selbst gespeicherte Vorlagen behalten ihre Struktur, übernehmen aber Farben und Schriften. Im Website-Editor
lässt sich eine angepasste Vorlage über ihr Aktionsmenü („Zurücksetzen“) auf die Theme-Fassung zurückführen.
