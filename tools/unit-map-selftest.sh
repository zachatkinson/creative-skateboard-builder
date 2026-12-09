#!/usr/bin/env bash
# The self-test of tools/unit-map.php, the map of the codebase's units a lane's audit searches before it calls new code
# new (D-2778), on a small tree of its own: PHP's classes, interfaces, traits, enums and public and protected methods
# with their docblocks' first sentences; TypeScript's exported functions, classes and consts with their JSDoc's; what
# it leaves out; the order; and --out.
set -euo pipefail
cd "$(dirname "$0")/.."
root="$PWD"
work="$(mktemp -d)"
trap 'rm -rf "$work"' EXIT
fail=0
check() {
	if eval "$2"; then echo "ok: $1"; else echo "FAILED: $1"; fail=1; fi
}
# shellcheck disable=SC2329 # Called inside the checks, which eval their text.
has() { grep -qxF -- "$1" "$work/map.txt"; }

mkdir -p "$work/tree/src/Service" "$work/tree/src/Domain" "$work/tree/assets/src/builder" "$work/tree/vendor"
cat > "$work/tree/src/Service/Pricer.php" << 'PHP'
<?php
/**
 * File header, not a unit's.
 *
 * @package Example
 */

declare( strict_types=1 );

namespace Example\Service;

/**
 * Prices a build from the server's own prices. It never reads the request.
 *
 * @since 1.0.0
 */
#[\Attribute]
final readonly class Pricer implements Prices {
	/**
	 * The parts' sum, unformatted.
	 */
	private int $total = 0;

	/**
	 * Wires the pricer.
	 *
	 * @param int $tax Tax.
	 */
	public function __construct( private int $tax ) {}

	/**
	 * Works out the total, in cents. Rounded half up,
	 * at the end only.
	 */
	public static function total( array $parts ): int {
		$sum = array_map( function ( $part ) { return $part; }, $parts );
		$anon = new class() {
			/** Never listed: an anonymous class's. */
			public function hidden(): void {}
		};
		return "{$sum[0]}" === '' ? 0 : 1;
	}

	protected function guarded(): void {}

	/**
	 * Private, so not listed.
	 */
	private function secret(): void {}

	function bare(): void {}
}

/**
 * Anything that prices: e.g. the pricer.
 */
interface Prices {
	/**
	 * The total.
	 *
	 * @return int
	 */
	public function total( array $parts ): int;
}
PHP
cat > "$work/tree/src/Domain/Kinds.php" << 'PHP'
<?php
declare( strict_types=1 );

namespace Example\Domain;

/**
 * Which part a pick is
 */
enum Kind: string {
	case Deck = 'deck';

	/** The label's code. */
	public function code(): string { return Kind::class . $this->value; }
}

trait Names {}
PHP
cat > "$work/tree/assets/src/builder/picks.ts" << 'TS'
import { x } from './x';

/**
 * Moves the focus to the pick. Then announces it.
 */
export function focus( id: number ): void {}

/** Sends the pick to the store. */
// eslint-disable-next-line no-console
export async function send(): Promise< void > {}

export const LIMIT = 49;

/**
 * The cart's drawer.
 */
export default class Drawer {}

/** Not exported, so not listed. */
function local(): void {}

/**
 * A type is not a unit.
 */
export type Pick = { id: number };
export interface Shape { id: number }
TS
cat > "$work/tree/assets/src/builder/picks.test.ts" << 'TS'
export function testOnly(): void {}
TS
cat > "$work/tree/assets/src/builder/globals.d.ts" << 'TS'
export function declared(): void;
TS
cat > "$work/tree/vendor/Other.php" << 'PHP'
<?php
class Other {}
PHP

check 'it refuses an unknown argument' '! php "$root/tools/unit-map.php" --nope > "$work/out" 2>&1 && grep -q "Usage" "$work/out"'
php "$root/tools/unit-map.php" --root "$work/tree" > "$work/map.txt" 2> "$work/err" || { echo "FAILED: it runs"; cat "$work/err"; fail=1; }
check 'a final readonly class behind an attribute, with its first sentence' 'has "src/Service/Pricer.php:18 class Pricer: Prices a build from the server'"'"'s own prices."'
check 'a constructor, with its first sentence' 'has "src/Service/Pricer.php:29 method Pricer::__construct: Wires the pricer."'
check 'a sentence over two lines, cut at its end' 'has "src/Service/Pricer.php:35 method Pricer::total: Works out the total, in cents."'
check 'a protected method with no docblock says so' 'has "src/Service/Pricer.php:44 method Pricer::guarded: (no docblock)"'
check 'a method with no visibility is public' 'has "src/Service/Pricer.php:51 method Pricer::bare: (no docblock)"'
check 'an interface and its method' 'has "src/Service/Pricer.php:57 interface Prices: Anything that prices: e.g." && has "src/Service/Pricer.php:63 method Prices::total: The total."'
check 'an enum, its method, a one-line docblock and a sentence with no full stop' 'has "src/Domain/Kinds.php:9 enum Kind: Which part a pick is" && has "src/Domain/Kinds.php:13 method Kind::code: The label'"'"'s code."'
check 'a trait with no docblock' 'has "src/Domain/Kinds.php:16 trait Names: (no docblock)"'
check 'private members, properties, closures, an anonymous class and ::class are left out' '! grep -q -e secret -e "\$total" -e hidden -e "class class" -e "Kind::class" "$work/map.txt"'
check 'a TypeScript function, async function after a line comment, const and default class' 'has "assets/src/builder/picks.ts:6 function focus: Moves the focus to the pick." && has "assets/src/builder/picks.ts:10 function send: Sends the pick to the store." && has "assets/src/builder/picks.ts:12 const LIMIT: (no docblock)" && has "assets/src/builder/picks.ts:17 class Drawer: The cart'"'"'s drawer."'
check 'unexported code, types, interfaces, tests, declarations and files outside src are left out' '! grep -q -e local -e Pick -e Shape -e testOnly -e declared -e Other "$work/map.txt"'
check 'one line per unit: 14 in all' '[ "$(wc -l < "$work/map.txt" | tr -d " ")" = 14 ]'
check 'sorted by path, then line' '[ "$(cut -d" " -f1 "$work/map.txt")" = "$(cut -d" " -f1 "$work/map.txt" | sort -t: -k1,1 -k2,2n)" ] && [ "$(sed -n 1p "$work/map.txt" | cut -d: -f1)" = assets/src/builder/picks.ts ]'
php "$root/tools/unit-map.php" --root "$work/tree" --out "$work/file.txt" > "$work/stdout"
check '--out writes the same map to the file, and nothing to stdout' 'cmp -s "$work/map.txt" "$work/file.txt" && [ ! -s "$work/stdout" ]'
touch -t 202001010000 "$work/tree/src/Domain/Kinds.php"
check 'the same map on a second run' 'php "$root/tools/unit-map.php" --root "$work/tree" | cmp -s - "$work/map.txt"'
check 'the repository'"'"'s own map runs and holds the plugin'"'"'s main class' 'php "$root/tools/unit-map.php" > "$work/real.txt" && grep -q "^src/Plugin.php:[0-9]* class Plugin: " "$work/real.txt" && grep -q "^assets/src/.*\.ts:[0-9]* function " "$work/real.txt"'
exit "$fail"
