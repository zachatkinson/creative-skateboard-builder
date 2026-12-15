<?php
/**
 * A part's photo read once for the 3D view, and what it gave kept.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Adapter;

use Closure;
use CreativeBranding\SkateboardBuilder\Domain\Time\Day;
use CreativeBranding\SkateboardBuilder\Port\Logger;
use CreativeBranding\SkateboardBuilder\Support\Options;
use CreativeBranding\SkateboardBuilder\Support\PhotoReaders;
use CreativeBranding\SkateboardBuilder\Support\Primed;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The one way a part's photo is read for the 3D view (COH-1, D-2012): a wheel's face (`PhotoFaces`), a pack's split
 * (`WpWheelPacks`) and a part's colour (`WpPartColours`) each give a reader, and this finds the file, holds the pixel
 * cap, keeps the answer and logs a refusal once.
 *
 * - The file is the photo's `medium` size where WordPress made it, else the photo (`PhotoGrid::path()`). A photo with
 *   no readable file, missing or offloaded, is refused as `missing`, kept for the hour and logged once (PERF-3).
 * - A file whose header gives no size, or more pixels than the cap, is refused before it is decoded and logged once;
 *   so is one no library reads.
 * - A photo with no file is looked for again each hour and logged once in the 30 days an answer is kept (ALL-E6,
 *   D-3026).
 * - The answer is kept for 30 days by the photo's ID with the file and its time, so a photo written over in place, or
 *   edited in the Media Library, which keeps its file under a new name, is read again. It is also kept for the hour
 *   with the photo's address, read without asking for the photo's post or meta, so an answer reads it in one query
 *   (PERF-6, D-1778). Each is kept with its reader's version (`PhotoReaders`), and one an older reader
 *   kept is read again, so a reader's fix reaches a shop's photos with the update (#259, D-2191).
 * - The index job a save queues asks first (`PartPhotos`), so a shopper's request reads only what is kept. One whose
 *   answer has lapsed or been evicted is read once, in the request, and kept again: drawing it plain until the next
 *   save would leave a part plain for as long as the photo goes unsaved.
 *
 * @since 1.8.0
 */
final class PhotoReading {

	/**
	 * Why a photo gave nothing: it has no readable file, missing or offloaded (PERF-3).
	 *
	 * @since 1.8.0
	 */
	public const string MISSING = 'missing';

	/**
	 * How long an answer is kept: a month, past which it is read again.
	 */
	private const int KEEP = 30 * Day::SECONDS;

	/**
	 * How long an answer is kept with the photo's address, read without its post: an hour.
	 */
	private const int SEEN = 3600;

	/**
	 * What each refusal before the reader is logged as.
	 */
	private const array SAID = array(
		self::MISSING            => 'A part photo was not read for the 3D view: it has no file this site can read.',
		WpWheelFaces::TOO_LARGE  => 'A part photo was not read for the 3D view: it holds more pixels than the cap.',
		WpWheelFaces::UNSIZED    => 'A part photo was not read for the 3D view: its size is not known, so the cap can\'t be held.',
		WpWheelFaces::UNREADABLE => 'A part photo could not be read for the 3D view.',
	);

	/**
	 * Constructor.
	 *
	 * @since 1.8.0
	 *
	 * @param list<string> $libraries `gd`, `imagick`: the tests pass one to read with it alone.
	 * @param Logger|null  $logger    Where a photo refused is logged, once.
	 * @param int          $most      The most pixels a file read may hold: the tests pass a smaller cap.
	 */
	public function __construct( private array $libraries = WpLayerFile::LIBRARIES, private ?Logger $logger = null, private int $most = PixelCap::MOST ) {}

