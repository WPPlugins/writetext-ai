=== WriteText.ai ===
Contributors: writetextai
Donate link: https://writetext.ai/
Tags: ai, gpt, woocommerce, copywriting, product description
Requires at least: 6.0
Tested up to: 6.6.2
Stable tag: 1.40.1
Requires PHP: 7.4
License: GPLv3 or later
License URI: https://www.gnu.org/licenses/gpl-3.0.en.html
WC requires at least: 7.0.0

Copyright © 1902 Software
WriteText.ai lets you generate product descriptions right inside WordPress. No more import-export for your generated text.

== Description ==

**Warning: When you use WriteText.ai, disable all pop-up blockers first. WriteText.ai does not work when you have pop-up blockers enabled.**

With WriteText.ai, you'll experience AI-powered copywriting with the convenience of working directly inside WooCommerce.

WriteText.ai takes your existing product attributes including your product images and uses them as a basis for generating meta titles, meta descriptions, product descriptions, and Open Graph text, so you don’t even have to worry about coming up with the right prompts. 

With WriteText.ai version 1.40, you can now also generate text for category pages.

## WriteText.ai Single

This mode enables users to define the tone, style, and target market for a specific product, do detailed keyword analysis, and select semantic keywords along with specific product attributes for consideration in the generated text. WriteText.ai generates text within approximately 50 seconds, after which users can review and adjust the text before publishing. This mode focuses on creating tailored content for specific audience needs, with an emphasis on SEO.

## WriteText.ai Bulk

For generating text for multiple products simultaneously, WriteText.ai Bulk allows for the selection of multiple products to generate text in a single operation, applying a consistent tone, style, and attributes across all selected products. This mode is optimized for speed and efficiency, streamlining the content creation process for large-scale needs.

## Languages Supported 

WriteText.ai supports multiple languages, including Danish, Swedish, Norwegian, German, French, Portuguese, Spanish, Catalan, Dutch, and Italian. This feature allows businesses to automatically generate content in the language of their WooCommerce store, broadening their market reach and enhancing customer engagement across different regions.

WriteText.ai auto-adjusts its output to your webshop's language. Should the language be unavailable, English is set as the default. The interface is currently being translated.

## Features Include

- Connection to an unlimited number of ecommerce sites and user accounts.
- Direct content transfer and publishing to WooCommerce.
- Selection of product attributes, tone, and style.
- Customizable content length, target audience, and user roles.
- Advanced image analysis particularly for products with limited data
- AI suggestions for target markets.
- Keyword analysis and semantic keyword suggestions.
- Keyword density tracking for SEO.
- Text rewriting.
- Reference product, ensuring that the tone, style and layout follows and an existing product. 
- Content review history log and bulk content management.
- Multi-store support.
- Chrome extension for content management and tagging of products for fact checking or rewriting. 

= Other Details =

