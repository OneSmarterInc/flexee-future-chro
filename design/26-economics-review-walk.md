# Economics review after the walk (items 88, 95, 97, 99, 103, 110, 111; RW-D43 to RW-D46)

For Vikram's approval before any model change. Every number below comes from the Python model, run on a scratch copy; nothing in `economics/` has changed. The walk team is Vikram's exact cards from the walk of 10 December, which the model reproduces to the dollar ($74.0M in 2027, $34.2M in 2035, judgment 62.3).

## The short version

1. Item 110 is a real defect and the fix is safe: the seats a level needs now include the checking it does.
2. Item 88 is a real defect and the fix is safe: the 2030 outage is worked out from the 2029 cards.
3. RW-D44 can't do all three things it was asked to do at once. Teaching can pay back, the cutter can earn the most money when AI moves fast (PA-1), and the builder can teach 6%, but only two of the three hold together. That's RW-D48 below, and it needs your decision.
4. The rest are new choices or new rules, set out as designs with proposed numbers, built after you approve them.

## 1. Item 110: seats include checking (fix)

**The defect.** The model decides how many experienced people the firm needs next year from the work that level does by hand. It leaves out the checking, which falls on that same level. So it loads the checking onto the experienced people and then says the firm doesn't need more of them. Promotions and outside hires stop while strain climbs.

**The fix.** Next year's need at levels 1 and 2 adds the checking work, split as the model already splits it (60% to level 1, the rest to level 2). That's the same rule the model uses this year to work out what the firm can deliver, so the two rules agree.

**Effect on the walk team, AI moved fast:**

| | Today | With the fix |
|---|---|---|
| Experienced, client work, 2035 | 197 | 221 |
| Experienced, operations, 2035 | 87 | 98 |
| Strain, 2035 | 61 | 57 |
| Profit, 2035 | $34.2M | $43.2M |
| Judgment | 62.3 | 64.5 |

It helps, but it doesn't stop the experienced level from shrinking. That's correct: when AI moved fast, AI does 75% of mid-level work by 2033, so the firm really does need fewer experienced people. Strain still rises, because more of what's left of their time goes to checking. The lesson stands, but now a team's cards can soften it.

**Side effect.** The builder now earns more than the cutter in the fast-AI future ($629M against $604M over nine years), so PA-1 fails on this fix alone. See RW-D48.

## 2. Item 88: the outage uses last year's cards (fix)

The brief says the outage happened in spring and the tools are back. Today the model works out the loss with the cards the team sets after reading that. The fix uses the share of work AI did, and the share it did alone, from the year before.

For the walk team (with item 110): the outage costs 52 people's worth of work, not 88, and 2030 profit is $33.8M, not $20.4M, because moving tax returns and client reports to AI in 2030 no longer counts against a past outage. The check that the outage spreads further when AI works alone still passes (the cutter loses more per unit of AI work than the builder).

## 3. RW-D44 and RW-D48: what teaching can be

**What the walk showed.** At 10% teaching costs a lot (about $13M in 2027) and buys nothing back.

**What I found in the model.** Teaching does one thing today: it makes people ready for promotion sooner. Readiness almost never limits promotion, because the number of seats does. So no change to the readiness formula makes teaching pay. Teaching has to pay in other ways: people who are taught work better, check faster and stay longer. I tested all three, at a range of strengths, with items 110 and 88 in.

**The tension.** The builder teaches 6%. As soon as teaching pays back, the builder earns more money than the cutter in every future, which is the dominant strategy the pedagogy audit removed (PA-1). Making the fast-AI future harsher doesn't separate them. I tested higher AI capability, cheaper AI and faster price falls, and each one moves the builder and the cutter together.

**Three options:**

