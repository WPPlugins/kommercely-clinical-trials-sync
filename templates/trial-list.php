<?php
/**
 * Trial list template.
 *
 * Override by copying to yourtheme/kommercely-clinical-trials-sync/trial-list.php.
 *
 * @package KCTS
 *
 * @var array $args {
 *     Template variables.
 *
 *     @type WP_Query $query      List query.
 *     @type array    $atts       List options.
 *     @type array[]  $filters    Filter definitions with options and current value.
 *     @type array    $action     Form URL and hidden fields.
 *     @type bool     $has_active Whether a filter is active.
 *     @type string   $pagination Pagination markup.
 *     @type int      $paged      Current list page.
 * }
 */

defined( 'ABSPATH' ) || exit;
?>
<div class="kcts-trials">
	<?php if ( $args['filters'] ) : ?>
		<form class="kcts-filters" method="get" action="<?php echo esc_url( $args['action']['url'] ); ?>" role="search" aria-label="<?php esc_attr_e( 'Filter trials', 'kommercely-clinical-trials-sync' ); ?>">
			<?php foreach ( $args['action']['hidden'] as $kcts_name => $kcts_value ) : ?>
				<input type="hidden" name="<?php echo esc_attr( $kcts_name ); ?>" value="<?php echo esc_attr( $kcts_value ); ?>" />
			<?php endforeach; ?>

			<?php foreach ( $args['filters'] as $kcts_var => $kcts_filter ) : ?>
				<p class="kcts-filter kcts-filter--<?php echo esc_attr( $kcts_filter['type'] ); ?>">
					<label for="<?php echo esc_attr( 'kcts-' . $kcts_var ); ?>"><?php echo esc_html( $kcts_filter['label'] ); ?></label>
					<?php if ( 'search' === $kcts_filter['type'] ) : ?>
						<input type="search" id="<?php echo esc_attr( 'kcts-' . $kcts_var ); ?>" name="<?php echo esc_attr( $kcts_var ); ?>" value="<?php echo esc_attr( $kcts_filter['value'] ); ?>" placeholder="<?php echo esc_attr( isset( $kcts_filter['placeholder'] ) ? $kcts_filter['placeholder'] : __( 'Keyword or trial ID', 'kommercely-clinical-trials-sync' ) ); ?>" />
					<?php else : ?>
						<select id="<?php echo esc_attr( 'kcts-' . $kcts_var ); ?>" name="<?php echo esc_attr( $kcts_var ); ?>">
							<option value=""><?php echo esc_html( $kcts_filter['all'] ); ?></option>
							<?php foreach ( $kcts_filter['options'] as $kcts_option => $kcts_label ) : ?>
								<option value="<?php echo esc_attr( $kcts_option ); ?>" <?php selected( $kcts_filter['value'], (string) $kcts_option ); ?>><?php echo esc_html( $kcts_label ); ?></option>
							<?php endforeach; ?>
						</select>
					<?php endif; ?>
				</p>
			<?php endforeach; ?>

			<p class="kcts-filter kcts-filter--submit">
				<button type="submit" class="kcts-button wp-element-button"><?php esc_html_e( 'Find trials', 'kommercely-clinical-trials-sync' ); ?></button>
				<?php if ( $args['has_active'] ) : ?>
					<a class="kcts-reset" href="<?php echo esc_url( add_query_arg( $args['action']['hidden'], $args['action']['url'] ) ); ?>"><?php esc_html_e( 'Clear filters', 'kommercely-clinical-trials-sync' ); ?></a>
				<?php endif; ?>
			</p>
		</form>
	<?php endif; ?>

	<?php if ( $args['query']->have_posts() ) : ?>
		<p class="kcts-count" aria-live="polite">
			<?php
			echo esc_html(
				sprintf(
					/* translators: %s: number of trials. */
					_n( '%s trial', '%s trials', $args['query']->found_posts, 'kommercely-clinical-trials-sync' ),
					number_format_i18n( $args['query']->found_posts )
				)
			);
			?>
		</p>

		<ul class="kcts-list">
			<?php
			while ( $args['query']->have_posts() ) {
				$args['query']->the_post();

				kcts_get_template(
					'trial-card',
					array(
						'post_id'    => get_the_ID(),
						'show_facts' => $args['atts']['show_facts'],
					)
				);
			}
			?>
		</ul>

		<?php if ( '' !== $args['pagination'] ) : ?>
			<nav class="kcts-pagination" aria-label="<?php esc_attr_e( 'Trial list pages', 'kommercely-clinical-trials-sync' ); ?>">
				<?php echo wp_kses_post( $args['pagination'] ); ?>
			</nav>
		<?php endif; ?>
	<?php else : ?>
		<p class="kcts-empty">
			<?php
			if ( $args['paged'] > 1 ) {
				esc_html_e( 'There are no more trials on this page.', 'kommercely-clinical-trials-sync' );
				echo ' <a href="' . esc_url( remove_query_arg( KCTS_Trial_List::PAGE_VAR ) ) . '">' . esc_html__( 'Back to the first page', 'kommercely-clinical-trials-sync' ) . '</a>';
			} elseif ( $args['has_active'] ) {
				esc_html_e( 'No trials match your search.', 'kommercely-clinical-trials-sync' );
			} else {
				esc_html_e( 'There are no open trials right now.', 'kommercely-clinical-trials-sync' );
			}
			?>
		</p>
	<?php endif; ?>
</div>