	/**
	 * A photo's answer, as the reader gave it or why there is none (`refused`), with the photo's address; null where
	 * there is no photo.
	 *
	 * @since 1.8.0
	 *
	 * @param string                                                                                                             $kind       What is read, the start of the kept answer's name: `wheel_face_`, `pack_split_` or `part_colour_`.
	 * @param int                                                                                                                $attachment The photo's attachment ID, or 0 for none.
	 * @param Closure(int, int, Closure(positive-int, positive-int): (list<list<array{int, int, int, int}>>|null)): array<mixed> $reader     Given the photo's listed width and height and a sampler, gives the answer to keep.
	 * @return array{url: string|null, answer: array<mixed>}|null
	 */
	public function read( string $kind, int $attachment, Closure $reader ): ?array {
		if ( $attachment <= 0 ) {
			return null;
		}
		$version = PhotoReaders::version( $kind );
		$seen    = self::seen( self::seenKey( $kind, $attachment ), $version );
		if ( null !== $seen ) {
			return $seen;
		}
		$file = PhotoGrid::path( $attachment );
		if ( null === $file ) {
			$read = array(
				'url'    => null,
				'answer' => $this->missing( $kind, $attachment, $version ),
			);
			set_transient(
				self::seenKey( $kind, $attachment ),
				array(
					'file'   => null,
					'reader' => $version,
				) + $read,
				self::SEEN
			);
			return $read;
		}
		$at     = (int) filemtime( $file );
		$key    = self::keptKey( $kind, $attachment );
		$kept   = get_transient( $key );
		$answer = is_array( $kept ) && ( $kept['file'] ?? null ) === $file && ( $kept['at'] ?? null ) === $at && ( $kept['reader'] ?? 1 ) === $version && is_array( $kept['answer'] ?? null ) ? $kept['answer'] : null;
		if ( null === $answer ) {
			$answer = $this->decoded( $kind, $attachment, $file, $reader );
			set_transient(
				$key,
				array(
					'file'   => $file,
					'at'     => $at,
					'reader' => $version,
					'answer' => $answer,
				),
				self::KEEP
			);
		}
		$url  = wp_get_attachment_image_url( $attachment, 'medium_large' );
		$read = array(
			'url'    => false === $url ? null : $url,
			'answer' => $answer,
		);
		set_transient(
			self::seenKey( $kind, $attachment ),
			array(
				'file'   => $file,
				'at'     => $at,
				'reader' => $version,
			) + $read,
			self::SEEN
		);
		return $read;
	}

	/**
	 * Read what is kept for these photos in one query, before each is asked for: the scene reads several photos in
	 * one answer, and each kept answer would otherwise be a query of its own on a site with no persistent object cache
	 * (the 1.8.0 release audit's PERF-1, D-2038).
	 *
	 * With one, the transients are not in the options table, and a photo whose answer the cache no longer holds, emptied or evicted, has its post and meta read by
	 * `read()`: those are read here for all such photos together, in two queries, not two a photo (D-2070).
	 *
	 * @since 1.8.0
	 *
	 * @param string    $kind        What is read, as `read()` takes it.
	 * @param list<int> $attachments The photos' attachment IDs; 0 for none.
	 */
	public static function prime( string $kind, array $attachments ): void {
		$attachments = array_filter( $attachments, static fn( int $attachment ): bool => $attachment > 0 );
		if ( array() === $attachments ) {
			return;
		}
		if ( wp_using_ext_object_cache() ) {
			$version = PhotoReaders::version( $kind );
			$unseen  = array_values( array_filter( $attachments, static fn( int $attachment ): bool => null === self::seen( self::seenKey( $kind, $attachment ), $version ) ) );
			if ( array() !== $unseen ) {
				Primed::posts( $unseen, false, true );
			}
			return;
		}
		$names = array();
		foreach ( $attachments as $attachment ) {
			$name    = self::seenKey( $kind, $attachment );
			$names[] = '_transient_' . $name;
			$names[] = '_transient_timeout_' . $name;
		}
		wp_prime_option_caches( $names );
	}

	/**
	 * The name the answer is kept under for 30 days, with the file and its time: `cbuild_<kind><ID>` (the 1.9.0 release
	 * audit's COH-B5-12, D-2338).
	 *
	 * @param string $kind       What is read.
	 * @param int    $attachment The photo's attachment ID.
	 */
	private static function keptKey( string $kind, int $attachment ): string {
		return Options::TRANSIENT_PREFIX . $kind . $attachment;
	}

	/**
	 * The name the whole answer is kept under for the hour, with the photo's address: `cbuild_<kind>seen_<ID>`, which
	 * `read()` writes and reads and `prime()` reads ahead; built in five places before (COH-B5-12, D-2338).
	 *
	 * @param string $kind       What is read.
	 * @param int    $attachment The photo's attachment ID.
	 */
	private static function seenKey( string $kind, int $attachment ): string {
		return Options::TRANSIENT_PREFIX . $kind . 'seen_' . $attachment;
	}

