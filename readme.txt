=== WooCommerce LekkaPay Gateway ===
Contributors: lekkapay
Tags: woocommerce, payment gateway, credit card, instant eft, crypto, vouchers, south africa, blocks
Requires at least: 6.3
Tested up to: 6.8
Requires PHP: 8.0
Stable tag: 1.0.2
WC requires at least: 8.0
WC tested up to: 10.2
License: GPL v2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Accept secure payments in South Africa via LekkaPay's Hosted Payment Page - Cards, Instant EFT, Vouchers, Crypto, and more. Full WooCommerce Blocks support.

== Description ==

The WooCommerce LekkaPay Gateway plugin allows you to accept payments on your WooCommerce store using LekkaPay's secure Hosted Payment Page (HPP). This plugin supports multiple payment methods including:

* **Credit/Debit Cards** - Visa, Mastercard with 3D Secure
* **Instant EFT** - Direct bank transfers and real-time EFT
* **Vouchers** - Various voucher payment systems
* **Cryptocurrency** - Bitcoin and other supported cryptocurrencies
* **Digital Wallets** - Apple Pay, Google Pay, PayPal
* **Tokenization** - Save payment methods for future use
* **Subscriptions** - Recurring payment support with automatic renewals

**Key Features:**

* **WooCommerce Blocks** - Full support for new checkout blocks and classic checkout
* **PCI SAQ-A Compliant** - No card data touches your server
* **Smart Refunds** - Automatic void/refund logic for same-day transactions
* **Enhanced Security** - Webhook verification and Retrieve API validation
* **Tokenization** - Secure payment method storage for returning customers
* **WooCommerce Subscriptions** - Complete recurring payment support
* **Real-time Webhooks** - Instant payment status updates with signature verification
* **HPOS Compatible** - Full High-Performance Order Storage support
* **Advanced Logging** - Comprehensive debug mode for troubleshooting
* **Multi-Currency** - Support for various currencies

== Installation ==

1. Upload the plugin files to the `/wp-content/plugins/woocommerce-lekkapay` directory, or install the plugin through the WordPress plugins screen directly.
2. Activate the plugin through the 'Plugins' screen in WordPress.
3. Go to WooCommerce → Settings → Payments and enable LekkaPay.
4. Configure your LekkaPay API credentials.

== Configuration ==

1. **Get API Credentials:**
   - Log into your LekkaPay merchant dashboard
   - Navigate to API section
   - Copy your Public Key and Secret Key

2. **Configure Plugin:**
   - Go to WooCommerce → Settings → Payments → LekkaPay
   - Enable the payment method
   - Enter your API credentials
   - Set environment (Sandbox for testing, Production for live)
   - Configure webhook URL: `https://yoursite.com/wc-api/WC_Gateway_Lekkapay`

3. **Test Configuration:**
   - Use Sandbox mode for testing
   - Use test card numbers provided by LekkaPay
   - Verify webhook delivery in your LekkaPay dashboard

== Webhook Setup ==

For real-time payment updates, configure webhooks in your LekkaPay dashboard:

1. **Webhook URL:** `https://yoursite.com/wc-api/WC_Gateway_Lekkapay`
2. **Events to Subscribe:**
   - payment.succeeded
   - payment.failed
   - payment.cancelled
   - payment.refunded

3. **Optional:** Set a webhook secret for additional security

== Frequently Asked Questions ==

= What payment methods are supported? =

LekkaPay supports multiple payment methods including credit/debit cards, instant EFT, vouchers, cryptocurrency, and digital wallets. The available methods depend on your merchant configuration.

= Is this plugin PCI compliant? =

Yes, this plugin uses LekkaPay's Hosted Payment Page, which means no card data touches your server. This allows you to maintain PCI SAQ-A compliance.

= Can customers save payment methods? =

Yes, the plugin supports tokenization. Customers can save their payment methods for future purchases, and the plugin fully supports WooCommerce Subscriptions for recurring payments.

= How do refunds work? =

The plugin features smart refund processing. For same-day full refunds, it automatically uses void transactions (faster, lower fees). For partial refunds or transactions from previous days, it processes standard refunds. You can initiate refunds directly from the WooCommerce order admin. Note: Currently only card transactions support refunds/voids.

= What currencies are supported? =

The plugin supports multiple currencies. Check with LekkaPay for the complete list of supported currencies for your merchant account.

= How do I test the integration? =

Use the Sandbox environment with test credentials provided by LekkaPay. You can find test card numbers and other test data in your LekkaPay merchant documentation.

= Does this work with WooCommerce Blocks checkout? =

Yes! Version 1.0.2+ includes full support for both WooCommerce's new checkout blocks and the classic checkout shortcode. The plugin automatically detects which checkout system you're using and provides the appropriate integration.

= Why isn't the payment gateway showing at checkout? =

If you're using WooCommerce checkout blocks, ensure you have plugin version 1.0.2 or higher. For classic checkout, make sure the gateway is enabled in WooCommerce → Settings → Payments → LekkaPay, and verify your API credentials are correctly configured.

== Screenshots ==

1. Gateway settings page
2. Checkout page with LekkaPay option
3. LekkaPay hosted payment page
4. Order confirmation page
5. Saved payment methods page

== Changelog ==

= 1.0.2 =
* Added: Full WooCommerce Blocks support for new checkout experience
* Added: Enhanced debug tools with comprehensive blocks testing
* Added: Retrieve API verification for enhanced security
* Fixed: Payment gateway not showing in WooCommerce checkout blocks
* Fixed: Hook registration timing issues for blocks integration
* Improved: Plugin architecture for modern WooCommerce checkout compatibility

= 1.0.1 =
* Added: WooCommerce Blocks support infrastructure
* Added: Enhanced debugging capabilities
* Improved: Plugin architecture preparation for checkout blocks

= 1.0.0 =
* Initial release
* Support for Cards, Instant EFT, Vouchers, Cryptocurrency, Digital Wallets
* PCI SAQ-A compliant hosted payment page
* Tokenization and WooCommerce Subscriptions support
* Smart refund/void logic for same-day transactions
* Real-time webhook integration with signature verification
* HPOS (High-Performance Order Storage) compatibility
* Comprehensive debug logging
* Multi-currency support

== Upgrade Notice ==

= 1.0.2 =
Major update: Adds full WooCommerce Blocks support. If you're using the new WooCommerce checkout blocks, this update is essential for payment gateway compatibility.

= 1.0.1 =
Preparation update for WooCommerce Blocks support. Recommended for all users.

= 1.0.0 =
Initial release of the WooCommerce LekkaPay Gateway plugin.

== Support ==

For plugin support, please visit our [support forum](https://wordpress.org/support/plugin/woocommerce-lekkapay/) or contact LekkaPay support for payment-related issues.

For technical documentation, visit [LekkaPay API Documentation](https://apidocs.lekkapay.com/).

== Privacy Policy ==

This plugin sends customer and order data to LekkaPay for payment processing. Please ensure your privacy policy covers this data sharing. No sensitive payment data is stored on your server.

== Translations ==

The plugin is translation-ready. If you'd like to contribute translations, please visit our [GitHub repository](https://github.com/lekkapay/woocommerce-lekkapay).