# Online Exam security

This is the approved implementation plan for reducing casual cheating while students take an online exam in the Online Exam module.

The live exam path is `SmOnlineExam`. The separate `OnlineExam` module is off, so these changes apply to the core student take-exam flow.

Browser monitoring reduces casual cheating. It does not prove a student is working alone. A second device, printed notes, or another person in the room cannot be detected from the exam page.

## Approved defaults

These defaults apply unless a teacher changes them on a specific exam.

| Setting | Default |
| --- | --- |
| Security monitoring | On |
| Maximum violations | 3 |
| Action after the limit | Submit the exam |
| Count tab hidden or window minimized | On |
| Count window focus lost | On |
| Count copy, cut, or paste attempts | On |
| Focus-loss grace period | 10 seconds |
| Block copy, cut, paste, and right-click | On |
| Block question text selection | On |
| Allow typing and correction inside answer boxes | On |
| Block paste into answer boxes | On |
| Question shuffle | On, 4 times |
| Fullscreen and webcam | Out of the first implementation |

When the exam is set to **Lock**, a teacher can review the violation log and unlock the attempt. Unlock is not used when the exam is set to **Submit**.

## Technical limits

- Browser scripts can be disabled or bypassed. The server must count violations and enforce submit or lock.
- Tab hiding and window focus loss can be detected. A phone, second monitor, or another computer cannot.
- Copy and paste blocking stops the usual keyboard and mouse actions. Developer tools, screenshots, and another device still work.
- Print Screen cannot be fully blocked in a normal browser.
- Browser notifications and brief focus loss can look like leaving. A short grace period and a debounce window reduce false warnings.
- A shared exam code still confirms only that the student has the code.

## Current gaps this plan closes

- The take-exam page keeps the student sidebar and other navigation links.
- Tab switching, copy, paste, and leaving the page are not detected or recorded.
- The countdown uses the browser clock and does not submit the exam when time ends.
- Answer saving checks the exam end time, but it does not reliably stop a student who already submitted or who reopens the page.

## Implementation steps

Implement these steps in order. Each step should be complete before the next one starts.

### Step 1 — Exam security settings and violation log

Status: complete

- Store per-exam security settings, scoped to the school and academic year.
- Let a teacher set monitoring, the violation limit, the limit action, and which events count.
- Create a violation log table for later monitoring steps. Each row belongs to one school, academic year, exam, and student.
- Existing exams receive the approved defaults.

### Step 2 — Start or resume a monitored attempt

Status: complete

- When a student opens the exam, create or resume one attempt for that student and exam.
- Record the start time, attempt token, and current violation count.
- Reject entry after the attempt is submitted, locked, or past the exam end time.
- Keep the existing exam code check.

### Step 3 — Exam-page monitor

Status: complete

- Hide the sidebar and other escape links while the exam is open, and let the exam page fill the screen.
- Detect a hidden tab, minimized window, focus loss longer than the grace period, refresh, Back, and close attempts.
- Block copy, cut, paste, right-click, and drag on the exam page.
- Block selection of question text. Allow typing and correction inside answer boxes, and block paste into those boxes.
- Send a heartbeat while the exam page stays open.
- Count one hide-and-return as one violation. Ignore repeated events within a couple of seconds.

### Step 4 — Warnings and the configured limit

Status: complete

- Save each counted violation on the server.
- Show a warning modal with the detected event and the warnings remaining.
- When the server-side limit is reached, submit or lock the exam according to the exam setting.
- Keep answers already saved. Reject further answer saves after the attempt is closed.

### Step 5 — Close the attempt on the server

Status: complete

- Reject answer saves and page re-entry after submit, lock, or exam end time. once the exam is submitted redirect the students to view the result and show their result if the auto register mark is checked when create the exam. 
- If JavaScript monitoring is unavailable, refuse to treat the attempt as a normal monitored attempt.

### Step 6 — Auto-submit when exam time ends

Status: complete

- Submit the exam when the end time passes, using answers already saved.
- The browser timer is only a display. The server decides that time has ended.

### Step 7 — Teacher violation log

Status: complete

- Show the violation log during marking and results: time, event type, and warning number.
- When the exam action is Lock, let a teacher unlock the attempt or submit it as it stands.

### Step 8 — Question shuffle and school or city exams

Status: complete

1. Add question shuffle to the exam settings. The default is on, and the questions are shuffled 4 times. Each student then sees that exam's questions in the shuffled order.
2. Keep online exam data separated by school. A school exam stays inside that school. A city admin can add the same exam to selected schools in the city, choosing those schools and the class of each selected school. The module supports both a school-level exam and a city-level exam. Attempts, answers, marks, and violation logs stay with the school that owns them.

### Step 9 — Verify the end-to-end online exam

Status: complete

- Check the full exam flow: create or publish, exam code, answering, warnings, the violation limit, submit, lock, time expiry, marking, and results.
- Confirm question shuffle uses the exam setting, including the default of 4 shuffles.
- Confirm a school exam stays inside that school, and a city exam reaches only the selected schools and classes.
- Confirm marking still works and that one school cannot see another school's exam data.
- Confirm a student cannot save answers after the attempt is closed.

## Later options

These stay outside the first implementation:

- Required fullscreen
- One question per page
- Webcam snapshots or a locked-down exam browser

