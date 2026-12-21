#!/usr/bin/env bash
# The cases of tools/focused.sh (D-324), in a throwaway repository laid out as the plugin is: each change, the commands
# the dry run must print, and the ones it must not. A map that missed a test would let an early failure wait for the
# full /verify; one that chose everything would make the focused run pointless. Last, tools/browser-map-refresh.sh, which
# remakes the map focused.sh reads, finds the run it dispatched with a clock out of step with GitHub's (D-3364). Part of
# composer gates.
set -euo pipefail
# A hook's git variables would point this at the checkout that runs it, not at its throwaway repository (D-1048).
unset GIT_DIR GIT_INDEX_FILE GIT_WORK_TREE GIT_PREFIX GIT_COMMON_DIR GIT_OBJECT_DIRECTORY GIT_ALTERNATE_OBJECT_DIRECTORIES
here="$(cd "$(dirname "$0")" && pwd)"
work="$(mktemp -d)"
trap 'rm -rf "$work" "$work.s4" "$work.refresh"' EXIT

ns='CreativeBranding\SkateboardBuilder'
file() { mkdir -p "$(dirname "$work/$1")"; printf '%s\n' "$2" > "$work/$1"; }
php_class() { # path, namespace below the plugin's, body
	file "$1" "<?php
namespace ${ns}\\$2;
$3"
}
test_class() { # name, the classes it uses
	local uses="" class
	for class in "Tests\\Support\\IntegrationTestCase" "${@:2}"; do uses="${uses}use ${ns}\\${class};
"; done
	file "tests/Integration/$1.php" "<?php
namespace ${ns}\\Tests\\Integration;
${uses}final class $1 extends IntegrationTestCase {}"
}

mkdir -p "$work/tools"
cp "$here/focused.sh" "$here/ports.sh" "$here/browser-map.sh" "$here/browser-map.mjs" "$here/browser-inherit.mjs" \
	"$here/browser-php.mjs" "$here/php-tests.mjs" "$here/style-map.mjs" "$work/tools/"
# tools/browser-inherit.mjs reads imports with TypeScript, this checkout's.
ln -s "$here/../node_modules" "$work/node_modules"
php_class src/Front/BuilderPage.php Front "final class BuilderPage { public function render(): void { new Helper(); require CBUILD_PATH . 'templates/builder/builder.php'; } }"
php_class src/Front/Helper.php Front 'final class Helper {}'
php_class src/Admin/CheckScreen.php Admin "final class CheckScreen { public function render(): void { include CBUILD_PATH . 'templates/admin/check.php'; } }"
php_class src/Domain/Lonely.php Domain 'final class Lonely {}'
php_class src/Port/Things.php Port 'interface Things {}'
php_class src/Adapter/WpThings.php Adapter "use ${ns}\\Port\\Things;
final class WpThings implements Things {}"
php_class src/Service/UsesThings.php Service "use ${ns}\\Port\\Things;
final class UsesThings { public function __construct( private Things \$things ) {} }"
php_class src/Rest/StateRoute.php Rest "final class StateRoute { private const SCHEMA = 'state.json'; public function get(): array { return ( new \\${ns}\\Service\\StateMaker() )->make(); } }"
# U1: classes only the browser drives, through a route, WooCommerce's cart or a screen named after its spec.
php_class src/Service/StateMaker.php Service 'final class StateMaker { public function make(): array { return array(); } }'
php_class src/Domain/Price.php Domain 'final class Price {}'
php_class src/Service/CartLines.php Service "use ${ns}\\Domain\\Price;
final class CartLines { public function register(): void { add_filter( 'woocommerce_cart_item_price', array( \$this, 'price' ) ); } }"
php_class src/Admin/SettingsPage.php Admin "final class SettingsPage { public string \$template_html = 'emails/graphic.php'; }"
file src/Container.php "<?php
namespace ${ns};
final class Container {
	private const BOUND = array(
		Port\\Things::class => Adapter\\WpThings::class,
	);
}"
# D-3740: a service only a wiring file passes to its consumer's constructor, and a chain of constructor types: no test names
# Metered or a class using it by its type, nor Dial or Gauge, but MeterReaderTest and PanelTest name their consumers.
php_class src/Service/Metered.php Service 'final class Metered {}'
php_class src/Service/MeterReader.php Service 'final class MeterReader { public function __construct( private object \$meter ) {} }'
file src/Wiring/MeterWiring.php "<?php
namespace ${ns}\\Wiring;
use ${ns}\\Container;
use ${ns}\\Service\\Metered;
use ${ns}\\Service\\MeterReader;
final class MeterWiring {
	public static function of(): array {
		return array(
			Metered::class => static fn(): object => new Metered(),
			MeterReader::class => static fn( Container \$c ): object => new MeterReader( \$c->get( Metered::class ) ),
		);
	}
}"
php_class src/Service/Dial.php Service 'final class Dial {}'
php_class src/Service/Gauge.php Service 'final class Gauge { public function __construct( private Dial \$dial ) {} }'
php_class src/Service/Panel.php Service 'final class Panel { public function __construct( private Gauge \$gauge ) {} }'
php_class tests/Support/IntegrationTestCase.php 'Tests\Support' 'abstract class IntegrationTestCase {}'
file templates/builder/builder.php "<?php require __DIR__ . '/step.php'; ?>"
file templates/builder/step.php '<form class="cbuild__step"></form>'
file templates/admin/check.php "<?php require __DIR__ . '/../graphic/proof-deck.php'; ?>"
# D-3733: a partial required from another folder's template, a template WooCommerce loads by the name a class gives it,
# and one nothing names.
file templates/graphic/proof-deck.php '<div class="deck"></div>'
file templates/emails/graphic.php '<p>mail</p>'
file templates/admin/orphan.php '<p>nobody</p>'
test_class BuilderPageTest 'Front\BuilderPage'
test_class CheckScreenTest 'Admin\CheckScreen'
test_class ThingsTest 'Service\UsesThings'
test_class StateRouteTest 'Rest\StateRoute'
test_class MeterReaderTest 'Service\MeterReader'
test_class PanelTest 'Service\Panel'
file tests/Integration/RollbackTest.php "<?php
namespace ${ns}\\Tests\\Integration;
final class RollbackTest { private const FROM = '/Fixtures/previous-schemas/'; }"
for name in OneTest TwoTest ThreeTest FourTest; do test_class "$name"; done
file assets/src/builder/style.scss '.cbuild { color: red; }'
# D-3746: a piece partial of the builder's styles maps to the specs that name its blocks; the bar's is cart.spec.ts's
# (it names .cbuild__bar), a shared partial's and an unmapped one's are the builder's whole set.
file tools/style-map.json '{ "shared": [ "tokens" ], "partials": { "bar": [ "cbuild__bar" ], "ghost": [ "cbuild__ghost" ], "wide": [ "cbuild-many" ] } }'
file assets/src/builder/style/_bar.scss '.cbuild__bar { color: red; }'
file assets/src/builder/style/_wide.scss '.cbuild-many { color: red; }'
file assets/src/builder/style/_ghost.scss '.cbuild__ghost { color: red; }'
file assets/src/builder/style/_tokens.scss '.cbuild { color: red; }'
file assets/src/builder/style/_unmapped.scss '.cbuild__unmapped { color: red; }'
file assets/src/admin/form/style.css '.cbuild-admin { color: red; }'
file languages/creative-skateboard-builder-fr_CA.po 'msgid "Deck"'
file tests/e2e/support/test.ts "export { test } from '@playwright/test';"
file tests/e2e/support/login.ts 'export const login = 1;'
file tests/e2e/support/global-setup.ts 'export default () => {};'
file tests/e2e/builder.spec.ts "import { test } from './support/test';

