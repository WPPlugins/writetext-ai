# REST product pricing (FR-0552)

Run from `htdocs`: `php wp-content/plugins/writetext-ai/tests/rest-price-smoke.php`.
The suite reuses the existing standalone system-metadata test boundary; it performs no database, WordPress bootstrap or HTTP writes.

Both consolidated product exports and nested variant exports expose native `regular_price` as a built-in attribute, labeled Regular Price. It is also discoverable through the product-attributes inventory and exact attribute filtering. This field is read-only; existing `price` writes still update the regular price.

`price` retains WooCommerce's current effective selling price. `sale_price` and its date bounds retain WooCommerce's configured values, including future/expired sales and zero. Example variation: current price `45.00`, regular price `50.00`, sale price `45.00`. Google can map Price to `regular_price` and Sale price to `sale_price`; other channels retain their current-price behavior. Existing pinned mappings are not rewritten by this connector change.

Variable parents retain their current aggregate price and their own empty regular/sale prices. Never invent a regular/sale pair by independently taking minima across children. Each variation exports its own prices, without inheriting sibling or parent prices. Empty attributes may be omitted by the normalized variant path, as before.

Install the updated connector and fetch current webshop data before verifying downstream values. The current Web backend already recognizes `regular_price` as operational and supports it in Google mapping. This connector fix does not change the parent Operational attributes Price display, automatically repair historical catalog data or pinned mappings, resolve the separately reported variation-selection mismatch, publish to Google, or prove deployed acceptance.
