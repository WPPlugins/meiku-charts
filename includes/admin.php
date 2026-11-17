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
	$text .= '<p>' . esc_html__( 'The plugin makes no outbound PHP requests and stores no options or metadata. Chart data is saved in the post content. Adding a chart enables the external rendering service on that page.', 'meiku-charts' ) . '</p>';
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
	$add = add_submenu_page( 'meiku-charts-library', __( 'Add new', 'meiku-charts' ), __( 'Add new', 'meiku-charts' ), 'edit_posts', 'meiku-charts-new', '__return_null' );
	add_submenu_page( 'meiku-charts-library', __( 'Meiku Charts Settings', 'meiku-charts' ), __( 'Settings', 'meiku-charts' ), 'manage_options', 'meiku-charts-settings', 'meiku_charts_settings_page' );
	// Core must register the old page before it can dispatch its load hook.
	$legacy = add_options_page( __( 'Meiku Charts', 'meiku-charts' ), __( 'Meiku Charts', 'meiku-charts' ), 'manage_options', 'meiku-charts', '__return_null' );
	remove_submenu_page( 'options-general.php', 'meiku-charts' );
	if ( $add ) {
		add_action(
			'load-' . $add,
			static function () {
				wp_safe_redirect( meiku_charts_new_url() );
				exit;
			}
		);
	}
	if ( $legacy ) {
		add_action(
			'load-' . $legacy,
			static function () {
				wp_safe_redirect( admin_url( 'admin.php?page=meiku-charts-settings' ) );
				exit;
			}
		);
	}
}
add_action( 'admin_menu', 'meiku_charts_admin_menu' );

/** Load settings and library assets only on the matching plugin screen.
 *
 * @param string $hook Current admin page.
 * @return void
 */
