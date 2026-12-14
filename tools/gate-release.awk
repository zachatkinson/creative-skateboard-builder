# Gate 9 on .github/workflows/release.yml, gate 10 on it and on ci.yml (tools/gates.sh; D-043, D-048, D-2465). The
# workflow's file name comes in as `workflow`.
#
# Gate 9. A job that holds a secret runs gh and nothing of the repository's or of any package. It is an allow-list:
# such a job may use actions/download-artifact, and actions/attest to sign, and no other action, may not name a shell,
# and every command its scripts run must be one of: gh, test, echo, printf, base64, jq, exit, true. A secret named
# outside a job (a workflow-level env) reaches every job, so it fails too. A job holds a secret where it names one, where
# its own `permissions:` grant a write scope, or where it names `github.token` and the workflow's permissions grant one:
# the token GitHub gives the run can then write (the 1.11.0 audit's ALL-I2-9, D-3366). `github.token` under read
# scopes alone, as release.yml's ci job has it to read CI's runs, is not held to the list.
#
# Gate 10. The job that runs tools/release-dry-run.sh installs Composer's and npm's packages first, as the CI job
# that runs the same script does: the script loads the plugin's autoloader. And where the dry run runs whatever an
# earlier step did (`!cancelled()` or `always()`), every install runs then too: it comes before any step that can fail,
# or carries such a condition of its own. CI's mutation job set up Node and ran `npm ci` after Infection, so Infection's
# failure skipped them and the dry run met no wp-scripts ("could not determine executable to run"; CI run
# 48201528527, D-2465).
#
# Portable awk (BWK awk on macOS, mawk and gawk on Linux): no gawk extensions.

function indent_of( line,    n ) {
	n = match( line, /[^ ]/ )
	return n ? n - 1 : length( line )
}

function allowed( word ) {
	return word ~ /^(gh|test|echo|printf|base64|jq|exit|true)$/
}

function end_word() {
	if ( word == "" ) return
	if ( cmdpos ) {
		if ( word ~ /^(if|then|else|elif|fi|!)$/ ) {
			# A keyword: the next word is still a command.
		} else if ( word ~ /^[A-Za-z_][A-Za-z0-9_]*=/ ) {
			# An assignment: the next word is still a command (VAR=x gh ...), or there is none.
		} else {
			if ( ! allowed( word ) ) bad[job] = bad[job] "\n  runs: " word
			cmdpos = 0
		}
	}
	word = ""
}

# One line of a script. The quote and substitution state carries from line to line.
function scan( line,    i, c, n, top ) {
	n = length( line )
	for ( i = 1; i <= n; i++ ) {
		c   = substr( line, i, 1 )
		top = stack[depth]
		if ( top == "S" ) {
			if ( c == "'" ) depth--
			continue
		}
		if ( c == "$" && substr( line, i + 1, 1 ) == "(" ) {
			# The word the substitution sits in is kept, and its own first word is a command.
			saved[depth]     = cmdpos
			savedword[depth] = word
			stack[++depth]   = "C"
			cmdpos = 1
			word   = ""
			i++
			continue
		}
		if ( c == "$" && substr( line, i + 1, 1 ) == "{" ) {
			# A parameter expansion: to its closing brace.
			while ( i <= n && substr( line, i, 1 ) != "}" ) i++
			if ( top != "D" ) word = word "x"
			continue
		}
		if ( top == "D" ) {
			if ( c == "\\" ) { i++; continue }
			if ( c == "\"" ) depth--
			continue
		}
		# Normal text, at the top or inside $( ).
		if ( c == "\\" ) { word = word "x"; i++; continue }
		if ( c == "'" ) { word = word "<quoted>"; stack[++depth] = "S"; continue }
		if ( c == "\"" ) { word = word "<quoted>"; stack[++depth] = "D"; continue }
		if ( c == ")" && top == "C" ) {
			end_word()
			depth--
			cmdpos = saved[depth]
			word   = savedword[depth] "x"
			continue
		}
		if ( c == " " || c == "\t" ) { end_word(); continue }
		# A redirection to a descriptor (2>&1) is part of its word, not a new command.
		if ( c == "&" && substr( line, i - 1, 1 ) == ">" ) { word = word c; continue }
		if ( c == ";" || c == "|" || c == "&" || c == "{" || c == "}" || c == "(" || c == ")" ) {
			end_word()
			cmdpos = 1
			continue
		}
		if ( c == "#" && word == "" ) break
		word = word c
	}
	end_word()
	# A new line is a new command, unless this one ended in a backslash or inside quotes.
	if ( line !~ /\\$/ && stack[depth] != "S" && stack[depth] != "D" ) cmdpos = 1
}

