# Team Rico – IT Ticketing & Support Dashboard

A web-based helpdesk dashboard for creating, tracking and resolving support tickets.
Built with **PHP, MySQL, Bootstrap 4 and the AdminLTE 3 template**.

> Replace the text in [brackets] with your own details before publishing.

## Features
- User registration, login, logout and password reset
- Create, edit, delete and list tickets
- Comments on tickets
- Vendor management
- Remote support session tracking
- Dashboard with ticket statistics
- Reports page

## Database
Tables: `users`, `tickets`, `comments`, `vendors`, `remote_sessions`; views: `ticket_report`, `ticket_detail_report`. Foreign keys link tickets to users and vendors, and comments/remote sessions to tickets and users.

## Tech stack
| Layer | Technology |
|-------|------------|
| Backend | PHP 8 (mysqli) |
| Database | MySQL / MariaDB |
| Frontend | HTML, CSS, JavaScript, Bootstrap 4, AdminLTE 3 |
| Local server | XAMPP / WAMP |

## Getting started
1. Install [XAMPP](https://www.apachefriends.org/) and start **Apache** and **MySQL**.
2. Copy this folder into `htdocs/`.
3. In phpMyAdmin, open the **Import** tab and import `database.sql`. It creates the database `team rico`, 5 tables and 2 views.
   > Warning: the file contains `DROP TABLE` statements, so don't import it into a database whose data you want to keep.
4. Open `http://localhost/TeamRico/index.php` and register an account.
5. To make yourself staff or admin, run in phpMyAdmin (SQL tab):
   `UPDATE users SET role='admin' WHERE email='you@example.com';`
   (roles: `user`, `it_staff`, `admin`)

## My role
[Describe what YOU built – e.g. database design, PHP backend, ticket workflow, UI customisation, team size.]

## Screenshots
Add images to a `screenshots/` folder and link them here:
`![Dashboard](screenshots/dashboard.png)`

## Credits
UI template: [AdminLTE](https://adminlte.io) (MIT License).