WriteText.ai relies on third-party services to fulfill different functions in the plugin. Our own proprietary API ([https://writetext.ai/](https://writetext.ai/)) is used for:

- Connecting to the appropriate regional server to ensure performance
- Validating the user’s premium status or subscription and monitoring credit balance
- Calculating the credit cost for certain actions
- Getting up-to-date keyword data
- Generating semantic keywords
- Generating text
- Fetching history log

The user must have a valid account at [https://platform.writetext.ai](https://platform.writetext.ai) in order to connect to this service. This connection is done upon installation through a setup wizard. You can read the [Terms of Service](https://platform.writetext.ai/terms) and the [Privacy Notice](https://platform.writetext.ai/privacy) in our website.

SignalR is a third-party JS file that is used to send asynchronous notifications. In WriteText.ai, this is in the form of streaming text to the user as soon as the generation starts while the rest of the text is still being processed and received.
This is used to improve the user experience by providing a visual signal that progress is being made (i.e., via streaming the text) while text generation is not yet fully finished and to display notifications for certain bulk actions.

The user only needs their WriteText.ai account at [https://platform.writetext.ai](https://platform.writetext.ai) in order to connect to this service. [raw.githubusercontent.com/stefanpenner/es6-promise/master/LICENSE](https://raw.githubusercontent.com/stefanpenner/es6-promise/master/LICENSE) points to the license text for SignalR and is required to be included in the plugin as part of the license conditions.

== Installation ==
= Minimum Requirements =

- WordPress 6.0 or later. Tested up to 6.6.2.
- PHP version 7.4 or later.
- WooCommerce 7.0.0 or later. Tested up to 9.3.1.

Any one of these SEO plugins

- Yoast SEO 20.7 or later. Tested up to 23.4.
- All in One SEO 4.3.9 or later. Tested up to 4.7.1.1.
- Rank Math SEO 1.0.114 or later. Tested up to 1.0.227.1.

Any one of these language plugins 

- Polylang 3.3.2 or later.
- WPML Multilingual CMS 4.6.2 or later.

= Setup =

You can also view this guide with screenshots in our page: [https://writetext.ai/how-to-install-woocommerce](https://writetext.ai/how-to-install-woocommerce).

### How to install WriteText.ai in a WordPress single site

1. Log in to your backend
2. In your left sidebar, search for Plugins > Add New.
3. Click the “Upload Plugin” button beside Add Plugins.
4. Upload the .zip file you have downloaded and click “Install Now”.
5. Once the plugin has finished installing, click “Activate Plugin”.
6. You will be redirected to the WriteText.ai plugin setup guide. Follow the instructions in the wizard and you will be ready to generate product text in no time.

### How to install WriteText.ai in a WordPress Multisite

1. Log in to your backend
2. In your top left menu, go to My Sites > Network Admin > Plugins.
3. Click the “Add New” button beside Plugins.
4. Click the “Upload Plugin” button beside Add Plugins.
5. Upload the .zip file you have downloaded and click “Install Now”.
6. Once the plugin has finished installing, click “Network Activate”.
7. You will be redirected to the WriteText.ai plugin setup guide. Follow the instructions in the wizard and you will be ready to generate product text in no time.

== Frequently Asked Questions ==

= What basis does WriteText.ai use to generate product texts? =

Out of the box, WriteText.ai takes your product name and (if available) product attributes and uses all this information to generate text. Aside from this, you have the ability to set the tone, style, and target audience in order to influence how the text will be written.

With premium features, you can also set target keywords and select related semantic keywords, add other product details, analyze your product images, and write your own custom tone, style, and audience. WriteText.ai will take them into consideration when generating your product text.

= How accurate is the AI-generated text? =

The more information available for your product (i.e., attributes, target keywords and semantic keywords, other product details, images), the more accurate WriteText.ai can be when generating your product text. If you generate text with only the product name as the available information, WriteText.ai will still generate text but it may not be as accurate as when you have more complete product information.

= Can I be sure that the text generated is 100% unique? =

We cannot assure 100% text uniqueness as it's generated by artificial intelligence. However, given that the AI is guided by your keywords (from your keyword analysis) and chosen product attribute(s), there's a high likelihood of producing unique text. The "Other product details" feature enables you to provide written instructions to the AI, enhancing text uniqueness even further.

We recommend reviewing the text prior to publishing to ensure it aligns with your standards and desired uniqueness level.

= How can I ensure the quality of the generated text? =

In general, the more information that you provide about your product (e.g., keywords and semantic keywords, product attributes, other product details), the higher quality the text that WriteText.ai will generate for you, especially if you have a longer target length.

If you encounter nonsensical phrases in the generated text, try the following:

- Provide more context by adding target keywords and selecting semantic keywords.
- Ensure that the product attributes are properly set.
- Add more information in the "Other product details" field.
- Set a shorter maximum length for product descriptions.

= How can I ensure that the generated product text is SEO friendly? =

WriteText.ai has a Keyword Analysis tool* where you can set target keywords and get up-to-date data on search volume and competition. We recommend setting the right keywords (including choosing relevant semantic keywords) for your product so WriteText.ai can incorporate them in generating the text.

*Keyword Analysis is a premium feature.

== Screenshots ==

1. Get an overview of your products and their corresponding texts
2. Set the tone, style, audience, and length for bulk generation
3. Add target keywords and get suggested semantic keywords based on them
4. Built-in keyword analysis tool with up-to-date search volume and difficulty data
5. Select the product attributes you want to consider in generating text
6. Choose from predefined tones and styles or write your own
7. Select your audience or get AI-suggested target markets
8. Generate SEO-optimized image alt text

== Changelog ==

= 1.40.1 2024-10-01 =

* Add - Spellcheck suggestion for selected keywords.
* Add - Product category text generation, transfer, saving and mark as reviewed.
* Add - Representative products for product categories.
* Add - Category grid, filter and history log.
* Add - Added the setting for the minimum and maximum length for the category description in the Global Settings page.
* Add - Added the setting for the minimum and maximum length for the category description in the Setup page.
* Add - Added a Send feedback link in the footer.
* Add - Free premium badge in the setup page and popup in other WTA pages for eligible accounts.
* Add - Text translations for Catalan, Danish, German, Spanish, French, Italian, Dutch, Norwegian, Portuguese and Swedish.
* Add - Added a retry for the bulk transfer when the transfer fails because of a server related issue. Displays an error message when the maximum number of retry fails.
* Update - Updated the menu to include a separate link for the product text generation page.
* Update - Updated the menu to include a link to the category text generation page.
* Update - Updated the grid to include a headline to differentiate between Products and Categories pages.
* Update - Updated the error message when tickinig Mark as reviewed for a product without any generated text yet.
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
* Update - Fix issue related to token for multisite users.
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

= 1.12.7 2024-02-13 =

* Update - WP Coding Standard Update: Remove inline scripts and use WP default function "wp_add_inline_script". (country list dropdown and hide guideline state)
* Update - WP Coding Standard Update: Fix loader_cursor.gif asset call. (text generation loader cursor in textarea fields)
* Update - WP Coding Standard Update: Host signalr.js script locally inside the plugin asset files. (streaming in bulk and single generation)
* Fix - Fix issue with bulk Cancel button.
* Fix - Allow empty text saving in single edit page.

= 1.12.6 2024-01-30 =

* Fix - Various issues from QA related to coding standards.

= 1.12.5 2024-01-29 =

* Fix - Various issues from QA related to coding standards.

= 1.12.4 2024-01-22 =

* Update - Additional WP and PHP coding standard updates.
* Update - Update "Save" button disable state in product edit page should not consider if the field type is checked or not.
* Update - Updated preview param from "wta-preview" to "wtai-preview" to follow coding standards.
* Update - Updated some texts for EN labels.
* Update - Updated header from "Activity history log" to "History log" only.
* Fix - Fix issue with bulk actions no options available when the user switch from Free to Premium.
* Fix - Fix Select All not triggering disabled combination state for tone and style.
* Fix - Remove current product ID in the reference product list.
* Fix - Force premium handling of other product details.

= 1.12.3 2024-01-15 =

* Update - Update backend logo icon for menu on both link inactive and active states.
* Update - Label updates: Page Title = Meta title, Page Description = Meta description, Product excerpt = Product short description.
* Fix - Fix various new and reopened issues reported by QA related to Coding Standard update and Premium/Free features update.
* Fix - Fix language value passed for global history.

= 1.12.2 2024-01-11 =

* Update - Ad display for non premium user now comes from the API endpoint /web/ad/SquareWordPress.
* Update - Highlight keywords should be enabled in the product edit page for users who accesses the site for the first time.
* Update - All field types should be enabled in the product edit page for users who accesses the site for the first time.
* Fix - Fix various issues reported by QA related to Coding Standard update and Premium/Free features update.

= 1.12.1 2024-01-05 =

* Add - Premium and free feature updates in grid and single product edit page.
* Add - Ad display for non premium user (Note: Current ad and url is hardcoded while waiting for the API).
* Update - WP and PHP coding standard updates.
* Update - Sanitize email for token api connection.
* Update - Only check if there is an updated version of the plugin on writetext pages and plugins page.

= 1.11.2 2023-12-18 =

* Fix - Fix issue with bulk generation credit calculation display when clicking "Select All" in bulk popup options.
* Fix - Fix display link of notice update error message.

= 1.11.1 2023-12-15 =

* Add - Added Restore global settings link in the footer. When clicked, user preferences like tones, styles, audiences will reset to global default value for that user.
* Update - Updated some texts in the Installation setup page.
* Update - Reset all user preferences when plugin is deactivated.
* Fix - Fix issue when a site has been deleted in the backend, it should redirect to setup page so that user can login and request for a new access token.

= 1.10.6 2023-12-14 =

* Update - Strip html tags for product attributes and other product detail values sent to the API.
* Update - FAQ link in tooltip for reference and rewrite should redirect to new tab/window.
* Update - Remove disable state for target input length for product description and excert when reference product is selected for both bulk and single product edit.
* Fix - Do not allow decimal entry in target length fields in bulk, single product edit, settings and installation.

= 1.10.5 2023-12-13 =

* Update - Additional text in tooltip for reference product and rewrite product.
* Update - Update input character length variable in credit computation to include the html tags in the length.
* Update - Sanitize passed text to the API to only allow certain html tags and remove not allowed attributes.
* Fix - Fix various issues from QA related to 1.10.4 updates.

= 1.10.4 2023-12-11 =

* Update - "Mark as Reviewed" checkbox should be unchecked if at least one field is generated and NOT reviewed or if there are no generated texts yet.
* Fix - Fix various issues from QA related to 1.10.3 updates.

= 1.10.3 2023-12-10 =

* Update - Labels update in product edit page: "Transfer to live" to "Transfer", "Not transferred to live" to "Not transferred"
* Update - Disable generate and rewrite radio selections when generation is ongoing. Also added tooltip.
* Update - Include semantic keyword in bulk generation if it is available for that product.
* Update - Limit allowed language to "EN" only.
* Fix - Fix various issues from QA related to 1.10.2 updates

= 1.10.2 2023-12-08 =

* Update - Save the pre selected country if the user close the dropdown without choosing any options
* Update - Change tooptip label for transfer ( Nothing to Transfer/ Already Transferred)
* Update - Sentence case for "Steps" and small case for "or" in product edit filter
* Update - Disable writetext.ai field if not generated yet and add tooltip
* Update - Do not call reviewed if last status of the field is transferred
* Update - Label update: "rewrite existing/live text" to "rewrite existing text"
* Update - Disable transfer if already transferred
* Update - Various label changes in the product edit page fields
* Update - Default country for some languages
* Update - New and updated translations for supported language
* Update - If there reference product is selected, disable style/tone/audience, if rewrite is selected, do not disabled style/tone/audience, only disable reference product.
* Update - Disable min/max field for reference product both on bulk and single product page
* Fix - Fix various issues from QA related to product edit page new layout, tooltip, credit computation and other UI/UX fixes

= 1.10.1 2023-11-28 =

* Add - Product attributes in single product edit should save selected attribute per product preference.
* Add - After bulk generation, the tones, style, audience, product attributes, description min length, description max length, excerpt min length and excerpt max length should go back to default global settings.
* Add - Additional help text in bulk generation modal: "Cancellation is dependent on the server response; it may be disabled upon initial processing or when there are only 2 products or less left in your queue".
* Add - Tooltip for disabled tone and style in product edit, bulk popup, settings and installation setup .
* Add - Tooltip for disabled reference product when rewrite is selected and vice versa.
* Add - Added minimum number of days of 365 to the No Activity days filter and display a tooltip when the minimum is reached.
* Add - Added Steps and Hide Steps functionality for product edit page.
* Add - Added back the single transfer button in product edit page.
* Add - Added various message texts for product field status: "generated|not generated", "Not transferred to live".
* Add - Country selection popup on first time visit of writetext product list and settings.
* Add - Added back the error message when activating the plugin and Wordpress version is below 6.0.
* Add - Added back the notification in the setup page for both administrator and non administrator users when the SEO plugin suddenly changes.
* Add - Added new user capability "writeai_select_localized_country" on initial country setup upon installation.
* Update - Audience should be saved per user preference in product edit page, otherwise use the global settings.
* Update - Clicking reset tones, style and audience filter should set the options back to the global settings value.
* Update - Ensure that bulk generate tones, style and audience should always come from global settings.
* Update - Locale used for text translations (PO/MO files) within the WrieText.ai wp-admin area should follow the predefined user locale or the site language if no user locale was set. 
* Update - All calls to the API (ex: text generation) should follow the site language.
* Update - Removed links in the footer for Terms and Condition, Privacy Policy and Cookie Policy.
* Update - Revamp UI for product edit page affecting the keywords, generate/rewrite actions and WriteText and WP generated text fields.
* Update - Interchange fields for WriteText.ai and WordPress text fields in product list.
* Update - Update notification message for unsupported site language for WriteText.ai which also include a link to the settings page so the user can easily update the site language if applicable.
* Update - Plural and singular label for bulk generate progress bar for "munute" and "second" labels.
* Update - Keyword analysis section should be expanded by default.
* Update - Include the keyword analysis section in the "Collapse/Expand All" toggle.
* Update - Removed "Do not show these settings when bulk-generating text" in bulk generation popup and settings.
* Update - Update credit computation formula to: new credit cost = base / generation + (generationTier * tier level).
* Update - For bulk transfer, when no data is transferred, should display error message.
* Update - For bulk transfer, only data with changes should be sent to the API to not ruin the statistics for the backend.
* Update - For bulk transfer, disable Cancel button when 2 products or less is left.
* Update - Update error message in product edit generation when all fields failed to generate, display the message from API, if at least one item fails and some succeeds, a different error message will be displayed: "Some text has been generated but there has been an error generating other text. See error below.".
* Update - In product edit, transfer and save should only be sent to the API if a change is made.
* Update - Display search volume for keyword ideas as it is returned from the API without formatting.
* Update - Various translation updates for supported languages.
* Update - Remove "Account/Login" in login url in setup.
* Fix - Other Product Details in product edit page should only be sent to the API if its checkbox is enabled.
* Fix - Fix Reset link in WriteText.ai Status wherein the full row is clickable instead of just the button link
* Fix - Fix various translated text issues.
* Fix - Fix various UI issues for other languages for the list check all checkbox and history title display.
* Fix - Fix User Roles translation display in the User List and User Manage pages.
* Fix - Fix issue with Collapse/Expand All button in product edit page.
* Fix - Fix sort arrow alignment issue for Date Transferred field in list.
* Fix - Auto reconnect to signalr when user is idle and returns back to WriteText interface.

= 1.9.1 2023-11-06 =

* Add - Additional help text under tones tooltip in product edit page regarding the "highlight potentially incorrect pronouns" option
* Add - Added translation for new help text for the "highlight potentially incorrect pronouns" option for all supported language
* Fix - Locale should be based on site language instead of user defined language 
* Fix - Fix issue with WriteText Status filter in product list not displaying result because the incorrect locale is used when using Polylang

= 1.8.1 2023-10-27 =

* Add - Added translation for NO, SV, FR, ES, PT, NL, CA and IT
* Add - Added default min and max length for product description (75-150) and product excerpt (25-50) during initial setup and settings
* Update - Updated translation for DE and DA
* Fix - Fix Catalan (CA) language incorrect country displayed in Keyword Analysis. Spain should be selected for Catalan language.

= 1.7.6 2023-10-20 =

* Update - Updated translation for DE and DA
* Update - Updated supported language to include Italian (IT) and Catalan (CA)

= 1.7.5 2023-10-17 =

* Fix - Fix issues related to translation and overlapping elements because of long translation texts

= 1.7.4 2023-10-17 =

* Update - Updated translation texts for DA and DE for various texts in single product, product listing and settings page

= 1.7.3 2023-10-12 =

* Update - Updated error message displayed for force plugin update to come from the API instead
* Update - Update color hex for semantic keyword to make it more visible for other screen monitors

= 1.7.2 2023-10-11 =

* Update - Reposition "Highlight potentially incorrect pronouns" checkbox inside tones and style dropdown
* Update - Update plugin notice should not block WriteText.ai list generation and settings
* Fix - Fix various issues related to update plugin notification
* Fix - Fix various UI issues related to formal/informal condition state
* Fix - Keywords should be priority when highlighting texts instead of the semantic keyword 

= 1.7.1 2023-10-09 =

* Add - Added stable plugin version and display an update error if the currently installed plugin is outdated.
* Fix - Fix various issues related to formal/informal tones and styles
* Fix - Fix various UI issues, prev and next behavior and country selected in keyword if locale has "informal"

= 1.6.1 2023-10-03 =

* Add - Added condition for Formal/Informal tone, style and audience both for single product and bulk generation
* Add - Added "Highlight potentially incorrect pronouns"
* Add - Added support for other DE language codes: de_CH, de_CH_informal, de_AT
* Add - Added translations for some DE texts
* Fix - Added handling when clicking Edit and Next Prev when there is an ongoing product generation. Generate button should be disabled and loading progress should be displayed on the product page.

= 1.5.1 2023-09-28 =

* Add - Added handling for error display in case a field fails to generate in the complete generation popup
* Add - Added handling for single product generation complete and failed status via signalr
* Add - In single product generation, page title, page description and open graph generation should be queued in the background
* Add - Internal: added "writetextai-requestid" in internal logging
* Update - Send only one request for all fields to generate in product single edit page
* Update - Translation updates for DE and added support for de_DE_formal
* Update - Removed call for /text/Credit/isAvailable/. This should now be handle in /generate/v2 instead
* Update - Tones, Styles and Audience should show in locale language instead of EN
* Fix - Fixed various issues from QA related to credits

= 1.4.2 2023-09-25 =

* Add - Added checking if credit for generation is still sufficient for the user's available credit limit
* Update - Updated various help text related for min and max length 
* Fix - Fix various issues from QA related to credit count display and computation

= 1.4.1 2023-09-15 =

* Add - Added max limit for selected semantic keyword
* Add - Added input textbox limit for keyword, custom tone, custom style, custom audience and other product details based on /rules fetched from the API
* Add - Added char count limit display for keyword, custom tone, custom style, custom audience and other product details 
* Add - Display char and word count for WordPress field values
* Add - Display char and word count in product description and excerpt fields if reference product is selected in product edit page
* Update - Updated credit display count for single product edit page generation, rewrite and generation with reference product  
* Update - Updated credit display count for bulk generation with and without reference product
* Update - Do not display generation complete popup if error encountered during generation
* Update - Display error message if terms and condition is not agreed when doing text generation, bulk generation and keyword get data

= 1.3.3 2023-09-08 =

* Fix - Fix issue with checking of api token expiration called multiple times per second on some installations
* Fix - Fix issue with wta-preview making calls to the api connection eventhough preview is not called which may cause flooding calls when called by bot crawlers

= 1.3.2 2023-09-06 =

- Update - Update PO translation file for da_DK
- Update - Reposition Show Comparison Hover in Grid list
- Fix - Ensure correct price format for product attributes when site has DK language 
- Fix - Fix UI when there are long translation text for Grid > Status Filter

= 1.3.1 2023-08-29 =

* Add - Select All checkbox for Bulk Transfer Grid
* Add - Min and Max value for min and max length fields should be fetched from the API instead
* Add - readme.txt
* Update - Text updates for Audience help text, warning notice when site language does not belong to supported languages and Rewrite Help text
* Update - Remove user preference saving of reference product
* Fix - Fix various issues from QA related to Reference Product

= 1.2.1 2023-08-23 =

* Add - Pass keyword analysis viewed count to generate text endpoint
* Add - Pass reference product record id when generating text with reference product
* Add - Added reference product in bulk generation popup
* Add - Added support for languages: da, de, no, sv, fr, es, pt, is, nl
* Add - Added WriteTextAI-PHPVersion in api call headers
* Update - Optimize fetching of reference products dropdown
* Update - Change UX behavior for WriteText.ai status instead of disabled at first, it should be enabled and the radio button WriteText.ai status should be checked after    
* Fix - Various fixes of issues from QA related to WriteText.ai filter status, product attributes and Save button state

= 1.1.1 2023-08-17 =
  
* Add - Terms of Service, Privay Policy and Cookie Policy link on the plugin
* Add - Adding plugin version and WordPress version on all API calls for future support
* Update - Disable Mark as Reviewed after transfer
* Fix - Inconsistent icon in dashboard menu for WriteText.ai grid and settings
* Fix - Various fixes for SKU display in the edit page and searching in grid list
* Fix - Various fixes for WriteText.ai grid list filter
* Fix - Fix product attribute with special character not included during product generation

= 1.0.1 2023-08-14 =
  
* First major release of WriteText.ai for beta testers

== Upgrade Notice ==

= 1.40.1 =

Please upgrade, to ensure all plugin features works as expected.