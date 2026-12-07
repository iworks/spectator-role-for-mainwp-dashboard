<?php

require_once __DIR__ . '/class-spectator-test-case.php';
/**
 * Security regression tests.
 *
 * @package spectator_role_for_mainwp_dashboard
 */

require_once dirname( __DIR__, 2 ) . '/includes/iworks/spectator-role-for-mainwp-dashboard/class-iworks-spectator-role-for-mainwp-dashboard-sites-table.php';
require_once dirname( __DIR__, 2 ) . '/includes/iworks/spectator-role-for-mainwp-dashboard/class-iworks-spectator-role-for-mainwp-dashboard-plugins-table.php';
require_once dirname( __DIR__, 2 ) . '/includes/iworks/spectator-role-for-mainwp-dashboard/class-iworks-spectator-role-for-mainwp-dashboard-themes-table.php';

/**
 * Test security controls: CSV formula injection, nonce enforcement,
 * capability gating, and SQL injection via spoofed filters.
 */
class SecurityTest extends Spectator_TestCase {

	/**
	 * CSV export must neutralize spreadsheet formula injection.
	 *
	 * @dataProvider formula_payloads
	 *
	 * @param string $payload Dangerous cell value.
	 */
	public function test_csv_export_neutralizes_formula_injection( string $payload ) {
		foreach ( array(
			'iworks_spectator_role_for_mainwp_dashboard_sites_table',
			'iworks_spectator_role_for_mainwp_dashboard_plugins_table',
			'iworks_spectator_role_for_mainwp_dashboard_themes_table',
		) as $class ) {
			$escaped = $this->invoke( $this->table( $class ), 'escape_csv_value', array( $payload ) );
			$this->assertSame(
				"'" . $payload,
				$escaped,
				"{$class} must prefix formula-like values."
			);
		}
	}

	/**
	 * Formula-like payloads.
	 */
	public function formula_payloads(): array {
		return array(
			'equals'    => array( '=cmd|"/c calc"!A0' ),
			'plus'      => array( '+1+1' ),
			'minus'     => array( '-2+3' ),
			'at'        => array( '@SUM(1)' ),
			'tab'       => array( "\t=1" ),
			'carriage'  => array( "\r=1" ),
			'site name' => array( '=HYPERLINK("https://evil.example")' ),
		);
	}

	/**
	 * Benign values must pass through untouched.
	 */
	public function test_csv_export_keeps_benign_values() {
		foreach ( array( 'My Site', 'https://example.com', '6.5.3', '', '0', 'plugin-name/x' ) as $value ) {
			$this->assertSame(
				$value,
				$this->invoke(
					$this->table( 'iworks_spectator_role_for_mainwp_dashboard_sites_table' ),
					'escape_csv_value',
					array( $value )
				)
			);
		}
	}

	/**
	 * The CSV export must die without a valid nonce (CSRF protection).
	 */
	public function test_csv_export_requires_nonce() {
		$_REQUEST['page']   = 'mainwp-custom-sites-list';
		$_REQUEST['action'] = 'export_csv';
		unset( $_REQUEST['_wpnonce'] );

		$this->expectException( 'WPDieException' );
		$this->table( 'iworks_spectator_role_for_mainwp_dashboard_sites_table' )->maybe_handle_export_csv();
	}

	/**
	 * The export handler must not run for other pages/actions.
	 */
	public function test_csv_export_ignores_other_pages() {
		$_REQUEST['page']   = 'mainwp-custom-plugins-list';
		$_REQUEST['action'] = 'export_csv';
		unset( $_REQUEST['_wpnonce'] );

		// Should return early without dying, because the page does not match.
		$this->table( 'iworks_spectator_role_for_mainwp_dashboard_sites_table' )->maybe_handle_export_csv();
		$this->assertTrue( true );
	}

	/**
	 * The CSV export URL must carry a nonce.
	 */
	public function test_export_url_contains_nonce() {
		$url = $this->table( 'iworks_spectator_role_for_mainwp_dashboard_sites_table' )->get_export_url();
		$this->assertStringContainsString( '_wpnonce=', $url );
	}

	/**
	 * Spoofed version filters must be rejected, never interpolated into SQL.
	 */
	public function test_spoofed_version_filter_is_rejected() {
		$_REQUEST['db_version'] = "8.0' OR 1=1; --";

		list( $where_sql, $args ) = $this->invoke(
			$this->table( 'iworks_spectator_role_for_mainwp_dashboard_sites_table' ),
			'get_filter_sql'
		);

		$this->assertStringNotContainsString( 'OR 1=1', $where_sql );
		$this->assertStringNotContainsString( '8.0', implode( '', array_map( 'strval', $args ) ) );
	}

	/**
	 * The spectator role must have no write capabilities.
	 */
	public function test_spectator_role_has_no_write_caps() {
		$plugin = new iworks_spectator_role_for_mainwp_dashboard();
		$plugin->create_spectator_role();

		$role = get_role( 'mainwp_spectator' );
		$this->assertNotNull( $role );

		$write_caps = array(
			'manage_options',
			'manage_network',
			'edit_posts',
			'publish_posts',
			'edit_pages',
			'edit_theme_options',
			'activate_plugins',
			'update_plugins',
			'install_plugins',
			'delete_users',
			'promote_users',
			'edit_users',
			'upload_files',
			'unfiltered_html',
		);
		foreach ( $write_caps as $cap ) {
			$this->assertFalse( $role->has_cap( $cap ), "Spectator must not have '{$cap}'." );
		}
	}

	/**
	 * tear_down: reset request state.
	 */
	public function tear_down() {
		$_REQUEST = array();
		parent::tear_down();
	}
}
