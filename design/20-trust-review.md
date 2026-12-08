# The Future CHRO: trust that a team has to earn (RW-D34)

8 Dec 2026. Review before release, under Vikram's "go" to option 1. Nothing here is live until Vikram approves.

## What was wrong

Trust fell only when a team laid people off, and rose when it told people early, shared gains or reported to the board. Every year it drifted back toward 60. A team that did none of these sat at exactly 60 for nine years, so the trust part of the score (25%) gave a passive team full marks for nothing. Vikram's rehearsal (two kinds of work on AI drafts from 2029, no coaching, no teaching, never told people) came second on judgment and beat the builder on largest shortfall.

## What changes in the model

1. Trust falls by 0.05 points a year for each point of senior strain above 45 (`strain_trust`, `strain_trust_from`).
2. Trust falls by 1 point in any year when AI takes more of the firm's work and the team did not tell people early (`untold_trust`).
3. Because trust also drives productivity and who leaves, the cutter's profit fell enough to break PA-1. To restore it, AI in the fast-AI future does 6% more from 2029 (on top of PA-1's 5%). Entry-level capability there is now 67% in 2029 and 81% in 2030.

All three numbers are assumptions, marked so in the constants ledger.

## The numbers

| Team | Judgment (was) | Largest shortfall (was) | Profit 2027 to 2035, fast AI (was) | Trust 2035, three futures (was) |
|---|---|---|---|---|
| Builder | 66.1 (67.8) | 5.9 (6.5) | $590M ($593M) | 72, 76, 76 (about 76 to 80) |
| Middle path | 52.2 (53.1) | 24.8 (24.8) | $365M | 59, 62, 63 |
| Cutter | 20.3 (21.9) | 58.2 (56.1) | $605M ($618M) | 39, 41, 43 |
| Waiter | 59.3 (59.8) | 8.7 (8.2) | $306M | 59, 59, 59 (60) |
| Vikram's rehearsal | 62.7 (65.3) | 5.0 (2.5) | $422M | 55, 56, 58 (60) |

PA-1 still holds: in the fast-AI future the cutter earns the most of the four, $605M against the builder's $590M. The builder still has the best judgment. 33 of 33 checks pass, including a new one: every reference team that never tells people early ends below where it started on trust, in the fast-AI future. That check was watched failing with the change switched off (the waiter sits at 60).

## What it does not fix

The rehearsal still has a smaller largest shortfall than the builder (5.0 against 5.9). It is close in the future where AI was held back, which rewards light use of AI, and the builder gives up most there. That is a real property of a cautious plan, not a free ride: light AI is a robust choice. The debrief guide can say so.

## Words that change

1. Set up, the fast-AI future: "AI can do 67% of entry-level work by 2029" (was 63%).
2. The 2030 signal: "AI can now do four fifths of entry-level work in drafting tests, and two fifths of mid-level work."
3. The 2032 signal: "AI can now draft almost all entry-level work, and checking it is the bottleneck."

## Also in this pull request

The prototype picks its people's quotes from the record, as the site now does.

## Call for Vikram

Approve and Claude merges (B4), or name a number to change.
