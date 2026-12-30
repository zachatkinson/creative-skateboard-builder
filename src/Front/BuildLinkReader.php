<?php
/**
 * A build link, read from what a request sent.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Front;

use CreativeBranding\SkateboardBuilder\Domain\Kit\Fields;
use CreativeBranding\SkateboardBuilder\Domain\Kit\Kit;
use CreativeBranding\SkateboardBuilder\Domain\Kit\PostId;
use CreativeBranding\SkateboardBuilder\Domain\Kit\SlotKeyName;
use CreativeBranding\SkateboardBuilder\Domain\Kit\Slots;
use CreativeBranding\SkateboardBuilder\Domain\Look\ChipLimits;
use CreativeBranding\SkateboardBuilder\Domain\Look\ShelfSort;
use CreativeBranding\SkateboardBuilder\Domain\Measure\SizeName;
use CreativeBranding\SkateboardBuilder\Front\BuilderView\ArtworkState;
use CreativeBranding\SkateboardBuilder\Port\UuidPattern;
use CreativeBranding\SkateboardBuilder\Rest\BuildArguments;
use CreativeBranding\SkateboardBuilder\Service\AllWidths;
use CreativeBranding\SkateboardBuilder\Service\ShelfQuery;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Reads what a request sent under `cbuild` into a `BuildLink`: nothing sent is trusted, so a link is read into IDs,
 * keys and flags, and what is not one of those is left out. The reading was about 200 lines of `BuildLink`'s own,
 * beside the writing of a link into a query, and `BuildLink` stood at 572 of the 600 lines gate 27 allows (the 1.12.0
 * release audit's DRY and SOLID finding 14, D-3730). `BuildLink::read()` passes on to it.
 *
 * @since 1.12.0
 */
final class BuildLinkReader {

	/**
	 * Read what a request sent under `cbuild`.
	 *
	 * @since 1.12.0
	 *
	 * @param mixed $sent The parameter's value, unslashed.
	 */
	public static function read( mixed $sent ): BuildLink {
		$sent = is_array( $sent ) ? $sent : array();
		$on   = self::key( $sent[ LinkKeys::ON ] ?? null );
		$step = self::key( $sent[ StepField::KEY ] ?? $on );
		// A step's filters and Show more are that step's: Next, sent from the same form, leaves them behind.
		$own = null === $on || $on === $step;
		$was = self::ids( $sent[ LinkKeys::WAS ] ?? null );
		return new BuildLink(
			self::ids( $sent ),
			array() === $was ? null : $was,
			$step,
			self::onOff( $sent['assembly'] ?? null ),
			self::presetOf( $sent['preset'] ?? null ),
			$own ? self::matching( $sent[ LinkKeys::BRAND ] ?? null, '/\A[a-z0-9_%-]{1,200}\z/' ) : '',
			// A size's name, as the step names its sizes and the guide a width (COH-B3-3, D-2344).
			$own ? self::matching( $sent[ LinkKeys::SIZE ] ?? null, '/' . SizeName::PATTERN . '/' ) : '',
			$own ? self::shownOf( $sent[ LinkKeys::SHOWN ] ?? null ) : 0,
			self::matching( $sent[ LinkKeys::REPLACE ] ?? null, UuidPattern::PATTERN ),
			self::left( $sent ),
			self::shelfOf( $sent, $own ),
			null !== $step && null === $on,
			self::matching( $sent[ LinkKeys::SAVED ] ?? null, UuidPattern::PATTERN ),
			GuideAnswers::read( $sent[ LinkKeys::GUIDE ] ?? null ),
			self::ids( $sent[ LinkKeys::UNDO ] ?? null ),
			// Who the board is for, `_for`, is read no more (#420, D-4124).
			'',
			PostId::of( $sent[ ArtworkState::KEY ] ?? null ),
			true === self::onOff( $sent[ FromCart::KEY ] ?? null ),
			true === self::onOff( $sent[ AloneMode::KEY ] ?? null ),
			WidthHelp::read( $sent[ WidthHelp::KEY ] ?? null ),
			// The variable deck deck-alone mode was opened for (D-4247), checked against the kit where it is read.
			PostId::of( $sent[ AloneBoard::KEY ] ?? null )
		);
	}

	/**
	 * A sent value that is a key, as a step's or a slot's is, or null.
	 *
	 * @param mixed $value The value sent.
	 */
	private static function key( mixed $value ): ?string {
		return is_string( $value ) && Fields::isKey( $value ) ? $value : null;
	}

	/**
	 * A sent on or off: '1' or '0', or null where the link does not say.
	 *
	 * @param mixed $value The value sent.
	 */
	private static function onOff( mixed $value ): ?bool {
		return '1' === $value || '0' === $value ? '1' === $value : null;
	}

	/**
	 * A sent preset's number, or null where it names none the kit can have.
	 *
	 * @param mixed $value The value sent.
	 */
	private static function presetOf( mixed $value ): ?int {
		$preset = self::number( $value );
		return null !== $preset && $preset < Kit::MAX_PRESETS ? $preset : null;
	}

