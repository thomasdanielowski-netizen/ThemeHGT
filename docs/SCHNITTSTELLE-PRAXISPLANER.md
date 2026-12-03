# Schnittstelle für einen Praxisplaner (Vorbereitung)

Das Plugin „Hundegesundheit Praxis“ enthält **keine** Anbindung an einen Praxisplaner. Es ist aber so gebaut,
dass eine spätere Anbindung ohne Umbau der Website möglich ist.

## 1. Termine aus einer anderen Quelle (Filter `hgp_termin_quelle`)

Alle Stellen, die Kurstermine anzeigen (Blöcke „Kurse“ und „Kurstermine“, Anfrageformular, REST-Route),
lesen Termine über eine **Terminquelle**. Standard ist `Termin_Quelle_Meta` (Termine werden im Kurs gepflegt).

```php
add_filter( 'hgp_termin_quelle', function () {
	return new Mein_Praxisplaner_Quelle(); // implementiert Hundegesundheit\Praxis\Termin_Quelle
} );
```

`Termin_Quelle::termine( int $kurs_id ): array` liefert alle Termine eines Kurses. Jeder Termin:

| Schlüssel | Bedeutung |
|---|---|
| `schluessel` | eindeutig je Kurs (wird in Anfrage-Links verwendet: `?kurs=ID&termin=schluessel`) |
| `beginn`, `ende` | lokale Zeit der Website, Format `Y-m-d\TH:i` (`ende` optional) |
| `ort` | optional; sonst gilt der Kursort |
| `verfuegbarkeit` | `offen`, `wenige`, `ausgebucht`, `abgesagt` |
| `plaetze` | Anzahl freier Plätze oder `null` |
| `stand` | Datum `Y-m-d`, auf das sich die Verfügbarkeit bezieht |
| `hinweis` | kurzer Text, optional |
| `extern_id` | Kennung im Praxisplaner (wird nicht öffentlich ausgegeben) |

Vergangene Termine werden automatisch ausgeblendet. Eine Anfrage ist **keine** Reservierung; die Website zeigt
Verfügbarkeiten immer als „laut Stand vom …“.

## 2. Neue Anfragen weitergeben (Aktion `hgp_anfrage_gespeichert`)

```php
add_action( 'hgp_anfrage_gespeichert', function ( int $anfrage_id, string $status ) {
	// $status: hgp_offen, hgp_spamverdacht oder hgp_test
	$daten = Hundegesundheit\Praxis\Anfrage_Typ::daten( $anfrage_id );
	// Bezug auf einen Termin steht in der Anfrage als Text; der technische Wert in _hgp_bezug,
	// z. B. „kurs:123:t2“ (Kurs-ID 123, Termin-Schlüssel t2).
}, 10, 2 );
```

Die Aktion wird nach dem Speichern und vor dem E-Mail-Versand ausgelöst. Personenbezogene Daten dürfen nur
weitergegeben werden, wenn das in der Datenschutzerklärung beschrieben ist.

## 3. Öffentliche Termine abrufen (REST, nur lesen)

`GET /wp-json/hgp/v1/termine` (optional `?kurs=ID`) liefert künftige Termine veröffentlichter Kurse:

```json
[
  {
    "kurs_id": 123,
    "kurs_titel": "Fit im Alltag – Bewegungskurs",
    "kurs_url": "https://example.org/kurse/fit-im-alltag-bewegungskurs/",
    "schluessel": "t1",
    "beginn": "2027-01-12T18:00:00+01:00",
    "ende": "2027-01-12T19:15:00+01:00",
    "ort": "",
    "verfuegbarkeit": "offen",
    "plaetze": 4,
    "stand": "2026-12-03"
  }
]
```

Die Route ist ohne Anmeldung lesbar und enthält nur Angaben, die auch auf der Website stehen. Sie kann nicht
schreiben. Eine schreibende Synchronisation gehört in ein eigenes Plugin des Praxisplaners.
