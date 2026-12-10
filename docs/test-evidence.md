# Developer test evidence

## Guest portal and room catalogue upgrade

On **December 10, 2026 (Asia/Manila)**, the workflow suite and the simultaneous-booking test passed against a disposable MariaDB schema after applying the portal migration twice. The original demo reservation retained its two audit entries.

| Area | Observed result |
| --- | --- |
| Accounts and access | Staff could manage guest records and room types. A newly registered guest could book under their own guest record and could only see their own reservations. Guest requests to the staff directory and to change reservation status returned HTTP 403. |
| Rooms and availability | A custom room type used the fallback photo. Room edits preserved the search filter, and a shared type change updated capacity and price. Maintenance excluded the room from availability. |
| Payments | A booking owner recorded both a failed and a successful mock payment. A failed payment left the balance intact. Replaying a successful request did not create a duplicate. The database rejected another guest’s booking and amounts above the balance. Staff could see the payment history. |
| Reservation lifecycle | Confirmation, cancellation, check-in, checkout, overlap prevention, and the audit history still passed. Two simultaneous booking sessions produced one reservation and one audit entry. |

The latest application and concurrency checks passed on **December 7, 2026 (Asia/Manila)** using XAMPP PHP **8.2.12**, MariaDB **10.4.32** and PowerShell 7. The tests installed the schema, routines and demo data in a temporary database on the local server. The app used a temporary account with the same grants as `hotel_app`. All test records were fictional.

## Latest application and integration checks

| Check | Observed result |
| --- | --- |
| Fresh database setup | `01_schema.sql`, `02_logic.sql` and `03_demo.sql` executed successfully. The app started against the resulting schema. |
| Page routes | Home, Book a room, Reservations, Guests and Rooms loaded directly. The browser checks covered the shared navigation, mobile reservation cards, Back, Forward and refresh. |
| Guests | Created, displayed and edited a guest. The app rejected a duplicate email and an invalid CSRF token. |
| Rooms and search | Created a room with a custom type and confirmed its illustrative photo fallback loaded. Searched by package and room number, confirmed the no-results message, and saved a room edit without losing the active filter. The updated nightly rate displayed as PHP 1,700.00. |
| Booking | Checked availability, created a pending reservation and confirmed it remained visible on the Reservations page after refresh. The app rejected a stale availability check, invalid dates, a party over room capacity and an overlapping booking. The browser also cleared the selected room and disabled booking when the party size changed. |
| Reservation status and activity | Confirmed, checked in and checked out a reservation. The app rejected an invalid transition and early check-in. Adjacent stays and rebooking after cancellation worked. Checkout released availability, the history recorded the transition, and the report displayed a PHP 3,400.00 estimate for a two-night stay. |
| Simultaneous room booking | Two independent sessions waited on the same InnoDB room lock. After release, one session created a reservation and the other received “This room is already reserved for those dates.” The database contained exactly one reservation and one audit row for the test room. |
| Syntax | The PHP files passed `php -l`. The booking script passed `node --check`. |

## Earlier database administration checks

These checks were recorded against the original database implementation. The latest application run refreshed the HTTP and simultaneous-booking evidence above.

| Check | Observed result |
| --- | --- |
| Inner join, left join, subquery and view | The inner join returned the seeded booking. The left join counted one active stay for room 101 and zero for rooms 202 and 301. The availability subquery returned rooms 202 and 301. The seeded two-night booking showed PHP 3,600.00. |
| Backup and restore | A dump restored to a separate MariaDB instance with matching counts at restore time: 9 reservations, 15 audit events, 9 reporting view rows, 2 routines and 3 triggers. A new booking and confirmation on the restored instance produced two audit entries. Counts include fixtures created during repeated verification runs. |
| CSV export | The server exported the catalogue with the specified columns and formatting. The first record was `"101","Standard",2,1800.00`. |

## Reproduce

1. Follow the [setup instructions](../README.md) on a disposable instance. Open the front desk in a browser for the demo and use the two PowerShell terminals below to rerun the HTTP checks. Test scripts create fictional records and leave them available for inspection.
2. In the first terminal, start the server from the repository root.

   ```powershell
   & C:\xampp\php\php.exe -S 127.0.0.1:8080 -t public
   ```

3. In the second terminal, run the HTTP workflow suite using PowerShell 7.

   ```powershell
   $env:HOTEL_TEST_ADMIN_PASSWORD = Read-Host 'Test admin password' -MaskInput
   pwsh -NoProfile -File tests/workflows.ps1 -AdminEmail desk@example.test
   ```

4. Run the two-session verifier and the administrative checks using the [DBA procedures](dba-operations.md). Reservation IDs and row counts vary by run.
