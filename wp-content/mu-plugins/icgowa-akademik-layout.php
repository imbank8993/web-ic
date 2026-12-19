<?php
/**
 * Plugin Name: ICGowa — Laman Bidang Akademik & Wakamad Akademik dari Masa ke Masa
 * Description: Menu "Akademik" diarahkan ke laman /bidang-/akademik/ (bukan langsung ke portal),
 *              lalu laman itu menjelaskan apa itu bidang Akademik di MAN Insan Cendekia Gowa,
 *              padanannya dengan "Kurikulum" di sekolah lain, layanan digitalnya, dan profil
 *              Wakil Kepala Madrasah Bidang Akademik dari periode ke periode.
 * Author: ICGowa
 * Version: 1.0.0
 *
 * Foto profil: unggah ke wp-content/uploads/akademik/<slug>.(jpg|jpeg|png|webp)
 * dengan slug: muhammad-ilham, dahnial, imran. Selama foto belum ada, kartu menampilkan inisial.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'ICGOWA_AKADEMIK_PORTAL_URL', 'https://akademik.icgowa.sch.id' );
define( 'ICGOWA_AKADEMIK_PAGE_PATH', 'bidang-/akademik' );
define( 'ICGOWA_AKADEMIK_PAGE_ID', 437 );
/* Widget text-editor utama di laman Akademik (Elementor). */
define( 'ICGOWA_AKADEMIK_WIDGET_ID', '2d67b7d' );

/**
 * 1. Deteksi request laman /bidang-/akademik/
 */
function icgowa_is_akademik_request() {
	if ( is_admin() ) {
		return false;
	}
	if ( is_page( ICGOWA_AKADEMIK_PAGE_ID ) ) {
		return true;
	}
	if ( isset( $_SERVER['REQUEST_URI'] ) ) {
		$path = trim( (string) parse_url( $_SERVER['REQUEST_URI'], PHP_URL_PATH ), '/' );
		if ( ICGOWA_AKADEMIK_PAGE_PATH === $path ) {
			return true;
		}
	}
	return false;
}

/**
 * 2. Menu "Akademik" diarahkan ke laman penjelasan, bukan langsung ke portal.
 *    Portal tetap tersedia lewat tombol di laman tersebut.
 */
add_filter( 'nav_menu_link_attributes', function ( $atts ) {
	if ( empty( $atts['href'] ) ) {
		return $atts;
	}
	$host = parse_url( $atts['href'], PHP_URL_HOST );
	$path = trim( (string) parse_url( $atts['href'], PHP_URL_PATH ), '/' );
	if ( 'akademik.icgowa.sch.id' === $host && '' === $path ) {
		$atts['href'] = home_url( '/' . ICGOWA_AKADEMIK_PAGE_PATH . '/' );
		unset( $atts['target'] );
	}
	return $atts;
}, 20 );

/**
 * 3. Data Wakamad Bidang Akademik dari masa ke masa.
 *    Nama lengkap mengikuti data guru ACCA.
 */
function icgowa_akademik_leaders() {
	$leaders = array(
		array(
			'slug'    => 'muhammad-ilham',
			'name'    => 'H. Muhammad Ilham, S.Si., Gr., M.P.Fis.',
			'period'  => '2018 – 2020',
			'current' => false,
			'desc'    => 'Merintis tata kelola akademik pada masa awal madrasah, termasuk penyusunan kurikulum, jadwal pelajaran, dan sistem penilaian yang menjadi pijakan bagi periode berikutnya.',
		),
		array(
			'slug'    => 'dahnial',
			'name'    => 'Dr. Dahnial, S.Pd. Gr., M.Si.',
			'period'  => '2020 – 2025',
			'current' => false,
			'desc'    => 'Mengawal layanan akademik melewati masa pembelajaran jarak jauh hingga penerapan Kurikulum Merdeka, serta menjaga mutu pembelajaran dan pembinaan prestasi peserta didik.',
		),
		array(
			'slug'    => 'imran',
			'name'    => 'Imran, S.Si.',
			'period'  => '2025 – 2027',
			'current' => true,
			'desc'    => 'Melanjutkan penguatan mutu pembelajaran dengan mendorong layanan akademik berbasis digital, seperti jurnal pembelajaran, laporan guru piket, dan rapor digital yang terintegrasi.',
		),
	);

	return apply_filters( 'icgowa_akademik_leaders', $leaders );
}

