<?php
/**
 * The notice a screen's address asks for.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Admin;

use CreativeBranding\SkateboardBuilder\Support\Queried;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * After a form, the size charts' page and the import's page go to an address that names what to say: a code under
 * `notice`. The code was written where the form's answer sends it and again where the page says it, and each page
 * read the address itself (the 1.9.0 release audit's COH-B2-11, D-2348).
 *
 * @since 1.9.0
 */
final class ScreenNotice {

	/**
	 * The address's key.
	 *
	 * @since 1.9.0
	 */
	public const string KEY = 'notice';

	/**
	 * A chart was added.
	 *
	 * @since 1.9.0
	 */
	public const string CHART_ADDED = 'added';

	/**
	 * A chart was saved.
	 *
	 * @since 1.9.0
	 */
	public const string CHART_SAVED = 'saved';

	/**
	 * A chart was deleted.
	 *
	 * @since 1.9.0
	 */
	public const string CHART_DELETED = 'deleted';

	/**
	 * The chart asked for is not there.
	 *
	 * @since 1.9.0
	 */
	public const string CHART_MISSING = 'missing';

	/**
	 * The import started.
	 *
	 * @since 1.9.0
	 */
	public const string IMPORT_STARTED = 'started';

	/**
	 * The file waiting was discarded.
	 *
	 * @since 1.9.0
	 */
	public const string IMPORT_DISCARDED = 'discarded';

	/**
	 * The import confirmed was no longer waiting.
	 *
	 * @since 1.9.0
	 */
	public const string IMPORT_STALE = 'stale';

	/**
	 * The address's arguments that ask for a notice.
	 *
	 * @since 1.9.0
	 *
	 * @param string $code The notice.
	 * @return array{notice: string}
	 */
	public static function at( string $code ): array {
		return array( self::KEY => $code );
	}

	/**
	 * The notice the address asks for, or ''. It chooses what is said and changes nothing, so no nonce is asked.
	 *
	 * @since 1.9.0
	 */
	public static function read(): string {
		// Chooses what is shown and changes nothing.
		return Queried::key( self::KEY );
	}
}
