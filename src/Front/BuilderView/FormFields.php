<?php
/**
 * The hidden fields of the step's and the review's forms, which work with no script (S14-1, D-1142).
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Front\BuilderView;

use CreativeBranding\SkateboardBuilder\Front\LinkKeys;
use CreativeBranding\SkateboardBuilder\Front\BuildLink;
use CreativeBranding\SkateboardBuilder\Support\Cast;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The hidden fields of the step's and the review's forms, which work with no script.
 *
 * The forms' IDs, the picks before and after a step, the step's own tail, and a build link's query, flat.
 *
 * @since 1.7.0
 */
final class FormFields {

	/**
	 * The step's form's ID, by which the phone bar's button sends it. A page holds one builder.
	 *
	 * @since 0.6.0, on BuilderView until 1.7.0 (D-1142)
	 */
	public const string STEP_FORM = 'cbuild-step-form';

	/**
	 * The review's form's ID, as the step's.
	 *
	 * @since 0.6.0, on BuilderView until 1.7.0 (D-1142)
	 */
	public const string REVIEW_FORM = 'cbuild-review-form';

	/**
	 * The key, under the build link's parameter, that the deck width asked travels under, which the step's width
	 * buttons send (S6-15). Here, not on BuildLink, which 1.6.0 shipped without it: a request that began on 1.6.0 holds
	 * that BuildLink and can include this release's step template (D-1351, D-1482).
	 *
	 * @since 1.7.0
	 * @since 1.9.0 `LinkKeys::WIDTH` (COH-B3-9, D-2344).
	 * @api 1.8.0's `BuildLink` reads it, held by a request that began on 1.8.0 (D-208).
	 */
	public const string WIDTH = LinkKeys::WIDTH;

	/**
	 * A GET form's address and the fields that carry the page's own query: a page at `?page_id=5` is still that
	 * page after the form is sent, which replaces the address's query with its fields. The one reader of an address
	 * into a GET form: the builder's forms and My builds' compare (`CompareForm::of()`) carry the same fields (S3-16,
	 * D-1707). A fragment is no part of the query, and a list in it has no one field to carry it, so it is left out.
	 *
	 * @param string $base The page's address.
	 * @return array{string, list<array{name: string, value: string}>}
	 */
	public static function form( string $base ): array {
		$parts = explode( '?', explode( '#', $base )[0], 2 );
		$carry = array();
		parse_str( $parts[1] ?? '', $query );
		foreach ( $query as $name => $value ) {
			if ( is_string( $value ) ) {
				$carry[] = array(
					'name'  => (string) $name,
					'value' => $value,
				);
			}
		}
		return array( $parts[0], $carry );
	}

	/**
	 * The hidden fields that carry picks in a form, under a name.
	 *
	 * @param string             $under The fields' name, before the slot's key.
	 * @param array<string, int> $picks Slot key to part ID.
	 * @param list<string>       $none  The slots left empty by choice.
	 * @param list<string>       $keys  The slots to write, in order.
	 * @return list<array{name: string, value: string}>
	 */
	public static function fields( string $under, array $picks, array $none, array $keys ): array {
		$fields = array();
		foreach ( $keys as $key ) {
			if ( isset( $picks[ $key ] ) || in_array( $key, $none, true ) ) {
				$fields[] = array(
					'name'  => $under . '[' . $key . ']',
					'value' => (string) ( $picks[ $key ] ?? 0 ),
				);
			}
		}
		return $fields;
	}

	/**
	 * A build's query as a form's hidden fields. Use these and Undo carry no picks before a change, so every value is
	 * text.
	 *
	 * @param array<string, mixed> $query The build's query.
	 * @return list<array{name: string, value: string}>
	 */
	public static function flat( array $query ): array {
		$fields = array();
		foreach ( $query as $key => $value ) {
			$fields[] = array(
				'name'  => BuildLink::PARAM . '[' . $key . ']',
				'value' => Cast::str( $value ),
			);
		}
		return $fields;
	}

	/**
	 * The step's fields after its own: where it has filters or Show more, the step the form is on, so that they keep the
	 * shopper on it and Next, which names the next, leaves them behind (D-150); the shelf's brand, size and width; the
	 * assembly and the ready build; the picks as they are, for the server to say what the step's pick does to the ones
	 * after it; and the part a search replaces.
	 *
	 * @param BuildLink    $link  The address of what is shown.
	 * @param string       $slot  The step's slot.
	 * @param bool         $on    Whether the form keeps the shopper on the step.
	 * @param string       $width The width the deck step's shelf lists, or empty.
	 * @param list<string> $keys  The kit's slots.
	 * @return list<array{name: string, value: string}>
	 */
	public static function tail( BuildLink $link, string $slot, bool $on, string $width, array $keys ): array {
		$values = array(
			LinkKeys::ON    => $on ? $slot : '',
			LinkKeys::BRAND => $link->brand,
			LinkKeys::SIZE  => $link->size,
			// The width every step keeps (D-242), before the deck step's width buttons, so one pressed comes after it.
			LinkKeys::WIDTH => '' !== $link->shelf->width ? $link->shelf->width : $width,
		);
		if ( null !== $link->assembly ) {
			$values['assembly'] = $link->assembly ? '1' : '0';
		}
		if ( null !== $link->preset ) {
			$values['preset'] = (string) $link->preset;
		}
		$tail = array();
		foreach ( $values as $key => $value ) {
			if ( '' !== $value ) {
				$tail[] = self::field( $key, $value );
			}
		}
		$tail = array_merge( $tail, self::fields( LinkKeys::field( LinkKeys::WAS ), $link->picks, array(), $keys ) );
		return '' === $link->replace ? $tail : array_merge( $tail, array( self::field( LinkKeys::REPLACE, $link->replace ) ) );
	}

	/**
	 * A field of the build's own.
	 *
	 * @param string $key   The field's key under the build's parameter.
	 * @param string $value Its value.
	 * @return array{name: string, value: string}
	 */
	private static function field( string $key, string $value ): array {
		return self::pair( BuildLink::PARAM . '[' . $key . ']', $value );
	}

	/**
	 * A field of a form, by its name and value.
	 *
	 * @param string $name  Its name.
	 * @param string $value Its value.
	 * @return array{name: string, value: string}
	 */
	public static function pair( string $name, string $value ): array {
		return array(
			'name'  => $name,
			'value' => $value,
		);
	}
}
