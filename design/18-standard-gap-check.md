# The Future CHRO against the Flexee sim feature standard

30 Nov 2026. A gap check against `FLEXEE-SIM-FEATURE-STANDARD-11-26-2026.md` (standard section 8). I read the standard, our build plan (`11-build-plan.md`), and the live code at `v1` (31e1b2c). Every row below was checked in the code, not taken from the plan. The plan marked nearly every row "Build". Several were never built.

Key: **Have** = built and works the way the standard says. **Partly** = built, with a part missing. **Gap** = not built. **Check** = I could not tell from the code, so we look in the walk-through. **Not** = leave out, with a logged reason.

## Students

| # | Feature | Status | What I found |
|---|---|---|---|
| S1 | Welcome tour, once, replayable from Help | Have | Built in Layer 4 (RW-D18, RW-D19): replay on Help, steps point at the page, a test finds each pointer. |
| S2 | Sticky header | Have | Check at 390px in the walk-through. |
| S3 | Session bar: name, class, team, year, Sign out | Have | Built in Layer 2. |
| S4 | Save on Next | Have | Moves between steps save first (`to_step`). |
| S5 | Bar when something changed since Send | Have | Built in Layer 2. |
| S6 | Bar when a new year opens; check for news every 30 seconds | Have | Built in Layer 2. |
| S7 | Times in the class time zone, zone named | Have | Built in Layer 2. |
| S8 | Full record at the end | Have | The replay page holds the team's decisions year by year, the results in all three futures and its paragraphs (RW-D30). |
| S9 | Source line under an AI answer | Have | |
| S10 | Student manual | Have | |
| S11 | Meeting time shared between talking and checking | Have | Proposed for the standard. |
| S12 | Replay under every future | Have | Proposed for the standard. |

## Instructors

| # | Feature | Status | What I found |
|---|---|---|---|
| F1 | Board per class and year | Have | No publish step, by decision FB5. |
| F2 | Left menu with class switcher, folds to a Menu button | Have | Built in Layer 1 (RW-D3). |
| F3 | Sticky header and menu | Have | Built in Layer 1. |
| F4 | Students and teams | Have | Seats change under change 15. |
| F5 | Paid mark | Have | Roster box and gradebook column. |
| F6 | Two CSV files | Have | Formula cells are made plain text. |
| F7 | Class calendar | Have | |
| F8 | The bell | Have | Built in Layer 3 (RW-D14). |
| F9 | Search (Ctrl+K and /) | Have | Built in Layer 3 (RW-D15). |
| F10 | Mark a memo: writing score 0 to 10, adjustment from 0, AI drafts | Have | Built in Layer 3 (RW-D10 to RW-D13). Marks tab, AI draft, gradebook writing column. |
| F11 | Debrief page | Have | Built in Layer 1: Replay has its own page. "Who led, biggest climb and fall, missed years" are still not shown. |
| F12 | Class reading per closed year | Have | Wrong figures and raw words to fix (changes 8 to 10). |
| F13 | Ask Claude on every instructor page | Have | Built in Layer 5 (RW-D21), the same as the marketing strategy and Corporate Finance sims. |
| F14 | What students see, with a teaching note beside each page | Have | Built in Layer 3 (RW-D16). |
| F15 | Per-class AI switches | Have | Six switches on the Set up page (the fifth is draft marks, RW-D13; the sixth is Ask Claude, RW-D21). |
| F16 | Instructor manual | Have | Teaching note for each year. |
| F17 | Choose the future, or draw it | Have | Proposed for the standard. |
| F18 | Threads view, for each team | Have | Layer 1 made the page; Layer 3 added a fold for each team (RW-D17). |

## Administrators

| # | Feature | Status | What I found |
|---|---|---|---|
| A1 | Classes and logins | Have | |
| A2 | Co-instructors | Have | |
| A3 | Delete a class only before its first year opens, said on the page | Have | |
| A4 | Reporting connector | Have | |
| A5 | Administrator tour, and a For administrators manual section | Have | |
| A6 | First administrator made by a command | Have | |

## Help and manuals

