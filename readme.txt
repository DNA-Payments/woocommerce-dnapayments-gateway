=== DNA Payments Gateway for WooCommerce ===
Contributors: dnapayments
Tags: woocommerce, payment gateway, dna payments, apple pay, google pay
Requires at least: 6.1
Tested up to: 7.1
Requires PHP: 7.4
Stable tag: 4.4.3
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html
WC requires at least: 4.8
WC tested up to: 11.2

Take credit card payments on your store with DNA Payments gateway. Supports Apple Pay and Google Pay.

== Description ==

The DNA Payments Gateway for WooCommerce plugin integrates the DNA Payments gateway into your WooCommerce store, supporting both block-based and shortcode-based checkout pages.

= Features =

* Accept credit card payments directly on your store
* Support for Apple Pay
* Support for Google Pay
* Compatible with both block-based and classic checkout pages
* Secure payment processing
* Easy configuration

= Requirements =

* WordPress 6.1 or higher
* WooCommerce 4.8 or higher
* PHP 7.4 or higher
* A DNA Payments merchant account

== Installation ==

1. Download the ZIP file from GitHub or the WordPress plugin repository.
2. In your WordPress admin panel, go to **Plugins > Add New > Upload Plugin**.
3. Upload the downloaded ZIP file and click **Install Now**.
4. Activate the plugin once installation is complete.

== Configuration ==

After installing and activating the plugin:

1. Go to **WooCommerce > Settings > Payments**.
2. Enable the **DNA Payments Gateway**.
3. Click **Manage** to configure the gateway settings.
4. Fill in the required fields:
   * **Client ID**
   * **Client Secret**
   * **Terminal ID**

These credentials will be provided to you during the onboarding process with DNA Payments.

== Frequently Asked Questions ==

= Does this plugin support Apple Pay and Google Pay? =

Yes, the plugin supports both Apple Pay and Google Pay payment methods.

= Is this plugin compatible with the WooCommerce Blocks checkout? =

Yes, this plugin supports both the new block-based checkout and the classic shortcode-based checkout.

= Where can I get support? =

For support, please contact DNA Payments directly through their website at https://www.dnapayments.com.

== Screenshots ==

1. Payment gateway settings page
2. Checkout page with DNA Payments option
3. Apple Pay and Google Pay buttons

== Changelog ==

= 4.4.3 - 2026-11-26 =

= Fixes =
	- Fixed an issue where an error could occur, instead of a clear message being recorded on the order, when WooCommerce was unable to complete an order after a successful payment.


= 4.4.2 - 2026-11-24 =

= Fixes =
	- Fixed a security issue in webhook handling.


= 4.4.1 - 2026-11-12 =

= Fixes =
	- Resolved an issue where card payment fields and wallet payment buttons could fail to load, followed by a generic checkout error, on themes that display the classic checkout on a page built with the Checkout block.

= Improvements =
	- Added a diagnostic log entry (WooCommerce > Status > Logs) when the checkout shown to customers does not match the checkout page content, to help identify theme compatibility issues.


= 4.4.0 - 2026-10-21 =

= Important Security Update =
	- Enhanced access controls to strengthen the protection of customer order and payment information.

= Fixes =
	- Resolved an issue that could prevent wallet payments from completing after a customer entered or changed their delivery address or postcode at checkout.
	- Improved handling of postcode formatting to avoid payment errors. Applies to Apple Pay, Google Pay, PayPal, Alipay, WeChat Pay, and Alipay+.

= Improvements =
	- Improved the loading and display of card payment fields and wallet payment buttons for a more reliable checkout experience.
	- Prevented unnecessary connections to DNA Payments when the payment service is disabled or its setup is incomplete.


= 4.3.1 - 2026-09-15 =

= Fixes =
	- Removing unused hooks that were previosly created for external plugin integration later depricated
	- Removing release notes about the hooks that were removed earlier
	- Restoring .gitignore .nvmrc .prettierrc.json
	- Hiding card controls error banner after debit card entered in classic checkout
	- Restoring missing orderId warning in the merchant custom data
	- Fixing card logo spacing in hosted fields

= 4.3.0 - 2026-09-07 =

= Features =
	- Add a public extension hook API so companion plugins can take part in the payment flow without forking the gateway:
		- `dnapayments_payment_methods_settings` filter to supply DNA card acceptance rules, merged into DNA Checkout and Hosted Fields.
		- `dnapayments_can_process_payment` filter to veto a payment before anything is sent to DNA.
		- `dnapayments_payment_completed` action fired on every successful payment confirmation path.
		- `dnapayments_token_extra_data` filter to carry extra card metadata onto saved cards.
		- `WC_DNA_HOOK_API_VERSION` constant so dependants can assert compatibility.
	- Support DNA funding-type validation across all card-backed surfaces. Handlers registered on `window.wcDnaPayments.validators` are invoked for Hosted Fields, DNA Checkout manual card entry and saved cards, and the Apple Pay and Google Pay components.

