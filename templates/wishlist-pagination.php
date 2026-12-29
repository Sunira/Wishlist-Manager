<?php
/** Pagination for one filtered list. */
defined('ABSPATH') || exit;
?>
<nav aria-label="<?php esc_attr_e('Wishlist pages', 'personal-wishlist-manager'); ?>">
	<button type="button" class="button" data-pwm-page="<?php echo (int) $page - 1; ?>" <?php disabled($page, 1); ?>>
		<?php esc_html_e('Previous', 'personal-wishlist-manager'); ?>
	</button>
	<span aria-current="page">
		<?php
		/* translators: 1: current page, 2: total pages, 3: matching items. */
		printf(esc_html__('Page %1$d of %2$d (%3$d items)', 'personal-wishlist-manager'), $page, $pages, $total);
		?>
	</span>
	<button type="button" class="button" data-pwm-page="<?php echo (int) $page + 1; ?>" <?php disabled($page, $pages); ?>>
		<?php esc_html_e('Next', 'personal-wishlist-manager'); ?>
	</button>
</nav>
