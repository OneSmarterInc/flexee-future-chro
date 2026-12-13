# The Future CHRO: handoff to its own chat (13 Dec 2026)

This doc starts a new chat for Flexee: The Future CHRO. It says what is live, what is still open, and who does what next. Read it, then CLAUDE.md, then the decision register (`design/02-decision-register.md`), before any work.

## 1. Start the new chat

Open a new chat in the Flexee-SIMS project and paste this:

> We are continuing Flexee: The Future CHRO in its own chat. Read the project doc `claude/future-chro-handoff.md` first, then attach the repo `OneSmarterInc/flexee-future-chro` (working branch `v1`) and read its CLAUDE.md and `design/02-decision-register.md`. Use the skills flexee-sim-build-method and flexee-sim-upgrade, and the project doc `claude/FLEXEE-SIM-FEATURE-STANDARD.md`. Then tell me which open item in section 5 of the handoff you would take first, and why.

## 2. The product in one paragraph

An executive simulation for HR leadership teams (workshop first, term format from the same engine) set at Ashby Calder, an audit, tax and advisory firm of about 2,000 people, 2027 to 2035. Teams hold four roles (CHRO, Head of Talent, Head of Learning, Head of AI and Workforce Governance). One of three futures (AI moved fast, AI helped people, AI was held back) is drawn per class and hidden until the replay. A class is either the slice (2027, 2029, 2031) or the full format (eight years, 2027 to 2034). The replay holds the team's decisions to 2035 under all three futures and scores judgment as the worst of the three.

## 3. Where things are

| What | Where |
|---|---|
| Repo | `OneSmarterInc/flexee-future-chro`, working branch `v1`, `main` at 80ca73e (PR 95) |
| Live site | https://chro.flexee.org, deployed on every merge to `main` by `deploy-chro.yml` while `DEPLOY_ENABLED` is true |
| Stack | Laravel 13, PHP 8.4, Blade and Livewire 4 with Alpine, Tailwind, MariaDB 10.11 |
| Economics | `economics/` (Python model, 44 checks, fixtures); JavaScript copy `design/prototype/engine.cjs` |
| Participant words | `resources/content/ashby/` (the content pack, the only source) |
| Decisions | `design/02-decision-register.md` (RW-D1 to RW-D73), mirrored to `claude/future-chro-decision-register.md` |
| Server steps | `docs/GO-LIVE.md`, `docs/VERIFY.md` |
| Feature standard | `design/FLEXEE-SIM-FEATURE-STANDARD.md` (13 Dec copy) |

## 4. Who does what

- **Vikram decides.** Every shaping choice goes in the register with lettered options and Claude's pick in bold. Words participants read go to Vikram as a review doc, old beside new, before they are built (RW-D52).
- **Claude builds, pushes `v1` and merges** once Vikram has approved the work and CI is green on SQLite, MySQL 8.4, MariaDB 10.11 and the Python model (B4). Never on red.
- **Mukesh owns the server, the secrets and the deploy switch,** and completes the open items in section 5 that are his. Claude never sets `DEPLOY_ENABLED` and never holds a server key. A migration that only adds runs with the deploy; one that drops, renames or changes something waits for a reviewer's click (RW-D28).

If Mukesh drives the new chat himself, the same rules hold: he asks, Claude recommends and builds, and Vikram approves anything participants read and any shaping choice.

## 5. What is still open

### For Mukesh (server, before the first real class)

| # | Item | How |
|---|---|---|
| M1 | Check the scheduler cron line runs | Classes that open and close on their own and the reminders need `ashby:tick` (every minute) and `ashby:remind` (every five minutes). The reporting connector shows the scheduler heartbeat |
| M2 | Mail lines | Mailjet lines in `.env` (`docs/GO-LIVE.md` section 5). Until then sign-in mails and year reminders are off and the roster says so |
| M3 | AI key and check | `ANTHROPIC_API_KEY` in `.env`, `php artisan config:cache`, then `php artisan ashby:ai-check`; send the output to the chat |
| M4 | Verify after each release | `php artisan ashby:verify --database`; send the output to the chat (`docs/VERIFY.md`) |
| M5 | No known passwords before participants | Remove or reset any demo or test sign-in on production before the first real class (CLAUDE.md standing rule) |
| M6 | Release notes | The last release doc in the project is v0.1.5. Ask the chat for one note covering everything merged since |

### For the build (Claude in the new chat, Vikram approves)

| # | Item | Notes |
|---|---|---|
| B1 | Measure the AI drop rate live | Walk item 46. How often each AI feature falls back to fixed text, from the faculty reasons and the AI-use log. Needs M3 |
| B2 | Readings refresh | RW-D56 calls for a quarterly scheduled task that checks every reading's link and archive copy and drafts changes for Vikram. Confirm it exists; if not, set it up |
| B3 | Slice-class Conclusions | The replay's Conclusions chapter shows The CHRO of the future only in the full format (it speaks of eight years). Offer Vikram a slice version as a review doc |
| B4 | Faculty insights docs | `22-`, `23-`, `24-faculty-insights` were refreshed on 10 Dec. RW-D64 and later model changes may have moved figures; rerun them against the current fixtures |
| B5 | Teaching times | Every teaching note says "our expectation, not yet measured". Replace the times after the first class runs |
| B6 | Evidence it teaches | Pedagogy audit finding 12: a ten-question before-and-after test and a two-question transfer survey for the first term class. Not built |
| B7 | A full walk on the current site | Vikram's last walks covered 2029 to the replay (12 Dec) and 2027 to 2029 before that. One walk of the slice format end to end after PRs 84 to 95 is worth doing before the first class |

## 6. Checks before any commit

`python3 economics/check.py` and `python3 economics/build.py --check`; `node design/prototype/engine-test.cjs`; Pint; PHPStan level 7; PHP tests; `php artisan ashby:manual-log --check`; `npx vp check`. A manual body may hold no numerals except tokens or years. Feature tests run in CI.

## 7. What the last walks built (11 to 13 Dec)

PRs 81 to 95: readings and teaching plans, the faculty menu in course order with a Next step card, the teaching plan pop-up (RW-D67), grading as in DigitalCo (RW-D69), the pinned concern band (RW-D70), the replay in six chapters shown one at a time with Conclusions last (RW-D71 to RW-D73), walk items 32 to 62, and the guard on Daniel's handover reply. Change lists: `34-`, `40-walk-…-change-list.md`; wording: `38-`, `41-`.
