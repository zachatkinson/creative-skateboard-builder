<?php
/**
 * The page's own title, read while the builder's hook stands aside.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Front;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The title a page has without the builder's step, its SEO plugin's or WordPress's own (D-149). While it is read the
 * builder's own `pre_get_document_title` hook asks `asking()` and leaves the title alone. One object, shared through
 * the container by the page's hooks and the builder's renderer, holds that as its own state, where `PageTitle` held
 * it in a static (the 1.6.0 audit's S3-32, D-1799).
 *
 * @since 1.7.0
 */
final class OwnTitle {

	/**
	 * Whether the page's own title is being read.
	 *
	 * @var bool
	 */
	private bool $asking = false;

	/**
	 * Whether the page's own title is being read, so the builder's hook leaves it alone.
	 *
	 * @since 1.7.0
	 */
	public function asking(): bool {
		return $this->asking;
	}

	/**
	 * The page's own title, as plain text.
	 *
	 * @since 1.7.0
	 */
	public function read(): string {
		$this->asking = true;
		try {
			$title = wp_get_document_title();
		} finally {
			$this->asking = false;
		}
		return html_entity_decode( wp_strip_all_tags( $title ), ENT_QUOTES | ENT_HTML5, 'UTF-8' );
	}
}
