# Readings before 2027 and at the debrief (RW-D56): review

For Vikram's approval before anything is built (RW-D52: words participants read). Vikram picked option 1 on 11 Dec 2026: real, current readings shown before 2027 and at the debrief, never inside the years, with a list each instructor can change and a refresh every quarter.

## Why outside the years

A reading inside a year would carry real-world opinion about how fast AI is moving into a class whose future is hidden, which is the outside knowledge RW-D39 asks teams not to use, and a 2026 article inside the firm's 2031 breaks the story. Before 2027 a reading sets the stakes without leaning on a future. At the debrief the future is known and every reading is fair game.

## Where participants see them

1. The 2027 opening ends with a link: "Before you start: three short readings on the job you're stepping into (about 30 minutes)." It opens the Readings page in a new tab.
2. The replay page gets a section near the end, after "The CHRO of the future": "Readings for the debrief", with the debrief list.
3. A Readings page at `/play/readings`, reachable from the help menu, shows both lists. Before the replay opens, it shows only the "before you start" list, so a debrief piece can't hint at the class's future.

Each entry shows the title, the publisher and month, one line on why to read it, and the link. The link opens the publisher's own page; nothing is copied or hosted.

## The starter list

### Before you start (shown from the first day)

| Title | Publisher, date | Why read it (the words participants see) |
|---|---|---|
| The Reinvention of the CHRO in an AI-Driven Enterprise | Boston Consulting Group, February 2026 | What the CHRO's job is turning into when people and AI agents share the work. It's the job you hold at Ashby Calder. |
| AI and the Future of Entry-Level Work: A Framework for Safeguarding and Reinventing Early Career Pathways | World Economic Forum with PwC, June 2026 | Why the first rung of a career matters to a firm's future, and the choices leaders face about it. |
| How accountants learn judgment in the age of AI | Thomson Reuters Institute, September 2026 | How audit, tax and advisory people have always learned their judgment, and what changes when AI does the early work. Ashby Calder is that kind of firm. |

### For the debrief (shown once the replay opens)

| Title | Publisher, date | Why read it |
|---|---|---|
| The bottom rung returns as AI reshapes entry-level jobs | IBM Think, 2026 | One large employer chose to hire more people at entry level, to keep its pipeline. Compare it with your graduate choices. |
| AI Is Taking Over Audit Functions. Accounting Needs to Get Ready | Bloomberg Tax, April 2026 | What happens to the path from junior auditor to partner when AI does the routine testing. Your future managers came from that path. |
| Why we still need junior accountants in the age of AI | ICAEW Insights, April 2026 | The other side: why firms still hire juniors, and how the role is changing. |
| The hidden cost of AI "workslop" | BetterUp with the Stanford Social Media Lab, 2025 | Research on the time people spend fixing AI work that looks finished. Compare it with your checking load. |
| The CHRO Report, 4Q26 | Gartner, 2026 | How CHROs are preparing managers to lead people, people working with AI, and AI working alone. Map your governance card onto it. |

Every pick came from a web search on 11 Dec 2026; each link is opened and checked again before the build. The before-you-start list says nothing about how fast AI will move; the debrief list does, on purpose.

## For the instructor

On Set up, a Readings section lists both lists with a switch to hide any entry, a way to add one (title, publisher and month, why read it, link, and which list), and to change the order. The class's choices are saved with the class; the starter list stays as it is for every other class. An instructor who adds nothing gets the starter list. The manual's "How this simulation teaches" section gets one line on using the debrief readings.

## Keeping it current

On the first day of each quarter a scheduled task checks every link, drafts replacements for any that broke or have gone stale, and proposes up to three new pieces, each with its "why read it" line. It writes a short review doc for Vikram with old and new side by side. Nothing changes on the site until Vikram approves; the change then goes in like any content change, with the manual log and tests.

## What the build needs

- The starter list in the content pack (`readings.json`), with the words above.
- One add-only column on sections for the class's own list (runs with the deploy, RW-D28).
- The Readings page, the opening link, the replay section, and the Set up section.
- Tests: the debrief list is hidden before the replay opens; a class's change leaves other classes alone; every entry has a link starting with https; the content-words test covers the "why read it" lines.
- The scheduled task, created after the build is live.

## As built (11 Dec 2026)

Built as above. Readings also has a link in the top bar of every play page, next to Help. The workslop piece sits in the instructor's "For class discussion" list, safe from 2029 (RW-D57). Instructors hide, show, reorder, add and remove readings on Set up; the class's changes are saved on the class (`sections.readings`).