| | A. Teaching full price, small slow return | B. Teaching as insurance, builder teaches 2% | C. As today, no return |
|---|---|---|---|
| Teaching's cost | All hours taught are lost to client work | Half the hours are lost; the rest is taught on live work | All lost |
| Return | Taught people 10% more productive, check 30% faster, 2% fewer leave; builds slowly (15% a year) | 15% more productive, check 30% faster, 3% fewer leave; builds at 20% a year | None |
| Walk team, 10% teaching against none, nine-year profit (fast / helping / held back) | −$192M / −$195M / −$54M | −$60M / −$53M / +$99M | −$179M / −$195M / −$148M |
| Walk team judgment, 10% against none | 65.1 against 73.6 | 71.6 against 73.6 | 64.9 against 73.6 |
| Builder's teaching | 6% | 2% (changed) | 6% |
| Checks that fail | PA-1 (9-year money), checking capacity | PA-1 (9-year money and 2028), checking capacity | PA-1 (9-year money), checking capacity |
| Best team overall in each future | differs | differs | differs |

What each teaches:

- **A:** teaching never pays in money, and it lifts the pipeline only a little (0.80 to 0.81 in the fast-AI future). The honest lesson would be "when AI takes the middle of the ladder, there's little to grow people into". That contradicts what the sim is for.
- **B:** teaching costs about $60M when AI moves fast or helps people, and pays about $100M when AI is held back. It's insurance, and it costs a little judgment. This is what you asked for. The builder still has the best judgment, and the best team still differs between futures, so there's no dominant strategy by overall result. What goes is the rule that cutting earns the most *money* when AI moves fast, in 2028 and over nine years.
- **C:** today's behaviour.

**RW-D48. Which does teaching become?**

1. **B, and replace PA-1's two money checks with "the best team overall differs between futures" and "the builder has the best judgment", which already exist and still pass.** Claude's pick. The audit's aim, no single winning strategy, still holds, measured by overall result rather than money. The cutter still earns $621M against the builder's $724M when AI moves fast, and it still wins on cost per person. The debrief says so plainly.
2. A, keeping PA-1 as written. Teaching stays a cost, and the 2027 insights say so.
3. Hold: fix items 110 and 88 only, with no change to teaching, and decide RW-D44 after a class has played.

**The checking-capacity check** fails under every option. Spending on checking capacity now costs about $1M to $4M net over nine years when AI helped people (it was +$9M). It still pays clearly when AI moves fast. I propose to reword the check rather than change the $2.5M a year participants read: "pays when AI moves fast, and costs under $15M in the other two".

## 4. Item 99: Ruth's terms

**The defect.** Keeping Ruth two years keeps 50% of her knowledge; a capture year keeps 70%. A team with its own knowledge system keeps 60% whichever it chooses. The meeting teaches the opposite: a playbook holds rules, not judgment.

