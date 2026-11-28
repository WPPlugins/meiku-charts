<?php
/**
 * Shared admin chrome, setup, and help screens.
 *
 * @package MeikuCharts
 */

defined( 'ABSPATH' ) || exit;

/**
 * Print a decorative Meiku icon.
 *
 * @param string $name Bundled asset filename.
 * @param int    $size Icon dimensions in pixels.
 * @return void
 */
function meiku_charts_admin_icon( $name, $size = 24 ) {
	$url = plugins_url( 'icons/' . $name, dirname( __DIR__ ) . '/meiku-charts.php' );
	?>
	<img src="<?php echo esc_url( $url ); ?>" width="<?php echo esc_attr( $size ); ?>" height="<?php echo esc_attr( $size ); ?>" alt="">
	<?php
}

/**
 * Print the visual marker and screen-reader hint for a new tab.
 *
 * @return void
 */
function meiku_charts_external_mark() {
	?>
	<svg width="12" height="12" viewBox="0 0 16 16" fill="none" aria-hidden="true" focusable="false">
		<path d="M4 12L12 4m-6 0h6v6" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"/>
	</svg>
	<span class="screen-reader-text"><?php esc_html_e( '(opens in a new tab)', 'meiku-charts' ); ?></span>
	<?php
}

/**
 * Render the consistent plugin header inside WordPress admin.
 *
 * @param string $active Current plugin screen.
 * @param bool   $has_published Whether the inventory has an editable published placement.
 * @return void
 */
function meiku_charts_admin_header( $active, $has_published = null ) {
	$tabs = array(
		'library'     => array( __( 'All charts', 'meiku-charts' ), 'nav-library.svg' ),
		'connections' => array( __( 'Connections', 'meiku-charts' ), 'nav-mcp.svg' ),
		'help'        => array( __( 'Help', 'meiku-charts' ), 'nav-docs.svg' ),
	);
	if ( ! current_user_can( 'manage_options' ) ) {
		unset( $tabs['connections'] );
	}
	?>
	<div class="meiku-admin-header">
		<div class="meiku-admin-identity">
			<?php meiku_charts_admin_icon( 'meiku-logo.png', 42 ); ?>
			<div><strong><?php esc_html_e( 'Meiku Charts', 'meiku-charts' ); ?></strong><span>WordPress</span></div>
		</div>
		<nav class="meiku-admin-tabs" aria-label="<?php esc_attr_e( 'Meiku Charts', 'meiku-charts' ); ?>">
			<?php foreach ( $tabs as $tab => list( $title, $icon ) ) : ?>
				<a href="<?php echo esc_url( admin_url( 'admin.php?page=meiku-charts-' . $tab ) ); ?>"
					<?php
					if ( $active === $tab ) :
						?>
						aria-current="page"<?php endif; ?>>
					<?php meiku_charts_admin_icon( $icon ); ?>
					<span><?php echo esc_html( $title ); ?></span>
				</a>
			<?php endforeach; ?>
		</nav>
		<?php if ( 'move' !== $active ) : ?>
		<a class="button meiku-button-primary meiku-admin-add" href="<?php echo esc_url( meiku_charts_new_url() ); ?>">
			<span aria-hidden="true">+</span><?php esc_html_e( 'Add a chart', 'meiku-charts' ); ?>
		</a>
		<?php endif; ?>
	</div>
	<?php
	meiku_charts_review_notice( $has_published );
}

/**
 * Show one local brand scene on an introductory admin surface.
 *
 * @param string $name Image name in the release inventory.
 * @param int    $height Natural image height.
 * @param string $alt Localized description of the scene.
 * @return void
 */
function meiku_charts_admin_scene( $name, $height, $alt ) {
	?>
	<figure class="meiku-admin-scene">
		<img src="<?php echo esc_url( plugins_url( 'images/' . $name . '.webp', dirname( __DIR__ ) . '/meiku-charts.php' ) ); ?>"
			width="936" height="<?php echo esc_attr( $height ); ?>" loading="lazy" decoding="async" alt="<?php echo esc_attr( $alt ); ?>">
	</figure>
	<?php
}

