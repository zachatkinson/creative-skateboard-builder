<?php
/**
 * A test case's kit of the small shop's parts, each a look of its own, for the builder's shelf.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Support;

use CreativeBranding\SkateboardBuilder\Domain\Kit\Part;
use CreativeBranding\SkateboardBuilder\Front\BuildLink;
use CreativeBranding\SkateboardBuilder\Tests\Support\Domain\Shop;
use CreativeBranding\SkateboardBuilder\Tests\Support\Fakes\InMemoryKits;
use CreativeBranding\SkateboardBuilder\Tests\Support\Fakes\InMemoryPartLooks;
use PHPUnit\Framework\Assert;

/**
 * The kit `self::KIT` of the using test case, stocked with the small shop's parts before each test, and a way to stock
 * it again (the shelf's tests, #381).
 */
trait ShelvedKit {

	private InMemoryKits $kits;

	private InMemoryPartLooks $looks;

	protected function setUp(): void {
		$this->kits  = new InMemoryKits();
		$this->looks = new InMemoryPartLooks();
		$this->stock( Shop::parts() );
	}

	/**
	 * The kit with these parts, each a look of its own.
	 *
	 * @param array<string, list<Part>> $parts The parts by slot.
	 */
	private function stock( array $parts ): void {
		$this->kits->add( self::KIT, Shop::kit(), $parts );
		$this->looks->plainEach( $parts );
	}

	/**
	 * What the builder shows the kit's link with these `cbuild` fields, on a page of its own.
	 *
	 * @param array<string, mixed> $sent The fields.
	 * @return array<string, mixed>
	 */
	private function shownAt( array $sent ): array {
		$shown = Answers::shelvedBuilder( $this->kits, $this->looks )->show( self::KIT, BuildLink::read( $sent ), 'https://shop.test/kit/' );
		Assert::assertNotNull( $shown );
		return $shown['view'];
	}
}
