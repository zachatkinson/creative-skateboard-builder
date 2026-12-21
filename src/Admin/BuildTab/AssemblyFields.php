<?php
/**
 * The Build tab's Assembly card's fields, each described once.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Admin\BuildTab;

use CreativeBranding\SkateboardBuilder\Domain\Kit\Assembly as KitAssembly;
use CreativeBranding\SkateboardBuilder\Domain\Kit\AssemblyChoice;
use CreativeBranding\SkateboardBuilder\Domain\Kit\LeadDays;
use CreativeBranding\SkateboardBuilder\Service\AssemblyKeys;
use CreativeBranding\SkateboardBuilder\Words\PlainNumber;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The Assembly card's fields, each described once for the tab's control and the admin kit's field (S3-1, D-1175), with
 * the labels its refusals and the settings page name them by. Not on `Assembly`, which a request that began on 1.6.0 can
 * hold without them (D-1351).
 *
 * @since 1.7.0
 */
final class AssemblyFields {

	/**
	 * Each of the card's fields, described once for the tab's control and the admin kit's field (S3-1, D-1175): its
	 * path among the tab's fields, which gives its name and its control's ID, its label, its control on the tab, the
	 * note the tab shows beside it, the help the kit shows under it, and where it has them its choices, its longest
	 * value and its class.
	 *
	 * @since 1.7.0
	 *
	 * @return array<string, array{path: string, label: string, type: string, note: string, help: string, options?: array<array-key, string>, max?: int, class?: string}>
	 */
	public static function all(): array {
		// The fee's and the returns notice's note and help say the same, written once (the 1.11.0 release audit's D-11,
		// D-3565).
		/* translators: A field's help, 140 characters at most. */
		$fee = __( 'Charged once for a build that is put together. 0 for none.', 'creative-skateboard-builder' );
		/* translators: A field's help, 140 characters at most. */
		$returns = __( 'Shown at the review to a shopper who chooses assembly.', 'creative-skateboard-builder' );
		return array(
			// From 1.5.0, who decides it (B6, D-651).
			'assembly'                   => array(
				'path'    => 'settings.assembly',
				'label'   => __( 'Who chooses assembly', 'creative-skateboard-builder' ),
				'type'    => 'select',
				'note'    => self::note(),
				'help'    => self::note(),
				'options' => self::deciders(),
			),
			AssemblyKeys::DEFAULT_ON     => array(
				'path'  => 'assembly.' . AssemblyKeys::DEFAULT_ON,
				'label' => __( 'Assembly is chosen when a build starts', 'creative-skateboard-builder' ),
				'type'  => 'checkbox',
				'note'  => '',
				'help'  => '',
			),
			AssemblyKeys::FEE            => array(
				'path'  => 'assembly.' . AssemblyKeys::FEE,
				/* translators: %s: the shop's currency symbol. */
				'label' => sprintf( __( 'Fee (%s)', 'creative-skateboard-builder' ), html_entity_decode( get_woocommerce_currency_symbol(), ENT_QUOTES, 'UTF-8' ) ),
				'type'  => 'text',
				'note'  => $fee,
				'help'  => $fee,
				'max'   => AssemblyShown::FEE_LENGTH,
			),
			AssemblyKeys::LEAD_TIME      => array(
				'path'  => 'assembly.' . AssemblyKeys::LEAD_TIME,
				'label' => self::timeLabel(),
				'type'  => 'text',
				'note'  => __( 'How long putting a build together takes, such as 2 business days. The review says it after "Assembly time:".', 'creative-skateboard-builder' ),
				'help'  => /* translators: A field's help, 140 characters at most. */ __( 'How long putting a build together takes, such as 2 business days.', 'creative-skateboard-builder' ),
				'max'   => KitAssembly::MAX_LEAD_TIME,
			),
			'lead_days'                  => array(
				'path'  => 'settings.lead_days',
				'label' => __( 'Assembly time in business days', 'creative-skateboard-builder' ),
				'type'  => 'text',
				'note'  => /* translators: %s: the most business days, such as 60. */ sprintf( __( 'A number of business days, such as 2, or a range, such as 2-4, from 0 to %s. Shoppers do not see it. A plugin that gives a delivery date can count it. Leave it empty for none.', 'creative-skateboard-builder' ), PlainNumber::of( LeadDays::MAX ) ),
				'help'  => /* translators: %s: the most business days, such as 60. A field's help, 140 characters at most. */ sprintf( __( 'Business days, such as 2 or 2-4, from 0 to %s, for a plugin that gives a delivery date. Shoppers do not see it.', 'creative-skateboard-builder' ), PlainNumber::of( LeadDays::MAX ) ),
				'class' => 'short',
			),
			AssemblyKeys::RETURNS_NOTICE => array(
				'path'  => 'assembly.' . AssemblyKeys::RETURNS_NOTICE,
				'label' => __( 'Returns notice', 'creative-skateboard-builder' ),
				'type'  => 'textarea',
				'note'  => $returns,
				'help'  => $returns,
				'max'   => KitAssembly::MAX_RETURNS_NOTICE,
			),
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
		return self::all()[ $name ]['label'] ?? $name;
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
	 * @since 1.7.0
	 *
	 * @return array<string, string>
	 */
	public static function deciders(): array {
		return array(
			AssemblyChoice::Shopper->value => __( 'The shopper chooses', 'creative-skateboard-builder' ),
			AssemblyChoice::Always->value  => __( 'Always assembled', 'creative-skateboard-builder' ),
			AssemblyChoice::Never->value   => __( 'Never assembled', 'creative-skateboard-builder' ),
		);
	}
}
