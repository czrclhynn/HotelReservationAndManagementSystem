<p align="center">
  <img src="docs/assets/garden-stay-readme.svg" width="180" alt="Garden Stay Hotel and Reservations logo">
</p>

<h1 align="center">Hotel Reservation and Management System</h1>

<p align="center"><strong>Garden Stay</strong> brings room booking and front-desk operations into one application. Built by Group 10 for COMP 018 Database Administration.</p>

<p align="center">
  <img src="https://img.shields.io/badge/PHP-8.2-192C23?style=flat-square&amp;logo=php&amp;logoColor=white" alt="PHP 8.2">
  <img src="https://img.shields.io/badge/MariaDB-InnoDB-353D26?style=flat-square&amp;logo=mariadb&amp;logoColor=white" alt="MariaDB with InnoDB">
  <img src="https://img.shields.io/badge/HTML5-192C23?style=flat-square&amp;logo=html5&amp;logoColor=white" alt="HTML5">
  <img src="https://img.shields.io/badge/CSS-353D26?style=flat-square&amp;logo=css&amp;logoColor=white" alt="CSS">
  <img src="https://img.shields.io/badge/JavaScript-192C23?style=flat-square&amp;logo=javascript&amp;logoColor=white" alt="JavaScript">
  <img src="https://img.shields.io/badge/XAMPP-353D26?style=flat-square&amp;logo=xampp&amp;logoColor=white" alt="XAMPP">
</p>

