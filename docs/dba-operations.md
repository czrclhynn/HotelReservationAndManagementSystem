# Database administration demo

## phpMyAdmin query demo

Open the `hotel_reservation` database in phpMyAdmin, select the **SQL** tab, paste the [room activity query](../database/demo_room_activity.sql) and click **Go**. The inner join identifies each room's type. The left join keeps inventory in the report even if it has no active reservations. The report counts reservations in pending, confirmed and checked-in status across all booked dates. Each room is counted once, even when it has multiple reservations. The query is read-only and shows no guest details.

For separate inner join, left join, subquery and reporting view examples, use [`04_examples.sql`](../database/04_examples.sql).

## Command-line setup

Use the same MariaDB client family as the server. XAMPP supplies executables called `mysqldump` and `mysql` in `C:\xampp\mysql\bin`. Run these commands from Command Prompt or a shell where those binaries are on PATH. Replace the port and account with your installation values. Use the database owner or a designated backup account with the privileges required for routines, triggers, views and data.

## Backup and restore

```text
mysqldump -h 127.0.0.1 -P 3306 -u root -p --single-transaction --routines --triggers --databases hotel_reservation --result-file=hotel_reservation.sql
```

`--single-transaction` takes a consistent snapshot of the InnoDB tables. Pause schema changes during the dump. Keep the backup outside the Git repository and protect it as guest data. The dump contains schema and data, including views, procedures and triggers, plus the database creation and selection statements.

Restore to a fresh test instance and port first. The dump targets the database name `hotel_reservation` and can replace tables of the same name on the destination. Use the original database object owner or have the administrator handle the definer accounts when restoring elsewhere.

```text
mysql -h 127.0.0.1 -P 3307 -u root -p -e "source hotel_reservation.sql"
mysql -h 127.0.0.1 -P 3307 -u root -p -e "SELECT COUNT(*) FROM hotel_reservation.v_reservation_report; SHOW TRIGGERS FROM hotel_reservation; SHOW PROCEDURE STATUS WHERE Db='hotel_reservation';"
```

Compare reservation and audit row counts with the backup source and run a sample booking and status change before relying on the restore. Configure the app account separately on the restore instance because the application database dump excludes server user accounts and grants.

## Concurrency

If two staff members request the same room for overlapping dates, availability search can show the room to both before either booking commits. The final decision is made in `book_room`:

```sql
START TRANSACTION;
SELECT t.capacity, t.nightly_rate, r.service_status
FROM rooms AS r JOIN room_types AS t ON t.id = r.room_type_id
WHERE r.id = 1 FOR UPDATE;
-- The procedure checks the latest overlapping active reservations using a locking read.
-- Insert the pending booking and audit event, then COMMIT.
-- On a conflict, SIGNAL SQLSTATE '45000' and ROLLBACK via the exit handler.
```

Run the [two-session verifier](../tests/concurrency.php) against the disposable demo database. It holds the room lock, checks MariaDB's InnoDB lock-wait tables from a separate account with the `PROCESS` privilege, releases the lock, and verifies the final rows. The two bookings use the same limited account and stored procedure as the web app. The verifier connects directly to MariaDB because the PHP development web server on Windows handles requests one at a time. [MariaDB locking read documentation](https://mariadb.com/docs/server/reference/sql-statements/data-manipulation/selecting-data/for-update)

```powershell
$env:HOTEL_TEST_DBA_USER = 'root'
$env:HOTEL_TEST_DBA_PASSWORD = Read-Host 'Local DBA password (Enter if blank)' -MaskInput
try {
    & C:\xampp\php\php.exe tests/concurrency.php
} finally {
    Remove-Item Env:HOTEL_TEST_DBA_PASSWORD -ErrorAction SilentlyContinue
    Remove-Item Env:HOTEL_TEST_DBA_USER
}
```

## Room catalogue export

Staff can send the room catalogue to another office for rate review. Run [the export script](../database/05_export_catalogue.sql) as a DBA on a demo or authorized database. It exports room number, room type, capacity and nightly rate in that order. The UTF-8 CSV uses commas, optional double quotes and CRLF line endings and contains no header. It does not include guest data.

First run `SHOW VARIABLES LIKE 'secure_file_priv';` and use an allowed path on the **server**, with forward slashes on Windows. The default script destination is relative to the MariaDB data directory. The server account needs write permission to the destination, and the SQL account needs the `FILE` privilege. For each export, choose a filename that does not exist. In phpMyAdmin, use the SQL tab to run the script.
