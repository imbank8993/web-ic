<?php
/**
 * Plugin Name: ICGowa — Tampilan Beranda Bersih (Berita/Informasi/Tulisan & Ekstrakurikuler)
 * Description: Merapikan dua seksi biru di beranda agar lebih bersih, profesional, dan elegan:
 *              hanya memakai biru utama (#1536A2) + putih/abu netral, tanpa gelombang & ornamen zigzag,
 *              tab yang jelas mana yang aktif, kartu berita tanpa garis bawah/oranye, dan carousel
 *              ekstrakurikuler yang lebih kalem. Hanya CSS front-end, tidak mengubah database.
 * Author: ICGowa
 * Version: 1.0.0
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

add_action( 'wp_enqueue_scripts', function () {
	if ( ! is_front_page() ) {
		return;
	}

	$handle = 'icgowa-home-style';
	wp_register_style( $handle, false, array(), '1.0.0' );
	wp_enqueue_style( $handle );

	/*
	 * ID elemen Elementor di beranda (page 13):
	 *  a99d8e9  seksi biru Berita/Informasi/Tulisan   532cde2 nested tabs
	 *  aea1950  grid kartu berita                      d7d6334/17bb74a/64a602f tombol "Lihat Lainnya"
	 *  298edc3  pembatas zigzag + emoji                acc7447 seksi biru Ekstrakurikuler
	 *  662bc7c  judul "Kegiatan Ekstrakulikuler"       068b3a3 carousel JetEngine (kartu a4e9710, judul e03c452)
	 */
	$css = <<<'CSS'
body.home {
	--ic-blue: #1536A2;
	--ic-ink: #0f172a;
	--ic-muted: #64748b;
}

/* ---------- Seksi biru: polos, tanpa gelombang & ornamen ---------- */
body.home .elementor-element-a99d8e9 .elementor-shape,
body.home .elementor-element-acc7447 .elementor-shape,
body.home .elementor-element-298edc3 {
	display: none !important;
}
body.home .elementor-element-a99d8e9,
body.home .elementor-element-acc7447 {
	background-color: var(--ic-blue) !important;
	background-image: none !important;
}
/* Padding besar bawaan (ruang untuk gelombang) diganti jarak yang wajar */
body.home .elementor-element-a99d8e9,
body.home .elementor-element-acc7447 {
	padding-top: 0 !important;
	padding-bottom: 0 !important;
}
body.home .elementor-element-a99d8e9 > .e-con-inner {
	padding-top: 88px !important;
	padding-bottom: 24px !important;
}
body.home .elementor-element-acc7447 > .e-con-inner {
	padding-top: 0 !important;
	padding-bottom: 96px !important;
}

/* Grid berita: 3 kolom rata tengah (widget menampilkan 3 berita) */
body.home .elementor-element-aea1950 .elementor-posts-container {
	grid-template-columns: repeat(3, minmax(0, 1fr)) !important;
	max-width: 1040px;
	margin-left: auto;
	margin-right: auto;
	gap: 28px !important;
}
@media (max-width: 1024px) {
	body.home .elementor-element-aea1950 .elementor-posts-container {
		grid-template-columns: repeat(2, minmax(0, 1fr)) !important;
	}
}
@media (max-width: 767px) {
	body.home .elementor-element-aea1950 .elementor-posts-container {
		grid-template-columns: minmax(0, 1fr) !important;
	}
}
/* Garis tipis pemisah antar-seksi, bukan zigzag */
body.home .elementor-element-46ce6c0 {
	border-top: 1px solid rgba(255, 255, 255, 0.16) !important;
	padding-top: 72px !important;
}

