<?php
/**
 * The shop's terms, described once for the Settings tab's two forms.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Admin\Settings;

use CreativeBranding\SkateboardBuilder\Admin\Settings\Cards;
use CreativeBranding\SkateboardBuilder\Admin\Settings\Terms;
use PHPUnit\Framework\TestCase;

/**
 * C-39: which card holds which term is said in Cards alone, and Terms describes each term once, in the cards' order.
 */
final class TermsTest extends TestCase {

	public function test_each_term_is_described_once_in_the_order_its_card_holds_it(): void {
		$held = array_merge( ...array_values( array_map( static fn( array $card ): array => $card['terms'], Cards::all() ) ) );
		self::assertSame( $held, array_keys( Terms::described() ) );
		self::assertSame( array( 'discount', 'coupons', 'recommended', 'default_on', 'fee', 'lead_time', 'returns_notice', 'rate', 'header' ), $held );
		self::assertSame( 'Build discount (%)', Terms::described()['discount']['label'] );
		self::assertSame( 'Trusted proxy header', Terms::described()['header']['label'] );
		self::assertSame( 'checkbox', Terms::described()['default_on']['type'] );
		self::assertSame( 'textarea', Terms::described()['returns_notice']['type'] );
	}
}
