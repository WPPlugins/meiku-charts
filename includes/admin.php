<?php
/**
 * Informational settings and privacy policy text. No settings are stored.
 *
 * @package MeikuCharts
 */

defined( 'ABSPATH' ) || exit;

/** External service disclosure shared by settings and the privacy suggestion.
 *
 * @return string
 */
function meiku_charts_external_services() {
	$text  = '<p>' . esc_html__( 'Pages with charts, the block editor, and library screens with charts load the Meiku Charts rendering service from meikucharts.com/v1/live-chart.js and its /v1/ modules as needed.', 'meiku-charts' ) . '</p>';
	$text .= '<p>' . esc_html__( 'Charts are rendered in the visitor’s browser. The service does not upload chart JSON or table data. No external fonts are loaded by the chart script.', 'meiku-charts' ) . '</p>';
	$text .= '<p>' . esc_html__( 'On public domains, the script requests a site pass from https://lic.meikucharts.com/h/ followed by the page hostname and, if needed, its parent domains. With a license attribute, it may also request https://meikucharts.com/v1/license with the public site key and hostname.', 'meiku-charts' ) . '</p>';
	$text .= '<p>' . esc_html__( 'License requests omit cookies and the referrer. Like other web requests, service requests expose the visitor’s IP address and browser request headers to the service provider.', 'meiku-charts' ) . '</p>';
	$text .= '<p>' . esc_html__( 'The browser may store a signed site pass or an hourly no-pass marker in localStorage at mk:s:<host>, and a signed key verdict at mk:v:<key>:<host>. Valid verdicts are refreshed after a day and expire as specified by the service.', 'meiku-charts' ) . '</p>';
	$text .= '<p>' . esc_html__( 'Chart data is saved in post content. Migration stores local markers and Undo revision references. Adding a chart enables the external rendering service on that page.', 'meiku-charts' ) . '</p>';
	$text .= '<p>' . esc_html__( 'Live embeds fetch the latest version from lic.meikucharts.com. They may send the public page address to meikucharts.com once a day or request a sheet refresh. These requests omit cookies and the referrer.', 'meiku-charts' ) . '</p>';
	$text .= '<p><a href="https://meikucharts.com/terms">' . __( 'Meiku Charts terms', 'meiku-charts' ) . '</a> · ';
	$text .= '<a href="https://meikucharts.com/privacy">' . __( 'Meiku Charts privacy policy', 'meiku-charts' ) . '</a></p>';
	return $text;
}

/** Register the chart library, editor shortcut and settings.
 *
 * @return void
 */
function meiku_charts_admin_menu() {
	// phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_encode -- WordPress menu icons use a base64 SVG data URL.
	$icon = 'data:image/svg+xml;base64,' . base64_encode( '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" fill="#a7aaad"><rect x="2" y="10" width="4" height="8" rx="1"/><rect x="8" y="6" width="4" height="12" rx="1"/><rect x="14" y="2" width="4" height="16" rx="1"/></svg>' );
	add_menu_page( __( 'Meiku Charts', 'meiku-charts' ), __( 'Meiku Charts', 'meiku-charts' ), 'edit_posts', 'meiku-charts-library', 'meiku_charts_library_screen', $icon );
	add_submenu_page( 'meiku-charts-library', __( 'All charts', 'meiku-charts' ), __( 'All charts', 'meiku-charts' ), 'edit_posts', 'meiku-charts-library', 'meiku_charts_library_screen' );
	add_submenu_page( 'meiku-charts-library', __( 'Bring your tables', 'meiku-charts' ), __( 'Bring your tables', 'meiku-charts' ), 'edit_posts', 'meiku-charts-move', 'meiku_charts_move_screen' );
	$add = add_submenu_page( 'meiku-charts-library', __( 'Add new', 'meiku-charts' ), __( 'Add new', 'meiku-charts' ), 'edit_posts', 'meiku-charts-new', '__return_null' );
	add_submenu_page( 'meiku-charts-library', __( 'Connections', 'meiku-charts' ), __( 'Connections', 'meiku-charts' ), 'manage_options', 'meiku-charts-connections', 'meiku_charts_connections_screen' );
	add_submenu_page( 'meiku-charts-library', __( 'Help', 'meiku-charts' ), __( 'Help', 'meiku-charts' ), 'edit_posts', 'meiku-charts-help', 'meiku_charts_help_screen' );
	if ( $add ) {
		add_action(
			'load-' . $add,
			static function () {
				wp_safe_redirect( meiku_charts_new_url() );
				exit;
			}
		);
	}
}
add_action( 'admin_menu', 'meiku_charts_admin_menu' );

/**
 * Forward both historical settings routes to the connections screen.
 *
 * @return void
 */
function meiku_charts_redirect_settings() {
	global $pagenow;
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}
	// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Legacy read-only navigation.
	$page = isset( $_GET['page'] ) ? sanitize_key( wp_unslash( $_GET['page'] ) ) : '';
	if ( ( 'admin.php' === $pagenow && 'meiku-charts-settings' === $page ) ||
		( 'options-general.php' === $pagenow && 'meiku-charts' === $page ) ) {
		wp_safe_redirect( admin_url( 'admin.php?page=meiku-charts-connections' ) );
		exit;
	}
}
// The menu's capability check runs before admin_init on historical page slugs.
add_action( 'admin_menu', 'meiku_charts_redirect_settings', 1 );

