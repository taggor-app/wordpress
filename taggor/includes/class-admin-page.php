<?php
/**
 * The settings screen, Settings > Taggor.
 *
 * @package Taggor
 */

namespace Taggor;

defined( 'ABSPATH' ) || exit;

/**
 * Where an administrator connects the WordPress site to a Taggor site: paste an API key, choose
 * the site and its environment, see the attached components and their shortcodes.
 *
 * Connecting a site makes every page of the website run that Taggor workspace's JavaScript, so
 * the screen is for people WordPress already lets put scripts on the site: `manage_options` and
 * `unfiltered_html` together (`can_manage`). On a multisite network that is the super admin, not
 * the administrator of one site; on a site with `DISALLOW_UNFILTERED_HTML`, nobody.
 *
 * Every change is a form posted to `admin-post.php`; each handler first checks those capabilities
 * and the form's nonce, and ends with a redirect back to the screen carrying a
 * notice code. The screen never prints the API key, only the prefix the Taggor portal lists it
 * by. When Taggor does not answer, the screen says so and shows what it has stored; public pages
 * are not affected, because they never call Taggor.
 */
final class Admin_Page {

	public const SLUG = 'taggor';

	public const ACTION_CONNECT     = 'taggor_connect';
	public const ACTION_SELECT_SITE = 'taggor_select_site';
	public const ACTION_REFRESH     = 'taggor_refresh';
	public const ACTION_DISCONNECT  = 'taggor_disconnect';

	public const FIELD_API_KEY     = 'taggor_new_api_key';
	public const FIELD_SITE_ID     = 'taggor_site_id';
	public const FIELD_ENVIRONMENT = 'taggor_environment';

	private const CAPABILITY   = 'manage_options';
	private const SCRIPT_CAP   = 'unfiltered_html';
	private const NOTICE_ARG   = 'taggor-notice';
	private const NOTICE_NONCE = 'taggor_notice';

	/**
	 * The stored settings.
	 *
	 * @var Settings
	 */
	private $settings;

	/**
	 * The component catalog.
	 *
	 * @var Component_Catalog
	 */
	private $catalog;

	/**
	 * Builds the API client for a key: `fn( string $api_key ): Api_Client`.
	 *
	 * @var callable
	 */
	private $client_factory;

	/**
	 * The plugin's basename (`taggor/taggor.php`), for the Plugins screen link.
	 *
	 * @var string
	 */
	private $plugin_basename;

	/**
	 * Creates the screen.
	 *
	 * @param Settings          $settings        The stored settings.
	 * @param Component_Catalog $catalog         The component catalog.
	 * @param callable          $client_factory  `fn( string $api_key ): Api_Client`.
	 * @param string            $plugin_basename The plugin's basename.
	 */
	public function __construct( Settings $settings, Component_Catalog $catalog, callable $client_factory, string $plugin_basename ) {
		$this->settings        = $settings;
		$this->catalog         = $catalog;
		$this->client_factory  = $client_factory;
		$this->plugin_basename = $plugin_basename;
	}

	/**
	 * Whether the current user may open the screen and change the connection.
	 *
	 * @return bool True for a user who can manage options and may post unfiltered HTML.
	 */
	public static function can_manage(): bool {
		return current_user_can( self::CAPABILITY ) && current_user_can( self::SCRIPT_CAP );
	}

	/**
	 * The address of the screen.
	 *
	 * @return string
	 */
	public static function url(): string {
		return admin_url( 'options-general.php?page=' . self::SLUG );
	}

	/**
	 * Hooks the menu entry, the four form handlers and the Plugins screen link.
	 */
	public function register(): void {
		add_action( 'admin_menu', array( $this, 'add_menu' ) );
		add_action( 'admin_post_' . self::ACTION_CONNECT, array( $this, 'handle_connect' ) );
		add_action( 'admin_post_' . self::ACTION_SELECT_SITE, array( $this, 'handle_select_site' ) );
		add_action( 'admin_post_' . self::ACTION_REFRESH, array( $this, 'handle_refresh' ) );
		add_action( 'admin_post_' . self::ACTION_DISCONNECT, array( $this, 'handle_disconnect' ) );
		add_filter( 'plugin_action_links_' . $this->plugin_basename, array( $this, 'add_settings_link' ) );
	}

	/**
	 * Adds "Taggor" under Settings, for the users `can_manage` accepts.
	 */
	public function add_menu(): void {
		if ( ! self::can_manage() ) {
			return;
		}
		add_options_page(
			__( 'Taggor', 'taggor' ),
			__( 'Taggor', 'taggor' ),
			self::CAPABILITY,
			self::SLUG,
			array( $this, 'render' )
		);
	}

