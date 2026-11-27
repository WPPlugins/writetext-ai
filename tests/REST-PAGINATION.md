# Product export pagination

`WTAI_Rest::get_products` orders by modification time ascending, then product ID
ascending. Keep both keys in the ordinary WordPress/Polylang `WP_Query` and the
WPML SQL query. Product types, statuses, language/store filters, incremental date
boundaries, and the response schema are unchanged. Categories already order by
their unique term ID. Post/page export is outside this product-only change.

Run from `htdocs`:

```sh
php -l wp-content/plugins/writetext-ai/includes/class-wtai-rest.php
php wp-content/plugins/writetext-ai/tests/rest-product-pagination-smoke.php
php wp-content/plugins/writetext-ai/tests/rest-product-pagination-smoke.php polylang
php wp-content/plugins/writetext-ai/tests/rest-product-pagination-smoke.php wpml
php wp-content/plugins/writetext-ai/tests/rest-language-smoke.php
php wp-content/plugins/writetext-ai/tests/rest-language-smoke.php polylang
php wp-content/plugins/writetext-ai/tests/rest-language-smoke.php wpml
```

The isolated fixture exercises the real export handler with 257 products sharing
timestamps, four page sizes, exact-once identity coverage and language/status
scope assertions. It does not bootstrap a live WordPress database or prove a
deployed site's query plan. Stable ordering resolves timestamp ties; concurrent
catalog changes can still move rows in offset pagination.

The companion Text sync safeguard rejects duplicate IDs and advertised count
mismatches before accepting completion. Deploy the plugin and matching Text API
and Functions assemblies. Recover previously omitted products with a full fetch
after rollout; an incremental watermark alone can leave older missing records
behind. This change does not deploy or trigger synchronization.
