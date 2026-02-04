# Retail POS System - Getting Started

## Quick Start

### 1. Environment Setup
```bash
# Clone the repository (if applicable)
cd retail-pos

# Copy environment file
cp .env.example .env

# Edit environment variables
nano .env
```

### 2. Docker Setup
```bash
# Build and start containers
docker-compose up -d

# Check containers status
docker-compose ps
```

### 3. Database Initialization
The database will be automatically initialized with:
- Database schema
- Default settings for Indonesian market
- Sample categories and warehouses
- Admin user (username: admin@tokoretail.com, password: password123)

### 4. Access the System
- **POS Interface**: http://localhost
- **API Documentation**: http://localhost/api
- **PHPMyAdmin**: http://localhost:8080
  - Server: database
  - Username: root
  - Password: root_password

## Environment Variables

Create a `.env` file in the root directory:

```env
# Database Configuration
DB_HOST=database
DB_PORT=3306
DB_DATABASE=retail_pos
DB_USERNAME=pos_user
DB_PASSWORD=pos_password

# Application Configuration
APP_ENV=development
APP_DEBUG=true

# Payment Gateway Configuration
MIDTRANS_SERVER_KEY=your_midtrans_server_key
MIDTRANS_CLIENT_KEY=your_midtrans_client_key
MIDTRANS_ENVIRONMENT=sandbox

XENDIT_SECRET_KEY=your_xendit_secret_key
XENDIT_API_KEY=your_xendit_api_key
XENDIT_ENVIRONMENT=development

# Email Configuration (optional)
MAIL_HOST=smtp.gmail.com
MAIL_PORT=587
MAIL_USERNAME=your_email@gmail.com
MAIL_PASSWORD=your_app_password
```

## Payment Gateway Setup

### Midtrans Configuration
1. Create account at https://dashboard.midtrans.com/
2. Get Server Key and Client Key
3. Add to environment variables
4. Configure webhook URLs in Midtrans dashboard:
   - `https://yourdomain.com/webhooks/qris/notification`
   - `https://yourdomain.com/webhooks/ewallet/notification`

### Xendit Configuration
1. Create account at https://dashboard.xendit.co/
2. Get API keys
3. Add to environment variables
4. Configure webhook URLs in Xendit dashboard

## Features Overview

### Core POS Features
- ✅ Multi-tier pricing (Eceran/Grosir)
- ✅ Barcode scanning support
- ✅ Real-time inventory management
- ✅ Multi-warehouse support
- ✅ Indonesian tax (PPN 11%) calculation
- ✅ Thermal receipt printing

### Payment Methods
- ✅ Cash with automatic change calculation
- ✅ QRIS (Midtrans/Xendit)
- ✅ E-Wallets: OVO, DANA, ShopeePay, LinkAja
- ✅ Virtual Accounts: BCA, Mandiri, BRI, BNI, CIMB

### Inventory Management
- ✅ Stock tracking with low stock alerts
- ✅ Stock opname (physical counting)
- ✅ Stock mutations between warehouses
- ✅ Automatic stock updates on sales

### Reporting
- ✅ Daily closing reports (Z-Report)
- ✅ Profit/Loss statements
- ✅ Sales analytics
- ✅ Inventory movement reports

## API Endpoints

### Products
- `GET /api/products` - List products
- `GET /api/products/{id}` - Get product details
- `GET /api/products/search?q=keyword` - Search products
- `GET /api/products/barcode/{barcode}` - Find by barcode

### Sales
- `POST /api/sales` - Create sale
- `GET /api/sales/{id}` - Get sale details
- `POST /api/sales/{id}/void` - Void sale
- `GET /api/sales/{id}/receipt` - Generate receipt

### Payments
- `POST /api/payment/qris/create` - Create QRIS payment
- `POST /api/payment/ovo/create` - Create OVO payment
- `POST /api/payment/cash/change` - Calculate change

## Database Schema

The system uses MariaDB with the following main tables:
- `users` - User management
- `products` - Product catalog
- `product_prices` - Multi-tier pricing
- `sales`, `sale_items` - Transaction records
- `payments` - Payment processing
- `stock`, `stock_mutations` - Inventory tracking
- `warehouses` - Multi-location support

## Security Considerations

1. **API Security**: All API endpoints require authentication (implement JWT/session)
2. **Payment Webhooks**: Verify signatures from payment providers
3. **Data Validation**: Input validation on all user inputs
4. **Database Security**: Use prepared statements, parameterized queries
5. **HTTPS**: Use SSL certificates in production

## Development

### File Structure
```
retail-pos/
├── app/                    # PHP application code
│   ├── Controllers/       # API controllers
│   ├── Models/            # Data models
│   ├── Services/          # Business logic
│   └── Middleware/        # Request middleware
├── config/                # Configuration files
├── database/             # Database migrations/seeds
├── public/               # Web-accessible files
│   ├── api/             # API endpoints
│   ├── webhooks/        # Payment webhooks
│   └── assets/          # CSS, JS, images
├── docker/              # Docker configurations
├── lang/id/             # Indonesian translations
└── storage/             # Logs, uploads
```

### Adding New Features
1. Create controller in `app/Controllers/`
2. Add API routes in `public/api/index.php`
3. Update database schema if needed
4. Add translations in `lang/id/messages.php`
5. Update frontend components

## Production Deployment

### Environment Preparation
```bash
# Set production environment
APP_ENV=production
APP_DEBUG=false

# Generate secure keys
JWT_SECRET=your-super-secret-jwt-key
```

### SSL Certificate
```bash
# Install SSL certificate
certbot --nginx -d yourdomain.com
```

### Performance Optimization
- Enable Redis caching
- Configure OPCache
- Use CDN for static assets
- Implement database indexing
- Enable Gzip compression

## Support

For Indonesian-specific requirements:
- Tax compliance (PPN 11%)
- Localization (Bahasa Indonesia)
- Payment gateway integrations
- Thermal printer formats
- Reporting in Indonesian format

## License

This project is proprietary software for retail POS implementation in Indonesia.