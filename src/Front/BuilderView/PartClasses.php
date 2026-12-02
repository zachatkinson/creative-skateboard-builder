<?php
/**
 * A part's classes in the builder: the builder's own, then what another plugin adds through cbuild_part_classes, each
 * once (S14-1, D-1142).
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Front\BuilderView;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * A part's classes in the builder: the builder's own, then what another plugin adds through cbuild_part_classes, each
 * once (S14-1, D-1142).
 *
 * @since 1.7.0
 */
final class PartClasses {

	/**
	 * A part's own classes with what another plugin adds after them (spec: "A flagged part blurs on its card in a step,
	 * in the parts picture and in the review"): the same answer wherever the part is shown.
	 *
	 * @param list<string> $classes The builder's own classes, kept whatever the answer.
	 * @param int          $kit     The kit product's ID.
	 * @param string       $slot    The slot's key.
	 * @param int          $part    The part's ID: a product's or a variation's.
	 */
	public static function flagged( array $classes, int $kit, string $slot, int $part ): string {
		return self::joined( $classes, self::added( $kit, $slot, $part ) );
	}

	/**
	 * The builder's own classes, then another plugin's, each once.
	 *
	 * @param list<string> $own   The builder's own classes.
	 * @param list<string> $added What another plugin adds.
	 */
	public static function joined( array $own, array $added ): string {
		return implode( ' ', array_unique( array_merge( $own, $added ) ) );
	}

	/**
	 * What another plugin adds to a part's classes, each made safe for a class attribute.
	 *
	 * @param int    $kit  The kit product's ID.
	 * @param string $slot The slot's key.
	 * @param int    $part The part's ID: a product's or a variation's.
	 * @return list<string>
	 */
	public static function added( int $kit, string $slot, int $part ): array {
		$classes = array();
		/**
		 * Filter the classes of a part in the builder: its card in a step, its place in the picture and the bar's
		 * photo, and its line and, from 1.3.0, its thumbnail in the review. The builder's own come first and are kept
		 * whatever the answer: what is added is made safe for a class attribute and put after them.
		 *
		 * @since 0.6.0
		 *
		 * @param list<string> $classes The classes to add: none.
		 * @param int          $part    The part's ID: a product's or a variation's.
		 * @param string       $slot    The slot's key, such as trucks.
		 * @param int          $kit     The kit product's ID.
		 */
		$added = apply_filters( 'cbuild_part_classes', array(), $part, $slot, $kit );
		foreach ( is_array( $added ) ? $added : array() as $class ) {
			$class = is_string( $class ) ? sanitize_html_class( $class ) : '';
			if ( '' !== $class ) {
				$classes[] = $class;
			}
		}
		return $classes;
	}

	/**
	 * A card's classes, as another plugin would have them.
	 *
	 * @param int    $kit       The kit product's ID.
	 * @param string $slot      The slot's key.
	 * @param int    $part      The part's ID.
	 * @param string $fit       The option's fit.
	 * @param bool   $available Whether the shop can supply it.
	 * @param bool   $checked   Whether the build counts it.
	 */
	public static function classes( int $kit, string $slot, int $part, string $fit, bool $available, bool $checked ): string {
		$classes = array( 'cbuild-card', 'cbuild-card--' . sanitize_html_class( $fit ) );
		if ( ! $available ) {
			$classes[] = 'cbuild-card--sold-out';
		}
		if ( $checked ) {
			$classes[] = 'cbuild-card--chosen';
		}
		return self::flagged( $classes, $kit, $slot, $part );
	}
}
