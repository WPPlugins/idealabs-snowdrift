<?php
/**
 * Control panel: Idealabs Snowdrift menu in the dashboard.
 */
defined( 'ABSPATH' ) || exit;

function let_it_snow_menu() {
	$icon = 'data:image/svg+xml;base64,' . base64_encode( // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_encode -- menu icon
		'<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20"><g fill="none" stroke="#a7aaad" stroke-width="1.6" stroke-linecap="round"><path d="M10 1v18M2.2 5.5l15.6 9M2.2 14.5l15.6-9M7.5 2.5 10 5l2.5-2.5M7.5 17.5 10 15l2.5 2.5"/></g></svg>'
	);
	add_menu_page( 'Idealabs Snowdrift', 'Idealabs Snowdrift', 'manage_options', 'let-it-snow', 'let_it_snow_page', $icon, 61 );
}
add_action( 'admin_menu', 'let_it_snow_menu' );

function let_it_snow_action_links( $links ) {
	array_unshift( $links, '<a href="' . esc_url( admin_url( 'admin.php?page=let-it-snow' ) ) . '">' . esc_html__( 'Settings', 'idealabs-snowdrift' ) . '</a>' );
	return $links;
}
add_filter( 'plugin_action_links_' . plugin_basename( LET_IT_SNOW_FILE ), 'let_it_snow_action_links' );

function let_it_snow_admin_assets( $hook ) {
	if ( 'toplevel_page_let-it-snow' !== $hook ) {
		return;
	}
	wp_enqueue_style( 'let-it-snow-admin', plugins_url( 'assets/admin.css', LET_IT_SNOW_FILE ), array(), LET_IT_SNOW_VERSION );
	wp_enqueue_script( 'let-it-snow-admin', plugins_url( 'assets/admin.js', LET_IT_SNOW_FILE ), array(), LET_IT_SNOW_VERSION, true );
}
add_action( 'admin_enqueue_scripts', 'let_it_snow_admin_assets' );

/** True when an add-on (Idealabs Snowdrift Pro) provides the extended options. */
function let_it_snow_has_pro() {
	return (bool) apply_filters( 'let_it_snow_has_pro', false );
}

