<?php
/**
 * What 1.13.0 added to the build's link, read from a link of either release.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Front;

use CreativeBranding\SkateboardBuilder\Front\BuildLink;
use CreativeBranding\SkateboardBuilder\Front\LinkAdded;
use PHPUnit\Framework\TestCase;

/**
 * A request begun on 1.12.0 holds 1.12.0's `BuildLink`, with no `boardFor`, `choose`, `cart` or `alone`, while 1.13.0's files
 * read it (the update's straddle, D-3807): each reads as none there, and as the link says here.
 */
final class LinkAddedTest extends TestCase {

	public function test_a_link_says_who_it_is_for_and_the_deck_it_asks_the_cards_in_place_of(): void {
		$link = new BuildLink( array(), boardFor: 'gift', choose: 23, cart: true );
		self::assertSame( 'gift', LinkAdded::boardFor( $link ) );
		self::assertTrue( LinkAdded::cart( $link ), 'sent by the cart\'s Edit build (#384)' );
		self::assertSame( 23, LinkAdded::choose( $link ) );
		self::assertTrue( LinkAdded::has( $link ) );
	}

	public function test_the_previous_releases_link_reads_as_none(): void {
		$old = new \stdClass();
		self::assertSame( '', LinkAdded::boardFor( $old ) );
		self::assertSame( 0, LinkAdded::choose( $old ) );
		self::assertFalse( LinkAdded::cart( $old ) );
		self::assertFalse( LinkAdded::has( $old ) );
		self::assertFalse( LinkAdded::alone( $old ), 'no deck-alone mode on the previous release\'s link (#374)' );
	}

	public function test_a_link_says_whether_it_is_in_deck_alone_mode(): void {
		self::assertTrue( LinkAdded::alone( new BuildLink( array(), alone: true ) ), 'the deck page\'s link (#374)' );
		self::assertFalse( LinkAdded::alone( new BuildLink() ) );
		$odd        = new \stdClass();
		$odd->alone = '1';
		self::assertFalse( LinkAdded::alone( $odd ), 'only a true is the mode' );
	}
}
