<?php
/**
 * WordPress admin views and navigation for the chart inventory.
 *
 * @package MeikuCharts
 */

defined( 'ABSPATH' ) || exit;

/**
 * Link to the WordPress editor with the Meiku Chart block prefilled.
 *
 * @param bool $example Open the example picker.
 * @param bool $paste Open the paste code form.
 * @return string
 */
function meiku_charts_new_url( $example = false, $paste = false ) {
	$mode = $example ? 'example' : ( $paste ? 'paste' : 'chart' );
	return add_query_arg( 'meiku-charts-new', $mode, admin_url( 'post-new.php' ) );
}

/**
 * Read the approved URL mode. Core still enforces the post creation capability.
 *
 * @return string
 */
function meiku_charts_new_mode() {
	global $pagenow;
	// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only editor display preference.
	$mode = isset( $_GET['meiku-charts-new'] ) ? sanitize_key( wp_unslash( $_GET['meiku-charts-new'] ) ) : '';
	return 'post-new.php' === $pagenow && in_array( $mode, array( 'chart', 'example', 'paste' ), true ) ? $mode : '';
}

/**
 * Prefill the editor's initial content through core without saving a chart.
 *
 * @param string  $content Initial editor content.
 * @param WP_Post $post Post object.
 * @return string
 */
function meiku_charts_new_content( $content, $post ) {
	if ( ! meiku_charts_new_mode() || 'post' !== $post->post_type || ! current_user_can( 'edit_posts' ) || ! use_block_editor_for_post( $post ) ) {
		return $content;
	}
	return '<!-- wp:meiku-charts/chart /-->' . $content;
}
add_filter( 'default_content', 'meiku_charts_new_content', 10, 2 );

/**
 * Format one editable occurrence.
 *
 * @param array $place A post or synced pattern.
 * @return void
 */
function meiku_charts_library_place( $place ) {
	$status = get_post_status_object( $place['status'] );
	?>
	<a href="<?php echo esc_url( $place['edit_url'] ); ?>"><?php echo esc_html( $place['title'] ); ?></a>
	<?php if ( 'publish' !== $place['status'] && $status ) : ?>
		<span class="meiku-library-badge"><?php echo esc_html( $status->label ); ?></span>
	<?php endif; ?>
	<?php
}

/**
 * Print a row that opens the chart's preview.
 *
 * @param array  $row Chart record.
 * @param string $key Chart identity.
 * @param string $url Local detail URL.
 * @param bool   $selected Whether this row has the current preview.
 * @return void
 */