/**
 * Offer a review once the user has a published chart or table.
 *
 * @param bool|null $has_published Optional result from the inventory already loaded.
 * @return void
 */
function meiku_charts_review_notice( $has_published ) {
	if ( get_user_meta( get_current_user_id(), '_meiku_charts_review_dismissed', true ) ) {
		return;
	}
	if ( null === $has_published ) {
		$has_published = meiku_charts_has_published_item( meiku_charts_library_inventory() );
	}
	if ( ! $has_published ) {
		return;
	}
	?>
	<form class="meiku-review" method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" rel="noopener" data-meiku-review>
		<input type="hidden" name="action" value="meiku_charts_review">
		<?php wp_nonce_field( 'meiku_charts_review' ); ?>
		<p><?php esc_html_e( 'Enjoying Meiku Charts? A short review helps others find it.', 'meiku-charts' ); ?></p>
		<div class="meiku-actions">
			<button class="button" type="submit" name="meiku_review_choice" value="review" formtarget="_blank" data-meiku-leave-review>
				<?php esc_html_e( 'Leave a review', 'meiku-charts' ); ?> <?php meiku_charts_external_mark(); ?>
			</button>
			<button class="button meiku-button-quiet" type="submit" name="meiku_review_choice" value="dismiss"><?php esc_html_e( 'Don’t show again', 'meiku-charts' ); ?></button>
		</div>
	</form>
	<?php
}

/**
 * Record either review action before navigating away.
 *
 * @return void
 */
function meiku_charts_review_action() {
	if ( ! current_user_can( 'edit_posts' ) ) {
		return;
	}
	check_admin_referer( 'meiku_charts_review' );
	$choice = isset( $_POST['meiku_review_choice'] ) ? sanitize_key( wp_unslash( $_POST['meiku_review_choice'] ) ) : '';
	if ( in_array( $choice, array( 'review', 'dismiss' ), true ) ) {
		update_user_meta( get_current_user_id(), '_meiku_charts_review_dismissed', true );
	}
	if ( 'review' === $choice ) {
		// phpcs:ignore WordPress.Security.SafeRedirect.wp_redirect_wp_redirect -- A fixed WordPress.org destination with no user input.
		wp_redirect( 'https://wordpress.org/support/plugin/meiku-charts/reviews/#new-post' );
		exit;
	}
	$back = wp_get_referer();
	wp_safe_redirect( $back ? $back : admin_url( 'admin.php?page=meiku-charts-library' ) );
	exit;
}
add_action( 'admin_post_meiku_charts_review', 'meiku_charts_review_action' );

/**
 * Render a live example using the same table component as a post.
 *
 * @return void
 */
function meiku_charts_admin_demo() {
	$spec = array(
		'type'    => 'table',
		'theme'   => 'editorial',
		'title'   => __( 'The weekend menu', 'meiku-charts' ),
		'options' => array(
			'search' => true,
			'mobile' => 'scroll',
		),
		'data'    => array(
			'columns' => array(
				__( 'Drink', 'meiku-charts' ),
				array(
					'name'   => __( 'Price', 'meiku-charts' ),
					'kind'   => 'number',
					'format' => 'currency:USD',
				),
			),
			'rows'    => array(
				array( __( 'Latte', 'meiku-charts' ), 5 ),
				array( __( 'Cold brew', 'meiku-charts' ), 5.50 ),
				array( __( 'Espresso', 'meiku-charts' ), 3 ),
				array( __( 'Flat white', 'meiku-charts' ), 5.25 ),
			),
		),
	);
	// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- JSON_HEX escapes HTML delimiters; the helper safely serializes the element.
	echo meiku_charts_embed_markup( wp_json_encode( $spec, JSON_HEX_TAG | JSON_HEX_AMP ), array( 'dataFallback' => true ), '', true );
}

/**
 * Print one external link with the native new-tab behavior.
 *
 * @param string $url Destination.
 * @param string $text Visible link label.
 * @param string $classes Optional link classes.
 * @return void
 */
