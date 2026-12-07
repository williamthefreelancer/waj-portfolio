<?php
/**
 * Title: Upcoming shows
 * Slug: waj-portfolio/upcoming-shows
 * Categories: waj-portfolio
 * Inserter: yes
 */
?>
<!-- wp:group {"tagName":"section","align":"full","className":"waj-section waj-shows waj-reveal","layout":{"type":"constrained"},"anchor":"shows"} -->
<section id="shows" class="wp-block-group alignfull waj-section waj-shows waj-reveal">
	<!-- wp:paragraph {"className":"waj-section__label alignwide"} -->
	<p class="waj-section__label alignwide">Upcoming shows</p>
	<!-- /wp:paragraph -->

	<!-- wp:heading {"align":"wide","level":2} -->
	<h2 class="wp-block-heading alignwide">Register. Join. Replay.</h2>
	<!-- /wp:heading -->

	<!-- wp:paragraph {"className":"alignwide"} -->
	<p class="alignwide">Live sessions with the WAJ Room.</p>
	<!-- /wp:paragraph -->

	<!-- wp:query {"queryId":31,"query":{"perPage":3,"pages":0,"offset":0,"postType":"waj_webinar","order":"desc","orderBy":"date","author":"","search":"","exclude":[],"sticky":"","inherit":false},"align":"wide","className":"waj-posts-grid"} -->
	<div class="wp-block-query alignwide waj-posts-grid">
		<!-- wp:post-template {"layout":{"type":"grid","columnCount":3}} -->
			<!-- wp:group {"className":"waj-post-card","layout":{"type":"constrained"}} -->
			<div class="wp-block-group waj-post-card">
				<!-- wp:post-featured-image {"isLink":true,"aspectRatio":"16/9"} /-->
				<!-- wp:post-title {"isLink":true,"level":3} /-->
				<!-- wp:post-excerpt {"moreText":"Register / join"} /-->
			</div>
			<!-- /wp:group -->
		<!-- /wp:post-template -->

		<!-- wp:query-no-results -->
			<!-- wp:paragraph {"placeholder":"Add a webinar in WP Admin to fill this section.","className":"waj-posts-empty"} -->
			<p class="waj-posts-empty">No shows yet.</p>
			<!-- /wp:paragraph -->
		<!-- /wp:query-no-results -->
	</div>
	<!-- /wp:query -->

	<!-- wp:paragraph {"className":"alignwide waj-shows__all"} -->
	<p class="alignwide waj-shows__all"><a href="/webinars/">All shows →</a></p>
	<!-- /wp:paragraph -->
</section>
<!-- /wp:group -->
