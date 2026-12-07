# MyTutor Scheduling

**CSC 330 Group Project:** James Montgomery, Sophie Miranda, Owen Jaekle, Nik Shovkomud

A web app that lets college students book tutoring sessions with any available tutor, at a time that fits their schedule.

## Users

| User               | Needs                                                                                                                                                                                   |
| ------------------ | --------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- |
| **Students**       | Find available tutors that fit a busy schedule; get help understanding course material; keep track of scheduled sessions                                                                |
| **Tutors**         | Set and manage their availability in an organized way; make their tutoring hours reachable by more students; keep track of booked sessions; update or cancel sessions when plans change |
| **Administrators** | Review tutor applications; approve or reject them based on eligibility; add approved tutors to the system; make sure only approved tutors can offer sessions                            |
| **Applicants**     | Apply to become a tutor                                                                                                                                                                 |

## Features

- **Login** for students, tutors and administrators
- **Sessions dashboard:** upcoming and past sessions for students and tutors
- **Calendar booking:** students see open time slots and book a session
- **Tutor availability:** tutors create, view, update and delete their time slots
- **Search** for tutors by course or subject
- **Admin panel:** at least one administrator account can:
  - review tutor applications and open submitted resumes
  - approve or reject applicants
  - mark applications resolved so the review list stays manageable
  - add tutors by managing account roles
  - remove tutors

## Tech stack

- [XAMPP](https://www.apachefriends.org/index.html): Apache, MariaDB, PHP 8
- [Bootstrap 5.3](https://getbootstrap.com/docs/5.3/getting-started/introduction/) and [Bootstrap Icons](https://icons.getbootstrap.com/), loaded from a CDN

## How to run it

You need XAMPP installed (default location `C:\xampp`) and Git.

### 1. Put the code in htdocs as `MyTutorScheduling`

The folder **must** be named `MyTutorScheduling` and live in `C:\xampp\htdocs`, because `php/path.php` builds every link from `/MyTutorScheduling`.

```bash
cd C:/xampp/htdocs
git clone https://github.com/jamescmont907/MyTutorScheduling.git
cd MyTutorScheduling
```

### 2. Start the servers

Open the **XAMPP Control Panel** and click **Start** next to **Apache** and **MySQL**. Check that http://localhost/ shows the XAMPP welcome page.

### 3. Create the login database

Open http://localhost/MyTutorScheduling/php/start.php

You should see "The database tables were successfully created" and "...successfully populated". This creates the `login_db` database with the Roles, Contacts, Users and Credentials tables, plus three sample users.

### 4. Import the other tables

1. Open http://localhost/phpmyadmin and click **login_db** in the left sidebar.
2. On the **Import** tab, choose `src/db/schema.sql` and click **Import**.
3. Do the same with `src/db/seeds.sql`.
   Order matters: `start.php` first, then `schema.sql`, `seeds.sql'. Running `start.php` again deletes every table, so re-import the other tables and this migration afterward.

Tutor applicants can upload PDF documents up to 10 MB. Administrators can review them at `/mockups/application_review.php`. Files are stored outside `htdocs` in `C:\xampp\private_uploads\tutor_applications`; Apache must have permission to write there.

### 5. Log in

Go to http://localhost/MyTutorScheduling

| Username       | Password   | Role          |
| -------------- | ---------- | ------------- |
| `johndoe`      | `SCSU2024` | Administrator |
| `janesmith`    | `SCSU2025` | Student       |
| `charliebrown` | `SCSU2026` | Tutor         |
| `johnnytest`   | `SCSU2027` | Tutor         |

These are fake class accounts. Never use them for real accounts.

## Accessibility

Accessibility features:

- **Switch to dark mode** and **Use larger text** buttons that remember your choice
- a **Skip to main content** link for keyboard users
- visible keyboard focus
- labelled form fields

This is a classroom project for learning purposes only and is not intended for production use
