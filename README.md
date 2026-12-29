# ATS Pro: Applicant Tracking System (PHP + MySQL)

A recruitment-agency applicant tracking system written in **plain PHP 8 (no framework), PDO and MySQL/MariaDB**,
with role-based dashboards and a multi-level approval workflow.

> This is a demo copy of a client project. It contains sample data only (all `@email.com` / `@ats.com` users are fictional).

## What it does
1. A **BDE** (business development) user records a client's hiring requirement and creates job positions.
2. Jobs are assigned to **departments** (Medical, Education, Manufacturing...). Each department only sees its own data.
3. **Team Leads** split the work between **recruiters**, who source candidates, upload CVs and update their status.
4. Team Leads review the candidates and pass them up to **Senior Team Leads** for final approval.
5. Approved candidates appear on the BDE and **client** dashboards. Candidates can also follow their own progress in a candidate portal.

## Features
- 8 roles (admin, BDE, department, team lead, senior TL, recruiter, candidate, client), with a permission table
- Recruitment pipeline, interview scheduling, calendar, rejected-candidate tracking, reports
- Client requirements, agreements and file uploads with type and size checks
- In-app notifications at each step of the workflow
- Auth with `password_hash` / `password_verify`, PDO prepared statements, a PDO singleton (`config/database.php`)
- SQL migrations in `migrations/`

## Structure
```
config/      app config + PDO database singleton
includes/    auth, helpers, notifications, workflow rules
modules/     request handlers (candidates, clients, jobs, interviews, pipeline, uploads, users...)
pages/       UI pages
dashboard/   one dashboard per role
migrations/  schema changes
ats_db.sql   schema + demo data
```

## Run locally
1. Create a MySQL database `ats_db` and import `ats_db.sql`.
2. Edit the credentials in `config/database.php`.
3. Serve the folder with PHP 8+ (`php -S localhost:8080`) or XAMPP, then open `/login.php`.
4. Demo logins are shown on the login page (for example `admin@ats.com` / `password`).

Built by **Ujjwal Maiti**, full stack PHP developer: https://contra.com/ujjwal_maiti_w9cpfa30/work
