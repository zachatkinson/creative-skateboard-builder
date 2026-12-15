<?php
/**
 * Kits that stop answering for a kit after it has been read a given number of times.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Support\Fakes;

use CreativeBranding\SkateboardBuilder\Domain\Kit\Kit;

/**
 * A kit deleted while a request reads it: `kit()` answers as the kits it is given `$answers` times, then with none.
 * Each other member asks the kits it is given.
 */
final class VanishingKits extends ForwardingKits {

	/**
	 * How many times kit() was asked.
	 */
	public int $read = 0;

	/**
	 * @param InMemoryKits $kits    The kits.
	 * @param int          $answers How many times kit() answers before the kit is gone.
	 */
	public function __construct( InMemoryKits $kits, public int $answers = PHP_INT_MAX ) {
		parent::__construct( $kits );
	}

	public function kit( int $id ): ?Kit {
		++$this->read;
		return $this->read > $this->answers ? null : $this->kits->kit( $id );
	}
}
