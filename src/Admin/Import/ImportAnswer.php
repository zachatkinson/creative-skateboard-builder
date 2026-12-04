<?php
/**
 * What the import tab's form came to.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Admin\Import;

use CreativeBranding\SkateboardBuilder\Service\SpecSheet;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Holds what the import tab's form came to: where to go next, why a file was not read, and what parts are matched
 * by as the form sent it, kept when the file is refused (#202; the cohesion review's C-48, D-1228).
 *
 * @since 1.7.0
 */
final readonly class ImportAnswer {

	/**
	 * Constructor.
	 *
	 * @since 1.7.0
	 *
	 * @param string|null  $next    Where to go next, or null to draw the page.
	 * @param list<string> $refused Why the file was not read.
	 * @param string       $key     What parts are matched by: `id` or `sku`.
	 */
	public function __construct( public ?string $next = null, public array $refused = array(), public string $key = SpecSheet::ID ) {}
}
