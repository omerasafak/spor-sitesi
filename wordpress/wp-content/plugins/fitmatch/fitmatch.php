<?php
/**
 * Plugin Name: FitMatch - Kişisel Antrenman Eşleştirici
 * Description: Üyenin boy, kilo, hedef ve seviyesine göre dinamik haftalık antrenman planı, kalori/su ihtiyacı ve PT/grup dersi önerisi üretir. İlerleme ve rozetler tarayıcıda saklanır. Kullanım: [fitmatch randevu_url="/randevu"]
 * Version: 1.0.0
 * Author: Öğrenci Projesi
 * Text Domain: fitmatch
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

function fitmatch_shortcode( $atts ) {
	$atts = shortcode_atts( array( 'randevu_url' => '#' ), $atts, 'fitmatch' );

	wp_enqueue_style( 'fitmatch-fonts', 'https://fonts.googleapis.com/css2?family=Barlow+Condensed:wght@600;700&family=Source+Sans+3:wght@400;600&display=swap', array(), null );
	wp_enqueue_style( 'fitmatch', plugins_url( 'assets/fitmatch.css', __FILE__ ), array( 'fitmatch-fonts' ), '1.0.0' );
	wp_enqueue_script( 'fitmatch', plugins_url( 'assets/fitmatch.js', __FILE__ ), array(), '1.0.0', true );

	return '<div class="fm" data-randevu="' . esc_url( $atts['randevu_url'] ) . '"><noscript>Bu özellik için JavaScript gerekir.</noscript></div>';
}
add_shortcode( 'fitmatch', 'fitmatch_shortcode' );
