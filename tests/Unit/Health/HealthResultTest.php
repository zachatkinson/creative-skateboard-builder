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

	/**
	 * I18N-4 (the 1.12.0 release audit, D-3742): WordPress draws a result's heading with `{{ data.label }}`, which shows
	 * the `&nbsp;` of a French thousands separator as written. Every test's heading comes through here.
	 */
	public function test_a_heading_made_with_a_french_number_has_its_no_break_space(): void {
		$GLOBALS['cbuild_test_thousands'] = '&nbsp;';
		try {
			$label = sprintf( 'Found %s parts', number_format_i18n( 1240 ) );
			self::assertSame( "Found 1\u{A0}240 parts", HealthResult::of( 't', 'good', $label, 's', '' )['label'] );
		} finally {
			unset( $GLOBALS['cbuild_test_thousands'] );
		}
	}
}
