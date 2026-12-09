<?php
/**
 * Where shoppers' graphics are recorded.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Port;

use CreativeBranding\SkateboardBuilder\Domain\Graphic\Graphic;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Each upload's details, kept apart from its file (spec: Your own graphic, Storage). No table of the plugin's own:
 * a private post of its own type (D-2075).
 *
 * @since 1.9.0
 */
interface GraphicStore {

	/**
	 * Record a graphic.
	 *
	 * @since 1.9.0
	 *
	 * @param Graphic $graphic The graphic, its file already saved.
	 * @throws GraphicNotKept Where it could not be recorded.
	 */
	public function add( Graphic $graphic ): void;

	/**
	 * A graphic by its token, or null.
	 *
	 * @since 1.9.0
	 *
	 * @param string $token Its token.
	 */
	public function find( string $token ): ?Graphic;

	/**
	 * An owner's graphics, the oldest first.
	 *
	 * @since 1.9.0
	 *
	 * @param string $owner The owner's key.
	 * @return list<Graphic>
	 */
	public function ofOwner( string $owner ): array;

	/**
	 * How many graphics no order holds the site keeps (D-2220).
	 *
	 * @since 1.9.0
	 */
	public function unordered(): int;

	/**
	 * A page of every record, the oldest first: the graphics, and the records that could not be read (D-2273).
	 *
	 * @since 1.9.0
	 *
	 * @param int $from How many to pass over.
	 * @param int $size How many at most.
	 */
	public function page( int $from, int $size ): GraphicPage;

	/**
	 * Which of these tokens have a record, readable or not (audit SEC-3, D-2272).
	 *
	 * @since 1.9.0
	 *
	 * @param list<string> $tokens The tokens.
	 * @return list<string>
	 */
	public function recorded( array $tokens ): array;

	/**
	 * Forget a record that could not be read, by its ID (D-2273).
	 *
	 * @since 1.9.0
	 *
	 * @param int $id The record's ID.
	 */
	public function discard( int $id ): void;

	/**
	 * Forget a graphic's record. Its file is the caller's.
	 *
	 * @since 1.9.0
	 *
	 * @param string $token Its token.
	 */
	public function remove( string $token ): void;
}
