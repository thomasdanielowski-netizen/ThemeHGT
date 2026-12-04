<?php
/**
 * Verwaltungsseite „Praxis → Einstellungen“.
 *
 * @package Hundegesundheit\Praxis
 */

namespace Hundegesundheit\Praxis;

defined( 'ABSPATH' ) || exit;

/**
 * Menü „Praxis“ und Einstellungsseite (Kontakt, Arbeitsorte, Seiten).
 */
final class Admin_Einstellungen {

	public const MENUE = 'hgp-praxis';

	/**
	 * Hooks registrieren.
	 */
	public static function registrieren(): void {
		add_action( 'admin_menu', array( self::class, 'menue' ) );
	}

	/**
	 * Unterseite „Einstellungen“ im Menü „Praxis“ (das Menü legt die Anfrageverwaltung an).
	 */
	public static function menue(): void {
		add_submenu_page(
			Anfrage_Verwaltung::SEITE,
			__( 'Einstellungen', 'hundegesundheit-praxis' ),
			__( 'Einstellungen', 'hundegesundheit-praxis' ),
			'manage_options',
			self::MENUE,
			array( self::class, 'seite' )
		);
	}

	/**
	 * Ausgabe der Seite.
	 */
	public static function seite(): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
		$e    = Einstellungen::alle();
		$name = Einstellungen::OPTION;
		?>
		<div class="wrap">
			<h1><?php esc_html_e( 'Praxis – Einstellungen', 'hundegesundheit-praxis' ); ?></h1>
			<?php settings_errors(); ?>
			<p><?php esc_html_e( 'Diese Angaben erscheinen überall auf der Website, wo Kontaktdaten oder Orte angezeigt werden. Leere Felder werden nicht angezeigt.', 'hundegesundheit-praxis' ); ?></p>

			<form method="post" action="options.php">
				<?php settings_fields( 'hgp_einstellungen' ); ?>

				<h2><?php esc_html_e( 'Kontakt', 'hundegesundheit-praxis' ); ?></h2>
				<table class="form-table" role="presentation">
					<tr>
						<th scope="row"><label for="hgp-telefon"><?php esc_html_e( 'Telefon', 'hundegesundheit-praxis' ); ?></label></th>
						<td><input type="tel" class="regular-text" id="hgp-telefon" name="<?php echo esc_attr( $name ); ?>[telefon]" value="<?php echo esc_attr( $e['telefon'] ); ?>" autocomplete="tel"></td>
					</tr>
					<tr>
						<th scope="row"><label for="hgp-email"><?php esc_html_e( 'E-Mail-Adresse (öffentlich)', 'hundegesundheit-praxis' ); ?></label></th>
						<td><input type="email" class="regular-text" id="hgp-email" name="<?php echo esc_attr( $name ); ?>[email]" value="<?php echo esc_attr( $e['email'] ); ?>" autocomplete="email"></td>
					</tr>
				</table>

