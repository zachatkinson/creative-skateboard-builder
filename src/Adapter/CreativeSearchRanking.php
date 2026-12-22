<?php
/**
 * Creative Search's ranking.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Adapter;

use CreativeBranding\SkateboardBuilder\Domain\Kit\PostId;
use CreativeBranding\SkateboardBuilder\Port\Ranking;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Asks Creative Search's `csearch_ranked_ids` filter (its docs/HOOKS.md, since 1.7.0) for the query's ranking
 * among the step's products, in the visitor's language, logged under its `builder` source. With Creative Search
 * inactive, or with no index in that language yet, the filter answers null and the builder searches on its own. An
 * answer that is not what the filter documents counts as none.
 *
 * @since 1.0.0
 */
final class CreativeSearchRanking implements Ranking {

	/**
	 * The most products the filter ranks among.
	 */
	public const int MOST = 2000;

	/**
	 * The most ranked IDs asked back: Creative Search's own cap on `limit`, "1 to 500, 500 by default"
	 * (`csearch_ranked_ids`, its docs/HOOKS.md since 1.7.0), so a step is ranked as far as Search ranks at all (the
	 * whole read's W3-16).
	 */
	private const int RANKED = 500;

	/**
	 * The ranking.
	 *
	 * @since 1.0.0
	 *
	 * @param string    $query    The query.
	 * @param list<int> $products The step's products and variations.
	 * @return array{ids: list<int>, corrected: string|null}|null
	 */
	public function ranked( string $query, array $products ): ?array {
		if ( array() === $products ) {
			return null;
		}
		$answer = apply_filters(
			// phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- Creative Search's own filter.
			'csearch_ranked_ids',
			null,
			$query,
			array(
				'lang'        => determine_locale(),
				'limit'       => self::RANKED,
				'source'      => 'builder',
				'product_ids' => array_slice( $products, 0, self::MOST ),
			)
		);
		if ( ! is_array( $answer ) || ! is_array( $answer['ids'] ?? null ) ) {
			return null;
		}
		$ids = array();
		foreach ( $answer['ids'] as $given ) {
			// From 1.7.1 an id may come as a string of digits (PostId::of, S2-14).
			$id = PostId::of( $given );
			if ( $id > 0 ) {
				$ids[] = $id;
			}
		}
		$corrected = $answer['corrected'] ?? null;
		return array(
			'ids'       => $ids,
			'corrected' => is_string( $corrected ) && '' !== $corrected ? $corrected : null,
		);
	}
}
