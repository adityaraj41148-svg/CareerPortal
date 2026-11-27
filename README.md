# Smart Student Career & Internship Management System 🎓🚀

A complete, modern, responsive web application built for college minor project demonstrations and scalable for real-world deployment.

---

## 📌 Technology Stack

- **Frontend:** HTML5, CSS3, Bootstrap 5.3.3, Vanilla JavaScript, Font Awesome 6
- **Backend:** PHP 8.0+ (PDO, Session Authentication, BCRYPT Password Hashing, CSRF Security)
- **Database:** MySQL 5.7+ / MariaDB 10.2+ (`career_portal`)
- **Server Environment:** XAMPP (Apache + MySQL)

---

## 📁 Project Folder Structure

```
career-portal/ (or Project/)
│
├── admin/                        # Admin Control Panel
│   ├── index.php                 # Redirect Guard
│   ├── login.php                 # Admin Login Page
│   ├── logout.php                # Admin Logout Wrapper
│   ├── dashboard.php             # System Metrics & Summary
│   ├── students.php              # Student Management Directory
│   ├── student-view.php          # Student Details View Wrapper
│   ├── internships.php           # Internship CRUD Operations
│   ├── internship-add.php        # Add Internship Wrapper
│   ├── internship-edit.php       # Edit Internship Wrapper
│   ├── internship-delete.php     # Delete Internship Wrapper
│   ├── applications.php          # Application Review & Notification Trigger
│   ├── application-view.php      # Application View Wrapper
│   ├── application-status.php    # Application Status Update Wrapper
│   ├── notifications.php         # System Activity Log
│   └── settings.php              # Admin Profile & Security Settings
│
├── student/                      # Student Portal
│   ├── index.php                 # Redirect Guard
│   ├── dashboard.php             # Student Dashboard & Completion Progress %
│   ├── profile.php               # Student Profile View & Editor
│   ├── profile-edit.php          # Profile Edit Wrapper
│   ├── skills.php                # Technical & Soft Skills Manager
│   ├── resume.php                # PDF Resume Vault (MIME & Extension Security)
│   ├── applications.php          # Application Tracker & Details Modal
│   ├── application-view.php      # Application View Wrapper
│   └── notifications.php         # Real-time Status Alert Inbox
│
├── auth/                         # Authentication Handlers
│   ├── login.php                 # Auth Login Shortcut
│   ├── register.php              # Auth Register Shortcut
│   ├── logout.php                # Auth Logout Shortcut
│   ├── forgot-password.php       # Password Reset Request Page
│   ├── login_process.php         # Login Auth Processor (BCRYPT Check)
│   └── register_process.php      # Student Registration Processor
│
├── includes/                     # Reusable Core Modules
│   ├── db.php                    # PDO Connection & Auto Schema Builder
│   ├── auth.php                  # Authentication Guards & User Functions
│   ├── functions.php             # CSRF Token, Flash Messages, Formatters & Badges
│   ├── header.php                # HTML5 Header & Meta Tags
│   ├── navbar.php                # Main Responsive Navigation Bar
│   ├── student-navbar.php        # Student Navigation Wrapper
│   ├── admin-navbar.php          # Admin Navigation Wrapper
│   ├── footer.php                # Reusable Footer & Scripts
│   └── ai_helper.php             # Future AI-Ready Architecture Module
│
├── assets/                       # Static Design Assets
│   ├── css/
│   │   └── style.css             # Theme Styling (Navy #002147 / Gold #ffb400)
│   ├── js/
│   │   ├── main.js               # Client Interactions Script Alias
│   │   └── script.js             # Client Validation, Password Toggles & File Checks
│   └── images/                   # User Avatars & SVG Graphics
│
├── uploads/                      # Isolated Upload Storage (.htaccess Execution Guard)
│   ├── profiles/                 # Profile Pictures Directory
│   └── resumes/                  # PDF Resume Directory
│
├── index.php                     # Landing Page (Hero, Quick Search, Featured Internships)
├── internships.php               # Public Internship Search & Multi-field Filter
├── internship-details.php        # Role Breakdown & Apply Modal
├── apply.php                     # Application Submission Processor
├── about.php                     # Project Overview & Architecture
├── contact.php                   # Contact Form & Placement Office Information
├── login.php                     # Student Login Interface
├── register.php                  # Student Registration Interface
├── logout.php                    # Session Destroyer
├── database.sql                  # Complete SQL Schema & Seed Data
└── README.md                     # Viva Setup Instructions & Documentation
```

---

## 🔑 Default Credentials for Testing

| Account Role | Email Address | Password |
| :--- | :--- | :--- |
| **Administrator** | `admin@careerportal.com` | `admin123` |
| **Student** | `student@example.com` | `student123` |

---

## ⚙️ XAMPP & Database Setup Instructions

1. **Install XAMPP** (Apache + MySQL) on your local machine.
2. **Place Project in `htdocs`:**
   Copy the project folder to `C:\xampp\htdocs\career-portal` (or `C:\xampp\htdocs\Project`).
3. **Start Apache & MySQL:**
   Open XAMPP Control Panel and click **Start** next to Apache and MySQL.
4. **Create the Database (first-time setup only):**
   - Go to [http://localhost/phpmyadmin](http://localhost/phpmyadmin)
   - Create a database named `career_portal`.
   - For a brand-new database only, import `database.sql` once to create the tables and optional starter records.
   - For an existing installation, do not re-import the schema file. Apply the data-preserving admin panel migration instead:
     ```sh
     mysql -u root -p career_portal < migrations/20261109_admin_panel.sql
     ```
     This adds the internship category and Pending application status and creates the admin activity log without dropping or rewriting existing records.
5. **Open Web Browser:**
   Visit: `http://localhost/Project/` or `http://localhost/career-portal/`

---

## ✅ Viva Demonstration & Testing Checklist

- [x] **Home Page:** Hero banner, quick internship search widget, why choose us highlights, latest active internships grid, live statistics counter, call to action.
- [x] **Student Registration:** Full Name, Email, Phone, College, Course, Semester, City, Password confirmation check, duplicate email prevention, BCRYPT password hashing.
- [x] **Student Login:** Session authentication, remember me cookie support, password show/hide toggle, role-based redirect.
- [x] **Student Dashboard:** Profile strength percentage bar, application statistics (Total, Pending, Accepted, Rejected), quick actions menu, recent application history.
- [x] **Profile & Skills:** Edit personal & academic profile, add/remove skills using interactive badges.
- [x] **PDF Resume Vault:** Accepts PDF/DOC/DOCX files up to 5MB, MIME and extension security validation, isolated upload folder protected by `.htaccess`.
- [x] **Internship Search & Filter:** Keyword search, location dropdown, work type filter (In-Office, Work from Home, Hybrid), skill filter, sorting by latest or closing soonest.
- [x] **Application System:** Cover letter input, attached resume verification, duplicate application check, application status tracking.
- [x] **Admin Panel:** Complete internship CRUD, manage student directory, review cover letters, update applicant status (*Applied, Under Review, Shortlisted, Accepted, Rejected*).
- [x] **Automated Notifications:** Updating an application status **automatically triggers a real-time notification alert** in the student's notification inbox.
- [x] **Security:** PDO prepared statements, output escaping via `htmlspecialchars()`, CSRF tokens, strict authorization guards (`require_student()`, `require_admin()`).
- [x] **Future AI Ready:** `includes/ai_helper.php` structured for future AI Resume Analysis, AI Interview Question Generation, and Skill Gap Analysis.
