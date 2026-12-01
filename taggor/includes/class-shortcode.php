<?php
/**
 * The `[taggor]` shortcode.
 *
 * @package Taggor
 */

namespace Taggor;

defined( 'ABSPATH' ) || exit;

/**
 * `[taggor component="faq-accordion" multiple /]` writes `<faq-accordion multiple></faq-accordion>`.
 *
 * The component is named by `component`; every other attribute becomes an attribute of the tag,
 * through `Tag_Renderer`. A bare word (`multiple`) is an HTML boolean attribute. The enclosing
 * form, `[taggor component="x-y"]…[/taggor]`, keeps what is between the two as the content of
 * the tag: the fallback the visitor sees until the component loads, and its slots.
 *
 * The closing slash of the short form matters on a page that also uses the enclosing form:
 * without it WordPress's shortcode parser takes everything up to the next `[/taggor]` as the
 * content of the first shortcode. The settings screen and the docs always show the slash.
 *
 * Rendering never calls Taggor: a page with the shortcode costs no request and cannot fail
 * because of one.
 */
final class Shortcode {

	public const TAG = 'taggor';

	/**
	 * The shortcode attribute that names the component.
	 */
	private const COMPONENT = 'component';

	/**
	 * Registers the shortcode. Side effects: one `add_shortcode` call.
	 */
	public function register(): void {
		add_shortcode( self::TAG, array( $this, 'render' ) );
	}

	/**
	 * Renders one use of the shortcode.
	 *
	 * @param array|string $atts    The parsed attributes; WordPress passes an empty string when
	 *                              the shortcode has none.
	 * @param string|null  $content What the enclosing form wraps, or null.
	 * @return string The component's tag, or an empty string when `component` is missing or is
	 *                not a component tag. No side effects.
	 */
	public function render( $atts, $content = null ): string {
		$atts = is_array( $atts ) ? $atts : array();
		$tag  = $atts[ self::COMPONENT ] ?? '';

		$attributes = array();
		foreach ( $atts as $name => $value ) {
			if ( ! is_string( $value ) ) {
				continue;
			}
			if ( is_int( $name ) ) {
				// A bare word: `[taggor component="x-y" multiple]`.
				$attributes[ strtolower( $value ) ] = true;
			} elseif ( self::COMPONENT !== $name ) {
				$attributes[ $name ] = self::text_of( $value );
			}
		}

		// The enclosed content is post content: WordPress filtered it when the post was saved,
		// as it does for the content of every core shortcode.
		$inner = null === $content ? '' : do_shortcode( $content );

		return Tag_Renderer::render( $tag, $attributes, $inner );
	}

	/**
	 * The plain text of a shortcode attribute value.
	 *
	 * Post content is HTML, so the editor stores `&` as `&amp;` and `<` as `&lt;`; the renderer
	 * takes plain text and encodes it again.
	 *
	 * @param string $value The value as WordPress parsed it.
	 * @return string
	 */
	private static function text_of( string $value ): string {
		return html_entity_decode( $value, ENT_QUOTES | ENT_HTML5, 'UTF-8' );
	}
}
