=== WriteText.ai ===
Contributors: writetextai
Tags: ai, woocommerce, product description, seo, aeo
Requires at least: 6.0
Tested up to: 6.8.2
Stable tag: 3.5.8
Requires PHP: 7.4
License: GPLv3 or later
License URI: https://www.gnu.org/licenses/gpl-3.0.en.html
WC requires at least: 7.0.0

Ecommerce AI plugin for SEO & AEO. Create and auto-update product content with custom prompts, headings, FAQs, and optimized layouts.

== Description ==

WriteText.ai is an AI-powered plugin for WooCommerce that automates product and category descriptions, meta tags, Open Graph content, and image alt text. Unlike simple text generators, it is built for both **SEO and AEO (Answer Engine Optimization)**—helping your store rank in **Google, Bing, and AI-driven answers from chatbots and voice assistants.**

With structured templates, reusable blocks, and keyword pipelines, WriteText.ai makes your content easier for **customers, search engines, and AI engines** to understand. The result? Higher rankings, more visibility, and product pages designed to appear in **featured snippets and AI-generated answers.**

=== Key Features ===

= SEO & AEO optimization =

* Keyword optimization pipeline – Progress from easy-to-rank keywords to competitive ones, ensuring steady SEO growth.
* Negative keywords – Exclude irrelevant or harmful terms across one or multiple stores to keep your catalog focused.
* Competitor insights & search intent detection – Refine content strategy with data-driven insights.
* Structured content for AEO – Use FAQs, Q&A, and clear sectioning to increase chances of being quoted in AI chatbots and search snippets.

= Automation at scale =

* Full automation flow – Detect new products, run keyword analysis, generate content, and publish directly to your store.
* Single & bulk modes – Generate texts for individual products with precision or handle multiple at once for efficiency.
* Automatic updates – Refresh product descriptions, meta tags, and Open Graph text based on ranking changes or scheduled intervals.

= Customization & layout control =

* Reusable templates – Create structured layouts with introductions, features, specs, FAQs, and image blocks.
* Custom prompts & section instructions – Tailor voice, tone, and focus for each section to match campaigns or brand rules.
* CSS styling & page builder mapping – Apply your own classes or map sections to theme elements for on-brand designs.
* Product research & AI image analysis – Enrich content by analyzing product data, images, and online references.

= Multilingual & collaboration =

* 25+ languages supported – With automatic detection and cultural adaptation for localized markets.
* Role-based permissions – Manage team access and streamline collaboration.
* Readability scoring & retries – Auto-checks clarity and regenerates if standards aren’t met.
* Chrome extension – Review, tag, and request rewrites directly on product pages.

== Why Choose WriteText.ai? ==

WriteText.ai combines **SEO, AEO, and ecommerce automation** in one plugin. Whether you’re running a small shop or managing a multi-store catalog, it ensures your product pages are:

* **Search-optimized** for visibility on Google & Bing
* **Answer-ready** for AI engines, chatbots, and voice assistants
* **Fully customizable** for brand consistency and layout control
* **Scalable** for single products or entire catalogs


= Other Details =

