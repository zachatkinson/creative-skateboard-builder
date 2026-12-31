<?php
/**
 * The plugin's section on Site Health's Info tab.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Health;

use Closure;
use CreativeBranding\SkateboardBuilder\Admin\Labels;
use CreativeBranding\SkateboardBuilder\Admin\Settings\Cards;
use CreativeBranding\SkateboardBuilder\Admin\Settings\Choices;
use CreativeBranding\SkateboardBuilder\Admin\Settings\SourceOrderWords;
use CreativeBranding\SkateboardBuilder\Admin\Settings\SwitchTermFields;
use CreativeBranding\SkateboardBuilder\Admin\Settings\Terms;
use CreativeBranding\SkateboardBuilder\Domain\Graphic\GraphicRetention;
use CreativeBranding\SkateboardBuilder\Domain\Graphic\PrintFloor;
use CreativeBranding\SkateboardBuilder\Domain\Graphic\PrintSettings;
use CreativeBranding\SkateboardBuilder\Domain\Graphic\SpaceMargin;
use CreativeBranding\SkateboardBuilder\Domain\Graphic\UploadLimits;
use CreativeBranding\SkateboardBuilder\Domain\Kit\BuildTerms;
use CreativeBranding\SkateboardBuilder\Domain\Kit\ShopSwitches;
use CreativeBranding\SkateboardBuilder\Port\MigrationStore;
use CreativeBranding\SkateboardBuilder\Port\ShopSettings;
use CreativeBranding\SkateboardBuilder\Service\Health;
use CreativeBranding\SkateboardBuilder\Service\SettingsFields;
use CreativeBranding\SkateboardBuilder\Service\ShopRoute;
use CreativeBranding\SkateboardBuilder\Support\Cast;
use CreativeBranding\SkateboardBuilder\Support\MyBuildsAddress;
use CreativeBranding\SkateboardBuilder\Support\Options;
use CreativeBranding\SkateboardBuilder\Words\Listed;
use CreativeBranding\SkateboardBuilder\Words\PlainNumber;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Lists the plugin on Site Health's Info tab: its version and its database's, the shop's settings (from 1.9.0 the
 * graphics' and My builds' address too), the specs index and the failed background jobs. Nothing here is about a person (the cohesion review's C-96, D-1234).
 *
 * @since 1.7.0 From `SiteHealth` (0.3.0).
 */
final class SiteInfo {

	/**
	 * Constructor.
	 *
	 * @since 1.7.0
	 *
	 * @param Closure(): Health         $health     Builds the index's and the jobs' state.
	 * @param Closure(): ShopSettings   $settings   Builds the settings.
	 * @param Closure(): MigrationStore $migrations Builds the schema's version.
	 */
	public function __construct( private Closure $health, private Closure $settings, private Closure $migrations ) {}

	/**
	 * Add the plugin's section to the Info tab.
	 *
	 * @since 1.7.0 From `SiteHealth` (0.3.0).
	 *
	 * @param mixed $info The sections.
	 * @return mixed
	 */
	public function info( mixed $info ): mixed {
		if ( ! is_array( $info ) ) {
			return $info;
		}
		// The Settings tab's terms, built once for the three lists that label by them (the 1.14.0 audit's ADM-409).
		$words                       = Terms::described();
		$info[ SiteHealth::SECTION ] = array(
			'label'  => __( 'Creative Skateboard Builder', 'creative-skateboard-builder' ),
			'fields' => array(
				'version' => array(
					'label' => __( 'Version', 'creative-skateboard-builder' ),
					'value' => CBUILD_VERSION,
				),
				'schema'  => array(
					'label' => __( 'Database version', 'creative-skateboard-builder' ),
					'value' => ( $this->migrations )()->schemaVersion(),
				),
			) + $this->settingsInfo( $words ) + self::graphicsInfo( $words ) + self::printInfo( $words ) + $this->stateInfo(),
		);
		return $info;
	}