function meiku_charts_admin_style( $hook ) {
	$file = dirname( __DIR__ ) . '/meiku-charts.php';
	if ( 'toplevel_page_meiku-charts-library' === $hook ) {
		wp_enqueue_style( 'meiku-charts-library', plugins_url( 'library.css', $file ), array(), '1.0.0' );
		wp_enqueue_script( 'meiku-charts-library', plugins_url( 'library.js', $file ), array( 'wp-i18n' ), '1.0.0', true );
		wp_set_script_translations( 'meiku-charts-library', 'meiku-charts' );
	} elseif ( 'meiku-charts_page_meiku-charts-settings' === $hook ) {
		wp_enqueue_style( 'meiku-charts-admin', plugins_url( 'admin.css', $file ), array(), '1.0.0' );
		wp_enqueue_script( 'meiku-charts-admin', plugins_url( 'admin.js', $file ), array(), '1.0.0', true );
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
	return preg_match( '/^(chart|pattern|shortcode)-[1-9][0-9]*$/D', $target ) ? $target : '';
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
 * @return void
 */
function meiku_charts_copy_item( $id, $title, $value, $copy_label, $address = false ) {
	?>
	<div class="meiku-charts-copy-row">
		<div class="meiku-charts-copy-text">
			<p class="meiku-charts-copy-title"><strong><?php echo esc_html( $title ); ?></strong></p>
			<p id="<?php echo esc_attr( $id ); ?>" class="meiku-charts-copy-value<?php echo $address ? ' is-address' : ''; ?>"><?php echo esc_html( $value ); ?></p>
		</div>
		<button type="button" class="button button-secondary" data-copy-target="<?php echo esc_attr( $id ); ?>" data-copy-context="<?php echo esc_attr( $title ); ?>"
			aria-label="<?php echo esc_attr( $copy_label ); ?>"><?php esc_html_e( 'Copy', 'meiku-charts' ); ?></button>
	</div>
	<?php
}

/** Explain the chat and direct WordPress paths with current site status.
 *
 * @return void
 */
function meiku_charts_ai_help() {
	$abilities = function_exists( 'wp_register_ability' );
	$adapter   = meiku_charts_adapter_status();
	$statuses  = array(
		'active'   => __( 'Active', 'meiku-charts' ),
		'inactive' => __( 'Installed, inactive', 'meiku-charts' ),
		'missing'  => __( 'Not installed', 'meiku-charts' ),
	);
	?>
	<section id="meiku-charts-ai" class="card meiku-charts-settings__ai" aria-labelledby="meiku-charts-ai-title"
		data-abilities-available="<?php echo $abilities ? 'true' : 'false'; ?>" data-adapter-status="<?php echo esc_attr( $adapter ); ?>"
		data-copy-label="<?php echo esc_attr( __( 'Copy', 'meiku-charts' ) ); ?>" data-copied-label="<?php echo esc_attr( __( 'Copied', 'meiku-charts' ) ); ?>"
		data-copy-success="<?php echo esc_attr( __( 'Copied to clipboard.', 'meiku-charts' ) ); ?>"
		data-copy-error="<?php echo esc_attr( __( 'Could not copy. Select the text and copy it manually.', 'meiku-charts' ) ); ?>">
		<h2 id="meiku-charts-ai-title"><?php esc_html_e( 'Use with your AI assistant', 'meiku-charts' ); ?></h2>
		<div class="meiku-charts-settings__ai-grid">
			<div>
				<ol class="ol-default">
					<li><?php esc_html_e( 'Connect Meiku Charts in ChatGPT or Claude: search for "Meiku Charts" in their apps or connectors and press Connect.', 'meiku-charts' ); ?></li>
					<li><?php esc_html_e( 'Copy a prompt, add your data, and ask your assistant.', 'meiku-charts' ); ?></li>
					<li><?php esc_html_e( 'Paste the answer into a Meiku Chart block. Several charts become several blocks.', 'meiku-charts' ); ?></li>
				</ol>
				<p><?php esc_html_e( 'For other AI clients, use this Model Context Protocol (MCP) address:', 'meiku-charts' ); ?></p>
				<?php meiku_charts_copy_item( 'meiku-charts-mcp-address', __( 'MCP address', 'meiku-charts' ), 'https://meikucharts.com/mcp', __( 'Copy MCP address', 'meiku-charts' ), true ); ?>
			</div>
			<div class="meiku-charts-settings__prompts">
				<h3><?php esc_html_e( 'Prompts to try', 'meiku-charts' ); ?></h3>
				<?php
				meiku_charts_copy_item( 'meiku-charts-chart-prompt', __( 'Chart', 'meiku-charts' ), __( 'Using Meiku Charts, make a chart for my article from this data. Give me the embed code.', 'meiku-charts' ), __( 'Copy chart prompt', 'meiku-charts' ) );
				meiku_charts_copy_item( 'meiku-charts-table-prompt', __( 'Live table', 'meiku-charts' ), __( 'Using Meiku Charts, turn this data into a live table for my article. Give me the embed code.', 'meiku-charts' ), __( 'Copy table prompt', 'meiku-charts' ) );
				meiku_charts_copy_item( 'meiku-charts-wordpress-prompt', __( 'Add directly to WordPress', 'meiku-charts' ), __( 'Using Meiku Charts and my WordPress connection, add a chart to my post. Ask me which post and where to place it.', 'meiku-charts' ), __( 'Copy WordPress prompt', 'meiku-charts' ) );
				?>
			</div>
		</div>
		<div class="meiku-charts-settings__wordpress">
			<h3><?php esc_html_e( 'Let your assistant write into WordPress', 'meiku-charts' ); ?></h3>
			<p><?php esc_html_e( 'Your assistant also needs a connection to this WordPress site. WordPress.com offers official connectors; self-hosted sites can use the official MCP Adapter.', 'meiku-charts' ); ?></p>
			<dl class="meiku-charts-settings__status">
				<div><dt><?php esc_html_e( 'Abilities API', 'meiku-charts' ); ?></dt><dd><?php echo esc_html( $abilities ? __( 'Available', 'meiku-charts' ) : __( 'Not available. Requires WordPress 6.9 or later.', 'meiku-charts' ) ); ?></dd></div>
				<div><dt><?php esc_html_e( 'MCP Adapter', 'meiku-charts' ); ?></dt><dd><?php echo esc_html( $statuses[ $adapter ] ); ?></dd></div>
			</dl>
			<p><?php esc_html_e( 'The WordPress connection uses your editing permissions. Review the post before publishing. This plugin does not install or activate the adapter.', 'meiku-charts' ); ?></p>
			<p><a href="https://developer.wordpress.org/news/2026/02/from-abilities-to-ai-agents-introducing-the-wordpress-mcp-adapter/" target="_blank" rel="noopener noreferrer"><?php esc_html_e( 'WordPress AI connection guide', 'meiku-charts' ); ?></a></p>
		</div>
		<p class="meiku-charts-copy-status" role="status" aria-live="polite" aria-atomic="true"></p>
	</section>
	<?php
}

/** Show setup help without a form or database settings.
 *
 * @return void
 */
function meiku_charts_settings_page() {
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}
	?>
	<div class="wrap meiku-charts-settings">
		<h1><?php esc_html_e( 'Meiku Charts', 'meiku-charts' ); ?></h1>
		<p><?php esc_html_e( 'Add animated charts and live tables to posts and pages.', 'meiku-charts' ); ?></p>
		<?php meiku_charts_ai_help(); ?>
		<div class="meiku-charts-settings__grid">
			<section class="card" aria-labelledby="meiku-charts-setup">
				<h2 id="meiku-charts-setup"><?php esc_html_e( 'Add a chart', 'meiku-charts' ); ?></h2>
				<ol class="ol-default">
					<li><?php esc_html_e( 'Insert a Meiku Chart block in a post or page.', 'meiku-charts' ); ?></li>
					<li><?php esc_html_e( 'Paste embed code or an AI answer, drop a file, or choose an example.', 'meiku-charts' ); ?></li>
					<li><?php esc_html_e( 'Preview your chart, then publish when you are ready.', 'meiku-charts' ); ?></li>
				</ol>
				<p class="meiku-charts-settings__actions">
					<a class="button button-secondary" href="https://meikucharts.com/chart-maker" target="_blank" rel="noopener noreferrer"><?php esc_html_e( 'Create a chart', 'meiku-charts' ); ?> ↗</a>
					<a class="button button-secondary" href="https://meikucharts.com/table-maker" target="_blank" rel="noopener noreferrer"><?php esc_html_e( 'Create a table', 'meiku-charts' ); ?> ↗</a>
					<a href="https://meikucharts.com/docs" target="_blank" rel="noopener noreferrer"><?php esc_html_e( 'Documentation', 'meiku-charts' ); ?></a>
				</p>
				<p><?php esc_html_e( 'In the classic editor or a page builder, place the embed code or JSON inside [meiku_chart]…[/meiku_chart].', 'meiku-charts' ); ?></p>
			</section>
			<section class="card" aria-labelledby="meiku-charts-plans">
				<h2 id="meiku-charts-plans"><?php esc_html_e( 'Free and Pro', 'meiku-charts' ); ?></h2>
				<p><?php esc_html_e( 'Free charts show a small Meiku Charts credit.', 'meiku-charts' ); ?></p>
				<p><?php esc_html_e( 'Pro removes the credit across your site. There is nothing to enter in this plugin.', 'meiku-charts' ); ?></p>
				<p><a href="https://meikucharts.com/pricing" target="_blank" rel="noopener noreferrer"><?php esc_html_e( 'Compare plans', 'meiku-charts' ); ?></a></p>
			</section>
		</div>
		<?php do_action( 'meiku_charts_settings_after_setup' ); ?>
		<details class="card meiku-charts-settings__services">
			<summary><h2><?php esc_html_e( 'External services', 'meiku-charts' ); ?></h2></summary>
			<p><?php esc_html_e( 'Review browser requests, data handling, and local storage.', 'meiku-charts' ); ?></p>
			<?php echo wp_kses_post( meiku_charts_external_services() ); ?>
		</details>
	</div>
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
