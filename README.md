# Car & Motorcycle Wash Management System

A complete web-based management system for car and motorcycle wash services built with PHP, MySQL, and modern web technologies.

## Features

### Core Features
- **Authentication**: Secure admin login with session management
- **Dashboard**: Real-time dashboard with statistics and charts
- **Vehicle Management**: Add, edit, track vehicle wash status
- **Appointment Booking**: Customer appointment system with calendar
- **QR Code Tracking**: Generate QR codes for vehicle status tracking
- **Loyalty Program**: Points system for repeat customers
- **History & Reports**: Comprehensive reporting and export features
- **SMS Integration**: Automated SMS notifications
- **Notifications**: Real-time admin notifications

### Technical Features
- **MVC Architecture**: Clean, maintainable code structure
- **PDO Database**: Secure database operations with prepared statements
- **AJAX Operations**: Real-time updates without page reload
- **Responsive Design**: Mobile and desktop optimized
- **Glassmorphism UI**: Modern, beautiful interface
- **Chart.js Integration**: Interactive data visualization

## Installation Instructions

### Prerequisites
- XAMPP (or any web server with PHP 8+ and MySQL)
- Web browser with JavaScript enabled
- Internet connection for CDN resources

### Step 1: Download and Setup
1. Download or clone this project to your XAMPP htdocs folder:
   ```
   c:/xampp/htdocs/Carwash System/
   ```

2. Start XAMPP and ensure Apache and MySQL are running.

### Step 2: Database Setup
1. Open phpMyAdmin (http://localhost/phpmyadmin)
2. Create a new database named `carwash_db`
3. Import the `database.sql` file:
   - Go to the Import tab
   - Select the `database.sql` file from your project folder
   - Click Go

### Step 3: Configuration
1. Open `config.php` and verify the database settings:
   ```php
   define('DB_HOST', 'localhost');
   define('DB_NAME', 'carwash_db');
   define('DB_USER', 'root');
   define('DB_PASS', '');
   ```

2. For SMS functionality, configure Twilio settings in `config.php`:
   ```php
   define('SMS_ENABLED', true);
   define('TWILIO_SID', 'your_twilio_sid');
   define('TWILIO_TOKEN', 'your_twilio_token');
   define('TWILIO_FROM', '+1234567890');
   ```

### Step 4: Access the Application
1. Open your web browser
2. Navigate to: `http://localhost/Carwash%20System/`
3. Login with default credentials:
   - **Username**: admin
   - **Password**: password

### Step 5: Initial Setup (Optional)
1. Change the default admin password after first login
2. Configure service packages in the database
3. Set up email settings for notifications
4. Configure SMS API credentials

## Project Structure

```
Carwash System/
├── app/
│   ├── controllers/     # Controller classes
│   ├── models/         # Model classes
│   └── views/          # View templates
├── ajax/               # AJAX endpoints
├── includes/           # Helper classes
├── public/             # Public assets
│   └── assets/
│       ├── css/
│       ├── js/
│       └── images/
├── config.php          # Configuration file
├── database.sql        # Database schema
├── login.php           # Login page
├── dashboard.php       # Main dashboard
├── vehicles.php        # Vehicle management
├── appointments.php    # Appointment management
├── loyalty.php         # Loyalty program
├── history.php         # History & reports
├── qr.php             # QR code scanner
└── README.md          # This file
```

## Usage Guide

### Managing Vehicles
1. Go to Vehicles section
2. Click "Add Vehicle" to register new vehicles
3. Update status as work progresses
4. Print QR codes for customer tracking

### Appointment System
1. Customers can book appointments via public booking page
2. Admin can approve/reject appointments
3. Calendar view for scheduling overview

### Loyalty Program
1. Points are automatically awarded for completed services
2. View member rankings and history
3. Redeem points for discounts

### QR Code Tracking
1. Generate QR codes for each vehicle
2. Customers can scan to track wash status
3. Public tracking page available

## API Endpoints

### AJAX Endpoints
- `ajax/dashboard.php` - Dashboard data
- `ajax/vehicles.php` - Vehicle operations
- `ajax/appointments.php` - Appointment operations
- `ajax/loyalty.php` - Loyalty operations
- `ajax/sms.php` - SMS operations

### Public Endpoints
- `book.php` - Public appointment booking
- `track.php` - Public vehicle tracking

## Security Features

- **Prepared Statements**: All database queries use PDO prepared statements
- **Input Sanitization**: All user inputs are sanitized
- **Session Management**: Secure session handling with timeouts
- **CSRF Protection**: Form tokens for security
- **Password Hashing**: Bcrypt password hashing
- **Access Control**: Role-based access control

## Technologies Used

### Backend
- **PHP 8+**: Server-side scripting
- **MySQL**: Database management
- **PDO**: Database abstraction layer

### Frontend
- **Tailwind CSS**: Utility-first CSS framework
- **Alpine.js**: Lightweight JavaScript framework
- **Chart.js**: Data visualization
- **SweetAlert2**: Beautiful alert dialogs
- **FontAwesome**: Icon library

### Libraries
- **jsQR**: QR code scanning
- **FullCalendar**: Calendar component
- **DataTables**: Table management

## Browser Support

- Chrome 70+
- Firefox 65+
- Safari 12+
- Edge 79+

## Troubleshooting

### Common Issues

1. **Database Connection Error**
   - Check if MySQL is running
   - Verify database credentials in config.php
   - Ensure database exists

2. **Permission Errors**
   - Check file permissions on htdocs folder
   - Ensure PHP has write access to necessary directories

3. **SMS Not Working**
   - Check Twilio credentials
   - Verify account balance
   - Check phone number format

4. **QR Code Not Generating**
   - Check internet connection for Google Charts API
   - Verify file permissions for QR storage

### Debug Mode
Set `ini_set('display_errors', true);` in config.php for development.

## Contributing

1. Fork the repository
2. Create a feature branch
3. Make your changes
4. Test thoroughly
5. Submit a pull request

## License

This project is open source and available under the MIT License.

## Support

For support or questions, please check the documentation or create an issue in the repository.

---

**Note**: This is a production-ready system optimized for XAMPP localhost. For production deployment, additional security measures and optimizations may be required.
