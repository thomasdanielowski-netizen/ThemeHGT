<?php
/**
 * Testkonfiguration (Datenbank „wptests“ wird bei jedem Lauf geleert).
 *
 * Pfad zu WordPress über HGT_WP_PFAD (Standard: lokale Entwicklungsinstallation 7.1).
 *
 * @package Hundegesundheit
 */

define( 'ABSPATH', rtrim( getenv( 'HGT_WP_PFAD' ) ? getenv( 'HGT_WP_PFAD' ) : '/home/user/wp-dev/wp71', '/' ) . '/' );
define( 'WP_DEFAULT_THEME', 'hundegesundheit' );
define( 'WP_DEBUG', true );

define( 'DB_NAME', getenv( 'HGT_DB_NAME' ) ? getenv( 'HGT_DB_NAME' ) : 'wptests' );
define( 'DB_USER', getenv( 'HGT_DB_USER' ) ? getenv( 'HGT_DB_USER' ) : 'wp' );
define( 'DB_PASSWORD', getenv( 'HGT_DB_PASSWORD' ) !== false ? getenv( 'HGT_DB_PASSWORD' ) : 'wp' );
define( 'DB_HOST', getenv( 'HGT_DB_HOST' ) ? getenv( 'HGT_DB_HOST' ) : 'localhost' );
define( 'DB_CHARSET', 'utf8mb4' );
define( 'DB_COLLATE', '' );

$table_prefix = 'wptests_'; // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited

define( 'WP_TESTS_DOMAIN', 'example.org' );
define( 'WP_TESTS_EMAIL', 'admin@example.org' );
define( 'WP_TESTS_TITLE', 'Hundegesundheit Tests' );
define( 'WP_PHP_BINARY', 'php' );
define( 'WPLANG', '' );