/* ---------- Tab Berita / Informasi / Tulisan ---------- */
body.home .elementor-element-532cde2 .e-n-tabs-heading {
	gap: 12px !important;
	justify-content: center !important;
	margin-bottom: 40px !important;
}
body.home .elementor-element-532cde2 .e-n-tab-title {
	background: transparent !important;
	color: #ffffff !important;
	border: 1px solid rgba(255, 255, 255, 0.45) !important;
	border-radius: 999px !important;
	box-shadow: none !important;
	padding: 10px 30px !important;
	font-size: 14px !important;
	font-weight: 600 !important;
	letter-spacing: 0.08em !important;
	transition: background-color 0.25s ease, color 0.25s ease, border-color 0.25s ease !important;
}
body.home .elementor-element-532cde2 .e-n-tab-title:hover {
	border-color: #ffffff !important;
	background: rgba(255, 255, 255, 0.08) !important;
}
body.home .elementor-element-532cde2 .e-n-tab-title[aria-selected="true"] {
	background: #ffffff !important;
	color: var(--ic-blue) !important;
	border-color: #ffffff !important;
}
body.home .elementor-element-532cde2 .e-n-tab-title * {
	color: inherit !important;
	font-size: inherit !important;
	letter-spacing: inherit !important;
}

/* ---------- Kartu berita (Elementor Posts) ---------- */
body.home .elementor-element-aea1950 .elementor-post__card {
	border-radius: 16px !important;
	overflow: hidden !important;
	border: none !important;
	box-shadow: 0 12px 28px -16px rgba(2, 8, 40, 0.55) !important;
	transition: transform 0.3s ease, box-shadow 0.3s ease !important;
}
body.home .elementor-element-aea1950 .elementor-post__card:hover {
	transform: translateY(-4px);
	box-shadow: 0 20px 36px -16px rgba(2, 8, 40, 0.65) !important;
}
body.home .elementor-element-aea1950 .elementor-post__thumbnail__link {
	margin-bottom: 0 !important;
}
body.home .elementor-element-aea1950 .elementor-post__thumbnail {
	padding-bottom: 62% !important;
}
body.home .elementor-element-aea1950 .elementor-post__thumbnail img {
	transition: transform 0.6s cubic-bezier(0.22, 1, 0.36, 1) !important;
}
body.home .elementor-element-aea1950 .elementor-post__card:hover .elementor-post__thumbnail img {
	transform: scale(1.04);
}
body.home .elementor-element-aea1950 .elementor-post__text {
	padding: 22px 24px 0 !important;
}
body.home .elementor-element-aea1950 .elementor-post__title {
	margin: 0 0 10px !important;
}
body.home .elementor-element-aea1950 .elementor-post__title a {
	color: var(--ic-ink) !important;
	text-decoration: none !important;
	font-size: 17px !important;
	font-weight: 600 !important;
	line-height: 1.45 !important;
	transition: color 0.2s ease;
}
body.home .elementor-element-aea1950 .elementor-post__card:hover .elementor-post__title a {
	color: var(--ic-blue) !important;
}
body.home .elementor-element-aea1950 .elementor-post__excerpt p {
	color: var(--ic-muted) !important;
	font-size: 14px !important;
	line-height: 1.7 !important;
	margin: 0 !important;
	display: -webkit-box;
	-webkit-line-clamp: 3;
	-webkit-box-orient: vertical;
	overflow: hidden;
}
body.home .elementor-element-aea1950 .elementor-post__read-more {
	color: var(--ic-blue) !important;
	font-size: 12px !important;
	font-weight: 600 !important;
	letter-spacing: 0.08em !important;
	text-decoration: none !important;
}
body.home .elementor-element-aea1950 .elementor-post__read-more:hover {
	text-decoration: underline !important;
}
body.home .elementor-element-aea1950 .elementor-post__meta-data {
	color: #94a3b8 !important;
	border-top-color: #f1f5f9 !important;
	padding: 14px 24px !important;
	font-size: 12px !important;
}

/* ---------- Grid Informasi (564bf97, template 156) & Tulisan (c2c72f9, template 2154) ---------- */
body.home .elementor-element-564bf97 .jet-listing-grid__items,
body.home .elementor-element-c2c72f9 .jet-listing-grid__items {
	display: grid !important;
	grid-template-columns: repeat(3, minmax(0, 1fr)) !important;
	gap: 28px !important;
	max-width: 1040px;
	margin: 0 auto !important;
}
body.home .elementor-element-564bf97 .jet-listing-grid__item,
body.home .elementor-element-c2c72f9 .jet-listing-grid__item {
	width: auto !important;
	max-width: none !important;
	flex: none !important;
	padding: 0 !important;
	margin: 0 !important;
}

