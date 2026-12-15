<?php
/**
 * Kept part facts that find every part asked for, fresh, and note each question.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Support\Fakes;

use CreativeBranding\SkateboardBuilder\Port\PartFact;
use CreativeBranding\SkateboardBuilder\Port\PartFacts;

/**
 * The kept rows a kit's offers read: every part asked for is there and fresh, and each question is noted as
 * "<context> <ids>", so a test counts the reads (WooKitOffersTest, KitSlotOffersTest).
 */
final class AskedPartFacts implements PartFacts {

	/**
	 * Each question asked, in order.
	 *
	 * @var list<string>
	 */
	public array $asked = array();

	public function of( string $context, int ...$ids ): array {
		$this->asked[] = $context . ' ' . implode( ',', $ids );
		$facts         = array();
		foreach ( $ids as $id ) {
			$facts[ $id ] = new PartFact( $id, 0, true, '', 100, true, null, array(), array(), 1_800_000_000 );
		}
		return $facts;
	}

	public function replace( string $context, array $ids, array $facts ): void {}

	public function forget( int ...$ids ): void {}

	public function forgetAll(): void {}

	public function kept( string $context, int ...$ids ): array {
		return array();
	}

	public function keep( string $context, string $column, array $values ): void {}

	public function clear( int ...$ids ): void {}
}