= Improvements =
	- Surface the merchant reason for a funding-type decline (code 1011) instead of the generic payment-component error.
	- Show the decline reason from the embedded widget's `declined` event, which renders no failure screen of its own.
	- Await `selectCard()` when choosing a saved card, so a declined card reports an error instead of rejecting unhandled.
	- Allow Hosted Fields to be re-created on demand, which clears DNA's per-card decline cache.
	- Load Hosted Fields from pay.dnapayments.com, the only build that carries the funding-type validation hooks.
	- Surface Hosted Fields field-level refusals through a new `onFieldError` callback, so a card refused by the card acceptance rules shows the merchant's message instead of an unexplained red field.
	- Send both `isTestMode` and `env` when creating Hosted Fields, so either build resolves the correct environment.


= 4.2.3 - 2026-08-27 =

= Fixes = 
	- Adding a null guard to prevent "Undefined property: stdClass::$orderId" PHP warning when processing webhooks whose merchant custom data omits the field

= 4.2.2 - 2026-07-27 =

= Fixes = 
	- Adding a null guard to prevent "Undefined array key storeCardOnFile" PHP warning when processing payments whose confirmation data omits the field

= 4.2.1 - 2026-06-11 =

= Fixes =
	- Fix classic checkout AJAX submission to merge form data when multiple WooCommerce checkout forms are present.


= 4.2.0 - 2026-02-10 =

= Features =
	- Add WooCommerce Subscriptions support for DNA Payments gateways (Card, Apple Pay, Google Pay), including below capabilities:
		- Subscriptions support so customers can purchase recurring products with DNA Payments.
		- Subscription cancellation support so canceled subscriptions stop future automatic renewal charges.
		- Subscription suspension support so paused subscriptions do not attempt renewals until resumed.
		- Subscription reactivation support so suspended subscriptions can restart recurring payments.
		- Subscription amount changes support so renewal charges follow updated subscription pricing.
		- Subscription date changes support so renewals run on updated billing schedules.
		- Subscription payment method change support so existing subscriptions can switch to a different DNA Payments method.
		- Customer-initiated subscription payment method change support from the My Account subscription pages.
		- Admin-initiated subscription payment method change support from WooCommerce admin subscription management.
		- Multiple subscriptions support so one checkout can include more than one subscription product.

= Improvements =
	- Introduce PaymentTokenHelper to centralize token validation, storage, updates, and retrieval for checkout and renewals.
	- Centralize merchant custom data parsing and card-scheme normalization in shared helpers, replacing legacy token helper usage.
	- Improve WooCommerce Blocks saved payment method filtering to remove unsupported DNA wallet token entries.
	- Persist card metadata (brand and last4) on orders and subscriptions for consistent payment method display.
	- Force saved cards to remain enabled when WooCommerce Subscriptions is active because subscription feature is based on saved cards.
	- Add fallback to manual renewal when a changed subscription token does not contain a parent transaction ID.


= 4.1.10 - 2026-05-08 =

= Fixes =
	- Include delivery address in payment data only when shipping is required
	- Register Apple Pay payment method immediately for block-based checkout, relying on dynamic availability check
	- Handle order payment completion failure with proper error logging and order notes
	- Remove incorrect error handling for Apple Pay initialization failures


= 4.1.9 - 2026-04-02 =

= Fixes =
	- Resolved a race condition affecting merchants using WooCommerce Block-based
	Checkout with payment methods (Apple Pay, Google Pay). When a payment was
	initiated, the DNA Payments webhook could arrive before WooCommerce had
	transitioned the order from `checkout-draft` to `pending`, causing the
	webhook to be rejected and the order to remain in `checkout-draft` despite
	a successful payment.


= 4.1.8 - 2026-02-27 =

= Fixes =
	- Set order_object_saved flag for WooCommerce Giveaways third-party plugin to prevent duplicate ticket numbers.


= 4.1.7 - 2026-02-25 =

= Features =
	- Integrate Alipay, Alipay+, and WeChat Pay components.

= Fixes =
	- Fix character clipping issue in card holder name field.


= 4.1.6 - 2026-02-16 =

