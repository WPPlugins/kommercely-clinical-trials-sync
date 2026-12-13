<?php
/**
 * Notice shown on trials that no longer recruit through this site.
 *
 * Override by copying to yourtheme/kommercely-clinical-trials-sync/closed-notice.php.
 *
 * @package KCTS
 *
 * @var array $args {
 *     Template variables.
 *
 *     @type int $post_id Trial post ID.
 * }
 */

defined( 'ABSPATH' ) || exit;

$kcts_archive = get_post_type_archive_link( KCTS_Post_Types::POST_TYPE );
?>
<div class="kcts-closed-notice" role="note">
	<p>
		<strong><?php esc_html_e( 'This trial is no longer recruiting through this site.', 'kommercely-clinical-trials-sync' ); ?></strong>
		<?php esc_html_e( 'The details below are kept for reference and may be out of date.', 'kommercely-clinical-trials-sync' ); ?>
		<?php if ( $kcts_archive ) : ?>
			<a href="<?php echo esc_url( $kcts_archive ); ?>"><?php esc_html_e( 'See trials that are open now', 'kommercely-clinical-trials-sync' ); ?></a>
		<?php endif; ?>
	</p>
</div>
