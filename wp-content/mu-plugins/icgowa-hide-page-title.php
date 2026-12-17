<?php
/**
 * Plugin Name: ICGOWA Hide Page Title
 * Description: Menyembunyikan judul halaman bawaan tema Hello Elementor (<h1 class="entry-title">)
 *              pada halaman/postingan yang dibangun dengan Elementor, karena desainnya sudah punya judul sendiri.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

add_filter( 'hello_elementor_page_title', function ( $show ) {
	if ( ! is_singular() ) {
		return $show;
	}

	if ( 'builder' === get_post_meta( get_queried_object_id(), '_elementor_edit_mode', true ) ) {
		return false;
	}

	return $show;
}, 20 );
