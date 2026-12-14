<?php
/**
 * The shop's terms, described once for both of the Settings tab's forms.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Admin\Settings;

use CreativeBranding\SkateboardBuilder\Admin\BuildTab\AssemblyFields;
use CreativeBranding\SkateboardBuilder\Admin\Form\Field;
use CreativeBranding\SkateboardBuilder\Domain\Graphic\SiteCount;
use CreativeBranding\SkateboardBuilder\Domain\Graphic\UploadLimits;
use CreativeBranding\SkateboardBuilder\Service\RouteTerms;
use CreativeBranding\SkateboardBuilder\Words\CountWords;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Each of the terms, at WooCommerce > Settings > Builder, is described here once: its label, its control,
 * the note the page with no script shows beside it, the help the admin kit shows under it, and its limits. The page's
 * rows and the kit's fields are both drawn from it, so the two cannot drift (S3-1, D-1175).
 *
 * @since 1.7.0
 */
final class Terms {

	/**
	 * The longest a build discount may be typed, "99.99".
	 */
	private const int DISCOUNT_LENGTH = 5;

	/**
	 * The longest a proxy header's name may be.
	 */
	private const int HEADER_LENGTH = 64;

	/**
	 * Each of the terms, by name: its label, its control on the page (`text`, `select`, `checkbox` or `textarea`), its note on the page, its help in
	 * the kit, and where it has them its choices, its longest value in characters, its least and greatest value, its
	 * input mode, and the unit the kit shows after it.
	 *
	 * @since 1.7.0
	 *
	 * @return array<string, array{label: string, type: string, note: string, help: string, options?: array<array-key, string>, max?: int, min?: int, most?: int, mode?: string, unit?: string, placeholder?: string}>
	 */
	public static function described(): array {
		$each      = array(
			'discount'       => self::discount( ... ),
			'coupons'        => self::coupons( ... ),
			'recommended'    => self::recommended( ... ),
			'default_on'     => static fn(): array => self::assembly( 'default_on' ),
			'fee'            => static fn(): array => self::assembly( 'fee' ),
			'lead_time'      => static fn(): array => self::assembly( 'lead_time' ),
			'returns_notice' => static fn(): array => self::assembly( 'returns_notice' ),
			'rate'           => self::rate( ... ),
			'header'         => self::header( ... ),
		);
		$graphics  = GraphicTermFields::described() + PrintTermFields::described() + SwitchTermFields::described();
		$described = array();
		// In the cards' order: which card holds a term is said in Cards alone (C-39). The graphics' are described apart
		// (1.9.0, D-2112), as their printing's are (1.10.0, D-2200), and the kits' switches' (1.10.0, D-2492).
		foreach ( Cards::all() as $card ) {
			foreach ( $card['terms'] as $name ) {
				$described[ $name ] = isset( $each[ $name ] ) ? $each[ $name ]() : $graphics[ $name ];
			}
		}
		return $described;
	}

	/**
	 * The build discount, a percentage off each part.
	 *
	 * @return array{label: string, type: string, note: string, help: string, options?: array<array-key, string>, max?: int, min?: int, most?: int, mode?: string, unit?: string}
	 */
	private static function discount(): array {
		return array(
			'label' => __( 'Build discount (%)', 'creative-skateboard-builder' ),
			'type'  => 'text',
			'note'  => __( 'A percentage taken off each part of a build. 0 for none. Below 100, with up to two decimals.', 'creative-skateboard-builder' ),
			'help'  => /* translators: A field's help, 140 characters at most. */ __( 'Taken off each part of a build. 0 for none.', 'creative-skateboard-builder' ),
			'max'   => self::DISCOUNT_LENGTH,
			'unit'  => '%',
		);
	}

	/**
	 * Where a fixed product discount coupon comes off.
	 *
	 * @return array{label: string, type: string, note: string, help: string, options?: array<array-key, string>, max?: int, min?: int, most?: int, mode?: string, unit?: string}
	 */
	private static function coupons(): array {
		return array(
			'label'   => __( 'A fixed product discount coupon applies to', 'creative-skateboard-builder' ),
			'type'    => 'select',
			'note'    => __( 'A coupon that takes a fixed amount off a product, where the kit is one of its products. On every part, the amount comes off each part of the build as well.', 'creative-skateboard-builder' ),
			'help'    => /* translators: A field's help, 140 characters at most. */ __( 'Where a coupon that takes a fixed amount off a product comes off, when the kit is one of its products.', 'creative-skateboard-builder' ),
			'options' => Choices::coupons(),
		);
	}

