<?php
/**
 * Show more, the button that lists the next page of a step's parts or looks, with how many are shown (S14-1, D-1144).
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Front\BuilderView;

use CreativeBranding\SkateboardBuilder\Domain\Look\Shelf;
use CreativeBranding\SkateboardBuilder\Front\BuildLink;
use CreativeBranding\SkateboardBuilder\Front\LinkKeys;
use CreativeBranding\SkateboardBuilder\Front\StateAnswer\ShelfAnswer;
use CreativeBranding\SkateboardBuilder\Support\Cast;
use CreativeBranding\SkateboardBuilder\Words\PlainNumber;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Show more, the button that lists the next page of a step's parts or looks, with how many are shown.
 *
 * @since 1.7.0
 */
final class ShowMore {

	/**
	 * Show more (spec: Performance, "A slot shows 24 options at a time, with Show more"): a button in the step's form
	 * that asks for the next 24, and how many are shown of how many match.
	 *
	 * @param array<string, mixed> $answer The state's answer.
	 * @param int                  $listed How many options the step lists.
	 * @return array{shown: bool, name: string, value: string, text: string, count: string, added: string}
	 */
	public static function more( array $answer, int $listed ): array {
		$matching = Cast::int( $answer['matching'] ?? null );
		$more     = $answer['more'] ?? null;
		// The answer asks for the next page whole; the button says, and asks for, only what is left.
		$more = null === $more ? null : min( Cast::int( $more ), $matching );
		// None of none is not said: the step says why it lists nothing (#124).
		return self::button(
			null === $more ? null : array( $more, $more - $listed ),
			/* translators: 1: how many parts are listed. 2: how many match. */
			0 === $matching ? '' : sprintf( _n( '%1$s of %2$s part shown', '%1$s of %2$s parts shown', $matching, 'creative-skateboard-builder' ), PlainNumber::of( $listed ), PlainNumber::of( $matching ) ),
			''
		);
	}

	/**
	 * No Show more: a step that lists nothing.
	 *
	 * @return array{shown: bool, name: string, value: string, text: string, count: string, added: string}
	 */
	public static function none(): array {
		return self::button( null, '', '' );
	}

	/**
	 * Show 30 more from the shelf (D-244): a button that asks the link to list 30 more, and how many are shown of
	 * how many in stock match. After a Show more, what it added, for the status region (spec: Accessibility).
	 *
	 * @param array<string, mixed> $shelf  The answer's shelf.
	 * @param int                  $listed How many looks the step lists.
	 * @param BuildLink            $link   The address of what is shown.
	 * @return array{shown: bool, name: string, value: string, text: string, count: string, added: string}
	 */
	public static function page( array $shelf, int $listed, BuildLink $link ): array {
		$matching = Cast::int( $shelf['matching'] ?? null );
		$more     = null === ( $shelf['more'] ?? null ) ? null : Cast::int( $shelf['more'] );
		$shown    = ShelfAnswer::page( $link )->shown; // As the answer pages the shelf (COH-B3-5, D-2344).
		// What the last Show more added: those listed past the page before it.
		$added = $listed - min( $shown - Shelf::SHOWN, $matching );
		// "Showing 0 of 0" is not said: the step says why it lists nothing (#124).
		return self::button(
			null === $more ? null : array( $shown + Shelf::SHOWN, min( Shelf::SHOWN, $matching - $listed ) ),
			/* translators: 1: how many looks are listed. 2: how many match. */
			0 === $matching ? '' : sprintf( _n( 'Showing %1$s of %2$s', 'Showing %1$s of %2$s', $matching, 'creative-skateboard-builder' ), PlainNumber::of( $listed ), PlainNumber::of( $matching ) ),
			/* translators: 1: how many Show more added. 2: how many are listed. 3: how many match. No noun: decks, wheels and so on (#84). */
			$shown > Shelf::SHOWN && $added > 0 ? sprintf( _n( '%1$s more shown, %2$s of %3$s.', '%1$s more shown, %2$s of %3$s.', $added, 'creative-skateboard-builder' ), PlainNumber::of( $added ), PlainNumber::of( $listed ), PlainNumber::of( $matching ) ) : ''
		);
	}

	/**
	 * The Show more button, for the old list and the shelf alike: the value it asks for, its words, how many are shown
	 * of how many match, and what the last one added.
	 *
	 * @param array{0: int, 1: int}|null $next  What the button asks the link for and how many more it lists, or null
	 *                                         where there is no more.
	 * @param string                     $count How many are shown of how many match, or empty.
	 * @param string                     $added What the last Show more added, or empty.
	 * @return array{shown: bool, name: string, value: string, text: string, count: string, added: string}
	 */
	private static function button( ?array $next, string $count, string $added ): array {
		$none = array(
			'shown' => false,
			'name'  => LinkKeys::field( LinkKeys::SHOWN ),
			'value' => '',
			'text'  => '',
			'count' => $count,
			'added' => $added,
		);
		if ( null === $next ) {
			return $none;
		}
		[ $value, $more ] = $next;
		return array_replace(
			$none,
			array(
				'shown' => true,
				'value' => (string) $value,
				/* translators: %s: how many more the button lists: parts, or looks on the shelf. No noun (#84). */
				'text'  => sprintf( _n( 'Show %s more', 'Show %s more', $more, 'creative-skateboard-builder' ), PlainNumber::of( $more ) ),
			)
		);
	}
}
