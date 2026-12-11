# Retraining operations people: economics review (item 103, RW-D54)

For Vikram's decision before anything changes in the model. Every figure is profit added up over 2033 to 2035 against the same team without retraining, from the current model.

## What's wrong

The approved design (`26-economics-review-walk.md`) said retraining answers Kenji's people and is "the one way to add experienced people when the outside market is thin". As built, it does neither:

1. It moves a share of every operations associate and specialist each year, whether or not operations still needs them. Operations work goes undone and client work slips.
2. Everyone moved joins client work as an analyst, where nearly every team already has more people than the work needs. So it never adds experienced people.

The result is a choice that loses money for every reference team in every future:

| Team | AI moved fast | AI helped people | AI was held back |
|---|---|---|---|
| Builder, 10% | −$5M | −$67M | −$66M |
| Middle, 10% | −$7M | −$64M | −$55M |
| Waiter, 10% | −$71M | −$83M | −$90M |
| Cutter, 10% | −$10M | −$23M | −$19M |
| Walk's team, 10% | −$5M | −$36M | −$79M |

At 5% the losses are about half. A choice that always loses only teaches teams to avoid it.

## Why "fill only the seats client work needs" doesn't work

I tried the obvious fix first: move only people operations can spare, into seats client work is short of. It moved nobody, for any team, in any future. In this model a firm is short or long everywhere at once. When AI takes operations work, it has taken client work too, and promotion fills experienced seats from the surplus of analysts before retraining comes into play. When a firm is short of client people (the cutter), operations is short as well. A mechanism that nothing reaches is decoration, so this option is out.

## Options

1. **Retrain only the people operations no longer needs; they join client work as analysts, and the firm earns trust for keeping them. My pick.** Only people beyond operations' own need move, so no work is left undone. Each costs $15,000. Trust rises 1.5 points for every 100 people retrained (a new constant, `retrain_trust`, an assumption), the counterpart of the trust lost when people are let go. Where operations needs everyone, nobody moves and Results says so.

   | Team, 10% | AI moved fast | AI helped people | AI was held back |
   |---|---|---|---|
   | Builder | 93 moved, −$4.6M, trust +1.0 | 8 moved, −$5.1M | nobody moves |
   | Middle | 70 moved, −$3.6M, trust +0.8 | nobody moves | nobody moves |
   | Walk's team | 103 moved, −$4.2M, trust +1.2 | 42 moved, −$1.5M, trust +0.5 | 9 moved, −$8.9M |
   | Waiter, cutter | nobody moves (operations needs everyone) | | |

   What it teaches: retraining is how a firm treats the people AI made surplus. It costs a little and earns some trust. It doesn't fix the client ladder, because the seats it would fill are already full. That matches what Kenji and Tomas say in 2033.

2. Specialists join client work as senior associates, not analysts, so retraining does add experienced people. It reaches nobody for the same reason as above: experienced client seats are always full by the time retraining applies.

3. Take the card out and keep Kenji's request as story only. Simple, but it drops a choice you approved and teams ask about.

4. Keep it as built and teach it as a trap. It fails the rule that a choice should be worth weighing in some future.

## If option 1 is approved

- Python first: the rule above, `retrain_trust` 1.5 in `constants.csv`, and a check that retraining moves people only where operations has spare people and never lowers how much client demand is met.
- The PHP engine and the JavaScript copy follow, fixtures rebuilt.
- Results: "Retrained {n} operations people" or "Retrained nobody: operations needs everyone it has".
- The card hint: "Only people operations no longer needs are retrained. $15,000 each. Trust rises a little for each person you keep this way."
- The 2033 section of the faculty insights is rewritten with the new figures.

## Also decided with this review

RW-D53: the promotion card stays as built. Judging readiness by running one engagement first never pays in money (about −$17.5M over five years for the walk's team), and judging by output pays a little except where AI is held back. The faculty insights already say so, and the debrief teaches it: the honest choice often costs money.

## As built (11 Dec 2026)

Option 1, in PR 69. 43 of 43 checks pass; the PHP engine and the JavaScript copy reproduce every fixture value, including the retraining variant. The card hint reads: "Only people operations no longer needs are retrained, about $15,000 each. They join client work at entry level, and trust rises a little for each person you keep this way." Results says how many moved and that trust rose, or that nobody was retrained because operations needs everyone it has. Measured on the built rule (it uses operations' full need for next year, including checking, so fewer people count as spare than in the option table above): the walk's team at 10% moves 78 people over 2033 to 2035 where AI moved fast (−$3.3M, trust +0.9), 20 where AI helped people (−$1.0M, trust +0.2), and nobody where AI was held back.
