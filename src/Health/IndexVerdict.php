<?php
/**
 * The specs index's Site Health test.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Health;

use Closure;
use CreativeBranding\SkateboardBuilder\Admin\Check\ReindexButton;
use CreativeBranding\SkateboardBuilder\Service\Health;
use CreativeBranding\SkateboardBuilder\Service\IndexJobs;
use CreativeBranding\SkateboardBuilder\Support\Options;
use CreativeBranding\SkateboardBuilder\Words\PlainNumber;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The specs index's test on Tools > Site Health: up to date, being rebuilt, stopped part way or failed, in the shop's
 * words. Split from `SiteHealth`, which registers it (the 1.10.0 audit's ALL-G-3).
 *
 * @phpstan-import-type Result from HealthResult
 *
 * @since 1.11.0
 */
final class IndexVerdict {

	/**
	 * Constructor.
	 *
	 * @since 1.11.0
	 *
	 * @param Closure(): Health $health Builds the verdicts, when the test runs.
	 */
	public function __construct( private Closure $health ) {}

	/**
	 * The test of the specs index.
	 *
	 * @since 1.11.0
	 *
	 * @return Result
	 */
	public function result(): array {
		$verdict = ( $this->health )()->index();
		$parts   = number_format_i18n( $verdict['parts'] );
		$open    = CheckLink::html();
		switch ( $verdict['code'] ) {
			case Health::INDEX_FAILED:
				$label = __( 'The skateboard builder\'s specs index was not rebuilt', 'creative-skateboard-builder' );
				/* translators: 1: the Catalogue check's button, Read every part again. 2: the log's source, creative-skateboard-builder. */
				$says = sprintf( __( 'Reading every part again stopped after five failures, so some parts are still indexed with what they held before. Start it again with "%1$s" on the Catalogue check. WooCommerce > Status > Logs has the reason, under %2$s.', 'creative-skateboard-builder' ), ReindexButton::label(), Options::LOG_SOURCE );
				break;
			case Health::INDEX_STALLED:
				$label = __( 'The skateboard builder\'s specs index stopped part way', 'creative-skateboard-builder' );
				/* translators: 1: a number of parts. 2: the Catalogue check's button, Read every part again. */
				$says = sprintf( _n( 'Reading every part again got as far as %1$s part and has no job waiting to go on. Start it again with "%2$s" on the Catalogue check.', 'Reading every part again got as far as %1$s parts and has no job waiting to go on. Start it again with "%2$s" on the Catalogue check.', $verdict['parts'], 'creative-skateboard-builder' ), $parts, ReindexButton::label() );
				break;
			case Health::INDEX_BUILDING:
				$label = __( 'The skateboard builder\'s specs index is being rebuilt', 'creative-skateboard-builder' );
				/* translators: 1: how many parts a batch reads, such as 100. 2: a number of parts. */
				$says = sprintf( __( 'Every part is being read again in the background, %1$s at a time: %2$s so far. Parts keep what they held until they are reached.', 'creative-skateboard-builder' ), PlainNumber::of( IndexJobs::BATCH ), $parts );
				$open = '';
				break;
			default:
				$label = __( 'The skateboard builder\'s specs index is up to date', 'creative-skateboard-builder' );
				$says  = __( 'The index holds each part\'s specs, and a part is read again in the background whenever it is saved.', 'creative-skateboard-builder' );
				$open  = '';
		}
		return HealthResult::of( SiteHealth::TEST_INDEX, $verdict['status'], $label, $says, $open );
	}
}