## Time Extension plan

Status: approved for a simple first version. Advanced options stay for later.

This plan adds an **Add Time** action to the live `SmOnlineExam` path and to city exams. It is for an interruption such as a network failure or power outage. A student cannot add time.

### What the exam does today

- An exam is one shared window. Start is `date` plus `start_time`. End is `end_date_time`, or `date` plus `end_time` when `end_date_time` is empty.
- The take-exam page counts down from the end time given when the page opened. The server decides expiry and submits unfinished attempts from answers already saved.
- A submitted attempt cannot re-enter. Marking stores the registered total on the attempt (`status = 2`, `total_marks`) and the per-question marks on the saved answers.
- A city exam copies its times onto each selected school's exam. Changing one copy later does not update the others.
- Some student, parent, and API screens still decide closed from `date` plus `end_time`, and ignore `end_date_time`.

### Simple first version

Add Time is one shared extension for the whole exam. It does not give each student a private timer.

Eligible exams:

- A published exam that has started and has not yet ended.
- A published exam whose scheduled end was within the last two hours.

Not eligible: unpublished exams, exams that have not started, cancelled exams, and exams that ended more than two hours ago.

How much time is added:

- If the exam is still active, the new end is the current end plus the added minutes.
- If the exam has already ended, the new end is the current school time plus the added minutes, so the added time is still usable.
- One Add Time action accepts 1 to 120 minutes. Add Time can be used again while the exam is still eligible.

The new end is written to `end_date_time`, `end_time`, and the end date. Start time stays the same. Every later check uses that stored end.

### All students receive the added time

The extension applies to every student registered for the exam:

- Students still answering keep their saved answers and see the new end.
- Students who have not started can enter until the new end.
- Students who submitted voluntarily are reopened. Their saved answers stay, and they can continue until the new end.
- Students whose attempt was submitted because time ended are reopened the same way.
- Locked attempts are reopened so those students can also use the added time. The violation log is kept.

Reopening sets the attempt back to in progress: `student_done = 0` and security status active. It does not delete saved answers or the violation log.

### Registered marks

If marks were already registered, Add Time rolls them back before students continue.

Registered marks in this module are the marked attempt total and the per-question marks saved during auto-mark or teacher marking.

Before changing them, the current registered marks are copied into the Add Time history. Then the live registered totals are cleared so the exam is no longer treated as marked. Saved student answers stay. After students submit again, auto-mark or teacher marking can evaluate the exam again.

The history keeps the previous end, the new end, the minutes added, who added the time, and the rolled-back marks.

### School and city exams

- A school exam is extended only for that school.
- A city exam is extended once for every selected school copy, and the city exam end is updated to the same time.
- Add Time on a city-scoped school exam uses the same city-wide extension, so one school copy cannot keep a different end.
- Attempts, answers, and marks stay with the school that owns them.

### How students see the new time

The server remains the authority. The take-exam page checks the server about every 10 seconds and counts down from the remaining seconds returned by the server. When the end changes, the page updates the countdown and shows the new end.

When the countdown reaches zero, the page asks the server whether the exam has ended. If time was added first, the attempt stays open.

Student, parent, and API lists use the stored end datetime, so an extended exam shows as open instead of closed. A reopened student sees Take Exam again.

### Keeping expiry and Add Time in sync

Add Time and expiry both lock the exam row. Expiry re-reads the end after the lock. If the end has moved later, expiry does nothing.

After Add Time commits, answer save, submit, entry, and unlock use the new end. Opening marks or results submits unfinished attempts only when the current stored end has passed.

### Safeguards

- Only an authorized user can add time. A student request cannot change the end.
- The exam row lock prevents two Add Time actions from writing a stale end.
- Add Time cannot shorten an exam.
- A school user cannot change another school's exam, except that a city-scoped exam is extended for every linked school together.
- Failed Add Time changes nothing.
- Existing create, publish, take, submit, marking, and result flows stay in place. Add Time is an extra action on a started exam.

### Later, if needed

- Per-student extra time
- A required reason and a lifetime cap on total added minutes
- Keeping a voluntary submission closed while reopening only interrupted attempts

### Implementation steps

#### Add Time step 1 — Store the extension and the rolled-back marks

- Add an Add Time history table with the previous end, new end, minutes, user, and a snapshot of registered marks.
- Add the Add Time permission.

#### Add Time step 2 — Apply Add Time on the server

- Allow Add Time for an active exam, or for an exam that ended within the last two hours.
- Save the new end, reopen every attempt for that exam, snapshot and clear registered marks, and write the history row in one transaction.
- For a city exam, apply the same change to every linked school exam.

#### Add Time step 3 — Update the exam pages

- Show Add Time on the school online exam list and on the city exam page when the exam is eligible.
- Sync the take-exam countdown from the server.
- Make student, parent, and API open or closed checks use the stored end datetime.

#### Add Time step 4 — Verify

- Add time to an active exam and confirm open attempts receive the new end.
- Confirm a student who already submitted can enter again with saved answers.
- End an exam, register marks, add time within two hours, and confirm the previous marks are stored and the live marks are cleared.
- Confirm an exam that ended more than two hours ago cannot be extended.
- Confirm a city Add Time updates every selected school copy.
- Confirm normal submit, marking, and results still work when no time is added.
