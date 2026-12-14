# Each string of a POT or .po file whole, one a line, for gates 8 and 8b (tools/gates.sh; the 1.11.0 audit's ALL-I-9,
# D-3365): a long one is wrapped over lines that each start with a quote.
#   awk -v fields='msgid|msgid_plural|msgstr' -f tools/po-strings.awk <file>
# fields: the keywords whose strings are read, as an alternation; a msgstr's plural index is read with it.
$0 ~ "^(" fields ")(\\[[0-9]+\\])? \"" {
	if ( text != "" ) print text
	sub( /^[a-z_]+(\[[0-9]+\])? "/, "" )
	sub( /"$/, "" )
	text = $0
	open = 1
	next
}
open && /^"/ {
	sub( /^"/, "" )
	sub( /"$/, "" )
	text = text $0
	next
}
{
	if ( text != "" ) print text
	text = ""
	open = 0
}
END {
	if ( text != "" ) print text
}
