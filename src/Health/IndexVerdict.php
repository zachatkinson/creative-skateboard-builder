<?php
/**
 * The specs index's Site Health test.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Health;

use Closure;
use CreativeBranding\SkateboardBuilder\Service\Health;
use CreativeBranding\SkateboardBuilder\Service\IndexJobs;
use CreativeBranding\SkateboardBuilder\Words\PlainNumber;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The specs index's test on Tools > Site Health: up to date, being rebuilt, stopped part way or failed, in the shop's
 * words. Split from `SiteHealth`, which registers it (the 1.10.0 audit's ALL-G-3).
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
	 * @return array{label: string, status: string, badge: array{label: string, color: string}, description: string, actions: string, test: string}
	 */
	public function result(): array {
		$verdict  = ( $this->health )()->index();
		$parts    = number_format_i18n( $verdict['parts'] );
		$settings = CheckLink::html();
		switch ( $verdict['code'] ) {
			case Health::INDEX_FAILED:
				$label = __( 'The skateboard builder\'s specs index was not rebuilt', 'creative-skateboard-builder' );
				$says  = __( 'Reading every part again stopped after five failures, so some parts are still indexed with what they held before. Start it again with "Read every part again" on the Catalogue check. WooCommerce > Status > Logs has the reason, under creative-skateboard-builder.', 'creative-skateboard-builder' );
				break;
			case Health::INDEX_STALLED:
				$label = __( 'The skateboard builder\'s specs index stopped part way', 'creative-skateboard-builder' );
				/* translators: %s: a number of parts. */
				$says = sprintf( _n( 'Reading every part again got as far as %s part and has no job waiting to go on. Start it again with "Read every part again" on the Catalogue check.', 'Reading every part again got as far as %s parts and has no job waiting to go on. Start it again with "Read every part again" on the Catalogue check.', $verdict['parts'], 'creative-skateboard-builder' ), $parts );
				break;
			case Health::INDEX_BUILDING:
				$label = __( 'The skateboard builder\'s specs index is being rebuilt', 'creative-skateboard-builder' );
				/* translators: 1: how many parts a batch reads, such as 100. 2: a number of parts. */
				$says     = sprintf( __( 'Every part is being read again in the background, %1$s at a time: %2$s so far. Parts keep what they held until they are reached.', 'creative-skateboard-builder' ), PlainNumber::of( IndexJobs::BATCH ), $parts );
				$settings = '';
				break;
			default:
				$label    = __( 'The skateboard builder\'s specs index is up to date', 'creative-skateboard-builder' );
				$says     = __( 'The index holds each part\'s specs, and a part is read again in the background whenever it is saved.', 'creative-skateboard-builder' );
				$settings = '';
		}
		return HealthResult::of( SiteHealth::TEST_INDEX, $verdict['status'], $label, $says, $settings );
	}
}
