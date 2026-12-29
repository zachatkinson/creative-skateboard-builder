<?php
/**
 * The decks that take a graphic, asked of WooCommerce by one filter.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Adapter;

use CreativeBranding\SkateboardBuilder\Adapter\DeckFilter;
use CreativeBranding\SkateboardBuilder\Support\GraphicKeys;
use CreativeBranding\SkateboardBuilder\Support\TakesGraphic;
use CreativeBranding\SkateboardBuilder\Tests\Support\SourceCode;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

/**
 * The 1.14.0 audit's SRV-2 (D-4162): the Overview's count and the settings' "is a graphic in use" asked WooCommerce
 * for the same decks with a filter each wrote out, the statuses, the key, the value and the comparison.
 */
#[CoversClass( DeckFilter::class )]
final class DeckFilterTest extends TestCase {

	public function test_the_filter_asks_for_ticked_decks_in_any_status_but_the_bin_and_an_unsaved_draft(): void {
		$query = DeckFilter::query();
		self::assertSame( array( 'status', 'meta_key', 'meta_value', 'meta_compare' ), array_keys( $query ) );
		self::assertSame( array( 'publish', 'draft', 'private' ), $query['status'], 'a list of the names, as wc_get_products() reads its statuses' );
		self::assertNotContains( 'trash', $query['status'] );
		self::assertNotContains( 'auto-draft', $query['status'] );
		self::assertContains( 'draft', $query['status'] );
		self::assertContains( 'private', $query['status'] );
		self::assertSame( array( GraphicKeys::DECK, TakesGraphic::YES, '=' ), array( $query['meta_key'], $query['meta_value'], $query['meta_compare'] ) );
	}

	public function test_no_adapter_but_the_filter_writes_it(): void {
		self::assertSame( array( 'Adapter/DeckFilter.php' ), array_values( array_filter( SourceCode::holding( 'TakesGraphic::YES' ), static fn( string $file ): bool => str_starts_with( $file, 'Adapter/' ) ) ) );
	}
}