const helper = '.cbuild__step';

test( 'opens the builder', async () => {
	await go( helper );
} );

// About the deck.
test( 'picks a deck (the 8.25)', async () => {
	await go( 1 );
} );"
file tests/e2e/cart.spec.ts "import { test } from './support/test';
test( 'adds the build', async () => { await go( '.cbuild__bar' ); } );"
file tests/e2e/check.spec.ts "import { test } from './support/test';
import { login } from './support/login';
test( 'checks', async () => { await login(); } );"
file tests/e2e/build-tab.spec.ts "import { test } from './support/test';
test( 'saves', async () => {} );"
file tests/e2e/settings.spec.ts "import { test } from './support/test';
test( 'saves the settings', async () => {} );"
file tests/e2e/support/cart.ts 'export const add = 1;'
file tests/e2e/checkout.spec.ts "import { test } from './support/test';
import { add } from './support/cart';
test( 'pays', async () => { await add(); } );"
file tests/e2e/visual.spec.ts "import { test } from './support/test';
test( 'looks', async () => { await go( '.cbuild__stage' ); } );"
file tests/e2e/3d.spec.ts "import { test } from './support/test';
test( 'turns', async () => { await go( '#three' ); } );"
file tests/e2e/smoke.spec.ts "import { test } from './support/test';
test( 'loads', async () => { await go( '#builder' ); } );"
# S2: twenty tests no module reaches, so the whole step (twice every declared test) outweighs the small plans.
file tests/e2e/many.spec.ts "import { test } from './support/test';
// It shows .cbuild-many.
$(for n in $(seq 1 20); do printf "test( 'case %s', async () => {} );\n" "$n"; done)"
file assets/src/builder/three/stage.ts 'export const stage = 1;'
file assets/src/builder/ar-view.ts 'export const ar = 1;'
file assets/src/builder/nav.ts "import { split } from './split';
import './effect';
export const nav = split;"
# D-1473: split.ts, which the map doesn't know, is the steps' module's; effect.ts runs code as it loads; alone.ts is
# imported by nothing.
file assets/src/builder/split.ts 'export const split = () => 1;'
file assets/src/builder/effect.ts "document.addEventListener( 'click', () => {} );"
file assets/src/builder/alone.ts 'export const alone = () => 1;'
file assets/src/builder/store-state.ts 'export const state = 1;'
# The browser map (W5-cov): the 3D view and AR reach the 3D spec whole; the steps' module reaches the cart's whole, a
# spec that is gone, and two of the builder's ten tests by title (D-1247); the bar reaches six of the ten, more than
# half; money.ts one more. The shared roots run whole. later.ts is mapped, but not yet in the repository.
file assets/src/builder/bar.ts 'export const bar = 1;'
file assets/src/builder/money.ts "import { listed } from './listed';
import { added } from './added';
export const money = listed + added;"
# U3: listed.ts is one the map runs whole, though a mapped module imports it; added.ts came after the map, listed in its
# new list, and inherits.
file assets/src/builder/listed.ts 'export const listed = 1;'
file assets/src/builder/added.ts 'export const added = 1;'
file tools/browser-map.json '{
	"whole": [ "assets/src/builder/listed.ts", "assets/src/builder/store-state.ts", "assets/src/builder/view.ts" ],
	"new": [ "assets/src/builder/added.ts" ],
	"specs": { "tests/e2e/3d.spec.ts": 3, "tests/e2e/builder.spec.ts": 10, "tests/e2e/cart.spec.ts": 2 },
	"declared": { "tests/e2e/builder.spec.ts": 2 },
	"titles": { "tests/e2e/builder.spec.ts": [ "'"'"'opens the builder'"'"'", "'"'"'picks a deck (the 8.25)'"'"'" ] },
	"modules": {
		"assets/src/builder/ar-view.ts": { "tests/e2e/3d.spec.ts": "whole" },
		"assets/src/builder/bar.ts": { "tests/e2e/builder.spec.ts": [ "a > b", "c", "d", "e", "f", "g" ] },
		"assets/src/builder/grab.ts": { "tests/e2e/3d.spec.ts": "whole" },
		"assets/src/builder/later.ts": { "tests/e2e/cart.spec.ts": "whole" },
		"assets/src/builder/money.ts": { "tests/e2e/builder.spec.ts": [ "x.y (z)" ] },
		"assets/src/builder/nav.ts": {
			"tests/e2e/builder.spec.ts": [ "Steps > picks a deck", "opens the builder" ],
			"tests/e2e/cart.spec.ts": "whole",
			"tests/e2e/gone.spec.ts": "whole"
		},
		"assets/src/builder/three/stage.ts": { "tests/e2e/3d.spec.ts": "whole" }
	}
}'
# D-3860: grab.ts handles the shopper's input, so its specs run on every engine; the comment and blank line are skipped.
file assets/src/builder/grab.ts "document.addEventListener( 'pointerdown', () => {} );"
file tools/engine-input.txt '# Modules that handle input.

