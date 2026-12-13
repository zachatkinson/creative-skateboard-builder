<?php
/**
 * A stream whose disk takes no more at one write.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Support\Fakes;

/**
 * A stream wrapper over one file's bytes kept in memory, for `shortdisk://file`: it reads, seeks and writes as a file
 * does, but for the write named in `$full`, counted from 0, which writes nothing, as a full disk does.
 */
final class ShortDisk {

	public const string SCHEME = 'shortdisk';

	/**
	 * The file's bytes.
	 */
	public static string $bytes = '';

	/**
	 * Which write the disk takes nothing of, counted from 0; none where it is below 0.
	 */
	public static int $full = -1;

	/**
	 * The writes asked so far.
	 */
	public static int $writes = 0;

	/**
	 * PHP sets it.
	 *
	 * @var resource|null
	 */
	public $context;

	private int $at = 0;

	/**
	 * A file of these bytes at `shortdisk://file`, its named write failing. Its path.
	 *
	 * @param string $bytes The file's bytes.
	 * @param int    $full  The write that fails, counted from 0.
	 */
	public static function with( string $bytes, int $full ): string {
		if ( ! in_array( self::SCHEME, stream_get_wrappers(), true ) ) {
			stream_wrapper_register( self::SCHEME, self::class );
		}
		self::$bytes  = $bytes;
		self::$full   = $full;
		self::$writes = 0;
		return self::SCHEME . '://file';
	}

	public function stream_open(): bool {
		$this->at = 0;
		return true;
	}

	public function stream_read( int $count ): string {
		$read      = substr( self::$bytes, $this->at, $count );
		$this->at += strlen( $read );
		return $read;
	}

	public function stream_write( string $data ): int {
		if ( self::$writes++ === self::$full ) {
			return 0;
		}
		self::$bytes = substr_replace( str_pad( self::$bytes, $this->at, "\0" ), $data, $this->at, strlen( $data ) );
		$this->at   += strlen( $data );
		return strlen( $data );
	}

	public function stream_seek( int $offset, int $whence = SEEK_SET ): bool {
		$this->at = SEEK_END === $whence ? strlen( self::$bytes ) + $offset : ( SEEK_CUR === $whence ? $this->at + $offset : $offset );
		return true;
	}

	public function stream_tell(): int {
		return $this->at;
	}

	public function stream_eof(): bool {
		return $this->at >= strlen( self::$bytes );
	}

	/**
	 * @return array<string, int>
	 */
	public function stream_stat(): array {
		return array( 'size' => strlen( self::$bytes ) );
	}

	/**
	 * @return array<string, int>
	 */
	public function url_stat(): array {
		return array(
			'size' => strlen( self::$bytes ),
			'mode' => 0100644,
		);
	}
}
