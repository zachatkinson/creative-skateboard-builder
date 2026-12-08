<?php
/**
 * Site Health's note where GD holds a shopper's graphic below the shop's setting.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Health;

use Closure;
use CreativeBranding\SkateboardBuilder\Hookable;
use CreativeBranding\SkateboardBuilder\Domain\Graphic\UploadLimits;
use CreativeBranding\SkateboardBuilder\Port\GraphicTerms;
use CreativeBranding\SkateboardBuilder\Words\GraphicWords;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Where the image editor is GD and the memory WordPress gives image work takes fewer pixels than the shop's setting,
 * Site Health says so, with the size taken and what would give the setting's (D-2238). Nothing is said otherwise.
 *
 * @since 1.9.0
 */
final class GraphicMemoryHealth implements Hookable {

	/**
	 * The test's identifier.
	 *
	 * @since 1.9.0
	 */
	public const string TEST_MEMORY = 'cbuild_graphic_memory';

	/**
	 * Constructor.
	 *
	 * @since 1.9.0
	 *
	 * @param Closure(): GraphicTerms $terms The shop's limits, held to the memory, built when a test runs.
	 */
	public function __construct( private Closure $terms ) {}

	/**
	 * Add the hooks.
	 *
	 * @since 1.9.0
	 */
	public function register(): void {
		add_filter( 'site_status_tests', array( $this, 'tests' ) );
	}

	/**
	 * Add the test where the memory holds the cap.
	 *
	 * @since 1.9.0
	 *
	 * @param mixed $tests Site Health's tests.
	 * @return mixed
	 */
	public function tests( mixed $tests ): mixed {
		if ( ! is_array( $tests ) || null === ( $this->terms )()->limits()->memory ) {
			return $tests;
		}
		$direct                      = is_array( $tests['direct'] ?? null ) ? $tests['direct'] : array();
		$direct[ self::TEST_MEMORY ] = array(
			'label' => __( 'The skateboard builder\'s graphics and PHP\'s memory', 'creative-skateboard-builder' ),
			'test'  => array( $this, 'memory' ),
		);
		$tests['direct']             = $direct;
		return $tests;
	}

	/**
	 * The test.
	 *
	 * @since 1.9.0
	 *
	 * @return array{label: string, status: string, badge: array{label: string, color: string}, description: string, actions: string, test: string}
	 */
	public function memory(): array {
		$limits = ( $this->terms )()->limits();
		return array(
			'label'       => $limits->starved()
				? __( 'Shoppers\' graphics can hardly be taken: PHP\'s memory for image work is nearly used up', 'creative-skateboard-builder' )
				: sprintf(
					/* translators: %s: the most megapixels a shopper's graphic may have here, such as 19.5. */
					_n( 'Shoppers\' graphics are held to %s megapixel by PHP\'s memory', 'Shoppers\' graphics are held to %s megapixels by PHP\'s memory', GraphicWords::megapixelForm( $limits->most() ), 'creative-skateboard-builder' ),
					GraphicWords::megapixels( $limits->most() )
				),
			'status'      => 'recommended',
			'badge'       => array(
				'label' => __( 'Skateboard builder', 'creative-skateboard-builder' ),
				'color' => 'orange',
			),
			'description' => '<p>' . esc_html( self::said( $limits ) ) . '</p>',
			'actions'     => '<p>' . esc_html__( 'To take the setting\'s full size, ask your host for the Imagick PHP extension, or for more memory for image work (WP_MAX_MEMORY_LIMIT).', 'creative-skateboard-builder' ) . '</p>',
			'test'        => self::TEST_MEMORY,
		);
	}

	/**
	 * What the test says: the size the memory takes, or, below a megapixel, that it takes almost none (D-2240).
	 *
	 * @param UploadLimits $limits The shop's limits, held to the memory.
	 */
	private static function said( UploadLimits $limits ): string {
		if ( $limits->starved() ) {
			return sprintf(
				/* translators: %s: the most megapixels the shop's setting allows, such as 30. */
				__( 'This site saves images with GD, which holds a whole image in PHP\'s memory. The memory WordPress gives image work is nearly used up, so a shopper\'s graphic of less than a megapixel can be taken, not the %s the shop\'s setting allows. Larger ones are refused before they are read, asking the shopper to try again later or with a smaller image.', 'creative-skateboard-builder' ),
				GraphicWords::megapixels( $limits->pixels )
			);
		}
		return sprintf(
			/* translators: 1: the most megapixels the memory takes, such as 19.5. 2: the shop's setting, such as 30. */
			_n( 'This site saves images with GD, which holds a whole image in PHP\'s memory. With the memory WordPress gives image work, a shopper\'s graphic can have up to %1$s megapixel, fewer than the %2$s the shop\'s setting allows. Larger ones are refused before they are read, with the size the shop takes.', 'This site saves images with GD, which holds a whole image in PHP\'s memory. With the memory WordPress gives image work, a shopper\'s graphic can have up to %1$s megapixels, fewer than the %2$s the shop\'s setting allows. Larger ones are refused before they are read, with the size the shop takes.', GraphicWords::megapixelForm( $limits->most() ), 'creative-skateboard-builder' ),
			GraphicWords::megapixels( $limits->most() ),
			GraphicWords::megapixels( $limits->pixels )
		);
	}
}
