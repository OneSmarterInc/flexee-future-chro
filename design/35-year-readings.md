# A reading for each year (RW-D63): review

For Vikram's approval before anything is built (RW-D52: words participants read). On 11 Dec 2026 Vikram asked for a reading in each year: "Nothing tied to the year is ok — just concepts within CHRO domain which add value to the teams." It adds to RW-D56, which kept readings out of the years.

## The rule each pick meets

Each reading is about a lasting idea in a CHRO's job: coaching, burnout, retraining, planning, safety to speak up, trust, skills. None says how fast AI is moving or predicts where it goes, so none hints at the class's future (RW-D39). Each is free to read on the publisher's site. 2027 already has the three "Before you start" readings, so the new ones run 2028 to 2034. The workshop shows the readings for its own years only (2029 and 2031); the others still sit on the Readings page as they open.

## Where teams see it

1. In each year's brief, under the signals: "This year's reading (about 10 minutes): {title}", with the "why read it" line and the link.
2. On the Readings page, a "Year by year" list that grows as each year opens.
3. Instructors can hide or swap any of them on Set up, like the other readings.

## The seven

| Year | Idea | Title | Publisher | Why read it (the words teams see) |
|---|---|---|---|---|
| 2028 | Managers as coaches | Don't Overcomplicate It: The Best Management Practice Is Coaching | Gallup | What good coaching by a manager looks like in a ten-minute conversation. Your managers and partners are the people your juniors learn from. |
| 2029 | Burnout | Employee Burnout: Causes and Cures | Gallup | The five causes of burnout that sit inside a firm's control. Compare them with the strain on your senior people. |
| 2030 | Retraining and moving people | Piecing Together the Talent Puzzle: How to Bring a Redeployment or Skilling Program to Life | McKinsey & Company | Four steps for moving people into new work rather than hiring from outside. Useful when you have people in one place and gaps in another. |
| 2031 | Workforce planning | Strategic Workforce Planning: A Guide for HR Leaders | Korn Ferry | How HR leaders plan the people a firm will need in three to five years: build, buy, borrow or automate. Hold it up against your own hiring. |
| 2032 | Safety to speak up | Four Steps to Building the Psychological Safety That High-Performing Teams Need | Harvard Business School Working Knowledge | Why the teams that report the most mistakes are often the best ones. Think about who at Ashby Calder would tell you something had gone wrong. |
| 2033 | Trust in leaders | Why Trust in Leaders Is Faltering and How to Gain It Back | Gallup | What builds trust in leadership and what wears it down, especially during change. Compare it with your trust figure. |
| 2034 | Skills, not job titles | How to Create a Skills-Powered Organization | IMD | How one bank moved from fixed job titles to people's skills, and what that asked of its line managers. A way to think about the firm you're handing on. |

Links:
- 2028: https://www.gallup.com/workplace/354758/don-overcomplicate-best-management-practice-coaching.aspx
- 2029: https://www.gallup.com/workplace/313160/employee-burnout-causes-and-cures.aspx
- 2030: https://www.mckinsey.com/capabilities/people-and-organization/our-insights/the-organization-blog/piecing-together-the-talent-puzzle-how-to-bring-a-redeployment-or-skilling-program-to-life
- 2031: https://www.kornferry.com/insights/featured-topics/workforce-management/strategic-workforce-planning
- 2032: https://www.library.hbs.edu/working-knowledge/four-steps-to-build-the-psychological-safety-that-high-performing-teams-need-today
- 2033: https://www.gallup.com/workplace/473738/why-trust-leaders-faltering-gain-back.aspx
- 2034: https://www.imd.org/ibyimd/brain-circuits/how-to-create-a-skills-powered-organization/

Each link is opened and checked again before the build. Each gets a saved archive copy and our own short summary under RW-D59.

## Words, old and new

| Where | Old | New |
|---|---|---|
| Year brief, under the signals | (nothing) | "This year's reading (about 10 minutes): {title}" then the why line and the link |
| Readings page | Two lists | Adds "Year by year", lead: "One short reading for each year, on an idea from the job. They open as the years do." |
| Set up, Readings | Three lists | Adds the "Year by year" list, with the same hide, order and add controls |

## What the build needs

- The seven in `readings.json` with `list: "year"`, `year` and `safe_from: "start"`.
- The brief shows the reading for the year it is in; the Readings page shows those for years the team has opened.
- A test that each year in 2028 to 2034 has exactly one reading, and that none is on the debrief list.
