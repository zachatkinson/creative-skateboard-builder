<?php
/**
 * Where the shopper is in the build (S14-1, D-1142).
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Front\BuilderView;

use CreativeBranding\SkateboardBuilder\Front\BuildLink;
use CreativeBranding\SkateboardBuilder\Service\State;
use CreativeBranding\SkateboardBuilder\Support\Cast;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Where the shopper is in the build.
 *
 * The step rail, each step's place on it, and the step's count in the heading and the title.
 *
 * @since 1.7.0
 */
final class RailView {

	/**
	 * Where a step stands against the one shown, as its class and as a reader hears it.
	 *
	 * @param int    $number The step's place.
	 * @param int    $at     The place of the step shown.
	 * @param string $label  The step's label.
	 * @param string $pick   The part picked in a step done or to come, or empty.
	 */
	private static function place( int $number, int $at, string $label, string $pick ): string {
		if ( $number < $at ) {
			return '' === $pick
				? sprintf( /* translators: %s: a step's label, such as Risers, done with nothing picked. */ __( '%s, done', 'creative-skateboard-builder' ), $label )
				: sprintf( /* translators: 1: a step's label, such as Deck. 2: the part picked in it. */ __( '%1$s, done: %2$s', 'creative-skateboard-builder' ), $label, $pick );
		}
		if ( $number === $at ) {
			return sprintf( /* translators: %s: a step's label, such as Trucks. */ __( '%s, current step', 'creative-skateboard-builder' ), $label );
		}
		// A later step picked already, as after going back (the walkthrough's D-19, D-2269).
		return '' === $pick
			? sprintf( /* translators: %s: a step's label, such as Wheels. */ __( '%s, to come', 'creative-skateboard-builder' ), $label )
			: sprintf( /* translators: 1: a step's label, such as Wheels, after the step shown. 2: the part picked in it. */ __( '%1$s, picked: %2$s', 'creative-skateboard-builder' ), $label, $pick );
	}

	/**
	 * The step rail and the step's count: each step with its place, linked where the shopper may go, and the heading
	 * and the title's words.
	 *
	 * @param State                               $state   The build's state.
	 * @param list<string>                        $steps   The slots that are steps, in step order.
	 * @param array<string, int>                  $counted The picks as the total counts them.
	 * @param array<string, array<string, mixed>> $lines   Each slot's line of the total.
	 * @param BuildLink                           $link    The address.
	 * @param callable(BuildLink): string         $url     An address on the builder's page.
	 * @param callable(string): string            $label   A slot's label.
	 * @return array{name: string, title: string, count: string, progress: list<array<string, mixed>>}
	 */
	public static function rail( State $state, array $steps, array $counted, array $lines, BuildLink $link, callable $url, callable $label ): array {
		$review = State::REVIEW === $state->step;
		$all    = array_merge( $steps, array( State::REVIEW ) );
		$at     = array_flip( $all )[ $state->step ];
		$name   = $review ? __( 'Review', 'creative-skateboard-builder' ) : $label( $state->step );
		/* translators: 1: the step's number. 2: how many steps there are. 3: the step's name, such as Trucks. */
		$title = sprintf( __( 'Step %1$s of %2$s: %3$s', 'creative-skateboard-builder' ), number_format_i18n( $at + 1 ), number_format_i18n( count( $all ) ), $name );
		// The heading shows the step's question and is read with its count; the title keeps the count and the name (D-269).
		/* translators: 1: the step's number. 2: how many steps there are. Read before the step's question. */
		$count = sprintf( __( 'Step %1$s of %2$s:', 'creative-skateboard-builder' ), number_format_i18n( $at + 1 ), number_format_i18n( count( $all ) ) );

		$progress = array();
		// The step after the current one is a link too once the current one has a pick: one tap away (spec: The step
		// rail); and so is each later one while every step before it has a pick, as after going back (D-2269).
		$reach = $at;
		while ( isset( $all[ $reach + 1 ], $counted[ $all[ $reach ] ] ) ) {
			++$reach;
		}
		foreach ( $all as $number => $key ) {
			$done       = $number < $at;
			$linked     = $done || ( $number > $at && $number <= $reach );
			$named      = State::REVIEW === $key ? __( 'Review', 'creative-skateboard-builder' ) : $label( $key );
			$picked     = $number !== $at && isset( $counted[ $key ] ) ? Cast::str( $lines[ $key ]['name'] ?? null ) : '';
			$progress[] = array(
				'key'     => $key,
				'label'   => $named,
				'state'   => self::place( $number, $at, $named, $picked ),
				'done'    => $done,
				'linked'  => $linked,
				'current' => $number === $at,
				'url'     => $linked ? $url( $link->at( $key ) ) : '',
				'aria'    => $number === $at ? 'step' : false,
			);
		}

		return array(
			'name'     => $name,
			'title'    => $title,
			'count'    => $count,
			'progress' => $progress,
		);
	}

	/**
	 * The page's heading, the step's count, and the document's title, which says Error first where something keeps
	 * the build from going on.
	 *
	 * @param State                                             $state  The build's state.
	 * @param array{name: string, title: string, count: string} $rail   The step rail's words.
	 * @param bool                                              $review Whether the review is shown.
	 * @param bool                                              $wrong  Whether there are errors.
	 * @return array{heading: string, count: string, title: string}
	 */
	public static function titled( State $state, array $rail, bool $review, bool $wrong ): array {
		return array(
			'heading' => $review ? ReviewView::heading() : StepWords::asked( $state, $rail['name'] ),
			'count'   => $rail['count'],
			'title'   => $wrong ? self::erred( $rail['title'] ) : $rail['title'],
		);
	}

	/**
	 * A title with "Error:" first, once.
	 *
	 * @since 1.9.0
	 *
	 * @param string $title The page's title, such as "Step 2 of 7: Trucks", or one that says Error first already.
	 */
	public static function erred( string $title ): string {
		/* translators: %s: the page's heading, such as "Step 2 of 7: Trucks". */
		$erred = __( 'Error: %s', 'creative-skateboard-builder' );
		return str_starts_with( $title, sprintf( $erred, '' ) ) ? $title : sprintf( $erred, $title );
	}
}
