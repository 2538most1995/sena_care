<?php
if (!defined('APP_ROOT')) die();
$baseUrl = rtrim((require APP_ROOT . '/app/config/config.php')['app_url'], '/');
$apiOnly = !empty((require APP_ROOT . '/app/config/config.php')['students_api_only']);
$students = $studentsData['data'] ?? [];
$total = $studentsData['total'] ?? 0;
$page = $studentsData['page'] ?? 1;
$totalPages = $studentsData['total_pages'] ?? 1;
$summary = $rosterSummary ?? [
    'total' => $total, 'visited' => 0, 'not_visited' => 0, 'high_risk' => 0, 'missing_gps' => 0
];

$chipBase = array_filter([
    'search'    => $filters['search'] ?? '',
    'level'     => $filters['level'] ?? '',
    'center_id' => $filters['center_id'] ?? '',
    'term_id'   => $filters['term_id'] ?? '',
], static fn($v) => $v !== '' && $v !== null);

$chipUrl = static function (array $overrides) use ($baseUrl, $chipBase): string {
    $q = array_merge($chipBase, $overrides);
    $q = array_filter($q, static fn($v) => $v !== '' && $v !== null);
    return $baseUrl . '/students' . ($q ? '?' . http_build_query($q) : '');
};

$isAllChip = empty($filters['visit_status']) && empty($filters['risk_level']) && empty($filters['gps_status']);
$isNotVisitedChip = ($filters['visit_status'] ?? '') === 'not_visited';
$isVisitedChip = ($filters['visit_status'] ?? '') === 'visited';
$isHighRiskChip = in_array($filters['risk_level'] ?? '', ['high', 'critical', 'high_any'], true);
$isMissingGpsChip = ($filters['gps_status'] ?? '') === 'missing';
$hasAnyFilter = !empty($filters['search']) || !empty($filters['level']) || !empty($filters['center_id']) || !$isAllChip;
?>
<div class="container-fluid px-3 px-md-4 py-3">

    <form method="GET" action="<?= $baseUrl ?>/students" id="studentFilterForm">
        <?php if (!empty($filters['visit_status'])): ?><input type="hidden" name="visit_status" value="<?= e($filters['visit_status']) ?>"><?php endif; ?>
        <?php if (!empty($filters['risk_level'])): ?><input type="hidden" name="risk_level" value="<?= e($filters['risk_level']) ?>"><?php endif; ?>
        <?php if (!empty($filters['gps_status'])): ?><input type="hidden" name="gps_status" value="<?= e($filters['gps_status']) ?>"><?php endif; ?>

        <!-- Compact Header + Inline Search (Matches Mockup 02) -->
        <div class="page-head-row">
            <div>
                <h4 class="fw-bold mb-1"><?= isTeacher() ? 'ผู้เรียนในความดูแลของฉัน' : 'รายชื่อผู้เรียน' ?></h4>
                <p class="text-muted small mb-0">ภาคเรียน <?= e(currentTermName()) ?> · แสดง <?= number_format($total) ?> คน<?= $apiOnly ? ' · ซิงก์จาก SDL_school' : '' ?></p>
            </div>
            <div class="d-flex flex-wrap align-items-center gap-2 flex-grow-1 flex-md-grow-0 justify-content-md-end">
                <div class="inline-search-box">
                    <i class="bi bi-search" aria-hidden="true"></i>
                    <input type="search" name="search" class="form-control" placeholder="พิมพ์ชื่อ, ชื่อเล่น หรือรหัสนักศึกษา..." value="<?= e($filters['search'] ?? '') ?>" aria-label="ค้นหาผู้เรียน">
                </div>
                <?php if (!$apiOnly && hasRole('super_admin', 'admin', 'teacher')): ?>
                <a href="<?= $baseUrl ?>/students/create" class="btn btn-primary btn-sm rounded-pill px-3"><i class="bi bi-person-plus-fill me-1"></i>เพิ่ม</a>
                <?php endif; ?>
                <?php if ($apiOnly && hasRole('super_admin')): ?>
                <a href="<?= $baseUrl ?>/integrations/sdl" class="btn btn-outline-primary btn-sm rounded-pill px-3"><i class="bi bi-arrow-repeat me-1"></i>ซิงก์ SDL</a>
                <?php endif; ?>
            </div>
        </div>

        <!-- Single-Row Filter Chips + Compact Pill Selects (Zero bulky filter card) -->
        <div class="toolbar-row">
            <div class="filter-chips" role="navigation" aria-label="ตัวกรองด่วนผู้เรียน">
                <a href="<?= e($chipUrl([])) ?>" class="filter-chip <?= $isAllChip ? 'active' : '' ?>">
                    <span>ทั้งหมด</span><span class="chip-cnt"><?= number_format($summary['total']) ?></span>
                </a>
                <a href="<?= e($chipUrl(['visit_status' => 'not_visited'])) ?>" class="filter-chip <?= $isNotVisitedChip ? 'active' : '' ?>">
                    <span>ยังไม่เยี่ยม</span><span class="chip-cnt"><?= number_format($summary['not_visited']) ?></span>
                </a>
                <a href="<?= e($chipUrl(['visit_status' => 'visited'])) ?>" class="filter-chip <?= $isVisitedChip ? 'active' : '' ?>">
                    <span>เยี่ยมแล้ว</span><span class="chip-cnt"><?= number_format($summary['visited']) ?></span>
                </a>
                <a href="<?= e($chipUrl(['risk_level' => 'high_any'])) ?>" class="filter-chip <?= $isHighRiskChip ? 'active' : '' ?>">
                    <i class="bi bi-exclamation-triangle-fill text-danger"></i><span>เสี่ยงสูง</span><span class="chip-cnt"><?= number_format($summary['high_risk']) ?></span>
                </a>
                <a href="<?= e($chipUrl(['gps_status' => 'missing'])) ?>" class="filter-chip <?= $isMissingGpsChip ? 'active' : '' ?>">
                    <i class="bi bi-geo-alt text-warning"></i><span>ยังไม่ปักหมุด GPS</span><span class="chip-cnt"><?= number_format($summary['missing_gps']) ?></span>
                </a>
            </div>

            <div class="toolbar-controls">
                <select name="level" class="form-select toolbar-select" data-auto-submit aria-label="ระดับการศึกษา">
                    <option value="">ระดับชั้น: ทุกระดับ</option>
                    <option value="primary" <?= ($filters['level'] ?? '') === 'primary' ? 'selected' : '' ?>>ประถมศึกษา</option>
                    <option value="lower_secondary" <?= ($filters['level'] ?? '') === 'lower_secondary' ? 'selected' : '' ?>>มัธยมศึกษาตอนต้น</option>
                    <option value="upper_secondary" <?= ($filters['level'] ?? '') === 'upper_secondary' ? 'selected' : '' ?>>มัธยมศึกษาตอนปลาย</option>
                </select>
                <?php if (!isTeacher() || count($centers) > 1): ?>
                <select name="center_id" class="form-select toolbar-select" data-auto-submit aria-label="ศกร.ตำบล">
                    <option value="">ศกร.: ทุกแห่ง</option>
                    <?php foreach ($centers as $c): ?>
                        <option value="<?= $c['id'] ?>" <?= ($filters['center_id'] ?? '') == $c['id'] ? 'selected' : '' ?>><?= e($c['center_name']) ?></option>
                    <?php endforeach; ?>
                </select>
                <?php endif; ?>
                <?php if ($hasAnyFilter): ?>
                <a href="<?= $baseUrl ?>/students" class="btn btn-sm btn-outline-secondary rounded-pill px-3" title="ล้างตัวกรอง"><i class="bi bi-x-lg me-1"></i>ล้าง</a>
                <?php endif; ?>
            </div>
        </div>
    </form>

    <!-- Floating Minimal Student Cards (Matches Mockup 02) -->
    <?php if (empty($students)): ?>
        <div class="card border-0 shadow-sm rounded-4 empty-state py-5 px-3 text-center">
            <i class="bi bi-inbox fs-1 d-block mb-2 text-secondary opacity-50"></i>
            <p class="fw-medium text-dark mb-1">ไม่พบข้อมูลผู้เรียนตามเงื่อนไขที่เลือก</p>
            <?php if ($hasAnyFilter): ?>
            <a href="<?= $baseUrl ?>/students" class="btn btn-sm btn-outline-primary rounded-pill mt-2">ล้างตัวกรองทั้งหมด</a>
            <?php endif; ?>
        </div>
    <?php else: ?>
        <div class="roster-card-list mb-3">
            <?php foreach ($students as $s): ?>
                <?php
                    $telHref = phoneTelHref($s['phone'] ?? '');
                    $navUrl = googleMapsUrl($s['latitude'] ?? null, $s['longitude'] ?? null);
                    $canVisit = canCreateVisitForCenter((int)($s['learning_center_id'] ?? 0));
                    $isHigh = in_array($s['risk_level'] ?? '', ['high', 'critical'], true);
                    $isVisited = (int)($s['visit_count'] ?? 0) > 0;
                    $levelShort = match ($s['education_level'] ?? '') {
                        'primary' => 'ประถม',
                        'lower_secondary' => 'ม.ต้น',
                        'upper_secondary' => 'ม.ปลาย',
                        default => educationLevelName($s['education_level'] ?? ''),
                    };
                    $addrParts = array_filter([
                        !empty($s['house_no']) ? 'บ้านเลขที่ ' . $s['house_no'] : '',
                        !empty($s['moo']) ? 'หมู่ ' . $s['moo'] : '',
                        !empty($s['subdistrict']) ? 'ต.' . $s['subdistrict'] : '',
                    ]);
                ?>
                <div class="roster-card">
                    <div class="roster-card-main">
                        <div class="avatar avatar-md <?= $isHigh ? 'bg-danger-subtle text-danger' : ($isVisited ? 'bg-success-subtle text-success' : 'bg-primary-subtle text-primary') ?> fw-bold flex-shrink-0">
                            <?= e(avatarInitial($s['firstname'] ?? '', $s['prefix'] ?? '')) ?>
                        </div>
                        <div class="roster-card-info">
                            <div class="roster-card-title-row">
                                <a href="<?= $baseUrl ?>/students/<?= $s['id'] ?>" class="roster-card-name">
                                    <?= e($s['prefix'] . $s['firstname'] . ' ' . $s['lastname']) ?>
                                </a>
                                <?php if (!empty($s['nickname'])): ?>
                                    <span class="small text-muted">(<?= e($s['nickname']) ?>)</span>
                                <?php endif; ?>
                                <span class="soft-badge soft-badge-navy"><?= e($levelShort) ?></span>
                                <?php if ($isVisited): ?>
                                    <span class="soft-badge soft-badge-sage"><i class="bi bi-check-circle-fill"></i>เยี่ยมแล้ว <?= (int)$s['visit_count'] ?> ครั้ง</span>
                                <?php else: ?>
                                    <span class="soft-badge soft-badge-gray">ยังไม่เยี่ยม</span>
                                <?php endif; ?>
                                <?php if ($isHigh): ?>
                                    <span class="soft-badge soft-badge-coral">เสี่ยงสูง</span>
                                <?php elseif (($s['risk_level'] ?? '') === 'medium'): ?>
                                    <span class="soft-badge soft-badge-sand">ปานกลาง</span>
                                <?php endif; ?>
                                <?php if ($navUrl === null): ?>
                                    <span class="soft-badge soft-badge-sand"><i class="bi bi-geo-alt"></i>ยังไม่ปักหมุด</span>
                                <?php endif; ?>
                            </div>
                            <div class="roster-card-meta">
                                <span><i class="bi bi-card-heading me-1"></i><?= e($s['student_code']) ?></span>
                                <span>· <i class="bi bi-telephone me-1"></i><span data-student-phone-url="<?= e(url('api/students/' . (int)$s['id'] . '/phone?term_id=' . (int)$filters['term_id'])) ?>" aria-live="polite"><?php if ($telHref): ?><a href="<?= e($telHref) ?>" class="phone-link fw-semibold"><?= e(formatPhone($s['phone'])) ?></a><?php else: ?><?= e(formatPhone($s['phone'])) ?><?php endif; ?></span></span>
                                <?php if ($navUrl !== null): ?>
                                    <span class="text-success"><i class="bi bi-geo-alt-fill me-1"></i>ปักหมุดแล้ว</span>
                                <?php endif; ?>
                                <?php if ($addrParts): ?>
                                    <span>· <?= e(implode(' ', $addrParts)) ?></span>
                                <?php elseif (!empty($s['center_name'])): ?>
                                    <span>· <?= e($s['center_name']) ?></span>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>

                    <div class="roster-card-actions">
                        <?php if ($telHref): ?>
                            <a href="<?= e($telHref) ?>" class="btn btn-outline-secondary" title="โทรหาผู้เรียน"><i class="bi bi-telephone me-1"></i>โทร</a>
                        <?php endif; ?>
                        <?php if ($navUrl !== null): ?>
                            <a href="<?= e($navUrl) ?>" target="_blank" rel="noopener noreferrer" class="btn btn-outline-secondary" title="นำทาง Google Maps"><i class="bi bi-sign-turn-right-fill me-1"></i>นำทาง</a>
                        <?php elseif (hasRole('super_admin', 'admin', 'teacher')): ?>
                            <a href="<?= $baseUrl ?>/students/<?= $s['id'] ?>/edit" class="btn btn-outline-warning" title="ปักหมุดพิกัดบ้าน"><i class="bi bi-pin-map me-1"></i>ปักหมุด</a>
                        <?php endif; ?>
                        <?php if ($canVisit): ?>
                            <a href="<?= $baseUrl ?>/visits/create/<?= $s['id'] ?>" class="btn <?= $isVisited ? 'btn-outline-primary' : 'btn-primary' ?>">
                                <i class="bi bi-house-heart<?= $isVisited ? '' : '-fill' ?> me-1"></i><?= $isVisited ? 'เยี่ยมเพิ่ม' : 'เยี่ยมบ้าน' ?>
                            </a>
                        <?php endif; ?>
                        <a href="<?= $baseUrl ?>/students/<?= $s['id'] ?>" class="btn btn-outline-secondary btn-icon" title="ดูข้อมูลผู้เรียน" aria-label="ดูข้อมูลผู้เรียน">
                            <i class="bi bi-chevron-right" aria-hidden="true"></i>
                        </a>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>

        <?php if ($totalPages > 1): ?>
        <div class="py-2">
            <?= paginationHtml($page, $totalPages, $baseUrl . '/students', $filters) ?>
        </div>
        <?php endif; ?>
    <?php endif; ?>
</div>
