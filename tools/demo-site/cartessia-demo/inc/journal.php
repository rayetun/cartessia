<?php
/**
 * The blog: topics, reading time, and the server-rendered pieces the blog
 * templates are built from.
 *
 * Every article belongs to one topic (a category). The blog page leads with
 * the newest article and then lists the rest by topic; the article page has
 * a header, an "On this page" list built from its section headings, and two
 * articles to read next.
 *
 * @package CartessiaDemo
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Address of the articles page: the posts page, or /articles/ before one exists.
 *
 * @return string
 */
function cartessia_demo_articles_url() {
	$id = (int) get_option( 'page_for_posts' );
	return $id && 'page' === get_post_type( $id ) ? get_permalink( $id ) : home_url( '/articles/' );
}

/**
 * The topics, in the order the blog page lists them.
 *
 * @return array<string,array{name:string,blurb:string}>
 */
function cartessia_demo_topics() {
	return array(
		'tested' => array(
			'name'  => 'Tested comparisons',
			'blurb' => 'We install each plugin on the same store and run the same keyboard, screen reader and axe checks. Versions and test dates are in every article.',
		),
		'guides' => array(
			'name'  => 'Guides',
			'blurb' => 'How to check a store yourself, and how accessible storefront controls are built.',
		),
		'law'    => array(
			'name'  => 'Law and compliance',
			'blurb' => 'What the European Accessibility Act and US case law ask of online stores.',
		),
	);
}

/**
 * Pick an article's topic from its front matter.
 *
 * A `topic:` key wins. Otherwise: "compared" or "tested" in the title makes it
 * a tested comparison, legal tags make it law, and the rest are guides.
 *
 * @param array<string,mixed> $meta Front matter.
 * @return string Topic slug.
 */
function cartessia_demo_topic_for( $meta ) {
	if ( ! empty( $meta['topic'] ) && isset( cartessia_demo_topics()[ $meta['topic'] ] ) ) {
		return $meta['topic'];
	}
	$title = strtolower( isset( $meta['title'] ) ? $meta['title'] : '' );
	if ( false !== strpos( $title, 'compared' ) || preg_match( '/\btested\b/', $title ) ) {
		return 'tested';
	}
	$tags = array_map( 'strtolower', isset( $meta['tags'] ) && is_array( $meta['tags'] ) ? $meta['tags'] : array() );
	if ( array_intersect( $tags, array( 'eaa', 'ada', 'compliance', 'overlays', 'law' ) ) ) {
		return 'law';
	}
	return 'guides';
}

/**
 * Put a post in its topic's category, creating the category if needed.
 *
 * @param int    $post_id Post ID.
 * @param string $topic   Topic slug.
 * @return void
 */
function cartessia_demo_set_topic( $post_id, $topic ) {
	$topics = cartessia_demo_topics();
	$term   = get_term_by( 'slug', $topic, 'category' );
	if ( ! $term ) {
		$made = wp_insert_term(
			$topics[ $topic ]['name'],
			'category',
			array(
				'slug'        => $topic,
				'description' => $topics[ $topic ]['blurb'],
			)
		);
		if ( is_wp_error( $made ) ) {
			return;
		}
		$term_id = (int) $made['term_id'];
	} else {
		$term_id = (int) $term->term_id;
	}
	wp_set_post_categories( $post_id, array( $term_id ), false );
}

/**
 * A post's topic slug, from its category.
 *
 * @param int $post_id Post ID.
 * @return string Topic slug, or ''.
 */
function cartessia_demo_post_topic( $post_id ) {
	$topics = cartessia_demo_topics();
	foreach ( wp_get_post_categories( $post_id, array( 'fields' => 'slugs' ) ) as $slug ) {
		if ( isset( $topics[ $slug ] ) ) {
			return $slug;
		}
	}
	return '';
}

/**
 * Minutes to read, at 230 words a minute.
 *
 * @param string $markdown Article body.
 * @return int
 */
function cartessia_demo_reading_minutes( $markdown ) {
	$text  = preg_replace( '/```.*?```/s', ' ', $markdown );
	$words = str_word_count( wp_strip_all_tags( (string) $text ) );
	return max( 1, (int) ceil( $words / 230 ) );
}