function meiku_charts_admin_link( $url, $text, $classes = 'button' ) {
	?>
	<a class="<?php echo esc_attr( $classes ); ?>" href="<?php echo esc_url( $url ); ?>" target="_blank" rel="noopener noreferrer">
		<?php echo esc_html( $text ); ?> <?php meiku_charts_external_mark(); ?>
	</a>
	<?php
}

/**
 * Render the two connection routes.
 *
 * @return void
 */
function meiku_charts_admin_ai() {
	$abilities = function_exists( 'wp_register_ability' );
	$adapter   = meiku_charts_adapter_status();
	$ready     = $abilities && 'active' === $adapter;
	$directory = array(
		array( 'ChatGPT', 'openai.svg', 'https://chatgpt.com/plugins/plugin_asdk_app_6ad500b314d48191a5e08b6572b9ece8', __( 'OpenAI · Plugin Directory', 'meiku-charts' ) ),
		array( 'Claude', 'claude.svg', 'https://claude.ai/directory/2ccae67c-3ed9-4b83-9888-79448e878934', __( 'Anthropic · Connector Directory', 'meiku-charts' ) ),
	);
	if ( ! $abilities ) {
		$next = array( admin_url( 'update-core.php' ), __( 'Update WordPress', 'meiku-charts' ) );
		$note = __( 'Update WordPress to 6.9 or later.', 'meiku-charts' );
	} elseif ( 'missing' === $adapter ) {
		$next = array( 'https://github.com/WordPress/mcp-adapter/releases/latest', __( 'Install MCP Adapter', 'meiku-charts' ) );
		$note = __( 'Download the official adapter, then upload and activate it in Plugins.', 'meiku-charts' );
	} elseif ( 'inactive' === $adapter ) {
		$next = array( admin_url( 'plugins.php' ), __( 'Activate MCP Adapter', 'meiku-charts' ) );
		$note = __( 'Installed. Open Plugins to activate it.', 'meiku-charts' );
	} else {
		$next = array( 'https://learn.wordpress.org/lesson/the-mcp-adapter/', __( 'Connection guide', 'meiku-charts' ) );
		$note = __( 'Active. Connect your AI app to this site.', 'meiku-charts' );
	}
	?>
	<div id="meiku-charts-ai" class="meiku-connections-grid meiku-charts-settings__ai"
		data-abilities-available="<?php echo $abilities ? 'true' : 'false'; ?>" data-adapter-status="<?php echo esc_attr( $adapter ); ?>"
		data-copy-label="<?php esc_attr_e( 'Copy', 'meiku-charts' ); ?>" data-copied-label="<?php esc_attr_e( 'Copied', 'meiku-charts' ); ?>"
		data-copy-success="<?php esc_attr_e( 'Copied to clipboard.', 'meiku-charts' ); ?>"
		data-copy-error="<?php esc_attr_e( 'Could not copy. Select the text and copy it manually.', 'meiku-charts' ); ?>">
		<section class="meiku-panel meiku-section" aria-labelledby="meiku-charts-chat-title">
			<div class="meiku-section-title">
				<?php meiku_charts_admin_icon( 'nav-mcp.svg', 24 ); ?>
				<div>
					<p class="meiku-eyebrow"><?php esc_html_e( 'Meiku Charts connector', 'meiku-charts' ); ?></p>
					<h2 id="meiku-charts-chat-title"><?php esc_html_e( 'Make a chart in chat', 'meiku-charts' ); ?></h2>
				</div>
			</div>
			<p><?php esc_html_e( 'Open Meiku Charts from the ChatGPT or Claude directory. Ask for a chart, then paste its embed into WordPress.', 'meiku-charts' ); ?></p>
			<div class="meiku-directory">
				<?php foreach ( $directory as list( $name, $icon, $url, $source ) ) : ?>
					<a href="<?php echo esc_url( $url ); ?>" target="_blank" rel="noopener noreferrer">
						<?php meiku_charts_admin_icon( $icon ); ?>
						<span><strong><?php echo esc_html( $name ); ?></strong><small><?php echo esc_html( $source ); ?></small></span>
						<?php meiku_charts_external_mark(); ?>
					</a>
				<?php endforeach; ?>
			</div>
			<div class="meiku-actions">
				<span id="meiku-sample-prompt" hidden><?php esc_html_e( 'Using Meiku Charts, make a chart for my article from this data. Give me the embed code.', 'meiku-charts' ); ?></span>
				<button class="button" type="button" data-copy-target="meiku-sample-prompt" data-copy-context="<?php esc_attr_e( 'Chart', 'meiku-charts' ); ?>">
					<?php esc_html_e( 'Copy a sample prompt', 'meiku-charts' ); ?>
				</button>
			</div>
			<details class="meiku-disclosure meiku-connection-details">
				<summary><?php esc_html_e( 'More sample prompts', 'meiku-charts' ); ?></summary>
				<div class="meiku-connection-body">
				<?php meiku_charts_copy_item( 'meiku-charts-table-prompt', __( 'Live table', 'meiku-charts' ), __( 'Using Meiku Charts, turn this data into a live table for my article. Give me the embed code.', 'meiku-charts' ), __( 'Copy table prompt', 'meiku-charts' ), false, __( 'A sortable table of products and stock', 'meiku-charts' ), 'dashicons-editor-table' ); ?>
				</div>
			</details>
			<details class="meiku-disclosure meiku-connection-details">
				<summary><?php esc_html_e( 'Other MCP clients', 'meiku-charts' ); ?></summary>
				<div class="meiku-connection-body">
				<ul class="meiku-clients">
					<?php
					$clients = array(
						'Cursor'  => 'cursor.svg',
						'Cline'   => 'cline.svg',
						'VS Code' => 'visualstudiocode.svg',
						'Mistral' => 'mistralai.svg',
						'Zed'     => 'zedindustries.svg',
					);
					foreach ( $clients as $name => $icon ) :
						?>
						<li><?php meiku_charts_admin_icon( $icon, 18 ); ?><?php echo esc_html( $name ); ?></li>
					<?php endforeach; ?>
				</ul>
				<?php meiku_charts_copy_item( 'meiku-charts-mcp-address', __( 'MCP address for other AI apps', 'meiku-charts' ), 'https://meikucharts.com/mcp', __( 'Copy MCP address', 'meiku-charts' ), true ); ?>
				<?php meiku_charts_admin_link( 'https://meikucharts.com/docs/mcp', __( 'Meiku Charts connection guide', 'meiku-charts' ), 'button meiku-button-quiet' ); ?>
				</div>
			</details>
		</section>
		<section class="meiku-panel meiku-section" aria-labelledby="meiku-charts-wordpress-title">
			<div class="meiku-section-title">
				<?php
				// phpcs:ignore WordPress.WP.CapitalPDangit.MisspelledInText -- Bundled asset path is case-sensitive.
				meiku_charts_admin_icon( 'wordpress.svg', 24 );
				?>
				<div>
					<p class="meiku-eyebrow"><?php esc_html_e( 'WordPress MCP Adapter', 'meiku-charts' ); ?></p>
					<h2 id="meiku-charts-wordpress-title"><?php esc_html_e( 'Edit a post with your assistant', 'meiku-charts' ); ?></h2>
				</div>
			</div>
			<p><?php esc_html_e( 'Give your AI client access to chart actions in the posts its WordPress user can edit.', 'meiku-charts' ); ?></p>
			<dl class="meiku-connection-status">
				<div><dt><?php esc_html_e( 'Abilities API', 'meiku-charts' ); ?></dt>
					<dd><span class="meiku-badge <?php echo $abilities ? 'meiku-badge-ready' : ''; ?>"><?php echo esc_html( $abilities ? __( 'Available', 'meiku-charts' ) : __( 'Unavailable', 'meiku-charts' ) ); ?></span></dd>
				</div>
				<div><dt><?php esc_html_e( 'Official MCP Adapter', 'meiku-charts' ); ?></dt>
					<dd><span class="meiku-badge <?php echo $ready ? 'meiku-badge-ready meiku-adapter-ready' : ''; ?>">
						<?php
						if ( $ready ) {
							esc_html_e( 'Ready', 'meiku-charts' );
						} elseif ( 'missing' === $adapter ) {
							esc_html_e( 'Not installed', 'meiku-charts' );
						} elseif ( 'inactive' === $adapter ) {
							esc_html_e( 'Installed', 'meiku-charts' );
						} else {
							esc_html_e( 'Active', 'meiku-charts' );
						}
						?>
					</span></dd>
				</div>
			</dl>
			<p><?php echo esc_html( $note ); ?></p>
			<div class="meiku-actions">
				<a class="button meiku-button-dark" href="<?php echo esc_url( $next[0] ); ?>"><?php echo esc_html( $next[1] ); ?></a>
			</div>
			<details class="meiku-disclosure meiku-connection-details">
				<summary><?php esc_html_e( 'Prompts to try', 'meiku-charts' ); ?></summary>
				<div class="meiku-connection-body">
				<p><?php esc_html_e( 'Your assistant uses your editing permissions. Review the post before publishing.', 'meiku-charts' ); ?></p>
				<?php
				meiku_charts_copy_item( 'meiku-charts-wordpress-prompt', __( 'Add directly to WordPress', 'meiku-charts' ), __( 'Using Meiku Charts and my WordPress connection, add a chart to my post. Ask me which post and where to place it.', 'meiku-charts' ), __( 'Copy WordPress prompt', 'meiku-charts' ), false, __( 'A chart below the revenue paragraph', 'meiku-charts' ), 'dashicons-insert' );
				meiku_charts_copy_item( 'meiku-charts-find-prompt', __( 'Find charts in a post', 'meiku-charts' ), __( 'Which Meiku Charts are in my WordPress post? Ask me which post, then show each chart title, type, and location.', 'meiku-charts' ), __( 'Copy find charts prompt', 'meiku-charts' ), false, __( 'Two charts and where to find them', 'meiku-charts' ), 'dashicons-search' );
				meiku_charts_copy_item( 'meiku-charts-update-prompt', __( 'Update a chart', 'meiku-charts' ), __( 'Update the revenue chart in my WordPress post with these numbers. Ask me which post, then find and replace the chart in its current place.', 'meiku-charts' ), __( 'Copy update chart prompt', 'meiku-charts' ), false, __( 'New numbers in the existing revenue chart', 'meiku-charts' ), 'dashicons-update' );
				meiku_charts_admin_link( 'https://wordpress.com/support/mcp/', __( 'WordPress.com setup guide', 'meiku-charts' ), 'button meiku-button-quiet' );
				?>
				</div>
			</details>
		</section>
		<section id="meiku-send-to-wordpress" class="meiku-panel meiku-section meiku-return-guide" aria-labelledby="meiku-return-guide-title">
			<div class="meiku-section-title">
				<?php meiku_charts_admin_icon( 'chart.svg', 24 ); ?>
				<div>
					<p class="meiku-eyebrow"><span class="meiku-badge"><?php esc_html_e( 'Free', 'meiku-charts' ); ?></span></p>
					<h2 id="meiku-return-guide-title"><?php esc_html_e( 'Fix a chart without copying code', 'meiku-charts' ); ?></h2>
				</div>
			</div>
			<div class="meiku-return-guide-body">
				<ol class="meiku-return-steps" role="list">
					<li><span class="dashicons dashicons-edit" aria-hidden="true"></span>
						<span><?php esc_html_e( 'Open your post and hover or focus a chart. Choose Edit chart.', 'meiku-charts' ); ?></span></li>
					<li><span class="dashicons dashicons-chart-bar" aria-hidden="true"></span>
						<span><?php esc_html_e( 'Edit the data in Chart Maker or Table Maker.', 'meiku-charts' ); ?></span></li>
					<li><span class="dashicons dashicons-yes-alt" aria-hidden="true"></span>
						<span><?php esc_html_e( 'Send to WordPress updates the post. Use Undo to bring back the previous chart.', 'meiku-charts' ); ?></span></li>
				</ol>
				<details class="meiku-disclosure">
					<summary><?php esc_html_e( 'Show example', 'meiku-charts' ); ?></summary>
					<?php $plugin_file = dirname( __DIR__ ) . '/meiku-charts.php'; ?>
					<picture>
						<source media="(max-width: 782px)" width="390" height="192" srcset="<?php echo esc_url( plugins_url( 'images/send-to-wordpress-mobile.webp', $plugin_file ) ); ?>">
						<img src="<?php echo esc_url( plugins_url( 'images/send-to-wordpress.webp', $plugin_file ) ); ?>" width="936" height="101" loading="lazy" decoding="async"
							alt="<?php esc_attr_e( 'The source post appears beside Send to WordPress.', 'meiku-charts' ); ?>">
					</picture>
				</details>
			</div>
		</section>
		<p class="meiku-charts-copy-status" role="status" aria-live="polite" aria-atomic="true"></p>
	</div>
	<?php
}

