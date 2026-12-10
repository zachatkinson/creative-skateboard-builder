# What a Bash command runs, as the words the PreToolUse hooks walk (#313, D-2785): tools/no-git-stash.sh and
# tools/no-self-wait.sh read it, so the text that never runs is dropped in one place.
#
#   awk -f tools/hook-code.awk <<<"$command"
#
# It prints one line of words. Dropped: each here-document's body (the lines after <<WORD or <<-WORD up to WORD alone)
# and each comment. Quoted text, single or double, stays as one word with every character but a letter, a digit or
# _ . / = : @ % + , - turned into _, so `git "stash"` is still git and its subcommand while a sentence in a commit
# message is one word that is never in a command position. A backslash keeps the character after it, as one of the
# word's, and a backslash before a newline joins the lines. What runs inside double quotes, $( ) and backquotes, is
# kept as code. Every separator (; & | && || ( ) { } a backquote, $( and a newline) becomes the word ;, so a command
# position is the first word, or the first after a ;.
#
# POSIX awk alone, so it reads the same under macOS's awk and Ubuntu's mawk.
{ lines[++n] = $0 }
function word(c) { return (c ~ /[A-Za-z0-9_.\/=:@%+,-]/) ? c : "_" }
END {
	# Here-document bodies never run: each line after <<WORD up to WORD alone is dropped.
	code = ""; term = ""
	for (i = 1; i <= n; i++) {
		line = lines[i]
		if (term != "") {
			t = line
			if (strip) sub(/^\t+/, "", t)
			if (t == term) term = ""
			continue
		}
		if (match(line, /(^|[^<])<<-?[ \t]*["\047]?[A-Za-z_][A-Za-z0-9_]*/)) {
			tag = substr(line, RSTART, RLENGTH)
			sub(/^[^<]?<</, "", tag)
			strip = (substr(tag, 1, 1) == "-")
			sub(/^-?[ \t]*["\047]?/, "", tag)
			term = tag
		}
		code = code line "\n"
	}
	# What runs. ctx holds where the parse is: n, code; d, double quotes; s, $( ) inside double quotes, with its depth
	# of parentheses; b, backquotes inside double quotes.
	out = ""; sp = 1; ctx[1] = "n"; L = length(code)
	for (i = 1; i <= L; i++) {
		c = substr(code, i, 1)
		s = ctx[sp]
		if (s == "d") {
			if (c == "\\") { i++; out = out word(substr(code, i, 1)); continue }
			if (c == "\"") { sp--; continue }
			if (c == "$" && substr(code, i + 1, 1) == "(") { ctx[++sp] = "s"; depth[sp] = 0; out = out " ; "; i++; continue }
			if (c == "`") { ctx[++sp] = "b"; out = out " ; "; continue }
			out = out word(c); continue
		}
		if (c == "\\") {
			i++
			c = substr(code, i, 1)
			out = out ((c == "\n") ? " " : word(c))
			continue
		}
		if (c == "\047") {
			j = index(substr(code, i + 1), "\047")
			if (j == 0) break
			for (m = i + 1; m < i + j; m++) out = out word(substr(code, m, 1))
			i += j
			continue
		}
		if (c == "\"") { ctx[++sp] = "d"; continue }
		if (c == "#" && (i == 1 || substr(code, i - 1, 1) ~ /[ \t\n;&|(]/)) {
			j = index(substr(code, i), "\n")
			if (j == 0) break
			i += j - 2
			continue
		}
		if (s == "s" && c == "(") depth[sp]++
		if (s == "s" && c == ")") {
			if (depth[sp] == 0) { sp--; out = out " ; "; continue }
			depth[sp]--
		}
		if (s == "b" && c == "`") { sp--; out = out " ; "; continue }
		out = out c
	}
	gsub(/\n/, " ; ", out)
	gsub(/\$\(/, " ; ", out)
	gsub(/&&|\|\||[;&|(){}`]/, " ; ", out)
	print out
}
