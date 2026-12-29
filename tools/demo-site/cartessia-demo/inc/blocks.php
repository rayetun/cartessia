<?php
/**
 * Block markup helpers.
 *
 * Every page the demo builds is serialized block markup, so it opens in the
 * editor without "unexpected content" warnings. Core blocks whose saved HTML
 * matters are written to match their save() output; bespoke pieces (the
 * screen-reader caption strip, the timeline) are Custom HTML blocks, which the
 * editor never re-validates.
 *
 * @package CartessiaDemo
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Serialize one block.
 *
 * @param string      $name  Block name; "core/" may be left off.
 * @param array       $attrs Block attributes.
 * @param string|null $inner Inner markup, or null for a self-closing block.
 * @return string
 */
function cartessia_demo_block( $name, $attrs = array(), $inner = null ) {
	$name  = 0 === strpos( $name, 'core/' ) ? substr( $name, 5 ) : $name;
	$attrs = array_filter(
		$attrs,
		static function ( $value ) {
			return null !== $value && '' !== $value && array() !== $value;
		}
	);
	$json = $attrs ? ' ' . serialize_block_attributes( $attrs ) : '';
	if ( null === $inner ) {
		return '<!-- wp:' . $name . $json . ' /-->';
	}
	return '<!-- wp:' . $name . $json . ' -->' . $inner . '<!-- /wp:' . $name . ' -->';
}

/**
 * A Custom HTML block.
 *
 * @param string $html Markup.
 * @return string
 */
function cartessia_demo_html( $html ) {
	return cartessia_demo_block( 'html', array(), trim( $html ) );
}

/**
 * Join class names, skipping empties.
 *
 * @param string ...$classes Class names.
 * @return string
 */
function cartessia_demo_classes( ...$classes ) {
	return trim( implode( ' ', array_filter( $classes ) ) );
}

/**
 * A paragraph block.
 *
 * @param string $html  Inline HTML.
 * @param string $class Extra class.
 * @return string
 */
function cartessia_demo_p( $html, $class = '' ) {
	$attr = $class ? ' class="' . esc_attr( $class ) . '"' : '';
	return cartessia_demo_block( 'paragraph', array( 'className' => $class ), '<p' . $attr . '>' . $html . '</p>' );
}

/**
 * A heading block.
 *
 * @param string $html   Inline HTML.
 * @param int    $level  1-6.
 * @param string $class  Extra class.
 * @param string $anchor HTML id.
 * @return string
 */
function cartessia_demo_h( $html, $level = 2, $class = '', $anchor = '' ) {
	$attrs = array(
		'level'     => 2 === $level ? null : $level,
		'className' => $class,
		'anchor'    => $anchor,
	);
	$tag   = 'h' . (int) $level;
	$id    = $anchor ? ' id="' . esc_attr( $anchor ) . '"' : '';
	return cartessia_demo_block(
		'heading',
		$attrs,
		'<' . $tag . ' class="' . esc_attr( cartessia_demo_classes( 'wp-block-heading', $class ) ) . '"' . $id . '>' . $html . '</' . $tag . '>'
	);
}

/**
 * A group block.
 *
 * @param string $inner Inner blocks.
 * @param array  $args  { tag, class, anchor }.
 * @return string
 */
function cartessia_demo_group( $inner, $args = array() ) {
	$tag    = isset( $args['tag'] ) ? $args['tag'] : 'div';
	$class  = isset( $args['class'] ) ? $args['class'] : '';
	$anchor = isset( $args['anchor'] ) ? $args['anchor'] : '';
	$attrs  = array(
		'tagName'   => 'div' === $tag ? null : $tag,
		'anchor'    => $anchor,
		'className' => $class,
		'layout'    => array( 'type' => 'default' ),
	);
	$id = $anchor ? ' id="' . esc_attr( $anchor ) . '"' : '';
	return cartessia_demo_block(
		'group',
		$attrs,
		'<' . $tag . $id . ' class="' . esc_attr( cartessia_demo_classes( 'wp-block-group', $class ) ) . '">' . $inner . '</' . $tag . '>'
	);
}

/**
 * A row of button blocks.
 *
 * @param array  $buttons List of { text, url, style ('fill'|'outline') }.
 * @param string $class   Extra class on the row.
 * @return string
 */
function cartessia_demo_buttons( $buttons, $class = '' ) {
	$inner = '';
	foreach ( $buttons as $button ) {
		$outline = isset( $button['style'] ) && 'outline' === $button['style'];
		$bclass  = $outline ? 'is-style-outline' : '';
		$inner  .= cartessia_demo_block(
			'button',
			array( 'className' => $bclass ),
			'<div class="' . esc_attr( cartessia_demo_classes( 'wp-block-button', $bclass ) ) . '"><a class="wp-block-button__link wp-element-button" href="' . esc_url( $button['url'] ) . '">' . esc_html( $button['text'] ) . '</a></div>'
		);
	}
	return cartessia_demo_block(
		'buttons',
		array( 'className' => $class ),
		'<div class="' . esc_attr( cartessia_demo_classes( 'wp-block-buttons', $class ) ) . '">' . $inner . '</div>'
	);
}

/**
 * The Cartessia mark (cart with three swatches) as inline SVG.
 *
 * @param int $size Pixel size.
 * @return string
 */
function cartessia_demo_logo_svg( $size = 34 ) {
	return '<svg width="' . (int) $size . '" height="' . (int) $size . '" viewBox="0 0 256 256" aria-hidden="true" focusable="false">'
		. '<path d="M36 100 L58 100 L84 130" fill="none" stroke="#0b7466" stroke-width="16" stroke-linecap="round" stroke-linejoin="round"/>'
		. '<circle cx="118" cy="120" r="17" fill="#e5486a"/><circle cx="146" cy="116" r="17" fill="#f2b33d"/><circle cx="174" cy="120" r="17" fill="#7c62e8"/>'
		. '<path d="M94 128 L198 128 Q206 128 204 136 L189 179 Q187 186 179 186 L109 186 Q101 186 99 179 L84 136 Q82 128 90 128 Z" fill="#0e8a7b"/>'
		. '<circle cx="114" cy="212" r="15" fill="#0b7466"/><circle cx="178" cy="212" r="15" fill="#0b7466"/></svg>';
}

/**
 * The screen-reader caption strip under a demo.
 *
 * Hidden from assistive technology: screen-reader users already hear the
 * controls themselves. demo.js fills it with the focused control's name and
 * role, and with whatever the blocks' own live regions announce.
 *
 * @param string $hint  First line shown before anything happens.
 * @param bool   $large Use the taller strip (hero).
 * @return string
 */
function cartessia_demo_readout( $hint, $large = false ) {
	return '<div class="cd-readout' . ( $large ? ' cd-readout--stage' : '' ) . '" aria-hidden="true" data-cd-readout>'
		. '<p class="cd-readout__head"><span>What a screen reader says</span>'
		. ( $large ? '<span class="cd-readout__legend"><span>Focus</span><span class="is-live">Announcement</span></span>' : '' )
		. '</p><ol class="cd-readout__lines"><li class="cd-readout__hint">' . esc_html( $hint ) . '</li></ol></div>';
}
