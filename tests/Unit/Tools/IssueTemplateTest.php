<?php
/**
 * The bug report's form names what the plugin shows.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Tools;

use PHPUnit\Framework\TestCase;

/**
 * The 1.9.0 audit's ALL-H4-9: the form sent a reporter to a "Skateboard builder" section of Site Health, which is
 * called "Creative Skateboard Builder", and its example said plugin 1.0.0.
 */
final class IssueTemplateTest extends TestCase {

	private const ROOT = __DIR__ . '/../../../';

	public function test_the_form_names_site_healths_section_as_the_plugin_labels_it(): void {
		self::assertSame( 1, preg_match( "/'label'\\s*=>\\s*__\\(\\s*'([^']+)'/", (string) file_get_contents( self::ROOT . 'src/Health/SiteInfo.php' ), $label ) );
		$form = (string) file_get_contents( self::ROOT . '.github/ISSUE_TEMPLATE/bug.yml' );
		self::assertStringContainsString( 'a "' . $label[1] . '" section', $form );
	}

	public function test_the_forms_example_names_no_release(): void {
		$form = (string) file_get_contents( self::ROOT . '.github/ISSUE_TEMPLATE/bug.yml' );
		self::assertSame( 0, preg_match( '/placeholder:.*\bPlugin \d/', $form ), 'an example release goes stale at the next one' );
	}
}
