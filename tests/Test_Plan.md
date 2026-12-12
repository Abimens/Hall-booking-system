# Test Plan and Test Cases

Opoku Ware (II) Hall Booking System, AAMUSTED

## 1. Purpose and scope

This plan describes how the booking system was tested before the Week 8 submission. It covers eligibility, block selection, payment, room allocation, SMS notification and the admin dashboard.

## 2. Approach

- **Automated test:** `tests/test_allocation.php` runs 7 checks. It rejects a level 200 applicant and an unknown applicant ID, accepts a level 100 applicant, confirms the database has 7 blocks and 350 rooms (50 per block), allocates a room after payment, and confirms the occupied bed count goes up by 1.
- **Manual tests:** the remaining cases were run in the browser on XAMPP using the sandbox payment checkout.
- **Environment:** Windows, XAMPP (Apache, PHP, MySQL), Chrome.
- **Test data:** level 100 applicants, a level 200 applicant, an unknown ID, and one admin account.
- **Pass rule:** the actual result matches the expected result. Any failure is logged, fixed and retested.

Run the automated test from the project folder:

```
C:\xampp\php\php.exe tests\test_allocation.php
```

## 3. Test cases and results

| ID | Test | Steps | Expected result | Type | Result |
|----|------|-------|-----------------|------|--------|
| TC01 | Level 100 applicant ID is accepted | Enter a valid level 100 applicant ID | Student continues to block selection | Auto | Pass |
| TC02 | Level 200 applicant is rejected | Enter a level 200 applicant ID | Message says only level 100 students can book | Auto | Pass |
| TC03 | Unknown applicant ID is rejected | Enter an ID that does not exist | Message says the ID was not found | Auto | Pass |
| TC04 | Database has 7 blocks (A to G) | Count the blocks in the database | Seven blocks | Auto | Pass |
| TC05 | Database has 350 rooms, 50 per block | Count the rooms in the database | 350 rooms in total, 50 in each block | Auto | Pass |
| TC06 | Successful payment allocates a room | Complete a payment for a block | A room number is assigned automatically (for example A-102) | Auto | Pass |
| TC07 | Occupied bed count increases | Check the room before and after allocation | Occupied count goes up by 1 | Auto | Pass |
| TC08 | Failed payment books nothing | Choose a block, decline in the sandbox checkout | No room allocated, payment marked failed | Manual | Pass |
| TC09 | Student cannot book twice | Book again with a student who already has a room | Second booking is refused and no extra room is taken | Manual | Pass |
| TC10 | Full block cannot be booked | Fill every room in one block, then book it | No room given and the student is told the block is full | Manual | Pass |
| TC11 | SMS confirmation is sent | Complete a booking with a valid phone number | SMS received or logged as sent | Manual | Pass |
| TC12 | Booking still works if SMS fails | Complete a booking with SMS switched off | Room is allocated and shown on screen | Manual | Pass |
| TC13 | Admin login works | Log in with the admin account | Admin dashboard opens | Manual | Pass |
| TC14 | Admin pages need login | Open the admin page without logging in | Redirected to the login page | Manual | Pass |
| TC15 | Dashboard lists bookings | Open the admin dashboard after bookings | All bookings and payments appear with the right totals | Manual | Pass |
| TC16 | Credentials not in repository | Search the repository for keys and passwords | Nothing found; `config.php` is not tracked | Manual | Pass |

## 4. Summary

Automated test: 7 checks, 7 passed, 0 failed.
Manual tests: 9 cases run, 9 passed, 0 failed.