	/**
	 * The answer kept for the hour, while the file it was read from is as it was, or while the photo still has none, by
	 * this version of its reader.
	 *
	 * @param string $key     The transient's name.
	 * @param int    $version The reader's version.
	 * @return array{url: string|null, answer: array<mixed>}|null
	 */
	private static function seen( string $key, int $version ): ?array {
		$seen = get_transient( $key );
		if ( ! is_array( $seen ) || ! is_array( $seen['answer'] ?? null ) || ! array_key_exists( 'file', $seen ) || ( $seen['reader'] ?? 1 ) !== $version ) {
			return null;
		}
		$file = $seen['file'];
		$here = null === $file || ( is_string( $file ) && is_file( $file ) && filemtime( $file ) === ( $seen['at'] ?? null ) );
		return $here ? array(
			'url'    => is_string( $seen['url'] ?? null ) ? $seen['url'] : null,
			'answer' => $seen['answer'],
		) : null;
	}

	/**
	 * The file's answer: refused where its size is unknown or over the cap, or no library reads it, as unsized where
	 * its header gives no size; else the reader's.
	 *
	 * @param string                                                                                                             $kind       What is read.
	 * @param int                                                                                                                $attachment The photo's attachment ID.
	 * @param string                                                                                                             $file       The file read.
	 * @param Closure(int, int, Closure(positive-int, positive-int): (list<list<array{int, int, int, int}>>|null)): array<mixed> $reader     The reader.
	 * @return array<mixed>
	 */
	private function decoded( string $kind, int $attachment, string $file, Closure $reader ): array {
		[ $width, $height, $pixels ] = PhotoGrid::size( $attachment, $file );
		if ( 0 === $pixels ) {
			return $this->refused( WpWheelFaces::UNSIZED, $kind, $attachment, $pixels );
		}
		if ( $pixels > $this->most ) {
			return $this->refused( WpWheelFaces::TOO_LARGE, $kind, $attachment, $pixels );
		}
		$unread = false;
		$answer = $reader(
			$width,
			$height,
			function ( int $across, int $down ) use ( $file, &$unread ): ?array {
				$grid   = PhotoGrid::grid( $file, $this->libraries, $across, $down );
				$unread = null === $grid;
				return $grid;
			}
		);
		if ( ! $unread ) {
			return $answer;
		}
		// A file whose header gives no size is held to the cap by its listed size (D-1090), and only PhotoGrid's own JPEG
		// read decodes one (D-1761): the layer images' readers refuse a PNG, WebP or AVIF with no size in its header.
		// Such a file is unsized, not unreadable (COH-2, D-2012).
		$type = wp_get_image_mime( $file );
		return $this->refused( is_string( $type ) && 'image/jpeg' !== $type && 0 === PixelCap::of( $file ) ? WpWheelFaces::UNSIZED : WpWheelFaces::UNREADABLE, $kind, $attachment, $pixels );
	}

	/**
	 * A photo with no file this site can read, logged the first time. The hour's answer lapses and the photo is looked
	 * for again, as its file may be back; that it was said is kept for the month an answer is kept, under the name a
	 * read answer has, which a photo with no file has none of, so it is logged once and not once an hour (the release
	 * audit's ALL-E6, D-3026). A file that comes back is read over it, and one that goes again is said again.
	 *
	 * @param string $kind       What was read.
	 * @param int    $attachment The photo's attachment ID.
	 * @param int    $version    The reader's version.
	 * @return array{refused: string}
	 */
	private function missing( string $kind, int $attachment, int $version ): array {
		$key  = self::keptKey( $kind, $attachment );
		$kept = get_transient( $key );
		if ( is_array( $kept ) && array_key_exists( 'file', $kept ) && null === $kept['file'] ) {
			return array( 'refused' => self::MISSING );
		}
		set_transient(
			$key,
			array(
				'file'   => null,
				'reader' => $version,
				'answer' => array( 'refused' => self::MISSING ),
			),
			self::KEEP
		);
		return $this->refused( self::MISSING, $kind, $attachment, 0 );
	}

	/**
	 * A photo refused before its reader could answer, logged: the answer is kept, so it is logged once.
	 *
	 * @param string $why        Why: MISSING, TOO_LARGE, UNSIZED or UNREADABLE.
	 * @param string $kind       What was read.
	 * @param int    $attachment The photo's attachment ID.
	 * @param int    $pixels     The pixels the file holds, or 0 where its size is not known.
	 * @return array{refused: string}
	 */
	private function refused( string $why, string $kind, int $attachment, int $pixels ): array {
		$this->logger?->log(
			Logger::WARNING,
			self::SAID[ $why ] ?? self::SAID[ WpWheelFaces::UNREADABLE ],
			array(
				'refused'    => $why,
				'read'       => rtrim( $kind, '_' ),
				'attachment' => $attachment,
				'pixels'     => $pixels,
			)
		);
		return array( 'refused' => $why );
	}
}
