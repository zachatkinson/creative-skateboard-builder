<?php
/**
 * The settings screen's fields for proving, approving and printing shoppers' graphics.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Admin\Settings;

use CreativeBranding\SkateboardBuilder\Admin\Labels;
use CreativeBranding\SkateboardBuilder\Domain\Graphic\PrintBand;
use CreativeBranding\SkateboardBuilder\Domain\Graphic\PrintFloor;
use CreativeBranding\SkateboardBuilder\Domain\Graphic\PrintSettings;
use CreativeBranding\SkateboardBuilder\Domain\Graphic\TypedWhole;
use CreativeBranding\SkateboardBuilder\Domain\Measure\Unit;
use CreativeBranding\SkateboardBuilder\Words\PlainNumber;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Each of A3's settings (1.10.0, D-2200) as `Terms` describes a term, in a card of its own after Shoppers' own
 * graphics, with what each problem says.
 *
 * @since 1.10.0
 */
final class PrintTermFields {

	/**
	 * The settings screen's card that holds them, in `Cards::all()`.
	 *
	 * @since 1.10.0
	 */
	public const string CARD = 'printing';

	/**
	 * The longest the reasons may be typed: the most lines, each the longest a reason may be, and the breaks between
	 * them. Worked out from the two limits the domain holds, as `schema/settings.json`'s `maxLength` is held to them
	 * (the 1.10.0 audit's ALL-A-7 and ALL-R-2, D-2972).
	 *
	 * It is the field's `maxlength`, which a browser counts as typed: blank lines and the spaces round a reason count
	 * there, though the server drops them and stores the reasons one a line (ALL-R-3, D-3025). So the longest list the
	 * shop may keep fits when typed one a line, and one pasted with blank lines between stops at the limit, where the
	 * shop takes the blank lines out. A limit that counted as the server does would need a script, and the server
	 * says what is wrong either way.
	 */
	private const int REASONS_LENGTH = PrintSettings::REASONS_MOST * PrintSettings::REASON_LONGEST + PrintSettings::REASONS_MOST - 1;

	/**
	 * Each setting's description, by its key, in `PrintSettings::keys()`' order.
	 *
	 * @since 1.10.0
	 *
	 * @return array<string, array{label: string, type: string, note: string, help: string, options?: array<string, string>, max?: int, min?: int, most?: int, mode?: string, unit?: string, placeholder?: string}>
	 */
	public static function described(): array {
		return self::wholeNumbers() + self::choices() + self::typed();
	}

	/**
	 * The resolution, from 1.11.0 the floor, and the days, each a whole number in its range.
	 *
	 * @return array<string, array{label: string, type: string, note: string, help: string, options?: array<string, string>, max?: int, min?: int, most?: int, mode?: string, unit?: string, placeholder?: string}>
	 */
	private static function wholeNumbers(): array {
		[ $dpi_least, $dpi_most ]     = PrintSettings::WHOLE[ PrintSettings::DPI_KEY ];
		[ $floor_least, $floor_most ] = PrintSettings::WHOLE[ PrintFloor::KEY ];
		[ $lead_least, $lead_most ]   = PrintSettings::WHOLE[ PrintSettings::LEAD_KEY ];
		$soft_most                    = PlainNumber::of( PrintBand::SHARP - 1 );
		return array(
			PrintSettings::DPI_KEY  => array(
				'label' => __( 'Print resolution', 'creative-skateboard-builder' ),
				'type'  => 'text',
				/* translators: 1: the least the setting may be, such as 150. 2: the most it may be, such as 600. */
				'note'  => sprintf( __( 'The pixels an inch of the print file, as the print supplier asks. A whole number from %1$s to %2$s.', 'creative-skateboard-builder' ), PlainNumber::of( $dpi_least ), PlainNumber::of( $dpi_most ) ),
				'help'  => /* translators: A field's help, 140 characters at most. */ __( 'The pixels an inch of the print file, as the print supplier asks.', 'creative-skateboard-builder' ),
				'max'   => strlen( (string) $dpi_most ),
				'min'   => $dpi_least,
				'most'  => $dpi_most,
				'mode'  => 'numeric',
				/* translators: Dots an inch, shown after a number: 300 DPI. */
				'unit'  => __( 'DPI', 'creative-skateboard-builder' ),
			),
			// From 1.11.0, beside the print file's resolution, which it is not (#323, D-3182).
			PrintFloor::KEY         => array(
				'label' => __( 'Least resolution to order', 'creative-skateboard-builder' ),
				'type'  => 'text',
				/* translators: 1: the least the setting may be, such as 50. 2: the most it may be, such as 200. 3: the most a graphic that may print a little soft has, such as 199. */
				'note'  => sprintf( __( 'The fewest dots an inch a shopper\'s graphic may have at its printed size. Under it the cart refuses the graphic; from it to %3$s the shopper confirms that it may print a little soft. A whole number from %1$s to %2$s.', 'creative-skateboard-builder' ), PlainNumber::of( $floor_least ), PlainNumber::of( $floor_most ), $soft_most ),
				/* translators: A field's help, 140 characters at most. %s: the most a graphic that may print a little soft has, such as 199. */
				'help'  => sprintf( __( 'Under it the cart refuses a graphic; from it to %s the shopper confirms it may print a little soft.', 'creative-skateboard-builder' ), $soft_most ),
				'max'   => strlen( (string) $floor_most ),
				'min'   => $floor_least,
				'most'  => $floor_most,
				'mode'  => 'numeric',
				/* translators: Dots an inch, shown after a number: 300 DPI. */
				'unit'  => __( 'DPI', 'creative-skateboard-builder' ),
			),
			PrintSettings::LEAD_KEY => array(
				'label' => __( 'Days a one-off deck adds', 'creative-skateboard-builder' ),
				'type'  => 'text',
				/* translators: 1: the least the setting may be, such as 0. 2: the most it may be, such as 120. */
				'note'  => sprintf( __( 'Added to the build\'s lead time where the shopper puts their own graphic on the deck, for approval and printing. A whole number from %1$s to %2$s.', 'creative-skateboard-builder' ), PlainNumber::of( $lead_least ), PlainNumber::of( $lead_most ) ),
				'help'  => /* translators: A field's help, 140 characters at most. */ __( 'Added to the lead time of a build with the shopper\'s own graphic, for approval and printing.', 'creative-skateboard-builder' ),
				'max'   => strlen( (string) $lead_most ),
				'min'   => $lead_least,
				'most'  => $lead_most,
				'mode'  => 'numeric',
				'unit'  => __( 'days', 'creative-skateboard-builder' ),
			),
		);
	}