/**
 * "6 min read" for a post.
 *
 * @param int $post_id Post ID.
 * @return string
 */
function cartessia_demo_minutes_label( $post_id ) {
	$minutes = (int) get_post_meta( $post_id, '_cartessia_demo_minutes', true );
	return $minutes ? $minutes . ' min read' : '';
}

/**
 * Published articles, newest first.
 *
 * @param array<string,mixed> $args Extra WP_Query args.
 * @return WP_Post[]
 */
function cartessia_demo_journal_posts( $args = array() ) {
	return get_posts(
		array_merge(
			array(
				'post_type'        => 'post',
				'post_status'      => 'publish',
				'posts_per_page'   => 100,
				'orderby'          => 'date',
				'order'            => 'DESC',
				'suppress_filters' => false,
			),
			$args
		)
	);
}

/**
 * The topic name, linked to its section on the blog page.
 *
 * @param string $topic Topic slug.
 * @return string HTML.
 */
function cartessia_demo_topic_link( $topic ) {
	$topics = cartessia_demo_topics();
	if ( ! isset( $topics[ $topic ] ) ) {
		return '';
	}
	return '<a class="cd-topic" href="' . esc_url( cartessia_demo_articles_url() . '#' . $topic ) . '">' . esc_html( $topics[ $topic ]['name'] ) . '</a>';
}

/**
 * Date and reading time, as a small line of meta.
 *
 * @param WP_Post $post The post.
 * @return string HTML.
 */
function cartessia_demo_meta_line( $post ) {
	$minutes = cartessia_demo_minutes_label( $post->ID );
	return '<p class="cd-meta"><time datetime="' . esc_attr( get_the_date( 'c', $post ) ) . '">' . esc_html( get_the_date( 'j F Y', $post ) ) . '</time>'
		. ( $minutes ? '<span>' . esc_html( $minutes ) . '</span>' : '' ) . '</p>';
}

/**
 * The lead article: cover, topic, title, description and meta.
 *
 * @param WP_Post $post    The post.
 * @param int     $heading Heading level for the title.
 * @return string HTML.
 */
function cartessia_demo_lead_markup( $post, $heading ) {
	$tag   = 'h' . (int) $heading;
	$cover = get_post_thumbnail_id( $post );
	return '<article class="cd-feature">'
		. ( $cover ? '<a class="cd-feature__cover" href="' . esc_url( get_permalink( $post ) ) . '" tabindex="-1" aria-hidden="true">' . wp_get_attachment_image( $cover, 'large', false, array( 'alt' => '', 'sizes' => '(min-width: 960px) 640px, 100vw' ) ) . '</a>' : '' )
		. '<div class="cd-feature__body">'
		. cartessia_demo_topic_link( cartessia_demo_post_topic( $post->ID ) )
		. '<' . $tag . ' class="cd-feature__title"><a href="' . esc_url( get_permalink( $post ) ) . '">' . esc_html( get_the_title( $post ) ) . '</a></' . $tag . '>'
		. '<p class="cd-feature__dek">' . esc_html( get_the_excerpt( $post ) ) . '</p>'
		. cartessia_demo_meta_line( $post )
		. '</div></article>';
}

/**
 * One row in a list of articles: title, description, meta.
 *
 * @param WP_Post $post      The post.
 * @param int     $heading   Heading level for the title.
 * @param bool    $show_dek  Whether to show the description.
 * @param bool    $show_topic Whether to show the topic.
 * @return string HTML.
 */
function cartessia_demo_row_markup( $post, $heading, $show_dek = true, $show_topic = false ) {
	$tag = 'h' . (int) $heading;
	return '<li class="cd-row">'
		. ( $show_topic ? cartessia_demo_topic_link( cartessia_demo_post_topic( $post->ID ) ) : '' )
		. '<' . $tag . ' class="cd-row__title"><a href="' . esc_url( get_permalink( $post ) ) . '">' . esc_html( get_the_title( $post ) ) . '</a></' . $tag . '>'
		. ( $show_dek ? '<p class="cd-row__dek">' . esc_html( get_the_excerpt( $post ) ) . '</p>' : '' )
		. cartessia_demo_meta_line( $post )
		. '</li>';
}

