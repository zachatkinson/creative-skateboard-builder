<?php
/**
 * The slots document from the Build tab's rows.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Service\KitEditor;

use CreativeBranding\SkateboardBuilder\Domain\Kit\KeyPattern;
use CreativeBranding\SkateboardBuilder\Domain\Kit\KitSettings;
use CreativeBranding\SkateboardBuilder\Domain\Kit\SlotKey;
use CreativeBranding\SkateboardBuilder\Domain\Measure\TypedDigits;
use CreativeBranding\SkateboardBuilder\Service\SentFields;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The slots card's rows become the slots document here, and each row's question is set aside for the settings
 * (C1, D-652). A new slot's key is made once, from its kind or its label: builds and orders store it (S2-1, D-1174).
 *
 * @since 1.7.0
 */
final class SlotsDocument {

	/**
	 * The slots the rules read, which a new slot may be made as. Any other new slot gets its key from its label.
	 *
	 * @since 1.7.0 From 0.4.0 to 1.6.0, `self::KINDS`.
	 */
	public const array KINDS = array( SlotKey::DECK, SlotKey::TRUCKS, SlotKey::WHEELS, SlotKey::RISERS, SlotKey::BEARINGS, SlotKey::HARDWARE, SlotKey::GRIP, SlotKey::SPACERS );

	/**
	 * The slots document from the tab's rows, in the order sent. A row with neither a key nor a label is no row.
	 *
	 * @since 1.7.0
	 *
	 * @param array<mixed>          $rows      The rows.
	 * @param list<string>          $known     The keys the stored kit's slots have.
	 * @param array<string, string> $questions Filled with each row's question, by its slot's key, for the settings
	 *                                         (C1, D-652): trimmed and cut to as many characters as the field takes.
	 * @return array<string, mixed>
	 */
	public static function from( array $rows, array $known, array &$questions ): array {
		$slots = array();
		$taken = $known;
		foreach ( $rows as $row ) {
			if ( ! is_array( $row ) ) {
				continue;
			}
			$label = SentFields::text( $row, 'label' );
			$key   = SentFields::text( $row, 'key' );
			if ( ! in_array( $key, $known, true ) ) {
				// A key is the kit's own or it is made here, once: builds and orders store it.
				if ( '' === $label ) {
					continue;
				}
				$key = self::newKey( SentFields::text( $row, 'kind' ), $label, $taken );
			}
			$taken[]  = $key;
			$question = SentFields::text( $row, 'question' );
			if ( '' !== $question && 1 === preg_match( '/\A.{1,' . KitSettings::MAX_QUESTION . '}/su', $question, $cut ) ) {
				$questions[ $key ] = rtrim( $cut[0] );
			}
			$slots[] = self::slot( $row, $key, $label );
		}
		return array(
			'schema_version' => 1,
			'slots'          => $slots,
		);
	}

	/**
	 * A key for a new slot the rules do not read, from its label: lower-case letters, digits and underscores,
	 * starting with a letter, 32 at most. A label with nothing a key can hold gives `slot`.
	 *
	 * @since 1.7.0
	 *
	 * @param string $label The slot's label.
	 */
	public static function keyFrom( string $label ): string {
		$key = trim( (string) preg_replace( '/[^a-z0-9]+/', '_', strtolower( $label ) ), '_' );
		if ( '' === $key ) {
			return 'slot';
		}
		if ( 1 !== preg_match( '/\A[a-z]/', $key ) ) {
			$key = 's_' . $key;
		}
		return rtrim( substr( $key, 0, self::longest() ), '_' );
	}

	/**
	 * The longest a key may be, as `KeyPattern` says: its first letter and its run after (the 1.9.0 release audit's
	 * COH-A5, D-2336).
	 */
	private static function longest(): int {
		return 1 + intval( preg_replace( '/\A.*\{0,(\d+)\}\z/', '$1', KeyPattern::BODY ) );
	}

	/**
	 * The keys of a stored slots document's slots.
	 *
	 * @since 1.7.0
	 *
	 * @param array<string, mixed>|null $stored The document.
	 * @return list<string>
	 */
	public static function keysOf( ?array $stored ): array {
		$keys = array();
		foreach ( SentFields::map( $stored['slots'] ?? null ) as $slot ) {
			$key = SentFields::text( SentFields::map( $slot ), 'key' );
			if ( '' !== $key ) {
				$keys[] = $key;
			}
		}
		return $keys;
	}

	/**
	 * A new slot's key: its kind where the rules read it, or one from its label that no slot has.
	 *
	 * @param string       $kind  The kind chosen.
	 * @param string       $label The slot's label.
	 * @param list<string> $taken The keys the kit's slots have.
	 */
	private static function newKey( string $kind, string $label, array $taken ): string {
		if ( in_array( $kind, self::KINDS, true ) ) {
			return $kind;
		}
		$base = self::keyFrom( $label );
		$key  = $base;
		$n    = 1;
		while ( in_array( $key, $taken, true ) ) {
			++$n;
			$suffix = '_' . $n;
			$key    = substr( $base, 0, self::longest() - strlen( $suffix ) ) . $suffix;
		}
		return $key;
	}

	/**
	 * One slot from its row.
	 *
	 * @param array<mixed> $row   The row.
	 * @param string       $key   The slot's key.
	 * @param string       $label The slot's label.
	 * @return array<string, mixed>
	 */
	private static function slot( array $row, string $key, string $label ): array {
		$units = SentFields::text( $row, 'units' );
		$slot  = array(
			'key'      => $key,
			'label'    => $label,
			'required' => SentFields::on( $row, 'required' ),
			'units'    => TypedDigits::are( $units, 9 ) ? (int) $units : $units,
		);
		$help  = SentFields::text( $row, 'help' );
		if ( '' !== $help ) {
			$slot['help'] = $help;
		}
		$sources = array();
		foreach ( array( 'categories', 'brands', 'products' ) as $kind ) {
			$ids = SentFields::ids( $row[ $kind ] ?? null );
			if ( array() !== $ids ) {
				$sources[ $kind ] = $ids;
			}
		}
		foreach ( SentFields::map( $row['attributes'] ?? null ) as $taxonomy => $terms ) {
			$ids = SentFields::ids( $terms );
			if ( array() !== $ids ) {
				$sources['attributes'][] = array(
					'taxonomy' => (string) $taxonomy,
					'terms'    => $ids,
				);
			}
		}
		if ( array() !== $sources ) {
			$slot['sources'] = $sources;
		}
		$default = SentFields::ids( array( $row['default'] ?? null ) );
		if ( array() !== $default ) {
			$slot['default'] = $default[0];
		}
		return $slot;
	}
}
