<?php
/**
 * My builds' compare: up to three saved builds side by side.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Front;

use CreativeBranding\SkateboardBuilder\Domain\Saved\SavedBuild;
use CreativeBranding\SkateboardBuilder\Front\BuilderView\ChangedWords;
use CreativeBranding\SkateboardBuilder\Front\StateAnswer\Amounts;
use CreativeBranding\SkateboardBuilder\Words\OwnerWords;
use CreativeBranding\SkateboardBuilder\Port\Kits;
use CreativeBranding\SkateboardBuilder\Port\Money;
use CreativeBranding\SkateboardBuilder\Port\PartCards;
use CreativeBranding\SkateboardBuilder\Port\ProductMeta;
use CreativeBranding\SkateboardBuilder\Service\BuildState;
use CreativeBranding\SkateboardBuilder\Service\Reopened;
use CreativeBranding\SkateboardBuilder\Service\SavedBuildCheck;
use CreativeBranding\SkateboardBuilder\Service\SavedBuilds;
use CreativeBranding\SkateboardBuilder\Service\State;
use CreativeBranding\SkateboardBuilder\Port\UuidPattern;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Up to three of the signed-in customer's saved builds as one table, a column a build and a row a slot (issue #136,
 * D-411). Each build is checked and priced today, as My builds lists it; a build that changed since it was saved is
 * shown as it would reopen, its closest parts in place, with D-254's words for what changed. The rows whose parts
 * differ, and the gap between the totals, are said in words. Nothing is stored, and no build but the customer's own
 * is read: the builds come from their own list.
 *
 * @since 1.3.0
 */
final class CompareView {

	/**
	 * The query parameter on My builds that asks for the compare: the builds' UUIDs, `cbuild_compare[]`, in the order
	 * chosen.
	 *
	 * @since 1.3.0
	 */
	public const string PARAM = 'cbuild_compare';

	/**
	 * The most builds compared at once.
	 *
	 * @since 1.3.0
	 */
	public const int MOST = 3;

	/**
	 * Constructor.
	 *
	 * @since 1.3.0
	 *
	 * @param SavedBuilds  $saved   The customer's builds, and what changed in each.
	 * @param BuildState   $builds  Checks and prices each one today.
	 * @param Kits         $kits    The kits, read together for the table.
	 * @param Money        $money   Writes an amount as the shop does.
	 * @param PartCards    $cards   The parts' names.
	 * @param StateAnswer  $answer  Says a changed build's changes as the builder does.
	 * @param MyBuildsView $view    Names a build and opens it, as My builds does.
	 * @param ProductMeta  $meta    Reads the builds' parts' meta in one query.
	 */
	public function __construct(
		private SavedBuilds $saved,
		BuildState $builds,
		private Kits $kits,
		private Money $money,
		private PartCards $cards,
		private StateAnswer $answer,
		private MyBuildsView $view,
		private ProductMeta $meta
	) {
		$this->check = new SavedBuildCheck( $builds, $money );
	}

	/**
	 * Prices each build today as the builder does, none where the shop's currency cannot (C-109, D-1133).
	 *
	 * @var SavedBuildCheck
	 */
	private SavedBuildCheck $check;

	/**
	 * The UUIDs this request asks to compare, each once, in the order sent; any that is no UUID is left out.
	 *
	 * @since 1.3.0
	 *
	 * @return list<string>|null Null where no compare is asked.
	 */
	public static function asked(): ?array {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- A view of the customer's own builds, read by GET; it changes nothing.
		if ( ! isset( $_GET[ self::PARAM ] ) ) {
			return null;
		}
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- As above; each is checked against a UUID's form below.
		$sent  = is_array( $_GET[ self::PARAM ] ) ? wp_unslash( $_GET[ self::PARAM ] ) : array();
		$uuids = array();
		foreach ( $sent as $uuid ) {
			if ( is_string( $uuid ) && 1 === preg_match( UuidPattern::PATTERN, $uuid ) && ! in_array( $uuid, $uuids, true ) ) {
				$uuids[] = $uuid;
			}
		}
		return $uuids;
	}

