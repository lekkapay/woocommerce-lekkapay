# WooCommerce LekkaPay Gateway

Accept secure payments with LekkaPay's comprehensive payment gateway for WooCommerce. Support multiple payment methods including cards, instant EFT, vouchers, and cryptocurrency through a single, PCI-compliant integration.

## Features

### Payment Methods & Security
- **Multi-Payment Methods**: Cards, Instant EFT, Vouchers, Cryptocurrency, Mobile Money
- **PCI SAQ-A Compliant**: Hosted Payment Page - no sensitive data stored on your server
- **Enhanced Security**: Multiple verification layers including webhook signatures and Retrieve API confirmation
- **Tokenization**: Secure payment method storage for returning customers with automatic subscription renewals

### Modern WordPress Integration
- **WooCommerce Blocks**: Full support with professional UI, customizable branding, and payment method icons
- **HPOS Compatible**: Full support for WooCommerce High-Performance Order Storage
- **Responsive Design**: Mobile-optimized checkout experience with dark mode support
- **Admin Customization**: Complete control over checkout block appearance and messaging

### Advanced Payment Processing
- **Smart Refunds**: Automatic void/refund logic with intelligent fallback handling
- **Real-time Webhooks**: Instant payment status updates with signature verification
- **Comprehensive Logging**: Detailed order notes and error tracking for all operations
- **Enhanced Error Handling**: User-friendly error messages and troubleshooting information

## Requirements

- **WordPress**: 6.3 or higher
- **WooCommerce**: 8.0 or higher
- **PHP**: 8.0 or higher
- **SSL Certificate**: Required for production use
- **LekkaPay Merchant Account**: Required for API credentials

## Installation

### Manual Installation

1. Download the plugin files
2. Upload to `/wp-content/plugins/woocommerce-lekkapay/`
3. Activate the plugin through WordPress admin
4. Configure the payment gateway settings

### Via WordPress Admin

1. Go to Plugins → Add New
2. Search for "WooCommerce LekkaPay Gateway"
3. Install and activate the plugin
4. Configure the payment gateway settings

## Configuration

### 1. Get API Credentials

1. Sign up for a LekkaPay merchant account
2. Complete your merchant verification process
3. Access your merchant dashboard
4. Retrieve your API credentials: **API Key** and **API Secret**
5. Alternatively, use sandbox credentials for testing or ask your LekkaPay support team for credentials

### 2. Configure Plugin Settings

1. Go to **WooCommerce → Settings → Payments**
2. Click on **LekkaPay** to configure
3. Fill in the required settings:

| Setting | Description |
|---------|-------------|
| **Enable/Disable** | Toggle LekkaPay payment method |
| **Title** | Title shown to customers at checkout (default: "LekkaPay") |
| **Description** | Description shown to customers |
| **Environment** | Sandbox (testing) or Production (live payments) |
| **API Key** | Your LekkaPay API key (format: test_key_xxx or live_key_xxx) |
| **API Secret** | Your LekkaPay API secret (format: test_secret_xxx or live_secret_xxx) |
| **Webhook Secret** | Optional webhook secret for enhanced security |
| **Payment Methods** | Select which payment methods to display to customers |
| **Statement Descriptor** | Text appearing on customer bank statements |
| **Session Expiry** | How long payment sessions remain valid (30 minutes - 24 hours) |
| **Debug Mode** | Enable detailed logging for troubleshooting |

### 4. Configure Checkout Blocks (Optional)

For WooCommerce Blocks users, additional customization options are available:

| Setting | Description |
|---------|-------------|
| **Show Logo** | Display LekkaPay logo in checkout blocks |
| **Show Payment Icons** | Display payment method icons (Cards, EFT, Crypto, etc.) |
| **Block Payment Icons** | Select specific icons to show (overrides payment methods setting) |
| **Feature Text 1-3** | Customize the feature highlight messages shown to customers |

### 5. Configure Webhooks

Set up webhooks in your LekkaPay dashboard for real-time updates:

- **Webhook URL**: `https://yoursite.com/wc-api/WC_Gateway_Lekkapay`

## Testing

### Test Environment Setup

1. Set **Environment** to "Sandbox"
2. Use sandbox API credentials from LekkaPay
3. Enable **Debug Mode** for detailed logging

### Test Data

**Note**: Consult your LekkaPay documentation or support team for current test credentials and test card numbers specific to your sandbox environment.

## Usage

### Basic Payment Flow

1. Customer adds products to cart
2. Proceeds to checkout
3. Selects LekkaPay as payment method
4. Redirected to LekkaPay Hosted Payment Page
5. Completes payment using preferred method
6. Redirected back to store with confirmation

### Saved Payment Methods

1. Customer can save payment methods during checkout
2. Stored securely with LekkaPay (tokenization)
3. Available for future purchases
4. Supports subscription renewals

### Refunds & Voids

The plugin intelligently handles refunds and voids:

