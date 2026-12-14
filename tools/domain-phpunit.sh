#!/usr/bin/env bash
# Sourced, not run: the domain's PHPUnit run that its 100 % floor is measured on, which tools/coverage.sh shards and
# tools/domain-branches.sh lists the missed branches of. domain-branches.sh kept its own flags, which had drifted: no
# `--testsuite unit` and no `cap` or `exhaustive` left out, so its report measured other tests than the floor it serves
# (the 1.11.0 audit's ALL-I-11, D-3355).
# shellcheck disable=SC2034 # read by the scripts that source it
domain_phpunit=(php -d pcov.enabled=0 -d xdebug.mode=coverage vendor/bin/phpunit -c phpunit-domain.xml.dist --testsuite unit --exclude-group benchmark --exclude-group invariant --exclude-group cap --exclude-group exhaustive --do-not-record-test-run-history)
