<?php
/**
 * What other plugins add to the builder's cards, picture and review.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Front;

use CreativeBranding\SkateboardBuilder\Domain\Kit\SlotKey;
use CreativeBranding\SkateboardBuilder\Front\BuildLink;
use CreativeBranding\SkateboardBuilder\Service\State;
use CreativeBranding\SkateboardBuilder\Tests\Support\BuilderTestCase;
use CreativeBranding\SkateboardBuilder\Tests\Support\Domain\Parts;
use CreativeBranding\SkateboardBuilder\Tests\Support\Domain\Shop;

/**
 * Spec, Extending: the classes and notes another plugin gives a part, on its card, in the picture, at the review and on
 * a ready build's tile (from BuilderTest, split by job, D-3466).
 */
final class BuilderOtherPluginsTest extends BuilderTestCase {

	public function test_a_card_lists_its_notes_and_the_summary_what_other_plugins_add(): void {
		$specs                    = array(
			'baseplate'     => 'new_school',
			'axle_diameter' => '8',
			'set_size'      => 2,
		);
		$parts                    = Shop::parts();
		$parts[ SlotKey::TRUCKS ] = array( Shop::priced( Parts::indy( '149', $specs ), 5400 ) );
		$this->kits->add( self::KIT, Shop::kit(), $parts );
		$GLOBALS['cbuild_test_filters']['cbuild_summary_notes'] = static fn(): array => array( 'Ships in a box.', 'Free stickers.' );
		$view = $this->show( new BuildLink( array( SlotKey::DECK => 103 ), null, SlotKey::TRUCKS ) )['view'];

		// Cowork's review, should-fix 4: the trucks give no largest wheel, which is the owner's to fix (the catalogue
		// check says so), not a note on a card that fits.
		self::assertSame( array(), $view['step']['options'][0]['notes'], 'a card that fits says nothing of what was assumed' );
		self::assertSame( array( array( 'text' => 'Ships in a box.' ), array( 'text' => 'Free stickers.' ) ), $view['summary']['notes'] );

		$wheels = $this->show( new BuildLink( array( SlotKey::DECK => 103, SlotKey::TRUCKS => 149 ), null, SlotKey::WHEELS ) )['view']['step']['options'];
		$warned = array_values( array_filter( $wheels, static fn( array $card ): bool => 303 === $card['id'] ) )[0];
		self::assertStringContainsString( 'cbuild-card--warn', $warned['classes'] );
		self::assertSame( array( array( 'text' => "Wheels of 58\u{00A0}mm are 2\u{00A0}mm over what the trucks clear, which is 56\u{00A0}mm. A riser of ¼″ or thicker makes the room." ) ), $warned['notes'], 'a card that warns keeps its notes' );
	}

	public function test_another_plugin_adds_classes_to_a_card_after_the_builders_own_made_safe(): void {
		$GLOBALS['cbuild_test_filters']['cbuild_part_classes'] = static function ( array $classes, int $part, string $slot, int $kit ): array {
			return 101 === $part && SlotKey::DECK === $slot && self::KIT === $kit ? array( 'is-staff-pick', 'cbuild-card', 'bad class"', 7 ) : array();
		};
		$cards = $this->show( new BuildLink() )['view']['step']['options'];
		self::assertSame( 'cbuild-card cbuild-card--fits is-staff-pick badclass', $cards[0]['classes'] );
		self::assertSame( 'cbuild-card cbuild-card--fits', $cards[1]['classes'] );

		$GLOBALS['cbuild_test_filters']['cbuild_part_classes'] = static fn(): string => 'is-staff-pick';
		self::assertSame( 'cbuild-card cbuild-card--fits', $this->show( new BuildLink() )['view']['step']['options'][0]['classes'], 'An answer that is no list adds nothing.' );
	}

	// Audit, spec review S8. The spec: "A flagged part blurs on its card in a step, in the parts picture and in the
	// review", by cbuild_part_classes: the same answer reaches every place the part is shown.
	public function test_another_plugins_classes_reach_the_part_in_the_picture_and_the_review(): void {
		$GLOBALS['cbuild_test_filters']['cbuild_part_classes'] = static function ( array $classes, int $part, string $slot, int $kit ): array {
			return 101 === $part && SlotKey::DECK === $slot && self::KIT === $kit ? array( 'is-flagged', 'bad class"' ) : array();
		};
		$view = $this->show( new BuildLink( self::STREET, null, State::REVIEW ) )['view'];

		self::assertSame( 'cbuild-picture__item is-flagged badclass', $view['picture']['items'][0]['classes'] );
		self::assertSame( 'cbuild-picture__item', $view['picture']['items'][1]['classes'] );
		$review = array_column( $view['review']['items'], 'classes', 'key' );
		self::assertSame( 'cbuild-review__item is-flagged badclass', $review[ SlotKey::DECK ] );
		self::assertSame( 'cbuild-review__item', $review[ SlotKey::TRUCKS ] );
		// Issue #132: Mature Content blurs a flagged part's thumbnail in the review, as the bar's photo, by the same answer.
		$photos = array_column( $view['review']['items'], 'photoClasses', 'key' );
		self::assertSame( 'cbuild-review__photo is-flagged badclass', $photos[ SlotKey::DECK ] );
		self::assertSame( 'cbuild-review__photo', $photos[ SlotKey::TRUCKS ] );
	}

	// Cowork's review of 1.0.0, F19 (#105; D-309): a ready build's tile shows the build, so it takes the classes another
	// plugin gives each of its parts, merged, and a flagged deck blurs the tile until the shopper shows its artwork.
	public function test_a_ready_builds_tile_takes_the_classes_another_plugin_gives_its_parts_merged(): void {
		// Park whole, so both tiles show: a ready build with a sold-out part has no tile (#104).
		$this->presets( true );
		$GLOBALS['cbuild_test_filters']['cbuild_part_classes'] = static function ( array $classes, int $part, string $slot, int $kit ): array {
			return match ( true ) {
				self::KIT !== $kit         => array(),
				101 === $part              => array( 'is-flagged', 'is-mature' ),
				SlotKey::WHEELS === $slot  => array( 'is-flagged', 'is-new"' ),
				default                    => array(),
			};
		};
		$tiles = $this->show( new BuildLink() )['view']['presets']['tiles'];
		self::assertSame( 'cbuild-preset__photo is-flagged is-mature is-new', $tiles[0]['photoClasses'], 'Street: the deck\'s and the wheels\', each once, made safe' );
		self::assertSame( 'cbuild-preset__photo is-flagged is-new', $tiles[1]['photoClasses'], 'Park: its wheels\' alone' );

		unset( $GLOBALS['cbuild_test_filters']['cbuild_part_classes'] );
		self::assertSame( 'cbuild-preset__photo', $this->show( new BuildLink() )['view']['presets']['tiles'][0]['photoClasses'] );
	}
}
