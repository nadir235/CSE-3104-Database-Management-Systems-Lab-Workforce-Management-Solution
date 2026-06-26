# TeamSync — Workforce Management Solution

A full-stack Workforce Management Solution built with **PHP, MySQL, and HTML/CSS**, designed to be run locally with **XAMPP**. It supports two user roles (Admin and Employee), full CRUD on employees and tasks, work assignment with deadlines, attendance tracking, notifications, and a live progress dashboard with charts.

---

## Table of Contents

1. [Local Server URL](#local-server-url)
2. [Requirements](#requirements)
3. [Setup Instructions](#setup-instructions-xampp)
4. [Default Login Accounts](#default-login-accounts)
5. [Full Feature List](#full-feature-list)
6. [Role Permissions — Admin vs Employee](#role-permissions--admin-vs-employee)
7. [Page-by-Page Breakdown](#page-by-page-breakdown)
8. [Database Structure](#database-structure)
9. [Folder Structure](#folder-structure)
10. [Design / Theme](#design--theme)
11. [Security Measures](#security-measures)
12. [Sample Data Included](#sample-data-included)
13. [Troubleshooting](#troubleshooting)

---

## Local Server URL

Place the project folder inside XAMPP's `htdocs` directory and name it `workforce_management`. The system is then accessed at:

```
http://localhost/workforce_management/
```

That root URL hits `index.php`, which automatically redirects you to the login page (or straight to the right dashboard if you're already logged in).

**Direct page URLs:**

| Page | URL |
|---|---|
| Home / auto-redirect | `http://localhost/workforce_management/` |
| Login | `http://localhost/workforce_management/login.php` |
| Register | `http://localhost/workforce_management/register.php` |
| One-time account setup | `http://localhost/workforce_management/setup_admin.php` |
| Admin Dashboard | `http://localhost/workforce_management/admin/dashboard.php` |
| Manage Employees (Admin) | `http://localhost/workforce_management/admin/users.php` |
| Manage Tasks (Admin) | `http://localhost/workforce_management/admin/tasks.php` |
| Work Assignment (Admin) | `http://localhost/workforce_management/admin/assignments.php` |
| Attendance Tracking (Admin) | `http://localhost/workforce_management/admin/attendance.php` |
| Notifications (Admin) | `http://localhost/workforce_management/admin/notifications.php` |
| Employee Dashboard (My Tasks) | `http://localhost/workforce_management/user/dashboard.php` |
| Employee Attendance | `http://localhost/workforce_management/user/attendance.php` |
| Employee Notifications | `http://localhost/workforce_management/user/notifications.php` |
| phpMyAdmin (database tool) | `http://localhost/phpmyadmin` |

> **Note:** If you renamed the project folder, replace that segment in the URL. If Apache runs on a non-default port, the URL becomes `http://localhost:PORT/workforce_management/`.

---

## Requirements

- [XAMPP](https://www.apachefriends.org/) — includes Apache, MySQL/MariaDB, and PHP
- PHP 7.4+ (PHP 8.x recommended — tested on PHP 8.3)
- A modern web browser
- Internet connection is only needed for the dashboard's Chart.js charts and Google Fonts (loaded from CDN). Everything else works fully offline.

---

## Setup Instructions (XAMPP)

### Step 1 — Copy the project
Place the entire `workforce_management` folder inside your XAMPP `htdocs` directory:

- **Windows:** `C:\xampp\htdocs\workforce_management`
- **macOS:** `/Applications/XAMPP/htdocs/workforce_management`
- **Linux:** `/opt/lampp/htdocs/workforce_management`

### Step 2 — Start Apache and MySQL
Open the **XAMPP Control Panel** and click **Start** next to both **Apache** and **MySQL**.

### Step 3 — Import the database
1. Open `http://localhost/phpmyadmin`
2. Click **Import**
3. Choose `database.sql` from the project folder
4. Click **Go**

This creates the database `workforce_management` with all 6 tables and 10 sample software-development tasks pre-loaded.

### Step 4 — Create your login accounts
Visit this URL **once**:
```
http://localhost/workforce_management/setup_admin.php
```
This safely creates correctly hashed passwords for:

| Role | Email | Password |
|---|---|---|
| Admin | `admin@999` | `Admin@999` |
| Employee | `j.carter@workforce.com` | `Employee@999` |

You may delete `setup_admin.php` afterward, or just leave it (re-running it only resets those two passwords, it won't duplicate accounts). Alternatively, skip this and use `register.php` to make your own accounts.

### Step 5 — Log in
Go to `http://localhost/workforce_management/login.php`, pick **Admin** or **Employee** at the top of the form, and log in.

---

## Default Login Accounts

| Role | Email | Password |
|---|---|---|
| Administrator | `admin@999` | `Admin@999` |
| Employee | `j.carter@workforce.com` | `Employee@999` |

Change these from within the app after first login for any real use — they're meant as demo/starter credentials only.

---

## Full Feature List

### Authentication & Accounts
- **Registration** — separate registration flows for Admin and Employee accounts (a role toggle switches the form)
- **Login** — single login page with an Admin/Employee toggle; verifies credentials against the correct table
- **Logout** — destroys the session completely
- **Password hashing** — every password uses PHP's `password_hash()` (bcrypt); never stored or shown in plain text
- **Account status** — Admin can deactivate an employee; deactivated employees are blocked at login with a clear message

### Admin — Employee Management (Full CRUD)
- Add new employees (name, email, password, department, designation, phone)
- Edit any employee's details, including activating/deactivating their account
- Delete an employee (cascades to remove their assignments, attendance, and notifications)
- Search employees by name or email

### Admin — Task Management (Full CRUD)
- Add new tasks (title, description, priority, deadline)
- Edit any task's details
- Delete a task (cascades to remove its assignments)
- Search tasks by title or description
- 10 sample software-development tasks pre-loaded with varying priorities and deadlines

### Admin — Work Assignment
- Assign a task to one or more employees at once (multi-select)
- Each assignment tracks its own status independently (so the same task can be "Completed" for one employee and "Pending" for another)
- Assigning a task automatically sends the employee a notification
- Admin can update any assignment's status, or remove an assignment entirely
- Duplicate assignments (same task + same employee) are prevented automatically

### Admin — Attendance Tracking
- View attendance for any date, optionally filtered to a specific employee
- See daily totals: Present / Absent / Late
- Mark or correct any employee's attendance for any date (acts as an upsert — marking twice just updates the status, no duplicate rows)

### Admin — Notifications
- Send a message to **all employees** (broadcast) or to **one specific employee**
- View the last 50 sent notifications, with read/unread status
- Delete a notification from the history

### Admin — Progress Dashboard
- Stat cards: active employees, total tasks, completed assignments, pending assignments, today's attendance %
- Overall task completion percentage with a progress bar
- Donut chart: assignment status breakdown (Completed / In Progress / Pending)
- Line chart: tasks created over time
- **Deadline Alerts panel** — automatically lists any task that is overdue or due within 2 days, highlighted in red (overdue) or amber (due soon), along with who it's assigned to

### Employee — Dashboard ("My Tasks")
- See every task assigned to you, sorted by nearest deadline first
- Each task is shown as a card with title, description, priority badge, and deadline
- Cards are visually flagged if the deadline is overdue (red) or within 2 days (amber)
- Change your own task's status directly from the card: Pending → In Progress → Completed
- Stat cards show your own total/completed/in-progress/pending counts

### Employee — Attendance
- One-click **"Mark Present"** button for the current day
- Once marked, the box changes to confirm your status for today (can't double-mark)
- See your own attendance history for the last 30 days
- See your own totals: days present / absent / late

### Employee — Notifications
- View all notifications addressed to you personally, plus any broadcast messages
- Unread notifications are visually highlighted with a red accent
- Mark a single notification as read, or use "Mark All as Read"
- Unread count shows as a badge next to "Notifications" in the navbar

### Design
- Black / Navy Blue / White color scheme — black for the navbar/headers, navy as the primary accent (buttons, links, highlights), white for backgrounds
- Custom SVG "two people" team/workforce icon used as the logo, no external image dependency
- Clean cards, soft shadows, and hover-lift effects on stat cards, task cards, and panels for a premium feel
- Fully responsive — the navbar wraps and the layout collapses to single-column on mobile widths

---

## Role Permissions — Admin vs Employee

| Action | Admin | Employee |
|---|---|---|
| View own dashboard | Yes | Yes |
| Add / edit / delete employees | Yes | No |
| Add / edit / delete tasks | Yes | No |
| Assign tasks to employees | Yes | No |
| View all attendance records | Yes | No (own only) |
| Mark/edit any employee's attendance | Yes | No (own only, one-click "Present") |
| Send notifications | Yes | No (receive only) |
| View progress dashboard & charts | Yes | No (sees own task stats instead) |
| Update task status | Yes (any assignment) | Yes (own assignments only) |
| Mark own attendance | — | Yes |
| View/mark own notifications as read | — | Yes |

Every restriction above is enforced **server-side** in PHP — e.g. `require_admin_login()` blocks employees from admin pages even if they type the URL directly, and the employee's task/notification update queries always include `WHERE user_id = ?` so one employee can never modify another's data by guessing an ID.

---

## Page-by-Page Breakdown

| File | Purpose |
|---|---|
| `index.php` | Redirects to the correct dashboard if logged in, otherwise to login |
| `login.php` | Unified login with an Admin/Employee toggle |
| `register.php` | Unified registration with an Admin/Employee toggle |
| `logout.php` | Destroys the session |
| `setup_admin.php` | One-time script to safely create default Admin/Employee accounts |
| `admin/dashboard.php` | Stat cards, completion %, status donut chart, trend chart, deadline alerts |
| `admin/users.php` | Full CRUD + search for employees |
| `admin/tasks.php` | Full CRUD + search for tasks |
| `admin/assignments.php` | Assign tasks to employees, update/remove assignments |
| `admin/attendance.php` | View/mark/edit attendance for any employee on any date |
| `admin/notifications.php` | Send notifications to all or one employee; view/delete history |
| `user/dashboard.php` | Employee's own task list with status updates |
| `user/attendance.php` | One-click mark present + own attendance history |
| `user/notifications.php` | View own notifications, mark as read |
| `includes/db_connect.php` | MySQL connection settings |
| `includes/auth.php` | Session helpers — `require_admin_login()`, `require_user_login()`, etc. |
| `includes/header.php` | Shared navbar (changes links/menu based on role) |
| `includes/footer.php` | Shared footer |
| `assets/css/style.css` | All styling — Black/Navy/White theme |
| `database.sql` | Full schema + 10 sample tasks |

---

## Database Structure

**Database name:** `workforce_management`

### Table: `admins`
| Column | Type | Notes |
|---|---|---|
| admin_id | INT, auto-increment | Primary key |
| full_name | VARCHAR(100) | |
| email | VARCHAR(100) | Unique, used for login |
| password | VARCHAR(255) | Bcrypt hash |
| created_at | TIMESTAMP | |

### Table: `users` (Employees)
| Column | Type | Notes |
|---|---|---|
| user_id | INT, auto-increment | Primary key |
| full_name | VARCHAR(100) | |
| email | VARCHAR(100) | Unique, used for login |
| password | VARCHAR(255) | Bcrypt hash |
| department | VARCHAR(100) | Optional |
| designation | VARCHAR(100) | Optional |
| phone | VARCHAR(30) | Optional |
| status | ENUM('active','inactive') | Inactive employees can't log in |
| created_at | TIMESTAMP | |

### Table: `tasks`
| Column | Type | Notes |
|---|---|---|
| task_id | INT, auto-increment | Primary key |
| title | VARCHAR(200) | |
| description | TEXT | |
| priority | ENUM('Low','Medium','High') | |
| deadline | DATE | |
| created_by | INT | Foreign key to `admins` |
| created_at | TIMESTAMP | |

### Table: `assignments` (links tasks to users)
| Column | Type | Notes |
|---|---|---|
| assignment_id | INT, auto-increment | Primary key |
| task_id | INT | Foreign key to `tasks`, cascades on delete |
| user_id | INT | Foreign key to `users`, cascades on delete |
| status | ENUM('Pending','In Progress','Completed') | Per-employee status for this task |
| assigned_at / updated_at | TIMESTAMP | Auto-managed |

### Table: `attendance`
| Column | Type | Notes |
|---|---|---|
| attendance_id | INT, auto-increment | Primary key |
| user_id | INT | Foreign key to `users`, cascades on delete |
| attendance_date | DATE | |
| status | ENUM('Present','Absent','Late') | |
| marked_at | TIMESTAMP | |
| *(unique constraint)* | user_id + attendance_date | Prevents duplicate records for the same day |

### Table: `notifications`
| Column | Type | Notes |
|---|---|---|
| notification_id | INT, auto-increment | Primary key |
| user_id | INT, nullable | NULL = broadcast to all employees |
| message | TEXT | |
| is_read | TINYINT(1) | |
| created_at | TIMESTAMP | |

---

## Folder Structure

```
workforce_management/
│
├── index.php                  -> redirects to login or correct dashboard
├── login.php                  -> unified login (Admin/Employee toggle)
├── register.php               -> unified registration (Admin/Employee toggle)
├── logout.php                 -> ends the session
├── setup_admin.php            -> one-time default account creator
├── database.sql                -> import this into phpMyAdmin
├── README.md                    -> this file
│
├── admin/
│   ├── dashboard.php            -> stats, charts, deadline alerts
│   ├── users.php                 -> employee CRUD + search
│   ├── tasks.php                  -> task CRUD + search
│   ├── assignments.php             -> work assignment + status management
│   ├── attendance.php               -> view/mark/edit attendance
│   └── notifications.php             -> send notifications, view history
│
├── user/
│   ├── dashboard.php             -> "My Tasks" with status updates
│   ├── attendance.php              -> mark present + own history
│   └── notifications.php            -> view/mark own notifications
│
├── includes/
│   ├── db_connect.php            -> MySQL connection settings
│   ├── auth.php                   -> session/role helper functions
│   ├── header.php                  -> shared navbar (role-aware)
│   └── footer.php                   -> shared footer
│
└── assets/
    ├── css/style.css               -> all styling (Black/Navy/White theme)
    ├── js/                          -> (reserved for future use)
    └── images/                       -> (reserved for future use)
```

---

## Design / Theme

- **Primary colors:** Black (`#0d0d0d`) for the navbar and table headers, Navy Blue (`#1f3a93`) as the primary accent for buttons/links/highlights, White (`#ffffff`) for content backgrounds
- **Typography:** "Poppins" (bold, geometric — used for headings/branding) paired with "Inter" (clean sans-serif for body text and forms)
- **Logo:** A custom two-person SVG icon (representing a team/workforce) drawn directly in code, no external image dependency
- **Hover effects:** Stat cards, task cards, and panels lift slightly and gain a navy-tinted shadow on hover for a premium feel
- **Status badges:** color-coded — green for Completed/Present/Active, navy for In Progress, amber for Pending/Late, red for overdue/Absent/Inactive

---

## Security Measures

- **Password hashing** — bcrypt via `password_hash()` / `password_verify()`
- **Prepared statements** — every query involving user input uses `mysqli_prepare()` with bound parameters, preventing SQL injection
- **Output escaping** — every dynamic value printed into HTML passes through an `e()` helper (`htmlspecialchars()`), preventing XSS
- **Server-side role enforcement** — `require_admin_login()` and `require_user_login()` block cross-role access even via direct URL
- **Per-row ownership checks** — employees can only update their own task assignments and their own notifications (enforced with `WHERE user_id = ?` in every relevant query, not just hidden in the UI)
- **Cascading deletes** — removing an employee or task automatically cleans up their related assignments/attendance/notifications, preventing orphaned data
- **Duplicate-prevention** — a unique constraint on `(user_id, attendance_date)` stops double attendance records, and assignment creation checks for existing duplicates before inserting

This project is built for **academic/educational demonstration**. It is not hardened for production use with real company HR data (no HTTPS enforcement, rate-limiting, audit logging, or two-factor authentication).

---

## Sample Data Included

10 pre-loaded software-development tasks with varying priorities and deadlines (one is intentionally set 1 day in the past so the "Overdue" deadline alert has something to demonstrate immediately):

| Task | Priority | Deadline |
|---|---|---|
| Design Database Schema | High | +5 days |
| Build REST API Endpoints | High | +7 days |
| Fix Login Page Bug | High | +1 day |
| Write Unit Tests for Auth Module | Medium | +4 days |
| Code Review - Payment Gateway | Medium | +2 days |
| Update API Documentation | Low | +10 days |
| Optimize Database Queries | Medium | +6 days |
| Implement Dark Mode UI | Low | +12 days |
| Deploy Staging Environment | High | +3 days |
| Conduct Security Audit | High | **-1 day (overdue)** |

(Deadlines are calculated relative to whenever you import the database, so they'll always feel current.)

---

## Troubleshooting

**"Database connection failed"**
Make sure MySQL is running in XAMPP and you've imported `database.sql`. If your MySQL credentials differ from the XAMPP default (`root`, no password), edit `includes/db_connect.php`.

**Blank white page or "Internal Server Error"**
Check Apache's error log. Usually a PHP version mismatch — this targets PHP 7.4+.

**Charts don't show up on the admin dashboard**
Chart.js loads from a CDN. With no internet connection, charts won't render, but the rest of the page works fine.

**Login says "Invalid email or password"**
Double-check you selected the correct role (Admin vs Employee) on the login toggle — an admin account won't be found if you search the employee table, and vice versa.

**Employee account says "deactivated"**
An admin set that employee's status to "Inactive" in Manage Employees. Reactivate it from `admin/users.php` by editing the employee and setting Status back to Active.

**Redirect loop or "this page isn't working"**
Clear your browser cookies for `localhost` and log in again.