function meiku_charts_library_row( $row, $key, $url, $selected ) {
	$icons    = array(
		'table'    => 'table.svg',
		'pie'      => 'compact-donut-chart.svg',
		'donut'    => 'compact-donut-chart.svg',
		'gauge'    => 'compact-gauge-chart.svg',
		'radar'    => 'compact-radar-chart.svg',
		'map'      => 'compact-us-map.svg',
		'timeline' => 'compact-timeline-chart.svg',
		'story'    => 'compact-story-video.svg',
		'line'     => 'compact-line-chart.svg',
		'area'     => 'compact-line-chart.svg',
	);
	if ( 'map' === $row['shape'] ) {
		$spec   = json_decode( (string) ( $row['spec'] ?? '' ) );
		$region = $spec->options->region ?? $spec->region ?? 'us-states';
		if ( is_string( $region ) && 'us-states' !== $region ) {
			$icons['map'] = 'compact-world-map.svg';
		}
	}
	$statuses = array_column( $row['locations'], 'status' );
	$status   = get_post_status_object( in_array( 'publish', $statuses, true ) ? 'publish' : reset( $statuses ) );
	?>
	<li class="meiku-library-row">
		<a class="meiku-library-item" id="meiku-item-<?php echo esc_attr( $key ); ?>" href="<?php echo esc_url( $url ); ?>"
			<?php
			if ( $selected ) :
				?>
				aria-current="true"<?php endif; ?>>
			<span class="meiku-library-icon"><?php meiku_charts_admin_icon( $icons[ $row['shape'] ] ?? 'chart.svg', 36 ); ?></span>
			<span class="meiku-library-item-name">
				<strong><?php echo esc_html( $row['title'] ); ?></strong>
				<small>
					<?php if ( ! empty( $row['src'] ) ) : ?>
						<b class="meiku-live-chip"><?php esc_html_e( 'Live', 'meiku-charts' ); ?></b> <?php esc_html_e( 'Updates from Meiku Charts', 'meiku-charts' ); ?>
						<?php $at = (float) ( $row['data-live-at'] ?? 0 ); ?>
						<time data-meiku-live-time="<?php echo esc_attr( $row['src'] ); ?>" data-at="<?php echo esc_attr( $row['data-live-at'] ?? '' ); ?>"
							<?php if ( $at <= 0 || $at > 8640000000000000 ) : ?>
								hidden
							<?php else : ?>
								datetime="<?php echo esc_attr( gmdate( 'c', (int) floor( $at / 1000 ) ) ); ?>"
							<?php endif; ?>>
							<?php if ( $at > 0 && $at <= 8640000000000000 ) : ?>
								· <?php echo esc_html( wp_date( get_option( 'date_format' ) . ' ' . get_option( 'time_format' ), (int) floor( $at / 1000 ) ) ); ?>
							<?php endif; ?>
						</time> ·
					<?php endif; ?>
					<?php echo esc_html( $row['summary'] ); ?>
					<?php
					if ( $row['synced'] ) :
						?>
						· <?php esc_html_e( 'Synced pattern', 'meiku-charts' ); ?><?php endif; ?>
					<?php if ( $row['modified'] ) : ?>
						· <time datetime="<?php echo esc_attr( gmdate( 'c', $row['modified'] ) ); ?>" title="<?php echo esc_attr( wp_date( get_option( 'date_format' ) . ' ' . get_option( 'time_format' ), $row['modified'] ) ); ?>">
							<?php
							/* translators: %s: elapsed time such as 2 days. */
							echo esc_html( sprintf( __( 'Edited %s ago', 'meiku-charts' ), human_time_diff( $row['modified'] ) ) );
							?>
						</time>
					<?php endif; ?>
				</small>
			</span>
			<?php if ( $status ) : ?>
				<span class="meiku-badge <?php echo 'publish' === $status->name ? 'meiku-badge-ready' : ''; ?>"><?php echo esc_html( $status->label ); ?></span>
			<?php endif; ?>
		</a>
	</li>
	<?php
}

/**
 * Render the primary action for the selected chart.
 *
 * @param array  $place Editable chart location.
 * @param array $row Selected chart attributes.
 * @return void
 */
function meiku_charts_library_primary_action( $place, $row ) {
	$context = empty( $row['src'] ) ? meiku_charts_return_for_place( $place, $row['spec'] ) : null;
	if ( ! empty( $row['src'] ) ) :
		?>
		<a class="button meiku-button-dark" href="<?php echo esc_url( meiku_charts_live_url( $row['src'] ) ); ?>" target="_blank" rel="noopener noreferrer"><?php esc_html_e( 'Edit on Meiku Charts', 'meiku-charts' ); ?> ↗</a>
		<?php
	elseif ( $context ) :
		?>
		<button type="button" class="button meiku-button-dark" data-return-open data-meiku-context="<?php echo esc_attr( wp_json_encode( $context ) ); ?>"><?php esc_html_e( 'Edit on Meiku Charts', 'meiku-charts' ); ?> ↗</button>
		<?php
	endif;
	if ( $place['edit_url'] ) :
		?>
		<a class="button meiku-library-post" href="<?php echo esc_url( $place['edit_url'] ); ?>"><?php esc_html_e( 'Open post editor', 'meiku-charts' ); ?></a>
		<?php
	endif;
}