	/**
	 * The order a step lists its parts in until a shopper sorts them.
	 *
	 * @return array{label: string, type: string, note: string, help: string, options?: array<array-key, string>, max?: int, min?: int, most?: int, mode?: string, unit?: string}
	 */
	private static function recommended(): array {
		return array(
			'label'   => __( 'Recommended order', 'creative-skateboard-builder' ),
			'type'    => 'select',
			'note'    => __( 'How each step of the builder lists its parts until a shopper sorts them. The step\'s recommended part comes first either way. The shop\'s own order is the one the Products screen\'s Sorting sets.', 'creative-skateboard-builder' ),
			'help'    => /* translators: A field's help, 140 characters at most. */ __( 'How a step lists its parts until a shopper sorts them. The step\'s recommended part comes first either way.', 'creative-skateboard-builder' ),
			'options' => Choices::orders(),
		);
	}

	/**
	 * How many requests a minute one address may send.
	 *
	 * @return array{label: string, type: string, note: string, help: string, options?: array<array-key, string>, max?: int, min?: int, most?: int, mode?: string, unit?: string}
	 */
	private static function rate(): array {
		return array(
			'label' => __( 'Requests a minute from one address', 'creative-skateboard-builder' ),
			'type'  => 'text',
			'note'  => sprintf(
				/* translators: 1: the least the limit may be, such as 10. 2: the most it may be, such as 6000. */
				__( 'A whole number from %1$s to %2$s. An address that asks more often is told to wait until its minute ends.', 'creative-skateboard-builder' ),
				number_format_i18n( RouteTerms::RATE_MIN ),
				number_format_i18n( RouteTerms::RATE_MAX )
			),
			'help'  => /* translators: A field's help, 140 characters at most. */ __( 'An address that asks more often is told to wait until its minute ends.', 'creative-skateboard-builder' ),
			'max'   => strlen( (string) RouteTerms::RATE_MAX ),
			'min'   => RouteTerms::RATE_MIN,
			'most'  => RouteTerms::RATE_MAX,
			'mode'  => 'numeric',
		);
	}

	/**
	 * The proxy header that names a visitor's address.
	 *
	 * @return array{label: string, type: string, note: string, help: string, options?: array<array-key, string>, max?: int, min?: int, most?: int, mode?: string, unit?: string}
	 */
	private static function header(): array {
		return array(
			'label' => __( 'Trusted proxy header', 'creative-skateboard-builder' ),
			'type'  => 'text',
			'note'  => __( 'Leave this empty unless the shop is behind a proxy or a content delivery network that puts the visitor\'s address in a request header, such as X-Forwarded-For. Name the header only when every request passes through that proxy: a visitor who can send the header themselves can get past the limit.', 'creative-skateboard-builder' ),
			'help'  => /* translators: A field's help, 140 characters at most. */ __( 'Only behind a proxy that names the visitor\'s address, such as X-Forwarded-For. A visitor who can send it can get past the limit.', 'creative-skateboard-builder' ),
			'max'   => self::HEADER_LENGTH,
		);
	}

	/**
	 * One of a new kit's assembly terms, as the Build tab's Assembly card describes the kit's own (the 1.9.0 release
	 * audit's COH-B2-1, D-2331): its label, control, note, help and longest value.
	 *
	 * @param string $name The field, in `AssemblyFields::all()`.
	 * @return array{label: string, type: string, note: string, help: string, options?: array<array-key, string>, max?: int, min?: int, most?: int, mode?: string, unit?: string}
	 */
	private static function assembly( string $name ): array {
		$field = AssemblyFields::all()[ $name ];
		unset( $field['path'], $field['class'] );
		return $field;
	}

	/**
	 * The terms' rows as the page with no script draws them, by name, each with what it shows, and the Largest file's
	 * with what the site's upload limit holds it to, where that is less (D-2486).
	 *
	 * @since 1.7.0
	 * @since 1.9.0 The site's upload limit, `$cap`, and each row's `capped`.
	 * @since 1.10.0 How many graphics the site keeps, `$kept`, and each row's `kept` (#297, D-2732).
	 *
	 * @param array<string, string> $shown What each field shows.
	 * @param UploadCap|null        $cap   The site's upload limit; null for none.
	 * @param SiteCount|null        $kept  How many graphics no order holds the site keeps, of its limit; null for none.
	 * @return array<string, array<string, mixed>>
	 */
	public static function rows( array $shown, ?UploadCap $cap = null, ?SiteCount $kept = null ): array {
		$rows = array();
		foreach ( self::described() as $name => $term ) {
			$row = array(
				'label'  => $term['label'],
				'type'   => $term['type'],
				'value'  => $shown[ $name ] ?? '',
				'note'   => $term['note'],
				'capped' => self::capped( $name, $shown[ $name ] ?? '', $cap ),
				'kept'   => UploadLimits::SITE_KEY === $name && null !== $kept ? CountWords::kept( $kept ) : '',
			);
			foreach ( array( 'options', 'max', 'mode', 'placeholder' ) as $key ) {
				if ( isset( $term[ $key ] ) ) {
					$row[ $key ] = $term[ $key ];
				}
			}
			$rows[ $name ] = $row;
		}
		return $rows;
	}

