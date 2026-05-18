# RMU Digital Grading & Records Management System

A complete web-based academic grading and records management system for **Regional Maritime University (RMU)**, built with PHP 8+, MySQL, and Bootstrap 5.

---

## 🗂 Project Structure

```
rmu-grading-system/
│
├── config/
│   ├── db.php              # PDO database connection + constants
│   ├── functions.php       # Auth, grading logic, flash messages, helpers
│   └── layout.php          # Shared renderHeader(), renderNav(), renderFooter()
│
├── assets/
│   ├── css/style.css       # Full custom stylesheet (Bootstrap extended)
│   └── js/main.js          # Live grade preview, confirm dialogs, alerts
│
├── auth/
│   ├── login.php           # Secure login (session + password_verify)
│   ├── register.php        # Admin-only user registration (students & lecturers only)
│   └── logout.php          # Session destroy + redirect
│
├── student/
│   ├── dashboard.php       # GPA summary, recent approved results
│   ├── results.php         # Full approved results with GPA ring + filters
│   ├── transcript.php      # Cumulative transcript grouped by semester
│   └── print_result.php    # Print-friendly result slip (no sidebar)
│
├── lecturer/
│   ├── dashboard.php       # Upload stats, recent activity, course overview
│   ├── upload_grade.php    # Grade entry form with live preview
│   ├── edit_grade.php      # Edit pending grades (locked after approval)
│   └── view_grades.php     # All uploaded grades with filters
│
├── admin/
│   ├── dashboard.php       # System-wide stats, quick actions
│   ├── approve_results.php # Review, approve, or reject pending grades
│   ├── manage_users.php    # Search, list, delete users
│   ├── manage_courses.php  # Add / remove courses
│   └── reports.php         # Grade distribution, course analytics
│
├── includes/
│   ├── header.php          # Standalone HTML head (for print pages)
│   ├── footer.php          # Closing scripts
│   └── grade_table_partial.php  # Reusable grade table component
│
├── uploads/                # File uploads directory (secured via .htaccess)
├── .htaccess               # Apache security rules
├── index.php               # Entry point — redirects by role
├── rmu_grading.sql         # Full database schema + seed data
├── tools_gen_password.php  # Dev tool: generate bcrypt hashes (delete in prod)
└── README.md               # This file
```

---

## ⚙️ Installation (XAMPP/WAMP)

### Step 1 — Copy files
Place the `rmu-grading-system/` folder inside your web server root:
- **XAMPP:** `C:/xampp/htdocs/`
- **WAMP:**  `C:/wamp64/www/`

### Step 2 — Create the database
1. Start Apache and MySQL in XAMPP/WAMP Control Panel
2. Open **phpMyAdmin** → `http://localhost/phpmyadmin`
3. Click **Import** → choose `rmu_grading.sql` → click **Go**

### Step 3 — Configure database connection
Open `config/db.php` and update if needed:
```php
define('DB_HOST', 'localhost');
define('DB_NAME', 'rmu_grading');
define('DB_USER', 'root');
define('DB_PASS', '');          // Set your MySQL password here
define('BASE_URL', 'http://localhost/rmu-grading-system');
```

### Step 4 — Open the system
Navigate to: `http://localhost/rmu-grading-system`

---

## � Login Access

The system has **two separate login portals** for security:

### **Public Login Portal** 
- **URL:** `http://localhost/rmu-grading-system/auth/login.php`
- **Access:** Students & Lecturers only
- **Features:** Create account (student/lecturer), sign in, password recovery
- **Visible to:** Everyone

### **Admin Login Portal** (Restricted)
- **URL:** `http://localhost/rmu-grading-system/admin/admin-login.php`
- **Access:** Administrator only
- **Features:** Admin sign in only (no registration)
- **Visible to:** Only the registered admin
- **Security:** Only admin credentials accepted; all other attempts rejected

> **Why separate portals?** This design prevents unauthorized admin access while keeping student/lecturer registration open and user-friendly.

---

## 👤 Demo Accounts (from seed data)

| Role     | Email                  | Password      | Login URL |
|----------|------------------------|---------------|-----------|
| Admin    | admin@rmu.edu.gh       | Admin@1234    | `/admin/admin-login.php` |
| Lecturer | lecturer1@rmu.edu.gh   | Lecturer@1234 | `/auth/login.php` |
| Lecturer | lecturer2@rmu.edu.gh   | Lecturer@1234 | `/auth/login.php` |
| Student  | student1@rmu.edu.gh    | Student@1234  | `/auth/login.php` |
| Student  | student2@rmu.edu.gh    | Student@1234  | `/auth/login.php` |
| Student  | student3@rmu.edu.gh    | Student@1234  | `/auth/login.php` |

> ⚠️ Change all passwords immediately after first login in production.

---

## 📊 Grading Scale