[About](#about) · [Highlights](#highlights) · [Features](#features) · [Tech Stack](#tech-stack) · [Team / Contributors](#team--contributors) · [Getting Started](#getting-started) · [Configuration](#configuration) · [Available Scripts](#available-scripts) · [Testing](#testing) · [Project Structure](#project-structure) · [Documentation](#documentation)

## About

Guests can browse rooms, check availability, and manage their reservations. Front-desk staff use the same inventory to register guests, book stays, confirm reservations, and handle arrivals and departures. MariaDB stores reservation, payment, and audit records for both interfaces.

The local demo includes 48 rooms across four floors and five room types. Payments are simulated for coursework and demonstrations.

## Highlights

- **Booking protection.** MariaDB locks the selected room and checks for overlapping stays before committing a reservation. Another stay can start on the previous stay's departure date.
- **Shared room types and historical rates.** A room type defines capacity and the current nightly rate. A reservation keeps the rate quoted when it was booked.
- **Separate guest and staff access.** Both portals use the registered email and password. Guests see their own reservations and payments. Staff can manage hotel records and read the reservation audit log.
- **Traceable changes.** The audit log records reservation creation and status changes. A failed mock payment leaves the balance intact, and a repeated successful request is recorded only once.

## Features

### Guests

- Browse room types, search by room number or type, and filter the catalogue by floor and status.
- Register with a name, email, and contact number, then sign in with email and password.
- Search by arrival, departure, and party size. Select an available room and submit a reservation.
- Review upcoming stays, cancel eligible reservations, and record mock payments on their own bookings.

### Front-desk staff

- Create and edit guest records, physical rooms, room types, rates, and capacities.
- Mark rooms out of service and see occupancy based on check-in and checkout.
- Search availability, book for a guest, and confirm, cancel, check in, or check out a reservation where the current status and stay dates allow.
- Review reservation activity, look up a booking by its displayed reference, and view or record mock payments.

## Tech Stack

| Area | Technology |
| --- | --- |
| Frontend | Server-rendered HTML, CSS, and vanilla JavaScript |
| Typography | Locally hosted Bodoni Moda and DM Sans |
| Backend | PHP 8.2, PDO, and PHP sessions |
| Database | MariaDB with InnoDB, SQL views, stored procedures, and triggers |
| Local environment | XAMPP on Windows, phpMyAdmin for database administration, and the PHP development server |
| Testing | PowerShell 7 HTTP workflow tests, a PHP concurrency verifier, and SQL checks |

## Team / Contributors

| Name | Role | Contributions |
| --- | --- | --- |
| Czercie Lhyanne Basco | Full-Stack Developer | UI/UX, PHP application development, database integration, and end-to-end QA |
| Mark Janel Cortas | Database Architect | Schema design, table relationships, constraints, and data dictionary |
| Troy Lauren Lazaro | Business Analyst | Hotel workflows, requirements, business rules, and process diagrams |
| Geena Mae Nuesca | Documentation | Project documentation, SQL and testing evidence, and final submission assembly |

## Getting Started

### Prerequisites

- XAMPP with MariaDB and PHP 8.2 or later. PHP needs the `pdo_mysql` and `mbstring` extensions.
- A local database administrator account for schema, routine, and grant setup.
- PowerShell 7 to run the HTTP test scripts. A browser is sufficient for the manual demo.

Clone the repository and run setup commands from its root.

```powershell
git clone https://github.com/czrclhynn/HotelReservationAndManagementSystem.git
cd HotelReservationAndManagementSystem
```

### Set up the database

1. Start **MySQL** in XAMPP. Start **Apache** for phpMyAdmin, then open [phpMyAdmin](http://localhost/phpmyadmin/).
2. On a fresh installation, import the scripts below in order using the database administrator account.

   | Order | Script | Purpose |
   | --- | --- | --- |
   | 1 | [`01_schema.sql`](database/01_schema.sql) | Create the `hotel_reservation` database and base tables. |
   | 2 | [`02_logic.sql`](database/02_logic.sql) | Install the foundational reporting view, booking logic, and audit triggers. |
   | 3 | [`03_demo.sql`](database/03_demo.sql) | Optional. Seed fictional guests and a sample reservation before the portal migration. |
   | 4 | [`06_guest_portal.sql`](database/06_guest_portal.sql) | Add accounts, shared room types, payments, and the updated views and routines. |

3. In the SQL tab, create the application's database account and grant the base permissions. Replace the example password with a strong local password.

   ```sql
   CREATE USER 'hotel_app'@'127.0.0.1' IDENTIFIED BY 'your-local-password';
   GRANT SELECT, INSERT, UPDATE ON hotel_reservation.guests TO 'hotel_app'@'127.0.0.1';
   GRANT SELECT, INSERT, UPDATE ON hotel_reservation.rooms TO 'hotel_app'@'127.0.0.1';
   GRANT SELECT ON hotel_reservation.reservations TO 'hotel_app'@'127.0.0.1';
   GRANT SELECT ON hotel_reservation.reservation_audit TO 'hotel_app'@'127.0.0.1';
   GRANT SELECT ON hotel_reservation.v_reservation_report TO 'hotel_app'@'127.0.0.1';
   GRANT EXECUTE ON PROCEDURE hotel_reservation.book_room TO 'hotel_app'@'127.0.0.1';
   GRANT EXECUTE ON PROCEDURE hotel_reservation.change_reservation_status TO 'hotel_app'@'127.0.0.1';
   ```

4. Apply [`07_portal_grants.sql`](database/07_portal_grants.sql) after the app account exists. For the local demo, import [`08_rooms_and_demo_staff.sql`](database/08_rooms_and_demo_staff.sql) to add the 48-room catalogue and a demo-only staff account. The sample sign-in is documented in the seed script.

When upgrading an installation with the base schema and grants already applied, back up the database and run `06_guest_portal.sql` followed by `07_portal_grants.sql`. The migration preserves existing guest, room, reservation, and audit IDs.

If phpMyAdmin has trouble importing a script with routines, use the XAMPP MariaDB client. Run one command per file in the same order, substituting your MariaDB port and script path.

```powershell
& C:\xampp\mysql\bin\mysql.exe -h 127.0.0.1 -P 3306 -u root -p -e "source database/01_schema.sql"
```

### Run the demo

On a fresh checkout, copy [`config.example.php`](config.example.php) to `config.local.php`. Set the MariaDB port and password before starting the server.

```powershell
Copy-Item config.example.php config.local.php
& C:\xampp\php\php.exe -S 127.0.0.1:8080 -t public
```

Open [Garden Stay locally](http://127.0.0.1:8080/). To create a staff account, run the command below in a second PowerShell 7 window and enter a password of 12–72 bytes at the prompt.

```powershell
Read-Host 'Staff password' -MaskInput | & C:\xampp\php\php.exe scripts/create-admin.php desk@example.test 'Front desk'
```

| Route | Purpose |
| --- | --- |
| `/` and `rooms.php` | Home, room preview, and room catalogue |
| `booking.php` | Availability and reservation creation |
| `register.php` and `signin.php` | Guest registration and sign-in |
| `staff-login.php` | Staff sign-in. The home route becomes the staff desk after sign-in. |
| `account.php`, `reservations.php`, and `payments.php` | Account, reservations, and mock payments |
| `guests.php` and `audit.php` | Staff-only guest directory and reservation audit log |

For a guest demo, register a fictional account, book a room, and try a mock payment. For a staff demo, book a stay starting today, confirm it, check in, check out, and review the audit log. Create a separate booking and cancel it to show how availability changes.

## Configuration

| Setting | Default or example | Purpose |
| --- | --- | --- |
| `host` | `127.0.0.1` | MariaDB host |
| `port` | `3306` | MariaDB port. Set it to `3307` if that is the port configured in XAMPP. |
| `database` | `hotel_reservation` | Database name |
| `username` | `hotel_app` | Application account with the project grants |
| `password` | Your local app database password | Credential for `hotel_app` |
| `HOTEL_CONTACT_EMAIL`, `HOTEL_CONTACT_PHONE` | Optional environment variables | Public hotel contact details shown in the footer |

Database settings live in the Git-ignored `config.local.php`. Set optional footer variables in the shell before starting PHP. Keep local credentials and database backups outside version control.

## Available Scripts

| Script | What it does |
| --- | --- |
| [`scripts/create-admin.php`](scripts/create-admin.php) | Creates a staff account from the CLI and reads its password from standard input. |
| [`tests/workflows.ps1`](tests/workflows.ps1) | Runs the main staff and guest integration flows against a running app. |
| [`tests/accounts-qa.ps1`](tests/accounts-qa.ps1) | Tests four guest scenarios and separate sessions for two staff accounts. |
| [`tests/concurrency.php`](tests/concurrency.php) | Verifies that two independent sessions cannot book the same room for overlapping dates. |
| [`tests/database-qa.sql`](tests/database-qa.sql) | Checks the schema and stored outcomes after the QA scenarios. |
| [`database/04_examples.sql`](database/04_examples.sql) and [`database/demo_room_activity.sql`](database/demo_room_activity.sql) | Run database reporting examples, including joins, an availability subquery, and room activity by type. |
| [`database/05_export_catalogue.sql`](database/05_export_catalogue.sql) | Exports the room catalogue as a CSV from the database server. |

## Testing

Run the integration tests against a **disposable database**. The tests create fictional guest, room, and reservation records. With the test app running, use PowerShell 7 and supply the password for a disposable staff account.

```powershell
$env:HOTEL_TEST_ADMIN_PASSWORD = Read-Host 'Test staff password' -MaskInput
pwsh -NoProfile -File tests/workflows.ps1 -BaseUrl http://127.0.0.1:8080/ -AdminEmail desk@example.test
Remove-Item Env:HOTEL_TEST_ADMIN_PASSWORD
```

The recorded QA covered guest registration and sign-in, staff sign-in, booking and status changes, room and guest management, role restrictions, mock payments, and concurrent booking. Use the evidence and DBA guides to reproduce the account scenarios, run the concurrency verifier, and check the stored data. [Test evidence](docs/test-evidence.md) · [DBA procedures](docs/dba-operations.md)

## Project Structure

```text
.
├── app/                PHP request handling, database access, and business logic
│   └── views/          Shared layouts and page templates
├── database/           Schema, portal migration, grants, demo data, and SQL examples
├── docs/               Design, administration, QA evidence, and team handoff
├── public/             PHP entry points, CSS, JavaScript, fonts, and hotel imagery
├── scripts/            Command-line staff account setup
├── tests/              HTTP scenarios, concurrency verifier, and SQL checks
└── config.example.php  Local configuration template
```

## Documentation

| Resource | Covers |
| --- | --- |
| [Documentation guide](docs/documentation-guide.md) | Final report checklist, Mermaid diagrams, and sample data dictionary and evidence entries |
| [Database architecture](docs/database-architecture.md) | Schema relationships, transaction rules, and permissions |
| [DBA procedures](docs/dba-operations.md) | phpMyAdmin demo, backup and restore, concurrency, and CSV export |
| [Test evidence](docs/test-evidence.md) | Verified workflows, database results, and reproduction steps |
| [Team handoff](docs/team-handoff.md) | Sprint deliverables, requirements, and review points for Group 10 |
