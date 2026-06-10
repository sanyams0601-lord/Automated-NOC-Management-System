# NOC Website - Assignment Submission Tracking System

A beautiful PHP-based web application for tracking student assignment submissions with real-time updates for teachers and HOD (Head of Department).

## Features

- **Dual Login System**: Separate login for subject teachers and HOD mam
- **Department Management**: Support for DA (Data Analytics) and SMAD (Smart Mobile Application Development) departments
- **Assignment Tracking**: Teachers can mark assignments as:
  - ✅ **Yes** - Submitted on time
  - ⏰ **Late** - Submitted late
  - ❌ **No** - Not submitted
- **Live Updates**: HOD can view real-time updates from all teachers
- **Beautiful UI**: Modern, responsive design with Bootstrap 5
- **Real-time Monitoring**: Auto-refresh functionality for live updates

## Installation

### Prerequisites
- PHP 7.4 or higher
- MySQL 5.7 or higher
- Web server (Apache/Nginx)

### Setup Instructions

1. **Clone/Download the project** to your web server directory
2. **Create the database**:
   ```sql
   -- Run the SQL file in your MySQL database
   mysql -u root -p < database/schema.sql
   ```

3. **Configure database connection**:
   - Edit `config/database.php` with your database credentials
   - Update host, username, password as needed

4. **Set up web server**:
   - Point your web server document root to the `noc_website` folder
   - Ensure PHP is enabled

5. **Access the application**:
   - Open your browser and navigate to the application URL
   - You'll be redirected to the login page

## Demo Credentials

### Teachers
- **DA Department**: `teacher_da1` / `password`
- **DA Department**: `teacher_da2` / `password`
- **SMAD Department**: `teacher_smad1` / `password`
- **SMAD Department**: `teacher_smad2` / `password`

### HOD
- **HOD Mam**: `hod_mam` / `password`

## How to Use

### For Teachers
1. Login with teacher credentials
2. Select your department (DA or SMAD)
3. Choose an assignment from the list
4. Mark student submissions as Yes/Late/No
5. Add notes if needed
6. Updates are automatically saved and visible to HOD

### For HOD
1. Login with HOD credentials
2. View department statistics and live updates
3. Monitor all teacher activities in real-time
4. Check recent submissions and status updates
5. View department-wise detailed reports

## File Structure

```
noc_website/
├── assets/
│   └── css/
│       └── style.css          # Custom styles
├── config/
│   └── database.php           # Database configuration
├── database/
│   └── schema.sql             # Database schema and sample data
├── includes/
│   └── auth.php               # Authentication functions
├── index.php                  # Main entry point
├── login.php                  # Login page
├── logout.php                 # Logout handler
├── teacher_dashboard.php      # Teacher dashboard
├── hod_dashboard.php          # HOD dashboard
├── unauthorized.php           # Access denied page
└── README.md                  # This file
```

## Technical Details

- **Backend**: PHP with PDO for database operations
- **Frontend**: Bootstrap 5, Font Awesome icons
- **Database**: MySQL with proper relationships
- **Security**: Password hashing, session management
- **Real-time**: Auto-refresh every 15-30 seconds

## Customization

### Adding New Departments
1. Update the `department` ENUM in database schema
2. Add department cards in dashboard files
3. Update CSS for new department colors

### Adding New Assignment Types
1. Modify the `assignment_submissions` table
2. Update the status options in teacher dashboard
3. Add corresponding CSS classes

### Styling
- Edit `assets/css/style.css` for custom styling
- Bootstrap classes can be modified for different themes
- Color scheme is defined in CSS variables

## Security Notes

- All passwords are hashed using PHP's `password_hash()`
- SQL injection protection with prepared statements
- Session-based authentication
- Input validation and sanitization

## Support

For any issues or questions, please check the code comments or contact the development team.

## License

This project is created for educational purposes. Please ensure proper licensing for production use.
