<?php
/**
 * The settings document from the Build tab's fields.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Service\KitEditor;

use CreativeBranding\SkateboardBuilder\Domain\Graphic\GraphicSwitch;
use CreativeBranding\SkateboardBuilder\Domain\Kit\AssemblyChoice;
use CreativeBranding\SkateboardBuilder\Domain\Kit\BoardView;
use CreativeBranding\SkateboardBuilder\Domain\Kit\ChoiceKeys;
use CreativeBranding\SkateboardBuilder\Domain\Kit\CommonWidth;
use CreativeBranding\SkateboardBuilder\Domain\Kit\InvalidDocument;
use CreativeBranding\SkateboardBuilder\Domain\Kit\LeadDays;
use CreativeBranding\SkateboardBuilder\Domain\Kit\SettingsDocumentKeys;
use CreativeBranding\SkateboardBuilder\Domain\Kit\SettingsKeys;
use CreativeBranding\SkateboardBuilder\Domain\Kit\ShopSwitches;
use CreativeBranding\SkateboardBuilder\Domain\Kit\ViewControls;
use CreativeBranding\SkateboardBuilder\Domain\Kit\ViewOpens;
use CreativeBranding\SkateboardBuilder\Domain\Measure\Unit;
use CreativeBranding\SkateboardBuilder\Service\SentFields;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The kit's settings from 1.2.0 on (D-354) are made here from the fields of the cards that hold them. A field a form
 * does not send keeps what the kit has, so an older form, or one that draws a card alone, changes nothing it does not
 * show (S2-1, D-1174).
 *
 * @since 1.7.0
 */
final class SettingsDocument {

	/**
	 * The boxes that send 0 unticked: smart swaps (#135, D-397), Help me choose, the cards' picks and ratings (1.3.0,
	 * D-409), the 3D view and its tricks (1.4.0, D-474), See it at real size (1.6.0, D-909), and Save build and the
	 * build's link (1.5.0, D-650). From 1.8.0 each of the 3D view's controls, `ViewControls`' keys (D-1904).
	 */
	private const array BOXES = array( ...SettingsKeys::BOXES, GraphicSwitch::KEY );