	/**
	 * The graphics' eight settings as they are saved, and My builds' address (audit UPD-10, D-2279). Read from the
	 * option, as the class shipped in 1.7.0 takes no new collaborator (D-1351).
	 *
	 * @param array<string, array{label: string, type: string, note: string, help: string, options?: array<array-key, string>, max?: int, min?: int, most?: int, mode?: string, unit?: string, placeholder?: string}> $words The Settings tab's terms.
	 * @return array<string, array{label: string, value: int|string}>
	 */
	private static function graphicsInfo( array $words ): array {
		$saved     = get_option( Options::SETTINGS, array() );
		$limits    = UploadLimits::read( $saved );
		$retention = GraphicRetention::read( $saved );
		// Each by the settings card's own label, where the card's has no unit to add (the 1.11.0 audit's ALL-F-6, D-3418).
		$values = array(
			UploadLimits::BYTES_KEY         => array( __( 'Largest upload (MB)', 'creative-skateboard-builder' ), intdiv( $limits->bytes, UploadLimits::MEGABYTE ) ),
			UploadLimits::PIXELS_KEY        => array( __( 'Most pixels (megapixels)', 'creative-skateboard-builder' ), intdiv( $limits->pixels, UploadLimits::MEGAPIXEL ) ),
			UploadLimits::COUNT_KEY         => array( $words[ UploadLimits::COUNT_KEY ]['label'], $limits->count ),
			UploadLimits::HOURLY_KEY        => array( $words[ UploadLimits::HOURLY_KEY ]['label'], $limits->hourly ),
			UploadLimits::SITE_KEY          => array( $words[ UploadLimits::SITE_KEY ]['label'], $limits->site ),
			GraphicRetention::UNORDERED_KEY => array( $words[ GraphicRetention::UNORDERED_KEY ]['label'], $retention->unorderedDays ),
			GraphicRetention::ORDERED_KEY   => array( $words[ GraphicRetention::ORDERED_KEY ]['label'], $retention->orderedDays ),
			SpaceMargin::KEY                => array( __( 'Free space to keep (MB)', 'creative-skateboard-builder' ), intdiv( SpaceMargin::read( $saved )->margin, UploadLimits::MEGABYTE ) ),
			'myBuilds'                      => array( __( 'My builds endpoint', 'creative-skateboard-builder' ), MyBuildsAddress::slug() ),
		);
		return array_map(
			static fn( array $field ): array => array(
				'label' => $field[0],
				'value' => $field[1],
			),
			$values
		);
	}

	/**
	 * The printing's six settings and the shop's defaults for the kits' features, as they are saved (ALL-G-5, D-2929,
	 * after D-2279): a choice in the settings card's own words, with what is stored as the value that is copied.
	 *
	 * @param array<string, array{label: string, type: string, note: string, help: string, options?: array<array-key, string>, max?: int, min?: int, most?: int, mode?: string, unit?: string, placeholder?: string}> $words The Settings tab's terms.
	 * @return array<string, array{label: string, value: int|string, debug?: string}>
	 */
	private static function printInfo( array $words ): array {
		$saved    = get_option( Options::SETTINGS, array() );
		$print    = PrintSettings::read( $saved );
		$switches = ShopSwitches::read( $saved );
		$chosen   = static function ( string $key ) use ( $print, $words ): array {
			$stored = (string) $print->values[ $key ];
			return array(
				'label' => $words[ $key ]['label'],
				'value' => $words[ $key ]['options'][ $stored ] ?? $stored,
				'debug' => $stored,
			);
		};
		return array(
			PrintSettings::DPI_KEY     => array(
				'label' => __( 'Print resolution (DPI)', 'creative-skateboard-builder' ),
				'value' => $print->dpi(),
			),
			// From 1.11.0 the floor, under the print file's resolution as the card holds it (#323, D-3182).
			PrintFloor::KEY            => array(
				'label' => $words[ PrintFloor::KEY ]['label'],
				'value' => PrintFloor::of( $print ),
			),
			PrintSettings::LEAD_KEY    => array(
				'label' => $words[ PrintSettings::LEAD_KEY ]['label'],
				'value' => $print->leadDays(),
			),
			PrintSettings::WHITE_KEY   => $chosen( PrintSettings::WHITE_KEY ),
			PrintSettings::TYPE_KEY    => $chosen( PrintSettings::TYPE_KEY ),
			PrintSettings::BLEED_KEY   => array(
				'label' => __( 'Print bleed (in)', 'creative-skateboard-builder' ),
				'value' => (string) $print->values[ PrintSettings::BLEED_KEY ],
			),
			// How many, not the words: the tab is copied into support requests.
			PrintSettings::REASONS_KEY => array(
				'label' => __( 'Reasons to refuse a graphic, the shop\'s own', 'creative-skateboard-builder' ),
				'value' => count( $print->reasons() ),
			),
			ShopSwitches::SETTING      => array(
				'label' => Cards::all()[ SwitchTermFields::CARD ]['title'],
				'value' => SwitchTermFields::summary( SwitchTermFields::shown( $switches ) ),
				'debug' => (string) wp_json_encode( $switches->toArray() ),
			),
		);
	}