	/**
	 * Adds a "Settings" link to the plugin's row on the Plugins screen.
	 *
	 * @param mixed $links The row's links.
	 * @return mixed The links, with ours first.
	 */
	public function add_settings_link( $links ) {
		if ( ! is_array( $links ) || ! self::can_manage() ) {
			return $links;
		}
		array_unshift( $links, '<a href="' . esc_url( self::url() ) . '">' . esc_html__( 'Settings', 'taggor' ) . '</a>' );
		return $links;
	}

	/**
	 * Saves a pasted API key, after Taggor accepted it.
	 *
	 * The key is stored only when `GET /v1/sites` answers with it; a refused key, or Taggor not
	 * answering, changes nothing. A site chosen before stays chosen only if the new key sees it.
	 */
	public function handle_connect(): void {
		$this->guard( self::ACTION_CONNECT );
		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- guard() checked the nonce.
		$key = isset( $_POST[ self::FIELD_API_KEY ] ) ? sanitize_text_field( wp_unslash( $_POST[ self::FIELD_API_KEY ] ) ) : '';
		if ( ! Settings::is_api_key( $key ) ) {
			$this->redirect( 'invalid-key' );
		}
		$sites = $this->client( $key )->list_sites();
		if ( is_wp_error( $sites ) ) {
			$this->redirect( (string) $sites->get_error_code() );
		}
		$chosen = $this->settings->site();
		if ( null !== $chosen && null === self::find_site( $sites, $chosen['id'] ) ) {
			$this->settings->forget_site();
		}
		$this->settings->save_api_key( $key );
		$this->catalog->forget();
		$this->redirect( 'connected' );
	}

	/**
	 * Saves the chosen site and environment.
	 *
	 * Only the site's id and the environment come from the form; the site key and the rest are
	 * read from Taggor again, so a forged form cannot point the pages at another loader.
	 */
	public function handle_select_site(): void {
		$this->guard( self::ACTION_SELECT_SITE );
		// phpcs:disable WordPress.Security.NonceVerification.Missing -- guard() checked the nonce.
		$site_id     = isset( $_POST[ self::FIELD_SITE_ID ] ) ? sanitize_text_field( wp_unslash( $_POST[ self::FIELD_SITE_ID ] ) ) : '';
		$environment = isset( $_POST[ self::FIELD_ENVIRONMENT ] ) ? sanitize_key( wp_unslash( $_POST[ self::FIELD_ENVIRONMENT ] ) ) : '';
		// phpcs:enable WordPress.Security.NonceVerification.Missing
		if ( ! Settings::is_site_id( $site_id ) || ! Settings::is_environment( $environment ) ) {
			$this->redirect( 'invalid-site' );
		}
		$sites = $this->client( $this->settings->api_key() )->list_sites();
		if ( is_wp_error( $sites ) ) {
			$this->redirect( (string) $sites->get_error_code() );
		}
		$site = self::find_site( $sites, $site_id );
		if ( null === $site || ! $this->settings->save_site( $site, $environment ) ) {
			$this->redirect( 'invalid-site' );
		}
		$this->catalog->forget();
		$this->redirect( 'site-saved' );
	}

	/**
	 * Reads the chosen site and its components from Taggor again.
	 */
	public function handle_refresh(): void {
		$this->guard( self::ACTION_REFRESH );
		$this->catalog->forget();
		$chosen = $this->settings->site();
		if ( null !== $chosen ) {
			$sites = $this->client( $this->settings->api_key() )->list_sites();
			if ( is_wp_error( $sites ) ) {
				$this->redirect( (string) $sites->get_error_code() );
			}
			$site = self::find_site( $sites, $chosen['id'] );
			if ( null !== $site ) {
				$this->settings->save_site( $site, $chosen['environment'] );
			}
		}
		$this->redirect( 'refreshed' );
	}

	/**
	 * Forgets the API key, the chosen site and the caches.
	 */
	public function handle_disconnect(): void {
		$this->guard( self::ACTION_DISCONNECT );
		$this->settings->clear();
		$this->catalog->forget();
		$this->redirect( 'disconnected' );
	}