	/**
	 * What My builds says in place of a compare's table, or null where it shows the table: it shows one of two builds
	 * or more, and asks for them where fewer of those asked are the customer's own. It stays here, and callable: 1.6.0's
	 * account hooks, which a request that began on 1.6.0 can hold, call it (the cohesion review's C-87, D-1352).
	 *
	 * @since 1.3.0
	 * @api
	 *
	 * @param array{builds: list<mixed>} $table The table, from table().
	 */
	public static function refused( array $table ): ?string {
		return count( $table['builds'] ) > 1 ? null : __( 'Choose two or more of your saved builds to compare.', 'creative-skateboard-builder' );
	}

	/**
	 * The table of the customer's builds among those asked, the first MOST of them, in the order asked.
	 *
	 * @since 1.3.0
	 *
	 * @param int          $user  The customer's user ID.
	 * @param list<string> $uuids The builds asked for.
	 * @return array{builds: list<array{uuid: string, name: string, open: string|null}>, rows: list<array{label: string, differs: bool, cells: list<array{name: string, price: string, notes: list<string>}>}>, totals: list<array{total: string, notes: list<string>}>, gaps: list<array{text: string, lowest: bool}>, more: bool}
	 */
	public function table( int $user, array $uuids ): array {
		return $this->kits->together(
			function () use ( $user, $uuids ): array {
				$own = array();
				foreach ( $this->saved->of( $user ) as $build ) {
					$own[ $build->uuid ] = $build;
				}
				$builds = array();
				foreach ( $uuids as $uuid ) {
					if ( isset( $own[ $uuid ] ) ) {
						$builds[] = $own[ $uuid ];
					}
				}
				$more   = count( $builds ) > self::MOST;
				$builds = array_slice( $builds, 0, self::MOST );
				BuildPartsMeta::prime( $this->meta, $builds );
				return $this->of( $builds ) + array( 'more' => $more );
			}
		);
	}

	/**
	 * The table of these builds.
	 *
	 * @param list<SavedBuild> $builds The builds.
	 * @return array{builds: list<array{uuid: string, name: string, open: string|null}>, rows: list<array{label: string, differs: bool, cells: list<array{name: string, price: string, notes: list<string>}>}>, totals: list<array{total: string, notes: list<string>}>, gaps: list<array{text: string, lowest: bool}>}
	 */
	private function of( array $builds ): array {
		$amounts           = Amounts::shops( $this->money );
		$columns           = array_map( fn( SavedBuild $build ): array => $this->column( $build ), $builds );
		$rows              = $this->rows( $columns, $amounts );
		$rows[]            = $this->assembly( $columns, $amounts );
		[ $totals, $gaps ] = $this->totals( $columns, $amounts );
		return array(
			'builds' => array_map(
				static fn( array $column ): array => array(
					'uuid' => $column['uuid'],
					'name' => $column['name'],
					'open' => $column['open'],
				),
				$columns
			),
			'rows'   => $rows,
			'totals' => $totals,
			'gaps'   => $gaps,
		);
	}

	/**
	 * A row a slot any build holds, in the order the builds first name them: each build's part in it, its price and
	 * the notes for what changed, and whether the parts differ.
	 *
	 * @param list<array{uuid: string, name: string, open: string|null, labels: array<string, string>, parts: array<string, int>, lines: array<string, int>, notes: array<string, list<string>>, total: int|null, totals: list<string>, assembly: array{0: bool, 1: int}|null}> $columns  The builds' columns.
	 * @param Amounts                                                                                                                                                                                                                                                           $amounts  Writes an amount as the shop does.
	 * @return list<array{label: string, differs: bool, cells: list<array{name: string, price: string, notes: list<string>}>}>
	 */
	private function rows( array $columns, Amounts $amounts ): array {
		$labels = array();
		$ids    = array();
		foreach ( $columns as $column ) {
			$labels += $column['labels'];
			$ids     = array( ...$ids, ...array_values( $column['parts'] ) );
		}
		$names = $this->cards->cards( array_values( array_unique( $ids ) ) );
		$rows  = array();
		foreach ( $labels as $slot => $label ) {
			$cells = array();
			$shown = array();
			foreach ( $columns as $column ) {
				$part    = $column['parts'][ $slot ] ?? null;
				$shown[] = $part;
				$cells[] = array(
					'name'  => null === $part ? '' : ( $names[ $part ]['name'] ?? '' ),
					'price' => isset( $column['lines'][ $slot ] ) ? $amounts->text( $column['lines'][ $slot ] ) : '',
					'notes' => $column['notes'][ $slot ] ?? array(),
				);
			}
			$rows[] = array(
				'label'   => $label,
				'differs' => count( array_unique( $shown ) ) > 1,
				'cells'   => $cells,
			);
		}
		return $rows;
	}

