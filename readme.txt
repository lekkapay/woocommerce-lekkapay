=== WooCommerce LekkaPay Gateway ===
Contributors: lekkapay
Tags: woocommerce, payment gateway, credit card, instant eft, crypto, vouchers, south africa, blocks
Requires at least: 6.3
Tested up to: 6.8
Requires PHP: 8.0
Stable tag: 1.2.0
WC requires at least: 8.0
WC tested up to: 10.2
License: GPL v2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Accept secure payments via LekkaPay's Hosted Payment Page with professional WooCommerce Blocks UI, customizable branding, and enhanced security.

== Description ==

The WooCommerce LekkaPay Gateway plugin allows you to accept payments on your WooCommerce store using LekkaPay's secure Hosted Payment Page (HPP). This plugin supports multiple payment methods including:

* **Credit/Debit Cards** - Visa, Mastercard with 3D Secure
* **Instant EFT** - Direct bank transfers and real-time EFT
* **Vouchers** - Various voucher payment systems
* **Cryptocurrency** - Bitcoin and other supported cryptocurrencies
* **Tokenization** - Save payment methods for future use
* **Subscriptions** - Recurring payment support with automatic renewals

**Key Features:**

* **Professional WooCommerce Blocks** - Enhanced checkout UI with LekkaPay branding, payment method icons, and responsive design
* **Admin Customization Controls** - Complete control over checkout block appearance, logo display, and custom messaging
* **PCI SAQ-A Compliant** - No card data touches your server
* **Enhanced Security** - Multiple verification layers including webhook signatures and Retrieve API confirmation
* **Smart Refunds** - Automatic void/refund logic with intelligent fallback handling
* **Comprehensive Order Management** - Detailed tracking with order notes for all operations
* **Tokenization** - Secure payment method storage for returning customers
* **WooCommerce Subscriptions** - Complete recurring payment support with automatic renewals
* **Real-time Webhooks** - Instant payment status updates with signature verification
* **HPOS Compatible** - Full High-Performance Order Storage support
* **Advanced Error Handling** - User-friendly error messages and detailed troubleshooting information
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
   - Copy your API Key and API Secret
   - Alternatively the API Keys will be provided by your LekkaPay account manager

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
2. **Optional:** Set a webhook secret for additional security

== Frequently Asked Questions ==

= What payment methods are supported? =

LekkaPay supports multiple payment methods including credit/debit cards, instant EFT, vouchers, cryptocurrency and more. The available methods depend on your merchant configuration.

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

Yes! Version 1.1.0 includes professional WooCommerce Blocks support with enhanced UI, LekkaPay branding, payment method icons, and complete admin customization controls. The plugin works with both the new checkout blocks and classic checkout shortcode.

= Can I customize the checkout block appearance? =

Absolutely! Version 1.1.0 includes comprehensive customization options: toggle logo display, show/hide payment method icons, select specific icons to display, and customize feature text messages. All settings are available in the LekkaPay payment method configuration.

= Why isn't the payment gateway showing at checkout? =

If you're using WooCommerce checkout blocks, ensure you have plugin version 1.1.0 or higher for full blocks support. For classic checkout, make sure the gateway is enabled in WooCommerce → Settings → Payments → LekkaPay, and verify your API credentials are correctly configured.

== Screenshots ==

1. Gateway settings page
2. Checkout page with LekkaPay option
3. LekkaPay hosted payment page
4. Order confirmation page
5. Saved payment methods page

== Changelog ==

= 1.2.0 =
* Fixed: API amounts now rounded to two decimal places for refund and token charge requests
* Fixed: Order references now use shop name prefix (e.g., "YourShop-1231") instead of generic "WC-1231"

= 1.1.0 =
* Added: Professional WooCommerce Blocks UI with LekkaPay branding, payment method icons, and responsive design
* Added: Comprehensive admin customization controls for checkout block appearance
* Added: Advanced security with Retrieve API verification layer for payment notifications
* Added: Comprehensive order management with detailed tracking and operation notes
* Enhanced: Payment processing reliability with improved API error detection and webhook handling
* Enhanced: Admin experience with user-friendly error messages and detailed troubleshooting information
* Enhanced: Modern WordPress architecture with HPOS compatibility and clean error handling
* Improved: Developer experience with comprehensive logging, debug tools, and clean code architecture

= 1.0.0 =
* Initial release
* Support for Cards, Instant EFT, Vouchers, Cryptocurrency, Digital Wallets
* PCI SAQ-A compliant hosted payment page
* Tokenization support with WooCommerce Subscriptions compatibility
* Smart refund/void logic for same-day transactions
* Real-time webhook integration with signature verification
* HPOS (High-Performance Order Storage) compatibility
* Comprehensive debug logging and multi-currency support

== Upgrade Notice ==

= 1.2.0 =
Bug fix release: Improved API amount handling and customizable order reference prefixes based on shop name.

= 1.1.0 =
Major feature release: Professional WooCommerce Blocks UI with complete customization controls, enhanced security features, and improved admin experience. Highly recommended for all users, especially those using WooCommerce checkout blocks.

= 1.0.0 =
Initial release of the WooCommerce LekkaPay Gateway plugin with comprehensive payment method support.

== Support ==

For plugin support, please visit our [support forum](https://wordpress.org/support/plugin/woocommerce-lekkapay/) or contact LekkaPay support for payment-related issues.

For technical documentation, visit [LekkaPay API Documentation](https://apidocs.lekkapay.com/).

== Privacy Policy ==

This plugin sends customer and order data to LekkaPay for payment processing. Please ensure your privacy policy covers this data sharing. No sensitive payment data is stored on your server.

== Translations ==

The plugin is translation-ready. If you'd like to contribute translations, please visit our [GitHub repository](https://github.com/lekkapay/woocommerce-lekkapay).