assets/src/builder/grab.ts'
file assets/src/types/state.d.ts 'export type State = object;'
file assets/src/builder/view.ts "import type { State } from '../types/state';"
file assets/src/admin/settle.ts 'export const settle = 1;'
file assets/src/admin/build-tab.ts "import { settle } from './settle';"
file schema/state.json '{}'
file composer.json '{}'
file phpstan.neon 'parameters: {}'
file .stylelintrc.json '{}'
file tests/Fixtures/previous-schemas/state.json '{}'
file tests/Fixtures/api-surface.json '{}'
file playwright.config.ts 'export default {};'
file docs/NOTES.md 'notes'
file tools/gates.sh 'exit 0'
file tools/integration.sh 'exit 0'

cd "$work"
git init -q
git config user.email ci@example.com
git config user.name ci
git add -A && git commit -qm base

status=0
count=0
pw='+ npx playwright test --project=chromium-desktop --project=chromium-phone'
builder="$pw tests/e2e/builder.spec.ts tests/e2e/cart.spec.ts"
engines='--project=firefox-desktop --project=firefox-phone --project=webkit-desktop --project=webkit-phone'
words='--project=fr-ca --project=rtl'
# Each case: a change made by the shell words in $1, then lines the dry run must print (a line) and must not (!line).
check() {
	local change="$1" out line
	shift
	eval "$change"
	out="$(bash tools/focused.sh --dry-run "${base_ref:-HEAD}" 2>&1)" || { echo "focused self-test: '${change}' failed:"; echo "$out"; status=1; }
	count=$((count + 1))
	for line in "$@"; do
		case "$line" in
			!*)
				if grep -qF -- "${line#!}" <<< "$out"; then
					echo "focused self-test: '${change}' printed '${line#!}':"; echo "$out"; status=1
				fi ;;
			*)
				if ! grep -qxF -- "$line" <<< "$out"; then
					echo "focused self-test: '${change}' did not print '${line}':"; echo "$out"; status=1
				fi ;;
		esac
	done
	git reset -q --hard
	git clean -qfd
}
edit() { printf '%s\n' "$2" >> "$1"; }

check 'edit src/Front/BuilderPage.php "// changed"' \
	'+ bash tools/integration.sh --filter BuilderPageTest' "$builder" '!visual.spec.ts' '!npm run build'
check 'edit src/Front/Helper.php "// changed"' \
	'+ bash tools/integration.sh --filter BuilderPageTest' "$builder"
check 'edit templates/builder/step.php "<p></p>"' \
	'+ bash tools/integration.sh --filter BuilderPageTest' "$pw $words tests/e2e/builder.spec.ts tests/e2e/cart.spec.ts" \
	'  browser project fr-ca  (templates/builder/step.php is a template)' '!npm run build' '!firefox'
check 'edit templates/admin/check.php "<p></p>"' \
	'+ bash tools/integration.sh --filter CheckScreenTest' "$pw $words tests/e2e/check.spec.ts"
# D-3733: a template runs the specs of the classes that render it, not the whole set.
check 'edit templates/admin/check.php "<p></p>"' \
	"$pw $words tests/e2e/check.spec.ts" '!tests/e2e/builder.spec.ts' '!browser, every spec'
check 'edit templates/graphic/proof-deck.php "<p></p>"' \
	'+ bash tools/integration.sh --filter CheckScreenTest' "$pw $words tests/e2e/check.spec.ts" '!browser, every spec'
check 'edit templates/emails/graphic.php "<p></p>"' \
	"$pw $words tests/e2e/settings.spec.ts" '!tests/e2e/check.spec.ts' '!browser, every spec'
check 'edit templates/admin/orphan.php "<p></p>"' \
	'  browser, every spec  (nothing in src/ names templates/admin/orphan.php, by its path or the name WooCommerce is given, so it runs whole)'
check 'edit assets/src/builder/view.ts "// changed"' \
	'+ npm run build' "$builder" '!tools/integration.sh'
