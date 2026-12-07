<?php
/**
 * Title: Live convoy / radio broadcast
 * Slug: waj-portfolio/live-broadcast
 * Categories: waj-portfolio
 * Inserter: yes
 */
?>
<!-- wp:group {"tagName":"section","align":"full","className":"waj-section waj-broadcast waj-reveal","layout":{"type":"constrained"},"anchor":"live"} -->
<section id="live" class="wp-block-group alignfull waj-section waj-broadcast waj-reveal">
	<!-- wp:html -->
	<div data-waj-broadcast-slot="status" class="alignwide"></div>
	<!-- /wp:html -->

	<!-- wp:heading {"align":"wide","level":2} -->
	<h2 class="wp-block-heading alignwide">Live tips while campaigns run.</h2>
	<!-- /wp:heading -->

	<!-- wp:paragraph {"className":"alignwide"} -->
	<p class="alignwide">Ads, landing pages, booking follow-up — video or Convoy radio.</p>
	<!-- /wp:paragraph -->

	<!-- wp:columns {"align":"wide","style":{"spacing":{"blockGap":{"left":"var:preset|spacing|50"}}}} -->
	<div class="wp-block-columns alignwide">
		<!-- wp:column {"width":"62%"} -->
		<div class="wp-block-column" style="flex-basis:62%">
			<!-- wp:html -->
			<div data-waj-broadcast-slot="player"></div>
			<!-- /wp:html -->
		</div>
		<!-- /wp:column -->

		<!-- wp:column {"width":"38%"} -->
		<div class="wp-block-column" style="flex-basis:38%">
			<!-- wp:heading {"level":3} -->
			<h3 class="wp-block-heading">What you’ll hear</h3>
			<!-- /wp:heading -->

			<!-- wp:list -->
			<ul class="wp-block-list">
				<!-- wp:list-item -->
				<li>Booking pages leaking paid traffic</li>
				<!-- /wp:list-item -->
				<!-- wp:list-item -->
				<li>Sane Google &amp; YouTube budgets</li>
				<!-- /wp:list-item -->
				<!-- wp:list-item -->
				<li>CRM follow-up that sticks</li>
				<!-- /wp:list-item -->
				<!-- wp:list-item -->
				<li>X ads — learning in public</li>
				<!-- /wp:list-item -->
			</ul>
			<!-- /wp:list -->

			<!-- wp:html -->
			<div data-waj-broadcast-slot="schedule"></div>
			<!-- /wp:html -->
		</div>
		<!-- /wp:column -->
	</div>
	<!-- /wp:columns -->
</section>
<!-- /wp:group -->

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
