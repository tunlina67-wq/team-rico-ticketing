# Team Rico – IT Support Ticket Management System

A web-based IT helpdesk where users submit support tickets, IT staff resolve them, and admins manage the whole system.
Built with **PHP, MySQL, Bootstrap 4 and the AdminLTE 3 template** as a team project.



## Features
- Registration, login, logout and password reset
- Create, edit, delete and list tickets (priority: Low / Medium / High; status: Open / In Progress / Resolved / Closed)
- Assign tickets to IT staff and link them to vendors
- Comments on tickets
- Remote support session links
- Vendor management
- Dashboard with ticket statistics and a reports page

## User roles
| Role | What they can do |
|------|------------------|
| **User** | Submit a ticket, view ticket status, update a ticket, close a ticket |
| **IT Staff** | View assigned tickets, update and resolve tickets, add comments |
| **Admin** | Manage users and IT staff, view all tickets, generate reports, system configuration |

![Use case diagram](project-docs/use-case-diagram.png)

## Database design
5 tables (`users`, `tickets`, `comments`, `vendors`, `remote_sessions`) and 2 reporting views (`ticket_report`, `ticket_detail_report`). Foreign keys link tickets to users and vendors, and comments and remote sessions to tickets and users.

![ER diagram](project-docs/er-diagram.png)

## Project planning
The project followed a work breakdown structure of 7 phases over 8 weeks (25 Jan – 21 Mar 2026).

![Work breakdown structure](project-docs/wbs-chart.jpg)

| # | Phase | Dates |
|---|-------|-------|
| 1 | Planning & Requirements | 25 – 31 Jan 2026 |
| 2 | Interface Design | 1 – 7 Feb 2026 |
| 3 | Ticket System Development | 8 – 21 Feb 2026 |
| 4 | User Roles Implementation | 22 – 28 Feb 2026 |
| 5 | Remote Support & Vendor Links | 1 – 7 Mar 2026 |
| 6 | Testing & Bug Fixing | 8 – 14 Mar 2026 |
| 7 | Final Review & Documentation | 15 – 21 Mar 2026 |

The full schedule is in [project-docs/gantt-chart.xlsx](project-docs/gantt-chart.xlsx).

## Tech stack
| Layer | Technology |
|-------|------------|
| Backend | PHP 8 (mysqli) |
| Database | MySQL / MariaDB |
| Frontend | HTML, CSS, JavaScript, Bootstrap 4, AdminLTE 3 |
| Local server | XAMPP |

## Getting started
1. Install [XAMPP](https://www.apachefriends.org/) and start **Apache** and **MySQL**.
2. Copy this folder into `htdocs/`.
3. In phpMyAdmin, open the **Import** tab and import `database.sql`. It creates the database `team rico`, 5 tables and 2 views.
   > Warning: the file contains `DROP TABLE` statements, so don't import it into a database whose data you want to keep.
4. Open `http://localhost/TeamRico/index.php` and register an account.
5. To make yourself staff or admin, run in phpMyAdmin (SQL tab):
   `UPDATE users SET role='admin' WHERE email='you@example.com';`
   (roles: `user`, `it_staff`, `admin`)

## Screenshots

| Home page | Main dashboard |
|---|---|
| ![Home page](homepage.png) | ![Main dashboard](maindashboard.png) |

| Tickets | Ticket report |
|---|---|
| ![Tickets](tickets.png) | ![Ticket report](ticketreport.png) |

## My role
I was the Project Manager and also worked as System Analyst, Database Designer and GUI Developer.

Project management: planned the project, created the work breakdown structure and the Gantt schedule, and coordinated the team across the 7 phases.
System analysis: gathered requirements and defined the user roles and use cases (User, IT Staff, Admin).
Database design: designed the ER diagram and built the MySQL database (5 tables, 2 reporting views, foreign keys).
GUI development: built the interface using PHP, Bootstrap 4 and the AdminLTE template.

## Credits
UI template: [AdminLTE](https://adminlte.io) (MIT License).
