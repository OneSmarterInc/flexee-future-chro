# Faculty page map (RW-D62, walk item 12): review

For Vikram's approval before the build. Vikram picked option 1 on 11 Dec 2026: a numbered class menu in course order, a "Next step" card on every class page, and a contents line at the top of each page. This map lists every option on the faculty pages today and where it goes.

## The class menu, today and after

| Today | After |
|---|---|
| Get this class ready | **1. Get ready**: the five steps, as today |
| Set up | **2. Set up**: the future, guided first year, calendar, AI switches, readings |
| People and teams (lower down) | **3. People and teams**: moves up, because teams come before the first year |
| Run the year | **4. Run the year**: year buttons, open and close, team rows, what each team found |
| (inside Run the year) | **5. Teach this now**: its own page, with the current segment and the earlier ones |
| After the year | **6. After the year**: across the class, class reading, marks, threads |
| Replay | **7. Replay and debrief**: each team in all three futures, decisions, the debrief note |
| Files: Results (CSV), Gradebook (CSV) | **Downloads**, under the numbered list, unchanged |
| Classes, Archived classes, Instructors, Instructor manual | Unchanged, below a line (admin only, except the manual) |

## The "Next step" card

One line and one button at the top of every class page, above the page title. It uses the messages "Get this class ready" already writes under "What needs you now", so no new logic is needed:

| When | Card says | Button |
|---|---|---|
| No future chosen | Choose the future for this class. Teams can't start until you do. | Set up |
| No people or teams | Add people and form teams. | People and teams |
| People not on a team | 3 people aren't on a team yet. | People and teams |
| Ready | Everything is set. Open 2027 when your teams are ready. | Run the year |
| A year is open | 2029 is open. 2 of 6 teams have confirmed. | Run the year |
| Every team confirmed | Every team has confirmed 2029. Close it to move on. | Run the year |
| Between years (new) | 2029 is closed. Mark the paragraphs, then open 2030. | After the year |
| A segment is ready (new) | 2029's results are out. A class segment is ready: Who checks the work? | Teach this now |
| Finished | Every year is closed. The replay is ready. | Replay and debrief |

The two new messages go to the content pack with the others.

## Contents line on each page

A short line of links under each page title, jumping to its sections, for example on Run the year: "Open and close · Teams · What each team found". On Set up: "The future · Guided first year · Calendar · AI help · Readings". After the year: the four tabs it already has.

## What stays the same

Every option stays and does what it does today; only its place changes. Links into the old addresses keep working: Teach this now gets its own address (`/faculty/{class}/teach`), and Run the year keeps a one-line link to it above the team rows.
