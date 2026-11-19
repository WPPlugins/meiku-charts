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
		wp_enqueue_style( 'meiku-charts-library', plugins_url( 'library.css', $file ), array(), '1.1.1' );
		wp_enqueue_script( 'meiku-charts-library', plugins_url( 'library.js', $file ), array( 'wp-i18n' ), '1.1.1', true );
		wp_set_script_translations( 'meiku-charts-library', 'meiku-charts' );
	} elseif ( 'meiku-charts_page_meiku-charts-settings' === $hook ) {
		wp_enqueue_style( 'meiku-charts-admin', plugins_url( 'admin.css', $file ), array(), '1.1.1' );
		wp_enqueue_script( 'meiku-charts-admin', plugins_url( 'admin.js', $file ), array(), '1.1.1', true );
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

/** Explain the chat and direct WordPress paths with current site status.
 *
 * @return void
 */
function meiku_charts_ai_help() {
	$abilities = function_exists( 'wp_register_ability' );
	$adapter   = meiku_charts_adapter_status();
	$ready     = $abilities && 'active' === $adapter;
	?>
	<section id="meiku-charts-ai" class="card meiku-charts-settings__ai" aria-labelledby="meiku-charts-ai-title"
		data-abilities-available="<?php echo $abilities ? 'true' : 'false'; ?>" data-adapter-status="<?php echo esc_attr( $adapter ); ?>"
		data-copy-label="<?php echo esc_attr( __( 'Copy', 'meiku-charts' ) ); ?>" data-copied-label="<?php echo esc_attr( __( 'Copied', 'meiku-charts' ) ); ?>"
		data-copy-success="<?php echo esc_attr( __( 'Copied to clipboard.', 'meiku-charts' ) ); ?>"
		data-copy-error="<?php echo esc_attr( __( 'Could not copy. Select the text and copy it manually.', 'meiku-charts' ) ); ?>">
		<h2 id="meiku-charts-ai-title"><?php esc_html_e( 'Use with your AI assistant', 'meiku-charts' ); ?></h2>
		<p class="meiku-charts-settings__intro"><?php esc_html_e( 'Choose whether you want to paste charts yourself or let your assistant add them to a post.', 'meiku-charts' ); ?></p>
		<div class="meiku-charts-settings__ai-grid">
			<section class="meiku-charts-ai-route" aria-labelledby="meiku-charts-chat-title">
				<p class="meiku-charts-ai-route__label"><span class="dashicons dashicons-format-chat" aria-hidden="true"></span><?php esc_html_e( 'Meiku Charts connection', 'meiku-charts' ); ?></p>
				<h3 id="meiku-charts-chat-title"><?php esc_html_e( 'Create in chat, then paste', 'meiku-charts' ); ?></h3>
				<ol class="ol-default">
					<li><?php esc_html_e( 'In ChatGPT or Claude, find Meiku Charts in Apps or Connectors and connect it.', 'meiku-charts' ); ?></li>
					<li><?php esc_html_e( 'Ask for a chart or table and its embed code. Try a prompt below.', 'meiku-charts' ); ?></li>
					<li><?php esc_html_e( 'Paste the answer into a Meiku Chart block and check the preview.', 'meiku-charts' ); ?></li>
				</ol>
				<p><a href="https://meikucharts.com/docs/mcp"><?php esc_html_e( 'Meiku Charts connection guide', 'meiku-charts' ); ?></a></p>
				<?php meiku_charts_copy_item( 'meiku-charts-mcp-address', __( 'MCP address for other AI apps', 'meiku-charts' ), 'https://meikucharts.com/mcp', __( 'Copy MCP address', 'meiku-charts' ), true ); ?>
			</section>
			<section class="meiku-charts-ai-route" aria-labelledby="meiku-charts-wordpress-title">
				<p class="meiku-charts-ai-route__label"><span class="dashicons dashicons-admin-site-alt3" aria-hidden="true"></span><?php esc_html_e( 'Meiku Charts and WordPress connections', 'meiku-charts' ); ?></p>
				<h3 id="meiku-charts-wordpress-title"><?php esc_html_e( 'Let your assistant edit posts', 'meiku-charts' ); ?></h3>
				<ol class="ol-default">
					<li><?php esc_html_e( 'Connect Meiku Charts in your AI app first.', 'meiku-charts' ); ?></li>
					<li><a href="https://github.com/WordPress/mcp-adapter/releases/latest"><?php esc_html_e( 'Download the official MCP Adapter', 'meiku-charts' ); ?></a>. <?php esc_html_e( 'In Plugins → Add New Plugin, upload the ZIP and activate it.', 'meiku-charts' ); ?></li>
					<li><a href="https://learn.wordpress.org/lesson/the-mcp-adapter/"><?php esc_html_e( 'Follow the WordPress setup guide', 'meiku-charts' ); ?></a> <?php esc_html_e( 'to connect your AI app to this site.', 'meiku-charts' ); ?></li>
				</ol>
				<p><?php esc_html_e( 'On WordPress.com, use its official connector instead. Check whether it offers the Meiku Charts actions before trying the prompts below.', 'meiku-charts' ); ?> <a href="https://wordpress.com/support/mcp/"><?php esc_html_e( 'WordPress.com setup guide', 'meiku-charts' ); ?></a></p>
				<div class="meiku-charts-connection <?php echo $ready ? 'is-ready' : 'needs-setup'; ?>">
					<p class="meiku-charts-connection__title">
						<span class="dashicons <?php echo $ready ? 'dashicons-yes-alt' : 'dashicons-admin-plugins'; ?>" aria-hidden="true"></span>
						<strong><?php echo esc_html( $ready ? __( 'Ready', 'meiku-charts' ) : __( 'Finish WordPress setup', 'meiku-charts' ) ); ?></strong>
					</p>
				<dl class="meiku-charts-settings__status">
					<div>
						<dt><?php esc_html_e( 'Abilities API', 'meiku-charts' ); ?></dt>
						<dd><?php echo esc_html( $abilities ? __( 'Ready for chart actions.', 'meiku-charts' ) : __( 'Update WordPress to 6.9 or later.', 'meiku-charts' ) ); ?></dd>
					</div>
					<div>
						<dt><?php esc_html_e( 'MCP Adapter', 'meiku-charts' ); ?></dt>
						<dd>
							<?php if ( 'active' === $adapter ) : ?>
								<?php esc_html_e( 'Active. Connect your AI app to this site.', 'meiku-charts' ); ?>
							<?php elseif ( 'inactive' === $adapter ) : ?>
								<a href="<?php echo esc_url( admin_url( 'plugins.php' ) ); ?>"><?php esc_html_e( 'Installed. Open Plugins to activate it.', 'meiku-charts' ); ?></a>
							<?php else : ?>
								<?php esc_html_e( 'Not installed. See step 2 above.', 'meiku-charts' ); ?>
							<?php endif; ?>
						</dd>
					</div>
				</dl>
					<?php if ( 'missing' === $adapter ) : ?>
						<a class="button button-primary" href="https://github.com/WordPress/mcp-adapter/releases/latest"><?php esc_html_e( 'Install MCP Adapter', 'meiku-charts' ); ?></a>
					<?php elseif ( 'inactive' === $adapter ) : ?>
						<a class="button button-primary" href="<?php echo esc_url( admin_url( 'plugins.php' ) ); ?>"><?php esc_html_e( 'Activate MCP Adapter', 'meiku-charts' ); ?></a>
					<?php elseif ( ! $abilities ) : ?>
						<a class="button button-primary" href="<?php echo esc_url( admin_url( 'update-core.php' ) ); ?>"><?php esc_html_e( 'Update WordPress', 'meiku-charts' ); ?></a>
					<?php endif; ?>
				</div>
				<p><?php esc_html_e( 'Your assistant uses your editing permissions. Review the post before publishing.', 'meiku-charts' ); ?></p>
			</section>
		</div>
		<div class="meiku-charts-settings__prompts">
			<h3><?php esc_html_e( 'Prompts to try', 'meiku-charts' ); ?></h3>
			<h4><?php esc_html_e( 'Create in chat', 'meiku-charts' ); ?></h4>
			<div class="meiku-charts-prompt-grid">
				<?php
				meiku_charts_copy_item( 'meiku-charts-chart-prompt', __( 'Chart', 'meiku-charts' ), __( 'Using Meiku Charts, make a chart for my article from this data. Give me the embed code.', 'meiku-charts' ), __( 'Copy chart prompt', 'meiku-charts' ), false, __( 'A column chart of monthly sales', 'meiku-charts' ), 'dashicons-chart-bar' );
				meiku_charts_copy_item( 'meiku-charts-table-prompt', __( 'Live table', 'meiku-charts' ), __( 'Using Meiku Charts, turn this data into a live table for my article. Give me the embed code.', 'meiku-charts' ), __( 'Copy table prompt', 'meiku-charts' ), false, __( 'A sortable table of products and stock', 'meiku-charts' ), 'dashicons-editor-table' );
				?>
			</div>
			<h4><?php esc_html_e( 'Work in WordPress', 'meiku-charts' ); ?></h4>
			<div class="meiku-charts-prompt-grid meiku-charts-prompt-grid--wordpress">
				<?php
				meiku_charts_copy_item( 'meiku-charts-wordpress-prompt', __( 'Add directly to WordPress', 'meiku-charts' ), __( 'Using Meiku Charts and my WordPress connection, add a chart to my post. Ask me which post and where to place it.', 'meiku-charts' ), __( 'Copy WordPress prompt', 'meiku-charts' ), false, __( 'A chart below the revenue paragraph', 'meiku-charts' ), 'dashicons-insert' );
				meiku_charts_copy_item( 'meiku-charts-find-prompt', __( 'Find charts in a post', 'meiku-charts' ), __( 'Which Meiku Charts are in my WordPress post? Ask me which post, then show each chart title, type, and location.', 'meiku-charts' ), __( 'Copy find charts prompt', 'meiku-charts' ), false, __( 'Two charts and where to find them', 'meiku-charts' ), 'dashicons-search' );
				meiku_charts_copy_item( 'meiku-charts-update-prompt', __( 'Update a chart', 'meiku-charts' ), __( 'Update the revenue chart in my WordPress post with these numbers. Ask me which post, then find and replace the chart in its current place.', 'meiku-charts' ), __( 'Copy update chart prompt', 'meiku-charts' ), false, __( 'New numbers in the existing revenue chart', 'meiku-charts' ), 'dashicons-update' );
				?>
			</div>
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
