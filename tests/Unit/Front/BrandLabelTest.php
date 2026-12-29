<?php
/**
 * A brand's name, where the shop has one.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Front;

use CreativeBranding\SkateboardBuilder\Front\BrandLabel;
use CreativeBranding\SkateboardBuilder\Front\BuildLink;
use PHPUnit\Framework\TestCase;

/**
 * ROT-F-204's rule in its one home (the 1.14.0 re-read's RR-F-1 and RR-F-3, D-4217).
 */
final class BrandLabelTest extends TestCase {

	public function test_a_brand_with_no_name_or_an_empty_one_has_none(): void {
		$names = array(
			'baker' => 'Baker',
			'blank' => '',
		);
		self::assertSame( 'Baker', BrandLabel::of( $names, 'baker' ) );
		self::assertNull( BrandLabel::of( $names, 'blank' ), 'an empty name is none' );
		self::assertNull( BrandLabel::of( $names, 'other' ), 'nor is a brand the shop does not list' );
	}

	// RR-F-3: a link filtering by a brand with no name kept its filter, which has no chip, so no Clear showed.
	public function test_a_link_keeps_its_brand_filter_only_where_the_brand_is_named(): void {
		$names = array( 'baker' => 'Baker' );
		$named = new BuildLink( brand: 'baker', size: '8in', shown: 24 );
		self::assertSame( $named, BrandLabel::kept( $names, $named ), 'a named brand: the link as it is' );
		$plain = new BuildLink( size: '8in', shown: 24 );
		self::assertSame( $plain, BrandLabel::kept( $names, $plain ), 'no brand: the link as it is' );
		$kept = BrandLabel::kept( $names, new BuildLink( brand: 'gone', size: '8in', shown: 24 ) );
		self::assertSame( '', $kept->brand, 'a brand with no name: no filter' );
		self::assertSame( '8in', $kept->size, 'the size filter kept' );
	}
}
