<?php
/**
 * Site Health.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Health;

use Closure;
use CreativeBranding\SkateboardBuilder\Hookable;
use CreativeBranding\SkateboardBuilder\Port\GraphicsUsed;
use CreativeBranding\SkateboardBuilder\Port\MigrationStore;
use CreativeBranding\SkateboardBuilder\Port\ShopSettings;
use CreativeBranding\SkateboardBuilder\Rest\RestNamespace;
use CreativeBranding\SkateboardBuilder\Service\CatalogueCheck;
use CreativeBranding\SkateboardBuilder\Service\ComposedPictures;
use CreativeBranding\SkateboardBuilder\Service\Health;
use CreativeBranding\SkateboardBuilder\Service\PartRenditions;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Four tests on Tools > Site Health, five on a network, and the section `SiteInfo` adds to its Info tab (C-96,
 * D-1234). Two are direct: the specs index up to date and no failed background job, each a saved place read and failed
 * actions counted; on a network a third says whether the must-use file is in place that tidies up after a deleted
 * site or account (D-220). Two read every drawn part or every part, so they are asynchronous: the page asks for each
 * over REST once it has drawn, and WordPress's weekly check calls it (D-094). One is whether composed pictures can be drawn and
 * saved, from the host's libraries, the uploads folder and the drawn parts' layer images (D-198, from 1.7.0 async,
 * PERF-4, D-1775); the other runs the Catalogue check. Nothing here is about a person. This class registers them;
 * each test's verdict, in the shop's words, is its own class (the 1.10.0 audit's ALL-G-3).
 *
 * @since 0.3.0
 */
final class SiteHealth implements Hookable {

	/**
	 * The tests' identifiers, and the Info tab's section.
	 */
	public const string TEST_INDEX     = 'cbuild_index';
	public const string TEST_JOBS      = 'cbuild_jobs';
	public const string TEST_CATALOGUE = 'cbuild_catalogue';
	public const string TEST_PICTURES  = 'cbuild_pictures';
	public const string TEST_NETWORK   = 'cbuild_network';
	public const string SECTION        = 'creative-skateboard-builder';

	/**
	 * The Catalogue check's route, for Site Health's page, under `RestNamespace::NAME`.
	 */
	private const string ROUTE = '/site-health/catalogue-check';

	/**
	 * The pictures' test's route, written out in `routes()` too for the API's snapshot (D-1234; COH-B4-10, D-2342).
	 */
	private const string PICTURES_ROUTE = '/site-health/composed-pictures';

	/**
	 * Constructor.
	 *
	 * @since 0.3.0
	 *
	 * @param Closure(): Health                $health     Builds the verdicts, when a test runs.
	 * @param Closure(): ShopSettings          $settings   Builds the settings, when the Info tab is drawn.
	 * @param Closure(): MigrationStore        $migrations Builds the schema's version, when the Info tab is drawn.
	 * @param Closure(): CatalogueCheck        $check      Builds the Catalogue check, when its test runs.
	 * @param Closure(): ComposedPictures      $pictures   Builds the composed pictures' service, when its test runs.
	 * @param (Closure(): PartRenditions)|null $renditions Builds the layer images' renditions, when the pictures' test
	 *                                                    runs; none leaves their count out.
	 */
	public function __construct( private Closure $health, private Closure $settings, private Closure $migrations, private Closure $check, private Closure $pictures, private ?Closure $renditions = null ) {}

	/**
	 * The free space's note, built only when Site Health asks for its tests or its Info tab (D-2549).
	 *
	 * @var (Closure(): SpaceHealth)|null
	 */
	private ?Closure $space = null;

	/**
	 * A copy that adds the free space's test and its Info tab line, from 1.10.0 (D-2549). Called only from the
	 * container's additions (D-208).
	 *
	 * @since 1.10.0
	 *
	 * @param Closure(): SpaceHealth $space Builds the free space's note, when Site Health runs.
	 */
	public function withSpace( Closure $space ): self {
		$copy        = clone $this;
		$copy->space = $space;
		return $copy;
	}

	/**
	 * The graphics' tests, built only when Site Health asks for its tests (#294, D-2731), as the free space's note is.
	 *
	 * @var (Closure(): GraphicHealth)|null
	 */
	private ?Closure $graphics = null;

	/**
	 * A copy that adds the graphics' tests, from 1.10.0 (#294, D-2731). Called only from the container's additions
	 * (D-208).
	 *
	 * @since 1.10.0
	 *
	 * @param Closure(): GraphicHealth $graphics Builds the graphics' tests, when Site Health runs.
	 */
	public function withGraphics( Closure $graphics ): self {
		$copy           = clone $this;
		$copy->graphics = $graphics;
		return $copy;
	}

	/**
	 * The test of the key shoppers' graphics are named by, built only when Site Health asks for its tests (D-2705).
	 *
	 * @var (Closure(): NameKeyHealth)|null
	 */
	private ?Closure $nameKey = null;

	/**
	 * Its "Use this site's key", built only when the form is posted (D-2715).
	 *
	 * @var (Closure(): NameKeyAction)|null
	 */
	private ?Closure $nameKeyAction = null;