= Fixes =
	- Switch to WooCommerce's wc_ajax endpoints to improve compatibility with wallet plugins.
	- Avoid issues caused by is_admin returning true in admin-ajax.php requests used by some wallet plugins.
	- Optimize rendering payment components on change events.
	- Read order meta before updating to ensure consistency.


= 4.1.5 - 2026-01-27 =

= Fixes =
	- Prevent premature checkout form submission during payment gateway initialization.
	- Block the Place Order button until the gateway is fully ready.
	- Improve MutationObserver selectors to be more reliable across different checkout forms.

= Improvements =
	- Replace the jQuery `scroll_to_notices` dependency with a custom scroll animation for better compatibility and stability.


= 4.1.4 - 2026-01-19 =

= Build =
	- Update Node.js version in .nvmrc from v20 to v25.
	- Upgrade all dependencies to their latest compatible versions.
	- Add overrides section for webpack-dev-server to address security vulnerabilities.

= Fixes =
	- Update form submission event listener to support elementor-based checkout forms.
	- Change the MutationObserver to observe a different DOM element to ensure support for Elementor-based WooCommerce themes.
	- Add disabled state styling for place order button
    - Update terms validation logic to support Elementor-based WooCommerce themes
    - Add fallback loading state to support Elementor-based WooCommerce themes
	- Update initialization of payment components to support Elementor-based WooCommerce themes

= Improvements =
	- Improved invoice ID parsing by returning the full invoice ID when no delimiter is found in extract_prefix_from_invoice_id.
	- Simplified order validation logic by removing generic entity handling.


= 4.1.3 - 2026-01-08 =

= Fixes =
	- Added a checkout validation workaround for GB addresses: clear `billing-state` and
	`shipping-state` validation errors when country is `GB` due to a WooCommerce Blocks
	bug that incorrectly requires state for GB. This prevents non-regular validation
	failures during block-based checkout.
	Location: `client/blocks/hooks/use-checkout-validation.js:30-37`


= 4.1.2 - 2025-12-23 =

= Features =
	- Add autoRedirectDelayInMs setting to control delay before redirecting back to merchant site after payment.

= Fixes =
	- Remove disabled attribute from Place Order button when DNA Payments gateway is ready for tokenization.
	- Fix issue where Place Order button remained disabled after rapid switching between payment methods in block-based checkout.
	- Fixed the capture payment process for orders with on-hold status when their status is updated to processing or completed.

= Improvements =
	- Improve webhook validation to enhance security before updating order status.
	- Improve webhook and auth data logging and error handling by adding context data.
	- Show loader during redirect delay after Google Pay and Apple Pay payments on block-based checkout.


= 4.1.1 - 2025-12-18 =

= Improvements =
	- Calculate cart totals before generating payment data to ensure accurate payment amounts.
	- Add a loading state while rendering the Google Pay button.
	- Improve unique invoice ID generation for verification transactions.
	- Enhance return pages for multiple payment flows:
	- Add payment method
	- Pay for order
	- Complete checkout
	- Improve payment processing with stronger state checks and error handling.
	- Improve logging and order notes with a consistent DNA Payments prefix.

= Fixes =
	- Fix Apple Pay intermittently not appearing on the Pay for Order page.
	- Prevent duplicate hook handling.
	- Replace deprecated is_finished_payment usage with the new _dnapayments_state meta field.

= Security / Stability =
	- Add a preloader to keep Place Order disabled until DNA Payments is fully initialized and required JavaScript files are loaded.
	- Prevent auto-cancellation of orders that are already charged or failed by validating transactions before cancellation.
	- Prevent auto-cancellations by checking existing order transactions instead of relying solely on order status.


= 4.1.0 - 2025-12-05 =
* New Features
    - Introduced PayPal button payment integration powered by DNA Payments, enabling a smooth checkout experience for PayPal users.
* Improvements
    - Refined availability checks and rendering logic for Apple Pay, Google Pay, and PayPal to ensure more reliable and consistent payment component behavior.
    - Enhanced user-facing error messages to provide clearer explanations of the underlying issues.
    - Updated process_payment flow to refresh AJAX nonces automatically, preventing 403 errors when a guest account is created and the session transitions to a logged-in state during checkout.

2025-11-17 - version 4.0.10
* Security
    - Fix critical vulnerability in the update order status AJAX request:
        - Verify the order has a successful transaction.
        - Confirm the transaction ID in the payload matches the order’s transaction ID.
        - Verify the transaction amount and currency match the order’s amount and currency.
        - Verify the transaction account ID belongs to the currently logged-in user.
    - Add nonce verification to all AJAX actions to improve security.
