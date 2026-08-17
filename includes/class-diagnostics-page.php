<?php
/**
 * Paused-state diagnostics page.
 *
 * When EMCP Tools is ACTIVE but cannot boot — the legacy `elementor-mcp`
 * plugin is still active, PHP is below the minimum, or the WordPress
 * Abilities API / bundled MCP Adapter is unavailable — none of the normal
 * admin classes load. Without this fallback the `emcp-tools` menu slug is
 * simply never registered, so `admin.php?page=emcp-tools` answers with
 * WordPress's generic "Sorry, you are not allowed to access this page."
 * That reads like a permissions problem and sends admins hunting through
 * error logs that contain nothing (a paused boot logs nothing by design).
 *
 * This class keeps the `emcp-tools` slug registered with a plain,
 * dependency-free screen that states exactly WHY the plugin is paused and
 * what to do next. It is loaded ONLY on the paused paths (the legacy guard
 * in the bootstrap file and the dependency-check failure branches), so it
 * can never collide with the real admin menu.
 *
 * @package EMCP_Tools
 * @since   3.0.1
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Registers a minimal `emcp-tools` admin page while the plugin is paused.
 *
 * Deliberately free of any dependency on plugin constants or other classes:
 * the legacy-guard path bails before constants/Freemius are even defined.
 *
 * @since 3.0.1
 */
class EMCP_Tools_Diagnostics_Page {

	/**
	 * Same slug as the real admin menu, so bookmarks and muscle memory land
	 * on the diagnosis instead of a permissions error.
	 */
	const PAGE_SLUG = 'emcp-tools';

	/**
	 * Reason lines (pre-escaped HTML) explaining why the plugin is paused.
	 *
	 * @var string[]
	 */
	private static $reasons = array();

	/**
	 * Whether the admin_menu hook is already attached (register() may be
	 * reached once per paused path only, but stay idempotent regardless).
	 *
	 * @var bool
	 */
	private static $hooked = false;

	/**
	 * Queues a paused-state reason and attaches the fallback menu page.
	 *
	 * @since 3.0.1
	 *
	 * @param string $reason_html Reason line. Limited HTML (strong/code/a) —
	 *                            already translated; escaped on output via
	 *                            wp_kses.
	 */
	public static function register( string $reason_html ): void {
		self::$reasons[] = $reason_html;
		if ( self::$hooked ) {
			return;
		}
		self::$hooked = true;
		add_action( 'admin_menu', array( __CLASS__, 'add_menu' ) );
	}

	/**
	 * Registers the fallback top-level page under the canonical slug.
	 *
	 * @since 3.0.1
	 */
	public static function add_menu(): void {
		add_menu_page(
			__( 'EMCP Tools', 'emcp-tools' ),
			__( 'EMCP Tools', 'emcp-tools' ),
			'manage_options',
			self::PAGE_SLUG,
			array( __CLASS__, 'render' ),
			'dashicons-warning',
			58
		);
	}

	/**
	 * Renders the diagnostics screen: the plugin is installed and active, but
	 * paused — with the concrete reason(s) and the next step.
	 *
	 * @since 3.0.1
	 */
	public static function render(): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
		$allowed = array(
			'strong' => array(),
			'code'   => array(),
			'a'      => array( 'href' => array() ),
		);
		?>
		<div class="wrap">
			<h1><?php esc_html_e( 'EMCP Tools', 'emcp-tools' ); ?></h1>
			<div class="notice notice-warning inline" style="margin: 16px 0; padding: 12px 16px;">
				<p style="font-size: 14px;">
					<strong><?php esc_html_e( 'EMCP Tools is installed and active, but currently PAUSED.', 'emcp-tools' ); ?></strong>
					<?php esc_html_e( 'The MCP server, all tools, and the settings screens stay off until the issue below is resolved. Nothing is written to the error logs while paused — this screen is the diagnosis.', 'emcp-tools' ); ?>
				</p>
			</div>
			<h2><?php esc_html_e( 'Why it is paused', 'emcp-tools' ); ?></h2>
			<ul style="list-style: disc; padding-left: 20px; max-width: 800px;">
				<?php foreach ( self::$reasons as $reason ) : ?>
					<li style="font-size: 14px; margin-bottom: 8px;"><?php echo wp_kses( $reason, $allowed ); ?></li>
				<?php endforeach; ?>
			</ul>
			<p>
				<a class="button button-primary" href="<?php echo esc_url( self_admin_url( 'plugins.php' ) ); ?>">
					<?php esc_html_e( 'Open the Plugins screen', 'emcp-tools' ); ?>
				</a>
			</p>
		</div>
		<?php
	}
}
