<?php
/**
 * Site Health's test of the print file against ImageMagick's limits.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Health;

use Closure;
use CreativeBranding\SkateboardBuilder\Domain\Graphic\PrintLayout;
use CreativeBranding\SkateboardBuilder\Domain\Graphic\PrintLimit;
use CreativeBranding\SkateboardBuilder\Domain\Graphic\PrintLimits;
use CreativeBranding\SkateboardBuilder\Port\PrintImages;
use CreativeBranding\SkateboardBuilder\Port\PrintTerms;
use CreativeBranding\SkateboardBuilder\Service\Health;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Where ImageMagick makes the print file, the host's policy holds it: Debian 12 and Ubuntu 24.04 ship it held to
 * 16,000 pixels a side, and a full-size deck's file at 600 DPI is 19,650 tall. The job refuses such a file and the
 * order says so (D-3052); this test says it before an order does, of a full-size deck's file at the shop's resolution
 * and bleed (`PrintLimits::DECK`), with the limit it is past and what to ask the host. Nothing is said where GD makes
 * the file: its memory is `GraphicMemoryHealth`'s and the job's own note (D-2504). `GraphicHealth` adds it, so it is
 * built only when Site Health asks (the release audit's PERF-3).
 *
 * @since 1.10.0
 */
final class PrintHealth {

	/**
	 * The test's identifier.
	 *
	 * @since 1.10.0
	 */
	public const string TEST = 'cbuild_graphic_print';

	/**
	 * Constructor.
	 *
	 * @since 1.10.0
	 *
	 * @param Closure(): PrintImages $images   Makes the print file, and knows its library's limits.
	 * @param Closure(): PrintTerms  $printing The shop's printing settings.
	 */
	public function __construct( private Closure $images, private Closure $printing ) {}

	/**
	 * Add the test where ImageMagick makes the print file.
	 *
	 * @since 1.10.0
	 *
	 * @param mixed $tests Site Health's tests.
	 * @return mixed
	 */
	public function tests( mixed $tests ): mixed {
		if ( null === $this->limits() ) {
			return $tests;
		}
		return DirectTests::add( $tests, self::TEST, __( 'The skateboard builder\'s print files and ImageMagick\'s limits', 'creative-skateboard-builder' ), array( $this, 'limited' ) );
	}

	/**
	 * The test: good where a full-size deck's file is inside the limits, recommended where it is past one, naming it.
	 *
	 * @since 1.10.0
	 *
	 * @return array{label: string, status: string, badge: array{label: string, color: string}, description: string, actions: string, test: string}
	 */
	public function limited(): array {
		$settings = ( $this->printing )()->settings();
		$limits   = $this->limits();
		$sheet    = PrintLayout::sheet( PrintLimits::DECK[0], PrintLimits::DECK[1], $settings->dpi(), $settings->bleed() );
		$dpi      = number_format_i18n( $settings->dpi() );
		$width    = number_format_i18n( $sheet[0] );
		$height   = number_format_i18n( $sheet[1] );
		// The graphic fitted over the whole sheet, as a graphic made for the deck is.
		$past = $limits?->refuses( $sheet, $sheet );
		if ( null === $limits || null === $past ) {
			return HealthResult::of(
				self::TEST,
				Health::GOOD,
				__( 'Print files are inside ImageMagick\'s limits', 'creative-skateboard-builder' ),
				sprintf(
					/* translators: 1: the print resolution, such as 300. 2: the print file's width in pixels. 3: its height. */
					__( 'This site makes print files with ImageMagick. At the shop\'s %1$s DPI, a full-size deck\'s print file is %2$s by %3$s pixels, inside the limits the server sets for ImageMagick.', 'creative-skateboard-builder' ),
					$dpi,
					$width,
					$height
				),
				''
			);
		}
		return HealthResult::of(
			self::TEST,
			Health::RECOMMENDED,
			__( 'Print files at this resolution are past ImageMagick\'s limits', 'creative-skateboard-builder' ),
			PrintLimit::Side === $past
				? sprintf(
					/* translators: 1: the most pixels wide an image may be, such as 16,000. 2: the most pixels tall. 3: the print resolution, such as 600. 4: the print file's width in pixels. 5: its height. */
					__( 'This site makes print files with ImageMagick, which the server holds to images of %1$s by %2$s pixels. At the shop\'s %3$s DPI, a full-size deck\'s print file is %4$s by %5$s pixels, so it is not made, and the order\'s note says so.', 'creative-skateboard-builder' ),
					number_format_i18n( $limits->width ),
					number_format_i18n( $limits->height ),
					$dpi,
					$width,
					$height
				)
				: sprintf(
					/* translators: 1: the print resolution, such as 600. 2: the print file's width in pixels. 3: its height. */
					__( 'This site makes print files with ImageMagick, which the server holds to less memory and disk space than the file takes to draw. At the shop\'s %1$s DPI, a full-size deck\'s print file is %2$s by %3$s pixels, so it is not made, and the order\'s note says so.', 'creative-skateboard-builder' ),
					$dpi,
					$width,
					$height
				),
			PrintLimit::Side === $past
				? esc_html__( 'Lower the print resolution in the builder\'s settings, or ask your host to raise ImageMagick\'s width and height limits in its policy.xml.', 'creative-skateboard-builder' )
				: esc_html__( 'Lower the print resolution in the builder\'s settings, or ask your host to raise ImageMagick\'s memory and disk limits in its policy.xml.', 'creative-skateboard-builder' )
		);
	}

	/**
	 * ImageMagick's limits, where it makes the shop's print file; null where GD does.
	 */
	private function limits(): ?PrintLimits {
		return ( $this->images )()->limits( ( $this->printing )()->settings()->type() );
	}
}