/**
 * Show a local credit preview and the plan comparison.
 *
 * @return void
 */
function meiku_charts_admin_branding() {
	$credits = array(
		'meiku'  => array( __( 'Meiku credit', 'meiku-charts' ), __( 'Made with Meiku Charts', 'meiku-charts' ) ),
		'custom' => array( __( 'Your credit', 'meiku-charts' ), __( 'Editorial Studio data desk', 'meiku-charts' ) ),
		'none'   => array( __( 'No credit', 'meiku-charts' ), '' ),
	);
	?>
	<section class="meiku-panel meiku-section meiku-branding" aria-labelledby="meiku-branding-title">
		<div class="meiku-section-title">
			<?php meiku_charts_admin_icon( 'nav-pricing.svg', 24 ); ?>
			<div>
				<p class="meiku-eyebrow"><?php esc_html_e( 'Branding', 'meiku-charts' ); ?> <span class="meiku-badge meiku-badge-pro"><?php esc_html_e( 'Pro', 'meiku-charts' ); ?></span></p>
				<h2 id="meiku-branding-title"><?php esc_html_e( 'Make the credit line yours', 'meiku-charts' ); ?></h2>
			</div>
		</div>
		<p><?php esc_html_e( 'Try the same chart with your credit or with the credit removed. This preview changes the example only.', 'meiku-charts' ); ?></p>
		<details class="meiku-disclosure"><summary><?php esc_html_e( 'Show example', 'meiku-charts' ); ?></summary>
		<div class="meiku-actions" role="group" aria-label="<?php esc_attr_e( 'Preview credit', 'meiku-charts' ); ?>">
			<?php foreach ( $credits as $id => list( $label, $line ) ) : ?>
				<button class="button" type="button" aria-pressed="<?php echo 'meiku' === $id ? 'true' : 'false'; ?>"
					data-preview-credit="<?php echo esc_attr( $line ); ?>"><?php echo esc_html( $label ); ?></button>
			<?php endforeach; ?>
		</div>
		<figure class="meiku-credit-preview">
			<img src="<?php echo esc_url( plugins_url( 'icons/credit-chart.png', dirname( __DIR__ ) . '/meiku-charts.php' ) ); ?>"
				alt="<?php esc_attr_e( 'Orders by channel: Direct 24, Search 38, Email 31, Partners 17.', 'meiku-charts' ); ?>">
			<figcaption><span data-credit-line role="status"><?php esc_html_e( 'Made with Meiku Charts', 'meiku-charts' ); ?></span></figcaption>
		</figure></details>
		<div class="meiku-actions">
			<?php meiku_charts_admin_link( 'https://meikucharts.com/pricing', __( 'Compare plans', 'meiku-charts' ), 'button meiku-button-dark' ); ?>
		</div>
	</section>
	<?php
}

