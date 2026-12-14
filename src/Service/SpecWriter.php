<?php
/**
 * Checks a part's specs before they are stored.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Service;

use CreativeBranding\SkateboardBuilder\Domain\Spec\StoredSpecs;
use CreativeBranding\SkateboardBuilder\Domain\Spec\Origin;
use CreativeBranding\SkateboardBuilder\Domain\Spec\Reading;
use CreativeBranding\SkateboardBuilder\Domain\Spec\BushingColour;
use CreativeBranding\SkateboardBuilder\Domain\Spec\SpecError;
use CreativeBranding\SkateboardBuilder\Domain\Spec\SpecKey;
use CreativeBranding\SkateboardBuilder\Domain\Spec\SpecTable;
use CreativeBranding\SkateboardBuilder\Domain\Spec\TableRow;
use CreativeBranding\SkateboardBuilder\Domain\Spec\TextLength;
use CreativeBranding\SkateboardBuilder\Port\SpecTables;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The one place a part's own specs are checked, whoever sends them: the Part specs panel, an import or the command
 * line. A value is read as the index's sources read it, and stored as the index writes it, so what is stored reads
 * the same in every locale: 8.25, 8,25 and 8 1/4 are all stored as 8.2500.
 *
 * @since 0.3.0
 */
final class SpecWriter {

	/**
	 * A problem's key when it is with the table or the size, not a spec.
	 */
	public const TABLE = 'spec_table';

	/**
	 * Problems with the table and the size. A value's problem carries the domain's own code.
	 */
	public const TABLE_MISSING = StoredSpecs::TABLE_MISSING;
	public const SIZE_MISSING  = StoredSpecs::SIZE_MISSING;
	public const SIZE_LONG     = 'size_long';

	/**
	 * A narrowest deck wider than the widest. Each figure reads alone, and the two together fit no deck: R1 would
	 * hide the truck from every one. The problem's text is the two figures as the index writes them, with a tab
	 * between.
	 */
	public const RANGE = 'deck_range_reversed';

	/**
	 * Constructor.
	 *
	 * @since 0.3.0
	 *
	 * @param SpecTables $tables The makers' charts.
	 */
	public function __construct( private SpecTables $tables ) {}

	/**
	 * Check what was sent for one part.
	 *
	 * @since 0.3.0
	 *
	 * @param array<string, string>                $sent      What was typed, by spec key. A key left out is left as
	 *                                                        it is; a blank one is removed; a key this version does
	 *                                                        not know is passed over.
	 * @param array<string, string>                $stored    The part's own values now.
	 * @param string                               $separator The shop's decimal separator.
	 * @param array{table: int, size: string}|null $named    The table and the size sent, null to leave them as they
	 *                                                       are.
	 * @param array{table: int, size: string}      $naming    The table and the size the part names now.
	 */
	public function draft( array $sent, array $stored, string $separator = '.', ?array $named = null, array $naming = array(
		'table' => 0,
		'size'  => '',
	) ): SpecDraft {
		[ $fields, $problems ] = self::figures( $sent, $stored, $separator );
		$range                 = self::range( $fields, $stored );
		if ( null !== $range ) {
			[ $fields, $problems[] ] = $range;
		}
		[ $table, $size, $problem ] = null === $named ? array( $naming['table'], $naming['size'], null ) : $this->named( $named, $naming );
		if ( null !== $problem ) {
			$problems[] = $problem;
		}
		return new SpecDraft( $fields, $table, $size, $problems );
	}

	/**
	 * The part's figures after what was sent: each sent one read as the index reads it, one that does not read left as
	 * it was with its problem, a blank one removed, and what a newer version wrote under a key this one does not know
	 * left where it is.
	 *
	 * @param array<string, string> $sent      What was typed, by spec key.
	 * @param array<string, string> $stored    The part's own values now.
	 * @param string                $separator The shop's decimal separator.
	 * @return array{0: array<string, string>, 1: list<array{key: string, code: string, text: string}>}
	 */
	private static function figures( array $sent, array $stored, string $separator ): array {
		$fields   = array();
		$problems = array();
		foreach ( SpecKey::cases() as $key ) {
			$kept = trim( $stored[ $key->value ] ?? '' );
			$text = isset( $sent[ $key->value ] ) ? self::typed( $key, trim( $sent[ $key->value ] ), $kept, $separator, $problems ) : $kept;
			if ( '' !== $text ) {
				$fields[ $key->value ] = $text;
			}
		}
		$kept = trim( $stored[ BushingColour::KEY ] ?? '' );
		$text = isset( $sent[ BushingColour::KEY ] ) ? self::bushings( trim( $sent[ BushingColour::KEY ] ), $kept, $problems ) : $kept;
		if ( '' !== $text ) {
			$fields[ BushingColour::KEY ] = $text;
		}
		return array( $fields + self::newer( $stored ), $problems );
	}

	/**
	 * The bushings' colour as typed (D-2011): blank, it is removed; one of its colours whatever its case, the colour's
	 * value; anything else left as it was, with the problem a choice's value it is not has.
	 *
	 * @param string                                               $text     What was typed, trimmed.
	 * @param string                                               $kept     The part's own value now.
	 * @param list<array{key: string, code: string, text: string}> $problems What did not read, added to.
	 */
	private static function bushings( string $text, string $kept, array &$problems ): string {
		$colour = BushingColour::read( $text );
		if ( null !== $colour ) {
			return $colour->value;
		}
		if ( '' === $text ) {
			return '';
		}
		$problems[] = array(
			'key'  => BushingColour::KEY,
			'code' => SpecError::UnknownChoice->value,
			'text' => $text,
		);
		return $kept;
	}

