<?php
/**
 * A build's slots as the shopper reads them.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Front;

use CreativeBranding\SkateboardBuilder\Front\StateAnswer\SlotLabels;
use CreativeBranding\SkateboardBuilder\Service\BuildState;
use CreativeBranding\SkateboardBuilder\Service\ShopFit;
use CreativeBranding\SkateboardBuilder\Tests\Support\Domain\Shop;
use CreativeBranding\SkateboardBuilder\Tests\Support\Fakes\FakeLogger;
use CreativeBranding\SkateboardBuilder\Tests\Support\Fakes\FakeMoney;
use CreativeBranding\SkateboardBuilder\Tests\Support\Fakes\InMemoryKits;
use CreativeBranding\SkateboardBuilder\Tests\Support\Fakes\InMemoryShopSettings;
use PHPUnit\Framework\TestCase;

/**
 * The 1.9.0 release audit's COH-B3-12 (D-2344): the answer, the reopened build's answer and the comparison each put
 * the slots' labels together.
 */
final class SlotLabelsTest extends TestCase {

	private const KIT = 77;

	protected function tearDown(): void {
		unset( $GLOBALS['cbuild_test_filters']['cbuild_slot_label'] );
	}

	public function test_every_slot_of_the_kit_is_labelled_as_a_shopper_reads_it(): void {
		$kits = new InMemoryKits();
		$kits->add( self::KIT, Shop::kit(), Shop::parts() );
		$state = ( new BuildState( $kits, new InMemoryShopSettings(), new FakeLogger(), new FakeMoney(), new ShopFit() ) )->of( self::KIT, array() );
		self::assertNotNull( $state );
		$GLOBALS['cbuild_test_filters']['cbuild_slot_label'] = static fn( string $label, string $slot, int $kit ): string => "{$label}|{$slot}|{$kit}";
		$expected = array();
		foreach ( $state->kit->slots->all() as $slot ) {
			$expected[ $slot->key ] = $slot->label . '|' . $slot->key . '|' . self::KIT;
		}
		self::assertSame( $expected, SlotLabels::of( $state ) );
	}

	public function test_the_answers_and_the_comparison_ask_for_the_labels(): void {
		// Named in full: an import would reshape this file head's clone in the tests' jscpd baseline, which only shrinks.
		$source = \CreativeBranding\SkateboardBuilder\Tests\Support\SourceCode::class;
		self::assertSame( array( 'Front/CompareView.php', 'Front/StateAnswer.php', 'Front/StateAnswer/ReopenedAnswer.php' ), $source::holding( 'SlotLabels::of(' ) );
		// Every file of src/, read by SourceCode (the 1.11.0 release audit's ALL-K4-10): the label's filter is applied in
		// one place, which SlotLabels asks.
		self::assertSame( array( 'Words/OwnerWords.php' ), $source::holding( "'cbuild_slot_label'" ) );
	}
}