	/**
	 * White and the file's type, each chosen from a list.
	 *
	 * @return array<string, array{label: string, type: string, note: string, help: string, options?: array<string, string>, max?: int, min?: int, most?: int, mode?: string, unit?: string, placeholder?: string}>
	 */
	private static function choices(): array {
		return array(
			PrintSettings::WHITE_KEY => array(
				'label'   => __( 'White in a graphic', 'creative-skateboard-builder' ),
				'type'    => 'select',
				'note'    => __( 'Whether the print supplier prints white areas white, or leaves them clear so the wood shows. The shopper\'s proof shows it the same way.', 'creative-skateboard-builder' ),
				'help'    => /* translators: A field's help, 140 characters at most. */ __( 'Whether white areas print white or show the wood. The proof shows it the same way.', 'creative-skateboard-builder' ),
				'options' => self::offered(
					PrintSettings::WHITE_KEY,
					array(
						'wood'  => __( 'Shows the wood', 'creative-skateboard-builder' ),
						'white' => __( 'Prints white', 'creative-skateboard-builder' ),
					)
				),
			),
			PrintSettings::TYPE_KEY  => array(
				'label'   => __( 'Print file type', 'creative-skateboard-builder' ),
				'type'    => 'select',
				'note'    => __( 'The type of file made for the print supplier once a graphic is approved, in sRGB with its colour profile. A PNG loses nothing; a JPEG is smaller.', 'creative-skateboard-builder' ),
				'help'    => /* translators: A field's help, 140 characters at most. */ __( 'The file made for the print supplier once a graphic is approved.', 'creative-skateboard-builder' ),
				'options' => self::offered(
					PrintSettings::TYPE_KEY,
					array(
						'png'  => __( 'PNG', 'creative-skateboard-builder' ),
						'jpeg' => __( 'JPEG', 'creative-skateboard-builder' ),
					)
				),
			),
		);
	}

	/**
	 * A choice's options, in the order and with the keys `PrintSettings::CHOICES` holds (the 1.11.0 audit's ALL-A-5,
	 * D-3312): a choice the settings add is offered under its own key until it has words here.
	 *
	 * @param string                $key   The choice's key.
	 * @param array<string, string> $words Each option's words, by its key.
	 * @return array<string, string>
	 */
	private static function offered( string $key, array $words ): array {
		$options = array();
		foreach ( PrintSettings::CHOICES[ $key ] ?? array() as $choice ) {
			$options[ $choice ] = $words[ $choice ] ?? $choice;
		}
		return $options;
	}