	/**
	 * Each build's total with its notes, and the gap to the lowest in words.
	 *
	 * @param list<array{uuid: string, name: string, open: string|null, labels: array<string, string>, parts: array<string, int>, lines: array<string, int>, notes: array<string, list<string>>, total: int|null, totals: list<string>, assembly: array{0: bool, 1: int}|null}> $columns  The builds' columns.
	 * @param Amounts                                                                                                                                                                                                                                                           $amounts  Writes an amount as the shop does.
	 * @return array{0: list<array{total: string, notes: list<string>}>, 1: list<array{text: string, lowest: bool}>}
	 */
	private function totals( array $columns, Amounts $amounts ): array {
		$ready = array_filter( array_map( static fn( array $column ): ?int => $column['total'], $columns ), static fn( ?int $total ): bool => null !== $total );
		// The bounds stand in where no build has a total: then no gap is read (D-2140).
		$lowest = min( array( PHP_INT_MAX, ...$ready ) );
		$same   = max( array( PHP_INT_MIN, ...$ready ) ) === $lowest;
		$totals = array();
		$gaps   = array();
		foreach ( $columns as $column ) {
			$total    = $column['total'];
			$totals[] = array(
				'total' => null === $total ? '' : $amounts->text( $total ),
				'notes' => $column['totals'],
			);
			$gaps[]   = match ( true ) {
				null === $total, count( $ready ) < 2 => array(
					'text'   => __( 'No total to compare', 'creative-skateboard-builder' ),
					'lowest' => false,
				),
				$same => array(
					'text'   => __( 'Same total', 'creative-skateboard-builder' ),
					'lowest' => false,
				),
				$total === $lowest => array(
					'text'   => __( 'Lowest total', 'creative-skateboard-builder' ),
					'lowest' => true,
				),
				default => array(
					/* translators: %s: how much more this build costs than the cheapest of those compared, such as $12.00. */
					'text'   => sprintf( __( '%s more than the lowest', 'creative-skateboard-builder' ), $amounts->text( $total - $lowest ) ),
					'lowest' => false,
				),
			};
		}
		return array( $totals, $gaps );
	}

	/**
	 * The assembly row: each build's fee, free, or not assembled.
	 *
	 * @param list<array{assembly: array{0: bool, 1: int}|null}> $columns The builds' columns.
	 * @param Amounts                                            $amounts Writes an amount as the shop does.
	 * @return array{label: string, differs: bool, cells: list<array{name: string, price: string, notes: list<string>}>}
	 */
	private function assembly( array $columns, Amounts $amounts ): array {
		$cells = array();
		$shown = array();
		foreach ( $columns as $column ) {
			$assembly = $column['assembly'];
			// What tells the cells apart: none, off, or on at its fee, compared as text.
			$shown[] = null === $assembly ? '' : ( $assembly[0] ? $assembly[1] : 'off' );
			$cells[] = array(
				'name'  => match ( true ) {
					null === $assembly => '',
					! $assembly[0]     => __( 'Not assembled', 'creative-skateboard-builder' ),
					0 === $assembly[1] => __( 'Free', 'creative-skateboard-builder' ),
					default            => __( 'Assembled', 'creative-skateboard-builder' ),
				},
				// A quote's fee is 0 where assembly is off (Quote::$fee), so a fee alone says it is on.
				'price' => null !== $assembly && $assembly[1] > 0 ? $amounts->text( $assembly[1] ) : '',
				'notes' => array(),
			);
		}
		return array(
			'label'   => __( 'Assembly', 'creative-skateboard-builder' ),
			'differs' => count( array_unique( $shown ) ) > 1,
			'cells'   => $cells,
		);
	}

