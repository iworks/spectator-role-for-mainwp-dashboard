<?php

/**
 * PHPUnit bootstrap file.
 *
 * @package spectator_role_for_mainwp_dashboard
 */

$_tests_dir = getenv( 'WP_TESTS_DIR' );

if ( ! $_tests_dir ) {
	$_tests_dir = rtrim( sys_get_temp_dir(), '/\\' ) . '/wordpress-tests-lib';
}


// Forward custom PHPUnit Polyfills configuration to PHPUnit bootstrap file.
$_phpunit_polyfills_path = getenv( 'WP_TESTS_PHPUNIT_POLYFILLS_PATH' );
if ( false !== $_phpunit_polyfills_path ) {
	define( 'WP_TESTS_PHPUNIT_POLYFILLS_PATH', $_phpunit_polyfills_path );
}


if ( ! file_exists( "{$_tests_dir}/includes/functions.php" ) ) {
	echo "Could not find {$_tests_dir}/includes/functions.php, have you run bin/install-wp-tests.sh ?" . PHP_EOL; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
	exit( 1 );
}

// Give access to tests_add_filter() function.
require_once "{$_tests_dir}/includes/functions.php";

/**
 * Manually load the plugin being tested.
 */
function _manually_load_plugin() {
	require dirname( dirname( dirname( __FILE__ ) ) ) . '/spectator-role-for-mainwp-dashboard.php';
}

/**
 * Point the test uploads directory at a private temp folder.
 *
 * The real uploads directory can contain directories owned by the web
 * server user (e.g. MainWP private keys) that the test user cannot read,
 * which breaks the test suite's uploads scanning.
 */
function _use_temp_uploads_dir( $dirs ) {
	$basedir = rtrim( sys_get_temp_dir(), '/\\' ) . '/wp-tests-uploads';
	if ( ! is_dir( $basedir ) ) {
		mkdir( $basedir, 0777, true );
	}
	$dirs['path']    = $basedir;
	$dirs['basedir'] = $basedir;
	return $dirs;
}
tests_add_filter( 'upload_dir', '_use_temp_uploads_dir' );

tests_add_filter( 'muplugins_loaded', '_manually_load_plugin' );

// Start up the WP testing environment.
require "{$_tests_dir}/includes/bootstrap.php";
