<?php
/**
 * What the Settings tab sent.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Admin\Settings;

use CreativeBranding\SkateboardBuilder\Domain\Graphic\GraphicSettings;
use CreativeBranding\SkateboardBuilder\Domain\Graphic\PrintSettings;
use CreativeBranding\SkateboardBuilder\Domain\Kit\ShopSwitches;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Reads the tab's POST into the mapping's lines, the order and the terms, each value as plain text, for
 * `SettingsEditor` to check (the 1.6.0 cohesion review's §1.3, D-1181). The page checks the capability and the nonce
 * before it asks.
 *
 * @since 1.7.0 From 0.3.0 to 1.6.0, part of `SettingsPage::save()`.
 */
final class Submission {

	/**
	 * What was sent.
	 *
	 * @since 1.7.0
	 *
	 * @return array{lines: list<array{attribute: string, spec: string, unit: string}>, order: list<string>, terms: array<string, string>|null}
	 */
	public static function sent(): array {
		// phpcs:disable WordPress.Security.NonceVerification.Missing -- The page checked the nonce (check_admin_referer) before it asks.
		// phpcs:disable WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Each value is sanitised below.
		$lines  = isset( $_POST[ Controls::MAPPING ] ) && is_array( $_POST[ Controls::MAPPING ] ) ? wp_unslash( $_POST[ Controls::MAPPING ] ) : array();
		$places = isset( $_POST[ Controls::ORDER ] ) && is_array( $_POST[ Controls::ORDER ] ) ? wp_unslash( $_POST[ Controls::ORDER ] ) : array();
		$terms  = isset( $_POST[ Controls::TERMS ] ) && is_array( $_POST[ Controls::TERMS ] ) ? wp_unslash( $_POST[ Controls::TERMS ] ) : null;
		// phpcs:enable
		return array(
			'lines' => array_values( array_map( self::line( ... ), is_array( $lines ) ? $lines : array() ) ),
			'order' => self::order( is_array( $places ) ? $places : array() ),
			'terms' => is_array( $terms ) ? self::terms( $terms ) : null,
		);
	}

	/**
	 * One line of the mapping as it was sent, each field as plain text.
	 *
	 * @param mixed $line The line.
	 * @return array{attribute: string, spec: string, unit: string}
	 */
	private static function line( mixed $line ): array {
		$text = static function ( string $field ) use ( $line ): string {
			$value = is_array( $line ) ? ( $line[ $field ] ?? '' ) : '';
			return is_string( $value ) ? sanitize_text_field( $value ) : '';
		};
		return array(
			'attribute' => $text( 'attribute' ),
			'spec'      => $text( 'spec' ),
			'unit'      => $text( 'unit' ),
		);
	}

	/**
	 * The sources in their places. The selects with no script post each place's source; the kit's fixed list posts a
	 * row of one column (D-608).
	 *
	 * @param array<mixed> $places What was sent.
	 * @return list<string>
	 */
	private static function order( array $places ): array {
		$order = array();
		foreach ( $places as $name ) {
			if ( is_array( $name ) ) {
				$name = $name['source'] ?? '';
			}
			$order[] = is_string( $name ) ? sanitize_key( $name ) : '';
		}
		return $order;
	}

	/**
	 * Each of the terms as sent, as plain text; a box of lines, as the returns notice and the refusal reasons, keeps
	 * its lines.
	 *
	 * @param array<mixed> $typed What was sent.
	 * @return array<string, string>
	 */
	private static function terms( array $typed ): array {
		$terms = array();
		foreach ( Terms::described() as $name => $term ) {
			// A graphics' setting not sent keeps the shop's (1.9.0, D-2112): a form drawn before it, as 1.8.0's, has none.
			// So does a kit switch's default (1.10.0, D-2492), and their printing's settings (1.10.0, D-2200).
			if ( ( isset( GraphicSettings::RANGES[ $name ] ) || str_starts_with( $name, ShopSwitches::FIELD ) || in_array( $name, PrintSettings::keys(), true ) ) && ! array_key_exists( $name, $typed ) ) {
				continue;
			}
			$value          = $typed[ $name ] ?? '';
			$value          = is_string( $value ) ? $value : '';
			$terms[ $name ] = 'textarea' === $term['type'] ? sanitize_textarea_field( $value ) : sanitize_text_field( $value );
		}
		return $terms;
	}
}