# W5-cov: a module the browser map maps runs the specs it names and smoke's, not the builder's whole set; D-1199's 3D
# view and AR are such modules. A spec the map names that is gone is left out.
check 'edit assets/src/builder/three/stage.ts "// changed"' \
	'+ npm run build' "$pw tests/e2e/3d.spec.ts tests/e2e/smoke.spec.ts" '!builder.spec.ts' '!cart.spec.ts'
check 'edit assets/src/builder/ar-view.ts "// changed"' \
	"$pw tests/e2e/3d.spec.ts tests/e2e/smoke.spec.ts" '!builder.spec.ts'
# ALL-J-1 (D-2867): a builder spec written since the map was made is in none of its lists, so no module's line names
# it. It runs whole with any mapped module, as a spec that grew does: here the map counts no cart.spec.ts.
jq 'del(.specs["tests/e2e/cart.spec.ts"])' tools/browser-map.json > "$work.older-map.json"
check 'export CBUILD_BROWSER_MAP="$work.older-map.json"; edit assets/src/builder/three/stage.ts "// changed"' \
	"$pw tests/e2e/3d.spec.ts tests/e2e/cart.spec.ts tests/e2e/smoke.spec.ts" \
	'  browser tests/e2e/cart.spec.ts  (the browser map was made before tests/e2e/cart.spec.ts, which runs whole with a builder module)' '!builder.spec.ts'
unset CBUILD_BROWSER_MAP
rm -f "$work.older-map.json"
# S8: the specs run whole and the map's tests are one Playwright run, each whole spec its file's name between spaces.
check 'edit assets/src/builder/nav.ts "// changed"' \
	"$pw tests/e2e/builder.spec.ts tests/e2e/cart.spec.ts tests/e2e/smoke.spec.ts -g "\'' builder\.spec\.ts (?:Steps (?:> )?picks a deck|opens the builder)$| cart\.spec\.ts | smoke\.spec\.ts '\' \
	'  browser tests/e2e/cart.spec.ts  (assets/src/builder/nav.ts reaches most of its tests (tools/browser-map.json))' \
	'  browser tests/e2e/builder.spec.ts, the tests the map names  (assets/src/builder/nav.ts reaches these tests (tools/browser-map.json), and 1 more)' \
	'!gone.spec.ts'
# D-1247: the -g holds a named test, under its describe block too, and no test whose title only starts with one, nor
# one of a spec outside the plan; a spec run whole is matched by its file's name alone (S8). Each title is matched as Playwright matches it: a fresh RegExp( -g, 'gi' ) on the project, the
# spec and the titles, spaced.
edit assets/src/builder/nav.ts '// changed'
expr="$(bash tools/focused.sh --dry-run | sed -n "s/^+ .* -g '\(.*\)'$/\1/p")"
git reset -q --hard
count=$((count + 1))
if ! node -e '
	const g = ( title ) => new RegExp( process.argv[ 1 ], "gi" ).test( title );
	process.exit( g( " chromium-desktop builder.spec.ts opens the builder" )
		&& g( " chromium-phone builder.spec.ts Steps picks a deck" )
		&& ! g( " chromium-desktop builder.spec.ts opens the builder twice" )
		&& g( " chromium-desktop cart.spec.ts adds the build" )
		&& ! g( " chromium-desktop check.spec.ts opens the builder" )
		&& ! g( " chromium-desktop scart.spec.ts adds the build" ) ? 0 : 1 );' "$expr"; then
	echo "focused self-test: the map's -g '${expr}' matches the wrong tests"
	status=1
