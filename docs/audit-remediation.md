# Audit remediation — 2026-10-22

Changes apply to the current working tree, including the prior uncommitted diagnostics work. No production deployment or version bump is included.

| Finding | Disposition |
| --- | --- |
| Plain permalinks | Full endpoint URLs and URL/searchParams construction; legacy page-cached restUrl remains supported. Fragment cache version incremented. |
| Clear Cache resets backoff | Cooldown and attempt transients survive cache clearing. |
| Redis/Memcached cache clearing | Delete registered-source cache slots with delete_transient; no ineffective group flush. Legacy database transients use the same API. |
| Public request cost | 120 requests/minute/client address, shared across both routes; full author facets restricted to editors; maximum 10,000 pages. Host-level limits remain necessary. Short search terms remain supported. |
| Oversized backoff | Honor the full server Backoff/Retry-After deadline; never retry early by capping the delay. |
| Render page size | Clamped to 1–100 server-side. |
| Salt rotation | Document page/CDN cache purge after rotation. |
| Unused priming function | Removed after confirming no callers. Frontend requests remain nonblocking. |
| Malformed metadata | Validate scalar metadata, creator and tag structures; substitute invalid UTF-8 before constructing every database column, including JSON, search text and creators; handle encoding failure explicitly. |
| Oversized SQL batches | Bound statements by actual prepared SQL size (512 KiB) and 40 rows. A single larger row produces an explicit error; smaller host max_allowed_packet settings can still fail. |
| DOI encoding | Encode each path segment, retaining slash separators. |
| Settings autoload | Disable on activation and migrate existing settings during admin initialization. Document constant-based credentials. |
| Orphaned sources | Retention documented. No unsafe automatic deletion: removed blocks can still be cached or referenced elsewhere. Existing Clear Cache/uninstall remain the cleanup paths. |
| Polling | Pending-success delay progressively increases up to 30 seconds; failure delay still up to 60 seconds. |
| Lock TTL | Retained. Worker checks a 12-second elapsed budget between requests, so it does not normally issue four consecutive 20-second requests. Slow database operations remain a hosting/runtime concern. |
| item_type case | Preserve case at REST sanitization boundary. |
| Minimum versions | Retain the owner's explicit WP 7.0 / PHP 8.3 requirements. |
| Readable source | Include src/ and package.json in release ZIP; document repository for full developer tooling/tests. |
| Readme/internal wording | Remove diagnostic iteration labels, add external-service disclosure and terms/privacy links, normalize section heading. |
| Naming/trademarks | Preserve stable saved-block/REST/PHP names; add independent-development statement. This is not trademark clearance or directory submission approval. |

## Verification

- PHP syntax and WordPress-Core PHPCS.
- PHP regression fixtures for redaction, diagnostics, cache deletion/cooldowns, malformed data, DOI encoding, SQL byte limits, UTF-8 handling and public request limits.
- JavaScript URL tests for pretty/plain URLs, both endpoints, existing parameters and old cached markup.
- JavaScript/CSS lint, production build, ZIP source/build consistency and test exclusion.
- Local browser: 263 initial entries; water search 130; water plus 2025 filter five. Page 2 navigation also passed after filters settled. A real plain rest_route items request returned one item and total 263.

Fixtures use WordPress/database doubles. Live Redis/Memcached and MariaDB, concurrency/load tests, and minimum-version environments are not covered. No staging/live deployment performed. Public throttling uses REMOTE_ADDR, so trusted proxy configuration and shared-address traffic must be considered. Database-only counters are best-effort under concurrency.


## WordPress.org submission pass — October 26, 2026

Status: preparation completed where supported; NOT cleared for submission.

### Changes

- Added the GPL v2 license text; declared GPL-2.0-or-later in package metadata and included LICENSE in the distribution.
- Updated 1.0.7 changelog entries for Group Library defaults, FAQs, diagnostics, bounded requests, Unicode handling, and current polling/priming behavior.
- Documented narrow Plugin Check exceptions: uninstall must drop plugin-owned tables; bulk REPLACE queries prepare identifiers and values and use fixed internal columns. No SQL protection was removed.
- Numbered pagination failed in the available alpha runtime while Next worked. Moved numbered-click handling outside the repeated item scope to update the block context. Verified Page 2 and Page 1 after hydration. Bumped rendered-fragment cache version and regenerated frontend assets.

### Verification evidence