	/**
	 * Prints the screen.
	 */
	public function render(): void {
		if ( ! self::can_manage() ) {
			return;
		}
		$chosen = $this->settings->site();
		$sites  = '' === $this->settings->api_key() ? array() : $this->client( $this->settings->api_key() )->list_sites();
		?>
		<div class="wrap">
			<h1><?php esc_html_e( 'Taggor', 'taggor' ); ?></h1>
			<?php
			$this->render_redirect_notice();
			if ( is_wp_error( $sites ) ) {
				self::render_notice( 'error', Messages::of_error( (string) $sites->get_error_code() ) );
				$sites = array();
			}
			if ( '' === $this->settings->api_key() ) {
				$this->render_connect_form();
			} else {
				$this->render_connection();
				$this->render_site_form( $sites, $chosen );
				if ( null !== $chosen ) {
					$this->render_status( $chosen );
				}
			}
			?>
		</div>
		<?php
	}

	/**
	 * Stops a form handler unless the user passes `can_manage` and the form's nonce is valid.
	 *
	 * @param string $action The form's action, also its nonce action.
	 */
	private function guard( string $action ): void {
		if ( ! self::can_manage() ) {
			wp_die( esc_html__( 'You are not allowed to change the Taggor settings.', 'taggor' ), '', array( 'response' => 403 ) );
		}
		check_admin_referer( $action );
	}

	/**
	 * Ends a form handler: back to the screen, with the code of the notice to show.
	 *
	 * @param string $notice A notice code of `notice_of`, or an error code.
	 * @return void Never returns: the request ends here.
	 */
	private function redirect( string $notice ): void {
		wp_safe_redirect(
			add_query_arg(
				array(
					self::NOTICE_ARG => rawurlencode( $notice ),
					'_wpnonce'       => wp_create_nonce( self::NOTICE_NONCE ),
				),
				self::url()
			)
		);
		exit;
	}

	/**
	 * The API client for a key.
	 *
	 * @param string $api_key The API key.
	 * @return Api_Client
	 */
	private function client( string $api_key ): Api_Client {
		return ( $this->client_factory )( $api_key );
	}

	/**
	 * The site with an id, among the sites of the API.
	 *
	 * @param array  $sites   The `Site` objects.
	 * @param string $site_id The id.
	 * @return array|null
	 */
	private static function find_site( array $sites, string $site_id ): ?array {
		foreach ( $sites as $site ) {
			if ( is_array( $site ) && ( $site['id'] ?? null ) === $site_id ) {
				return $site;
			}
		}
		return null;
	}

	/**
	 * The kind and the text of a notice code.
	 *
	 * @param string $code The code a handler redirected with.
	 * @return array `array( kind, text )`, the kind being `success` or `error`.
	 */
	private static function notice_of( string $code ): array {
		switch ( $code ) {
			case 'connected':
				return array( 'success', __( 'The API key is saved. Now choose the Taggor site this WordPress site shows.', 'taggor' ) );
			case 'site-saved':
				return array( 'success', __( 'Saved. Taggor now loads on every public page of this site.', 'taggor' ) );
			case 'refreshed':
				return array( 'success', __( 'The site and its components were read from Taggor again.', 'taggor' ) );
			case 'disconnected':
				return array( 'success', __( 'Taggor is disconnected. No page loads it any more.', 'taggor' ) );
			case 'invalid-key':
				return array( 'error', __( 'That is not a Taggor API key. A key starts with tgr_live_ and is shown once, when it is created.', 'taggor' ) );
			case 'invalid-site':
				return array( 'error', __( 'Choose a site from the list and one of its two environments.', 'taggor' ) );
			default:
				return array( 'error', Messages::of_error( $code ) );
		}
	}

	/**
	 * Prints the notice a form handler asked for, when the redirect's nonce is valid.
	 */
	private function render_redirect_notice(): void {
		$nonce = isset( $_GET['_wpnonce'] ) ? sanitize_text_field( wp_unslash( $_GET['_wpnonce'] ) ) : '';
		if ( ! isset( $_GET[ self::NOTICE_ARG ] ) || ! wp_verify_nonce( $nonce, self::NOTICE_NONCE ) ) {
			return;
		}
		list( $kind, $text ) = self::notice_of( sanitize_key( wp_unslash( $_GET[ self::NOTICE_ARG ] ) ) );
		self::render_notice( $kind, $text );
	}

	/**
	 * Prints one notice.
	 *
	 * @param string $kind `success`, `warning` or `error`.
	 * @param string $text The text, not escaped yet.
	 */
	private static function render_notice( string $kind, string $text ): void {
		printf( '<div class="notice notice-%s"><p>%s</p></div>', esc_attr( $kind ), esc_html( $text ) );
	}

	/**
	 * Prints the opening of a form posted to `admin-post.php`, with its action and nonce.
	 *
	 * @param string $action The form's action.
	 */
	private static function open_form( string $action ): void {
		printf( '<form method="post" action="%s">', esc_url( admin_url( 'admin-post.php' ) ) );
		printf( '<input type="hidden" name="action" value="%s" />', esc_attr( $action ) );
		wp_nonce_field( $action );
	}

