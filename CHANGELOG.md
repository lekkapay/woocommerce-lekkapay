# Changelog

All notable changes to the WooCommerce LekkaPay Gateway plugin will be documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.0.0/),
and this project adheres to [Semantic Versioning](https://semver.org/spec/v2.0.0.html).

## [1.0.2] - 2024-09-24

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

## [1.0.1] - 2024-09-24

### Added
- **Blocks Support Infrastructure**: Initial WooCommerce Blocks support framework
- **Enhanced Debugging**: Improved debug capabilities and blocks support detection
- **Debug Tools Enhancement**: Added blocks support detection in debug script

### Improved
- Plugin architecture preparation for checkout blocks compatibility
- Debug script with additional blocks-related checks

## [1.0.0] - 2024-08-22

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
- Performance optimizations for large order volumes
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
- Mobile app integration hooks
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
- **Payment issues**: [LekkaPay Support](https://help.lekkapay.com)

## Security Disclosures

For security vulnerabilities, please email security@lekkapay.com instead of using public issue trackers.