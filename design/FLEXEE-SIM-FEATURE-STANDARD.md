# Flexee sim feature standard

Written 26 Nov 2026 from two builds: the managerial accounting sim (the target, read at 7e863bd) and Flexee Corporate Finance (Brennock Industrial), which matched it and added to it. Updated 13 Dec 2026 from Flexee: The Future CHRO (Ashby Calder). A new sim, or an upgrade of an old one, starts here. Vikram Sethi decides; Claude recommends, builds, tests and reports.

This is a living document. Section 12 says how a sim adds to it.

## 1. How to use it

1. Copy the checklist in section 3 into the sim's own design note, and mark each row Have, Build, or Not for this sim (with a reason).
2. For every row you build, follow the "how we build it" line and the rules in sections 4 to 8.
3. Log each shaping choice in the sim's decision register with lettered options and your pick in bold. Decisions are never edited. A change is a new number.
4. When the sim finds a feature the standard lacks, or a better way to build one that it has, update this document (section 12) in the same pull request.

Related: the build method (design doc, economics first, golden fixtures, one review doc per quarter, layered pull requests) is in the skill flexee-sim-build-method. The upgrade steps for an older sim are in the skill flexee-sim-upgrade. This document covers the features a finished sim has.

## 2. The reference sims

| | Managerial accounting (target) | Corporate Finance | Future CHRO |
|---|---|---|---|
| Help | One help system for three roles: menu, guide, FAQs, tour, search, bell | Same set, plus teaching notes and What students see | Same set, plus "Help on this page" and a teaching plan pop-up |
| Manuals | Typed by hand in markdown. Nothing checks them against the code | Generated facts, notes written once, and a check that fails the build | Same as Corporate Finance |
| Debrief | A page with an AI-written debrief | Same, with three questions for the class | A replay in chapters, one at a time, ending in Conclusions |
| Quarter review | One tab per closed quarter with an AI reading | A Class reading box on the Board per closed quarter | Same, plus a teaching plan for the class at set points |
| Practice run | Three reference teams played through every quarter | Same, as a sample class behind What students see | Same, plus a rehearsal team for each instructor |
| Paid mark | Yes | Yes, as a box and a gradebook column. It blocks nothing | Yes |
| Grading | Writing score with an adjustment | Same | Grades queue, AI part scores with reasons, feedback the team reads |

Where the target has a feature, match it. Where it has none, the right-hand columns show what we added. Going beyond the target is welcome.

## 3. The feature checklist

Each row: what it is, who sees it, and how we build it. Mark each row in the sim's own note.

### Students

| # | Feature | How we build it |
|---|---|---|
| S1 | Welcome tour, once, replayable from Help | Steps over anchors on the first quarter page. Progress kept per person in its own table. A test checks every anchor exists on its page |
| S2 | Sticky header on every student page | The header stays at the top. Check phone width |
| S3 | Session bar | Name, class, team, quarter and Sign out on every page. Class and team shown so a tester knows which window is which |
| S4 | Save on Next | Next, Back and page tabs save changed work first. They stay on the page with the reason if the save is refused |
| S5 | A bar when something changed since Send | Shown on every page. The last Send counts |
| S6 | A bar when a new quarter opens, and a check for news | The page checks every 30 seconds while it waits. It moves a student on only from a finished quarter with nothing unsaved |
| S7 | Times in the class time zone with the zone named | Never UTC on screen |
| S8 | The full record at the end | One page: what the team decided, what it did, and what the engine says. Wording chosen by outcome, not by AI |
| S9 | Source line under an AI answer | Names the pages it drew on. No figures |
| S10 | Student manual | In Help. Written to the student words rules |
| S11 | Pinned status band | The key gauges (half dials with green, amber and red marks stated on screen) in one dark band under the step tabs, fixed in the header, the same place on every step, centred with the page. Phones show coloured dots and numbers. Step links use `wire:navigate` so the band does not rebuild. A value near a colour change shows one decimal (45.3 is red, 45 is not), and every place that shows the figure uses the same rule |
| S12 | Long forms in panels | Each section of a long form is a panel with a coloured header band. A jump bar is pinned under the header, with a tick on each saved section. Each section saves as it changes. A refused save names the box that is missing |
| S13 | Text that follows the team's own record | Stories, colleague lines, check findings and AI voices are chosen by facts from the team's own choices. Figures inside them (headcounts, counts) are tokens filled from the team's own rows. Each such text is tested with two contrasting teams |
| S14 | Voices that move on | Fixed lines from people in the sim get a later version for the late periods, so the same sentence does not repeat all game |
| S15 | Debrief in chapters | The end page is split into chapters in story order, shown one at a time. The jump bar works as tabs (the open chapter is dark, chapters read carry a tick), each chapter ends with "Next: {chapter}", and the address keeps the chapter. Chapter 1 is a summary card whose lines the chapters explain. The last chapter is Conclusions, with the main takeaway first, on a dark band |
| S16 | A note from your instructor | Feedback the instructor writes on a team's period shows on that period's results |
| S17 | Readings | Real, current readings before play and at the debrief, never inside the periods. Each keeps an archive copy beside its link and a three-to-four-sentence summary we wrote. A scheduled task drafts a quarterly refresh for Vikram's approval |