/**
 * Render the selected chart and the placements the current user can edit.
 *
 * @param array  $row Selected chart record.
 * @param string $key Chart identity.
 * @param string $back Url to return to the results and the exact row.
 * @return void
 */
function meiku_charts_library_detail( $row, $key, $back ) {
	$places     = array_values( $row['locations'] );
	$first      = $places[0];
	$is_table   = 'table' === $row['type'];
	$view_url   = '';
	$post_count = 0;
	foreach ( $places as $place ) {
		if ( $place['pattern'] ) {
			continue;
		}
		++$post_count;
		if ( '' === $view_url && 'publish' === $place['status'] && is_post_publicly_viewable( $place['post_id'] ) ) {
			$view_url = get_permalink( $place['post_id'] );
		}
	}
	?>
	<section class="meiku-panel meiku-library-detail" aria-labelledby="meiku-preview-title">
		<a class="button meiku-button-quiet meiku-library-back" href="<?php echo esc_url( $back ); ?>"><?php esc_html_e( 'Back to list', 'meiku-charts' ); ?></a>
		<p class="meiku-eyebrow"><?php echo esc_html( $is_table ? __( 'Live table', 'meiku-charts' ) : __( 'Chart', 'meiku-charts' ) ); ?></p>
		<h2 id="meiku-preview-title" tabindex="-1"><?php esc_html_e( 'Preview', 'meiku-charts' ); ?></h2>
		<div class="meiku-library-preview <?php echo $is_table || 'story' === $row['shape'] ? 'meiku-content-preview' : 'meiku-graph-preview'; ?>"
			data-chart-spec="<?php echo esc_attr( $row['spec'] ); ?>"
			data-chart-embed="<?php echo esc_attr( wp_json_encode( meiku_charts_embed_markup( $row['spec'], $row ), JSON_HEX_TAG | JSON_HEX_AMP ) ); ?>"></div>
		<div class="meiku-library-places">
			<h3>
				<?php
				if ( $post_count ) {
					/* translators: %s: localized number of posts or pages using a chart. */
					echo esc_html( sprintf( _n( 'Used in %s post', 'Used in %s posts', $post_count, 'meiku-charts' ), number_format_i18n( $post_count ) ) );
				} else {
					esc_html_e( 'Where it appears', 'meiku-charts' );
				}
				?>
			</h3>
			<ul>
				<?php foreach ( array_slice( $places, 0, 1 ) as $place ) : ?>
					<li><?php meiku_charts_library_place( $place ); ?></li>
				<?php endforeach; ?>
			</ul>
			<?php if ( count( $places ) > 1 ) : ?>
				<details id="meiku-places-<?php echo esc_attr( $key ); ?>">
					<summary class="button"><?php esc_html_e( 'More locations', 'meiku-charts' ); ?></summary>
					<ul>
						<?php foreach ( array_slice( $places, 1 ) as $place ) : ?>
							<li><?php meiku_charts_library_place( $place ); ?></li>
						<?php endforeach; ?>
					</ul>
				</details>
			<?php endif; ?>
		</div>
		<div class="meiku-actions meiku-library-actions">
			<?php meiku_charts_library_primary_action( $first, $row ); ?>
			<?php if ( ! empty( $row['src'] ) ) : ?>
			<small class="meiku-live-caption"><?php esc_html_e( 'Changes appear here automatically', 'meiku-charts' ); ?></small>
			<?php endif; ?>
			<?php if ( empty( $row['src'] ) ) : ?>
			<a class="button meiku-library-maker" data-maker-link hidden target="_blank" rel="noopener noreferrer">
				<?php meiku_charts_admin_icon( $is_table ? 'table.svg' : 'chart.svg', 20 ); ?>
				<span><?php echo esc_html( $is_table ? __( 'Open Table Maker', 'meiku-charts' ) : __( 'Open Chart Maker', 'meiku-charts' ) ); ?></span>
				<?php meiku_charts_external_mark(); ?>
			</a>
			<?php endif; ?>
			<details>
				<summary class="button"><span aria-hidden="true">···</span> <?php esc_html_e( 'More actions', 'meiku-charts' ); ?></summary>
				<div class="meiku-library-more">
					<button type="button" class="button meiku-button-quiet" data-copy-embed disabled><?php esc_html_e( 'Copy embed code', 'meiku-charts' ); ?></button>
					<?php if ( $view_url ) : ?>
						<a class="button meiku-button-quiet" href="<?php echo esc_url( $view_url ); ?>"><?php esc_html_e( 'View page', 'meiku-charts' ); ?></a>
					<?php endif; ?>
					<?php if ( count( $places ) > 1 ) : ?>
						<button type="button" class="button meiku-button-quiet" data-expand-places="meiku-places-<?php echo esc_attr( $key ); ?>"><?php esc_html_e( 'Open in all posts…', 'meiku-charts' ); ?></button>
					<?php endif; ?>
				</div>
			</details>
		</div>
	</section>
	<?php
}

