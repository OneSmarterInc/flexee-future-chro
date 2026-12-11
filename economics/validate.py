"""Plain-English checks on the Future CHRO pipeline model. Run: python3 validate.py"""
import copy
from model import simulate, summary, judgment, team, FUTURES

T = {n: team(n) for n in ("builder", "middle", "cutter", "waiter")}
R = {(n, f): simulate(T[n], f) for n in T for f in FUTURES}
S = {k: summary(v) for k, v in R.items()}
yr = lambda rows, y: next(r for r in rows if r["year"] == y)
checks = []


def check(name, ok, detail=""):
    checks.append((name, bool(ok), detail))


w27 = yr(R[("waiter", "complement")], 2027)
check("The firm as you find it earns a healthy margin in 2027 and meets its work",
      0.18 <= w27["profit"] / w27["revenue"] <= 0.32 and w27["met_demand"] > 0.98,
      f"margin {w27['profit'] / w27['revenue']:.0%}, revenue ${w27['revenue'] / 1e6:.0f}M")
wr = R[("waiter", "rapid")]
check("A firm that changes nothing is squeezed when competitors adopt AI fast",
      yr(wr, 2035)["profit"] < 0.5 * yr(wr, 2027)["profit"],
      f"profit ${yr(wr, 2027)['profit'] / 1e6:.0f}M in 2027, ${yr(wr, 2035)['profit'] / 1e6:.0f}M in 2035")
# RW-D48 (10 Dec 2026) retired PA-1's two money checks (the cutter out-earns the others in 2028 and over nine
# years when AI moves fast) once teaching pays back. No single winning strategy is now held by overall result:
# the best team differs between futures, and the builder has the best judgment (checks below).
check("Cutting still pays first when AI arrives fast: in 2028 the cutter out-earns the middle team (rapid)",
      yr(R[("cutter", "rapid")], 2028)["profit"] > yr(R[("middle", "rapid")], 2028)["profit"],
      ", ".join(f"{n} ${yr(R[(n, 'rapid')], 2028)['profit'] / 1e6:.0f}M" for n in T))
check("Cutting ahead of what AI can do hurts at once when AI is slow: in 2028 the cutter earns least (constrained)",
      all(yr(R[("cutter", "constrained")], 2028)["profit"] < yr(R[(n, "constrained")], 2028)["profit"] for n in ("builder", "middle", "waiter")))
check("...and costs later: by 2033 the cutter meets under 60% of its work (complement and constrained)",
      all(yr(R[("cutter", f)], 2033)["met_demand"] < 0.60 for f in ("complement", "constrained")),
      ", ".join(f"{f} {yr(R[('cutter', f)], 2033)['met_demand']:.0%}" for f in ("complement", "constrained")))
check("By 2035 the cutter's pipeline is under 60% of the builder's, in every future (was half until RW-D33's up or out)",
      all(S[("cutter", f)]["end_bench"] < 0.6 * S[("builder", f)]["end_bench"] for f in FUTURES),
      "; ".join(f"{f}: cutter {S[('cutter', f)]['end_bench']:.2f}, builder {S[('builder', f)]['end_bench']:.2f}" for f in FUTURES))
best = {f: max(T, key=lambda n: S[(n, f)]["overall"]) for f in FUTURES}
check("There is no single winning strategy: the best team differs between futures", len(set(best.values())) >= 2,
      ", ".join(f"{f}: {n}" for f, n in best.items()))
J = {n: judgment(T[n])[0] for n in T}
check("Judgment: the builder has the best worst case across the three futures", max(J, key=J.get) == "builder",
      ", ".join(f"{n} {v:.1f}" for n, v in J.items()))
check("Cutting earns more than doing nothing when AI moves fast: over nine years the cutter out-earns the waiter (rapid)",
      S[("cutter", "rapid")]["cum_profit_m"] > S[("waiter", "rapid")]["cum_profit_m"],
      ", ".join(f"{n} ${S[(n, 'rapid')]['cum_profit_m']:.0f}M" for n in T))
from model import regret
RG = {n: regret(T[n])[0] for n in T}
check("Regret: the builder falls least short of the best in any future (PA-2)", min(RG, key=RG.get) == "builder",
      ", ".join(f"{n} {v:.1f}" for n, v in RG.items()))