	/**
	 * One figure as typed: blank, it is removed; read as the index reads it; or, where it does not read, left as it was
	 * with its problem.
	 *
	 * @param SpecKey                                              $key       The spec.
	 * @param string                                               $text      What was typed, trimmed.
	 * @param string                                               $kept      The part's own value now.
	 * @param string                                               $separator The shop's decimal separator.
	 * @param list<array{key: string, code: string, text: string}> $problems  What did not read, added to.
	 */
	private static function typed( SpecKey $key, string $text, string $kept, string $separator, array &$problems ): string {
		if ( '' === $text ) {
			return '';
		}
		$reading = Reading::typed( $key, UnitSigns::typed( $key, $text ), Origin::Field, '', $separator );
		if ( $reading instanceof Reading ) {
			return $reading->text;
		}
		$problems[] = array(
			'key'  => $key->value,
			'code' => $reading->reason,
			'text' => $text,
		);
		return $kept;
	}

	/**
	 * What a newer version wrote under a key this one does not know, left where it is.
	 *
	 * @param array<string, string> $stored The part's own values now.
	 * @return array<string, string>
	 */
	private static function newer( array $stored ): array {
		$newer = array();
		foreach ( $stored as $name => $text ) {
			if ( null === SpecKey::tryFrom( $name ) && BushingColour::KEY !== $name && '' !== trim( $text ) ) {
				$newer[ $name ] = trim( $text );
			}
		}
		return $newer;
	}

	/**
	 * Where the narrowest deck is wider than the widest: both ends back to what was stored, since there is no telling
	 * which of the two was mistyped, and the problem; null where the range reads.
	 *
	 * @param array<string, string> $fields The figures after what was sent.
	 * @param array<string, string> $stored The part's own values now.
	 * @return array{0: array<string, string>, 1: array{key: string, code: string, text: string}}|null
	 */
	private static function range( array $fields, array $stored ): ?array {
		if ( ! self::reversed( $fields[ SpecKey::DeckMin->value ] ?? '', $fields[ SpecKey::DeckMax->value ] ?? '' ) ) {
			return null;
		}
		$problem = array(
			'key'  => SpecKey::DeckMin->value,
			'code' => self::RANGE,
			'text' => $fields[ SpecKey::DeckMin->value ] . "\t" . $fields[ SpecKey::DeckMax->value ],
		);
		foreach ( array( SpecKey::DeckMin->value, SpecKey::DeckMax->value ) as $end ) {
			if ( '' === trim( $stored[ $end ] ?? '' ) ) {
				unset( $fields[ $end ] );
			} else {
				$fields[ $end ] = trim( $stored[ $end ] );
			}
		}
		return array( $fields, $problem );
	}

	/**
	 * The chart and size asked for, under the chart's own name for the size, and null; or, where either is refused,
	 * the ones the part names now and what is wrong.
	 *
	 * @param array{table: int, size: string} $named  The table and the size sent.
	 * @param array{table: int, size: string} $naming The table and the size the part names now.
	 * @return array{0: int, 1: string, 2: array{key: string, code: string, text: string}|null}
	 */
	private function named( array $named, array $naming ): array {
		$asked   = trim( $named['size'] );
		$found   = $this->tables->find( $named['table'] )[ $named['table'] ] ?? null;
		$problem = $this->refused( $named['table'], $asked, $found );
		if ( null !== $problem ) {
			return array(
				$naming['table'],
				$naming['size'],
				array(
					'key'  => self::TABLE,
					'code' => $problem,
					'text' => $asked,
				),
			);
		}
		// Under the chart's own name for the size: a spreadsheet writes Venture's 5.0 as 5 (D-091).
		return array( $named['table'], $found?->named( $asked )->size ?? $asked, null );
	}

	/**
	 * Whether a narrowest deck is wider than a widest, each as the index writes it. One that is blank is no range.
	 *
	 * @since 0.3.0
	 *
	 * @param string $narrowest The narrowest deck.
	 * @param string $widest    The widest deck.
	 */
	public static function reversed( string $narrowest, string $widest ): bool {
		return '' !== $narrowest && '' !== $widest && (float) $narrowest > (float) $widest;
	}

	/**
	 * Why a table and a size cannot be named, or null when they can. A size with no table is a variation taking its
	 * parent's table, and a table with no size is a parent naming the chart for its variations; neither can be
	 * checked here, and the Catalogue check lists a name that leads nowhere.
	 *
	 * @param int            $table The table's ID, 0 for none.
	 * @param string         $size  The size, '' for none.
	 * @param SpecTable|null $found The table of that ID, null when there is none.
	 */
	private function refused( int $table, string $size, ?SpecTable $found ): ?string {
		if ( TextLength::over( $size, TableRow::MAX_SIZE ) ) {
			return self::SIZE_LONG;
		}
		if ( $table <= 0 ) {
			return null;
		}
		if ( null === $found ) {
			return self::TABLE_MISSING;
		}
		return '' === $size || null !== $found->named( $size ) ? null : self::SIZE_MISSING;
	}
}