	/**
	 * A copy that adds the test of the key shoppers' graphics are named by, from 1.10.0 (A4's lane audit, F2 and F3,
	 * D-2705). Called only from the container's additions (D-208).
	 *
	 * @since 1.10.0
	 *
	 * @param Closure(): NameKeyHealth $nameKey Builds the test, when Site Health runs.
	 * @param Closure(): NameKeyAction $action  Builds its "Use this site's key", when the form is posted (D-2715).
	 */
	public function withNameKey( Closure $nameKey, Closure $action ): self {
		$copy                = clone $this;
		$copy->nameKey       = $nameKey;
		$copy->nameKeyAction = $action;
		return $copy;
	}

	/**
	 * Whether the shop offers a shopper's graphic, asked when Site Health runs (D-2770).
	 *
	 * @var (Closure(): GraphicsUsed)|null
	 */
	private ?Closure $used = null;

	/**
	 * A copy that leaves out the free space's and the graphics' tests while no deck takes a shopper's graphic and none
	 * is stored, from 1.10.0 (D-2770). Called only from the container's additions (D-208).
	 *
	 * @since 1.10.0
	 *
	 * @param Closure(): GraphicsUsed $used Whether the shop offers one, built when Site Health runs.
	 */
	public function withUsed( Closure $used ): self {
		$copy       = clone $this;
		$copy->used = $used;
		return $copy;
	}

	/**
	 * Attach hooks.
	 *
	 * @since 0.3.0
	 */
	public function register(): void {
		add_filter( 'site_status_tests', array( $this, 'tests' ) );
		add_filter( 'debug_information', array( $this, 'info' ) );
		add_action( 'rest_api_init', array( $this, 'routes' ) );
		// Each callback is a named method below (the 1.11.0 audit's NF-6, D-3645): the note or test is built when Site
		// Health runs, and the graphics' tests only while the shop uses graphics, which `WhileGraphicsUsed` decides.
		if ( null !== $this->space ) {
			add_filter( 'site_status_tests', array( $this, 'spaceTests' ) );
			// After this class's section, at 10.
			add_filter( 'debug_information', array( $this, 'spaceInfo' ), 11 );
		}
		if ( null !== $this->graphics ) {
			add_filter( 'site_status_tests', array( $this, 'graphicsTests' ) );
		}
		if ( null !== $this->nameKey ) {
			add_filter( 'site_status_tests', array( $this, 'nameKeyTests' ) );
		}
		if ( null !== $this->nameKeyAction ) {
			add_action( 'admin_post_' . NameKeyAction::ADOPT, array( $this, 'adoptNameKey' ) );
		}
	}

	/**
	 * The free space's test, added while the shop uses graphics.
	 *
	 * @since 1.11.0
	 *
	 * @param mixed $tests Site Health's tests.
	 */
	public function spaceTests( mixed $tests ): mixed {
		return $this->whileUsed( $this->space, $tests );
	}

	/**
	 * The free space's line in the Info tab.
	 *
	 * @since 1.11.0
	 *
	 * @param mixed $info The Info tab's sections.
	 */
	public function spaceInfo( mixed $info ): mixed {
		return null === $this->space ? $info : ( $this->space )()->info( $info );
	}

	/**
	 * The graphics' tests, added while the shop uses graphics.
	 *
	 * @since 1.11.0
	 *
	 * @param mixed $tests Site Health's tests.
	 */
	public function graphicsTests( mixed $tests ): mixed {
		return $this->whileUsed( $this->graphics, $tests );
	}

	/**
	 * The test of the key shoppers' graphics are named by, added while the shop uses graphics.
	 *
	 * @since 1.11.0
	 *
	 * @param mixed $tests Site Health's tests.
	 */
	public function nameKeyTests( mixed $tests ): mixed {
		return $this->whileUsed( $this->nameKey, $tests );
	}

	/**
	 * A test's own tests added while the shop uses graphics, which `WhileGraphicsUsed` decides; the three named
	 * methods above each call it, as a hook needs a callable of its own (the 1.11.0 audit's N2-1, D-3660).
	 *
	 * @param (Closure(): (SpaceHealth|GraphicHealth|NameKeyHealth))|null $make  Builds the test, when Site Health runs.
	 * @param mixed                                                       $tests Site Health's tests.
	 */
	private function whileUsed( ?Closure $make, mixed $tests ): mixed {
		return null !== $make && WhileGraphicsUsed::holds( $this->used ) ? $make()->tests( $tests ) : $tests;
	}

	/**
	 * "Use this site's key", posted from the test's note.
	 *
	 * @since 1.11.0
	 */
	public function adoptNameKey(): void {
		if ( null !== $this->nameKeyAction ) {
			( $this->nameKeyAction )()->adopt();
		}
	}

