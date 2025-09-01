# Laravel Email Processing & Ticket Management System

A comprehensive Laravel application that automatically processes emails, creates support tickets in Zoho Desk, manages sales leads, and generates daily reports.

## 🚀 Key Features

### ✅ **Automated Email Processing**
- **Issue Detection**: Automatically creates high-priority Zoho Desk tickets for support issues
- **Sales Lead Management**: Creates leads with unique tracking IDs and timeline management
- **Smart Routing**: Forwards emails to appropriate departments based on content analysis
- **Internal Email Filtering**: Ignores internal communications to prevent spam

### ✅ **Zoho Desk Integration**
- **OAuth2 Authentication**: Secure token-based authentication with automatic refresh
- **Ticket Management**: Create, update, and track support tickets
- **Contact Management**: Automatic contact creation and management
- **Department Routing**: Intelligent department assignment

### ✅ **Lead Management System**
- **Unique Lead IDs**: Generate trackable lead identifiers (e.g., LEAD-4C802275)
- **Timeline Tracking**: Complete interaction history for each lead
- **Notes System**: Add internal notes and observations
- **Email Threading**: Track all email conversations with proper threading

### ✅ **Automated Reporting**
- **Daily Reports**: Automated generation and email delivery to IT department
- **Metrics Tracking**: Monitor tickets created, leads generated, emails processed
- **Historical Data**: Track performance over time

### ✅ **Modern Web Interface**
- **Vue.js Frontend**: Responsive single-page application
- **Real-time Data**: Live updates of email processing and lead status
- **OAuth Management**: Easy Zoho Desk connection management
- **Mobile-Friendly**: Works on all devices

## 📧 Email Processing Rules

| Email Type | Keywords | Action |
|------------|----------|---------|
| **Issue Emails** | issue, not working, can't see certificate, payment issue, stripe issue, twice checkout | → Create Zoho Desk ticket (High Priority) |
| **Sales Emails** | SIA course price, CSCS Green Card, SIA Test, Personal License, APLH course | → Forward to sales@hurak.com + Create lead |
| **Mixed Emails** | Contains both issue AND sales keywords | → Forward to it@hurak.com for manual decision |
| **Internal Emails** | From collaborak.com domain | → Ignored (not saved) |

## 📊 Current Statistics

- **Email Classification**: 100% accurate keyword detection
- **Zoho Integration**: Full OAuth2 with automatic token refresh
- **Lead Management**: Complete timeline tracking with unique IDs
- **Automated Reporting**: Daily metrics delivered to IT team
- **System Reliability**: Comprehensive error handling and logging

## 🔧 Setup & Installation

### 📋 Prerequisites

Before starting the installation, ensure you have the following installed:

- **PHP 8.2+** with extensions: `curl`, `openssl`, `pdo`, `mbstring`, `xml`, `zip`
- **Composer** (latest version)
- **Node.js 18+** and **npm**
- **MySQL 8.0+** or **MariaDB 10.5+**
- **Git**

### 🚀 Quick Installation

```bash
# 1. Clone the repository
git clone https://github.com/usman766/hurak-laravel-test
cd hurak-laravel-test

# 2. Install PHP dependencies
composer install

# 3. Install Node.js dependencies
npm install

# 4. Copy environment file
cp .env.example .env

# 5. Generate application key
php artisan key:generate

# 6. Configure your .env file with database and email settings

# 7. Run database migrations
php artisan migrate

# 8. Seed initial data
php artisan db:seed

# 9. Build frontend assets
npm run build

# 10. Start development server
php artisan serve
```

### ⚙️ Environment Configuration

Edit your `.env` file with these essential settings:

```env
# Database
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=hurak_email_system
DB_USERNAME=your_db_user
DB_PASSWORD=your_db_password

# IMAP Email Settings
IMAP_HOST=imap.gmail.com
IMAP_PORT=993
IMAP_USERNAME=your-email@gmail.com
IMAP_PASSWORD=your-app-password
IMAP_AUTHENTICATION=password

# Zoho Desk Settings
ZOHO_CLIENT_ID=your-zoho-client-id
ZOHO_CLIENT_SECRET=your-zoho-client-secret
ZOHO_ORG_ID=your-zoho-org-id
```

