// The duplication gate (D-895, D-1033, D-1103): jscpd in weak mode, comments left out, over the plugin's PHP, its
// templates and the builder's and the admin's TypeScript and styles, the generated types left out. It fails on any
// clone that is not in tools/duplication-baseline.json, naming it, on a baseline clone that is gone, so the list is
// cut down as each is removed, and on a baseline clone with no reason beside it. A clone is known by its two files and
// its length, not its lines, so an edit above it does not count as a new clone.
//
// A second scope reads the tests and the tools (ALL-J-5, ALL-K-1, D-2882), against a baseline of its own,
// tools/duplication-tests-baseline.json: the fixtures, generated JSON and the browser tests' snapshots are data and left
// out. Each of its clones has a reason of its own too (D-3468); those there when the gate first read them share the
// sentence that says so.
//
// The ratchet (the 1.11.0 baseline review, D-3468). Each list is read at `git merge-base origin/main HEAD` as well, or
// at CBUILD_DUPLICATION_BASE, and a clone listed now that the base's list does not hold fails, counted as a multiset,
// unless it is a listed clone that only got shorter (the same two files, fewer lines than a clone the base listed that
// is gone) or its reason is an admission, `Admitted by D-<n>: …`, of a decision docs/DECISIONS.md holds. `--update`
// writes that reason: it refuses to add a clone without `--admit "D-<n>"`. So the lists only shrink, but by a decision.
//
// A file's head is no clone (D-3470): the `<?php` line, its docblock, `declare`, the namespace, the `use` lines, the
// direct-access guard and the class line, or a module's imports, are the same from file to file and no code can share
// them. A clone that lies wholly inside both files' heads is left out before the lists are read.
//
//   node tools/duplication.mjs                          the gate, both scopes
//   node tools/duplication.mjs --update                 rewrites each baseline, keeping each reason: after a clone is
//                                                       removed or shortened
//   node tools/duplication.mjs --update --admit D-<n>   the same, and lets in the clones found that are not listed,
//                                                       each with D-<n> as its reason
//
// CBUILD_DUPLICATION_REPORTS names a folder holding `<scope's baseline file name>.report.json` for each scope, read in
// place of jscpd's run, for the self-test (tools/duplication-selftest.sh).
import { execFileSync } from 'node:child_process';
import {
	existsSync,
	readdirSync,
	mkdtempSync,
	readFileSync,
	rmSync,
	writeFileSync,
} from 'node:fs';
import { tmpdir } from 'node:os';
import { basename, join, relative } from 'node:path';

const scopes = [
	{
		name: 'the plugin',
		paths: [ 'src', 'assets/src', 'templates' ],
		ignore: '**/assets/src/types/**',
		baseline: 'tools/duplication-baseline.json',
	},
	{
		name: 'the tests and tools',
		paths: [ 'tests', 'tools' ],
		ignore: '**/tests/Fixtures/**,**/__snapshots__/**,**/vendor/**,**/node_modules/**,**/*.json',
		baseline: 'tools/duplication-tests-baseline.json',
	},
];

const ADMITTED = /^Admitted by (D-\d+)\b/;
const updating = process.argv.includes( '--update' );
const admitAt = process.argv.indexOf( '--admit' );
const admit = admitAt === -1 ? '' : String( process.argv[ admitAt + 1 ] ?? '' );

const file = ( side ) => relative( process.cwd(), side.name );
const key = ( clone ) =>
	[ file( clone.firstFile ), file( clone.secondFile ) ]
		.sort()
		.join( ' <-> ' ) + ` (${ clone.lines } lines)`;
const pairOf = ( clone ) => clone.replace( / \(\d+ lines\)$/, '' );
const linesOf = ( clone ) => Number( clone.match( /\((\d+) lines\)$/ )?.[ 1 ] );

