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
use CreativeBranding\SkateboardBuilder\Domain\Kit\AssemblyChoice;
use CreativeBranding\SkateboardBuilder\Service\KitEditor\Codes;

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
		$values = AssemblyShown::values( $document, $settings );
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
		$values    = AssemblyShown::values( $assembly, $settings );
		$described = AssemblyFields::all();
		$field     = static function ( string $name, string $type ) use ( $described, $values ): Field {
			$field = Field::of( $name, Cards::name( $described[ $name ]['path'] ), $described[ $name ]['label'], $type )->at( Cards::at( $described[ $name ]['path'] ) )->value( $values[ $name ] );
			$field = '' === $described[ $name ]['help'] ? $field : $field->help( $described[ $name ]['help'] );
			return isset( $described[ $name ]['max'] ) ? $field->rules( maxLength: $described[ $name ]['max'] ) : $field;
		};
		$fields    = array(
			$field( 'assembly', 'text' )->control( 'radio' )->choices( AssemblyFields::deciders() ),
			$field( 'default_on', 'boolean' )->control( 'toggle' )->visibleWhen( 'assembly', array( AssemblyChoice::Shopper->value ) ),
			$field( 'fee', 'text' ),
			$field( 'lead_time', 'text' ),
			$field( 'lead_days', 'text' ),
			$field( 'returns_notice', 'text' )->control( 'textarea' ),
			Field::says( 'assembly_said', CardTitles::of( Codes::ASSEMBLY ), AssemblyShown::summary( $values['fee'], $values['assembly'], '1' === $values['default_on'] ) ),
		);
		return array(
			'fields' => $fields,
			'card'   => Card::of( 'assembly_card', CardTitles::of( Codes::ASSEMBLY ), array_keys( $described ) )->closed( 'assembly_said' ),
		);
	}
}