	/**
	 * One of the terms as the admin kit describes it, at the control the page drew: a choice of the page's as radio
	 * buttons (D-870), a box as a toggle, and the page's limits as its rules.
	 *
	 * @since 1.7.0
	 * @since 1.9.0 The site's upload limit, `$cap`: where it holds the Largest file, the kit's help says so in place of its own (D-2486).
	 *
	 * @param string         $name  The term.
	 * @param string         $value What it shows.
	 * @param UploadCap|null $cap   The site's upload limit; null for none.
	 */
	public static function field( string $name, string $value, ?UploadCap $cap = null ): Field {
		$term = self::described()[ $name ];
		$type = match ( true ) {
			'checkbox' === $term['type'] => 'boolean',
			isset( $term['most'] )       => 'integer',
			default                      => 'text',
		};
		$held  = UploadLimits::BYTES_KEY === $name && null !== $cap ? $cap->help( $value ) : '';
		$help  = '' === $held ? $term['help'] : $held;
		$field = Field::of( $name, Controls::termName( $name ), $term['label'], $type )
			->value( $value )
			->help( isset( $term['most'] ) ? self::ranged( $help, $term['min'] ?? 0, $term['most'], $term['unit'] ?? '' ) : $help )
			->at( Controls::term( $name ) );
		if ( isset( $term['options'] ) ) {
			$field = $field->control( 'radio' )->choices( $term['options'] );
		}
		// DataForm's integer control draws no unit after the number: a whole number's unit is in its help (D-2259).
		if ( isset( $term['unit'] ) && 'integer' !== $type ) {
			$field = $field->suffix( $term['unit'] );
		}
		if ( 'textarea' === $term['type'] ) {
			$field = $field->control( 'textarea' );
		}
		// From 1.11.0 the reasons' field shows the plugin's three while it is empty (#353, D-3274).
		if ( isset( $term['placeholder'] ) ) {
			$field = $field->placeholder( $term['placeholder'] );
		}
		if ( isset( $term['most'] ) ) {
			return $field->rules( required: true, min: $term['min'] ?? null, max: $term['most'] );
		}
		return isset( $term['max'] ) ? $field->rules( maxLength: $term['max'] ) : $field;
	}

	/**
	 * What the site's upload limit holds the Largest file to, where it is less than the field shows; nothing for any
	 * other term (D-2486).
	 *
	 * @param string         $name  The term.
	 * @param string         $shown What it shows.
	 * @param UploadCap|null $cap   The site's upload limit; null for none.
	 */
	private static function capped( string $name, string $shown, ?UploadCap $cap ): string {
		return UploadLimits::BYTES_KEY === $name && null !== $cap ? $cap->said( $shown ) : '';
	}

	/**
	 * A whole number's help, with its range and its unit, if it has one, after it (the 1.9.0 audit's D-10, D-2259).
	 *
	 * @param string $help  The field's help, a sentence.
	 * @param int    $least The least it may be.
	 * @param int    $most  The most it may be.
	 * @param string $unit  Its unit, such as MB, or empty for none.
	 */
	private static function ranged( string $help, int $least, int $most, string $unit ): string {
		if ( '' === $unit ) {
			/* translators: 1: a field's help, a sentence. 2: the least the setting may be, such as 1. 3: the most, such as 50. */
			return sprintf( __( '%1$s From %2$s to %3$s.', 'creative-skateboard-builder' ), $help, number_format_i18n( $least ), number_format_i18n( $most ) );
		}
		/* translators: 1: a field's help, a sentence. 2: the least the setting may be, such as 1. 3: the most, such as 50. 4: its unit, such as MB or days. */
		return sprintf( __( '%1$s From %2$s to %3$s %4$s.', 'creative-skateboard-builder' ), $help, number_format_i18n( $least ), number_format_i18n( $most ), $unit );
	}
}