| Score    | Grade | GPA Points |
|----------|-------|------------|
| 80 – 100 | A     | 4.0        |
| 70 – 79  | B     | 3.0        |
| 60 – 69  | C     | 2.0        |
| 50 – 59  | D     | 1.0        |
| 0 – 49   | F     | 0.0       re
---

## 👥 Admin Comprehensive User Management (NEW)

**Feature Prompt:**
> **Administrators now have complete visibility and control over all lecturer and student profiles. The system provides comprehensive analytics and actionable insights at a glance.**

### Lecturer Profiles
From **Admin Dashboard → Manage Users → View Lecturer Profile**, admins can see:
- **Personal Info:** Name, email, registration date
- **Activity Statistics:**
  - Total courses taught
  - Total grades uploaded
  - Breakdown: Pending, Approved, Rejected grades
- **Courses Taught Table:**
  - Course code and name
  - Number of students taught per course
  - Average score by course
- **Recent Activity Log:**
  - Latest 10 grade uploads with timestamps
  - Grade status tracking (pending/approved/rejected)

**Use Cases:**
- Monitor lecturer workload and productivity
- Review grade upload patterns
- Identify courses with performance trends
- Track approval status of grade submissions

### Student Profiles
From **Admin Dashboard → Manage Users → View Student Profile**, admins can see:
- **Personal Info:** Name, email, enrollment date
- **Academic Statistics:**
  - Total courses enrolled
  - Total grades received
  - Overall GPA calculation
  - Grade breakdown: Approved, Pending, Rejected
- **Semester-by-Semester Transcript:**
  - GPA per semester
  - Individual course grades, scores, and GPA points
  - Lecturer names for each course
  - Grade status indicators
- **Comprehensive Progress Tracking:**
  - Visual GPA trends across semesters
  - Course performance by lecturer

**Use Cases:**
- Monitor student academic progress
- Identify struggling students early
- Track grade approval workflows
- Verify transcript accuracy
- Support student inquiries with detailed history

### Quick Navigation
- Click the **eye icon** (👁️) in the Manage Users table next to any lecturer or student name to view their detailed profile
- Filter by role (Lecturer / Student) to quickly find specific users

---

## 🔄 System Workflow

## 🔄 System Workflow

```
Lecturer logs in
    ↓
Uploads student score (0–100)
    ↓
System auto-calculates Grade + GPA points
    ↓
Grade saved as "Pending"
    ↓
Admin reviews → Approves or Rejects
    ↓
If Approved → Student can view result + GPA
    ↓
Student prints result slip / views transcript
```

---

## 🔐 Security Features

- **Separated Admin Portal:** Admin login restricted to dedicated `/admin/admin-login.php` page (hidden from public registration)
- **Single Admin Enforcement:** Only one admin account allowed. No new admin accounts can be created through registration — prevents unauthorized admin escalation
- Passwords hashed with `password_hash()` (bcrypt, cost 12)
- All DB queries use **PDO prepared statements** (SQL injection prevention)
- CSRF tokens on every POST form
- Role-based access control (`requireLogin('role')`)
- Session regeneration on login
- `.htaccess` blocks direct access to `config/` and `uploads/`
- Security headers: X-Frame-Options, X-Content-Type-Options, X-XSS-Protection

### Admin Account Protection
The system enforces a **single-admin model** with restricted access:
- Only one admin account can exist in the system (initially set in database seed)
- Admin login page: `/admin/admin-login.php` (separate from public login)
- Public registration form only allows **Student** and **Lecturer** roles
- Any attempt to create an admin account is explicitly rejected
- Admin portal only accepts admin role credentials (generic error for non-admin attempts)
- **To change the admin:** Manually update the `users` table in the database (requires database access, not web interface)
- **Current Admin:** The account with email `admin@rmu.edu.gh` holds all administrative privileges

---

## 🚀 Future Upgrades

- [ ] Excel bulk grade upload (PhpSpreadsheet)
- [ ] PDF transcript generation (DOMPDF)
- [ ] Email notifications (PHPMailer)
- [ ] SMS alerts (Twilio / Hubtel)
- [ ] Audit logs (who approved what, when)
- [ ] Mobile app (React Native / Flutter)
- [ ] Analytics dashboard with charts (Chart.js)
- [ ] Password reset via email

---

## 🛠 Tech Stack

| Layer      | Technology                        |
|------------|-----------------------------------|
| Backend    | PHP 8+                            |
| Database   | MySQL 8 (InnoDB)                  |
| Frontend   | HTML5, CSS3, Bootstrap 5.3        |
| Icons      | Bootstrap Icons 1.11              |
| Fonts      | DM Sans, DM Mono (Google Fonts)   |
| Server     | Apache (XAMPP / WAMP)             |

---

## 📞 Support
Contact the RMU ICT Department or the Academic Registrar's Office.
