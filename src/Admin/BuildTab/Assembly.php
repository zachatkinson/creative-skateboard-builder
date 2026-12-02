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
	 * Constructor.
	 *
	 * @since 1.6.0
	 *
	 * @param Fields $fields Draws the fields.
	 */
	public function __construct( private Fields $fields ) {}

	/**
	 * The assembly settings, with the assembly time from the settings document (#142).
	 *
	 * @since 1.6.0
	 *
	 * @param array<mixed> $document The assembly document to show.
	 * @param array<mixed> $settings The settings document to show.
	 * @return list<array{id: string, legend: string, moves: bool, fold: string, open: bool, fields: list<array<string, mixed>>, more: list<array<string, mixed>>}>
	 */
	public function groups( array $document, array $settings ): array {
		$id   = Cards::IDS . '-assembly';
		$name = Cards::FIELD . '[assembly]';
		return array(
			Cards::group(
				$id . '-fields',
				array(
					// From 1.5.0, who decides it (B6, D-651).
					$this->fields->field(
						Cards::IDS . '-settings-assembly',
						Cards::FIELD . '[settings][assembly]',
						__( 'Who chooses assembly', 'creative-skateboard-builder' ),
						'select',
						self::decides( $settings ),
						array(
							'options' => self::deciders(),
							'note'    => self::note(),
						)
					),
					$this->fields->field( $id . '-default_on', $name . '[default_on]', __( 'Assembly is chosen when a build starts', 'creative-skateboard-builder' ), 'checkbox', true === ( $document['default_on'] ?? false ) ? '1' : '' ),
					/* translators: %s: the shop's currency symbol. */
					$this->fields->field( $id . '-fee', $name . '[fee]', sprintf( __( 'Fee (%s)', 'creative-skateboard-builder' ), html_entity_decode( get_woocommerce_currency_symbol(), ENT_QUOTES, 'UTF-8' ) ), 'text', Cards::measure( $document['fee'] ?? '' ), array( 'note' => __( 'Charged once for a build that is put together. 0 for none.', 'creative-skateboard-builder' ) ) ),
					$this->fields->field(
						$id . '-lead_time',
						$name . '[lead_time]',
						self::timeLabel(),
						'text',
						Cards::text( $document, 'lead_time' ),
						array(
							'max'  => KitAssembly::MAX_LEAD_TIME,
							'note' => __( 'How long putting a build together takes, such as 2 business days. The review says it after "Assembly time:".', 'creative-skateboard-builder' ),
						)
					),
					$this->fields->field(
						Cards::IDS . '-' . Cards::DAYS,
						Cards::FIELD . '[settings][lead_days]',
						__( 'Assembly time in business days', 'creative-skateboard-builder' ),
						'text',
						Cards::text( $settings, 'lead_days' ),
						array(
							'class' => 'short',
							'note'  => __( 'A number of business days, such as 2, or a range, such as 2-4, from 0 to 60. Shoppers do not see it. A plugin that gives a delivery date can count it. Leave it empty for none.', 'creative-skateboard-builder' ),
						)
					),
					$this->fields->field( $id . '-returns_notice', $name . '[returns_notice]', __( 'Returns notice', 'creative-skateboard-builder' ), 'textarea', Cards::text( $document, 'returns_notice' ), array( 'max' => KitAssembly::MAX_RETURNS_NOTICE ) ),
				)
			),
		);
	}

	/**
	 * The Assembly card, with the assembly time from the settings document (#142), and what it comes to.
	 *
	 * @since 1.6.0
	 *
	 * @param array<mixed> $assembly The assembly document to show.
	 * @param array<mixed> $settings The settings document to show.
	 * @return array{fields: list<Field>, card: Card}
	 */
	public static function form( array $assembly, array $settings ): array {
		$symbol = html_entity_decode( get_woocommerce_currency_symbol(), ENT_QUOTES, 'UTF-8' );
		// From 1.5.0, who decides it (the options audit's B6, D-651); the start's choice matters only while the shopper does.
		$decides = self::decides( $settings );
		$fields  = array(
			Field::of( 'assembly', Cards::name( 'settings.assembly' ), __( 'Who chooses assembly', 'creative-skateboard-builder' ), 'text' )
				->control( 'radio' )
				->choices( self::deciders() )
				->help( self::note() )
				->value( $decides )
				->at( Cards::IDS . '-settings-assembly' ),
			Cards::toggle( 'default_on', 'assembly.default_on', __( 'Assembly is chosen when a build starts', 'creative-skateboard-builder' ), Cards::ticked( $assembly['default_on'] ?? false ) )->visibleWhen( 'assembly', array( 'shopper' ) ),
			/* translators: %s: the shop's currency symbol. */
			Cards::typed( 'fee', 'assembly.fee', sprintf( __( 'Fee (%s)', 'creative-skateboard-builder' ), $symbol ), $assembly['fee'] ?? '' )->help( /* translators: A field's help, 140 characters at most. */ __( 'Charged once for a build that is put together. 0 for none.', 'creative-skateboard-builder' ) ),
			Cards::typed( 'lead_time', 'assembly.lead_time', self::timeLabel(), Cards::text( $assembly, 'lead_time' ) )
				->rules( maxLength: KitAssembly::MAX_LEAD_TIME )
				->help( /* translators: A field's help, 140 characters at most. */ __( 'How long putting a build together takes, such as 2 business days.', 'creative-skateboard-builder' ) ),
			Field::of( 'lead_days', Cards::name( 'settings.lead_days' ), __( 'Assembly time in business days', 'creative-skateboard-builder' ), 'text' )
				->value( Cards::text( $settings, 'lead_days' ) )
				->help( /* translators: A field's help, 140 characters at most. */ __( 'Business days, such as 2 or 2-4, from 0 to 60, for a plugin that gives a delivery date. Shoppers do not see it.', 'creative-skateboard-builder' ) )
				->at( Cards::IDS . '-' . Cards::DAYS ),
			Field::of( 'returns_notice', Cards::name( 'assembly.returns_notice' ), __( 'Returns notice', 'creative-skateboard-builder' ), 'text' )
				->control( 'textarea' )
				->value( Cards::text( $assembly, 'returns_notice' ) )
				->rules( maxLength: KitAssembly::MAX_RETURNS_NOTICE )
				->help( /* translators: A field's help, 140 characters at most. */ __( 'Shown at the review to a shopper who chooses assembly.', 'creative-skateboard-builder' ) )
				->at( Cards::at( 'assembly.returns_notice' ) ),
			Field::says( 'assembly_said', __( 'Assembly', 'creative-skateboard-builder' ), self::said( $assembly, $decides ) ),
		);
		return array(
			'fields' => $fields,
			'card'   => Card::of( 'assembly_card', __( 'Assembly', 'creative-skateboard-builder' ), array( 'assembly', 'default_on', 'fee', 'lead_time', 'lead_days', 'returns_notice' ) )->closed( 'assembly_said' ),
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
}
