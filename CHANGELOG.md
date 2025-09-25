# Changelog

All notable changes to the WooCommerce LekkaPay Gateway plugin will be documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.0.0/),
and this project adheres to [Semantic Versioning](https://semver.org/spec/v2.0.0.html).

## [1.0.5] - 2025-09-25

### Added
- **Admin Customization Controls**: Comprehensive settings for checkout block appearance
  - Toggle logo display on/off in checkout blocks
  - Toggle payment method icons on/off
  - Select specific payment method icons to display (independent from enabled payment methods)
  - Customize feature text messages (3 customizable text fields)
  - All settings are properly enforced on the front-end
- **Payment Method Icons**: Created SVG icons for all supported payment methods
  - Credit/Debit Cards icon with Visa/Mastercard styling
  - EFT/Bank Transfer icon with secure transfer visualization
  - Cryptocurrency icon with Bitcoin representation
  - Voucher payments icon with ticket design
  - Mobile money icon for M-Pesa and similar services
- **CSS Styling**: Custom stylesheet for blocks checkout experience
  - Smooth animations and hover effects
  - Mobile-responsive breakpoints
  - Professional color scheme matching payment method types

### Enhanced
- **WooCommerce Blocks UI**: Significantly improved checkout blocks appearance with professional styling
  - Added LekkaPay logo display in payment method selection
  - Integrated payment method icons (Cards, EFT, Crypto, Vouchers, Mobile) based on enabled methods
  - Enhanced payment method description with feature highlights (Secure Payment, Instant Processing, Multiple Methods)
  - Responsive design with mobile-optimized layouts
  - Dark mode support and accessibility improvements
- **Checkout Block Branding**: Added "LekkaPay" text alongside the logo for better brand recognition
- **Smart Icon Display Logic**: Payment icons now follow this priority:
  1. Custom "Block Payment Icons" setting (if configured)
  2. Enabled "Payment Methods" setting (fallback)
  3. Default common methods (Cards, EFT, Crypto, Vouchers)
- **Admin UX**: New "Checkout Block Display" settings section for easy customization

### Removed
- **Address Autocomplete Setting**: Removed "Enable Address Autocomplete" setting from admin panel as this feature is not yet available
- **Promotion Codes Setting**: Removed "Enable Promotion Codes" setting from admin panel
- **Coming Soon Features**: Disabled experimental features that were marked as "Coming soon" in API specification:
  - `save_customer` - Customer information saving (now disabled until feature is ready)
  - `allow_customer_login` - Customer login option (now disabled until feature is ready)
  - `collect_billing_address` - Mandatory billing address collection (now disabled until feature is ready)
  - `enable_address_autocomplete` - Google Places address autocomplete (now disabled until feature is ready)
  - `enable_promotions` - Promotion/discount code field (now disabled)

### Fixed
- **API Compliance**: Aligned plugin settings with current API capabilities to prevent configuration of unsupported features
- **User Experience**: Removed confusing settings options that referenced features not yet implemented in the payment system

### Technical
- Enhanced `WC_Gateway_Lekkapay_Blocks_Support` class with comprehensive settings integration and payment icons logic
- Updated JavaScript components to respect all admin settings with better styling and layout
- Added `get_feature_texts()` method for dynamic feature text loading
- Improved CSS with brand text styling and responsive adjustments
- Dynamic icon selection based on configured payment methods in admin settings
- Updated `get_features_config()` method to return `false` for experimental features
- Cleaned up admin form fields to remove unavailable options
- Added CSS asset registration and enqueueing for blocks
- Settings are properly validated and passed to front-end components
- Maintained backward compatibility for existing installations

## [1.0.2] - 2025-09-24

### Added
- **WooCommerce Blocks Support**: Full compatibility with WooCommerce's new checkout blocks experience
- **Enhanced Debug Tools**: Comprehensive blocks testing and compatibility verification in debug script
- **Retrieve API Verification**: Additional security layer that verifies all payment notifications by making retrieve API calls to confirm transaction authenticity
- **Improved Error Handling**: Better error messages and troubleshooting for checkout blocks compatibility issues

### Fixed
- **Checkout Blocks Integration**: Resolved payment gateway not showing in WooCommerce checkout blocks
- **Hook Registration**: Fixed timing issues with blocks payment method type registration
- **Plugin-level Registration**: Moved blocks support registration from gateway constructor to plugin initialization for proper timing

### Technical
- Implemented `WC_Gateway_Lekkapay_Blocks_Support` class extending `AbstractPaymentMethodType`
- Added JavaScript payment method registration for WooCommerce blocks
- Enhanced debug script with blocks-specific testing and analysis
- Improved plugin architecture for modern WooCommerce checkout compatibility

### Documentation
- Updated README with WooCommerce blocks troubleshooting
- Added blocks support requirements and compatibility notes
- Enhanced troubleshooting section with blocks-specific solutions

## [1.0.1] - 2025-09-23

### Added
- **Blocks Support Infrastructure**: Initial WooCommerce Blocks support framework
- **Enhanced Debugging**: Improved debug capabilities and blocks support detection
- **Debug Tools Enhancement**: Added blocks support detection in debug script

### Improved
- Plugin architecture preparation for checkout blocks compatibility
- Debug script with additional blocks-related checks

## [1.0.0] - 2025-09-20

### Added
- Initial release of WooCommerce LekkaPay Gateway plugin
- Support for LekkaPay Hosted Payment Page (HPP)
- Multiple payment methods support:
  - Credit/Debit Cards (Visa, Mastercard)
  - Instant EFT (Electronic Funds Transfer)
  - Vouchers (various voucher systems)
  - Cryptocurrency (Bitcoin and others)
  - Masterpass/Passkey digital wallets
- Payment tokenization for saved payment methods
- Full WooCommerce Subscriptions compatibility
- Automatic subscription renewals using saved tokens
- Refund processing (full and partial refunds)
- Webhook integration for real-time payment status updates
- Comprehensive admin settings panel
- Debug mode with detailed logging
- Multi-currency support
- High-Performance Order Storage (HPOS) compatibility
- PCI SAQ-A compliance through hosted payment page
- Customer IP address capture for fraud prevention
- Order line items included in payment requests
- Billing address integration
- Idempotent webhook handling to prevent duplicate processing
- Signature verification for webhook security
- Customer return URL handling
- Payment method details display on order confirmation
- Saved payment methods management in customer account
- Zero-amount tokenization for adding payment methods
- Subscription renewal failure handling
- Order status management with detailed notes
- Translation-ready with text domain support
- WordPress coding standards compliance
- Sanitization and escaping of all user inputs
- Proper error handling and user-friendly messages

### Security
- HTTPS enforcement for all API communications
- Webhook signature verification with HMAC
- Sensitive data masking in logs
- No storage of payment card data
- PCI DSS compliance through hosted payment page
- Proper input sanitization and output escaping
- Secure token storage using WooCommerce Payment Tokens API

### Technical
- PHP 8.0+ compatibility
- WordPress 6.3+ compatibility
- WooCommerce 8.0+ compatibility
- Object-oriented architecture with separation of concerns
- Comprehensive error handling and logging
- API client with proper timeout handling
- Trait-based utility functions for code reuse
- PSR-4 autoloading structure
- Unit test ready architecture
- Webhook handler with event-based processing
- Order utilities trait for common operations
- Payment token management integration
- Subscription lifecycle hooks integration

### Documentation
- Comprehensive README with setup instructions
- WordPress plugin readme.txt for repository
- Inline code documentation
- API integration examples
- Troubleshooting guide
- Security best practices
- Testing procedures
- Configuration examples

---

## Planned for Future Releases

### [1.1.0] - Planned
- Enhanced admin dashboard with payment analytics
- Additional webhook events support
- Enhanced error reporting and notifications
- Admin order actions for manual transaction operations

### [1.2.0] - Planned
- Multi-site network support
- Advanced fraud detection integration
- Bulk refund processing capabilities
- Export payment data functionality
- Enhanced subscription management tools

### [1.3.0] - Planned
- Dynamic payment method availability based on order value/location
- Real-time currency conversion
- Advanced reporting and analytics dashboard
- API rate limiting and caching optimizations

---

## Support and Maintenance

This plugin is actively maintained and supported. For:

- **Bug reports**: [GitHub Issues](https://github.com/lekkapay/woocommerce-lekkapay/issues)
- **Feature requests**: [GitHub Discussions](https://github.com/lekkapay/woocommerce-lekkapay/discussions)
- **Plugin support**: [WordPress Support Forum](https://wordpress.org/support/plugin/woocommerce-lekkapay/)

## Security Disclosures

For security vulnerabilities, please email security@lekkapay.com instead of using public issue trackers.