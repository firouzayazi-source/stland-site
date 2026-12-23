<?php
/**
 * قالبِ `/software/` و `/software/<نامک>/` (`includes/software.php`) — سربرگ و پانویس از قالبِ سایت.
 */
defined( 'ABSPATH' ) || exit;

get_header();
$stlh_p = is_singular() ? get_queried_object() : null;
?>
<main id="stlh-software" class="stlh-sw" dir="rtl">
	<div class="stlh-sw-in">
		<?php if ( ! empty( $GLOBALS['stlh_soft_private'] ) ) : ?>
			<p class="stlh-sw-draftbar"><?php echo esc_html( stlh_label( 'soft_draft_note' ) ); ?></p>
		<?php endif; ?>
		<?php echo $stlh_p instanceof WP_Post ? stlh_soft_html( $stlh_p ) : stlh_soft_list_html(); // phpcs:ignore WordPress.Security.EscapeOutput -- escaped inside ?>
	</div>
</main>
<?php
get_footer();
