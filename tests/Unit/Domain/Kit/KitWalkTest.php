<?php
/**
 * A kit's documents over random values: the 1.10.0 update's step and the decoders.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Domain\Kit;

use CreativeBranding\SkateboardBuilder\Domain\Graphic\GraphicSwitch;
use CreativeBranding\SkateboardBuilder\Domain\Kit\AssemblyChoice;
use CreativeBranding\SkateboardBuilder\Domain\Kit\BoardView;
use CreativeBranding\SkateboardBuilder\Domain\Kit\InvalidDocument;
use CreativeBranding\SkateboardBuilder\Domain\Kit\KitSettings;
use CreativeBranding\SkateboardBuilder\Domain\Kit\SettingsKeys;
use CreativeBranding\SkateboardBuilder\Domain\Kit\ShopSwitches;
use CreativeBranding\SkateboardBuilder\Domain\Kit\ViewControls;
use CreativeBranding\SkateboardBuilder\Tests\Support\Domain\KitDocuments;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\TestCase;
use Random\Engine\Mt19937;
use Random\Randomizer;

/**
 * The 1.14.0 audit's TDOM-D1 and TDOM-D3. `ShopSwitches::owned()` was held one key at a time, where it rebuilds the
 * board's view and the close-up from the whole document; and no test held that a bent document is a kit or refused,
 * never PHP's own error. Seeded walks (Mt19937, the seed in each test). In the group `invariant`, which the domain's path
 * coverage and Infection leave out (D-059); ShopSwitchesTest, KitTest and the documents' tests pin the cases.
 */
#[Group( 'invariant' )]
final class KitWalkTest extends TestCase {

	/** How many documents each walk takes. */
	private const int RUNS = 3000;

	/**
	 * One of the values, at random.
	 *
	 * @template T
	 * @param Randomizer $random The walk's randomness.
	 * @param list<T>    $values The values.
	 * @return T
	 */
	private static function one( Randomizer $random, array $values ): mixed {
		return $values[ $random->getInt( 0, count( $values ) - 1 ) ];
	}

	/**
	 * A kit's settings as a kit saved before 1.10.0 may hold them: each switch left out, on or off, the board's view any
	 * of its own, the 3D view's switch with it or against it, the close-up and a view button that is no switch either
	 * way, and the graphic's switch as 1.9.0 wrote it or not.
	 *
	 * @param Randomizer $random The walk's randomness.
	 * @return array<string, mixed>
	 */
	private static function saved( Randomizer $random ): array {
		$document = array( 'schema_version' => 1 );
		$absent   = new \stdClass();
		$choices  = array(
			ShopSwitches::BOARD         => array( $absent, ...array_map( static fn( BoardView $view ): string => $view->value, BoardView::cases() ) ),
			SettingsKeys::VIEW_3D       => array( $absent, true, false ),
			ViewControls::VIEWS['top']  => array( $absent, true, false ),
			GraphicSwitch::KEY          => array( $absent, true, false, 'yes' ),
			'view_3d_opens'             => array( $absent, 'build', 'graphic', 'top' ),
			ShopSwitches::FOLLOWS       => array( $absent, array(), ShopSwitches::SWITCHES, array( SettingsKeys::AR, 'not_a_switch' ) ),
		);
		foreach ( ShopSwitches::SWITCHES as $key ) {
			$choices[ $key ] ??= array( $absent, true, false );
		}
		foreach ( $choices as $key => $values ) {
			$value = self::one( $random, $values );
			if ( $absent !== $value ) {
				$document[ $key ] = $value;
			}
		}
		return $document;
	}

	/**
	 * A shop's defaults: each switch on or off, the board's view any of its own.
	 *
	 * @param Randomizer $random The walk's randomness.
	 */
	private static function shop( Randomizer $random ): ShopSwitches {
		$shop = ShopSwitches::read( null );
		foreach ( ShopSwitches::SWITCHES as $key ) {
			$shop = $shop->with( $key, ShopSwitches::BOARD === $key ? self::one( $random, BoardView::cases() )->value : 0 === $random->getInt( 0, 1 ) );
		}
		return $shop;
	}

	public function test_a_kit_owned_by_the_update_reads_as_before_and_owning_it_again_or_a_shops_defaults_change_nothing(): void {
		$random  = new Randomizer( new Mt19937( 31 ) );
		$checked = 0;
		for ( $run = 0; $run < self::RUNS; ++$run ) {
			$document = self::saved( $random );
			$said     = "seed 31, run {$run}: " . (string) json_encode( $document );
			try {
				$before = KitSettings::fromDocument( $document );
			} catch ( InvalidDocument ) {
				continue;
			}
			++$checked;
			$owned = ShopSwitches::owned( $document );
			self::assertEquals( $before, KitSettings::fromDocument( $owned ), $said . ': read as before' );
			self::assertSame( $owned, ShopSwitches::owned( $owned ), $said . ': owned again, unchanged' );
			self::assertSame( $owned, self::shop( $random )->applied( $owned ), $said . ': no shop default reaches it' );
		}
		self::assertGreaterThan( self::RUNS / 2, $checked, 'most documents read' );
	}

