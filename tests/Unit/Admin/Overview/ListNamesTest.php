<?php
/**
 * ListNames: the two lists the Overview opens, each named once.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Admin\Overview;

use CreativeBranding\SkateboardBuilder\Admin\Overview\ListNames;
use CreativeBranding\SkateboardBuilder\Tests\Support\SourceCode;
use PHPUnit\Framework\TestCase;

/**
 * The 1.14.0 audit's ADM-105 and ADM-104: the tiles and the lists' views name the two lists from one home, and the
 * Site Health rows read Site Health's statuses from `Health`.
 */
final class ListNamesTest extends TestCase {

	// The tiles read it as the views do: OverviewScreenTest draws both in wp-env, where the tiles' addresses read
	// WooCommerce.
	public function test_the_lists_are_named(): void {
		self::assertSame( array( 'Graphics to approve', 'Decks that take a graphic' ), array( ListNames::approve(), ListNames::decks() ) );
		foreach ( array( 'src/Admin/Overview/Tiles.php', 'src/Admin/Overview/ListViews.php' ) as $file ) {
			$code = SourceCode::code( $file );
			self::assertStringContainsString( 'ListNames::approve()', $code, $file );
			self::assertStringContainsString( 'ListNames::decks()', $code, $file );
		}
	}

	public function test_each_name_and_status_is_written_in_its_home_alone(): void {
		foreach ( array( "'Graphics to approve'", "'Decks that take a graphic'" ) as $name ) {
			self::assertSame( array( 'Admin/Overview/ListNames.php' ), SourceCode::holding( $name ), $name );
		}
		self::assertDoesNotMatchRegularExpression( "/'(?:critical|recommended|good)'/", SourceCode::code( 'src/Admin/Overview/HealthRows.php' ), 'Health\'s constants' );
	}
}
