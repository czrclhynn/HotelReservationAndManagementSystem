# Developer handoff

The app implements a local front desk for the **Hotel Reservation and Management System**, Group 10, COMP 018. Use the implementation below as the starting point for the Architect and Analyst reviews. The role schedule and the course template supplied by the group define the deliverables. The template contains examples for other systems. The app applies the requirements to hotel operations.

## Developer sprint deliverables

| Sprint and Developer deadline | Implemented work | Where to review |
| --- | --- | --- |
| 1 · Dec 7 | Mapped front desk features to database operations and identified which rules need group review. | Requirements map below |
| 2 · Dec 9 | Set up the PHP/PDO app, local configuration, and MariaDB/phpMyAdmin install sequence. | [Setup](../README.md), [connection](../app/database.php), [configuration](../config.example.php) |
| 3 · Dec 11 | Added guest and room creation, listing and editing. Added availability search, reservation creation and reading, and database-backed status updates. | [Front-desk routes](../app/desk.php), [application operations](../app/hotel.php) |
| 4 · Dec 13 | Integrated confirmation, cancellation, check-in and check-out. Used prepared statements, a report view, routines, transaction rollback, and audit and validation triggers. | [SQL logic](../database/02_logic.sql), [advanced SQL examples](../database/04_examples.sql) |
| 5 · Dec 15 | Ran integration checks against the selected server, including the simultaneous-booking case, and prepared repeatable demo and evidence instructions. | [Evidence](test-evidence.md), [test scripts](../tests/) |

## Requirements map and review decisions

| Front-desk need | System behavior and database dependency |
| --- | --- |
| Maintain guest records | Create, list and edit names, unique email addresses and optional phone numbers in `guests`. |
| Maintain room inventory | Create, list and edit room numbers, types, capacities and nightly rates in `rooms`. Capacity changes apply to new reservations. Each reservation keeps the nightly rate quoted at booking. |
| Find a room | Check party size and the date window against `rooms` and active `reservations`. Arrival is inclusive and departure is exclusive. Two stays can share a checkout/check-in date. |
| Create a reservation | `book_room` validates dates, guest, capacity and overlaps inside one transaction. A pending booking holds the room for its reserved dates until cancellation or checkout. |
| Handle the stay | Pending can become confirmed or cancelled. Confirmed can become checked in during its stay window, or cancelled. Checked in can become checked out. Checked out and cancelled are final. |
| Review booking activity | `v_reservation_report` joins room, guest and reservation details and exposes an estimated room total in PHP. `reservation_audit` records creation and accepted status changes. |

The upgraded local demo combines the architect's guest and admin accounts, shared room types, room service status, and mock payments with the analyst's reservation audit and explicit check-in and checkout. A guest account links to a guest record, and reservations keep the original guest and room references. Occupancy follows check-in and checkout. Dates use Asia/Manila, and the demo supports one hotel and one room per reservation. Pending holds use manual cancellation, early checkout is allowed, and booking changes still require cancellation and rebooking. If those policies change, update the SQL, app validation, and tests together.

## Database Architect

1. Start with [the schema](../database/01_schema.sql) and [the database logic](../database/02_logic.sql). Draw the ERD from these relationships: a guest can have many reservations, a room can have many reservations over time, and a reservation can have many audit events. Every reservation references exactly one guest and one room. Every audit row references one reservation.
2. Build one data dictionary table per database table using the course template. Use the DDL for types, lengths, nullability, unique keys, checks and foreign keys. Use the demo script for fictional examples. Explain that guest contacts and room attributes have separate tables, the booked rate is a historical value, and audit events have their own rows.
3. Check the reservation index and constraint behavior. Run [the concurrency test](../tests/concurrency.php). Review the overlap predicate `arrival < requested_departure AND departure > requested_arrival` and the `FOR UPDATE` lock on the room row. Keep the normal booking write path through the procedure so both competing sessions lock the same row.
4. If you rename columns, change status values, or restructure tables, coordinate a single change that updates schema, SQL routines and views, seed, PHP, and tests. Use a migration if teammates already have data.

## Business Analyst

1. Draft the overview, objectives, users, scope and requirements from the requirements map. Confirm the provisional hotel rules with the group.
2. For the DFD, trace staff input through guest maintenance, room maintenance, availability checking, booking and stay updates. Show the guest, room, reservation and audit stores, and the reservation/availability results that return to the staff member.
3. Validate a booking from availability through checkout. Record the separate cancellation case and the two-staff same-room scenario. Use the [advanced SQL examples](../database/04_examples.sql) to tie each query to a specific front-desk use case.

## Documentation

1. Use the group's Word template as the final submission file. Add the Architect's ERD, data dictionary and normalization explanation and the Analyst's overview, requirements and flows to their respective sections.
2. For Section IV, use the inner and left joins, the availability subquery, the transaction in `book_room`, the report view, the parameterized procedures with `DELIMITER`, and the triggers and SQLSTATE handler. See [advanced SQL](../database/04_examples.sql) and [stored logic](../database/02_logic.sql).
3. For Section V, use the [DBA procedures](dba-operations.md) and the [test evidence](test-evidence.md). Capture phpMyAdmin or browser screenshots during the group demo if the submission needs visuals. Use only fictional records.
