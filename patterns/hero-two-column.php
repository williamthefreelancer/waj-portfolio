<?php
/**
 * Title: Hero — brand-led cover
 * Slug: waj-portfolio/hero-two-column
 * Categories: waj-portfolio
 * Inserter: yes
 */
$photo = function_exists( 'waj_portfolio_image_uri' )
	? waj_portfolio_image_uri( 'william-antwine-johnson.jpg' )
	: get_template_directory_uri() . '/assets/images/william-antwine-johnson.jpg';
$contact = function_exists( 'waj_portfolio_home_hash' ) ? waj_portfolio_home_hash( 'contact' ) : home_url( '/#contact' );
$work    = function_exists( 'waj_portfolio_home_hash' ) ? waj_portfolio_home_hash( 'work' ) : home_url( '/#work' );
?>
<!-- wp:group {"tagName":"section","align":"full","className":"waj-hero","layout":{"type":"default"},"anchor":"top"} -->
<section id="top" class="wp-block-group alignfull waj-hero">
	<!-- wp:html -->
	<div class="waj-hero__plane waj-reveal-hero-media" aria-hidden="true">
		<img src="<?php echo esc_url( $photo ); ?>" alt="" width="1600" height="1600" />
	</div>
	<!-- /wp:html -->

	<!-- wp:group {"align":"wide","className":"waj-hero__copy waj-reveal-hero-copy","layout":{"type":"constrained","contentSize":"44rem","justifyContent":"left"}} -->
	<div class="wp-block-group alignwide waj-hero__copy waj-reveal-hero-copy">
		<!-- wp:heading {"level":1,"className":"waj-hero__brand"} -->
		<h1 class="wp-block-heading waj-hero__brand">William Antwine<br>Johnson</h1>
		<!-- /wp:heading -->

		<!-- wp:paragraph {"className":"waj-hero__lead"} -->
		<p class="waj-hero__lead">Your paid ads should open doors — not burn budget.</p>
		<!-- /wp:paragraph -->

		<!-- wp:paragraph {"className":"waj-hero__support"} -->
		<p class="waj-hero__support">I help hospitality, private membership clubs, and tourism companies tighten landing pages, clarify the guest path, and run Google &amp; YouTube ads with less waste.</p>
		<!-- /wp:paragraph -->

		<!-- wp:buttons {"className":"waj-cta-row","style":{"spacing":{"blockGap":"0.75rem"}}} -->
		<div class="wp-block-buttons waj-cta-row">
			<!-- wp:button -->
			<div class="wp-block-button"><a class="wp-block-button__link wp-element-button" href="<?php echo esc_url( $contact ); ?>">Hire me</a></div>
			<!-- /wp:button -->

			<!-- wp:button {"className":"is-style-outline"} -->
			<div class="wp-block-button is-style-outline"><a class="wp-block-button__link wp-element-button" href="<?php echo esc_url( $work ); ?>">See the work</a></div>
			<!-- /wp:button -->
		</div>
		<!-- /wp:buttons -->
	</div>
	<!-- /wp:group -->
</section>
<!-- /wp:group -->