### 🔧 Zoho Desk Setup

1. **Create Zoho Developer Account**
   - Go to [Zoho Developer Console](https://api-console.zoho.com/)
   - Create a new client
   - Set redirect URI: `https://your-domain.com/zoho/oauth/callback`
   - Note down Client ID and Client Secret

2. **Configure Zoho Desk**
   - Log into your Zoho Desk account
   - Note your Organization ID from the URL
   - Ensure you have admin access to create tickets

3. **Connect Zoho Account**
   - Visit: `https://your-domain.com/zoho/oauth`
   - Click "Connect to Zoho Desk"
   - Authorize the application
   - Verify connection status

### 📧 Email Configuration

#### Gmail App Password Setup

1. Enable 2-Factor Authentication on your Gmail account
2. Generate an App Password:
   - Go to Google Account settings
   - Security → 2-Step Verification → App passwords
   - Generate password for "Mail"
3. Use this password in your `.env` file

#### Test Email Processing

```bash
# Test IMAP connection
php artisan emails:process
```

Expected output: "No new emails found" (if no new emails) or processing results.

### 🚀 Production Deployment

```bash
# Optimize for production
composer install --no-dev --optimize-autoloader
php artisan config:cache
php artisan route:cache
php artisan view:cache
npm run build

# Set proper permissions
chmod -R 775 storage bootstrap/cache
chown -R www-data:www-data storage bootstrap/cache
```

### ⏰ Cron Jobs Setup

Add to your crontab for automated processing:

```bash
# Process emails every 5 minutes
*/5 * * * * cd /path/to/hurak-laravel-test && php artisan emails:process >> /dev/null 2>&1

# Generate daily reports at 9 AM
0 9 * * * cd /path/to/hurak-laravel-test && php artisan report:daily --today >> /dev/null 2>&1
```

### 🔍 Verification

```bash
# Test email processing
php artisan emails:process

# Test Zoho connection (in tinker)
php artisan tinker
$zohoService = app(\App\Services\ZohoDeskService::class);
$tickets = $zohoService->getTickets();
echo "Connected successfully!";

# Test daily reports
php artisan report:daily --today
```

### 🛠 Troubleshooting

- **IMAP Connection Failed**: Verify Gmail app password and IMAP settings
- **Zoho Authentication Issues**: Check Client ID, Secret, and redirect URI
- **Database Issues**: Verify database credentials and service status
- **Permission Issues**: Set proper file permissions for storage directory

Check logs: `tail -f storage/logs/laravel.log`

## 🛠 Production Commands

```bash
# Process emails manually
php artisan emails:process

# Generate daily reports
php artisan report:daily --today

# View all available commands
php artisan list
```

## 📁 Project Structure & Folder Explanations

### 📂 **app/** - Main Application Code

#### **app/Console/Commands/** - Artisan Commands
- `GenerateDailyReport.php` - Generates daily email processing reports
- `ProcessEmails.php` - Processes emails from IMAP server

#### **app/Contracts/** - Service Interfaces
- `EmailProcessingServiceInterface.php` - Interface for email processing service
- `ImapEmailServiceInterface.php` - Interface for IMAP email service
- `ZohoDeskServiceInterface.php` - Interface for Zoho Desk API service

#### **app/DTOs/** - Data Transfer Objects
- `ClassificationResult.php` - Contains email classification results (type, action, keywords)
- `EmailData.php` - Structured email data (from, subject, body, etc.)
- `ProcessingResult.php` - Contains batch processing results (processed, errors, etc.)

#### **app/Exceptions/** - Custom Exception Classes
- `EmailProcessingException.php` - Custom exception for email processing errors
- `ZohoDeskException.php` - Custom exception for Zoho Desk API errors

#### **app/Http/Controllers/** - Web Controllers
- `Auth/` - Authentication controllers (login, register, password reset)
- `EmailController.php` - Handles email listing and management
- `LeadController.php` - Manages sales leads and timeline
- `ZohoDeskController.php` - Zoho Desk ticket management
- `ZohoOauthController.php` - Zoho OAuth authentication flow

#### **app/Http/Middleware/** - Request Middleware
- `EnsureEmailIsVerified.php` - Ensures user email is verified

#### **app/Http/Requests/** - Form Request Validation
- `AddNoteRequest.php` - Validates lead note creation
- `Auth/LoginRequest.php` - Validates login form
- `EmailFilterRequest.php` - Validates email filtering
- `UpdateEmailStatusRequest.php` - Validates email status updates
- `UpdateLeadRequest.php` - Validates lead updates
- `UpdateLeadStatusRequest.php` - Validates lead status changes

#### **app/Http/Resources/** - API Resources
- `EmailResource.php` - Formats email data for API responses
- `LeadResource.php` - Formats lead data for API responses
- `LeadTimelineResource.php` - Formats lead timeline for API responses

#### **app/Models/** - Eloquent Models
- `DailyReport.php` - Daily processing reports model
- `Email.php` - Email messages model
- `Lead.php` - Sales leads model
- `LeadTimeline.php` - Lead interaction timeline model
- `User.php` - User authentication model
- `ZohoOauthToken.php` - Zoho OAuth tokens storage model

#### **app/Providers/** - Service Providers
- `AppServiceProvider.php` - Main application service provider

#### **app/Repositories/** - Data Access Layer
- `EmailRepository.php` - Email data access methods
- `LeadRepository.php` - Lead data access methods

#### **app/Services/** - Business Logic Services
- `EmailClassification/EmailClassifier.php` - Email content classification engine
- `EmailForwardingService.php` - Handles email forwarding to departments
- `EmailProcessingService.php` - Main email processing orchestration
- `Http/RobustHttpClient.php` - Robust HTTP client with retry logic
- `ImapEmailService.php` - IMAP email fetching and parsing
- `LeadService.php` - Lead management business logic
- `ZohoDeskService.php` - Zoho Desk API integration

### 📂 **bootstrap/** - Application Bootstrap
- `app.php` - Application configuration and service registration
- `providers.php` - Service providers registration

### 📂 **config/** - Configuration Files
- `app.php` - Application configuration
- `auth.php` - Authentication configuration
- `cache.php` - Cache configuration
- `cors.php` - CORS settings
- `database.php` - Database configuration
- `filesystems.php` - File storage configuration
- `imap.php` - IMAP email server configuration
- `logging.php` - Logging configuration
- `mail.php` - Mail configuration
- `queue.php` - Queue configuration
- `sanctum.php` - API authentication
- `services.php` - External services configuration
- `session.php` - Session configuration

### 📂 **database/** - Database Files
- `factories/` - Model factories for testing
- `migrations/` - Database schema migrations
- `seeders/` - Database seeding data

### 📂 **resources/** - Frontend Resources
- `css/app.css` - Main CSS file
- `js/` - Vue.js frontend application
  - `app.js` - Main Vue application entry
  - `App.vue` - Root Vue component
  - `components/` - Reusable Vue components
  - `services/api.js` - API service for frontend
  - `stores/` - Pinia state management
  - `views/` - Vue page components
- `views/` - Blade templates

### 📂 **routes/** - Application Routes
- `api.php` - API routes
- `auth.php` - Authentication routes
- `console.php` - Console command routes
- `web.php` - Web application routes

### 📂 **storage/** - File Storage
- `app/` - Application file storage
- `framework/` - Framework cache and sessions
- `logs/` - Application log files

### 📂 **tests/** - Test Files
- `Feature/` - Feature tests
- `Unit/` - Unit tests

## 📁 System Architecture

```
├── Email Processing (IMAP) → Classification Engine
├── Issue Emails → Zoho Desk API → High Priority Tickets
├── Sales Emails → Email Forwarding + Lead Creation
├── Mixed Emails → Manual Review Queue
├── Daily Reports → Automated Email Delivery
└── Web Interface → Vue.js SPA for monitoring
```

## 🔒 Security Features

- OAuth2 secure authentication with Zoho Desk
- Database-stored encrypted tokens
- Automatic token refresh handling
- Comprehensive audit logging
- Environment-based configuration

## 📈 Monitoring & Maintenance

- Real-time processing logs in `storage/logs/laravel.log`
- Daily automated reports with key metrics
- Web interface for system status monitoring
- Failed operation alerts and error tracking

---

**Built with Laravel 12, Vue.js 3, and modern PHP practices for maximum reliability and performance.** 