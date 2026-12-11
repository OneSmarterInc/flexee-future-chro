# "Why profit moved" on Results (items 58 and 90): review

For Vikram's decision before anything is built. These are words participants read, so the old and new are side by side (RW-D52).

## The problem

Results shows profit for the year and the year before, and nothing about why it moved. On the walk, profit fell $22.4 million in 2028 and $21.0 million in 2030, and the screen gave no way to tell the team's own choices from the market, the outage or choices made earlier. Item 90 asked for the share of a loss that came from the year's own changes.

## Two ways to explain it

**Where the money moved.** Fees and four kinds of cost, each against the year before. They add up to the change in profit exactly. They say where, not why: teaching shows up as lower fees, because hours spent teaching aren't billed.

**What this year's choices did.** Each card the team changed this year, undone one at a time, with the profit it made or cost. The rest is the market, the year's events and choices from earlier years. This names decisions, but the parts don't add exactly, because choices interact.

## Options

1. **Both, in that order. Claude's pick.** The money lines make the sum honest; the choices make it a lesson.
2. The choices only (item 58 as written).
3. The money lines only.

## The words, for the walk's 2028 (AI moved fast)

Now: the Results page shows profit $64.8 million beside last year's $87.2 million and nothing else.

New, under the figures:

> **Why profit moved**
> Profit fell from $87.2M (2027) to $64.8M (2028), down $22.4M.
>
> Where the money moved, against last year:
>
> | | |
> |---|---|
> | Fees | −$19.4 million |
> | People: pay, hiring, coaching and severance | −$0.1 million |
> | AI tools | −$3.7 million |
> | Errors that reached clients, and the rules on AI | +$0.9 million |
> | Other programmes | no change |
>
> What your choices this year did:
>
> - AI drafts audit testing and people check it: −$4.0 million
> - AI coaching for analysts at 50%: −$1.6 million
> - Every piece of client work checked: −$0.8 million
> - Graduate offers and operations hiring: −$0.1 million
>
> Your choices this year: −$6.0 million. The other −$16.4 million came from fees for the same work, the year's events, and choices you made in earlier years. The parts don't add exactly, because choices work together.

For the walk's 2030 the choices come to −$2.2 million and the other −$18.8 million includes the outage, which Results already names.

Notes on the words:

- A cost that rose shows as a minus, because it lowered profit; a fee rise shows as a plus. One sign rule throughout: what it did to profit.
- A choice that moved profit by less than $0.1 million is left out of the list, so the list stays short; it still counts in the total.
- The odds and the paragraph never appear: they don't change profit.
- In a three-year class the comparison is the last year shown against the year before the decision, and "this year's choices" reads "your choices".

## What the build needs

- The model reports four cost lines (people, AI tools, errors and rules, other programmes) in all three copies: Python first, then the PHP engine and the JavaScript copy, fixtures rebuilt. A check: fees less the four lines equals profit, every year, every team.
- The choice list re-runs the engine once for each card the team changed, when Results opens: about ten runs of a few milliseconds each.
- Words in the content pack; a test with two contrasting teams (RW-D41): one whose choices cost more than the market, one the other way round.
- The manual's Results section gets one line.

## As built (11 Dec 2026)

Option 1, in PR 70. The model reports three new cost lines (people, errors and rules, other programmes) beside AI tools in all three copies, and a check holds that fees less the four equal profit for every team, year and future (watched failing with coaching left out). Results compares the last year shown with the year before the decision; in 2027 that is "the firm as you found it", the record with no decisions. Amounts use the screen's short form ($64.8M). Under $50,000 reads "no change"; a choice under $0.1M is left off the list but counted in the total.
