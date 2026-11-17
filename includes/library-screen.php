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
 * @return string
 */
function meiku_charts_new_url( $example = false ) {
	return add_query_arg( 'meiku-charts-new', $example ? 'example' : 'chart', admin_url( 'post-new.php' ) );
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
	return 'post-new.php' === $pagenow && in_array( $mode, array( 'chart', 'example' ), true ) ? $mode : '';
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
 * Render one chart and its accessible actions.
 *
 * @param array  $row Inventory record.
 * @param string $key Chart identity.
 * @return void
 */
function meiku_charts_library_row( $row, $key ) {
	$places   = array_values( $row['locations'] );
	$first    = $places[0];
	$view_url = '';
	foreach ( $places as $place ) {
		if ( ! $place['pattern'] && 'publish' === $place['status'] && is_post_publicly_viewable( $place['post_id'] ) ) {
			$view_url = get_permalink( $place['post_id'] );
			break;
		}
	}
	?>
	<li class="meiku-library-row">
		<div class="meiku-library-identity">
			<div class="meiku-library-preview" aria-hidden="true" inert data-chart-spec="<?php echo esc_attr( $row['spec'] ); ?>">
				<span class="dashicons dashicons-chart-bar"></span>
			</div>
			<div class="meiku-library-title">
				<strong><?php echo esc_html( $row['title'] ); ?></strong>
				<div class="meiku-library-summary">
					<span class="meiku-library-badge"><?php echo esc_html( strtoupper( $row['shape'] ) ); ?></span>
					<?php echo esc_html( $row['summary'] ); ?>
					<?php if ( $row['synced'] ) : ?>
						<span class="meiku-library-badge"><?php esc_html_e( 'Synced pattern', 'meiku-charts' ); ?></span>
					<?php endif; ?>
				</div>
			</div>
		</div>
		<div class="meiku-library-places">
			<div class="meiku-library-first-place">
				<?php meiku_charts_library_place( $first ); ?>
				<?php if ( count( $places ) > 1 ) : ?>
					<details id="meiku-places-<?php echo esc_attr( $key ); ?>">
						<summary class="button button-small"
							aria-label="<?php esc_attr_e( 'More locations', 'meiku-charts' ); ?>">
							<?php
							/* translators: %d: number of additional posts. */
							echo esc_html( sprintf( __( '+%d', 'meiku-charts' ), count( $places ) - 1 ) );
							?>
						</summary>
						<ul>
							<?php foreach ( array_slice( $places, 1 ) as $place ) : ?>
								<li><?php meiku_charts_library_place( $place ); ?></li>
							<?php endforeach; ?>
						</ul>
					</details>
				<?php endif; ?>
			</div>
		</div>
		<div class="meiku-library-date">
			<?php if ( $row['modified'] ) : ?>
				<time datetime="<?php echo esc_attr( gmdate( 'c', $row['modified'] ) ); ?>" title="<?php echo esc_attr( wp_date( get_option( 'date_format' ), $row['modified'] ) ); ?>">
					<?php
					/* translators: %s: relative time, e.g. 2 hours. */
					echo esc_html( sprintf( __( '%s ago', 'meiku-charts' ), human_time_diff( $row['modified'] ) ) );
					?>
				</time>
			<?php endif; ?>
		</div>
		<div class="meiku-library-actions">
			<a class="button" href="<?php echo esc_url( $first['edit_url'] ); ?>"><?php esc_html_e( 'Edit', 'meiku-charts' ); ?></a>
			<details>
				<summary class="button" aria-label="<?php esc_attr_e( 'More chart actions', 'meiku-charts' ); ?>"><span aria-hidden="true">⋯</span></summary>
				<div class="meiku-library-more">
					<button type="button" class="button-link" data-copy-embed disabled><?php esc_html_e( 'Copy embed code', 'meiku-charts' ); ?></button>
					<?php if ( $view_url ) : ?>
						<a href="<?php echo esc_url( $view_url ); ?>"><?php esc_html_e( 'View page', 'meiku-charts' ); ?></a>
					<?php endif; ?>
					<?php if ( count( $places ) > 1 ) : ?>
						<button type="button" class="button-link" data-expand-places="meiku-places-<?php echo esc_attr( $key ); ?>"><?php esc_html_e( 'Open in all posts…', 'meiku-charts' ); ?></button>
					<?php endif; ?>
				</div>
			</details>
		</div>
	</li>
	<?php
}

/**
 * Show the shared inventory without persisting filters or chart data.
 *
 * @return void
 */
function meiku_charts_library_screen() {
	if ( ! current_user_can( 'edit_posts' ) ) {
		return;
	}
	// phpcs:disable WordPress.Security.NonceVerification.Recommended -- These query parameters only change the current view.
	$search = isset( $_GET['chart_search'] ) ? sanitize_text_field( wp_unslash( $_GET['chart_search'] ) ) : '';
	$filter = isset( $_GET['chart_type'] ) ? sanitize_key( wp_unslash( $_GET['chart_type'] ) ) : 'all';
	$sort   = isset( $_GET['chart_sort'] ) ? sanitize_key( wp_unslash( $_GET['chart_sort'] ) ) : 'modified';
	$page   = isset( $_GET['paged'] ) ? absint( $_GET['paged'] ) : 1;
	// phpcs:enable WordPress.Security.NonceVerification.Recommended
	$filters = array(
		'all'   => __( 'All', 'meiku-charts' ),
		'chart' => __( 'Charts', 'meiku-charts' ),
		'table' => __( 'Tables', 'meiku-charts' ),
		'draft' => __( 'Drafts', 'meiku-charts' ),
	);
	$filter  = isset( $filters[ $filter ] ) ? $filter : 'all';
	$sort    = 'title' === $sort ? 'title' : 'modified';
	$library = meiku_charts_library_query( $search, $filter, $sort, $page );
	$empty   = ! $library['total'] && '' === $search && 'all' === $filter;
	if ( $library['rows'] ) {
		meiku_charts_enqueue_service();
	}
	$base = admin_url( 'admin.php?page=meiku-charts-library' );
	$args = array(
		'chart_search' => rawurlencode( $search ),
		'chart_type'   => $filter,
		'chart_sort'   => $sort,
	);
	?>
	<div class="wrap meiku-library">
		<div class="meiku-library-heading">
			<h1><?php esc_html_e( 'All charts', 'meiku-charts' ); ?></h1>
			<?php if ( ! $empty ) : ?>
				<a class="button button-primary" href="<?php echo esc_url( meiku_charts_new_url() ); ?>"><?php esc_html_e( 'Add new', 'meiku-charts' ); ?></a>
			<?php endif; ?>
		</div>
		<?php if ( $empty ) : ?>
			<div class="meiku-library-empty">
				<span class="dashicons dashicons-chart-bar meiku-library-empty-icon" aria-hidden="true"></span>
				<h2><?php esc_html_e( 'No charts yet', 'meiku-charts' ); ?></h2>
				<p><?php esc_html_e( 'Add a chart to a post and it will appear here after you save the post.', 'meiku-charts' ); ?></p>
				<div class="meiku-library-empty-actions">
					<a class="button button-primary" href="<?php echo esc_url( meiku_charts_new_url() ); ?>"><?php esc_html_e( 'Add new', 'meiku-charts' ); ?></a>
					<a class="button" href="<?php echo esc_url( meiku_charts_new_url( true ) ); ?>"><?php esc_html_e( 'Try an example', 'meiku-charts' ); ?></a>
				</div>
				<?php if ( current_user_can( 'manage_options' ) ) : ?>
					<a class="meiku-library-empty-setup" href="<?php echo esc_url( admin_url( 'admin.php?page=meiku-charts-settings#meiku-charts-ai' ) ); ?>"><?php esc_html_e( 'AI setup', 'meiku-charts' ); ?></a>
				<?php endif; ?>
			</div>
		<?php else : ?>
			<p class="description meiku-library-count">
				<?php
				$count = $library['counts']['all'];
				/* translators: %d: number of distinct charts and tables. */
				$charts = sprintf( _n( '%d chart', '%d charts', $count, 'meiku-charts' ), $count );
				/* translators: %d: number of pages and posts using the charts. */
				$pages = sprintf( _n( '%d page', '%d pages', $library['pages'], 'meiku-charts' ), $library['pages'] );
				/* translators: 1: chart count text, 2: page count text. */
				echo esc_html( sprintf( __( '%1$s on %2$s', 'meiku-charts' ), $charts, $pages ) );
				?>
			</p>
			<div class="meiku-library-toolbar">
				<form method="get" action="<?php echo esc_url( admin_url( 'admin.php' ) ); ?>" class="meiku-library-search">
					<input type="hidden" name="page" value="meiku-charts-library">
					<input type="hidden" name="chart_type" value="<?php echo esc_attr( $filter ); ?>">
					<label for="meiku-chart-search" class="screen-reader-text"><?php esc_html_e( 'Search charts and posts', 'meiku-charts' ); ?></label>
					<input id="meiku-chart-search" type="search" autocomplete="off" name="chart_search" value="<?php echo esc_attr( $search ); ?>" placeholder="<?php esc_attr_e( 'Search charts and posts', 'meiku-charts' ); ?>">
					<label for="meiku-chart-sort" class="screen-reader-text"><?php esc_html_e( 'Sort by', 'meiku-charts' ); ?></label>
					<select id="meiku-chart-sort" name="chart_sort">
						<option value="modified" <?php selected( $sort, 'modified' ); ?>><?php esc_html_e( 'Last edited', 'meiku-charts' ); ?></option>
						<option value="title" <?php selected( $sort, 'title' ); ?>><?php esc_html_e( 'Title', 'meiku-charts' ); ?></option>
					</select>
					<button type="submit" class="button"><?php esc_html_e( 'Apply', 'meiku-charts' ); ?></button>
				</form>
				<nav class="meiku-library-filters" aria-label="<?php esc_attr_e( 'Chart type filters', 'meiku-charts' ); ?>">
					<?php foreach ( $filters as $value => $label ) : ?>
						<a class="button<?php echo $filter === $value ? ' button-primary' : ''; ?>" href="<?php echo esc_url( add_query_arg( array_merge( $args, array( 'chart_type' => $value ) ), $base ) ); ?>"
							<?php if ( $filter === $value ) : ?>
								aria-current="page"
							<?php endif; ?>
						><?php echo esc_html( $label . ' ' . $library['counts'][ $value ] ); ?></a>
					<?php endforeach; ?>
				</nav>
			</div>
			<?php if ( $library['rows'] ) : ?>
				<div class="meiku-library-columns" aria-hidden="true">
					<span><?php esc_html_e( 'Chart', 'meiku-charts' ); ?></span>
					<span><?php esc_html_e( 'Where it appears', 'meiku-charts' ); ?></span>
					<span><?php esc_html_e( 'Updated', 'meiku-charts' ); ?></span>
					<span><?php esc_html_e( 'Actions', 'meiku-charts' ); ?></span>
				</div>
				<ul class="meiku-library-list">
					<?php foreach ( $library['rows'] as $key => $row ) : ?>
						<?php meiku_charts_library_row( $row, $key ); ?>
					<?php endforeach; ?>
				</ul>
				<?php
				$last = (int) ceil( $library['total'] / 20 );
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
				<p><?php esc_html_e( 'No charts match your search and filters.', 'meiku-charts' ); ?></p>
			<?php endif; ?>
		<?php endif; ?>
		<p role="status" class="screen-reader-text" data-library-status></p>
	</div>
	<?php
}