// The decisions the repository holds, by number: docs/DECISIONS.md's `### D-n` entries, or, once the decisions are one
// file each (D-3780), each file's `# D-n` title in docs/decisions/.
const decisions = () => {
	const folder = 'docs/decisions';
	const texts = existsSync( folder )
		? readdirSync( folder )
				.filter( ( name ) => /^D-\d+\.md$/.test( name ) )
				.map( ( name ) =>
					readFileSync( `${ folder }/${ name }`, 'utf8' )
				)
		: [];
	if ( existsSync( 'docs/DECISIONS.md' ) ) {
		texts.push( readFileSync( 'docs/DECISIONS.md', 'utf8' ) );
	}
	return new Set(
		texts.flatMap( ( text ) =>
			[ ...text.matchAll( /^(?:#|###) (D-\d+) /gm ) ].map(
				( found ) => found[ 1 ]
			)
		)
	);
};

/**
 * How many lines open a file with its head alone: blank lines and comments, and for PHP the `<?php` line, `declare`,
 * the namespace, the `use` lines, the direct-access guard, attributes and the class line with its brace; for a module,
 * its imports, each whole however many lines it takes.
 *
 * @param {string} path The file.
 * @return {number} The head's last line, 0 where there is none.
 */
export const headOf = ( path ) => {
	let lines;
	try {
		lines = readFileSync( path, 'utf8' ).split( '\n' );
	} catch {
		return 0;
	}
	const php =
		/^\s*$|^<\?php\b|^\s*(\/\*\*?|\*|\*\/|\/\/|#\[)|^declare\s*\(|^namespace\s|^use\s[^;]+;$|^if \( ! defined\( 'ABSPATH' \) \) \{$|^\s*exit;$|^\}$|^(final\s+|abstract\s+|readonly\s+)*(class|interface|trait|enum)\s|^\{$/;
	const module = /^\s*$|^\s*(\/\*\*?|\*|\*\/|\/\/)|^['"]use strict['"];$/;
	const isPhp = path.endsWith( '.php' );
	let inImport = false;
	for ( let at = 0; at < lines.length; at++ ) {
		const line = lines[ at ];
		if ( isPhp ) {
			if ( ! php.test( line ) ) {
				return at;
			}
			continue;
		}
		if ( inImport ) {
			inImport =
				! /from\s+['"][^'"]+['"];?\s*$|^\s*['"][^'"]+['"];?\s*$/.test(
					line
				);
			continue;
		}
		if (
			/^(import|export)\b.*\bfrom\s+['"][^'"]+['"];?\s*$|^import\s+['"][^'"]+['"];?\s*$/.test(
				line
			)
		) {
			continue;
		}
		if ( /^(import|export)\b[^'"]*\{[^}]*$/.test( line ) ) {
			inImport = true;
			continue;
		}
		if ( ! module.test( line ) ) {
			return at;
		}
	}
	return lines.length;
};

// Whether a clone lies wholly inside both files' heads (D-3470).
const headOnly = ( clone ) =>
	[ clone.firstFile, clone.secondFile ].every(
		( side ) => side.end <= headOf( side.name )
	);

// jscpd's report for a scope's paths, or the self-test's stand-in.
const read = ( scope ) => {
	const reports = process.env.CBUILD_DUPLICATION_REPORTS;
	if ( reports ) {
		return JSON.parse(
			readFileSync(
				join( reports, `${ basename( scope.baseline ) }.report.json` ),
				'utf8'
			)
		);
	}
	const out = mkdtempSync( join( tmpdir(), 'cbuild-jscpd-' ) );
	try {
		execFileSync(
			'npx',
			[
				'--no-install',
				'jscpd',
				...scope.paths,
				'--ignore',
				scope.ignore,
				'--mode',
				'weak',
				'--min-tokens',
				'70',
				'--reporters',
				'json',
				'--output',
				out,
				'--absolute',
				'--silent',
			],
			{ stdio: [ 'ignore', 'ignore', 'inherit' ] }
		);
		return JSON.parse(
			readFileSync( join( out, 'jscpd-report.json' ), 'utf8' )
		);
	} finally {
		rmSync( out, { recursive: true, force: true } );
	}
};

// The base the ratchet reads each list at: CBUILD_DUPLICATION_BASE, else the merge base with origin/main.
const base = () => {
	const named = process.env.CBUILD_DUPLICATION_BASE;
	try {
		return execFileSync(
			'git',
			named
				? [ 'rev-parse', '--verify', `${ named }^{commit}` ]
				: [ 'merge-base', 'origin/main', 'HEAD' ],
			{ encoding: 'utf8', stdio: [ 'ignore', 'pipe', 'ignore' ] }
		).trim();
	} catch {
		return '';
	}
};

// A list as the base holds it: its clones, none where the base has no such file.
const listedAt = ( commit, path ) => {
	try {
		return (
			JSON.parse(
				execFileSync( 'git', [ 'show', `${ commit }:${ path }` ], {
					encoding: 'utf8',
					stdio: [ 'ignore', 'pipe', 'ignore' ],
					maxBuffer: 64 * 1024 * 1024,
				} )
			).clones ?? []
		);
	} catch {
		return [];
	}
};

// Each of `now` not in `before`, as multisets.
const beyond = ( now, before ) => {
	const left = [ ...before ];
	return now.filter( ( clone ) => {
		const index = left.indexOf( clone );
		if ( index === -1 ) {
			return true;
		}
		left.splice( index, 1 );
		return false;
	} );
};

/**
 * The clones listed since the base that no rule lets in: a clone that only got shorter is let in once for each listed
 * clone of the same two files and more lines that is gone, and an admitted one where its decision is held.
 *
 * @param {string[]} listed  The list now.
 * @param {string[]} before  The base's list.
 * @param {Object}   reasons Each clone's reason.
 * @return {string[]} The clones refused, each with why.
 */
const grown = ( listed, before, reasons ) => {
	const added = beyond( listed, before );
	const gone = beyond( before, listed );
	const held = decisions();
	const refused = [];
	for ( const clone of added ) {
		const shorter = gone.findIndex(
			( was ) =>
				pairOf( was ) === pairOf( clone ) &&
				linesOf( was ) > linesOf( clone )
		);
		if ( shorter !== -1 ) {
			gone.splice( shorter, 1 );
			continue;
		}
		const admitted = String( reasons[ clone ] ?? '' ).match( ADMITTED );
		if ( admitted && held.has( admitted[ 1 ] ) ) {
			continue;
		}
		refused.push(
			admitted
				? `${ clone }: admitted by ${ admitted[ 1 ] }, which docs/DECISIONS.md does not hold`
				: `${ clone }: listed since the base, with no decision that admits it`
		);
	}
	return refused;
};

// One scope's --update: the clones found, each keeping its reason; a clone not listed needs --admit.
const update = ( scope, found, kept ) => {
	const reasons = kept.reasons ?? {};
	const added = beyond( found, kept.clones ?? [] ).filter(
		( clone ) =>
			! ( clone in reasons ) &&
			! ( kept.clones ?? [] ).some(
				( was ) =>
					pairOf( was ) === pairOf( clone ) &&
					linesOf( was ) > linesOf( clone ) &&
					! found.includes( was )
			)
	);
	if ( added.length > 0 && ! /^D-\d+$/.test( admit ) ) {
		for ( const clone of added ) {
			console.error( `Not listed: ${ clone }.` );
		}
		console.error(
			`Duplication, ${ scope.name }: --update lists no new clone. Make it one piece of code, or record why it stays in docs/DECISIONS.md and run --update --admit D-<n>.`
		);
		return false;
	}
	const shared = String( kept.reason ?? '' );
	const reasonOf = ( clone ) => {
		if ( clone in reasons ) {
			return reasons[ clone ];
		}
		const was = ( kept.clones ?? [] ).find(
			( listed ) =>
				pairOf( listed ) === pairOf( clone ) && listed in reasons
		);
		if ( was && ! added.includes( clone ) ) {
			return reasons[ was ];
		}
		if ( added.includes( clone ) ) {
			return `Admitted by ${ admit }: see the decision.`;
		}
		return shared;
	};
	const written = {
		clones: found,
		reasons: Object.fromEntries(
			[ ...new Set( found ) ].map( ( clone ) => [
				clone,
				reasonOf( clone ),
			] )
		),
	};
	writeFileSync(
		scope.baseline,
		JSON.stringify( written, null, '\t' ) + '\n'
	);
	console.log(
		`Duplication, ${ scope.name }: the baseline holds ${ found.length } clones${ added.length > 0 ? `, ${ added.length } admitted by ${ admit }` : '' }.`
	);
	return true;
};

// One scope against its baseline: true where it holds, or where --update wrote it.
const held = ( scope ) => {
	const report = read( scope );
	const duplicates = report.duplicates.filter(
		( clone ) => ! headOnly( clone )
	);
	const found = duplicates.map( key ).sort();
	const where = new Map(
		duplicates.map( ( clone ) => [
			key( clone ),
			`${ file( clone.firstFile ) }:${ clone.firstFile.start } and ${ file( clone.secondFile ) }:${ clone.secondFile.start }`,
		] )
	);
	const kept = JSON.parse( readFileSync( scope.baseline, 'utf8' ) );
	const reasons = kept.reasons ?? {};

	if ( updating ) {
		return update( scope, found, kept );
	}

	const baseline = kept.clones;
	const unexplained = [ ...new Set( baseline ) ].filter(
		( clone ) => '' === String( reasons[ clone ] ?? '' ).trim()
	);
	const remaining = [ ...baseline ];
	const added = [];
	for ( const clone of found ) {
		const index = remaining.indexOf( clone );
		if ( index === -1 ) {
			added.push( clone );
		} else {
			remaining.splice( index, 1 );
		}
	}
	for ( const clone of added ) {
		console.error(
			`New clone: ${ where.get( clone ) } (${ clone.split( ' (' )[ 1 ] }. Make it one piece of code.`
		);
	}
	for ( const clone of remaining ) {
		console.error(
			`Gone from the code: ${ clone }. Run node tools/duplication.mjs --update so it cannot come back.`
		);
	}
	for ( const clone of unexplained ) {
		console.error(
			`No reason in the baseline for: ${ clone }. Say why it stays, and which item cuts it.`
		);
	}
	const commit = base();
	const refused = commit
		? grown( baseline, listedAt( commit, scope.baseline ), reasons )
		: [
				`${ scope.baseline }: no base to read it at; fetch origin/main, or name one in CBUILD_DUPLICATION_BASE`,
			];
	for ( const why of refused ) {
		console.error( `Grown since the base: ${ why }.` );
	}
	const total = report.statistics.total;
	const summary = `${ found.length } clones, ${ total.percentage.toFixed( 2 ) } % of ${ total.lines } lines (weak mode)`;
	if (
		added.length > 0 ||
		remaining.length > 0 ||
		unexplained.length > 0 ||
		refused.length > 0
	) {
		console.error(
			`Duplication, ${ scope.name }: ${ summary }, against ${ baseline.length } in the baseline.`
		);
		return false;
	}
	console.log(
		`Duplication, ${ scope.name }: ${ summary }, as the baseline, which has not grown since ${ commit.slice( 0, 8 ) }.`
	);
	return true;
};

if (
	process.argv[ 1 ] &&
	import.meta.url.endsWith( basename( process.argv[ 1 ] ) )
) {
	if ( admitAt !== -1 && ! updating ) {
		console.error( 'Duplication: --admit goes with --update.' );
		process.exit( 2 );
	}
	// Every scope is read, so one run names every new clone.
	const results = scopes.map( held );
	process.exit( results.every( Boolean ) ? 0 : 1 );
}