/**
 * Show the shared inventory and a detail panel chosen from the current results.
 *
 * @return void
 */
function meiku_charts_library_screen() {
	if ( ! current_user_can( 'edit_posts' ) ) {
		return;
	}
	// phpcs:disable WordPress.Security.NonceVerification.Recommended -- Read-only view state.
	$search   = isset( $_GET['chart_search'] ) ? sanitize_text_field( wp_unslash( $_GET['chart_search'] ) ) : '';
	$filter   = isset( $_GET['chart_type'] ) ? sanitize_key( wp_unslash( $_GET['chart_type'] ) ) : 'all';
	$sort     = isset( $_GET['chart_sort'] ) ? sanitize_key( wp_unslash( $_GET['chart_sort'] ) ) : 'modified';
	$size     = isset( $_GET['chart_size'] ) ? absint( $_GET['chart_size'] ) : (int) get_user_setting( 'meiku_chart_size', 20 );
	$page     = isset( $_GET['paged'] ) ? absint( $_GET['paged'] ) : 1;
	$selected = isset( $_GET['chart_item'] ) ? sanitize_key( wp_unslash( $_GET['chart_item'] ) ) : '';
	// phpcs:enable WordPress.Security.NonceVerification.Recommended
	$filters = array(
		'all'   => __( 'All', 'meiku-charts' ),
		'chart' => __( 'Charts', 'meiku-charts' ),
		'table' => __( 'Tables', 'meiku-charts' ),
		'live'  => __( 'Live', 'meiku-charts' ),
		'draft' => __( 'Drafts', 'meiku-charts' ),
	);
	$filter  = isset( $filters[ $filter ] ) ? $filter : 'all';
	$sorts   = array(
		'modified' => __( 'Newest first', 'meiku-charts' ),
		'oldest'   => __( 'Oldest first', 'meiku-charts' ),
		'title'    => __( 'Title A–Z', 'meiku-charts' ),
	);
	$sort    = isset( $sorts[ $sort ] ) ? $sort : 'modified';
	$size    = in_array( $size, array( 20, 50, 100 ), true ) ? $size : 20;
	$library = meiku_charts_library_query( $search, $filter, $sort, $page, $size, $selected );
	$empty   = ! $library['total'] && '' === $search && 'all' === $filter;
	$detail  = isset( $library['rows'][ $selected ] );
	$chosen  = $detail ? $selected : array_key_first( $library['rows'] );
	meiku_charts_enqueue_service();
	$base     = admin_url( 'admin.php?page=meiku-charts-library' );
	$args     = array(
		'chart_search' => rawurlencode( $search ),
		'chart_type'   => $filter,
		'chart_sort'   => $sort,
		'chart_size'   => $size,
	);
	$list_url = add_query_arg( array_merge( $args, array( 'paged' => $library['page'] ) ), $base );
	?>
	<div class="wrap meiku-admin meiku-library"
	<?php
	if ( $detail ) :
		?>
		data-mobile-detail<?php endif; ?>>
		<?php meiku_charts_admin_header( 'library', $library['has_published'] ); ?>
		<div class="meiku-screen-heading">
			<h1 tabindex="-1"><?php esc_html_e( 'All charts', 'meiku-charts' ); ?></h1>
			<p><?php esc_html_e( 'Find charts and tables in posts you can edit.', 'meiku-charts' ); ?></p>
		</div>
		<?php $welcome = 'show' === get_user_option( 'meiku_charts_welcome' ); ?>
		<?php if ( $welcome ) : ?>
			<?php delete_user_option( get_current_user_id(), 'meiku_charts_welcome' ); ?>
			<section class="meiku-panel meiku-section meiku-welcome" data-meiku-move="welcome">
				<?php meiku_charts_admin_scene( 'first-chart', 468, __( 'Two Meiku characters look at a rising column chart.', 'meiku-charts' ) ); ?>
				<div aria-live="polite"><h2><?php esc_html_e( 'Finding your tables…', 'meiku-charts' ); ?></h2><p></p></div>
				<div class="meiku-actions"><a class="button meiku-button-primary" data-create href="<?php echo esc_url( meiku_charts_new_url() ); ?>"><?php esc_html_e( 'Add a chart', 'meiku-charts' ); ?></a>
				<a class="meiku-welcome-dismiss" href="<?php echo esc_url( admin_url( 'admin.php?page=meiku-charts-library' ) ); ?>"><?php esc_html_e( 'Not now', 'meiku-charts' ); ?></a></div>
			</section>
		<?php else : ?>
			<div data-meiku-move="banner"></div>
		<?php endif; ?>

		<?php if ( $empty && ! $welcome ) : ?>
			<div class="meiku-panel meiku-library-empty">
				<div class="meiku-section meiku-intro-story">
					<h2><?php esc_html_e( 'Create your first chart or table', 'meiku-charts' ); ?></h2>
					<?php meiku_charts_admin_scene( 'first-chart', 468, __( 'Two Meiku characters look at a rising column chart.', 'meiku-charts' ) ); ?>
					<div class="meiku-intro-copy">
						<p><?php esc_html_e( 'Add a chart to a post and it will appear here after you save the post.', 'meiku-charts' ); ?></p>
						<div class="meiku-actions">
							<a class="button meiku-button-dark" href="<?php echo esc_url( meiku_charts_new_url( true ) ); ?>"><?php esc_html_e( 'Try an example', 'meiku-charts' ); ?></a>
							<a class="button" href="<?php echo esc_url( meiku_charts_new_url( false, true ) ); ?>"><?php esc_html_e( 'Paste an embed', 'meiku-charts' ); ?></a>
						</div>
						<p class="meiku-library-return-tip"><?php esc_html_e( 'Later, fix any chart from your post with Edit chart → Send to WordPress.', 'meiku-charts' ); ?></p>
					</div>
				</div>
				<div class="meiku-demo-table"><?php meiku_charts_admin_demo(); ?></div>
			</div>
		<?php elseif ( ! $empty ) : ?>
			<div class="meiku-library-grid">
				<div class="meiku-panel meiku-library-results">
					<form method="get" action="<?php echo esc_url( admin_url( 'admin.php' ) ); ?>" class="meiku-library-search">
						<input type="hidden" name="page" value="meiku-charts-library">
						<input type="hidden" name="chart_type" value="<?php echo esc_attr( $filter ); ?>">
						<input type="hidden" name="chart_sort" value="<?php echo esc_attr( $sort ); ?>">
						<label for="meiku-chart-search" class="screen-reader-text"><?php esc_html_e( 'Search charts and posts', 'meiku-charts' ); ?></label>
						<input id="meiku-chart-search" type="search" autocomplete="off" name="chart_search" value="<?php echo esc_attr( $search ); ?>" placeholder="<?php esc_attr_e( 'Search charts and posts', 'meiku-charts' ); ?>">
						<label for="meiku-chart-page-size" class="screen-reader-text"><?php esc_html_e( 'Results per page', 'meiku-charts' ); ?></label>
						<select id="meiku-chart-page-size" name="chart_size">
							<?php foreach ( array( 20, 50, 100 ) as $option ) : ?>
								<option value="<?php echo esc_attr( $option ); ?>" <?php selected( $size, $option ); ?>>
									<?php
									/* translators: %s: results per page. */
									echo esc_html( sprintf( __( '%s per page', 'meiku-charts' ), number_format_i18n( $option ) ) );
									?>
								</option>
							<?php endforeach; ?>
						</select>
						<noscript><button type="submit" class="button"><?php esc_html_e( 'Apply', 'meiku-charts' ); ?></button></noscript>
					</form>
					<nav class="meiku-library-filters meiku-library-sort" aria-label="<?php esc_attr_e( 'Sort by', 'meiku-charts' ); ?>">
						<?php foreach ( $sorts as $value => $label ) : ?>
							<a class="button" href="<?php echo esc_url( add_query_arg( array_merge( $args, array( 'chart_sort' => $value ) ), $base ) ); ?>"
								<?php
								if ( $sort === $value ) :
									?>
									aria-current="page"<?php endif; ?>><?php echo esc_html( $label ); ?></a>
						<?php endforeach; ?>
					</nav>
					<nav class="meiku-library-filters" aria-label="<?php esc_attr_e( 'Chart type filters', 'meiku-charts' ); ?>">
						<?php foreach ( $filters as $value => $label ) : ?>
							<a class="button" href="<?php echo esc_url( add_query_arg( array_merge( $args, array( 'chart_type' => $value ) ), $base ) ); ?>"
								<?php
								if ( $filter === $value ) :
									?>
									aria-current="page"<?php endif; ?>>
								<?php echo esc_html( $label ); ?><span class="screen-reader-text"> <?php echo esc_html( number_format_i18n( $library['counts'][ $value ] ) ); ?></span>
							</a>
						<?php endforeach; ?>
					</nav>
					<?php if ( $chosen ) : ?>
						<p class="meiku-library-count">
							<?php
							$count = $library['total'];
							/* translators: %s: localized number of charts and tables in the current results. */
							echo esc_html( sprintf( _n( '%s item', '%s items', $count, 'meiku-charts' ), number_format_i18n( $count ) ) );
							?>
						</p>
						<ul class="meiku-library-list">
							<?php foreach ( $library['rows'] as $key => $row ) : ?>
								<?php meiku_charts_library_row( $row, $key, add_query_arg( 'chart_item', $key, $list_url ), $key === $chosen ); ?>
							<?php endforeach; ?>
						</ul>
						<?php
						$last = $library['last_page'];
						if ( $last > 1 ) :
							?>
							<nav class="meiku-library-pagination" aria-label="<?php esc_attr_e( 'Chart list pages', 'meiku-charts' ); ?>">
								<?php
								echo wp_kses_post(
									paginate_links(
										array(
											'base'    => str_replace( '99999999', '%#%', add_query_arg( array_merge( $args, array( 'paged' => 99999999 ) ), $base ) ),
											'format'  => '',
											'current' => $library['page'],
											'total'   => $last,
										)
									)
								);
								?>
							</nav>
						<?php endif; ?>
					<?php else : ?>
						<div class="meiku-section">
							<h2><?php esc_html_e( 'No charts match your search and filters.', 'meiku-charts' ); ?></h2>
							<div class="meiku-actions"><a class="button" href="<?php echo esc_url( $base ); ?>"><?php esc_html_e( 'Clear filters', 'meiku-charts' ); ?></a></div>
						</div>
					<?php endif; ?>
				</div>
				<?php if ( $chosen ) : ?>
					<?php meiku_charts_library_detail( $library['rows'][ $chosen ], $chosen, $list_url . '#meiku-item-' . $chosen ); ?>
				<?php endif; ?>
			</div>
		<?php endif; ?>
		<p role="status" class="screen-reader-text" data-library-status></p>
	</div>
	<?php
}
