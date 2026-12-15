<?php
/**
 * Main plugin class file.
 *
 * @package WordPress_Plugin_Stub
 * @author Marcin Pietrzak <marcin@iworks.pl>
 * @copyright 2026-2026 Marcin Pietrzak
 * @license GPL-3.0-or-later
 * @link https://iworks.pl/
 *
 */

defined( 'ABSPATH' ) || exit;

if ( class_exists( 'iworks_spectator_role_for_mainwp_dashboard' ) ) {
	return;
}

require_once __DIR__ . '/class-spectator-role-for-mainwp-dashboard-base.php';

/**
 * Main plugin class.
 *
 * This class initializes the plugin and loads all necessary components.
 *
 * @since 1.0.0
 */
class iworks_spectator_role_for_mainwp_dashboard extends iworks_spectator_role_for_mainwp_dashboard_base {

	/**
	 * Plugin objects container.
	 *
	 * @since 1.0.0
	 * @var array $objects Array to store plugin objects.
	 */
	private array $objects = array();

	/**
	 * Class constructor.
	 * Initializes the plugin by setting up hooks and loading required files.
	 *
	 * @since 1.0.0
	 */
	public function __construct() {
		parent::__construct();
		/**
		 * WordPress Hooks
		 */
		add_action( 'init', array( $this, 'action_init_settings' ) );
		add_action( 'init', array( $this, 'create_spectator_role' ) );

		/**
		 * load github class
		 */
		$filename = $this->includes_directory . '/class-iworks-spectator-role-for-mainwp-dashboard-github.php';
		if ( is_file( $filename ) ) {
			include_once $filename;
			new iworks_spectator_role_for_mainwp_dashboard_github();
		}
		/**
		 * is active?
		 */
		add_filter( 'spectator-role-for-mainwp-dashboard/is_active', '__return_true' );
		/**
		 * MainWP Dashboard integration
		 */
		$filename = $this->includes_directory . '/class-iworks-spectator-role-for-mainwp-dashboard-admin.php';
		if ( is_file( $filename ) ) {
			include_once $filename;
			new iworks_spectator_role_for_mainwp_dashboard_admin();
		}
	}

	/**
	 * Initialize plugin settings and assets.
	 *
	 * Handles the initialization of plugin settings and enqueues frontend assets.
	 *
	 * @since 1.0.0
	 * @return void
	 */
	public function action_init_settings() {
	}

	/**
	 * Create spectator role.
	 *
	 * Creates the spectator role with appropriate read-only capabilities
	 * for viewing the MainWP dashboard without making changes.
	 *
	 * @since 1.0.0
	 * @return void
	 */
	public function create_spectator_role() {
		$role_name = $this->spectator_role_name;

		// Check if role already exists to avoid overwriting
		$spectator_role = get_role( $this->spectator_role_name );
		if ( $spectator_role ) {
			// Grant read capability to spectator role
			$spectator_role->add_cap( 'read' );
			return;
		}

		// Define capabilities for spectator role (read-only access)
		$capabilities = array(
			'read' => true,
		);

		// Add the role
		add_role(
			$role_name,
			esc_html__( 'Spectator (MainWP)', 'spectator-role-for-mainwp-dashboard' ),
			$capabilities
		);
	}

	/**
	 * Plugin activation hook.
	 *
	 * Handles database installation when the plugin is activated.
	 *
	 * @since 1.0.0
	 * @return void
	 */
	public function register_activation_hook() {
		$this->db_install();
		// phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- slash-style hook names are the plugin's documented API.
		do_action( 'iworks/spectator-role-for-mainwp-dashboard/register_activation_hook' );
		add_action( 'admin_menu', array( $this, 'register_admin_menu' ) );
	}

	/**
	 * Plugin deactivation hook.
	 *
	 * Handles cleanup tasks when the plugin is deactivated.
	 *
	 * @since 1.0.0
	 * @return void
	 */
	public function register_deactivation_hook() {
		// phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- slash-style hook names are the plugin's documented API.
		do_action( 'iworks/spectator-role-for-mainwp-dashboard/register_deactivation_hook' );
	}
}
