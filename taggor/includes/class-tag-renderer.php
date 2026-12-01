<?php
/**
 * The one place that writes a component's HTML tag.
 *
 * @package Taggor
 */

namespace Taggor;

defined( 'ABSPATH' ) || exit;

/**
 * Builds `<tag attribute="value"></tag>` for a Taggor component.
 *
 * The shortcode and the block both end here, so the two always write the same HTML for the same
 * input. Nothing a visitor or an author types becomes markup: the tag must be a
 * custom element name, every attribute name is checked against an allowlist shape and every value
 * goes through `esc_attr`.
 */
final class Tag_Renderer {

	/**
	 * Longest tag accepted, the limit of the component contract (`MANIFEST_LIMITS.nameMaxLength`).
	 */
	private const TAG_MAX_LENGTH = 64;

	/**
	 * Longest attribute name accepted: the kebab-case form of the longest prop name of the
	 * contract (40 characters, each of which may gain a hyphen).
	 */
	private const ATTRIBUTE_NAME_MAX_LENGTH = 80;

	/**
	 * Names with a hyphen that HTML reserves for SVG and MathML: never custom elements.
	 */
	private const RESERVED_TAGS = array(
		'annotation-xml',
		'color-profile',
		'font-face',
		'font-face-src',
		'font-face-uri',
		'font-face-format',
		'font-face-name',
		'missing-glyph',
	);

	/**
	 * Attributes never written: `style` (page CSS from an author's text) and `is` (it names
	 * another element class). Event handlers are refused by prefix in `is_attribute_name`.
	 */
	private const DENIED_ATTRIBUTES = array( 'style', 'is' );

	/**
	 * Whether a text is a tag a Taggor component can have.
	 *
	 * The same ASCII subset of the HTML custom element names as the component contract: lowercase
	 * letters and digits, starting with a letter, with at least one hyphen. The hyphen is what
	 * keeps `script`, `iframe` and every other built-in element out. (The `D` modifier makes `$`
	 * the very end of the text: without it a trailing newline would pass.)
	 *
	 * @param mixed $tag The candidate.
	 * @return bool
	 */
	public static function is_tag( $tag ): bool {
		return is_string( $tag )
			&& strlen( $tag ) <= self::TAG_MAX_LENGTH
			&& 1 === preg_match( '/^[a-z][a-z0-9]*(?:-[a-z0-9]+)+$/D', $tag )
			&& ! in_array( $tag, self::RESERVED_TAGS, true );
	}

	/**
	 * Whether a text may be written as an attribute name of a component.
	 *
	 * Lowercase letters, digits and hyphens, starting with a letter. A name that starts with `on`
	 * is refused: on any element it would be an inline event handler, and the component contract
	 * forbids props with that prefix, so no component needs one.
	 *
	 * @param mixed $name The candidate.
	 * @return bool
	 */
	public static function is_attribute_name( $name ): bool {
		return is_string( $name )
			&& strlen( $name ) <= self::ATTRIBUTE_NAME_MAX_LENGTH
			&& 1 === preg_match( '/^[a-z][a-z0-9-]*$/D', $name )
			&& 0 !== strpos( $name, 'on' )
			&& ! in_array( $name, self::DENIED_ATTRIBUTES, true );
	}

	/**
	 * Renders the tag of a component.
	 *
	 * @param mixed  $tag        The component's tag (`faq-accordion`).
	 * @param array  $attributes Attribute name to value, as plain text (not HTML: an `&amp;` in a
	 *                           value reaches the component as those five characters). A string or
	 *                           a number is written escaped; `true` writes the bare attribute (an
	 *                           HTML boolean); `false`, `null`, arrays and objects are left out. A
	 *                           name that is not an attribute name is left out too.
	 * @param string $inner_html HTML to put inside the tag (the fallback and the slots of the
	 *                           component). Written as given: the caller passes post content
	 *                           WordPress already filtered, never a value of its own.
	 * @return string The HTML, or an empty string when `$tag` is not a component tag. No side effects.
	 */
	public static function render( $tag, array $attributes = array(), string $inner_html = '' ): string {
		if ( ! self::is_tag( $tag ) ) {
			return '';
		}
		$html = '<' . $tag;
		foreach ( $attributes as $name => $value ) {
			if ( ! self::is_attribute_name( $name ) ) {
				continue;
			}
			if ( true === $value ) {
				$html .= ' ' . $name;
			} elseif ( is_string( $value ) || is_int( $value ) || is_float( $value ) ) {
				$html .= ' ' . $name . '="' . self::escape( (string) $value ) . '"';
			}
		}
		return $html . '>' . $inner_html . '</' . $tag . '>';
	}

	/**
	 * Escapes plain text for an attribute value.
	 *
	 * `esc_attr` alone keeps what already looks like an entity (`&lt;` stays `&lt;`, which the
	 * browser reads as `<`), so every ampersand is encoded first and the component receives
	 * exactly the text given. The ampersand becomes `&#038;`, the form WordPress itself writes:
	 * with `&amp;`, WordPress 6.5 reads `&amp;#60;` as the entity `&#60;` again.
	 *
	 * @param string $text Plain text.
	 * @return string The text, safe inside a double-quoted attribute.
	 */
	private static function escape( string $text ): string {
		return esc_attr( str_replace( '&', '&#038;', $text ) );
	}
}
