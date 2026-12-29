<?php
/**
 * What My builds shows: a compare, or the list.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Front;

use Closure;
use CreativeBranding\SkateboardBuilder\Service\UndoStore;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * My builds' view, as its two templates read it: the compare a customer asked for, or why it is not shown, and else
 * the list with its Compare form, its Undo and its empty state's link. `SavedBuildHooks::page()` asks it and requires
 * the template (the 1.7.0 release audit's COH-6).
 *
 * @since 1.7.0
 */
final class MyBuildsPage {

	/**
	 * Constructor.
	 *
	 * @since 1.7.0
	 *
	 * @param Closure(): MyBuildsView        $view    My builds' rows, and a build's name.
	 * @param (Closure(): CompareView)|null  $compare The compare; none offers no compare.
	 * @param Closure(): (UndoStore|null)    $undo    The build just deleted, asked on the list alone; none offers no Undo.
	 * @param (Closure(): StartAddress)|null $start   Where My builds with nothing saved links; none links nowhere.
	 */
	public function __construct( private Closure $view, private ?Closure $compare, private Closure $undo, private ?Closure $start ) {}

	/**
	 * The compare the customer asked for, and what is said in its place where it is not shown; null where none was
	 * asked.
	 *
	 * @since 1.7.0
	 *
	 * @param int $user The customer.
	 * @return array{table: array{builds: list<array{uuid: string, name: string, open: string|null}>, rows: list<array{label: string, differs: bool, cells: list<array{name: string, price: string, notes: list<string>}>}>, totals: list<array{total: string, notes: list<string>}>, gaps: list<array{text: string, lowest: bool}>, more: bool}, said: string|null}|null
	 */
	public function compared( int $user ): ?array {
		$compare = $this->compare;
		$asked   = null === $compare ? null : CompareAsked::uuids();
		if ( null === $compare || null === $asked ) {
			return null;
		}
		$table = $compare()->table( $user, $asked );
		return array(
			'table' => $table,
			'said'  => CompareView::refused( $table ),
		);
	}

	/**
	 * The list: the customer's builds, the Compare form where there are two to compare, the build to offer Undo for,
	 * and the link where nothing is saved.
	 *
	 * @since 1.7.0
	 *
	 * @param int    $user   The customer.
	 * @param string $action My builds' address, where the Compare form is sent.
	 * @return array{rows: list<array{uuid: string, name: string, picture: string|null, photo: string, total: string, ready: bool, saved: string, open: string|null}>, compare: array{action: string, fields: array<string, string>}|null, undo: array{uuid: string, name: string}|null, start: string|null}
	 */
	public function listed( int $user, string $action ): array {
		$view = ( $this->view )();
		$rows = $view->rows( $user );
		$gone = ( $this->undo )()?->offer( $user );
		return array(
			'rows'    => $rows,
			// One Compare button and a box a build, only where there are two builds to compare (#136, D-411; S6-18).
			'compare' => null === $this->compare || count( $rows ) < 2 ? null : CompareForm::of( $action ),
			'undo'    => null === $gone ? null : array(
				'uuid' => $gone->uuid,
				'name' => $view->name( $gone ),
			),
			'start'   => array() === $rows && null !== $this->start ? ( $this->start )()->of() : null,
		);
	}
}
