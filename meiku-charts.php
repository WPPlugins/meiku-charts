<?php
/**
 * Plugin Name: Meiku Charts
 * Description: Animated charts and live tables from Meiku Charts, with a paste block and shortcode.
 * Version: 1.8.1
 * Requires at least: 6.5
 * Requires PHP: 7.4
 * Author: Meiku Charts
 * Author URI: https://meikucharts.com
 * License: GPLv2 or later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain: meiku-charts
 * Domain Path: /languages
 *
 * Copyright 2026 Hirsch Atelier.
 *
 * @package MeikuCharts
 */

defined( 'ABSPATH' ) || exit;

require_once __DIR__ . '/includes/paste.php';
require_once __DIR__ . '/includes/library.php';
require_once __DIR__ . '/includes/library-screen.php';
require_once __DIR__ . '/includes/abilities.php';
require_once __DIR__ . '/includes/admin.php';
require_once __DIR__ . '/includes/screens.php';
require_once __DIR__ . '/includes/data-library.php';
require_once __DIR__ . '/includes/return.php';
require_once __DIR__ . '/includes/data-fallback.php';
require_once __DIR__ . '/includes/move-data.php';
require_once __DIR__ . '/includes/move-find.php';
require_once __DIR__ . '/includes/move-rest.php';

/** Register the readable editor scripts and dynamic block.
 *
 * @return void
 */
function meiku_charts_activate( $network_wide ) {
	global $pagenow;
	// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Core verifies the activation request.
	$action = isset( $_GET['action'] ) ? sanitize_key( wp_unslash( $_GET['action'] ) ) : '';
	if ( $network_wide || ( defined( 'WP_CLI' ) && WP_CLI ) || 'plugins.php' !== $pagenow || 'activate' !== $action || ! current_user_can( 'edit_posts' ) ) {
		return;
	}
	if ( add_option( 'meiku_charts_first_activation', get_current_user_id(), '', false ) ) {
		update_user_option( get_current_user_id(), 'meiku_charts_welcome', 'redirect' );
	}
}
register_activation_hook( __FILE__, 'meiku_charts_activate' );

function meiku_charts_welcome_redirect() {
	global $pagenow;
	if ( 'plugins.php' === $pagenow && 'redirect' === get_user_option( 'meiku_charts_welcome' ) && current_user_can( 'edit_posts' ) ) {
		update_user_option( get_current_user_id(), 'meiku_charts_welcome', 'show' );
		wp_safe_redirect( admin_url( 'admin.php?page=meiku-charts-library' ) );
		exit;
	}
}
add_action( 'admin_init', 'meiku_charts_welcome_redirect' );