				<h2><?php esc_html_e( 'Arbeitsorte', 'hundegesundheit-praxis' ); ?></h2>
				<table class="form-table" role="presentation">
					<tr>
						<th scope="row"><?php esc_html_e( 'Arbeitsweise', 'hundegesundheit-praxis' ); ?></th>
						<td>
							<fieldset>
								<legend class="screen-reader-text"><?php esc_html_e( 'Arbeitsweise', 'hundegesundheit-praxis' ); ?></legend>
								<?php foreach ( self::arbeitsweisen() as $wert => $text ) : ?>
									<label style="display:block;margin-block:0.35em">
										<input type="radio" name="<?php echo esc_attr( $name ); ?>[arbeitsweise]" value="<?php echo esc_attr( $wert ); ?>" <?php checked( $e['arbeitsweise'], $wert ); ?>>
										<?php echo esc_html( $text ); ?>
									</label>
								<?php endforeach; ?>
								<p class="description"><?php esc_html_e( 'Solange „Noch offen“ gewählt ist, nennt die Website weder eine Praxisadresse noch Hausbesuche oder ein Einsatzgebiet – auch wenn die Felder unten ausgefüllt sind.', 'hundegesundheit-praxis' ); ?></p>
							</fieldset>
						</td>
					</tr>
					<tr>
						<th scope="row"><label for="hgp-adresse"><?php esc_html_e( 'Praxisadresse', 'hundegesundheit-praxis' ); ?></label></th>
						<td>
							<textarea class="large-text" rows="3" id="hgp-adresse" name="<?php echo esc_attr( $name ); ?>[praxis_adresse]" aria-describedby="hgp-adresse-hinweis" autocomplete="street-address"><?php echo esc_textarea( $e['praxis_adresse'] ); ?></textarea>
							<p class="description" id="hgp-adresse-hinweis"><?php esc_html_e( 'Wird nur angezeigt, wenn die Arbeitsweise eine Praxis umfasst.', 'hundegesundheit-praxis' ); ?></p>
						</td>
					</tr>
					<tr>
						<th scope="row"><label for="hgp-gebiet"><?php esc_html_e( 'Einsatzgebiet', 'hundegesundheit-praxis' ); ?></label></th>
						<td>
							<input type="text" class="large-text" id="hgp-gebiet" name="<?php echo esc_attr( $name ); ?>[einsatzgebiet]" value="<?php echo esc_attr( $e['einsatzgebiet'] ); ?>" aria-describedby="hgp-haus-hinweis">
						</td>
					</tr>
					<tr>
						<th scope="row"><label for="hgp-fahrtkosten"><?php esc_html_e( 'Fahrtkosten', 'hundegesundheit-praxis' ); ?></label></th>
						<td>
							<input type="text" class="large-text" id="hgp-fahrtkosten" name="<?php echo esc_attr( $name ); ?>[fahrtkosten]" value="<?php echo esc_attr( $e['fahrtkosten'] ); ?>" aria-describedby="hgp-haus-hinweis">
							<p class="description" id="hgp-haus-hinweis"><?php esc_html_e( 'Einsatzgebiet und Fahrtkosten werden nur angezeigt, wenn die Arbeitsweise Hausbesuche umfasst.', 'hundegesundheit-praxis' ); ?></p>
						</td>
					</tr>
				</table>

				<h2><?php esc_html_e( 'Seiten', 'hundegesundheit-praxis' ); ?></h2>
				<table class="form-table" role="presentation">
					<tr>
						<th scope="row"><label for="hgp-kontaktseite"><?php esc_html_e( 'Kontaktseite', 'hundegesundheit-praxis' ); ?></label></th>
						<td>
							<?php
							wp_dropdown_pages(
								array(
									'name'              => esc_attr( $name ) . '[kontaktseite]',
									'id'                => 'hgp-kontaktseite',
									'selected'          => (int) $e['kontaktseite'],
									'show_option_none'  => esc_html__( '— Keine —', 'hundegesundheit-praxis' ),
									'option_none_value' => '0',
								)
							);
							?>
							<p class="description"><?php esc_html_e( 'Ziel aller Schaltflächen „Anfrage stellen“. Ohne Kontaktseite werden diese Schaltflächen ausgeblendet.', 'hundegesundheit-praxis' ); ?></p>
						</td>
					</tr>
				</table>

				<table class="form-table" role="presentation">
					<tr>
						<th scope="row"><label for="hgp-wissen-seite"><?php esc_html_e( 'Wissensbereich-Seite', 'hundegesundheit-praxis' ); ?></label></th>
						<td>
							<?php
							wp_dropdown_pages(
								array(
									'name'              => esc_attr( $name ) . '[wissen_seite]',
									'id'                => 'hgp-wissen-seite',
									'selected'          => (int) $e['wissen_seite'],
									'show_option_none'  => esc_html__( '— Automatisch (Beitragsseite bzw. Beispielseite „Wissen“) —', 'hundegesundheit-praxis' ),
									'option_none_value' => '0',
								)
							);
							?>
							<p class="description"><?php esc_html_e( 'Diese Seite und ihre Menülinks werden Besuchern erst angezeigt, wenn mindestens ein echter Artikel veröffentlicht ist. Beispielartikel zählen nicht.', 'hundegesundheit-praxis' ); ?></p>
						</td>
					</tr>
				</table>

