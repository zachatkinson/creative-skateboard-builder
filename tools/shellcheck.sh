#!/usr/bin/env bash
# ShellCheck on every shell script git tracks (D-467): the .sh files and the pre-commit hook, with .shellcheckrc's
# settings, every severity. In composer gates, so /verify and CI's static job both run it.
#
# Like actionlint and zizmor (tools/workflow-lint.sh), it is its release's binary at the version and SHA-256 pinned
# here, checked before it runs, and a ShellCheck on the PATH at the pinned version is used as it is. The Linux x86-64,
# Linux ARM and macOS ARM tarballs are each pinned, so CI's ARM static job and a Mac whose Homebrew moved on run the
# same version (D-1567). Dependabot can't see the pins: bump them by hand. The release lists no checksum, so each pin
# is the SHA-256 of its tarball as downloaded (x86-64 on 26 November 2026, the ARM two on 3 December 2026).
set -euo pipefail
cd "$(dirname "$0")/.."

version=0.11.0

shellcheck=""
# CBUILD_SHELLCHECK_PINNED=1 skips the PATH's, to run the pinned download where one is installed.
if [ -z "${CBUILD_SHELLCHECK_PINNED:-}" ] && command -v shellcheck > /dev/null && shellcheck --version | grep -x "version: ${version}" > /dev/null; then
	shellcheck="$(command -v shellcheck)"
else
	case "$(uname -s)-$(uname -m)" in
		Linux-x86_64) asset=linux.x86_64 sha256=8c3be12b05d5c177a04c29e3c78ce89ac86f1595681cab149b65b97c4e227198 ;;
		Linux-aarch64 | Linux-arm64) asset=linux.aarch64 sha256=12b331c1d2db6b9eb13cfca64306b1b157a86eb69db83023e261eaa7e7c14588 ;;
		Darwin-arm64) asset=darwin.aarch64 sha256=56affdd8de5527894dca6dc3d7e0a99a873b0f004d7aabc30ae407d3f48b0a79 ;;
		*)
			echo "ShellCheck ${version} is not on the PATH, and no release of it is pinned here for $(uname -s) $(uname -m)." >&2
			exit 1
			;;
	esac
	bin="${RUNNER_TEMP:-tmp}/shellcheck-${asset}"
	mkdir -p "$bin"
	tarball="$bin/shellcheck.tar.xz"
	# The tarball is kept between runs and its sum checked on every one; the binary is taken from it each time.
	if [ ! -f "$tarball" ]; then
		curl --fail --silent --show-error --location --output "$tarball" \
			"https://github.com/koalaman/shellcheck/releases/download/v${version}/shellcheck-v${version}.${asset}.tar.xz"
	fi
	if command -v sha256sum > /dev/null; then
		summed="$(sha256sum "$tarball")"
	else
		summed="$(shasum -a 256 "$tarball")"
	fi
	if [ "${summed%% *}" != "$sha256" ]; then
		echo "ShellCheck's download does not match its pinned SHA-256; nothing was run." >&2
		rm -f "$tarball"
		exit 1
	fi
	tar -xJf "$tarball" -C "$bin" --strip-components=1 "shellcheck-v${version}/shellcheck"
	shellcheck="$bin/shellcheck"
fi

scripts=()
while IFS= read -r script; do
	scripts+=("$script")
done < <(git ls-files '*.sh' .githooks/pre-commit)
"$shellcheck" "${scripts[@]}"
echo "ShellCheck ${version}: ${#scripts[@]} scripts clean."
