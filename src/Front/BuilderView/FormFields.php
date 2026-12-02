<?php
/**
 * The step's and the review's forms with no script: their hidden fields and the build's query, flat (S14-1, D-1142).
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Front\BuilderView;

use CreativeBranding\SkateboardBuilder\Front\BuildLink;
use CreativeBranding\SkateboardBuilder\Support\Cast;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The step's and the review's forms with no script: their hidden fields and the build's query, flat (S14-1, D-1142).
 *
 * @since 1.7.0
 */
final class FormFields {

	/**
	 * A GET form's address and the fields that carry the page's own query: a page at `?page_id=5` is still that
	 * page after the form is sent, which replaces the address's query with its fields.
	 *
	 * @param string $base The page's address.
	 * @return array{string, list<array{name: string, value: string}>}
	 */
	public static function form( string $base ): array {
		$parts = explode( '?', $base, 2 );
		$carry = array();
		parse_str( $parts[1] ?? '', $query );
		foreach ( $query as $name => $value ) {
			if ( is_string( $value ) ) {
				$carry[] = array(
					'name'  => (string) $name,
					'value' => $value,
				);
			}
		}
		return array( $parts[0], $carry );
	}

	/**
	 * The hidden fields that carry picks in a form, under a name.
	 *
	 * @param string             $under The fields' name, before the slot's key.
	 * @param array<string, int> $picks Slot key to part ID.
	 * @param list<string>       $none  The slots left empty by choice.
	 * @param list<string>       $keys  The slots to write, in order.
	 * @return list<array{name: string, value: string}>
	 */
	public static function fields( string $under, array $picks, array $none, array $keys ): array {
		$fields = array();
		foreach ( $keys as $key ) {
			if ( isset( $picks[ $key ] ) || in_array( $key, $none, true ) ) {
				$fields[] = array(
					'name'  => $under . '[' . $key . ']',
					'value' => (string) ( $picks[ $key ] ?? 0 ),
				);
			}
		}
		return $fields;
	}

	/**
	 * A build's query as a form's hidden fields. Use these and Undo carry no picks before a change, so every value is
	 * text.
	 *
	 * @param array<string, mixed> $query The build's query.
	 * @return list<array{name: string, value: string}>
	 */
	public static function flat( array $query ): array {
		$fields = array();
		foreach ( $query as $key => $value ) {
			$fields[] = array(
				'name'  => BuildLink::PARAM . '[' . $key . ']',
				'value' => Cast::str( $value ),
			);
		}
		return $fields;
	}

	/**
	 * The parts a step keeps out of its list, out of the list but not out of sight (spec: A step, "Nothing vanishes
	 * silently"): how many and why, said in one line, and each part with its reasons.
	 *
	 * @param array<string, mixed> $answer The state's answer.
	 * @param array<string, mixed> $step   The answer's step.
	 * @return array{shown: bool, summary: string, groups: list<array{text: string}>, items: list<array<string, mixed>>}
	 */
	public static function hidden( array $answer, array $step ): array {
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
