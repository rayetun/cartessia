<?php
/**
 * Blog articles for the public demo site.
 *
 * Articles are Markdown files with a small YAML front matter block, kept in
 * the plugin's articles/ folder with a cover image of the same name
 * (<slug>.webp or <slug>.png). Each build creates or updates one post per
 * file, found again by slug. Nothing here runs for the Live Preview.
 *
 * @package CartessiaDemo
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Split front matter from the Markdown body.
 *
 * Supports the subset the articles use: `key: value`, quoted strings and
 * inline lists like `tags: [a, b]`.
 *
 * @param string $raw File contents.
 * @return array{0:array<string,mixed>,1:string}
 */
function cartessia_demo_front_matter( $raw ) {
	$raw = str_replace( "\r\n", "\n", $raw );
	if ( 0 !== strpos( $raw, "---\n" ) ) {
		return array( array(), $raw );
	}
	$end = strpos( $raw, "\n---", 4 );
	if ( false === $end ) {
		return array( array(), $raw );
	}
	$meta = array();
	foreach ( explode( "\n", substr( $raw, 4, $end - 4 ) ) as $line ) {
		if ( ! preg_match( '/^([A-Za-z_]+):\s*(.*)$/', $line, $m ) ) {
			continue;
		}
		$value = trim( $m[2] );
		if ( preg_match( '/^\[(.*)\]$/', $value, $list ) ) {
			$value = array_values( array_filter( array_map( static function ( $v ) {
				return trim( trim( $v ), '"\'' );
			}, explode( ',', $list[1] ) ) ) );
		} else {
			$value = trim( $value, '"\'' );
		}
		$meta[ $m[1] ] = $value;
	}
	return array( $meta, ltrim( substr( $raw, $end + 4 ), "\n" ) );
}

/**
 * Inline Markdown: code, links, bold, italic. Input is already escaped.
 *
 * @param string $text Escaped text.
 * @return string HTML.
 */
function cartessia_demo_md_inline( $text ) {
	$codes = array();
	$text  = preg_replace_callback(
		'/`([^`]+)`/',
		static function ( $m ) use ( &$codes ) {
			$codes[] = '<code>' . $m[1] . '</code>';
			return "\x1A" . ( count( $codes ) - 1 ) . "\x1A";
		},
		$text
	);
	$text = preg_replace_callback(
		'/\[([^\]]+)\]\(([^)\s]+)\)/',
		static function ( $m ) {
			return '<a href="' . esc_url( html_entity_decode( $m[2] ) ) . '">' . $m[1] . '</a>';
		},
		$text
	);
	$text = preg_replace( '/\*\*(.+?)\*\*/', '<strong>$1</strong>', $text );
	$text = preg_replace( '/(?<![\w*])\*(?!\s)(.+?)(?<!\s)\*(?![\w*])/', '<em>$1</em>', $text );
	$text = preg_replace( '/(?<![\w_])_(?!\s)(.+?)(?<!\s)_(?![\w_])/', '<em>$1</em>', $text );
	return preg_replace_callback(
		"/\x1A(\d+)\x1A/",
		static function ( $m ) use ( $codes ) {
			return $codes[ (int) $m[1] ];
		},
		$text
	);
}

/**
 * Convert the Markdown the articles use to block markup.
 *
 * Headings, paragraphs, bullet and numbered lists, block quotes, code blocks,
 * tables and horizontal rules. Each becomes the matching core block.
 *
 * @param string $md Markdown.
 * @return string Block markup.
 */