function meiku_charts_init() {
	load_plugin_textdomain( 'meiku-charts', false, dirname( plugin_basename( __FILE__ ) ) . '/languages' );
	wp_register_script( 'meiku-charts-return', plugins_url( 'return.js', __FILE__ ), array( 'meiku-charts-paste', 'wp-i18n', 'wp-api-fetch' ), '1.8.1', true );
	wp_set_script_translations( 'meiku-charts-return', 'meiku-charts', plugin_dir_path( __FILE__ ) . 'languages' );
	wp_register_style( 'meiku-charts-return', plugins_url( 'return.css', __FILE__ ), array(), '1.8.1' );
	wp_register_style( 'meiku-charts-font', plugins_url( 'inter.css', __FILE__ ), array(), '1.3.0' );
	wp_register_script( 'meiku-charts-paste', plugins_url( 'paste.js', __FILE__ ), array(), '1.8.1', true );
	wp_register_script( 'meiku-charts-examples', plugins_url( 'examples.js', __FILE__ ), array(), '1.3.0', true );
	wp_register_script( 'meiku-charts-data-input', plugins_url( 'data-input.js', __FILE__ ), array(), '1.8.1', true );
	wp_register_script( 'meiku-charts-data-update', plugins_url( 'data-update.js', __FILE__ ), array( 'meiku-charts-data-input' ), '1.3.0', true );
	wp_register_script(
		'meiku-charts-data-editor',
		plugins_url( 'data-editor.js', __FILE__ ),
		array( 'meiku-charts-paste', 'meiku-charts-data-update', 'wp-element', 'wp-components', 'wp-i18n', 'wp-api-fetch' ),
		'1.8.1',
		true
	);
	wp_register_script(
		'meiku-charts-editor',
		plugins_url( 'editor.js', __FILE__ ),
		array( 'meiku-charts-paste', 'meiku-charts-return', 'meiku-charts-examples', 'meiku-charts-data-editor', 'wp-blocks', 'wp-element', 'wp-block-editor', 'wp-components', 'wp-i18n', 'wp-data', 'wp-notices', 'wp-shortcode', 'wp-dom-ready', 'wp-hooks' ),
		'1.8.1',
		true
	);
	wp_add_inline_script(
		'meiku-charts-editor',
		'window.meikuChartsEditor = ' . wp_json_encode(
			array(
				'scriptUrl'     => meiku_charts_script_url(),
				'iconsUrl'      => plugins_url( 'icons/', __FILE__ ),
				'focus'         => meiku_charts_editor_target(),
				'example'       => 'example' === meiku_charts_new_mode(),
				'paste'         => 'paste' === meiku_charts_new_mode(),
				'locale'        => str_replace( '_', '-', determine_locale() ),
				'aiSettingsUrl' => current_user_can( 'manage_options' ) ? admin_url( 'admin.php?page=meiku-charts-connections#meiku-charts-ai' ) : '',
			)
		) . ';',
		'before'
	);
	wp_set_script_translations( 'meiku-charts-editor', 'meiku-charts', plugin_dir_path( __FILE__ ) . 'languages' );
	wp_set_script_translations( 'meiku-charts-data-editor', 'meiku-charts', plugin_dir_path( __FILE__ ) . 'languages' );
	register_block_type( __DIR__, array( 'render_callback' => 'meiku_charts_render' ) );
	add_shortcode( 'meiku_chart', 'meiku_charts_shortcode' );
}
add_action( 'init', 'meiku_charts_init' );

/** Service URL; filterable for development fixtures, with no settings field.
 *
 * @return string
 */
function meiku_charts_script_url() {
	return esc_url_raw( apply_filters( 'meiku_charts_script_url', 'https://meikucharts.com/v1/live-chart.js' ), array( 'https', 'http' ) );
}

/**
 * Enqueue the hosted module through WordPress on each rendering surface.
 *
 * @param array $dependencies Script handles that must load before the service.
 * @return void
 */
function meiku_charts_enqueue_service( $dependencies = array() ) {
	// phpcs:ignore WordPress.WP.EnqueuedResourceParameters.MissingVersion -- The external service uses its /v1/ URL and server-managed caching.
	wp_enqueue_script( 'meiku-charts-service', meiku_charts_script_url(), $dependencies, null, true );
}

/**
 * Let WordPress collect the module into the block editor canvas, including
 * new posts that can receive their first chart without reloading the editor.
 *
 * @return void
 */
function meiku_charts_editor_service() {
	$screen = is_admin() ? get_current_screen() : null;
	if ( $screen && $screen->is_block_editor() ) {
		meiku_charts_enqueue_service();
	}
}
add_action( 'enqueue_block_assets', 'meiku_charts_editor_service' );

/** Enqueue the service only after a valid chart is rendered.
 *
 * @return void
 */
function meiku_charts_enqueue() {
	wp_enqueue_style( 'meiku-charts-frontend', plugins_url( 'frontend.css', __FILE__ ), array(), '1.8.1' );
	wp_enqueue_script( 'meiku-charts-layout', plugins_url( 'frontend.js', __FILE__ ), array(), '1.8.1', true );
	meiku_charts_enqueue_service( array( 'meiku-charts-layout' ) );
}

