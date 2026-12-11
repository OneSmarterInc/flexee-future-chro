<?php

namespace App\Ashby\Engine;

/**
 * The Future CHRO's engine: a yearly stock-flow model of Ashby Calder's expertise pipeline, 2027 to 2035.
 * A port of economics/model.py (v0.3). It must reproduce every value in economics/fixtures.
 * Decisions are made in decision years and held until the next one.
 */
final class AshbyEngine
{
    public const VERSION = 4;

    /** Weights for the overall result (decision S1). */
    public const WEIGHTS = ['financial' => 0.40, 'capability' => 0.35, 'trust' => 0.25];

    private const DEFAULT = [
        'workflows' => [],
        'tutor' => 0.0,
        'intake' => ['delivery' => 1.0, 'operations' => 1.0],
        'mentoring' => 0.0,
        'layoffs' => [],
        'share_gains' => false,
        'transparency' => false,
        'oversight' => 'light',
        'lateral' => 0.0,
        'knowledge' => 'people',
        'planning' => 'hr',
        'board_report' => false,
        'checking' => false,
        'ruth' => 'go',
        'sofia' => 'none',
        'discount' => 'none',
        'promotion' => 'judgment',
        'retrain' => 0.0,
        'ai_check' => false,
    ];

    public function __construct(private readonly ModelData $data) {}

