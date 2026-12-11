// Port of chro/model.py simulate() (v0.3). Must reproduce the Python fixtures.
function chroEngine(D) {
  const FAM = ["delivery", "operations"];
  const clamp = (x, lo, hi) => Math.max(lo, Math.min(hi, x));
  const clone = o => JSON.parse(JSON.stringify(o));
  const DEFAULT = { workflows: {}, tutor: 0, intake: { delivery: 1, operations: 1 }, mentoring: 0, layoffs: {},
    share_gains: false, transparency: false, oversight: "light", lateral: 0, knowledge: "people",
    planning: "hr", board_report: false, checking: false, ruth: "go",
    sofia: "none", discount: "none", promotion: "judgment", retrain: 0, ai_check: false }; // RW-D43, items 95, 103, 111
  const START_PIPE = (0.3 * 520 + 360) / (1180 * 1.04 * (0.165 + 0.0695));
  const C = D.C, L = D.L, M = D.M, T = D.T, W = D.W;
  const modes = Object.keys(M);
  const sum = a => a.reduce((s, x) => s + x, 0);

  function aiSplit(wf, caps, f) {
    const a = [0, 0, 0, 0], by = {}, rev = {};
    modes.forEach(m => { by[m] = [0, 0, 0, 0]; rev[m] = [0, 0, 0, 0]; });
    let risk = 0;
    for (const w of W[f]) {
      const m = wf[w.key] || "people", t = T[String(w.type)];
      for (let i = 0; i < 3; i++) {
        const s = w.share * Math.min(1, M[m].ai[i] * caps[i] * w.fit);
        a[i] += s; by[m][i] += s; rev[m][i] += s * t.review;
      }
      const err = (m === "draft_check" || m === "alone") ? t.error : 1;
      let r2 = 0; for (let i = 0; i < 2; i++) r2 += Math.min(1, M[m].ai[i] * caps[i] * w.fit);
      risk += w.share * w.risk * err * M[m].incident * r2 / 2;
    }
    return [a, by, risk, rev];
  }

  function simulate(team, future, lastYear) {
    const y0 = C.first_year, y1 = lastYear || C.last_year;
    const hc = {}; FAM.forEach(f => hc[f] = L[f].map(l => l.start_headcount));
    const start23 = sum(FAM.map(f => L[f][2].start_headcount + L[f][3].start_headcount));
    const baseIntake = {}; FAM.forEach(f => baseIntake[f] = L[f][0].start_headcount * (L[f][0].attrition_base + L[f][0].promo_base));
    let trust = C.trust_start, strain = C.strain_start, influence = C.influence_start, checkingYears = 0, lastShare = 0, prevOutage = null, taught = 0; // item 88; RW-D48
    const know = { people: C.knowledge_start, held: 0 };
    const d = clone(DEFAULT); const rows = []; const ruthY = C.ruth_year; let ruth = null, ruthLeft = false;
    for (let y = y0; y <= y1; y++) {
      const nw = team[String(y)]; let layoffs = {};
      if (nw) { for (const k in nw) { if (k === "workflows") Object.assign(d.workflows, clone(nw[k])); else d[k] = clone(nw[k]); } layoffs = nw.layoffs || {}; }
      d.layoffs = {};
      const fx = D.F[future + "|" + y];
      const caps = [fx.ai_entry_cap, fx.ai_mid_cap, fx.ai_expert_cap, 0];
      let cost = 0; const notes = []; const strong = d.oversight === "strong";
      // Ruth Adeyemi's terms are fixed by the 2032 decision (FF-D1)
      if (y === ruthY) ruth = d.ruth;
      if (ruth !== null && !ruthLeft && y === ruthY + { go: 0, capture: 1, stay: 2 }[ruth]) {
        const usual = C["knowledge_capture_" + d.knowledge];
        const kept = { go: usual, capture: Math.max(C.ruth_capture_share, usual), stay: Math.max(C.ruth_stay_capture, usual) }[ruth];
        know.people -= C.ruth_knowledge; know.held += C.ruth_knowledge * kept; hc.delivery[3] -= 1; ruthLeft = true;
        notes.push("Ruth Adeyemi retired; " + (100 * kept).toFixed(0) + "% of her knowledge kept");
      }
      const ruthFeeLoss = ruthLeft && ruth !== null ? C.ruth_fees * C["ruth_fee_loss_" + ruth] : 0;
      const ruthHere = ruth !== null && !ruthLeft;
      if (y === C.sofia_year && d.sofia !== "none") { // Sofia Lindqvist's request (RW-D43)
        if (d.sofia === "agree") { hc.delivery[2] -= C.sofia_days_cut; strain -= 1; trust += 1; notes.push("Sofia agree"); }
        else if (d.sofia === "no") { hc.delivery[2] -= 1; strain += 1; notes.push("Sofia no"); }
        else { strain -= 1.5; notes.push("Sofia redesign"); }
      }
      if (ruth === "go" && y === ruthY + 1) { hc.delivery[3] -= 1; trust -= C.ruth_go_trust; notes.push("Partner followed Ruth"); } // item 99
      let laid = 0;
      for (const f in layoffs) layoffs[f].forEach((s, i) => { const n = hc[f][i] * s; hc[f][i] -= n; laid += n; cost += n * L[f][i].salary * C.severance_months / 12; });
      const totalStart = sum(FAM.map(f => sum(hc[f])));
      if (laid) {
        trust -= C.layoff_trust_hit * (laid / Math.max(1, totalStart + laid)) * 10;
        if (d.transparency) trust += 0.25 * C.layoff_trust_hit * (laid / (totalStart + laid)) * 10;
      }
      trust = clamp(trust + (d.share_gains ? C.share_gain_trust : 0) + (d.transparency ? C.transparency_trust : 0) + (d.board_report ? 0.5 : 0), 0, 100);
      if (y === C.vendor_terms_year && d.knowledge === "vendor") { const lk = know.held * C.vendor_knowledge_loss; know.held -= lk; notes.push("Vendor terms changed: " + lk.toFixed(0) + " points of firm knowledge lost"); }
      const knowledge = know.people + know.held;
      const kf = 1 - C.knowledge_productivity * (1 - Math.min(1.2, knowledge / C.knowledge_start));
      const prod = (1 + 0.004 * (trust - 60)) * (1 - C.strain_productivity * Math.max(0, strain - 40));
      const split = {}; FAM.forEach(f => split[f] = aiSplit(d.workflows, caps, f));
      const a = {}; FAM.forEach(f => a[f] = split[f][0]);
      const demand = C.demand_start * Math.pow(1 + C.demand_growth, y - y0);
      const mix = C.level_mix;
      const maturity = clamp((caps[0] - 0.20) / 0.75, 0, 1);
      const planReview = { hr: 1.10, it: 1.0, joint: 0.90 }[d.planning];
      const reviewRate = {}; modes.forEach(m => reviewRate[m] = (M[m].review + (strong && m !== "people" ? C.review_strong_extra : 0)) * (1 - C.review_learning_fall * maturity) * planReview * (1 - C.mentor_review_cut * taught) * (1 - (d.ai_check ? C.ai_check_cut : 0)));
      if (d.checking) checkingYears += 1;
      const checkFactor = 1 - C.checking_cut * Math.min(1, checkingYears / C.checking_build_years);
      const rpu = {}; FAM.forEach(f => { let s = 0; modes.forEach(m => { for (let i = 0; i < 3; i++) s += mix[i] * split[f][3][m][i] * reviewRate[m]; }); rpu[f] = checkFactor * s; });
      function units(f, scale) {
        const cap = [0, 1, 2, 3].map(i => hc[f][i] * L[f][i].work_per_person * prod * (i >= 2 ? kf : 1) * (1 - (i >= 2 ? d.mentoring * C.mentor_capacity_cost : 0)) * (1 + (i <= 1 ? C.mentor_productivity * taught : 0)) * (1 - (d.promotion === "engagement" && i >= 2 ? C.promo_engagement_time : 0)));
        const need = [0, 1, 2, 3].map(i => mix[i] * (1 - a[f][i]) * scale);
        need[1] += rpu[f] * C.review_to_l1 * scale; need[2] += rpu[f] * (1 - C.review_to_l1) * scale;
        let u = Infinity;
        for (let k = 0; k < 4; k++) { const sn = sum(need.slice(k)); if (sn > 1e-12) u = Math.min(u, sum(cap.slice(k)) / sn); }
        return [u, cap];
      }
      const [uDel, capD] = units("delivery", 1), [uOps, capO] = units("operations", C.ops_support_ratio);
      let delivered = Math.min(demand, uDel, uOps);
      const aiShare = sum([0, 1, 2, 3].map(i => mix[i] * a.delivery[i]));
      const reviewUnits = delivered * (rpu.delivery + C.ops_support_ratio * rpu.operations);
      if (y === C.outage_year) {
        const spare = Math.max(0, Math.min(uDel, uOps) - delivered) / Math.max(delivered, 1e-9);
        const aiAll = sum(FAM.map(f => sum(split[f][0])));
        let aloneShare = sum(FAM.map(f => sum(split[f][1].alone))) / Math.max(aiAll, 1e-9), aiShareO = aiShare;
        if (prevOutage !== null) [aiShareO, aloneShare] = prevOutage;
        const spread = C.outage_alone_base + C.outage_alone_slope * aloneShare;
        const lost = C.outage_loss * spread * aiShareO * delivered * Math.max(0, 1 - spare / Math.max(aiShareO, 1e-9));
        delivered -= lost; notes.push("Outage cost " + lost.toFixed(0) + " units of work");
      }
      let revenue = delivered * C.revenue_per_unit * fx.price_index - ruthFeeLoss;
      if (y === C.outage_year && d.discount === "yes") revenue -= C.discount_now; // Helen Park's client (RW-D43)
      if (y === C.outage_year + 1 && d.discount === "no") revenue -= C.discount_lost;
      const salaries = sum(FAM.map(f => sum([0, 1, 2, 3].map(i => hc[f][i] * L[f][i].salary))));
      let aiCost = 0, naive = 0, aiUnits = 0;
      [["delivery", 1], ["operations", C.ops_support_ratio]].forEach(([f, sc]) => { for (let i = 0; i < 3; i++) { const u = delivered * sc * mix[i] * a[f][i]; aiCost += u * fx.ai_cost_per_unit * L[f][i].salary / L[f][i].work_per_person; naive += u * L[f][i].salary / L[f][i].work_per_person; aiUnits += u; } });
      if (d.knowledge === "vendor" && y >= C.vendor_terms_year) aiCost *= 1 + C.vendor_cost_rise;
      if (d.planning === "it") aiCost *= 0.95;
      aiCost *= 1 + (strong ? C.oversight_cost : 0);
      const risk = sum(FAM.map(f => split[f][2] * (f === "delivery" ? 1 : C.ops_support_ratio)));
      const seniorUnits = sum([1, 2].map(i => capD[i] + capO[i]));
      const wallRatio = reviewUnits / Math.max(1e-9, C.wall_share * seniorUnits);
      const over = Math.max(0, wallRatio - 1);
      const incidents = fx.incident_rate * 100 * risk * (1 + C.strain_errors * Math.max(0, strain - 40)) * (1 + C.wall_errors * over) * (d.planning === "joint" ? 0.9 : 1)
        * ({ output: 1 + C.promo_output_errors, engagement: 1 - C.promo_engagement_errors }[d.promotion] ?? 1) * (d.ai_check && !strong ? 1 + C.ai_check_errors : 1);
      const incidentCost = incidents * C.incident_cost * (strong ? 1 - C.oversight_cut : 1);
      const regulation = fx.regulation_cost * revenue * aiShare * (strong ? 0.5 : 1);
      const bm0 = split.delivery[1], entryAi = a.delivery[0];
      const coached = entryAi > 0 ? (bm0.assist[0] + bm0.draft_check[0] * d.tutor) / entryAi : 0;
      const tutorCost = 8000 * hc.delivery[0] * coached;
      const hires = {}; FAM.forEach(f => hires[f] = baseIntake[f] * d.intake[f]);
      const hireCost = (hires.delivery + hires.operations) * 5000;
      const extra = { people: 0, firm: C.knowledge_cost_firm, vendor: C.knowledge_cost_vendor }[d.knowledge] + (d.planning === "joint" ? C.planning_joint_cost : 0) + (d.board_report ? C.board_report_cost : 0) + (d.checking ? C.checking_cost : 0) + (ruth === "stay" && ruthHere ? C.ruth_stay_cost : 0) + (ruth === "capture" && ruthHere ? C.ruth_capture_cost : 0) + (d.sofia === "redesign" ? C.sofia_redesign_cost : 0) + (d.ai_check ? C.ai_check_cost : 0);
      let costPeople = cost + salaries + tutorCost + hireCost; const costErrors = incidentCost + regulation, costOther = C.overhead + extra; // item 58
      cost += salaries + aiCost + incidentCost + regulation + tutorCost + hireCost + C.overhead + extra;
      let profit = revenue - cost;
      const seniors = sum(FAM.map(f => hc[f][1] + hc[f][2]));
      const stretch = Math.max(0, delivered / Math.max(1e-9, Math.min(uDel, uOps)) - 0.95);
      strain += C.strain_per_review * reviewUnits / Math.max(1, seniors) + C.strain_per_stretch * stretch - (d.share_gains ? C.strain_relief_gains : 0) + (d.planning === "it" ? 1.5 : 0) + C.wall_strain * over - C.strain_recovery * (strain - C.strain_start);
      strain = clamp(strain, 0, 100);
      const ment = clamp((d.mentoring + (ruth === "stay" && ruthHere ? C.ruth_stay_mentor : 0)) / C.mentor_full, 0, 1);
      taught += C.mentor_build * (ment - taught);
      const latMarket = C.lateral_market_base * (future === "rapid" ? C.lateral_scarcity_rapid : 1);
      const bench = {}; let out23 = 0; let stalled = 0; let opsNeed = [0, 0, 0, 0];
      for (const f of FAM) {
        const scale = f === "delivery" ? 1 : C.ops_support_ratio, bm = split[f][1];
        const nextNeed = [0, 1, 2, 3].map(i => demand * (1 + C.demand_growth) * scale * mix[i] * (1 - a[f][i]) / prod);
        nextNeed[1] += demand * (1 + C.demand_growth) * scale * rpu[f] * C.review_to_l1 / prod; nextNeed[2] += demand * (1 + C.demand_growth) * scale * rpu[f] * (1 - C.review_to_l1) / prod; // item 110
        if (f === "operations") opsNeed = nextNeed.slice();
        const reps = i => { let lost = 0; modes.forEach(m => lost += bm[m][i] * M[m].lost); lost -= bm.draft_check[i] * d.tutor; let r = 1 - lost * C.substitute_penalty; if (i === 1) r -= C.check_deskill * (bm.draft_check[1] + bm.draft_check[0]); return r; };
        let h = hc[f].slice(); const out = [];
        for (let i = 0; i < 4; i++) {
          const attr = L[f][i].attrition_base + C.trust_attrition * Math.max(0, 60 - trust) + (i === 0 ? 0.06 * (1 - reps(0)) : 0) + ((i === 1 || i === 2) ? C.strain_attrition * Math.max(0, strain - 40) : 0) - (i <= 1 ? C.mentor_retention * taught : 0) + (d.promotion === "output" && i === 2 ? C.promo_output_attrition : 0);
          out.push(h[i] * (attr + L[f][i].retire));
        }
        out23 += out[2] + out[3];
        h = h.map((x, i) => x - out[i]);
        for (const i of [2, 1, 0]) {
          const assistShare = a[f][i] > 0 ? bm.assist[i] / Math.max(1e-9, a[f][i]) : 0;
          const tutorEff = a[f][i] > 0 ? clamp(assistShare + (1 - assistShare) * d.tutor, 0, 1) : 0;
          const tutorBonus = C.learn_tutor_bonus * tutorEff * Math.min(1, caps[0] / 0.5);
          const lf = C.learn_reps_weight * reps(i) + C.learn_mentor_weight * ment + (1 - C.learn_reps_weight - C.learn_mentor_weight) + tutorBonus;
          const ready = h[i] * L[f][i].promo_base * 2 * lf * (i >= 1 ? ({ output: C.promo_output_ready, engagement: C.promo_engagement_ready }[d.promotion] ?? 1) : 1); // item 95
          const gap = Math.max(0, nextNeed[i + 1] - h[i + 1]);
          const p = Math.min(ready, gap); h[i] -= p; h[i + 1] += p;
          const still = Math.max(0, nextNeed[i + 1] - h[i + 1]);
          if (still > 0 && d.lateral > 0) { const lat = Math.min(still, d.lateral * latMarket * (h[i + 1] + still)); h[i + 1] += lat; profit -= lat * L[f][i + 1].salary * (C.lateral_cost_mult - 1); costPeople += lat * L[f][i + 1].salary * (C.lateral_cost_mult - 1); }
        }
        for (const i of [0, 1]) { const surplus = Math.max(0, h[i] - nextNeed[i] * (1 + C.surplus_slack)); stalled += surplus * C.up_or_out; h[i] -= surplus * C.up_or_out; } // up or out (RW-D33)
        h[0] += hires[f]; hc[f] = h;
        bench[f] = (0.3 * h[0] + h[1]) / Math.max(1e-9, nextNeed[2] + nextNeed[3]) / START_PIPE;
      }
      if (d.retrain > 0) { // item 103, RW-D54: only people operations won't need next year move
        let moved = 0;
        for (const i of [0, 1]) { const m = Math.min(hc.operations[i] * d.retrain, Math.max(0, hc.operations[i] - opsNeed[i])); hc.operations[i] -= m; moved += m; }
        hc.delivery[0] += moved; profit -= moved * C.retrain_cost; costPeople += moved * C.retrain_cost; trust = clamp(trust + C.retrain_trust * moved / 100, 0, 100);
        notes.push(moved >= 0.5 ? "Retrained " + moved.toFixed(0) + " operations people" : "Retrained nobody: operations needs everyone it has");
      }
      const now23 = sum(FAM.map(f => hc[f][2] + hc[f][3]));
      const capture = C["knowledge_capture_" + d.knowledge];
      const leave = out23 / Math.max(1, now23 + out23);
      know.held += know.people * leave * capture; know.people -= know.people * leave;
      know.people += C.knowledge_renew * C.knowledge_start * Math.min(1, now23 / start23) * (0.85 + 0.15 * ment);
      know.people = clamp(know.people, 0, 1.2 * C.knowledge_start); know.held = clamp(know.held, 0, 0.6 * C.knowledge_start);
      influence = clamp(influence + ({ hr: 1, it: -3, joint: 2 }[d.planning]) + (d.board_report ? 2.5 : 0) + (profit > 0.15 * revenue ? 2 : -2) + (delivered / demand > 0.95 ? 1 : -2), 0, 100);
      trust -= C.strain_trust * Math.max(0, strain - C.strain_trust_from); // RW-D34
      if (aiShare > lastShare + 0.01 && !d.transparency) trust -= C.untold_trust;
      lastShare = aiShare;
      prevOutage = [aiShare, sum(FAM.map(f => sum(split[f][1].alone))) / Math.max(sum(FAM.map(f => sum(split[f][0]))), 1e-9)];
      trust = clamp(trust, 0, 100);
      trust += 0.10 * (60 - trust);
      rows.push({ year: y, demand, delivered, revenue, cost, profit, ai_cost: aiCost, cost_people: costPeople, cost_errors: costErrors, cost_other: costOther, naive_saving: naive, ai_units: aiUnits, review_units: reviewUnits, wall_ratio: wallRatio, strain, knowledge: know.people + know.held, influence, ai_share: aiShare, incidents, trust, headcount: sum(FAM.map(f => sum(hc[f]))), delivery_levels: hc.delivery.slice(), operations_levels: hc.operations.slice(), expert_bench: bench.delivery, met_demand: delivered / demand, stalled, taught, notes });
    }
    return rows;
  }
  return { simulate };
}
if (typeof module !== "undefined") module.exports = chroEngine;