check("Up or out: when AI takes senior associates' work, analysts with no seat above leave over time (RW-D33)",
      sum(r["stalled"] for r in R[("builder", "rapid")]) > sum(r["stalled"] for r in R[("waiter", "rapid")]),
      f"builder {sum(r['stalled'] for r in R[('builder', 'rapid')]):.0f}, waiter {sum(r['stalled'] for r in R[('waiter', 'rapid')]):.0f} people over nine years (rapid)")
check("Trust is not free: every reference team that never tells people early ends 2035 below where it started, in the fast-AI future (RW-D34)",
      all(R[(n, "rapid")][-1]["trust"] < 60 for n in T if not any(v.get("transparency") for v in team(n).values())),
      ", ".join(f"{n} {R[(n, 'rapid')][-1]['trust']:.0f}" for n in T))
def outage_hit(n, f):
    rows = R[(n, f)]
    return 1 - yr(rows, 2030)["met_demand"] / yr(rows, 2029)["met_demand"]
check("Changing nothing looks best at first, then falls behind if AI arrives fast: the waiter earns most in 2027 and least of the four in 2035 (rapid)",
      max(T, key=lambda n: yr(R[(n, "rapid")], 2027)["profit"]) == "waiter" and min(T, key=lambda n: yr(R[(n, "rapid")], 2035)["profit"]) == "waiter")
check("In a fast-AI world cutting is not simply wrong: over nine years the cutter out-earns the middle team and the waiter (rapid)",
      all(S[("cutter", "rapid")]["cum_profit_m"] > S[(n, "rapid")]["cum_profit_m"] for n in ("middle", "waiter")),
      ", ".join(f"{n} ${S[(n, 'rapid')]['cum_profit_m']:.0f}M" for n in T))
check("The 2030 AI outage hurts the AI-heavy cutter more than the builder (complement)",
      outage_hit("cutter", "complement") > outage_hit("builder", "complement"),
      f"cutter {outage_hit('cutter', 'complement'):.0%}, builder {outage_hit('builder', 'complement'):.0%}")
def flip(n, **kw):
    t = copy.deepcopy(T[n])
    for k, val in kw.items():
        t["2027"][k] = val
    return t
check("Checking every piece of work pays where AI drafts or works alone: the middle team and the cutter earn more with full checking, in every future",
      all(summary(simulate(flip(n, oversight="strong"), f))["cum_profit_m"] > S[(n, f)]["cum_profit_m"] for n in ("middle", "cutter") for f in FUTURES))
sub = copy.deepcopy(T["builder"])
for y in sub:
    sub[y]["workflows"] = {k: ("draft_check" if m == "assist" else m) for k, m in sub[y].get("workflows", {}).items()}
sub["2027"]["tutor"] = 0.0
check("When people draft and AI helps, the 2035 pipeline is stronger than when AI drafts and people check, other choices the same",
      all(summary(simulate(T["builder"], f))["end_bench"] > summary(simulate(sub, f))["end_bench"] for f in FUTURES),
      ", ".join(f"{f} {summary(simulate(T['builder'], f))['end_bench']:.2f} vs {summary(simulate(sub, f))['end_bench']:.2f}" for f in FUTURES))

# ---- v0.2 mechanisms ----
m28 = yr(R[("middle", "complement")], 2028)
check("Checking AI is hidden work: when AI drafts and people check, review takes at least a tenth of the hours AI saves (middle, complement, 2028)",
      m28["review_units"] >= 0.10 * m28["ai_units"], f"review {m28['review_units']:.0f} units for {m28['ai_units']:.0f} units of AI work")
check("Review load wears people down: by 2029 the middle team's strain is above the builder's, in every future",
      all(yr(R[("middle", f)], 2029)["strain"] > yr(R[("builder", f)], 2029)["strain"] for f in FUTURES),
      ", ".join(f"{f} {yr(R[('middle', f)], 2029)['strain']:.0f} vs {yr(R[('builder', f)], 2029)['strain']:.0f}" for f in FUTURES))
check("Sharing the gains lowers strain, other choices the same (middle, complement, 2031)",
      yr(simulate(flip("middle", share_gains=True), "complement"), 2031)["strain"] < yr(R[("middle", "complement")], 2031)["strain"])