	/**
	 * Prints the form that takes the API key.
	 */
	private function render_connect_form(): void {
		?>
		<p><?php esc_html_e( 'Connect this WordPress site to a site of your Taggor workspace. The plugin then loads the Taggor snippet on every public page, and you place components with the Taggor block or the [taggor] shortcode.', 'taggor' ); ?></p>
		<?php self::open_form( self::ACTION_CONNECT ); ?>
			<table class="form-table" role="presentation">
				<tr>
					<th scope="row"><label for="taggor-api-key"><?php esc_html_e( 'API key', 'taggor' ); ?></label></th>
					<td>
						<input type="password" id="taggor-api-key" name="<?php echo esc_attr( self::FIELD_API_KEY ); ?>" class="regular-text" autocomplete="off" spellcheck="false" required />
						<p class="description"><?php esc_html_e( 'In the Taggor portal, open Settings, API keys, and create a key with only the permissions Read sites and Read components. The plugin only reads; it never changes anything in Taggor.', 'taggor' ); ?></p>
					</td>
				</tr>
			</table>
			<?php submit_button( __( 'Connect', 'taggor' ) ); ?>
		</form>
		<?php
	}

	/**
	 * Prints the saved key's prefix and the Disconnect button.
	 */
	private function render_connection(): void {
		?>
		<h2><?php esc_html_e( 'Connection', 'taggor' ); ?></h2>
		<?php self::open_form( self::ACTION_DISCONNECT ); ?>
			<p>
				<?php
				printf(
					/* translators: %s: the first characters of the API key, as the Taggor portal lists it. */
					esc_html__( 'Connected with the API key %s…', 'taggor' ),
					'<code>' . esc_html( $this->settings->api_key_hint() ) . '</code>'
				);
				?>
			</p>
			<?php submit_button( __( 'Disconnect', 'taggor' ), 'secondary', 'submit', false ); ?>
		</form>
		<?php
	}

	/**
	 * Prints the form that chooses the site and its environment.
	 *
	 * @param array      $sites  The `Site` objects of the API; empty when Taggor did not answer.
	 * @param array|null $chosen The stored choice.
	 */
	private function render_site_form( array $sites, ?array $chosen ): void {
		$sites       = array_values(
			array_filter(
				$sites,
				static function ( $site ): bool {
					return is_array( $site ) && Settings::is_site_id( $site['id'] ?? null ) && 'deleted' !== ( $site['status'] ?? '' );
				}
			)
		);
		$environment = null === $chosen ? Settings::ENVIRONMENT_PRODUCTION : $chosen['environment'];
		?>
		<h2><?php esc_html_e( 'Site', 'taggor' ); ?></h2>
		<?php if ( array() === $sites ) : ?>
			<p><?php esc_html_e( 'No site to choose from. Create a site in the Taggor portal, or try again when Taggor answers.', 'taggor' ); ?></p>
			<?php
			return;
		endif;
		self::open_form( self::ACTION_SELECT_SITE );
		?>
			<table class="form-table" role="presentation">
				<tr>
					<th scope="row"><label for="taggor-site-id"><?php esc_html_e( 'Taggor site', 'taggor' ); ?></label></th>
					<td>
						<select id="taggor-site-id" name="<?php echo esc_attr( self::FIELD_SITE_ID ); ?>">
							<?php foreach ( $sites as $site ) : ?>
								<option value="<?php echo esc_attr( $site['id'] ); ?>" <?php selected( null !== $chosen && $chosen['id'] === $site['id'] ); ?>>
									<?php echo esc_html( is_string( $site['name'] ?? null ) ? $site['name'] : $site['id'] ); ?>
								</option>
							<?php endforeach; ?>
						</select>
					</td>
				</tr>
				<tr>
					<th scope="row"><?php esc_html_e( 'Environment', 'taggor' ); ?></th>
					<td>
						<fieldset>
							<legend class="screen-reader-text"><?php esc_html_e( 'Environment', 'taggor' ); ?></legend>
							<label>
								<input type="radio" name="<?php echo esc_attr( self::FIELD_ENVIRONMENT ); ?>" value="<?php echo esc_attr( Settings::ENVIRONMENT_PRODUCTION ); ?>" <?php checked( Settings::ENVIRONMENT_PRODUCTION, $environment ); ?> />
								<?php esc_html_e( 'Production: this is the live website. It shows the Production version of each component.', 'taggor' ); ?>
							</label>
							<br />
							<label>
								<input type="radio" name="<?php echo esc_attr( self::FIELD_ENVIRONMENT ); ?>" value="<?php echo esc_attr( Settings::ENVIRONMENT_STAGING ); ?>" <?php checked( Settings::ENVIRONMENT_STAGING, $environment ); ?> />
								<?php esc_html_e( 'Staging: this is a test copy of the website. It shows the Staging version of each component.', 'taggor' ); ?>
							</label>
						</fieldset>
					</td>
				</tr>
			</table>
			<?php submit_button( __( 'Save', 'taggor' ) ); ?>
		</form>
		<?php
	}

