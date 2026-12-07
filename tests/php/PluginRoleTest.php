<?php

require_once __DIR__ . '/class-spectator-test-case.php';
/**
 * Tests for the spectator role.
 *
 * @package spectator_role_for_mainwp_dashboard
 */

/**
 * Test the spectator role creation and spectator checks.
 */
class PluginRoleTest extends Spectator_TestCase {

	/**
	 * Plugin instance.
	 *
	 * @var iworks_spectator_role_for_mainwp_dashboard
	 */
	private $plugin;

	/**
	 * Load the plugin main class.
	 */
	public function set_up() {
		parent::set_up();
		if ( ! class_exists( 'iworks_spectator_role_for_mainwp_dashboard' ) ) {
			require_once dirname( __DIR__, 2 ) . '/includes/iworks/class-spectator-role-for-mainwp-dashboard.php';
		}
		$this->plugin = new iworks_spectator_role_for_mainwp_dashboard();
	}

	/**
	 * The role is created on init with only the read capability.
	 */
	public function test_role_is_created_with_read_cap_only() {
		$this->plugin->create_spectator_role();

		$role = get_role( 'mainwp_spectator' );
		$this->assertNotNull( $role, 'Spectator role should exist.' );
		$this->assertTrue( $role->has_cap( 'read' ) );
		$this->assertFalse( $role->has_cap( 'manage_options' ) );
		$this->assertFalse( $role->has_cap( 'edit_posts' ) );
	}

	/**
	 * Creating the role twice does not fail and keeps the read capability.
	 */
	public function test_role_creation_is_idempotent() {
		$this->plugin->create_spectator_role();
		$this->plugin->create_spectator_role();

		$role = get_role( 'mainwp_spectator' );
		$this->assertNotNull( $role );
		$this->assertTrue( $role->has_cap( 'read' ) );
	}

	/**
	 * The role name can be changed via the filter.
	 */
	public function test_role_name_is_filterable() {
		add_filter(
			'iworks/spectator-role-for-mainwp-dashboard/role_name',
			function () {
				return 'custom_spectator';
			}
		);
		$plugin = new iworks_spectator_role_for_mainwp_dashboard();
		$plugin->create_spectator_role();

		$this->assertNotNull( get_role( 'custom_spectator' ) );
	}

	/**
	 * is_spectator() reports true only for users with the spectator role.
	 */
	public function test_is_spectator() {
		$this->plugin->create_spectator_role();

		$spectator_id = self::factory()->user->create( array( 'role' => 'mainwp_spectator' ) );

		wp_set_current_user( $spectator_id );
		$this->assertTrue( $this->plugin->is_spectator() );

		wp_set_current_user( 0 );
		$this->assertFalse( $this->plugin->is_spectator() );
	}

	/**
	 * Updating a spectator profile must not escalate the user to administrator.
	 */
	public function test_profile_update_does_not_grant_administrator() {
		$this->plugin->create_spectator_role();

		$spectator_id = self::factory()->user->create( array( 'role' => 'mainwp_spectator' ) );
		wp_set_current_user( $spectator_id );

		wp_update_user(
			array(
				'ID'           => $spectator_id,
				'display_name' => 'Escalated?',
			)
		);

		$user = get_userdata( $spectator_id );
		$this->assertNotContains( 'administrator', (array) $user->roles );
		$this->assertContains( 'mainwp_spectator', (array) $user->roles );
	}

	/**
	 * is_current_user_spectator() follows the current user.
	 */
	public function test_is_current_user_spectator() {
		$this->plugin->create_spectator_role();

		$spectator_id = self::factory()->user->create( array( 'role' => 'mainwp_spectator' ) );
		wp_set_current_user( $spectator_id );
		$this->assertTrue( $this->invoke_protected( $this->plugin, 'is_current_user_spectator' ) );

		wp_set_current_user( 0 );
		$this->assertFalse( $this->invoke_protected( $this->plugin, 'is_current_user_spectator' ) );
	}

	/**
	 * Invoke a protected method of an object.
	 *
	 * @param object $object Object instance.
	 * @param string $method Method name.
	 * @return mixed Method result.
	 */
	private function invoke_protected( $object, string $method ) {
		$reflection = new ReflectionMethod( $object, $method );
		return $reflection->invoke( $object );
	}
}