/**
 * Cari foto profil di uploads/akademik/<slug>.<ext>. Mengembalikan URL atau ''.
 */
function icgowa_akademik_photo_url( $slug ) {
	$dir = WP_CONTENT_DIR . '/uploads/akademik/';
	foreach ( array( 'jpg', 'jpeg', 'png', 'webp' ) as $ext ) {
		$file = $dir . $slug . '.' . $ext;
		if ( is_file( $file ) ) {
			return content_url( '/uploads/akademik/' . $slug . '.' . $ext ) . '?v=' . filemtime( $file );
		}
	}
	return '';
}

/**
 * Inisial untuk kartu tanpa foto: buang gelar, ambil huruf depan maks. 2 kata.
 */
function icgowa_akademik_initials( $name ) {
	$base  = preg_replace( '/^(Dr|Drs|Dra|Prof|H|Hj|Ir)\.\s*/i', '', trim( explode( ',', $name )[0] ) );
	$words = preg_split( '/\s+/', $base );
	$init  = '';
	foreach ( array_slice( $words, 0, 2 ) as $w ) {
		$init .= mb_strtoupper( mb_substr( $w, 0, 1 ) );
	}
	return $init;
}

/**
 * 4. CSS laman Akademik (selaras dengan laman Sejarah: nuansa biru).
 */
