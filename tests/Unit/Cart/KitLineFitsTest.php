<?php
/**
 * A kit's line's fit warnings.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Cart;

use CreativeBranding\SkateboardBuilder\Cart\CartBuildAddress;
use CreativeBranding\SkateboardBuilder\Cart\KitLineFits;
use CreativeBranding\SkateboardBuilder\Domain\Fit\BuildValidator;
use CreativeBranding\SkateboardBuilder\Domain\Fit\BuildWarnings;
use CreativeBranding\SkateboardBuilder\Domain\Fit\FitEngine;
use CreativeBranding\SkateboardBuilder\Domain\Kit\Kit;
use CreativeBranding\SkateboardBuilder\Domain\Kit\Picks;
use CreativeBranding\SkateboardBuilder\Domain\Kit\SlotKey;
use CreativeBranding\SkateboardBuilder\Service\Build;
use CreativeBranding\SkateboardBuilder\Tests\Support\Domain\Builds;
use CreativeBranding\SkateboardBuilder\Tests\Support\Domain\KitDocuments;
use CreativeBranding\SkateboardBuilder\Tests\Support\Domain\Shop;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

/**
 * #410 (D-4095): the cart's kit line says the engine's warnings, as the step and the review do, an entry a warned slot,
 * and wheels that need risers link to the risers step with the build, as Edit build carries it.
 */
#[CoversClass( KitLineFits::class )]
#[CoversClass( CartBuildAddress::class )]
final class KitLineFitsTest extends TestCase {

	/**
	 * The engine's warnings on these picks.
	 *
	 * @param Kit   $kit   The kit.
	 * @param Picks $picks The picks.
	 * @return array<string, non-empty-list<\CreativeBranding\SkateboardBuilder\Domain\Rule\Finding>>
	 */
	private static function warned( Kit $kit, Picks $picks ): array {
		$ids = array();
		foreach ( $picks->slots() as $slot ) {
			$ids[ $slot ] = array( $picks->part( $slot )?->id ?? 0 );
		}
		return BuildWarnings::of( ( new BuildValidator( FitEngine::standard() ) )->validate( $kit, $picks, $ids ) );
	}

	public function test_wheels_that_need_risers_say_so_with_a_link_to_the_risers_step(): void {
		$kit     = Shop::kit();
		$build   = new Build( 'b-1', 900, array( 'deck' => 103 ), array( 'deck' => 1 ), false );
		$entries = KitLineFits::of( $build, $kit, null, 'Complete skateboard (1 of 2)', self::warned( $kit, Builds::complete( array( SlotKey::WHEELS => Builds::wheel( '58' ) ) ) ) );
		self::assertSame(
			array(
				array(
					'key'     => 'Wheels',
					'value'   => "Needs \u{00BC}\u{2033} risers with your trucks",
					'display' => "Needs \u{00BC}\u{2033} risers with your trucks <a href=\"https://shop.test/?p=900&#038;cbuild%5Bdeck%5D=103&#038;cbuild%5Bstep%5D=risers&#038;cbuild%5Bassembly%5D=0&#038;cbuild%5B_replace%5D=b-1&#038;cbuild%5B_cart%5D=1\" aria-label=\"Choose risers: Complete skateboard (1 of 2)\">Choose risers</a>",
					'raw_key' => 'cbuild_fit',
				),
			),
			$entries
		);
		self::assertSame( array(), KitLineFits::of( $build, $kit, null, 'Complete skateboard (1 of 2)', array() ), 'nothing warns, nothing said' );
	}

	public function test_a_warning_with_no_short_words_says_its_sentence_with_no_link(): void {
		$kit     = Shop::kit();
		$build   = new Build( 'b-1', 900, array( 'deck' => 103 ), array( 'deck' => 1 ), false );
		$entries = KitLineFits::of( $build, $kit, null, 'Complete skateboard (1 of 2)', self::warned( $kit, Builds::complete( array( SlotKey::WHEELS => Builds::wheel( '58' ), SlotKey::HARDWARE => Builds::bolts( '1.5' ) ) ) ) );
		self::assertSame( array( 'Wheels', 'Hardware' ), array_column( $entries, 'key' ), 'a slot each, in step order' );
		self::assertStringStartsWith( 'Bolts of 1½″', $entries[1]['value'] );
		self::assertSame( esc_html( $entries[1]['value'] ), $entries[1]['display'] );
	}

	public function test_on_a_kit_with_no_risers_the_wheels_warn_with_no_link_and_an_unknown_slot_is_named_by_its_key(): void {
		$kit     = KitDocuments::kit( KitDocuments::slotsIn( SlotKey::DECK, SlotKey::TRUCKS, SlotKey::HARDWARE ) );
		$build   = new Build( 'b-1', 900, array( 'deck' => 103 ), array( 'deck' => 1 ), false );
		$entries = KitLineFits::of( $build, $kit, null, 'Complete skateboard (1 of 2)', self::warned( Shop::kit(), Builds::complete( array( SlotKey::WHEELS => Builds::wheel( '58' ) ) ) ) );
		self::assertSame( array( SlotKey::WHEELS, "Needs \u{00BC}\u{2033} risers with your trucks" ), array( $entries[0]['key'], $entries[0]['display'] ) );
	}

	/**
	 * Risers picked too thin: R3's warning lands on the risers, the last slot it reads in the kit's order, and that
	 * entry says the riser's own words, as its card does (D-4107), with the link to the risers step (the 1.14.0 audit's
	 * DOM-2, DOM-3, FRT-401 and FRT-402, D-4117). It covers the usual kit's order, risers after the wheels; the wheels'
	 * own words, risers left out, are the first test's.
	 */
	public function test_risers_picked_too_thin_say_the_risers_own_words_on_the_risers(): void {
		$kit     = Shop::kit();
		$build   = new Build( 'b-1', 900, array( 'deck' => 103 ), array( 'deck' => 1 ), false );
		$warned  = self::warned( $kit, Builds::complete( array( SlotKey::WHEELS => Builds::wheel( '58' ), SlotKey::RISERS => Builds::riser( '0.125' ) ) ) );
		$entries = KitLineFits::of( $build, $kit, null, 'Complete skateboard (1 of 2)', $warned );
		self::assertSame( array( SlotKey::RISERS ), array_keys( $warned ), 'on the risers, not the wheels' );
		self::assertSame( array( 'Risers', "Too thin for your wheels, which need \u{00BC}\u{2033}" ), array( $entries[0]['key'], $entries[0]['value'] ) );
		self::assertStringContainsString( '>Choose risers</a>', $entries[0]['display'] );
	}

	// The 1.14.0 rotation read's ROT-S-3: each build's link replaces a different build, so each is named by its build,
	// as Edit build is (#412, D-4083), and a name's markup is said as text.
	public function test_each_builds_choose_risers_link_is_named_by_its_build(): void {
		$kit    = Shop::kit();
		$build  = new Build( 'b-1', 900, array( 'deck' => 103 ), array( 'deck' => 1 ), false );
		$warned = self::warned( $kit, Builds::complete( array( SlotKey::WHEELS => Builds::wheel( '58' ) ) ) );
		self::assertStringContainsString( 'aria-label="Choose risers: Street &quot;pro&quot; (2 of 2)"', KitLineFits::of( $build, $kit, null, 'Street "pro" (2 of 2)', $warned )[0]['display'] );
	}
}
