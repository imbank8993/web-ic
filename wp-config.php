<?php
/**
 * The base configuration for WordPress
 *
 * The wp-config.php creation script uses this file during the installation.
 * You don't have to use the website, you can copy this file to "wp-config.php"
 * and fill in the values.
 *
 * This file contains the following configurations:
 *
 * * Database settings
 * * Secret keys
 * * Database table prefix
 * * ABSPATH
 *
 * @link https://developer.wordpress.org/advanced-administration/wordpress/wp-config/
 *
 * @package WordPress
 */

// ** Database settings - You can get this info from your web host ** //
@set_time_limit( 300 );
/** The name of the database for WordPress */
define( 'DB_NAME', getenv('WORDPRESS_DB_NAME') ?: 'sql_icgowa' );

/** Database username */
define( 'DB_USER', getenv('WORDPRESS_DB_USER') ?: 'sql_icgowa' );

/** Database password */
define( 'DB_PASSWORD', getenv('WORDPRESS_DB_PASSWORD') ?: '' );

/** Database hostname */
define( 'DB_HOST', getenv('WORDPRESS_DB_HOST') ?: 'host.docker.internal:3306' );

/** Database charset to use in creating database tables. */
define( 'DB_CHARSET', 'utf8mb4' );

/** The database collate type. Don't change this if in doubt. */
define( 'DB_COLLATE', '' );

/** Support for Reverse Proxy SSL (aaPanel / Nginx / Cloudflare) */
if (
	( isset( $_SERVER['HTTP_X_FORWARDED_PROTO'] ) && strpos( $_SERVER['HTTP_X_FORWARDED_PROTO'], 'https' ) !== false ) ||
	( isset( $_SERVER['HTTP_X_FORWARDED_SSL'] ) && $_SERVER['HTTP_X_FORWARDED_SSL'] === 'on' ) ||
	( isset( $_SERVER['HTTP_CF_VISITOR'] ) && strpos( $_SERVER['HTTP_CF_VISITOR'], 'https' ) !== false ) ||
	( isset( $_SERVER['HTTP_HOST'] ) && strpos( $_SERVER['HTTP_HOST'], 'icgowa.sch.id' ) !== false )
) {
	$_SERVER['HTTPS'] = 'on';
	$_SERVER['SERVER_PORT'] = 443;
}

/** Konfigurasi URL Lokal / Server */
if (
	isset( $_SERVER['HTTP_HOST'] ) && (
		strpos( $_SERVER['HTTP_HOST'], 'icgowa.test' ) !== false ||
		strpos( $_SERVER['HTTP_HOST'], 'localhost' ) !== false ||
		strpos( $_SERVER['HTTP_HOST'], '127.0.0.1' ) !== false
	)
) {
	$local_scheme = ( isset( $_SERVER['HTTPS'] ) && $_SERVER['HTTPS'] === 'on' ) ? 'https://' : 'http://';
	define( 'WP_HOME', $local_scheme . $_SERVER['HTTP_HOST'] );
	define( 'WP_SITEURL', $local_scheme . $_SERVER['HTTP_HOST'] );
	define( 'DISABLE_WP_CRON', true );

	// Akselerator khusus Local Development agar tidak lambat mengakses MySQL jarak jauh di VPS
	if ( PHP_SAPI !== 'cli' && isset( $_SERVER['REQUEST_URI'] ) ) {
		$_icgowa_req_path = parse_url( $_SERVER['REQUEST_URI'], PHP_URL_PATH );
		if ( $_icgowa_req_path ) {
			$_icgowa_ext = strtolower( pathinfo( $_icgowa_req_path, PATHINFO_EXTENSION ) );
			// Jika file statis tidak ada di lokal, jangan jalankan 170 query WordPress (404)
			if ( in_array( $_icgowa_ext, array( 'ico', 'png', 'jpg', 'jpeg', 'gif', 'webp', 'svg', 'woff', 'woff2', 'ttf', 'eot', 'map' ), true ) ) {
				if ( strpos( $_icgowa_req_path, '/wp-content/uploads/' ) === 0 ) {
					header( 'Location: https://icgowa.sch.id' . $_SERVER['REQUEST_URI'], true, 302 );
					exit;
				}
				http_response_code( 204 );
				exit;
			}
		}

		// Cache HTML halaman lokal (otomatis ter-reset setiap kali ada perubahan di mu-plugins atau CSS Elementor)
		if (
			( ! isset( $_SERVER['REQUEST_METHOD'] ) || $_SERVER['REQUEST_METHOD'] === 'GET' ) &&
			strpos( $_SERVER['REQUEST_URI'], '/wp-admin' ) === false &&
			strpos( $_SERVER['REQUEST_URI'], 'wp-login.php' ) === false &&
			strpos( $_SERVER['REQUEST_URI'], 'wp-json' ) === false &&
			strpos( $_SERVER['REQUEST_URI'], 'admin-ajax.php' ) === false &&
			empty( $_GET['nocache'] )
		) {
			$_icgowa_mtime_hash = '';
			foreach ( glob( __DIR__ . '/wp-content/mu-plugins/*.php' ) ?: array() as $_f ) {
				$_icgowa_mtime_hash .= $_f . ':' . @filemtime( $_f ) . '|';
			}
			foreach ( glob( __DIR__ . '/wp-content/uploads/elementor/css/*.css' ) ?: array() as $_f ) {
				$_icgowa_mtime_hash .= $_f . ':' . @filemtime( $_f ) . '|';
			}
			$_icgowa_cache_dir = rtrim( sys_get_temp_dir(), '/\\' ) . '/icgowa_local_cache';
			if ( ! is_dir( $_icgowa_cache_dir ) ) {
				@mkdir( $_icgowa_cache_dir, 0777, true );
			}
			define(
				'ICGOWA_LOCAL_CACHE_FILE',
				$_icgowa_cache_dir . '/page_' . md5( $_SERVER['HTTP_HOST'] . '|' . $_SERVER['REQUEST_URI'] . '|' . $_icgowa_mtime_hash ) . '.html'
			);
			if ( file_exists( ICGOWA_LOCAL_CACHE_FILE ) && ( time() - @filemtime( ICGOWA_LOCAL_CACHE_FILE ) ) < 1800 ) {
				header( 'Content-Type: text/html; charset=UTF-8' );
				header( 'X-ICGowa-Local-Cache: HIT' );
				readfile( ICGOWA_LOCAL_CACHE_FILE );
				exit;
			}
		}
	}
} elseif ( isset( $_SERVER['HTTP_HOST'] ) && strpos( $_SERVER['HTTP_HOST'], 'icgowa.sch.id' ) !== false ) {
	define( 'WP_HOME', 'https://icgowa.sch.id' );
	define( 'WP_SITEURL', 'https://icgowa.sch.id' );
} elseif ( getenv('WP_HOME') ) {
	define( 'WP_HOME', getenv('WP_HOME') );
	define( 'WP_SITEURL', getenv('WP_SITEURL') ?: getenv('WP_HOME') );
	if ( strpos( getenv('WP_HOME'), 'https://' ) === 0 ) {
		$_SERVER['HTTPS'] = 'on';
		$_SERVER['SERVER_PORT'] = 443;
	}
} elseif ( defined('WP_CLI') ) {
	define( 'WP_HOME', 'https://icgowa.sch.id' );
	define( 'WP_SITEURL', 'https://icgowa.sch.id' );
}

