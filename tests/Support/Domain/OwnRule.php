<?php
/**
 * A rule of a test's own.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Support\Domain;

use Closure;
use CreativeBranding\SkateboardBuilder\Domain\Kit\Picks;
use CreativeBranding\SkateboardBuilder\Domain\Kit\RuleSettings;
use CreativeBranding\SkateboardBuilder\Domain\Rule\Finding;
use CreativeBranding\SkateboardBuilder\Domain\Rule\MessageCode;
use CreativeBranding\SkateboardBuilder\Domain\Rule\Rule;
use CreativeBranding\SkateboardBuilder\Domain\Rule\RuleId;
use CreativeBranding\SkateboardBuilder\Domain\Rule\Severity;
use CreativeBranding\SkateboardBuilder\Domain\Rule\Source;

/**
 * A rule that reads the slots named and finds one thing, from the kit, when the picks are as the test says
 * (the 1.11.0 release audit's ALL-K3-11: ReadyBuildsTest wrote three anonymous rules that differ only in these).
 */
final readonly class OwnRule implements Rule {

	/**
	 * Constructor.
	 *
	 * @param RuleId                $id       The rule it stands in for.
	 * @param list<string>          $slots    The slots it reads.
	 * @param Severity              $severity What it finds.
	 * @param MessageCode           $code     What it says.
	 * @param list<string>          $names    The slots its finding names.
	 * @param Closure(Picks): bool $when     Whether the picks give the finding.
	 */
	public function __construct( private RuleId $id, private array $slots, private Severity $severity, private MessageCode $code, private array $names, private Closure $when ) {}

	public function id(): RuleId {
		return $this->id;
	}

	/**
	 * The slots it reads.
	 *
	 * @return list<string>
	 */
	public function slots(): array {
		return $this->slots;
	}

	/**
	 * Its one finding where the picks give it.
	 *
	 * @param Picks        $picks    The picks.
	 * @param RuleSettings $settings Not read.
	 * @return list<Finding>
	 */
	public function check( Picks $picks, RuleSettings $settings ): array {
		return ( $this->when )( $picks ) ? array( new Finding( $this->id, $this->severity, $this->code, Source::Kit, $this->names, array() ) ) : array();
	}
}