	/**
	 * The route Site Health's page asks for the Catalogue check's test. It reads and changes nothing, and answers
	 * whoever may see Site Health, as WordPress's own asynchronous tests do
	 * (wp-includes/rest-api/endpoints/class-wp-rest-site-health-controller.php:189).
	 *
	 * @since 0.3.0
	 */
	public function routes(): void {
		// The route written out, as `self::ROUTE` is: the public API's snapshot reads it from this call (D-1234).
		register_rest_route(
			RestNamespace::NAME,
			'/site-health/catalogue-check',
			array(
				'methods'             => 'GET',
				'callback'            => array( $this, 'catalogue' ),
				'permission_callback' => static fn(): bool => current_user_can( 'view_site_health_checks' ),
			)
		);
		// From 1.7.0 the pictures' test, which reads every drawn part, is asked for over REST too (PERF-4, D-1775).
		register_rest_route(
			RestNamespace::NAME,
			'/site-health/composed-pictures',
			array(
				'methods'             => 'GET',
				'callback'            => array( $this, 'pictures' ),
				'permission_callback' => static fn(): bool => current_user_can( 'view_site_health_checks' ),
			)
		);
	}

	/**
	 * Add the tests. Two are direct: an option read and one indexed query each. The pictures' test, which reads the
	 * drawn parts' stored image details, every one, and the Catalogue check are not (PERF-4, D-1775). The pictures'
	 * test keeps its ID, `cbuild_pictures`, as 1.6.0 had it.
	 *
	 * @since 0.3.0
	 *
	 * @param mixed $tests Site Health's tests.
	 * @return mixed
	 */
	public function tests( mixed $tests ): mixed {
		if ( ! is_array( $tests ) ) {
			return $tests;
		}
		$tests = DirectTests::add( $tests, self::TEST_INDEX, __( 'The skateboard builder\'s specs index', 'creative-skateboard-builder' ), array( $this, 'index' ) );
		$tests = DirectTests::add( $tests, self::TEST_JOBS, __( 'The skateboard builder\'s background jobs', 'creative-skateboard-builder' ), array( $this, 'jobs' ) );
		if ( is_multisite() ) {
			$tests = DirectTests::add( $tests, self::TEST_NETWORK, __( 'The skateboard builder on a network', 'creative-skateboard-builder' ), array( $this, 'network' ) );
		}
		$async                         = is_array( $tests['async'] ?? null ) ? $tests['async'] : array();
		$async[ self::TEST_CATALOGUE ] = array(
			'label'             => __( 'The skateboard builder\'s Catalogue check', 'creative-skateboard-builder' ),
			'test'              => rest_url( RestNamespace::NAME . self::ROUTE ),
			'has_rest'          => true,
			'async_direct_test' => array( $this, 'catalogue' ),
		);
		$async[ self::TEST_PICTURES ]  = array(
			'label'             => __( 'The skateboard builder\'s composed pictures', 'creative-skateboard-builder' ),
			'test'              => rest_url( RestNamespace::NAME . self::PICTURES_ROUTE ),
			'has_rest'          => true,
			'async_direct_test' => array( $this, 'pictures' ),
		);
		$tests['async']                = $async;
		return $tests;
	}

	/**
	 * The test of the specs index.
	 *
	 * @since 0.3.0
	 *
	 * @return array{label: string, status: string, badge: array{label: string, color: string}, description: string, actions: string, test: string}
	 */
	public function index(): array {
		return ( new IndexVerdict( $this->health ) )->result();
	}

	/**
	 * The test of the background jobs.
	 *
	 * @since 0.3.0
	 *
	 * @return array{label: string, status: string, badge: array{label: string, color: string}, description: string, actions: string, test: string}
	 */
	public function jobs(): array {
		return ( new JobsVerdict( $this->health, $this->migrations ) )->result();
	}

	/**
	 * On a network: whether the must-use file is in place that drops a deleted site's tables and a deleted account's
	 * saved builds where the plugin is not loaded (#8, D-220).
	 *
	 * @since 0.8.0
	 *
	 * @return array{label: string, status: string, badge: array{label: string, color: string}, description: string, actions: string, test: string}
	 */
	public function network(): array {
		return NetworkVerdict::result();
	}

	/**
	 * The test of the composed pictures: whether this host can draw them and keep them (D-198).
	 *
	 * @since 0.7.0
	 *
	 * @return array{label: string, status: string, badge: array{label: string, color: string}, description: string, actions: string, test: string}
	 */
	public function pictures(): array {
		return ( new PicturesVerdict( $this->pictures, $this->renditions ) )->result();
	}

	/**
	 * The test of the Catalogue check: what keeps a part out of the builder, counted. The findings themselves are on
	 * the check's own screen.
	 *
	 * @since 0.3.0
	 *
	 * @return array{label: string, status: string, badge: array{label: string, color: string}, description: string, actions: string, test: string}
	 */
	public function catalogue(): array {
		return ( new CatalogueVerdict( $this->check ) )->result();
	}

	/**
	 * Add the plugin's section to the Info tab, as `SiteInfo` fills it (the cohesion review's C-96, D-1234).
	 *
	 * @since 0.3.0
	 *
	 * @param mixed $info The sections.
	 * @return mixed
	 */
	public function info( mixed $info ): mixed {
		return ( new SiteInfo( $this->health, $this->settings, $this->migrations ) )->info( $info );
	}
}