/**
 * Load assets on Meiku's screens only.
 *
 * @param string $hook Current admin page.
 * @return void
 */
function meiku_charts_admin_style( $hook ) {
	$screens = array( 'toplevel_page_meiku-charts-library', 'meiku-charts_page_meiku-charts-connections', 'meiku-charts_page_meiku-charts-help', 'meiku-charts_page_meiku-charts-move' );
	if ( ! in_array( $hook, $screens, true ) ) {
		return;
	}
	$file          = dirname( __DIR__ ) . '/meiku-charts.php';
	$asset_version = '1.9.0';
	wp_enqueue_style( 'meiku-charts-admin', plugins_url( 'admin.css', $file ), array( 'meiku-charts-font' ), $asset_version );
	wp_enqueue_script( 'meiku-charts-admin', plugins_url( 'admin.js', $file ), array(), $asset_version, true );
	if ( in_array( $hook, array( 'toplevel_page_meiku-charts-library', 'meiku-charts_page_meiku-charts-move' ), true ) ) {
		wp_enqueue_script( 'meiku-charts-move', plugins_url( 'move.js', $file ), array( 'wp-api-fetch', 'wp-i18n', 'wp-date', 'meiku-charts-data-input' ), $asset_version, true );
		wp_set_script_translations( 'meiku-charts-move', 'meiku-charts', plugin_dir_path( $file ) . 'languages' );
		wp_localize_script( 'meiku-charts-move', 'meikuMove', array( 'user' => get_current_user_id(), 'site' => get_current_blog_id(), 'dateFormat' => get_option( 'date_format' ), 'locale' => str_replace( '_', '-', get_user_locale() ),
			'home' => home_url( '/' ), 'library' => admin_url( 'admin.php?page=meiku-charts-library' ), 'url' => admin_url( 'admin.php?page=meiku-charts-move' ) ) );
	}
	if ( 'toplevel_page_meiku-charts-library' === $hook ) {
		wp_enqueue_script( 'meiku-charts-return' );
		wp_enqueue_style( 'meiku-charts-return' );
		wp_enqueue_style( 'meiku-charts-library', plugins_url( 'library.css', $file ), array( 'meiku-charts-admin' ), $asset_version );
		wp_enqueue_script( 'meiku-charts-library', plugins_url( 'library.js', $file ), array( 'meiku-charts-paste', 'wp-i18n', 'utils' ), $asset_version, true );
		wp_set_script_translations( 'meiku-charts-library', 'meiku-charts', plugin_dir_path( $file ) . 'languages' );
	}
}
add_action( 'admin_enqueue_scripts', 'meiku_charts_admin_style' );

/**
 * Validate the editor's requested block ordinal without changing any content.
 *
 * @return string
 */
function meiku_charts_editor_target() {
	// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Navigation hint only.
	$target = isset( $_GET['meiku-chart-focus'] ) ? sanitize_key( wp_unslash( $_GET['meiku-chart-focus'] ) ) : '';
	return preg_match( '/^(chart|pattern|shortcode|html)-[1-9][0-9]*$/D', $target ) ? $target : '';
}

/** Read the official adapter's state without installing or activating it.
 *
 * @return string Active, inactive, or missing.
 */
function meiku_charts_adapter_status() {
	if ( ! function_exists( 'is_plugin_active' ) ) {
		require_once ABSPATH . 'wp-admin/includes/plugin.php';
	}
	$adapter = 'mcp-adapter/mcp-adapter.php';
	if ( is_plugin_active( $adapter ) ) {
		return 'active';
	}
	return array_key_exists( $adapter, get_plugins() ) ? 'inactive' : 'missing';
}

/** Show selectable text and a contextual copy action.
 *
 * @param string $id         Unique text ID.
 * @param string $title      Visible item label.
 * @param string $value      Text to copy.
 * @param string $copy_label Accessible action label.
 * @param bool   $address   Whether the value is an address.
 * @param string $preview   Example of what the prompt returns.
 * @param string $icon      Static preview kind.
 * @return void
 */
function meiku_charts_copy_item( $id, $title, $value, $copy_label, $address = false, $preview = '', $icon = '' ) {
	?>
	<div class="meiku-charts-copy-row<?php echo $address ? ' meiku-charts-copy-row--address' : ''; ?>">
		<?php if ( '' !== $preview ) : ?>
			<div class="meiku-charts-prompt-result" role="img" aria-label="<?php echo esc_attr( $preview ); ?>">
				<?php meiku_charts_prompt_preview( $icon ); ?>
			</div>
		<?php endif; ?>
		<div class="meiku-charts-copy-text">
			<p class="meiku-charts-copy-title"><strong><?php echo esc_html( $title ); ?></strong></p>
			<p id="<?php echo esc_attr( $id ); ?>" class="meiku-charts-copy-value<?php echo $address ? ' is-address' : ''; ?>"><?php echo esc_html( $value ); ?></p>
		</div>
		<button type="button" class="button <?php echo $address ? 'button-secondary' : 'button-primary'; ?>" data-copy-target="<?php echo esc_attr( $id ); ?>" data-copy-context="<?php echo esc_attr( $title ); ?>"
			aria-label="<?php echo esc_attr( $copy_label ); ?>"><?php esc_html_e( 'Copy', 'meiku-charts' ); ?></button>
	</div>
	<?php
}

