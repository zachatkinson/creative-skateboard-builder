<?php
/**
 * The one fit engine the services share.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Service;

use CreativeBranding\SkateboardBuilder\Container;
use CreativeBranding\SkateboardBuilder\Domain\Fit\FitEngine;
use CreativeBranding\SkateboardBuilder\Front\GuidedStart;
use CreativeBranding\SkateboardBuilder\Service\BuildState;
use CreativeBranding\SkateboardBuilder\Service\BuildSwaps;
use CreativeBranding\SkateboardBuilder\Service\CartWarnings;
use CreativeBranding\SkateboardBuilder\Service\CatalogueCheck;
use CreativeBranding\SkateboardBuilder\Service\GuidedBuilds;
use CreativeBranding\SkateboardBuilder\Service\KitEditor;
use CreativeBranding\SkateboardBuilder\Service\ShopFit;
use CreativeBranding\SkateboardBuilder\Service\StepShelf;
use PHPUnit\Framework\TestCase;

/**
 * S2-22, D-1630: the services that check fit are given the container's one engine, and one built with the arguments
 * 1.6.0 passes makes its own.
 */
final class ShopFitTest extends TestCase {

	/**
	 * The services that hold the shop's engine.
	 */
	private const HOLDERS = array( CatalogueCheck::class, StepShelf::class, BuildState::class, BuildSwaps::class, KitEditor::class, GuidedStart::class, GuidedBuilds::class, CartWarnings::class );

	public function test_the_engine_has_the_standard_rules(): void {
		self::assertEquals( FitEngine::standard(), ( new ShopFit() )->engine );
	}

	public function test_the_container_gives_each_service_its_one_engine(): void {
		$container = new Container();
		$shared    = $container->get( ShopFit::class );
		foreach ( self::HOLDERS as $class ) {
			self::assertSame( $shared, ( new \ReflectionProperty( $class, 'fit' ) )->getValue( $container->get( $class ) ), $class );
		}
		self::assertSame( $shared, $container->get( ShopFit::class ), 'built once' );
	}

	// The kit editor hands the engine on to its two checks, which 1.6.0 never had.
	public function test_the_kit_editor_gives_its_checks_the_engine_it_holds(): void {
		$editor = ( new Container() )->get( KitEditor::class );
		$engine = ( new \ReflectionProperty( KitEditor::class, 'fit' ) )->getValue( $editor )->engine;
		foreach ( array( 'presets', 'notes' ) as $check ) {
			$held = ( new \ReflectionProperty( KitEditor::class, $check ) )->getValue( $editor );
			self::assertSame( $engine, ( new \ReflectionProperty( $held, 'engine' ) )->getValue( $held ), $check );
		}
	}

}
