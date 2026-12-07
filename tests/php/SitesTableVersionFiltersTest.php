<?php

require_once __DIR__ . '/class-spectator-test-case.php';
/**
 * Tests for the sites list table version filters.
 *
 * @package spectator_role_for_mainwp_dashboard
 */

require_once dirname( __DIR__, 2 ) . '/includes/iworks/spectator-role-for-mainwp-dashboard/class-iworks-spectator-role-for-mainwp-dashboard-sites-table.php';

/**
 * Test the WP/PHP/DB version filters of the sites table.
 */
class SitesTableVersionFiltersTest extends Spectator_TestCase {

	/**
	 * Sites table instance.
	 *
	 * @var iworks_spectator_role_for_mainwp_dashboard_sites_table
	 */
	private $table;

	/**
	 * Create the MainWP tables and seed site_info data.
	 */
	public function set_up() {
		parent::set_up();
		global $wpdb;

		$wpdb->insert( "{$wpdb->prefix}mainwp_wp", array( 'name' => 'Site A', 'url' => 'https://a.example.com' ) );
		$wpdb->insert( "{$wpdb->prefix}mainwp_wp", array( 'name' => 'Site B', 'url' => 'https://b.example.com' ) );
		$wpdb->insert( "{$wpdb->prefix}mainwp_wp", array( 'name' => 'Site C', 'url' => 'https://c.example.com' ) );

		$site_infos = array(
			1 => array( 'wpversion' => '6.5', 'phpversion' => '8.1', 'mysql_version' => '8.0' ),
			2 => array( 'wpversion' => '6.6', 'phpversion' => '8.2', 'mysql_version' => '8.0' ),
			3 => array( 'wpversion' => '6.6', 'phpversion' => '8.1', 'mysql_version' => '10.11.6-MariaDB' ),
		);
		foreach ( $site_infos as $wpid => $info ) {
			$wpdb->insert(
				"{$wpdb->prefix}mainwp_wp_options",
				array(
					'wpid'  => $wpid,
					'name'  => 'site_info',
					'value' => wp_json_encode( $info ),
				)
			);
		}

		$this->table = $this->table( 'iworks_spectator_role_for_mainwp_dashboard_sites_table' );
		$this->reset_version_cache( $this->table );
	}

	/**
	 * Reset the cached site_info versions on the shared instance.
	 *
	 * The instance is shared across test classes, so its cache must be
	 * cleared after the tables have been re-seeded.
	 *
	 * @param object $table Sites table instance.
	 * @return void
	 */
	private function reset_version_cache( $table ) {
		foreach ( array( 'distinct_versions', 'version_counts' ) as $prop ) {
			$reflection = new ReflectionProperty( $table, $prop );
			$reflection->setValue( $table, array() );
		}
	}

	/**
	 * Reset request state (mock tables are dropped by the base class).
	 */
	public function tear_down() {
		parent::tear_down();
	}

	/**
	 * Collect distinct versions from the seeded site_info data.
	 */
	public function test_distinct_versions_are_collected_and_sorted() {
		$versions = $this->invoke( $this->table, 'get_distinct_versions' );

		$this->assertSame( array( '6.5', '6.6' ), $versions['wp_version'] );
		$this->assertSame( array( '8.1', '8.2' ), $versions['php_version'] );
		$this->assertSame( array( '8.0', '10.11.6-MariaDB' ), $versions['db_version'] );
	}

	/**
	 * Only versions that exist in the data are accepted as filters.
	 */
	public function test_version_filters_are_whitelisted() {
		$_REQUEST['wp_version'] = '6.5';
		$this->assertSame( array( 'wp_version' => '6.5' ), $this->table->get_current_version_filters() );

		$_REQUEST['wp_version'] = '9.9.9';
		$this->assertSame( array(), $this->table->get_current_version_filters(), 'Unknown versions must be rejected.' );

		$_REQUEST['wp_version'] = '';
		$this->assertSame( array(), $this->table->get_current_version_filters(), 'Empty values must be rejected.' );
	}

	/**
	 * Multiple filters can be combined.
	 */
	public function test_multiple_version_filters() {
		$_REQUEST['wp_version']  = '6.6';
		$_REQUEST['php_version'] = '8.1';
		$_REQUEST['db_version']  = '10.11.6-MariaDB';

		$this->assertSame(
			array(
				'wp_version'  => '6.6',
				'php_version' => '8.1',
				'db_version'  => '10.11.6-MariaDB',
			),
			$this->table->get_current_version_filters()
		);
	}

	/**
	 * The filter SQL contains a LIKE condition with a placeholder per filter.
	 */
	public function test_filter_sql_builds_like_conditions() {
		$_REQUEST['wp_version'] = '6.5';

		list( $where_sql, $args ) = $this->invoke( $this->table, 'get_filter_sql' );

		$this->assertStringContainsString( 'o.value LIKE %s', $where_sql );
		$this->assertSame( '%"wpversion":"6.5"%', $args[0] );
	}

	/**
	 * The filter SQL combines search, tag, and version conditions.
	 */
	public function test_filter_sql_combines_conditions() {
		$_REQUEST['s']          = 'example';
		$_REQUEST['tag']        = '1';
		$_REQUEST['wp_version'] = '6.6';

		list( $where_sql, $args ) = $this->invoke( $this->table, 'get_filter_sql' );

		$this->assertStringContainsString( 'WHERE', $where_sql );
		$this->assertStringContainsString( 'AND', $where_sql );
		$this->assertCount( 4, $args );
	}

	/**
	 * Sites are filtered by the active version filter.
	 */
	public function test_prepare_items_applies_version_filter() {
		$_REQUEST['wp_version'] = '6.5';

		$this->table->prepare_items();

		$this->assertCount( 1, $this->table->items );
		$this->assertSame( 'Site A', $this->table->items[0]->name );
	}

	/**
	 * The WP Admin column links directly to the child site wp-admin.
	 */
	public function test_wp_admin_column_links_directly() {
		$item = (object) array(
			'id'   => 1,
			'name' => 'Site A',
			'url'  => 'https://a.example.com',
		);

		$html = $this->table->column_wp_admin( $item );

		$this->assertStringContainsString( 'https://a.example.com/wp-admin/', $html );
		$this->assertStringNotContainsString( 'page=SiteOpen', $html, 'Must not use the MainWP redirect.' );
	}

	/**
	 * Row actions use the direct admin link, not the MainWP redirect.
	 */
	public function test_row_actions_link_directly() {
		$item = (object) array(
			'id'   => 1,
			'name' => 'Site A',
			'url'  => 'https://a.example.com/',
		);

		$html = $this->invoke(
			$this->table,
			'handle_row_actions',
			array( $item, 'name', 'name' )
		);

		$this->assertStringContainsString( 'https://a.example.com/wp-admin/', $html );
		$this->assertStringNotContainsString( 'page=SiteOpen', $html );
	}

	/**
	 * Sites without a URL show no admin link.
	 */
	public function test_wp_admin_column_without_url() {
		$item = (object) array(
			'id'   => 2,
			'name' => 'Site B',
			'url'  => '',
		);

		$this->assertSame( '&mdash;', $this->table->column_wp_admin( $item ) );
		$this->assertSame(
			'',
			$this->invoke( $this->table, 'handle_row_actions', array( $item, 'name', 'name' ) )
		);
	}

	/**
	 * The version filter is preserved in the export URL.
	 */
	public function test_export_url_preserves_version_filter() {
		$_REQUEST['wp_version'] = '6.5';

		$url = $this->table->get_export_url();

		$this->assertStringContainsString( 'wp_version=6.5', $url );
	}
}
