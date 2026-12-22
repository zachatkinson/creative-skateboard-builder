<?php
/**
 * The build in the cart that the page being drawn edits.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Cart;

use Closure;
use CreativeBranding\SkateboardBuilder\Port\Cart;
use CreativeBranding\SkateboardBuilder\Service\Build;
use CreativeBranding\SkateboardBuilder\Service\BuildCart;
use CreativeBranding\SkateboardBuilder\Service\BuildLine as BuildLineKey;
use CreativeBranding\SkateboardBuilder\Service\Tidied;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Edit build opens the builder with the UUID of the build it replaces in its address, `cbuild[_replace]`. That page
 * draws WooCommerce's Mini-Cart from the Store API's cart as it is then, its errors as notices that nothing draws again,
 * so once Save changes had replaced a refused build the drawer went on saying the old build could not be bought
 * (Cowork's 1.11.0 review, #362, D-3701). WooCommerce's cart store, refreshed, renews the cart and not those notices.
 * So on that page the edited build is left out of the cart's refusals: its review says what stops it. Every other
 * refused build is still said there, and every other page says the cart's errors as ever.
 *
 * @since 1.12.0
 */
final class EditedBuild {

	/**
	 * The Store API's refusal on the edited build's kit line, which the page drawn leaves out.
	 *
	 * @since 1.12.0
	 */
	public const string CODE = 'cbuild_build_edited';

	/**
	 * Constructor.
	 *
	 * @since 1.12.0
	 *
	 * @param Closure(): BuildCart $builds Builds the service that judges a build again, asked only for the edited
	 *                                     build's line: the edited build alone, with nothing changed, as a look over
	 *                                     the cart of its own took out a build that came apart before `HeldSentences`'
	 *                                     look could say so (the 1.12.0 diff audit, RES-1, D-3750).
	 * @param Closure(): Cart      $cart   Builds the cart.
	 * @param Closure(): string    $page   Reads the UUID of the build the request's page edits, or '' for none: the
	 *                                     request is read at the edge, in the wiring, not by the hook (the 1.12.0 diff
	 *                                     audit, AP-1, D-3750).
	 * @param Closure(): bool      $rest   Whether the request is a REST request (`wp_is_serving_rest_request()`).
	 */
	public function __construct( private Closure $builds, private Closure $cart, private Closure $page, private Closure $rest ) {}

	/**
	 * The UUID of the build the request's page edits, or '' for none. Only a page drawn edits a build: a REST request
	 * that carries `cbuild[_replace]` in its own query edits none, so its lines are said with their words, as no page
	 * leaves its refusal out (the 1.12.0 diff audit, RES-2, D-3750).
	 *
	 * @since 1.12.0
	 */
	public function edits(): string {
		return ( $this->rest )() ? '' : ( $this->page )();
	}

	/**
	 * The code a kit's line raises of its own: `CODE` where it is the line of the build the request's page edits, and
	 * the shop would no longer sell that build, so WooCommerce's stock errors for its parts are not said in its place and
	 * the page drawn leaves it out; null on every other line.
	 *
	 * @since 1.12.0
	 *
	 * @param string $key The kit's line's cart key.
	 */
	public function raised( string $key ): ?string {
		return $this->refused( $key, $this->edits() ) ? self::CODE : null;
	}

	/**
	 * Whether a kit's line is the edited build's, and the shop would no longer sell that build.
	 *
	 * @param string $key    The kit's line's cart key.
	 * @param string $edited The edited build's UUID, or '' for none.
	 */
	private function refused( string $key, string $edited ): bool {
		$lines = ( $this->cart )()->lines();
		$build = Build::read( $lines[ $key ]->build ?? null );
		if ( null === $build || BuildLineKey::key( $lines, $edited ) !== $key ) {
			return false;
		}
		return null !== ( $this->builds )()->recheck( $build );
	}

	/**
	 * The cart's refusals without the edited build's.
	 *
	 * @since 1.12.0
	 *
	 * @param Tidied $tidied What the look over the cart found.
	 * @param Cart   $cart   The cart.
	 * @param string $edited The edited build's UUID, or '' for none.
	 */
	public static function left( Tidied $tidied, Cart $cart, string $edited ): Tidied {
		if ( '' === $edited ) {
			return $tidied;
		}
		$line    = BuildLineKey::key( $cart->lines(), $edited );
		$refused = array_filter( $tidied->refused, static fn( int|string $key ): bool => (string) $key !== $line, ARRAY_FILTER_USE_KEY );
		return new Tidied( $tidied->dropped, $refused );
	}

	/**
	 * A cart's answer drawn into a page without the edited build's refusal.
	 *
	 * @since 1.12.0
	 *
	 * @param mixed $data The answer's data.
	 */
	public static function unsaid( mixed $data ): mixed {
		if ( ! is_array( $data ) || ! is_array( $data['errors'] ?? null ) ) {
			return $data;
		}
		$data['errors'] = array_values( array_filter( $data['errors'], static fn( mixed $error ): bool => ! is_array( $error ) || self::CODE !== ( $error['code'] ?? null ) ) );
		return $data;
	}
}
