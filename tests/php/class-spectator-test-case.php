<?php
/**
 * Shared base for plugin test cases.
 *
 * Caches list-table instances across test classes, because the plugin
 * registers icon collections in the table constructors and WordPress
 * flags a second registration as incorrect usage.
 *
 * @package spectator_role_for_mainwp_dashboard
 */

/**
 * Base test case with shared list-table instances and helpers.
 */
abstract class Spectator_TestCase extends WP_UnitTestCase {

	/**
	 * Shared table instances, keyed by class name.
	 *
	 * @var array<string,object>
	 */
	private static array $tables = array();

	/**
	 * Create the mock MainWP tables.
	 */
	public function set_up() {
		parent::set_up();
		global $wpdb;

		$charset = $wpdb->get_charset_collate();
		$wpdb->query(
			"CREATE TABLE IF NOT EXISTS {$wpdb->prefix}mainwp_wp (
				id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
				name text NOT NULL,
				url text NOT NULL,
				PRIMARY KEY  (id)
			) {$charset}"
		);
		$wpdb->query(
			"CREATE TABLE IF NOT EXISTS {$wpdb->prefix}mainwp_wp_options (
				wpid bigint(20) unsigned NOT NULL,
				name varchar(190) NOT NULL DEFAULT '',
				value longtext,
				PRIMARY KEY  (wpid, name)
			) {$charset}"
		);
		$wpdb->query(
			"CREATE TABLE IF NOT EXISTS {$wpdb->prefix}mainwp_group (
				id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
				name text NOT NULL,
				PRIMARY KEY  (id)
			) {$charset}"
		);
		$wpdb->query(
			"CREATE TABLE IF NOT EXISTS {$wpdb->prefix}mainwp_wp_group (
				wpid bigint(20) unsigned NOT NULL,
				groupid bigint(20) unsigned NOT NULL,
				PRIMARY KEY  (wpid, groupid)
			) {$charset}"
		);
	}

	/**
	 * Drop the mock MainWP tables and reset request state.
	 */
	public function tear_down() {
		global $wpdb;
		$wpdb->query( "DROP TABLE IF EXISTS {$wpdb->prefix}mainwp_wp" );
		$wpdb->query( "DROP TABLE IF EXISTS {$wpdb->prefix}mainwp_wp_options" );
		$wpdb->query( "DROP TABLE IF EXISTS {$wpdb->prefix}mainwp_group" );
		$wpdb->query( "DROP TABLE IF EXISTS {$wpdb->prefix}mainwp_wp_group" );
		$_REQUEST = array();
		parent::tear_down();
	}

	/**
	 * Get (or create) a shared table instance by class name.
	 *
	 * @param string $class Class name.
	 * @return object Table instance.
	 */
	protected function table( string $class ): object {
		if ( ! isset( self::$tables[ $class ] ) ) {
			self::$tables[ $class ] = new $class();
		}
		return self::$tables[ $class ];
	}

	/**
	 * Invoke a private or protected method.
	 *
	 * @param object $object Object instance.
	 * @param string $method Method name.
	 * @param array  $args   Method arguments.
	 * @return mixed Method result.
	 */
	protected function invoke( $object, string $method, array $args = array() ) {
		$reflection = new ReflectionMethod( $object, $method );
		return $reflection->invoke( $object, ...$args );
	}
}
