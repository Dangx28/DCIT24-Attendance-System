# Student Attendance Management System

A simple Information Management final project built with **HTML, CSS, procedural PHP (PDO), and MySQL**, running locally on XAMPP.

## Setup (XAMPP)

1. **Install and open XAMPP**, then click **Start** beside **Apache** and **MySQL**.
2. **Copy this folder** into XAMPP's web folder and name it `attendance`:
   - Windows: `C:\xampp\htdocs\attendance`
   - macOS/Linux: `/opt/lampp/htdocs/attendance`
3. Open **http://localhost/phpmyadmin** in your browser.
4. Click the **Import** tab, choose **`database.sql`**, and click **Import**.
   (It creates the `attendance_db` database, the 4 tables, and sample data.)
5. Open **http://localhost/attendance/** and log in.

> `db.php` uses host `localhost`, user `root`, and an empty password (XAMPP defaults). Edit it if yours differ.

## Test Logins

| Role       | Username     | Password        | Notes                               |
|------------|--------------|-----------------|-------------------------------------|
| Instructor | `instructor` | `instructor123` | Full access, including Configure    |
| Student    | `student1`   | `student123`    | Student ID `2024-0001` (Juan Dela Cruz) |
| Student    | `student2`   | `student123`    | Student ID `2024-0002` (Maria Santos)   |

## Customizing the Look

- **School name and tagline:** edit `$school_name` and `$school_tag` at the top of `header.php`.
- **Placeholder images** are in the `images/` folder. Replace each file with your own image **using the same file name** (or update the path in the code):

| File | Used for | Suggested size |
|------|----------|----------------|
| `logo.png` | School logo in the page header | 160 x 160 px |
| `login-banner.jpg` | Campus photo on sign-in and registration pages | 900 x 700 px |
| `icon-students.png`, `icon-sessions.png`, `icon-present.png`, `icon-late.png`, `icon-absent.png` | Dashboard summary cards | 96 x 96 px |

## Registration

Students without a login (e.g. `2024-0003` to `2024-0008`) can click **Register here** on the login page. The Student ID must exist, be Active, and not already have an account. Instructor accounts can't be created through registration.

## Quick Demo Flow

1. Log in as **student1** -> Check-in page -> pick the open session -> Check In (Present/Late is set automatically).
2. Try checking in again to see the duplicate check-in error.
3. Log in as **instructor** -> **Records**: search, filter, sort, then add / edit / delete a record.
4. **Configure**: create a session, close/reopen it, add a student, change a student's status.
5. Set a student to `Dropped`, then try to check in with that ID to see validation.

## Files

| File | Purpose |
|------|---------|
| `database.sql` | Schema (4 tables, PKs, FKs, UNIQUE constraint) + sample data |
| `db.php` | Session start, PDO connection (`$pdo`), `e()` and `flash()` helpers |
| `header.php` / `footer.php` | Shared navigation bar, flash messages, page wrapper |
| `style.css` | All styling |
| `images/` | Placeholder logo, banner, and dashboard icons (replace with your own) |
| `index.php` / `logout.php` | Module 1: Authentication |
| `register.php` | Student registration (links a new login to an existing Student ID) |
| `dashboard.php` | Summary counts and quick links |
| `checkin.php` | Module 2: Attendance check-in |
| `records.php` | Module 3: Search, filter, sort, and CRUD on attendance records |
| `configure.php` | Module 4: Session and student configuration (instructor only) |

## Notes for Your Walkthrough

- Every query uses **PDO prepared statements** (`prepare()` + `execute()`), so user input can't inject SQL.
- Passwords are stored with **`password_hash()`** and checked with **`password_verify()`**.
- The `UNIQUE (session_id, student_id)` constraint stops duplicate check-ins at the database level, and PHP also checks first to show a friendly message.
- Students can only check in with their own ID and only see their own records; instructors can do everything.
- Messages between pages use **session flash messages** (`flash()` in `db.php`, shown in `header.php`).
- A check-in more than 15 minutes after the session start time is saved as **Late** (`$late_after_minutes` in `checkin.php`).