	/**
	 * How many options a sent Show more lists, at most the most a step lists, or 0 for the first page.
	 *
	 * @param mixed $value The value sent.
	 */
	private static function shownOf( mixed $value ): int {
		$shown = self::number( $value );
		return null === $shown || $shown <= BuildLink::PAGE ? 0 : min( BuildLink::MOST, $shown );
	}

	/**
	 * The step's width, chips, search and sort as sent. The width holds across steps; the rest are the step's own, and
	 * left at their defaults when another step's form sent them.
	 *
	 * @param array<mixed> $sent The parameters sent.
	 * @param bool         $own  Whether the step's own filters were sent with it.
	 */
	private static function shelfOf( array $sent, bool $own ): ShelfQuery {
		// A size, or All widths (#381, D-3800).
		$width = AllWidths::VALUE === ( $sent[ LinkKeys::WIDTH ] ?? null ) ? AllWidths::VALUE : self::matching( $sent[ LinkKeys::WIDTH ] ?? null, '/' . SizeName::PATTERN . '/' );
		if ( ! $own ) {
			return new ShelfQuery( $width );
		}
		$sort = $sent[ LinkKeys::SORT ] ?? null;
		return new ShelfQuery(
			$width,
			self::chips( $sent[ LinkKeys::CHIPS ] ?? null ),
			self::text( $sent[ LinkKeys::QUERY ] ?? null ),
			( is_string( $sort ) ? ShelfSort::tryFrom( $sort ) : null )->value ?? ShelfSort::Recommended->value
		);
	}

	/**
	 * The IDs among what was sent, by key: each a slot's key and a whole number above nothing, written as PHP
	 * writes one, so that `012` and `12` are not two addresses of one build. No more than a kit can have slots.
	 *
	 * @param mixed $sent What was sent.
	 * @return array<string, int>
	 */
	private static function ids( mixed $sent ): array {
		$ids = array();
		foreach ( is_array( $sent ) ? $sent : array() as $key => $value ) {
			$id = PostId::of( $value );
			if ( $id > 0 && SlotKeyName::is( $key ) && count( $ids ) < Slots::MAX ) {
				$ids[ $key ] = $id;
			}
		}
		return $ids;
	}

	/**
	 * The slots sent as `0`: left empty by choice. No more than a kit can have slots.
	 *
	 * @param array<mixed> $sent What was sent.
	 * @return list<string>
	 */
	private static function left( array $sent ): array {
		$left = array();
		foreach ( $sent as $key => $value ) {
			if ( 0 === self::number( $value ) && SlotKeyName::is( $key ) && count( $left ) < Slots::MAX ) {
				$left[] = $key;
			}
		}
		return $left;
	}

	/**
	 * A whole number as sent, or null: digits alone with no leading zero, and small enough to be a post's ID.
	 *
	 * @param mixed $value What was sent.
	 */
	private static function number( mixed $value ): ?int {
		$text = is_int( $value ) ? (string) $value : $value;
		if ( '0' === $text ) {
			return 0;
		}
		// `PostId`'s rule, its one home (the 1.11.0 audit's ALL-C-2).
		$id = PostId::of( $text );
		return $id > 0 ? $id : null;
	}

	/**
	 * The chips as sent: four groups at most, each `brand`, a spec's key or an attribute's taxonomy, with twenty
	 * values at most, each a slug or a size as the chips name it. A group with none is left out.
	 *
	 * @param mixed $sent What was sent.
	 * @return array<string, list<string>>
	 */
	private static function chips( mixed $sent ): array {
		$chips = array();
		foreach ( is_array( $sent ) ? $sent : array() as $group => $values ) {
			if ( count( $chips ) === ChipLimits::GROUPS || ! is_string( $group ) || ! Fields::isKey( $group ) || ! is_array( $values ) ) {
				continue;
			}
			$kept = array();
			foreach ( $values as $value ) {
				$value = self::matching( $value, '/' . BuildArguments::CHIP . '/' );
				if ( '' !== $value && count( $kept ) < ChipLimits::VALUES ) {
					$kept[] = $value;
				}
			}
			if ( array() !== $kept ) {
				$chips[ $group ] = $kept;
			}
		}
		return $chips;
	}

	/**
	 * A search as sent, as plain text: UTF-8 alone, each control character a space, trimmed, and 100 characters at
	 * most. It is not stored and never logged (SPEC-CONFIGURATOR, Search).
	 *
	 * @param mixed $sent What was sent.
	 */
	private static function text( mixed $sent ): string {
		if ( ! is_string( $sent ) ) {
			return '';
		}
		// A pattern with the u flag matches nothing in text that is not UTF-8: preg_replace() gives null, so none is read.
		$plain = trim( (string) preg_replace( '/\p{Cc}/u', ' ', $sent ) );
		return (string) preg_replace( '/\A(.{0,' . ShelfQuery::QUERY . '}).*\z/us', '$1', $plain );
	}

	/**
	 * A string as sent where it matches, or an empty one.
	 *
	 * @param mixed  $value   What was sent.
	 * @param string $pattern The pattern.
	 */
	private static function matching( mixed $value, string $pattern ): string {
		return is_string( $value ) && 1 === preg_match( $pattern, $value ) ? $value : '';
	}
}
