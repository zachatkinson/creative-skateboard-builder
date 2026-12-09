<?php
/**
 * Port: every graphic record's token.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Port;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * A stored name keyed by the site's secret can't be turned back into its token, so the day's sweep reads the records'
 * tokens and makes their stems (A4's audit, Routes F7, D-2700). The records answer it beside `GraphicStore`, which 1.9.0
 * shipped and which gains no member (D-1351).
 *
 * @since 1.10.0
 */
interface GraphicRecordNames {

	/**
	 * Every graphic record's token, readable or not, the oldest first, read a page at a time as they are asked for. A
	 * record deleted while they are read is never the cause of another being missed.
	 *
	 * @since 1.10.0
	 *
	 * @return iterable<string>
	 */
	public function tokens(): iterable;
}
