# What a Bash command runs, as the commands the PreToolUse hooks walk (#313, D-2785, D-2860): tools/no-git-stash.sh
# and tools/no-self-wait.sh read it, so the text that never runs is dropped in one place, and so is everything that
# stands before a command's own name.
#
#   awk -f tools/hook-code.awk <<<"$command"
#
# It prints one line: the commands, each from its own name on, with the word ; between them. So a command is the first
# word, or the first after a ;. It is made in two passes.
#
# The first reads the characters. Dropped: each comment, and each here-document's body (the lines after <<WORD or
# <<-WORD up to WORD alone), unless a shell reads it (bash, sh, zsh, dash or ksh in the command, or after a | on its
# line): that body is code. A << starts a here-document only where the shell would read one: not in quotes, a comment
# or (( )) (CI-1). Quoted text, single, double or $'…', stays as one word with every character but a letter, a digit
# or _ . / = : @ % + , - turned into _, so `git "stash"` is still git and its subcommand while a sentence in a commit
# message is one word that is never a command. The quoted text after a shell's -c is code and is read as code. A
# backslash keeps the character after it, as one of the word's, and a backslash before a newline joins the lines. What
# runs inside double quotes, $( ) and backquotes, is kept as code. Every separator (; & | && || ( ) a backquote, $( ,
# a newline, and { or } standing alone) becomes the word ;. A brace inside a word (${dir}, {}) is one of the word's. A
# redirection becomes the word > before its target, with the number before it dropped. After for, a (( )) leaves the
# word __arith__ and its three parts joined by : (so __arith__:: for ((;;)), which has no condition).
#
# The second reads the words of each command and drops what stands before its name: variable assignments, ! then else
# do if elif, each redirection with its target wherever it stands, and the commands that run another (sudo, doas,
# nohup, env, command, builtin, exec, nice, ionice, time, timeout, gtimeout, xargs, stdbuf, setsid, caffeinate, watch)
# with their own options, an option's value where it takes one, and timeout's duration. find's -exec, -execdir, -ok
# and -okdir start a command. while, until and done each stand as a command of their own; for and select head theirs.
#
# POSIX awk alone, so it reads the same under macOS's awk and Ubuntu's mawk.
{ lines[++n] = $0 }
function word(c) { return (c ~ /[A-Za-z0-9_.\/=:@%+,-]/) ? c : "_" }
# The words of the command being read: what out holds after its last separator, with one space between them.
function segment(    s, p) {
	s = out
	while ((p = index(s, " ; ")) > 0) s = substr(s, p + 3)
	gsub(/[ \t]+/, " ", s)
	sub(/^ /, "", s)
	sub(/ $/, "", s)
	return s
}
function shell_in(s) { return (" " s " ") ~ /[ \/](bash|sh|zsh|dash|ksh) / }
# Whether the quoted text about to be read is what a shell runs: the command holds a shell and its last word is -c.
function shell_code(    s) {
	s = segment()
	return shell_in(s) && s ~ / -[A-Za-z]*c$/
}
# The number before a redirection (2> or 0<) is not a word of the command.
function drop_fd(    k, len) {
	len = length(out); k = len
	while (k > 0 && substr(out, k, 1) ~ /[0-9]/) k--
	if (k < len && (k == 0 || substr(out, k, 1) == " ")) out = substr(out, 1, k)
}
# The place, from p on, of the double quote that closes the one before p: 0 where there is none.
function closing(p,    j, ch) {
	for (j = p; j <= L; j++) {
		ch = substr(code, j, 1)
		if (ch == "\\") { j++; continue }
		if (ch == "\"") return j
	}
	return 0
}
function unescaped(s,    r, j, ch, nx) {
	r = ""
	for (j = 1; j <= length(s); j++) {
		ch = substr(s, j, 1)
		nx = substr(s, j + 1, 1)
		if (ch == "\\" && (nx == "\"" || nx == "\\" || nx == "$" || nx == "`")) { r = r nx; j++; continue }
		r = r ch
	}
	return r
}
# The here-document a << at i starts: its end word is queued, and its body is passed over at the line's end. Returns
# the place after the end word, or 0 where no word follows, which is no here-document.
function heredoc(    j, strip, ch, tag, q, rest, e) {
	j = i + 2; strip = 0; tag = ""
	if (substr(code, j, 1) == "-") { strip = 1; j++ }
	while (substr(code, j, 1) ~ /[ \t]/) j++
	while (j <= L) {
		ch = substr(code, j, 1)
		if (ch == "\047" || ch == "\"") {
			q = index(substr(code, j + 1), ch)
			if (q == 0) return 0
			tag = tag substr(code, j + 1, q - 1)
			j += q + 1
			continue
		}
		if (ch == "\\") { tag = tag substr(code, j + 1, 1); j += 2; continue }
		if (ch ~ /[ \t\n;&|()<>]/) break
		tag = tag ch
		j++
	}
	if (tag == "") return 0
	rest = substr(code, j)
	e = index(rest, "\n")
	if (e > 0) rest = substr(rest, 1, e - 1)
	# A body a shell reads is code: it is left where it is, and its end word is a word like any other.
	if (shell_in(segment()) || rest ~ /\|[ \t]*([^ \t|;&]*\/)?(bash|sh|zsh|dash|ksh)([ \t;&|)]|$)/) return j
	pend[++np] = tag
	pstrip[np] = strip
	return j
}
# At a line's end, the bodies of the here-documents the line started are passed over. A body with no end stays as code.
function bodies(    nb, bl, k, q, p, t, off, took, found) {
	nb = split(substr(code, i + 1), bl, "\n")
	k = 1; off = i
	for (p = 1; p <= np; p++) {
		took = 0; found = 0
		for (q = k; q <= nb; q++) {
			t = bl[q]
			took += length(t) + 1
			if (pstrip[p]) sub(/^\t+/, "", t)
			if (t == pend[p]) { found = 1; break }
		}
		if (!found) break
		off += took
		k = q + 1
	}
	np = 0
	i = (off > L) ? L : off
}
# After for, the three parts of a (( )) at i as one word, so a walk can tell a loop with no condition.
function arith(    j, m, c, expr, mark) {
	j = index(substr(code, i + 2), "))")
	if (j == 0) return ""
	expr = substr(code, i + 2, j - 1); mark = ""
	for (m = 1; m <= length(expr); m++) {
		c = substr(expr, m, 1)
		if (c !~ /[ \t\n]/) mark = mark ((c == ";") ? ":" : word(c))
	}
	return " __arith__" mark
}
# A quoted text at i. The text after a shell's -c is put in the code in place of its quotes, to be read as code.
# Returns 1 where the reading goes on, 0 where a quote has no end.
function quoted(c, nx,    j, m) {
	if (c == "\047") {
		j = index(substr(code, i + 1), "\047")
		if (j == 0) return 0
		if (shell_code()) {
			code = substr(code, 1, i - 1) " ; " substr(code, i + 1, j - 1) " ; " substr(code, i + j + 1)
			L = length(code); i--
			return 1
		}
		for (m = i + 1; m < i + j; m++) out = out word(substr(code, m, 1))
		i += j
		return 1
	}
	if (c == "$") {
		for (i += 2; i <= L; i++) {
			c = substr(code, i, 1)
			if (c == "\\") { i++; out = out word(substr(code, i, 1)); continue }
			if (c == "\047") break
			out = out word(c)
		}
		return 1
	}
	if (shell_code() && (j = closing(i + 1)) > 0) {
		code = substr(code, 1, i - 1) " ; " unescaped(substr(code, i + 1, j - i - 1)) " ; " substr(code, j + 1)
		L = length(code); i--
		return 1
	}
	ctx[++sp] = "d"
	return 1
}
# A < or > at i: a here-document's start, or a redirection, each the word > before its target.
function redirect(c, nx,    j) {
	drop_fd()
	out = out " > "
	if (c == "<" && nx == "<" && substr(code, i + 2, 1) != "<" && (j = heredoc()) > 0) {
		out = out "_ "
		i = j - 1
		return
	}
	j = i + 1
	while (substr(code, j, 1) ~ /[<>]/) j++
	if (substr(code, j, 1) ~ /[&|]/) j++
	i = j - 1
}
# A brace standing alone opens or closes a group; any other is one of its word's characters.
function brace(c, nx,    before) {
	before = (i == 1) ? " " : substr(code, i - 1, 1)
	if (c == "{") return (before ~ /[ \t\n;&|(]/ && nx ~ /[ \t\n]/) ? " ; " : "_"
	return (before ~ /[ \t\n;]/ && (nx == "" || nx ~ /[ \t\n;&|)]/)) ? " ; " : "_"
}
# The first pass: code, read a character at a time into out. ctx holds where the parse is: n, code; d, double quotes;
# s, $( ) inside double quotes, with its depth of parentheses; b, backquotes inside double quotes; a, (( )).
function read(    c, s, nx, j) {
	out = ""; sp = 1; ctx[1] = "n"; np = 0; L = length(code)
	for (i = 1; i <= L; i++) {
		c = substr(code, i, 1)
		nx = substr(code, i + 1, 1)
		s = ctx[sp]
		if (s == "d") {
			if (c == "\\") { i++; out = out word(substr(code, i, 1)); continue }
			if (c == "\"") { sp--; continue }
			if (c == "$" && nx == "(") { ctx[++sp] = "s"; depth[sp] = 0; out = out " ; "; i++; continue }
			if (c == "`") { ctx[++sp] = "b"; out = out " ; "; continue }
			out = out word(c); continue
		}
		if (c == "\\") {
			i++
			c = substr(code, i, 1)
			out = out ((c == "\n") ? " " : word(c))
			continue
		}
		if (c == "\047" || c == "\"" || (c == "$" && nx == "\047")) {
			if (!quoted(c, nx)) break
			continue
		}
		if (c == "#" && (i == 1 || substr(code, i - 1, 1) ~ /[ \t\n;&|(]/)) {
			j = index(substr(code, i), "\n")
			if (j == 0) break
			i += j - 2
			continue
		}
		if (c == "\n") {
			if (np > 0) bodies()
			out = out " ; "
			continue
		}
		if (c == "$" && nx == "(") {
			out = out " ; "; i++
			if (substr(code, i + 1, 1) == "(") { ctx[++sp] = "a"; depth[sp] = 0; i++ }
			continue
		}
		if (c == "(" && nx == "(") {
			if (out ~ /(^| )for[ \t]*$/) out = out arith()
			ctx[++sp] = "a"; depth[sp] = 0; out = out " ; "; i++
			continue
		}
		if (c == "(") {
			if (s == "s" || s == "a") depth[sp]++
			out = out " ; "
			continue
		}
		if (c == ")") {
			if (s == "s" || s == "a") {
				if (depth[sp] > 0) depth[sp]--
				else { sp--; if (s == "a" && nx == ")") i++ }
			}
			out = out " ; "
			continue
		}
		if (c == "`") {
			if (s == "b") sp--
			out = out " ; "
			continue
		}
		if (c == ";" || c == "&" || c == "|") { out = out " ; "; continue }
		if (c == "{" || c == "}") { out = out brace(c, nx); continue }
		if (c == "<" || c == ">") {
			if (s == "a") out = out "_"
			else redirect(c, nx)
			continue
		}
		out = out c
	}
}
# Whether a command that runs another takes a value after this option of its own.
function valued(wrap, w) {
	if (wrap ~ /^(sudo|doas)$/) return w ~ /^-[ugChpUTrtDR]$/
	if (wrap == "env") return w ~ /^-[uC]$/
	if (wrap ~ /^(nice|watch)$/) return w == "-n"
	if (wrap == "ionice") return w ~ /^-[cnp]$/
	if (wrap == "exec") return w == "-a"
	if (wrap ~ /^g?timeout$/) return w ~ /^-[sk]$/
	if (wrap == "xargs") return w ~ /^-[nIPLdsEaRJS]$/
	if (wrap == "stdbuf") return w ~ /^-[ioe]$/
	if (wrap == "time") return w ~ /^-[of]$/
	if (wrap == "caffeinate") return w ~ /^-[tw]$/
	return 0
}
# The second pass: the words of out, each command from its own name on.
function commands(    nt, tok, k, w, res, cmdpos, wrap, lasted, base) {
	nt = split(out, tok, /[ \t]+/)
	res = ""; cmdpos = 1; wrap = ""; lasted = 0
	for (k = 1; k <= nt; k++) {
		w = tok[k]
		if (w == "") continue
		if (w == ";" || w ~ /^-(exec|execdir|ok|okdir)$/) { res = res " ;"; cmdpos = 1; wrap = ""; continue }
		if (w == ">") { if (k < nt && tok[k + 1] != ";") k++; continue }
		if (!cmdpos) { res = res " " w; continue }
		if (wrap != "") {
			if (w ~ /^-/) { if (valued(wrap, w) && k < nt && tok[k + 1] != ";") k++; continue }
			if (wrap ~ /^g?timeout$/ && !lasted) { lasted = 1; continue }
			wrap = ""
		}
		if (w ~ /^[A-Za-z_][A-Za-z0-9_]*\+?=/ || w ~ /^(!|then|else|do|if|elif)$/) continue
		base = w
		sub(/^.*\//, "", base)
		if (base ~ /^(sudo|doas|nohup|env|command|builtin|exec|nice|ionice|time|timeout|gtimeout|xargs|stdbuf|setsid|caffeinate|watch)$/) {
			wrap = base; lasted = 0
			continue
		}
		if (w ~ /^(while|until|done)$/) { res = res " " w " ;"; continue }
		res = res " " w
		cmdpos = 0
	}
	return res
}
END {
	# Joined a few hundred lines at a time, so a long here-document is not copied once a line.
	code = ""; part = ""
	for (i = 1; i <= n; i++) {
		part = part lines[i] "\n"
		if (i % 200 == 0) { code = code part; part = "" }
	}
	code = code part
	read()
	print commands()
}
