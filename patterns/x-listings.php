<?php
/**
 * Title: X listings
 * Slug: waj-portfolio/x-listings
 * Categories: waj-portfolio
 * Inserter: yes
 */
$img = static function ( string $file ): string {
	return function_exists( 'waj_portfolio_image_uri' )
		? waj_portfolio_image_uri( $file )
		: get_template_directory_uri() . '/assets/images/' . $file;
};
$x1 = $img( 'x-landing-pages.jpg' );
$x2 = $img( 'x-ads-fog.jpg' );
$x3 = $img( 'x-surecontact-leads.jpg' );
?>
<!-- wp:group {"tagName":"section","align":"full","className":"waj-section waj-reveal","layout":{"type":"constrained"},"anchor":"x","style":{"color":{"background":"var:preset|color|surface"}}} -->
<section id="x" class="wp-block-group alignfull waj-section waj-reveal has-surface-background-color has-background">
	<!-- wp:paragraph {"className":"waj-section__label alignwide"} -->
	<p class="waj-section__label alignwide">X listings</p>
	<!-- /wp:paragraph -->

	<!-- wp:heading {"align":"wide","level":2} -->
	<h2 class="wp-block-heading alignwide">Pinned posts for hospitality, clubs, and tourism operators who buy attention.</h2>
	<!-- /wp:heading -->

	<!-- wp:paragraph {"className":"alignwide"} -->
	<p class="alignwide">Short lessons on landing page optimization, X ads, and CRM follow-up — learning in public.</p>
	<!-- /wp:paragraph -->

	<!-- wp:columns {"align":"wide","className":"waj-x-grid"} -->
	<div class="wp-block-columns alignwide waj-x-grid">
		<!-- wp:column {"className":"waj-x-card"} -->
		<div class="wp-block-column waj-x-card">
			<!-- wp:group {"className":"waj-embed-frame","layout":{"type":"default"}} -->
			<div class="wp-block-group waj-embed-frame">
				<!-- wp:html -->
				<img class="waj-x-card__media" src="<?php echo esc_url( $x1 ); ?>" alt="Landing pages that convert paid clicks" width="1280" height="720" loading="lazy" decoding="async" />
				<!-- /wp:html -->
			</div>
			<!-- /wp:group -->
			<!-- wp:paragraph -->
			<p><strong>Landing pages that convert paid clicks</strong><br>What to fix before you raise budget.</p>
			<!-- /wp:paragraph -->
		</div>
		<!-- /wp:column -->

		<!-- wp:column {"className":"waj-x-card"} -->
		<div class="wp-block-column waj-x-card">
			<!-- wp:group {"className":"waj-embed-frame","layout":{"type":"default"}} -->
			<div class="wp-block-group waj-embed-frame">
				<!-- wp:html -->
				<img class="waj-x-card__media" src="<?php echo esc_url( $x2 ); ?>" alt="X ads without the fog" width="1280" height="720" loading="lazy" decoding="async" />
				<!-- /wp:html -->
			</div>
			<!-- /wp:group -->
			<!-- wp:paragraph -->
			<p><strong>X ads without the fog</strong><br>Audience, creative, and offer lined up before spend.</p>
			<!-- /wp:paragraph -->
		</div>
		<!-- /wp:column -->

		<!-- wp:column {"className":"waj-x-card"} -->
		<div class="wp-block-column waj-x-card">
			<!-- wp:group {"className":"waj-embed-frame","layout":{"type":"default"}} -->
			<div class="wp-block-group waj-embed-frame">
				<!-- wp:html -->
				<img class="waj-x-card__media" src="<?php echo esc_url( $x3 ); ?>" alt="Leads into SureContact and beyond" width="1280" height="720" loading="lazy" decoding="async" />
				<!-- /wp:html -->
			</div>
			<!-- /wp:group -->
			<!-- wp:paragraph -->
			<p><strong>Leads into SureContact (and beyond)</strong><br>So the form fill doesn’t die in the inbox.</p>
			<!-- /wp:paragraph -->
		</div>
		<!-- /wp:column -->
	</div>
	<!-- /wp:columns -->
</section>
<!-- /wp:group -->
