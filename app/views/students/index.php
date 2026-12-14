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

    <!-- Header & Action Buttons -->
    <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3 mb-3">
        <div>
            <h4 class="fw-bold mb-1"><i class="bi bi-people text-primary me-2"></i><?= isTeacher() ? 'ผู้เรียนในความดูแลของฉัน' : 'รายชื่อผู้เรียน' ?></h4>
            <p class="text-muted small mb-0">ภาคเรียน <?= e(currentTermName()) ?> · พบ <?= number_format($total) ?> คน<?= $apiOnly ? ' · ซิงก์จาก SDL_school' : '' ?></p>
        </div>
        <div class="d-flex flex-wrap gap-2">
            <?php if (!$apiOnly && hasRole('super_admin', 'admin', 'teacher')): ?>
            <a href="<?= $baseUrl ?>/students/import" class="btn btn-outline-success">
                <i class="bi bi-file-earmark-spreadsheet me-1"></i> นำเข้า Excel/CSV
            </a>
            <a href="<?= $baseUrl ?>/students/create" class="btn btn-primary">
                <i class="bi bi-person-plus-fill me-1"></i> เพิ่มผู้เรียนใหม่
            </a>
            <?php endif; ?>
            <?php if ($apiOnly && hasRole('super_admin')): ?>
                <a href="<?= $baseUrl ?>/integrations/sdl" class="btn btn-outline-primary"><i class="bi bi-arrow-repeat me-1"></i> ซิงก์จาก SDL</a>
            <?php endif; ?>
        </div>
    </div>

    <!-- 1-Tap Quick Filter Chips -->
    <div class="filter-chips mb-3" role="navigation" aria-label="ตัวกรองด่วนผู้เรียน">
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

    <!-- Compact Search & Filter Bar -->
    <div class="card border-0 shadow-sm rounded-4 mb-4">
        <div class="card-body p-3">
            <form method="GET" action="<?= $baseUrl ?>/students" class="row g-2 align-items-end">
                <?php if (!empty($filters['visit_status'])): ?><input type="hidden" name="visit_status" value="<?= e($filters['visit_status']) ?>"><?php endif; ?>
                <?php if (!empty($filters['gps_status'])): ?><input type="hidden" name="gps_status" value="<?= e($filters['gps_status']) ?>"><?php endif; ?>
                <div class="col-12 col-md-4 col-lg-4">
                    <label class="form-label small fw-semibold text-secondary mb-1" for="studentSearchInput">ค้นหาผู้เรียน</label>
                    <div class="input-group">
                        <span class="input-group-text bg-white border-end-0"><i class="bi bi-search text-muted"></i></span>
                        <input type="search" id="studentSearchInput" name="search" class="form-control border-start-0" placeholder="พิมพ์ชื่อ, นามสกุล หรือรหัสนักศึกษา..." value="<?= e($filters['search'] ?? '') ?>">
                    </div>
                </div>

                <div class="col-6 col-md-3 col-lg-2">
                    <label class="form-label small fw-semibold text-secondary mb-1" for="studentLevelFilter">ระดับการศึกษา</label>
                    <select name="level" id="studentLevelFilter" class="form-select">
                        <option value="">ทุกระดับ</option>
                        <option value="primary" <?= ($filters['level'] ?? '') === 'primary' ? 'selected' : '' ?>>ประถมศึกษา</option>
                        <option value="lower_secondary" <?= ($filters['level'] ?? '') === 'lower_secondary' ? 'selected' : '' ?>>ม.ต้น</option>
                        <option value="upper_secondary" <?= ($filters['level'] ?? '') === 'upper_secondary' ? 'selected' : '' ?>>ม.ปลาย</option>
                    </select>
                </div>

                <?php if (!isTeacher() || count($centers) > 1): ?>
                <div class="col-6 col-md-3 col-lg-2">
                    <label class="form-label small fw-semibold text-secondary mb-1" for="studentCenterFilter">ศกร.ตำบล</label>
                    <select name="center_id" id="studentCenterFilter" class="form-select">
                        <option value="">ทุกแห่ง</option>
                        <?php foreach ($centers as $c): ?>
                            <option value="<?= $c['id'] ?>" <?= ($filters['center_id'] ?? '') == $c['id'] ? 'selected' : '' ?>><?= e($c['center_name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <?php endif; ?>

                <div class="col-6 col-md-2 col-lg-2">
                    <label class="form-label small fw-semibold text-secondary mb-1" for="studentRiskFilter">ความเสี่ยง</label>
                    <select name="risk_level" id="studentRiskFilter" class="form-select">
                        <option value="">ทุกระดับ</option>
                        <option value="low" <?= ($filters['risk_level'] ?? '') === 'low' ? 'selected' : '' ?>>เสี่ยงต่ำ</option>
                        <option value="medium" <?= ($filters['risk_level'] ?? '') === 'medium' ? 'selected' : '' ?>>เสี่ยงปานกลาง</option>
                        <option value="high_any" <?= ($filters['risk_level'] ?? '') === 'high_any' ? 'selected' : '' ?>>เสี่ยงสูง/สูงมาก</option>
                        <option value="high" <?= ($filters['risk_level'] ?? '') === 'high' ? 'selected' : '' ?>>เสี่ยงสูง</option>
                        <option value="critical" <?= ($filters['risk_level'] ?? '') === 'critical' ? 'selected' : '' ?>>เสี่ยงสูงมาก</option>
                    </select>
                </div>

                <div class="col-6 col-md-12 col-lg-2 d-flex gap-2">
                    <button type="submit" class="btn btn-primary flex-grow-1"><i class="bi bi-funnel me-1"></i>กรอง</button>
                    <?php if ($hasAnyFilter): ?>
                        <a href="<?= $baseUrl ?>/students" class="btn btn-outline-secondary" title="ล้างตัวกรอง" aria-label="ล้างตัวกรอง"><i class="bi bi-arrow-counterclockwise"></i></a>
                    <?php endif; ?>
                </div>
            </form>
        </div>
    </div>

    <!-- Student List Card -->
    <div class="card border-0 shadow-sm rounded-4 overflow-hidden">
        <?php if (empty($students)): ?>
            <div class="empty-state py-5 px-3 text-center">
                <i class="bi bi-inbox fs-1 d-block mb-2 text-secondary opacity-50"></i>
                <p class="fw-medium text-dark mb-1">ไม่พบข้อมูลผู้เรียนตามเงื่อนไขที่เลือก</p>
                <?php if ($hasAnyFilter): ?>
                <a href="<?= $baseUrl ?>/students" class="btn btn-sm btn-outline-primary rounded-pill mt-2">ล้างตัวกรองทั้งหมด</a>
                <?php endif; ?>
            </div>
        <?php else: ?>
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0 records-table students-table">
                <thead class="table-light">
                    <tr>
                        <th class="ps-4">ผู้เรียน</th>
                        <th>กลุ่มเรียน / พิกัดบ้าน</th>
                        <th class="text-center">สถานะการเยี่ยม</th>
                        <th class="text-center">ความเสี่ยง</th>
                        <th class="text-end pe-4">ดำเนินการ</th>
                    </tr>
                </thead>
                <tbody>
                        <?php foreach ($students as $s): ?>
                            <?php
                                $telHref = phoneTelHref($s['phone'] ?? '');
                                $navUrl = googleMapsUrl($s['latitude'] ?? null, $s['longitude'] ?? null);
                                $canVisit = canCreateVisitForCenter((int)($s['learning_center_id'] ?? 0));
                                $isHigh = in_array($s['risk_level'] ?? '', ['high', 'critical'], true);
                                $addrParts = array_filter([
                                    !empty($s['house_no']) ? 'บ้านเลขที่ ' . $s['house_no'] : '',
                                    !empty($s['moo']) ? 'หมู่ ' . $s['moo'] : '',
                                    !empty($s['subdistrict']) ? 'ต.' . $s['subdistrict'] : '',
                                ]);
                            ?>
                            <tr>
                                <td class="ps-4">
                                    <div class="d-flex align-items-center gap-3">
                                        <div class="avatar avatar-md <?= $isHigh ? 'bg-danger-subtle text-danger' : 'bg-primary-subtle text-primary' ?> fw-bold flex-shrink-0">
                                            <?= e(avatarInitial($s['firstname'] ?? '', $s['prefix'] ?? '')) ?>
                                        </div>
                                        <div class="min-w-0">
                                            <div class="d-flex flex-wrap align-items-center gap-1">
                                                <a href="<?= $baseUrl ?>/students/<?= $s['id'] ?>" class="fw-bold text-dark text-decoration-none">
                                                    <?= e($s['prefix'] . $s['firstname'] . ' ' . $s['lastname']) ?>
                                                </a>
                                                <?php if (!empty($s['nickname'])): ?>
                                                    <span class="small text-muted">(<?= e($s['nickname']) ?>)</span>
                                                <?php endif; ?>
                                            </div>
                                            <div class="small text-muted">
                                                <span class="fw-medium"><?= e($s['student_code']) ?></span> · <?= e(educationLevelName($s['education_level'])) ?>
                                            </div>
                                            <div class="small text-muted">
                                                <i class="bi bi-telephone me-1"></i><span data-student-phone-url="<?= e(url('api/students/' . (int)$s['id'] . '/phone?term_id=' . (int)$filters['term_id'])) ?>" aria-live="polite"><?php if ($telHref): ?><a href="<?= e($telHref) ?>" class="phone-link"><?= e(formatPhone($s['phone'])) ?></a><?php else: ?><?= e(formatPhone($s['phone'])) ?><?php endif; ?></span>
                                            </div>
                                        </div>
                                    </div>
                                </td>
                                <td>
                                    <div class="fw-medium text-dark small"><?= e($s['center_name'] ?: '-') ?></div>
                                    <?php if ($addrParts): ?>
                                        <div class="small text-muted"><?= e(implode(' ', $addrParts)) ?></div>
                                    <?php endif; ?>
                                    <div class="mt-1">
                                        <?php if ($navUrl !== null): ?>
                                            <span class="badge rounded-pill bg-success-subtle text-success"><i class="bi bi-geo-alt-fill me-1"></i>ปักหมุดแล้ว</span>
                                        <?php else: ?>
                                            <span class="badge rounded-pill bg-warning-subtle text-warning"><i class="bi bi-geo-alt me-1"></i>ยังไม่ปักหมุด</span>
                                        <?php endif; ?>
                                    </div>
                                </td>
                                <td class="text-center">
                                    <?php if ($s['visit_count'] > 0): ?>
                                        <span class="badge bg-success rounded-pill"><i class="bi bi-check-circle me-1"></i>เยี่ยมแล้ว (<?= (int)$s['visit_count'] ?>)</span>
                                    <?php else: ?>
                                        <span class="badge bg-secondary rounded-pill">ยังไม่เยี่ยม</span>
                                    <?php endif; ?>
                                </td>
                                <td class="text-center">
                                    <?= riskBadge($s['risk_level']) ?>
                                </td>
                                <td class="text-end pe-4">
                                    <div class="action-buttons justify-content-end gap-1 flex-wrap">
                                        <?php if ($navUrl !== null): ?>
                                            <a href="<?= e($navUrl) ?>" target="_blank" rel="noopener noreferrer" class="btn btn-sm btn-outline-secondary" title="นำทาง Google Maps">
                                                <i class="bi bi-sign-turn-right-fill me-1"></i>นำทาง
                                            </a>
                                        <?php elseif (hasRole('super_admin', 'admin', 'teacher')): ?>
                                            <a href="<?= $baseUrl ?>/students/<?= $s['id'] ?>/edit" class="btn btn-sm btn-outline-warning" title="ปักหมุดพิกัดบ้าน">
                                                <i class="bi bi-pin-map me-1"></i>ปักหมุด
                                            </a>
                                        <?php endif; ?>
                                        <?php if ($canVisit): ?>
                                            <a href="<?= $baseUrl ?>/visits/create/<?= $s['id'] ?>" class="btn btn-sm <?= $s['visit_count'] > 0 ? 'btn-outline-primary' : 'btn-primary' ?>">
                                                <i class="bi bi-house-heart<?= $s['visit_count'] > 0 ? '' : '-fill' ?> me-1"></i><?= $s['visit_count'] > 0 ? 'เยี่ยมเพิ่ม' : 'เยี่ยมบ้าน' ?>
                                            </a>
                                        <?php endif; ?>
                                        <a href="<?= $baseUrl ?>/students/<?= $s['id'] ?>" class="btn btn-sm btn-outline-secondary btn-icon" title="ดูข้อมูลผู้เรียน" aria-label="ดูข้อมูลผู้เรียน" data-bs-toggle="tooltip" data-bs-placement="top">
                                            <i class="bi bi-chevron-right" aria-hidden="true"></i>
                                        </a>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php endif; ?>

        <?php if ($totalPages > 1): ?>
        <div class="card-footer bg-white border-0 py-3">
            <?= paginationHtml($page, $totalPages, $baseUrl . '/students', $filters) ?>
        </div>
        <?php endif; ?>
    </div>
</div>
