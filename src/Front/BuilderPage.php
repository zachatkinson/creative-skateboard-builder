<?php
/**
 * The builder, rendered on the server.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Front;

use CreativeBranding\SkateboardBuilder\Cart\CartAssets;
use CreativeBranding\SkateboardBuilder\Port\GraphicDecks;
use CreativeBranding\SkateboardBuilder\Port\Kits;
use CreativeBranding\SkateboardBuilder\Port\Logger;
use CreativeBranding\SkateboardBuilder\Rest\RestNamespace;
use CreativeBranding\SkateboardBuilder\Service\SavedBuilds;
use CreativeBranding\SkateboardBuilder\Service\ThrownContext;
use CreativeBranding\SkateboardBuilder\Support\Cast;
use CreativeBranding\SkateboardBuilder\Support\StaffCapability;
use CreativeBranding\SkateboardBuilder\Words\UnreadKitWords;
use Throwable;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The one renderer the kit's page and the Builder block both call (spec: The builder, ways in; Speed: the first step
 * and the picture are rendered on the server). It reads the build from the address, asks the flow what to show,
 * hands the view to the Interactivity API as the store's state, and renders the template with its directives.
 *
 * - **One builder a page.** The store's state is the page's, so a second builder would show the first's build. Only
 *   the first renders; the block says so in its `supports` too.
 * - **A boundary** (spec: Resilience). Whatever the render throws is logged with the kit and nothing of the request,
 *   and the shopper reads one sentence in place of the builder. A shop manager also reads why. The rest of the page is
 *   the theme's and stands.
 * - **Nothing for a kit a visitor may not see:** a draft, a private or a password-protected kit renders nothing, as
 *   the state route answers it as not there.
 *
 * @since 0.6.0
 */
final class BuilderPage {

	/**
	 * The store's namespace.
	 *
	 * @since 0.6.0
	 */
	public const string STORE = 'creative-skateboard-builder';

	/**
	 * The store's script module, as WordPress names the Builder block's `viewScriptModule`.
	 *
	 * @since 0.6.0
	 */
	public const string MODULE = 'creative-skateboard-builder-builder-view-script-module';

	/**
	 * The builder's stylesheet, as WordPress names the Builder block's `style` (D-159).
	 *
	 * @since 0.6.0
	 */
	public const string STYLE = 'creative-skateboard-builder-builder-style';

	/**
	 * Whether a builder has rendered on this page.
	 *
	 * @var bool
	 */
	private bool $rendered = false;

	/**
	 * What the builder shows, by kit, address and base, worked out once a request: the page's title asks before the
	 * builder renders. A failure is kept too, so the title, the share card and the render do not each work the builder
	 * out again to fail again (PERF-5, D-2037).
	 *
	 * @var array<string, array{state: \CreativeBranding\SkateboardBuilder\Service\State, answer: array<string, mixed>, view: array<string, mixed>}|Throwable|null>
	 */
	private array $shown = array();

	/**
	 * Constructor.
	 *
	 * @since 0.6.0
	 *
	 * @param Builder       $builder The flow.
	 * @param Kits          $kits    The shop's kits, for whether a visitor may see one.
	 * @param Logger        $logger  Where a render that failed is written.
	 * @param OwnTitle|null $own     The page's own title, shared with the page's hooks (1.7.0, D-1799); none makes its
	 *                               own.
	 */
	public function __construct( private Builder $builder, private Kits $kits, private Logger $logger, private ?OwnTitle $own = null ) {}

	/**
	 * The customer's saved builds, for Save build on the review; null in a container that predates them (D-208).
	 *
	 * @var SavedBuilds|null
	 */
	private ?SavedBuilds $saved = null;

	/**
	 * The same page, with Save build for a signed-in customer (D-217). Only this release's container calls it, so a
	 * page an earlier release's container builds mid-update has no Save build (D-208).
	 *
	 * @since 0.8.0
	 *
	 * @param SavedBuilds $saved The customer's saved builds.
	 */
	public function withSaved( SavedBuilds $saved ): self {
		$page        = clone $this;
		$page->saved = $saved;
		return $page;
	}

