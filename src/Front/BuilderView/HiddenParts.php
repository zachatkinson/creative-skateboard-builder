<?php
/**
 * The parts a step keeps out of its list, said so they do not vanish silently (S14-1, D-1142).
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Front\BuilderView;

use CreativeBranding\SkateboardBuilder\Support\Cast;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The parts a step keeps out of its list, said so they do not vanish silently.
 *
 * @since 1.7.0
 */
final class HiddenParts {

	/**
	 * The parts a step keeps out of its list, out of the list but not out of sight (spec: A step, "Nothing vanishes
	 * silently"): how many and why, said in one line, and each part with its reasons.
	 *
	 * @param array<string, mixed> $answer The state's answer.
	 * @param array<string, mixed> $step   The answer's step.
	 * @return array{shown: bool, summary: string, groups: list<array{text: string}>, items: list<array<string, mixed>>}
	 */
	public static function of( array $answer, array $step ): array {
		$groups = array();
		foreach ( Cast::items( $step['groups'] ?? null ) as $group ) {
			$groups[] = array( 'text' => Cast::str( Cast::map( $group )['message'] ?? null ) );
		}
		$count = Cast::int( $step['hidden'] ?? null );
		$items = array();
		foreach ( Cast::items( $answer['hidden'] ?? null ) as $part ) {
			$part    = Cast::map( $part );
			$card    = Cast::map( $part['card'] ?? null );
			$reasons = array();
			foreach ( Cast::items( $part['messages'] ?? null ) as $message ) {
				$reasons[] = array( 'text' => Cast::str( Cast::map( $message )['text'] ?? null ) );
			}
			$items[] = array(
				'id'      => Cast::int( $part['id'] ?? null ),
				'name'    => Cast::str( $card['name'] ?? null ),
				'url'     => Cast::str( $card['url'] ?? null ),
				'reasons' => $reasons,
			);
		}
		if ( 1 === count( $groups ) ) {
			// One reason is said once: its own sentence is the summary.
			return array(
				'shown'   => true,
				'summary' => $groups[0]['text'],
				'groups'  => array(),
				'items'   => $items,
			);
		}
		return array(
			'shown'   => $count > 0,
			'summary' => $count > 0
				/* translators: %s: a number of parts. */
				? sprintf( _n( '%s part hidden: it does not fit the parts before this step.', '%s parts hidden: they do not fit the parts before this step.', $count, 'creative-skateboard-builder' ), number_format_i18n( $count ) )
				: '',
			'groups'  => $groups,
			'items'   => $items,
		);
	}
}