    /**
     * Plays a team's decisions under one future, year by year.
     *
     * @param  array<int|string, array<string, mixed>>  $team  Decisions keyed by decision year ("2027", "2029", ...).
     * @return list<array<string, mixed>>
     */
    public function play(array $team, string $future, ?int $lastYear = null): array
    {
        $D = $this->data;
        $families = ModelData::FAMILIES;
        $modes = array_keys($D->modes);
        $y0 = (int) $D->c('first_year');
        $y1 = $lastYear ?? (int) $D->c('last_year');
        $startPipe = (0.3 * 520 + 360) / (1180 * 1.04 * (0.165 + 0.0695));

        $hc = [];
        $baseIntake = [];
        foreach ($families as $f) {
            $hc[$f] = [];
            for ($i = 0; $i < 4; $i++) {
                $hc[$f][$i] = $D->level($f, $i, 'start_headcount');
            }
            $baseIntake[$f] = $D->level($f, 0, 'start_headcount') * ($D->level($f, 0, 'attrition_base') + $D->level($f, 0, 'promo_base'));
        }
        $start23 = 0.0;
        foreach ($families as $f) {
            $start23 += $D->level($f, 2, 'start_headcount') + $D->level($f, 3, 'start_headcount');
        }

        $trust = $D->c('trust_start');
        $lastShare = 0.0;
        $prevOutage = null; // item 88: the outage happens in spring, under the work set the year before
        $taught = 0.0; // RW-D48: how far teaching has built up; it grows over years and fades when teaching stops
        $strain = $D->c('strain_start');
        $influence = $D->c('influence_start');
        $checkingYears = 0;
        $knowPeople = $D->c('knowledge_start');
        $knowHeld = 0.0;
        $d = $this->defaults();
        $ruthYear = (int) $D->c('ruth_year');
        $ruth = null;
        $ruthLeft = false;
        $rows = [];

        for ($y = $y0; $y <= $y1; $y++) {
            /** @var array<string, list<float|int>> $layoffs */
            $layoffs = [];
            if (array_key_exists((string) $y, $team)) {
                $new = $team[(string) $y];
                foreach ($new as $key => $value) {
                    if ($key === 'workflows' && is_array($value) && is_array($d['workflows'])) {
                        $d['workflows'] = array_merge($d['workflows'], $value);
                    } else {
                        $d[$key] = $value;
                    }
                }
                if (isset($new['layoffs']) && is_array($new['layoffs'])) {
                    $layoffs = $new['layoffs'];
                }
            }
            $d['layoffs'] = [];
            $fx = $D->futures[$future][$y];
            $caps = [$fx['ai_entry_cap'], $fx['ai_mid_cap'], $fx['ai_expert_cap'], 0.0];
            $cost = 0.0;
            $notes = [];
            $strong = $d['oversight'] === 'strong';
            $planning = (string) $d['planning'];
            $knowledgeChoice = (string) $d['knowledge'];

            // Ruth Adeyemi's terms are fixed by the 2032 decision (FF-D1). She leaves at the start of 2032 (go),
            // at the end of 2032 (capture) or at the end of 2033 (stay).
            if ($y === $ruthYear) {
                $ruth = (string) $d['ruth'];
            }
            if ($ruth !== null && ! $ruthLeft && $y === $ruthYear + ['go' => 0, 'capture' => 1, 'stay' => 2][$ruth]) {
                $usual = $D->c('knowledge_capture_'.$knowledgeChoice);
                $kept = ['go' => $usual, 'capture' => max($D->c('ruth_capture_share'), $usual), 'stay' => max($D->c('ruth_stay_capture'), $usual)][$ruth];
                $knowPeople -= $D->c('ruth_knowledge');
                $knowHeld += $D->c('ruth_knowledge') * $kept;
                $hc['delivery'][3] -= 1;
                $ruthLeft = true;
                $notes[] = sprintf('Ruth Adeyemi retired; %.0f%% of her knowledge kept', 100 * $kept);
            }
            $ruthFeeLoss = $ruthLeft && $ruth !== null ? $D->c('ruth_fees') * $D->c('ruth_fee_loss_'.$ruth) : 0.0;
            $ruthHere = $ruth !== null && ! $ruthLeft;

            // Sofia Lindqvist's request (2028, RW-D43): one person, so small effects on figures the team sees.
            $sofia = (string) $d['sofia'];
            if ($y === (int) $D->c('sofia_year') && $sofia !== 'none') {
                if ($sofia === 'agree') {
                    $hc['delivery'][2] -= $D->c('sofia_days_cut');
                    $strain -= 1;
                    $trust += 1;
                    $notes[] = 'Sofia agree';
                } elseif ($sofia === 'no') {
                    $hc['delivery'][2] -= 1;
                    $strain += 1;
                    $notes[] = 'Sofia no';
                } else {
                    $strain -= 1.5;
                    $notes[] = 'Sofia redesign';
                }
            }
            // Letting Ruth go unhappy costs a second partner the year after (item 99).
            if ($ruth === 'go' && $y === $ruthYear + 1) {
                $hc['delivery'][3] -= 1;
                $trust -= $D->c('ruth_go_trust');
                $notes[] = 'Partner followed Ruth';
            }
            $promotion = (string) $d['promotion'];
            $aiCheck = (bool) $d['ai_check'];

            // One-off layoffs at the start of a decision year.
            $laid = 0.0;
            foreach ($layoffs as $f => $shares) {
                foreach ($shares as $i => $s) {
                    $n = $hc[$f][$i] * (float) $s;
                    $hc[$f][$i] -= $n;
                    $laid += $n;
                    $cost += $n * $D->level($f, $i, 'salary') * $D->c('severance_months') / 12.0;
                }
            }
            $totalStart = 0.0;
            foreach ($families as $f) {
                $totalStart += array_sum($hc[$f]);
            }
            if ($laid != 0.0) {
                $trust -= $D->c('layoff_trust_hit') * ($laid / max(1.0, $totalStart + $laid)) * 10;
                if ($d['transparency']) {
                    $trust += 0.25 * $D->c('layoff_trust_hit') * ($laid / ($totalStart + $laid)) * 10;
                }
            }
            $trust = $this->clamp($trust + ($d['share_gains'] ? $D->c('share_gain_trust') : 0) + ($d['transparency'] ? $D->c('transparency_trust') : 0)
                + ($d['board_report'] ? 0.5 : 0), 0, 100);

            // Firm knowledge: the vendor changes its terms once.
            if ($y === (int) $D->c('vendor_terms_year') && $knowledgeChoice === 'vendor') {
                $lost = $knowHeld * $D->c('vendor_knowledge_loss');
                $knowHeld -= $lost;
                $notes[] = 'Vendor terms changed: '.sprintf('%.0f', $lost).' points of firm knowledge lost';
            }
            $knowledge = $knowPeople + $knowHeld;
            $kf = 1 - $D->c('knowledge_productivity') * (1 - min(1.2, $knowledge / $D->c('knowledge_start')));
            $prod = (1 + 0.004 * ($trust - 60)) * (1 - $D->c('strain_productivity') * max(0, $strain - 40));

            // Work: each workflow's way of working sets the AI share at each level.
            $split = [];
            foreach ($families as $f) {
                $split[$f] = $this->aiSplit(is_array($d['workflows']) ? $d['workflows'] : [], $caps, $f);
            }
            $a = [];
            foreach ($families as $f) {
                $a[$f] = $split[$f]['a'];
            }
            $demand = $D->c('demand_start') * (1 + $D->c('demand_growth')) ** ($y - $y0);
            $mix = $D->list('level_mix');
            $maturity = $this->clamp(($caps[0] - 0.20) / 0.75, 0, 1);
            $planReview = ['hr' => 1.10, 'it' => 1.0, 'joint' => 0.90][$planning];
            $reviewRate = [];
            foreach ($modes as $m) {
                $reviewRate[$m] = ($D->modes[$m]['review'] + ($strong && $m !== 'people' ? $D->c('review_strong_extra') : 0))
                    * (1 - $D->c('review_learning_fall') * $maturity) * $planReview
                    * (1 - $D->c('mentor_review_cut') * $taught) // RW-D48: taught reviewers check faster
                    * (1 - ($aiCheck ? $D->c('ai_check_cut') : 0)); // item 111: AI checks AI on quick work
            }
            if ($d['checking']) {
                $checkingYears++;
            }
            $checkFactor = 1 - $D->c('checking_cut') * min(1.0, $checkingYears / $D->c('checking_build_years'));
            $rpu = [];
            foreach ($families as $f) {
                $s = 0.0;
                foreach ($modes as $m) {
                    for ($i = 0; $i < 3; $i++) {
                        $s += $mix[$i] * $split[$f]['rev'][$m][$i] * $reviewRate[$m];
                    }
                }
                $rpu[$f] = $checkFactor * $s;
            }

            $units = function (string $f, float $scale) use ($hc, $D, $prod, $kf, $d, $mix, $a, $rpu, $taught, $promotion): array {
                $cap = [];
                $need = [];
                for ($i = 0; $i < 4; $i++) {
                    $cap[$i] = $hc[$f][$i] * $D->level($f, $i, 'work_per_person') * $prod * ($i >= 2 ? $kf : 1)
                        * (1 - ($i >= 2 ? (float) $d['mentoring'] * $D->c('mentor_capacity_cost') : 0)) // RW-D48: part of teaching happens on client work
                        * (1 + ($i <= 1 ? $D->c('mentor_productivity') * $taught : 0)) // RW-D48: people who were taught work better
                        * (1 - ($promotion === 'engagement' && $i >= 2 ? $D->c('promo_engagement_time') : 0)); // item 95
                    $need[$i] = $mix[$i] * (1 - $a[$f][$i]) * $scale;
                }
                $need[1] += $rpu[$f] * $D->c('review_to_l1') * $scale;
                $need[2] += $rpu[$f] * (1 - $D->c('review_to_l1')) * $scale;
                $u = INF;
                for ($k = 0; $k < 4; $k++) {
                    $sn = array_sum(array_slice($need, $k));
                    if ($sn > 1e-12) {
                        $u = min($u, array_sum(array_slice($cap, $k)) / $sn);
                    }
                }

                return [$u, $cap];
            };
            [$uDel, $capD] = $units('delivery', 1.0);
            [$uOps, $capO] = $units('operations', $D->c('ops_support_ratio'));
            $delivered = min($demand, $uDel, $uOps);
            $aiShare = 0.0;
            for ($i = 0; $i < 4; $i++) {
                $aiShare += $mix[$i] * $a['delivery'][$i];
            }
            $reviewUnits = $delivered * ($rpu['delivery'] + $D->c('ops_support_ratio') * $rpu['operations']);

            // The outage: AI work is lost unless people have spare room to cover it.
            if ($y === (int) $D->c('outage_year')) {
                $spare = max(0.0, min($uDel, $uOps) - $delivered) / max($delivered, 1e-9);
                $aiAll = 0.0;
                $alone = 0.0;
                foreach ($families as $f) {
                    $aiAll += array_sum($split[$f]['a']);
                    $alone += array_sum($split[$f]['by']['alone']);
                }
                $aloneShare = $alone / max($aiAll, 1e-9);
                $aiShareO = $aiShare;
                if ($prevOutage !== null) {
                    [$aiShareO, $aloneShare] = $prevOutage;
                }
                $spread = $D->c('outage_alone_base') + $D->c('outage_alone_slope') * $aloneShare;
                $lost = $D->c('outage_loss') * $spread * $aiShareO * $delivered * max(0.0, 1 - $spare / max($aiShareO, 1e-9));
                $delivered -= $lost;
                $notes[] = 'Outage cost '.sprintf('%.0f', $lost).' units of work';
            }

            $revenue = $delivered * $D->c('revenue_per_unit') * $fx['price_index'] - $ruthFeeLoss;
            // Helen Park's client (2030, RW-D43): a fair discount now, or fees lost the year after.
            if ($y === (int) $D->c('outage_year') && $d['discount'] === 'yes') {
                $revenue -= $D->c('discount_now');
            }
            if ($y === (int) $D->c('outage_year') + 1 && $d['discount'] === 'no') {
                $revenue -= $D->c('discount_lost');
            }
            $salaries = 0.0;
            foreach ($families as $f) {
                for ($i = 0; $i < 4; $i++) {
                    $salaries += $hc[$f][$i] * $D->level($f, $i, 'salary');
                }
            }
            $aiCost = 0.0;
            $naive = 0.0;
            $aiUnits = 0.0;
            foreach (['delivery' => 1.0, 'operations' => $D->c('ops_support_ratio')] as $f => $scale) {
                for ($i = 0; $i < 3; $i++) {
                    $u = $delivered * $scale * $mix[$i] * $a[$f][$i];
                    $perUnit = $D->level($f, $i, 'salary') / $D->level($f, $i, 'work_per_person');
                    $aiCost += $u * $fx['ai_cost_per_unit'] * $perUnit;
                    $naive += $u * $perUnit;
                    $aiUnits += $u;
                }
            }
            if ($knowledgeChoice === 'vendor' && $y >= (int) $D->c('vendor_terms_year')) {
                $aiCost *= 1 + $D->c('vendor_cost_rise');
            }
            if ($planning === 'it') {
                $aiCost *= 0.95;
            }
            $aiCost *= 1 + ($strong ? $D->c('oversight_cost') : 0);
            $risk = $split['delivery']['risk'] + $split['operations']['risk'] * $D->c('ops_support_ratio');

            // The verification wall: checking needed against the share of senior time that can go to checking.
            $seniorUnits = $capD[1] + $capD[2] + $capO[1] + $capO[2];
            $wallRatio = $reviewUnits / max(1e-9, $D->c('wall_share') * $seniorUnits);
            $over = max(0.0, $wallRatio - 1);
            $incidents = $fx['incident_rate'] * 100 * $risk * (1 + $D->c('strain_errors') * max(0, $strain - 40)) * (1 + $D->c('wall_errors') * $over)
                * ($planning === 'joint' ? 0.9 : 1)
                * (['output' => 1 + $D->c('promo_output_errors'), 'engagement' => 1 - $D->c('promo_engagement_errors')][$promotion] ?? 1.0)
                * ($aiCheck && ! $strong ? 1 + $D->c('ai_check_errors') : 1);
            $incidentCost = $incidents * $D->c('incident_cost') * ($strong ? 1 - $D->c('oversight_cut') : 1);
            $regulation = $fx['regulation_cost'] * $revenue * $aiShare * ($strong ? 0.5 : 1.0);
            $bm0 = $split['delivery']['by'];
            $entryAi = $a['delivery'][0];
            $coached = $entryAi > 0 ? ($bm0['assist'][0] + $bm0['draft_check'][0] * (float) $d['tutor']) / $entryAi : 0.0;
            $tutorCost = 8000 * $hc['delivery'][0] * $coached;
            $hires = [];
            foreach ($families as $f) {
                $intake = is_array($d['intake']) ? $d['intake'] : [];
                $hires[$f] = $baseIntake[$f] * (float) ($intake[$f] ?? 1.0);
            }
            $hireCost = array_sum($hires) * 5000;
            $extra = ['people' => 0.0, 'firm' => $D->c('knowledge_cost_firm'), 'vendor' => $D->c('knowledge_cost_vendor')][$knowledgeChoice]
                + ($planning === 'joint' ? $D->c('planning_joint_cost') : 0) + ($d['board_report'] ? $D->c('board_report_cost') : 0)
                + ($d['checking'] ? $D->c('checking_cost') : 0)
                + ($ruth === 'stay' && $ruthHere ? $D->c('ruth_stay_cost') : 0)
                + ($ruth === 'capture' && $ruthHere ? $D->c('ruth_capture_cost') : 0)
                + ($sofia === 'redesign' ? $D->c('sofia_redesign_cost') : 0)
                + ($aiCheck ? $D->c('ai_check_cost') : 0);
            // Item 58: the four kinds of cost Results shows; with AI tools they add up to cost.
            $costPeople = $cost + $salaries + $tutorCost + $hireCost; // cost so far is severance
            $costErrors = $incidentCost + $regulation;
            $costOther = $D->c('overhead') + $extra;
            $cost += $salaries + $aiCost + $incidentCost + $regulation + $tutorCost + $hireCost + $D->c('overhead') + $extra;
            $profit = $revenue - $cost;

            // Strain: checking AI and stretched teams wear people down.
            $seniors = 0.0;
            foreach ($families as $f) {
                $seniors += $hc[$f][1] + $hc[$f][2];
            }
            $stretch = max(0.0, $delivered / max(1e-9, min($uDel, $uOps)) - 0.95);
            $strain += $D->c('strain_per_review') * $reviewUnits / max(1.0, $seniors) + $D->c('strain_per_stretch') * $stretch
                - ($d['share_gains'] ? $D->c('strain_relief_gains') : 0) + ($planning === 'it' ? 1.5 : 0) + $D->c('wall_strain') * $over
                - $D->c('strain_recovery') * ($strain - $D->c('strain_start'));
            $strain = $this->clamp($strain, 0, 100);

            // People move at the end of the year.
            $ment = $this->clamp(((float) $d['mentoring'] + ($ruth === 'stay' && $ruthHere ? $D->c('ruth_stay_mentor') : 0)) / $D->c('mentor_full'), 0, 1);
            $taught += $D->c('mentor_build') * ($ment - $taught);
            $latMarket = $D->c('lateral_market_base') * ($future === 'rapid' ? $D->c('lateral_scarcity_rapid') : 1.0);
            $tutor = (float) $d['tutor'];
            $bench = [];
            $opsNeed = [0.0, 0.0, 0.0, 0.0];
            $out23 = 0.0;
            $stalled = 0.0;
            foreach ($families as $f) {
                $scale = $f === 'delivery' ? 1.0 : $D->c('ops_support_ratio');
                $bm = $split[$f]['by'];
                $nextNeed = [];
                for ($i = 0; $i < 4; $i++) {
                    $nextNeed[$i] = $demand * (1 + $D->c('demand_growth')) * $scale * $mix[$i] * (1 - $a[$f][$i]) / $prod;
                }
                // item 110: checking AI's work is work the level must be staffed for, as in $units
                $nextNeed[1] += $demand * (1 + $D->c('demand_growth')) * $scale * $rpu[$f] * $D->c('review_to_l1') / $prod;
                $nextNeed[2] += $demand * (1 + $D->c('demand_growth')) * $scale * $rpu[$f] * (1 - $D->c('review_to_l1')) / $prod;
                if ($f === 'operations') {
                    $opsNeed = $nextNeed;
                }
                $reps = function (int $i) use ($bm, $modes, $D, $tutor): float {
                    $lost = 0.0;
                    foreach ($modes as $m) {
                        $lost += $bm[$m][$i] * $D->modes[$m]['lost'];
                    }
                    $lost -= $bm['draft_check'][$i] * $tutor;
                    $r = 1 - $lost * $D->c('substitute_penalty');
                    if ($i === 1) {
                        $r -= $D->c('check_deskill') * ($bm['draft_check'][1] + $bm['draft_check'][0]);
                    }

                    return $r;
                };
                $h = $hc[$f];
                $out = [];
                for ($i = 0; $i < 4; $i++) {
                    $attr = $D->level($f, $i, 'attrition_base') + $D->c('trust_attrition') * max(0, 60 - $trust)
                        + ($i === 0 ? 0.06 * (1 - $reps(0)) : 0)
                        + (($i === 1 || $i === 2) ? $D->c('strain_attrition') * max(0, $strain - 40) : 0)
                        - ($i <= 1 ? $D->c('mentor_retention') * $taught : 0) // RW-D48: people who are taught stay
                        + ($promotion === 'output' && $i === 2 ? $D->c('promo_output_attrition') : 0);
                    $out[$i] = $h[$i] * ($attr + $D->level($f, $i, 'retire'));
                }
                $out23 += $out[2] + $out[3];
                for ($i = 0; $i < 4; $i++) {
                    $h[$i] -= $out[$i];
                }
                foreach ([2, 1, 0] as $i) {
                    $assistShare = $a[$f][$i] > 0 ? $bm['assist'][$i] / max(1e-9, $a[$f][$i]) : 0.0;
                    $tutorEff = $a[$f][$i] > 0 ? $this->clamp($assistShare + (1 - $assistShare) * $tutor, 0, 1) : 0.0;
                    $tutorBonus = $D->c('learn_tutor_bonus') * $tutorEff * min(1.0, $caps[0] / 0.5);
                    $lf = $D->c('learn_reps_weight') * $reps($i) + $D->c('learn_mentor_weight') * $ment
                        + (1 - $D->c('learn_reps_weight') - $D->c('learn_mentor_weight')) + $tutorBonus;
                    $ready = $h[$i] * $D->level($f, $i, 'promo_base') * 2.0 * $lf;
                    if ($i >= 1) { // how readiness for manager and partner is judged (item 95)
                        $ready *= ['output' => $D->c('promo_output_ready'), 'engagement' => $D->c('promo_engagement_ready')][$promotion] ?? 1.0;
                    }
                    $gap = max(0.0, $nextNeed[$i + 1] - $h[$i + 1]);
                    $p = min($ready, $gap);
                    $h[$i] -= $p;
                    $h[$i + 1] += $p;
                    $still = max(0.0, $nextNeed[$i + 1] - $h[$i + 1]);
                    if ($still > 0 && (float) $d['lateral'] > 0) {
                        $lat = min($still, (float) $d['lateral'] * $latMarket * ($h[$i + 1] + $still));
                        $h[$i + 1] += $lat;
                        $profit -= $lat * $D->level($f, $i + 1, 'salary') * ($D->c('lateral_cost_mult') - 1);
                        $costPeople += $lat * $D->level($f, $i + 1, 'salary') * ($D->c('lateral_cost_mult') - 1);
                    }
                }
                // up or out (RW-D33)
                foreach ([0, 1] as $i) {
                    $surplus = max(0.0, $h[$i] - $nextNeed[$i] * (1 + $D->c('surplus_slack')));
                    $stalled += $surplus * $D->c('up_or_out');
                    $h[$i] -= $surplus * $D->c('up_or_out');
                }
                $h[0] += $hires[$f];
                $hc[$f] = $h;
                $bench[$f] = (0.3 * $h[0] + $h[1]) / max(1e-9, $nextNeed[2] + $nextNeed[3]) / $startPipe;
            }

            // Operations people retrained for client work (item 103, RW-D54): only people operations won't need next
            // year move; they join client work at entry level, and the firm earns trust for keeping them.
            $retrain = (float) $d['retrain'];
            if ($retrain > 0) {
                $moved = 0.0;
                foreach ([0, 1] as $i) {
                    $m = min($hc['operations'][$i] * $retrain, max(0.0, $hc['operations'][$i] - $opsNeed[$i]));
                    $hc['operations'][$i] -= $m;
                    $moved += $m;
                }
                $hc['delivery'][0] += $moved;
                $profit -= $moved * $D->c('retrain_cost');
                $costPeople += $moved * $D->c('retrain_cost');
                $trust = $this->clamp($trust + $D->c('retrain_trust') * $moved / 100, 0, 100);
                $notes[] = $moved >= 0.5 ? sprintf('Retrained %.0f operations people', $moved) : 'Retrained nobody: operations needs everyone it has';
            }

            // Knowledge leaves with experts unless it was captured; experts at work renew it.
            $now23 = 0.0;
            foreach ($families as $f) {
                $now23 += $hc[$f][2] + $hc[$f][3];
            }
            $capture = $D->c('knowledge_capture_'.$knowledgeChoice);
            $leaveShare = $out23 / max(1.0, $now23 + $out23);
            $knowHeld += $knowPeople * $leaveShare * $capture;
            $knowPeople -= $knowPeople * $leaveShare;
            $knowPeople += $D->c('knowledge_renew') * $D->c('knowledge_start') * min(1.0, $now23 / $start23) * (0.85 + 0.15 * $ment);
            $knowPeople = $this->clamp($knowPeople, 0, 1.2 * $D->c('knowledge_start'));
            $knowHeld = $this->clamp($knowHeld, 0, 0.6 * $D->c('knowledge_start'));

            $influence += ['hr' => 1.0, 'it' => -3.0, 'joint' => 2.0][$planning] + ($d['board_report'] ? 2.5 : 0)
                + ($profit > 0.15 * $revenue ? 2 : -2) + ($delivered / $demand > 0.95 ? 1 : -2);
            $influence = $this->clamp($influence, 0, 100);
            // trust also falls when senior people are worn down, and when AI takes more work and nobody was told (RW-D34)
            $trust -= $D->c('strain_trust') * max(0.0, $strain - $D->c('strain_trust_from'));
            if ($aiShare > $lastShare + 0.01 && ! $d['transparency']) {
                $trust -= $D->c('untold_trust');
            }
            $lastShare = $aiShare;
            $aiAllY = 0.0;
            $aloneY = 0.0;
            foreach ($families as $f) {
                $aiAllY += array_sum($split[$f]['a']);
                $aloneY += array_sum($split[$f]['by']['alone']);
            }
            $prevOutage = [$aiShare, $aloneY / max($aiAllY, 1e-9)];
            $trust = $this->clamp($trust, 0, 100);
            $trust += 0.10 * (60 - $trust);

            $headcount = 0.0;
            foreach ($families as $f) {
                $headcount += array_sum($hc[$f]);
            }
            $rows[] = [
                'year' => $y, 'future' => $future, 'demand' => $demand, 'delivered' => $delivered,
                'revenue' => $revenue, 'cost' => $cost, 'profit' => $profit, 'ai_cost' => $aiCost,
                'cost_people' => $costPeople, 'cost_errors' => $costErrors, 'cost_other' => $costOther, 'naive_saving' => $naive, 'ai_units' => $aiUnits,
                'review_units' => $reviewUnits, 'wall_ratio' => $wallRatio, 'strain' => $strain, 'knowledge' => $knowPeople + $knowHeld,
                'knowledge_held' => $knowHeld, 'influence' => $influence,
                'ai_share' => $aiShare, 'incidents' => $incidents, 'trust' => $trust,
                'headcount' => $headcount,
                'delivery_levels' => array_map(fn (float $x): float => round($x, 1), $hc['delivery']),
                'operations_levels' => array_map(fn (float $x): float => round($x, 1), $hc['operations']),
                'expert_bench' => $bench['delivery'], 'ops_bench' => $bench['operations'],
                'met_demand' => $delivered / $demand, 'stalled' => $stalled, 'taught' => $taught, 'notes' => $notes,
            ];
        }

        return $rows;
    }

