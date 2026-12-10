# Hotel Reservation and Management System

Group 10 · COMP 018 Database Administration

A local hotel booking site and front desk. Guests can create an account, book available rooms, and record mock payments on their own bookings. Administrators manage guests, room types, physical rooms, reservations, and mock payments. MariaDB prevents overlapping bookings and records status changes in an audit log.

## Run the demo

You need PHP 8.2 or later with `pdo_mysql` and `mbstring`, and a MariaDB server. The demo was built for XAMPP on Windows and targets its MariaDB engine. phpMyAdmin is used to install and inspect the database. PHP connects directly to MariaDB through PDO.

1. Start MySQL in the XAMPP Control Panel. Start Apache if you plan to use phpMyAdmin. Open the local phpMyAdmin page and import [01_schema.sql](database/01_schema.sql) and [02_logic.sql](database/02_logic.sql) in that order. Use an account with schema and routine creation privileges. Run each file once on a fresh project database.
2. Optionally import [03_demo.sql](database/03_demo.sql) once while the schema is still at its original version. Then import [06_guest_portal.sql](database/06_guest_portal.sql). For an existing installation, back up the database and start at `06_guest_portal.sql`. It preserves guest, room, reservation, and audit IDs and moves room prices and capacities to shared types.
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

4. Import [07_portal_grants.sql](database/07_portal_grants.sql) after the app user exists. On an existing installation, run it immediately after step 2. Run [04_examples.sql](database/04_examples.sql) after the portal migration if you want to review the joins and availability query. From PowerShell in the project root, copy the example config on a fresh installation and edit the local port and password. Git ignores `config.local.php`.

```powershell
Copy-Item config.example.php config.local.php # Fresh installations only
& C:\xampp\php\php.exe -S 127.0.0.1:8080 -t public
```

5. Import [08_rooms_and_demo_staff.sql](database/08_rooms_and_demo_staff.sql) to load the 48-room inventory (five room types over four floors) and an optional **demo-only** staff account, `frontdesk@hotel.test` / `DeskDemo-2026!`. Delete or re-password that account before any real use.

   Pages: `staff-login.php` (staff), `signin.php` and `register.php` (guests), `audit.php` (staff audit log).

6. In a second PowerShell window, create the first staff account from the project root, using a unique email and a password of at least 12 bytes. Sign in with it at [the staff sign-in page](http://127.0.0.1:8080/staff-login.php). Guests register in the app using an email that does not already belong to a guest record. For a fresh database without demo data, create a room type before adding a room.

```powershell
Read-Host 'Staff password' -MaskInput | & C:\xampp\php\php.exe scripts/create-admin.php desk@example.test 'Front desk'
```

For command-line SQL setup from the repository root, use the XAMPP `mysql.exe` client and run one command per script. The client prompts for the administrator's password. On a phpMyAdmin import issue involving routines or `DELIMITER`, use this option.

```powershell
& C:\xampp\mysql\bin\mysql.exe -h 127.0.0.1 -P 3306 -u root -p -e "source database/01_schema.sql"
& C:\xampp\mysql\bin\mysql.exe -h 127.0.0.1 -P 3306 -u root -p -e "source database/02_logic.sql"
& C:\xampp\mysql\bin\mysql.exe -h 127.0.0.1 -P 3306 -u root -p -e "source database/03_demo.sql"
& C:\xampp\mysql\bin\mysql.exe -h 127.0.0.1 -P 3306 -u root -p -e "source database/06_guest_portal.sql"
```

Use your configured port for these commands. Create the app account before applying `07_portal_grants.sql`.

To display the hotel's public contact details in the footer, set `HOTEL_CONTACT_EMAIL` and `HOTEL_CONTACT_PHONE` in the PowerShell session before starting PHP. Use the hotel's actual public email address and telephone number.

## Demo and team handoff

- **Front desk demo.** Add or edit a guest and room. Search availability for a stay starting today, book, confirm, check in and check out. Create a second booking and cancel it to show that its dates become available again. Open **Audit Log** to see the audit events.
- **Guest demo.** Create a guest account, book a room and open Payments to simulate a successful or failed payment. Successful entries reduce the balance. All payments are fictional. To protect past bookings, registration does not claim existing staff-created guest records by email. Pending holds stay active for their booked dates until staff cancel them or complete the stay.
- **Developer sprints and next steps for each teammate.** [Team handoff](docs/team-handoff.md)
- **Schema relationships, transaction rules and account permissions.** [Database architecture](docs/database-architecture.md)
- **Backup, restore, concurrency and CSV export.** [DBA procedures](docs/dba-operations.md)
- **What passed and how to reproduce it.** [Test evidence](docs/test-evidence.md)
