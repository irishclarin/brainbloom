# StudySpace

**StudySpace** is a complete, database-connected study guide and productivity website for students. It combines a curated study-method library, a Pomodoro-style focus timer, notes, tasks, a calendar, and real analytics in one calm workspace.

Built with **plain PHP 8**, **MySQL/MariaDB**, **PDO prepared statements**, **Bootstrap 5**, **Bootstrap Icons**, **Chart.js**, and hand-written CSS. No framework and no build step are required.

---

## Highlights

- **Private accounts** — registration, secure password hashing, login throttling, "remember me", CSRF protection, and per-user data isolation.
- **Dashboard** — study goal ring, today's tasks, streak, upcoming activities, exam countdown, weekly chart, and rotating motivational quotes.
- **Study Methods** — 12 detailed methods (Pomodoro, Active Recall, Spaced Repetition, Feynman, SQ3R, Cornell notes, and more) with step-by-step instructions and an embedded timer.
- **Study Timer** — Pomodoro focus/break cycles, custom lengths, automatic saving of completed focus intervals, manual session logging, and recent-session history.
- **Calendar** — month, week, and day views with create/edit/delete for exams, quizzes, deadlines, study blocks, and personal events.
- **Notes** — rich-text editor, categories with colors, tags, search, pinning, and full CRUD.
- **Tasks** — priorities, statuses, due dates, filters (today/upcoming/overdue/completed), search, progress overview, and one-click completion.
- **Analytics** — totals, weekly and monthly charts, method distribution, task completion, twelve-week activity heatmap, and consistency/streak insights computed from real database records.
- **Profile & Settings** — profile and avatar upload, password change, daily goal, timer lengths, notification preferences, and light/dark theme.
- **Global search** — searches notes, tasks, calendar events, and study methods.
- **Responsive UI** — cream/lavender/sage design system with dark mode and mobile off-canvas navigation.

---

## Requirements