	/**
	 * Whether a kit offers the shopper's own graphic, asked as the page is drawn (#304); null in a container that
	 * predates it, which draws the editor's markup as 1.9.0 did (D-208).
	 *
	 * @var GraphicDecks|null
	 */
	private ?GraphicDecks $decks = null;

	/**
	 * The same page, its editor of the shopper's own graphic drawn only for a kit whose Your own graphic switch is on
	 * (#304). Only this release's container calls it (D-208).
	 *
	 * @since 1.10.0
	 *
	 * @param GraphicDecks $decks Whether a kit offers the graphic.
	 */
	public function withDecks( GraphicDecks $decks ): self {
		$page        = clone $this;
		$page->decks = $decks;
		return $page;
	}

	/**
	 * The builder's markup for a kit, or an empty string where there is none to show.
	 *
	 * @since 0.6.0
	 *
	 * @param int       $kit     The kit product's ID.
	 * @param BuildLink $link    The build in the address.
	 * @param string    $base    The address of the page the builder is on, with no build in it.
	 * @param bool      $process Whether to process the directives here. A block's are processed by WordPress
	 *                           once the block has rendered, as for any interactive block.
	 * @param bool      $titled  Whether the builder prints the product's name as the page's h1: where it takes the
	 *                           place of the theme's title (spec: Where it renders, One h1).
	 */
	public function render( int $kit, BuildLink $link, string $base, bool $process = true, bool $titled = false ): string {
		if ( $this->rendered || ! $this->kits->isPublic( $kit ) ) {
			return '';
		}
		$this->rendered = true;
		$level          = ob_get_level();
		try {
			$shown = $this->shown( $kit, $link, $base );
			if ( null === $shown ) {
				// A published kit whose settings do not read: the state has logged it, and the page has already given the
				// builder the theme's title and form (PageHooks::kitLayout()), so it says so here (spec: Resilience, S12-1).
				return self::failed( $titled ? get_the_title( $kit ) : '', UnreadKitWords::sentence() );
			}
			$this->publish( $kit, $shown['view'] );
			// The panel's head: a way back to the shop for a theme whose header has none, and the h1 where the builder
			// takes the theme's title's place (spec: Where it renders).
			$head = array(
				'shop'  => (string) wc_get_page_permalink( 'shop' ),
				'title' => $titled ? get_the_title( $kit ) : '',
			);
			// The root's classes, from the kit's layout (S6-18).
			$root = self::root( $shown['view'] );
			// The editor's markup, about 8 KB, only for a kit that offers the graphic (#304). Asked here, as the page is
			// drawn, not in the view the state route answers too (D-2160).
			$graphic = $this->decks?->offered( $kit ) ?? true;
			ob_start();
			require CBUILD_PATH . 'templates/builder/builder.php';
			$html = (string) ob_get_clean();
			return $process ? wp_interactivity_process_directives( $html ) : $html;
		} catch ( Throwable $failure ) {
			// A template that threw leaves its buffer open, holding half a builder.
			while ( ob_get_level() > $level ) {
				ob_end_clean();
			}
			// Once an hour a kit: a broken builder on a busy page would otherwise write a line on every view. The line
			// takes the failure's class and code; its message, which may quote what a plugin put in it, is the shop
			// manager's notice alone (SEC-4, D-2030).
			$this->logger->hourly(
				'render_' . $kit,
				Logger::ERROR,
				'The builder could not be shown.',
				array( 'kit' => $kit ) + ThrownContext::of( $failure )
			);
			return self::failed( $titled ? get_the_title( $kit ) : '', $failure->getMessage() );
		}
	}

