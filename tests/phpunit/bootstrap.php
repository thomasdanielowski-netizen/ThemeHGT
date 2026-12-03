<?php
/**
 * PHPUnit-Bootstrap: lädt die WordPress-Testumgebung mit Theme und Plugin aus dem Repository.
 *
 * @package Hundegesundheit
 */

$hgt_wurzel = dirname( __DIR__, 2 );
require_once $hgt_wurzel . '/vendor/yoast/phpunit-polyfills/phpunitpolyfills-autoload.php';
putenv( 'WP_PHPUNIT__TESTS_CONFIG=' . __DIR__ . '/wp-tests-config.php' );

$hgt_tests = $hgt_wurzel . '/vendor/wp-phpunit/wp-phpunit';
require_once $hgt_tests . '/includes/functions.php';

tests_add_filter(
	'muplugins_loaded',
	static function () use ( $hgt_wurzel ) {
		require $hgt_wurzel . '/plugin/hundegesundheit-praxis/hundegesundheit-praxis.php';
	}
);

// Theme aus dem Repository verwenden.
tests_add_filter(
	'setup_theme',
	static function () use ( $hgt_wurzel ) {
		register_theme_directory( $hgt_wurzel . '/theme' );
		search_theme_directories( true );
	}
);
tests_add_filter( 'pre_option_template', static fn() => 'hundegesundheit' );
tests_add_filter( 'pre_option_stylesheet', static fn() => 'hundegesundheit' );

require $hgt_tests . '/includes/bootstrap.php';
