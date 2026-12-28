<?php
/**
 * The width guide's view where none is shown.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Support;

use CreativeBranding\SkateboardBuilder\Front\BuilderView\WidthHelpView;

/**
 * A guide not shown has no words either, from 1.2.0 (#114): the shape the review's step and a kit that hides its guide
 * both answer with, said once.
 */
final class NoWidthGuide {

	/**
	 * The guide, not shown.
	 *
	 * @return array<string, mixed>
	 */
	public static function view(): array {
		return array(
			'open'    => false,
			'shown'   => false,
			// From 1.13.0 its closed summary is a link to it open, gone with it (D-4000).
			'ask'     => array(
				'shown' => false,
				'url'   => '',
			),
			'summary' => '',
			// From 1.14.0 the sizing chart's heading and Close, gone with it (#420, D-4124).
			'heading' => '',
			'close'   => array(
				'text' => '',
				'url'  => '',
			),
			'caption' => '',
			'shoe'    => '',
			'width'   => '',
			'rows'    => array(),
			// From 1.13.0 "Help me pick a width" is in the guide, and goes with it (#381, D-3885).
			'help'    => WidthHelpView::none(),
		);
	}
}
