<?php
/**
 * The Catalogue check's Site Health test.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Health;

use Closure;
use CreativeBranding\SkateboardBuilder\Service\CatalogueCheck;
use CreativeBranding\SkateboardBuilder\Service\Health;
use CreativeBranding\SkateboardBuilder\Words\ListWords;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The Catalogue check's test on Tools > Site Health: what keeps a part out of the builder, counted, and the parts with
 * no layer image (D-211). Split from `SiteHealth`, which registers it (the 1.10.0 audit's ALL-G-3).
 *
 * @since 1.11.0
 */
final class CatalogueVerdict {

	/**
	 * Constructor.
	 *
	 * @since 1.11.0
	 *
	 * @param Closure(): CatalogueCheck $check Builds the Catalogue check, when the test runs.
	 */
	public function __construct( private Closure $check ) {}

	/**
	 * The test of the Catalogue check: what keeps a part out of the builder, counted. The findings themselves are on
	 * the check's own screen.
	 *
	 * @since 1.11.0
	 *
	 * @return array{label: string, status: string, badge: array{label: string, color: string}, description: string, actions: string, test: string}
	 */
	public function result(): array {
		// It counts no shared cards, so it doesn't work them out (the auditor's 1.0.0 minor 11).
		$verdict = Health::catalogue( ( $this->check )()->withoutLooks()->run() );
		$open    = CheckLink::html();
		// Parts with no layer image stay in the builder, so they are counted in a sentence of their own (D-211).
		$layers = '';
		if ( $verdict['layers'] > 0 ) {
			/* translators: %s: a number of parts. */
			$layers = sprintf( _n( '%s part the picture draws has no layer image. It is still offered, and the picture shows its labelled photo beside the board until one is chosen on its product page.', '%s parts the picture draws have no layer image. Each is still offered, and the picture shows its labelled photo beside the board until one is chosen on its product page.', $verdict['layers'], 'creative-skateboard-builder' ), number_format_i18n( $verdict['layers'] ) );
		}
		if ( Health::CHECK_LAYERS === $verdict['code'] ) {
			/* translators: %s: a number of parts. */
			$label = sprintf( _n( 'The skateboard builder\'s Catalogue check found %s part with no layer image', 'The skateboard builder\'s Catalogue check found %s parts with no layer image', $verdict['layers'], 'creative-skateboard-builder' ), number_format_i18n( $verdict['layers'] ) );
			return HealthResult::of( SiteHealth::TEST_CATALOGUE, $verdict['status'], $label, ListWords::sentences( $layers, __( 'Nothing it found keeps a part out of the builder.', 'creative-skateboard-builder' ) ), $open );
		}
		if ( Health::CHECK_FOUND !== $verdict['code'] ) {
			return HealthResult::of( SiteHealth::TEST_CATALOGUE, $verdict['status'], __( 'The skateboard builder\'s Catalogue check found nothing to fix', 'creative-skateboard-builder' ), __( 'The check reads every part and lists sources that disagree and values that cannot be read. It found none.', 'creative-skateboard-builder' ), '' );
		}
		/* translators: %s: a number of findings. */
		$label = sprintf( _n( 'The skateboard builder\'s Catalogue check found %s thing to fix', 'The skateboard builder\'s Catalogue check found %s things to fix', $verdict['findings'], 'creative-skateboard-builder' ), number_format_i18n( $verdict['findings'] ) );
		/* translators: %s: a number of parts. */
		$says = sprintf( _n( 'What it found is in %s part. Until it is fixed, a part may be left out of the builder or offered by the wrong figure. The check lists each finding with a link to where it is fixed.', 'What it found is in %s parts. Until it is fixed, a part may be left out of the builder or offered by the wrong figure. The check lists each finding with a link to where it is fixed.', $verdict['parts'], 'creative-skateboard-builder' ), number_format_i18n( $verdict['parts'] ) );
		return HealthResult::of( SiteHealth::TEST_CATALOGUE, $verdict['status'], $label, '' === $layers ? $says : ListWords::sentences( $says, $layers ), $open );
	}
}