/**
 * Show account-independent connection options.
 *
 * @return void
 */
function meiku_charts_connections_screen() {
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}
	meiku_charts_enqueue_service();
	?>
	<div class="wrap meiku-admin">
		<?php meiku_charts_admin_header( 'connections' ); ?>
		<div class="meiku-screen-heading">
			<h1 tabindex="-1"><?php esc_html_e( 'Connections', 'meiku-charts' ); ?></h1>
			<p><?php esc_html_e( 'Choose how charts get their data and how your team edits them.', 'meiku-charts' ); ?></p>
		</div>
		<div class="meiku-connections-grid meiku-all-connections">
		<?php meiku_charts_admin_ai(); ?>
			<section class="meiku-panel meiku-section">
				<div class="meiku-section-title">
					<?php meiku_charts_admin_icon( 'table.svg', 24 ); ?>
					<div>
						<p class="meiku-eyebrow"><?php esc_html_e( 'Free', 'meiku-charts' ); ?></p>
						<h2><?php esc_html_e( 'Bring your tables', 'meiku-charts' ); ?></h2>
					</div>
				</div>
				<?php meiku_charts_admin_scene( 'maker-help', 527, __( 'A Meiku character selects a color for a chart.', 'meiku-charts' ) ); ?>
				<p><?php esc_html_e( 'Review your existing tables and choose which ones to move.', 'meiku-charts' ); ?></p>
				<?php meiku_charts_move_link(); ?>
			</section>
			<section class="meiku-panel meiku-section" aria-labelledby="meiku-sheets-title">
				<div class="meiku-section-title">
					<?php meiku_charts_admin_icon( 'nav-sheets.svg', 24 ); ?>
					<div>
						<p class="meiku-eyebrow">Google Sheets</p>
						<h2 id="meiku-sheets-title"><?php esc_html_e( 'Keep a table current from a sheet', 'meiku-charts' ); ?></h2>
					</div>
				</div>
				<?php meiku_charts_admin_scene( 'sheets-connection', 468, __( 'The Meiku duo compares a spreadsheet with its chart.', 'meiku-charts' ) ); ?>
				<p><strong><?php esc_html_e( 'Import once.', 'meiku-charts' ); ?></strong> <?php esc_html_e( 'Copy the current rows into Table Maker for free.', 'meiku-charts' ); ?></p>
				<p><strong><?php esc_html_e( 'Keep in sync.', 'meiku-charts' ); ?></strong> <span class="meiku-badge meiku-badge-pro"><?php esc_html_e( 'Pro', 'meiku-charts' ); ?></span> <?php esc_html_e( 'On Pro and Team, live tables update automatically when readers visit.', 'meiku-charts' ); ?> <?php esc_html_e( 'Paste the live embed into a Meiku Chart block — it stays in sync.', 'meiku-charts' ); ?></p>
				<details class="meiku-disclosure"><summary><?php esc_html_e( 'Show example', 'meiku-charts' ); ?></summary>
				<div class="meiku-demo-table"><?php meiku_charts_admin_demo(); ?></div></details>
				<div class="meiku-actions">
					<?php
					meiku_charts_admin_link( 'https://meikucharts.com/embed-google-sheets', __( 'See how it works', 'meiku-charts' ) );
					meiku_charts_admin_link( 'https://meikucharts.com/table-maker', __( 'Open Table Maker', 'meiku-charts' ), 'button meiku-button-quiet' );
					?>
				</div>
			</section>
			<?php meiku_charts_admin_branding(); ?>
		</div>
		<?php do_action( 'meiku_charts_settings_after_setup' ); ?>
	</div>
	<?php
}

