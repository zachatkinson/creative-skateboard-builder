<?php
/**
 * The in-memory saved builds.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Port;

use CreativeBranding\SkateboardBuilder\Port\SavedBuildStore;
use CreativeBranding\SkateboardBuilder\Tests\Support\Fakes\InMemorySavedBuilds;
use CreativeBranding\SkateboardBuilder\Tests\Support\SavedBuildStoreCases;
use PHPUnit\Framework\TestCase;

/**
 * The fake passes the port's cases, as the repository does in the integration suite.
 */
final class InMemorySavedBuildsTest extends TestCase {

	use SavedBuildStoreCases;

	protected function savedBuilds(): SavedBuildStore {
		return new InMemorySavedBuilds();
	}
}
