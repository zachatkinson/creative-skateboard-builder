<?php
/**
 * The page's title on a builder's page.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Front;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Spec, Keyboard and screen readers: "The page title and the heading both say the step", and "Error:" first when an
 * error summary is shown (the view's `title` says both). The step is put before the title the page has anyway, its
 * SEO plugin's or WordPress's own, through one translatable pattern; the store puts each later step in the same place
 * (D-149).
 *
 * @since 0.6.0
 */
final class PageTitle {

	/**
	 * Whether the builder's hook should leave the title alone because the page's own is being asked for: never, from
	 * 1.16.0. `base()`, the one thing that set it, went in 1.16.0, as 1.15.0 calls it on no `PageTitle` (D-4281);
	 * `OwnTitle` holds this as its own state from 1.7.0 (the 1.6.0 audit's S3-32, D-1799).
	 *
	 * @since 0.6.0
	 * @api 1.15.0's `StepTitle` calls it statically (`tests/Fixtures/previous-release/reaches.json`), and a request that
	 *      began on 1.15.0 may run that code on this class (D-208, D-1352). It goes in 1.17.0 if 1.16.0's code no longer
	 *      reaches it (D-3686).
	 * @deprecated 1.16.0 Nothing replaces it: `OwnTitle::asking()` says it of the page's own title.
	 */
	public static function asking(): bool {
		return false;
	}

	/**
	 * What goes before and after the step in the page's title, as plain text.
	 *
	 * @since 0.6.0
	 *
	 * @param string $base The page's own title.
	 * @return array{before: string, after: string}
	 */
	public static function around( string $base ): array {
		$mark = "\u{E000}";
		/* translators: 1: the builder's step, such as "Step 2 of 7: Trucks". 2: the page's own title, such as "Build a complete - The shop". */
		$title = sprintf( __( '%1$s - %2$s', 'creative-skateboard-builder' ), $mark, $base );
		$parts = explode( $mark, $title, 2 );
		return array(
			'before' => $parts[0],
			'after'  => $parts[1] ?? '',
		);
	}
}