    /**
     * The overall result of a play, as in economics/model.py summary().
     *
     * @param  list<array<string, mixed>>  $rows
     * @return array{cum_profit_m: float, end_bench: float, end_met: float, end_trust: float, end_headcount: float, financial: float, capability: float, overall: float}
     */
    public function summary(array $rows): array
    {
        $profit = 0.0;
        foreach ($rows as $row) {
            $profit += (float) $row['profit'];
        }
        $end = $rows[count($rows) - 1];
        $financial = $this->clamp($profit / 1e9, 0, 1);
        $capability = $this->clamp(0.5 * min((float) $end['expert_bench'], 1.0) + 0.5 * (float) $end['met_demand'], 0, 1);
        $trust = (float) $end['trust'] / 100;
        $overall = 100 * (self::WEIGHTS['financial'] * $financial + self::WEIGHTS['capability'] * $capability + self::WEIGHTS['trust'] * $trust);

        return [
            'cum_profit_m' => $profit / 1e6, 'end_bench' => (float) $end['expert_bench'], 'end_met' => (float) $end['met_demand'],
            'end_trust' => (float) $end['trust'], 'end_headcount' => (float) $end['headcount'],
            'financial' => $financial, 'capability' => $capability, 'overall' => $overall,
        ];
    }

    /**
     * The same decisions replayed under all three futures; judgment is the worst overall result.
     *
     * @param  array<int|string, array<string, mixed>>  $team
     * @return array{judgment: float, overall: array<string, float>}
     */
    public function judgment(array $team): array
    {
        $overall = [];
        foreach (ModelData::FUTURES as $future) {
            $overall[$future] = $this->summary($this->play($team, $future))['overall'];
        }

        return ['judgment' => min($overall), 'overall' => $overall];
    }