/**
 * Home page section: the newest article large, the next three beside it.
 *
 * @return string HTML.
 */
function cartessia_demo_render_latest() {
	$posts = cartessia_demo_journal_posts( array( 'posts_per_page' => 4 ) );
	if ( ! $posts ) {
		return '';
	}
	$lead = array_shift( $posts );
	$rows = '';
	foreach ( $posts as $post ) {
		$rows .= cartessia_demo_row_markup( $post, 3, false, true );
	}
	return '<div class="cd-latest">'
		. cartessia_demo_lead_markup( $lead, 3 )
		. ( $rows ? '<ul class="cd-rows cd-rows--compact" aria-label="More articles">' . $rows . '</ul>' : '' )
		. '</div>';
}

/**
 * Blog page: heading, topic links, the newest article, then each topic.
 *
 * @return string HTML.
 */
function cartessia_demo_render_journal() {
	$posts  = cartessia_demo_journal_posts();
	$topics = cartessia_demo_topics();
	$lead   = $posts ? array_shift( $posts ) : null;

	$groups = array_fill_keys( array_keys( $topics ), array() );
	foreach ( $posts as $post ) {
		$topic = cartessia_demo_post_topic( $post->ID );
		$groups[ $topic ? $topic : 'guides' ][] = $post;
	}

	$nav = '';
	foreach ( $topics as $slug => $topic ) {
		$count = count( $groups[ $slug ] ) + ( $lead && cartessia_demo_post_topic( $lead->ID ) === $slug ? 1 : 0 );
		if ( $count ) {
			$nav .= '<li><a href="#' . esc_attr( $slug ) . '">' . esc_html( $topic['name'] ) . ' <span class="cd-count">' . esc_html( (string) $count ) . '</span></a></li>';
		}
	}

	$html = '<header class="cd-journal__head">'
		. '<h1>Articles</h1>'
		. '<p class="cd-journal__lede">Accessibility for WooCommerce stores: plugins we have tested, checks you can run yourself, and what the law asks.</p>'
		. ( $nav ? '<nav aria-label="Topics"><ul class="cd-topics">' . $nav . '</ul></nav>' : '' )
		. '</header>';

	if ( $lead ) {
		$html .= '<section class="cd-journal__lead" aria-labelledby="cd-newest"><h2 class="screen-reader-text" id="cd-newest">Newest article</h2>' . cartessia_demo_lead_markup( $lead, 3 ) . '</section>';
	}

	foreach ( $topics as $slug => $topic ) {
		$in = $groups[ $slug ];
		// The lead counts towards its topic: point to it rather than leave an empty section.
		$lead_here = $lead && cartessia_demo_post_topic( $lead->ID ) === $slug;
		if ( ! $in && ! $lead_here ) {
			continue;
		}
		$rows = '';
		foreach ( $in as $post ) {
			$rows .= cartessia_demo_row_markup( $post, 3 );
		}
		$html .= '<section class="cd-topic-section" id="' . esc_attr( $slug ) . '" aria-labelledby="' . esc_attr( $slug ) . '-title">'
			. '<div class="cd-topic-section__head"><h2 id="' . esc_attr( $slug ) . '-title">' . esc_html( $topic['name'] ) . '</h2><p>' . esc_html( $topic['blurb'] ) . '</p></div>'
			. ( $rows ? '<ul class="cd-rows">' . $rows . '</ul>' : '<p class="cd-topic-section__only">The newest article, above, is the only one here so far.</p>' )
			. '</section>';
	}

	return '<div class="cd-journal">' . $html . '</div>';
}

/**
 * Article header: topic, title, description, date and reading time.
 *
 * @return string HTML.
 */