/**#@+
 * Authentication unique keys and salts.
 *
 * Change these to different unique phrases! You can generate these using
 * the {@link https://api.wordpress.org/secret-key/1.1/salt/ WordPress.org secret-key service}.
 *
 * You can change these at any point in time to invalidate all existing cookies.
 * This will force all users to have to log in again.
 *
 * @since 2.6.0
 */
// Kunci & salt dibaca dari .env (WP_AUTH_KEY, dst). Nilai lama pernah ada di repo publik.
$__wp_salt = static function ($k) { $v = getenv('WP_' . $k); if (!$v) { http_response_code(500); exit('Konfigurasi WP_' . $k . ' belum diisi di .env'); } return $v; };
define( 'AUTH_KEY', $__wp_salt('AUTH_KEY') );
define( 'SECURE_AUTH_KEY', $__wp_salt('SECURE_AUTH_KEY') );
define( 'LOGGED_IN_KEY', $__wp_salt('LOGGED_IN_KEY') );
define( 'NONCE_KEY', $__wp_salt('NONCE_KEY') );
define( 'AUTH_SALT', $__wp_salt('AUTH_SALT') );
define( 'SECURE_AUTH_SALT', $__wp_salt('SECURE_AUTH_SALT') );
define( 'LOGGED_IN_SALT', $__wp_salt('LOGGED_IN_SALT') );
define( 'NONCE_SALT', $__wp_salt('NONCE_SALT') );

/**#@-*/

/**
 * WordPress database table prefix.
 *
 * You can have multiple installations in one database if you give each
 * a unique prefix. Only numbers, letters, and underscores please!
 *
 * At the installation time, database tables are created with the specified prefix.
 * Changing this value after WordPress is installed will make your site think
 * it has not been installed.
 *
 * @link https://developer.wordpress.org/advanced-administration/wordpress/wp-config/#table-prefix
 */
$table_prefix = 'wphv_';

/** Caching & VPS Resource Optimization */
define( 'WP_CACHE', true );
define( 'DISABLE_WP_CRON', true );
define( 'WP_POST_REVISIONS', 5 );
define( 'EMPTY_TRASH_DAYS', 14 );

/** WordPress Memory Limits for Elementor & JetEngine */
define( 'WP_MEMORY_LIMIT', '512M' );
define( 'WP_MAX_MEMORY_LIMIT', '512M' );

/**
 * For developers: WordPress debugging mode.
 * Log error ditulis di luar folder web (dulu wp-content/debug.log bisa dibaca publik).
 * Lihat dengan: docker exec icgowa_wordpress tail -50 /tmp/wp-debug.log
 */
define( 'WP_DEBUG', true );
define( 'WP_DEBUG_LOG', '/tmp/wp-debug.log' );
define( 'WP_DEBUG_DISPLAY', false );
@ini_set( 'display_errors', 0 );

/* Add any custom values between this line and the "stop editing" line. */

/**
 * Plugin, tema, dan core hanya boleh berubah lewat git (deploy), bukan dari dashboard.
 * Mencegah penyerang yang berhasil login memasang plugin/file manager atau mengedit PHP.
 */
define( 'DISALLOW_FILE_EDIT', true );
define( 'DISALLOW_FILE_MODS', true );

/** Tulis file langsung (tanpa FTP) — wp-content dimiliki www-data (uid 33) di container. */
define( 'FS_METHOD', 'direct' );


/* That's all, stop editing! Happy publishing. */

/** Absolute path to the WordPress directory. */
if ( ! defined( 'ABSPATH' ) ) {
	define( 'ABSPATH', __DIR__ . '/' );
}

/** Sets up WordPress vars and included files. */
require_once ABSPATH . 'wp-settings.php';
