<?php
/**
 * What the Catalogue check tab has to show.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Admin\Check;

use CreativeBranding\SkateboardBuilder\Service\CheckFinding;
use DateTimeImmutable;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Holds what the tab's request came to, for the tab to draw: the findings and when they were made, whether they are
 * the last run's and the catalogue changed since, whether a reindex was asked for, and what was offered in the builder
 * again (the cohesion review's C-48, D-1228).
 *
 * @since 1.7.0
 */
final readonly class CheckAnswer {

	/**
	 * Constructor.
	 *
	 * @since 1.7.0
	 *
	 * @param list<CheckFinding>|null             $found   What the check found, or null when it has not run.
	 * @param DateTimeImmutable|null              $ran     When it ran, or null.
	 * @param bool                                $stale   Whether these are the last run's and the catalogue changed since (D-790).
	 * @param bool                                $asked   Whether a reindex was asked for in this request.
	 * @param array{offered: int, left: int}|null $offered What this request offered in the builder again, or null.
	 */
	public function __construct(
		public ?array $found = null,
		public ?DateTimeImmutable $ran = null,
		public bool $stale = false,
		public bool $asked = false,
		public ?array $offered = null
	) {}
}