function let_it_snow_page() {
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}
	$o = let_it_snow_get();
	$n = LET_IT_SNOW_OPTION;

	if ( empty( $o['enabled'] ) ) {
		$status = array( 'off', __( 'Turned off', 'idealabs-snowdrift' ), __( 'Not shown on the site.', 'idealabs-snowdrift' ) );
	} elseif ( ! empty( $o['admins_only'] ) ) {
		$status = array( 'test', __( 'Test mode', 'idealabs-snowdrift' ), __( 'Only administrators who are logged in can see it, whatever the dates.', 'idealabs-snowdrift' ) );
	} elseif ( let_it_snow_in_season( $o ) ) {
		/* translators: %s: end date, e.g. "January 6". */
		$status = array( 'on', __( 'Live for everyone', 'idealabs-snowdrift' ), sprintf( __( 'Until %s.', 'idealabs-snowdrift' ), let_it_snow_day_label( $o['end'] ) ) );
	} else {
		/* translators: 1: start date, 2: end date. */
		$status = array( 'wait', __( 'Scheduled', 'idealabs-snowdrift' ), sprintf( __( 'It will show from %1$s to %2$s.', 'idealabs-snowdrift' ), let_it_snow_day_label( $o['start'] ), let_it_snow_day_label( $o['end'] ) ) );
	}
	$pro = let_it_snow_has_pro();
	?>
	<div class="wrap nn-wrap">
		<div class="nn-head">
			<h1>Idealabs Snowdrift</h1>
			<?php if ( $pro ) : ?><span class="nn-pro-badge">Pro</span><?php endif; ?>
			<span class="nn-badge <?php echo esc_attr( $status[0] ); ?>"><?php echo esc_html( $status[1] ); ?></span>
		</div>
		<p class="nn-sub"><?php echo esc_html( $status[2] ); ?> <a href="<?php echo esc_url( home_url( '/' ) ); ?>" target="_blank" rel="noopener"><?php esc_html_e( 'View site', 'idealabs-snowdrift' ); ?> ↗</a></p>

		<?php do_action( 'let_it_snow_panel_before_form', $o ); ?>

		<form method="post" action="options.php" id="nn-form">
			<?php settings_fields( 'let_it_snow_group' ); ?>
			<div class="nn-grid">
				<div class="nn-card wide nn-row-between">
					<div>
						<?php let_it_snow_ui_switch( $n, 'enabled', $o['enabled'], __( 'Christmas effects turned on', 'idealabs-snowdrift' ) ); ?>
						<?php let_it_snow_ui_switch( $n, 'admins_only', $o['admins_only'], __( 'Test mode: only logged-in administrators see it (ignores the dates)', 'idealabs-snowdrift' ) ); ?>
					</div>
					<label class="nn-lang"><?php esc_html_e( 'Panel language', 'idealabs-snowdrift' ); ?>
						<select name="<?php echo esc_attr( $n ); ?>[panel_lang]" id="nn-lang">
							<option value="" <?php selected( $o['panel_lang'], '' ); ?>><?php esc_html_e( 'Same as WordPress', 'idealabs-snowdrift' ); ?></option>
							<option value="en_US" <?php selected( $o['panel_lang'], 'en_US' ); ?> lang="en">English</option>
							<option value="es_ES" <?php selected( $o['panel_lang'], 'es_ES' ); ?> lang="es">Español</option>
						</select>
					</label>
				</div>

				<div class="nn-card wide">
					<h2><?php esc_html_e( 'Dates', 'idealabs-snowdrift' ); ?></h2>
					<p class="nn-help"><?php esc_html_e( 'They repeat every year. It also works when the end date falls in the next year (for example, December to January).', 'idealabs-snowdrift' ); ?></p>
					<div class="nn-dates">
						<strong><?php esc_html_e( 'Turns on', 'idealabs-snowdrift' ); ?></strong><div><?php let_it_snow_ui_date( $n, 'start', $o['start'] ); ?></div>
						<strong><?php esc_html_e( 'Turns off', 'idealabs-snowdrift' ); ?></strong><div><?php let_it_snow_ui_date( $n, 'end', $o['end'] ); ?></div>
					</div>
				</div>

				<?php if ( $pro ) : ?>
					<?php do_action( 'let_it_snow_panel_cards', $o ); ?>
				<?php else : ?>
					<div class="nn-card wide">
						<h2><?php esc_html_e( 'Snow', 'idealabs-snowdrift' ); ?></h2>
						<p class="nn-help"><?php esc_html_e( 'Light snowfall with a low build-up on headings, menu, images and buttons.', 'idealabs-snowdrift' ); ?></p>
					</div>
					<div class="nn-card wide nn-upsell">
						<div>
							<h2><?php esc_html_e( 'Want more Christmas?', 'idealabs-snowdrift' ); ?></h2>
							<p><?php esc_html_e( 'Idealabs Snowdrift Pro adds:', 'idealabs-snowdrift' ); ?></p>
							<ul>
								<li><?php esc_html_e( 'Little, medium or lots of snow, and how much it piles up', 'idealabs-snowdrift' ); ?></li>
								<li><?php esc_html_e( 'A Santa hat on your logo, with a live preview to place it', 'idealabs-snowdrift' ); ?></li>
								<li><?php esc_html_e( 'A string of blinking lights across the top of the page', 'idealabs-snowdrift' ); ?></li>
								<li><?php esc_html_e( 'A little tree with presents on the footer', 'idealabs-snowdrift' ); ?></li>
								<li><?php esc_html_e( 'A little snowplow tractor that clears the snow along the bottom of the screen', 'idealabs-snowdrift' ); ?></li>
								<li><?php esc_html_e( 'Choose where snow piles up, and more settings', 'idealabs-snowdrift' ); ?></li>
							</ul>
						</div>
						<p class="nn-upsell-cta">
							<a class="button button-primary button-hero" href="<?php echo esc_url( LET_IT_SNOW_PRO_URL . '?utm_source=plugin&utm_medium=panel' ); ?>" target="_blank" rel="noopener"><?php esc_html_e( 'Get Pro', 'idealabs-snowdrift' ); ?> ↗</a>
							<span><?php esc_html_e( 'USD 2.90 a year · 1 website', 'idealabs-snowdrift' ); ?></span>
						</p>
					</div>
				<?php endif; ?>
			</div>
			<?php submit_button( __( 'Save changes', 'idealabs-snowdrift' ) ); ?>
		</form>

		<?php do_action( 'let_it_snow_panel_after_form', $o ); ?>
	</div>
	<?php
}
