<?php
/**
 * Frontend class for managing frontend functionality
 *
 * @package Personal_Wishlist_Manager
 */

// Exit if accessed directly
if (!defined('ABSPATH')) {
	exit;
}

/**
 * PWM_Frontend class
 */
class PWM_Frontend {

	/**
	 * Instance of this class
	 *
	 * @var PWM_Frontend
	 */
	private static $instance = null;

	/**
	 * Get instance of the class
	 *
	 * @return PWM_Frontend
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
		add_action('wp_enqueue_scripts', array($this, 'enqueue_frontend_assets'));

	}

	/**
	 * Enqueue frontend assets
	 */
	public function enqueue_frontend_assets() {
		// Only enqueue on pages with the shortcode or block
		global $post;
		if (!is_a($post, 'WP_Post')) {
			return;
		}

		// Check for shortcode or block
		$has_wishlist = has_shortcode($post->post_content, 'personal_wishlist') ||
		                has_block('personal-wishlist-manager/wishlist', $post);

		if (!$has_wishlist) {
			return;
		}

		$this->enqueue_list_assets();
	}

	/** Also handle shortcodes rendered by templates and synced patterns. */
	public function enqueue_list_assets() {
		if (wp_script_is('pwm-frontend-scripts', 'enqueued')) {
			return;
		}
		wp_enqueue_style('pwm-frontend-styles');
		$css = wp_strip_all_tags(get_option('pwm_custom_css', ''));
		if ($css !== '') {
			wp_add_inline_style('pwm-frontend-styles', $css);
		}

		// Enqueue frontend scripts
		wp_enqueue_script(
			'pwm-frontend-scripts',
			PWM_PLUGIN_URL . 'public/js/frontend-scripts.js',
			array('jquery'),
			PWM_VERSION,
			true
		);

		// Localize script
		wp_localize_script('pwm-frontend-scripts', 'pwmFrontend', array(
			'ajaxurl' => admin_url('admin-ajax.php'),
			'nonce' => wp_create_nonce('pwm_frontend_nonce')
		));
	}
}
