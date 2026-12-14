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

    <!-- Dashboard Header -->
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-3">
        <div>
            <h2 class="fw-bold mb-1 d-none d-md-block">
                <i class="bi bi-grid-1x2-fill text-primary me-2"></i>แดชบอร์ด
            </h2>
            <p class="text-muted mb-0 small">ภาพรวมการติดตามและเยี่ยมบ้านผู้เรียน ภาคเรียน <?= e(currentTermName()) ?></p>
        </div>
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

    <!-- Priority Queue: Actionable Learners First -->
    <?php if (!empty($priorityStudents)): ?>
    <div class="dashboard-card mb-4">
        <div class="card-head">
            <div>
                <h6 class="fw-bold mb-0 d-flex align-items-center">
                    <i class="bi bi-lightning-charge-fill text-warning me-2"></i>ผู้เรียนที่ควรดำเนินการก่อน
                </h6>
                <small class="text-muted">เรียงลำดับจากกลุ่มเสี่ยงสูง ผู้ที่ยังไม่เคยเยี่ยม และยังไม่สำรวจ</small>
            </div>
            <a href="<?= e(url('students?visit_status=not_visited')) ?>" class="btn btn-sm btn-outline-primary rounded-pill">
                ดูทั้งหมด <i class="bi bi-arrow-right-short"></i>
            </a>
        </div>
        <div class="card-body-custom">
            <div class="priority-list">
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
                <div class="priority-row">
                    <div class="d-flex align-items-center gap-3 min-w-0">
                        <div class="avatar avatar-sm flex-shrink-0 <?= $psHighRisk ? 'bg-danger-subtle text-danger' : 'bg-primary-subtle text-primary' ?> fw-bold">
                            <?= e(avatarInitial($ps['firstname'] ?? '', $ps['prefix'] ?? '')) ?>
                        </div>
                        <div class="min-w-0">
                            <div class="d-flex flex-wrap align-items-center gap-1">
                                <a href="<?= e(url('students/' . (int)$ps['id'])) ?>" class="fw-semibold text-dark text-decoration-none"><?= e($psName) ?></a>
                                <?php if ($psHighRisk): ?><?= riskBadge($ps['risk_level']) ?><?php endif; ?>
                                <?php if (!$psVisited): ?>
                                    <span class="badge rounded-pill bg-secondary-subtle text-secondary">ยังไม่เยี่ยม</span>
                                <?php else: ?>
                                    <span class="badge rounded-pill bg-success-subtle text-success">เยี่ยมแล้ว <?= (int)$ps['visit_count'] ?> ครั้ง</span>
                                <?php endif; ?>
                                <?php if (!$psSurveyed): ?>
                                    <span class="badge rounded-pill bg-warning-subtle text-warning">ยังไม่สำรวจ</span>
                                <?php endif; ?>
                            </div>
                            <div class="small text-muted text-truncate">
                                <?= e($ps['student_code']) ?> · <?= e(educationLevelName($ps['education_level'] ?? '')) ?>
                                <?php if ($addrParts): ?> · <?= e(implode(' ', $addrParts)) ?><?php endif; ?>
                            </div>
                        </div>
                    </div>
                    <div class="priority-actions">
                        <?php if ($psTel): ?>
                        <a href="<?= e($psTel) ?>" class="btn btn-sm btn-outline-secondary" title="โทรหาผู้เรียน">
                            <i class="bi bi-telephone me-1"></i>โทร
                        </a>
                        <?php endif; ?>
                        <?php if ($psNav): ?>
                        <a href="<?= e($psNav) ?>" target="_blank" rel="noopener noreferrer" class="btn btn-sm btn-outline-secondary" title="นำทาง Google Maps">
                            <i class="bi bi-sign-turn-right-fill me-1"></i>นำทาง
                        </a>
                        <?php endif; ?>
                        <?php if (!$psSurveyed && $psCanSurvey): ?>
                        <a href="<?= e(url('surveys/' . (int)$ps['id'] . '?term_id=' . (int)currentTermId())) ?>" class="btn btn-sm btn-outline-primary">
                            <i class="bi bi-clipboard2-check me-1"></i>สำรวจ
                        </a>
                        <?php endif; ?>
                        <?php if ($psCanVisit): ?>
                        <a href="<?= e(url('visits/create/' . (int)$ps['id'])) ?>" class="btn btn-sm btn-primary">
                            <i class="bi bi-house-heart-fill me-1"></i><?= $psVisited ? 'เยี่ยมเพิ่ม' : 'เยี่ยมบ้าน' ?>
                        </a>
                        <?php endif; ?>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
    </div>
    <?php endif; ?>

    <!-- Stat Cards (Interactive Drill-down) -->
    <div class="dashboard-metrics mb-4">
        <div class="metric-cell">
            <a href="<?= e(url('students')) ?>" class="stat-card stat-card-link stat-card-primary">
                <div class="stat-icon"><i class="bi bi-people-fill"></i></div>
                <div class="stat-value" id="statTotal"><?= number_format($stats['total_students']) ?></div>
                <div class="stat-label">ผู้เรียนทั้งหมด</div>
            </a>
        </div>
        <div class="metric-cell">
            <a href="<?= e(url('students?visit_status=visited')) ?>" class="stat-card stat-card-link stat-card-success">
                <div class="stat-icon"><i class="bi bi-check-circle-fill"></i></div>
                <div class="stat-value" id="statVisited"><?= number_format($stats['visited']) ?></div>
                <div class="stat-label">เยี่ยมแล้ว</div>
                <div class="stat-progress">
                    <div class="progress" style="height:5px;">
                        <div class="progress-bar bg-success" style="width:<?= $stats['visit_percent'] ?>%"></div>
                    </div>
                    <small class="text-muted fw-semibold"><?= $stats['visit_percent'] ?>%</small>
                </div>
            </a>
        </div>
        <div class="metric-cell">
            <a href="<?= e(url('surveys?survey_status=surveyed')) ?>" class="stat-card stat-card-link stat-card-primary">
                <div class="stat-icon"><i class="bi bi-clipboard2-check"></i></div>
                <div class="stat-value" id="statSurveyed"><?= number_format($stats['surveyed']) ?></div>
                <div class="stat-label">สำรวจแล้ว</div>
            </a>
        </div>
        <div class="metric-cell">
            <a href="<?= e(url('students?risk_level=high')) ?>" class="stat-card stat-card-link stat-card-danger">
                <div class="stat-icon"><i class="bi bi-exclamation-triangle-fill"></i></div>
                <div class="stat-value" id="statRisk"><?= number_format($stats['high_risk']) ?></div>
                <div class="stat-label">เสี่ยงสูง</div>
            </a>
        </div>
        <div class="metric-cell">
            <a href="<?= e(url('followups')) ?>" class="stat-card stat-card-link stat-card-warning">
                <div class="stat-icon"><i class="bi bi-clipboard2-check"></i></div>
                <div class="stat-value" id="statFollowup"><?= number_format($stats['pending_followup']) ?></div>
                <div class="stat-label">ต้องติดตาม</div>
            </a>
        </div>
        <div class="metric-cell">
            <a href="<?= e(url('visits/history')) ?>" class="stat-card stat-card-link stat-card-info">
                <div class="stat-icon"><i class="bi bi-calendar-event"></i></div>
                <div class="stat-value" id="statToday"><?= number_format($stats['today_visits']) ?></div>
                <div class="stat-label">เยี่ยมวันนี้</div>
            </a>
        </div>
    </div>

    <!-- Quick Actions - Mobile -->
    <div class="d-lg-none mb-4">
        <h6 class="fw-semibold mb-3"><i class="bi bi-lightning-fill text-warning me-1"></i>เมนูลัด</h6>
        <div class="row g-2">
            <div class="col-3">
                <a href="<?= $baseUrl ?>/students" class="quick-action-card">
                    <i class="bi bi-people-fill text-primary"></i>
                    <small>ผู้เรียน</small>
                </a>
            </div>
            <div class="col-3">
                <a href="<?= $baseUrl ?>/visits" class="quick-action-card">
                    <i class="bi bi-house-heart-fill text-success"></i>
                    <small>เยี่ยมบ้าน</small>
                </a>
            </div>
            <div class="col-3">
                <a href="<?= $baseUrl ?>/map" class="quick-action-card">
                    <i class="bi bi-geo-alt-fill text-danger"></i>
                    <small>แผนที่</small>
                </a>
            </div>
            <div class="col-3">
                <a href="<?= $baseUrl ?>/followups" class="quick-action-card">
                    <i class="bi bi-clipboard2-check text-warning"></i>
                    <small>ติดตาม</small>
                </a>
            </div>
        </div>
    </div>

    <div class="row g-3 mb-4">
        <!-- Home Visit Action Card -->
        <div class="col-lg-6">
            <div class="dashboard-card">
                <div class="card-head">
                    <h6 class="fw-semibold mb-0 d-flex align-items-center">
                        <i class="bi bi-house-heart-fill me-2 text-primary"></i>บันทึกเยี่ยมบ้านผู้เรียน
                    </h6>
                </div>
                <div class="card-body-custom d-flex flex-column justify-content-between">
                    <p class="text-muted mb-3">เลือกผู้เรียนประจำกลุ่ม แล้วบันทึกผลการเยี่ยมได้ทันที</p>
                    <div class="d-flex flex-wrap align-items-center gap-2 pt-1">
                        <a class="btn btn-primary" href="<?= e(url('visits')) ?>">
                            <i class="bi bi-person-lines-fill"></i>
                            <span>เปิดรายชื่อเพื่อบันทึกเยี่ยมบ้าน</span>
                            <i class="bi bi-arrow-right-short fs-5"></i>
                        </a>
                        <a class="btn btn-outline-primary" href="<?= e(url('visits/history')) ?>">
                            <i class="bi bi-clock-history"></i>
                            <span>ดูประวัติการเยี่ยม</span>
                        </a>
                    </div>
                </div>
            </div>
        </div>

        <!-- Pending Follow-ups -->
        <div class="col-lg-6">
            <div class="dashboard-card">
                <div class="card-head">
                    <h6 class="fw-semibold mb-0 d-flex align-items-center">
                        <i class="bi bi-clipboard2-check me-2 text-warning"></i>งานติดตามที่รอดำเนินการ
                    </h6>
                    <a href="<?= $baseUrl ?>/followups" class="btn btn-sm btn-outline-warning rounded-pill">
                        <span>ดูทั้งหมด</span><i class="bi bi-arrow-right-short"></i>
                    </a>
                </div>
                <div class="card-body-custom">
                    <?php if (empty($pendingFollowups)): ?>
                    <div class="empty-state py-4 text-center">
                        <div class="empty-state-icon bg-warning-subtle text-warning">
                            <i class="bi bi-clipboard2-check fs-4"></i>
                        </div>
                        <p class="text-muted mt-1 mb-0">ไม่มีงานติดตามที่รอดำเนินการ</p>
                    </div>
                    <?php else: ?>
                    <div class="followup-list">
                        <?php foreach ($pendingFollowups as $fu): ?>
                        <div class="followup-item">
                            <div class="followup-priority">
                                <?= priorityBadge($fu['priority']) ?>
                            </div>
                            <div class="followup-info">
                                <span class="fw-medium"><?= e(truncate($fu['title'], 40)) ?></span>
                                <small class="text-muted d-block">
                                    <?= e($fu['s_prefix'] . $fu['s_firstname'] . ' ' . $fu['s_lastname']) ?>
                                    <?php if ($fu['due_date']): ?>
                                    · ครบกำหนด <?= thaiDate($fu['due_date'], 'short') ?>
                                    <?php
                                    if (strtotime($fu['due_date']) < strtotime('today')):
                                        echo ' <span class="text-danger fw-bold">(เกินกำหนด)</span>';
                                    endif;
                                    ?>
                                    <?php endif; ?>
                                </small>
                            </div>
                            <div>
                                <?= statusBadge($fu['status'], 'followup') ?>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

    <!-- Charts Row -->
    <div class="row g-3 mb-4">
        <div class="col-lg-4">
            <div class="dashboard-card">
                <div class="card-head">
                    <h6 class="fw-semibold mb-0">สถานะการเยี่ยมบ้าน</h6>
                </div>
                <div class="card-body-custom chart-container">
                    <canvas id="visitStatusChart" height="220"></canvas>
                </div>
            </div>
        </div>
        <div class="col-lg-4">
            <div class="dashboard-card">
                <div class="card-head">
                    <h6 class="fw-semibold mb-0">ผู้เรียนตามระดับ</h6>
                </div>
                <div class="card-body-custom chart-container">
                    <canvas id="levelChart" height="220"></canvas>
                </div>
            </div>
        </div>
        <div class="col-lg-4">
            <div class="dashboard-card">
                <div class="card-head">
                    <h6 class="fw-semibold mb-0">ระดับความเสี่ยง</h6>
                </div>
                <div class="card-body-custom chart-container">
                    <canvas id="riskChart" height="220"></canvas>
                </div>
            </div>
        </div>
    </div>

    <!-- Per-Center Progress (Admins & Executives) -->
    <?php if (!empty($centerProgress)): ?>
    <div class="dashboard-card mb-4">
        <div class="card-head">
            <h6 class="fw-semibold mb-0 d-flex align-items-center">
                <i class="bi bi-building-check me-2 text-primary"></i>ความคืบหน้าการเยี่ยมบ้านแยกตาม ศกร.ตำบล
            </h6>
            <a href="<?= e(url('reports')) ?>" class="btn btn-sm btn-outline-primary rounded-pill">
                <span>ดูรายงานสรุป</span><i class="bi bi-arrow-right-short"></i>
            </a>
        </div>
        <div class="card-body-custom">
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
                        <span>เยี่ยมแล้ว <?= number_format($cp['visited']) ?>/<?= number_format($cp['total_students']) ?> คน</span>
                        <span>สำรวจ <?= number_format($cp['surveyed']) ?></span>
                    </div>
                </a>
                <?php endforeach; ?>
            </div>
        </div>
    </div>
    <?php endif; ?>

    <!-- Recent Visits -->
    <div class="dashboard-card mb-4">
        <div class="card-head">
            <h6 class="fw-semibold mb-0 d-flex align-items-center">
                <i class="bi bi-house-heart me-2 text-success"></i>การเยี่ยมบ้านล่าสุด
            </h6>
            <a href="<?= $baseUrl ?>/visits/history" class="btn btn-sm btn-outline-success rounded-pill">
                <span>ดูทั้งหมด</span><i class="bi bi-arrow-right-short"></i>
            </a>
        </div>
        <div class="card-body-custom">
            <?php if (empty($recentVisits)): ?>
            <div class="empty-state py-4 text-center">
                <div class="empty-state-icon bg-success-subtle text-success">
                    <i class="bi bi-house-heart fs-4"></i>
                </div>
                <p class="text-muted mt-1 mb-2">ยังไม่มีการเยี่ยมบ้าน</p>
                <?php if (hasRole('teacher', 'admin', 'super_admin')): ?>
                <a href="<?= $baseUrl ?>/visits" class="btn btn-sm btn-primary rounded-pill mt-1">
                    <i class="bi bi-plus-circle me-1"></i><span>บันทึกเยี่ยมบ้าน</span>
                </a>
                <?php endif; ?>
            </div>
            <?php else: ?>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0 recent-visits-table">
                    <thead>
                        <tr>
                            <th>ผู้เรียน</th>
                            <th class="d-none d-md-table-cell">วันที่เยี่ยม</th>
                            <th class="d-none d-md-table-cell">ครูผู้เยี่ยม</th>
                            <th>ความเสี่ยง</th>
                            <th class="d-none d-md-table-cell">ติดตาม</th>
                            <th class="text-end">รายละเอียด</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($recentVisits as $visit): ?>
                        <tr class="clickable-row" data-row-href="<?= e(url('visits/' . (int)$visit['id'])) ?>">
                            <td>
                                <a href="<?= e(url('visits/' . (int)$visit['id'])) ?>" class="d-flex align-items-center text-decoration-none text-reset">
                                    <div class="avatar-sm me-2 flex-shrink-0">
                                        <?php if ($visit['profile_image']): ?>
                                        <img src="<?= $baseUrl ?>/public/uploads/<?= e($visit['profile_image']) ?>" alt="">
                                        <?php else: ?>
                                        <?= e(avatarInitial($visit['s_firstname'] ?? '', $visit['s_prefix'] ?? '')) ?>
                                        <?php endif; ?>
                                    </div>
                                    <div>
                                        <span class="fw-semibold text-dark"><?= e($visit['s_prefix'] . $visit['s_firstname'] . ' ' . $visit['s_lastname']) ?></span>
                                        <small class="d-block d-md-none text-muted"><?= thaiDate($visit['visit_date'], 'short') ?></small>
                                    </div>
                                </a>
                            </td>
                            <td class="d-none d-md-table-cell"><?= thaiDate($visit['visit_date'], 'short') ?></td>
                            <td class="d-none d-md-table-cell"><?= e($visit['group_teacher_name'] ?: 'ยังไม่ระบุครูประจำกลุ่ม') ?></td>
                            <td><?= riskBadge($visit['risk_level']) ?></td>
                            <td class="d-none d-md-table-cell">
                                <?php if ($visit['followup_required']): ?>
                                <span class="badge bg-warning text-dark rounded-pill">ต้องติดตาม</span>
                                <?php else: ?>
                                <span class="text-muted">-</span>
                                <?php endif; ?>
                            </td>
                            <td class="text-end">
                                <a href="<?= e(url('visits/' . (int)$visit['id'])) ?>" class="btn btn-sm btn-outline-secondary rounded-pill px-3" aria-label="ดูรายละเอียดการเยี่ยมบ้าน">
                                    ดูบันทึก <i class="bi bi-chevron-right ms-1"></i>
                                </a>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <?php endif; ?>
        </div>
    </div>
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
