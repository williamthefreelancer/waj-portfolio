<?php
/**
 * Title: About and CV
 * Slug: waj-portfolio/about-cv
 * Categories: waj-portfolio
 * Inserter: yes
 */
$cv = get_template_directory_uri() . '/assets/william-antwine-johnson-cv.pdf';
?>
<!-- wp:group {"tagName":"section","align":"full","className":"waj-section waj-reveal","layout":{"type":"constrained"},"anchor":"about"} -->
<section id="about" class="wp-block-group alignfull waj-section waj-reveal">
	<!-- wp:paragraph {"className":"waj-section__label alignwide"} -->
	<p class="waj-section__label alignwide">About &amp; CV</p>
	<!-- /wp:paragraph -->

	<!-- wp:columns {"align":"wide","style":{"spacing":{"blockGap":{"left":"var:preset|spacing|60"}}}} -->
	<div class="wp-block-columns alignwide">
		<!-- wp:column {"width":"58%"} -->
		<div class="wp-block-column" style="flex-basis:58%">
			<!-- wp:heading {"level":2} -->
			<h2 class="wp-block-heading">I build the bridge between your ads and the booking you actually wanted.</h2>
			<!-- /wp:heading -->

			<!-- wp:paragraph -->
			<p>I’m William Antwine Johnson — foundational skills in landing page optimization and lead generation for hospitality, private membership clubs, and tourism. I work with Cursor, WordPress block themes, Figma, SureContact, and paid search on Google and YouTube. Actively learning X ads. Available for operators who want a direct path from ad to booking.</p>
			<!-- /wp:paragraph -->

			<!-- wp:buttons -->
			<div class="wp-block-buttons">
				<!-- wp:button -->
				<div class="wp-block-button"><a class="wp-block-button__link wp-element-button" href="<?php echo esc_url( $cv ); ?>">Download CV / resume</a></div>
				<!-- /wp:button -->
			</div>
			<!-- /wp:buttons -->
		</div>
		<!-- /wp:column -->

		<!-- wp:column {"width":"42%"} -->
		<div class="wp-block-column" style="flex-basis:42%">
			<!-- wp:heading {"level":3} -->
			<h3 class="wp-block-heading">Skill set</h3>
			<!-- /wp:heading -->

			<!-- wp:html -->
			<ul class="waj-skills">
				<li>Cursor</li>
				<li>WordPress (block themes)</li>
				<li>Figma</li>
				<li>SureContact / email CRM</li>
				<li>Google Ads</li>
				<li>YouTube Ads</li>
				<li>Landing page optimization</li>
				<li>Lead generation</li>
				<li class="is-learning">X Ads — learning</li>
			</ul>
			<!-- /wp:html -->
		</div>
		<!-- /wp:column -->
	</div>
	<!-- /wp:columns -->
</section>
<!-- /wp:group -->
