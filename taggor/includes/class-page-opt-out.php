<?php
/**
 * Turning Taggor off on one page.
 *
 * @package Taggor
 */

namespace Taggor;

use WP_Post;

defined( 'ABSPATH' ) || exit;

/**
 * A checkbox in the editor of every public post type: "Do not load Taggor on this page". The
 * choice is one post meta value, read when that page is the one being shown; lists, archives and
 * the home of posts always load Taggor.
 */
final class Page_Opt_Out {

	public const META_KEY = '_taggor_disable_loader';

	private const NONCE_ACTION = 'taggor_page_opt_out';
	private const NONCE_FIELD  = 'taggor_page_opt_out_nonce';
	private const FIELD        = 'taggor_disable_loader';

	/**
	 * Hooks the meta box and its save. Side effects: two `add_action` calls.
	 */
	public function register(): void {
		add_action( 'add_meta_boxes', array( $this, 'add_meta_box' ) );
		add_action( 'save_post', array( $this, 'save' ) );
	}

	/**
	 * Whether the page being shown turned Taggor off.
	 *
	 * @return bool True only on the single view of a post whose box is ticked.
	 */
	public function applies_to_current_request(): bool {
		return is_singular() && $this->is_disabled( (int) get_queried_object_id() );
	}

	/**
	 * Whether a post turned Taggor off.
	 *
	 * @param int $post_id The post.
	 * @return bool
	 */
	public function is_disabled( int $post_id ): bool {
		return $post_id > 0 && '1' === get_post_meta( $post_id, self::META_KEY, true );
	}

	/**
	 * Adds the box to the editor of the public post types.
	 *
	 * @param string $post_type The post type being edited.
	 */
	public function add_meta_box( string $post_type ): void {
		$public = get_post_types( array( 'public' => true ) );
		unset( $public['attachment'] );
		if ( ! in_array( $post_type, $public, true ) ) {
			return;
		}
		add_meta_box(
			'taggor-page-opt-out',
			__( 'Taggor', 'taggor' ),
			array( $this, 'render_meta_box' ),
			$post_type,
			'side'
		);
	}

	/**
	 * Prints the box.
	 *
	 * @param WP_Post $post The post being edited.
	 */
	public function render_meta_box( WP_Post $post ): void {
		wp_nonce_field( self::NONCE_ACTION, self::NONCE_FIELD );
		?>
		<label>
			<input type="checkbox" name="<?php echo esc_attr( self::FIELD ); ?>" value="1" <?php checked( $this->is_disabled( $post->ID ) ); ?> />
			<?php esc_html_e( 'Do not load Taggor on this page', 'taggor' ); ?>
		</label>
		<p class="description">
			<?php esc_html_e( 'Components placed on this page stay as plain tags and show only their fallback content.', 'taggor' ); ?>
		</p>
		<?php
	}

	/**
	 * Saves the box with the post.
	 *
	 * Nothing is stored for an autosave, a revision, a request without the box's nonce or a user
	 * who cannot edit the post.
	 *
	 * @param int $post_id The post being saved.
	 */
	public function save( $post_id ): void {
		$post_id = (int) $post_id;
		$nonce   = isset( $_POST[ self::NONCE_FIELD ] ) ? sanitize_text_field( wp_unslash( $_POST[ self::NONCE_FIELD ] ) ) : '';
		if ( ! wp_verify_nonce( $nonce, self::NONCE_ACTION )
			|| wp_is_post_autosave( $post_id )
			|| wp_is_post_revision( $post_id )
			|| ! current_user_can( 'edit_post', $post_id )
		) {
			return;
		}
		if ( isset( $_POST[ self::FIELD ] ) ) {
			update_post_meta( $post_id, self::META_KEY, '1' );
		} else {
			delete_post_meta( $post_id, self::META_KEY );
		}
	}
}
