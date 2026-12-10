# Database architecture

The app uses MariaDB with InnoDB. Guest and staff sessions use the same application database account. PHP controls which records each session can view and which actions it can request. The database enforces the booking, status and mock payment rules shared by those actions.

```mermaid
erDiagram
    GUESTS o|--o| USERS : links
    GUESTS ||--o{ RESERVATIONS : makes
    ROOM_TYPES ||--o{ ROOMS : describes
    ROOMS ||--o{ RESERVATIONS : hosts
    RESERVATIONS ||--o{ RESERVATION_AUDIT : tracks
    RESERVATIONS ||--o{ PAYMENTS : receives
    USERS ||--o{ PAYMENTS : records
```

| Record | Key rules |
| --- | --- |
| `guests` and `users` | Guest profiles hold names and contact information. User accounts store password hashes and roles. Each guest login links to exactly one profile, and a profile can have at most one login. Staff accounts have the `admin` role and no guest profile link. |
| `room_types` and `rooms` | A room type owns the shared capacity and nightly PHP rate. Each room has a unique number, a type, an optional floor and a service status. The catalogue view derives occupancy from checked-in reservations. |
| `reservations` | Each reservation stores the guest, room, party size, arrival, departure, status and nightly rate at booking. The report derives the estimated total from this rate and the number of nights. |
| `reservation_audit` | Triggers record the initial pending status and each change with its previous status, new status and timestamp. |
| `payments` | Each mock attempt records its reservation, acting account, amount, method and outcome. A unique request token supports safe retries. Only successful attempts reduce the balance. |

## Transactions and permissions

- `book_room` locks the selected room and checks capacity, maintenance and overlapping active reservations before inserting the booking. Departure is exclusive, so a new stay can begin on another stay's departure date.
- `change_reservation_status` applies each status change in a transaction. The status trigger permits pending to confirmed or cancelled, confirmed to checked in or cancelled, and checked in to checked out. Check-in requires today's date to fall within the stay and the room to be in service.
- `record_mock_payment` locks the reservation, checks booking ownership or a staff role, and checks the remaining balance before writing the attempt.
- Give the app account routine execution privileges and read access to reservation, audit and payment records. The base grants and portal grants allow separate guest, room and account management without giving the application account direct write access to reservation, audit or payment records.
- Use `v_room_catalogue` for inventory and `v_reservation_report` for stay reporting. The [example queries](../database/04_examples.sql) cover active bookings, rooms with zero bookings, tonight's availability and the report view.

Start with the [installation order and grants](../README.md). Use the [database administration procedures](dba-operations.md) for backup, restore, concurrency and CSV export. The [test evidence](test-evidence.md) records the account and query checks.
