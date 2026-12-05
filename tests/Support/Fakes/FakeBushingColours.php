<?php
/**
 * The trucks' bushings' colours, from fields as set.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Support\Fakes;

use CreativeBranding\SkateboardBuilder\Domain\Scene\Bushings;
use CreativeBranding\SkateboardBuilder\Port\BushingColours;

/**
 * Each part's stored fields, as set, shaded by the domain, and the parts asked for.
 */
final class FakeBushingColours implements BushingColours {

	/**
	 * The fields, by part.
	 *
	 * @var array<int, array<string, string>>
	 */
	public array $fields = array();

	/**
	 * The parts asked for, in order.
	 *
	 * @var list<int>
	 */
	public array $asked = array();

	/**
	 * {@inheritDoc}
	 *
	 * @param int $part The part's ID.
	 * @return array{color: string|null}
	 */
	public function of( int $part ): array {
		$this->asked[] = $part;
		return Bushings::of( $this->fields[ $part ] ?? array() );
	}
}
