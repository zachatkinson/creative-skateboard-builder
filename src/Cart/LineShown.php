<?php
/**
 * How a build's line is shown in WooCommerce's carts.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Cart;

use Closure;
use CreativeBranding\SkateboardBuilder\Support\Cast;
use CreativeBranding\SkateboardBuilder\Support\Options;
use CreativeBranding\SkateboardBuilder\Support\ThemeClasses;
use CreativeBranding\SkateboardBuilder\Words\BuildCountWords;
use CreativeBranding\SkateboardBuilder\Words\LineWords;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * What the carts' filters answer for a build's line, from what the line is (LineTold): the classic cart's price, name,
 * row, quantity and remove link, a part's "Part of" entry, and the Store API's fields. ClassicLines, ItemData and
 * CartLineExtension read the cart and its products through WooCommerce, so this is unit tested apart from them
 * (TEST-1, D-2141).
 *
 * @since 1.9.0 Until 1.8.0, `ClassicLines`' methods, part of `ItemData::data()` and of
 * `CartLineExtension::extension()`.
 *
 * @phpstan-import-type Told from LineTold
 */
final class LineShown {

	/**
	 * Constructor.
	 *
	 * @since 1.9.0
	 *
	 * @since 1.14.0 `$place`.
	 *
	 * @param Closure(array<array-key, mixed>): (Told|null)                  $told  What a cart item is of a build.
	 * @param (Closure(array<array-key, mixed>): array{0: int, 1: int})|null $place A kit's line's place among its kit's
	 *                                                                              builds in the cart, and how many;
	 *                                                                              none, one of one.
	 */
	public function __construct( private Closure $told, private ?Closure $place = null ) {}

	/**
	 * A kit's line has no price of its own: its parts' lines carry it.
	 *
	 * @since 1.9.0
	 *
	 * @param mixed $html The price.
	 * @param mixed $item The cart item.
	 */
	public function price( mixed $html, mixed $item ): mixed {
		return is_array( $item ) && Options::ROLE_KIT === $this->role( $item ) ? '' : $html;
	}

	/**
	 * A part's name, after its slot's label; a kit's, with its place among its kit's builds where the cart holds more
	 * than one, "Complete skateboard (1 of 2)", which the remove link's name says too (#412).
	 *
	 * @since 1.9.0
	 * @since 1.14.0 A kit's name with its place.
	 *
	 * @param mixed $name The line's name, which may be a link.
	 * @param mixed $item The cart item.
	 */
	public function name( mixed $name, mixed $item ): mixed {
		if ( ! is_string( $name ) || ! is_array( $item ) ) {
			return $name;
		}
		$told = ( $this->told )( $item );
		if ( null === $told ) {
			return $name;
		}
		if ( Options::ROLE_KIT === $told['role'] ) {
			return BuildCountWords::named( $name, ...$this->placed( $item ) );
		}
		return LineWords::named( esc_html( $told['label'] ), $name );
	}

	/**
	 * A kit's line's place among its kit's builds in the cart, and how many there are.
	 *
	 * @param array<array-key, mixed> $item The cart item.
	 * @return array{0: int, 1: int}
	 */
	private function placed( array $item ): array {
		return null === $this->place ? array( 1, 1 ) : ( $this->place )( $item );
	}

	/**
	 * The row's classes, with the kit's or the part's.
	 *
	 * @since 1.9.0
	 *
	 * @param mixed $classes The row's classes.
	 * @param mixed $item    The cart item.
	 */
	public function row( mixed $classes, mixed $item ): mixed {
		if ( ! is_string( $classes ) || ! is_array( $item ) ) {
			return $classes;
		}
		$role = $this->role( $item );
		if ( '' === $role ) {
			return $classes;
		}
		return $classes . ' ' . ( Options::ROLE_KIT === $role ? ThemeClasses::CLASS_KIT : ThemeClasses::CLASS_PART );
	}

	/**
	 * A part's quantity, as words: its kit's line sets it.
	 *
	 * @since 1.9.0
	 *
	 * @param mixed $field The quantity field.
	 * @param mixed $item  The cart item.
	 */
	public function quantity( mixed $field, mixed $item ): mixed {
		if ( ! is_array( $item ) || Options::ROLE_PART !== $this->role( $item ) ) {
			return $field;
		}
		return '<span class="' . ThemeClasses::CLASS_QUANTITY . '">' . esc_html( number_format_i18n( Cast::int( $item['quantity'] ?? 0 ) ) ) . '</span>';
	}

	/**
	 * A part's line has no remove link: its kit's line removes the build.
	 *
	 * @since 1.9.0
	 *
	 * @param mixed                   $link The link.
	 * @param array<array-key, mixed> $item The cart item, or none.
	 */
	public function remove( mixed $link, array $item ): mixed {
		return Options::ROLE_PART === $this->role( $item ) ? '' : $link;
	}