	/**
	 * Give the page the builder's store: its state, with the view the server drew, and where it asks for the next one;
	 * then its script and styles.
	 *
	 * @param int                  $kit  The kit product's ID.
	 * @param array<string, mixed> $view The view the server drew.
	 */
	private function publish( int $kit, array $view ): void {
		wp_interactivity_state(
			self::STORE,
			array(
				'view'    => $view,
				// Said by the store after a pick, never on load: the page has just been read out.
				'status'  => '',
				'pending' => false,
				// Set by the store once Add to cart has put the build in the cart without a page load (D-155).
				'added'   => false,
				// Set by the store where the browser has a clipboard to write to (D-156).
				'canCopy' => false,
				// Save build, for a signed-in customer (D-217).
				'account' => ( new SaveBuildState( $this->saved ) )->of(),
				// Set by the store, which turns the board over with the button by it; without the script the
				// step's own side is shown (#46).
				'canTurn' => false,
				// Whether the turn's two buttons show: once the store runs, and not while the 3D view is open, whose
				// own Top and Underside move its camera (D-522). The store works it out; the server's page has neither.
				'turns'   => false,
				// Set by the store once it runs: the shelf's chips and Sort then send themselves, and their Apply
				// buttons, for a page with no script, are hidden (D-266).
				'live'    => false,
				// Set by the store once a turn is seen, so the board turns where motion is allowed, never on load.
				'turning' => false,
				// What a press of the step's dimmed Next says is missing, set by the store (#100). The store dims
				// Next itself once it runs, so without the script nothing is dimmed and the form is sent as before.
				'missing' => '',
			)
		);
		// Where the store asks for the next view: the state route, for this page, in its language (D-148), and the
		// page's title around the step.
		wp_interactivity_config(
			self::STORE,
			array(
				// Where Add to cart sends the build with JavaScript: the Store API's cart (D-155).
				'cart'     => rest_url( 'wc/store/v1/cart' ),
				'endpoint' => rest_url( RestNamespace::NAME . '/kits/' . $kit . '/state' ),
				'page'     => is_singular() ? get_queried_object_id() : 0,
				'locale'   => determine_locale(),
				// What goes around each step in the page's title (D-149).
				'title'    => PageTitle::around( ( $this->own ??= new OwnTitle() )->read() ),
				// What the step says when the route has not answered within the store's limit (D-364).
				'late'     => __( 'The shop did not answer in time. Try again in a moment.', 'creative-skateboard-builder' ),
				// A signed-in shopper's REST nonce, without which WordPress reads every REST request from the page as a
				// visitor's; none for a visitor, whose page may be cached and whom the routes read by the session (D-2158).
				'rest'     => is_user_logged_in() ? wp_create_nonce( 'wp_rest' ) : '',
			)
		);
		// The block's own render enqueues it; the kit's page has no block.
		wp_enqueue_script_module( self::MODULE );
		wp_enqueue_style( self::STYLE );
		// A build added here without a page load shows in the page's Mini-Cart, grouped (D-158).
		CartAssets::styles();
	}

	/**
	 * The builder's root classes, from the kit's layout: the stage's side, the board's size and its motion.
	 *
	 * @param array<string, mixed> $view The view the server drew.
	 */
	private static function root( array $view ): string {
		$layout = Cast::map( $view['layout'] ?? null );
		$class  = 'cbuild';
		foreach ( array(
			'stageRight' => 'cbuild--stage-right',
			'balanced'   => 'cbuild--balanced',
			'subtle'     => 'cbuild--subtle',
		) as $key => $modifier ) {
			$class .= true === ( $layout[ $key ] ?? null ) ? ' ' . $modifier : '';
		}
		return $class;
	}