check("Knowledge kept in a firm-owned system outlasts knowledge kept only in people: by 2035 the builder holds more firm knowledge than the middle team, in every future",
      all(yr(R[("builder", f)], 2035)["knowledge"] > yr(R[("middle", f)], 2035)["knowledge"] for f in FUTURES),
      ", ".join(f"{f} {yr(R[('builder', f)], 2035)['knowledge']:.0f} vs {yr(R[('middle', f)], 2035)['knowledge']:.0f}" for f in FUTURES))
fk = copy.deepcopy(T["cutter"]); fk["2029"]["knowledge"] = "firm"
def k_drop(rows):
    return yr(rows, 2030)["knowledge"] - yr(rows, 2031)["knowledge"]
check("When the vendor changes its terms in 2031, a firm that left its knowledge with the vendor loses more of it than one that owns it (cutter, complement)",
      k_drop(R[("cutter", "complement")]) > k_drop(simulate(fk, "complement")) + 5,
      f"vendor {k_drop(R[('cutter', 'complement')]):.0f} points, firm-owned {k_drop(simulate(fk, 'complement')):.0f}")
inc = lambda rows: sum(r["incidents"] for r in rows)
check("HR and IT planning AI work together cuts AI errors against IT planning alone (cutter, rapid)",
      inc(simulate(flip("cutter", planning="joint"), "rapid")) < inc(R[("cutter", "rapid")]))
check("Handing AI planning to IT costs the CHRO standing; a board report on people and skills builds it (2035 influence: builder above cutter, every future)",
      all(yr(R[("builder", f)], 2035)["influence"] > yr(R[("cutter", f)], 2035)["influence"] + 20 for f in FUTURES),
      ", ".join(f"{f} {yr(R[('builder', f)], 2035)['influence']:.0f} vs {yr(R[('cutter', f)], 2035)['influence']:.0f}" for f in FUTURES))
check("The same decisions give the same numbers", simulate(T["middle"], "rapid") == R[("middle", "rapid")])
check("No level ever has fewer than zero people",
      all(x >= -1e-6 for rows in R.values() for r in rows for x in r["delivery_levels"] + r["operations_levels"]))

# ---- v0.3: verification economics ----
from model import load_work, ai_split
W, M, TT = load_work()
def one(key, fam):
    w0 = [w for w in W[fam] if w["key"] == key][0]
    Wx = {f: [dict(w0, share=1.0)] if f == fam else [] for f in W}
    return ai_split(Wx, M, TT, {key: "alone"}, [0.5, 0.3, 0.1, 0], fam)[2] / (w0["risk"] * w0["fit"])
check("Work that can't be checked without redoing it (Type 3) gives more hidden errors when AI works alone than work that is cheap to check (Type 1), per unit of AI work",
      one("advisory_research", "delivery") > 2 * one("billing", "operations"),
      f"Type 3 {one('advisory_research', 'delivery'):.2f}, Type 1 {one('billing', 'operations'):.2f}")
wall_year = lambda rows: next((r["year"] for r in rows if r["wall_ratio"] > 1), None)
check("The verification wall: in the rapid future, checking needed passes what seniors can give for both teams where AI drafts and people check, and AI errors at least double after it",
      all(wall_year(R[(n, "rapid")]) for n in ("builder", "middle"))
      and all(yr(R[(n, "rapid")], 2035)["incidents"] > 2 * yr(R[(n, "rapid")], wall_year(R[(n, "rapid")]) - 1)["incidents"] for n in ("builder", "middle")),
      ", ".join(f"{n} hits it in {wall_year(R[(n, 'rapid')])}" for n in ("builder", "middle")))
check("No team hits the wall before 2031 in any future: it comes from years of growing AI output, not from one choice",
      all((wall_year(R[(n, f)]) or 9999) > 2031 for n in T for f in FUTURES))
mc = copy.deepcopy(T["middle"]); mc["2029"]["checking"] = True
check("Spending on checking capacity pays when AI moves fast and costs under $15M in the other two futures: middle team with and without it (reworded under RW-D48)",
      summary(simulate(mc, "rapid"))["cum_profit_m"] > S[("middle", "rapid")]["cum_profit_m"]
      and all(summary(simulate(mc, f))["cum_profit_m"] > S[("middle", f)]["cum_profit_m"] - 15 for f in ("complement", "constrained")),
      ", ".join(f"{f} +${summary(simulate(mc, f))['cum_profit_m'] - S[('middle', f)]['cum_profit_m']:.0f}M" for f in FUTURES))