add_action( 'wp_enqueue_scripts', function () {
	if ( ! icgowa_is_akademik_request() ) {
		return;
	}

	$handle = 'icgowa-akademik';
	wp_register_style( $handle, false, array(), '1.0.0' );
	wp_enqueue_style( $handle );

	$css = <<<'CSS'
.icgowa-ak {
	max-width: 1140px;
	margin: 0 auto;
	padding: 1rem 1rem 4rem;
	color: #334155;
	font-family: "Poppins", "Helvetica Neue", sans-serif;
}
.icgowa-ak p { line-height: 1.8; }

.icgowa-ak-intro {
	text-align: center;
	max-width: 820px;
	margin: 0 auto 3rem;
}
.icgowa-ak-intro h2 {
	font-size: 2rem;
	font-weight: 700;
	color: #0f172a;
	line-height: 1.35;
	margin: 0 0 1rem;
}
.icgowa-ak-intro p {
	font-size: 1.02rem;
	color: #475569;
	margin: 0;
}

/* Kotak "Akademik = Kurikulum" */
.icgowa-ak-equal {
	background: linear-gradient(135deg, #0a2540 0%, #0f3963 100%);
	color: #e2e8f0;
	border-radius: 20px;
	padding: 2rem 2.25rem;
	margin-bottom: 3.5rem;
	display: grid;
	grid-template-columns: auto 1fr;
	gap: 1.75rem;
	align-items: center;
	box-shadow: 0 12px 30px rgba(10, 37, 64, 0.25);
}
.icgowa-ak-equal-badge {
	display: flex;
	align-items: center;
	gap: 0.6rem;
	font-weight: 700;
	font-size: 1rem;
	white-space: nowrap;
}
.icgowa-ak-equal-badge span {
	background: rgba(56, 189, 248, 0.15);
	border: 1.5px solid #38bdf8;
	color: #ffffff;
	padding: 0.45rem 0.9rem;
	border-radius: 10px;
}
.icgowa-ak-equal-badge b { color: #38bdf8; font-size: 1.3rem; }
.icgowa-ak-equal h3 {
	color: #38bdf8;
	font-size: 1.1rem;
	font-weight: 600;
	margin: 0 0 0.4rem;
}
.icgowa-ak-equal p { margin: 0; font-size: 0.96rem; color: #e2e8f0; }

/* Judul seksi */
.icgowa-ak-head { text-align: center; margin: 0 0 2rem; }
.icgowa-ak-tag {
	display: block;
	font-size: 0.8rem;
	font-weight: 700;
	color: #1d4ed8;
	text-transform: uppercase;
	letter-spacing: 0.1em;
	margin-bottom: 0.45rem;
}
.icgowa-ak-head h2 {
	font-size: 1.75rem;
	font-weight: 700;
	color: #0f172a;
	margin: 0 0 0.6rem;
}
.icgowa-ak-head p {
	font-size: 0.96rem;
	color: #64748b;
	max-width: 680px;
	margin: 0 auto;
}

/* Kartu ruang lingkup */
.icgowa-ak-grid {
	display: grid;
	grid-template-columns: repeat(3, 1fr);
	gap: 1.25rem;
	margin-bottom: 4rem;
}
.icgowa-ak-card {
	background: #ffffff;
	border: 1px solid #e2e8f0;
	border-radius: 16px;
	padding: 1.5rem;
	box-shadow: 0 4px 20px -2px rgba(15, 23, 42, 0.05);
	transition: transform 0.3s ease, box-shadow 0.3s ease, border-color 0.3s ease;
}
.icgowa-ak-card:hover {
	transform: translateY(-4px);
	box-shadow: 0 12px 28px -4px rgba(15, 23, 42, 0.1);
	border-color: #93c5fd;
}
.icgowa-ak-icon {
	width: 44px;
	height: 44px;
	border-radius: 12px;
	background: #eff6ff;
	color: #1d4ed8;
	display: flex;
	align-items: center;
	justify-content: center;
	margin-bottom: 0.9rem;
}
.icgowa-ak-icon svg { width: 24px; height: 24px; }
.icgowa-ak-card h3 {
	font-size: 1.05rem;
	font-weight: 700;
	color: #0f172a;
	margin: 0 0 0.5rem;
}
.icgowa-ak-card p { font-size: 0.9rem; color: #475569; margin: 0; line-height: 1.7; }

/* Layanan digital */
.icgowa-ak-links {
	display: grid;
	grid-template-columns: repeat(3, 1fr);
	gap: 1rem;
	margin-bottom: 4.5rem;
}
.icgowa-ak-link {
	display: flex;
	align-items: center;
	justify-content: space-between;
	gap: 0.75rem;
	padding: 1rem 1.2rem;
	border-radius: 14px;
	border: 1px solid #bfdbfe;
	background: #f8fbff;
	color: #0f172a !important;
	text-decoration: none !important;
	font-weight: 600;
	font-size: 0.95rem;
	transition: all 0.25s ease;
}
.icgowa-ak-link small { display: block; font-weight: 400; color: #64748b; font-size: 0.8rem; margin-top: 0.15rem; }
.icgowa-ak-link:hover { background: #1d4ed8; border-color: #1d4ed8; color: #ffffff !important; }
.icgowa-ak-link:hover small { color: #dbeafe; }
.icgowa-ak-link.is-primary { background: #1d4ed8; border-color: #1d4ed8; color: #ffffff !important; }
.icgowa-ak-link.is-primary small { color: #dbeafe; }
.icgowa-ak-link.is-primary:hover { background: #0a2540; border-color: #0a2540; }
.icgowa-ak-link span.arrow { font-size: 1.2rem; line-height: 1; }

/* Wakamad dari masa ke masa */
.icgowa-ak-leaders {
	padding-top: 3.5rem;
	border-top: 1px dashed #cbd5e1;
}
.icgowa-ak-leader-grid {
	display: grid;
	grid-template-columns: repeat(3, 1fr);
	gap: 2rem;
}
.icgowa-ak-leader {
	background: #ffffff;
	border-radius: 20px;
	border: 1px solid #e2e8f0;
	overflow: hidden;
	box-shadow: 0 10px 25px -5px rgba(15, 23, 42, 0.06);
	transition: transform 0.35s cubic-bezier(0.16, 1, 0.3, 1), box-shadow 0.35s ease, border-color 0.35s ease;
	display: flex;
	flex-direction: column;
}
.icgowa-ak-leader:hover {
	transform: translateY(-8px);
	box-shadow: 0 20px 35px -8px rgba(15, 23, 42, 0.12);
	border-color: #2563eb;
}
.icgowa-ak-leader.is-current { border-color: #38bdf8; }
.icgowa-ak-media {
	position: relative;
	padding-top: 110%;
	overflow: hidden;
	background: linear-gradient(135deg, #0a2540 0%, #1e3a8a 100%);
}
.icgowa-ak-media img {
	position: absolute;
	inset: 0;
	width: 100%;
	height: 100%;
	object-fit: cover;
	object-position: top center;
	transition: transform 0.5s cubic-bezier(0.16, 1, 0.3, 1);
}
.icgowa-ak-leader:hover .icgowa-ak-media img { transform: scale(1.05); }
.icgowa-ak-initials {
	position: absolute;
	inset: 0;
	display: flex;
	align-items: center;
	justify-content: center;
}
.icgowa-ak-initials span {
	width: 120px;
	height: 120px;
	border-radius: 50%;
	border: 3px solid rgba(56, 189, 248, 0.6);
	background: rgba(255, 255, 255, 0.08);
	color: #ffffff;
	font-size: 2.6rem;
	font-weight: 700;
	letter-spacing: 0.04em;
	display: flex;
	align-items: center;
	justify-content: center;
}
.icgowa-ak-pill {
	position: absolute;
	bottom: 12px;
	left: 14px;
	right: 14px;
	background: rgba(15, 23, 42, 0.88);
	-webkit-backdrop-filter: blur(8px);
	backdrop-filter: blur(8px);
	color: #ffffff;
	padding: 0.45rem 0.85rem;
	border-radius: 10px;
	font-size: 0.78rem;
	font-weight: 600;
	display: flex;
	align-items: center;
	justify-content: space-between;
	border: 1px solid rgba(255, 255, 255, 0.15);
}
.icgowa-ak-leader.is-current .icgowa-ak-pill { border-color: rgba(56, 189, 248, 0.6); }
.icgowa-ak-dot {
	width: 8px;
	height: 8px;
	border-radius: 50%;
	background: #94a3b8;
}
.icgowa-ak-leader.is-current .icgowa-ak-dot { background: #38bdf8; box-shadow: 0 0 8px #38bdf8; }
.icgowa-ak-info { padding: 1.5rem 1.4rem; flex-grow: 1; display: flex; flex-direction: column; }
.icgowa-ak-role {
	font-size: 0.76rem;
	font-weight: 700;
	text-transform: uppercase;
	letter-spacing: 0.08em;
	color: #1d4ed8;
	margin-bottom: 0.4rem;
}
.icgowa-ak-name {
	font-size: 1.12rem;
	font-weight: 700;
	color: #0f172a;
	margin: 0 0 0.8rem;
	line-height: 1.4;
}
.icgowa-ak-desc { font-size: 0.88rem; color: #64748b; line-height: 1.65; margin: 0; }

/* icgowa-typography.php memaksa warna abu & rata kiri-kanan (!important) pada p/li/span
   di widget text-editor. Kelas ganda menaikkan spesifisitas agar warna & perataan laman ini menang. */
.icgowa-ak.icgowa-ak.icgowa-ak p,
.icgowa-ak.icgowa-ak.icgowa-ak li,
.icgowa-ak.icgowa-ak.icgowa-ak span { text-align: left !important; }
.icgowa-ak.icgowa-ak .icgowa-ak-intro p,
.icgowa-ak.icgowa-ak .icgowa-ak-head p { text-align: center !important; }
.icgowa-ak.icgowa-ak .icgowa-ak-intro p { color: #475569 !important; }
.icgowa-ak.icgowa-ak .icgowa-ak-head p { color: #64748b !important; }
.icgowa-ak.icgowa-ak .icgowa-ak-card p { color: #475569 !important; }
.icgowa-ak.icgowa-ak .icgowa-ak-desc { color: #64748b !important; }
.icgowa-ak.icgowa-ak .icgowa-ak-equal h3 { color: #38bdf8 !important; }
.icgowa-ak.icgowa-ak .icgowa-ak-equal p { color: #e2e8f0 !important; }
.icgowa-ak.icgowa-ak .icgowa-ak-equal strong { color: #ffffff !important; }
.icgowa-ak.icgowa-ak .icgowa-ak-equal-badge span,
.icgowa-ak.icgowa-ak .icgowa-ak-initials span,
.icgowa-ak.icgowa-ak .icgowa-ak-pill,
.icgowa-ak.icgowa-ak .icgowa-ak-pill span { color: #ffffff !important; }
.icgowa-ak.icgowa-ak .icgowa-ak-initials span { text-align: center !important; }
.icgowa-ak.icgowa-ak .icgowa-ak-link span,
.icgowa-ak.icgowa-ak .icgowa-ak-link small { color: inherit !important; }
.icgowa-ak.icgowa-ak .icgowa-ak-link small { opacity: 0.75; }
.icgowa-ak.icgowa-ak span.icgowa-ak-tag { color: #1d4ed8 !important; text-align: center !important; }
.icgowa-ak.icgowa-ak .icgowa-ak-intro p { font-size: 1.02rem; }
.icgowa-ak.icgowa-ak .icgowa-ak-head p,
.icgowa-ak.icgowa-ak .icgowa-ak-equal p { font-size: 0.96rem; line-height: 1.75; }
.icgowa-ak.icgowa-ak .icgowa-ak-card p { font-size: 0.9rem; line-height: 1.7; }
.icgowa-ak.icgowa-ak .icgowa-ak-desc { font-size: 0.88rem; line-height: 1.65; }
.icgowa-ak.icgowa-ak .icgowa-ak-equal h3 { margin: 0 0 0.4rem; font-size: 1.1rem; }
.icgowa-ak.icgowa-ak .icgowa-ak-card h3,
.icgowa-ak.icgowa-ak .icgowa-ak-name { margin-top: 0; }
.icgowa-ak.icgowa-ak .icgowa-ak-head h2,
.icgowa-ak.icgowa-ak .icgowa-ak-intro h2 { margin-top: 0; }

@media (max-width: 768px) {
	.icgowa-ak.icgowa-ak .icgowa-ak-equal p,
	.icgowa-ak.icgowa-ak .icgowa-ak-equal h3 { text-align: center !important; }
}

@media (max-width: 991px) {
	.icgowa-ak-grid, .icgowa-ak-links { grid-template-columns: repeat(2, 1fr); }
	.icgowa-ak-leader-grid { grid-template-columns: repeat(2, 1fr); }
}
@media (max-width: 768px) {
	.icgowa-ak-intro h2 { font-size: 1.6rem; }
	.icgowa-ak-equal { grid-template-columns: 1fr; text-align: center; padding: 1.75rem 1.25rem; gap: 1rem; }
	.icgowa-ak-equal-badge { justify-content: center; }
	.icgowa-ak-grid, .icgowa-ak-links { grid-template-columns: 1fr; }
	.icgowa-ak-leader-grid { grid-template-columns: 1fr; max-width: 380px; margin: 0 auto; }
}
CSS;

	wp_add_inline_style( $handle, $css );
} );

/**
 * 5. Ganti isi widget text-editor laman Akademik (teks lama salinan dari madrasah lain).
 */
add_filter( 'elementor/widget/render_content', function ( $content, $widget ) {
	if ( ! icgowa_is_akademik_request() ) {
		return $content;
	}
	if ( method_exists( $widget, 'get_id' ) && ICGOWA_AKADEMIK_WIDGET_ID === $widget->get_id() ) {
		return icgowa_get_akademik_page_html();
	}
	return $content;
}, 99, 2 );

/* Fallback bila laman tidak dirender lewat Elementor. */
add_filter( 'the_content', function ( $content ) {
	if ( ! icgowa_is_akademik_request() || ! in_the_loop() || ! is_main_query() ) {
		return $content;
	}
	if ( 'builder' === get_post_meta( get_the_ID(), '_elementor_edit_mode', true ) ) {
		return $content;
	}
	return icgowa_get_akademik_page_html();
}, 99 );

/**
 * 6. Template HTML laman Akademik.
 */
function icgowa_get_akademik_page_html() {
	$icon = array(
		'kurikulum' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M4 19.5A2.5 2.5 0 0 1 6.5 17H20"/><path d="M6.5 2H20v20H6.5A2.5 2.5 0 0 1 4 19.5v-15A2.5 2.5 0 0 1 6.5 2z"/></svg>',
		'jadwal'    => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="4" width="18" height="18" rx="2"/><path d="M16 2v4M8 2v4M3 10h18"/></svg>',
		'belajar'   => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M22 10 12 5 2 10l10 5 10-5z"/><path d="M6 12v5c3 2 9 2 12 0v-5"/></svg>',
		'nilai'     => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M9 11l3 3L22 4"/><path d="M21 12v7a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11"/></svg>',
		'prestasi'  => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="8" r="6"/><path d="M15.5 13.5 17 22l-5-3-5 3 1.5-8.5"/></svg>',
		'digital'   => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="2" y="3" width="20" height="14" rx="2"/><path d="M8 21h8M12 17v4"/></svg>',
	);

	$scope = array(
		array( 'kurikulum', 'Pengembangan Kurikulum', 'Menyusun dan meninjau Kurikulum Operasional Madrasah, struktur mata pelajaran, serta muatan khas Insan Cendekia yang memadukan sains, teknologi, dan nilai keislaman.' ),
		array( 'jadwal', 'Jadwal & Tugas Mengajar', 'Mengatur kalender akademik, jadwal pelajaran, pembagian tugas mengajar guru, serta guru piket agar kegiatan belajar berjalan tertib setiap hari.' ),
		array( 'belajar', 'Mutu Pembelajaran', 'Mendampingi guru dalam perencanaan dan pelaksanaan pembelajaran, termasuk supervisi kelas dan pencatatan jurnal pembelajaran.' ),
		array( 'nilai', 'Penilaian & Rapor', 'Mengelola asesmen harian, penilaian tengah dan akhir semester, ujian madrasah, hingga penerbitan rapor melalui Rapor Digital Madrasah.' ),
		array( 'prestasi', 'Pembinaan Prestasi', 'Bersama bidang lain memfasilitasi pembinaan olimpiade sains, riset, dan persiapan peserta didik menuju perguruan tinggi.' ),
		array( 'digital', 'Layanan Akademik Digital', 'Menyediakan informasi dan layanan akademik secara daring sehingga guru, peserta didik, dan orang tua dapat mengaksesnya kapan saja.' ),
	);

	$links = array(
		array( ICGOWA_AKADEMIK_PORTAL_URL, 'Portal Akademik', 'akademik.icgowa.sch.id', true ),
		array( home_url( '/informasi-akademik/' ), 'Informasi Akademik', 'Pengumuman & kalender', false ),
		array( home_url( '/jurnal-pembelajaran/' ), 'Jurnal Pembelajaran', 'Catatan kegiatan belajar', false ),
		array( home_url( '/form-piket/' ), 'Laporan Guru Piket', 'Laporan harian piket', false ),
		array( 'https://rdm.icgowa.sch.id/', 'Rapor Digital Madrasah', 'rdm.icgowa.sch.id', false ),
		array( home_url( '/acca/' ), 'ACCA', 'Academic Center & Access', false ),
	);

	ob_start();
	?>
	<div class="icgowa-ak">
		<div class="icgowa-ak-intro">
			<h2>Bidang Akademik MAN Insan Cendekia Gowa</h2>
			<p>
				Bidang Akademik adalah unsur pimpinan madrasah yang dipimpin oleh Wakil Kepala Madrasah Bidang Akademik.
				Bidang ini bertanggung jawab atas seluruh urusan belajar-mengajar: mulai dari kurikulum, jadwal pelajaran,
				mutu pembelajaran di kelas, hingga penilaian dan rapor peserta didik.
			</p>
		</div>

		<div class="icgowa-ak-equal">
			<div class="icgowa-ak-equal-badge"><span>Akademik</span><b>=</b><span>Kurikulum</span></div>
			<div>
				<h3>Sama tugasnya, beda sebutan</h3>
				<p>
					Di banyak sekolah lain, bidang ini dikenal dengan nama <strong>Kurikulum</strong> (Wakil Kepala Sekolah Bidang Kurikulum).
					Di MAN Insan Cendekia Gowa digunakan sebutan <strong>Akademik</strong> karena cakupannya bukan hanya dokumen kurikulum,
					tetapi juga seluruh layanan pembelajaran, penilaian, dan pembinaan prestasi akademik peserta didik di lingkungan madrasah berasrama.
				</p>
			</div>
		</div>

		<div class="icgowa-ak-head">
			<span class="icgowa-ak-tag">Ruang Lingkup</span>
			<h2>Akademik di MAN IC Gowa</h2>
			<p>Sebagai madrasah unggulan berasrama, pembelajaran di MAN IC Gowa dirancang terpadu antara kelas, laboratorium, dan kehidupan asrama.</p>
		</div>
		<div class="icgowa-ak-grid">
			<?php foreach ( $scope as $item ) : ?>
				<div class="icgowa-ak-card">
					<div class="icgowa-ak-icon"><?php echo $icon[ $item[0] ]; // SVG statis. ?></div>
					<h3><?php echo esc_html( $item[1] ); ?></h3>
					<p><?php echo esc_html( $item[2] ); ?></p>
				</div>
			<?php endforeach; ?>
		</div>

		<div class="icgowa-ak-head">
			<span class="icgowa-ak-tag">Layanan</span>
			<h2>Layanan Akademik Digital</h2>
			<p>Akses cepat ke sistem dan informasi yang dikelola Bidang Akademik.</p>
		</div>
		<div class="icgowa-ak-links">
			<?php foreach ( $links as $link ) : ?>
				<a class="icgowa-ak-link<?php echo $link[3] ? ' is-primary' : ''; ?>" href="<?php echo esc_url( $link[0] ); ?>" target="_blank" rel="noopener">
					<span><?php echo esc_html( $link[1] ); ?><small><?php echo esc_html( $link[2] ); ?></small></span>
					<span class="arrow" aria-hidden="true">&rarr;</span>
				</a>
			<?php endforeach; ?>
		</div>

		<div class="icgowa-ak-leaders">
			<div class="icgowa-ak-head">
				<span class="icgowa-ak-tag">Dari Masa ke Masa</span>
				<h2>Wakil Kepala Madrasah Bidang Akademik</h2>
				<p>Mereka yang telah dan sedang mengemban amanah memimpin Bidang Akademik MAN Insan Cendekia Gowa.</p>
			</div>
			<div class="icgowa-ak-leader-grid">
				<?php foreach ( icgowa_akademik_leaders() as $leader ) : ?>
					<?php $photo = icgowa_akademik_photo_url( $leader['slug'] ); ?>
					<div class="icgowa-ak-leader<?php echo $leader['current'] ? ' is-current' : ''; ?>">
						<div class="icgowa-ak-media">
							<?php if ( $photo ) : ?>
								<img src="<?php echo esc_url( $photo ); ?>" alt="<?php echo esc_attr( $leader['name'] ); ?>" loading="lazy" />
							<?php else : ?>
								<div class="icgowa-ak-initials"><span><?php echo esc_html( icgowa_akademik_initials( $leader['name'] ) ); ?></span></div>
							<?php endif; ?>
							<div class="icgowa-ak-pill">
								<span>Periode <?php echo esc_html( $leader['period'] ); ?></span>
								<span class="icgowa-ak-dot" aria-hidden="true"></span>
							</div>
						</div>
						<div class="icgowa-ak-info">
							<div class="icgowa-ak-role"><?php echo $leader['current'] ? 'Wakamad Akademik (Menjabat)' : 'Wakamad Akademik'; ?></div>
							<h3 class="icgowa-ak-name"><?php echo esc_html( $leader['name'] ); ?></h3>
							<p class="icgowa-ak-desc"><?php echo esc_html( $leader['desc'] ); ?></p>
						</div>
					</div>
				<?php endforeach; ?>
			</div>
		</div>
	</div>
	<?php
	return ob_get_clean();
}
