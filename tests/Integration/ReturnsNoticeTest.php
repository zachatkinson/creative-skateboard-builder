<?php
/**
 * The returns notice at the review: said only for a build the shop will assemble.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Integration;

use CreativeBranding\SkateboardBuilder\Front\Builder;
use CreativeBranding\SkateboardBuilder\Front\BuildLink;
use CreativeBranding\SkateboardBuilder\Service\State;
use CreativeBranding\SkateboardBuilder\Support\Options;
use CreativeBranding\SkateboardBuilder\Adapter\KitDocuments;
use CreativeBranding\SkateboardBuilder\Tests\Support\CartTestCase;

/**
 * The kit's returns notice is for "an assembled complete can't be returned", and its help says it is shown at the
 * review to a shopper who chooses assembly (Settings/Terms.php, BuildTab/Assembly.php). So the review says it where
 * the build will be assembled, by the rule the order's snapshot keeps it by, and nowhere else (D-1288).
 */
final class ReturnsNoticeTest extends CartTestCase {

	private const NOTICE = 'An assembled board cannot be returned.';

	public function test_the_review_says_the_returns_notice_only_for_a_build_the_shop_will_assemble(): void {
		$product = wc_get_product( $this->kit );
		self::assertInstanceOf( \CreativeBranding\SkateboardBuilder\Adapter\KitProduct::class, $product );
		KitDocuments::write(
			$product,
			Options::META_KIT_ASSEMBLY,
			array(
				'schema_version' => 1,
				'default_on'     => false,
				'fee'            => '15',
				'lead_time'      => '',
				'returns_notice' => self::NOTICE,
			)
		);
		$review = function ( string $choice, ?bool $asked ) use ( $product ): array {
			KitDocuments::write( $product, Options::META_KIT_SETTINGS, array( 'schema_version' => 1, 'assembly' => $choice ) );
			$product->save();
			$link  = new BuildLink( $this->picks(), null, State::REVIEW );
			$link  = null === $asked ? $link : $link->assembled( $asked );
			$shown = $this->service( Builder::class )->show( $this->kit, $link, (string) get_permalink( $this->kit ) );
			self::assertNotNull( $shown );
			$said = (array) $shown['view']['review'];
			return array( $said['hasNotice'], $said['notice'] );
		};

		self::assertSame( array( false, '' ), $review( 'shopper', null ), 'the shopper, assembly off by the kit\'s default' );
		self::assertSame( array( false, '' ), $review( 'shopper', false ), 'the shopper, who left assembly off' );
		self::assertSame( array( true, self::NOTICE ), $review( 'shopper', true ), 'the shopper, who chose assembly' );
		foreach ( array( null, false, true ) as $asked ) {
			self::assertSame( array( true, self::NOTICE ), $review( 'always', $asked ), 'always, asked ' . var_export( $asked, true ) );
			self::assertSame( array( false, '' ), $review( 'never', $asked ), 'never, asked ' . var_export( $asked, true ) );
		}
	}
}