	/**
	 * One build's column: the parts it holds today by slot, each line's price, the notes for what changed, its total.
	 *
	 * @param SavedBuild $build The build.
	 * @return array{uuid: string, name: string, open: string|null, labels: array<string, string>, parts: array<string, int>, lines: array<string, int>, notes: array<string, list<string>>, total: int|null, totals: list<string>, assembly: array{0: bool, 1: int}|null}
	 */
	private function column( SavedBuild $build ): array {
		$changed            = $this->saved->changed( $build );
		[ $state, $priced ] = null === $changed ? $this->today( $build ) : array( $changed->state, true );
		[ $notes, $totals ] = null === $changed ? array( array(), array() ) : $this->changes( $changed );
		$ready              = null !== $state && $state->ready();
		$standing           = self::standing( $priced, $state );
		if ( null !== $standing ) {
			$totals[] = $standing;
		}
		$slots = self::slots( $state );
		return array(
			'uuid'     => $build->uuid,
			'name'     => $this->view->named( $build, $state ),
			'open'     => $this->view->open( $build ),
			'labels'   => $slots['labels'],
			'parts'    => $slots['parts'],
			'lines'    => $slots['lines'],
			'notes'    => $notes,
			'total'    => $ready ? $state->quote->total : null,
			'totals'   => $totals,
			// Assembly as the build has it, and its fee: none where the build has no state (D-2140).
			'assembly' => null === $state ? null : array( $state->quote->assembly, $state->quote->fee ),
		);
	}

	/**
	 * A build that has not changed since it was saved, as the shop would sell it today, and whether it can be priced.
	 *
	 * @param SavedBuild $build The build.
	 * @return array{0: State|null, 1: bool} The build's state, null where the shop no longer sells the kit or the build
	 *                                       can't be priced, and false for the second where it can't be priced.
	 */
	private function today( SavedBuild $build ): array {
		$state = $this->check->priced( $build->kit, $build->picks, $build->assembly );
		// No state is either a kit that no longer reads or a build the shop's currency settings cannot price.
		return array( $state, null !== $state || null === $this->kits->kit( $build->kit ) );
	}

	/**
	 * What changed in a build since it was saved, as the column's notes by slot, and its totals' line where its total
	 * then is known.
	 *
	 * @param Reopened $changed What changed.
	 * @return array{0: array<string, list<string>>, 1: list<string>}
	 */
	private function changes( Reopened $changed ): array {
		$words = ChangedWords::of( $this->answer->reopened( $changed ) );
		$notes = array();
		foreach ( $words['changes'] as $change ) {
			$notes[ $change['slot'] ] = array( $change['text'], $change['closest'] );
		}
		foreach ( $words['prices'] as $price ) {
			$notes[ $price['slot'] ][] = $price['text'];
		}
		return array( $notes, null === $changed->then ? array() : array( $words['totals'] ) );
	}

	/**
	 * What the column says in place of a total, where it has none to give, or null where it has.
	 *
	 * @param bool       $priced Whether the build could be priced.
	 * @param State|null $state  The build's state, null where it has none.
	 */
	private static function standing( bool $priced, ?State $state ): ?string {
		if ( ! $priced ) {
			// The kit is still sold; its price can't be worked out in the shop's currency settings (S3-12, D-1138).
			return __( 'This build cannot be priced at the moment.', 'creative-skateboard-builder' );
		}
		if ( null === $state ) {
			return __( 'The shop no longer sells this kit.', 'creative-skateboard-builder' );
		}
		if ( ! $state->ready() ) {
			return __( 'A part has changed since you saved it. Open the build to see which.', 'creative-skateboard-builder' );
		}
		return null;
	}

	/**
	 * The build's slots' labels, and the part and the line's price in each slot it holds.
	 *
	 * @param State|null $state The build's state, null where it has none.
	 * @return array{labels: array<string, string>, parts: array<string, int>, lines: array<string, int>}
	 */
	private static function slots( ?State $state ): array {
		$slots = array(
			'labels' => array(),
			'parts'  => array(),
			'lines'  => array(),
		);
		if ( null === $state ) {
			return $slots;
		}
		foreach ( $state->kit->slots->all() as $slot ) {
			$slots['labels'][ $slot->key ] = OwnerWords::label( $slot->label, $slot->key, $state->id );
		}
		foreach ( $state->quote->lines as $line ) {
			$slots['parts'][ $line->slot ] = $line->part;
			$slots['lines'][ $line->slot ] = $line->total;
		}
		return $slots;
	}
}
