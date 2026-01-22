# Changelog

All notable changes to the WooCommerce LekkaPay Gateway plugin will be documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.0.0/),
and this project adheres to [Semantic Versioning](https://semver.org/spec/v2.0.0.html).

## [1.2.0] - 2026-01-22

### Fixed
- API amounts are now rounded to two decimal places for refund and token charge requests to prevent floating point precision issues
- Order references now use shop name prefix (e.g., "IansBicycles-1231") instead of generic "WC-1231" for better identification in the LekkaPay dashboard

## [1.1.0] - 2025-09-26

### Added
- **WooCommerce Blocks Support**: Full compatibility with WooCommerce's new checkout blocks experience
  - Professional checkout block styling with LekkaPay logo and branding
  - Payment method icons (Cards, EFT, Crypto, Vouchers, Mobile) with responsive design
  - Admin settings to control block appearance and customize feature text messages
  - Dark mode support and accessibility improvements
- **Enhanced Checkout Block UI**: Comprehensive customization options for store administrators
  - Toggle logo display and payment method icons independently
  - Select specific payment method icons to display (independent from enabled payment methods)
  - Customize feature text messages with 3 configurable fields
  - Mobile-responsive design with smooth animations and hover effects
- **Retrieve API Verification**: Additional security layer that verifies all payment notifications by making retrieve API calls to confirm transaction authenticity
- **Comprehensive Order Management**: Enhanced admin experience with detailed operation tracking
  - Order notes for all failed operations (refunds, voids, verification) with specific error details
  - Void-to-refund fallback process with step-by-step tracking
  - Clear error messages for troubleshooting payment processing issues

### Enhanced
- **Payment Processing**: Improved reliability and error handling across all operations
  - Enhanced API error detection for refund processing
  - Proper handling of LekkaPay API response structure
  - Webhook processing optimized for LekkaPay's actual payload format
  - Intelligent refund/void decision making based on transaction timing
- **Admin User Experience**: Store administrators get clear, actionable feedback
  - User-friendly error messages instead of generic system errors
  - Detailed order notes for all payment operations
  - Enhanced refund error handling with proper WordPress integration
- **API Integration**: Aligned with LekkaPay API specifications
  - Correct request structure for refund operations
  - Proper field mapping for webhook payload processing
  - Enhanced authentication handling for retrieve operations

### Technical
- **Modern WordPress Architecture**: Built for current WordPress and WooCommerce standards
  - WooCommerce Blocks integration with `AbstractPaymentMethodType` implementation
  - High-Performance Order Storage (HPOS) compatibility
  - Clean error handling with proper WP_Error objects
- **Enhanced Security**: Multiple layers of payment verification
  - Webhook signature validation with retrieve API confirmation
  - Payment method validation for refund operations
  - Secure token handling for saved payment methods
- **Developer Experience**: Improved debugging and maintenance capabilities
  - Comprehensive error logging with sensitive data masking
  - Debug tools for blocks compatibility testing
  - Clean code architecture with proper separation of concerns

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