**Proposal:**
- Keeping her two years keeps 85% of her knowledge, because she teaches the hard cases.
- A capture year keeps 70%.
- Letting her go keeps what the firm's system keeps.
- Letting her go also costs one more partner a year later (Daniel's four partners over 55 are watching): one fewer leader in client work and a 2-point fall in trust.
- The check that 'go' earns the least of the three stays, and a new check says 'stay' keeps the most knowledge.

## 5. RW-D43: colleague requests with consequences

| Year | Request | Today | Proposal |
|---|---|---|---|
| 2027 | Maya: graduate offers | Sets the card | Keep |
| 2028 | Sofia: four days or she goes | Story only | Three choices. **Agree four days:** a little less checking capacity this year, strain −1, trust +1. **Say no:** she leaves, a manager is lost and strain +1. **Less reviewing, more advisory:** she stays full time, $0.1M a year, strain −1.5. One person barely moves a 2,000-person firm, so these are small effects on figures the team sees, and Results says what happened to Sofia. |
| 2029 | Arjun: who plans AI work | Sets the card | Keep |
| 2030 | Helen: what she tells her client | Story only | Two choices, beside the message. **A fair discount now:** $1M off fees, trust with clients holds. **No discount:** fees kept, and about $2M of 2031 fees lost from clients who leave. The text stays. |
| 2031 | Helen and Maya: who runs her engagements | Story only | Becomes the promotion card (item 95, below). |
| 2032 | Ruth: her terms | Sets the card | Keep, with item 99. |
| 2033 | Kenji: his eight people | Story only | Becomes the retraining card (item 103, below). |
| 2034 | Daniel: the handover | Text | Keep; RW-D47's ending reads it. |

## 6. Item 95: how promotion is judged (new card, from 2031)

The 2031 meeting builds to "don't promote on the 70% rating", but no card lets a team act on it. A new choice on the Talent card, from 2031: **how you judge who's ready.**

- **Output rating:** promotes the most people, but some aren't ready. More errors and more people leaving among new managers.
- **Managers' judgment** (the default): no change from today.
- **Running an engagement first:** promotes fewer this year, but those promoted are fully ready. Fewer errors, and it costs some senior time.

## 7. Item 103: moving people from operations into client work (new card, from 2033)

Eleven operations staff ask to retrain for client work. A new choice on the Talent card, from 2033: **retrain operations people for client work: none, some (5% of entry and experienced operations people a year) or more (10%).** Each costs $15,000 to train. They join client work a level down and are 80% as productive in their first year. It answers Kenji, and it's the one way to add experienced people when the outside market is thin.

## 8. Item 111: AI that checks AI's drafts (new card, from 2034)

The 2034 signal has no card. A new choice on the Governance card, from 2034: **use AI to check AI's drafts: no, or on work that's quick to check.** Checking time falls by a quarter on that work, at about $1.5M a year. Errors reaching clients rise a little, unless every piece of client work is also checked by a person. It speaks directly to strain, and it carries a risk a team has to weigh.

## 9. RW-D45: what the signals tell a team

**Today.** Each year has three signals, one for each future, and every class sees all three. They tell a team what each future would look like, not which one it's in.

**Proposal (Claude's pick, option 3):**
1. **The firm's own record becomes the main evidence.** Results adds one line: "This year AI could do X% of entry-level work and Y% of mid-level work, and fees for the same work were Z% of 2027's." These come from the future that's playing.
2. **Each year shows two signals:** the drawn future's own signal, and one of the other two, alternating. No new content is needed, only a tag on each signal for its future. A team that reads every year sees one signal recur and can learn from it. Any single year stays mixed.
3. The forecast score (item 117) then measures something a team can learn.

## 10. RW-D46: the board's answer on the offer

In 2034, Grace gives the board's answer, chosen from the team's 2034 record:

| Answer | When |
|---|---|
| "The board turned down the offer." | Trust at least 65, future managers at least 0.75, and profit at least $20M |
| "The board turned it down, for now." | Profit above zero and two of those three |
| "The board accepted the offer." | Otherwise |

How the reference teams and the walk team land, by future (fast / helping / held back):

| Team | Answer |
|---|---|
| Builder | for now / turned down / turned down |
| Middle | accepted in all three |
| Cutter | accepted in all three |
| Waiter | accepted / for now / for now |
| Walk team | turned down in all three |

## Order of work after your answers

1. Python: items 110 and 88, teaching as RW-D48 decides, item 99, and the checks. Rebuild the fixtures, then the PHP and the prototype engine, in one pull request.
2. The new choices (Sofia, Helen, promotion, retraining, AI checking AI) in a second economics pull request, each with a check that a reference team's result moves when the choice changes.
3. RW-D45 and RW-D46 with the ending (RW-D47).

## What I need from you

1. **RW-D48:** 1, 2 or 3. My pick is 1.
2. **Items 110, 88 and 99, and the checking-capacity check rewording:** approve or change.
3. **The new choices** (sections 5 to 8): approve, change or drop each one.
4. **RW-D45 and RW-D46** as proposed: approve or change.
