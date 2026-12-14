<?php
/**
 * The shop's defaults for the kits' switches, in memory.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Support\Fakes;

use CreativeBranding\SkateboardBuilder\Domain\Kit\ShopSwitches;
use CreativeBranding\SkateboardBuilder\Port\ShopDefaults;

/**
 * Holds the defaults it is given, counts its saves, and lists the kits it is told set their own.
 */
final class InMemoryShopDefaults implements ShopDefaults {

	/**
	 * How many times the defaults were saved.
	 *
	 * @var int
	 */
	public int $saves = 0;

	/**
	 * Constructor.
	 *
	 * @param ShopSwitches                                                  $stored The defaults.
	 * @param array<int, array{name: string, edit: string, own: list<string>}> $kits   The kits that set their own.
	 */
	public function __construct( public ShopSwitches $stored, private array $kits = array() ) {}

	public function switches(): ShopSwitches {
		return $this->stored;
	}

	public function save( ShopSwitches $switches ): void {
		$this->stored = $switches;
		++$this->saves;
	}

	public function overriding(): array {
		return $this->kits;
	}
}