fi
# D-1473: a module the map doesn't know inherits its mapped importer's tests; one that runs code as it loads, or that
# nothing imports, runs the builder's whole set.
check 'edit assets/src/builder/split.ts "// changed"' \
	"$pw tests/e2e/builder.spec.ts tests/e2e/cart.spec.ts tests/e2e/smoke.spec.ts -g "\'' builder\.spec\.ts (?:Steps (?:> )?picks a deck|opens the builder)$| cart\.spec\.ts | smoke\.spec\.ts '\' \
	'  browser tests/e2e/cart.spec.ts  (assets/src/builder/split.ts'"'"'s mapped importers reach most of its tests (tools/browser-map.json))'
check 'edit assets/src/builder/effect.ts "// changed"' "$builder" '! -g '
check 'edit assets/src/builder/alone.ts "// changed"' "$builder" '! -g '
# More than half a spec's tests, or a -g past the limit, runs the spec whole; two modules' tests are one -g.
check 'edit assets/src/builder/bar.ts "// changed"' \
	"$pw tests/e2e/builder.spec.ts tests/e2e/smoke.spec.ts" '  browser tests/e2e/builder.spec.ts  (the changes reach 6 of its 10 tests: run whole)' '! -g '
check 'edit assets/src/builder/nav.ts "// changed"; edit assets/src/builder/money.ts "// changed"' \
	"$pw tests/e2e/builder.spec.ts tests/e2e/cart.spec.ts tests/e2e/smoke.spec.ts -g "\'' builder\.spec\.ts (?:Steps (?:> )?picks a deck|opens the builder|x\.y \(z\))$| cart\.spec\.ts | smoke\.spec\.ts '\'
check 'edit assets/src/builder/nav.ts "// changed"; export CBUILD_GREP_LIMIT=10' \
	"$pw tests/e2e/builder.spec.ts tests/e2e/cart.spec.ts tests/e2e/smoke.spec.ts" \
	'  browser tests/e2e/builder.spec.ts  (its tests'"'"' titles pass the 10-character limit of a -g: run whole)' '! -g '
unset CBUILD_GREP_LIMIT
# D-1250: a spec that declares more tests than when the map was made runs whole, its new test with it.
check 'edit assets/src/builder/nav.ts "// changed"; printf "\ntest( %s, async () => {} );\n" "\"a new test\"" >> tests/e2e/builder.spec.ts' \
	"$pw tests/e2e/builder.spec.ts tests/e2e/cart.spec.ts tests/e2e/smoke.spec.ts" \
	'  browser tests/e2e/builder.spec.ts  (it declares more tests, or a title, than when the browser map was made: run whole)' '! -g '
# U2: a renamed test, its count the same, runs its spec whole, as the map has no title for it.
check 'edit assets/src/builder/nav.ts "// changed"; sed -i.bak "s/opens the builder/opens the builder again/" tests/e2e/builder.spec.ts && rm tests/e2e/builder.spec.ts.bak' \
	'  browser tests/e2e/builder.spec.ts  (it declares more tests, or a title, than when the browser map was made: run whole)' \
	"$pw tests/e2e/builder.spec.ts tests/e2e/cart.spec.ts tests/e2e/smoke.spec.ts"
# U3: a module the map runs whole runs the builder's specs, whoever imports it; one in the new list inherits.
check 'edit assets/src/builder/listed.ts "// changed"' "$builder" '! -g '
check 'edit assets/src/builder/added.ts "// changed"' \
	"$pw tests/e2e/builder.spec.ts tests/e2e/smoke.spec.ts -g "\'' builder\.spec\.ts (?:x\.y \(z\))$| smoke\.spec\.ts '\'
# A changed test's title and the map's tests run in one -g.
check 'edit assets/src/builder/money.ts "// changed"; sed -i.bak "s/go( 1 )/go( 2 )/" tests/e2e/builder.spec.ts && rm tests/e2e/builder.spec.ts.bak' \
	"$pw tests/e2e/builder.spec.ts tests/e2e/smoke.spec.ts -g "\''picks a deck \(the 8\.25\)| builder\.spec\.ts (?:x\.y \(z\))$| smoke\.spec\.ts '\'
# A shared root, a module the map doesn't know, and a new one the map already names run the builder's whole set.
check 'edit assets/src/builder/store-state.ts "// changed"' "$builder" '!3d.spec.ts'
check 'file assets/src/builder/fresh.ts "export const fresh = 1;"' "$builder"
check 'file assets/src/builder/later.ts "export const later = 1;"' "$builder"
check 'edit assets/src/builder/nav.ts "// changed"; rm tools/browser-map.json' "$builder"
check 'edit assets/src/admin/settle.ts "// changed"' \
	'+ npm run build' "$pw tests/e2e/build-tab.spec.ts"
# A new module nothing imports yet: grep finds no importer, which must not end the run (D-581).
check 'file assets/src/admin/form/lonely.ts "export const lonely = 1;"' \
	'+ npm run build' "$pw"
check 'sed -i.bak "s/go( 1 )/go( 2 )/" tests/e2e/builder.spec.ts && rm tests/e2e/builder.spec.ts.bak' \
	"$pw tests/e2e/builder.spec.ts -g 'picks a deck \\(the 8\\.25\\)'" '!opens the builder'
check 'sed -i.bak "s/About the deck/About a deck/" tests/e2e/builder.spec.ts && rm tests/e2e/builder.spec.ts.bak' \
	"$pw tests/e2e/builder.spec.ts -g 'picks a deck \\(the 8\\.25\\)'"
check 'printf "\ntest( %s, async () => {} );\n" "\"a new test\"" >> tests/e2e/builder.spec.ts' \
	"$pw tests/e2e/builder.spec.ts -g 'a new test'"
check 'sed -i.bak "s/const helper/const finder/" tests/e2e/builder.spec.ts && rm tests/e2e/builder.spec.ts.bak' \
	"$pw tests/e2e/builder.spec.ts" '! -g '
check 'edit tests/e2e/support/login.ts "// changed"' \
	"$pw tests/e2e/check.spec.ts"
# U1: a class the browser drives through what it serves runs the specs that load it, its users followed up.
check 'edit src/Service/StateMaker.php "// changed"' \
	"$builder" '  browser tests/e2e/builder.spec.ts  (src/Rest/StateRoute.php is a REST route the builder reads, and uses src/Service/StateMaker.php)'
check 'edit src/Domain/Price.php "// changed"' \
	"$pw tests/e2e/cart.spec.ts tests/e2e/checkout.spec.ts" '!builder.spec.ts'
check 'edit src/Admin/SettingsPage.php "// changed"' \
	"$pw tests/e2e/settings.spec.ts" '  browser tests/e2e/settings.spec.ts  (src/Admin/SettingsPage.php is named after it)'
check 'edit src/Adapter/WpThings.php "// changed"' '!npx playwright'
check 'edit tests/Support/IntegrationTestCase.php "// changed"' \
	'+ bash tools/integration.sh' '!--filter'
check 'edit src/Service/Metered.php "// changed"' \
	'+ bash tools/integration.sh --filter MeterReaderTest' '!integration, whole suite'
check 'edit src/Service/Dial.php "// changed"' \
	'+ bash tools/integration.sh --filter PanelTest' '!integration, whole suite'
check 'edit src/Domain/Lonely.php "// changed"' \
	'+ bash tools/integration.sh' '!--filter' '!npx playwright'
check 'edit src/Adapter/WpThings.php "// changed"' \
	'+ bash tools/integration.sh --filter ThingsTest'
check 'sed -i.bak "s/BOUND = array(/BOUND = array( Port\\\\Things::class => Adapter\\\\WpThings::class,/" src/Container.php && rm src/Container.php.bak' \
	'+ bash tools/integration.sh --filter ThingsTest'
check 'edit schema/state.json " "' \
	'+ bash tools/integration.sh --filter StateRouteTest' "$builder" '!npm run build'
# S2: a plan past the whole Chromium step's cost (every declared test, twice) runs that step instead, and
# --browser-only leaves it to its caller.
# An admin stylesheet no spec is named after runs every spec, on every engine: past the cost.
check 'edit assets/src/admin/form/style.css ".y { color: blue; }"' \
	"$pw" '!--project=firefox' '!fr-ca' \
	"The plan runs 29 tests on 6 projects, 174 in all, past the whole Chromium step's 58: that step runs instead, and the other projects are left to verify.sh --full's set and CI."
edit assets/src/admin/form/style.css '.y { color: blue; }'
count=$((count + 1))
code=0
bash tools/focused.sh --dry-run --browser-only > /dev/null 2>&1 || code=$?
git reset -q --hard
if [ "$code" -ne 3 ]; then
	echo "focused self-test: --browser-only past the whole step's cost exited ${code}, not 3"
	status=1
fi
# D-919: a stylesheet adds every engine; words add fr-ca and rtl; the French .po alone runs fr-ca on every spec.
check 'edit assets/src/builder/style.scss ".x { color: blue; }"' \
	'+ npm run build' "$pw $engines tests/e2e/builder.spec.ts tests/e2e/cart.spec.ts" \
	'  browser project firefox-desktop  (assets/src/builder/style.scss is a stylesheet)' '!fr-ca'
# D-3860: a builder module that handles input adds every engine to its specs; a module not listed adds none.
check 'edit assets/src/builder/grab.ts "// changed"' \
	"$pw $engines tests/e2e/3d.spec.ts tests/e2e/smoke.spec.ts" \
	'  browser project firefox-desktop  (assets/src/builder/grab.ts handles the shopper'"'"'s input (tools/engine-input.txt))' \
	'  browser project firefox-phone  (assets/src/builder/grab.ts handles the shopper'"'"'s input (tools/engine-input.txt))' \
	'  browser project webkit-desktop  (assets/src/builder/grab.ts handles the shopper'"'"'s input (tools/engine-input.txt))' \
	'  browser project webkit-phone  (assets/src/builder/grab.ts handles the shopper'"'"'s input (tools/engine-input.txt))' '!fr-ca'
check 'edit assets/src/builder/ar-view.ts "// changed"' "$pw tests/e2e/3d.spec.ts tests/e2e/smoke.spec.ts" '!firefox' '!webkit'
# Past the whole Chromium step's cost on every engine, the engines go and its specs stay on Chromium, as a partial's.
jq '.modules["assets/src/builder/grab.ts"] = { "tests/e2e/many.spec.ts": "whole" }' tools/browser-map.json > "$work.wide-map.json"
check 'export CBUILD_BROWSER_MAP="$work.wide-map.json"; edit assets/src/builder/grab.ts "// changed"' \
	"$pw tests/e2e/many.spec.ts tests/e2e/smoke.spec.ts" '!--project=firefox' '!tests/e2e/builder.spec.ts' \
	'The plan runs 21 tests on 6 projects, 126 in all, past the whole Chromium step'"'"'s 58: the engines are left to verify.sh --full'"'"'s set and CI.'
unset CBUILD_BROWSER_MAP
rm -f "$work.wide-map.json"
# D-3746: a piece partial runs its blocks' specs and smoke's on every engine, not the builder's whole set.
check 'edit assets/src/builder/style/_bar.scss ".cbuild__bar { color: blue; }"' \
	'+ npm run build' "$pw $engines tests/e2e/cart.spec.ts tests/e2e/smoke.spec.ts" \
	'  browser project webkit-phone  (assets/src/builder/style/_bar.scss is a stylesheet)' '!builder.spec.ts' '!fr-ca'
check 'edit assets/src/builder/style/_tokens.scss ".cbuild { color: blue; }"' "$pw $engines tests/e2e/builder.spec.ts tests/e2e/cart.spec.ts" \
	'  browser tests/e2e/builder.spec.ts  (assets/src/builder/style/_tokens.scss is the builder'"'"'s, which the browser map runs whole or doesn'"'"'t know)'
check 'edit assets/src/builder/style/_unmapped.scss ".cbuild__unmapped { color: blue; }"' "$pw $engines tests/e2e/builder.spec.ts tests/e2e/cart.spec.ts"
# Its specs on every engine can cost more than the whole Chromium step: the engines go, the specs stay on Chromium.
check 'edit assets/src/builder/style/_wide.scss ".cbuild-many { color: blue; }"' \
	"$pw tests/e2e/many.spec.ts tests/e2e/smoke.spec.ts" '!--project=firefox' '!tests/e2e/builder.spec.ts' \
	'The plan runs 21 tests on 6 projects, 126 in all, past the whole Chromium step'"'"'s 58: the engines are left to verify.sh --full'"'"'s set and CI.'
# A partial no spec names has nothing to run, so it runs whole too.
check 'edit assets/src/builder/style/_ghost.scss ".cbuild__ghost { color: blue; }"' "$pw $engines tests/e2e/builder.spec.ts tests/e2e/cart.spec.ts"
check 'edit assets/src/builder/view.ts "const said = __( '"'"'Picked'"'"', '"'"'creative-skateboard-builder'"'"' );"' \
	"$pw $words tests/e2e/builder.spec.ts tests/e2e/cart.spec.ts" '  browser project rtl  (assets/src/builder/view.ts changes a translated string)' '!firefox'
check 'edit src/Front/Helper.php "// esc_html__( '"'"'Picked'"'"', '"'"'creative-skateboard-builder'"'"' );"' \
	"$pw $words tests/e2e/builder.spec.ts tests/e2e/cart.spec.ts"
check 'edit languages/creative-skateboard-builder-fr_CA.po "msgstr \"Planche\""' \
	'+ npx playwright test --project=fr-ca' '  browser project fr-ca  (languages/creative-skateboard-builder-fr_CA.po is the French translation)' '!chromium' '!rtl'
# D-1035: a new file larger than a pipe holds, its translated string first. `cat file | grep -q` stopped at the string
# while cat was still writing, and under pipefail the broken pipe read as no words, so fr-ca and rtl were left out.
check 'edit assets/src/builder/picked.ts "const said = __( '"'"'Picked'"'"', '"'"'creative-skateboard-builder'"'"' );"; awk '"'"'BEGIN { for ( i = 0; i < 4000; i++ ) print "// filler, so the file is larger than a pipe holds" }'"'"' >> assets/src/builder/picked.ts' \
	"$pw $words tests/e2e/builder.spec.ts tests/e2e/cart.spec.ts"
check 'edit src/Front/Helper.php "// no words"' \
	"$builder" '!fr-ca' '!firefox'
check 'edit composer.json " "' \
	"Not run: a change above can't be mapped to some of the tests. Run the full /verify." '!+ '
check 'edit tools/integration.sh "# changed"' \
	"Not run: a change above can't be mapped to some of the tests. Run the full /verify."
check 'edit playwright.config.ts "// changed"' \
	"$pw" '!tools/integration.sh'
# S3: a static tool's config runs no integration or browser test, never the whole browser step.
check 'edit phpstan.neon "# changed"; edit .stylelintrc.json " "' \
	'No integration or browser test covers these changes. Run the full /verify.' '!full /verify:' '!+ '
# U4: a fixture an integration test reads runs that test; one none reads runs nothing.
check 'edit tests/Fixtures/previous-schemas/state.json " "' \
	'+ bash tools/integration.sh --filter RollbackTest' '!full /verify:'
check 'edit tests/Fixtures/api-surface.json " "' \
	'No integration or browser test covers these changes. Run the full /verify.'
check 'edit docs/NOTES.md "more"' \
	'No integration or browser test covers these changes. Run the full /verify.' '!+ '
check 'edit tools/gates.sh "# changed"' \
	'No integration or browser test covers these changes. Run the full /verify.'
check 'test_class NewTest' \
	'+ bash tools/integration.sh --filter NewTest'
# shellcheck disable=SC2016 # expanded by check's eval
check 'for t in OneTest TwoTest ThreeTest FourTest BuilderPageTest CheckScreenTest StateRouteTest MeterReaderTest PanelTest; do edit "tests/Integration/$t.php" "// changed"; done' \
	'+ bash tools/integration.sh' '!--filter'
check 'true' 'Nothing changed since HEAD.'
# A base ref: what was committed since, with a clean working tree.
edit src/Front/Helper.php '// committed'
git commit -qam 'a commit'
base_ref=HEAD~1
check 'true' '+ bash tools/integration.sh --filter BuilderPageTest' "$builder"
base_ref=''

# S4 (D-1537): a plain run whose browser tests pass stamps the tree, and --browser-only on the same tree and lane runs
# nothing; an edit, another lane or a failed run leaves no match, and the tests run.
s4="$work.s4"
stub="$s4/bin"
mkdir -p "$stub"
printf '#!/usr/bin/env bash\necho "npx $*" >> "%s/npx.log"\n[ ! -f "%s/npx-fails" ]\n' "$s4" "$s4" > "$stub/npx"
printf '#!/usr/bin/env bash\nexit 0\n' > "$stub/curl"
printf '#!/usr/bin/env bash\nexit 0\n' > "$stub/npm"
chmod +x "$stub/npx" "$stub/curl" "$stub/npm"
focused() { PATH="$stub:$PATH" bash tools/focused.sh "$@" > "$s4/focused.out" 2>&1; }
# shellcheck disable=SC2329 # called in stamped()'s eval.
npx_runs() { grep -c . "$s4/npx.log" 2> /dev/null || true; }
stamped() { # <case's words> <the condition>
	count=$((count + 1))
	if ! eval "$2"; then echo "focused self-test: S4: $1"; cat "$s4/focused.out"; status=1; fi
}
# tmp/ is ignored, as the plugin's .gitignore ignores it.
printf 'tmp/\n' > .gitignore && git add .gitignore && git commit -qm 'tmp ignored'
edit assets/src/builder/nav.ts '// stamped'
: > "$s4/npx.log"
focused || true
stamped "a plain run runs Playwright once and stamps the tree" '[ "$(npx_runs)" = 1 ] && [ -s tmp/focused-pass ]'
focused --browser-only || true
stamped "--browser-only on the same tree runs nothing, saying why" '[ "$(npx_runs)" = 1 ] && grep -q "not run again" "$s4/focused.out"'
CBUILD_PORT=9123 focused --browser-only || true
stamped "--browser-only on another lane runs the tests" '[ "$(npx_runs)" = 2 ]'
focused || true
edit assets/src/builder/nav.ts '// edited after'
focused --browser-only || true
stamped "--browser-only after an edit runs the tests" '[ "$(npx_runs)" = 4 ]'
touch "$s4/npx-fails"
focused || true
rm "$s4/npx-fails"
stamped "a failed run stamps nothing" '[ "$(npx_runs)" = 5 ] && [ ! -e tmp/focused-pass ]'
focused --browser-only || true
stamped "and --browser-only then runs the tests" '[ "$(npx_runs)" = 6 ]'
# D-3777: --integration-only, the handback's run where it hands the browser step to CI's full set: the plan as before,
# no Playwright and no browser site asked for, and a line that says where the browser tests went.
edit assets/src/builder/nav.ts '// integration only'
: > "$s4/npx.log"
printf '#!/usr/bin/env bash\nexit 1\n' > "$stub/curl"
focused --integration-only || true
stamped "--integration-only runs no Playwright, needs no browser site, and says the browser tests are CI's (D-3777)" '[ "$(npx_runs)" = 0 ] && grep -q "^The browser tests are left to CI.s full set on the branch" "$s4/focused.out" && ! grep -q "browser site isn" "$s4/focused.out"'
stamped "and still prints the browser tests it would have run" 'grep -q "^  browser tests/e2e/" "$s4/focused.out"'
printf '#!/usr/bin/env bash\nexit 0\n' > "$stub/curl"
stamped "--integration-only with --browser-only is refused" '! PATH="$stub:$PATH" bash tools/focused.sh --integration-only --browser-only > /dev/null 2>&1'
git reset -q --hard
git clean -qfd

# tools/browser-map-refresh.sh finds the run its dispatch made by GitHub's numbers and the branch's head, not by this
# Mac's clock against GitHub's (ALL-I2-14, D-3364): the stand-in gh dates every run in 2000, as a clock a minute ahead
# of GitHub's saw a run made just now, and lists an older run and one on another commit beside it.
refresh="$work.refresh"
mkdir -p "$refresh/repo/tools" "$refresh/bin"
cp "$here/browser-map-refresh.sh" "$refresh/repo/tools/"
git -C "$refresh/repo" init -q -b coverage
git -C "$refresh/repo" -c user.name=t -c user.email=t@example.com commit -q --allow-empty -m one
git init -q --bare "$refresh/origin.git"
git -C "$refresh/repo" remote add origin "$refresh/origin.git"
git -C "$refresh/repo" push -q origin coverage
head_sha="$(git -C "$refresh/repo" rev-parse HEAD)"
printf '[{"databaseId":100,"headSha":"%s","createdAt":"2000-01-01T00:00:00Z"},{"databaseId":90,"headSha":"other","createdAt":"2000-01-01T00:00:00Z"}]' "$head_sha" > "$refresh/runs"
cat > "$refresh/bin/gh" << 'STUB'
#!/usr/bin/env bash
case "$1 $2" in
	'workflow run')
		jq --arg head "$FAKE_HEAD" '[{databaseId: 101, headSha: "other", createdAt: "2000-01-01T00:00:00Z"}, {databaseId: 102, headSha: $head, createdAt: "2000-01-01T00:00:00Z"}] + .' "$FAKE_RUNS" > "$FAKE_RUNS.new"
		mv "$FAKE_RUNS.new" "$FAKE_RUNS" ;;
	'run list')
		while [ "$1" != --jq ]; do shift; done
		jq -r "$2" "$FAKE_RUNS" ;;
	'run download')
		while [ "$1" != -D ]; do shift; done
		mkdir -p "$2/coverage-map-1" ;;