/* Informasi: kartu vertikal seperti kartu Berita (tinggi kartu seragam) */
body.home .elementor-element-564bf97 .jet-listing-grid__item > .elementor {
	height: 100%;
}
body.home .elementor-element-564bf97 .elementor-element-690f722 .elementor-icon-list-text {
	padding-left: 0 !important;
}
body.home .elementor-element-564bf97 .elementor-element-2ab5ddf,
body.home .elementor-element-564bf97 .elementor-element-2ab5ddf > .e-con-inner {
	height: 100%;
	padding: 0 !important;
	margin: 0 !important;
}
body.home .elementor-element-564bf97 .elementor-element-333347c {
	flex-direction: column !important;
	flex-wrap: nowrap !important;
	height: 100%;
	background: #ffffff !important;
	border-radius: 16px !important;
	overflow: hidden !important;
	border: none !important;
	box-shadow: 0 12px 28px -16px rgba(2, 8, 40, 0.55) !important;
	transition: transform 0.3s ease, box-shadow 0.3s ease !important;
	padding: 0 !important;
	gap: 0 !important;
}
body.home .elementor-element-564bf97 .elementor-element-333347c:hover {
	transform: translateY(-4px);
	box-shadow: 0 20px 36px -16px rgba(2, 8, 40, 0.65) !important;
}
body.home .elementor-element-564bf97 .elementor-element-1dd19c7 {
	width: 100% !important;
	max-width: 100% !important;
	margin: 0 !important;
}
body.home .elementor-element-564bf97 .elementor-element-1dd19c7 img {
	width: 100% !important;
	height: auto !important;
	aspect-ratio: 16 / 10;
	object-fit: cover !important;
	border-radius: 0 !important;
	display: block;
}
body.home .elementor-element-564bf97 .elementor-element-37b338a {
	width: 100% !important;
	max-width: 100% !important;
	padding: 22px 24px 24px !important;
	gap: 8px !important;
	flex-grow: 1;
}
body.home .elementor-element-564bf97 .elementor-element-4df37de .elementor-heading-title,
body.home .elementor-element-564bf97 .elementor-element-4df37de .elementor-heading-title a {
	color: var(--ic-ink) !important;
	text-decoration: none !important;
	font-size: 17px !important;
	font-weight: 600 !important;
	line-height: 1.45 !important;
}
body.home .elementor-element-564bf97 .elementor-element-690f722 *,
body.home .elementor-element-564bf97 .elementor-element-690f722 a {
	color: #94a3b8 !important;
	text-decoration: none !important;
	font-size: 12px !important;
}
body.home .elementor-element-564bf97 .elementor-element-690f722 .elementor-icon-list-icon {
	display: none !important;
}
body.home .elementor-element-564bf97 .elementor-element-4262f6c,
body.home .elementor-element-564bf97 .elementor-element-4262f6c p {
	color: var(--ic-muted) !important;
	font-size: 14px !important;
	line-height: 1.7 !important;
	text-align: left !important;
	margin: 0 !important;
}
body.home .elementor-element-564bf97 .elementor-element-c6e1fdd {
	margin-top: auto !important;
}
body.home .elementor-element-564bf97 .elementor-element-c6e1fdd .elementor-button {
	background: transparent !important;
	color: var(--ic-blue) !important;
	padding: 0 !important;
	border: none !important;
	box-shadow: none !important;
	font-size: 12px !important;
	font-weight: 600 !important;
	letter-spacing: 0.08em !important;
	text-transform: uppercase;
	text-decoration: none !important;
}
body.home .elementor-element-564bf97 .elementor-element-c6e1fdd .elementor-button * {
	color: inherit !important;
	text-decoration: none !important;
}
body.home .elementor-element-564bf97 .elementor-element-c6e1fdd .elementor-button:hover .elementor-button-text {
	text-decoration: underline !important;
}

