<?php
/**
 * Site Health's test of the key shoppers' graphics are named by.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Health;

use Closure;
use CreativeBranding\SkateboardBuilder\Port\GraphicFiles;
use CreativeBranding\SkateboardBuilder\Service\GraphicStemsFound;
use CreativeBranding\SkateboardBuilder\Service\Health;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Where the key shoppers' graphics are named by is missing, or is not the one the folder's files were stored under, as
 * after a database restored from another site, those files can't be read and the clean-up keeps them all: Site Health
 * says so, critical, with what puts it right (A4's lane audit, F2 and F3, D-2705). A class of its own, one job, built
 * only when Site Health asks for its tests, as `SpaceHealth` is (`SiteHealth::withNameKey()`).
 *
 * @since 1.10.0
 */
final class NameKeyHealth {

	/**
	 * The test's identifier.
	 *
	 * @since 1.10.0
	 */
	public const string TEST = 'cbuild_graphic_name_key';

	/**
	 * Constructor.
	 *
	 * @since 1.10.0
	 *
	 * @param Closure(): GraphicFiles $files The graphics' folder, built when the test runs.
	 */
	public function __construct( private Closure $files ) {}

	/**
	 * Add the test.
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
		$direct               = is_array( $tests['direct'] ?? null ) ? $tests['direct'] : array();
		$direct[ self::TEST ] = array(
			'label' => __( 'The key shoppers\' graphics are named by', 'creative-skateboard-builder' ),
			'test'  => array( $this, 'key' ),
		);
		$tests['direct']      = $direct;
		return $tests;
	}

	/**
	 * The test.
	 *
	 * @since 1.10.0
	 *
	 * @return array{label: string, status: string, badge: array{label: string, color: string}, description: string, actions: string, test: string}
	 */
	public function key(): array {
		if ( GraphicStemsFound::keyHolds( ( $this->files )() ) ) {
			return HealthResult::of( self::TEST, Health::GOOD, __( 'Shoppers\' graphics are named by the site\'s key', 'creative-skateboard-builder' ), __( 'The files of shoppers\' graphics are stored under names made with this site\'s own key, the one they were stored with.', 'creative-skateboard-builder' ), '' );
		}
		return HealthResult::of(
			self::TEST,
			Health::CRITICAL,
			__( 'The key shoppers\' graphics are named by is missing or has changed', 'creative-skateboard-builder' ),
			__( 'Files of shoppers\' graphics stored before the change can\'t be read, so an order\'s print file can\'t be made from them, and the clean-up keeps every file it can\'t match to a graphic.', 'creative-skateboard-builder' ),
			esc_html__( 'Put back the cbuild_graphic_name_key option from the backup these files came with.', 'creative-skateboard-builder' )
		);
	}
}
