# Retail POS System - Indonesian Market

## Project Structure
```
retail-pos/
├── app/
│   ├── Controllers/          # HTTP request handlers
│   ├── Models/              # Database models and business logic
│   ├── Views/               # UI templates and layouts
│   ├── Services/            # Business services (payment, inventory, etc.)
│   ├── Middleware/          # Request/response middleware
│   └── Helpers/             # Utility functions
├── config/                  # Configuration files
├── database/
│   ├── migrations/          # Database schema migrations
│   └── seeds/              # Sample data
├── public/
│   ├── assets/             # Static assets (CSS, JS, images)
│   └── api/                # API endpoints
├── docker/                 # Docker configuration files
├── storage/                # Logs, uploads, generated files
├── lang/id/               # Indonesian language files
├── tests/                 # Unit and integration tests
└── docs/                  # Documentation

## Technology Stack
- **Backend**: PHP 8.2 (PHP-FPM)
- **Frontend**: JavaScript, HTML5, CSS3
- **Database**: MariaDB 10.11
- **Web Server**: Nginx
- **Architecture**: MVC with Clean Architecture principles

## Key Features
- Multi-tier pricing (Retail/Wholesale)
- Multi-warehouse inventory management
- Indonesian payment gateway integration
- Thermal receipt printing
- Bahasa Indonesia localization
- Comprehensive reporting system