	/**
	 * A line's data: a kit's, its assembly and Edit build; a part's, the kit and slot it is part of.
	 *
	 * @since 1.9.0
	 *
	 * @param mixed                                                                              $data The line's data so far.
	 * @param mixed                                                                              $item The cart item.
	 * @param Closure(array<array-key, mixed>, array<array-key, mixed>): array<array-key, mixed> $kit  A kit's line's entries, added to its data.
	 */
	public function data( mixed $data, mixed $item, Closure $kit ): mixed {
		if ( ! is_array( $data ) || ! is_array( $item ) ) {
			return $data;
		}
		$told = ( $this->told )( $item );
		if ( null === $told ) {
			return $data;
		}
		if ( Options::ROLE_KIT === $told['role'] ) {
			return $kit( $data, $item );
		}
		/* translators: %s: a slot's label, such as Deck, in brackets after the kit's name. */
		$slot = sprintf( _x( '(%s)', 'the slot a part fills, after its kit', 'creative-skateboard-builder' ), $told['label'] );
		/* translators: 1: the kit's name, such as Street complete; 2: the slot a part fills, in brackets, such as (Deck). */
		$pattern = _x( '%1$s %2$s', 'a part is part of: its kit, then its slot', 'creative-skateboard-builder' );
		$data[]  = array(
			'key'     => __( 'Part of', 'creative-skateboard-builder' ),
			'value'   => sprintf( $pattern, $told['kit'], $slot ),
			'display' => '<span class="' . ThemeClasses::CLASS_PART . '">' . self::slotted( $pattern, $told['kit'], $slot ) . '</span>',
			'raw_key' => Options::CART_SLOT,
		);
		return $data;
	}

	/**
	 * "Part of" as HTML: the pattern with the kit's name and the slot, the slot in a span of its own, which a cart hides
	 * where the part's name already says its slot. The pattern's space beside the slot goes inside that span, so hiding
	 * the slot hides its space too: the space before it, where the kit comes first, else the one after it. Left outside,
	 * a phone's summary wrapped at it, and the dot after "Complete skateboard" sat on a line of its own (Cowork's check
	 * of 1.11.0, D-3503). A pattern a language writes without the slot is shown as it is.
	 *
	 * @param string $pattern The translated pattern: the kit, then the slot, in the language's order.
	 * @param string $kit     The kit's name, as text.
	 * @param string $slot    The slot in brackets, as text.
	 */
	private static function slotted( string $pattern, string $kit, string $slot ): string {
		$parts = explode( "\0", sprintf( $pattern, esc_html( $kit ), "\0" ), 2 );
		if ( 2 !== count( $parts ) ) {
			return $parts[0];
		}
		[ $before, $after ] = $parts;
		$lead               = 1 === preg_match( '/[\s\p{Zs}]+$/u', $before, $found ) ? $found[0] : '';
		$trail              = '' === $lead && 1 === preg_match( '/^[\s\p{Zs}]+/u', $after, $found ) ? $found[0] : '';
		return substr( $before, 0, strlen( $before ) - strlen( $lead ) ) . '<span class="' . ThemeClasses::CLASS_PART_SLOT . '">' . $lead . esc_html( $slot ) . $trail . '</span>' . substr( $after, strlen( $trail ) );
	}

	/**
	 * The Store API's fields of a line, each empty where the line is of no build. A part's name is its slot's label and
	 * its own; a kit's, where the cart holds more than one build of the kit, its own with its place, which the Cart
	 * block's line and remove button say (#412). Else the kit's is empty, and the block keeps the product's.
	 *
	 * @since 1.9.0
	 * @since 1.14.0 A kit's name with its place.
	 *
	 * @param mixed       $item  The cart item.
	 * @param string|null $title The line's product's title, or null where it has no product.
	 * @return array{role: string, build: string, parent: string, slot: string, name: string, removed: string}
	 */
	public function extension( mixed $item, ?string $title ): array {
		$told = is_array( $item ) ? ( $this->told )( $item ) : null;
		$part = Options::ROLE_PART === ( $told['role'] ?? null );
		return array(
			'role'    => $told['role'] ?? '',
			'build'   => $told['build'] ?? '',
			'parent'  => $told['parent'] ?? '',
			'slot'    => $told['slot'] ?? '',
			'name'    => null === $told || null === $title || ! is_array( $item ) ? '' : $this->said( $item, $told, $title ),
			/* translators: %s: the kit's name, such as Street complete. */
			'removed' => $part && '' !== ( $told['kit'] ?? '' ) ? sprintf( __( '%s was removed from your cart.', 'creative-skateboard-builder' ), $told['kit'] ?? '' ) : '',
		);
	}

	/**
	 * A line's name in the Store API's fields: a part's, after its slot's label; a kit's, with its place where the cart
	 * holds more than one build of the kit, else empty.
	 *
	 * @param array<array-key, mixed> $item  The cart item.
	 * @param Told                    $told  What the item is of a build.
	 * @param string                  $title The line's product's title.
	 */
	private function said( array $item, array $told, string $title ): string {
		if ( Options::ROLE_PART === $told['role'] ) {
			return wp_kses_post( LineWords::named( esc_html( $told['label'] ), $title ) );
		}
		[ $place, $of ] = $this->placed( $item );
		return $of > 1 ? wp_kses_post( BuildCountWords::named( $title, $place, $of ) ) : '';
	}

	/**
	 * The item's role in a build, or none.
	 *
	 * @param array<array-key, mixed> $item The cart item.
	 */
	private function role( array $item ): string {
		return ( $this->told )( $item )['role'] ?? '';
	}
}
