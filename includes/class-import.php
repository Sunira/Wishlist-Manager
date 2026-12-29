<?php
/**
 * Append rows from a wishlist export without trusting exported IDs or owners.
 */
defined('ABSPATH') || exit;

class PWM_Import {
	public static function handle_upload() {
		check_admin_referer('pwm_import_nonce', 'pwm_import_nonce');
		$file = $_FILES['pwm_import_file'] ?? array();
		if (UPLOAD_ERR_OK !== ($file['error'] ?? null) || !is_string($file['tmp_name']) || !is_uploaded_file($file['tmp_name'])) {
			pwm_admin_notice(__('Choose a CSV or JSON file within the upload size limit.', 'personal-wishlist-manager'), 'error');
			return;
		}

		$result = self::import_file($file['tmp_name'], strtolower(pathinfo($file['name'], PATHINFO_EXTENSION)));
		if (is_wp_error($result)) {
			pwm_admin_notice(esc_html($result->get_error_message()), 'error');
			return;
		}

		wp_safe_redirect(pwm_get_admin_url('wishlist-settings', array('tab' => 'import-export', 'pwm_imported' => $result)));
		exit;
	}

	public static function import_file($path, $format) {
		global $wpdb;
		if (!is_readable($path) || filesize($path) > 2 * MB_IN_BYTES) {
			return new WP_Error('size', __('Choose a readable file of up to 2 MB.', 'personal-wishlist-manager'));
		}

		$invalid = new WP_Error('format', __('Choose a nonempty wishlist CSV or JSON export with up to 1,000 items.', 'personal-wishlist-manager'));
		if ('csv' === $format) {
			$stream = fopen($path, 'r');
			if (!$stream) {
				return $invalid;
			}
			try {
				$rows = self::read_csv($stream);
			} finally {
				fclose($stream);
			}
		} elseif ('json' === $format) {
			$rows = json_decode(file_get_contents($path), false, 8);
		} else {
			return $invalid;
		}

		if (!is_array($rows) || !$rows || count($rows) > 1000) {
			return $invalid;
		}

		$items = array();
		foreach ($rows as $index => $row) {
			$error = new WP_Error('row', sprintf(__('Invalid item at position %d. Check the title, category, URLs and price.', 'personal-wishlist-manager'), $index + 1));
			$data = array();
			foreach (array('title', 'category', 'image_url', 'product_url', 'price', 'reason') as $key) {
				$value = $row->$key ?? '';
				if (!is_string($value) && !is_float($value) && !is_int($value)) {
					return $error;
				}
				$data[$key] = (string) $value;
			}
			if (!preg_match('/^\d+(?:\.\d{1,2})?$/D', $data['price']) || (float) $data['price'] > 99999999.99) {
				return $error;
			}
			$item = pwm_sanitize_item_data($data);
			if (pwm_validate_item_data($item) || preg_match('/^.{256}/us', $item['title']) || preg_match('/^.{101}/us', $item['category'])) {
				return $error;
			}
			$items[] = $item;
		}

		$db = PWM_Database::get_instance();
		$failed = new WP_Error('save', __('The database could not complete the import.', 'personal-wishlist-manager'));
		if (false === $wpdb->query('START TRANSACTION')) {
			return $failed;
		}
		foreach ($items as $item) {
			if (!$db->insert_item($item)) {
				$wpdb->query('ROLLBACK');
				return $failed;
			}
		}
		if (false === $wpdb->query('COMMIT')) {
			$wpdb->query('ROLLBACK');
			return $failed;
		}
		return count($items);
	}

	private static function read_csv($stream) {
		$header = fgetcsv($stream, 0, ',', '"', '');
		if (!$header) {
			return false;
		}
		$header[0] = preg_replace('/^\xEF\xBB\xBF/', '', $header[0]);
		$keys = array_map(static function ($label) {
			return str_replace(' ', '_', strtolower(trim((string) $label)));
		}, $header);
		if (count(array_unique($keys)) !== count($keys)) {
			return false;
		}
		$rows = array();
		while (false !== ($values = fgetcsv($stream, 0, ',', '"', ''))) {
			if (array(null) === $values) {
				continue;
			}
			if (count($keys) !== count($values) || count($rows) >= 1000) {
				return false;
			}
			$rows[] = (object) array_combine($keys, $values);
		}
		return $rows;
	}
}
