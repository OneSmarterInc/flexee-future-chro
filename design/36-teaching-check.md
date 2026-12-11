# Teaching time: what it costs and when it pays back (check for Vikram, 11 Dec 2026)

Vikram's walk showed teaching time at 5% costing $9.9M in 2028 while future managers moved from 1.09 to 1.10. This note runs the Python model with teaching set for every year, against the same team with no teaching, to see whether that size is what we want.

## What the model does with teaching (RW-D44, RW-D48)

Managers and partners give a share of their time to teaching. Half of it comes out of client hours (`mentor_capacity_cost` 0.5); the rest happens on live work. The benefit builds slowly: each year closes a fifth of the gap to the teaching level (`mentor_build` 0.2). At full teaching (10%), people who were taught produce 15% more, check AI work 30% faster, and leave 3 points less often each year.

## What it does, middle team, teaching every year

| Future | 5% teaching, nine-year profit change | First year profit is ahead | Future managers by 2035 | Other effects by 2035 |
|---|---|---|---|---|
| AI moved fast | −$21M | 2034 | 0.44 to 0.45 | Strain 95 to 82, client errors 20.9 to 16.0 |
| AI helped people | +$8M | 2033 | 0.61 to 0.66 | Little change |
| AI was held back | +$63M | 2029 | 0.64 to 0.71 | Little change |

At 10% the costs roughly double (about $17M a year) and so do the gains: −$58M, −$5M, +$109M. The builder team, which already teaches people in other ways, loses money from teaching in two of the three futures over nine years (−$28M and −$19M at 5%).

## The two problems

1. It pays back late or not at all in two futures. Teams pay $8M to $9M a year from 2028 and don't see profit come back until 2033 or 2034, or never.
2. The figure teams watch hardly moves. Future managers rise by about 0.005 by 2029. The gains land in output, checking speed, fewer people leaving and, under fast AI, less strain, and no results line says so. A team sees a large cost and no sign of a return, and the likely lesson is "don't teach".

## Options

1. Keep the economics. Add a results line each year saying what teaching gave back: "Teaching: analysts you taught produced 4% more, checked AI work 6% faster, and 12 fewer left." The faculty insights say the payback is slow and works as a hedge.
2. Lower the cost. Change `mentor_capacity_cost` from 0.5 to 0.3, so more teaching happens on live work. At 5% for the middle team, nine-year profit becomes +$7M, +$33M and +$77M: teaching pays back in all three futures, still slowly.
3. Both 1 and 2. **Claude's pick.**

Option 3 keeps teaching a slow, real investment, makes it pay over the arc in every future, and shows teams where the return lands. A faster build (`mentor_build` 0.2 to 0.35) was also tested. It adds less than lowering the cost and still barely moves future managers by 2029 (+0.010), so it isn't proposed.

Changing a constant changes what the simulation teaches, so it needs Vikram's word. The order is: Python, then the 44 checks (the careful team must still lead), then rebuild the fixtures, then the PHP and JavaScript copies. Any check that fails comes back to Vikram before going further.

## Checks on lowering the cost (11 Dec 2026)

Vikram first picked option 3. Before changing anything, the 44 checks were run with `mentor_capacity_cost` at 0.45, 0.40, 0.35 and 0.30. Every value breaks two checks: "Cutting still pays first when AI arrives fast" (at 0.45 the middle team earns $76M against the cutter's $75M in 2028) and "There is no single winning strategy" (the builder team wins in all three futures). At 0.30, "Teaching is insurance" also fails, because teaching costs nothing when AI moves fast. Vikram then picked option 1 (RW-D64): the economics stay, and each year's results show what teaching gave back.