	/**
	 * Any value a decoded JSON document may hold, nested a little.
	 *
	 * @param Randomizer $random The walk's randomness.
	 * @param int        $depth  How deep it may nest.
	 */
	private static function json( Randomizer $random, int $depth = 2 ): mixed {
		$kind = $random->getInt( 0, 0 === $depth ? 9 : 11 );
		return match ( $kind ) {
			0       => null,
			1       => true,
			2       => false,
			3       => $random->getInt( PHP_INT_MIN, PHP_INT_MAX ),
			4       => $random->getInt( -3, 100 ),
			5       => $random->getFloat( -1e6, 1e6 ),
			6       => '',
			7       => self::one( $random, array( '0', '-1', '8.25', '1/2', '2-4', 'yes', 'left', 'deck', '9999999999999999999', "\u{0661}", "a\nb" ) ),
			8       => $random->getBytes( $random->getInt( 1, 8 ) ),
			9       => array(),
			10      => array( self::json( $random, $depth - 1 ), self::json( $random, $depth - 1 ) ),
			default => array( self::one( $random, array( 'key', 'enabled', 'over', 'riser', 'rows', 'shoe', 'slot' ) ) => self::json( $random, $depth - 1 ) ),
		};
	}

	/**
	 * Every path to a value in a document, the document's own root left out.
	 *
	 * @param array<mixed>     $document The document.
	 * @param list<int|string> $above    The path to it.
	 * @return list<list<int|string>>
	 */
	private static function paths( array $document, array $above = array() ): array {
		$paths = array();
		foreach ( $document as $key => $value ) {
			$paths[] = array( ...$above, $key );
			if ( is_array( $value ) ) {
				array_push( $paths, ...self::paths( $value, array( ...$above, $key ) ) );
			}
		}
		return $paths;
	}

	/**
	 * The document with the value at a path replaced, or taken out when the value is the walk's marker for none.
	 *
	 * @param array<mixed>     $document The document.
	 * @param list<int|string> $path     The path.
	 * @param mixed            $value    The value.
	 * @return array<mixed>
	 */
	private static function bent( array $document, array $path, mixed $value ): array {
		$key = array_shift( $path );
		if ( array() === $path ) {
			if ( $value instanceof \stdClass ) {
				unset( $document[ $key ] );
				return $document;
			}
			$document[ $key ] = $value;
			return $document;
		}
		$inner            = $document[ $key ];
		$document[ $key ] = is_array( $inner ) ? self::bent( $inner, $path, $value ) : $inner;
		return $document;
	}

	public function test_a_kits_documents_with_any_value_bent_are_a_kit_or_refused(): void {
		$documents = array(
			'slots'    => KitDocuments::slots(),
			'rules'    => KitDocuments::rules(),
			'presets'  => KitDocuments::presets(),
			'assembly' => KitDocuments::assembly(),
			'layout'   => array(
				'schema_version' => 1,
				'stage_side'     => 'left',
				'show_presets'   => true,
			),
			'settings' => ShopSwitches::read( null )->fresh() + array(
				'lead_days'     => '2-4',
				'common_width'  => '8.25',
				'assembly'      => AssemblyChoice::Shopper->value,
				'view_3d_opens' => 'build',
				'width_guide'   => array(
					'rows' => array(
						array(
							'shoe' => '9',
							'from' => '8.25',
							'to'   => '8.5',
						),
					),
				),
			),
		);
		$kit       = static fn( array $documents ): mixed => KitDocuments::kit( $documents['slots'], $documents['rules'], $documents['presets'], $documents['assembly'], null, $documents['layout'], $documents['settings'] );
		self::assertNotNull( $kit( $documents ), 'the documents as they are make a kit' );
		$random  = new Randomizer( new Mt19937( 32 ) );
		$refused = 0;
		for ( $run = 0; $run < self::RUNS; ++$run ) {
			$name  = self::one( $random, array_keys( $documents ) );
			$paths = self::paths( $documents[ $name ] );
			$path  = self::one( $random, $paths );
			$value = 0 === $random->getInt( 0, 9 ) ? new \stdClass() : self::json( $random );
			$bent  = array( $name => self::bent( $documents[ $name ], $path, $value ) ) + $documents;
			$said  = "seed 32, run {$run}: {$name}." . implode( '.', $path ) . ' = ' . var_export( $value, true );
			try {
				$kit( $bent );
			} catch ( InvalidDocument ) {
				++$refused;
			} catch ( \Throwable $thrown ) {
				self::fail( $said . ': ' . $thrown::class . ': ' . $thrown->getMessage() );
			}
		}
		self::assertGreaterThan( 0, $refused, 'some bent documents are refused' );
	}
}