	/**
	 * The settings document from the tab's fields (D-354). Show "Build a complete with this deck" on its parts' pages
	 * (#115) is a checkbox: one not ticked is not sent, and is off. The Builder page (#113) is a page's ID, or empty for
	 * the kit's own page; a form that does not send it at all keeps the one the kit has. The width guide (#114) is
	 * stored only where its section was sent. The assembly time (#142) is kept as "2-4" however it was typed, left out
	 * where it is empty, and kept as the kit has it where a form does not send it; what is not business days is kept
	 * as typed, for the domain to refuse. Each of the boxes is stored where it was sent, its box sending 0 when
	 * unticked, and kept as the kit has it where it was not; one with none stored is left out, at its default.
	 * Where the 3D view opens (1.5.0, D-660) is kept where it is a place the view offers. Who decides assembly (1.5.0,
	 * D-651) is stored where one of its choices is sent, and kept as the kit has it where it is not.
	 *
	 * @since 1.7.0
	 *
	 * @param array<mixed>              $sent      The fields.
	 * @param array<string, mixed>|null $stored    The settings as stored.
	 * @param string                    $separator The shop's decimal separator.
	 * @return array<string, mixed>
	 */
	public static function from( array $sent, ?array $stored, string $separator ): array {
		$document = array(
			'schema_version'           => 1,
			SettingsKeys::START_BUTTON => self::starts( $sent, $stored ),
		);
		if ( is_array( $sent['width_guide'] ?? null ) ) {
			$document[ SettingsDocumentKeys::WIDTH_GUIDE ] = WidthGuideSection::from( $sent['width_guide'], $separator );
		}
		if ( is_array( $sent['wheel_guide'] ?? null ) ) {
			$document[ SettingsDocumentKeys::WHEEL_GUIDE ] = WheelGuideSection::from( $sent['wheel_guide'], $separator );
		}
		// A switch sent as Shop default keeps the kit's value here: the kit's documents are written with the shop's (D-2492).
		foreach ( array( ...self::BOXES, ...array_values( ViewControls::TRICKS ), ViewControls::ZOOM, ViewControls::PAN, ...array_values( ViewControls::VIEWS ) ) as $key ) {
			$document = self::field( $document, $sent, $stored, $key, static fn( string $box ): ?bool => ShopSwitches::SHOP === $box ? null : self::ticked( $box ), true );
		}
		$document = self::follows( $document, $sent, $stored );
		$document = self::board( $document, $sent, $stored );
		// Where the 3D view opens (1.5.0, the options audit's T2, D-660): only a place it offers is stored; anything else
		// sent is left out, so the view opens on the build.
		$document = self::field( $document, $sent, $stored, ChoiceKeys::VIEW_OPENS, static fn( string $opens ): ?string => ViewOpens::tryFrom( $opens )?->value );
		// Who decides assembly, from 1.5.0 (B6, D-651): one of its choices, stored as sent (S2-5); anything else keeps
		// the kit's too, and one with none stored leaves it out, the shopper's.
		$document = self::field( $document, $sent, $stored, ChoiceKeys::ASSEMBLY, static fn( string $assembly ): ?string => null === AssemblyChoice::tryFrom( $assembly ) ? null : $assembly, true );
		// Each slot's question is sent with the slots, not the settings (D-652): the kit's is kept here.
		if ( isset( $stored[ SettingsDocumentKeys::SLOT_QUESTIONS ] ) ) {
			$document[ SettingsDocumentKeys::SLOT_QUESTIONS ] = $stored[ SettingsDocumentKeys::SLOT_QUESTIONS ];
		}
		// The Builder page (#113): a page's ID, or none for the kit's own page; anything but an ID is kept as typed, for
		// the domain to refuse.
		$document = self::field( $document, $sent, $stored, SettingsDocumentKeys::BUILDER_PAGE, static fn( string $page ): int|string|null => '' === $page || '0' === $page ? null : ( SentFields::id( $page ) ?? $page ) );
		// The most common adult width (1.13.0, #381, D-3887), in inches however the shop writes a measure; what does not read
		// is kept as typed, for the domain to refuse. One sent empty leaves it out, at the default.
		$document = self::field( $document, $sent, $stored, CommonWidth::KEY, static fn( string $width ): ?string => '' === $width ? null : SentFields::measure( $width, Unit::Inch, $separator ) );
		// The assembly time (#142), as "2-4" however it was typed; text that is not business days is kept as typed. One
		// sent empty leaves it out.
		return self::field( $document, $sent, $stored, SettingsDocumentKeys::LEAD_DAYS, self::days( ... ) );
	}

	/**
	 * Show "Build a complete with this deck" (#115): a box, not sent unticked, and from 1.10.0 a choice that sends 0 for
	 * off, or Shop default, which keeps the kit's (D-2492).
	 *
	 * @param array<mixed>              $sent   The fields.
	 * @param array<string, mixed>|null $stored The settings as stored.
	 */
	private static function starts( array $sent, ?array $stored ): bool {
		$sent = SentFields::text( $sent, SettingsKeys::START_BUTTON );
		if ( ShopSwitches::SHOP === $sent ) {
			return false !== ( $stored[ SettingsKeys::START_BUTTON ] ?? true );
		}
		return self::ticked( $sent );
	}

	/**
	 * Whether a box that sends 0 unticked was ticked: sent with anything but nothing and 0 (W2-9).
	 *
	 * @param string $box What the box sent.
	 */
	private static function ticked( string $box ): bool {
		return '' !== $box && '0' !== $box;
	}

