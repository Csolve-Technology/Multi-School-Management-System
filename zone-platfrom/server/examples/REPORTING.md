# Zone reporting snapshots (version 1)

Use [reporting-v1.json](reporting-v1.json) as a UTF-8 **fictional** example. In an empty reporting database it registers three schools, two of which reported: 200 students, 89% attendance (3,560 / 4,000) and 75% pass (60 / 80). Importing the same file again does not add to these counts.

## Preparing a batch

Submit **one approved city, reporting date, academic year and semester** per JSON object. Only these keys are accepted:

- `version`: integer `1`. `approved`: boolean `true`. This is a supervisor's attestation, not authentication or a digital signature. Restrict imports to authorized operators and obtain approval before submitting.
- `city`: object with `code` (stable uppercase identifier, `[A-Z][A-Z0-9_-]{0,31}`) and unique `name` (display label, not `All cities`).
- `year`: `YYYY/YYYY`, consecutive Gregorian years, September through August. `date`: a real `YYYY-MM-DD` reporting date within that year. `semester`: `Semester 1` or `Semester 2` as assigned by the reporting office.
- `schools`: a list of 1–1,000 objects. Each requires `id` (local **string**, `[A-Za-z0-9][A-Za-z0-9_.-]{0,63}`, keep leading zeros), `name`, `level` (`Preprimary`, `Primary`, `Secondary` or `Preparatory`) and `metrics` (object below, or `null`).

Use official institution names only, 1–120 characters starting with a letter or number; letters, combining marks, numbers, spaces and `.,'’&()/-` are accepted. Use consistent spelling and casing. **Never include individual records, names of people, personal IDs, contacts, notes or raw exam results.** Unknown fields are rejected, but operators must review labels and suppress potentially identifying small breakdowns before approval.

The Zone school ID is `city.code:school.id`, e.g. `EX01:001`. Local IDs can recur in different cities, not twice in one batch. The directory is shared across years. City codes/names and existing school names/levels must match their registrations; v1 does not rename, transfer or retire schools.

Register **all expected schools**, including non-reporters, using `metrics: null` where necessary. A roster-only batch is valid. Omitting a school or supplying `null` does not delete any previous report. A non-null object **replaces the entire snapshot** for that city, local school ID and date (including semester); use the same key to correct a submission. Omitted optional fields become unknown. Changes to any other date are independent. Each batch succeeds or fails as a unit.

## Metrics

Counts are JSON integers from 0 through 100,000,000, not quoted strings, decimals or percentages. Only `students` is mandatory in a metrics object. Zero is measured zero. Leave unreported optional counts out or use `null`.

- `students`: enrollment on this date. Supply `male` and `female` together, summing to `students`, or omit both.
- `teachers`: teaching headcount; `staff`: non-teaching headcount; `gap`: vacant teaching posts.
- `rooms`: usable classrooms; `sections`: active class sections.
- `books`: textbook requirement. `allocated`, `dispatched`, `received`, `distributed`: cumulative counts for the same delivery program as of this date. Each known stage must be no larger than the preceding known stage. Requirement is not a cap.
- `present`, `possible`: attended and scheduled student-days. `passed`, `examined`: passing and assessed exam sittings. Supply both counts of each available pair. Numerator cannot exceed denominator. A zero denominator contributes no weight.

Use **non-overlapping** event counts for the period ending on each reporting date, not cumulative year-to-date attendance/exam totals. A date filter includes the full period by its reporting date; it does not prorate counts or infer daily activity.

## Dashboard interpretation

- The default year is the latest reported year (empty string before any reports). `options` includes the `All …` choices except for year. `directory` is unfiltered; `city` uses its display name, `school` its Zone ID. Year, semester, city, level, school and inclusive `start`/`end` filters intersect. No matching report means missing data, not a fallback to another year.
- `grade`, `section` and `subject` only accept their `All …` values. `Female` or `Male` selects reported enrollment for that gender, with unrelated metrics and rates `null`. There is no gender-specific attendance or exam denominator in v1.
- The latest matching snapshot **per school** supplies enrollment and other point-in-time counts. Aggregates sum known values only, returning `null` when none are known. Optional totals may therefore be partial. Rates pool the event counts across all matching dates and schools, divide once, and report a percentage rounded to two decimals or `null` for no denominator. `trend` repeats those rules within each month that has reports (`YYYY-MM`).
- `schools` counts registered schools in scope, including missing reporters. `coverage.expected` uses the same roster; `reported` counts distinct schools with any report in the selected window, not schools reporting every month or every metric. `asOf` is the newest matching report date or `null`. An unreported school is still listed, with unknown metrics.

## Integration

Construct `Zone\Reporting` with the dedicated Zone database connection only. Run `migrate()` during Zone setup. Decode the JSON to associative arrays with `JSON_THROW_ON_ERROR` and call `import($batch)`; handle malformed JSON and `InvalidArgumentException` as input errors. Call `dashboard($filters)` to read. The reporting layer never opens a city database or loads demo data on reads. Only the explicit CLI demo option should call `seedDemo()` on a clean reporting database. The fictional demo includes 37 cities, the current academic year to date and three earlier years.
