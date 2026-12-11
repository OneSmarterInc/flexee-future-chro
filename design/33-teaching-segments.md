# Teaching segments and the "Teach this now" panel (RW-D57): review

For Vikram's approval before anything is built. Vikram picked option 3 on 11 Dec 2026: ready-made class segments at four points in the arc, each with a reading, questions and a short exercise, plus a panel on the faculty board that puts the class's own figures next to the reading's point. It builds on the readings (RW-D56, `32-readings.md`) and goes in the same pass after Vikram's walk.

## What an instructor gets

Each segment comes in three lengths, so it fits the time the instructor has:

- 15 minutes: the reading's point, the class's figures, one question.
- 30 minutes: the above, two more questions, and a five-minute pair exercise.
- 45 minutes: the above, a team exercise, and three teams reporting back.

Each segment has the same parts: the goal in one sentence, the reading (with a two-line summary for faculty who haven't read it), the questions, the exercise, what to look for on the board, and the point to close on. Instructors find segments in the manual and on the board.

## The rule that keeps the future hidden

Until the replay, a segment uses only readings marked safe for that point. Each reading has a "safe from" mark: the earliest point it can be used without hinting at the class's future. Debrief readings are about how fast AI moves, so they are marked "debrief". The board shows a segment's debrief-only reading only once the replay opens, and the content-pack test fails the build if a segment uses a reading before its mark.

The workslop piece moves from the debrief list to a new "for class" list, safe from 2029. It's about the cost of checking, which every future has, and says nothing about speed. Participants don't see this list; it's for the instructor to hand out.

## The four segments

The points work in both formats. The workshop decides 2027, 2029 and 2031; the term format decides every year, and its segments sit after the same years.

### 1. Before 2027: "The job you're stepping into"

- Goal: teams see the CHRO's job as designing the work, not only filling seats.
- Reading: BCG on the CHRO's job (safe from the start).
- Questions: What does Ashby Calder lose if it stops hiring graduates for three years? Who in your team speaks for the people who aren't hired yet? What would make you trust AI with client work?
- Exercise (30 and 45 minutes): each team writes down the one figure it will watch every year and why. The board keeps the list, so it can come back at the debrief.
- On the board: who holds which seat in each team, and which teams have opened 2027.
- Close on: the firm's partners in 2040 are this decade's graduates.

### 2. After the 2029 results: "Who checks the work?"

- Goal: teams see the checking load as a real cost, not a side effect.
- Readings: the workslop research (safe from 2029); Thomson Reuters on how accountants learn judgment (safe from the start).
- Questions: Where did your checking load come from? Who does the checking at Ashby Calder, and what did they stop doing to make the time? Which workflow would you take back from AI, and what would it cost?
- Exercise: pairs pick one workflow their team runs with AI alone, and write who would notice first if it went wrong.
- On the board, per team: the checking load (the share of senior time spent reviewing AI work), mistakes that reached clients, strain, and how many workflows run with AI alone.
- Close on: saved hours show up in the budget, but the checking hours often don't.

### 3. After the 2031 results: "Where will your managers come from?"

- Goal: teams connect this year's hiring to who leads the firm in 2035.
- Reading: WEF and PwC on entry-level work, read again (safe from the start).
- Questions: Compared with the firm's normal intake, how many graduates did you hire? Who teaches them now that AI does the early work? What happens to your expert bench if half of it retires by 2035?
- Exercise (45 minutes): teams draw their firm's pyramid in 2035 from their own figures and mark where it's thin.
- On the board, per team: graduate intake against the normal number, people stalled waiting for promotion, the expert bench, and how much know-how is still held by people.
- Close on: you can't hire a ten-year audit manager in a hurry.

### 4. The debrief: "Which future did you plan for?"

- Goal: teams judge their choices against the future that happened and the two that didn't.
- Readings: IBM on tripling entry-level hiring, Bloomberg Tax on audit work going to AI, ICAEW on why juniors are still hired, the Gartner CHRO report (all "debrief").
- Questions: Which of your choices would have held in all three futures? Which reading's firm looks most like yours? What did your figure from segment 1 tell you, and when?
- Exercise: each team names one choice it would keep in every future and one it would change, with the year it should have changed.
- On the board, per team: profit, trust and strain in the last year, the figure each team said it would watch, and how the team's choices would have done in the other two futures (the replay's figures).
- Close on: a sound plan is one you'd still defend if the future had gone the other way.

## The "Teach this now" panel

A panel on the faculty board, above the team rows. It shows the segment for the class's current point, and a list to pick any earlier one.

- Top: the segment's title, goal and length picker (15, 30, 45).
- Middle: the reading's summary, link and questions.
- Bottom: a short table of the class's figures for that segment, one row per team, with the class's middle value and the reference teams' range, so the instructor can say "most of you" or "two teams" without working it out.
- A "Print this segment" link gives a one-page handout without figures, and a faculty sheet with them.

The figures come only from the engine's record for this class, the same numbers the board already shows. The panel writes no text with AI. The figures are faculty-only: the panel is on a faculty route, and the participant pages never read it.

## Words faculty read

Segment text follows the participant word rules anyway, because instructors read it aloud and project it: "you", contractions, everyday words, and none of the banned words. Questions are written to the team ("your checking load"), so an instructor can put them on a screen as written.

## What the build needs

- Content pack: `teaching.json` with the four segments in three lengths, and a "safe from" mark on each reading in `readings.json`. The workslop piece moves to the "for class" list.
- `App\Ashby\Faculty\Segments`: picks the current segment and builds its figures table from the team records.
- The panel on the board, the print pages, and a manual section "Using class time".
- Tests: a reading never appears before its mark; the figures match the team rows; the panel is absent from participant routes; the content-words test covers the segment text.
- No economics change and no migration beyond the one RW-D56 already needs.

## As built (11 Dec 2026)

Built as above, with three differences. The board doesn't store the figure each team picks in segment 1; teams write it down and bring it to the debrief, and the debrief's third question asks about it. The debrief figures are profit, trust and strain in the last year, and how the team's choices held across the three futures. The reference range is left out where it would need a team's own cards (graduate offers, workflows run alone, seats), and shows for every engine figure. The panel sits on Run the year, between the year's open and close buttons and the team rows.
