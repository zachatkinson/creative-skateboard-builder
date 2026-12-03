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
		foreach ( self::described() as $name => $field ) {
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
		$described = self::described();
		$field     = static function ( string $name, string $type ) use ( $described ): Field {
			$field = Field::of( $name, Cards::name( $described[ $name ]['path'] ), $described[ $name ]['label'], $type )->at( Cards::at( $described[ $name ]['path'] ) );
			return '' === $described[ $name ]['help'] ? $field : $field->help( $described[ $name ]['help'] );
		};
		$fields    = array(
			$field( 'assembly', 'text' )->control( 'radio' )->choices( self::deciders() )->value( $decides ),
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
	 * A field's label, as the card and its refusals name it.
	 *
	 * @since 1.7.0
	 *
	 * @param string $name The field: `assembly`, `default_on`, `fee`, `lead_time`, `lead_days` or `returns_notice`.
	 */
	public static function label( string $name ): string {
		return self::described()[ $name ]['label'] ?? $name;
	}

	/**
	 * Each of the card's fields, described once for the tab's control and the admin kit's field (S3-1, D-1175): its
	 * path among the tab's fields, which gives its name and its control's ID, its label, its control on the tab, the
	 * note the tab shows beside it, the help the kit shows under it, and where it has them its choices, its longest
	 * value and its class.
	 *
	 * @return array<string, array{path: string, label: string, type: string, note: string, help: string, options?: array<string, string>, max?: int, class?: string}>
	 */
	private static function described(): array {
		return array(
			// From 1.5.0, who decides it (B6, D-651).
			'assembly'       => array(
				'path'    => 'settings.assembly',
				'label'   => __( 'Who chooses assembly', 'creative-skateboard-builder' ),
				'type'    => 'select',
				'note'    => self::note(),
				'help'    => self::note(),
				'options' => self::deciders(),
			),
			'default_on'     => array(
				'path'  => 'assembly.default_on',
				'label' => __( 'Assembly is chosen when a build starts', 'creative-skateboard-builder' ),
				'type'  => 'checkbox',
				'note'  => '',
				'help'  => '',
			),
			'fee'            => array(
				'path'  => 'assembly.fee',
				/* translators: %s: the shop's currency symbol. */
				'label' => sprintf( __( 'Fee (%s)', 'creative-skateboard-builder' ), html_entity_decode( get_woocommerce_currency_symbol(), ENT_QUOTES, 'UTF-8' ) ),
				'type'  => 'text',
				'note'  => __( 'Charged once for a build that is put together. 0 for none.', 'creative-skateboard-builder' ),
				'help'  => /* translators: A field's help, 140 characters at most. */ __( 'Charged once for a build that is put together. 0 for none.', 'creative-skateboard-builder' ),
			),
			'lead_time'      => array(
				'path'  => 'assembly.lead_time',
				'label' => self::timeLabel(),
				'type'  => 'text',
				'note'  => __( 'How long putting a build together takes, such as 2 business days. The review says it after "Assembly time:".', 'creative-skateboard-builder' ),
				'help'  => /* translators: A field's help, 140 characters at most. */ __( 'How long putting a build together takes, such as 2 business days.', 'creative-skateboard-builder' ),
				'max'   => KitAssembly::MAX_LEAD_TIME,
			),
			'lead_days'      => array(
				'path'  => 'settings.lead_days',
				'label' => __( 'Assembly time in business days', 'creative-skateboard-builder' ),
				'type'  => 'text',
				'note'  => __( 'A number of business days, such as 2, or a range, such as 2-4, from 0 to 60. Shoppers do not see it. A plugin that gives a delivery date can count it. Leave it empty for none.', 'creative-skateboard-builder' ),
				'help'  => /* translators: A field's help, 140 characters at most. */ __( 'Business days, such as 2 or 2-4, from 0 to 60, for a plugin that gives a delivery date. Shoppers do not see it.', 'creative-skateboard-builder' ),
				'class' => 'short',
			),
			'returns_notice' => array(
				'path'  => 'assembly.returns_notice',
				'label' => __( 'Returns notice', 'creative-skateboard-builder' ),
				'type'  => 'textarea',
				'note'  => __( 'Shown at the review to a shopper who chooses assembly.', 'creative-skateboard-builder' ),
				'help'  => /* translators: A field's help, 140 characters at most. */ __( 'Shown at the review to a shopper who chooses assembly.', 'creative-skateboard-builder' ),
				'max'   => KitAssembly::MAX_RETURNS_NOTICE,
			),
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
		return is_string( $decides ) && isset( self::deciders()[ $decides ] ) ? $decides : 'shopper';
	}

	/**
	 * The note under Who chooses assembly: each choice it speaks of named by its label, so read alone it cannot be
	 * taken the wrong way round (the 1.6.0 audit's S11-5).
	 *
	 * @since 1.7.0
	 */
	public static function note(): string {
		/* translators: A field's help, 140 characters at most. Always assembled and Never assembled are the field's choices. */
		return __( 'Always assembled adds the fee to every build. Never assembled leaves out assembly, its fee, the assembly time and the returns notice.', 'creative-skateboard-builder' );
	}

	/**
	 * The label of the time putting a build together takes, as the shopper reads it after "Assembly time:" (the 1.6.0
	 * audit's S11-20). Was "Lead time".
	 *
	 * @since 1.7.0
	 */
	public static function timeLabel(): string {
		return __( 'Assembly time', 'creative-skateboard-builder' );
	}

	/**
	 * The choices of who decides assembly, the shopper's first (1.5.0, B6, D-651).
	 *
	 * @return array<string, string>
	 */
	private static function deciders(): array {
		return array(
			'shopper' => __( 'The shopper chooses', 'creative-skateboard-builder' ),
			'always'  => __( 'Always assembled', 'creative-skateboard-builder' ),
			'never'   => __( 'Never assembled', 'creative-skateboard-builder' ),
		);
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
