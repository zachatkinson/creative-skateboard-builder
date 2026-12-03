<?php
/**
 * The Build tab's Assembly card.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Admin\BuildTab;

use CreativeBranding\SkateboardBuilder\Admin\Form\Card;
use CreativeBranding\SkateboardBuilder\Admin\Form\Field;
use CreativeBranding\SkateboardBuilder\Domain\Kit\Assembly as KitAssembly;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * What the shop charges to put a build together, and what the shopper is told of it, with who decides it (1.5.0, B6,
 * D-651) and the assembly time from the settings document (#142).
 *
 * @since 1.6.0
 */
final class Assembly {

	/**
	 * The field a notice of the assembly's section leads to (C-92).
	 */
	public const FIRST = 'default_on';

	/**
	 * Constructor.
	 *
	 * @since 1.6.0
	 *
	 * @param Fields $fields Draws the fields.
	 */
	public function __construct( private Fields $fields ) {}

	/**
	 * The assembly settings, with the assembly time from the settings document (#142), each drawn from its one
	 * description (S3-1, D-1175).
	 *
	 * @since 1.6.0
	 *
	 * @param array<mixed> $document The assembly document to show.
	 * @param array<mixed> $settings The settings document to show.
	 * @return list<array{id: string, legend: string, moves: bool, fold: string, open: bool, fields: list<array<string, mixed>>, more: list<array<string, mixed>>}>
	 */
	public function groups( array $document, array $settings ): array {
		$values = array(
			'assembly'       => self::decides( $settings ),
			'default_on'     => true === ( $document['default_on'] ?? false ) ? '1' : '',
			'fee'            => Cards::measure( $document['fee'] ?? '' ),
			'lead_time'      => Cards::text( $document, 'lead_time' ),
			'lead_days'      => Cards::text( $settings, 'lead_days' ),
			'returns_notice' => Cards::text( $document, 'returns_notice' ),
		);
		$fields = array();
		foreach ( AssemblyFields::all() as $name => $field ) {
			$more     = array_filter(
				array(
					'options' => $field['options'] ?? null,
					'max'     => $field['max'] ?? null,
					'class'   => $field['class'] ?? null,
					'note'    => '' === $field['note'] ? null : $field['note'],
				),
				static fn( mixed $value ): bool => null !== $value
			);
			$fields[] = $this->fields->field( Cards::at( $field['path'] ), Cards::name( $field['path'] ), $field['label'], $field['type'], $values[ $name ], $more );
		}
		return array( Cards::group( Cards::IDS . '-assembly-fields', $fields ) );
	}

	/**
	 * The Assembly card, with the assembly time from the settings document (#142), and what it comes to; each field
	 * drawn from the same description as the tab's control it writes into (S3-1, D-1175).
	 *
	 * @since 1.6.0
	 *
	 * @param array<mixed> $assembly The assembly document to show.
	 * @param array<mixed> $settings The settings document to show.
	 * @return array{fields: list<Field>, card: Card}
	 */
	public static function form( array $assembly, array $settings ): array {
		// From 1.5.0, who decides it (the options audit's B6, D-651); the start's choice matters only while the shopper does.
		$decides   = self::decides( $settings );
		$described = AssemblyFields::all();
		$field     = static function ( string $name, string $type ) use ( $described ): Field {
			$field = Field::of( $name, Cards::name( $described[ $name ]['path'] ), $described[ $name ]['label'], $type )->at( Cards::at( $described[ $name ]['path'] ) );
			return '' === $described[ $name ]['help'] ? $field : $field->help( $described[ $name ]['help'] );
		};
		$fields    = array(
			$field( 'assembly', 'text' )->control( 'radio' )->choices( AssemblyFields::deciders() )->value( $decides ),
			$field( 'default_on', 'boolean' )->control( 'toggle' )->value( Cards::ticked( $assembly['default_on'] ?? false ) )->visibleWhen( 'assembly', array( 'shopper' ) ),
			$field( 'fee', 'text' )->value( Cards::measure( $assembly['fee'] ?? '' ) ),
			$field( 'lead_time', 'text' )->value( Cards::text( $assembly, 'lead_time' ) )->rules( maxLength: KitAssembly::MAX_LEAD_TIME ),
			$field( 'lead_days', 'text' )->value( Cards::text( $settings, 'lead_days' ) ),
			$field( 'returns_notice', 'text' )->control( 'textarea' )->value( Cards::text( $assembly, 'returns_notice' ) )->rules( maxLength: KitAssembly::MAX_RETURNS_NOTICE ),
			Field::says( 'assembly_said', self::title(), self::said( $assembly, $decides ) ),
		);
		return array(
			'fields' => $fields,
			'card'   => Card::of( 'assembly_card', self::title(), array_keys( $described ) )->closed( 'assembly_said' ),
		);
	}

	/**
	 * What the shut card says of assembly: who decides it, and its fee in the shop's currency.
	 *
	 * @param array<mixed> $assembly The assembly document to show.
	 * @param string       $decides  Who decides it.
	 */
	private static function said( array $assembly, string $decides ): string {
		$fee   = Cards::measure( $assembly['fee'] ?? '' );
		$price = is_numeric( str_replace( wc_get_price_decimal_separator(), '.', $fee ) ) ? html_entity_decode( wp_strip_all_tags( wc_price( (float) str_replace( wc_get_price_decimal_separator(), '.', $fee ) ) ), ENT_QUOTES, 'UTF-8' ) : $fee;
		return match ( true ) {
			'never' === $decides                          => __( 'Never assembled', 'creative-skateboard-builder' ),
			/* translators: %s: the assembly fee, such as $15.00. */
			'always' === $decides                         => sprintf( __( 'Always assembled, %s fee', 'creative-skateboard-builder' ), $price ),
			/* translators: %s: the assembly fee, such as $15.00. */
			true === ( $assembly['default_on'] ?? false ) => sprintf( __( 'Chosen at the start, %s fee', 'creative-skateboard-builder' ), $price ),
			/* translators: %s: the assembly fee, such as $15.00. */
			default                                       => sprintf( __( '%s fee', 'creative-skateboard-builder' ), $price ),
		};
	}

	/**
	 * Who decides assembly as the settings say it (1.5.0, B6, D-651): `shopper` where they say nothing or something else.
	 *
	 * @param array<mixed> $settings The settings document to show.
	 */
	private static function decides( array $settings ): string {
		$decides = $settings['assembly'] ?? null;
		return is_string( $decides ) && isset( AssemblyFields::deciders()[ $decides ] ) ? $decides : 'shopper';
	}

	/**
	 * The card's title, said once for its section, its card and a save's notices (the cohesion review's C-88 and
	 * C-91, D-1226).
	 *
	 * @since 1.7.0
	 */
	public static function title(): string {
		return __( 'Assembly', 'creative-skateboard-builder' );
	}
}
