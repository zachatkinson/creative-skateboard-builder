<?php
/**
 * The admin reads the domain's values from their homes.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Admin;

use CreativeBranding\SkateboardBuilder\Admin\BuildTab\Cards;
use CreativeBranding\SkateboardBuilder\Admin\PartSpecs\Groups;
use CreativeBranding\SkateboardBuilder\Admin\PartSpecs\SpecsForm;
use CreativeBranding\SkateboardBuilder\Admin\Settings\PrintTermFields;
use CreativeBranding\SkateboardBuilder\Domain\Graphic\PrintSettings;
use CreativeBranding\SkateboardBuilder\Domain\Kit\BoardView;
use CreativeBranding\SkateboardBuilder\Domain\Kit\SlotKey;
use CreativeBranding\SkateboardBuilder\Domain\Spec\SpecKey;
use PHPUnit\Framework\TestCase;

/**
 * The 1.11.0 release audit's ALL-A-5 (D-3312): the Build tab's 3D views, the Part specs groups' slots and pairs, and the
 * printing card's choices and bleed are values the domain owns. Each is built from its home, so a value renamed or a
 * choice added there reaches the screen, and a copy written again fails here.
 */
final class DomainValuesTest extends TestCase {

	public function test_no_admin_file_writes_a_view_a_slot_or_a_spec_of_its_own(): void {
		$values = array_merge(
			array_map( static fn ( BoardView $view ): string => $view->value, BoardView::cases() ),
			array_values( ( new \ReflectionClass( SlotKey::class ) )->getConstants() ),
			array_map( static fn ( SpecKey $key ): string => $key->value, SpecKey::cases() )
		);
		$copies = array();
		foreach ( array( 'BuildTab/Cards.php', 'PartSpecs/Groups.php', 'PartSpecs/SpecsForm.php' ) as $file ) {
			$source = (string) file_get_contents( __DIR__ . '/../../../src/Admin/' . $file );
			foreach ( $values as $value ) {
				if ( str_contains( $source, "'" . $value . "'" ) ) {
					$copies[] = $file . ': ' . $value;
				}
			}
		}
		self::assertSame( array(), $copies, 'read each from BoardView, SlotKey or SpecKey' );
	}

	public function test_the_3d_views_slots_and_pairs_are_the_domains(): void {
		self::assertSame( array( BoardView::Solid->value, BoardView::Both->value ), Cards::SOLID );
		$slots = ( new \ReflectionClassConstant( Groups::class, 'SLOTS' ) )->getValue();
		self::assertIsArray( $slots );
		foreach ( $slots as $spec => $slot ) {
			self::assertNotNull( SpecKey::tryFrom( $spec ), $spec );
			self::assertContains( $slot, ( new \ReflectionClass( SlotKey::class ) )->getConstants(), $spec );
		}
		foreach ( SpecsForm::PAIRS as $pair ) {
			foreach ( $pair as $spec ) {
				self::assertNotNull( SpecKey::tryFrom( $spec ), $spec );
			}
		}
	}

	public function test_the_printing_card_offers_each_choice_the_settings_hold_in_words(): void {
		$described = PrintTermFields::described();
		foreach ( PrintSettings::CHOICES as $key => $choices ) {
			self::assertSame( $choices, array_keys( $described[ $key ]['options'] ?? array() ), $key );
			foreach ( $described[ $key ]['options'] ?? array() as $choice => $words ) {
				self::assertNotSame( $choice, $words, 'each choice in words' );
			}
		}
		self::assertSame( strlen( number_format( PrintSettings::BLEED_MOST / 1000, 3, '.', '' ) ), $described[ PrintSettings::BLEED_KEY ]['max'] ?? 0, 'the bleed\'s length, a whole, a point and three decimals' );
	}
}
