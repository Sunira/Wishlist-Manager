# Wishlist regression tests

Set `WP_LOCAL_ROOT` to the WordPress 7.2 directory containing `wp-settings.php`. Run `bash tests/run.sh` with PHP 8.2 or 8.4 with PDO SQLite, Node 18+ and Python 3. Set `PWM_PHP` to use a specific PHP executable.

The runner copies plugin files and fixtures to a temporary directory. It loads WordPress core directly, bypasses site configuration, uses SQLite in memory and simulates media responses and browser events. It does not exercise MySQL installation, a real remote upload, browser layout or other site plugins. Keep this directory out of the distribution ZIP.