	/**
	 * The switches that follow the shop (1.10.0, D-2492): each sent as Shop default goes on the list, each sent with a
	 * value of the kit's own comes off it, and each not sent is as the kit has it. The list is left out where the kit
	 * had none and none follows, so a form of 1.9.0's, or another plugin's, adds nothing.
	 *
	 * @param array<string, mixed>      $document The settings so far.
	 * @param array<mixed>              $sent     The fields.
	 * @param array<string, mixed>|null $stored   The settings as stored.
	 * @return array<string, mixed>
	 */
	private static function follows( array $document, array $sent, ?array $stored ): array {
		$had     = null !== $stored && array_key_exists( ShopSwitches::FOLLOWS, $stored );
		$follows = array();
		foreach ( ShopSwitches::SWITCHES as $key ) {
			$choice = self::sent( $sent, $key );
			$kept   = in_array( $key, ShopSwitches::follows( $stored ?? array() ), true );
			if ( ShopSwitches::SHOP === $choice || ( null === $choice && $kept ) ) {
				$follows[] = $key;
			}
		}
		if ( $had || array() !== $follows ) {
			$document[ ShopSwitches::FOLLOWS ] = $follows;
		}
		return $document;
	}

	/**
	 * One field of the settings: what the form sent, made into what is stored, or as the kit has it where the form did
	 * not send it. What is sent and makes nothing is left out, or, where the field keeps the kit's, is the kit's.
	 *
	 * @param array<string, mixed>      $document The settings so far.
	 * @param array<mixed>              $sent     The fields.
	 * @param array<string, mixed>|null $stored   The settings as stored.
	 * @param string                    $key      The field.
	 * @param \Closure(string): mixed   $take     What is stored of what was sent, or null for nothing.
	 * @param bool                      $keep     Whether what makes nothing keeps the kit's.
	 * @return array<string, mixed>
	 */
	private static function field( array $document, array $sent, ?array $stored, string $key, \Closure $take, bool $keep = false ): array {
		$text  = self::sent( $sent, $key );
		$value = null === $text ? null : $take( $text );
		if ( null !== $value ) {
			$document[ $key ] = $value;
		} elseif ( ( null === $text || $keep ) && isset( $stored[ $key ] ) ) {
			$document[ $key ] = $stored[ $key ];
		}
		return $document;
	}

	/**
	 * The board's view, from 1.5.0 (#156, D-690): one of its three choices is stored as sent, with view_3d beside it,
	 * false only for the 2D picture, so a rollback to 1.4.0 reads the kit. Anything else, or a form without it, keeps
	 * the kit's, but not where view_3d, as a form of 1.4.0's sends it, now disagrees: then it is left out, and read
	 * from view_3d.
	 *
	 * @param array<string, mixed>      $document The settings so far.
	 * @param array<mixed>              $sent     The fields.
	 * @param array<string, mixed>|null $stored   The settings as stored.
	 * @return array<string, mixed>
	 */
	private static function board( array $document, array $sent, ?array $stored ): array {
		$board = self::sent( $sent, ShopSwitches::BOARD );
		$kept  = $stored[ ShopSwitches::BOARD ] ?? null;
		// Whether the kit's view offers the 3D view: only the 2D picture does not.
		$solid = BoardView::Flat->value !== $kept;
		if ( null !== $board && null !== BoardView::tryFrom( $board ) ) {
			$document[ ShopSwitches::BOARD ]   = $board;
			$document[ SettingsKeys::VIEW_3D ] = BoardView::from( $board )->offers3d();
		} elseif ( is_string( $kept ) && ( ! isset( $document[ SettingsKeys::VIEW_3D ] ) || $solid === $document[ SettingsKeys::VIEW_3D ] ) ) {
			$document[ ShopSwitches::BOARD ] = $kept;
		}
		return $document;
	}

	/**
	 * The assembly time as stored: "2-4" however it was typed, or as typed where it is not business days, for the
	 * domain to refuse; null where it is empty.
	 *
	 * @param string $days What was typed.
	 */
	private static function days( string $days ): ?string {
		if ( '' === $days ) {
			return null;
		}
		try {
			return LeadDays::read( $days )->stored();
		} catch ( InvalidDocument ) {
			return $days;
		}
	}

	/**
	 * A field's text where the form sent it, or null where it did not.
	 *
	 * @param array<mixed> $sent The fields.
	 * @param string       $name The field.
	 */
	private static function sent( array $sent, string $name ): ?string {
		return array_key_exists( $name, $sent ) ? SentFields::text( $sent, $name ) : null;
	}
}
