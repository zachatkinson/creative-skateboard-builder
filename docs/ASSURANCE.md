# Assurance case

Why Creative Skateboard Builder's security requirements are met: what it defends against, where trust changes hands, how the design keeps it safe, how each common class of weakness is countered, and the evidence for each claim. It is the OpenSSF Best Practices silver criterion `assurance_case` (D-2645). The rules themselves are in [SECURITY.md](../SECURITY.md)'s policy and [docs/SECURITY.md](SECURITY.md#rules-the-code-is-held-to-spec-security-performance-and-compatibility); the per-release walk of the OWASP Top 10 is in [docs/SECURITY.md](SECURITY.md#walk-per-tag).

## Contents

- [The claim](#the-claim)
- [The threat model](#the-threat-model)
- [The trust boundaries](#the-trust-boundaries)
- [Secure design principles, applied](#secure-design-principles-applied)
- [Common weaknesses, countered](#common-weaknesses-countered)
- [The evidence](#the-evidence)
- [What is not claimed](#what-is-not-claimed)

## The claim

A shop that runs a released zip of the plugin on a supported WordPress and WooCommerce gives a visitor, a shopper or a staff member no power over its data, its prices or its server that WooCommerce does not already give them, and the zip it runs is the one this repository's reviewed `main` built.

## The threat model

| Who | What they can do | What they want |
| --- | --- | --- |
| A visitor or a bot | Send any request to the shop's pages, the state route (`cbuild/v1/kits/<id>/state`), the graphics routes and the plain forms, with any parameters, cookies and files | A part at another price, a build that does not fit, another shopper's builds or graphics, a slow or full site, code run on the server or in another shopper's browser |
| A signed-in shopper | The same, as their own account | Another customer's saved builds, graphics or orders |
| Staff below `manage_woocommerce` | wp-admin as their role allows | The plugin's settings, kits, imports or other customers' graphics |
| Another site | Pages that post forms to the shop or load its addresses in a shopper's browser | A request made as the shopper (cross-site request forgery), the shopper's data read across origins |
| A theme or another plugin | Run in the same PHP process and page | Outside the model: WordPress gives them every power the plugin has. The plugin does not trust what they print, and offers them only its documented hooks (`docs/HOOKS.md`) |
| Someone in the supply chain | A dependency, an action, the build runner, the release host | Code in the zip a shop installs, or a zip the shop's updater takes that this repository did not build |

## The trust boundaries

1. **The browser to the server.** Everything the browser sends is untrusted: a build is part, kit and preset IDs, each checked on every use; prices, fit and totals are the server's, from the one fit engine in `src/Domain` (CLAUDE.md, Rules: One engine, Trust). The routes have a `permission_callback`, a schema for their arguments, a rate limit per address and `Cache-Control: no-store` (the state route's view of the sizing chart open for a build with no part picked alone `private, max-age=60`, D-4231).
2. **A shopper to another shopper.** Saved builds and graphics belong to an account or a WooCommerce session, checked on every request; anyone else is answered 404 as though there were nothing there (`OwnGraphics::find()`, docs/SECURITY.md A01).
3. **The shop's front to wp-admin.** Every admin action checks a capability and a nonce; input is sanitised where it arrives and output escaped where it is printed.
4. **The plugin to the database and the files.** SQL only in `src/Repository/` and `src/Install/`, always prepared; products and orders only through WooCommerce's CRUD. Files only under `uploads/creative-skateboard-builder/`, named by the server's tokens and hashes, never by anything sent, and on a network one must-use file the plugin writes itself, `creative-skateboard-builder-network.php` in `wp-content/mu-plugins` (D-220).
5. **The server to the network.** One outbound request, the update manifest, over HTTPS with no redirect followed (`HttpManifestSource`); the release zip it names is fetched by WordPress's `download_url()`, with WordPress's own redirects, and checked against the manifest's SHA-256 before WordPress installs it (gate 5).
6. **The repository to the shop.** A change reaches `main` only through a pull request with every required CI job green; a release is built by `release.yml` from the tag, signed with SLSA provenance on a runner with no secret, and published to `zachatkinson/creative-releases` (docs/SECURITY.md, The repository).

## Secure design principles, applied

Saltzer and Schroeder's principles, as the code applies them:

- **Least privilege:** each admin screen checks the narrowest capability that fits (`manage_woocommerce`, `edit_shop_orders` for an order's graphic); the release token sits on a job that runs `gh` alone (gate 9); workflows read by default.
- **Fail-safe defaults:** a route refuses what its schema does not name; an unknown or stale ID is dropped, never guessed; a setting stored out of range reads as its default (`Domain\Graphic\PrintSettings`); an optional shopper feature ships off until its module is complete (D-2076).
- **Complete mediation:** picks are re-validated on every use, not only when picked; ownership of a graphic is checked in every route and form, not cached.
- **Economy of mechanism:** one fit engine, one template per piece rendered by the server and re-rendered by the store; the browser builds no markup and decides nothing (CLAUDE.md, Markup).
- **Separation of privilege and layers:** `src/Domain` holds no WordPress (deptrac, PHPStan level 10); hooks call services and hold no logic.
- **Least common mechanism:** a graphic's file is served from its own route with `Content-Security-Policy: default-src 'none'; sandbox`, `nosniff` and `no-store`, never from the uploads' public URL.
- **Open design:** the code, the rules, the audits and every decision are public in this repository.
- **Psychological acceptability:** a refusal says why in plain words, and a shop's choices are settings, not code.

## Common weaknesses, countered

Each class is mapped to the CWE Top 25 and OWASP's Top 10, with where the code counters it and what holds it there.

| Class | Countered by | Held by |
| --- | --- | --- |
| Injection: SQL (CWE-89) | Prepared statements only, only in the repositories and the installer | PHPCS `WordPress.DB`, gates 1, 1b and 1c |
| Cross-site scripting (CWE-79) | Output escaped where it is printed; no markup built in the shopper's JavaScript; a graphic served sandboxed | PHPCS `WordPress.Security.EscapeOutput`, Plugin Check, the template contract tests |
| Cross-site request forgery (CWE-352) | A nonce on every admin action and every graphics write; the plain form checks its origin (`SameOrigin`) | Integration tests per route and form (docs/SECURITY.md A01, A07) |
| Missing or broken authorization (CWE-862, CWE-863) | `permission_callback` on every route; ownership checked in each callback; a capability on each admin action | Integration tests that another shopper's and a visitor's requests are answered 404 |
| Unrestricted upload (CWE-434) | JPEG or PNG by content and header, size and pixel caps before decoding, saved again by WordPress's editor with metadata stripped, named by a hash of a random token under the site's own key (D-2700), served sandboxed | `GraphicCleaningTest`, `GraphicLimitsTest`, `GraphicRouteTest`, `GraphicUploadsTest`, the upload benchmarks |
| Path traversal (CWE-22) | A file's name is the server's token, and the folder refuses a name that is not its own base name | `GraphicFolder::path()`, `GraphicFileNames::one()` and their tests |
| Deserialization and code injection (CWE-502, CWE-94) | `unserialize`, `eval`, `extract` and the shell functions banned; no PHP object stored | Gate 2 |
| Resource exhaustion (CWE-400, CWE-770) | Rate limits per address on every public route, capped queues and folders, memory checked before an image decodes | Integration tests of each limit; the benchmarks |
| Server-side request forgery (CWE-918) | No outbound request but the manifest and its release | Gate 5 |
| Untrusted input in the browser (CWE-20) | Every TypeScript decoder of input the page does not control returns a known shape or a refusal | fast-check property tests (D-2643) |
| Vulnerable or tampered components (CWE-1395, CWE-494) | Lock files committed, audits passing, actions pinned to SHAs, the zip reproducible and signed with SLSA provenance, the update's SHA-256 checked | `composer audit:deps`, actionlint and zizmor, Scorecard, `tools/zip-reproducible.sh` (D-2645), `gh attestation verify` |
| Secrets in the repository (CWE-798) | No credential in code; secrets in GitHub's secrets alone | gitleaks on every push, GitHub's secret scanning and push protection |
| Personal data exposed (CWE-359) | Logs hold IDs, never a name, email or address; erasure and export through WordPress's privacy tools | The integration suite fails a log line with an email or IP address (D-1111); `docs/PRIVACY.md` |

## The evidence

- **The gates,** on every commit and in CI: `composer check` (PHPCS with WordPress-Extra and VIP, PHPStan level 9 and 10, deptrac, `tools/gates.sh`, the unit tests, the API snapshot) and `npm run check`.
- **The tests:** unit, integration (with HPOS on, off and syncing, multisite, an object cache), browser in three engines at three widths with axe, mutation testing (Infection 100 % in the domain and 98 % elsewhere, StrykerJS 98 %), the property tests, and the benchmarks.
- **The audits:** each milestone's diff by the spec reviewer and the auditor, and before each release the whole codebase against the twelve dimensions of `docs/AUDIT.md`, written up in `docs/AUDIT-<version>.md`, with every finding fixed test first or recorded.
- **The security walk:** docs/SECURITY.md, each OWASP class walked for each release.
- **The supply chain:** OpenSSF Scorecard on `main`, the OpenSSF Best Practices passing badge (project 17522, D-2047), CycloneDX SBOMs with each release, the zip's SLSA provenance, and the reproducible build's check in CI.
- **The record:** every decision, with its reason and its tests, in `docs/DECISIONS.md`.

## What is not claimed

- Protection from a theme or plugin that runs in the same WordPress: it has every power the plugin has.
- A signed update manifest: the manifest is read over HTTPS from the agency's repository, and waits for a signing key (D-1831).
- Access continuity: the project has one maintainer, so it cannot yet continue without interruption if that person is unavailable ([GOVERNANCE.md](../GOVERNANCE.md), D-2047).