* Checkout UI / Payments
    - Show a user-friendly error when Apple Pay / Google Pay fails to render.
    - Fix auto-scrolling to validation errors during form input on Checkout 2 page.
    - Avoid unnecessary re-renders on blur when the form has not changed.
* Apple Pay
    - Prevent showing initialization/validation errors if the Apple Pay button is already rendered.
      (This covers the scenario where clicking the rendered Apple Pay button opens a QR code and the scanning device encounters an issue.)

= 4.0.9 - 2025-10-28 =
* Added a new "Place order button text" setting in the payment gateway configuration that allows customization of the order button text for both classic and block-based checkout experiences.
* Implemented global script registration for DNA Payments to ensure better compatibility with WooCommerce block-based checkout systems.
* Refactored Google Pay and Apple Pay components to use the init method instead of the create method for improved initialization and performance.
* Order card schemes in WooCommerce Checkout according to terminal configuration
* Consolidated transaction type retrieval logic into config helper
* Move all gateway constants from individual files to a shared common/constants.js module to improve maintainability and reduce duplication
* Update the update_order_status AJAX action hook to include the gateway ID prefix, so it doesn't conflict with other AJAX actions using the same name.
* Pass gatewayId through payment flow to ensure correct payment method tracking
* Modify order helper to update payment method based on gatewayId before status changes
* Remove the strict order payment method check.

= 4.0.8 - 2025-08-15 =
* Added non-Latin1 character removal functionality for order item names to ensure clean order line item names

= 4.0.7 - 2025-08-13 =
* Added a fallback to terminal configuration when the gateway transaction type is neither “SALE” nor “AUTH” during order status updates triggered via AJAX.
* Add method names to error log messages to provide better context when exceptions occur
* Add stack trace logging for auth data exceptions
* Refactor ConfigHelper to cache terminal config for one day, replacing direct terminal_config access with get_terminal_config() to reduce API calls.
* Fixed custom field validation issue for Apple Pay and Google Pay on the checkout page.
* Added setting to toggle AJAX order status update after frontend payment confirmation. Use only if webhooks are unavailable, as it may cause duplicate completion events.
* Fixed issue where cards were not saved after successful payment using Block-Based Checkout.
* Added validation error handling for card payments in Block-Based Checkout.

= 4.0.6 - 2025-07-18 =
* Implemented Apple Pay button visibility only for supported browsers
* Improved error logging in AJAX and auth helper classes
* Added token caching in AuthDataHelper
* Updated terminal config endpoint path to fetch without token
* Added error message display if token fetch fails on checkout page
* Fixed order line items' price and total calculation to ensure compatibility with PayPal payment processing
* Hide saved cards on DNA Payments page if "Enable payment via saved cards" is unchecked
* Added functionality to hide this payment method at checkout for customers, while keeping it visible to site admins and DNA Payments users for debugging purposes.
* Enable Apple Pay support in third-party browsers by loading Apple Pay JS SDK

= 4.0.5 - 2025-07-07 =
* Fixed a minor payment processing issue on the "Pay for Order" page
* Fixed an issue with saving cards for later use when the payment is processed on the "Pay for Order" page
* Fixed validation error messages for custom required fields on the checkout page
* Handled 'null' string values in the total amount calculation when fetching payment data
* Improved get_posted_value helper to preserve original data types
* Added persistent loading state after successful payment until redirect
* Improved error handling in the payment flow
* Replaced PNG card scheme logos with SVGs for better quality
* Added support for dynamic card scheme logos
* Fixed broken image display when entering an unsupported card scheme in Hosted Fields
* Introduced ConfigHelper for managing terminal configuration and retrieving available card schemes
* Prevented blank page opening when the Terms & Conditions checkbox is unchecked during checkout with Google Pay on mobile devices
* Fixed updating the order's payment method when payment is processed via the "Pay for Order" page
* Add !important to icon height and margin rules to ensure consistent styling by enforcing these properties to override any potential conflicting styles

= 4.0.4 - 2025-06-28 =
* Added abstract gateway class for DNA Payments
* Extracted common gateway logic to abstract class
* Fixed error handling in auth data helper
* Restrict checkout validation to Google/Apple Pay buttons only
* Refactored to use WC()->version instead of WC_VERSION constant
* Cleaned up unused global variables and imports
* Added .vscode to gitignore

= 4.0.3 - 2025-06-25 =
* Add transaction lock mechanism to prevent concurrent order status updates
* Track order update sources in logs and notes for better debugging
* Improve logging for webhook and AJAX order processing
* Add WooCommerce platform info to analytics data

