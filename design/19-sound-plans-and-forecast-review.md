# The Future CHRO: sound plans and the yearly forecast (PA-3, PA-4)

7 Dec 2026. The review before building PA-3 and PA-4 from the pedagogy audit. It gives every word teams will read, how each part works, and the calls for Vikram. My pick is in bold.

## What it teaches

PA-3 teaches calibration. Until now the plan from the firm's AI tool had a planted flaw every year, so by 2029 teams hunted for the flaw instead of judging the plan. From now on the plan is sound in 2030 and 2033. Checking still costs meeting minutes, so a team that checks everything pays for it in questions it could not ask.

PA-4 teaches reasoning under uncertainty. Each year the team says how likely it thinks each future is. The replay scores those odds against the future that happened, so the class can see who read the signals well, apart from who was lucky.

Both apply to the full format only for PA-3 (the workshop's three years, 2027, 2029 and 2031, keep their flawed plans), and to both formats for PA-4.

## PA-3: the two sound plans

The plans do not change the engine's results. A plan is something teams read and check. Only the words change, in `resources/content/ashby/years.json`, and the prototype follows.

### 2030: the vendor's recovery plan

| Part | Now (flawed) | New (sound) |
|---|---|---|
| Claim | "Every workflow will be back to normal in **four days** once the tools return." | "The tools are back in three weeks. Clearing the backlog after that takes **about as long again**, with the people you have now." |
| Check: who it assumes can do the work by hand (3 min) | It assumes the 2027 headcount. | "It counts the people you have now at each level, including the ones who left and the graduates you didn't hire." |
| Check: compare it with the backlog (3 min) | The backlog needs stretched seniors. | "Its backlog matches the team leaders' own count, and it puts the senior people's hours in." |
| Check: the vendor's dates (2 min) | Right. | Right (no change). |

### 2033: the strategy refresh

| Part | Now (flawed) | New (sound) |
|---|---|---|
| Claim | "Fees recover by **12%** over five years, on the trend since 2030." | "Fees keep falling for the next five years, at **the same rate as since 2029**." |
| Check: where the trend starts (3 min) | It starts from the 2030 dip. | "It starts in 2029, before the outage, so the dip doesn't flatter it." |
| Check: compare it with 2029 (3 min) | Fees have been falling. | "Measured from 2029 it says what the fees say: falling, not rising." |
| Check: the arithmetic (2 min) | Right. | Right (no change). |

The 2033 plan has no number on purpose. A true figure would differ by future and would give the future away a year early.

### What else changes

1. The teaching notes for 2030 and 2033 add: "Watch for: teams that spend their minutes checking a plan that is sound. Ask what told them it was worth checking."
2. The manual's section on the strategy meeting no longer says the plan always has one thing wrong. It says: "Some years the plan is wrong in a way that matters. Some years it is sound. Checking costs minutes either way."
3. The replay adds one line for each team: "You checked the plan in N of M years. You found what was wrong in N of the M years it was wrong. You spent N minutes checking plans that were sound."
4. People at the meeting do not change. Claire's 2033 line ("Fees are down and they won't come back") now agrees with the plan, which is right.

## PA-4: the yearly forecast

### What teams see

On the Decide step, above the four cards, a new box:

> **Your odds on the three futures**
> How likely do you think each future is? Your three numbers must add up to 100. Anyone on your team can change them. They're saved with your cards, and nobody sees them until the replay.
> AI moved fast [ 34 ] · AI helped people [ 33 ] · AI was held back [ 33 ]
> *Total: 100*

The box starts at 34, 33 and 33. The CHRO cannot confirm unless the numbers add to 100. A team that leaves the box as it was gets the even odds, and the replay says so.

### At the replay

> **How well you read the signals**
> Each year you gave your odds on the three futures. The future that happened was **AI helped people**.
> 2027: 20% · 2028: 35% · … · 2034: 70% (the odds you gave the future that happened)
> **Your forecast score: 0.41.** The best possible is 0 and the worst is 2. Even odds every year score 0.67. (This is a Brier score: for each year, add up the squared gaps between your odds and what happened, then average the years.)

### What the instructor sees

1. **After the year, Across the class:** one new line, the class's average odds for the year, for example "Average odds: AI moved fast 41% · AI helped people 37% · AI was held back 22%". It does not name the future that happened.
2. **Replay:** a "Forecast score" column in the team table.
3. **Results CSV:** a "Forecast score (0 best, 2 worst)" column.
4. **Ask Claude:** the replay lookup gives each team's forecast score once the replay is open.

### How it is built

1. A new column, `forecast`, on the team's year (three numbers). The migration only adds a column, so it runs with the deploy (RW-D28).
2. The score is worked out in code, never by the AI. A unit test holds the formula: even odds score 0.667, full odds on the right future score 0, full odds on a wrong future score 2.
3. The engine and the Python model do not change, because the odds do not change results.
4. The prototype gets the box and the replay section, worded as above.

## Calls for Vikram

| No. | Question | Options |
|---|---|---|
| PF-1 | Must a team give odds before it confirms? | **(a) the box starts at even odds and must add to 100; leaving it as it was is allowed and shown at the replay;** (b) the team must change the numbers before it can confirm; (c) optional. |
| PF-2 | Which score? | **(a) the Brier score, with the plain line "the odds you gave the future that happened" beside it;** (b) the log score, which punishes a confident miss much harder and is harder to explain. |
| PF-3 | Show the class's average odds to the instructor each year? | **(a) yes, on After the year;** (b) only at the replay. |
| PF-4 | Does the forecast count in the grade? | **(a) a CSV column only; the instructor decides;** (b) part of the writing mark. |
| PF-5 | The 2033 plan | **(a) no number, as above, so it does not give the future away;** (b) a number worked out from the fees in the future that happened. |

## Order of work

One pull request: the plan words and checks, the manual and teaching notes, the forecast box, the score, the replay and instructor lines, the CSV column, Ask Claude, tests, then the prototype.