				<h2 id="hgp-anfragen-einstellungen"><?php esc_html_e( 'Anfragen', 'hundegesundheit-praxis' ); ?></h2>
				<table class="form-table" role="presentation">
					<tr>
						<th scope="row"><label for="hgp-empfaenger"><?php esc_html_e( 'Anfragen senden an', 'hundegesundheit-praxis' ); ?></label></th>
						<td>
							<input type="email" class="regular-text" id="hgp-empfaenger" name="<?php echo esc_attr( $name ); ?>[empfaenger]" value="<?php echo esc_attr( $e['empfaenger'] ); ?>" placeholder="<?php echo esc_attr( get_option( 'admin_email' ) ); ?>" aria-describedby="hgp-empfaenger-hinweis">
							<p class="description" id="hgp-empfaenger-hinweis"><?php esc_html_e( 'Leer: an die Verwaltungs-E-Mail-Adresse der Website. Für zuverlässigen Versand empfiehlt sich ein SMTP-Plugin.', 'hundegesundheit-praxis' ); ?></p>
						</td>
					</tr>
					<tr>
						<th scope="row"><?php esc_html_e( 'Testmodus', 'hundegesundheit-praxis' ); ?></th>
						<td>
							<input type="hidden" name="<?php echo esc_attr( $name ); ?>[testmodus_gesendet]" value="1">
							<label><input type="checkbox" name="<?php echo esc_attr( $name ); ?>[testmodus]" value="1" <?php checked( (bool) $e['testmodus'] ); ?> aria-describedby="hgp-testmodus-hinweis"> <?php esc_html_e( 'Anfragen nur speichern, nicht per E-Mail versenden', 'hundegesundheit-praxis' ); ?></label>
							<p class="description" id="hgp-testmodus-hinweis">
								<?php
								echo $e['testmodus']
									? esc_html__( 'Besucher sehen über dem Formular einen Hinweis auf den Testbetrieb. Testanfragen werden nach 7 Tagen gelöscht.', 'hundegesundheit-praxis' )
									: esc_html__( 'Ihr Formular versendet derzeit echte Anfragen.', 'hundegesundheit-praxis' );
								?>
							</p>
						</td>
					</tr>
					<tr>
						<th scope="row"><label for="hgp-loeschfrist"><?php esc_html_e( 'Automatisch löschen', 'hundegesundheit-praxis' ); ?></label></th>
						<td>
							<select name="<?php echo esc_attr( $name ); ?>[loeschfrist_umfang]" aria-label="<?php esc_attr_e( 'Welche Anfragen', 'hundegesundheit-praxis' ); ?>">
								<option value="erledigt" <?php selected( $e['loeschfrist_umfang'], 'erledigt' ); ?>><?php esc_html_e( 'Erledigte Anfragen', 'hundegesundheit-praxis' ); ?></option>
								<option value="alle" <?php selected( $e['loeschfrist_umfang'], 'alle' ); ?>><?php esc_html_e( 'Alle Anfragen', 'hundegesundheit-praxis' ); ?></option>
							</select>
							<?php esc_html_e( 'nach', 'hundegesundheit-praxis' ); ?>
							<input type="number" min="0" max="3650" class="small-text" id="hgp-loeschfrist" name="<?php echo esc_attr( $name ); ?>[loeschfrist_tage]" value="<?php echo esc_attr( (string) $e['loeschfrist_tage'] ); ?>" aria-describedby="hgp-loeschfrist-hinweis">
							<?php esc_html_e( 'Tagen', 'hundegesundheit-praxis' ); ?>
							<p class="description" id="hgp-loeschfrist-hinweis"><?php esc_html_e( '0 = nicht automatisch löschen. Erledigte Anfragen zählen ab dem Tag, an dem sie als erledigt markiert wurden. Spamverdacht wird nach 30 Tagen gelöscht.', 'hundegesundheit-praxis' ); ?></p>
						</td>
					</tr>
					<tr>
						<th scope="row"><label for="hgp-datenschutz-text"><?php esc_html_e( 'Datenschutzhinweis im Formular', 'hundegesundheit-praxis' ); ?></label></th>
						<td>
							<textarea class="large-text" rows="2" id="hgp-datenschutz-text" name="<?php echo esc_attr( $name ); ?>[datenschutz_text]" placeholder="<?php esc_attr_e( 'Ihre Angaben werden nur verwendet, um Ihre Anfrage zu beantworten.', 'hundegesundheit-praxis' ); ?>"><?php echo esc_textarea( $e['datenschutz_text'] ); ?></textarea>
							<input type="hidden" name="<?php echo esc_attr( $name ); ?>[datenschutz_pflicht_gesendet]" value="1">
							<label><input type="checkbox" name="<?php echo esc_attr( $name ); ?>[datenschutz_pflicht]" value="1" <?php checked( (bool) $e['datenschutz_pflicht'] ); ?>> <?php esc_html_e( 'Als Pflicht-Kontrollkästchen anzeigen', 'hundegesundheit-praxis' ); ?></label>
							<p class="description"><?php esc_html_e( 'Ein Link zur Datenschutzerklärung wird automatisch ergänzt, wenn unter Einstellungen → Datenschutz eine Seite festgelegt ist.', 'hundegesundheit-praxis' ); ?></p>
						</td>
					</tr>
				</table>

