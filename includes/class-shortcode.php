<?php
/**
 * Shortcode class for displaying wishlist on frontend
 *
 * @package Personal_Wishlist_Manager
 */

// Exit if accessed directly
if (!defined('ABSPATH')) {
	exit;
}

/**
 * PWM_Shortcode class
 */
class PWM_Shortcode {

	/**
	 * Instance of this class
	 *
	 * @var PWM_Shortcode
	 */
	private static $instance = null;

	/**
	 * Get instance of the class
	 *
	 * @return PWM_Shortcode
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
		add_shortcode('personal_wishlist', array($this, 'render_shortcode'));
	}

	/**
	 * Render the wishlist shortcode
	 *
	 * @param array $atts Shortcode attributes
	 * @return string HTML output
	 */
	public function render_shortcode($atts) {
		// Parse shortcode attributes
		$atts = shortcode_atts(array(
			'columns' => get_option('pwm_default_columns', 3),
			'category' => '',
			'categories' => array(),
			'sort' => get_option('pwm_default_sort', 'date_desc'),
			'limit' => -1,
			'per_page' => 0,
			'user_id' => 0,
			'show_filters' => 'true',
			'show_search' => 'true',
			'show_category' => 'true',
			'show_price' => 'true',
			'show_sort' => 'true',
			'preview_mode' => false
		), $atts, 'personal_wishlist');

		// Sanitize attributes
		$columns = intval($atts['columns']);
		$columns = max(1, min(4, $columns)); // Ensure 1-4 range

		$category = sanitize_text_field($atts['category']);
		$categories = is_array($atts['categories']) ? $atts['categories'] : explode(',', $atts['categories']);
		$shortcode_categories = array_values(array_filter(array_map('sanitize_text_field', $categories), 'strlen'));
		$sort = sanitize_text_field($atts['sort']);
		if (!isset(pwm_get_sort_options()[$sort])) {
			$sort = 'date_desc';
		}
		$limit = intval($atts['limit']);
		$user_id = intval($atts['user_id']);

		// Convert string booleans to actual booleans
		$show_filters = filter_var($atts['show_filters'], FILTER_VALIDATE_BOOLEAN);
		$show_search = filter_var($atts['show_search'], FILTER_VALIDATE_BOOLEAN);
		$show_category = filter_var($atts['show_category'], FILTER_VALIDATE_BOOLEAN);
		$show_price = filter_var($atts['show_price'], FILTER_VALIDATE_BOOLEAN);
		$show_sort = filter_var($atts['show_sort'], FILTER_VALIDATE_BOOLEAN);
		$preview_mode = filter_var($atts['preview_mode'], FILTER_VALIDATE_BOOLEAN);

		if (!$preview_mode && !is_admin() && !wp_doing_ajax()) {
			PWM_Frontend::get_instance()->enqueue_list_assets();
		}

		// Store filter visibility options for use in templates
		$filter_options = array(
			'show_filters' => $show_filters,
			'show_search' => $show_search,
			'show_category' => $show_category,
			'show_price' => $show_price,
			'default_sort' => $sort,
			'show_sort' => $show_sort
		);

		// Build query args
		$sort_params = pwm_get_sort_params($sort);
		$query_args = array(
			'orderby' => $sort_params['orderby'],
			'order' => $sort_params['order']
		);

		// Add category filter
		if (!empty($category)) {
			$query_args['category'] = $category;
		} elseif (!empty($shortcode_categories)) {
			// Categories from block attributes or shortcode
			$query_args['categories'] = $shortcode_categories;
		}

		// Add user filter
		if ($user_id > 0) {
			$query_args['user_id'] = $user_id;
		}

		// Add limit
		if ($limit > 0) {
			$query_args['limit'] = $limit;
		}

		// Keep block editor previews responsive by rendering a capped sample set.
		if ($preview_mode && ($limit < 1 || $limit > 6)) {
			$query_args['limit'] = 6;
		}

		if (!$preview_mode && (int) $atts['per_page'] > 0) {
			$query_args['per_page'] = min(100, (int) $atts['per_page']);
		}

		// Bind filter requests to the original list constraints.
		$scope = $query_args;
		unset($scope['orderby'], $scope['order']);
		$scope_json = wp_json_encode($scope);
		$filter_options['categories'] = $scope['categories'] ?? (isset($scope['category']) ? array($scope['category']) : array());

		$result = $this->get_page($query_args);
		$items = $result['items'];
		$total_count = count($items);

		// Start output buffering
		ob_start();

		// Apply action before grid
		do_action('pwm_before_grid', $items, $atts);

		echo '<div class="personal-wishlist-container' . ($preview_mode ? ' pwm-editor-preview' : '') . '" data-scope="' . esc_attr($scope_json) . '" data-signature="' . esc_attr(wp_hash($scope_json)) . '" data-sort="' . esc_attr($sort) . '" data-columns="' . esc_attr($columns) . '">';

		// Render filters (only if show_filters is true)
		if ($show_filters) {
			$this->render_filters($filter_options);
		}

		// Render grid
		$this->render_grid($items, $columns, $total_count);
		if (isset($scope['per_page'])) {
			echo '<div class="pwm-pagination">' . $result['navigation'] . '</div>';
		}

		echo '</div>';

		// Apply action after grid
		do_action('pwm_after_grid', $items, $atts);

		return ob_get_clean();
	}

	/** Share page boundaries between initial rendering and subsequent filters. */
	public function get_page($query_args, $requested = 1) {
		$db = PWM_Database::get_instance();
		$args = apply_filters('pwm_query_args', $query_args);
		$size = (int) ($args['per_page'] ?? 0);
		$page = 1;
		$pages = 1;
		$navigation = '';
		if ($size > 0) {
			$start = max(0, (int) ($args['offset'] ?? 0));
			$total = max(0, $db->get_items_count($args) - $start);
			if (($args['limit'] ?? 0) > 0) {
				$total = min($total, (int) $args['limit']);
			}
			$pages = max(1, (int) ceil($total / $size));
			$page = max(1, min($pages, (int) $requested));
			$offset = ($page - 1) * $size;
			$args['offset'] = $start + $offset;
			$args['limit'] = max(1, min($size, $total - $offset));
			if ($pages > 1) {
				ob_start();
				include PWM_PLUGIN_DIR . 'templates/wishlist-pagination.php';
				$navigation = ob_get_clean();
			}
		}
		$items = $db->get_items($args);
		return compact('items', 'navigation', 'page', 'pages');
	}

	/**
	 * Render wishlist filters
	 *
	 * @param array $filter_options Filter visibility options
	 */
	private function render_filters($filter_options = array()) {
		include PWM_PLUGIN_DIR . 'templates/wishlist-filters.php';
	}

	/**
	 * Render wishlist grid
	 *
	 * @param array $items       Wishlist items
	 * @param int   $columns     Number of columns
	 * @param int   $total_count Total items count
	 */
	private function render_grid($items, $columns, $total_count) {
		include PWM_PLUGIN_DIR . 'templates/wishlist-grid.php';
	}
}