| # | Feature | Status | What I found |
|---|---|---|---|
| H1 | Help menu: tour, student tour for staff, manual, questions, What changed | Have | Replay buttons, with the participant tour for staff (RW-D18). |
| H2 | Manuals that cannot fall behind | Have | The checks exist and the tests show them failing: an unexplained year or button, a note on something gone, a typed number, a banned word, an unknown token. The check that every teaching note has a time and its label is built (RW-D20). |
| H3 | Questions and answers | Have | |
| H4 | What changed | Have | |
| H5 | Expected time per year, labelled "our expectation, not yet measured" | Have | Every teaching note's time carries the label, and the build checks it (RW-D20). |

## Rules in sections 5 to 8

| Rule | Status | What I found |
|---|---|---|
| No-break space between "Year" and its number, and between a dollar figure and "million" (5) | Have | Built in Layer 2. |
| "Without a key on the server the feature says so on screen" (6) | Have | The Set up page says "AI is off on this server" and people in the meeting give their fixed replies; the reading, debrief and draft-mark controls are hidden. |
| Type check before commit (7) | Not | We left TypeScript with Vue (B8). Log it as a decision. |
| Gap check against the target (8) | Have | This document. |
| Numbered change list and decisions from the walk-through (8) | Have | `16-rehearsal-changes.md`. |

## Count after Layer 10

| Status | Rows |
|---|---|
| Have | 45 |
| Not | 1 (the type check, because B8 left TypeScript with Vue) |

## What I will do about it

Close every Gap and Partly before the walk-through, in the order below, unless Vikram says leave a row out. A row left out gets a decision in the register with the reason.

1. Left menu and the split of the board (F2, F3, F11, F18). Already decided.
2. Students: waiting page checks every 30 seconds (S6); session bar with name and class (S3); zone named on every time (S7); "changed since you opened this" bar (S5); no-break spaces (5).
3. Instructors: the bell (F8); search (F9); mark the paragraph (F10); teaching note beside What students see (F14).
4. Help: replay a tour from Help, and anchor the tour steps with a test (S1, H1); the teaching-note time check and the "not yet measured" label (H2, H5).
5. Ask Claude on every instructor page (F13). Last, because it needs a spending ceiling and a switch.

## Back into the standard (section 12)

When we ship, add these to the standard: S11, S12, F17 and F18 (already proposed); a team of any size with one person in several seats (change 15); an instructor rehearsal team (change 14); a note that a sim on Livewire follows B8 where the standard names Vue.

Text to add to the standard, ready to paste (section 12):

- S11. The meeting time is shared between talking and checking.
- S12 and F17, F18 as already proposed.
- A team of any size, with one person holding several seats, any seat empty, and a team of one holding all of them (change 15, RW-D29).
- An instructor rehearsal team, kept out of every list, result and report of the class (change 14, RW-D26).
- A sim built on Livewire follows B8 where the standard names Vue, so its type check is the PHPStan level 7 check.

## Closed

- Layer 1 (30 Nov, PR 27): F2, F3, F11 (page), F18 (page for threads comes in Layer 3).
- Layer 2 (5 Dec, PR 28): S3, S5, S6, S7, no-break spaces.
- Layer 3 (5 Dec): F8, F9, F10, F14, F18, and the header logo (RW-D9). The teaching note carries the "not yet measured" label on the page; the same label on the manual's teaching notes and the time check stay in Layer 4 (H2, H5).
- Layer 4 (5 Dec): S1, H1, H2, H5. Only Ask Claude (F13) is left, and the two checks (S8, the no-key wording).
- Layer 5 (5 Dec): F13, Ask Claude, built the same as the reference sims (RW-D21). Left: S8 and the no-key wording check, then the walk-through list.
- Layer 10 (5 Dec): change 15, teams with more than one seat (RW-D29); the admin notices "Class made" and "Login made", which fade while the one-time password card stays; S8, the replay's decisions (RW-D30). The favicon and touch icon are in the page head and the files exist. The no-key wording is there: the Set up page says AI is off on this server and people in the meeting give their fixed replies, and the marks and reading controls are hidden. Nothing is left from the gap check except the walk-through list.
