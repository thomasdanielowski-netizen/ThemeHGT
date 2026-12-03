<?php
/**
 * Einrichtungsassistent „Praxis → Einrichtung“.
 *
 * Schritte: Design, Name/Logo/Farben, Kontakt/Arbeitsweise, Anfragen/Testmodus, Beispielinhalte.
 * Jeder Schritt speichert für sich, lässt sich überspringen und jederzeit wiederholen.
 * Gestaltung (Design, Farben) läuft über die Schnittstelle des Themes „Hundegesundheit“ in die
 * globalen Stile – mit Konfliktschutz. Bei anderen Themes entfallen diese Teile.
 *
 * @package Hundegesundheit\Praxis
 */

namespace Hundegesundheit\Praxis;

defined( 'ABSPATH' ) || exit;

/**
 * Einrichtungsassistent.
 */
final class Assistent {

	public const SEITE = 'hgp-einrichtung';

	/**
	 * Hooks registrieren.
	 */
	public static function registrieren(): void {
		add_action( 'admin_menu', array( self::class, 'menue' ), 11 );
		add_action( 'admin_post_hgp_einrichtung', array( self::class, 'speichern' ) );
		add_action( 'admin_notices', array( self::class, 'hinweis' ) );
		add_action( 'admin_enqueue_scripts', array( self::class, 'skripte' ) );
	}

	/**
	 * Unterseite „Einrichtung“.
	 */
	public static function menue(): void {
		add_submenu_page( Anfrage_Verwaltung::SEITE, __( 'Einrichtung', 'hundegesundheit-praxis' ), __( 'Einrichtung', 'hundegesundheit-praxis' ), 'manage_options', self::SEITE, array( self::class, 'seite' ) );
	}

	/**
	 * Medienauswahl für das Logo.
	 *
	 * @param string $seite Hook der Seite.
	 */
	public static function skripte( string $seite ): void {
		if ( ! str_contains( $seite, self::SEITE ) ) {
			return;
		}
		wp_enqueue_media();
		wp_enqueue_script( 'hgp-assistent', HGP_URL . 'assets/js/assistent.js', array(), HGP_VERSION, true );
	}

	/**
	 * Hinweis, solange die Einrichtung noch nicht durchlaufen wurde.
	 */
	public static function hinweis(): void {
		$bildschirm = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
		// Solange das Angebot der Beispielinhalte erscheint, verweist dieses bereits auf die Einrichtung.
		if ( ! current_user_can( 'manage_options' ) || get_option( 'hgp_einrichtung_erledigt' ) || Beispiel_Angebot::offen() || ! $bildschirm || ! in_array( $bildschirm->id, array( 'dashboard', 'plugins' ), true ) ) {
			return;
		}
		printf(
			'<div class="notice notice-info"><p><strong>%1$s</strong> %2$s <a class="button button-primary" href="%3$s">%4$s</a></p></div>',
			esc_html__( 'Hundegesundheit Praxis:', 'hundegesundheit-praxis' ),
			esc_html__( 'In wenigen Schritten zu Design, Kontaktdaten und Beispielinhalten.', 'hundegesundheit-praxis' ),
			esc_url( admin_url( 'admin.php?page=' . self::SEITE ) ),
			esc_html__( 'Einrichtung starten', 'hundegesundheit-praxis' )
		);
	}

	/**
	 * Verfügbare Schritte (Gestaltungsschritte nur mit passendem Theme).
	 *
	 * @return array<string, string>
	 */
	public static function schritte(): array {
		$schritte = array();
		if ( apply_filters( 'hgt_designs', array() ) ) {
			$schritte['design'] = __( 'Design', 'hundegesundheit-praxis' );
		}
		$schritte['marke']    = has_filter( 'hgt_farben' ) ? __( 'Name, Logo und Farben', 'hundegesundheit-praxis' ) : __( 'Name und Logo', 'hundegesundheit-praxis' );
		$schritte['kontakt']  = __( 'Kontakt und Arbeitsweise', 'hundegesundheit-praxis' );
		$schritte['anfragen'] = __( 'Anfragen und Testmodus', 'hundegesundheit-praxis' );
		$schritte['inhalte']  = __( 'Beispielinhalte', 'hundegesundheit-praxis' );
		$schritte['fertig']   = __( 'Fertig', 'hundegesundheit-praxis' );
		return $schritte;
	}