- **XAMPP** (recommended) with:
  - PHP **8.1 or newer** (8.3 recommended)
  - MySQL/MariaDB (XAMPP's MariaDB is fine)
  - `pdo_mysql` PHP extension enabled (enabled by default in XAMPP)
- A modern browser (Chrome, Edge, Firefox, or Safari)
- Internet access for the Bootstrap, Bootstrap Icons, Chart.js, and Google Fonts CDNs

> The app was developed and tested with XAMPP, MariaDB 10.4, and PHP 8.3.

---

## Installation with XAMPP and phpMyAdmin

### 1. Place the project in `htdocs`

Copy the entire `studyspace` folder into your XAMPP web root:

```
C:\xampp\htdocs\studyspace
```

The final path should look like:

```
C:\xampp\htdocs\studyspace\index.php
C:\xampp\htdocs\studyspace\config\database.php
C:\xampp\htdocs\studyspace\database.sql
...
```

### 2. Start Apache and MySQL

Open the **XAMPP Control Panel** and click **Start** next to:

- **Apache**
- **MySQL**

Both should show a green "Running" state.

### 3. Import the database

1. Open **phpMyAdmin**: <http://localhost/phpmyadmin/>
2. Click the **Import** tab in the top navigation.
3. Under **File to import**, click **Choose File** and select:
   `C:\xampp\htdocs\studyspace\database.sql`
4. Leave the format as **SQL** and click **Import**.
5. Wait for the success message.

The script automatically creates the `studyspace_db` database, all ten tables, the twelve study methods, motivational quotes, and the demo account with sample data.

> **Warning:** `database.sql` starts with `DROP TABLE IF EXISTS` statements. Re-importing it **erases all existing StudySpace data** and restores the original demo content. Do not re-import after you have created your own notes, tasks, or events unless you intend to reset everything.

### 4. Check the database connection

The default configuration matches a standard XAMPP installation:

| Setting | Value |
|---|---|
| Host | `127.0.0.1` |
| Port | `3306` |
| Database | `studyspace_db` |
| User | `root` |
| Password | *(empty)* |

These values live in `config/database.php`. If your MySQL account uses a password, edit the file or set environment variables:

```
STUDYSPACE_DB_HOST
STUDYSPACE_DB_PORT
STUDYSPACE_DB_NAME
STUDYSPACE_DB_USER
STUDYSPACE_DB_PASS
```

### 5. Open StudySpace

Visit:

```
http://localhost/studyspace/
```

You will be redirected to the login page.

### 6. Sign in with the demo account

```
Email:    demo@studyspace.local
Username: alex
Password: StudySpace123!
```

The demo account includes sample notes, tasks, calendar events, and three weeks of study sessions so the dashboard and analytics look realistic immediately.

You can also click **Create your account** to register a fresh, empty workspace.

---

## Running Without Apache (optional)

If PHP is installed globally, you can serve the project with PHP's built-in server. From the folder that contains `studyspace`:

```bash
php -S 127.0.0.1:8080 -t studyspace
```

Then open <http://127.0.0.1:8080/>. The app detects its base URL automatically, so it works both at `/` and under `/studyspace`.

Make sure the PHP CLI has the `pdo_mysql` extension enabled. `assets/uploads` must be writable so avatars can be saved.

---

## First Steps in the App

1. **Set your daily goal** in **Settings**. The sidebar goal card and dashboard ring update from this value.
2. **Add a task** in **My Tasks**, then use the checkbox to complete it.
3. **Add an exam or deadline** in **Calendar**. The next exam appears in the dashboard countdown.
4. **Start a focus session** in **Study Timer**. Completed focus intervals are saved automatically to analytics. The break timer is not counted as study time.
5. **Write a note** in **My Notes** and organize it with categories and tags.
6. **Open Analytics** after a few sessions to see weekly, monthly, method, and heatmap charts.

---

## Project Structure

```
studyspace/
├── index.php                  # Entry point: dashboard or login
├── database.sql               # Schema, seed methods/quotes, demo data
├── README.md
├── config/
│   ├── config.php             # App constants, timezone, base URL, sessions
│   └── database.php           # PDO connection (XAMPP defaults)
├── includes/
│   ├── app.php                # Bootstrap: config + database + helpers + auth
│   ├── auth.php               # Sessions, login/logout, remember-me, guards
│   ├── functions.php          # Escaping, CSRF, formatting, streaks, notifications
│   ├── header.php             # Authenticated page head, topbar, notifications
│   ├── sidebar.php            # Responsive navigation and daily goal
│   ├── footer.php             # Scripts and footer
│   ├── timer-widget.php       # Reusable timer markup
│   ├── auth-top.php           # Login/register layout
│   ├── auth-bottom.php
│   └── db-error.php           # Friendly database error page
├── auth/
│   ├── login.php
│   ├── register.php
│   └── logout.php             # POST + CSRF only
├── pages/
│   ├── home.php               # Dashboard
│   ├── study-methods.php      # Method library with filters
│   ├── method-details.php     # Full method guide + embedded timer
│   ├── timer.php              # Focus timer + manual session log
│   ├── calendar.php           # Month/week/day calendar
│   ├── notes.php              # Notes grid and editor
│   ├── tasks.php              # Task list and filters
│   ├── analytics.php          # Charts and heatmap
│   ├── profile.php            # Profile, password, avatar
│   ├── settings.php           # Goals, timer, notifications, theme
│   └── search.php             # Cross-content search
├── actions/
│   ├── note-actions.php
│   ├── task-actions.php
│   ├── calendar-actions.php
│   ├── study-actions.php
│   ├── profile-actions.php
│   ├── settings-actions.php
│   ├── notification-actions.php
│   └── quote.php
└── assets/
    ├── css/style.css          # Complete design system and responsive styles
    ├── js/script.js           # Global UI interactions
    ├── js/timer.js            # Pomodoro timer and session saving
    └── uploads/               # Uploaded avatars
```

---

## Database Tables

| Table | Purpose |
|---|---|
| `users` | Accounts, hashed passwords, avatars, remember-me tokens |
| `user_settings` | Daily goal, timer lengths, theme, notification preferences |
| `note_categories` | Per-user note categories and colors |
| `notes` | Rich-text notes, tags, pin state |
| `tasks` | Tasks with priority, status, due date, completion time |
| `calendar_events` | Exams, quizzes, deadlines, study sessions, personal events |
| `study_methods` | Twelve seeded study methods and full guide content |
| `study_sessions` | Focus sessions that power the timer history and analytics |
| `quotes` | Motivational quotes grouped by audience |
| `notifications` | Deduplicated reminders for exams, tasks, and planned sessions |

All user-owned tables use foreign keys with `ON DELETE CASCADE`, and every query that reads or mutates user data is scoped by `user_id`.

---

## Security Notes

- Passwords are stored with PHP's `password_hash()` and verified with `password_verify()`.
- All database writes use **PDO prepared statements** with emulated prepares disabled.
- Every state-changing request is protected by a **CSRF token**.
- Session IDs are regenerated on login, and cookies are `HttpOnly` with `SameSite=Lax`.
- Login attempts are throttled per session (five attempts per minute).
- Uploaded avatars are validated by MIME type (`finfo`), restricted to JPG/PNG/WEBP/GIF, and limited to **2 MB**.
- Notes are sanitized with a small allow-list of formatting tags before being stored.
- The notification redirect only follows links that begin with `pages/`.
- Error output is enabled by default for local development. For a public deployment, set `APP_DEBUG` to `false` in `config/config.php` and use a dedicated database user with a strong password.

---

## Customization

- **Colors and theme tokens** are at the top of `assets/css/style.css` under `:root` and `[data-theme="dark"]`.
- **Brand name and tagline** are defined in `config/config.php` (`APP_NAME`, `APP_TAGLINE`) and used in the layout.
- **Timezone** defaults to `Asia/Manila`. Change it in `config/config.php` or set the `STUDYSPACE_TIMEZONE` environment variable.
- **Study methods and quotes** live in `database.sql` and are stored in MySQL. Edit the seed data or update them directly in phpMyAdmin.
- **Demo data** can be removed by deleting the `demo@studyspace.local` user in phpMyAdmin; the foreign keys cascade to its notes, tasks, events, sessions, and settings.

---

## Troubleshooting

### "StudySpace could not reach the database"

- Make sure **MySQL** is running in the XAMPP Control Panel.
- Confirm `studyspace_db` exists in phpMyAdmin.
- Check the credentials in `config/database.php`. A common issue is a non-empty MySQL root password.
- Confirm the port is `3306`. If MySQL runs on another port, update `STUDYSPACE_DB_PORT` or the file.

### Page loads without styling

- Confirm `assets/css/style.css` exists.
- Hard-refresh the page (`Ctrl+F5`) to bypass a cached stylesheet.
- Check that Bootstrap and Bootstrap Icons CDN links are reachable.

### Login says the password is wrong

- Use the demo credentials exactly, or register a new account.
- Usernames and emails are matched exactly as entered; try the email address instead of the username.
- After five failed attempts in a minute, wait one minute before trying again.

### Avatar upload does not work

- Confirm `assets/uploads` exists and is writable by Apache/PHP.
- Use a JPG, PNG, WEBP, or GIF smaller than 2 MB.
- Check `upload_max_filesize` and `post_max_size` in `php.ini` if large files are rejected.

### Timer does not save sessions

- You must finish at least 30 seconds of a focus interval for **Finish & save**, or let a full focus interval complete.
- Breaks are intentionally not counted as study time.
- If the fetch request fails, check the browser console and confirm you are still signed in.

### The calendar looks empty

- Use the **Today** button to return to the current period.
- Events are private to the signed-in account. Demo events belong to the demo user only.

### Re-importing the database

`database.sql` is destructive by design. It drops and recreates the StudySpace tables. Export a backup from phpMyAdmin first if you have data you want to keep.

---

## License

This project was built as a student web application. You are free to use, modify, and extend it for personal or educational purposes.

---

**StudySpace** — *Small steps, every day.*
