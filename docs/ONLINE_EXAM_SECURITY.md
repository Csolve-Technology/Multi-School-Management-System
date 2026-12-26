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
