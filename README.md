# PHP Contact Form Application

A modern, secure PHP contact form application built for learning and practicing PHP fundamentals. This project demonstrates essential PHP concepts including form handling, security best practices, email integration, and modern development patterns.

## 🚀 Features

- **Secure Form Processing** - CSRF protection, input validation, and output escaping
- **Email Notifications** - SMTP integration using Symfony Mailer
- **Data Persistence** - JSON-based logging system for message storage
- **User Experience** - Flash messages, form repopulation, and live character counting
- **Modern PHP** - Composer integration, environment configuration, and strict typing
- **Responsive Design** - Clean, modern UI with CSS styling

## 📋 Requirements

- PHP 8.0 or higher
- Composer (for dependency management)
- SMTP email service (Gmail, Mailtrap, etc.)

## 🛠️ Installation

1. **Clone or download the project**

   ```bash
   git clone <your-repo-url>
   cd php-contact
   ```

2. **Install dependencies**

   ```bash
   composer install
   ```

3. **Configure environment variables**

   ```bash
   cp .env.example .env
   # Edit .env with your email settings
   ```

4. **Set up email configuration**
   Edit the `.env` file with your SMTP credentials:

   ```env
   MAILER_DSN=smtp://username:password@smtp.gmail.com:587
   TO_EMAIL=your-email@example.com
   FROM_EMAIL=no-reply@yourdomain.com
   ```

5. **Start the development server**

   ```bash
   php -S localhost:8000 -t public
   ```

6. **Visit the application**
   Open your browser and go to `http://localhost:8000`

## 📁 Project Structure

```
php-contact/
├── public/                 # Web-accessible files
│   ├── index.php          # Main contact form page
│   ├── handle.php         # Form processing logic
│   └── assets/            # Static assets
│       ├── styles.css     # CSS styling
│       └── app.js         # JavaScript functionality
├── storage/               # Data storage
│   └── contact.log        # JSON log of submitted messages
├── vendor/                # Composer dependencies
├── .env                   # Environment configuration
├── composer.json          # PHP dependencies
└── README.md             # This file
```

## 🔧 Technical Implementation

### Security Features

#### CSRF Protection

```php
// Generate CSRF token
if (empty($_SESSION['csrf'])) {
    $_SESSION['csrf'] = bin2hex(random_bytes(16));
}

// Validate CSRF token
if (!hash_equals($_SESSION['csrf'] ?? '', $csrf)) {
    $errors[] = 'Invalid form token. Please refresh and try again.';
}
```

#### Input Validation

```php
// Name validation
if (mb_strlen($name) < 2) {
    $errors[] = 'Name must be at least 2 characters long';
} elseif (mb_strlen($name) > 50) {
    $errors[] = 'Name must be less than 50 characters';
}

// Email validation
if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    $errors[] = 'Email is not valid';
}

// Message validation
if (mb_strlen($message) < 10) {
    $errors[] = 'Message must be at least 10 characters long';
}
```

#### Output Escaping

```php
function h(string $v): string {
    return htmlspecialchars($v, ENT_QUOTES, 'UTF-8');
}
```

### Form Processing Flow

1. **Form Display** (`index.php`)

   - Generates CSRF token
   - Displays form with validation errors (if any)
   - Repopulates form fields with previous input

2. **Form Submission** (`handle.php`)

   - Validates CSRF token
   - Sanitizes and validates input data
   - Saves message to JSON log file
   - Sends email notification
   - Redirects with success/error message

3. **Post-Redirect-Get Pattern**
   - Prevents form resubmission on page refresh
   - Uses session flash messages for one-time notifications

### Email Integration

The application uses Symfony Mailer for reliable email delivery:

```php
use Symfony\Component\Mailer\Transport;
use Symfony\Component\Mailer\Mailer;
use Symfony\Component\Mime\Email;
use Symfony\Component\Mime\Address;

$transport = Transport::fromDsn($dsn);
$mailer = new Mailer($transport);

$email = (new Email())
    ->from(new Address($from, 'Website Contact'))
    ->to(new Address($to, 'Site Owner'))
    ->replyTo(new Address($cleanEmail, $cleanName))
    ->subject($subject)
    ->text("From: {$cleanName} <{$cleanEmail}>\n\n{$message}")
    ->html($htmlContent);
```

### Data Persistence

Messages are stored in JSON format in `storage/contact.log`:

```json
{
  "name": "John Doe",
  "email": "john@example.com",
  "message": "Hello world!",
  "at": "2024-01-15T10:30:00+00:00"
}
```

## 🎨 User Interface

### Form Features

- **Live Character Counter** - JavaScript-powered character counting for message field
- **Form Validation** - Client-side and server-side validation
- **Responsive Design** - Mobile-friendly layout
- **Accessibility** - Proper labels and semantic HTML

### Flash Messages

- **Success Messages** - Green notification for successful submissions
- **Error Messages** - Red notification for validation errors
- **Form Repopulation** - Previous input is restored on validation errors

## 🔍 Development Features

### Log Viewer

Access submitted messages for testing by adding `?view_log=1` to the URL:

```
http://localhost:8000/?view_log=1
```

### Environment Configuration

The application uses environment variables for configuration:

- `MAILER_DSN` - SMTP connection string
- `TO_EMAIL` - Recipient email address
- `FROM_EMAIL` - Sender email address

## 🚀 Learning Objectives

This project demonstrates essential PHP concepts:

### Core PHP

- **Form Handling** - GET/POST requests, form processing
- **Session Management** - CSRF tokens, flash messages
- **File I/O** - Reading/writing files, JSON handling
- **Error Handling** - Try-catch blocks, graceful failures
- **String Functions** - Validation, sanitization, escaping

### Security

- **CSRF Protection** - Preventing cross-site request forgery
- **Input Validation** - Server-side data validation
- **Output Escaping** - Preventing XSS attacks
- **Type Safety** - Strict typing for better code quality

### Modern PHP

- **Composer** - Dependency management
- **Namespaces** - Organizing code with namespaces
- **Environment Variables** - Configuration management
- **External Libraries** - Using third-party packages

### Web Development

- **HTTP Methods** - GET vs POST requests
- **Headers** - Cache control, redirects
- **MIME Types** - Email content types
- **Character Encoding** - UTF-8 support

## 🧪 Testing

### Manual Testing

1. **Form Validation**

   - Submit empty form
   - Submit with invalid email
   - Submit with short message
   - Submit with valid data

2. **Security Testing**

   - Try submitting without CSRF token
   - Test XSS prevention with script tags
   - Verify email sanitization

3. **Email Testing**
   - Check email delivery
   - Verify email content formatting
   - Test reply-to functionality

### Log Verification

Check `storage/contact.log` for submitted messages:

```bash
tail -f storage/contact.log
```

## 🔧 Configuration Options

### SMTP Providers

#### Gmail

```env
MAILER_DSN=smtp://username:password@smtp.gmail.com:587
```

#### Mailtrap (Testing)

```env
MAILER_DSN=smtp://username:password@sandbox.smtp.mailtrap.io:2525
```

#### Custom SMTP

```env
MAILER_DSN=smtp://username:password@smtp.yourprovider.com:587
```

## 🚨 Troubleshooting

### Common Issues

1. **"Address already in use" error**

   ```bash
   pkill -f "php -S localhost:8000"
   php -S localhost:8000 -t public
   ```

2. **Email not sending**

   - Check SMTP credentials in `.env`
   - Verify SMTP server settings
   - Check firewall/network restrictions

3. **Permission errors**

   ```bash
   chmod 755 storage/
   chmod 644 storage/contact.log
   ```

4. **Composer issues**
   ```bash
   composer install --no-dev
   composer dump-autoload
   ```

## 📚 Next Steps

### Potential Enhancements

- **Database Integration** - Replace file logging with database storage
- **User Authentication** - Add login/logout functionality
- **File Uploads** - Support for file attachments
- **API Endpoints** - JSON API for form submission
- **Unit Testing** - PHPUnit test suite
- **Docker Support** - Containerized deployment
- **Admin Panel** - Message management interface

### Learning Resources

- [PHP Manual](https://www.php.net/manual/)
- [Symfony Mailer Documentation](https://symfony.com/doc/current/mailer.html)
- [Composer Documentation](https://getcomposer.org/doc/)
- [OWASP PHP Security](https://owasp.org/www-project-php-security/)

## 📄 License

This project is open source and available under the [MIT License](LICENSE).

## 🤝 Contributing

Contributions are welcome! Please feel free to submit a Pull Request.

## 📞 Support

If you have any questions or need help with this project, please open an issue or contact the maintainer.

---

**Happy Coding!** 🎉