/* Tulisan: kartu foto dengan lapisan gelap halus agar teks terbaca */
body.home .elementor-element-c2c72f9 .elementor-element-5aa880e {
	border-radius: 16px !important;
	overflow: hidden !important;
	position: relative;
	box-shadow: 0 12px 28px -16px rgba(2, 8, 40, 0.55) !important;
	transition: transform 0.3s ease !important;
}
body.home .elementor-element-c2c72f9 .elementor-element-5aa880e:hover {
	transform: translateY(-4px);
}
body.home .elementor-element-c2c72f9 .elementor-element-5aa880e::before {
	content: "" !important;
	position: absolute !important;
	inset: 0 !important;
	background: linear-gradient(to top, rgba(2, 8, 40, 0.78) 0%, rgba(2, 8, 40, 0.15) 60%, rgba(2, 8, 40, 0) 100%) !important;
	opacity: 1 !important;
	z-index: 0;
}
body.home .elementor-element-c2c72f9 .elementor-element-415752c {
	position: relative;
	z-index: 1;
}
body.home .elementor-element-c2c72f9 .elementor-element-c50692f *,
body.home .elementor-element-c2c72f9 .elementor-element-c50692f a {
	color: rgba(255, 255, 255, 0.8) !important;
	text-decoration: none !important;
	font-size: 12px !important;
}
body.home .elementor-element-c2c72f9 .elementor-element-c50692f .elementor-icon-list-icon {
	display: none !important;
}
body.home .elementor-element-c2c72f9 .elementor-element-0d15a57 .elementor-heading-title,
body.home .elementor-element-c2c72f9 .elementor-element-0d15a57 .elementor-heading-title a {
	color: #ffffff !important;
	text-decoration: none !important;
	font-size: 17px !important;
	font-weight: 600 !important;
	line-height: 1.4 !important;
}

@media (max-width: 1024px) {
	body.home .elementor-element-564bf97 .jet-listing-grid__items,
	body.home .elementor-element-c2c72f9 .jet-listing-grid__items {
		grid-template-columns: repeat(2, minmax(0, 1fr)) !important;
	}
}
@media (max-width: 767px) {
	body.home .elementor-element-564bf97 .jet-listing-grid__items,
	body.home .elementor-element-c2c72f9 .jet-listing-grid__items {
		grid-template-columns: minmax(0, 1fr) !important;
	}
}

/* ---------- Tombol "Lihat Lainnya" ---------- */
body.home .elementor-element-d7d6334 .elementor-button,
body.home .elementor-element-17bb74a .elementor-button,
body.home .elementor-element-64a602f .elementor-button {
	background: transparent !important;
	color: #ffffff !important;
	border: 1px solid rgba(255, 255, 255, 0.6) !important;
	border-radius: 999px !important;
	padding: 12px 30px !important;
	font-size: 13px !important;
	font-weight: 600 !important;
	letter-spacing: 0.1em !important;
	text-decoration: none !important;
	box-shadow: none !important;
	transition: background-color 0.25s ease, color 0.25s ease !important;
}
body.home .elementor-element-d7d6334 .elementor-button:hover,
body.home .elementor-element-17bb74a .elementor-button:hover,
body.home .elementor-element-64a602f .elementor-button:hover {
	background: #ffffff !important;
	color: var(--ic-blue) !important;
}
body.home .elementor-element-d7d6334 .elementor-button *,
body.home .elementor-element-17bb74a .elementor-button *,
body.home .elementor-element-64a602f .elementor-button * {
	color: inherit !important;
	fill: currentColor !important;
	text-decoration: none !important;
}
body.home .elementor-element-d7d6334,
body.home .elementor-element-17bb74a,
body.home .elementor-element-64a602f {
	margin-top: 16px !important;
}