esac
STUB
printf '#!/usr/bin/env bash\nexit 0\n' > "$refresh/bin/sleep"
chmod +x "$refresh/bin/gh" "$refresh/bin/sleep"
count=$((count + 1))
refreshed=0
( cd "$refresh/repo" && PATH="$refresh/bin:$PATH" CBUILD_GH="$refresh/bin/gh" CBUILD_REFRESH_WAIT=0 FAKE_RUNS="$refresh/runs" FAKE_HEAD="$head_sha" \
	bash tools/browser-map-refresh.sh coverage ) > "$refresh/out" 2>&1 || refreshed=$?
if [ "$refreshed" != 1 ] || ! grep -qxF 'Coverage run 102 on coverage.' "$refresh/out" || ! grep -qF "Run 102 uploaded 1 of the four parts" "$refresh/out"; then
	echo "focused self-test: the coverage map's refresh did not take run 102, the one its dispatch made on the head:"
	cat "$refresh/out"; status=1
fi

# D-3740: the check names a class no test reaches, and passes on the plugin's own tree.
count=$((count + 1))
planted="$(node tools/php-tests.mjs --check 2>&1 || true)"
case "$planted" in
	*'src/Domain/Lonely.php: no integration test reaches it'*) named=1 ;;
	*) named=0 ;;
esac
case "$planted" in *src/Service/Metered.php*) named=0 ;; esac
if [ "$named" -eq 0 ]; then
	echo "focused self-test: tools/php-tests.mjs --check did not name Lonely alone among the wired and constructor-typed classes:"; echo "$planted"; status=1
fi
count=$((count + 1))
if ! ( cd "$here/.." && node tools/php-tests.mjs --check > "$work.check" 2>&1 ); then
	echo "focused self-test: tools/php-tests.mjs --check fails on the plugin's own tree:"; cat "$work.check"; status=1
fi
rm -f "$work.check"

# D-3860: every module the plugin's engine-input list names is in the tree.
count=$((count + 1))
while IFS= read -r listed; do
	[ -f "$here/../$listed" ] || { echo "focused self-test: tools/engine-input.txt names $listed, which is not in the tree"; status=1; }
done < <(sed 's/#.*//; s/[[:space:]]*$//; /^$/d' "$here/engine-input.txt")

if [ "$status" -eq 0 ]; then echo "Focused tests self-test: ${count} cases."; fi
exit "$status"
