# Developer test evidence

## Final account and database QA

**December 10, 2026 (Asia/Manila)** · XAMPP PHP 8.2.12, MariaDB 10.4.32 and PowerShell 7. The QA run used a fresh schema with the same database privileges as the app. Two staff accounts were created through the project's staff setup script, and four guests registered and signed in through the site. Each guest and staff member used a separate session.

| Guest | Scenario | Recorded result |
| --- | --- | --- |
| QA Solo | Booked room 104 for two nights with one guest and paid the PHP 3,600.00 mock balance in full. Staff one confirmed and checked out the stay. Staff two checked it in. | The room showed as occupied after check-in. The booking ended as checked out with four audit events. Staff could find it by its displayed reservation reference. |
| QA Cancel | Booked room 105 for two guests. Staff two confirmed the reservation and the booking owner cancelled it. | The cancelled stay remained visible in the owner's history. Its dates became available again. |
| QA Adjacent | Attempted an overlapping booking for room 105 from an earlier availability result, then selected dates starting on the other stay's departure date. | MariaDB rejected the overlap and accepted the adjacent stay. This guest could neither see nor cancel the other guest's reservation. |
| QA Family | Booked room 302 for five guests. Simulated a failed PHP 500.00 transfer and a successful PHP 500.00 cash payment. | The booking remained pending. A PHP 7,800.00 stay had a PHP 7,300.00 balance. Guest access to the directory and audit page returned HTTP 403. Staff could read the payment history. |

The workflow suite also passed guest and room creation and editing, search and floor filters, shared room pricing, maintenance, booking date and capacity validation, invalid status and early check-in handling, refresh persistence, payment replay and staff-only access. Each sign-in page rejected the wrong account role. The independent-session test committed one reservation and one audit row when two sessions competed for the same room and dates.

| Database check | Observed result |
| --- | --- |
| Install and migration | Reapplying the portal migration and the room seed yielded 48 rooms, four floors and five room types before test fixtures. The original reservation retained its initial audit history. |
| Structure and integrity | Seven base tables, two views, three procedures, three triggers and seven foreign keys. Zero overlapping active stays, missing initial audit rows or reservations with successful payments above their total. |
| Reporting and permissions | The inner join, left join, tonight-availability subquery and reservation view returned results. The four guest outcomes and balances matched the database. The app SQL account was denied direct deletes on reservations, audit entries and payments. |
| Export and recovery | The catalogue export contained 50 rows, including two rooms added by test fixtures. Restore into a second schema reproduced counts for all seven tables and the SQL check results. A new booking and confirmation produced two audit entries after restore. |
| Existing local installation | The home page returned HTTP 200 and rendered the room preview. Read-only SQL confirmed 48 rooms, four floors and five room types, with zero violations in the three integrity checks above. The QA accounts and bookings were isolated from this database, and temporary schemas and backups were removed. |

This run covers HTTP, SQL and mock payments on the local XAMPP setup. It does not cover payment gateways or deployment on a separate host.

## Guest portal and room catalogue upgrade

On **December 10, 2026 (Asia/Manila)**, the workflow suite and the simultaneous-booking test passed against a disposable MariaDB schema after applying the portal migration twice. The original demo reservation retained its two audit entries.

| Area | Observed result |
| --- | --- |
| Accounts and access | Staff could manage guest records and room types. A newly registered guest could book under their own guest record and could only see their own reservations. Guest requests to the staff directory and to change reservation status returned HTTP 403. |
| Rooms and availability | A custom room type used the fallback photo. Room edits preserved the search filter, and a shared type change updated capacity and price. Maintenance excluded the room from availability. |
| Payments | A booking owner recorded both a failed and a successful mock payment. A failed payment left the balance intact. Replaying a successful request did not create a duplicate. The database rejected another guest’s booking and amounts above the balance. Staff could see the payment history. |
| Reservation lifecycle | Confirmation, cancellation, check-in, checkout, overlap prevention, and the audit history still passed. Two simultaneous booking sessions produced one reservation and one audit entry. |

The original application and concurrency checks passed on **December 7, 2026 (Asia/Manila)** using XAMPP PHP **8.2.12**, MariaDB **10.4.32** and PowerShell 7. The tests installed the schema, routines and demo data in a temporary database on the local server. The app used a temporary account with the same grants as `hotel_app`. All test records were fictional.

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

4. On a fresh, disposable installation with the 48-room seed, create two staff accounts using the [staff setup script](../README.md#run-the-demo). Run the four-guest suite once per seeded database so earlier fixtures cannot occupy the rooms it tests.

   ```powershell
   $env:HOTEL_TEST_ADMIN_PASSWORD = Read-Host 'First test staff password' -MaskInput
   $env:HOTEL_TEST_SECOND_ADMIN_PASSWORD = Read-Host 'Second test staff password' -MaskInput
   pwsh -NoProfile -File tests/accounts-qa.ps1 -BaseUrl http://127.0.0.1:8080/ -StaffOneEmail qa-staff-one@example.test -StaffTwoEmail qa-staff-two@example.test
   ```

5. Select the disposable database and run [the read-only SQL checks](../tests/database-qa.sql). Compare the statuses and balances with the observed outcomes above. Run the two-session verifier, example queries, CSV export and backup and restore checks using the [DBA procedures](dba-operations.md). Reservation IDs and row counts vary by run.