/** WordPress 6.5-compatible module tag, preserving other plugins' attributes.
 *
 * @param string $tag Script tag.
 * @param string $handle Script handle.
 * @return string
 */
function meiku_charts_module_tag( $tag, $handle ) {
	if ( 'meiku-charts-service' !== $handle ) {
		return $tag;
	}
	$tag = preg_replace( '/\s+type\s*=\s*(?:"[^"]*"|\'[^\']*\')/i', '', $tag );
	return str_replace( '<script ', '<script type="module" data-meiku-charts-service="true" ', $tag );
}
add_filter( 'script_loader_tag', 'meiku_charts_module_tag', 10, 2 );

/**
 * Consolidate pasted loader tags with the same WordPress queue used by blocks.
 * Only empty module tags pointing to our service are removed from reader HTML.
 * Stored content and unrelated scripts are never changed.
 *
 * @param string $content Rendered post content.
 * @return string
 */
function meiku_charts_html_service( $content ) {
	$scripts = meiku_charts_html_embeds( $content )['scripts'];
	foreach ( array_reverse( $scripts ) as $script ) {
		if ( 'module' === $script['type'] && $script['empty'] && in_array( $script['src'], array( 'https://meikucharts.com/v1/live-chart.js', meiku_charts_script_url() ), true ) ) {
			$content = substr_replace( $content, '', $script['start'], $script['end'] - $script['start'] );
			meiku_charts_enqueue_service();
		}
	}
	return $content;
}
add_filter( 'the_content', 'meiku_charts_html_service', 20 );

/** Keep the service available before the visitor's first interaction.
 *
 * Official hook: wp-media/wp-rocket, Engine/Optimization/DelayJS/HTML.php.
 *
 * @param array $exclusions Existing script patterns.
 * @return array
 */
function meiku_charts_delay_exclusions( $exclusions ) {
	$urls = array( meiku_charts_script_url(), plugins_url( 'frontend.js', __FILE__ ) );
	foreach ( $urls as $url ) {
		if ( ! in_array( $url, $exclusions, true ) ) {
			$exclusions[] = $url;
		}
	}
	return $exclusions;
}
add_filter( 'rocket_delay_js_exclusions', 'meiku_charts_delay_exclusions' );

/**
 * Build the portable element for both the block renderer and the library clipboard.
 *
 * @param string $spec Validated, HTML-safe chart JSON.
 * @param array  $attributes Original chart attributes.
 * @param string $geometry Optional critical layout styles on a published block.
 * @param bool   $eager Whether the example should render before it enters the viewport.
 * @return string
 */
function meiku_charts_embed_markup( $spec, $attributes, $geometry = '', $eager = false ) {
	$key      = $attributes['license'] ?? '';
	$license  = is_string( $key ) && preg_match( '/^mk_[a-z2-7]{24}$/D', $key ) ? ' license="' . esc_attr( $key ) . '"' : '';
	$fallback = $attributes['fallback'] ?? '';
	if ( ! is_string( $fallback ) || strlen( $fallback ) > 512 * 1024 || ! preg_match( '/^\s*<table\b/i', $fallback ) ) {
		$fallback = '';
	}
	$fallback = wp_kses_post( $fallback );
	if ( '' === $fallback || true === ( $attributes['dataFallback'] ?? false ) ) {
		$fallback = meiku_charts_data_fallback( json_decode( $spec ), $eager );
	}
	$style    = '' === $geometry ? '' : ' style="' . esc_attr( $geometry ) . '"';
	// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Spec is validated HTML-safe JSON, and the fallback is KSES-filtered.
	return '<live-chart' . ( $eager ? ' loading="eager"' : '' ) . $style . $license . meiku_charts_live_markup( $attributes ) . '><script type="application/json">' . $spec . '</script>' . $fallback . '</live-chart>';
}

/** Render a block or shortcode chart after revalidating every attribute.
 *
 * @param array $attributes Block attributes.
 * @return string
 */
