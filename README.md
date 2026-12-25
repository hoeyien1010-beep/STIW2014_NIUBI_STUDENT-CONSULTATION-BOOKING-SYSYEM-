# STIW2014_NIUBI_STUDENT-CONSULTATION-BOOKING-SYSYEM-
A web-based Student Consultation Booking System developed for STIW2014 Software Engineering to streamline appointment scheduling between students and lecturers.

The Student Consultation Booking System is a web-based platform developed to simplify the process of scheduling academic consultation sessions between students and lecturers. The system allows lecturers to publish and manage their available time slots, review incoming requests, and provide online meeting links or face-to-face office locations. Students can browse open slots, request Online or Face-to-Face appointments, and track their booking status such as Pending, Approved, Rejected, or Completed in real time while preventing double bookings and overlapping schedules.

## Group Members & Individual Responsibilities

| No. | Name | Matric Number | GitHub Username | Assigned Responsibility (D4) |
| :--- | :--- | :--- | :--- | :--- |
| 1 | **CHAN ZHENG HAO** | 311873 | `@chanzh-clint` | **Modification 1:** Consultation Status & Related Testing |
| 2 | **SEE EE VONNE** | 312626 | `@eevoneee12-cloud` | **Modification 2:** Double-Booking Prevention & Related Testing |
| 3 | **FOONG HOE YIEN** | 312169 | `@hoeyien1010-beep` | **Modification 3:** Consultation Type & Related Testing |

## Quick Start (Portable One-Click Bundle)

### Option 1: Docker (Recommended — Zero Setup)
1. Install [Docker Desktop](https://www.docker.com/products/docker-desktop/).
2. Run from this folder:
   ```bash
   docker compose up
   ```
3. Open <http://localhost:8080>.

MySQL 8.0, Apache, and PHP 8.2 start automatically, and `database/schema.sql` + `database/seed.sql` are imported on first startup.

### Option 2: Windows + XAMPP (No phpMyAdmin Needed)
1. Double-click `start.bat`.
2. It auto-detects where XAMPP is installed (or prompts once and remembers the path), detects your MySQL port from `my.ini`, starts MySQL if needed, launches the built-in PHP server at <http://localhost:8080>, and opens your browser.
3. On the first request, `api/config.php` automatically creates `universitydb` and imports `database/schema.sql` and `database/seed.sql` if missing or empty.

### Sample Data (Auto-Loaded on First Start)
Both XAMPP (`api/config.php`) and Docker (`docker-compose.yml`) automatically import `database/schema.sql` and `database/seed.sql` on first startup:

- **Users (3 total, password: `Demo1234!`):**
  - Student: `S1001` (`Aisyah Rahman`)
  - Lecturer 1: `L2001` (`Dr. Aminah Hassan`) — Data Structures
  - Lecturer 2: `L2002` (`Prof. Lim Wei Jie`) — Database Systems
- **Slots (4 total — 1 Face-to-Face & 1 Online per lecturer):**
  - `s1` (`L2001`, Face-to-Face, `Booked`), `s2` (`L2001`, Online, `Open`)
  - `s3` (`L2002`, Face-to-Face, `Booked`), `s4` (`L2002`, Online, `Open`)
- **Requests (3 total by `S1001` across both lecturers):**
  - `r1` (`s1`, `L2001`): `Approved`
  - `r2` (`s3`, `L2002`): `Pending`
  - `r3` (`s2`, `L2001`): `Rejected`