def lost30(rows):
    r = yr(rows, 2030)
    return float(r["notes"][0].split()[2]) / max(1e-9, r["ai_units"]) if r["notes"] else 0.0
check("The outage spreads further when more work runs on AI alone: per unit of AI work, the cutter loses more in 2030 than the builder (complement)",
      lost30(R[("cutter", "complement")]) > lost30(R[("builder", "complement")]),
      f"cutter {lost30(R[('cutter', 'complement')]):.3f}, builder {lost30(R[('builder', 'complement')]):.3f} units lost per unit of AI work")

def ruth(name, terms, f):
    t = copy.deepcopy(T[name]); t.setdefault("2032", {})["ruth"] = terms
    return simulate(t, f)
late = lambda rows: sum(r["profit"] for r in rows if r["year"] >= 2032) / 1e6
check("Letting Ruth Adeyemi go in June costs the most of her three terms: profit 2032-2035 is lowest with 'go', for every team in every future (FF-D1)",
      all(late(ruth(n, "go", f)) < min(late(ruth(n, "capture", f)), late(ruth(n, "stay", f))) for n in T for f in FUTURES),
      ", ".join(f"{n} {late(ruth(n, 'stay', 'complement')) - late(ruth(n, 'go', 'complement')):+.0f}M" for n in T) + " (stay against go, complement)")
check("A capture project keeps Ruth's knowledge where the firm hasn't already: by 2035 the middle team holds more firm knowledge with capture than with 'go', in every future",
      all(ruth("middle", "capture", f)[-1]["knowledge"] > ruth("middle", "go", f)[-1]["knowledge"] for f in FUTURES),
      ", ".join(f"{f} {ruth('middle', 'capture', f)[-1]['knowledge']:.0f} vs {ruth('middle', 'go', f)[-1]['knowledge']:.0f}" for f in FUTURES))

if __name__ == "__main__":
    for name, ok, detail in checks:
        print(("PASS  " if ok else "FAIL  ") + name + (f"  [{detail}]" if detail else ""))
    print(f"{sum(ok for _, ok, _ in checks)} of {len(checks)} checks pass")
    raise SystemExit(0 if all(ok for _, ok, _ in checks) else 1)

# RW-D48: teaching is insurance. For the middle team, 10% teaching against none costs money when AI moves fast
# and pays when AI is held back.
mt10 = copy.deepcopy(T["middle"]); mt10["2027"]["mentoring"] = 0.10
mt0 = copy.deepcopy(T["middle"]); mt0["2027"]["mentoring"] = 0.0
tdiff = {f: summary(simulate(mt10, f))["cum_profit_m"] - summary(simulate(mt0, f))["cum_profit_m"] for f in FUTURES}
check("Teaching is insurance: for the middle team, 10% teaching against none costs money when AI moves fast and pays when AI is held back (RW-D48)",
      tdiff["rapid"] < 0 < tdiff["constrained"], ", ".join(f"{f} {v:+.0f}M" for f, v in tdiff.items()))
# item 110: the seats each level needs include the checking it does, so a team that drafts with AI keeps more
# experienced people than the work done by hand alone would need.
ml = yr(R[("middle", "rapid")], 2035)["delivery_levels"][1]
check("Checking is staffed: when AI moves fast, the middle team, whose AI drafts everywhere, still has at least 90 experienced people in client work in 2035 (74 before item 110)",
      ml >= 90, f"middle {ml:.0f}")
# item 88: the 2030 outage happens in spring, under the work set the year before, so moving work to AI in 2030
# doesn't change it.
mo = copy.deepcopy(T["middle"]); mo.setdefault("2030", {})["workflows"] = {w: "draft_check" for w in mo["2027"]["workflows"]}
lostm = lambda rows: float(yr(rows, 2030)["notes"][0].split()[2])
check("The 2030 outage is set by the year before: moving every kind of work to AI drafts in 2030 changes what the outage cost by under 5% (item 88)",
      abs(lostm(simulate(mo, "rapid")) - lostm(R[("middle", "rapid")])) < 0.05 * lostm(R[("middle", "rapid")]),
      f"{yr(simulate(mo, 'rapid'), 2030)['notes']} against {yr(R[('middle', 'rapid')], 2030)['notes']}")



# RW-D49: each new choice moves a reference team's result (a mechanism nothing walks is decoration).
def with_(base, changes):
    t = copy.deepcopy(T[base])
    for y, v in changes.items():
        t.setdefault(y, {}).update(v)
    return t
