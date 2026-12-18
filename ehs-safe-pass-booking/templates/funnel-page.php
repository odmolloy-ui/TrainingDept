<?php
/**
 * Minimal page for the booking funnel: logo, call link, page content, legal links.
 * No site menu or footer widgets, so ad visitors stay on the booking path.
 *
 * @package EHS_SPB
 */

defined( 'ABSPATH' ) || exit;

$ehs_spb_settings = EHS_SPB::settings();
$ehs_spb_terms_id = function_exists( 'wc_terms_and_conditions_page_id' ) ? wc_terms_and_conditions_page_id() : 0;
?><!DOCTYPE html>
<html <?php language_attributes(); ?>>
<head>
	<meta charset="<?php bloginfo( 'charset' ); ?>">
	<meta name="viewport" content="width=device-width, initial-scale=1">
	<?php wp_head(); ?>
</head>
<body <?php body_class( 'ehs-spb-page' ); ?>>
<?php wp_body_open(); ?>
<header class="ehs-spb-header">
	<a class="ehs-spb-header__logo" href="<?php echo esc_url( home_url( '/' ) ); ?>">
		<?php if ( $ehs_spb_settings['logo_url'] ) : ?>
			<img src="<?php echo esc_url( $ehs_spb_settings['logo_url'] ); ?>" alt="<?php echo esc_attr( get_bloginfo( 'name' ) ); ?>">
		<?php else : ?>
			<?php echo esc_html( get_bloginfo( 'name' ) ); ?>
		<?php endif; ?>
	</a>
	<span class="ehs-spb-header__secure" aria-hidden="true">🔒 Secure booking</span>
</header>
<main class="ehs-spb-main">
	<?php
	while ( have_posts() ) {
		the_post();
		the_content();
	}
	?>
</main>
<footer class="ehs-spb-footer">
	<p>Questions? Call Dublin <a href="tel:+35319058899">01-905 8899</a> or Cork <a href="tel:+353212066006">021 206 6006</a></p>
	<p>&copy; <?php echo esc_html( wp_date( 'Y' ) ); ?> <?php echo esc_html( get_bloginfo( 'name' ) ); ?>
		<?php if ( get_privacy_policy_url() ) : ?> · <a href="<?php echo esc_url( get_privacy_policy_url() ); ?>">Privacy</a><?php endif; ?>
		<?php if ( $ehs_spb_terms_id ) : ?> · <a href="<?php echo esc_url( get_permalink( $ehs_spb_terms_id ) ); ?>">Terms</a><?php endif; ?>
	</p>
</footer>
<?php wp_footer(); ?>
</body>
</html>
