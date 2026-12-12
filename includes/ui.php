<?php
/**
 * Form controls of the control panel. Shared with add-ons, which pass their own option name.
 */
defined( 'ABSPATH' ) || exit;

function let_it_snow_months() {
	return array(
		1  => __( 'January', 'idealabs-snowdrift' ),
		2  => __( 'February', 'idealabs-snowdrift' ),
		3  => __( 'March', 'idealabs-snowdrift' ),
		4  => __( 'April', 'idealabs-snowdrift' ),
		5  => __( 'May', 'idealabs-snowdrift' ),
		6  => __( 'June', 'idealabs-snowdrift' ),
		7  => __( 'July', 'idealabs-snowdrift' ),
		8  => __( 'August', 'idealabs-snowdrift' ),
		9  => __( 'September', 'idealabs-snowdrift' ),
		10 => __( 'October', 'idealabs-snowdrift' ),
		11 => __( 'November', 'idealabs-snowdrift' ),
		12 => __( 'December', 'idealabs-snowdrift' ),
	);
}

/** Segmented choice (radio buttons that look like a switch). */
function let_it_snow_ui_seg( $name, $key, $value, $choices, $disabled = false ) {
	echo '<div class="nn-seg" role="radiogroup">';
	foreach ( $choices as $v => $label ) {
		printf(
			'<label><input type="radio" name="%1$s[%2$s]" value="%3$s" %4$s %5$s><span>%6$s</span></label>',
			esc_attr( $name ),
			esc_attr( $key ),
			esc_attr( $v ),
			checked( (string) $value, (string) $v, false ),
			disabled( $disabled, true, false ),
			esc_html( $label )
		);
	}
	echo '</div>';
}

function let_it_snow_ui_switch( $name, $key, $value, $label, $disabled = false ) {
	printf(
		'<label class="nn-switch"><input type="checkbox" name="%1$s[%2$s]" value="1" %3$s %4$s><i></i><span>%5$s</span></label>',
		esc_attr( $name ),
		esc_attr( $key ),
		checked( 1, (int) $value, false ),
		disabled( $disabled, true, false ),
		esc_html( $label )
	);
}

function let_it_snow_ui_slider( $name, $key, $value, $min, $max, $label, $unit = '', $disabled = false ) {
	printf(
		'<label class="nn-slider"><span>%5$s</span><input type="range" name="%1$s[%2$s]" min="%3$d" max="%4$d" value="%6$d" data-unit="%7$s" %8$s><output>%6$d%7$s</output></label>',
		esc_attr( $name ),
		esc_attr( $key ),
		(int) $min,
		(int) $max,
		esc_html( $label ),
		(int) $value,
		esc_attr( $unit ),
		disabled( $disabled, true, false )
	);
}

function let_it_snow_ui_text( $name, $key, $value, $placeholder = '', $disabled = false ) {
	printf(
		'<input type="text" class="regular-text" name="%1$s[%2$s]" value="%3$s" placeholder="%4$s" %5$s>',
		esc_attr( $name ),
		esc_attr( $key ),
		esc_attr( $value ),
		esc_attr( $placeholder ),
		disabled( $disabled, true, false )
	);
}

function let_it_snow_ui_date( $name, $prefix, $mmdd ) {
	list( $m, $d ) = array_map( 'intval', explode( '-', $mmdd ) );
	printf( '<select name="%1$s[%2$s_m]" aria-label="%3$s">', esc_attr( $name ), esc_attr( $prefix ), esc_attr__( 'Month', 'idealabs-snowdrift' ) );
	foreach ( let_it_snow_months() as $i => $label ) {
		printf( '<option value="%1$d" %2$s>%3$s</option>', (int) $i, selected( $m, $i, false ), esc_html( $label ) );
	}
	echo '</select> ';
	printf( '<select name="%1$s[%2$s_d]" aria-label="%3$s">', esc_attr( $name ), esc_attr( $prefix ), esc_attr__( 'Day', 'idealabs-snowdrift' ) );
	for ( $i = 1; $i <= 31; $i++ ) {
		printf( '<option value="%1$d" %2$s>%1$d</option>', (int) $i, selected( $d, $i, false ) );
	}
	echo '</select>';
}

/** "December 1" / "1 de diciembre". */
function let_it_snow_day_label( $mmdd ) {
	list( $m, $d ) = array_map( 'intval', explode( '-', $mmdd ) );
	$months = let_it_snow_months();
	/* translators: 1: month name, 2: day of the month. Example: "December 1". */
	return sprintf( __( '%1$s %2$d', 'idealabs-snowdrift' ), $months[ $m ], $d );
}
