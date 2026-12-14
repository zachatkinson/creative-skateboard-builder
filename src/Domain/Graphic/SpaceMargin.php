<?php
/**
 * The free space a graphic or a print file must leave on the disk.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Domain\Graphic;

/**
 * The shop's margin, `graphic_space_margin` in MB, read with the other graphic settings (D-2493, D-2546). A file is
 * written only where the disk keeps the margin free after it; where the free space can't be read, as where a host
 * disables `disk_free_space()`, nothing is refused, as WordPress's own check for updates refuses nothing then.
 *
 * The print file's job asks `fits()` with the most bytes a print file may take, `PrintFile::most()`, before it draws,
 * and says a refusal in an order note (D-2550); the upload asks it with the shop's byte limit.
 *
 * @since 1.10.0
 */
final readonly class SpaceMargin {

	/**
	 * The setting's key in `cbuild_settings`.
	 *
	 * @since 1.10.0
	 */
	public const string KEY = 'graphic_space_margin';

	/**
	 * Its least: WordPress's own critical line for updates, 20 MB (`wp-admin/includes/class-wp-site-health.php:1873`).
	 *
	 * @since 1.10.0
	 */
	public const int LEAST = 20;

	/**
	 * Its most, 50,000 MB.
	 *
	 * @since 1.10.0
	 */
	public const int MOST = 50000;

	/**
	 * Its default: WordPress's low line for updates, 100 MB (`:1880`), and room for eight of the largest graphics the
	 * settings allow, 50 MB each (D-2546).
	 *
	 * @since 1.10.0
	 */
	public const int DEFAULT = 500;

	/**
	 * Constructor.
	 *
	 * @param int $margin The bytes to keep free.
	 */
	private function __construct( public int $margin ) {}

	/**
	 * From the stored settings.
	 *
	 * @since 1.10.0
	 *
	 * @param mixed $stored The settings, by key.
	 */
	public static function read( mixed $stored ): self {
		return self::of( GraphicSettings::read( $stored ) );
	}

	/**
	 * From the graphic settings as read.
	 *
	 * @since 1.10.0
	 *
	 * @param GraphicSettings $settings The settings.
	 */
	public static function of( GraphicSettings $settings ): self {
		// GraphicSettings::read() gives every key in RANGES its value, this one among them.
		return new self( $settings->values[ self::KEY ] * UploadLimits::MEGABYTE );
	}

	/**
	 * Whether a file of these bytes leaves the margin free: always, where the free space is not known.
	 *
	 * @since 1.10.0
	 *
	 * @param int|null $free  The disk's free bytes, or null where they can't be read.
	 * @param int      $bytes The most the file may take.
	 */
	public function fits( ?int $free, int $bytes ): bool {
		return null === $free || $free - $bytes >= $this->margin;
	}

	/**
	 * What Site Health says of the free space: critical wherever a file of the most bytes the shop takes does not
	 * fit, which is when an upload is refused, so the two never disagree (the 1.10.0 audit's DOCS-9, D-2928); low
	 * under twice the margin.
	 *
	 * @since 1.10.0
	 *
	 * @param int|null $free  The disk's free bytes, or null where they can't be read.
	 * @param int      $bytes The most a shopper's file may take.
	 */
	public function state( ?int $free, int $bytes ): SpaceState {
		return match ( true ) {
			null === $free                => SpaceState::Unknown,
			! $this->fits( $free, $bytes ) => SpaceState::Critical,
			$free < 2 * $this->margin     => SpaceState::Low,
			default                       => SpaceState::Good,
		};
	}
}
