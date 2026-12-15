#!/usr/bin/env bash
# Makes a wp-env site's web PHP check every file it runs against the disk on every request (D-3465). The wordpress
# image ships opcache-recommended.ini with opcache.revalidate_freq=2, and a lane's site served an edited template or
# class as it was before the edit, so a browser run tested old code until Apache was reloaded by hand. A start writes
# opcache.validate_timestamps=1 and opcache.revalidate_freq=0 into the site's wordpress container, as root, in a file
# read after the image's own, and reloads Apache so its PHP reads it. Run by each .wp-env*.json's afterStart.
#
#   bash tools/opcache-revalidate.sh browser|tests   the browser site (CBUILD_PORT) or the integration site
#                                                    (CBUILD_TESTS_PORT), this checkout's, on its lane's port
#   bash tools/opcache-revalidate.sh --check browser|tests
#                                                    the proof: a probe file under tmp/ requested once opcache will
#                                                    keep it, written again with other text, and requested at once;
#                                                    fails unless the second answer is the new text
set -euo pipefail
cd "$(dirname "$0")/.."
# shellcheck source=tools/ports.sh
source tools/ports.sh
check=0
if [ "${1:-}" = --check ]; then
	check=1
	shift
fi
case "${1:-}" in
	browser) port="$CBUILD_PORT" ;;
	tests) port="$CBUILD_TESTS_PORT" ;;
	*) echo "Usage: bash tools/opcache-revalidate.sh [--check] browser|tests" >&2; exit 2 ;;
esac

if [ "$check" -eq 1 ]; then
	mkdir -p tmp
	probe="tmp/opcache-probe-$port.php"
	url="http://localhost:$port/wp-content/plugins/creative-skateboard-builder/$probe"
	trap 'rm -f "$probe"' EXIT
	printf '<?php echo "before";\n' > "$probe"
	# opcache leaves a file written in the last two seconds uncached (opcache.file_update_protection), so the first
	# request waits that out and its compile is kept. The edit is asked for at once: with the image's
	# revalidate_freq=2 that is inside the two seconds it trusts its copy without looking at the file.
	sleep 2.5
	first="$(curl -fsS "$url")"
	printf '<?php echo "edited";\n' > "$probe"
	second="$(curl -fsS "$url")"
	if [ "$first" != before ] || [ "$second" != edited ]; then
		echo "The site on :$port served \"$second\" after the edit, not \"edited\" (first \"$first\"): its PHP is stale." >&2
		exit 1
	fi
	echo "The site on :$port served the edit at once."
	exit 0
fi

here="$(pwd)"
site=""
for container in $(docker ps -q --filter label=com.docker.compose.service=wordpress --filter "publish=$port"); do
	if docker inspect "$container" --format '{{range .Mounts}}{{println .Source}}{{end}}' | grep -x "$here" > /dev/null; then
		site="$container"
	fi
done
if [ -z "$site" ]; then
	echo "This checkout's $1 site on :$port was not found: run npm run env:start first." >&2
	exit 1
fi
docker exec -u root "$site" sh -c 'printf "opcache.validate_timestamps=1\nopcache.revalidate_freq=0\n" > /usr/local/etc/php/conf.d/zz-cbuild-revalidate.ini'
docker exec -u root "$site" apache2ctl -k graceful
echo "The $1 site on :$port checks its PHP files on every request."