	/**
	 * The bleed and the reasons, typed.
	 *
	 * @return array<string, array{label: string, type: string, note: string, help: string, options?: array<string, string>, max?: int, min?: int, most?: int, mode?: string, unit?: string, placeholder?: string}>
	 */
	private static function typed(): array {
		return array(
			PrintSettings::BLEED_KEY   => array(
				'label' => __( 'Print bleed', 'creative-skateboard-builder' ),
				'type'  => 'text',
				/* translators: 1: an example bleed in inches, such as 0.125. 2: the most it may be, such as 0.5. */
				'note'  => sprintf( __( 'How far the print file runs past the cut line on every side, in inches, such as %1$s for 1/8 in. From 0 to %2$s, with up to three decimals.', 'creative-skateboard-builder' ), self::example(), self::most() ),
				/* translators: 1: an example bleed in inches, such as 0.125. A field's help, 140 characters at most. */
				'help'  => sprintf( __( 'How far the print file runs past the cut line on every side, such as %s for 1/8 in.', 'creative-skateboard-builder' ), self::example() ),
				// The longest bleed typed, under 1/2 in: a nought, a point and three decimals, thousandths as it is kept.
				'max'   => strlen( '0.000' ),
				'mode'  => 'decimal',
				'unit'  => Labels::sign( Unit::Inch ),
			),
			PrintSettings::REASONS_KEY => array(
				'label'       => __( 'Reasons to refuse a graphic', 'creative-skateboard-builder' ),
				'type'        => 'textarea',
				// From 1.11.0 the plugin's three, listed in the note and shown in the empty field (#353, D-3274).
				'note'        => ReasonsShown::note(),
				'help'        => /* translators: A field's help, 140 characters at most. */ __( 'One a line, told to the shopper when staff refuse a graphic. A reason typed here takes the place of all three of the plugin\'s own.', 'creative-skateboard-builder' ),
				'max'         => self::REASONS_LENGTH,
				'placeholder' => ReasonsShown::lines(),
			),
		);
	}

	/**
	 * What the shut card says it holds: the resolution and the days a one-off deck adds, or nothing where either is not
	 * a whole number, as a refused one may be.
	 *
	 * @since 1.10.0
	 *
	 * @param array<string, string> $terms The terms as shown.
	 */
	public static function summary( array $terms ): string {
		$dpi  = $terms[ PrintSettings::DPI_KEY ] ?? '';
		$days = $terms[ PrintSettings::LEAD_KEY ] ?? '';
		if ( ! TypedWhole::is( $dpi ) || ! TypedWhole::is( $days ) ) {
			return '';
		}
		return sprintf(
			/* translators: 1: the print file's dots an inch, such as 300. 2: the days a one-off deck adds to the lead time, such as 21. */
			_n( 'Printed at %1$s DPI, %2$s day more', 'Printed at %1$s DPI, %2$s days more', (int) $days, 'creative-skateboard-builder' ),
			PlainNumber::of( (int) $dpi ),
			PlainNumber::of( (int) $days )
		);
	}

	/**
	 * What a problem with one of these settings says, or null for another code.
	 *
	 * @since 1.10.0
	 *
	 * @param string $code The problem's code.
	 */
	public static function problem( string $code ): ?string {
		foreach ( PrintSettings::WHOLE as $key => [ $least, $most ] ) {
			if ( $key . PrintSettings::INVALID === $code ) {
				return WholeNumberWords::problem( $least, $most );
			}
		}
		foreach ( array_keys( PrintSettings::CHOICES ) as $key ) {
			if ( $key . PrintSettings::INVALID === $code ) {
				return __( 'Choose one from the list.', 'creative-skateboard-builder' );
			}
		}
		return match ( $code ) {
			/* translators: 1: the most the bleed may be, such as 0.5. 2: an example bleed in inches, such as 0.125. */
			PrintSettings::BLEED_KEY . PrintSettings::INVALID   => sprintf( __( 'Type the bleed in inches, from 0 to %1$s, with up to three decimals, such as %2$s.', 'creative-skateboard-builder' ), self::most(), self::example() ),
			/* translators: 1: the most reasons, such as 10. 2: the most characters in a reason, such as 200. */
			PrintSettings::REASONS_KEY . PrintSettings::INVALID => sprintf( __( 'Type up to %1$s reasons, one a line, each %2$s characters or fewer.', 'creative-skateboard-builder' ), PlainNumber::of( PrintSettings::REASONS_MOST ), PlainNumber::of( PrintSettings::REASON_LONGEST ) ),
			default                                             => null,
		};
	}

	/**
	 * The bleed's example, an eighth of an inch, as the language writes it: French writes 0,125, which the field takes
	 * (the 1.12.0 walkthrough, D-3732).
	 */
	private static function example(): string {
		return PlainNumber::of( 0.125, 3 );
	}

	/**
	 * The most a bleed may be, half an inch, as the language writes it.
	 */
	private static function most(): string {
		return PlainNumber::of( 0.5, 1 );
	}
}
