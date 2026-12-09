<?php
/**
 * Site Health's tests of what shoppers' graphics need from the site.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Health;

use Closure;
use CreativeBranding\SkateboardBuilder\Domain\Graphic\SiteCountState;
use CreativeBranding\SkateboardBuilder\Port\GraphicImages;
use CreativeBranding\SkateboardBuilder\Port\GraphicTerms;
use CreativeBranding\SkateboardBuilder\Service\GraphicCount;
use CreativeBranding\SkateboardBuilder\Service\Health;
use CreativeBranding\SkateboardBuilder\Service\UnsavedTypes;
use CreativeBranding\SkateboardBuilder\Words\CountWords;
use CreativeBranding\SkateboardBuilder\Words\EditorWords;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * A direct test through `site_status_tests` (wp-admin/includes/class-wp-site-health.php:3045 in WordPress 7.1.5): whether
 * an image editor the graphics are saved with can save each type a shopper may upload. Where one can't, every upload of
 * that type is refused, whatever the shopper does, so the test is critical (Cowork's 1.9.0 review, #294, D-2731). And
 * how many graphics no order holds the site keeps against Graphics the site keeps: recommended from four fifths, so the
 * shop hears before uploads are refused, and critical at the limit (#297, D-2732).
 * `SiteHealth` hooks it, and the container builds it only when Site Health asks for its tests, so no request builds
 * it at boot (D-2498, D-2549).
 *
 * @since 1.10.0
 */
final class GraphicHealth {

	/**
	 * The editor's test's identifier.
	 *
	 * @since 1.10.0
	 */
	public const string TEST_EDITOR = 'cbuild_graphic_editor';

	/**
	 * The count's test's identifier.
	 *
	 * @since 1.10.0
	 */
	public const string TEST_COUNT = 'cbuild_graphic_count';

	/**
	 * Constructor.
	 *
	 * @since 1.10.0
	 *
	 * @param Closure(): GraphicImages $images Whether the editors save a type, built when a test runs.
	 * @param Closure(): GraphicCount  $count  How many graphics no order holds the site keeps, of how many it may.
	 * @param Closure(): GraphicTerms  $terms  How long a graphic no order holds is kept.
	 */
	public function __construct( private Closure $images, private Closure $count, private Closure $terms ) {}

	/**
	 * Add the tests.
	 *
	 * @since 1.10.0
	 *
	 * @param mixed $tests Site Health's tests.
	 * @return mixed
	 */
	public function tests( mixed $tests ): mixed {
		if ( ! is_array( $tests ) ) {
			return $tests;
		}
		$direct                      = is_array( $tests['direct'] ?? null ) ? $tests['direct'] : array();
		$direct[ self::TEST_EDITOR ] = array(
			'label' => __( 'An image editor for shoppers\' graphics', 'creative-skateboard-builder' ),
			'test'  => array( $this, 'editor' ),
		);
		$direct[ self::TEST_COUNT ]  = array(
			'label' => __( 'How many shoppers\' graphics the site keeps', 'creative-skateboard-builder' ),
			'test'  => array( $this, 'count' ),
		);
		$tests['direct']             = $direct;
		return $tests;
	}

	/**
	 * The editor's test: good where each type is saved, critical where one is not, naming it.
	 *
	 * @since 1.10.0
	 *
	 * @return array{label: string, status: string, badge: array{label: string, color: string}, description: string, actions: string, test: string}
	 */
	public function editor(): array {
		$unsaved = UnsavedTypes::of( ( $this->images )() );
		if ( array() === $unsaved ) {
			return HealthResult::of( self::TEST_EDITOR, Health::GOOD, __( 'Shoppers\' graphics can be saved', 'creative-skateboard-builder' ), __( 'This site\'s image editor saves JPEG and PNG images, so a shopper\'s own graphic can be taken.', 'creative-skateboard-builder' ), '' );
		}
		return HealthResult::of(
			self::TEST_EDITOR,
			Health::CRITICAL,
			__( 'Shoppers\' graphics are refused: no image editor can save them', 'creative-skateboard-builder' ),
			EditorWords::says( $unsaved ),
			esc_html( EditorWords::action() )
		);
	}

	/**
	 * The count's test: good below four fifths of the limit, recommended from them, critical at it.
	 *
	 * @since 1.10.0
	 *
	 * @return array{label: string, status: string, badge: array{label: string, color: string}, description: string, actions: string, test: string}
	 */
	public function count(): array {
		$count = ( $this->count )()->now();
		$state = $count->state();
		return HealthResult::of(
			self::TEST_COUNT,
			match ( $state ) {
				SiteCountState::Room => Health::GOOD,
				SiteCountState::Near => Health::RECOMMENDED,
				SiteCountState::Full => Health::CRITICAL,
			},
			CountWords::heading( $state ),
			CountWords::says( $count, ( $this->terms )()->retention()->unorderedDays ),
			SiteCountState::Room === $state ? '' : esc_html( CountWords::action() )
		);
	}
}
