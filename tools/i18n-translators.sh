#!/usr/bin/env bash
# The translators gate (S10-3): fails when `wp i18n make-pot` warned that a string with placeholders has no
# `translators:` comment, or that one msgid carries different comments in different places. Each meaning of a string
# gets its own context (`_x()`), or every place shares one comment. Its other warnings, such as a string with no
# translatable content, are not this gate's.
#
#   bash tools/i18n-translators.sh <make-pot's output>
#
# Reads the output make-pot printed, from a file or from standard input when given none or "-".
set -euo pipefail
log="${1:--}"
if [ "$log" = - ]; then
	text="$(cat)"
else
	text="$(cat "$log")"
fi
hits="$(grep -E 'contains placeholders but has no "translators:" comment|has [0-9]+ different translator comments' <<< "$text" | sed -E 's/^.*Warning: //' || true)"
if [ -n "$hits" ]; then
	echo "Translators gate: make-pot warned about these strings. Give each placeholder a translators: comment, and each meaning of a string its own context or one shared comment:"
	echo "$hits"
	exit 1
fi
echo "Translators gate: clean."