	/**
	 * What the page says where the builder cannot be shown: the h1 where the builder holds it, one sentence, and why
	 * for a shop manager (spec: Resilience).
	 *
	 * @param string $title The h1, or '' where the theme prints its own.
	 * @param string $why   Why, for a shop manager.
	 */
	private static function failed( string $title, string $why ): string {
		$html  = '' === $title ? '' : '<h1 class="cbuild__title">' . esc_html( $title ) . '</h1>';
		$html .= '<p class="cbuild-failed">' . esc_html__( 'This builder isn\'t available right now.', 'creative-skateboard-builder' ) . '</p>';
		if ( StaffCapability::held() ) {
			// A signed-in page is not served from a page cache, so no visitor is shown this.
			/* translators: %s: why the builder could not be shown, as the error said it. */
			$html .= '<p class="cbuild-failed__why">' . esc_html( sprintf( __( 'Shown to shop managers only: %s', 'creative-skateboard-builder' ), $why ) ) . '</p>';
		}
		return $html;
	}

	/**
	 * The page's title for a builder's step, "Error:" first where one is shown, or null where the builder shows nothing
	 * (D-149). A failure is the render's to log and say.
	 *
	 * @since 0.6.0
	 *
	 * @param int       $kit  The kit product's ID.
	 * @param BuildLink $link The build in the address.
	 * @param string    $base The address of the page the builder is on, with no build in it.
	 */
	public function title( int $kit, BuildLink $link, string $base ): ?string {
		if ( ! $this->kits->isPublic( $kit ) ) {
			return null;
		}
		try {
			$shown = $this->shown( $kit, $link, $base );
		} catch ( Throwable ) {
			return null;
		}
		return null === $shown ? null : Cast::str( $shown['view']['title'] ?? null );
	}

	/**
	 * A build link's share card, from what the page shows, or null where the builder shows nothing (D-200).
	 *
	 * @since 0.7.0
	 *
	 * @param int       $kit   The kit product's ID.
	 * @param BuildLink $link  The build in the address.
	 * @param string    $base  The address of the page the builder is on, with no build in it.
	 * @param ShareCard $cards Works the card out.
	 * @return array{title: string, description: string, url: string, image: array{src: string, width: int, height: int, type: string}|null, waiting: bool}|null
	 */
	public function card( int $kit, BuildLink $link, string $base, ShareCard $cards ): ?array {
		if ( ! $this->kits->isPublic( $kit ) ) {
			return null;
		}
		try {
			$shown = $this->shown( $kit, $link, $base );
			return null === $shown ? null : $cards->of( $shown['state'], $shown['answer'], $link, $base );
		} catch ( Throwable ) {
			// The render logs and says what failed; a card is left out.
			return null;
		}
	}

	/**
	 * What the builder shows, once a request for each kit, address and base.
	 *
	 * @param int       $kit  The kit.
	 * @param BuildLink $link The address.
	 * @param string    $base The page.
	 * @return array{state: \CreativeBranding\SkateboardBuilder\Service\State, answer: array<string, mixed>, view: array<string, mixed>}|null
	 *
	 * @throws \CreativeBranding\SkateboardBuilder\Domain\Kit\InvalidMoney When the build cannot be priced.
	 */
	private function shown( int $kit, BuildLink $link, string $base ): ?array {
		$key = $kit . "\n" . $base . "\n" . wp_json_encode( get_object_vars( $link ) );
		if ( ! array_key_exists( $key, $this->shown ) ) {
			try {
				$this->shown[ $key ] = $this->builder->show( $kit, $link, $base );
			} catch ( Throwable $failure ) {
				$this->shown[ $key ] = $failure;
			}
		}
		$shown = $this->shown[ $key ];
		if ( $shown instanceof Throwable ) {
			throw $shown;
		}
		return $shown;
	}

	/**
	 * What this request sent under `cbuild`, as `RequestedBuild::sent()` reads it. 1.9.0's container lists it
	 * (`services.json`), so it stays; it goes in 1.15.0 if 1.14.0's list no longer names it (D-1838, D-3686).
	 *
	 * @since 0.6.0
	 * @api 1.6.0's hooks called it, and 1.13.0's container still lists the class (PreviousContainerTest), so a request
	 *      that began on 1.13.0 may run it while an update runs (D-208).
	 */
	public static function sent(): mixed {
		return RequestedBuild::sent();
	}
}
