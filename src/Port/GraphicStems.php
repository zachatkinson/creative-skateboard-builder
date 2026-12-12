<?php
/**
 * Port: the keyed names graphics' files are stored under.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Port;

use Closure;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * From 1.10.0 a graphic's files are stored under a stem keyed by a secret of the site's, not its token (A4's audit,
 * Routes F7, D-2700). The graphics' folder answers it beside `GraphicFiles`, which 1.9.0 shipped and which gains no
 * member (D-1351): the day's sweep and Site Health ask it whether the site's key is the one the files were stored
 * under (D-2705).
 *
 * @since 1.10.0
 */
interface GraphicStems {

	/**
	 * Whether the site's key is the one the folder's files were stored under: true where the folder keeps no mark yet,
	 * false where the key is missing or another (A4's lane audit, F2, D-2705).
	 *
	 * @since 1.10.0
	 */
	public function keyHolds(): bool;

	/**
	 * The stem a graphic's files are renamed to as an order takes it, the folder made with its rules and its key's mark,
	 * or null where the site has no key or the key is not the folder's (A4's lane audit, F5, D-2707). The record keeps
	 * it before any file takes it (the lane audit of A4's fixes, should-fix 1, D-2714).
	 *
	 * @since 1.10.0
	 *
	 * @param string $token The graphic's token.
	 */
	public function stemOf( string $token ): ?string;

	/**
	 * A graphic's files named by its token, as before 1.10.0, renamed to the stem its record keeps. A file whose stem
	 * name is taken keeps its name (D-2707, D-2714).
	 *
	 * @since 1.10.0
	 *
	 * @param string $token The graphic's token.
	 * @param string $stem  The stem its record keeps.
	 */
	public function keyed( string $token, string $stem ): void;

	/**
	 * Say a graphic's token is new, so no record of it is looked for until one is written: an upload stores its files
	 * before its record (D-2726).
	 *
	 * @since 1.10.0
	 *
	 * @param string $token The new graphic's token.
	 */
	public function fresh( string $token ): void;

	/**
	 * Do work over many graphics with the folder listed once: inside it, each graphic's print files, under its stem or
	 * its token, are taken from that one listing, not looked for in the folder each time (the purge's time, D-2729).
	 * What it returns.
	 *
	 * @since 1.10.0
	 *
	 * @template T
	 * @param Closure(): T $work The work.
	 * @return T
	 */
	public function batch( Closure $work ): mixed;

	/**
	 * Mark the folder with the site's key, as staff choose to use it from Site Health: whether it was marked (D-2715).
	 *
	 * @since 1.10.0
	 */
	public function adopt(): bool;
}
