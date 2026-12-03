<?php
/**
 * The builds a request has judged.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Service;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Holds what this request decided about builds until their lines are in the cart: each build taken, by kit, with
 * the build it replaces, and the verdict last given, so the hooks that ask twice are answered once (the cohesion
 * review's C-63, D-1223). BuildCheck writes it and BuildAttach claims from it; nothing else ties the two.
 *
 * @since 1.7.0
 */
final class TakenBuilds {

	/**
	 * The builds taken and not yet claimed, by kit and by the build's ID, each with the ID of the build it replaces,
	 * or empty: Edit build's add (D-157).
	 *
	 * @var array<int, array<string, string>>
	 */
	private array $taken = array();

	/**
	 * The build last asked about, and what was said of it.
	 *
	 * @var array{array{int, array<string, int>, bool, int, string}, Verdict}|null
	 */
	private ?array $said = null;

	/**
	 * A build may go to the cart.
	 *
	 * @since 1.7.0
	 *
	 * @param Build  $build     The build.
	 * @param string $replacing The ID of the build in the cart it takes the place of, or empty.
	 */
	public function take( Build $build, string $replacing ): void {
		$this->taken[ $build->kit ][ $build->id ] = $replacing;
	}

	/**
	 * Whether a kit may be bought now: only while a build of it is taken and not yet claimed.
	 *
	 * @since 1.7.0
	 *
	 * @param int $kit The kit product's ID.
	 */
	public function admits( int $kit ): bool {
		return array() !== ( $this->taken[ $kit ] ?? array() );
	}

	/**
	 * The build's lines are going in: it is claimed, once, and the verdict last given is forgotten, as the cart is
	 * about to change.
	 *
	 * @since 1.7.0
	 *
	 * @param Build $build The build on the kit's line.
	 * @return string|null The ID of the build it replaces, empty for none; null where it was not taken here.
	 */
	public function claim( Build $build ): ?string {
		$replacing = $this->taken[ $build->kit ][ $build->id ] ?? null;
		if ( null !== $replacing ) {
			unset( $this->taken[ $build->kit ][ $build->id ] );
			$this->said = null;
		}
		return $replacing;
	}

	/**
	 * What was said of the same asking, if it was the last.
	 *
	 * @since 1.7.0
	 *
	 * @param array{int, array<string, int>, bool, int, string} $asking The kit, the picks, assembly, the quantity and the build replaced.
	 */
	public function recall( array $asking ): ?Verdict {
		return null !== $this->said && $asking === $this->said[0] ? $this->said[1] : null;
	}

	/**
	 * Remember what was said of an asking.
	 *
	 * @since 1.7.0
	 *
	 * @param array{int, array<string, int>, bool, int, string} $asking  The kit, the picks, assembly, the quantity and the build replaced.
	 * @param Verdict                                           $verdict What was said.
	 */
	public function remember( array $asking, Verdict $verdict ): void {
		$this->said = array( $asking, $verdict );
	}
}
