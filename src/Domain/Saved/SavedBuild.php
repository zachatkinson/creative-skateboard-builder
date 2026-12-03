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
			'created'  => $this->created->setTimezone( $utc )->format( KeptBuild::MOMENT ),
			'updated'  => $this->updated->setTimezone( $utc )->format( KeptBuild::MOMENT ),
			'prices'   => $this->prices?->toArray(),
		);
	}
}