	/**
	 * The shop's settings, as the Info tab lists them.
	 *
	 * @param array<string, array{label: string, type: string, note: string, help: string, options?: array<array-key, string>, max?: int, min?: int, most?: int, mode?: string, unit?: string, placeholder?: string}> $words The Settings tab's terms.
	 * @return array<string, array{label: string, value: mixed, debug?: mixed}>
	 */
	private function settingsInfo( array $words ): array {
		$settings = ( $this->settings )();
		$order    = array();
		foreach ( $settings->sourceOrder()->origins as $origin ) {
			$order[] = Labels::source( $origin );
		}
		$terms   = $settings->terms();
		$written = $terms->toArray();
		$route   = ShopRoute::of( $settings );
		// Each term's label is the Settings tab's own (the 1.11.0 release audit's D-2, D-3562), as `$words` gives it.
		return array(
			'order'                     => array(
				'label' => SourceOrderWords::label(),
				'value' => Listed::of( $order ),
				'debug' => implode( ', ', array_column( $settings->sourceOrder()->origins, 'value' ) ),
			),
			'mapping'                   => array(
				'label' => __( 'Attributes mapped to specs', 'creative-skateboard-builder' ),
				'value' => count( $settings->attributeMapping() ),
			),
			SettingsFields::DISCOUNT    => array(
				'label' => $words[ SettingsFields::DISCOUNT ]['label'],
				'value' => self::percent( Cast::str( $written[ BuildTerms::DISCOUNT ] ) ),
				'debug' => Cast::str( $written[ BuildTerms::DISCOUNT ] ),
			),
			SettingsFields::COUPONS     => array(
				'label' => $words[ SettingsFields::COUPONS ]['label'],
				'value' => Choices::coupons()[ $terms->fixedCoupons ] ?? $terms->fixedCoupons,
				'debug' => $terms->fixedCoupons,
			),
			SettingsFields::RATE        => array(
				'label' => $words[ SettingsFields::RATE ]['label'],
				'value' => PlainNumber::of( $route->rateLimit ),
				'debug' => $route->rateLimit,
			),
			// A header's name, never an address.
			'proxy'                     => array(
				'label' => $words[ SettingsFields::HEADER ]['label'],
				'value' => '' === $route->proxyHeader ? __( 'None', 'creative-skateboard-builder' ) : $route->proxyHeader,
				'debug' => $route->proxyHeader,
			),
			'assembly'                  => array(
				'label' => __( 'A new kit starts with assembly chosen', 'creative-skateboard-builder' ),
				'value' => true === ( $terms->assembly['default_on'] ?? false ) ? __( 'Yes', 'creative-skateboard-builder' ) : __( 'No', 'creative-skateboard-builder' ),
				'debug' => true === ( $terms->assembly['default_on'] ?? false ),
			),
			// The order each step lists its parts in, which 1.5.0 added and the tab left out (D-2929).
			SettingsFields::RECOMMENDED => array(
				'label' => $words[ SettingsFields::RECOMMENDED ]['label'],
				'value' => Choices::orders()[ $terms->recommendedOrder ] ?? $terms->recommendedOrder,
				'debug' => $terms->recommendedOrder,
			),
		);
	}

	/**
	 * The build discount as the shop's language writes a number, with the decimals it was written with: `7.5` is
	 * "7,5" in French. The label already says it is a percent (the 1.15.0 audit's U-3).
	 *
	 * @param string $written The discount as the settings write it, a percentage with a point.
	 */
	private static function percent( string $written ): string {
		$point = strpos( $written, '.' );
		return PlainNumber::of( (float) $written, false === $point ? 0 : strlen( $written ) - $point - 1 );
	}

	/**
	 * The specs index and the background jobs, as the Info tab lists them.
	 *
	 * @return array<string, array{label: string, value: mixed, debug?: mixed}>
	 */
	private function stateInfo(): array {
		$index = ( $this->health )()->index();
		$jobs  = ( $this->health )()->jobs();
		return array(
			'index'      => array(
				'label' => __( 'Specs index', 'creative-skateboard-builder' ),
				'value' => Labels::index( $index['code'] ),
				'debug' => $index['code'],
			),
			'failedJobs' => array(
				'label' => __( 'Failed background jobs', 'creative-skateboard-builder' ),
				'value' => $jobs['failed'],
			),
		);
	}
}
