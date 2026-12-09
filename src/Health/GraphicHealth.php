<?php
/**
 * Site Health's tests of what shoppers' graphics need from the site.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Health;

use Closure;
use CreativeBranding\SkateboardBuilder\Hookable;
use CreativeBranding\SkateboardBuilder\Port\GraphicImages;
use CreativeBranding\SkateboardBuilder\Service\Health;
use CreativeBranding\SkateboardBuilder\Service\UnsavedTypes;
use CreativeBranding\SkateboardBuilder\Words\EditorWords;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * A direct test through `site_status_tests` (wp-admin/includes/class-wp-site-health.php:3045 in WordPress 7.1.5): whether
 * an image editor the graphics are saved with can save each type a shopper may upload. Where one can't, every upload of
 * that type is refused, whatever the shopper does, so the test is critical (Cowork's 1.9.0 review, #294, D-2731).
 * Nothing is built until Site Health runs its tests.
 *
 * @since 1.10.0
 */
final class GraphicHealth implements Hookable {

	/**
	 * The editor's test's identifier.
	 *
	 * @since 1.10.0
	 */
	public const string TEST_EDITOR = 'cbuild_graphic_editor';

	/**
	 * Constructor.
	 *
	 * @since 1.10.0
	 *
	 * @param Closure(): GraphicImages $images Whether the editors save a type, built when a test runs.
	 */
	public function __construct( private Closure $images ) {}

	/**
	 * Add the hooks.
	 *
	 * @since 1.10.0
	 */
	public function register(): void {
		add_filter( 'site_status_tests', array( $this, 'tests' ) );
	}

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
}
