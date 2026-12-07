# Developer test evidence

Executed on **December 7, 2026 (Asia/Manila)** using XAMPP PHP **8.2.12** and MariaDB **10.4.32**. The tests ran on loopback against a disposable MariaDB database with fictional data. The PHP application used the limited `hotel_app` credentials. SQL installation and administrative checks used the MariaDB command-line client. The setup guide also describes phpMyAdmin import.

| Check | Observed result |
| --- | --- |
| Schema and stored logic | `01_schema.sql`, `02_logic.sql` and `03_demo.sql` executed successfully. Seed booking #1 appeared in the view as confirmed, with two nights at PHP 1,800.00 and an estimate of PHP 3,600.00. |
| Inner join, left join, subquery and view | The inner join returned the seeded booking. The left join counted one active stay for room 101 and zero for rooms 202 and 301. The availability subquery returned rooms 202 and 301. |
| Guest and room HTTP workflows | Created, displayed and edited both record types. Duplicate guest email and an invalid CSRF token were rejected. |
| Reservation HTTP workflows | Availability reflected active bookings. A pending booking blocked overlaps. Capacity, invalid dates, invalid transitions and early check-in were rejected. Adjacent stays were accepted. Cancellation and checkout released availability. Confirmation, check-in and checkout appeared in the audit history. The view displayed a PHP 3,400.00 estimate for the two-night test booking. |
| Simultaneous room booking | InnoDB showed two independent booking sessions blocked on the same room lock. After release, reservation #9 was created and the other caller received “This room is already reserved for those dates.” Exactly one reservation and one audit row were committed for that room. |
| Backup and restore | A dump restored to a separate MariaDB instance with matching counts at restore time: 9 reservations, 15 audit events, 9 reporting view rows, 2 routines and 3 triggers. A new booking and confirmation on the restored instance produced two audit entries. Counts include fixtures created during repeated verification runs. |
| CSV export | The server exported the catalogue with the specified columns and formatting. The first record was `"101","Standard",2,1800.00`. |
| PHP syntax | All committed PHP files passed `php -l`. |

## Reproduce

1. Follow the [setup instructions](../README.md) on a disposable instance. Open the front desk in a browser for the demo and use the two PowerShell terminals below to rerun the HTTP checks. Test scripts create fictional records and leave them available for inspection.
2. In the first terminal, start the server from the repository root.

   ```powershell
   & C:\xampp\php\php.exe -S 127.0.0.1:8080 -t public
   ```

3. In the second terminal, run the HTTP workflow suite using PowerShell 7.

   ```powershell
   pwsh -NoProfile -File tests/workflows.ps1
   ```

4. Run the two-session verifier and the administrative checks using the [DBA procedures](dba-operations.md). Reservation IDs and row counts vary by run.