/**
 * Show answers to common questions.
 *
 * @return void
 */
function meiku_charts_help_screen() {
	if ( ! current_user_can( 'edit_posts' ) ) {
		return;
	}
	$answers = array(
		array( __( 'What happens if I deactivate the plugin?', 'meiku-charts' ), __( 'Blocks saved with the current version show a static table. Shortcodes appear as text.', 'meiku-charts' ) ),
		array( __( 'Add a chart or table', 'meiku-charts' ), __( 'Insert a Meiku Chart block in a post or page. Paste your embed code or try an example. Preview the result before publishing.', 'meiku-charts' ) ),
		array( __( 'Live charts and tables', 'meiku-charts' ), __( 'Edit a live chart in your Meiku Charts library. Changes appear in every post that uses its live embed.', 'meiku-charts' ) ),
		array( __( 'Edit an existing chart', 'meiku-charts' ), __( 'On your post, choose Edit chart → make your changes → Send to WordPress. Use Undo to revert.', 'meiku-charts' ), 'return' ),
		array( __( 'Use the classic editor or a page builder', 'meiku-charts' ), __( 'In the classic editor or a page builder, place the embed code or JSON inside [meiku_chart]…[/meiku_chart].', 'meiku-charts' ) ),
		array( __( 'Check what an AI assistant can edit', 'meiku-charts' ), __( 'Your assistant uses your editing permissions. Review the post before publishing.', 'meiku-charts' ) ),
	);
	?>
	<div class="wrap meiku-admin">
		<?php meiku_charts_admin_header( 'help' ); ?>
		<div class="meiku-screen-heading">
			<h1 tabindex="-1"><?php esc_html_e( 'Help', 'meiku-charts' ); ?></h1>
			<p><?php esc_html_e( 'Find answers for charts, tables and embeds in WordPress.', 'meiku-charts' ); ?></p>
		</div>
		<div class="meiku-connections-grid">
			<section class="meiku-panel meiku-section" aria-labelledby="meiku-help-common">
				<h2 id="meiku-help-common"><?php esc_html_e( 'Common tasks', 'meiku-charts' ); ?></h2>
				<?php foreach ( $answers as $task ) : ?>
					<details class="meiku-disclosure">
						<summary><?php echo esc_html( $task[0] ); ?></summary>
						<p><?php echo esc_html( $task[1] ); ?></p>
						<?php if ( 'return' === ( $task[2] ?? '' ) ) : ?>
							<p><?php esc_html_e( 'Select the block to open Chart Maker or Table Maker. Choose Replace to preview new embed code.', 'meiku-charts' ); ?></p>
							<?php if ( current_user_can( 'manage_options' ) ) : ?>
								<p><a href="<?php echo esc_url( admin_url( 'admin.php?page=meiku-charts-connections#meiku-send-to-wordpress' ) ); ?>">
									<?php esc_html_e( 'See Send to WordPress in Connections', 'meiku-charts' ); ?>
								</a></p>
							<?php endif; ?>
						<?php endif; ?>
					</details>
				<?php endforeach; ?>
				<p class="meiku-help-move"><a href="<?php echo esc_url( admin_url( 'admin.php?page=meiku-charts-move' ) ); ?>"><?php esc_html_e( 'Find tables to move', 'meiku-charts' ); ?></a></p>
			</section>
			<section class="meiku-panel meiku-section" aria-labelledby="meiku-help-docs">
				<h2 id="meiku-help-docs"><?php esc_html_e( 'Documentation and support', 'meiku-charts' ); ?></h2>
				<p><?php esc_html_e( 'Read the guides or contact support for help with a chart.', 'meiku-charts' ); ?></p>
				<?php meiku_charts_admin_scene( 'maker-help', 527, __( 'A Meiku character selects a color for a chart.', 'meiku-charts' ) ); ?>
				<div class="meiku-actions">
					<?php meiku_charts_admin_link( 'https://meikucharts.com/docs', __( 'Documentation', 'meiku-charts' ), 'button meiku-button-dark' ); ?>
					<a class="button" href="mailto:support@meikucharts.com"><?php esc_html_e( 'Contact support', 'meiku-charts' ); ?></a>
				</div>
				<details class="meiku-disclosure">
					<summary><?php esc_html_e( 'External services', 'meiku-charts' ); ?></summary>
					<?php echo wp_kses_post( meiku_charts_external_services() ); ?>
				</details>
			</section>
		</div>
	</div>
	<?php
}

/** Link to the read-only discovery step. */
function meiku_charts_move_link() {
	?>
	<a class="button" href="<?php echo esc_url( admin_url( 'admin.php?page=meiku-charts-move' ) ); ?>"><?php esc_html_e( 'Find tables to move', 'meiku-charts' ); ?></a>
	<?php
}

function meiku_charts_move_screen() {
	meiku_charts_enqueue_service();
	?>
	<div class="wrap meiku-admin">
		<?php meiku_charts_admin_header( 'move' ); ?>
		<div class="meiku-screen-heading meiku-move-heading">
		<h1><?php esc_html_e( 'Bring your tables', 'meiku-charts' ); ?></h1>
		<p><?php esc_html_e( 'Find tables from other table plugins, WordPress Table blocks and HTML tables.', 'meiku-charts' ); ?></p>
		</div>
		<div data-meiku-move="wizard"></div>
	</div>
	<?php
}