**Automatic Logic**:
- **Same business day + full refund** = Void transaction (faster, lower fees)
- **Partial refunds or previous days** = Refund transaction

**Processing Refunds**:
1. Go to **WooCommerce → Orders**
2. Open the order to refund
3. Click **Refund** button
4. Enter refund amount and reason
5. Process refund - plugin automatically chooses void or refund

**Note**: Currently only card transactions support refunds/voids. Other payment methods will show an appropriate error message.

## Subscriptions

### Setup Requirements

1. Install **WooCommerce Subscriptions** plugin
2. Create subscription products
3. Customers must save payment methods for renewals

### Automatic Renewals

- Plugin automatically charges saved payment methods
- Failed renewals are handled according to WooCommerce Subscriptions settings
- Detailed logging for renewal attempts

## Troubleshooting

### Common Issues

#### "Payment gateway not showing at checkout"
- **WooCommerce Blocks**: Ensure you're using plugin version 1.1.0+ for full checkout blocks support with enhanced UI
- **Classic Checkout**: Replace checkout block with `[woocommerce_checkout]` shortcode if needed
- Verify API credentials are set correctly
- Check that gateway is enabled in settings

#### "Payment error: Invalid credentials"
- Verify API key and secret are correct
- Ensure environment setting (Sandbox/Production) matches your credentials

#### "Webhook not received"
- Confirm webhook URL is publicly accessible: `https://yoursite.com/wc-api/WC_Gateway_Lekkapay`
- Verify SSL certificate is valid and trusted
- Check server firewall/security plugins aren't blocking webhooks
- Test webhook delivery from LekkaPay dashboard

#### "Order not updating after payment"
- Enable Debug Mode in LekkaPay settings
- Check WooCommerce logs: **WooCommerce → Status → Logs → lekkapay**
- Verify webhook delivery in LekkaPay merchant dashboard
- Ensure "Retrieve API verification" is passing (check debug logs)

### Debug Mode

Enable Debug Mode to log detailed information:

1. Go to **LekkaPay Settings**
2. Enable **Debug Mode**
3. Check logs at **WooCommerce → Status → Logs**
4. Look for "lekkapay" source

### Log Files

Debug logs are stored in:
```
/wp-content/uploads/wc-logs/lekkapay-[date].log
```

## Security

### Best Practices

- Always use HTTPS in production
- Keep plugin updated
- Use strong webhook secrets
- Regularly review access logs
- Follow WordPress security guidelines

### Data Handling

- No sensitive payment data stored locally
- Customer data sent to LekkaPay for processing
- Tokenized payment methods stored with LekkaPay
- Complies with PCI DSS requirements

## API Documentation

For detailed API documentation, visit: [LekkaPay API Docs](https://apidocs.lekkapay.com/)

## Support

### Plugin Support

- [WordPress Plugin Support Forum](https://wordpress.org/support/plugin/woocommerce-lekkapay/)
- [GitHub Issues](https://github.com/lekkapay/woocommerce-lekkapay/issues)

### LekkaPay Support

- Email: support@lekkapay.com
- Documentation: [LekkaPay Help Center](https://help.lekkapay.com)

## Contributing

We welcome contributions! Please:

1. Fork the repository
2. Create a feature branch
3. Make your changes
4. Add tests if applicable
5. Submit a pull request

## License

This plugin is licensed under the GPL v2 or later.

## Changelog

### 1.1.0 (2025-09-26)
#### Major Features Added
- **Enhanced WooCommerce Blocks Support**: Professional checkout UI with LekkaPay branding, payment method icons, and responsive design
- **Admin Customization Controls**: Complete control over checkout block appearance with logo toggle, icon selection, and custom feature messaging
- **Advanced Security**: Retrieve API verification layer for payment notification authentication
- **Comprehensive Order Management**: Detailed tracking with order notes for all operations and intelligent void/refund fallback processing

#### Enhanced Capabilities
- **Improved Payment Processing**: Enhanced API error detection, proper LekkaPay response handling, and optimized webhook processing
- **Superior Admin Experience**: User-friendly error messages, detailed operation tracking, and enhanced refund error handling
- **Modern Architecture**: Built for current WordPress/WooCommerce standards with HPOS compatibility and clean error handling

#### Technical Excellence
- **Developer Experience**: Comprehensive error logging, debug tools, and clean code architecture
- **Security Enhancements**: Multiple verification layers, secure token handling, and payment method validation
- **WordPress Integration**: WooCommerce Blocks support, modern payment method architecture, and proper WP_Error handling

### 1.0.0
#### Initial Release
- Support for Cards, Instant EFT, Vouchers, Cryptocurrency
- PCI SAQ-A compliant hosted payment page
- Tokenization and saved payment methods
- WooCommerce Subscriptions support with automatic renewals
- Smart refund/void logic for same-day transactions
- Real-time webhook integration with signature verification
- HPOS (High-Performance Order Storage) compatibility
- Comprehensive debug logging
- Multi-currency support
- Advanced payment method configuration

---