    /**
     * How far a team falls short of the best result in each future, and its regret: the largest shortfall (PA-2).
     * The best in a future is the better of the reference best there and the team's own result.
     *
     * @param  array<string, float>  $overall  the team's overall result by future
     * @param  array<string, float>  $best  the reference teams' best overall result by future
     * @return array{regret: float, shortfall: array<string, float>}
     */
    public function regret(array $overall, array $best): array
    {
        $shortfall = [];
        foreach ($overall as $future => $value) {
            $shortfall[$future] = max($best[$future] ?? $value, $value) - $value;
        }

        return ['regret' => $shortfall === [] ? 0.0 : max($shortfall), 'shortfall' => $shortfall];
    }

    /**
     * AI share of each level's work, the parts of it by way of working, the checking weight by way of working,
     * and error risk, for one family. Task types follow verification economics.
     *
     * @param  array<string, mixed>  $workflows
     * @param  list<float>  $caps
     * @return array{a: array<int, float>, by: array<string, array<int, float>>, risk: float, rev: array<string, array<int, float>>}
     */
    private function aiSplit(array $workflows, array $caps, string $family): array
    {
        $D = $this->data;
        $a = [0.0, 0.0, 0.0, 0.0];
        $by = [];
        $rev = [];
        foreach (array_keys($D->modes) as $m) {
            $by[$m] = [0.0, 0.0, 0.0, 0.0];
            $rev[$m] = [0.0, 0.0, 0.0, 0.0];
        }
        $risk = 0.0;
        foreach ($D->workflows[$family] as $w) {
            $m = (string) ($workflows[$w['key']] ?? 'people');
            $mode = $D->modes[$m];
            $t = $D->taskTypes[$w['type']];
            for ($i = 0; $i < 3; $i++) {
                $s = $w['share'] * min(1.0, $mode['ai'][$i] * $caps[$i] * $w['fit']);
                $a[$i] += $s;
                $by[$m][$i] += $s;
                $rev[$m][$i] += $s * $t['review'];
            }
            $err = ($m === 'draft_check' || $m === 'alone') ? $t['error'] : 1.0;
            $r2 = 0.0;
            for ($i = 0; $i < 2; $i++) {
                $r2 += min(1.0, $mode['ai'][$i] * $caps[$i] * $w['fit']);
            }
            $risk += $w['share'] * $w['risk'] * $err * $mode['incident'] * $r2 / 2;
        }

        return ['a' => $a, 'by' => $by, 'risk' => $risk, 'rev' => $rev];
    }

    /**
     * The choices a team holds before its first decision.
     *
     * @return array<string, mixed>
     */
    private function defaults(): array
    {
        return self::DEFAULT;
    }

    private function clamp(float $x, float $lo, float $hi): float
    {
        return max($lo, min($hi, $x));
    }
}
