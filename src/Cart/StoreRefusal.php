<?php
/**
 * A refused build as the Store API answers it.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Cart;

use CreativeBranding\SkateboardBuilder\Service\CartRefusal;
use CreativeBranding\SkateboardBuilder\Service\Verdict;
use CreativeBranding\SkateboardBuilder\Words\ListWords;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * What the Store API answers for a refused build, on an add (`CartHooks::sent()`) and on a change of a line's quantity
 * (`LineHooks::validate()`) alike: the refusal's code, every sentence of why, 404 for a kit the shop does not have and
 * 400 for the rest, and the problems (the 1.9.0 release audit's COH-B4-1, D-2334). A class of its own, as `Refusals`
 * shipped in 1.8.0 takes no new member (D-1612).
 *
 * @since 1.9.0
 */
final class StoreRefusal {

	/**
	 * The error's parts: its code, its message, its HTTP status and its problems.
	 *
	 * @since 1.9.0
	 *
	 * @param Verdict      $verdict   What was said of the build.
	 * @param list<string> $sentences Why, as `Refusals::sentences()` says it.
	 * @return array{code: string, message: string, status: int, problems: list<array{code: string, slot: string, part: int|null}>}
	 */
	public static function of( Verdict $verdict, array $sentences ): array {
		return array(
			'code'     => ( $verdict->refusal ?? CartRefusal::NoBuild )->value,
			'message'  => ListWords::sentencesOf( $sentences ),
			'status'   => CartRefusal::KitNotFound === $verdict->refusal ? 404 : 400,
			'problems' => Refusals::problems( $verdict ),
		);
	}
}
