# Sprint Plans

Opoku Ware (II) Hall Booking System, AAMUSTED, Weeks 1 to 8

The project runs in three sprints. Team roles rotate every three weeks, so each member works in a different role during the project.

## Role rotation

| Role | Sprint 1 (Weeks 1 to 3) | Sprint 2 (Weeks 4 to 6) | Sprint 3 (Weeks 7 to 8) |
|------|-------------------------|-------------------------|-------------------------|
| Project manager | Abigail Mensah | Abu Kingsley | Augustine Antwi |
| Lead developer | Abu Kingsley | Augustine Antwi | Kyeremeh Histins |
| Tester | Augustine Antwi | Kyeremeh Histins | Abigail Mensah |
| Documentation lead | Kyeremeh Histins | Abigail Mensah | Abu Kingsley |

Every member also writes code in every sprint. The role decides who leads planning, technical decisions, testing or documents.

## Sprint 1: Foundation (Weeks 1 to 3)

**Goal:** have the repository, requirements and database ready so everyone can work on the same base.

- Set up the GitHub repository with src, docs, diagrams and tests folders, and add `.gitignore`.
- Write the project proposal and the SRS.
- Draw the UML diagrams (use case, class and sequence) and save them in diagrams.
- Create the database tables and seed blocks A to G with their rooms.
- Build the student identification page with the level 100 check.
- Each member makes at least one commit under their own account.

**Review:** the repository structure is complete, the SRS is approved by the team, and the level check works.

## Sprint 2: Core features (Weeks 4 to 6)

**Goal:** finish the working booking flow from block selection to room allocation.

- Show blocks, prices and available rooms.
- Build payment, the sandbox checkout and the payment callback.
- Build the allocation service and the student dashboard.
- Add the Hubtel SMS notification and its callback.
- Write the design document, the test plan and the risk register.
- Write the first automated test for the allocation rules.

**Review:** a level 100 student can book and receive a room after a sandbox payment. The design document and test plan are in the docs folder.

## Sprint 3: Admin, testing and delivery (Weeks 7 to 8)

**Goal:** finish, test and present the system.

- Build the admin dashboard.
- Test the full flow, including a level 200 applicant, a full block and a failed payment.
- Fix bugs, clean the code and make sure no credentials are in the repository.
- Complete the README with team details, setup steps and features.
- Rehearse the 10-minute demo twice with a timer.
- Each member writes a one-page reflection linking to two course units.

**Review:** everything required for the Week 8 submission is in the repository, the demo has been rehearsed, and all reflections are done.

## Definition of done

- The feature works from the browser on XAMPP.
- It is committed to GitHub with a clear commit message.
- No passwords or API keys are in the code that was pushed.
- Another team member has tried it.