- Full default Plugin Check set, including runtime bootstrap via cli.php, on extracted distribution: no reported errors or warnings after documented exceptions. Readme/header checks included. Experimental checks were not requested.
- PHP syntax, WordPress-Core PHPCS, PHP/JS regression suites, JS/CSS lint and build passed.
- Isolated WordPress 7.1.4-alpha-64164, PHP 8.5.5 CLI/server, SQLite integration: clean activation, default Group Library, scheduling without HTTP, bounded 100-item first batch and 5-item completion, page-two query, mocked HTTP 403 isolation, preservation on reactivation, deactivation and uninstall cleanup passed.
- Uninstall preserved unrelated options and posts. No user-created site content was deleted.
- Browser: rendered bibliography, search empty state, Next, numbered Page 2 and Page 1 passed. No frontend console errors observed.
- Draft screenshots in submission-assets use synthetic publication metadata, not a real Zotero library. screenshot-1 is the frontend; screenshot-3 is settings. Screenshot 2 (editor) remains pending.
- Available built asset manifests reference WordPress-provided packages, including React and Interactivity API. No node_modules/vendor tree is included in the ZIP. LICENSE is GPL v2 with plugin headers declaring version 2 or later. This is a distribution inventory review, not an exhaustive transitive build-tool license audit.

### Outstanding release gates

- MySQL/MariaDB and native PHP 8.3 are unavailable here (no database server or Docker executable found). Run the same lifecycle/sync tests against supported production database and minimum PHP before release.
- Current local WordPress is an alpha, not stable minimum 7.0. Test supported stable WordPress versions and then confirm Tested up to. Existing 7.0 minimum, 8.3 minimum and 7.1 Tested up to metadata were not changed or newly certified.
- Editor iframe was blank in the isolated alpha browser test with no reported console error. Insert/configure/save/reload/duplicate, two independent blocks, responsive and full keyboard checks remain unverified.
- Real public/private Zotero credentials, natural cron execution, refresh interruption recovery and Redis concurrency remain to be verified beyond isolated fixtures.
- Upgrade testing covered reactivation and current schema preservation, not a complete historical-version migration matrix.
- Existing Stunt Ranch site's SQLite database reported disk image malformed during WP-CLI bootstrap. It was not repaired or replaced. All subsequent integration testing used an isolated temporary database.
- The author confirmed the WordPress.org username lobsangw. Reserved/available slug status remains unconfirmed. Public profile and directory lookups were inaccessible to the browsing tool. Name does not claim official Zotero endorsement; final trademark/name acceptance belongs to reviewers.
- Directory icon/banner artwork is optional and not prepared. Editor screenshot and final screenshot selection remain pending.
- No plugin submission, SVN publication, tag, commit or push performed in this pass. Prepare a distinct release version before distributing new public updates; current version remains 1.0.7.

### Official references

- https://developer.wordpress.org/plugins/wordpress-org/detailed-plugin-guidelines/
- https://developer.wordpress.org/plugins/wordpress-org/using-the-mcp-server/
- https://wordpress.org/plugins/plugin-check/
- https://developer.wordpress.org/block-editor/reference-guides/packages/packages-interactivity/

## WordPress.org pre-submission audit, December 8, 2026

The release candidate is version 1.0.7. The folder, main file stem, package name and text domain agree on `publications-list-display-for-zotero`. The local submission correspondence still requests reviewer confirmation of that slug. Confirm the assigned slug in the WordPress.org review thread before uploading.

- Reproduced a pending source-specific cron event surviving cleanup. Cache clearing, deactivation and uninstall now cancel every event on the plugin's batch hook. On a disposable MySQL 8.0.35 database, each path removed batches for two sources and retained an unrelated event. Deactivation preserved all 123 publications, cache clearing emptied the index, and uninstall removed both plugin tables and the settings while preserving the test page.
- Ran the default Plugin Check suite with the runtime bootstrap against the extracted final ZIP on stable WordPress 7.2. It returned no findings. PHP syntax, WordPress-Core PHPCS, JS and CSS lint, the PHP and JS regression suites and the production build passed. The Unicode fallback tests also passed with both mbstring functions disabled.
- Verified ZIP integrity and all 27 packaged files against the checkout. The archive includes readable source, build metadata, GPL license and the external-service disclosure. SHA-256 is `c27545aa0f9673de19970c046d0b5864dab68b05fefb90aec3cec445ce3763b1`.
- On WordPress 7.2 and PHP 8.5.5, the public group 136065, collection RS53AEWX, synchronized 123 entries through WP-Cron on MySQL. Chromium verified search, zero results, year/type/author filters and forward/back pagination. On SQLite the editor rendered two configured instances after saving and reloading. Filtering one preserved the other's results and page size. Keyboard author selection and dismissal passed at a 375-pixel viewport.
- WordPress 7.0-series Playground with PHP 8.3 rendered 123 entries using alternate WP-Cron and ordinary page revisits. This minimum-version smoke test preceded the hook cleanup fix. The December 8 default WordPress 7.2 Playground test found traffic-triggered WP-Cron disabled and no publications after four minutes.
- Private-library authentication, Redis/Memcached concurrency, multisite lifecycle and historical upgrades were outside this run. The reviewer controls the assigned directory slug.

## Security and accessibility review, December 8, 2026

**Release decision.** Hold submission for a private-source access decision. The updated 1.0.7 ZIP has SHA-256 `91529c79dcf89b4d3fab6835c0d6c0fc598428c00f2d49aff1d09de6c8e01a01`. All 27 files passed ZIP integrity and byte comparisons.