WriteText.ai relies on third-party services to fulfill different functions in the plugin. Our own proprietary API ([https://writetext.ai/](https://writetext.ai/)) is used for:

- Connecting to the appropriate regional server to ensure performance
- Validating the user’s pro status or subscription and monitoring credit balance
- Calculating the credit cost for certain actions
- Getting up-to-date keyword data
- Conducting real-time web research
- Generating text
- Fetching history log

The user must have a valid account at [https://platform.writetext.ai](https://platform.writetext.ai) in order to connect to this service. This connection is done upon installation through a setup wizard. You can read the [Terms of Service](https://platform.writetext.ai/terms) and the [Privacy Notice](https://platform.writetext.ai/privacy) in our website.

SignalR is a third-party JS file used in WriteText.ai to provide asynchronous notifications and retrieve the current status of ongoing processes. It improves the user experience by keeping users informed with real-time updates during bulk actions and other operations.

The user only needs their WriteText.ai account at [https://platform.writetext.ai](https://platform.writetext.ai) in order to connect to this service. [raw.githubusercontent.com/stefanpenner/es6-promise/master/LICENSE](https://raw.githubusercontent.com/stefanpenner/es6-promise/master/LICENSE) points to the license text for SignalR and is required to be included in the plugin as part of the license conditions.

== Installation ==
= Minimum Requirements =

- WordPress 6.7 or later. Tested up to 6.8.2.
- PHP version 7.4 or later.
- WooCommerce 7.0.0 or later. Tested up to 10.1.1.

Any one of these SEO plugins

- Yoast SEO 20.7 or later. Tested up to 25.7.
- All in One SEO 4.3.9 or later. Tested up to 4.8.1.1.
- Rank Math SEO 1.0.114 or later. Tested up to 1.0.242.

Any one of these language plugins 

- Polylang 3.3.2 or later. Tested up to 3.6.7.
- WPML Multilingual CMS 4.6.2 or later. Tested up to 4.7.2.

== Frequently Asked Questions ==

= What basis does WriteText.ai use to generate product texts? =

WriteText.ai combines your store’s product data with AI image analysis, real-time product research, and your own inputs to create search-optimized, brand-aligned content. The AI prioritizes inputs in this order:
1. Prompts, special instructions, or other product details you provide
2. Product data, image analysis, and target keywords
3. Product research results (if enabled)

If you only click “Generate,” WriteText.ai will still produce text based on the product name, but the more inputs you provide, the more accurate and tailored the result.

= What inputs are used in generation? =

Core inputs include:
* **Product name (required)** – The minimum input needed for generation.
* **Product data (optional but recommended)** – Details such as color, size, material, and specs.
* **Featured image (optional but recommended)** – Analyzed with AI image recognition to add visual context and fill missing details.
* **Other product details (optional)** – Extra facts you provide for single product generation.
* **Keywords (optional but recommended)** – Enter manually (Starter) or generate via AI keyword analysis (Pro). Keywords are naturally integrated into the content.

Optional enrichment (credit-based):
* **Product research** – Searches the web for credible, up-to-date details when store data is incomplete.
* **AI-powered keyword analysis (Pro)** – Finds high-potential keywords and expands coverage.

= How does WriteText.ai help with SEO and AEO? =

For SEO, WriteText.ai uses keyword analysis, competitor insights, negative keywords, and intent detection to ensure strong rankings. For AEO (Answer Engine Optimization), it generates structured layouts with headings, bullet points, FAQs, and Q&A sections, making your product pages easier to surface in AI chatbots, voice assistants, and search engine answer boxes.

= Can I customize the look and feel of the generated content? =

Yes. WriteText.ai lets you build reusable templates with structured sections such as introductions, features, specs, usage tips, FAQs, and image blocks. Each section is wrapped in a CSS class, so you can apply your own styling or map sections to page builder elements. This ensures generated text aligns with your brand’s visual identity.

= How accurate is the AI-generated text? =

The more product data, keywords, and images you provide, the more accurate the output. Product research and AI image analysis further improve accuracy when attributes are incomplete. WriteText.ai balances creativity with factual grounding for high-quality content.

= Can WriteText.ai automatically update my product texts? =

Yes. With automation enabled, WriteText.ai can detect new products, generate SEO- and AEO-ready text, and transfer it directly to WooCommerce. Content can also be automatically refreshed based on ranking changes or time-based triggers, keeping your catalog optimized without manual rewriting.

= Does WriteText.ai support multiple languages? =

Yes. WriteText.ai supports 25+ languages, with automatic detection based on your WooCommerce store’s language. If a language is not supported, it defaults to English.

= Can I use WriteText.ai on multiple stores? =

Yes. You can connect and manage multiple WooCommerce shops under one WriteText.ai account, making it suitable for agencies, brands with multiple sites, or multi-store setups.

== Screenshots ==

1. Get an overview of your products and their corresponding texts.
2. Build reusable templates with structured sections such as intros, features, specs and FAQs.  
3. Apply custom prompts and insert image blocks to create richer, more tailored templates.  
4. Configure bulk generation with shared tone, style, audience, and special instructions.
5. Edit single products with options for additional prompts, product details, and keyword settings.
6. Run AI-powered keyword analysis to discover and apply high-potential keywords.
7. Configure the keyword optimization pipeline to plan how your products scale in SEO.
8. Get notified by email when keyword analysis or automated content updates are complete.
9. Enable full automation to go from keyword analysis to content generation and transfer into WooCommerce.
10. View category overviews and optimize category texts with representative products. 

== Changelog ==

= 3.5.8 2025-09-26 =

* Add – Template builder for creating structured layouts with sections such as intros, features, FAQs, and image blocks.  
* Add – Custom prompts for individual template sections, giving more control over brand voice and messaging.  
* Add – Full automation flow from keyword analysis to generation and auto-transfer into WooCommerce.  
* Add – Negative keyword support to exclude irrelevant or low-quality terms across products and stores.  
* Add – Email notifications for completed keyword analysis and automated content updates.  
* Add – Product research option to enrich limited product data using AI image analysis and online sources.  
* Update – Improved layout and styling options, with CSS classes applied to each section for easier customization.  
* Update – Enhanced Answer Engine Optimization (AEO) support by structuring content with headings, lists, FAQs, and Q&A blocks.  
* Update – Refined keyword analysis pipeline with broader attribute coverage and improved seed keyword extraction.  
* Fix – General performance improvements and minor UI/UX fixes across product and bulk generation.  

= 2.1.1 2025-04-23 =

* Add - Keyword cannibalization filtered list for products and categories.
* Add - Register the countries for the domains to be used in keyword cannibalization.
* Update - Updated new version banner welcome screen.
* Fix - Hide notice displays for WTA pages that does not belong to writetext.ai to prevent layout issues.
* Fix - Fix free to premium banner not displaying for newly setup users.
* Fix - Fix for some informal pronouns for other languages not highlighted.
* Fix - Fix for preview not displaying in the grid if WP text is empty and after new text generation or transfer.
* Fix - Fix for incorrect Generate label displaying in the single edit page after doing bulk rewrite.

= 2.0.5 2025-04-10 =

* Update - Declare WooCommerce HPOS compatibility.

= 2.0.4 2025-03-27 =

* Update - WooCommerce marketplace compatibility.

= 2.0.3 2025-03-25 =

* Update - WooCommerce marketplace compatibility.
* Fix - Remove dependency to WordPress's heartbeat js to ensure that the product grid will still work even if heartbeat is purposely disabled.
* Fix - Fix conflict with All in One SEO plugin filter for displaying seo fields when no source has been set yet.
* Fix - Fix issue with Polylang not displaying correct writetext values in the field for other languages.

= 2.0.2 2025-03-13 =

* Update - Displayed the terms and conditions notice on the initial page load in case it hasn't been accepted by the user yet, so they can see it right away before using WriteText.ai.
* Fix - Resolved issue with All In One SEO not displaying the generated meta title, description, and OG description on the WC product edit page.
* Fix - Fix issue with wtai_bulk_product_ids param from failed bulk email notification.

= 2.0.1 2025-03-05 =

* Add - Introduced a structured Keyword Optimization Pipeline that prioritizes low-difficulty, easy-to-rank keywords and gradually targets more competitive ones for strategic and effective SEO growth.
* Add - Introduced a new filter to sort products by keyword optimization status in the product grid.
* Add - Added traffic potential insights, providing visibility into the potential impact of optimized keywords.
* Add - Added an option to select relevant search intent during the keyword optimization process.
* Add - Introduced a keyword optimization tab within the bulk generate pop-up for managing bulk keyword analysis.
* Add - Introduced a quick feedback button to allow users to easily provide input on generated content.
* Add - Improved pagination to simplify navigation and management of extensive product inventories.
* Add - Highlight keywords for alt text image
* Update - Updated the bulk generate pop-up with a tabbed settings interface for better usability.
* Update - Updated the conditions for using reference products, expanding selection options to include all products in the catalog.
* Update - Updates for the "Highlight potentially incorrect pronouns" feature.
* Update - Various updates for the global settings layout and additional settings for keyword optimization.
* Update - Updates for the Setup Wizard to include keyword optimization related setup.
* Update - Optimize rendering of writetext-ai field datas to the grid.
* Update - Various text, labels and tooltips update.

= 1.40.4 2024-10-10 =

* Fix - Fix the issue with the credit count not updating after generating alt image text only on the product edit page.
* Fix - Fix the incorrect label displayed in the Transfer/Save metabox on the product single page.

= 1.40.3 2024-10-02 =

* Update - Minor readme.txt updates.
* Fix - Remove other settings in footer when force plugin update is effective.

= 1.40.2 2024-10-01 =

* Update - Minor readme.txt updates.
* Update - Popup blocker label update for the settings page.

= 1.40.1 2024-10-01 =

* Add - Spellcheck suggestion for selected keywords.
* Add - Product category text generation, transfer, saving and mark as reviewed.
* Add - Representative products for product categories.
* Add - Category grid, filter and history log.
* Add - Added the setting for the minimum and maximum length for the category description in the Global Settings page.
* Add - Added the setting for the minimum and maximum length for the category description in the Setup page.
* Add - Added a Send feedback link in the footer.
* Add - Free premium badge in the setup page and popup in other WTA pages for eligible accounts.
* Add - Added a retry for the bulk transfer when the transfer fails because of a server related issue. Displays an error message when the maximum number of retry fails.
* Update - Updated the menu to include a separate link for the product text generation page.
* Update - Updated the menu to include a link to the category text generation page.
* Update - Updated the grid to include a headline to differentiate between Products and Categories pages.
* Update - Updated the error message when ticking Mark as reviewed for a product without any generated text yet.
* Update - Updated some user preference for the product category: Highlight keywords, show text on preview, pre selected text types, highlight incorrect.pronouns.
* Update - Display country popup in category page if not yet selected.
* Update - Updated UI for the footer.
* Update - Various text and label updates.
* Update - Mark as reviewed states for product and category.
* Update - Added a custom prefix to IDs and classes specifically used by WriteText.ai to avoid conflict with other browser extensions.
* Update - Make product featured image and alt text image as a part of the free feature.
* Update - Update product featured image to be checked by default in the setup page.
* Update - Update featured image to be saved per user preference instead of a product preference.
* Update - Update popup blocker dismiss behavior.
* Fix - Fix issue related to token for multisite users.
* Fix - Fix issue when searching in reference product for bulk popup and product edit page.
* Fix - Fix issue with incorrect checked state in Mark as reviewed for the product edit page.

= 1.30.7 2024-08-29 =

* Add - Added a dismissable notice to disable popup blocker in the setup, product list and settings page.
* Fix - Bug fixes.
* Fix - Fix issue with multisite - subdomain install token conflict.

= 1.30.6 2024-07-06 =

* Add - Added Refresh data in Your own keywords section. The functionality will be the same as the Refresh data in Suggested keywords. Clicking either button will refresh data for both sections.
* Update - Updated UI for Start AI-powered keyword analysis CTA to be sticky.
* Update - Refresh data should only appear when there is data to refresh for "Your own keywords" and "Suggested keywords" only. Refresh data will re-appear either when a new keyword is added or selected OR when data is stale. Refresh data for selected keywords and competitor keywords will always be available because SERP data can change daily.
* Update - Updated SERP overview to display 100 records instead of 5.
* Update - Updated the keywords to always be passed in lowercase even if the user has typed it another way.
* Update - Display no data for results without data fetched from the API for rank, intent, search volume and difficulty columns in Keywords to be included in your text and Your Own Keywords sections.

= 1.30.5 2024-07-03 =

* Update - Various help text updates for the keyword analysis and remove translation files.

= 1.30.4 2024-07-02 =

* Fix - Fix for competitor keyword displaying an empty as of date in the help text message.

= 1.30.3 2024-07-02 =

* Update - Various placeholder and help text updates for the keyword analysis feature.
* Update - Hide the keyword that is the same as the product name in the suggested ideas section.
* Fix - Fix the issue where the error message does not display when a stale error message is shown and a keyword that is the same as the product name is added.

= 1.30.2 2024-07-01 =

* Update - Remove "Rank" column in Keyword Analysis > Keywords your competitors are ranking on.
* Update - Update selected state for the image alt text. If at least one image is selected, when moving from the previous or to the next product, all images for that product should be selected by default. 

= 1.30.1 2024-06-28 =

* Add - Added MO/PO translations for CA, DA, DE, ES, FR, IT, NL, NO, PT and SV languages.
* Add - New meta "wtai-fid" for field list used by the extension.
* Add - Additional sections to keyword analysis: Selected keywords, ranked keywords, competitor keywords, your own keywords and suggested keywords.
* Add - Added Start AI-powered keyword analysis action in keyword analysis. Removed Get Data CTA.
* Add - Refresh data for selected keywords, competitor keywords and suggested keywords in keyword analysis.
* Add - Sorting, filtering and load more for ranked keywords, competitor keywords and suggested keywords in keyword analysis.
* Add - Adding of selected keywords from ranked keywords, competitor keywords, your own keywords and suggested keywords in keyword analysis.
* Add - SERP data for ranked and competitor for keyword analysis.
* Add - Additional option in bulk generation to use keywords you're currently ranking on.
* Add - Additional option to add special instructions in bulk generation.
* Add - Pass productName when doing keyword analysis and refresh data.
* Update - Mark as reviewed for image alt text.
* Update - Keyword Ideas > Notice: The server is currently handling a lot of requests. Please retry after a few minutes.
* Update - Display proceed button when a normal text field is generated together with an invalid image.
* Update - Update for country selection popup to only allow one country selection instead of multiple. Country will now be mapped per language based on WP locale. The country will now be based on the locale unless the locale has no default country like "ca" language.
* Update - UI overlay for keyword analysis and history popup.
* Update - Various responsive UI fixes

= 1.20.11 2024-04-24 =

* Update - Removed the redirect to the setup page after plugin activation for WordPress version 6.5.2 and above as per the new guideline of the new WP version. See details here: https://core.trac.wordpress.org/ticket/60992

= 1.20.10 2024-04-19 =

* Add - Added tooltip and disabled state for keyword input and semantic keyword selection if the total maximum value is reached.
* Add - Added improved API logging.
* Update - Updated some code to conform to WooCommerce coding standards while still adhering to the PHP Coding Standard Sniffer.
* Fix - Fix issue with product attribute not saving in the product edit page when the featured image checkbox is selected.
* Fix - Fix issue with featured image not displaying invalid image warning.
* Fix - Fix incorrect message displayed for only one or multiple invalid image in the alt text.

= 1.20.9 2024-03-26 =

* Add - Added wtai verification meta for security purposes.
* Update - Tested with latest version of WordPress 6.4.3, Yoast SEO 22.3 and WooCommerce 8.7.0.
* Update - Last edited date, last transferred date, history dates and review date should display in server timezone and format.
* Fix - Tagging of extension review as Done during transfer for both bulk and single for some languages.
* Fix - Formatting issue of transferred meta title, meta desc and open graph wherein breaks and new line was removed.
* Fix - Credit not updating real time when only generating, rewriting, generating with reference product for only one field.
* Fix - Fix wrong field generation status for first time generated texts.
* Fix - Plugins > Setting link should go to setup page if setup is not yet done.
* Fix - If newly setup plugin, the "select all" checbox in edit page is not selected by default.
* Fix - Various minor UI issues.

= 1.20.8 2024-03-21 =

* Add - Added Settings link in the plugins page.
* Update - Minor label updates.
* Update - Do not allow empty fields in saving and transfer of text types and alt images.
* Update - Consider "imageDataExpires" in checking if image is already uploaded in the server.
* Update - Updated the available credits display source of data to "availableCredits" instead of "totalCredits".
* Update - Do not allow Transfer selected and Saving in single edit page when generation is ongoing.
* Update - Review extension API calls should use WP language code instead of the mapped language codes.
* Update - Optimize calls to /Credit endpoint used in checking the accounts available credit and if account is premium.
* Fix - Fixed issue when hiding the bulk progress bar, the current ongoing progress is not displayed.
* Fix - Fixed incorrect bulk popup message left after clicking the OK button of the bulk prgress bar in edit page.
* Fix - Handling available credits display when an error is encountered while fetching the available credit limit.
* Fix - Other minor UI fixes.

= 1.20.7 2024-03-14 =

* Update - Updated plugin root filename.

= 1.20.6 2024-03-14 =

* Update - Removed credit cost in Generate / Rewrite CTAs for both single and bulk generation.
* Update - Removed credit cost in Get Data CTA in Keyword Analysis.
* Update - Added available credit display in the sticky footer together with other links. Available credit display is updated during page reload, after each field generation in single edit page and after each progress in bulk generation.

= 1.20.5 2024-03-07 =

* Update - Updated review extension custom meta.
* Update - Updated the maximum images for alt text to 10 images for both bulk generation and single edit page generation.
* Update - Enable rewrite for selected image alt text which has current platform value.
* Fix - Fix various issues from QA related to Version 1.20.4 updates.

= 1.20.4 2024-03-05 =

* Update - Updated credit cost computation display for image alt text in bulk generation to be per product.
* Fix - Fix various issues from QA related to Version 1.20.3 updates.

= 1.20.3 2024-03-01 =

* Update - Coding Standard Update: Sanitize custom queries and pass the parameters in $wpdb:prepare statements.
* Update - Disable closing, prev and next CTAs during image processing in the single edit product page.
* Update - Disable closing, prev and next CTAs during transfer in single edit product.
* Update - Various text and label updates.
* Fix - Fix various issues from QA related to Version 1.20.2 updates.

= 1.20.2 2024-02-22 =

* Add - Include the image alt text in bulk generation.
* Add - Include the image alt text in bulk transfer.
* Add - Credit calculation in bulk generation should also consider the image alt text generation.
* Add - By batch uploading of images to the API to prevent timeout issue for bulk generation if image alt text generation and featured image is enabled.
* Update - By batch uploading of images to the API to fix timeout issue for single product edit page.
* Update - Apply unified API call for image alt text generation and normal text types generation.
* Update - Transfer should tag the extension review as Done.
* Update - UI update for the review extension status. For rewrite and for factual check should be combined.
* Update - Make image alt text and featured image a premium feature.
* Update - UI update for the single generation confirmation popup.
* Update - Update the list of items in the premium list popup to include the image alt text and feature image.
* Update - Remove disable of image alt text when reference and rewrite is selected in single edit page.
* Update - Various text and label updates.
* Fix - Fix various issues from QA related to featured image, image alt text generation and extension reviews.
* Fix - Fix issue in installation page when a plugin can't be downloaded. This should display the error: "Can't activate the plugin. Please try again or contact your site's administrator."

= 1.20.1 2024-02-12 =

* Add - Review status from browser extension in grid WriteText.ai status filter.
* Add - Display and tagging of "Done" of review status from browser extension: For rewrite and For factual checking in single edit page 
* Add - Additional featured image option in product attributes section for the setup page, settings page, bulk popup settings and single edit page.
* Add - Use featured image in generation of texts for both bulk and single edit page.
* Add - Alt text generation of text in single edit page.
* Add - Transfer/Saving alt text for images.
* Add - Uploading of image to the API for featured image and alt text image.
* Add - Notice and error handling for images uploaded used for generation and alt text.
* Add - Split alt text generation request based on maxImageAltTextPerRequest from the API.
* Add - Disable alt text for rewrite and reference product.
* Add - Image alt text checkbox state based on user preference.
* Update - Include credit alt text in credits computation based on additional credit and rules from the API.
* Update - Various tooltips and label updates to align with the new featured image and alt text feature.
* Update - Hide Show text preview on hover on tablet to mobile breakpoints.
* Update - Open WTA for all languages and display notice on WTA pages informing the user that the translation is ongoing.
* Update - Revamp UI for keyword ideas filter and sorting.
* Fix - Remove unused "toggle panel" screen reader text in single edit page.
* Fix - Fix character count display in Custom tone and style and when selecting other tone and style.

See version history here: [https://writetext.ai/version-history](https://writetext.ai/version-history)

== Upgrade Notice ==

= 3.5.8 =

Please upgrade, to ensure all plugin features works as expected.