<?php

require_once __DIR__ . '/class-spectator-test-case.php';
/**
 * Tests for the plugins list table site admin links.
 *
 * @package spectator_role_for_mainwp_dashboard
 */

require_once dirname( __DIR__, 2 ) . '/includes/iworks/spectator-role-for-mainwp-dashboard/class-iworks-spectator-role-for-mainwp-dashboard-plugins-table.php';

/**
 * Test that wp-admin links on the plugins table are direct and well-formed.
 */
class PluginsTableAdminUrlTest extends Spectator_TestCase {

	/**
	 * Plugins table instance.
	 *
	 * @var iworks_spectator_role_for_mainwp_dashboard_plugins_table
	 */
	private $table;

	/**
	 * Create the plugins table.
	 */
	public function set_up() {
		parent::set_up();
		$this->table = $this->table( 'iworks_spectator_role_for_mainwp_dashboard_plugins_table' );
	}

	/**
	 * A site URL with a trailing slash must not produce a double slash
	 * in the wp-admin link.
	 */
	public function test_admin_url_has_no_double_slash() {
		$item = array(
			'versions' => array(
				'1.0' => array(
					'sites' => array( 'https://a.example.com/' ),
				),
			),
			'sites'    => array( 'https://a.example.com/' => 'Site A' ),
		);

		$html = $this->table->column_sites( $item );

		$this->assertStringContainsString( 'https://a.example.com/wp-admin/', $html );
		$this->assertStringNotContainsString( '//wp-admin', $html );
	}

	/**
	 * The link points directly at wp-admin, not the MainWP redirect.
	 */
	public function test_admin_url_is_direct() {
		$item = array(
			'versions' => array(
				'1.0' => array(
					'sites' => array( 'https://a.example.com' ),
				),
			),
			'sites'    => array( 'https://a.example.com' => 'Site A' ),
		);

		$html = $this->table->column_sites( $item );

		$this->assertStringContainsString( 'https://a.example.com/wp-admin/', $html );
		$this->assertStringNotContainsString( 'page=SiteOpen', $html );
	}
}
