<?php
/**
 * The assembly fields, read the one way for the shop and for a kit.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Service;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The shop's assembly default, in WooCommerce > Settings > Builder, and a kit's own, in its Build tab, are the same
 * fields made into the same document. Both editors read them here, so the shop's default and a kit's override cannot
 * drift in how they read an amount (S2-6, D-1174).
 *
 * @since 1.7.0
 */
final class AssemblyFields {

	/**
	 * The assembly document from its fields: the box that starts a build assembled, the fee, the lead time and the
	 * returns notice. No fee is a fee of nothing.
	 *
	 * @since 1.7.0
	 *
	 * @param array<mixed> $sent      The fields.
	 * @param string       $separator The shop's decimal separator.
	 * @return array{schema_version: int, default_on: bool, fee: string, lead_time: string, returns_notice: string}
	 */
	public static function document( array $sent, string $separator ): array {
		return array(
			'schema_version'             => 1,
			AssemblyKeys::DEFAULT_ON     => SentFields::on( $sent, AssemblyKeys::DEFAULT_ON ),
			AssemblyKeys::FEE            => self::decimal( SentFields::text( $sent, AssemblyKeys::FEE ), $separator ),
			AssemblyKeys::LEAD_TIME      => SentFields::text( $sent, AssemblyKeys::LEAD_TIME ),
			AssemblyKeys::RETURNS_NOTICE => SentFields::text( $sent, AssemblyKeys::RETURNS_NOTICE ),
		);
	}

	/**
	 * A decimal as the settings write one, with a point. Nothing typed is none.
	 *
	 * @since 1.7.0
	 *
	 * @param string $text      What was typed.
	 * @param string $separator The shop's decimal separator.
	 */
	public static function decimal( string $text, string $separator ): string {
		if ( '' === $text ) {
			return '0';
		}
		return '' === $separator ? $text : str_replace( $separator, '.', $text );
	}
}