function start_script() {
	depth = 0
	stack[0] = "N"
	cmdpos = 1
	word = ""
}

/^jobs:/ { injobs = 1; permindent = -1; next }

# A permissions block's write scope: `permissions: write-all`, or a line under the block granting `: write`.
function permits( line ) {
	if ( line ~ /^[[:space:]]*#/ ) return 0
	if ( line ~ /^[[:space:]]*permissions:[[:space:]]*write-all/ ) return 1
	if ( permindent >= 0 && indent_of( line ) > permindent && line ~ /:[[:space:]]*write([[:space:]]|$)/ ) return 1
	return 0
}

function perms_block( line ) {
	if ( line ~ /^[[:space:]]*permissions:/ ) permindent = indent_of( line )
	else if ( line !~ /^[[:space:]]*(#.*)?$/ && indent_of( line ) <= permindent ) permindent = -1
}

BEGIN { permindent = -1 }

# Above the jobs: a secret here is in every job's reach, and a write scope is every token's.
! injobs {
	if ( $0 !~ /^[[:space:]]*#/ && $0 ~ /secrets[.\[]/ ) outside = outside "\n  " $0
	perms_block( $0 )
	if ( permits( $0 ) ) wfwrite = 1
	next
}

/^  [A-Za-z0-9_-]+:[[:space:]]*(#.*)?$/ {
	finish_step()
	job = $1
	sub( /:.*$/, "", job )
	permindent = -1
	inrun     = 0
	insteps   = 0
	stepindent = -1
	next
}

job == "" { next }

{
	if ( $0 ~ /^[[:space:]]*#/ ) next
	if ( $0 ~ /^[[:space:]]*$/ ) next

	# A block script's line. The secret and the dry run are read here too: the `next` hid them from the rules below,
	# so a token exported in a block, or the dry run run from one, passed gates 9 and 10 (the 1.9.0 audit's ALL-H-3,
	# D-2432).
	if ( inrun && indent_of( $0 ) > runindent ) {
		scan( $0 )
		if ( $0 ~ /secrets[.\[]/ ) secret[job] = 1
		if ( $0 ~ /github\.token/ ) token[job] = 1
		if ( $0 ~ /^[[:space:]]*npm ci[[:space:]]*$/ ) { npm[job] = 1; kind( "install" ) }
		if ( $0 ~ /release-dry-run\.sh/ ) { dryrun( job ); kind( "dry" ) }
		next
	}
	inrun = 0

	# The job's steps, one at a time, for gate 10's order.
	if ( $0 ~ /^[[:space:]]*steps:[[:space:]]*(#.*)?$/ ) { insteps = 1; stepindent = -1; next }
	if ( insteps && $0 ~ /^[[:space:]]*-[[:space:]]/ && ( stepindent < 0 || indent_of( $0 ) == stepindent ) ) {
		finish_step()
		stepindent = indent_of( $0 )
		instep  = 1
		stepkind = ""
		stepif   = ""
		stepline = FNR
		steptext = $0
		sub( /^[[:space:]]*-[[:space:]]*/, "", steptext )
	}
	if ( instep && $0 ~ /^[[:space:]]*(-[[:space:]]+)?if:/ && indent_of( $0 ) <= stepindent + 2 ) stepif = $0
	if ( instep && $0 ~ /^[[:space:]]*(-[[:space:]]+)?name:/ && indent_of( $0 ) <= stepindent + 2 ) {
		steptext = $0
		sub( /^[[:space:]]*(-[[:space:]]+)?/, "", steptext )
	}
	if ( $0 ~ /uses:[[:space:]]*(actions\/checkout|shivammathur\/setup-php)@/ ) kind( "setup" )
	else if ( $0 ~ /uses:[[:space:]]*(ramsey\/composer-install|actions\/setup-node)@/ ) kind( "install" )
	else if ( $0 ~ /run:[[:space:]]*npm ci[[:space:]]*$/ ) kind( "install" )
	else if ( $0 ~ /release-dry-run\.sh/ ) kind( "dry" )
	else if ( $0 ~ /^[[:space:]]*(-[[:space:]]+)?(uses|run):/ ) kind( "work" )

	if ( $0 ~ /secrets[.\[]/ ) secret[job] = 1
	if ( ! insteps ) { perms_block( $0 ); if ( permits( $0 ) ) secret[job] = 1 }
	if ( $0 ~ /github\.token/ ) token[job] = 1
	if ( $0 ~ /uses:/ && $0 !~ /uses:[[:space:]]*actions\/(download-artifact|attest)@/ ) bad[job] = bad[job] "\n  " $0
	if ( $0 ~ /^[[:space:]]*(-[[:space:]]+)?shell:/ ) bad[job] = bad[job] "\n  " $0

	# Gate 10.
	if ( $0 ~ /uses:[[:space:]]*ramsey\/composer-install@/ ) composer[job] = 1
	if ( $0 ~ /run:[[:space:]]*npm ci[[:space:]]*$/ ) npm[job] = 1

	if ( $0 ~ /^[[:space:]]*(-[[:space:]]+)?run:/ ) {
		rest = $0
		sub( /^[[:space:]]*(-[[:space:]]+)?run:[[:space:]]*/, "", rest )
		start_script()
		if ( rest ~ /^[|>][+-]?[[:space:]]*$/ ) {
			inrun     = 1
			runindent = indent_of( $0 )
		} else {
			scan( rest )
			if ( rest ~ /release-dry-run\.sh/ ) dryrun( job )
		}
	}
}

function dryrun( j ) {
	if ( ! composer[j] || ! npm[j] ) ten = ten "\n  job " j
}

# What the step at hand does: the dry run over an install, an install over anything else, and anything but the
# checkout and PHP's setup is a step that can fail.
function kind( k ) {
	if ( ! instep || stepkind == "dry" ) return
	if ( k == "dry" || k == "install" ) { if ( stepkind != "dry" ) stepkind = k; return }
	if ( stepkind == "" ) stepkind = k
}

function finish_step(    always ) {
	if ( ! instep ) return
	instep = 0
	always = stepif ~ /(cancelled|always|failure)\(\)/
	if ( stepkind == "install" && failing[job] && ! always ) late[job] = late[job] "\n  job " job ", line " stepline ": " steptext
	if ( stepkind == "dry" && always && late[job] != "" ) unguarded = unguarded late[job]
	if ( stepkind == "work" || stepkind == "dry" ) failing[job] = 1
}

END {
	finish_step()
	if ( workflow == "" ) workflow = "release.yml"
	if ( workflow == "release.yml" ) {
		if ( outside != "" ) print "Gate 9: a secret is named outside a job of release.yml, where every job can read it:" outside
		if ( wfwrite ) for ( j in token ) secret[j] = 1
		for ( j in secret ) if ( bad[j] != "" ) print "Gate 9: job " j " of release.yml holds a secret and runs more than gh:" bad[j]
	}
	if ( ten != "" ) print "Gate 10: " workflow " runs tools/release-dry-run.sh without installing Composer's and npm's packages first:" ten
	if ( unguarded != "" ) print "Gate 10: " workflow " runs tools/release-dry-run.sh whatever an earlier step did, but installs after a step that can fail without the same condition, so a failure skips the install and the dry run meets a missing tool:" unguarded
}
