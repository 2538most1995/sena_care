<?php
/**
 * Dashboard View
 */
if (!defined('APP_ROOT')) die();
$baseUrl = rtrim((require APP_ROOT . '/app/config/config.php')['app_url'], '/');
$user = currentUser();
$notVisitedCount = max(0, (int)($stats['not_visited'] ?? 0));
$totalStudents = (int)($stats['total_students'] ?? 0);
$surveyPercent = $totalStudents > 0 ? round(((int)($stats['surveyed'] ?? 0) / $totalStudents) * 100, 1) : 0;
$notSurveyedCount = max(0, $totalStudents - (int)($stats['surveyed'] ?? 0));
$priorityStudents = $priorityStudents ?? [];
$teacherWindow = $teacherWindow ?? null;
?>
<div class="container-fluid px-3 px-md-4 py-3 dashboard-page">

    <!-- Compact Top Meta + Term Selector -->
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
        <p class="text-muted mb-0 small">ภาพรวมการติดตามและเยี่ยมบ้านผู้เรียน ภาคเรียน <?= e(currentTermName()) ?></p>
        <div class="d-flex align-items-center gap-2">
            <label for="termFilter" class="visually-hidden">เลือกภาคเรียน</label>
            <div class="term-pill-wrap">
                <i class="bi bi-calendar3 text-primary" aria-hidden="true"></i>
                <select class="form-select form-select-sm term-pill-select" id="termFilter">
                    <?php foreach ($terms as $t): ?>
                    <option value="<?= $t['id'] ?>" <?= $t['id'] == currentTermId() ? 'selected' : '' ?>>
                        ภาคเรียน <?= e($t['term_name']) ?>
                    </option>
                    <?php endforeach; ?>
                </select>
            </div>
        </div>
    </div>

    <!-- Teacher-First Welcome Hero Banner -->
    <div class="teacher-hero-banner mb-4">
        <div class="d-flex flex-column flex-lg-row justify-content-between align-items-lg-center gap-3">
            <div>
                <div class="small text-white-50 mb-1">
                    <?= e(roleLabel(currentRole())) ?> · ภาคเรียน <?= e(currentTermName()) ?>
                </div>
                <h3 class="fw-bold text-white mb-2">
                    สวัสดี <?= e($user['firstname'] ?? '') ?> —
                    <?php if ($notVisitedCount > 0): ?>
                        มีผู้เรียนรอเยี่ยม <?= number_format($notVisitedCount) ?> คน
                    <?php else: ?>
                        เยี่ยมบ้านครบทุกคนในภาคเรียนนี้แล้ว
                    <?php endif; ?>
                </h3>
                <div class="d-flex flex-wrap gap-2">
                    <?php if ($teacherWindow): ?>
                        <?php $vOpen = !empty($teacherWindow['visit']['open']); $sOpen = !empty($teacherWindow['survey']['open']); ?>
                        <span class="hero-status-pill <?= $vOpen ? 'is-open' : 'is-closed' ?>">
                            <i class="bi <?= $vOpen ? 'bi-unlock-fill' : 'bi-lock-fill' ?> me-1"></i>
                            <?= $vOpen ? 'เปิดรับเยี่ยมบ้าน' : 'ปิดรับเยี่ยมบ้านชั่วคราว' ?>
                            <?php if ($vOpen && !empty($teacherWindow['visit']['close_at'])): ?>
                                (ถึง <?= e(thaiDate($teacherWindow['visit']['close_at'], 'short')) ?>)
                            <?php endif; ?>
                        </span>
                        <span class="hero-status-pill <?= $sOpen ? 'is-open' : 'is-closed' ?>">
                            <i class="bi <?= $sOpen ? 'bi-clipboard2-check' : 'bi-lock-fill' ?> me-1"></i>
                            <?= $sOpen ? 'เปิดรับแบบสำรวจ' : 'ปิดรับแบบสำรวจ' ?>
                        </span>
                    <?php else: ?>
                        <span class="hero-status-pill is-open">
                            <i class="bi bi-check-circle-fill me-1"></i>เยี่ยมแล้ว <?= number_format($stats['visited']) ?> / <?= number_format($totalStudents) ?> คน (<?= $stats['visit_percent'] ?>%)
                        </span>
                        <span class="hero-status-pill">
                            <i class="bi bi-clipboard2-check me-1"></i>สำรวจแล้ว <?= number_format($stats['surveyed']) ?> คน (<?= $surveyPercent ?>%)
                        </span>
                    <?php endif; ?>
                </div>
            </div>
            <div class="d-flex flex-wrap gap-2 flex-shrink-0">
                <a href="<?= e(url('visits?visit_status=not_visited')) ?>" class="btn btn-light text-primary fw-semibold px-3">
                    <i class="bi bi-house-heart-fill me-1"></i>บันทึกเยี่ยมบ้าน
                </a>
                <a href="<?= e(url('map')) ?>" class="btn hero-ghost-btn px-3">
                    <i class="bi bi-geo-alt-fill me-1"></i>หาบ้านใกล้ฉัน
                </a>
            </div>
        </div>
    </div>

    <!-- Dual Progress Strip (Visit & Survey) -->
    <div class="row g-3 mb-4">
        <div class="col-12 col-md-6">
            <a href="<?= e(url('visits?visit_status=not_visited')) ?>" class="progress-strip-card">
                <div class="d-flex justify-content-between align-items-baseline gap-2 mb-2">
                    <span class="fw-semibold text-dark"><i class="bi bi-house-check-fill text-success me-2"></i>ความคืบหน้าการเยี่ยมบ้าน</span>
                    <span class="fw-bold text-primary"><?= number_format($stats['visited']) ?> / <?= number_format($totalStudents) ?> คน <span class="badge bg-success-subtle text-success rounded-pill ms-1"><?= $stats['visit_percent'] ?>%</span></span>
                </div>
                <div class="progress mb-2" style="height:8px;">
                    <div class="progress-bar bg-success" style="width:<?= min(100, (float)$stats['visit_percent']) ?>%"></div>
                </div>
                <div class="d-flex justify-content-between small text-muted">
                    <span>เหลือยังไม่เยี่ยม <?= number_format($notVisitedCount) ?> คน</span>
                    <span>เยี่ยมวันนี้ <?= number_format($stats['today_visits']) ?> รายการ</span>
                </div>
            </a>
        </div>
        <div class="col-12 col-md-6">
            <a href="<?= e(url('surveys?survey_status=not_surveyed')) ?>" class="progress-strip-card">
                <div class="d-flex justify-content-between align-items-baseline gap-2 mb-2">
                    <span class="fw-semibold text-dark"><i class="bi bi-clipboard2-check-fill text-primary me-2"></i>ความคืบหน้าสำรวจผู้เรียน</span>
                    <span class="fw-bold text-primary"><?= number_format($stats['surveyed']) ?> / <?= number_format($totalStudents) ?> คน <span class="badge bg-primary-subtle text-primary rounded-pill ms-1"><?= $surveyPercent ?>%</span></span>
                </div>
                <div class="progress mb-2" style="height:8px;">
                    <div class="progress-bar bg-primary" style="width:<?= min(100, (float)$surveyPercent) ?>%"></div>
                </div>
                <div class="d-flex justify-content-between small text-muted">
                    <span>เหลือยังไม่สำรวจ <?= number_format($notSurveyedCount) ?> คน</span>
                    <span>เสี่ยงสูง <?= number_format($stats['high_risk']) ?> · รอติดตาม <?= number_format($stats['pending_followup']) ?></span>
                </div>
            </a>
        </div>
    </div>

    <!-- Priority Queue: Actionable Learners First (Matches Mockup 01) -->
    <?php if (!empty($priorityStudents)): ?>
    <div class="dashboard-card mb-3">
        <div class="card-head">
            <div>
                <h6 class="fw-bold mb-0 d-flex align-items-center">
                    <i class="bi bi-lightning-charge-fill text-warning me-2"></i>ผู้เรียนที่ควรดำเนินการก่อน
                </h6>
                <small class="text-muted">เรียงลำดับจากกลุ่มเสี่ยงสูง ผู้ที่ยังไม่เคยเยี่ยม และยังไม่สำรวจ</small>
            </div>
            <div class="d-flex flex-wrap align-items-center gap-2">
                <div class="filter-chips" id="priorityFilterChips" role="group" aria-label="กรองรายการเร่งด่วน">
                    <button type="button" class="filter-chip active" data-priority-filter="all"><span>ทั้งหมด</span><span class="chip-cnt"><?= count($priorityStudents) ?></span></button>
                    <button type="button" class="filter-chip" data-priority-filter="unvisited"><span>ยังไม่เยี่ยม</span><span class="chip-cnt"><?= number_format($notVisitedCount) ?></span></button>
                    <button type="button" class="filter-chip" data-priority-filter="high"><span>เสี่ยงสูง</span><span class="chip-cnt"><?= number_format($stats['high_risk']) ?></span></button>
                </div>
                <a href="<?= e(url('students?visit_status=not_visited')) ?>" class="btn btn-sm btn-outline-primary rounded-pill">
                    ดูทั้งหมด <i class="bi bi-arrow-right-short"></i>
                </a>
            </div>
        </div>
        <div class="card-body-custom">
            <div class="roster-card-list" id="priorityQueueList">
                <?php foreach ($priorityStudents as $ps): ?>
                <?php
                    $psName = trim(($ps['prefix'] ?? '') . ($ps['firstname'] ?? '') . ' ' . ($ps['lastname'] ?? ''));
                    $psTel = phoneTelHref($ps['phone'] ?? '');
                    $psNav = googleMapsUrl($ps['latitude'] ?? null, $ps['longitude'] ?? null);
                    $psVisited = (int)($ps['visit_count'] ?? 0) > 0;
                    $psSurveyed = (int)($ps['survey_count'] ?? 0) > 0;
                    $psHighRisk = in_array($ps['risk_level'] ?? '', ['high', 'critical'], true);
                    $psCanVisit = canCreateVisitForCenter((int)($ps['learning_center_id'] ?? 0));
                    $psCanSurvey = canCreateSurveyForCenter((int)($ps['learning_center_id'] ?? 0));
                    $addrParts = array_filter([
                        !empty($ps['house_no']) ? 'บ้านเลขที่ ' . $ps['house_no'] : '',
                        !empty($ps['moo']) ? 'หมู่ ' . $ps['moo'] : '',
                        !empty($ps['subdistrict']) ? 'ต.' . $ps['subdistrict'] : '',
                    ]);
                ?>
                <div class="roster-card" data-priority-item data-unvisited="<?= $psVisited ? '0' : '1' ?>" data-high="<?= $psHighRisk ? '1' : '0' ?>">
                    <div class="roster-card-main">
                        <div class="avatar avatar-sm flex-shrink-0 <?= $psHighRisk ? 'bg-danger-subtle text-danger' : 'bg-primary-subtle text-primary' ?> fw-bold">
                            <?= e(avatarInitial($ps['firstname'] ?? '', $ps['prefix'] ?? '')) ?>
                        </div>
                        <div class="roster-card-info">
                            <div class="roster-card-title-row">
                                <a href="<?= e(url('students/' . (int)$ps['id'])) ?>" class="roster-card-name"><?= e($psName) ?></a>
                                <?php if ($psHighRisk): ?><span class="soft-badge soft-badge-coral">เสี่ยงสูง</span><?php endif; ?>
                                <?php if (!$psVisited): ?>
                                    <span class="soft-badge soft-badge-gray">ยังไม่เยี่ยม</span>
                                <?php else: ?>
                                    <span class="soft-badge soft-badge-sage">เยี่ยมแล้ว <?= (int)$ps['visit_count'] ?> ครั้ง</span>
                                <?php endif; ?>
                                <?php if (!$psSurveyed): ?>
                                    <span class="soft-badge soft-badge-sand">ยังไม่สำรวจ</span>
                                <?php endif; ?>
                            </div>
                            <div class="roster-card-meta">
                                <span><?= e($ps['student_code']) ?></span>
                                <span>· <?= e(educationLevelName($ps['education_level'] ?? '')) ?></span>
                                <?php if ($addrParts): ?><span>· <?= e(implode(' ', $addrParts)) ?></span><?php endif; ?>
                                <?php if ($psTel): ?><span>· <a href="<?= e($psTel) ?>" class="phone-link"><?= e(formatPhone($ps['phone'])) ?></a></span><?php endif; ?>
                            </div>
                        </div>
                    </div>
                    <div class="roster-card-actions">
                        <?php if ($psTel): ?>
                        <a href="<?= e($psTel) ?>" class="btn btn-sm btn-outline-secondary"><i class="bi bi-telephone me-1"></i>โทร</a>
                        <?php endif; ?>
                        <?php if ($psNav): ?>
                        <a href="<?= e($psNav) ?>" target="_blank" rel="noopener noreferrer" class="btn btn-sm btn-outline-secondary"><i class="bi bi-sign-turn-right-fill me-1"></i>นำทาง</a>
                        <?php endif; ?>
                        <?php if (!$psSurveyed && $psCanSurvey): ?>
                        <a href="<?= e(url('surveys/' . (int)$ps['id'] . '?term_id=' . (int)currentTermId())) ?>" class="btn btn-sm btn-outline-primary"><i class="bi bi-clipboard2-check me-1"></i>สำรวจ</a>
                        <?php endif; ?>
                        <?php if ($psCanVisit): ?>
                        <a href="<?= e(url('visits/create/' . (int)$ps['id'])) ?>" class="btn btn-sm btn-primary"><i class="bi bi-house-heart-fill me-1"></i><?= $psVisited ? 'เยี่ยมเพิ่ม' : 'เยี่ยมบ้าน' ?></a>
                        <?php endif; ?>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
    </div>
    <?php endif; ?>

    <!-- Compact Pending Follow-ups Banner (only when tasks exist or compact link) -->
    <a href="<?= $baseUrl ?>/followups" class="roster-card text-decoration-none mb-3">
        <div class="roster-card-main">
            <div class="avatar avatar-sm bg-warning-subtle text-warning flex-shrink-0"><i class="bi bi-check2-square"></i></div>
            <div class="roster-card-info">
                <div class="roster-card-name">งานติดตามช่วยเหลือที่รอดำเนินการ (<span id="statFollowup"><?= number_format($stats['pending_followup']) ?></span> รายการ)</div>
                <div class="roster-card-meta">
                    <?php if (!empty($pendingFollowups)): ?>
                        <span>ล่าสุด: <?= e(truncate($pendingFollowups[0]['title'], 45)) ?> — <?= e($pendingFollowups[0]['s_prefix'] . $pendingFollowups[0]['s_firstname'] . ' ' . $pendingFollowups[0]['s_lastname']) ?></span>
                    <?php else: ?>
                        <span>ไม่มีงานติดตามค้างอยู่ · คลิกเพื่อดูหรือเพิ่มรายการติดตาม</span>
                    <?php endif; ?>
                </div>
            </div>
        </div>
        <span class="btn btn-sm btn-outline-secondary rounded-pill px-3">ดูทั้งหมด <i class="bi bi-chevron-right ms-1"></i></span>
    </a>

    <!-- Clean Collapsible Analytics, Charts & History (keeps default home uncluttered like Mockup 01) -->
    <details class="dash-details mb-4" <?= !isTeacher() ? 'open' : '' ?>>
        <summary>
            <span><i class="bi bi-bar-chart-line text-primary me-2"></i>สถิติภาพรวม กราฟ <?= !empty($centerProgress) ? 'ความคืบหน้าราย ศกร. ' : '' ?>และการเยี่ยมบ้านล่าสุด</span>
            <i class="bi bi-chevron-down dash-chevron text-muted"></i>
        </summary>
        <div class="pt-3 mt-3 border-top">
            <!-- Compact 6-KPI Drill-down Strip -->
            <div class="grad-kpi-grid mb-4">
                <a href="<?= e(url('students')) ?>" class="grad-kpi-card text-decoration-none">
                    <div class="grad-kpi-label">ผู้เรียนทั้งหมด</div>
                    <div class="grad-kpi-val text-primary" id="statTotal"><?= number_format($stats['total_students']) ?></div>
                </a>
                <a href="<?= e(url('students?visit_status=visited')) ?>" class="grad-kpi-card is-sage text-decoration-none">
                    <div class="grad-kpi-label">เยี่ยมแล้ว (<?= $stats['visit_percent'] ?>%)</div>
                    <div class="grad-kpi-val" id="statVisited"><?= number_format($stats['visited']) ?></div>
                </a>
                <a href="<?= e(url('surveys?survey_status=surveyed')) ?>" class="grad-kpi-card text-decoration-none">
                    <div class="grad-kpi-label">สำรวจแล้ว</div>
                    <div class="grad-kpi-val text-primary" id="statSurveyed"><?= number_format($stats['surveyed']) ?></div>
                </a>
                <a href="<?= e(url('students?risk_level=high_any')) ?>" class="grad-kpi-card is-coral text-decoration-none">
                    <div class="grad-kpi-label">เสี่ยงสูง</div>
                    <div class="grad-kpi-val" id="statRisk"><?= number_format($stats['high_risk']) ?></div>
                </a>
                <a href="<?= e(url('followups')) ?>" class="grad-kpi-card is-sand text-decoration-none">
                    <div class="grad-kpi-label">ต้องติดตาม</div>
                    <div class="grad-kpi-val"><?= number_format($stats['pending_followup']) ?></div>
                </a>
                <a href="<?= e(url('visits/history')) ?>" class="grad-kpi-card text-decoration-none">
                    <div class="grad-kpi-label">เยี่ยมวันนี้</div>
                    <div class="grad-kpi-val text-primary" id="statToday"><?= number_format($stats['today_visits']) ?></div>
                </a>
            </div>

            <!-- Charts Row -->
            <div class="row g-3 mb-4">
                <div class="col-lg-4">
                    <div class="dashboard-card">
                        <div class="card-head"><h6 class="fw-semibold mb-0">สถานะการเยี่ยมบ้าน</h6></div>
                        <div class="card-body-custom chart-container"><canvas id="visitStatusChart" height="210"></canvas></div>
                    </div>
                </div>
                <div class="col-lg-4">
                    <div class="dashboard-card">
                        <div class="card-head"><h6 class="fw-semibold mb-0">ผู้เรียนตามระดับ</h6></div>
                        <div class="card-body-custom chart-container"><canvas id="levelChart" height="210"></canvas></div>
                    </div>
                </div>
                <div class="col-lg-4">
                    <div class="dashboard-card">
                        <div class="card-head"><h6 class="fw-semibold mb-0">ระดับความเสี่ยง</h6></div>
                        <div class="card-body-custom chart-container"><canvas id="riskChart" height="210"></canvas></div>
                    </div>
                </div>
            </div>

            <!-- Per-Center Progress (Admins & Executives) -->
            <?php if (!empty($centerProgress)): ?>
            <div class="mb-4">
                <div class="d-flex justify-content-between align-items-center mb-2">
                    <h6 class="fw-bold mb-0"><i class="bi bi-building-check text-primary me-2"></i>ความคืบหน้าแยกตาม ศกร.ตำบล</h6>
                    <a href="<?= e(url('reports')) ?>" class="btn btn-sm btn-outline-primary rounded-pill">ดูรายงานสรุป <i class="bi bi-arrow-right-short"></i></a>
                </div>
                <div class="center-progress-grid">
                    <?php foreach ($centerProgress as $cp): ?>
                    <a href="<?= e(url('students?center_id=' . (int)$cp['id'] . '&visit_status=not_visited')) ?>" class="center-progress-item" title="คลิกเพื่อดูผู้เรียนที่ยังไม่เยี่ยมในกลุ่มนี้">
                        <div class="d-flex justify-content-between align-items-baseline gap-2 mb-1">
                            <span class="center-progress-name"><?= e($cp['center_name']) ?></span>
                            <span class="center-progress-pct"><?= $cp['percent'] ?>%</span>
                        </div>
                        <div class="progress mb-1" style="height:6px;">
                            <div class="progress-bar bg-success" style="width:<?= min(100, (float)$cp['percent']) ?>%"></div>
                        </div>
                        <div class="d-flex justify-content-between small text-muted">
                            <span>เยี่ยมแล้ว <?= number_format($cp['visited']) ?>/<?= number_format($cp['total_students']) ?></span>
                            <span>สำรวจ <?= number_format($cp['surveyed']) ?></span>
                        </div>
                    </a>
                    <?php endforeach; ?>
                </div>
            </div>
            <?php endif; ?>

            <!-- Recent Visits (Clean Floating List) -->
            <div>
                <div class="d-flex justify-content-between align-items-center mb-2">
                    <h6 class="fw-bold mb-0"><i class="bi bi-house-heart text-success me-2"></i>การเยี่ยมบ้านล่าสุด</h6>
                    <a href="<?= $baseUrl ?>/visits/history" class="btn btn-sm btn-outline-secondary rounded-pill">ดูทั้งหมด <i class="bi bi-arrow-right-short"></i></a>
                </div>
                <?php if (empty($recentVisits)): ?>
                <div class="text-center text-muted small py-3">ยังไม่มีบันทึกการเยี่ยมบ้านในภาคเรียนนี้</div>
                <?php else: ?>
                <div class="roster-card-list">
                    <?php foreach ($recentVisits as $visit): ?>
                    <div class="roster-card is-muted">
                        <div class="roster-card-main">
                            <div class="avatar avatar-sm bg-success-subtle text-success fw-bold flex-shrink-0">
                                <?= e(avatarInitial($visit['s_firstname'] ?? '', $visit['s_prefix'] ?? '')) ?>
                            </div>
                            <div class="roster-card-info">
                                <div class="roster-card-title-row">
                                    <a href="<?= e(url('visits/' . (int)$visit['id'])) ?>" class="roster-card-name"><?= e($visit['s_prefix'] . $visit['s_firstname'] . ' ' . $visit['s_lastname']) ?></a>
                                    <?= riskBadge($visit['risk_level']) ?>
                                    <?php if ($visit['followup_required']): ?><span class="soft-badge soft-badge-sand">ต้องติดตาม</span><?php endif; ?>
                                </div>
                                <div class="roster-card-meta">
                                    <span><?= thaiDate($visit['visit_date'], 'short') ?></span>
                                    <span>· <?= e($visit['group_teacher_name'] ?: 'ยังไม่ระบุครูประจำกลุ่ม') ?></span>
                                </div>
                            </div>
                        </div>
                        <div class="roster-card-actions">
                            <a href="<?= e(url('visits/' . (int)$visit['id'])) ?>" class="btn btn-sm btn-outline-secondary"><i class="bi bi-eye me-1"></i>ดูบันทึก</a>
                            <a href="<?= e(url('visits/' . (int)$visit['id'] . '/pdf')) ?>" target="_blank" rel="noopener" class="btn btn-sm btn-outline-secondary"><i class="bi bi-printer me-1"></i>PDF</a>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
                <?php endif; ?>
            </div>
        </div>
    </details>
