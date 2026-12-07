"""The assumptions sheet (decision PA-8): the numbers that move the results most, where each came from, and what
happens to each reference team's judgment if the number is 20% lower or higher. Built by build.py into
fixtures/assumptions.json. It reveals how the model works, so it is shown to instructors only, once the replay is open."""
import os, sys
sys.path.insert(0, os.path.dirname(os.path.abspath(__file__)))
import model  # noqa: E402

TEAMS = model.REFERENCE
SHIFT = 0.20
SHOW = 15
QUOTED = ("lateral_cost_mult", "severance_months")  # numbers participants read on their cards, always shown


def _rows_with(key, factor):
    orig = model._rows

    def rows(name):
        r = orig(name)
        if name == "constants.csv":
            r = [dict(x) for x in r]
            for x in r:
                if x["key"] == key:
                    x["value"] = repr(float(x["value"]) * factor)
        return r
    return orig, rows


def judgments(key=None, factor=1.0):
    if key is None:
        return {n: model.judgment(model.team(n))[0] for n in TEAMS}
    orig, patched = _rows_with(key, factor)
    model._rows = patched
    try:
        return {n: model.judgment(model.team(n))[0] for n in TEAMS}
    finally:
        model._rows = orig


def sheet():
    base = judgments()
    rows = []
    for r in model._rows("constants.csv"):
        v = r["value"]
        if "|" in v or r["unit"] == "year" or r["source"].startswith("Calibrated"):
            continue  # calibrated numbers are set by the firm's starting figures, not assumed
        if float(v) == 0:
            continue
        low, high = judgments(r["key"], 1 - SHIFT), judgments(r["key"], 1 + SHIFT)
        move = max(abs(low[n] - base[n]) for n in TEAMS) + max(abs(high[n] - base[n]) for n in TEAMS)
        best = lambda j: max(j, key=j.get)  # noqa: E731
        rows.append({"key": r["key"], "value": float(v), "unit": r["unit"], "source": r["source"],
                     "builder_low": low["builder"], "builder_high": high["builder"],
                     "best_low": best(low), "best_high": best(high), "move": move})
    rows.sort(key=lambda x: -x["move"])
    top = rows[:SHOW] + [r for r in rows[SHOW:] if r["key"] in QUOTED]
    return {"shift": SHIFT, "base": base, "rows": top}


if __name__ == "__main__":
    s = sheet()
    for r in s["rows"]:
        print(f"{r['key']:28} {r['value']:>12g}  builder {r['builder_low']:.1f}..{r['builder_high']:.1f}  best {r['best_low']}/{r['best_high']}  move {r['move']:.1f}")
