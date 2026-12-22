<?php
/**
 * A page holding a kit's Builder block.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Support;

/**
 * One way to make a published page with a kit's Builder block: it was made five ways (the 1.13.0 audit's T1-13).
 */
trait BuilderPages {

	/**
	 * A published page holding a kit's Builder block.
	 *
	 * @param int                  $kit  The kit.
	 * @param array<string, mixed> $more The page's other fields, its content and title among them.
	 */
	protected function builderPage( int $kit, array $more = array() ): int {
		return self::factory()->post->create(
			$more + array(
				'post_type'    => 'page',
				'post_status'  => 'publish',
				'post_title'   => 'Build a board ' . $kit,
				'post_content' => '<!-- wp:creative-skateboard-builder/builder {"kit":' . $kit . '} /-->',
			)
		);
	}
}
