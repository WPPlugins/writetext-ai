
# Change Log

Plugin Name: WriteText.ai
Plugin Description: Enrich product data, generate product content, and publish to your store and other sales channels.

All notable changes to this project will be documented in this file.

The format is based on [Keep a Changelog](http://keepachangelog.com/)
and this project adheres to [Semantic Versioning](http://semver.org/). 

## [5.2.1] - 2026-12-18

### Added

– Connected WooCommerce stores can prepare, inspect, and publish a storefront llms.txt file for supported store languages.
– The connector supplies shipping markets, eligible brands and products, WooCommerce sales rankings, public guides, and policy pages for llms.txt. It can surface candidate Shipping, FAQ, and Contact pages when they have no eligible assignment.
– The connector can retrieve category and product rankings separately. Category results return public top-level archives with eligible products, ordered by net sales over the past 90 days, with eligible zero-sales categories filling remaining spots.
– The connected platform can check the installed WriteText.ai, WordPress, WooCommerce, PHP, and SEO plugin versions through an authenticated request.
– The welcome page shows active service alerts. You can collapse an alert, reopen it, or leave it to disappear when it expires.

### Changed

– Selecting “Start generating text” after setup now requests the first catalog sync automatically when the webshop is ready.
– The llms.txt generator excludes storefront links when WordPress discourages indexing and skips categories, brands, products, guides and policy pages marked noindex by Yoast SEO, Rank Math or All in One SEO.
– Category sync reports whether each category URL is eligible for inclusion in llms.txt.
– The plugin readme explains the Free, Growth and Scale plans, monthly generation limits, and US dollar credits that replace units. It also lists which sales channels can be connected directly and which require a support request.

### Fixed

– Connected WordPress Multisite stores can generate and publish llms.txt for their own subsite and supported language routes.
– The llms.txt Brands option recognizes public brands shared across WPML languages and uses the selected language’s archive links when WordPress returns default-language links.
– On single sites using WPML or Polylang, publishing a new language-specific llms.txt no longer creates a folder that can block the language homepage. Existing files keep their current locations.
– Managed llms.txt files now open correctly when WriteText.ai adds a cache-busting parameter to check for the latest content.
– The llms.txt shipping countries now match the destinations configured in WooCommerce, even when no shipping method is active.
– The welcome page shows a single WriteText.ai update notice and distinguishes optional updates from required ones.

## [5.1.1] - 2026-12-07

### Added

– The WooCommerce connector can return related product IDs for a product in the connected store and requested language. Results use stable pagination and include page and product totals.
– WooCommerce global attribute definitions and stable IDs are available for a requested store language. Product sync preserves the ID of an assigned global attribute even when its value is blank.

### Changed

– Updated the WooCommerce connector setup and welcome screens. Webshops can link their WriteText.ai account, select a supported SEO plugin or confirm that they want to continue without one, then open the connected webshop from a dedicated setup completion screen.
– Moved the authorized API user to a dedicated settings screen. First-time setup assigns API access to the WordPress administrator who links the webshop.
– Shows a centered spinner while installing or activating an SEO plugin, finishing setup without one, or saving the authorized API user.
– Shows the save confirmation or error below the authorized API user heading and keeps the connector footer visible while scrolling.
– Shows connection recovery feedback below the welcome heading, puts the next step on its own line after success, and shows a centered spinner while retrying the webshop connection.
– Records Start generating text clicks and reports the first welcome-screen visit once under Visited welcome page.
– Records separate visits to the SEO selection screen and the screen for multiple active SEO plugins.
– Shows which SEO plugins are active when more than one is detected and links to WordPress Plugins to resolve the conflict.
– Adds an external-link icon to Start generating text and Manage plugins and aligns each icon with its label.
– The plugin declares WordPress 6.7 and PHP 7.4 as minimum requirements, and the activation notice shows the WordPress minimum.

### Fixed

– Open the connected webshop directly when starting text generation from the plugin.

## [5.0.1] - 2026-11-27

### Added

– The product attribute inventory supports filtering by store locale. Without a locale, it lists product-local attributes and custom fields across all languages. Newly written fields become available on the next inventory request.
– Per-record transfer diagnostics record failure and skip reasons for generated content and product attributes, including API status, blocked built-in fields, unchanged values, validation failures, and attribute errors.
– Active SEO plugin and Free/Pro edition discovery for connected stores, including refreshed store information after integration changes, so the platform can identify All in One SEO Free category metadata limitations.
– Product data enrichment from the platform: read and update supported product fields, custom fields, and attributes, including attribute terms and missing variation combinations.
– WordPress content synchronization: expose posts and pages alongside product and category data, with record totals and category representative-product selection for platform workflows.
– Connected-store discovery for subdirectory multisite installations, with language-country mappings and language discovery for WPML and Polylang stores.

### Changed

– Skip WooCommerce-reserved attribute slugs during transfer while retaining the reserved-name reason in diagnostics; other attributes continue normally.
– Built-in product attribute transfers update only the GTIN/UPC/EAN/ISBN barcode; other native commerce fields are skipped while custom attributes and custom fields remain transferable.
– Storefront structured data and SEO output are handled by the store’s SEO integration; the connector no longer publishes its own schema or overrides SEO output.

– WriteText.ai now runs enrichment, generation, keyword analysis, and publishing in one centralized platform. The WooCommerce plugin serves as the store connector, replacing the former in-plugin product grids, editing screens, and bulk automation controls with a focused connection page.
– Simplified connection management with an authorized API user setting, direct access to the connected webshop in the platform, and a countdown redirect after setup that users can pause by choosing “Stay here”.
– Updated plugin instructions, translatable copy, and WriteText.ai branding for the centralized platform workflow. The plugin readme explains the WooCommerce connector, bulk product and category workflows, and supported sales channels.

– Updated the compatibility information for WordPress, PHP, WooCommerce, and supported SEO and multilingual integrations.

### Fixed

– Reconnecting a WooCommerce shop registers its REST API key for the new webshop and verifies the store connection before continuing to sync. A failed check can be retried from WordPress.
– The product attribute inventory returns the same keys as product exports, including exact custom field keys. Attribute updates also accept legacy attr- keys.
– RT-0036 preserves the original key when transferring an existing WordPress custom field and updates product-local WooCommerce attributes in place, preventing duplicate fields or attributes.
– FR-0906: Preserve transferred casing on the same WooCommerce taxonomy term and return stored term names; leave product meta fields unchanged.

– Synchronize EAN barcode updates and clearing across linked WPML and Polylang product translations, including stale translations, while preserving requested modification timestamps and rejecting barcodes used by unrelated products.
– Stabilize product export pagination when products share modification timestamps, preventing repeated or missed products across pages on WordPress, WPML, and Polylang.
– Restore the WriteText.ai header logo and matching display size consistently across connected-store builds. Version plugin image URLs by file contents so updated logos refresh automatically, including same-version rebuilds.
– Export regular prices separately from current and sale prices for products and variations, preserving each variation’s own pricing for Google Merchant mapping.
– Refresh connected-store SEO settings after supported plugin activation or deactivation. After a connected store opts out of SEO integration, activating Yoast SEO, All in One SEO, or Rank Math automatically selects it when it is the only active SEO family. Free and Pro editions count as one family.
– Keep the SEO selection step visible whenever confirmation is required, including when only one integration is active. When different SEO families are active together, setup asks the administrator to resolve the conflict and the platform reports no confirmed integration.

– Exclude internal bundle configuration fields from selectable attributes and generation context, including cached field lists, while preserving descriptive custom fields and final price, stock and SKU values.
– Canonical REST locales now agree across store discovery, defaults and product/category/content exports, including neutral WordPress locales, configured country mappings and regional multilingual ownership.
– Product attribute updates now preserve complete text and array values containing commas or pipes when their content type is specified, while retaining legacy splitting for existing integrations.
– Improved connection and content-transfer reliability: renew expired connection tokens, discard cached delegated tokens missing required read scopes, and retry expired-token content reads once.
– Failed generated-content reads, image-alt reads, and category content writes are now reported as failed transfers; successful reads with no generated content remain skipped transfers.
– Transferring image alt text no longer automatically marks it as reviewed.
– Corrected connection-popup spacing and the alignment and branding of the deactivation feedback heading.
– Fixed the live platform link in the WooCommerce landing page and the automatic return after connecting a webshop.

## [4.5.1] - 2026-06-16

### Added

– Default templates for new webshops: new webshops start with a default template already in place, preselected in the Bulk Generate and Full Automation modals and applied to products or categories previously generated with a different template. A different template selected during a session is retained for the rest of that session.
– Live service status notices: a notice now appears when a connected service, such as OpenAI or Serpstat, is unavailable. It shows on page load, updates in real time across the product grid, edit pages, and keyword pipeline, and clears on its own once the service is back.
– Product status indicator in the WooCommerce product grid: product status is visible directly in the grid without opening each item.
– WriteText.ai can now write content directly to WooCommerce: no need for a separate SEO plugin, removing the dependency on an additional plugin to handle content fields.

### Changed

– Alt text generation: processes up to 22 images per product in a single run, up from 11, so more product images are covered.

## [4.4.2] - 2026-05-18

### Fixed

- Fix issue with the bulk category tooltip not displaying when brand voice options are empty.

## [4.4.1] - 2026-05-18

### Added

– Bulk keyword analysis for categories: run keyword analysis across multiple categories at once; WriteText.ai identifies the target keyword for each and adds results to the pipeline. 
– Bulk generation for categories: generate descriptions, meta titles, meta descriptions, and Open Graph text across a selection of categories in one run. 
– Bulk transfer for categories: transfer generated content to your store for multiple categories at once. 
– Full automation for categories: keyword analysis, content generation, and transfer for categories can now run automatically without manual intervention. 

### Changed

– Improved keyword analysis: better evaluation and ranking of keyword candidates surfaces terms that more closely match real search demand.

## [4.3.1] - 2026-04-13

### Added

– People Also Ask question blocks for templates: add PAA questions sourced from search data as individual content blocks, each generating a focused answer in paragraph or bullet format with an optional heading.
– FAQ questions sourced from PAA data: The FAQ block can now draw from PAA data when generating questions, with a fallback to product information when PAA data is not available.
– Product type support: WriteText.ai now generates content suited to bundled, grouped, variable, virtual, and downloadable products, reading the product type from your store automatically with no additional setup. 
– Quick save to global settings: Settings configured on a single product or in bulk can now be saved as global defaults in one click from any point in the plugin. 
– Product tags as a data source: Product tags can now be included alongside attributes and meta fields when generating content, with the option to enable or disable tags in data source settings. 
– Category filtering in the bulk generation grid for Magento. WooCommerce and Shopify support category filtering natively. 

### Changed

– Brand voice is now editable: brand voices can now be edited directly within the platform at any point after they are built, allowing you to update tone, vocabulary, or style instructions as your approach evolves.

## [4.0.1] - 2026-02-18

### Added

– Brand voice: Create custom brand voices from existing products, CSV uploads, or brand guideline PDFs to ensure all generated content matches your brand's unique tone and style. 
– Link brand voices to one or more webshops for centralized brand management across multiple stores. 
– Overall template instructions for setting global guidance across all template sections. 
– Basic and advanced web research options for customizable content enrichment. 
- Invalid image > "Do not show this message again" checkbox.
- Invalid image > include in the payload the image URL without the imageID that is used in the template.

## [3.7.2] - 2025-12-17

### Fixed

- Resolved an issue where the "Last transferred to WooCommerce" column in the grid displayed the current date when the transfer was created from the single edit page.

## [3.7.1] - 2025-12-17

### Added

– New status label on the edit page.
– PRO badge to the search intent section.
– Warning when no template is selected.
– Filtering based on the last template used in the previous generation.
– Viewer user role with read-only access.

### Changed

– Clearer status indicators now show what is queued and what is actively running.
– Bulk actions can now be cancelled while queued.
– Bulk transfers are now cancellable.
– Removed “queued for transfer” as a filter option.
– Single edit pages now restore the most recent progress bar state.
– Primary and Star badges are now visible in Pipeline edit mode.
– Product and category names are included as default seed keywords without being shown in the seed keywords field.
– Default number of visible seed keywords is now 3 for new users and fresh installations.
– Clarified automatic regeneration behavior so only previously generated text types are regenerated.
– Bulk actions are no longer allowed when only one item is selected.
– Fixed responsive UI issues.
– Optimized grid loading and pagination.
– Country selection popup no longer appears when locale already includes both language and country.
– History logs now indicate whether transfers were performed manually or via automation.
– General API enhancements, clearer help text, and bug fixes.

## [3.5.12] - 2025-12-10

### Changed

- Free Trial banner now allows users to book a consultation for additional testing credits based on their needs.
- Improved clarity and helpfulness across various system messages and error texts.

## [3.5.11] - 2025-12-01

### Fixed

- Fix issue with alt text not transferred when current alt text saved is empty.

## [3.5.10] - 2025-11-21

### Changed

– Update the rest endpoint rate limit expiration date and time checking.

## [3.5.9] - 2025-11-07

### Added

– Email notification for completed Bulk Transfers. 
– REST API for faster and more reliable bulk transfer.  
– Multi-selection across filters and pagination for bulk operations.
– New API endpoint for product data (attributes).  

### Changed

– Bulk Transfer expanded to **5,000 items per batch**.  
– Save template meta keys and image alt text during bulk transfer.  
– Daily product detection cron with email notification for new items.  
– Improved automation progress messages (“Running full automation…”).  
– Additional handling for failed transfer IDs in `/bulk/id`.  
– Optimized asynchronous operations and background processes.  
– Enhanced global settings text and guidance. 

### Fixed

– Improved performance and stability during large-scale operations.  

## [3.5.8] - 2025-09-26

### Added

– Template builder for creating structured layouts with sections such as intros, features, FAQs, and image blocks.  
– Custom prompts for individual template sections, giving more control over brand voice and messaging.  
– Full automation flow from keyword analysis to generation and auto-transfer into WooCommerce.  
– Negative keyword support to exclude irrelevant or low-quality terms across products and stores.  
– Email notifications for completed keyword analysis and automated content updates.  
- Product research option to enrich limited product data using AI image analysis and online sources.  

### Changed

– Improved layout and styling options, with CSS classes applied to each section for easier customization.  
– Enhanced Answer Engine Optimization (AEO) support by structuring content with headings, lists, FAQs, and Q&A blocks.  
– Refined keyword analysis pipeline with broader attribute coverage and improved seed keyword extraction. 

### Fixed

– General performance improvements and minor UI/UX fixes across product and bulk generation. 

## [2.1.1] - 2025-04-23

### Added

- Keyword cannibalization filtered list for products and categories.
- Register the countries for the domains to be used in keyword cannibalization.

### Changed

- Updated new version banner welcome screen.

### Fixed

- Hide notice displays for WTA pages that does not belong to writetext.ai to prevent layout issues.
- Fix free to premium banner not displaying for newly setup users.
- Fix for some informal pronouns for other languages not highlighted.
- Fix for preview not displaying in the grid if WP text is empty and after new text generation or transfer.
- Fix for incorrect Generate label displaying in the single edit page after doing bulk rewrite.

## [2.0.5] - 2025-04-10

### Changed

- Declare WooCommerce HPOS compatibility.

## [2.0.4] - 2025-03-27

### Changed

- WooCommerce marketplace compatibility.

## [2.0.3] - 2025-03-25

### Fixed

- Remove dependency to WordPress's heartbeat js to ensure that the product grid will still work even if heartbeat is purposely disabled.
- Fix conflict with All in One SEO plugin filter for displaying seo fields when no source has been set yet.
- Fix issue with Polylang not displaying correct writetext values in the field for other languages.

### Changed

- WooCommerce marketplace compatibility.

## [2.0.2] - 2025-03-13

### Fixed

- Resolved issue with All In One SEO not displaying the generated meta title, description, and OG description on the WC product edit page.
- Fix issue with wtai_bulk_product_ids param from failed bulk email notification.

### Changed

- Displayed the terms and conditions notice on the initial page load in case it hasn't been accepted by the user yet, so they can see it right away before using WriteText.ai.

## [2.0.1] - 2025-03-05

### Added

- Introduced a structured Keyword Optimization Pipeline that prioritizes low-difficulty, easy-to-rank keywords and gradually targets more competitive ones for strategic and effective SEO growth.
- Introduced a new filter to sort products by keyword optimization status in the product grid.
- Added traffic potential insights, providing visibility into the potential impact of optimized keywords.
- Added an option to select relevant search intent during the keyword optimization process.
- Introduced a keyword optimization tab within the bulk generate pop-up for managing bulk keyword analysis.
- Introduced a quick feedback button to allow users to easily provide input on generated content.
- Improved pagination to simplify navigation and management of extensive product inventories.
- Highlight keywords for alt text image

### Changed

- Updated the bulk generate pop-up with a tabbed settings interface for better usability.
- Updated the conditions for using reference products, expanding selection options to include all products in the catalog.
- Updates for the "Highlight potentially incorrect pronouns" feature.
- Various updates for the global settings layout and additional settings for keyword optimization.
- Updates for the Setup Wizard to include keyword optimization related setup.
- Optimize rendering of writetext-ai field datas to the grid.
- Various text, labels and tooltips update.

## [1.40.4] - 2024-10-10

### Fixed

- Fix issue with credit count not updating after generating alt image text only in the product edit page.
- Fix incorrect label displayed in Transfer / Save metabox in product single page.

## [1.40.3] - 2024-10-02

### Changed

- Minor readme.txt updates.

### Fixed

- Remove other settings in footer when force plugin update is effective.

## [1.40.2] - 2024-10-01

### Changed

* Update - Minor readme.txt updates.
* Update - Popup blocker label update for the settings page.

## [1.40.1] - 2024-10-01

### Added

- Spellcheck suggestion for selected keywords.
- Product category text generation, transfer, saving and mark as reviewed.
- Representative products for product categories.
- Category grid, filter and history log.
- Added the setting for the minimum and maximum length for the category description in the Global Settings page.
- Added the setting for the minimum and maximum length for the category description in the Setup page.
- Added a Send feedback link in the footer.
- Free premium badge in the setup page and popup in other WTA pages for eligible accounts.
- Added a retry for the bulk transfer when the transfer fails because of a server related issue. Displays an error message when the maximum number of retry fails.

### Changed

- Updated the menu to include a separate link for the product text generation page.
- Updated the menu to include a link to the category text generation page.
- Updated the grid to include a headline to differentiate between Products and Categories pages.
- Updated the error message when ticking Mark as reviewed for a product without any generated text yet.
- Updated some user preference for the product category: Highlight keywords, show text on preview, pre selected text types, highlight incorrect.pronouns.
- Display country popup in category page if not yet selected.
- Updated UI for the footer.
- Various text and label updates.
- Mark as reviewed states for product and category.
- Added a custom prefix to IDs and classes specifically used by WriteText.ai to avoid conflict with other browser extensions.
- Make product featured image and alt text image as a part of the free feature.
- Update product featured image to be checked by default in the setup page.
- Update featured image to be saved per user preference instead of a product preference.
- Update popup blocker dismiss behavior.

### Fixed

- Fix issue when searching in reference product for bulk popup and product edit page.
- Fix issue with incorrect checked state in Mark as reviewed for the product edit page.
- Fix issue related to token for multisite users.

## [1.30.7] - 2024-08-29

### Added

- Added a dismissable notice to disable popup blocker in the setup, product list and settings page.

### Fixed

- Bug fixes.
- Fix issue with multisite - subdomain install token conflict.

## [1.30.6] - 2024-07-06

### Added

- Added Refresh data in Your own keywords section. The functionality will be the same as the Refresh data in Suggested keywords. Clicking either button will refresh data for both sections.

### Changed

- Updated UI for Start AI-powered keyword analysis CTA to be sticky.
- Refresh data should only appear when there is data to refresh for "Your own keywords" and "Suggested keywords" only. Refresh data will re-appear either when a new keyword is added or selected OR when data is stale. Refresh data for selected keywords and competitor keywords will always be available because SERP data can change daily.
- Updated SERP overview to display 100 records instead of 5.
- Updated the keywords to always be passed in lowercase even if the user has typed it another way.
- Display no data for results without data fetched from the API for rank, intent, search volume and difficulty columns in Keywords to be included in your text and Your Own Keywords sections.

## [1.30.5] - 2024-07-03

### Changed

- Various help text updates for the keyword analysis and remove translation files.

## [1.30.4] - 2024-07-02

### Fixed

- Fix for competitor keyword displaying an empty as of date in the help text message.

## [1.30.3] - 2024-07-02

### Changed

- Various placeholder and help text updates for the keyword analysis feature.
- Hide the keyword that is the same as the product name in the suggested ideas section.

### Fixed

- Fix the issue where the error message does not display when a stale error message is shown and a keyword that is the same as the product name is added.

## [1.30.2] - 2024-07-01

### Changed

- Remove "Rank" column in Keyword Analysis > Keywords your competitors are ranking on.
- Update selected state for the image alt text. If at least one image is selected, when moving from the previous or to the next product, all images for that product should be selected by default. 

## [1.30.1] - 2024-06-28

### Added

- Added MO/PO translations for CA, DA, DE, ES, FR, IT, NL, NO, PT and SV languages.
- New meta "wtai-fid" for field list used by the extension.
- Additional sections to keyword analysis: Selected keywords, ranked keywords, competitor keywords, your own keywords and suggested keywords.
- Added Start AI-powered keyword analysis action in keyword analysis. Removed Get Data CTA.
- Refresh data for selected keywords, competitor keywords and suggested keywords in keyword analysis.
- Sorting, filtering and load more for ranked keywords, competitor keywords and suggested keywords in keyword analysis.
- Adding of selected keywords from ranked keywords, competitor keywords, your own keywords and suggested keywords in keyword analysis.
- SERP data for ranked and competitor for keyword analysis.
- Additional option in bulk generation to use keywords you're currently ranking on.
- Additional option to add special instructions in bulk generation.
- Pass productName when doing keyword analysis and refresh data.

### Changed

- Mark as reviewed for image alt text.
- Keyword Ideas > Notice: The server is currently handling a lot of requests. Please retry after a few minutes.
- Display proceed button when a normal text field is generated together with an invalid image.
- Update for country selection popup to only allow one country selection instead of multiple. Country will now be mapped per language based on WP locale. The country will now be based on the locale unless the locale has no default country like "ca" language.
- UI overlay for keyword analysis and history popup.
- Various responsive UI fixes

## [1.20.11] - 2024-04-24

### Changed

- Removed the redirect to the setup page after plugin activation for WordPress version 6.5.2 and above as per the new guideline of the new WP version. See details here: https://core.trac.wordpress.org/ticket/60992

## [1.20.10] - 2024-04-19

### Added

- Added tooltip and disabled state for keyword input and semantic keyword selection if the total maximum value is reached.
- Added improved API logging.

### Changed

- Updated some code to conform to WooCommerce coding standards while still adhering to the PHP Coding Standard Sniffer.

### Fixed

- Fix issue with product attribute not saving in the product edit page when the featured image checkbox is selected.
- Fix issue with featured image not displaying invalid image warning.
- Fix incorrect message displayed for only one or multiple invalid image in the alt text.

## [1.20.9] - 2024-03-26

### Added

- Added wtai verification meta for security purposes.

### Changed

- Tested with latest version of WordPress 6.4.3, Yoast SEO 22.3 and WooCommerce 8.7.0.
- Last edited date, last transferred date, history dates and review date should display in server timezone and format.

### Fixed

- Tagging of extension review as Done during transfer for both bulk and single for some languages.
- Formatting issue of transferred meta title, meta desc and open graph wherein breaks and new line was removed.
- Credit not updating real time when only generating, rewriting, generating with reference product for only one field.
- Fix wrong field generation status for first time generated texts.
- Plugins > Setting link should go to setup page if setup is not yet done.
- If newly setup plugin, the "select all" checbox in edit page is not selected by default.
- Various minor UI issues.

## [1.20.8] - 2024-03-21

### Added

- Added Settings link in the plugins page.

### Changed

- Minor label updates.
- Do not allow empty fields in saving and transfer of text types and alt images.
- Consider "imageDataExpires" in checking if image is already uploaded in the server.
- Updated the available credits display source of data to "availableCredits" instead of "totalCredits".
- Do not allow Transfer selected and Saving in single edit page when generation is ongoing.
- Review extension API calls should use WP language code instead of the mapped language codes.
- Optimize calls to /Credit endpoint used in checking the accounts available credit and if account is premium.

### Fixed

- Fixed issue when hiding the bulk progress bar, the current ongoing progress is not displayed.
- Fixed incorrect bulk popup message left after clicking the OK button of the bulk prgress bar in edit page.
- Handling available credits display when an error is encountered while fetching the available credit limit.
- Other minor UI fixes.

## [1.20.7] - 2024-03-14

### Changed

- Updated plugin root filename.

## [1.20.6] - 2024-03-14

### Changed

- Removed credit cost in Generate / Rewrite CTAs for both single and bulk generation.
- Removed credit cost in Get Data CTA in Keyword Analysis.
- Added available credit display in the sticky footer together with other links. Available credit display is updated during page reload, after each field generation in single edit page and after each progress in bulk generation.

## [1.20.5] - 2024-03-07

### Changed

- Updated review extension custom meta to: <meta name="wtai-pid" data-platform="WordPress" content="{product_id}" >
- Updated the maximum images for alt text to 10 images for both bulk generation and single edit page generation.
- Enable rewrite for selected image alt text which has current platform value.

### Fixed

- Fix various issues from QA related to Version 1.20.4 updates.

## [1.20.4] - 2024-03-05

### Changed

- Updated credit cost computation display for image alt text in bulk generation to be per product.

### Fixed

- Fix various issues from QA related to Version 1.20.3 updates.

## [1.20.3] - 2024-03-01

### Changed

- Coding Standard Update: Sanitize custom queries and pass the parameters in $wpdb:prepare statements.
- Disable closing, prev and next CTAs during image processing in the single edit product page.
- Disable closing, prev and next CTAs during transfer in single edit product.
- Various text and label updates.

### Fixed

- Fix various issues from QA related to Version 1.20.2 updates.

## [1.20.2] - 2024-02-22

### Added

- Include the image alt text in bulk generation.
- Include the image alt text in bulk transfer.
- Credit calculation in bulk generation should also consider the image alt text generation.
- By batch uploading of images to the API to prevent timeout issue for bulk generation if image alt text generation and featured image is enabled.

### Changed

- By batch uploading of images to the API to fix timeout issue for single product edit page.
- Apply unified API call for image alt text generation and normal text types generation.
- Transfer should tag the extension review as Done.
- UI update for the review extension status. For rewrite and for factual check should be combined.
- Make image alt text and featured image a premium feature.
- UI update for the single generation confirmation popup.
- Update the list of items in the premium list popup to include the image alt text and feature image.
- Remove disable of image alt text when reference and rewrite is selected in single edit page.
- Various text and label updates.

### Fixed

- Fix various issues from QA related to featured image, image alt text generation and extension reviews.
- Fix issue in installation page when a plugin can't be downloaded. This should display the error: "Can't activate the plugin. Please try again or contact your site's administrator."

## [1.20.1] - 2024-02-12

### Added

- Review status from browser extension in grid WriteText.ai status filter.
- Display and tagging of "Done" of review status from browser extension: For rewrite and For factual checking in single edit page 
- Additional featured image option in product attributes section for the setup page, settings page, bulk popup settings and single edit page.
- Use featured image in generation of texts for both bulk and single edit page.
- Alt text generation of text in single edit page.
- Transfer/Saving alt text for images.
- Uploading of image to the API for featured image and alt text image.
- Notice and error handling for images uploaded used for generation and alt text.
- Split alt text generation request based on maxImageAltTextPerRequest from the API.
- Disable alt text for rewrite and reference product.
- Image alt text checkbox state based on user preference.

### Changed

- Include credit alt text in credits computation based on additional credit and rules from the API.
- Various tooltips and label updates to align with the new featured image and alt text feature.
- Hide Show text preview on hover on tablet to mobile breakpoints.
- Open WTA for all languages and display notice on WTA pages informing the user that the translation is ongoing.
- Revamp UI for keyword ideas filter and sorting.

### Fixed

- Remove unused "toggle panel" screen reader text in single edit page.
- Fix character count display in Custom tone and style and when selecting other tone and style.

## [1.12.7] - 2024-02-13

### Changed

- WP Coding Standard Update: Remove inline scripts and use WP default function "wp_add_inline_script". (country list dropdown and hide guideline state)
- WP Coding Standard Update: Fix loader_cursor.gif asset call. (text generation loader cursor in textarea fields)
- WP Coding Standard Update: Host signalr.js script locally inside the plugin asset files. (streaming in bulk and single generation)

### Fixed

- Fix issue with bulk Cancel button.
- Allow empty text saving in single edit page.

## [1.12.6] - 2024-01-30

### Fixed

- Various issues from QA related to coding standards.

## [1.12.5] - 2024-01-29

### Fixed

- Various issues from QA related to coding standards.

## [1.12.4] - 2024-01-22

### Changed

- Additional WP and PHP coding standard updates.
- Update "Save" button disable state in product edit page should not consider if the field type is checked or not.
- Updated preview param from "wta-preview" to "wtai-preview" to follow coding standards.
- Updated some texts for EN labels.
- Updated header from "Activity history log" to "History log" only.

### Fixed

- Fix issue with bulk actions no options available when the user switch from Free to Premium.
- Fix Select All not triggering disabled combination state for tone and style.
- Remove current product ID in the reference product list.
- Force premium handling of other product details.

## [1.12.3] - 2024-01-15

### Changed

- Update backend logo icon for menu on both link inactive and active states.
- Label updates: Page Title = Meta title, Page Description = Meta description, Product excerpt = Product short description.

### Fixed

- Fix various new and reopened issues reported by QA related to Coding Standard update and Premium/Free features update.
- Fix language value passed for global history.

## [1.12.2] - 2024-01-11

### Changed

- Ad display for non premium user now comes from the API endpoint /web/ad/SquareWordPress.
- Highlight keywords should be enabled in the product edit page for users who accesses the site for the first time.
- All field types should be enabled in the product edit page for users who accesses the site for the first time.

### Fixed

- Fix various issues reported by QA related to Coding Standard update and Premium/Free features update.

## [1.12.1] - 2024-01-05

### Added

- Premium and free feature updates in grid and single product edit page.
- Ad display for non premium user (Note: Current ad and url is hardcoded while waiting for the API).

### Changed

- WP and PHP coding standard updates.
- Sanitize email for token api connection.
- Only check if there is an updated version of the plugin on writetext pages and plugins page.

## [1.11.2] - 2023-12-18

### Fixed

- Fix issue with bulk generation credit calculation display when clicking "Select All" in bulk popup options.
- Fix display link of notice update error message.

## [1.11.1] - 2023-12-15

### Added

- Added Restore global settings link in the footer. When clicked, user preferences like tones, styles, audiences will reset to global default value for that user.

### Changed

- Updated some texts in the Installation setup page.
- Reset all user preferences when plugin is deactivated.

### Fixed

- Fix issue when a site has been deleted in the backend, it should redirect to setup page so that user can login and request for a new access token.

## [1.10.6] - 2023-12-14

### Changed

- Strip html tags for product attributes and other product detail values sent to the API.
- FAQ link in tooltip for reference and rewrite should redirect to new tab/window.
- Remove disable state for target input length for product description and excert when reference product is selected for both bulk and single product edit.

### Fixed

- Do not allow decimal entry in target length fields in bulk, single product edit, settings and installation.

## [1.10.5] - 2023-12-13

### Changed

- Additional text in tooltip for reference product and rewrite product.
- Update input character length variable in credit computation to include the html tags in the length.
- Sanitize passed text to the API to only allow certain html tags and remove not allowed attributes.

### Fixed

- Fix various issues from QA related to 1.10.4 updates.

## [1.10.4] - 2023-12-11

### Changed

- "Mark as Reviewed" checkbox should be unchecked if at least one field is generated and NOT reviewed or if there are no generated texts yet.

### Fixed

- Fix various issues from QA related to 1.10.3 updates.

## [1.10.3] - 2023-12-10

### Changed

- Labels update in product edit page: "Transfer to live" to "Transfer", "Not transferred to live" to "Not transferred".
- Disable generate and rewrite radio selections when generation is ongoing. Also added tooltip.
- Include semantic keyword in bulk generation if it is available for that product.
- Limit allowed language to "EN" only.

### Fixed

- Fix various issues from QA related to 1.10.2 updates

## [1.10.2] - 2023-12-08

### Changed

- Save the pre selected country if the user close the dropdown without choosing any options
- Change tooptip label for transfer ( Nothing to Transfer/ Already Transferred)
- Sentence case for "Steps" and small case for "or" in product edit filter
- Disable writetext.ai field if not generated yet and add tooltip
- Do not call reviewed if last status of the field is transferred
- Label update: "rewrite existing/live text" to "rewrite existing text"
- Disable transfer if already transferred
- Various label changes in the product edit page fields
- Default country for some languages
- New and updated translations for supported language
- If there reference product is selected, disable style/tone/audience, if rewrite is selected, do not disabled style/tone/audience, only disable reference product.
- Disable min/max field for reference product both on bulk and single product page

### Fixed

- Fix various issues from QA related to product edit page new layout, tooltip, credit computation and other UI/UX fixes

## [1.10.1] - 2023-11-28

### Added

- Product attributes in single product edit should save selected attribute per product preference.
- After bulk generation, the tones, style, audience, product attributes, description min length, description max length, excerpt min length and excerpt max length should go back to default global settings.
- Additional help text in bulk generation modal: "Cancellation is dependent on the server response; it may be disabled upon initial processing or when there are only 2 products or less left in your queue".
- Tooltip for disabled tone and style in product edit, bulk popup, settings and installation setup .
- Tooltip for disabled reference product when rewrite is selected and vice versa.
- Added minimum number of days of 365 to the No Activity days filter and display a tooltip when the minimum is reached.
- Added Steps and Hide Steps functionality for product edit page.
- Added back the single transfer button in product edit page.
- Added various message texts for product field status: "generated|not generated", "Not transferred to live".
- Country selection popup on first time visit of writetext product list and settings.
- Added back the error message when activating the plugin and Wordpress version is below 6.0.
- Added back the notification in the setup page for both administrator and non administrator users when the SEO plugin suddenly changes.
- Added new user capability "writeai_select_localized_country" on initial country setup upon installation.

### Changed

- Audience should be saved per user preference in product edit page, otherwise use the global settings.
- Clicking reset tones, style and audience filter should set the options back to the global settings value.
- Ensure that bulk generate tones, style and audience should always come from global settings.
- Locale used for text translations (PO/MO files) within the WrieText.ai wp-admin area should follow the predefined user locale or the site language if no user locale was set. 
- All calls to the API (ex: text generation) should follow the site language.
- Removed links in the footer for Terms and Condition, Privacy Policy and Cookie Policy.
- Revamp UI for product edit page affecting the keywords, generate/rewrite actions and WriteText and WP generated text fields.
- Interchange fields for WriteText.ai and WordPress text fields in product list.
- Update notification message for unsupported site language for WriteText.ai which also include a link to the settings page so the user can easily update the site language if applicable.
- Plural and singular label for bulk generate progress bar for "munute" and "second" labels.
- Keyword analysis section should be expanded by default.
- Include the keyword analysis section in the "Collapse/Expand All" toggle.
- Removed "Do not show these settings when bulk-generating text" in bulk generation popup and settings.
- Update credit computation formula to: new credit cost = base / generation + (generationTier * tier level).
- For bulk transfer, when no data is transferred, should display error message.
- For bulk transfer, only data with changes should be sent to the API to not ruin the statistics for the backend.
- For bulk transfer, disable Cancel button when 2 products or less is left.
- Update error message in product edit generation when all fields failed to generate, display the message from API, if at least one item fails and some succeeds, a different error message will be displayed: "Some text has been generated but there has been an error generating other text. See error below.".
- In product edit, transfer and save should only be sent to the API if a change is made.
- Display search volume for keyword ideas as it is returned from the API without formatting.
- Various translation updates for supported languages.
- Remove "Account/Login" in login url in setup.

### Fixed

- Other Product Details in product edit page should only be sent to the API if its checkbox is enabled.
- Fix Reset link in WriteText.ai Status wherein the full row is clickable instead of just the button link
- Fix various translated text issues.
- Fix various UI issues for other languages for the list check all checkbox and history title display.
- Fix User Roles translation display in the User List and User Manage pages.
- Fix issue with Collapse/Expand All button in product edit page.
- Fix sort arrow alignment issue for Date Transferred field in list.
- Auto reconnect to signalr when user is idle and returns back to WriteText interface.

## [1.9.1] - 2023-11-06

### Added

- Additional help text under tones tooltip in product edit page regarding the "highlight potentially incorrect pronouns" option
- Added translation for new help text for the "highlight potentially incorrect pronouns" option for all supported language

### Fixed

- Locale should be based on site language instead of user defined language 
- Fix issue with WriteText Status filter in product list not displaying result because the incorrect locale is used when using Polylang

## [1.8.1] - 2023-10-27

### Added

- Added translation for NO, SV, FR, ES, PT, NL, CA and IT
- Added default min and max length for product description (75-150) and product excerpt (25-50) during initial setup and settings

### Changed

- Updated translation for DE and DA

### Fixed

- Fix Catalan (CA) language incorrect country displayed in Keyword Analysis. Spain should be selected for Catalan language.

## [1.7.6] - 2023-10-20

### Changed

- Updated translation for DE and DA
- Updated supported language to include Italian (IT) and Catalan (CA)

## [1.7.5] - 2023-10-17

### Fixed

- Fix issues related to translation and overlapping elements because of long translation texts

## [1.7.4] - 2023-10-17

### Changed

- Updated translation texts for DA and DE for various texts in single product, product listing and settings page

## [1.7.3] - 2023-10-12

### Changed

- Updated error message displayed for force plugin update to come from the API instead
- Update color hex for semantic keyword to make it more visible for other screen monitors

## [1.7.2] - 2023-10-11

### Changed

- Reposition "Highlight potentially incorrect pronouns" checkbox inside tones and style dropdown
- Update plugin notice should not block WriteText.ai list generation and settings

### Fixed

- Fix various issues related to update plugin notification
- Fix various UI issues related to formal/informal condition state
- Keywords should be priority when highlighting texts instead of the semantic keyword 

## [1.7.1] - 2023-10-09

### Added

- Added stable plugin version and display an update error if the currently installed plugin is outdated.

### Fixed

- Fix various issues related to formal/informal tones and styles
- Fix various UI issues, prev and next behavior and country selected in keyword if locale has "informal"

## [1.6.1] - 2023-10-03

### Added

- Added condition for Formal/Informal tone, style and audience both for single product and bulk generation
- Added "Highlight potentially incorrect pronouns"
- Added support for other DE language codes: de_CH, de_CH_informal, de_AT
- Added translations for some DE texts

### Fixed

- Added handling when clicking Edit and Next Prev when there is an ongoing product generation. Generate button should be disabled and loading progress should be displayed on the product page.

## [1.5.1] - 2023-09-28

### Added

- Added handling for error display in case a field fails to generate in the complete generation popup
- Added handling for single product generation complete and failed status via signalr
- In single product generation, page title, page description and open graph generation should be queued in the background
- Internal: added "writetextai-requestid" in internal logging

### Changed

- Send only one request for all fields to generate in product single edit page
- Translation updates for DE and added support for de_DE_formal
- Removed call for /text/Credit/isAvailable/. This should now be handle in /generate/v2 instead
- Tones, Styles and Audience should show in locale language instead of EN

### Fixed

- Fixed various issues from QA related to credits

## [1.4.2] - 2023-09-25

### Added

- Added checking if credit for generation is still sufficient for the user's available credit limit

### Changed

- Updated various help text related for min and max length 

### Fixed

- Fix various issues from QA related to credit count display and computation

## [1.4.1] - 2023-09-15

### Added

- Added max limit for selected semantic keyword
- Added input textbox limit for keyword, custom tone, custom style, custom audience and other product details based on /rules fetched from the API
- Added char count limit display for keyword, custom tone, custom style, custom audience and other product details 
- Display char and word count for WordPress field values
- Display char and word count in product description and excerpt fields if reference product is selected in product edit page

### Changed

- Updated credit display count for single product edit page generation, rewrite and generation with reference product  
- Updated credit display count for bulk generation with and without reference product
- Do not display generation complete popup if error encountered during generation
- Display error message if terms and condition is not agreed when doing text generation, bulk generation and keyword get data

## [1.3.3] - 2023-09-08

### Fixed

- Fix issue with checking of api token expiration called multiple times per second on some installations
- Fix issue with wta-preview making calls to the api connection eventhough preview is not called which may cause flooding calls when called by bot crawlers

## [1.3.2] - 2023-09-06

### Changed

- Update PO translation file for da_DK
- Reposition Show Comparison Hover in Grid list

### Fixed

- Ensure correct price format for product attributes when site has DK language 
- Fix UI when there are long translation text for Grid > Status Filter

## [1.3.1] - 2023-08-29

### Added

- Select All checkbox for Bulk Transfer Grid
- Min and Max value for min and max length fields should be fetched from the API instead
- Added readme.txt

### Changed

- Text updates for Audience help text, warning notice when site language does not belong to supported languages and Rewrite Help text
- Remove user preference saving of reference product
    
### Fixed

- Fix various issues from QA related to Reference Product

## [1.2.1] - 2023-08-23

### Added

- Pass keyword analysis viewed count to generate text endpoint
- Pass reference product record id when generating text with reference product
- Added reference product in bulk generation popup
- Added support for languages: da, de, no, sv, fr, es, pt, is, nl
- Added WriteTextAI-PHPVersion in api call headers

### Changed

- Optimize fetching of reference products dropdown
- Change UX behavior for WriteText.ai status instead of disabled at first, it should be enabled and the radio button WriteText.ai status should be checked after
    
### Fixed

- Various fixes of issues from QA related to WriteText.ai filter status, product attributes and Save button state

## [1.1.1] - 2023-08-17
  
### Added

- Terms of Service, Privay Policy and Cookie Policy link on the plugin
- Adding plugin version and WordPress version on all API calls for future support

### Changed

- Disable Mark as Reviewed after transfer
    
### Fixed

- Inconsistent icon in dashboard menu for WriteText.ai grid and settings
- Various fixes for SKU display in the edit page and searching in grid list
- Various fixes for WriteText.ai grid list filter
- Fix product attribute with special character not included during product generation

## [1.0.1] - 2023-08-14
  
First major release of WriteText.ai for beta testers