/**
 * Draw static example data for Settings. These illustrations need no service.
 *
 * @param string $kind Preview kind.
 * @return void
 */
function meiku_charts_prompt_preview( $kind ) {
	$table = 'dashicons-editor-table' === $kind;
	$post  = in_array( $kind, array( 'dashicons-insert', 'dashicons-search' ), true );
	?>
	<svg viewBox="0 0 300 138" xmlns="http://www.w3.org/2000/svg" aria-hidden="true" focusable="false">
		<?php if ( $table ) : ?>
			<text x="16" y="23" class="mk-preview-title"><?php esc_html_e( 'Product stock', 'meiku-charts' ); ?></text>
			<path d="M16 34H284M16 66H284M16 96H284M16 126H284" class="mk-preview-grid"/>
			<text x="20" y="54"><?php esc_html_e( 'Product', 'meiku-charts' ); ?></text>
			<text x="260" y="54" text-anchor="end"><?php esc_html_e( 'Stock', 'meiku-charts' ); ?></text>
			<text x="20" y="86"><?php esc_html_e( 'Notebook', 'meiku-charts' ); ?></text>
			<rect x="164" y="73" width="100" height="20" rx="3" class="mk-preview-bar-soft"/>
			<text x="260" y="87" text-anchor="end">48</text>
			<text x="20" y="116"><?php esc_html_e( 'Pen', 'meiku-charts' ); ?></text>
			<rect x="164" y="103" width="62" height="20" rx="3" class="mk-preview-bar-soft"/>
			<text x="260" y="117" text-anchor="end">30</text>
		<?php else : ?>
			<text x="16" y="23" class="mk-preview-title"><?php esc_html_e( 'Monthly revenue', 'meiku-charts' ); ?></text>
			<?php if ( $post ) : ?>
				<path d="M16 37H280M16 45H228M16 128H268" class="mk-preview-copy"/>
			<?php endif; ?>
			<path d="M28 112H278M28 84H278M28 56H278" class="mk-preview-grid"/>
			<?php if ( 'dashicons-update' === $kind ) : ?>
				<path d="M68 94L150 80L232 62" class="mk-preview-previous"/>
				<path d="M68 90L150 68L232 42" class="mk-preview-line"/>
				<g class="mk-preview-bar"><circle cx="68" cy="90" r="4"/><circle cx="150" cy="68" r="4"/><circle cx="232" cy="42" r="4"/></g>
				<text x="232" y="33" text-anchor="middle">27</text>
			<?php else : ?>
				<g class="mk-preview-bar">
					<rect x="48" y="83" width="40" height="29" rx="3"/>
					<rect x="130" y="66" width="40" height="46" rx="3"/>
					<rect x="212" y="48" width="40" height="64" rx="3"/>
				</g>
				<?php if ( ! $post ) : ?>
					<text x="68" y="77" text-anchor="middle">12</text>
					<text x="150" y="60" text-anchor="middle">19</text>
					<text x="232" y="42" text-anchor="middle">27</text>
				<?php endif; ?>
			<?php endif; ?>
			<?php if ( ! $post ) : ?>
				<text x="68" y="130" text-anchor="middle"><?php esc_html_e( 'Jan', 'meiku-charts' ); ?></text>
				<text x="150" y="130" text-anchor="middle"><?php esc_html_e( 'Feb', 'meiku-charts' ); ?></text>
				<text x="232" y="130" text-anchor="middle"><?php esc_html_e( 'Mar', 'meiku-charts' ); ?></text>
			<?php endif; ?>
		<?php endif; ?>
	</svg>
	<?php
}

/** Add a contextual action on the Plugins screen.
 *
 * @param array $links Plugin links.
 * @return array
 */
function meiku_charts_action_links( $links ) {
	$links[] = '<a href="https://meikucharts.com/chart-maker" target="_blank" rel="noopener noreferrer">' . esc_html__( 'Create a chart', 'meiku-charts' ) . '</a>';
	return $links;
}
add_filter( 'plugin_action_links_' . plugin_basename( dirname( __DIR__ ) . '/meiku-charts.php' ), 'meiku_charts_action_links' );

/** Suggest accurate service disclosures to site owners.
 *
 * @return void
 */
function meiku_charts_privacy_policy() {
	if ( function_exists( 'wp_add_privacy_policy_content' ) ) {
		wp_add_privacy_policy_content( __( 'Meiku Charts', 'meiku-charts' ), wp_kses_post( meiku_charts_external_services() ) );
	}
}
add_action( 'admin_init', 'meiku_charts_privacy_policy' );
