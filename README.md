# Hotel Reservation and Management System

Group 10 · COMP 018 Database Administration

A local front-desk app for managing guests, rooms and reservations. Staff can check availability, create a booking, confirm or cancel it, and check guests in and out. MariaDB prevents overlapping active reservations and records status changes in an audit log.

## Run the demo

You need PHP 8.2 or later with `pdo_mysql` and `mbstring`, and a MariaDB server. The demo was built for XAMPP on Windows and targets its MariaDB engine. phpMyAdmin is used to install and inspect the database. PHP connects directly to MariaDB through PDO.

1. Start MySQL in the XAMPP Control Panel. Start Apache if you plan to use phpMyAdmin. Open the local phpMyAdmin page and import [01_schema.sql](database/01_schema.sql) and [02_logic.sql](database/02_logic.sql) in that order. Use an account with schema and routine creation privileges. Run each file once on a fresh project database.
2. Import [03_demo.sql](database/03_demo.sql) once to add fictional rooms, guests and a confirmed booking for the current dates. Use the SQL tab to run [04_examples.sql](database/04_examples.sql) for the joins, availability subquery and reporting view.
3. In phpMyAdmin's SQL tab, run the commands below using a strong local password in place of `your-local-password`. The app account can read booking data and execute the routines. The routines own the writes to reservations and audit rows. Run the block once on a fresh instance.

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

4. In PowerShell from the repository root, copy the example config. Edit the local copy with your database port and the password you set. Git ignores `config.local.php`.

```powershell
Copy-Item config.example.php config.local.php
& C:\xampp\php\php.exe -S 127.0.0.1:8080 -t public
```

5. Open [the local front desk](http://127.0.0.1:8080/). This demo uses a single local staff workflow and fictional data. Keep its web server bound to loopback.

For command-line SQL setup from the repository root, use the XAMPP `mysql.exe` client and run one command per script. The client prompts for the administrator's password. On a phpMyAdmin import issue involving routines or `DELIMITER`, use this option.

```powershell
& C:\xampp\mysql\bin\mysql.exe -h 127.0.0.1 -P 3306 -u root -p -e "source database/01_schema.sql"
& C:\xampp\mysql\bin\mysql.exe -h 127.0.0.1 -P 3306 -u root -p -e "source database/02_logic.sql"
& C:\xampp\mysql\bin\mysql.exe -h 127.0.0.1 -P 3306 -u root -p -e "source database/03_demo.sql"
```

## Demo and team handoff

- **Front desk demo.** Add or edit a guest and room. Search availability for a stay starting today, book, confirm, check in and check out. Create a second booking and cancel it to show that its dates become available again. Open **Recent reservation activity** to see the audit events.
- **Developer sprints and next steps for each teammate.** [Team handoff](docs/team-handoff.md)
- **Backup, restore, concurrency and CSV export.** [DBA procedures](docs/dba-operations.md)
- **What passed and how to reproduce it.** [Test evidence](docs/test-evidence.md)
