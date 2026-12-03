<?php
/**
 * Router für den PHP-Entwicklungsserver (nur lokal).
 *
 * Der eingebaute Server liefert keine statischen Dateien aus, deren Symlink-Ziel außerhalb des
 * Dokumentenstamms liegt (Theme und Plugin sind aus dem Repository verlinkt). Diese Dateien werden
 * hier direkt ausgeliefert; alles andere läuft wie bei „wp server“ über WordPress.
 *
 * @package Hundegesundheit
 */

$hgt_pfad = rawurldecode( (string) parse_url( $_SERVER['REQUEST_URI'], PHP_URL_PATH ) );
$hgt_datei = $_SERVER['DOCUMENT_ROOT'] . $hgt_pfad;

if ( ! str_contains( $hgt_pfad, '..' ) && is_file( $hgt_datei ) && ! str_ends_with( $hgt_datei, '.php' ) ) {
	$hgt_typen = array(
		'css'   => 'text/css; charset=utf-8',
		'js'    => 'text/javascript; charset=utf-8',
		'mjs'   => 'text/javascript; charset=utf-8',
		'json'  => 'application/json',
		'woff2' => 'font/woff2',
		'svg'   => 'image/svg+xml',
		'png'   => 'image/png',
		'jpg'   => 'image/jpeg',
		'jpeg'  => 'image/jpeg',
		'webp'  => 'image/webp',
		'avif'  => 'image/avif',
		'gif'   => 'image/gif',
		'ico'   => 'image/x-icon',
		'txt'   => 'text/plain; charset=utf-8',
	);
	$hgt_endung = strtolower( pathinfo( $hgt_datei, PATHINFO_EXTENSION ) );
	if ( isset( $hgt_typen[ $hgt_endung ] ) ) {
		header( 'Content-Type: ' . $hgt_typen[ $hgt_endung ] );
		header( 'Content-Length: ' . filesize( $hgt_datei ) );
		readfile( $hgt_datei );
		return true;
	}
	return false;
}

if ( is_dir( $hgt_datei ) && is_file( rtrim( $hgt_datei, '/' ) . '/index.php' ) ) {
	chdir( rtrim( $hgt_datei, '/' ) );
	require rtrim( $hgt_datei, '/' ) . '/index.php';
	return true;
}
if ( str_ends_with( $hgt_pfad, '.php' ) && is_file( $hgt_datei ) ) {
	chdir( dirname( $hgt_datei ) );
	$_SERVER['SCRIPT_NAME']     = $hgt_pfad;
	$_SERVER['SCRIPT_FILENAME'] = $hgt_datei;
	$_SERVER['PHP_SELF']        = $hgt_pfad;
	require $hgt_datei;
	return true;
}

chdir( $_SERVER['DOCUMENT_ROOT'] );
$_SERVER['SCRIPT_NAME']     = '/index.php';
$_SERVER['SCRIPT_FILENAME'] = $_SERVER['DOCUMENT_ROOT'] . '/index.php';
$_SERVER['PHP_SELF']        = '/index.php';
require $_SERVER['DOCUMENT_ROOT'] . '/index.php';