function cartessia_demo_markdown( $md ) {
	$lines = explode( "\n", str_replace( "\r\n", "\n", $md ) );
	$out   = '';
	$count = count( $lines );
	$i     = 0;
	$esc   = static function ( $s ) {
		return htmlspecialchars( $s, ENT_NOQUOTES, 'UTF-8' );
	};
	$ids   = array();

	while ( $i < $count ) {
		$line = $lines[ $i ];

		if ( '' === trim( $line ) ) {
			++$i;
			continue;
		}

		// Fenced code.
		if ( preg_match( '/^```/', $line ) ) {
			$code = array();
			++$i;
			while ( $i < $count && ! preg_match( '/^```/', $lines[ $i ] ) ) {
				$code[] = $lines[ $i ];
				++$i;
			}
			++$i;
			$out .= cartessia_demo_block( 'code', array(), '<pre class="wp-block-code"><code>' . htmlspecialchars( implode( "\n", $code ), ENT_QUOTES, 'UTF-8' ) . '</code></pre>' );
			continue;
		}

		// Headings (an article's own H1 is the post title, so # becomes H2).
		if ( preg_match( '/^(#{1,6})\s+(.*)$/', $line, $m ) ) {
			$level = max( 2, strlen( $m[1] ) );
			$text  = cartessia_demo_md_inline( $esc( trim( $m[2] ) ) );
			// Section headings get an anchor for "On this page" and for links.
			$anchor = '';
			if ( 2 === $level ) {
				$base   = sanitize_title( wp_strip_all_tags( $text ) );
				$anchor = $base;
				for ( $n = 2; isset( $ids[ $anchor ] ); ++$n ) {
					$anchor = $base . '-' . $n;
				}
				$ids[ $anchor ] = true;
			}
			$out .= cartessia_demo_h( $text, $level, '', $anchor );
			++$i;
			continue;
		}

		if ( preg_match( '/^(-{3,}|\*{3,})\s*$/', $line ) ) {
			$out .= cartessia_demo_block( 'separator', array(), '<hr class="wp-block-separator has-alpha-channel-opacity"/>' );
			++$i;
			continue;
		}

		// Tables (header row, separator row, body rows).
		if ( 0 === strpos( trim( $line ), '|' ) && $i + 1 < $count && preg_match( '/^\s*\|?\s*:?-{3,}/', $lines[ $i + 1 ] ) ) {
			$row   = static function ( $l ) {
				return array_map( 'trim', explode( '|', trim( trim( $l ), '|' ) ) );
			};
			$head  = $row( $line );
			$i    += 2;
			$html  = '<figure class="wp-block-table"><table><thead><tr>';
			foreach ( $head as $cell ) {
				$html .= '<th>' . cartessia_demo_md_inline( $esc( $cell ) ) . '</th>';
			}
			$html .= '</tr></thead><tbody>';
			while ( $i < $count && 0 === strpos( trim( $lines[ $i ] ), '|' ) ) {
				$html .= '<tr>';
				foreach ( $row( $lines[ $i ] ) as $cell ) {
					$html .= '<td>' . cartessia_demo_md_inline( $esc( $cell ) ) . '</td>';
				}
				$html .= '</tr>';
				++$i;
			}
			$html .= '</tbody></table></figure>';
			$out  .= cartessia_demo_block( 'table', array(), $html );
			continue;
		}

		// Lists.
		if ( preg_match( '/^\s*([-*]|\d+\.)\s+/', $line, $m ) ) {
			$ordered = is_numeric( rtrim( $m[1], '.' ) );
			$items   = array();
			while ( $i < $count && preg_match( '/^\s*([-*]|\d+\.)\s+(.*)$/', $lines[ $i ], $mm ) ) {
				$text = $mm[2];
				++$i;
				// Continuation lines indented under the item.
				while ( $i < $count && preg_match( '/^\s{2,}\S/', $lines[ $i ] ) && ! preg_match( '/^\s*([-*]|\d+\.)\s+/', $lines[ $i ] ) ) {
					$text .= ' ' . trim( $lines[ $i ] );
					++$i;
				}
				$items[] = cartessia_demo_block( 'list-item', array(), '<li>' . cartessia_demo_md_inline( $esc( $text ) ) . '</li>' );
			}
			$tag  = $ordered ? 'ol' : 'ul';
			$out .= cartessia_demo_block( 'list', $ordered ? array( 'ordered' => true ) : array(), '<' . $tag . ' class="wp-block-list">' . implode( '', $items ) . '</' . $tag . '>' );
			continue;
		}

		// Block quote.
		if ( preg_match( '/^>\s?/', $line ) ) {
			$quote = array();
			while ( $i < $count && preg_match( '/^>\s?(.*)$/', $lines[ $i ], $mm ) ) {
				$quote[] = $mm[1];
				++$i;
			}
			$paras = '';
			foreach ( preg_split( '/\n\s*\n/', implode( "\n", $quote ) ) as $para ) {
				$paras .= cartessia_demo_p( cartessia_demo_md_inline( $esc( trim( preg_replace( '/\s+/', ' ', $para ) ) ) ) );
			}
			$out .= cartessia_demo_block( 'quote', array(), '<blockquote class="wp-block-quote">' . $paras . '</blockquote>' );
			continue;
		}

		// Paragraph: gather lines until a blank line or another block starts.
		$para = array();
		while ( $i < $count && '' !== trim( $lines[ $i ] ) && ! preg_match( '/^(#{1,6}\s|```|>|\s*([-*]|\d+\.)\s+|\|)/', $lines[ $i ] ) ) {
			$para[] = trim( $lines[ $i ] );
			++$i;
		}
		if ( $para ) {
			$out .= cartessia_demo_p( cartessia_demo_md_inline( $esc( implode( ' ', $para ) ) ) );
		} else {
			++$i;
		}
	}
	return $out;
}

/**
 * Create or update one post per article file.
 *
 * @return int Number of articles written.
 */
