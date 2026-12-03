<?php
/**
 * What the settings screen was sent, checked.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Service;

use CreativeBranding\SkateboardBuilder\Domain\Kit\BuildTerms;
use CreativeBranding\SkateboardBuilder\Domain\Spec\AttributeMap;
use CreativeBranding\SkateboardBuilder\Domain\Spec\SourceOrder;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The mapping, the order and the terms a person submitted, with everything wrong with them. Each problem is a code
 * and the line of the mapping it is on, counted from 1 as the screen shows them; 0 is a field of its own.
 *
 * @since 0.3.0
 */
final readonly class SettingsDraft {

	/**
	 * Constructor.
	 *
	 * @since 0.3.0
	 *
	 * @param list<AttributeMap>                                   $mapping  The lines that read.
	 * @param SourceOrder|null                                     $order    The order, null when it is not one.
	 * @param list<array{code: string, line: int, field?: string}> $problems What is wrong: a term's problem names its field.
	 * @param BuildTerms|null                                      $terms    The terms, null when none were sent or one is wrong.
	 */
	public function __construct(
		/**
		 * The lines that read.
		 *
		 * @api 1.6.0's SettingsEditor builds a draft with four arguments (`src/Service/SettingsEditor.php:135` at v1.6.0),
		 *      and in the update's request its code may still run on this class (D-208, D-1449). Nothing here reads it.
		 *
		 * @var list<AttributeMap>
		 */
		public array $mapping,
		public ?SourceOrder $order,
		public array $problems,
		/**
		 * The terms, null when none were sent or one is wrong.
		 *
		 * @api As `$mapping`: the fourth of the four arguments 1.6.0's SettingsEditor passes (D-208, D-1449).
		 */
		public ?BuildTerms $terms = null
	) {}

	/**
	 * Whether it was saved: nothing was wrong with it.
	 *
	 * @since 0.3.0
	 */
	public function saved(): bool {
		return array() === $this->problems;
	}
}
