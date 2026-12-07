<?php
/**
 * Title: WordPress posts
 * Slug: waj-portfolio/posts-listings
 * Categories: waj-portfolio
 * Inserter: yes
 */
?>
<!-- wp:group {"tagName":"section","align":"full","className":"waj-section waj-reveal","layout":{"type":"constrained"},"anchor":"posts"} -->
<section id="posts" class="wp-block-group alignfull waj-section waj-reveal">
	<!-- wp:paragraph {"className":"waj-section__label alignwide"} -->
	<p class="waj-section__label alignwide">WordPress posts</p>
	<!-- /wp:paragraph -->

	<!-- wp:heading {"align":"wide","level":2} -->
	<h2 class="wp-block-heading alignwide">Written notes you can open and reuse.</h2>
	<!-- /wp:heading -->

	<!-- wp:paragraph {"className":"alignwide"} -->
	<p class="alignwide">Longer walkthroughs on landing pages, X ads, and lead follow-up — published as WordPress posts.</p>
	<!-- /wp:paragraph -->

	<!-- wp:query {"queryId":21,"query":{"perPage":3,"pages":0,"offset":0,"postType":"post","order":"desc","orderBy":"date","author":"","search":"","exclude":[],"sticky":"exclude","inherit":false},"align":"wide","className":"waj-posts-grid"} -->
	<div class="wp-block-query alignwide waj-posts-grid">
		<!-- wp:post-template {"layout":{"type":"grid","columnCount":3}} -->
			<!-- wp:group {"className":"waj-post-card","layout":{"type":"constrained"}} -->
			<div class="wp-block-group waj-post-card">
				<!-- wp:post-featured-image {"isLink":true,"aspectRatio":"16/9"} /-->
				<!-- wp:post-title {"isLink":true,"level":3} /-->
				<!-- wp:post-excerpt {"moreText":"Read the note"} /-->
			</div>
			<!-- /wp:group -->
		<!-- /wp:post-template -->

		<!-- wp:query-no-results -->
			<!-- wp:paragraph {"placeholder":"Add a post in WP Admin to fill this section.","className":"waj-posts-empty"} -->
			<p class="waj-posts-empty">Publish a post in WordPress and it will show up here.</p>
			<!-- /wp:paragraph -->
		<!-- /wp:query-no-results -->
	</div>
	<!-- /wp:query -->
</section>
<!-- /wp:group -->
