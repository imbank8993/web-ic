<?php
/**
 * Plugin Name: ICGowa — Pengaman Situs
 * Description: Mengunci daftar plugin aktif, membatasi siapa yang boleh menjadi administrator, memblokir XML-RPC & enumerasi user, serta mencatat peringatan keamanan.
 * Author: ICGowa
 * Version: 1.0.0
 *
 * Konfigurasi lewat .env (opsional tapi sangat disarankan):
 *   ICGOWA_ADMIN_EMAILS=email1@contoh.com,email2@contoh.com
 *     Hanya email ini yang boleh memegang role administrator. Admin lain
 *     (dibuat lewat SSO, dashboard, atau disisipkan langsung ke database)
 *     otomatis diturunkan menjadi editor dan dicatat sebagai peringatan.
 *     Jika kosong: hanya dicatat/diperingatkan, tidak diturunkan.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class ICGowa_Security {

	/** Plugin yang selalu aktif. Plugin lain di database diabaikan. */
	const PLUGINS = array(
		'elementor/elementor.php',
		'elementor-pro/elementor-pro.php',
		'jet-engine/jet-engine.php',
		'elementskit-lite/elementskit-lite.php',
		'header-footer-elementor/header-footer-elementor.php',
		'image-optimization/image-optimization.php',
		'pojo-accessibility/pojo-accessibility.php',
	);

	const ALERT_OPTION = 'icgowa_security_alerts';
	const AUDIT_TRANSIENT = 'icgowa_security_admin_audit';

	public static function init() {
		// 1. XML-RPC: tolak sebelum WordPress memproses apa pun.
		if ( defined( 'XMLRPC_REQUEST' ) && XMLRPC_REQUEST ) {
			status_header( 403 );
			exit( 'XML-RPC dinonaktifkan.' );
		}
		add_filter( 'xmlrpc_enabled', '__return_false' );

		// 2. Daftar plugin aktif dikunci (hanya berubah lewat git).
		add_filter( 'option_active_plugins', array( __CLASS__, 'locked_plugins' ), 1 );
		add_filter( 'pre_update_option_active_plugins', array( __CLASS__, 'block_plugin_change' ), 1, 2 );

		// 3. Batasi administrator.
		add_action( 'set_user_role', array( __CLASS__, 'on_role_change' ), 10, 1 );
		add_action( 'add_user_role', array( __CLASS__, 'on_role_change' ), 10, 1 );
		add_action( 'user_register', array( __CLASS__, 'on_role_change' ), 10, 1 );
		add_filter( 'user_has_cap', array( __CLASS__, 'strip_unlisted_admin_caps' ), 1, 4 );
		add_action( 'init', array( __CLASS__, 'periodic_admin_audit' ), 20 );

		// 4. Sembunyikan daftar user dari publik.
		add_filter( 'rest_endpoints', array( __CLASS__, 'hide_user_endpoints' ) );
		add_action( 'template_redirect', array( __CLASS__, 'block_author_enum' ), 1 );

		// 5. Tampilkan peringatan di dashboard.
		add_action( 'admin_notices', array( __CLASS__, 'render_alerts' ) );
		add_action( 'admin_post_icgowa_clear_alerts', array( __CLASS__, 'clear_alerts' ) );
	}

	/* ── Plugin ─────────────────────────────────────────────────────────── */

	public static function locked_plugins( $plugins ) {
		$locked = array();
		foreach ( self::PLUGINS as $plugin ) {
			if ( file_exists( WP_PLUGIN_DIR . '/' . $plugin ) ) {
				$locked[] = $plugin;
			}
		}
		return $locked;
	}

	public static function block_plugin_change( $new_value, $old_value ) {
		$new = is_array( $new_value ) ? $new_value : array();
		$unexpected = array_diff( $new, self::PLUGINS );
		if ( $unexpected ) {
			self::alert( 'Percobaan mengaktifkan plugin di luar daftar: ' . implode( ', ', $unexpected ) );
		}
		// Simpan selalu daftar resmi, apa pun yang diminta.
		return self::locked_plugins( array() );
	}

	/* ── Administrator ──────────────────────────────────────────────────── */

	private static function allowed_admin_emails() {
		$raw = getenv( 'ICGOWA_ADMIN_EMAILS' );
		if ( ! $raw ) {
			return array();
		}
		$emails = array_filter( array_map( 'trim', explode( ',', strtolower( $raw ) ) ) );
		return array_values( array_unique( $emails ) );
	}

	private static function is_allowed_admin( $user ) {
		$allowed = self::allowed_admin_emails();
		if ( ! $allowed ) {
			return true; // Mode peringatan saja.
		}
		return $user && in_array( strtolower( $user->user_email ), $allowed, true );
	}

	public static function on_role_change( $user_id ) {
		$user = get_userdata( $user_id );
		if ( ! $user || ! in_array( 'administrator', (array) $user->roles, true ) ) {
			return;
		}
		if ( self::is_allowed_admin( $user ) ) {
			if ( ! self::allowed_admin_emails() ) {
				self::alert( sprintf( 'Administrator baru/berubah: %s <%s> (ID %d). Isi ICGOWA_ADMIN_EMAILS di .env untuk membatasi.', $user->user_login, $user->user_email, $user->ID ) );
			}
			return;
		}
		self::demote( $user, 'ditetapkan sebagai administrator' );
	}

	private static function demote( $user, $reason ) {
		// Lepas hook sementara agar set_role() tidak memicu pemeriksaan berulang.
		remove_action( 'set_user_role', array( __CLASS__, 'on_role_change' ), 10 );
		$user->set_role( 'editor' );
		add_action( 'set_user_role', array( __CLASS__, 'on_role_change' ), 10, 1 );
		if ( class_exists( 'WP_Session_Tokens' ) ) {
			WP_Session_Tokens::get_instance( $user->ID )->destroy_all();
		}
		self::alert( sprintf( 'Admin tidak terdaftar diturunkan ke editor: %s <%s> (ID %d) — %s.', $user->user_login, $user->user_email, $user->ID, $reason ) );
	}

	/**
	 * Admin yang disisipkan langsung lewat database tidak memicu hook apa pun,
	 * jadi hak administratornya dicabut saat ia mencoba memakai hak tersebut.
	 */
	public static function strip_unlisted_admin_caps( $allcaps, $caps, $args, $user ) {
		if ( ! self::allowed_admin_emails() || ! ( $user instanceof WP_User ) ) {
			return $allcaps;
		}
		if ( in_array( 'administrator', (array) $user->roles, true ) && ! self::is_allowed_admin( $user ) ) {
			$editor = get_role( 'editor' );
			return $editor ? $editor->capabilities : array( 'read' => true );
		}
		return $allcaps;
	}

	/** Pemeriksaan berkala (maks. 1x per 10 menit) terhadap seluruh admin. */
	public static function periodic_admin_audit() {
		if ( get_transient( self::AUDIT_TRANSIENT ) ) {
			return;
		}
		set_transient( self::AUDIT_TRANSIENT, 1, 10 * MINUTE_IN_SECONDS );

		$admins = get_users( array( 'role' => 'administrator', 'number' => 200 ) );
		$known  = get_option( 'icgowa_known_admin_ids', array() );
		$ids    = array();

		foreach ( $admins as $admin ) {
			if ( ! self::is_allowed_admin( $admin ) ) {
				self::demote( $admin, 'ditemukan saat audit berkala' );
				continue;
			}
			$ids[] = (int) $admin->ID;
			if ( $known && ! in_array( (int) $admin->ID, $known, true ) ) {
				self::alert( sprintf( 'Administrator baru terdeteksi: %s <%s> (ID %d).', $admin->user_login, $admin->user_email, $admin->ID ) );
			}
		}
		update_option( 'icgowa_known_admin_ids', $ids, false );
	}

	/* ── Enumerasi user ─────────────────────────────────────────────────── */

	public static function hide_user_endpoints( $endpoints ) {
		if ( is_user_logged_in() ) {
			return $endpoints;
		}
		foreach ( array_keys( $endpoints ) as $route ) {
			if ( 0 === strpos( $route, '/wp/v2/users' ) ) {
				unset( $endpoints[ $route ] );
			}
		}
		return $endpoints;
	}

	public static function block_author_enum() {
		if ( ! is_user_logged_in() && isset( $_GET['author'] ) ) {
			wp_safe_redirect( home_url( '/' ), 301 );
			exit;
		}
	}

	/* ── Peringatan ─────────────────────────────────────────────────────── */

	private static function alert( $message ) {
		$message = wp_strip_all_tags( $message );
		error_log( '[ICGowa Security] ' . $message );

		$alerts   = get_option( self::ALERT_OPTION, array() );
		$alerts[] = array( 'time' => current_time( 'mysql' ), 'msg' => $message );
		update_option( self::ALERT_OPTION, array_slice( $alerts, -50 ), false );

		$to = get_option( 'admin_email' );
		if ( $to && function_exists( 'wp_mail' ) ) {
			// Gagal kirim (mis. SMTP belum diatur) tidak boleh mengganggu situs.
			@wp_mail( $to, '[icgowa.sch.id] Peringatan keamanan', $message );
		}
	}

	public static function render_alerts() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
		$alerts = get_option( self::ALERT_OPTION, array() );
		if ( ! $alerts ) {
			return;
		}
		$url = wp_nonce_url( admin_url( 'admin-post.php?action=icgowa_clear_alerts' ), 'icgowa_clear_alerts' );
		echo '<div class="notice notice-error"><p><strong>Peringatan keamanan ICGowa:</strong></p><ul style="list-style:disc;margin-left:20px">';
		foreach ( array_slice( array_reverse( $alerts ), 0, 10 ) as $a ) {
			printf( '<li>%s — %s</li>', esc_html( $a['time'] ), esc_html( $a['msg'] ) );
		}
		printf( '</ul><p><a href="%s">Tandai sudah dibaca</a></p></div>', esc_url( $url ) );
	}

	public static function clear_alerts() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( 'Tidak diizinkan.' );
		}
		check_admin_referer( 'icgowa_clear_alerts' );
		delete_option( self::ALERT_OPTION );
		wp_safe_redirect( admin_url() );
		exit;
	}
}

ICGowa_Security::init();