function cartessia_demo_articles() {
	// The uploaded zip carries articles/ inside the plugin; in the repo they
	// sit beside it, in tools/demo-site/articles/.
	$dir = is_dir( CARTESSIA_DEMO_DIR . 'articles/' ) ? CARTESSIA_DEMO_DIR . 'articles/' : dirname( CARTESSIA_DEMO_DIR ) . '/articles/';
	if ( ! is_dir( $dir ) ) {
		return 0;
	}
	$written = 0;
	foreach ( glob( $dir . '*.md' ) as $file ) {
		$slug = basename( $file, '.md' );
		if ( 0 === strpos( $slug, '_' ) ) {
			continue;
		}
		list( $meta, $body ) = cartessia_demo_front_matter( (string) file_get_contents( $file ) ); // phpcs:ignore WordPress.WP.AlternativeFunctions
		if ( empty( $meta['title'] ) || ! empty( $meta['draft'] ) && 'true' === $meta['draft'] ) {
			continue;
		}

		$existing = get_page_by_path( $slug, OBJECT, 'post' );
		$date     = ! empty( $meta['pubDate'] ) ? gmdate( 'Y-m-d 09:00:00', strtotime( $meta['pubDate'] ) ) : current_time( 'mysql' );
		$post_id  = wp_insert_post(
			array(
				'ID'             => $existing ? $existing->ID : 0,
				'post_type'      => 'post',
				'post_status'    => strtotime( $date ) > time() ? 'future' : 'publish',
				'post_name'      => $slug,
				'post_title'     => $meta['title'],
				'post_excerpt'   => isset( $meta['description'] ) ? $meta['description'] : '',
				'post_content'   => wp_slash( cartessia_demo_markdown( $body ) ),
				'post_date'      => $date,
				'post_date_gmt'  => get_gmt_from_date( $date ),
				'comment_status' => 'closed',
				'ping_status'    => 'closed',
			)
		);
		if ( ! $post_id || is_wp_error( $post_id ) ) {
			continue;
		}
		if ( ! empty( $meta['tags'] ) && is_array( $meta['tags'] ) ) {
			wp_set_post_tags( $post_id, $meta['tags'], false );
		}
		cartessia_demo_set_topic( $post_id, cartessia_demo_topic_for( $meta ) );
		update_post_meta( $post_id, '_cartessia_demo_minutes', cartessia_demo_reading_minutes( $body ) );
		foreach ( array( 'webp', 'png', 'jpg' ) as $ext ) {
			if ( file_exists( $dir . $slug . '.' . $ext ) ) {
				$alt   = isset( $meta['coverAlt'] ) ? $meta['coverAlt'] : '';
				$cover = cartessia_demo_article_image( $dir . $slug . '.' . $ext, $alt, $post_id );
				if ( $cover ) {
					set_post_thumbnail( $post_id, $cover );
				}
				break;
			}
		}
		++$written;
	}
	return $written;
}

/**
 * Import an article cover from disk, once per file version.
 *
 * @param string $path    Absolute file path.
 * @param string $alt     Alt text ('' for a decorative cover).
 * @param int    $post_id Parent post.
 * @return int Attachment ID, or 0.
 */
function cartessia_demo_article_image( $path, $alt, $post_id ) {
	$key      = 'cartessia-demo-' . md5_file( $path );
	$existing = get_posts(
		array(
			'post_type'      => 'attachment',
			'post_status'    => 'inherit',
			'meta_key'       => '_cartessia_demo_key', // phpcs:ignore WordPress.DB.SlowDBQuery
			'meta_value'     => $key, // phpcs:ignore WordPress.DB.SlowDBQuery
			'fields'         => 'ids',
			'posts_per_page' => 1,
		)
	);
	if ( $existing ) {
		return (int) $existing[0];
	}
	$uploads = wp_upload_dir();
	$dir     = trailingslashit( $uploads['basedir'] ) . 'cartessia-demo/articles';
	wp_mkdir_p( $dir );
	$target = $dir . '/' . basename( $path );
	copy( $path, $target );
	require_once ABSPATH . 'wp-admin/includes/image.php';
	$type = wp_check_filetype( $target );
	$id   = wp_insert_attachment(
		array(
			'post_mime_type' => $type['type'],
			'post_title'     => get_the_title( $post_id ),
			'post_status'    => 'inherit',
		),
		$target,
		$post_id
	);
	if ( ! $id || is_wp_error( $id ) ) {
		return 0;
	}
	wp_update_attachment_metadata( $id, wp_generate_attachment_metadata( $id, $target ) );
	update_post_meta( $id, '_wp_attachment_image_alt', $alt );
	update_post_meta( $id, '_cartessia_demo_key', $key );
	return (int) $id;
}
