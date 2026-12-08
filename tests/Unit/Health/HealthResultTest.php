<?php
/**
 * The plugin's Site Health results' one shape.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Health;

use CreativeBranding\SkateboardBuilder\Health\HealthResult;
use PHPUnit\Framework\TestCase;

/**
 * COH-B4-9 (D-2283): `SiteHealth` and `GraphicMemoryHealth` build their results here.
 */
final class HealthResultTest extends TestCase {

	public function test_the_badge_is_coloured_by_the_status_and_the_words_are_paragraphs(): void {
		self::assertSame(
			array(
				'label'       => 'Heading',
				'status'      => 'critical',
				'badge'       => array(
					'label' => 'Skateboard builder',
					'color' => 'red',
				),
				'description' => '<p>A &lt;b&gt; said plainly.</p>',
				'actions'     => '<p><a href="x">Go</a></p>',
				'test'        => 'cbuild_x',
			),
			HealthResult::of( 'cbuild_x', 'critical', 'Heading', 'A <b> said plainly.', '<a href="x">Go</a>' )
		);
		self::assertSame( 'blue', HealthResult::of( 't', 'good', 'l', 's', '' )['badge']['color'] );
		self::assertSame( 'orange', HealthResult::of( 't', 'recommended', 'l', 's', '' )['badge']['color'] );
		self::assertSame( '', HealthResult::of( 't', 'good', 'l', 's', '' )['actions'], 'no empty paragraph' );
	}
}