				<h2><?php esc_html_e( 'Beim Löschen des Plugins', 'hundegesundheit-praxis' ); ?></h2>
				<table class="form-table" role="presentation">
					<tr>
						<th scope="row"><?php esc_html_e( 'Daten', 'hundegesundheit-praxis' ); ?></th>
						<td>
							<input type="hidden" name="<?php echo esc_attr( $name ); ?>[daten_loeschen_gesendet]" value="1">
							<label><input type="checkbox" name="<?php echo esc_attr( $name ); ?>[daten_loeschen]" value="1" aria-describedby="hgp-daten-loeschen-hinweis" <?php checked( (bool) $e['daten_loeschen'] ); ?>> <?php esc_html_e( 'Alle Daten des Plugins beim Löschen endgültig entfernen', 'hundegesundheit-praxis' ); ?></label>
							<p class="description" id="hgp-daten-loeschen-hinweis"><?php esc_html_e( 'Betrifft Angebote, Kurse, Galerien, Anfragen, deren Kategorien, die Rolle „Praxisteam“ und diese Einstellungen. Seiten, Beiträge und Bilder der Mediathek bleiben erhalten. Ohne Haken bleiben alle Daten erhalten; Deaktivieren löscht nie etwas.', 'hundegesundheit-praxis' ); ?></p>
						</td>
					</tr>
				</table>

				<?php submit_button( __( 'Einstellungen speichern', 'hundegesundheit-praxis' ) ); ?>
			</form>

			<h2><?php esc_html_e( 'Was Besucher derzeit sehen', 'hundegesundheit-praxis' ); ?></h2>
			<?php self::zusammenfassung(); ?>
		</div>
		<?php
	}

	/**
	 * Beschriftungen der Arbeitsweisen.
	 *
	 * @return array<string, string>
	 */
	public static function arbeitsweisen(): array {
		return array(
			'noch_offen'             => __( 'Noch offen (keine Orte nennen)', 'hundegesundheit-praxis' ),
			'praxis'                 => __( 'In der Praxis', 'hundegesundheit-praxis' ),
			'hausbesuche'            => __( 'Hausbesuche', 'hundegesundheit-praxis' ),
			'praxis_und_hausbesuche' => __( 'Praxis und Hausbesuche', 'hundegesundheit-praxis' ),
		);
	}

	/**
	 * Kurze Übersicht der tatsächlich ausgegebenen Angaben.
	 */
	private static function zusammenfassung(): void {
		$werte  = Bindings::kontakt_werte();
		$seiten = Bindings::seiten_werte();
		$zeilen = array(
			__( 'Telefon', 'hundegesundheit-praxis' )     => $werte['telefon'],
			__( 'E-Mail', 'hundegesundheit-praxis' )      => $werte['email'],
			__( 'Praxisadresse', 'hundegesundheit-praxis' ) => $werte['adresse'],
			__( 'Einsatzgebiet', 'hundegesundheit-praxis' ) => $werte['einsatzgebiet'],
			__( 'Fahrtkosten', 'hundegesundheit-praxis' ) => $werte['fahrtkosten'],
			__( 'Anfrage-Schaltflächen', 'hundegesundheit-praxis' ) => $seiten['kontakt_url'],
		);
		echo '<table class="widefat striped" style="max-width:48rem"><tbody>';
		foreach ( $zeilen as $titel => $wert ) {
			printf(
				'<tr><th scope="row">%1$s</th><td>%2$s</td></tr>',
				esc_html( $titel ),
				'' === $wert ? '<em>' . esc_html__( 'wird nicht angezeigt', 'hundegesundheit-praxis' ) . '</em>' : esc_html( $wert )
			);
		}
		echo '</tbody></table>';
	}
}
