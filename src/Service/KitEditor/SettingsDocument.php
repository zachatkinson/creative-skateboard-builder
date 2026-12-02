<?php
/**
 * The settings document from the Build tab's fields.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Service\KitEditor;

use CreativeBranding\SkateboardBuilder\Domain\Kit\AssemblyChoice;
use CreativeBranding\SkateboardBuilder\Domain\Kit\BoardView;
use CreativeBranding\SkateboardBuilder\Domain\Kit\InvalidDocument;
use CreativeBranding\SkateboardBuilder\Domain\Kit\KitSettings;
use CreativeBranding\SkateboardBuilder\Domain\Kit\LeadDays;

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
	 * build's link (1.5.0, D-650).
	 */
	private const BOXES = array( 'swaps', 'guide', 'picks', 'ratings', 'view_3d', 'tricks', 'ar', 'save_build', 'build_link' );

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
			'schema_version' => 1,
			'start_button'   => Typed::on( $sent, 'start_button' ),
		);
		if ( is_array( $sent['width_guide'] ?? null ) ) {
			$document['width_guide'] = GuideDocument::from( $sent['width_guide'], $separator );
		}
		if ( is_array( $sent['wheel_guide'] ?? null ) ) {
			$document['wheel_guide'] = WheelsDocument::from( $sent['wheel_guide'], $separator );
		}
		foreach ( self::BOXES as $key ) {
			$box = self::sent( $sent, $key );
			if ( null === $box && isset( $stored[ $key ] ) ) {
				$document[ $key ] = $stored[ $key ];
			} elseif ( null !== $box ) {
				$document[ $key ] = '' !== $box && '0' !== $box;
			}
		}
		$document = self::board( $document, $sent, $stored );
		// Where the 3D view opens (1.5.0, the options audit's T2, D-660): only a place it offers is stored. A form without
		// the field keeps the kit's; anything else sent is left out, so the view opens on the build.
		$opens = self::sent( $sent, 'view_3d_opens' );
		if ( null === $opens && isset( $stored['view_3d_opens'] ) ) {
			$document['view_3d_opens'] = $stored['view_3d_opens'];
		} elseif ( null !== $opens && in_array( $opens, KitSettings::OPENS, true ) ) {
			$document['view_3d_opens'] = $opens;
		}
		// Who decides assembly, from 1.5.0 (B6, D-651): one of its choices, stored as sent (S2-5); anything else, or a
		// form without it, keeps the kit's, and one with none stored leaves it out, the shopper's.
		$assembly = self::sent( $sent, 'assembly' );
		if ( null !== $assembly && null !== AssemblyChoice::tryFrom( $assembly ) ) {
			$document['assembly'] = $assembly;
		} elseif ( isset( $stored['assembly'] ) ) {
			$document['assembly'] = $stored['assembly'];
		}
		// Each slot's question is sent with the slots, not the settings (D-652): the kit's is kept here.
		if ( isset( $stored['slot_questions'] ) ) {
			$document['slot_questions'] = $stored['slot_questions'];
		}
		return self::days( self::page( $document, $sent, $stored ), $sent, $stored );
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
		$board = self::sent( $sent, 'board_view' );
		$kept  = $stored['board_view'] ?? null;
		// Whether the kit's view offers the 3D view: only the 2D picture does not.
		$solid = BoardView::Flat->value !== $kept;
		if ( null !== $board && null !== BoardView::tryFrom( $board ) ) {
			$document['board_view'] = $board;
			$document['view_3d']    = BoardView::from( $board )->offers3d();
		} elseif ( is_string( $kept ) && ( ! isset( $document['view_3d'] ) || $solid === $document['view_3d'] ) ) {
			$document['board_view'] = $kept;
		}
		return $document;
	}

	/**
	 * The Builder page (#113): a page's ID, or none for the kit's own page; anything but an ID is kept as typed, for
	 * the domain to refuse. A form without it keeps the kit's.
	 *
	 * @param array<string, mixed>      $document The settings so far.
	 * @param array<mixed>              $sent     The fields.
	 * @param array<string, mixed>|null $stored   The settings as stored.
	 * @return array<string, mixed>
	 */
	private static function page( array $document, array $sent, ?array $stored ): array {
		$page = self::sent( $sent, 'builder_page' );
		if ( null === $page && isset( $stored['builder_page'] ) ) {
			$document['builder_page'] = $stored['builder_page'];
		} elseif ( null !== $page && '' !== $page && '0' !== $page ) {
			$document['builder_page'] = 1 === preg_match( '/\A[1-9]\d{0,17}\z/', $page ) ? (int) $page : $page;
		}
		return $document;
	}

	/**
	 * The assembly time (#142), as "2-4" however it was typed; text that is not business days is kept as typed. A
	 * form without it keeps the kit's, and one sent empty leaves it out.
	 *
	 * @param array<string, mixed>      $document The settings so far.
	 * @param array<mixed>              $sent     The fields.
	 * @param array<string, mixed>|null $stored   The settings as stored.
	 * @return array<string, mixed>
	 */
	private static function days( array $document, array $sent, ?array $stored ): array {
		$days = self::sent( $sent, 'lead_days' );
		if ( null === $days && isset( $stored['lead_days'] ) ) {
			$document['lead_days'] = $stored['lead_days'];
		} elseif ( null !== $days && '' !== $days ) {
			try {
				$document['lead_days'] = LeadDays::read( $days )->stored();
			} catch ( InvalidDocument ) {
				$document['lead_days'] = $days;
			}
		}
		return $document;
	}

	/**
	 * A field's text where the form sent it, or null where it did not.
	 *
	 * @param array<mixed> $sent The fields.
	 * @param string       $name The field.
	 */
	private static function sent( array $sent, string $name ): ?string {
		return array_key_exists( $name, $sent ) ? Typed::text( $sent, $name ) : null;
	}
}