	/**
	 * Schritt nach dem angegebenen.
	 *
	 * @param string $schritt Schritt.
	 */
	private static function naechster( string $schritt ): string {
		$liste = array_keys( self::schritte() );
		$pos   = array_search( $schritt, $liste, true );
		return false === $pos ? $liste[0] : ( $liste[ $pos + 1 ] ?? 'fertig' );
	}

	/**
	 * Testmodus vorauswählen? Bei frischer Installation ja, sonst nur, wenn er bereits aktiv ist.
	 */
	public static function testmodus_vorschlag(): bool {
		if ( Einstellungen::wert( 'testmodus' ) ) {
			return true;
		}
		return ! get_option( 'hgp_testmodus_entschieden' ) && Anfrage_Typ::ist_frische_installation();
	}

	/**
	 * Seite ausgeben.
	 */
	public static function seite(): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
		$schritte = self::schritte();
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- nur Anzeige.
		$schritt = isset( $_GET['schritt'] ) ? sanitize_key( wp_unslash( $_GET['schritt'] ) ) : array_key_first( $schritte );
		if ( ! isset( $schritte[ $schritt ] ) ) {
			$schritt = (string) array_key_first( $schritte );
		}
		$meldung = get_transient( 'hgp_einrichtung_meldung_' . get_current_user_id() );
		delete_transient( 'hgp_einrichtung_meldung_' . get_current_user_id() );
		?>
		<div class="wrap hgp-assistent">
			<h1><?php esc_html_e( 'Einrichtung', 'hundegesundheit-praxis' ); ?></h1>
			<nav aria-label="<?php esc_attr_e( 'Schritte der Einrichtung', 'hundegesundheit-praxis' ); ?>">
				<ol class="hgp-assistent__schritte">
					<?php foreach ( $schritte as $slug => $titel ) : ?>
						<li>
							<a href="<?php echo esc_url( admin_url( 'admin.php?page=' . self::SEITE . '&schritt=' . $slug ) ); ?>"<?php echo $slug === $schritt ? ' aria-current="step"' : ''; ?>><?php echo esc_html( $titel ); ?></a>
						</li>
					<?php endforeach; ?>
				</ol>
			</nav>
			<?php if ( is_array( $meldung ) ) : ?>
				<div class="notice notice-<?php echo esc_attr( $meldung['art'] ); ?>" role="status">
					<?php foreach ( (array) $meldung['texte'] as $text ) : ?>
						<p><?php echo esc_html( $text ); ?></p>
					<?php endforeach; ?>
				</div>
			<?php endif; ?>

