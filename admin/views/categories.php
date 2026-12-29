<?php
/**
 * Admin view for categories management
 *
 * @package Personal_Wishlist_Manager
 */

// Exit if accessed directly
if (!defined('ABSPATH')) {
	exit;
}

// Check user capabilities
if (!current_user_can('manage_wishlist_items')) {
	wp_die(__('You do not have sufficient permissions to access this page.', 'personal-wishlist-manager'));
}

$categories = pwm_get_categories();
$requested = sanitize_text_field(wp_unslash($_GET['pwm_edit_category'] ?? ''));
$editing = null;
foreach ($categories as $entry) {
	if ($requested === $entry->category) {
		$editing = $entry;
		break;
	}
}
?>

<div class="wrap">
	<h1><?php _e('Wishlist Categories', 'personal-wishlist-manager'); ?></h1>

	<?php if (isset($_GET['pwm_renamed'])) : ?>
		<div class="notice notice-success is-dismissible"><p>
			<?php
			$count = absint($_GET['pwm_renamed']);
			printf(esc_html(_n('Category renamed. %d item updated.', 'Category renamed. %d items updated.', $count, 'personal-wishlist-manager')), $count);
			?>
		</p></div>
	<?php endif; ?>

	<div id="col-container" class="wp-clearfix">
		<div id="col-left">
			<div class="col-wrap">
				<div class="form-wrap">
					<h2><?php echo $editing ? esc_html__('Rename Category', 'personal-wishlist-manager') : esc_html__('Add New Category', 'personal-wishlist-manager'); ?></h2>
					<form id="addcat" method="post" action="" class="validate">
						<?php if ($editing) : ?>
							<?php wp_nonce_field('pwm_rename_category_' . $requested, 'pwm_category_nonce'); ?>
							<input type="hidden" name="pwm_original_category" value="<?php echo esc_attr($requested); ?>">
							<input type="hidden" name="pwm_rename_category" value="1">
						<?php else : ?>
							<?php wp_nonce_field('pwm_add_category', 'pwm_category_nonce'); ?>
						<?php endif; ?>
						<div class="form-field form-required">
							<label for="category-name"><?php _e('Name', 'personal-wishlist-manager'); ?></label>
							<input name="category_name" id="category-name" type="text" value="<?php echo esc_attr($editing ? $requested : ''); ?>" size="40" maxlength="100" required>
							<?php if ($editing) : ?>
								<p><?php printf(esc_html(_n('This will update %d wishlist item.', 'This will update %d wishlist items.', $editing->count, 'personal-wishlist-manager')), (int) $editing->count); ?></p>
								<p><?php esc_html_e('Update any shortcodes or blocks that filter by the old name separately.', 'personal-wishlist-manager'); ?></p>
							<?php endif; ?>
						</div>
						<p class="submit">
							<?php if ($editing) : ?>
								<button type="submit" class="button button-primary"><?php esc_html_e('Rename Category', 'personal-wishlist-manager'); ?></button>
								<a class="button" href="<?php echo esc_url(pwm_get_admin_url('wishlist-categories')); ?>"><?php esc_html_e('Cancel', 'personal-wishlist-manager'); ?></a>
							<?php else : ?>
								<input type="submit" name="add_category" id="submit" class="button button-primary" value="<?php esc_attr_e('Add New Category', 'personal-wishlist-manager'); ?>">
							<?php endif; ?>
						</p>
					</form>
				</div>
			</div>
		</div>

		<div id="col-right">
			<div class="col-wrap">
				<div class="tablenav top">
					<div class="alignleft actions">
						<h2 class="screen-reader-text"><?php _e('Filter categories list', 'personal-wishlist-manager'); ?></h2>
					</div>
				</div>

				<table class="wp-list-table widefat fixed striped">
					<thead>
						<tr>
							<th scope="col" class="manage-column column-name column-primary">
								<?php _e('Name', 'personal-wishlist-manager'); ?>
							</th>
							<th scope="col" class="manage-column column-count">
								<?php _e('Count', 'personal-wishlist-manager'); ?>
							</th>
						</tr>
					</thead>
					<tbody>
						<?php if (empty($categories)) : ?>
							<tr class="no-items">
								<td class="colspanchange" colspan="2">
									<?php _e('No categories found.', 'personal-wishlist-manager'); ?>
								</td>
							</tr>
						<?php else : ?>
							<?php foreach ($categories as $category) : ?>
								<tr>
									<td class="name column-name column-primary" data-colname="<?php _e('Name', 'personal-wishlist-manager'); ?>">
										<strong><?php echo esc_html($category->category); ?></strong>
										<div class="row-actions visible">
											<a href="<?php echo esc_url(pwm_get_admin_url('wishlist-categories', array('pwm_edit_category' => rawurlencode($category->category)))); ?>"><?php esc_html_e('Rename', 'personal-wishlist-manager'); ?></a> |
											<span class="view">
												<a href="<?php echo esc_url(add_query_arg(array('page' => 'wishlist', 'category' => urlencode($category->category)), admin_url('admin.php'))); ?>">
													<?php _e('View Items', 'personal-wishlist-manager'); ?>
												</a>
											</span>
										</div>
									</td>
									<td class="count column-count" data-colname="<?php _e('Count', 'personal-wishlist-manager'); ?>">
										<?php echo intval($category->count); ?>
									</td>
								</tr>
							<?php endforeach; ?>
						<?php endif; ?>
					</tbody>
					<tfoot>
						<tr>
							<th scope="col" class="manage-column column-name column-primary">
								<?php _e('Name', 'personal-wishlist-manager'); ?>
							</th>
							<th scope="col" class="manage-column column-count">
								<?php _e('Count', 'personal-wishlist-manager'); ?>
							</th>
						</tr>
					</tfoot>
				</table>
			</div>
		</div>
	</div>
</div>