function cartessia_demo_render_article_head() {
	$post = get_post();
	if ( ! $post ) {
		return '';
	}
	return '<header class="cd-article-head">'
		. '<p class="cd-back"><a href="' . esc_url( cartessia_demo_articles_url() ) . '">All articles</a></p>'
		. cartessia_demo_topic_link( cartessia_demo_post_topic( $post->ID ) )
		. '<h1 class="cd-article-head__title">' . esc_html( get_the_title( $post ) ) . '</h1>'
		. ( has_excerpt( $post ) ? '<p class="cd-article-head__dek">' . esc_html( get_the_excerpt( $post ) ) . '</p>' : '' )
		. '<p class="cd-meta"><span>By Rayetun</span><time datetime="' . esc_attr( get_the_date( 'c', $post ) ) . '">' . esc_html( get_the_date( 'j F Y', $post ) ) . '</time>'
		. ( cartessia_demo_minutes_label( $post->ID ) ? '<span>' . esc_html( cartessia_demo_minutes_label( $post->ID ) ) . '</span>' : '' )
		. '</p></header>';
}

/**
 * "On this page": links to the article's section headings.
 *
 * @return string HTML.
 */
function cartessia_demo_render_toc() {
	$post = get_post();
	if ( ! $post ) {
		return '';
	}
	$items = '';
	foreach ( parse_blocks( $post->post_content ) as $block ) {
		if ( 'core/heading' !== $block['blockName'] || empty( $block['attrs']['anchor'] ) ) {
			continue;
		}
		if ( isset( $block['attrs']['level'] ) && 2 !== (int) $block['attrs']['level'] ) {
			continue;
		}
		$text   = trim( wp_strip_all_tags( $block['innerHTML'] ) );
		$items .= '<li><a href="#' . esc_attr( $block['attrs']['anchor'] ) . '">' . esc_html( $text ) . '</a></li>';
	}
	if ( ! $items ) {
		return '';
	}
	return '<nav class="cd-toc" aria-labelledby="cd-toc-title"><h2 class="cd-toc__title" id="cd-toc-title">On this page</h2><ol>' . $items . '</ol></nav>';
}

/**
 * "Keep reading": two articles from the same topic, or the newest others.
 *
 * @return string HTML.
 */
function cartessia_demo_render_related() {
	$post = get_post();
	if ( ! $post ) {
		return '';
	}
	$topic = cartessia_demo_post_topic( $post->ID );
	$picks = $topic ? cartessia_demo_journal_posts(
		array(
			'posts_per_page' => 2,
			'post__not_in'   => array( $post->ID ), // phpcs:ignore WordPressVIPMinimum.Performance.WPQueryParams
			'category_name'  => $topic,
		)
	) : array();
	if ( count( $picks ) < 2 ) {
		$exclude = array_merge( array( $post->ID ), wp_list_pluck( $picks, 'ID' ) );
		$picks   = array_merge(
			$picks,
			cartessia_demo_journal_posts(
				array(
					'posts_per_page' => 2 - count( $picks ),
					'post__not_in'   => $exclude, // phpcs:ignore WordPressVIPMinimum.Performance.WPQueryParams
				)
			)
		);
	}
	if ( ! $picks ) {
		return '';
	}
	$rows = '';
	foreach ( $picks as $pick ) {
		$rows .= cartessia_demo_row_markup( $pick, 3, true, true );
	}
	return '<section class="cd-related" aria-labelledby="cd-related-title"><h2 id="cd-related-title">Keep reading</h2><ul class="cd-rows cd-rows--pair">' . $rows . '</ul></section>';
}

/**
 * Register the blog pieces as server-rendered blocks, so the templates stay
 * ordinary block markup.
 *
 * @return void
 */
function cartessia_demo_register_journal_blocks() {
	$blocks = array(
		'latest'       => 'cartessia_demo_render_latest',
		'journal'      => 'cartessia_demo_render_journal',
		'article-head' => 'cartessia_demo_render_article_head',
		'toc'          => 'cartessia_demo_render_toc',
		'related'      => 'cartessia_demo_render_related',
	);
	foreach ( $blocks as $name => $callback ) {
		register_block_type(
			'cartessia-demo/' . $name,
			array(
				'api_version'     => 3,
				'title'           => 'Cartessia demo: ' . $name,
				'category'        => 'widgets',
				'uses_context'    => array( 'postId' ),
				'render_callback' => static function () use ( $callback ) {
					return call_user_func( $callback );
				},
			)
		);
	}
}
add_action( 'init', 'cartessia_demo_register_journal_blocks' );