			<h2><?php echo esc_html( $schritte[ $schritt ] ); ?></h2>
			<?php if ( 'fertig' === $schritt ) : ?>
				<?php self::fertig(); ?>
			<?php else : ?>
				<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
					<input type="hidden" name="action" value="hgp_einrichtung">
					<input type="hidden" name="schritt" value="<?php echo esc_attr( $schritt ); ?>">
					<?php wp_nonce_field( 'hgp_einrichtung_' . $schritt ); ?>
					<?php
					switch ( $schritt ) {
						case 'design':
							self::schritt_design();
							break;
						case 'marke':
							self::schritt_marke();
							break;
						case 'kontakt':
							self::schritt_kontakt();
							break;
						case 'anfragen':
							self::schritt_anfragen();
							break;
						case 'inhalte':
							self::schritt_inhalte();
							break;
					}
					?>
					<p class="submit">
						<button type="submit" name="weiter" value="1" class="button button-primary"><?php esc_html_e( 'Speichern und weiter', 'hundegesundheit-praxis' ); ?></button>
						<a class="button" href="<?php echo esc_url( admin_url( 'admin.php?page=' . self::SEITE . '&schritt=' . self::naechster( $schritt ) ) ); ?>"><?php esc_html_e( 'Überspringen', 'hundegesundheit-praxis' ); ?></a>
					</p>
				</form>
			<?php endif; ?>
		</div>
		<style>
			.hgp-assistent__schritte { display: flex; flex-wrap: wrap; gap: 0.5rem 1.5rem; margin: 1rem 0 1.5rem; padding: 0; list-style: none; counter-reset: schritt; }
			.hgp-assistent__schritte li { counter-increment: schritt; }
			.hgp-assistent__schritte li::before { content: counter(schritt) ". "; }
			.hgp-assistent__schritte [aria-current] { font-weight: 600; text-decoration: none; }
			.hgp-assistent__logo img { display: block; max-width: 220px; height: auto; margin-bottom: 0.5rem; }
			.hgp-assistent__farbe { display: flex; align-items: center; gap: 0.75rem; }
		</style>
		<?php
	}

	/**
	 * Schritt: Design.
	 */
	private static function schritt_design(): void {
		$designs = (array) apply_filters( 'hgt_designs', array() );
		$farben  = (array) apply_filters( 'hgt_farben', array() );
		?>
		<p><?php esc_html_e( 'Das Design bestimmt Farben, Schriften und die Anordnung von Bildern und Text. Inhalte bleiben beim Wechsel unverändert.', 'hundegesundheit-praxis' ); ?></p>
		<input type="hidden" name="kennung" value="<?php echo esc_attr( (string) ( $farben['kennung'] ?? '' ) ); ?>">
		<fieldset>
			<legend class="screen-reader-text"><?php esc_html_e( 'Design wählen', 'hundegesundheit-praxis' ); ?></legend>
			<?php foreach ( $designs as $design ) : ?>
				<p>
					<label>
						<input type="radio" name="design" value="<?php echo esc_attr( $design['slug'] ); ?>" <?php checked( ! empty( $design['aktiv'] ) ); ?>>
						<strong><?php echo esc_html( $design['titel'] ); ?></strong>
						<?php if ( ! empty( $design['aktiv'] ) ) : ?>
							<em>(<?php esc_html_e( 'aktiv', 'hundegesundheit-praxis' ); ?>)</em>
						<?php endif; ?>
					</label>
					<?php if ( '' !== $design['beschreibung'] ) : ?>
						<br><span class="description"><?php echo esc_html( $design['beschreibung'] ); ?></span>
					<?php endif; ?>
					<?php if ( ! empty( $design['gespeicherte_farben'] ) ) : ?>
						<br><span class="description"><?php esc_html_e( 'Für dieses Design sind angepasste Farben gespeichert.', 'hundegesundheit-praxis' ); ?></span>
					<?php endif; ?>
				</p>
			<?php endforeach; ?>
			<?php if ( array_filter( array_column( $designs, 'gespeicherte_farben' ) ) ) : ?>
				<p>
					<label>
						<input type="checkbox" name="gespeicherte_farben" value="1" checked>
						<?php esc_html_e( 'Meine gespeicherten Farben für dieses Design verwenden', 'hundegesundheit-praxis' ); ?>
					</label>
					<br><span class="description"><?php esc_html_e( 'Beim Wechsel merkt sich das Theme Ihre angepassten Farben je Design. Ohne Haken gelten die Vorlagenfarben.', 'hundegesundheit-praxis' ); ?></span>
				</p>
			<?php endif; ?>
		</fieldset>
		<?php
	}

	/**
	 * Schritt: Name, Logo, Farben.
	 */
	private static function schritt_marke(): void {
		$logo   = (int) get_option( 'site_logo' );
		$farben = (array) apply_filters( 'hgt_farben', array() );
		?>
		<table class="form-table" role="presentation">
			<tr>
				<th scope="row"><label for="hgp-name"><?php esc_html_e( 'Name der Website', 'hundegesundheit-praxis' ); ?></label></th>
				<td><input type="text" class="regular-text" id="hgp-name" name="name" value="<?php echo esc_attr( get_option( 'blogname' ) ); ?>" required></td>
			</tr>
			<tr>
				<th scope="row"><label for="hgp-untertitel"><?php esc_html_e( 'Untertitel', 'hundegesundheit-praxis' ); ?></label></th>
				<td><input type="text" class="large-text" id="hgp-untertitel" name="untertitel" value="<?php echo esc_attr( get_option( 'blogdescription' ) ); ?>">
				<p class="description"><?php esc_html_e( 'Ein kurzer Satz, z. B. „Bewegung, Ernährung und Wohlbefinden für Ihren Hund“.', 'hundegesundheit-praxis' ); ?></p></td>
			</tr>
			<tr>
				<th scope="row"><?php esc_html_e( 'Logo', 'hundegesundheit-praxis' ); ?></th>
				<td class="hgp-assistent__logo" data-hgp-logo>
					<input type="hidden" name="logo" value="<?php echo esc_attr( (string) $logo ); ?>">
					<div data-hgp-logo-vorschau><?php echo $logo ? wp_get_attachment_image( $logo, 'medium' ) : ''; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- von WordPress escaped. ?></div>
					<button type="button" class="button" data-hgp-logo-waehlen><?php esc_html_e( 'Logo wählen', 'hundegesundheit-praxis' ); ?></button>
					<button type="button" class="button-link button-link-delete" data-hgp-logo-entfernen<?php echo $logo ? '' : ' hidden'; ?>><?php esc_html_e( 'Logo entfernen', 'hundegesundheit-praxis' ); ?></button>
					<p class="description"><?php esc_html_e( 'Ohne Logo erscheint der Name der Website.', 'hundegesundheit-praxis' ); ?></p>
				</td>
			</tr>
		</table>
		<?php if ( ! empty( $farben['farben'] ) ) : ?>
			<h3><?php esc_html_e( 'Farben', 'hundegesundheit-praxis' ); ?></h3>
			<p><?php esc_html_e( 'Die wichtigsten Farben des aktiven Designs. Alle Farben finden Sie auch im Website-Editor unter Stile → Farben.', 'hundegesundheit-praxis' ); ?></p>
			<input type="hidden" name="kennung" value="<?php echo esc_attr( (string) $farben['kennung'] ); ?>">
			<table class="form-table" role="presentation">
				<?php foreach ( $farben['farben'] as $slug => $farbe ) : ?>
					<tr>
						<th scope="row"><label for="hgp-farbe-<?php echo esc_attr( $slug ); ?>"><?php echo esc_html( $farbe['name'] ); ?></label></th>
						<td class="hgp-assistent__farbe">
							<input type="color" id="hgp-farbe-<?php echo esc_attr( $slug ); ?>" name="farben[<?php echo esc_attr( $slug ); ?>]" value="<?php echo esc_attr( strtolower( $farbe['farbe'] ) ); ?>">
							<?php if ( strtolower( $farbe['farbe'] ) !== strtolower( $farbe['vorlage'] ) && '' !== $farbe['vorlage'] ) : ?>
								<span class="description">
									<?php
									/* translators: %s: Farbwert */
									printf( esc_html__( 'Vorlage: %s', 'hundegesundheit-praxis' ), esc_html( $farbe['vorlage'] ) );
									?>
								</span>
							<?php endif; ?>
						</td>
					</tr>
				<?php endforeach; ?>
				<tr>
					<th scope="row"><?php esc_html_e( 'Vorlagenfarben', 'hundegesundheit-praxis' ); ?></th>
					<td><label><input type="checkbox" name="farben_zuruecksetzen" value="1"> <?php esc_html_e( 'Alle Farben auf die Vorlage des Designs zurücksetzen', 'hundegesundheit-praxis' ); ?></label></td>
				</tr>
			</table>
		<?php endif; ?>
		<?php
	}

	/**
	 * Schritt: Kontakt und Arbeitsweise.
	 */
	private static function schritt_kontakt(): void {
		$e = Einstellungen::alle();
		?>
		<table class="form-table" role="presentation">
			<tr>
				<th scope="row"><label for="hgp-telefon"><?php esc_html_e( 'Telefon', 'hundegesundheit-praxis' ); ?></label></th>
				<td><input type="tel" class="regular-text" id="hgp-telefon" name="e[telefon]" value="<?php echo esc_attr( $e['telefon'] ); ?>" autocomplete="tel"></td>
			</tr>
			<tr>
				<th scope="row"><label for="hgp-email"><?php esc_html_e( 'E-Mail-Adresse (öffentlich)', 'hundegesundheit-praxis' ); ?></label></th>
				<td><input type="email" class="regular-text" id="hgp-email" name="e[email]" value="<?php echo esc_attr( $e['email'] ); ?>" autocomplete="email"></td>
			</tr>
			<tr>
				<th scope="row"><?php esc_html_e( 'Wo arbeiten Sie?', 'hundegesundheit-praxis' ); ?></th>
				<td>
					<fieldset>
						<legend class="screen-reader-text"><?php esc_html_e( 'Arbeitsweise', 'hundegesundheit-praxis' ); ?></legend>
						<?php foreach ( Admin_Einstellungen::arbeitsweisen() as $wert => $text ) : ?>
							<label style="display:block;margin-block:0.35em"><input type="radio" name="e[arbeitsweise]" value="<?php echo esc_attr( $wert ); ?>" <?php checked( $e['arbeitsweise'], $wert ); ?>> <?php echo esc_html( $text ); ?></label>
						<?php endforeach; ?>
						<p class="description"><?php esc_html_e( 'Solange „Noch offen“ gewählt ist, nennt die Website keine Orte.', 'hundegesundheit-praxis' ); ?></p>
					</fieldset>
				</td>
			</tr>
			<tr>
				<th scope="row"><label for="hgp-adresse"><?php esc_html_e( 'Praxisadresse', 'hundegesundheit-praxis' ); ?></label></th>
				<td><textarea class="large-text" rows="3" id="hgp-adresse" name="e[praxis_adresse]"><?php echo esc_textarea( $e['praxis_adresse'] ); ?></textarea>
				<p class="description"><?php esc_html_e( 'Nur sichtbar, wenn Sie in einer Praxis arbeiten.', 'hundegesundheit-praxis' ); ?></p></td>
			</tr>
			<tr>
				<th scope="row"><label for="hgp-gebiet"><?php esc_html_e( 'Einsatzgebiet für Hausbesuche', 'hundegesundheit-praxis' ); ?></label></th>
				<td><input type="text" class="large-text" id="hgp-gebiet" name="e[einsatzgebiet]" value="<?php echo esc_attr( $e['einsatzgebiet'] ); ?>">
				<p class="description"><?php esc_html_e( 'Nur sichtbar, wenn Sie Hausbesuche anbieten.', 'hundegesundheit-praxis' ); ?></p></td>
			</tr>
		</table>
		<?php
	}

	/**
	 * Schritt: Anfragen und Testmodus.
	 */
	private static function schritt_anfragen(): void {
		$e      = Einstellungen::alle();
		$frisch = Anfrage_Typ::ist_frische_installation();
		?>
		<table class="form-table" role="presentation">
			<tr>
				<th scope="row"><label for="hgp-empfaenger"><?php esc_html_e( 'Anfragen senden an', 'hundegesundheit-praxis' ); ?></label></th>
				<td><input type="email" class="regular-text" id="hgp-empfaenger" name="e[empfaenger]" value="<?php echo esc_attr( $e['empfaenger'] ); ?>" placeholder="<?php echo esc_attr( get_option( 'admin_email' ) ); ?>">
				<p class="description"><?php esc_html_e( 'Leer: an die Verwaltungs-E-Mail-Adresse der Website.', 'hundegesundheit-praxis' ); ?></p></td>
			</tr>
			<tr>
				<th scope="row"><?php esc_html_e( 'Testmodus', 'hundegesundheit-praxis' ); ?></th>
				<td>
					<input type="hidden" name="e[testmodus_gesendet]" value="1">
					<label><input type="checkbox" name="e[testmodus]" value="1" <?php checked( self::testmodus_vorschlag() ); ?> aria-describedby="hgp-testmodus-erklaerung"> <?php esc_html_e( 'Anfragen nur speichern, nicht per E-Mail versenden', 'hundegesundheit-praxis' ); ?></label>
					<p class="description" id="hgp-testmodus-erklaerung">
						<?php
						if ( Einstellungen::wert( 'testmodus' ) ) {
							esc_html_e( 'Der Testmodus ist derzeit aktiv. Besucher sehen über dem Formular einen Hinweis auf den Testbetrieb.', 'hundegesundheit-praxis' );
						} elseif ( $frisch ) {
							esc_html_e( 'Empfohlen, solange Ihre Website noch im Aufbau ist. Besucher sehen über dem Formular einen Hinweis auf den Testbetrieb.', 'hundegesundheit-praxis' );
						} else {
							echo '<strong>' . esc_html__( 'Ihr Formular versendet derzeit echte Anfragen.', 'hundegesundheit-praxis' ) . '</strong> ' . esc_html__( 'Aktivieren Sie den Testmodus nur, wenn Sie das ausdrücklich möchten.', 'hundegesundheit-praxis' );
						}
						?>
					</p>
				</td>
			</tr>
		</table>
		<?php
	}

	/**
	 * Schritt: Beispielinhalte.
	 */
	private static function schritt_inhalte(): void {
		$status          = Demo_Verwaltung::status();
		$fehlend         = count( array_filter( $status, static fn( $z ) => 'fehlt' === $z['status'] ) );
		$gesamt          = count( $status );
		$startseite_frei = ! ( 'page' === get_option( 'show_on_front' ) && get_option( 'page_on_front' ) );
		?>
		<p><?php esc_html_e( 'Beispielinhalte zeigen, wie die Website gefüllt aussieht: Seiten, Angebote, Kurse, eine Galerie und Beispielartikel – mit gemeinfreien Fotos. Vorhandene Inhalte werden nie überschrieben.', 'hundegesundheit-praxis' ); ?></p>
		<p>
			<?php
			/* translators: 1: vorhandene, 2: gesamt */
			printf( esc_html__( 'Vorhanden: %1$d von %2$d Beispielelementen.', 'hundegesundheit-praxis' ), (int) ( $gesamt - $fehlend ), (int) $gesamt );
			?>
			<a href="<?php echo esc_url( admin_url( 'admin.php?page=' . Demo_Verwaltung::SEITE ) ); ?>"><?php esc_html_e( 'Einzeln ansehen', 'hundegesundheit-praxis' ); ?></a>
		</p>
		<?php if ( $fehlend > 0 ) : ?>
			<p><label><input type="checkbox" name="importieren" value="1" checked> <?php esc_html_e( 'Fehlende Beispielinhalte jetzt anlegen', 'hundegesundheit-praxis' ); ?></label></p>
			<p>
				<label><input type="checkbox" name="startseite" value="1" <?php checked( $startseite_frei ); ?> <?php disabled( ! $startseite_frei ); ?>> <?php esc_html_e( 'Beispiel-Startseite als Startseite festlegen', 'hundegesundheit-praxis' ); ?></label>
				<?php if ( ! $startseite_frei ) : ?>
					<br><span class="description"><?php esc_html_e( 'Es ist bereits eine Startseite festgelegt – sie bleibt unverändert.', 'hundegesundheit-praxis' ); ?></span>
				<?php endif; ?>
			</p>
		<?php else : ?>
			<p><?php esc_html_e( 'Alle Beispielinhalte sind vorhanden.', 'hundegesundheit-praxis' ); ?></p>
		<?php endif; ?>
		<p class="description"><?php esc_html_e( 'Der Import ändert den Testmodus nicht. Beispielangebote „Physiotherapie“ und „Tierheilpraktik“ sowie die Beispielartikel bleiben Entwürfe.', 'hundegesundheit-praxis' ); ?></p>
		<?php
	}

	/**
	 * Abschluss mit Wegweisern.
	 */
	private static function fertig(): void {
		update_option( 'hgp_einrichtung_erledigt', time(), false );
		$links = array(
			home_url( '/' ) => __( 'Website ansehen', 'hundegesundheit-praxis' ),
			admin_url( 'edit.php?post_type=' . Angebot_Typ::TYP ) => __( 'Angebote bearbeiten', 'hundegesundheit-praxis' ),
			admin_url( 'admin.php?page=' . Anfrage_Verwaltung::SEITE ) => __( 'Anfragen ansehen', 'hundegesundheit-praxis' ),
			admin_url( 'admin.php?page=' . Admin_Einstellungen::MENUE ) => __( 'Alle Einstellungen', 'hundegesundheit-praxis' ),
			admin_url( 'admin.php?page=' . Demo_Verwaltung::SEITE ) => __( 'Beispielinhalte verwalten', 'hundegesundheit-praxis' ),
		);
		if ( has_filter( 'hgt_farben' ) ) {
			$links[ admin_url( 'themes.php?page=hgt-design' ) ] = __( 'Design & Farben', 'hundegesundheit-praxis' );
		}
		echo '<p>' . esc_html__( 'Die Grundeinrichtung ist abgeschlossen. Sie können jeden Schritt jederzeit wiederholen.', 'hundegesundheit-praxis' ) . '</p><ul class="ul-disc">';
		foreach ( $links as $url => $text ) {
			printf( '<li><a href="%1$s">%2$s</a></li>', esc_url( $url ), esc_html( $text ) );
		}
		echo '</ul>';
		if ( Hinweise::seiten_mit_platzhalter() ) {
			echo '<div class="notice notice-warning inline"><p>' . esc_html__( 'Bitte ersetzen Sie die Platzhalter in Impressum und Datenschutzerklärung durch geprüfte Texte, bevor Sie die Website veröffentlichen.', 'hundegesundheit-praxis' ) . '</p></div>';
		}
	}

	/**
	 * Formular eines Schritts verarbeiten.
	 */
	public static function speichern(): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'Sie dürfen die Einrichtung nicht ändern.', 'hundegesundheit-praxis' ), 403 );
		}
		$schritt = isset( $_POST['schritt'] ) ? sanitize_key( wp_unslash( $_POST['schritt'] ) ) : '';
		check_admin_referer( 'hgp_einrichtung_' . $schritt );
		$kennung = isset( $_POST['kennung'] ) ? sanitize_text_field( wp_unslash( $_POST['kennung'] ) ) : '';
		$texte   = array();
		$art     = 'success';
		$weiter  = true;

		switch ( $schritt ) {
			case 'design':
				$design   = isset( $_POST['design'] ) ? sanitize_key( wp_unslash( $_POST['design'] ) ) : '';
				$aktiv    = array_column( (array) apply_filters( 'hgt_designs', array() ), 'aktiv', 'slug' );
				$ergebnis = true;
				if ( '' !== $design && empty( $aktiv[ $design ] ) ) {
					$ergebnis = apply_filters( 'hgt_design_anwenden', null, $design, $kennung, ! empty( $_POST['gespeicherte_farben'] ) );
				}
				[ $art, $texte, $weiter ] = self::ergebnis( $ergebnis, __( 'Design gespeichert.', 'hundegesundheit-praxis' ) );
				break;

			case 'marke':
				update_option( 'blogname', sanitize_text_field( wp_unslash( $_POST['name'] ?? '' ) ) );
				update_option( 'blogdescription', sanitize_text_field( wp_unslash( $_POST['untertitel'] ?? '' ) ) );
				$logo = absint( $_POST['logo'] ?? 0 );
				if ( $logo && wp_attachment_is_image( $logo ) ) {
					update_option( 'site_logo', $logo );
				} elseif ( ! $logo ) {
					delete_option( 'site_logo' );
				}
				$ergebnis = true;
				if ( has_filter( 'hgt_farben_speichern' ) ) {
					if ( ! empty( $_POST['farben_zuruecksetzen'] ) ) {
						$ergebnis = apply_filters( 'hgt_farben_zuruecksetzen', null, $kennung );
					} elseif ( isset( $_POST['farben'] ) && is_array( $_POST['farben'] ) ) {
						$farben   = array_map( 'sanitize_hex_color', array_map( 'sanitize_text_field', wp_unslash( $_POST['farben'] ) ) );
						$ergebnis = apply_filters( 'hgt_farben_speichern', null, array_filter( $farben ), $kennung );
					}
				}
				[ $art, $texte, $weiter ] = self::ergebnis( $ergebnis, __( 'Name, Logo und Farben gespeichert.', 'hundegesundheit-praxis' ) );
				$hinweise                 = (array) apply_filters( 'hgt_farb_hinweise', array(), array() );
				if ( true === $ergebnis && $hinweise ) {
					$art    = 'warning';
					$texte  = array_merge( $texte, array( __( 'Bitte prüfen Sie die Lesbarkeit:', 'hundegesundheit-praxis' ) ), $hinweise );
					$weiter = false;
				}
				break;

			case 'kontakt':
			case 'anfragen':
				$eingabe = isset( $_POST['e'] ) && is_array( $_POST['e'] ) ? map_deep( wp_unslash( $_POST['e'] ), 'sanitize_textarea_field' ) : array();
				update_option( Einstellungen::OPTION, $eingabe );
				if ( 'anfragen' === $schritt ) {
					update_option( 'hgp_testmodus_entschieden', 1, false );
				}
				$texte = array( __( 'Gespeichert.', 'hundegesundheit-praxis' ) );
				break;

			case 'inhalte':
				if ( ! empty( $_POST['importieren'] ) ) {
					$bericht = ( new Demo_Import() )->importieren( array( 'startseite_setzen' => ! empty( $_POST['startseite'] ) ) );
					/* translators: 1: erstellt, 2: übersprungen */
					$texte = array( sprintf( __( 'Beispielinhalte: %1$d angelegt, %2$d bereits vorhanden.', 'hundegesundheit-praxis' ), count( $bericht['erstellt'] ), count( $bericht['uebersprungen'] ) ) );
					if ( $bericht['fehler'] ) {
						$art   = 'warning';
						$texte = array_merge( $texte, $bericht['fehler'] );
					}
				}
				break;
		}

		set_transient(
			'hgp_einrichtung_meldung_' . get_current_user_id(),
			array(
				'art'   => $art,
				'texte' => $texte,
			),
			MINUTE_IN_SECONDS * 10
		);
		wp_safe_redirect( admin_url( 'admin.php?page=' . self::SEITE . '&schritt=' . ( $weiter ? self::naechster( $schritt ) : $schritt ) ) );
		exit;
	}

	/**
	 * Ergebnis einer Gestaltungsänderung in Meldung übersetzen.
	 *
	 * @param mixed  $ergebnis true|WP_Error.
	 * @param string $erfolg   Erfolgstext.
	 * @return array{0: string, 1: string[], 2: bool}
	 */
	private static function ergebnis( $ergebnis, string $erfolg ): array {
		if ( is_wp_error( $ergebnis ) ) {
			$texte = array( $ergebnis->get_error_message() );
			if ( 'hgt_konflikt' === $ergebnis->get_error_code() ) {
				$texte[] = __( 'Ihre Eingabe wurde nicht gespeichert, damit nichts unbemerkt überschrieben wird. Prüfen Sie den aktuellen Stand und speichern Sie erneut.', 'hundegesundheit-praxis' );
			}
			return array( 'error', $texte, false );
		}
		return array( 'success', array( $erfolg ), true );
	}
}
