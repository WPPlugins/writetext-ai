# REST locale correction and existing-data repair

## Track 1: plugin correction

The 5.0.1-dev source accepted `af-ZA` for a plain WordPress site whose stored
locale was `af`, but exported products as `af`. Language discovery ignored its
`match_language=false` argument, product export disabled fallback mapping, and
category fallback enabled it. Store default language and posts/pages used another
mapping path.

REST discovery, defaults, validation and record exports now share canonical
resolution in the current blog. Configured exact country mappings take priority.
An existing regional locale stays regional; a base-language mapping does not
overwrite another explicit region. Neutral locales use configured mappings or
the plugin's existing fallback table (`af` becomes `af-ZA`). The raw helpers still
support callers that explicitly disable mapping. REST applies mappings once to
the source locale, so a mapped output is not treated as another source locale.

Products and categories resolve their own WPML/Polylang language before
canonicalization. Request languages are never copied onto records. Canonical
requests resolve back to the exact multilingual source code; absent or ambiguous
owners are rejected. Polylang regional slugs and the prior language context are
preserved. Discovery is evaluated per active blog without a cross-store cache.

Standalone regression commands, from the plugin directory:

```sh
php tests/rest-language-smoke.php
php tests/rest-language-smoke.php wpml
php tests/rest-language-smoke.php polylang
```

These use the real REST callbacks and language helpers with isolated platform
fixtures. Before the production-code edit, the product callback returned status
200, totalCount 1159 and recordId `62` with language `af`; the regression failed.
After the edit, the fixture exports record `62` and category `12` as `af-ZA`.
Checks include neutral and regional locales, configured/unconfigured mappings,
hidden WPML locales, regional ownership, ambiguity rejection, unsupported
languages, and subdirectory multisite metadata/context isolation.

These are not authenticated deployment tests. An unauthenticated read of
`wp-multistore2.demostorewritetext.ai` returned 401. The operator will deploy the
release ZIP. Deployed-source parity and the real product/category retest remain
pending; no deployment or resync was performed by this task.

After dev deployment, use existing authorized REST credentials to:

1. Read store-info and stores-languages for the target store; verify languages,
   defaultLanguage and languageCountry agree on `af-ZA`.
2. Repeat the original paginated product request and a direct `recordId=62`
   request. Verify SKU `MH01`, name, ID, count and language without mutating data.
3. Read a real category from that store and repeat its direct-ID request. Verify
   its own locale, ID and parent relationship.
4. Confirm `language=af`, an unsupported language and a different storeId fail.
5. Repeat on regional, mapped, WPML, Polylang and multisite fixtures. A foreign
   translation must never be relabeled to satisfy the request.

## Track 2: existing synced data — separate, not implemented

Deploying this plugin does not change existing catalog documents. The language
change does not modify WordPress product timestamps, so an incremental import
using fromDate is insufficient. A complete scoped reread/reimport of the affected
store and record types is required to guarantee coverage of unchanged records.
This is a scoped reconciliation, not permission to delete/rebuild a catalog or
start a production resync.

Do not start that import until backend identity/upsert behavior has been audited.
The backend was outside this task's scope: automatic reconciliation is unverified.
A naive import may create a second record if language participates in its key.

The separate repair work must:

1. Inventory and snapshot affected records using tenant/webshop, URL/store scope,
   record type and stable WordPress recordId. Use source-language ownership and
   the store's mapping to establish `af` -> `af-ZA`; do not globally replace `af`
   or merge real regional translations. Include product/category relationships.
2. Audit persisted IDs, unique keys, importer matching, language indexes, generated
   fields, generation/history references and trial-selection references. Establish
   whether changing only language metadata preserves identity. No storage-ID
   rewrite is authorized by this plugin task.
3. Where identity permits, update canonical language/index metadata in place while
   retaining the existing catalog ID and all references. If identity embeds the
   language, design a reviewed alias/lookup reconciliation that retains existing
   IDs; do not create replacement IDs as an incidental reimport side effect.
4. If both neutral and canonical records already exist, prepare an explicit
   conflict/merge plan before writes. Preserve all generated content, history and
   trial selections; do not silently overwrite, delete, or choose by timestamp.
   Ambiguous ownership or conflicting content requires review.
5. Make reconciliation idempotent and scope-bounded, with a dry-run report,
   checkpoint/resume strategy and rollback. Then perform the complete scoped
   reread through the verified matching path, updating existing identities.
6. Verify one logical record per source identity, unchanged persisted IDs and
   references, complete generated/history/selection data, correct relationships,
   and grid visibility under `af-ZA`. Repeat the operation to prove no duplicates.

Until that separate repair is implemented and verified, the corrected export
alone cannot guarantee that old neutral records disappear safely or become
visible in canonical-language grids. No catalog IDs, records, content, history,
trial selections or backend code were changed here.
