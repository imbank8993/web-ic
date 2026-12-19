<?php
/**
 * Plugin Name: ICGowa — Pengaman Situs
 * Description: Mengunci daftar plugin aktif, membatasi siapa yang boleh menjadi administrator, memblokir XML-RPC & enumerasi user, serta mencatat peringatan keamanan.
 * Author: ICGowa
 * Version: 1.1.0
 *
 * Administrator dari SSO ACCA (role superadmin/admin) otomatis dipercaya.
 * Admin yang muncul dari jalur lain (mis. disisipkan langsung ke database)
 * diturunkan menjadi editor. Konfigurasi opsional di .env:
 *   ICGOWA_TRUST_EXISTING_ADMINS=1   Percayai admin yang sudah ada saat ini
 *                                    (nyalakan sekali, lalu hapus lagi).
 *   ICGOWA_ADMIN_EMAILS=a@x.com,...  Email yang selalu dipercaya sebagai admin.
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
	/*
	 * Admin TEPERCAYA bila salah satu terpenuhi:
	 *   1. Masuk lewat SSO ACCA yang sah (role superadmin/admin) — ditandai otomatis.
	 *   2. Dijadikan admin oleh admin tepercaya lewat dashboard.
	 *   3. Emailnya ada di ICGOWA_ADMIN_EMAILS (.env), opsional.
	 *   4. Sudah admin saat ICGOWA_TRUST_EXISTING_ADMINS=1 (.env) aktif — sekali saja.
	 * Tanda kepercayaan = HMAC dengan kunci rahasia dari .env (AUTH_KEY), jadi akun
	 * yang disisipkan langsung ke database tidak bisa memalsukannya.
	 *
	 * Penegakan aktif setelah ada minimal satu admin tepercaya (atau daftar email
	 * diisi). Sebelum itu hanya peringatan, supaya tidak ada yang terkunci.
	 */

	const SIG_META = 'icgowa_admin_sig';

	/** True selama permintaan SSO ACCA yang sudah lolos verifikasi secret. */
	private static $sso_trusted_request = false;

	private static $trust_cache = array();

	public static function begin_trusted_sso() {
		self::$sso_trusted_request = true;
	}

	public static function end_trusted_sso() {
		self::$sso_trusted_request = false;
	}

	private static function signature( $user ) {
		$key = ( defined( 'AUTH_KEY' ) ? AUTH_KEY : '' ) . ( defined( 'SECURE_AUTH_SALT' ) ? SECURE_AUTH_SALT : '' );
		return hash_hmac( 'sha256', 'admin|' . (int) $user->ID . '|' . strtolower( $user->user_email ), $key );
	}

	public static function trust( $user, $source ) {
		$user = $user instanceof WP_User ? $user : get_userdata( $user );
		if ( ! $user ) {
			return;
		}
		update_user_meta( $user->ID, self::SIG_META, self::signature( $user ) );
		self::$trust_cache[ $user->ID ] = true;
		if ( 'sso' !== $source ) {
			self::alert( sprintf( 'Admin ditandai tepercaya (%s): %s <%s> (ID %d).', $source, $user->user_login, $user->user_email, $user->ID ) );
		}
	}

	private static function allowed_admin_emails() {
		$raw = getenv( 'ICGOWA_ADMIN_EMAILS' );
		if ( ! $raw ) {
			return array();
		}
		$emails = array_filter( array_map( 'trim', explode( ',', strtolower( $raw ) ) ) );
		return array_values( array_unique( $emails ) );
	}

	private static function is_trusted_admin( $user ) {
		if ( ! $user ) {
			return false;
		}
		if ( isset( self::$trust_cache[ $user->ID ] ) ) {
			return self::$trust_cache[ $user->ID ];
		}
		$sig     = get_user_meta( $user->ID, self::SIG_META, true );
		$trusted = ( is_string( $sig ) && '' !== $sig && hash_equals( self::signature( $user ), $sig ) )
			|| in_array( strtolower( $user->user_email ), self::allowed_admin_emails(), true );
		return self::$trust_cache[ $user->ID ] = $trusted;
	}

	/** Penegakan aktif bila sudah ada admin tepercaya atau daftar email diisi. */
	private static function enforcing() {
		static $on = null;
		if ( null !== $on ) {
			return $on;
		}
		if ( self::allowed_admin_emails() ) {
			return $on = true;
		}
		global $wpdb;
		$on = (bool) $wpdb->get_var( $wpdb->prepare( "SELECT 1 FROM {$wpdb->usermeta} WHERE meta_key = %s LIMIT 1", self::SIG_META ) );
		return $on;
	}

	public static function on_role_change( $user_id ) {
		$user = get_userdata( $user_id );
		if ( ! $user || ! in_array( 'administrator', (array) $user->roles, true ) ) {
			return;
		}
		if ( self::$sso_trusted_request ) {
			self::trust( $user, 'sso' );
			return;
		}
		$actor = wp_get_current_user();
		if ( $actor && $actor->ID && $actor->ID !== $user->ID
			&& in_array( 'administrator', (array) $actor->roles, true ) && self::is_trusted_admin( $actor ) ) {
			self::trust( $user, 'dijadikan admin oleh ' . $actor->user_login );
			return;
		}
		if ( self::is_trusted_admin( $user ) ) {
			return;
		}
		if ( self::enforcing() ) {
			self::demote( $user, 'menjadi administrator di luar SSO ACCA' );
		} else {
			self::alert( sprintf( 'Administrator baru di luar SSO ACCA: %s <%s> (ID %d). Periksa!', $user->user_login, $user->user_email, $user->ID ) );
		}
	}

	private static function demote( $user, $reason ) {
		// Lepas hook sementara agar set_role() tidak memicu pemeriksaan berulang.
		remove_action( 'set_user_role', array( __CLASS__, 'on_role_change' ), 10 );
		$user->set_role( 'editor' );
		add_action( 'set_user_role', array( __CLASS__, 'on_role_change' ), 10, 1 );
		delete_user_meta( $user->ID, self::SIG_META );
		self::$trust_cache[ $user->ID ] = false;
		if ( class_exists( 'WP_Session_Tokens' ) ) {
			WP_Session_Tokens::get_instance( $user->ID )->destroy_all();
		}
		self::alert( sprintf( 'Admin tidak tepercaya diturunkan ke editor: %s <%s> (ID %d) — %s.', $user->user_login, $user->user_email, $user->ID, $reason ) );
	}

	/**
	 * Admin yang disisipkan langsung lewat database tidak memicu hook apa pun,
	 * jadi hak administratornya dicabut saat ia mencoba memakai hak tersebut.
	 */
	public static function strip_unlisted_admin_caps( $allcaps, $caps, $args, $user ) {
		if ( ! ( $user instanceof WP_User ) || ! in_array( 'administrator', (array) $user->roles, true ) ) {
			return $allcaps;
		}
		if ( self::is_trusted_admin( $user ) || ! self::enforcing() ) {
			return $allcaps;
		}
		$editor = get_role( 'editor' );
		return $editor ? $editor->capabilities : array( 'read' => true );
	}

	/** Pemeriksaan berkala (maks. 1x per 10 menit) terhadap seluruh admin. */
	public static function periodic_admin_audit() {
		$bootstrap = '1' === getenv( 'ICGOWA_TRUST_EXISTING_ADMINS' );
		if ( ! $bootstrap && get_transient( self::AUDIT_TRANSIENT ) ) {
			return;
		}
		set_transient( self::AUDIT_TRANSIENT, 1, 10 * MINUTE_IN_SECONDS );

		$admins = get_users( array( 'role' => 'administrator', 'number' => 200 ) );
		foreach ( $admins as $admin ) {
			if ( self::is_trusted_admin( $admin ) ) {
				continue;
			}
			if ( $bootstrap ) {
				self::trust( $admin, 'ICGOWA_TRUST_EXISTING_ADMINS' );
			} elseif ( self::enforcing() ) {
				self::demote( $admin, 'ditemukan saat audit berkala' );
			} elseif ( ! get_user_meta( $admin->ID, 'icgowa_admin_warned', true ) ) {
				update_user_meta( $admin->ID, 'icgowa_admin_warned', 1 );
				self::alert( sprintf( 'Admin belum tepercaya: %s <%s> (ID %d). Login lewat SSO ACCA atau set ICGOWA_TRUST_EXISTING_ADMINS=1 sekali.', $admin->user_login, $admin->user_email, $admin->ID ) );
			}
		}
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
