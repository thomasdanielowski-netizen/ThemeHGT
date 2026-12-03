<?php
/**
 * Schnittstelle für die Herkunft von Kursterminen.
 *
 * Standard ist Termin_Quelle_Meta (Termine werden im Kurs gepflegt). Eine spätere Anbindung an einen
 * Praxisplaner kann über den Filter „hgp_termin_quelle“ eine eigene Quelle liefern, ohne dass sich
 * Blöcke, Formular oder Schnittstelle ändern. Siehe docs/SCHNITTSTELLE-PRAXISPLANER.md.
 *
 * @package Hundegesundheit\Praxis
 */

namespace Hundegesundheit\Praxis;

defined( 'ABSPATH' ) || exit;

/**
 * Liefert die Termine eines Kurses.
 */
interface Termin_Quelle {

	/**
	 * Alle Termine eines Kurses (auch vergangene), unsortiert.
	 *
	 * Jeder Termin ist ein Array mit den Schlüsseln:
	 * schluessel (eindeutig je Kurs), beginn und ende (lokale Zeit „Y-m-d\TH:i“, ende optional),
	 * ort, verfuegbarkeit (offen|wenige|ausgebucht|abgesagt), plaetze (int|null),
	 * stand („Y-m-d“ oder leer), hinweis, extern_id.
	 *
	 * @param int $kurs_id Kurs.
	 * @return array<int, array<string, mixed>>
	 */
	public function termine( int $kurs_id ): array;
}
