<?php
/**
 * The kits a page of builds reads, held while it reads them.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Adapter;

use Closure;
use CreativeBranding\SkateboardBuilder\Domain\Kit\Kit;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * A page of builds of one kit reads the kit's documents and checks it is public once (D-3745): while work is held, each
 * kit asked is read once and each answer to "is it public" is worked out once. Outside held work every call reads the
 * shop. The reads are closures, so the rule is unit tested apart from WooCommerce (as `AskedParts` and `HeldFacts`).
 *
 * @since 1.12.0
 */
final class HeldKits {

	/**
	 * The kits read while work is held, by ID: a kit that does not read is held as null.
	 *
	 * @var array<int, Kit|null>|null
	 */
	private ?array $kits = null;

	/**
	 * Whether each kit is public, by ID, while work is held.
	 *
	 * @var array<int, bool>
	 */
	private array $said = array();

	/**
	 * Constructor.
	 *
	 * @since 1.12.0
	 *
	 * @param Closure(int): ?Kit $kit    Reads a kit now.
	 * @param Closure(int): bool $says   Whether a visitor may see the kit, now.
	 */
	public function __construct( private Closure $kit, private Closure $says ) {}

	/**
	 * Start holding what is read.
	 *
	 * @since 1.12.0
	 *
	 * @return bool Whether it started: false where work was already held, which the caller leaves to the work that began it.
	 */
	public function hold(): bool {
		if ( null !== $this->kits ) {
			return false;
		}
		$this->kits = array();
		$this->said = array();
		return true;
	}

	/**
	 * Let go of what was read, and stop holding.
	 *
	 * @since 1.12.0
	 */
	public function release(): void {
		$this->kits = null;
		$this->said = array();
	}

	/**
	 * One kit, or null when the product is no kit or its documents do not read.
	 *
	 * @since 1.12.0
	 *
	 * @param int $id The kit product's ID.
	 */
	public function kit( int $id ): ?Kit {
		if ( null === $this->kits ) {
			return ( $this->kit )( $id );
		}
		if ( ! array_key_exists( $id, $this->kits ) ) {
			$this->kits[ $id ] = ( $this->kit )( $id );
		}
		return $this->kits[ $id ];
	}

	/**
	 * Whether a visitor may see the kit.
	 *
	 * @since 1.12.0
	 *
	 * @param int $id The kit product's ID.
	 */
	public function isPublic( int $id ): bool {
		if ( null === $this->kits ) {
			return ( $this->says )( $id );
		}
		return $this->said[ $id ] ??= ( $this->says )( $id );
	}
}
