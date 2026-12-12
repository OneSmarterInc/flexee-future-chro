# Grading the Looking ahead paragraph: review (item 47, RW-D69)

Vikram, 12 Dec 2026: "The DigitalCo sim does grades in an excellent manner. AI builds the score and faculty can then adjust." Option 1 approved: the DigitalCo pattern in full. This doc shows the screens and every new word, old beside new, before the build (RW-D52).

## What DigitalCo does, and what we take

| DigitalCo | The Future CHRO |
|---|---|
| Grading queue with Waiting and Graded tabs, a chip per round with a count | Grades tab with Waiting and Graded, a chip per year with a count |
| Each row shows the simulation's proposed scores and a Grade button | Each row shows the AI's four part scores, its total and a Grade button |
| Full grading page: the firm's work left, the grade right, Save at the foot, Back returns | Full grading page: the paragraph, Daniel's reply and the team's figures left; the grade right; Save at the foot; Back returns to the Grades tab |
| Each dimension pre-scored, reason shown, adjustment box (0 keeps it), live total | Each of the four rubric parts pre-scored out of 2.5 with a one-line reason, an adjustment box that starts at 0, a live total out of 10 |
| Written feedback drafted by AI, edited, and read by the firm | Written feedback drafted by AI, edited by you, read by the team on its Results page once you save |

## How it works

1. A team saves its Looking ahead paragraph. Nothing is scored yet, because the team can still change it.
2. When you close the year, each paragraph is final. When you open the Grades tab, the AI scores every waiting paragraph that has no draft yet, one at a time; each row fills in as its draft arrives, with the coloured waiting dots until then.
3. You open a team with Grade, read, adjust any part, edit the feedback and press Save. Saving records the four part scores (AI score plus your adjustment, each kept between 0 and 2.5), the total out of 10, your note and the feedback.
4. A graded paragraph moves to the Graded tab. You can open it again and change it; the team sees the newest saved feedback.
5. The Gradebook CSV gets the total and the four parts for each year, and the writing grade (the average of the totals you saved, as now under RW-D12).

## The AI's part scores: rules

- It sees the paragraph, the year's decisions, the figures the team saw (the same `seen` block Daniel gets) and the four rubric parts. It returns, for each part, a score from 0 to 2.5 in steps of 0.5 and one sentence of reason.
- Figures in a reason must be in its inputs. Banned words checked as whole words. A draft that fails a check is dropped and the row says "No draft: {reason}. Grade it yourself, or draft again."
- It never saves a grade by itself. Until you press Save, the row is Waiting.
- The per-class switch stays: "Draft grades for each paragraph" (was "Draft marks"). With it off, the four boxes start at 0 and there's no draft.

## The feedback the team reads: rules

- Drafted by AI from the same inputs, two to four sentences, in plain words, to the team as "you". It says what the paragraph did well and one thing to sharpen, tied to a rubric part.
- Participant word rules apply: no score, rank, grade, course, class, student, week or round; no "the model", "the engine" or "the AI". It's checked before you see it; you edit it, and what you save is what the team reads.
- The team sees the feedback only, not the number. The number goes to the Gradebook.
- On the team's Results page for that year, under Daniel's reply: "A note from your instructor".

## Screen 1: Grades tab (After the year)

```
Grades for 2030                                   [Waiting · 3] [Graded · 1]
Each team's Looking ahead paragraph, scored by AI on four parts.
Open a team to check the scores, adjust them and save.
Year  [2030 · 3]  [2029 · 0]  [All years]

  Team 1    Draft 7.5 of 10   Evidence 2 · Trade-off 2 · Belief 2 · Change of mind 1.5   [Grade]
  Team 2    • • •  (drafting)                                                            [Grade]
  Team 3    No draft: the reply named a figure that wasn't in its notes.                 [Grade]
```

## Screen 2: Grade page

```
← Back to Grades                     Team 1 · 2030                       [Save the grade]

THEIR PARAGRAPH                       | THE GRADE
"We still believe AI is coming at..." | Uses the evidence        AI 2.0  [ 0 ]  = 2.0
                                      |   "Cites 29% and 6% and the fees at 98%."
DANIEL'S REPLY                        | Names the trade-off      AI 2.0  [ 0 ]  = 2.0
"The profit fall from $83.3 million.."|   "Names the fall in profit and the strain."
                                      | States a belief, and why AI 2.0  [ 0 ]  = 2.0
WHAT THEY SAW                         |   "Says steady pace; ties it to the figures."
Profit $79.7M · strain 48 · trust 62  | What would change its mind AI 1.5 [ 0 ] = 1.5
Checking load 12% · future mgrs 1.10  |   "Names a fees line but not when it would act."
                                      | Total: 7.5 of 10
                                      |
                                      | Your note (only you see it)  [............]
                                      |
                                      | Feedback the team reads   [Draft again]
                                      | [You used the year's figures well and named ...]
                                      | What you save here is what the team reads.
                                                                    [Save the grade]
```