/* ---------- Judul seksi Ekstrakurikuler ---------- */
body.home .elementor-element-662bc7c .elementor-heading-title {
	color: #ffffff !important;
	font-size: 28px !important;
	font-weight: 600 !important;
	letter-spacing: 0.06em !important;
	position: relative;
	padding-bottom: 18px;
}
body.home .elementor-element-662bc7c .elementor-heading-title::after {
	content: "";
	position: absolute;
	left: 50%;
	bottom: 0;
	transform: translateX(-50%);
	width: 48px;
	height: 2px;
	border-radius: 2px;
	background: rgba(255, 255, 255, 0.7);
}
body.home .elementor-element-662bc7c {
	margin-bottom: 24px !important;
}

/* ---------- Kartu Ekstrakurikuler ---------- */
body.home .elementor-element-068b3a3 .elementor-element-a4e9710 {
	border-radius: 16px !important;
	box-shadow: 0 12px 28px -16px rgba(2, 8, 40, 0.55) !important;
}
body.home .elementor-element-068b3a3 .elementor-element-a4e9710:hover {
	transform: translateY(-4px) !important;
	box-shadow: 0 20px 36px -16px rgba(2, 8, 40, 0.65) !important;
}
body.home .elementor-element-068b3a3 .elementor-element-f6cffbf::after {
	display: none !important;
}
body.home .elementor-element-068b3a3 .elementor-element-e03c452::before {
	display: none !important;
}
body.home .elementor-element-068b3a3 .elementor-element-e03c452 {
	padding: 18px 16px 20px !important;
}
body.home .elementor-element-068b3a3 .elementor-element-e03c452 .elementor-heading-title,
body.home .elementor-element-068b3a3 .elementor-element-e03c452 .elementor-heading-title a {
	color: var(--ic-ink) !important;
	text-decoration: none !important;
	font-size: 15px !important;
	font-weight: 600 !important;
	letter-spacing: 0.06em !important;
}
body.home .elementor-element-068b3a3 .elementor-element-a4e9710:hover .elementor-heading-title a {
	color: var(--ic-blue) !important;
}

/* Titik navigasi carousel: kecil & kalem, yang aktif memanjang */
body.home .elementor-element-068b3a3 .jet-slick-dots {
	margin-top: 28px !important;
	gap: 8px;
	align-items: center;
	line-height: 0 !important;
	list-style: none !important;
}
body.home .elementor-element-068b3a3 .jet-slick-dots li {
	list-style: none !important;
	line-height: 0 !important;
	font-size: 0 !important;
}
body.home .elementor-element-068b3a3 .jet-slick-dots li,
body.home .elementor-element-068b3a3 .jet-slick-dots li.slick-active,
body.home .elementor-element-068b3a3 .jet-slick-dots li:hover {
	margin: 0 !important;
	padding: 0 !important;
	width: auto !important;
	height: auto !important;
	background: transparent !important;
	border: none !important;
	border-radius: 0 !important;
	overflow: visible !important;
	box-shadow: none !important;
}
body.home .elementor-element-068b3a3 .jet-slick-dots li span {
	display: block !important;
	width: 8px !important;
	height: 8px !important;
	padding: 0 !important;
	border-radius: 999px !important;
	background: rgba(255, 255, 255, 0.35) !important;
	font-size: 0 !important;
	line-height: 0 !important;
	color: transparent !important;
	transition: width 0.3s ease, background-color 0.3s ease !important;
}
body.home .elementor-element-068b3a3 .jet-slick-dots li.slick-active span {
	width: 24px !important;
	background: #ffffff !important;
}

@media (max-width: 767px) {
	body.home .elementor-element-a99d8e9 > .e-con-inner { padding-top: 56px !important; }
	body.home .elementor-element-acc7447 > .e-con-inner { padding-bottom: 64px !important; }
	body.home .elementor-element-46ce6c0 { padding-top: 48px !important; }
	body.home .elementor-element-532cde2 .e-n-tab-title { padding: 8px 20px !important; font-size: 13px !important; }
	body.home .elementor-element-662bc7c .elementor-heading-title { font-size: 22px !important; }
}
CSS;

	wp_add_inline_style( $handle, $css );
}, 100 );
