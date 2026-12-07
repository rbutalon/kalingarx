# Assessment and live demonstration

KalingaRx follows the proposed medication journal for elderly patients and family caregivers. Its goal under SDG 3, Good Health and Well-being, is to make a daily routine easier to follow and let families recognize gaps in the record. The journal reports what people log. A pending dose stays pending until the patient records it.

## Web application requirements

| Requirement in the final guidelines | Evidence to show |
| --- | --- |
| Proposal, service need and SDG | Use the patient-to-caregiver handoff below. Show how a recorded dose replaces the need to ask whether it was logged. |
| Laravel, Eloquent, migrations and persistent storage | Controllers and named policies handle the requests. SQLite stores users, caregiver links, medications, schedules, dose logs and notifications. Reload the journal to show the saved result. |
| Registration, authentication and roles | Register both roles. A patient grants or revokes access. A linked caregiver manages the plan. Only the patient records a dose. |
| Resource CRUD and documented REST API | Add, read, edit and retire a medication. Inspect the HTTP methods and responses in browser Network tools and the [API reference](api.md). |
| Validation, errors and secure handling | Try an invalid email address or a schedule end date before its start. Show the validation message. Explain password hashing, session authentication, CSRF protection, scoped resource access and the access-revocation test. |
| Responsive interface, Blade and CSS framework | Open the React dashboard at phone, tablet and desktop widths. Open **Printable plan** to show the responsive Blade/Tailwind view. Laravel's own /dashboard also provides a server-rendered plan directory. |

## Live sequence

1. Introduce the problem with a question a family might ask at the end of the day. “Which doses have been recorded, and which are still pending?” Open a patient and caregiver account in separate browser profiles using fictional records.
2. Verify the caregiver’s email. From the caregiver dashboard, send a request to the patient's registered email. Switch to the patient dashboard and approve it without typing. Open Care team on both accounts to show the connection.
3. As the caregiver, select the patient, create a fictional medication and add a schedule for today's date and current journal time. Open the printable plan and return to the journal. If demonstrating a timed reminder, keep the scheduler running and allow one minute for the check.
4. As the patient, open the bell to see the schedule change. Open the dashboard and calendar, record the dose, and refresh. In the caregiver session, open the dose update and follow it into the same patient's history.
5. Edit the schedule, then remove the medication. Show that the recorded dose still has its original name, amount and time. Remove the caregiver's access and refresh their session to demonstrate the permission change.
6. Show the email using the local log mailer with fictional accounts. Explain that provider delivery uses the Brevo API and a running queue worker. Show that each account can disable email and continue using its inbox.

## Discussion and QA

- **How does editing a schedule preserve history?** Each occurrence stores the medication name and amount at the time. Schedule changes regenerate eligible pending occurrences and keep recorded ones.
- **What happens on a retry?** A recorded dose can receive the same status again. Conflicting edits return HTTP 409. Scheduled reminders have a unique recipient/event key, so overlapping checks do not create additional inbox entries.
- **What happens after access is removed?** Reads and writes consult the patient-caregiver relationship on the server. Revocation clears that patient's caregiver alerts. Queued mail checks access and email preferences before delivery.
- **How is it tested?** Run the backend tests with an isolated SQLite database and array mailer using the repository's phpunit.xml. Run frontend lint and both production builds. Exercise the live sequence with separate sessions at phone, tablet and desktop widths. Demonstrate one successful update and one rejected request.
- **How does the weekly review work?** Select a day under Dose history to show the difference between a recorded missed dose and an unrecorded pending dose. In Notification settings, show how the patient can adjust the catch-up period for a delayed reminder.
- **What could come next?** A patient could choose a date range to print a dose history for an appointment. A larger text option could make the calendar easier to read on small screens.

The grading split is 50% web application, 40% presentation and 10% peer evaluation and Q&A. Assign a speaker to each part of the live sequence, invite peers to try a task, and record their actual feedback during the presentation.

## Verification for this revision

The backend suite passed 48 tests with 351 assertions using isolated SQLite and local test mail. It covered the database queue, suppression of a revoked caregiver's queued email, weekly records, reminder timing across midnight, and expired and reused reset links. Frontend lint and both production builds passed. The Brevo tests simulate accepted and rejected API calls for journal and verification emails.

A two-account Chrome walkthrough covered a 360px patient screen, a 768px caregiver history view and a 1200px caregiver dashboard. It checked the calendar, medication and schedule edits, rendered print styles, inbox read state, email opt-out after reload, patient selection from an alert and access revocation. A second two-account walkthrough checked verified caregiver search, both request directions, keyboard activation, and mobile dashboard approval at enlarged text size. External Brevo delivery still needs verification with the chosen sender account.