### Security

- **High for sites using private libraries with untrusted contributors.** Both read endpoints authorize any account with `edit_posts` to query an indexed source without checking access to the page displaying it. Contributors have this capability in a standard installation. The backend also uses the site-wide key for block-selected library and collection overrides. A broadly scoped key therefore expands which collections content authors can select. This finding comes from reviewing the renderer, worker and REST authorization. The audit used public data. Before release, define the administrator-approved scope for credentialed sources and enforce the same policy in previews, sync and REST reads.
- **Access after unpublishing.** Anonymous reads require a valid source signature, but its input contains source parameters and no publishing page or revocation state. Someone who already received the signature can retain read access to the index after the page is made private or removed, while the signature and index remain valid. For revocable publication, bind access to a currently published grant and invalidate it when the last authorized publication is withdrawn. Hiding abstracts in the block is a presentation setting.
- **Credential hardening implemented.** Credentialed requests to the fixed Zotero API endpoint now disable redirects to keep the custom key header on the original host. A transport-argument regression passed with a fixture key. Public, keyless requests retain their existing behavior.
- **Controls tested.** On stable WordPress 7.2, both public routes returned HTTP 403 for unsigned requests, 200 for a signed public source and 400 for a malformed collection. Regression fixtures passed for administrator capabilities and nonces, rate limiting, retry handling and diagnostic redaction. Reviewed SQL parameterization, output escaping, source normalization and cron argument construction.
- **Build dependencies.** npm reported 331 affected development dependency entries, including 17 critical and 128 high. These counts include transitive and inherited findings. The production-only audit reported zero. The archive excludes node_modules. npm reported no automatic fix for the direct @wordpress/scripts dependency. Review the toolchain before building with untrusted inputs.

### Accessibility

- Fixed three unnamed year, type and author selectors in the editor preview. Added names to author suggestions and both synchronization progress indicators. Escape now invalidates a pending suggestion request so it cannot reopen the list after dismissal.
- Chromium and axe-core found zero violations in the tested plugin regions after rebuilding. Coverage included initial results, open author suggestions, empty results, the editor canvas, administrator settings, and a 320 CSS pixel viewport with no horizontal overflow. Separate fixtures exercised plugin-rendered pending and error markup.
- Keyboard testing covered delayed suggestion dismissal, focus return, selection, search, filters and pagination. PHP and JS regression tests, lint, WordPress-Core PHPCS, production build and Plugin Check with runtime bootstrap passed.
- Manual screen-reader interaction, other browser engines, private Zotero accounts and persistent-cache deployments remain outside this audit. These results do not certify WCAG conformance.

## Private source approval and withdrawal retest, December 8, 2026

Both private-source findings above are addressed in the rebuilt 1.0.7 candidate. Administrators explicitly approve exact library or collection scopes in Settings. The worker checks its credential against the index partition before importing. Legacy indexes of unknown credential provenance are excluded. Non-administrator previews and signed REST requests require a current, password-free publication. The cached publication ID only accelerates lookup. WordPress rechecks its status and block content, including referenced synced patterns.

- The extracted ZIP passed the source access integration suite on stable WordPress 7.2 with SQLite and MySQL 8.0.35. Fixture credentials went only to the exact approved collection. Contributor approval attempts left settings unchanged. Removing approval made the credentialed index unavailable.
- With two publications, withdrawing one preserved access. Password-protecting or unpublishing the last one, or removing the source from its synced pattern, returned 403 on both REST routes using the previously issued signature. A warmed block fragment also respected withdrawal.
- The live public Zotero collection synchronized 123 items and passed search, filters and pagination. The minimum WordPress 7.0-series / PHP 8.3 Playground smoke test displayed the same collection using alternate WP-Cron. Accessibility scans covered the updated administrator form, editor and bibliography. The private upstream response was simulated.
- Plugin Check including runtime checks, PHP and JS regression suites, PHP syntax, WordPress-Core PHPCS, JS/CSS lint and the production build passed. All 28 ZIP files passed integrity and byte comparisons. SHA-256 is `bdfe1f2e624f3e9335fc672988bc3d46c3cb64e5353bd15fbabad12244228405`.
- Public grants use WordPress post status, post passwords and saved block content. Theme-template-only placements need a matching published content block. Sites using a separate membership layer should verify their access model before publishing private bibliographies. Full-page and CDN caches are administered separately. The directory slug still needs reviewer confirmation.

## Published 1.0.8

WordPress.org published version 1.0.8 under the confirmed slug `publications-list-display-for-zotero` in [SVN revision 3853193](https://plugins.trac.wordpress.org/changeset/3853193/). All 28 files in the [public download](https://downloads.wordpress.org/plugin/publications-list-display-for-zotero.1.0.8.zip) matched the tested release. The tested local ZIP had SHA-256 `593232fb7020727787e01460212fce7fba0f33a826eefd284d6ce911a885be2e`.
