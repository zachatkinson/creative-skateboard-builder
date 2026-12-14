<?php
/**
 * The printing's settings, in memory.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Support\Fakes;

use CreativeBranding\SkateboardBuilder\Domain\Graphic\PrintSettings;
use CreativeBranding\SkateboardBuilder\Port\PrintTerms;

/**
 * The settings as `cbuild_settings` would hold them.
 */
final class InMemoryPrintTerms implements PrintTerms {

	/**
	 * The settings, by key.
	 *
	 * @var array<string, mixed>
	 */
	public array $settings = array();

	public function settings(): PrintSettings {
		return PrintSettings::read( $this->settings );
	}

	public function save( PrintSettings $settings ): void {
		$this->settings = $settings->values + $this->settings;
	}
}
