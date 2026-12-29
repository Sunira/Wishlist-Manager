<?php
/**
 * Admin class for managing admin interface
 *
 * @package Personal_Wishlist_Manager
 */

// Exit if accessed directly
if (!defined('ABSPATH')) {
	exit;
}

/**
 * PWM_Admin class
 */
class PWM_Admin {

	/**
	 * Instance of this class
	 *
	 * @var PWM_Admin
	 */
	private static $instance = null;

	/**
	 * Get instance of the class
	 *
	 * @return PWM_Admin
	 */
	public static function get_instance() {
		if (null === self::$instance) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	/**
	 * Constructor
	 */
	private function __construct() {
		add_action('admin_menu', array($this, 'register_admin_menu'));
		add_action('admin_enqueue_scripts', array($this, 'enqueue_admin_assets'));
		add_action('admin_notices', array($this, 'display_admin_notices'));
		add_action('admin_init', array($this, 'handle_actions'));
		add_action('admin_init', array($this, 'register_settings'));
	}

	/**
	 * Register admin menu
	 */
	public function register_admin_menu() {
		// Main menu
		add_menu_page(
			__('Wishlist', 'personal-wishlist-manager'),
			__('Wishlist', 'personal-wishlist-manager'),
			'manage_wishlist_items',
			'wishlist',
			array($this, 'display_items_list_page'),
			'dashicons-heart',
			30
		);

		// All Items submenu
		add_submenu_page(
			'wishlist',
			__('All Items', 'personal-wishlist-manager'),
			__('All Items', 'personal-wishlist-manager'),
			'manage_wishlist_items',
			'wishlist',
			array($this, 'display_items_list_page')
		);

		// Add New submenu
		add_submenu_page(
			'wishlist',
			__('Add New', 'personal-wishlist-manager'),
			__('Add New', 'personal-wishlist-manager'),
			'manage_wishlist_items',
			'wishlist-add-new',
			array($this, 'display_items_list_page')
		);

		// Categories submenu
		add_submenu_page(
			'wishlist',
			__('Categories', 'personal-wishlist-manager'),
			__('Categories', 'personal-wishlist-manager'),
			'manage_wishlist_items',
			'wishlist-categories',
			array($this, 'display_categories_page')
		);

		// Settings submenu
		add_submenu_page(
			'wishlist',
			__('Settings', 'personal-wishlist-manager'),
			__('Settings', 'personal-wishlist-manager'),
			'manage_options',
			'wishlist-settings',
			array($this, 'display_settings_page')
		);
	}

	/**
	 * Enqueue admin assets
	 *
	 * @param string $hook Current page hook
	 */
	public function enqueue_admin_assets($hook) {
		// Only load on plugin pages
		if (!in_array($_GET['page'] ?? '', array('wishlist', 'wishlist-add-new', 'wishlist-categories', 'wishlist-settings'), true)) {
			return;
		}

		if ('wishlist-add-new' === $_GET['page'] || ('wishlist' === $_GET['page'] && in_array($_GET['action'] ?? '', array('add', 'edit'), true))) {
			wp_enqueue_media();
		}

		// Enqueue admin styles
		wp_enqueue_style(
			'pwm-admin-styles',
			PWM_PLUGIN_URL . 'admin/css/admin-styles.css',
			array(),
			PWM_VERSION
		);

		// Enqueue admin scripts
		wp_enqueue_script(
			'pwm-admin-scripts',
			PWM_PLUGIN_URL . 'admin/js/admin-scripts.js',
			array('jquery', 'jquery-ui-autocomplete'),
			PWM_VERSION,
			true
		);

		// Localize script
		wp_localize_script('pwm-admin-scripts', 'pwmAdmin', array(
			'ajaxurl' => admin_url('admin-ajax.php'),
			'nonce' => wp_create_nonce('pwm_nonce'),
			'confirmDelete' => __('Are you sure you want to delete this item?', 'personal-wishlist-manager'),
			'confirmBulkDelete' => __('Are you sure you want to delete the selected items?', 'personal-wishlist-manager')
		));
	}

	/**
	 * Display admin notices
	 */
	public function display_admin_notices() {
		// Welcome notice on activation
		if (get_transient('pwm_activation_notice')) {
			?>
			<div class="notice notice-success is-dismissible">
				<p><?php _e('Thank you for installing Personal Wishlist Manager! Get started by adding your first wishlist item.', 'personal-wishlist-manager'); ?></p>
			</div>
			<?php
			delete_transient('pwm_activation_notice');
		}

		// Display errors from transient
		if ($error = get_transient('pwm_admin_error')) {
			?>
			<div class="notice notice-error is-dismissible">
				<p><?php echo esc_html($error); ?></p>
			</div>
			<?php
			delete_transient('pwm_admin_error');
		}

		// Display multiple errors from transient
		if ($errors = get_transient('pwm_admin_errors')) {
			foreach ($errors as $error) {
				?>
				<div class="notice notice-error is-dismissible">
					<p><?php echo esc_html($error); ?></p>
				</div>
				<?php
			}
			delete_transient('pwm_admin_errors');
		}

		// Display any other notices
		settings_errors('pwm_messages');
	}

	/**
	 * Handle admin actions
	 */
	public function handle_actions() {
		if (!current_user_can('manage_wishlist_items')) {
			return;
		}

		if (current_user_can('manage_options') && isset($_POST['pwm_import']) && 'wishlist-settings' === ($_GET['page'] ?? '')) {
			require_once PWM_PLUGIN_DIR . 'includes/class-import.php';
			PWM_Import::handle_upload();
			return;
		}

		if (isset($_POST['pwm_rename_category']) && 'wishlist-categories' === ($_GET['page'] ?? '')) {
			$old = sanitize_text_field(wp_unslash($_POST['pwm_original_category'] ?? ''));
			check_admin_referer('pwm_rename_category_' . $old, 'pwm_category_nonce');
			$new = sanitize_text_field(wp_unslash($_POST['category_name'] ?? ''));
			$result = PWM_Database::get_instance()->rename_category($old, $new);
			if (is_wp_error($result)) {
				pwm_admin_notice($result->get_error_message(), 'error');
				return;
			}
			wp_safe_redirect(pwm_get_admin_url('wishlist-categories', array('pwm_renamed' => $result)));
			exit;
		}

		// Categories created before their first item need independent storage.
		if (isset($_POST['add_category'], $_POST['pwm_category_nonce'])) {
			check_admin_referer('pwm_add_category', 'pwm_category_nonce');
			$name = sanitize_text_field(wp_unslash($_POST['category_name'] ?? ''));
			$names = array_map('strtolower', wp_list_pluck(pwm_get_categories(), 'category'));
			if (empty($name) || $name === '__new__' || count(preg_split('//u', $name, -1, PREG_SPLIT_NO_EMPTY)) > 100) {
				pwm_admin_notice(__('Enter a valid category of up to 100 characters.', 'personal-wishlist-manager'), 'error');
			} elseif (in_array(strtolower($name), $names, true)) {
				pwm_admin_notice(__('That category already exists.', 'personal-wishlist-manager'), 'error');
			} else {
				$saved = get_option('pwm_saved_categories', array());
				$saved[] = $name;
				if (update_option('pwm_saved_categories', $saved, false)) {
					pwm_admin_notice(__('Category added.', 'personal-wishlist-manager'), 'success');
				} else {
					pwm_admin_notice(__('Could not save the category.', 'personal-wishlist-manager'), 'error');
				}
			}
			return;
		}

		// Handle save/update item action
		if (isset($_POST['pwm_save_item'])) {
			// Verify nonce
			if (!isset($_POST['pwm_nonce']) || !wp_verify_nonce($_POST['pwm_nonce'], 'pwm_save_item')) {
				wp_die(__('Security check failed', 'personal-wishlist-manager'));
			}

			$db = PWM_Database::get_instance();
			$item_id = isset($_GET['item']) ? intval($_GET['item']) : 0;
			$is_edit = $item_id > 0;

			// WordPress adds slashes to request data, including apostrophes in categories.
			$data = wp_unslash(array(
				'title' => isset($_POST['title']) ? $_POST['title'] : '',
				'category' => isset($_POST['category']) ? $_POST['category'] : '',
				'image_url' => isset($_POST['image_url']) ? $_POST['image_url'] : '',
				'product_url' => isset($_POST['product_url']) ? $_POST['product_url'] : '',
				'price' => isset($_POST['price']) ? $_POST['price'] : '',
				'reason' => isset($_POST['reason']) ? $_POST['reason'] : ''
			));

			if (count(array_filter($data, 'is_scalar')) !== count($data)) {
				wp_die(__('Invalid wishlist fields.', 'personal-wishlist-manager'), 400);
			}
			$price = $data['price'];
			$data = pwm_sanitize_item_data($data);
			$data['price'] = $price;
			$errors = pwm_validate_item_data($data);

			if (empty($errors)) {
				$data['price'] = (float) $price;

				// Apply filter
				$data = apply_filters('pwm_item_data', $data);

				if ($is_edit) {
					// Update item
					do_action('pwm_before_save_item', $data);

					if ($db->update_item($item_id, $data)) {
						do_action('pwm_after_save_item', $item_id, $data);
						// Redirect to view page
						wp_redirect(add_query_arg(array('page' => 'wishlist', 'action' => 'view', 'item' => $item_id, 'message' => 'updated'), admin_url('admin.php')));
						exit;
					} else {
						// Store error in transient to display after redirect
						set_transient('pwm_admin_error', __('Error updating item.', 'personal-wishlist-manager'), 30);
					}
				} else {
					// Insert new item
					do_action('pwm_before_save_item', $data);

					$new_item_id = $db->insert_item($data);
					if ($new_item_id) {
						do_action('pwm_after_save_item', $new_item_id, $data);
						// Redirect to view page
						wp_redirect(add_query_arg(array('page' => 'wishlist', 'action' => 'view', 'item' => $new_item_id, 'message' => 'added'), admin_url('admin.php')));
						exit;
					} else {
						// Store error in transient to display after redirect
						set_transient('pwm_admin_error', __('Error adding item.', 'personal-wishlist-manager'), 30);
					}
				}
			} else {
				// Store errors in transient to display after redirect
				set_transient('pwm_admin_errors', $errors, 30);
			}
		}

		// Handle delete action
		if (isset($_GET['action']) && $_GET['action'] === 'delete' && isset($_GET['item'])) {
			check_admin_referer('pwm_delete_item_' . $_GET['item']);

			$item_id = intval($_GET['item']);
			$db = PWM_Database::get_instance();

			if ($db->delete_item($item_id)) {
				do_action('pwm_item_deleted', $item_id);
				wp_redirect(add_query_arg('message', 'deleted', pwm_get_admin_url('wishlist')));
				exit;
			}
		}

		// Handle bulk delete
		$bulk_delete = 'bulk-delete' === ($_POST['action'] ?? '') || 'bulk-delete' === ($_POST['action2'] ?? '');
		if ($bulk_delete && 'wishlist' === ($_POST['page'] ?? '') && is_array($_POST['items'] ?? null)) {
			check_admin_referer('bulk-items');

			$db = PWM_Database::get_instance();
			$deleted_count = 0;

			foreach (array_unique(array_filter($_POST['items'], 'is_numeric')) as $item_id) {
				if ($db->delete_item(intval($item_id))) {
					$deleted_count++;
					do_action('pwm_item_deleted', intval($item_id));
				}
			}

			if ($deleted_count > 0) {
				wp_redirect(add_query_arg('message', 'bulk_deleted', pwm_get_admin_url('wishlist')));
				exit;
			}
		}
	}

	/**
	 * Register plugin settings
	 */
	public function register_settings() {
		// Display settings
		register_setting('pwm_display_settings', 'pwm_default_columns');
		register_setting('pwm_display_settings', 'pwm_items_per_page');
		register_setting('pwm_display_settings', 'pwm_default_sort');
		register_setting('pwm_display_settings', 'pwm_show_filters');
		register_setting('pwm_display_settings', 'pwm_currency_symbol');
		register_setting('pwm_display_settings', 'pwm_currency_position');

		// Advanced settings
		register_setting('pwm_advanced_settings', 'pwm_custom_css');
		register_setting('pwm_advanced_settings', 'pwm_enable_ajax');
		register_setting('pwm_advanced_settings', 'pwm_delete_on_uninstall');
	}

	/**
	 * Display items list page
	 */
	public function display_items_list_page() {
		$action = isset($_GET['action']) ? sanitize_text_field(wp_unslash($_GET['action'])) : '';
		$page = isset($_GET['page']) ? sanitize_text_field(wp_unslash($_GET['page'])) : 'wishlist';

		// Support both the canonical wishlist actions and the legacy submenu slug.
		if ($page === 'wishlist-add-new' || $action === 'add' || $action === 'edit') {
			require_once PWM_PLUGIN_DIR . 'admin/views/item-form.php';
		} elseif ($action === 'view' && isset($_GET['item'])) {
			require_once PWM_PLUGIN_DIR . 'admin/views/item-view.php';
		} else {
			require_once PWM_PLUGIN_DIR . 'admin/views/items-list.php';
		}
	}

	/**
	 * Display item form page (add/edit)
	 */
	public function display_item_form_page() {
		require_once PWM_PLUGIN_DIR . 'admin/views/item-form.php';
	}

	/**
	 * Display categories page
	 */
	public function display_categories_page() {
		require_once PWM_PLUGIN_DIR . 'admin/views/categories.php';
	}

	/**
	 * Display settings page
	 */
	public function display_settings_page() {
		require_once PWM_PLUGIN_DIR . 'admin/views/settings.php';
	}
}
