<?php
/**
 * A build a customer keeps under My builds.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Domain\Saved;

use DateTimeImmutable;
use DateTimeZone;

/**
 * One row of `{prefix}cbuild_builds` (spec: Data model, Saved builds): the customer's picks under a UUID, with the
 * kit, assembly on or off, the name they gave it, and when it was saved and last changed, in UTC. The picks are IDs,
 * checked again whenever the build is opened or priced.
 */
final readonly class SavedBuild {

	/**
	 * How a time is kept: UTC, to the second, with no zone written.
	 */
	private const string MOMENT = 'Y-m-d H:i:s';

	/**
	 * Constructor.
	 *
	 * @param string             $uuid     The build's UUID.
	 * @param int                $user     The customer's user ID.
	 * @param int                $kit      The kit product's ID.
	 * @param array<string, int> $picks    The part's ID for each slot picked, in step order.
	 * @param bool               $assembly Whether the shop assembles it.
	 * @param string             $name     The name the customer gave it, or empty.
	 * @param DateTimeImmutable  $created  When it was first saved.
	 * @param DateTimeImmutable  $updated  When it was last saved or renamed.
	 * @param SavedPrices|null   $prices   From 1.0.0, what it cost when saved; null for a build saved before.
	 */
	public function __construct(
		public string $uuid,
		public int $user,
		public int $kit,
		public array $picks,
		public bool $assembly,
		public string $name,
		public DateTimeImmutable $created,
		public DateTimeImmutable $updated,
		public ?SavedPrices $prices = null
	) {}

	/**
	 * The same build, with other picks, assembly and name, saved at that moment.
	 *
	 * @param int                $kit      The kit product's ID.
	 * @param array<string, int> $picks    The picks.
	 * @param bool               $assembly Whether the shop assembles it.
	 * @param string             $name     The name.
	 * @param DateTimeImmutable  $at       When.
	 * @param SavedPrices|null   $prices   What it costs as saved now, or null to keep the prices it has.
	 */
	public function with( int $kit, array $picks, bool $assembly, string $name, DateTimeImmutable $at, ?SavedPrices $prices = null ): self {
		return new self( $this->uuid, $this->user, $kit, $picks, $assembly, $name, $this->created, $at, $prices ?? $this->prices );
	}

	/**
	 * As a plain array, as the table's columns and the Undo copy keep it: the times in UTC to the second (C-80, D-1128).
	 *
	 * @since 1.7.0
	 *
	 * @return array{uuid: string, user: int, kit: int, picks: array<string, int>, assembly: bool, name: string, created: string, updated: string, prices: array{currency: string, lines: array<string, int>, total: int}|null}
	 */
	public function toArray(): array {
		$utc = new DateTimeZone( 'UTC' );
		return array(
			'uuid'     => $this->uuid,
			'user'     => $this->user,
			'kit'      => $this->kit,
			'picks'    => $this->picks,
			'assembly' => $this->assembly,
			'name'     => $this->name,
			'created'  => $this->created->setTimezone( $utc )->format( self::MOMENT ),
			'updated'  => $this->updated->setTimezone( $utc )->format( self::MOMENT ),
			'prices'   => $this->prices?->toArray(),
		);
	}

	/**
	 * From what `toArray()` gave, or null where it is not that whole: a UUID, the user and kit as whole numbers,
	 * assembly as a flag, a name, and both times as they are kept. A pick that is no slot key to a part's ID is left
	 * out, as an earlier release could keep one; prices that do not read are none.
	 *
	 * @since 1.7.0
	 *
	 * @param mixed $kept What was kept.
	 */
	public static function fromArray( mixed $kept ): ?self {
		if ( ! is_array( $kept ) || ! is_string( $kept['uuid'] ?? null ) || '' === $kept['uuid'] || ! is_int( $kept['user'] ?? null ) || ! is_int( $kept['kit'] ?? null ) || ! is_array( $kept['picks'] ?? null ) || ! is_bool( $kept['assembly'] ?? null ) || ! is_string( $kept['name'] ?? null ) ) {
			return null;
		}
		$created = self::moment( $kept['created'] ?? null );
		$updated = self::moment( $kept['updated'] ?? null );
		if ( null === $created || null === $updated ) {
			return null;
		}
		$picks = array();
		foreach ( $kept['picks'] as $slot => $part ) {
			if ( is_string( $slot ) && is_int( $part ) && $part > 0 ) {
				$picks[ $slot ] = $part;
			}
		}
		return new self( $kept['uuid'], $kept['user'], $kept['kit'], $picks, $kept['assembly'], $kept['name'], $created, $updated, SavedPrices::fromArray( $kept['prices'] ?? null ) );
	}

	/**
	 * A time as it is kept, or null where it does not read as one.
	 *
	 * @param mixed $kept What was kept.
	 */
	private static function moment( mixed $kept ): ?DateTimeImmutable {
		$at = is_string( $kept ) ? DateTimeImmutable::createFromFormat( self::MOMENT, $kept, new DateTimeZone( 'UTC' ) ) : false;
		return false === $at ? null : $at;
	}
}
