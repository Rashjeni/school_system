# Hindu College Colombo - School Management System

Welcome to the School Management System documentation. This system is designed to manage student records, teacher assignments, academic administration, and staff management.

## Features

### User Roles
- **Admin**: Full system access, user management, and configuration
- **Principal**: Oversight of academic operations and staff management
- **Section Head**: Management of assigned sections and teachers
- **Teacher**: Student management, grading, and class administration
- **Student**: Academic record access and profile management

### Core Functionality

#### Student Management
- Student registration and enrollment
- Academic record management
- Grade promotion system
- Student leaving/withdrawal tracking

#### Teacher Management
- Teacher registration with detailed profiles
- Class assignment and supervision
- Grade request management
- Professional qualification tracking

#### Academic Administration
- Grade and stream management
- Dynamic class selection
- Grade assignment to teachers

#### Staff Management
- Principal management
- Section head management
- Role-based access control

## Getting Started

### Prerequisites
- XAMPP (Apache + MySQL/MariaDB + PHP)
- Web browser
- PHP 7.4 or higher
- MySQL 5.7 or higher

### Installation

1. **Extract/Clone the project** to `C:\xampp\htdocs\school_system\`
2. **Import the database**:
   - Open phpMyAdmin at `http://localhost/phpmyadmin`
   - Create a new database named `school_system`
   - Import `database/school_system.sql`
3. **Configure database connection** in `config/db.php` if needed
4. **Start XAMPP** and ensure Apache and MySQL are running
5. **Access the application** at `http://localhost/school_system/`

### Default Login
- **Username**: `admin`
- **Password**: `admin123`

> ⚠️ **Important**: Change the default password immediately after first login!

## System Architecture

The application follows the **MVC (Model-View-Controller)** pattern with:
- **Backend**: PHP with MySQLi
- **Database**: MySQL/MariaDB
- **Frontend**: HTML5, CSS3, JavaScript
- **Authentication**: Session-based with password hashing

### Directory Structure

```
school_system/
├── admin/              # Admin panel pages
├── ajax/               # AJAX endpoints
├── assets/             # CSS and JavaScript files
├── config/             # Database configuration
├── database/           # SQL schema
├── principal/          # Principal dashboard
├── section_head/       # Section head pages
├── student/            # Student portal
├── teacher/            # Teacher dashboard
├── docs/               # Documentation
├── index.php           # Landing page
├── login.php           # Authentication
└── logout.php          # Session termination
```

## Database Schema

### Key Tables
- **users**: Login credentials and roles
- **students**: Student records
- **teachers**: Teacher profiles and qualifications
- **grades**: Grade levels (1-13)
- **classes**: Class organization
- **teacher_grade**: Teacher-grade assignments
- **student_history**: Academic progression tracking

### Teacher Details
Teachers can now store comprehensive information:
- Date of Birth
- Permanent Address
- Date of First Appointment
- Appointed Subject
- Teacher Grade
- Education Qualifications
- Professional Qualifications
- Medium (Language: Sinhala, Tamil, English)
- Mobile Number

## Security Features

- Password hashing using PHP's `password_hash()`
- Input sanitization with `mysqli_real_escape_string()`
- Session-based authentication
- Role-based access control (RBAC)
- SQL injection prevention

## Support

For issues or feature requests, please contact the system administrator.

---

**Last Updated**: January 2026
**Version**: 1.0