mr = R[("middle", "rapid")]
so = {k: simulate(with_("middle", {"2028": {"sofia": k}}), "rapid") for k in ("agree", "no")}
check("Sofia's request moves the firm: agreeing to four days ends 2028 with more trust than saying no (middle team, rapid) (RW-D43)",
      yr(so["agree"], 2028)["trust"] > yr(so["no"], 2028)["trust"], f"agree {yr(so['agree'], 2028)['trust']:.1f}, no {yr(so['no'], 2028)['trust']:.1f}")
hd = {k: simulate(with_("middle", {"2030": {"discount": k}}), "rapid") for k in ("yes", "no")}
check("Helen's client: a fair discount costs fees in 2030, and none costs more in 2031 (middle team, rapid) (RW-D43)",
      yr(hd["yes"], 2030)["revenue"] < yr(hd["no"], 2030)["revenue"] and yr(hd["no"], 2031)["revenue"] < yr(hd["yes"], 2031)["revenue"])
po = {k: simulate(with_("middle", {"2031": {"promotion": k}}), "rapid") for k in ("output", "judgment", "engagement")}
check("Promoting on output lets more errors reach clients than running an engagement first (middle team, rapid, 2033) (item 95)",
      yr(po["output"], 2033)["incidents"] > yr(po["judgment"], 2033)["incidents"] > yr(po["engagement"], 2033)["incidents"],
      ", ".join(f"{k} {yr(v, 2033)['incidents']:.2f}" for k, v in po.items()))
gap = max(abs(r["revenue"] - r["cost_people"] - r["ai_cost"] - r["cost_errors"] - r["cost_other"] - r["profit"]) for k in R for r in R[k])
check("Fees less people, AI tools, errors and rules, and other programmes equal profit, every year, every team and future (item 58)", gap < 1, f"largest gap ${gap:.2f}")
rt = simulate(with_("middle", {"2033": {"retrain": 0.10}}), "rapid")
check("Retraining moves only people operations can spare: client demand met holds and trust rises (middle team, rapid, 2035) (item 103, RW-D54)",
      yr(rt, 2035)["delivery_levels"][0] > yr(mr, 2035)["delivery_levels"][0] + 30 and yr(rt, 2035)["met_demand"] >= yr(mr, 2035)["met_demand"] - 1e-6 and yr(rt, 2035)["trust"] > yr(mr, 2035)["trust"],
      f"analysts {yr(rt, 2035)['delivery_levels'][0]:.0f} against {yr(mr, 2035)['delivery_levels'][0]:.0f}; trust {yr(rt, 2035)['trust']:.1f} against {yr(mr, 2035)['trust']:.1f}")
rw = simulate(with_("waiter", {"2033": {"retrain": 0.10}}), "rapid")
check("Where operations needs everyone it has, retraining moves nobody and costs nothing (waiter, rapid) (RW-D54)",
      abs(yr(rw, 2035)["profit"] - yr(R[("waiter", "rapid")], 2035)["profit"]) < 1 and "Retrained nobody: operations needs everyone it has" in yr(rw, 2033)["notes"])
ac = {f: simulate(with_("middle", {"2034": {"ai_check": True}}), f) for f in ("rapid", "complement")}
check("AI checking AI's drafts eases strain when AI moves fast, and with samples only lets more errors through when AI helps people (middle team, 2034-2035) (item 111)",
      yr(ac["rapid"], 2035)["strain"] < yr(mr, 2035)["strain"] and yr(ac["complement"], 2034)["incidents"] > yr(R[("middle", "complement")], 2034)["incidents"],
      f"rapid strain {yr(ac['rapid'], 2035)['strain']:.0f} against {yr(mr, 2035)['strain']:.0f}; complement errors {yr(ac['complement'], 2034)['incidents']:.1f} against {yr(R[('middle', 'complement')], 2034)['incidents']:.1f}")
kn = {k: yr(simulate(with_("middle", {"2032": {"ruth": k}}), "rapid"), 2035)["knowledge"] for k in ("go", "capture", "stay")}
check("Keeping Ruth two years keeps the most of what she knows (middle team, rapid, 2035) (item 99)",
      kn["stay"] > kn["capture"] > kn["go"], ", ".join(f"{k} {v:.1f}" for k, v in kn.items()))
