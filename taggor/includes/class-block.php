<?php
/**
 * The `taggor/component` block.
 *
 * @package Taggor
 */

namespace Taggor;

defined( 'ABSPATH' ) || exit;

/**
 * Registers the block from `blocks/component/block.json` and renders it on the server.
 *
 * The block is dynamic: the post stores the component's tag and its attributes as data, and the
 * HTML is written on every view by `Tag_Renderer`, the same code the shortcode uses. A new
 * version of the component in Taggor therefore never invalidates saved posts.
 *
 * The editor script gets the public facts it needs (the loader's address, whether a site is
 * chosen, the settings screen's address for those who may open it) as one inline object. The API key is
 * never part of it: the editor reads components through the plugin's REST routes.
 */
final class Block {

	public const NAME = 'taggor/component';

	/**
	 * The handle WordPress derives for the `editorScript` of block.json.
	 */
	public const EDITOR_SCRIPT_HANDLE = 'taggor-component-editor-script';

	/**
	 * Absolute path of the plugin's folder, without a trailing slash.
	 *
	 * @var string
	 */
	private $plugin_dir;

	/**
	 * The loader, for the address the editor preview loads.
	 *
	 * @var Loader
	 */
	private $loader;

	/**
	 * Creates the block.
	 *
	 * @param string $plugin_dir Absolute path of the plugin's folder.
	 * @param Loader $loader     The loader.
	 */
	public function __construct( string $plugin_dir, Loader $loader ) {
		$this->plugin_dir = untrailingslashit( $plugin_dir );
		$this->loader     = $loader;
	}

	/**
	 * Hooks the registration. Side effects: two `add_action` calls.
	 */
	public function register(): void {
		add_action( 'init', array( $this, 'register_block' ) );
		add_action( 'enqueue_block_editor_assets', array( $this, 'configure_editor' ) );
	}

	/**
	 * Registers the block type with its server render.
	 */
	public function register_block(): void {
		register_block_type(
			$this->plugin_dir . '/blocks/component',
			array( 'render_callback' => array( $this, 'render' ) )
		);
		wp_set_script_translations( self::EDITOR_SCRIPT_HANDLE, 'taggor', $this->plugin_dir . '/languages' );
	}

	/**
	 * Renders one block: the component's tag with the saved attributes.
	 *
	 * @param mixed $attributes The block's attributes: `component` (the tag), `attributes`
	 *                          (attribute name to text, or `true` for an HTML boolean) and
	 *                          `content` (the text the editor typed for the inside of the tag).
	 * @return string The same HTML the shortcode writes for the same tag, attributes and content
	 *                (its enclosing form); an empty string while no component is chosen. The
	 *                content goes through `wp_kses_post` and is never an attribute. No side effects.
	 */
	public function render( $attributes ): string {
		$attributes = is_array( $attributes ) ? $attributes : array();
		$values     = $attributes['attributes'] ?? array();
		$content    = $attributes['content'] ?? '';
		// The content lives in the block's comment, which WordPress does not filter when a post
		// is saved, so it is filtered here, on every view.
		$inner = is_string( $content ) ? wp_kses_post( $content ) : '';
		return Tag_Renderer::render( $attributes['component'] ?? '', is_array( $values ) ? $values : array(), $inner );
	}

	/**
	 * Gives the editor script its configuration, before the script runs.
	 */
	public function configure_editor(): void {
		$config = array(
			'loaderUrl'   => $this->loader->url(),
			'settingsUrl' => Admin_Page::can_manage() ? Admin_Page::url() : null,
		);
		wp_add_inline_script(
			self::EDITOR_SCRIPT_HANDLE,
			'window.taggorBlockEditor = ' . wp_json_encode( $config, JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_SLASHES ) . ';',
			'before'
		);
	}
}