## Words, old beside new

| Where | Old | New |
|---|---|---|
| After the year tab | Marks | Grades |
| After the year lead | What the class chose, what the reading says, your marks for the paragraphs and what comes back later. | What the class chose, what the reading says, your grades for each team's Looking ahead paragraph and what comes back later. |
| Next step card | {year} is closed. Mark the paragraphs, then open {next}. | {year} is closed. You can grade each team's Looking ahead paragraph now, or later. Then open {next}. |
| Grades title | Your marks for {year} | Grades for {year} |
| Grades lead | Each team's paragraph with a mark out of 10. The adjustment starts at 0 and is added once. Marks sit beside the results and never change them. | Each team's Looking ahead paragraph, scored by AI on four parts. Open a team to check the scores, adjust them and save. Grades sit beside the results and never change them. |
| Tabs | (new) | Waiting · {n} / Graded · {n} |
| Year chips | (new) | {year} · {n} / All years |
| Row, drafted | Draft score {score}. | Draft {total} of 10 |
| Row, no draft | (new) | No draft: {reason}. Grade it yourself, or draft again. |
| Row, graded | Mark: {mark} out of 10 | {total} of 10 · saved {date} |
| Row button | Save the mark / Draft a mark | Grade (Waiting) / Open (Graded) |
| Empty | No team has written its paragraph for {year} yet. | No team has written its paragraph for {year} yet. (unchanged) |
| Empty, all graded | (new) | Every paragraph for {year} is graded. |
| Rubric title | Mark each paragraph on four parts, up to 2.5 each | Four parts, up to 2.5 each |
| Rubric part names | (long sentences) | Uses the evidence · Names the trade-off · States a belief, and why · What would change its mind (each keeps its sentence as a hint) |
| Grade page, part line | (new) | AI {score} · adjustment [0] · = {final} |
| Grade page, hint | The adjustment starts at 0 and is added once. | Type an adjustment. 0 keeps the AI's score. Each part stays between 0 and 2.5. |
| Total | (new) | Total: {total} of 10 |
| Note | Your note | Your note (only you see it) |
| Feedback | (new) | Feedback the team reads · Draft again · What you save here is what the team reads. |
| Save | Save the mark | Save the grade / Save changes |
| Notice | Mark saved. | Grade saved. The team can read your feedback now. |
| AI switch | Draft marks for each paragraph | Draft grades for each paragraph |
| Bell | {class}: {n} paragraphs wait for a mark. | {class}: {n} paragraphs wait for a grade. |
| Gradebook columns | Paragraphs marked · Writing mark | Paragraphs graded · Writing grade · {year} grade · {year} parts |
| Team's Results page | (new) | A note from your instructor |
| Manual | "Marking" sections | "Grading" sections, rewritten to the new screens |

## What changes underneath

- One add-only migration on the team's year: `grade_parts` (json: AI score, adjustment and reason for each part), `grade_feedback` (text) and `grade_feedback_at` (time). The existing score, adjustment and note columns stay; the total is saved into the existing score so the Gradebook and RW-D12 keep working.
- The existing draft writer (`ai.json` marking) is rewritten to return four part scores and reasons, and a second short writer drafts the feedback.
- Tests: the queue sorts by Waiting and Graded; a failed draft shows its reason and saves nothing; adjustments keep each part between 0 and 2.5; saving shows the feedback on the team's Results page and never the number; the feedback passes the participant word list.

## Decisions inside this design (Claude's picks)

- **G1.** Score when you open the Grades tab after the year closes, not when the team saves. Options: **(a) on opening the tab, after close**; (b) when the team saves, redrafted on each change; (c) only when you press Draft.
- **G2.** The team reads the feedback, not the number. Options: **(a) feedback only**; (b) feedback and the total; (c) nothing.
- **G3.** Steps of 0.5 for each part. Options: **(a) 0.5**; (b) 0.25; (c) whole points out of 10 with no parts.