function meiku_charts_render( $attributes ) {
	$spec = meiku_charts_validate_spec( $attributes['spec'] ?? '' );
	if ( ! is_string( $spec ) ) {
		return '';
	}
	$data    = json_decode( $spec );
	$type    = $data->type;
	$table   = in_array( $type, array( 'table', 'story' ), true );
	$classes = 'meiku-charts-embed' . ( $table ? ' meiku-charts-table' : ' meiku-charts-graph' );
	// Critical geometry must be present even when this block renders after wp_head.
	$wrapper  = get_block_wrapper_attributes(
		array(
			'class' => $classes,
			'style' => $table ? '' : 'container-type:inline-size;flex:1 1 100%',
		)
	);
	$geometry = $table ? 'display:block;width:100%;height:auto' : 'display:flex;width:100%;height:clamp(300px,50cqw,640px);overflow:auto';
	if ( 'table' === $type && is_array( $data->data->rows ?? null ) ) {
		$options = $data->options ?? null;
		$size = (int) ( $options->pageSize ?? $data->pageSize ?? 25 );
		$rows = count( $data->data->rows );
		$shown = min( $rows, max( 5, $size ) );
		$controls = ! empty( $options->search ) || ! empty( $data->search ) ? 80 : 0;
		$height = min( 1600, ( $shown * 48 ) + 84 + $controls + ( $shown < $rows ? 48 : 0 ) );
		$limit = (int) ( $options->height ?? $data->height ?? 0 );
		if ( $limit > 0 ) {
			$height = min( $height, $limit + $controls + 42 );
		}
		$geometry .= ';min-height:' . $height . 'px;--meiku-fallback-height:' . $height . 'px';
	}
	meiku_charts_enqueue();
	// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Core provides the escaped wrapper; the element helper safely serializes its own content.
	return '<div ' . $wrapper . '>' . meiku_charts_embed_markup( $spec, $attributes, $geometry ) . '</div>';
}

/** Render classic editor and page builder content with the same output function.
 *
 * @param array       $attributes Shortcode attributes (unused).
 * @param string|null $content Enclosed content.
 * @return string
 */
function meiku_charts_shortcode( $attributes, $content = null ) {
	$charts = meiku_charts_parse_paste( (string) $content, true );
	if ( isset( $charts['error'] ) ) {
		return '';
	}
	return implode( '', array_map( 'meiku_charts_render', $charts ) );
}

/** Keep JSON quotes literal inside our shortcode.
 *
 * @param array $shortcodes Untexturized shortcode names.
 * @return array
 */
function meiku_charts_no_texturize( $shortcodes ) {
	$shortcodes[] = 'meiku_chart';
	return $shortcodes;
}
add_filter( 'no_texturize_shortcodes', 'meiku_charts_no_texturize' );

/** Encode live shortcode bodies before core filters an Author's post HTML. */
function meiku_charts_preserve_live_shortcodes( $content ) {
	if ( false === stripos( $content, '[meiku_chart' ) || false === stripos( $content, '<live-chart' ) || current_user_can( 'unfiltered_html' ) ) {
		return $content;
	}
	$raw = wp_unslash( $content );
	$encoded = preg_replace_callback(
		'/<!--.*?-->(*SKIP)(*F)|' . get_shortcode_regex( array( 'meiku_chart' ) ) . '/s',
		static function ( $match ) {
			if ( '[' === $match[1] || false === stripos( $match[5] ?? '', '<live-chart' ) ) {
				return $match[0];
			}
			$charts = meiku_charts_parse_paste( $match[5], true );
			return ! isset( $charts['error'] ) && array_column( $charts, 'src' ) ? meiku_charts_ability_shortcode_markup( $charts ) : $match[0];
		},
		$raw
	);
	return null === $encoded ? $content : wp_slash( $encoded );
}
add_filter( 'content_save_pre', 'meiku_charts_preserve_live_shortcodes', 9 );
