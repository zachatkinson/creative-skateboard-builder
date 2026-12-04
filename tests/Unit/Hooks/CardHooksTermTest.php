<?php
/**
 * Which term edits move the Catalogue check and the parts table.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Hooks;

use CreativeBranding\SkateboardBuilder\Hooks\CardHooks;
use CreativeBranding\SkateboardBuilder\Port\CheckRuns;
use CreativeBranding\SkateboardBuilder\Port\Kits;
use CreativeBranding\SkateboardBuilder\Port\PartCards;
use CreativeBranding\SkateboardBuilder\Tests\Support\Fakes\InMemoryKits;
use PHPUnit\Framework\TestCase;

/**
 * The release audit's PERF-2 (D-1772): a blog category, a tag or a menu is no part's, and moves nothing.
 */
final class CardHooksTermTest extends TestCase {

	public function test_only_a_product_category_a_brand_or_an_attribute_term_moves_anything(): void {
		$runs  = new class() implements CheckRuns {
			public int $changed = 0;

			public function last(): ?array {
				return null;
			}

			public function keep( int $ran, array $findings ): void {
				unset( $ran, $findings );
			}

			public function changed(): void {
				++$this->changed;
			}
		};
		$built = 0;
		$kits  = new InMemoryKits();
		$hooks = new CardHooks(
			static function (): PartCards {
				throw new \LogicException( 'no cards' );
			},
			static function () use ( &$built, $kits ): Kits {
				++$built;
				return $kits;
			},
			static fn(): CheckRuns => $runs
		);
		foreach ( array( 'category', 'post_tag', 'nav_menu', 'product_tag', 'product_shipping_class', '' ) as $taxonomy ) {
			$hooks->term( 1, 1, $taxonomy );
		}
		$hooks->term( 1, 1, null );
		self::assertSame( 0, $runs->changed, 'the check reads no such term' );
		self::assertSame( 0, $built, 'nor do the parts' );

		$hooks->term( 1, 1, 'product_cat' );
		self::assertSame( 1, $runs->changed, 'a slot reads its categories' );
		self::assertSame( 0, $built, 'the parts table holds no category' );

		$hooks->term( 1, 1, 'product_brand' );
		$hooks->term( 1, 1, 'pa_width' );
		self::assertSame( 3, $runs->changed );
		self::assertSame( 2, $built, 'a brand and an attribute are in each row' );
	}
}
