# Documentation guide for Group 10

**Geena Mae Nuesca** leads documentation for Group 10. The COMP 018 submission is *Hotel Reservation and Management System — A Database Architectural Plan*.

Use the group's Word template for the final submission. This guide maps each section to the relevant teammate and repository evidence. The examples and diagrams below describe the implemented Garden Stay system and use fictional records.

## What to collect

| Section | What to include | Who supplies the material |
| --- | --- | --- |
| I. Project Overview | Objectives, users, scope, implemented features, team roles, and sprint progress | Business Analyst. Check the roles against the [README](../README.md#team--contributors). |
| II. Database Architecture and Design | ERD, data flow diagrams, and one data dictionary table for each database table | Database Architect for the ERD and dictionary. Business Analyst for the DFDs. |
| III. Database Implementation | Final DDL, keys, checks, nullability, and normalization rationale | Database Architect. Use the [base schema](../database/01_schema.sql) and [portal migration](../database/06_guest_portal.sql) together. |
| IV. Advanced SQL and Business Logic | Join examples, a subquery, transaction and rollback, a view, a parameterized procedure, a trigger, and SQL error handling | Teammate handling SQL writes and runs the examples. Documentation adds the purpose, expected result, and observed output. |
| V. Database Administration and Maintenance | Backup and restore commands, the booking lock and its verification, and a catalogue export example | Use the [DBA procedures](dba-operations.md) and [Developer QA evidence](test-evidence.md). |
| VI. Conclusion | What the system supports and which verified database rules protect those workflows | Documentation compiles the conclusion from the report and test evidence. |

## Sample project overview

> Garden Stay is a local hotel reservation and front-desk application. Guests browse rooms, check availability, book a stay, and view their own reservations. Staff manage guest profiles and room inventory, confirm or cancel bookings, and record arrivals and departures. MariaDB validates stay dates, prevents overlapping bookings for the same room, and records reservation changes in an audit log. The payment workflow uses simulated transactions for demonstration.

Use the Analyst's approved objectives and scope in the final version. Align the DFDs with the current guest portal, shared room types, mock payments, and audit workflow before submission.

## Diagrams for Section II

### Figure 1. Entity relationship diagram

The final schema has seven base tables. The diagram shows primary keys, foreign keys, selected unique fields, and cardinalities. A guest profile may exist without an account. Each guest account links to exactly one guest profile, while staff accounts have no guest profile link.

```mermaid
erDiagram
    guests o|--o| users : links
    guests ||--o{ reservations : makes
    room_types ||--o{ rooms : classifies
    rooms ||--o{ reservations : hosts
    reservations ||--o{ reservation_audit : produces
    reservations ||--o{ payments : receives
    users ||--o{ payments : records

    guests {
        int id PK
        varchar email UK
        varchar full_name
        varchar phone
    }
    users {
        int id PK
        int guest_id FK, UK
        varchar email UK
        varchar password_hash
        enum role
    }
    room_types {
        int id PK
        varchar name UK
        tinyint capacity
        decimal nightly_rate
    }
    rooms {
        int id PK
        int room_type_id FK
        varchar room_number UK
        smallint floor
        enum service_status
    }
    reservations {
        int id PK
        int guest_id FK
        int room_id FK
        date arrival
        date departure
        tinyint party_size
        decimal booked_nightly_rate
        enum status
    }
    reservation_audit {
        int id PK
        int reservation_id FK
        varchar previous_status
        varchar new_status
        timestamp changed_at
    }
    payments {
        int id PK
        int reservation_id FK
        int recorded_by FK
        char request_token UK
        decimal amount
        enum status
    }
```

### Figure 2. Level 0 DFD (context diagram)

Guest and Front Desk Staff are the two external actors. Use this diagram to show what they send to the system and receive from it.

```mermaid
flowchart LR
    G["Guest"]
    F["Front Desk Staff"]
    S(("0. Garden Stay Reservation System"))

    G -->|"Account details, room search, booking or cancellation requests, mock payment details"| S
    S -->|"Sign-in result, availability, reservation status, payment result and balance"| G
    F -->|"Sign-in, guest or room changes, stay actions, mock payment and report requests"| S
    S -->|"Sign-in result, guest and room records, reservation and payment results, audit activity"| F
```

### Figure 3. Level 1 DFD

This expands process 0 into five processes. Stores D1 and D2 each group related tables for readability. Input and output arrows show data carried between actors, processes, and stores.

```mermaid
flowchart LR
    G["Guest"]
    F["Front Desk Staff"]
    P1(("1. Manage accounts and guests"))
    P2(("2. Manage inventory and search availability"))
    P3(("3. Manage reservations"))
    P4(("4. Record mock payments"))
    P5(("5. Report reservation activity"))
    D1[("D1 Accounts and guests")]
    D2[("D2 Rooms and room types")]
    D3[("D3 Reservations")]
    D4[("D4 Audit events")]
    D5[("D5 Payments")]

    G -->|"Registration and sign-in details"| P1
    F -->|"Sign-in and guest profile changes"| P1
    P1 -->|"Sign-in result"| G
    P1 -->|"Sign-in result and guest directory"| F
    P1 -->|"New accounts and guest updates"| D1
    D1 -->|"Account and guest records"| P1

    G -->|"Room search, dates and party size"| P2
    F -->|"Inventory changes and search criteria"| P2
    P2 -->|"Catalogue and availability results"| G
    P2 -->|"Inventory and availability results"| F
    P2 -->|"Room and type updates"| D2
    D2 -->|"Rooms, rates, capacity and service status"| P2
    D3 -->|"Stay dates and reservation status"| P2

    G -->|"Booking and eligible cancellation requests"| P3
    F -->|"Bookings and status changes"| P3
    D1 -->|"Guest records"| P3
    D2 -->|"Room rules and current rates"| P3
    D3 -->|"Current and overlapping stays"| P3
    P3 -->|"Bookings and status updates"| D3
    P3 -->|"Creation and change events via triggers"| D4
    P3 -->|"Own reservations and request result"| G
    P3 -->|"Reservations and request result"| F

    G -->|"Own reservation and mock payment details"| P4
    F -->|"Reservation and mock payment details"| P4
    D1 -->|"Account role and guest link"| P4
    D3 -->|"Booked rate, dates, and status"| P4
    P4 -->|"Payment attempt and result"| D5
    D5 -->|"Payment history and successful amounts"| P4
    P4 -->|"Own payment result, history and balance"| G
    P4 -->|"Payment result, history and balance"| F

    F -->|"Audit request"| P5
    D4 -->|"Timestamped status events"| P5
    D3 -->|"Reservation references"| P5
    D1 -->|"Guest names"| P5
    D2 -->|"Room numbers"| P5
    P5 -->|"Reservation audit activity"| F
```

## Data dictionary example

Write one table per entity. Copy the installed type, nullability, defaults, and constraints from `SHOW CREATE TABLE` after the portal migration. Compare definitions against the architecture before copying them into Word.

**Example table for `room_types`**

| Field | MariaDB type | Null | Key or rule | Fictional example |
| --- | --- | --- | --- | --- |
| `id` | `INT UNSIGNED` | No | Primary key, auto-increment | `1` |
| `name` | `VARCHAR(100)` | No | Unique | `Standard` |
| `description` | `VARCHAR(500)` | No | Defaults to an empty string | `Queen bed, garden or courtyard view.` |
| `capacity` | `TINYINT UNSIGNED` | No | Greater than zero | `2` |
| `nightly_rate` | `DECIMAL(10,2)` | No | Zero or greater | `1800.00` |

**Sample normalization note**

Capacity and the current nightly rate belong to the shared room type and are stored once in `room_types`. Each physical room references that type by `room_type_id`. The nightly rate on a reservation is the quoted historical rate for that stay, so a later change to the room type preserves the original reservation total.

## SQL and evidence examples

For each example, include the business question, SQL excerpt or named database object, test input, and observed result. Label evidence from the test suite separately from any screenshots you capture for the report.

| Concept | Example to use | Result to capture |
| --- | --- | --- |
| Inner and left joins | Active booking report and room counts in [`04_examples.sql`](../database/04_examples.sql) | Match bookings to rooms and guests. Show that a room with zero bookings still appears in the left join. |
| Subquery | Tonight's availability using `NOT EXISTS` in [`04_examples.sql`](../database/04_examples.sql) | Return in-service rooms without an overlapping active stay for that date. |
| Transaction and rollback | `book_room` in the [portal migration](../database/06_guest_portal.sql) | A valid stay saves a pending reservation and an audit entry. The conflicting request rolls back. |
| View and stored procedure | `v_reservation_report` and the parameterized `book_room` definition in the [portal migration](../database/06_guest_portal.sql) | Show the calculated stay total and the reservation reference returned for a booking. Include the `DELIMITER` block with the procedure definition. |
| Trigger and error handling | `reservations_audit_update` and `reservations_guard_status` in [`02_logic.sql`](../database/02_logic.sql) | A valid status change writes an audit entry. An invalid transition raises `SQLSTATE '45000'`. |
| Backup and CSV export | Commands in the [DBA procedures](dba-operations.md) | Compare source and restored row counts and show a catalogue CSV sample without guest data. |

### Figure 4. Booking concurrency (supporting diagram for Section V)

Two database sessions request the same room for overlapping dates. The first session locks the room, and the second waits. Once the first commits, the second sees the committed reservation during its overlap check.

```mermaid
sequenceDiagram
    participant A as Session A
    participant DB as MariaDB
    participant B as Session B
    A->>DB: Call book_room for the selected room and dates
    Note over A,DB: The procedure locks the room with FOR UPDATE
    B->>DB: Call book_room for overlapping dates
    Note over DB,B: Session B waits for the room lock
    DB-->>A: Commit one pending reservation and one audit entry
    Note over DB,B: Session B acquires the lock and finds the overlap
    DB-->>B: Roll back and return SQLSTATE 45000
```

**Sample evidence entry**

Two independent sessions attempted overlapping bookings on a disposable MariaDB schema. One reservation and one matching audit entry were committed. The other session returned “This room is already reserved for those dates.” [Concurrency verifier](../tests/concurrency.php) · [Recorded QA results](test-evidence.md#final-account-and-database-qa)

## Before submitting

- Confirm the ERD and dictionary cover all seven base tables and reflect the migrated schema. The two reporting views belong in the SQL section.
- Give each diagram a figure number and caption. Insert an image export in Word and keep the Mermaid source in the repository for revisions.
- Use fictional data for screenshots and hide any private contact information, password hashes, credentials, and local configuration. Show the query and several rows of output where relevant.
- Confirm the setup, role names, status names, SQL object names, and evidence match the same version of the project. Describe mock payments and observed test outcomes accurately.
- In the conclusion, tie the verified concurrency, role restrictions, and audit history back to the objectives. Ask the Analyst, Architect, SQL teammate, and Developer to review their sections before exporting the final document.
