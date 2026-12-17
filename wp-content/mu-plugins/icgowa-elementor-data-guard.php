<?php
/**
 * Plugin Name: ICGOWA Elementor Data Guard
 * Description: Membuang elemen Elementor yang rusak (elType "widget" tanpa widgetType) saat _elementor_data dibaca,
 *              agar Elementor tidak fatal error di Elements_Manager::create_element_instance().
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Hapus secara rekursif elemen yang tidak valid.
 *
 * @param array $elements Daftar elemen Elementor.
 * @param int   $removed  Jumlah elemen yang dibuang (by reference).
 * @return array
 */
function icgowa_elementor_clean_elements( array $elements, &$removed ) {
	$clean = [];

	foreach ( $elements as $element ) {
		if ( ! is_array( $element ) || empty( $element['elType'] ) ) {
			$removed++;
			continue;
		}

		if ( 'widget' === $element['elType'] && ( empty( $element['widgetType'] ) || ! is_string( $element['widgetType'] ) ) ) {
			$removed++;
			continue;
		}

		if ( ! empty( $element['elements'] ) && is_array( $element['elements'] ) ) {
			$element['elements'] = icgowa_elementor_clean_elements( $element['elements'], $removed );
		}

		$clean[] = $element;
	}

	return $clean;
}

add_filter( 'get_post_metadata', function ( $value, $object_id, $meta_key, $single ) {
	static $running = false;
	static $cache   = [];

	if ( '_elementor_data' !== $meta_key || $running ) {
		return $value;
	}

	if ( array_key_exists( $object_id, $cache ) ) {
		return null === $cache[ $object_id ] ? $value : [ $cache[ $object_id ] ];
	}

	$running = true;
	$raw     = get_post_meta( $object_id, '_elementor_data', true );
	$running = false;

	$is_string = is_string( $raw );
	$data      = $is_string ? json_decode( $raw, true ) : $raw;

	if ( ! is_array( $data ) ) {
		$cache[ $object_id ] = null;
		return $value;
	}

	$removed = 0;
	$data    = icgowa_elementor_clean_elements( $data, $removed );

	if ( 0 === $removed ) {
		$cache[ $object_id ] = null; // Data sehat — biarkan WordPress membaca normal.
		return $value;
	}

	if ( defined( 'WP_DEBUG_LOG' ) && WP_DEBUG_LOG ) {
		error_log( sprintf( '[icgowa-elementor-data-guard] Post %d: %d elemen rusak dibuang.', $object_id, $removed ) );
	}

	$cache[ $object_id ] = $is_string ? wp_json_encode( $data ) : $data;

	return [ $cache[ $object_id ] ];
}, 10, 4 );
