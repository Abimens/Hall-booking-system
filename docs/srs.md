# Software Requirements Specification (SRS)
## Hall Booking and Management System

## 1. Purpose and Intended Audience
This specification defines the detailed behavioral rules, validation logic, user permissions, and system constraints for the Hall Booking and Management System. It guides backend/frontend implementation in `src/`, database design in `diagrams/`, and test cases in `tests/`.

## 2. User Roles and Access Permissions
| Role | Permitted Actions | Restricted Actions |
| :--- | :--- | :--- |
| **Student** | Register/log in, view eligibility status, browse available rooms, create one active booking, initiate payment, view own booking/receipt history. | Cannot modify room capacities, view other students' personal data, or manually approve allocations. |
| **Hall Manager** | Create/edit hall blocks and rooms, update room status (available/maintenance), view block occupancy, verify/manage student bookings. | Cannot alter system-wide payment gateway credentials or delete audit logs. |
| **System Administrator** | Full access to user roles, eligibility rules, hall blocks, rooms, payment logs, SMS logs, and system reports. | Must authenticate via privileged admin credentials; all overrides are logged. |

## 3. Detailed Functional Specifications & Business Rules

### 3.1 Student Authentication & Eligibility Verification
* **FR-01 (Account Registration & Login):** Students must register using a valid student ID/index number, email address, phone number, and password hashed via `password_hash()`.
* **FR-02 (Eligibility Rule):** Before accessing room selection, the system must verify that the student meets hall eligibility criteria (active student status, valid gender match for gender-restricted hall blocks, and no existing active room allocation for the current academic period).
* **FR-03 (Single Active Booking Constraint):** A student may hold at most **one** active (`pending_payment` or `confirmed`) booking per academic period.

### 3.2 Hall, Block & Room Discovery
* **FR-04 (Real-Time Capacity Calculation):** Available spaces per room must equal `room_capacity - count(active_or_reserved_allocations)`. Rooms with `0` available spaces must be marked **Full** and disabled for selection.
* **FR-05 (Filtering):** Students can filter rooms by hall/block, room type (e.g., 1-in-a-room, 2-in-a-room, 4-in-a-room), gender restriction, and fee amount.

### 3.3 Transactional Booking & Concurrency Control
* **FR-06 (Atomic Room Locking):** When a student confirms a room choice, the backend must execute a MySQL database transaction (`BEGIN` / `SELECT ... FOR UPDATE` / `COMMIT`) to verify space availability and decrement available capacity atomically so two students cannot claim the last bed simultaneously.
* **FR-07 (Reservation Hold Window):** A newly created booking enters `pending_payment` status. If payment is not completed within the configured reservation window, the booking expires automatically and releases the held bed space back to available inventory.

### 3.4 Payment Processing & Webhooks/Callbacks
* **FR-08 (Payment Initialization):** The system generates a unique transaction reference (`tx_ref`), stores a `pending` payment record, and redirects the student to the payment gateway (Paystack) with the exact room fee in GHS.
* **FR-09 (Payment Verification & Rollback):** Upon callback/verification from the payment gateway:
  * If verified `success`: mark payment `paid`, update booking status to `confirmed`, assign bed/room allocation, and trigger confirmation SMS.
  * If `failed` or `abandoned`: mark payment `failed`, preserve or release the pending booking per timeout rules, and notify the student to retry.
* **FR-10 (Idempotency):** Duplicate payment callbacks with the same `tx_ref` must not create duplicate allocations or duplicate SMS alerts.

### 3.5 Automated SMS Notifications
* **FR-11 (Event Triggers):** The system sends automated SMS alerts via the SMS gateway API (Arkesel) on:
  1. Successful booking reservation (`pending_payment` instructions).
  2. Confirmed payment and final room allocation.
  3. Booking cancellation or expiration.
* **FR-12 (Notification Logging):** Every SMS attempt (recipient phone, message type, gateway response, timestamp) is logged in the database for troubleshooting without exposing API keys.

### 3.6 Hall Manager & Admin Operations
* **FR-13 (Inventory Management):** Managers can add blocks, configure room numbers, set capacities and fees, and toggle rooms under maintenance (excluding them from student booking).
* **FR-14 (Occupancy & Financial Reporting):** Dashboards display total capacity, occupied beds, available beds, pending bookings, and verified payment totals per block.

## 4. Non-Functional Requirements
* **NFR-01 Data Integrity:** All booking and payment state transitions must run inside ACID-compliant MySQL InnoDB transactions with automatic `ROLLBACK` on error.
* **NFR-02 Security:** All database queries must use prepared statements (`mysqli` parameterized queries) to prevent SQL injection; session cookies must use `HttpOnly` flags; API keys and DB credentials must stay out of version control.
* **NFR-03 Performance:** Room availability queries and dashboard loads should complete within 2 seconds under normal campus registration load.
* **NFR-04 Usability & Responsiveness:** All student and manager pages must render cleanly across desktop and mobile viewports.
