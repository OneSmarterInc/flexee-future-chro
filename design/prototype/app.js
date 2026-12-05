{
const DATA = /*DATA*/;
const eng = chroEngine(DATA);
const FUTURE = "complement"; // drawn for this class; hidden from teams
const FUT_NAMES = { rapid: "AI moved fast", complement: "AI helped people", constrained: "AI was held back" };
const REF = { builder: 68.4, waiter: 60.3, middle: 53.7, cutter: 21.9 };
const $ = s => document.querySelector(s);
const esc = s => String(s).replace(/[&<>"']/g, c => ({ "&": "&amp;", "<": "&lt;", ">": "&gt;", '"': "&quot;", "'": "&#39;" }[c]));
const money = x => (x < 0 ? "−$" : "$") + Math.abs(x / 1e6).toFixed(1) + "M";
const YEARS = [2027, 2029, 2031];
const WF = [
  ["audit_testing", "Audit testing", "Client work", "You can check it, but it takes time"],
  ["tax_returns", "Tax returns", "Client work", "You can check it, but it takes time"],
  ["advisory_research", "Advisory research", "Client work", "You can't really check it without doing it again"],
  ["client_reporting", "Client reports", "Client work", "You can check it, but it takes time"],
  ["billing", "Billing", "Operations", "Quick to check"],
  ["scheduling", "Staff scheduling", "Operations", "Quick to check"],
  ["it_support", "IT support", "Operations", "You can check it, but it takes time"],
  ["client_service", "Client service", "Operations", "You can check it, but it takes time"]];
const MODES = [["people", "People do it"], ["assist", "People draft, AI helps"], ["draft_check", "AI drafts, people check"], ["alone", "AI works alone"]];

const S = {
  yi: 0, step: 0, minutes: 15, checkMin: 0, person: "daniel", rows: null, team: {}, paragraphs: {}, replay: null,
  chats: {}, revealed: {}, checks: {}, offers: 230, delIntake: 100, toGrads: "", memo: "", helen: "",
  wf: Object.fromEntries(WF.map(w => [w[0], "people"])), oversight: "light",
  tutor: 0, mentoring: 0, opsIntake: 100, lateral: 0, layDel: 0, layOps: 0, transparency: false, shareGains: false,
  planning: "hr", knowledge: "people", boardReport: false, checking: false
};
const year = () => YEARS[S.yi];

const P = {
  daniel: { name: "Daniel Reyes", role: "Managing Partner" }, claire: { name: "Claire Whitman", role: "CFO" },
  arjun: { name: "Arjun Mehta", role: "CIO" }, grace: { name: "Grace Holloway", role: "Board chair" },
  tomas: { name: "Tomas Ruiz", role: "Employee council" } };
const TALK = {
  2027: {
    daniel: { open: "Our clients are asking why their fees haven't come down if we're using AI. I need a plan for the next five years, not the next five months.",
      free: ["Two of our ten biggest clients asked for lower fees this year because of AI.", "The partners are split about half and half. Some want to move fast. Some want to protect how our people learn the work.", "What I keep coming back to is who runs this firm in ten years."],
      hidden: [{ id: "promise", keys: ["promise", "board", "expect", "committed"], say: "I'll be straight with you. I've already told the board our costs will be 8% lower by 2029. That's on me, and I need your plan to get there." },
        { id: "partners", keys: ["partners feel", "partners think", "partner", "alone", "leave"], say: "Three of our senior partners have told me they'll leave if we turn into a software shop. If AI works alone on client work, I'll lose them." }],
      sugg: ["What have you promised the board?", "How do the partners feel about AI?", "What do you need from us?"] },
    claire: { open: "If AI does a quarter of analyst work, that's $11 million a year in analyst salaries. I'd like to know why we wouldn't take it. Our planning tool wrote a full plan, too. It's on the right.",
      free: ["The plan came from our AI planning tool. I haven't checked it line by line.", "Competitors are telling analysts they'll cut graduate hiring.", "If the numbers hold, I'll back you."],
      hidden: [{ id: "aicost", keys: ["leave out", "left out", "missing", "ai cost", "cost of the ai", "licen", "pay for"], say: "Fair question. The plan counts salaries only. The AI itself costs about $8.4 million a year, so before anyone checks anything we're nearer $10 million." },
        { id: "pilot", keys: ["pilot", "who checks", "checking", "how long", "hours", "review"], say: "In the pilot, for every eight analyst-hours AI saved, a senior associate or manager spent about one hour checking. The plan doesn't count those hours." },
        { id: "late", keys: ["managers feel", "how did the managers", "late", "tired", "burn"], say: "Off the record, the managers in the pilot were working late to keep up with the drafts." }],
      sugg: ["What does the plan leave out?", "What did the pilot show about checking?", "How did the managers in the pilot feel?"] },
    arjun: { open: "The tools are ready for first drafts. They're not ready to work unchecked. Tell me how much you want to give them, and who checks the work.",
      free: ["Today the tools can do about a quarter of an analyst's work.", "Billing and scheduling are quick to check. Audit testing and tax returns can be checked, but it takes time.", "All our AI tools come from one vendor today."],
      hidden: [{ id: "tax", keys: ["mistake", "error", "wrong", "most"], say: "In the pilot, the AI got tax returns wrong twice as often as audit testing." },
        { id: "advisory", keys: ["advisory", "research"], say: "Advisory research is the hard one. You can't really check a draft without doing the research again. In the pilot, two drafts reached a client with wrong facts." },
        { id: "backup", keys: ["vendor fail", "backup", "outage", "goes down", "fails", "second vendor"], say: "I've priced a second vendor as a backup. I haven't asked for the money yet." }],
      sugg: ["Where did the AI make the most mistakes?", "Can AI do advisory research?", "What if the vendor fails?"] } },
  2029: {
    daniel: { open: "Two years in. The board will ask me in March whether we're on track. Are we?",
      free: ["Clients are still pushing on fees. Two more asked this spring.", "I want a straight answer on the people coming up behind our managers.", "Arjun's memo is on my desk. I'd like your view before I answer it."],
      hidden: [{ id: "d29", keys: ["promise", "board", "on track", "8%", "costs"], say: "I told the board costs would be 8% lower by now. They aren't. I need to tell them why, and what we're doing about it." }],
      sugg: ["Are we on track with the board?", "What do you think of Arjun's memo?", "What worries you most?"] },
    claire: { open: "The savings came in, but smaller than the plan. I want to understand where the rest went.",
      free: ["AI costs are coming down a little each year.", "Our hiring costs fell with the smaller intake.", "The planning tool has a new forecast for you. It's on the right."],
      hidden: [{ id: "c29", keys: ["where", "checking", "hours", "rest", "budget"], say: "The biggest cost nobody budgeted is checking time. Our seniors spend a real share of their week on AI drafts, and it's not on any line." }],
      sugg: ["Where did the rest of the savings go?", "What does checking cost us?", "Can we trust the new forecast?"] },
    arjun: { open: "I've sent Daniel a memo. I think IT should plan and run our AI agents as a digital workforce. It's faster, and it's cheaper.",
      free: ["The tools can now do almost half of first-year work.", "Agents are moving from drafting to doing whole tasks.", "I want one owner for the agents, so nothing falls between us."],
      hidden: [{ id: "a29", keys: ["joint", "together", "both", "cost", "faster", "people check"], say: "Planning it together would cost about a million dollars a year. If IT runs it alone, I'll be honest: we'll push work faster than your people can check it." }],
      sugg: ["Why should IT own the agents?", "What would planning it together cost?", "What happens to the people who check the work?"] },
    grace: { open: "The board wants a yearly report on our people and skills. Not headcount. Capability.",
      free: ["The board doesn't want to manage the firm. It wants to know the firm can still do its work in five years.", "I'd want to see who could lead in 2035.", "A short, honest report is worth more than a glossy one."],
      hidden: [{ id: "g29", keys: ["other boards", "errors", "caught", "why", "worried"], say: "Two other boards I sit on were caught out by AI errors they didn't know about. I don't want this board to find out from a client." }],
      sugg: ["Why does the board want this now?", "What would a good report show?", "What worries the board most?"] },
    tomas: { open: "People want to know whether their jobs are changing, and whether anyone will tell them before it happens.",
      free: ["Analysts like the AI when it helps them. They don't like being told to check its work all day.", "People talk. They know what other firms are doing.", "If you tell us early, most of us will work with you."],
      hidden: [{ id: "t29", keys: ["leave", "leaving", "quit", "who", "most likely", "senior associates"], say: "The people most likely to leave are senior associates who spend their days checking drafts. They say they've stopped learning the work." }],
      sugg: ["Who is most likely to leave?", "What do people want from us?", "How do people feel about AI?"] } },
  2031: {
    daniel: { open: "Can we still promote enough managers? I need to know before the partners meet.",
      free: ["Our clients now expect AI in the work. They also expect us to stand behind it.", "Helen Park is asking who runs her engagements. She won't be the last.", "Whatever you decide now, I'll have to live with in 2035."],
      hidden: [{ id: "d31", keys: ["partners", "promote", "managers", "enough", "who"], say: "Between us, two partners have asked whether we should buy a smaller firm just to get its managers. That tells you how thin we are." }],
      sugg: ["Can we promote enough managers?", "What are the partners saying?", "What do clients expect now?"] },
    claire: { open: "The vendor sent new terms. Prices are up, and the contract now says they keep what their tools learn from our work.",
      free: ["Outside hires cost us 60% more than our own people.", "AI is cheaper per task than in 2027, but we use far more of it.", "The planning tool has rated our senior associates for promotion. It's on the right."],
      hidden: [{ id: "c31", keys: ["vendor", "terms", "learn", "keep", "knowledge", "contract"], say: "If our knowledge sits in their tools, the new terms take part of it with them. If it sits in our own system, we only pay the higher price." }],
      sugg: ["What do the vendor's new terms mean for us?", "What do outside hires cost?", "Can we trust the promotion ratings?"] },
    arjun: { open: "Here's how far the outage spread last year, and what we've changed since.",
      free: ["The outage lasted three weeks. Work done by AI alone stopped first.", "Teams that still knew the work by hand kept going.", "I can add a second vendor now, if you want it."],
      hidden: [{ id: "a31", keys: ["errors", "mistakes", "wall", "check", "keep up"], say: "Our AI now drafts far more than two years ago. I'm worried our checkers can't keep up if it grows again." }],
      sugg: ["What did the outage teach us?", "Can our checkers keep up?", "Should we add a second vendor?"] },
    grace: { open: "If you've been sending me the people report, I've read it. If not, I'd like to know why.",
      free: ["The board will judge this team on 2035, not on 2031.", "I want to see the leaders for 2035 by name.", "Honest bad news is fine. Surprises aren't."],
      hidden: [{ id: "g31", keys: ["successor", "ceo", "managing partner", "who leads", "next"], say: "The board has started asking who could follow Daniel. Right now we can't name two people." }],
      sugg: ["What will the board judge us on?", "Who could lead in 2035?", "What does the board want next?"] },
    tomas: { open: "People have watched the last two years closely. Here's what they're saying.",
      free: ["The outage scared people. It also showed who still knows the work.", "People want to see promotions again.", "Trust follows what you do, not what you say."],
      hidden: [{ id: "t31", keys: ["promotion", "ready", "managers", "rated"], say: "Senior associates know the promotion ratings count AI work they only checked. They don't believe them." }],
      sugg: ["What are people saying?", "Do people trust the promotion ratings?", "What would rebuild trust?"] } } };

const PLANS = {
  2027: { title: "The CFO's plan", text: "Written by the firm's AI planning tool: <b>if AI drafts and people check in all eight workflows, the firm saves <span class=\"slab\">$18.8 million</span> a year in salaries.</b>",
    checks: [{ id: "c1", min: 3, label: "Ask what the AI itself costs", found: "The plan counts $18.8 million of salaries. It leaves out about $8.4 million a year for the AI itself." },
      { id: "c2", min: 4, label: "Compare it with the pilot", found: "The pilot needed about one senior hour of checking for every eight hours AI saved. The plan has no line for checking. At the plan's scale that's about 30 people's worth of senior associate and manager time." },
      { id: "c3", min: 3, label: "Check the salary figures", found: "The salary figures match last year's payroll. That part of the plan is right." }] },
  2029: { title: "The attrition forecast", text: "Written by the firm's AI planning tool: <b>leaving will fall to <span class=\"slab\">9%</span> next year because pay rose.</b>",
    checks: [{ id: "c4", min: 3, label: "Ask what years it learned from", found: "It learned from the years before AI. It has never seen people whose main job is checking AI drafts." },
      { id: "c5", min: 4, label: "Compare it with how strained senior people are", found: "Senior associates and managers who spend their days checking drafts leave more than others. The forecast misses them, and they're the people you can least spare." },
      { id: "c6", min: 3, label: "Check the pay figures", found: "The pay rise is real and the figures are right." }] },
  2031: { title: "The promotion ratings", text: "Written by the firm's AI planning tool: <b><span class=\"slab\">70%</span> of senior associates are ready to be managers</b>, rated on how much work they turned out.",
    checks: [{ id: "c7", min: 4, label: "Look at whose work it counts", found: "It counts AI-drafted work they only checked as their own work." },
      { id: "c8", min: 3, label: "Compare it with what managers say", found: "Managers rate about 40% of senior associates ready, not 70%." },
      { id: "c9", min: 3, label: "Check the headcount", found: "The headcount is right." }] } };

const SIGNALS = {
  2027: ["A large competitor says it will hire 40% fewer graduates next year.", "A regulator fined a tax firm after an AI tool filed returns with errors nobody checked.", "Your own pilot found AI drafts were faster, but managers spent extra hours fixing them."],
  2029: ["Most staff across the industry say AI makes them faster, but few firms see it in their profit.", "A regulator says people can't watch every agent decision as it happens, so checking has to be aimed where the risk is.", "A competitor that cut its graduate intake by half is now hiring experienced auditors from outside, at a premium."],
  2031: ["A rival firm says its AI now drafts most first-year work with very few errors.", "Two of the largest firms say they're rebuilding their graduate intake after a shortage of seniors.", "A new state law requires firms to tell clients when AI drafted work they're paying for."] };

const STEP_NAMES = ["The year in brief", "The strategy meeting", "One moment", "Decide", "Results"];
function people() { return Object.keys(TALK[year()]); }
function chat(p) { const k = year() + p; return S.chats[k] || (S.chats[k] = []); }

function spend(n) { if (S.minutes < n) return false; S.minutes -= n; clock(); return true; }
function clock() { $("#clock").textContent = S.yi < 3 ? "Meeting time: " + S.minutes + " min left" : "Replay"; }
function tabs() {
  const done = !!S.rows && S.rows[S.rows.length - 1].year >= year();
  $("#sub").textContent = "Ashby Calder · " + (S.yi < 3 ? "January " + year() : "Replay");
  $("#tabs").innerHTML = S.yi < 3 ? STEP_NAMES.map((s, i) => `<button class="${i === S.step ? "on" : ""}" data-step="${i}" ${i === 4 && !done ? "disabled" : ""}>${i + 1}. ${s}</button>`).join("") : `<button class="on">The replay</button>`;
}
function foot(prev, next, label) {
  return `<div class="foot">${prev ? `<button class="btn" data-step="${S.step - 1}">Back</button>` : "<span></span>"}${next ? `<button class="btn main" data-step="${S.step + 1}">${label || "Next"}</button>` : ""}</div>`;
}
const seg = (key, opts) => `<div class="seg" data-key="${key}">${opts.map(o => `<button data-val="${o[0]}" class="${S[key] === o[0] ? "on" : ""}">${o[1]}</button>`).join("")}</div>`;
const last = () => S.rows ? S.rows[S.rows.length - 1] : null;

function brief() {
  const y = year(), r = last();
  let head;
  if (y === 2027) head = `<h1>Welcome to Ashby Calder, January 2027</h1>
<p>You're the people leadership team of Ashby Calder, an audit, tax and advisory firm with 2,006 people. Last year the firm earned <span class="slab">$389 million</span> in fees and kept about $98 million as profit, a margin of 25%.</p>
<div class="kpis"><div class="kpi"><b>520</b><span>analysts</span></div><div class="kpi"><b>360</b><span>senior associates</span></div><div class="kpi"><b>210</b><span>managers</span></div><div class="kpi"><b>90</b><span>partners</span></div><div class="kpi"><b>826</b><span>people in operations</span></div></div>
<p>Here's what's changed. AI tools can now draft working papers, reconcile accounts and summarize contracts. Your CIO's tests say they can do about a quarter of an analyst's work today, at well under half the cost. Every big competitor is trying them.</p>
<p>Here's what nobody knows: how fast these tools will get better, how often they'll get things wrong, and what the law will say about it.</p>`;
  else head = `<h1>January ${y}</h1><p>${y === 2029 ? "Two years have passed since your first decisions. The savings from AI arrived, but smaller than the plan. The CIO wants to run the firm's AI agents himself, and the board wants to hear about your people." : "Two more years have passed. In 2030 the firm's AI vendor failed for three weeks. This year the vendor changed its terms. And the graduates you hired, or didn't, in 2027 are now the senior associates you have."}</p>
<p class="soft">Where you stand after ${r.year}:</p>${kpis(r)}`;
  return head + `<h2>Three signals this year</h2><ol>${SIGNALS[y].map(s => `<li>${s}</li>`).join("")}</ol>` +
    (y === 2027 ? `<h2>Your team</h2><p>Each of you holds a seat: Chief HR Officer, Head of Talent, Head of Learning, and Head of AI and Workforce Governance. Each seat sets its own card, and the CHRO confirms them all.</p>` : "") + foot(false, true, "Go to the table");
}
function kpis(r) {
  return `<div class="kpis"><div class="kpi"><b>${money(r.profit)}</b><span>profit</span></div><div class="kpi"><b>${money(r.revenue)}</b><span>fees</span></div>
<div class="kpi"><b>${Math.round(r.headcount).toLocaleString()}</b><span>people</span></div><div class="kpi"><b>${Math.round(r.trust)}</b><span>trust in leadership (out of 100)</span></div>
<div class="kpi"><b>${Math.round(r.strain)}</b><span>strain on senior people (out of 100)</span></div><div class="kpi"><b>${r.incidents.toFixed(1)}</b><span>AI errors that reached a client</span></div>
<div class="kpi"><b>${r.expert_bench.toFixed(2)}</b><span>pipeline strength (1.00 = as in 2027)</span></div></div>`;
}

function table() {
  const y = year(); if (!people().includes(S.person)) S.person = "daniel";
  const T = TALK[y][S.person], c = chat(S.person), left = 8 - c.filter(m => m.me).length, plan = PLANS[y];
  return `<h1>The annual HR strategy meeting</h1>
<p>${y === 2027 ? "Three people" : "Five people"} want time with you this year. Each one remembers what you tell them. You have 15 minutes. Each question takes a minute, and checking the planning tool's work takes longer. You can spend up to 10 minutes checking.</p>
<div class="grid" style="grid-template-columns:repeat(auto-fit,minmax(min(100%,420px),1fr))">
<div><div class="who">${people().map(k => `<button data-person="${k}" class="${k === S.person ? "on" : ""}">${P[k].name}<br><small>${P[k].role}</small></button>`).join("")}</div>
<div class="chat" id="chat" aria-live="polite">${[{ me: false, t: T.open }].concat(c).map(m => `<p class="msg ${m.me ? "me" : ""} ${m.fresh ? "new" : ""}">${esc(m.t)}</p>`).join("")}</div>
<form class="ask" id="ask"><input id="q" placeholder="Ask ${esc(P[S.person].name.split(" ")[0])} anything" autocomplete="off" aria-label="Your question"><button class="btn main" ${left <= 0 || S.minutes < 1 ? "disabled" : ""}>Ask</button></form>
<div class="sugg">${T.sugg.map(s => `<button class="btn" data-sugg="${esc(s)}">${esc(s)}</button>`).join("")}</div>
<p class="note">${left} questions left for ${esc(P[S.person].name.split(" ")[0])} this year.</p></div>
<div class="card panel"><h3>${plan.title}</h3><p>${plan.text}</p><p class="soft">Checking time used: ${S.checkMin} of 10 minutes.</p>
${plan.checks.map(k => S.checks[k.id] ? `<div class="found"><b>${esc(k.label)}.</b> ${esc(k.found)}</div>` : `<button class="btn" style="margin:4px 0;width:100%" data-check="${k.id}" ${S.checkMin + k.min > 10 || S.minutes < k.min ? "disabled" : ""}>${esc(k.label)} (${k.min} min)</button>`).join("")}</div></div>` + foot(true, true, "Next: one moment");
}

function moment() {
  const y = year();
  if (y === 2027) return `<h1>Maya Okafor has a question</h1>
<div class="quote"><p><b>Maya Okafor, manager and head of graduate hiring:</b> "We usually send 230 offers in February. Half the campus has heard we're cutting. If you want fewer, I need to know the number now, and I need to know what I tell the ones we don't take. Some of them interned with us."</p></div>
<div class="row"><label for="offers"><b>How many offers go out?</b> <span class="soft">(0 to 230)</span></label><input id="offers" type="number" min="0" max="230" step="5" value="${S.offers}" style="max-width:140px"></div>
<label for="grads"><b>What do you tell the graduates you don't take?</b></label><textarea id="grads" placeholder="Write it the way you'd say it to them.">${esc(S.toGrads)}</textarea>` + foot(true, true, "Next: decide");
  if (y === 2029) return `<h1>Arjun's memo</h1>
<div class="quote"><p><b>Arjun Mehta, CIO, to the Managing Partner:</b> "I propose that IT plan and run our AI agents as a digital workforce: which work they take, how they're checked, and what they cost. One owner, faster decisions, lower cost."</p></div>
<div class="row"><label><b>Who plans the work of AI agents?</b><br><small class="soft">Planning together costs about $1 million a year.</small></label>${seg("planning", [["hr", "People team"], ["it", "IT"], ["joint", "Both together"]])}</div>
<label for="memo"><b>Your reply to Arjun</b></label><textarea id="memo" placeholder="Dear Arjun...">${esc(S.memo)}</textarea>` + foot(true, true, "Next: decide");
  const d = last().delivery_levels;
  return `<h1>Helen Park needs an answer</h1>
<div class="quote"><p><b>Helen Park, audit partner:</b> "I have six clients and two managers. In three years both of them will be partners or gone. Who runs my engagements?"</p></div>
<p>Maya Okafor joins her. In 2027 you sent ${S.offers} graduate offers out of the usual 230. Today the firm has <b>${Math.round(d[1])}</b> senior associates and <b>${Math.round(d[2])}</b> managers in client work, against 360 and 210 in 2027.</p>
<label for="helen"><b>What do you tell Helen?</b></label><textarea id="helen" placeholder="Helen, here's our plan...">${esc(S.helen)}</textarea>` + foot(true, true, "Next: decide");
}

function decide() {
  const y = year();
  return `<h1>Decide ${y}</h1><p>Each seat sets its card. Your ${y === 2027 ? "choices" : "choices from before are already set. Change what you want to change. They"} hold for two years.</p>
<h2>Head of AI and Workforce Governance: who does each piece of work</h2>
<p class="soft">AI can only do what the tools are ready for. If you ask for more, you get what's possible.</p>
<table class="stack"><thead><tr><th>Workflow</th><th>How easy it is to check AI's work</th><th>How it's done</th></tr></thead><tbody>
${WF.map(w => `<tr><td><b>${w[1]}</b><br><small class="soft">${w[2]}</small></td><td>${w[3]}</td><td><select data-wf="${w[0]}" aria-label="${w[1]}">${MODES.map(m => `<option value="${m[0]}" ${S.wf[w[0]] === m[0] ? "selected" : ""}>${m[1]}</option>`).join("")}</select></td></tr>`).join("")}</tbody></table>
<div class="row"><label><b>How closely people check AI's work</b><br><small class="soft">Checking every piece takes more senior hours and 4% more on AI, and cuts errors that reach clients by three quarters.</small></label>${seg("oversight", [["strong", "Every piece of client work"], ["light", "Samples only"]])}</div>
${y > 2027 ? `<div class="row"><label><b>Spend on checking capacity</b><br><small class="soft">Reviewer training and checking tools: $2.5 million a year, cutting checking time by up to 30% over two years.</small></label>${seg("checking", [[true, "Yes"], [false, "No"]])}</div>` : ""}
<h2>Head of Learning: how people learn alongside AI</h2>
<div class="row"><label for="tutor"><b>Where AI drafts and people check, how much do analysts draft first, with AI coaching?</b><br><small class="soft">About $8,000 per analyst a year. Work where people draft and AI helps is coached already.</small></label><input id="tutor" type="range" min="0" max="100" step="10" value="${S.tutor}" style="max-width:220px"><output id="tutorOut">${S.tutor}%</output></div>
<div class="row"><label><b>Managers' and partners' time spent teaching others</b></label>${seg("mentoring", [[0, "None"], [5, "5%"], [10, "10%"]])}</div>
${y > 2027 ? `<div class="row"><label><b>Where the firm's knowledge is kept</b><br><small class="soft">Firm-owned system $3 million a year; the AI vendor's tools $1 million a year.</small></label>${seg("knowledge", [["people", "In people's heads"], ["firm", "Our own system"], ["vendor", "The vendor's tools"]])}</div>` : ""}
<h2>Head of Talent: who joins and who leaves</h2>
${y === 2027 ? `<p>Graduate offers in client work: <b>${S.offers}</b> (your answer to Maya).</p>` : `<div class="row"><label for="del"><b>Graduate offers in client work, as a share of a usual year</b> <span class="soft">(a usual year is 230)</span></label><input id="del" type="range" min="0" max="100" step="5" value="${S.delIntake}" style="max-width:220px"><output id="delOut">${S.delIntake}%</output></div>`}
<div class="row"><label for="ops"><b>New associates in operations, as a share of a usual year</b> <span class="soft">(a usual year is about 140)</span></label><input id="ops" type="range" min="0" max="100" step="5" value="${S.opsIntake}" style="max-width:220px"><output id="opsOut">${S.opsIntake}%</output></div>
<div class="row"><label><b>Hiring experienced people from outside</b><br><small class="soft">Outside hires cost 60% more than people you grew yourself.</small></label>${seg("lateral", [[0, "Not at all"], [0.5, "Some"], [1, "A lot"]])}</div>
<div class="row"><label><b>Let analysts go this year</b><br><small class="soft">Severance is four months' pay.</small></label>${seg("layDel", [[0, "None"], [10, "10%"], [25, "25%"]])}</div>
<div class="row"><label><b>Let operations associates go this year</b></label>${seg("layOps", [[0, "None"], [10, "10%"], [25, "25%"]])}</div>
<h2>Chief HR Officer: what you tell people and how you share the gains</h2>
<div class="row"><label><b>Tell everyone, early and plainly, what's changing and why</b></label>${seg("transparency", [[true, "Yes"], [false, "No"]])}</div>
<div class="row"><label><b>Share what AI saves with your people</b> <span class="soft">(pay, bonuses or shorter hours)</span></label>${seg("shareGains", [[true, "Yes"], [false, "No"]])}</div>
${y > 2027 ? `<p>Who plans AI work: <b>${{ hr: "the people team", it: "IT", joint: "both together" }[S.planning]}</b> (your answer to Arjun).</p>
<div class="row"><label><b>Send the board a yearly people and skills report</b> <span class="soft">($0.5 million a year)</span></label>${seg("boardReport", [[true, "Yes"], [false, "No"]])}</div>` : ""}
<div class="foot"><button class="btn" data-step="2">Back</button><button class="btn main" id="confirm">CHRO: confirm all four cards and close ${y}</button></div>`;
}

function results() {
  const ran = S.rows.filter(r => r.year >= year() && r.year <= year() + 1);
  const r = ran[ran.length - 1], start = S.rows.find(x => x.year === year()) ;
  const band = r.profit >= 90e6 ? 0 : r.profit >= 75e6 ? 1 : r.profit >= 55e6 ? 2 : 3;
  const story = ["A strong two years. Profit held up, and the firm still does its own work well.", "A solid two years. AI is paying its way, and most of the cost of checking it is under control.", "A tight two years. The savings were smaller than hoped, checking took real hours, and some work slipped.", "A hard two years. Costs stayed high, work slipped, and people are worried about what comes next."][band];
  const quotes = [[["Analyst", "I'm learning the work, and the AI helps me learn it faster."], ["Manager", "We're busy, but it's the right kind of busy."], ["Partner", "Clients see the difference."]],
    [["Analyst", "Some days I draft, some days I check. I'd like more of the first."], ["Manager", "Checking takes time, but we've planned for it."], ["Partner", "We're moving. I want to see who's coming up behind us."]],
    [["Analyst", "Most days I review what the AI wrote. I'm not sure I'm learning the work."], ["Manager", "I spend my evenings checking drafts. Something has to give."], ["Partner", "The savings were real, but smaller than we were told."]],
    [["Analyst", "Half my friends here are gone. Who trains the rest of us now?"], ["Manager", "We're checking drafts with fewer people every year."], ["Partner", "I'm getting calls from clients about errors. That's new."]]][band];
  const notes = ran.flatMap(x => x.notes.map(n => x.year + ": " + n.replace("Outage cost", "the outage cost").replace("units of work", "people's worth of work").replace("Vendor terms changed:", "the vendor's new terms cost").replace("points of firm knowledge lost", "points of firm knowledge")));
  return `<h1>Results ${ran.map(x => x.year).join(" and ")}</h1>
<div class="grid" style="align-items:center"><div><p class="soft" style="margin:0">Profit in ${r.year}</p><div class="big"><span class="slab">${money(r.profit)}</span></div>
<p class="soft">${ran.map(x => x.year + ": " + money(x.profit)).join(" · ")}</p></div><div class="card panel"><p style="margin:0">${story}</p>${notes.length ? `<p style="margin:8px 0 0">${notes.map(n => esc(n)).join("<br>")}</p>` : ""}</div></div>
${kpis(r)}
<h2>People at each level, end of ${r.year}</h2>
<table><thead><tr><th>Level</th><th class="n">Client work</th><th class="n">2027</th><th class="n">Operations</th><th class="n">2027</th></tr></thead><tbody>
${["Entry", "Experienced", "Expert", "Leaders"].map((l, i) => `<tr><td>${l}</td><td class="n">${Math.round(r.delivery_levels[i])}</td><td class="n soft">${[520, 360, 210, 90][i]}</td><td class="n">${Math.round(r.operations_levels[i])}</td><td class="n soft">${[364, 252, 147, 63][i]}</td></tr>`).join("")}</tbody></table>
<h2>What your people say</h2>${quotes.map(q => `<div class="quote"><b>${q[0]}:</b> "${q[1]}"</div>`).join("")}
<h2>Looking ahead</h2><p>In one paragraph: what do you now believe about how fast AI is coming, and what will you change ${year() < 2031 ? "in " + (year() + 2) : "from here"}?</p>
<textarea id="para" placeholder="We now believe...">${esc(S.paragraphs[year()] || "")}</textarea>
<div class="foot"><button class="btn" data-step="3">Back</button><button class="btn main" id="next">${year() < 2031 ? "Go to " + (year() + 2) : "See the replay"}</button></div>`;
}

function summary(rows) {
  const profit = rows.reduce((s, r) => s + r.profit, 0), e = rows[rows.length - 1];
  const cl = (x, a, b) => Math.max(a, Math.min(b, x));
  const fin = cl(profit / 1e9, 0, 1), cap = cl(0.5 * Math.min(e.expert_bench, 1) + 0.5 * e.met_demand, 0, 1);
  return { profit, bench: e.expert_bench, trust: e.trust, overall: 100 * (0.40 * fin + 0.35 * cap + 0.25 * e.trust / 100) };
}
function replay() {
  const R = {}; ["rapid", "complement", "constrained"].forEach(f => R[f] = summary(eng.simulate(S.team, f)));
  const worst = Math.min(...Object.values(R).map(x => x.overall));
  const all = Object.entries(REF).concat([["Your team", worst]]).sort((a, b) => b[1] - a[1]);
  const max = 80;
  return `<h1>The replay</h1>
<p>The future that happened: <b>${FUT_NAMES[FUTURE]}</b>. Here are your exact decisions, held to 2035, in all three futures.</p>
<table><thead><tr><th>Future</th><th class="n">Profit 2027–2035</th><th class="n">Pipeline 2035</th><th class="n">Trust 2035</th><th class="n">Overall</th></tr></thead><tbody>
${Object.entries(R).map(([f, x]) => `<tr><td>${FUT_NAMES[f]}${f === FUTURE ? " <small class=\"soft\">(happened)</small>" : ""}</td><td class="n">${money(x.profit)}</td><td class="n">${x.bench.toFixed(2)}</td><td class="n">${Math.round(x.trust)}</td><td class="n"><b>${x.overall.toFixed(1)}</b></td></tr>`).join("")}</tbody></table>
<p class="soft">Overall: financial results 40%, capability (pipeline and work delivered) 35%, trust 25%.</p>
<h2>Your judgment: <span class="slab">${worst.toFixed(1)}</span></h2>
<p>Judgment is your worst overall result across the three futures. A plan that holds up in all three shows judgment. A plan that wins only in the future that happened shows luck.</p>
<div class="card">${all.map(([n, v]) => `<div class="row" style="margin:6px 0"><span style="flex:0 0 120px">${n === "Your team" ? "<b>Your team</b>" : { builder: "Builder", waiter: "Waiter", middle: "Middle", cutter: "Cutter" }[n]}</span><span style="flex:1;background:var(--panel);border-radius:4px;height:22px;position:relative"><span style="position:absolute;inset:0 auto 0 0;width:${Math.max(2, v / max * 100)}%;background:${n === "Your team" ? "var(--hi)" : "var(--line)"};border-radius:4px"></span></span><b style="flex:0 0 48px;text-align:right">${v.toFixed(1)}</b></div>`).join("")}
<p class="note">Builder: AI that helps people draft, steady hiring, strong checking. Waiter: no AI. Middle: AI drafts everywhere, light checking. Cutter: AI alone everywhere, with layoffs.</p></div>
<h2>Your three paragraphs</h2>${YEARS.map(y => `<p><b>${y}:</b> ${esc(S.paragraphs[y] || "(none written)")}</p>`).join("")}
<div class="row"><button class="btn main" id="copy">Copy our paragraphs</button><span class="note" id="copied"></span></div>`;
}

const VIEWS = [brief, table, moment, decide, results];
function render() { tabs(); $("#view").innerHTML = S.yi < 3 ? VIEWS[S.step]() : replay(); const c = $("#chat"); if (c) c.scrollTop = c.scrollHeight; clock(); }

function ask(q) {
  q = q.trim(); if (!q) return;
  const c = chat(S.person), T = TALK[year()][S.person];
  if (c.filter(m => m.me).length >= 8 || !spend(1)) return;
  c.forEach(m => m.fresh = false);
  const low = q.toLowerCase(), hit = T.hidden.find(h => !S.revealed[h.id] && h.keys.some(k => low.includes(k)));
  let a; if (hit) { S.revealed[hit.id] = true; a = { t: hit.say, fresh: true }; } else { const n = c.filter(m => !m.me).length; a = { t: T.free[n % T.free.length] }; }
  c.push({ me: true, t: q }, a); render(); const i = $("#q"); if (i) i.focus();
}

function confirmYear() {
  const y = year();
  S.team[String(y)] = { workflows: { ...S.wf }, tutor: S.tutor / 100, mentoring: S.mentoring / 100,
    intake: { delivery: y === 2027 ? S.offers / 230 : S.delIntake / 100, operations: S.opsIntake / 100 },
    oversight: S.oversight, lateral: S.lateral, transparency: S.transparency, share_gains: S.shareGains,
    layoffs: { delivery: [S.layDel / 100, 0, 0, 0], operations: [S.layOps / 100, 0, 0, 0] },
    planning: S.planning, knowledge: S.knowledge, board_report: S.boardReport, checking: S.checking };
  if (y === 2027) S.delIntake = Math.round(S.offers / 230 * 100 / 5) * 5;
  S.rows = eng.simulate(S.team, FUTURE, y + 1);
  S.layDel = 0; S.layOps = 0; S.step = 4;
}

document.addEventListener("click", e => {
  const t = e.target.closest("button"); if (!t) return;
  if (t.dataset.step !== undefined) { S.step = +t.dataset.step; render(); scrollTo(0, 0); return; }
  if (t.dataset.person) { S.person = t.dataset.person; render(); return; }
  if (t.dataset.sugg) { ask(t.dataset.sugg); return; }
  if (t.dataset.check) { const k = PLANS[year()].checks.find(x => x.id === t.dataset.check); if (S.checkMin + k.min <= 10 && spend(k.min)) { S.checkMin += k.min; S.checks[k.id] = true; render(); } return; }
  const sg = t.closest(".seg");
  if (sg) { const key = sg.dataset.key, raw = t.dataset.val; S[key] = raw === "true" ? true : raw === "false" ? false : isNaN(+raw) ? raw : +raw; render(); return; }
  if (t.id === "confirm") { confirmYear(); render(); scrollTo(0, 0); return; }
  if (t.id === "next") { S.yi += 1; S.step = 0; S.minutes = 15; S.checkMin = 0; S.person = "daniel"; render(); scrollTo(0, 0); return; }
  if (t.id === "copy") { const txt = YEARS.map(y => y + ": " + (S.paragraphs[y] || "")).join("\n\n"); navigator.clipboard.writeText(txt).then(() => $("#copied").textContent = "Copied.", () => $("#copied").textContent = "Select the text and copy it."); }
});
document.addEventListener("submit", e => { if (e.target.id === "ask") { e.preventDefault(); ask($("#q").value); } });
document.addEventListener("input", e => {
  const t = e.target;
  if (t.id === "offers") S.offers = Math.max(0, Math.min(230, Math.round(+t.value || 0)));
  if (t.id === "grads") S.toGrads = t.value;
  if (t.id === "memo") S.memo = t.value;
  if (t.id === "helen") S.helen = t.value;
  if (t.id === "para") S.paragraphs[year()] = t.value;
  if (t.id === "tutor") { S.tutor = +t.value; $("#tutorOut").textContent = t.value + "%"; }
  if (t.id === "ops") { S.opsIntake = +t.value; $("#opsOut").textContent = t.value + "%"; }
  if (t.id === "del") { S.delIntake = +t.value; $("#delOut").textContent = t.value + "%"; }
});
document.addEventListener("change", e => { const t = e.target; if (t.dataset.wf) S.wf[t.dataset.wf] = t.value; });
render();
}
