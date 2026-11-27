# System metadata exclusion regression

Run from the WordPress `htdocs` root:

```bash
php wp-content/plugins/writetext-ai/tests/system-meta-exclusion-smoke.php
```

`includes/functions-system-meta.php` owns `wtai_is_excluded_system_meta_key`. Both the REST class and product helpers load the same helper. The existing `wtai_excluded_system_keys` hook supports exact keys and terminal-prefix wildcards; underscore-prefixed private metadata remains excluded independently of hook overrides. The legacy `wtai_custom_product_fields_skip_meta_fields` hook retains its exact discovery-skip behavior.

The nine WPC 8.7.7 controls are excluded by exact identity: `woosb_disable_auto_price`, `woosb_exclude_unpurchasable`, `woosb_layout`, `woosb_manage_stock`, `woosb_shipping_fee`, `woosb_limit_whole_min`, `woosb_limit_whole_max`, `woosb_total_limits`, and `woosb_discount`. Field identities were verified in the vendor's published 8.7.7 metadata declarations at https://plugins.svn.wordpress.org/woo-product-bundle/tags/8.7.7/includes/class-backend.php. No vendor implementation was copied or installed.

This is not a blanket `woosb_*` exclusion or full WPC bundle integration. Descriptive custom fields remain eligible under existing rules; final price, stock and SKU retain their native built-in exports. Other integrations can use the existing hook for known system metadata, without classifying all plugin fields or scalar values as configuration.

The suite uses only in-memory query, metadata, product and request fixtures. It covers fresh/cached inventories, per-product values, public inventory, product/content exports, stale explicit generation selections, built-in commerce values, hook extensions/overrides, numeric zero, and preservation of merchant metadata. The legacy record path has three existing warnings (undefined `product_ids`, foreach on its null value, undefined `is_doing_bulk_generate`); the suite captures only those known messages and rejects any unexpected warning.

## Connected-store acceptance

Local tests do not prove the reported store is fixed. After an authorized release/install, verify connector inventories and product payloads omit all nine keys while descriptive custom fields, price, stock and SKU remain. A stale selected configuration key must not supply generation context.

After a separately authorized fresh catalog fetch, compare platform attribute options and saved selections in the same store/language scope. Connector omission may leave already-imported platform attributes intact. If retained rows exist, record their source and attribute identities and scope backend reconciliation separately. Do not delete catalog dictionaries, history, preferences, or underlying merchant metadata by hand. Do not run paid generation to validate this without authorization.

This patch does not bump versions, package installers, deploy, or reconcile remote persisted data.