	/**
	 * Prints what is live: the chosen site, the domain warning and the attached components.
	 *
	 * @param array $chosen The stored choice.
	 */
	private function render_status( array $chosen ): void {
		$hostname    = (string) wp_parse_url( home_url(), PHP_URL_HOST );
		$environment = Settings::ENVIRONMENT_PRODUCTION === $chosen['environment'] ? __( 'Production', 'taggor' ) : __( 'Staging', 'taggor' );
		?>
		<h2><?php esc_html_e( 'On this website', 'taggor' ); ?></h2>
		<p>
			<?php
			printf(
				/* translators: 1: the name of the Taggor site, 2: Production or Staging, 3: the site key. */
				esc_html__( 'Every public page loads the snippet of %1$s, %2$s environment (site key %3$s).', 'taggor' ),
				'<strong>' . esc_html( $chosen['name'] ) . '</strong>',
				esc_html( $environment ),
				'<code>' . esc_html( $chosen['site_key'] ) . '</code>'
			);
			?>
		</p>
		<?php
		if ( false === Allowed_Domains::covers( $hostname, $chosen['allowed_domains'], $chosen['environment'] ) ) {
			self::render_notice(
				'warning',
				sprintf(
					/* translators: %s: the hostname of this website. */
					__( 'The address of this website, %s, is not in the allowed domains of this environment of the Taggor site, so components do not load here. Add the domain to the site in the Taggor portal, then press Read again from Taggor.', 'taggor' ),
					$hostname
				)
			);
		}

		$components = $this->catalog->components();
		if ( is_wp_error( $components ) ) {
			self::render_notice( 'error', Messages::of_error( (string) $components->get_error_code() ) );
		} elseif ( array() === $components ) {
			echo '<p>' . esc_html__( 'No component is attached to this Taggor site. Attach one in the Taggor portal or ask your agent to.', 'taggor' ) . '</p>';
		} else {
			$this->render_components( $components );
		}

		self::open_form( self::ACTION_REFRESH );
		submit_button( __( 'Read again from Taggor', 'taggor' ), 'secondary', 'submit', false );
		echo '</form>';
	}

	/**
	 * Prints the table of attached components with the shortcode of each.
	 *
	 * @param array $components The entries of `Component_Catalog::components()`.
	 */
	private function render_components( array $components ): void {
		?>
		<table class="widefat striped" style="max-width: 60em">
			<thead>
				<tr>
					<th scope="col"><?php esc_html_e( 'Component', 'taggor' ); ?></th>
					<th scope="col"><?php esc_html_e( 'On this website', 'taggor' ); ?></th>
					<th scope="col"><?php esc_html_e( 'Shortcode', 'taggor' ); ?></th>
				</tr>
			</thead>
			<tbody>
				<?php foreach ( $components as $component ) : ?>
					<tr>
						<td><code><?php echo esc_html( $component['tag'] ); ?></code></td>
						<td><?php echo esc_html( self::state_of( $component ) ); ?></td>
						<td><code><?php echo esc_html( '[' . Shortcode::TAG . ' component="' . $component['tag'] . '" /]' ); ?></code></td>
					</tr>
				<?php endforeach; ?>
			</tbody>
		</table>
		<p class="description"><?php esc_html_e( 'In the block editor, add the Taggor component block. Anywhere else, paste the shortcode and add the component\'s props as attributes.', 'taggor' ); ?></p>
		<?php
	}

	/**
	 * What a visitor of this website gets for one attached component.
	 *
	 * @param array $component One entry of `Component_Catalog::components()`.
	 * @return string The translated state, not escaped.
	 */
	private static function state_of( array $component ): string {
		if ( $component['archived'] ) {
			return __( 'Archived in Taggor', 'taggor' );
		}
		if ( ! $component['enabled'] ) {
			return __( 'Turned off for this site in Taggor', 'taggor' );
		}
		if ( null === $component['version_id'] ) {
			return __( 'No version published for this environment', 'taggor' );
		}
		return __( 'Live', 'taggor' );
	}
}