= 4.0.2 - 2025-06-23 =
* Fixed JSON parsing issue in order status updates by removing stripslashes call
* Resolve translation loading timing issue for WordPress 6.7.0 compatibility

= 4.0.1 - 2025-06-18 =
* Enhanced webhook security by implementing proper permission validation
* Improved error handling and logging for webhook requests
* Fixed double order completion when the order contains only virtual products
* Added readme.txt and changelog.txt files
* Updated all NPM package dependencies
* Escaped all HTML outputs using esc_html(), esc_attr(), and wp_kses_post() where applicable
* Sanitized $_POST, $_GET, and $_SERVER inputs to address PHPCS and Semgrep audit warnings
* Added missing escaping for image src attributes and dynamic content outputs
* Security: Updated @babel/runtime to version 7.27.6 to address security vulnerabilities
* Security: Added webpack-dev-server version 5.2.2 to address CVE-2025-9jgg-88mc-972h and CVE-2025-4v9v-hfq4-rm2v
* Completed all preparations required for publishing the plugin to the WordPress marketplace

= 4.0.0 - 2025-05-27 =
* Fully refactored the codebase for better structure and maintainability
* Improved rendering of Apple Pay and Google Pay buttons
* Enabled order status updates without relying on webhooks
* Improved refund processing for Apple Pay and Google Pay payments
* Hide saved card payment options when the integration type is not "Hosted Fields"
* Added README.md with installation and local development instructions
* Fixed bug where "Pay with DNA Payments" button remains disabled after switching from Google Pay to another payment method
* Fixed issue where the order address is empty due to delayed frontend address data not being attached to the order in time
* Added Analytics Helper for telemetry
* Do not send order lines when both PayPal and Klarna are disabled
* Hide warning messages related to failed block support script registration on the login page
* Replaced the integration type value "hosted-fields" with "seamless"
* Added the "empty" class to card input fields when they are cleared
* Fixed the method name used when calling the logger class
* Handled exception when fetching terminal configuration
* Fixed validation for "Create an account" option on the checkout page

== Upgrade Notice ==

= 4.0.0 =
Major update with improved structure, better Apple Pay and Google Pay support, and numerous bug fixes. This version includes significant improvements to payment processing and checkout experience.

== External services ==

This plugin connects your store to DNA Payments, the payment service that processes the payments. A DNA Payments merchant account is required. The plugin does not work without these connections.

= DNA Payments API =

Used to authenticate your store and to create, capture, refund and cancel payments.

* Hosts: `api.dnapayments.com` and `oauth.dnapayments.com` (in test mode: `test-api.dnapayments.com` and `test-oauth.dnapayments.com`).
* When: when a customer pays or saves a card, when a subscription renews, and when you capture, refund or cancel a payment.
* Data sent: your DNA Payments credentials and terminal ID, and the details needed to process the payment: order number, amount, currency, order items, and the customer's name, email, phone number, billing address and delivery address.

= DNA Payments checkout scripts =

Used to show the card fields and the Apple Pay, Google Pay, PayPal, Alipay and WeChat Pay buttons.

* Host: `pay.dnapayments.com`.
* When: the scripts are loaded in the customer's browser on the cart, checkout, pay for order and add payment method pages.
* Data sent: card details are typed into fields hosted by DNA Payments and go directly from the customer's browser to DNA Payments; they do not pass through your store. As with any script loaded from another host, DNA Payments receives the customer's IP address and browser information. When a wallet is enabled, the DNA Payments component for that wallet connects to the wallet provider.

= Plugin version reporting =

Used by DNA Payments to support merchants and to plan compatibility.

* Host: `telemetry-api.dnapayments.com` (in test mode: `test-telemetry-api.dnapayments.com`).
* When: during the first payment after the plugin is set up, and again only when one of the values below changes.
* Data sent: your site's domain name, your terminal ID, the integration type selected in the settings, and the versions of this plugin, WordPress, WooCommerce and PHP. No customer or order data is included.

DNA Payments [Terms of Use](https://www.dnapayments.com/page/terms-use) and [Privacy Policy](https://www.dnapayments.com/page/privacy-policy).

== Development ==

The JavaScript in `assets/js` is compiled from the source files in the `client` folder. To rebuild it, run `npm install`, then `npm run build` and `npm run build:classic`.

== Privacy Policy ==

This plugin integrates with DNA Payments for payment processing. Please see the [DNA Payments Privacy Policy](https://www.dnapayments.com/page/privacy-policy) for details on how your payment data is handled.