</div>

<!-- Dashboard Charts Script -->
<script>
document.addEventListener('DOMContentLoaded', function() {
    const theme = getComputedStyle(document.documentElement);
    const chartColor = token => theme.getPropertyValue(token).trim();
    const chartText = chartColor('--text-body');
    const chartPlugins = {
        legend: { position: 'bottom', labels: { color: chartText, padding: 16, usePointStyle: true, font: { family: 'Sarabun' } } },
        tooltip: {
            backgroundColor: chartColor('--palette-ink'),
            titleColor: chartColor('--on-primary'),
            bodyColor: chartColor('--on-primary'),
            titleFont: { family: 'Sarabun' },
            bodyFont: { family: 'Sarabun' }
        }
    };
    // Visit Status Chart (Doughnut)
    const visitCtx = document.getElementById('visitStatusChart');
    if (visitCtx) {
        new Chart(visitCtx, {
            type: 'doughnut',
            data: {
                labels: ['เยี่ยมแล้ว', 'ยังไม่เยี่ยม'],
                datasets: [{
                    data: [<?= $stats['visited'] ?>, <?= $stats['not_visited'] ?>],
                    backgroundColor: ['--success-color', '--secondary-color'].map(chartColor),
                    borderColor: chartColor('--surface'),
                    borderWidth: 2,
                    cutout: '72%'
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: chartPlugins
            }
        });
    }

    // Education Level Chart (Bar)
    const levelCtx = document.getElementById('levelChart');
    if (levelCtx) {
        new Chart(levelCtx, {
            type: 'bar',
            data: {
                labels: ['ประถม', 'ม.ต้น', 'ม.ปลาย'],
                datasets: [{
                    label: 'จำนวนผู้เรียน',
                    data: [
                        <?= (int)($stats['education_levels']['primary'] ?? 0) ?>,
                        <?= (int)($stats['education_levels']['lower_secondary'] ?? 0) ?>,
                        <?= (int)($stats['education_levels']['upper_secondary'] ?? 0) ?>
                    ],
                    backgroundColor: ['--palette-navy', '--palette-sage', '--palette-sand'].map(chartColor),
                    borderColor: ['--palette-navy', '--bs-success-text-emphasis', '--bs-warning-text-emphasis'].map(chartColor),
                    borderWidth: 1,
                    borderRadius: 8,
                    barThickness: 40
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: { ...chartPlugins, legend: { display: false } },
                scales: {
                    y: { beginAtZero: true, ticks: { color: chartText, precision: 0, font: { family: 'Sarabun' } }, grid: { color: chartColor('--border') } },
                    x: { ticks: { color: chartText, font: { family: 'Sarabun' } }, grid: { display: false } }
                }
            }
        });
    }

    // Risk Level Chart (Doughnut)
    const riskCtx = document.getElementById('riskChart');
    if (riskCtx) {
        new Chart(riskCtx, {
            type: 'doughnut',
            data: {
                labels: ['เสี่ยงต่ำ', 'เสี่ยงปานกลาง', 'เสี่ยงสูง', 'เสี่ยงสูงมาก'],
                datasets: [{
                    data: [
                        <?= (int)($stats['risk_distribution']['low'] ?? 0) ?>,
                        <?= (int)($stats['risk_distribution']['medium'] ?? 0) ?>,
                        <?= (int)($stats['risk_distribution']['high'] ?? 0) ?>,
                        <?= (int)($stats['risk_distribution']['critical'] ?? 0) ?>
                    ],
                    backgroundColor: ['--risk-low', '--risk-medium', '--risk-high', '--risk-critical'].map(chartColor),
                    borderColor: chartColor('--surface'),
                    borderWidth: 2,
                    cutout: '72%'
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: chartPlugins
            }
        });
    }
});
</script>