### Instructors

| # | Feature | How we build it |
|---|---|---|
| F1 | Board per class and quarter | Open, close, reopen (a closed quarter that is not published), publish. A table of every team with what it sent |
| F2 | Left menu with a class switcher | Board, students and teams, What students see, Debrief, two CSV files under Files. Folds into a Menu button on phones |
| F3 | Sticky header and sticky menu | The header is 76 px. The menu sits flush under it |
| F4 | Students and teams | Add by list, CSV or join link. Form teams with a seat count. Pause, remove, copy the join link |
| F5 | Paid mark | A box beside each student. Any instructor on the class or an administrator sets it. Shown on the roster and as a Paid column in the gradebook. It blocks nothing |
| F6 | Two CSV files | Results (one row per team per quarter) and Gradebook (one row per student). A cell that starts like a formula is made plain text |
| F7 | Class calendar | Sets every quarter's date from the first class day. A switch per class, off at first. The instructor always publishes |
| F8 | The bell | Deadlines, results to publish, memos waiting, quarters about to open. Looks at a limited number of classes so it cannot slow a page |
| F9 | Search | Ctrl+K and /. Pages, classes, students, manual sections and questions. Students never find other students |
| F10 | Mark a memo | Writing score 0 to 10 plus an adjustment that starts at 0 and is added once. The AI drafts, the instructor decides. See F18 for the fuller form |
| F11 | Debrief page | Standings, each team across the quarters beside the reference teams, who led, biggest climb and fall, breaches, missed quarters. An AI text with questions for the class |
| F12 | Class reading per closed quarter | A box on the Board. 60 to 180 words (target 80 to 150), figures only from its inputs, own switch, kept per quarter |
| F13 | Ask Claude on every instructor page | Read-only lookups for this class. Students appear as Student 1, Student 2. Every dollar figure checked against what the lookups returned. A site spending ceiling. A class switch |
| F14 | What students see | A sample class of three reference teams, made on first use and hidden from lists and reports. Every student page of every quarter, read-only, with the teaching note beside it |
| F15 | Per-class AI switches | One per AI feature, on the Board, controlled by the instructor and not only the administrator |
| F16 | Instructor manual | Everything the student manual has, plus set-up, calendar, buttons, marks, switches, and a teaching note for each quarter |
| F17 | Menu in course order | A numbered class menu in the order the work is done, a "Next step" card on every class page that says what to do now, and a contents line at the top of each page. The Next step button hides on the page it points to |
| F18 | Grading (the DigitalCo pattern) | A Grades queue on the after-period page, then a full grade page per team and period. The AI drafts part scores with a reason each (written on opening the tab, once per session). The instructor adjusts each part in steps of 0.5 and writes feedback the team reads (S16). "Grade" on every page, never "mark" |
| F19 | Teaching plan pop-up | At set points the class gets a ready-made teaching plan (15, 30 or 45 minutes, with a reading, questions and an exercise, filled with the class's own figures). It opens in a pop-up half the page wide, with Maximize for projecting. A "Teach this now" page stays in the menu for preparing |
| F20 | Instructor rehearsal team | Each instructor gets a team of their own in the class, holding every seat, left out of every list, export, report and the bell. A staff login plays its rehearsal first and shows a "Playing as" pill |
| F21 | What each team found | A panel on the Board: for each team, which held-back facts it drew out and which checks found the flaw |

### Administrators

| # | Feature | How we build it |
|---|---|---|
| A1 | Classes and logins | Only an administrator makes a class or an instructor login. A password shows once, is stored as a hash, and is never in a chat |
| A2 | Co-instructors | Each instructor on a class manages students and marks |
| A3 | A class is deleted only before its first quarter opens | Say so on the page |
| A4 | Reporting connector | Read-only operational reporting in the family contract. No names, no student work |
| A5 | Administrator tour and a For administrators manual section | The tour plays by itself on the first visit to the Admin page. It replays from Help. Instructors and students never get it |
| A6 | First administrator made on the server | By a command that prints a random password once. No login with a known password on production |
| A7 | Archive, then delete for good | A class that has run is archived, not deleted. Ninety days later the Classes page lists it in a pop-up. The administrator deletes it by typing its name, with links to save results and the gradebook first. Nothing is deleted without a click |

### Help and manuals

| # | Feature | How we build it |
|---|---|---|
| H1 | Help menu | Tour, student tour (staff), manual, questions and answers, What changed |
| H2 | Manuals that cannot fall behind | Section 4 |
| H3 | Questions and answers | Grouped. Grow from real questions and from each walk-through |
| H4 | What changed | Lists sections whose text changed since the last release |
| H5 | Expected time per quarter | In every teaching note, labelled "our expectation, not yet measured". Edit the times after a class has run, and drop the label |
| H6 | Help on this page | A button on every instructor page opens three short parts: what the page is for, what each button does, what to check before you move on. Same content as the manual's page-by-page section |

## 4. Manuals that cannot fall behind

This is where we go past the target, which types its guides by hand.

1. Facts are read from the product: limits, prices, budgets, button labels, switch names, pages per quarter, reference-team results from the golden fixtures. The manual writes them as tokens such as {question_limit} and the code fills them in.
2. Teaching notes are written once, in one file. Each note names what it covers: a page, a quarter, a button, a switch.
3. A check fails the build when:
   - a student page, quarter, button, switch or reference team exists that no section covers;
   - a section covers something that is gone;
   - a note holds a typed number that is not a token (a quarter may be named: "Quarter 4"; write "two and a half", not "2.5");
   - a token is unknown;
   - the student manual uses a banned word or a code name;
   - a teaching note has no time;
   - the What changed log is stale.
4. Watch every one of those checks fail before you trust it. Delete a page, rename a button, type a number, and see the build go red. A check never seen failing proves nothing.
5. After a change to a page, button, switch, limit or note, run the log command and commit its file.

## 5. Student words

- "You" and contractions. Everyday words first. The textbook term once, after the plain words. The number inside the sentence.
- Banned on any student screen: room, war room, lever, tier, converge, commit, segment, cohort, runtime, round, and any snake_case value. A sim may add its own banned words when its subject invites them.
- The list lives in code. A content-words test fails the build on a match.
- A line can break between "Quarter" and its number, or between a dollar figure and "million". Use a no-break space in the content pack, and make every check read that space as a space.
- Say what the thing does, never what it lacks.
- The opening never hints at an answer. Results stories are templates chosen by outcome band, not written by AI.
- One source: every student word lives in the content pack. A wording change goes to Vikram first as a review doc with the old and new wording side by side, and is built after he approves. Once a prototype falls behind the pack, retire it to an archive folder; the sample class and the rehearsal are then the clickable version.

## 6. AI rules (every AI text)

- Only figures from its inputs. Dollar figures and every number in the text are checked against the facts.
- Give the writer every figure as the screens show it (same rounding, same names), or it will correct a team that is right.
- Facts a team drew out in a meeting and what its checks found go to the writer too, marked as being as real as the figures. A reply that calls them unsupported, says "the record", or says something "isn't in my notes" is dropped.
- A voice is told the line it opened with. A reply whose first sentence shares most of its long words with that opener has that sentence dropped.
- Banned words are put in its instructions and checked as whole words after.
- A length window and an expected shape (for example exactly three questions).
- A text that fails is dropped, never retried (one rewrite is allowed only when the sole fault is a banned word). The reason is shown to the instructor alone and is written in plain words. A dropped reply does not use up the team's turn.
- The engine's record outranks a team's account of itself.
- Never the words score, rank, course, class, student, week or round in student-facing AI text. Never "the model", "the engine" or "the AI".
- One client class with a stub for tests. The model name is in config. Allow room in the token limit, because models think first.
- Every AI feature has a switch the instructor controls, on by default, listed in the Board's AI help list. A new switch means: the key in the settings content, the validation list (every key is a required boolean), the tests that post all switches, and a manual section that covers it.
- Without a key on the server the feature says so on screen.

## 7. Economics and checks

- Economics first: change the reference model in Python, rebuild the fixtures with the build command, then change the PHP. Fixtures are never edited by hand.
- The careful team leads in every quarter, in the base setting and in any advanced setting.
- Checks before any commit: reference model checks and the fixture check, code style, static analysis, the full test run, the manual log check, the front-end lint, the type check and the build.
- CI runs the supported databases (including the production version) and the Python model.
- Never edit a migration that has run in production.
- Answer-revealing files (fixtures, reference teams, design notes) are never on a student route.

## 8. Process

- Design first, then a clickable prototype that holds the student wording. Where they differ, the prototype wins on words a student reads, until the content pack takes over (section 5).
- One review document per quarter before building it.
- One layer per pull request: open as a draft, wait for CI, then merge as the repo's CLAUDE.md says (Vikram says merge, or Claude merges once Vikram has approved the work). Hold new work locally while a pull request is open.
- After a merge, sync the working branch from main before the next layer. Where the repo deploys on merge, watch the deploy run until its commit matches main.
- Gap check against the target: list its features and our rows side by side (as in section 2). Fill every gap or log a decision to leave it out.
- A walk-through by Vikram produces a numbered change list (`<nn>-walk-<date>-change-list.md`), with a pick for each item. Log each shaping choice as a decision and record every item's status in that file. Build the approved items in one batch and report a table of item, change and where.
- A handover for the person who deploys: what is live, the migrations, the settings to change, the exact commands, and the output to send back.
- A migration that only adds runs with the deploy. One that drops, renames or changes something waits for a reviewer's click.

## 9. Lessons that cost time

- Adjustment fields start at 0 and are added once.
- A "last Send counts" rule must list what it may not override.
- A sticky element needs a taller parent: stretch the wrapper, and measure the real header height rather than guessing.
- A Vue prop named class renders nothing.
- MySQL reorders JSON keys, so compare sets.
- A passing check can measure nothing. Break the thing it guards and see it fail.
- Teaching notes and tests that hold wording can lock in a wrong sentence. Check the wording against the engine, not only against the test.
- A page that checks for news must wait while the person types.
- Drafts that need a long window fail when the text is shorter than the check's minimum: keep the check's window wider than the written target.
- Disabling a submit button on click can stop the form from sending its own button. Make it look disabled instead.
- A local variable in a Blade view can overwrite one the controller passed in with the same name, and the page fails only in production.
- A band meant to run edge to edge inside a padded header needs its width set to the header's width plus both paddings. A bar inside the header lines up with the page only if it copies the page's own width and padding.
- A replace in code that silently matches nothing leaves the old behaviour in place. Hold each fix with a test.
- A review walk of one long page tires the reader. Split long end pages into chapters shown one at a time.

## 10. Per-sim facts to settle before building

Each sim fills these in its own note, and none of them is copied from another sim:

- Its product name and the names of its people and companies. Fictional company names must not repeat across sims.
- Its quarter or round shape, the warm-up quarters and the length in weeks.
- Its reference teams and its scoring.
- Its advanced setting, if any, and what it adds.
- Its own banned words.
- Which rows of section 3 do not apply, and why.

## 11. What each sim hands back to this document

When a sim ships, add a line to the section 13 log: the sim, the date, and the rows it added or changed. Keep the checklist rows short. Put the detail in the sim's own design note and link it.

## 12. How a sim updates this document

If the sim you are building sees room for a feature the checklist lacks, or finds a better way to build a feature it has, update this document. Do not wait for Vikram to ask.

1. Add the feature as a new row in section 3 with the next number in its group (S11, F17, A7, H6). Say what it is, who sees it, and how you built it, in one or two lines. Never renumber an existing row.
2. If you change how an existing row is built, edit the "how we build it" line and add a log entry saying what changed and why.
3. Add a lesson to section 9 when something cost time.
4. Log the shaping choice as a decision in your own register. If the feature changes what students see or what an instructor must do, Vikram decides first; mark the row "proposed, waiting for Vikram" until he does.
5. Add a line to the section 13 log.
6. File the updated document to the Flexee Project and the repo of the sim that changed it, and tell Vikram in one sentence what you added.
7. A feature that only one sim can use (a subject-specific page) stays in that sim's note. Add to this document only what another sim could use.

## 13. Log

| Date | Sim | Change |
|---|---|---|
| 26 Nov 2026 | Corporate Finance | First version, from the managerial accounting sim and Corporate Finance. Rows S1 to S10, F1 to F16, A1 to A6, H1 to H5 |
| 13 Dec 2026 | Future CHRO | Added S11 to S17, F17 to F21, A7 and H6. Section 2 gains a Future CHRO column and a Grading row. Sections 5 and 6 gain the review-doc rule, the retired prototype, figures as the screens show them, facts as real as figures, the opener rule and dropped replies keeping the turn. Section 8 gains the merge variants, the deploy watch, the walk change list and the migration rule. Five lessons in section 9. Detail: Future CHRO decision register RW-D35 to RW-D73 and design docs 21 to 41 |
