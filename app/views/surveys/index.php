<?php
if (!defined('APP_ROOT')) die();
$summary = $rosterSummary ?? ['total' => $roster['total'], 'surveyed' => 0, 'not_surveyed' => 0, 'survey_pct' => 0];
$chipBase = array_filter([
    'term_id'   => $termId,
    'search'    => $filters['search'] ?? '',
    'center_id' => !empty($filters['center_id']) ? (int)$filters['center_id'] : '',
    'level'     => $filters['level'] ?? '',
], static fn($v) => $v !== '' && $v !== null);
$chipUrl = static function (string $status) use ($chipBase): string {
    $q = $chipBase;
    if ($status !== '') $q['survey_status'] = $status;
    return url('surveys') . ($q ? '?' . http_build_query($q) : '');
};
$hasFilter = !empty($filters['search']) || !empty($filters['center_id']) || !empty($filters['level']) || !empty($filters['survey_status']);
?>
<div class="container-fluid px-3 px-md-4 py-3">

    <!-- Calm Progress Strip Card (Matches Mockup 03) -->
    <div class="card border-0 shadow-sm rounded-4 mb-3">
        <div class="card-body p-3 px-md-4 d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3">
            <div class="d-flex align-items-center gap-3">
                <div class="avatar avatar-md bg-primary-subtle text-primary flex-shrink-0">
                    <i class="bi bi-clipboard2-check-fill"></i>
                </div>
                <div>
                    <div class="fw-bold text-dark">สำรวจความพร้อมผู้เรียน ภาคเรียน <?= e(currentTermName()) ?></div>
                    <div class="small text-muted">สำรวจแล้ว <?= number_format($summary['surveyed']) ?> / <?= number_format($summary['total']) ?> คน (<?= (int)$summary['survey_pct'] ?>%) · เหลือยังไม่สำรวจ <?= number_format($summary['not_surveyed']) ?> คน</div>
                </div>
            </div>
            <div style="min-width:200px;max-width:280px;width:100%;">
                <div class="d-flex justify-content-between small fw-semibold mb-1">
                    <span class="text-muted">ความคืบหน้า</span>
                    <span class="text-primary"><?= (int)$summary['survey_pct'] ?>%</span>
                </div>
                <div class="progress" style="height:8px;">
                    <div class="progress-bar bg-primary" style="width:<?= min(100, (int)$summary['survey_pct']) ?>%"></div>
                </div>
            </div>
        </div>
    </div>

    <!-- Single-Row Toolbar: Chips + Inline Search + Compact Pill Selects -->
    <form method="get" action="<?= e(url('surveys')) ?>" class="toolbar-row">
        <?php if (!empty($filters['survey_status'])): ?><input type="hidden" name="survey_status" value="<?= e($filters['survey_status']) ?>"><?php endif; ?>
        <div class="filter-chips" role="navigation" aria-label="สถานะการสำรวจ">
            <a href="<?= e($chipUrl('not_surveyed')) ?>" class="filter-chip <?= ($filters['survey_status'] ?? '') === 'not_surveyed' ? 'active' : '' ?>">
                <span>ยังไม่สำรวจ</span><span class="chip-cnt"><?= number_format($summary['not_surveyed']) ?></span>
            </a>
            <a href="<?= e($chipUrl('surveyed')) ?>" class="filter-chip <?= ($filters['survey_status'] ?? '') === 'surveyed' ? 'active' : '' ?>">
                <span>สำรวจแล้ว</span><span class="chip-cnt"><?= number_format($summary['surveyed']) ?></span>
            </a>
            <a href="<?= e($chipUrl('')) ?>" class="filter-chip <?= empty($filters['survey_status']) ? 'active' : '' ?>">
                <span>ทั้งหมด</span><span class="chip-cnt"><?= number_format($summary['total']) ?></span>
            </a>
        </div>

        <div class="toolbar-controls">
            <div class="inline-search-box" style="max-width:230px;">
                <i class="bi bi-search" aria-hidden="true"></i>
                <input class="form-control" id="surveySearch" type="search" name="search" placeholder="ค้นหาชื่อผู้เรียน..." value="<?= e($filters['search']) ?>" aria-label="ค้นหาชื่อผู้เรียน">
            </div>
            <select class="form-select toolbar-select" name="level" data-auto-submit aria-label="ระดับการศึกษา">
                <option value="">ทุกระดับ</option>
                <option value="primary" <?= $filters['level']==='primary'?'selected':'' ?>>ประถมศึกษา</option>
                <option value="lower_secondary" <?= $filters['level']==='lower_secondary'?'selected':'' ?>>ม.ต้น</option>
                <option value="upper_secondary" <?= $filters['level']==='upper_secondary'?'selected':'' ?>>ม.ปลาย</option>
            </select>
            <?php if (!isTeacher() || count($centers) > 1): ?>
            <select class="form-select toolbar-select" name="center_id" data-auto-submit aria-label="กลุ่มเรียน / ศกร.">
                <option value="">ทุกกลุ่มเรียน</option>
                <?php foreach($centers as $center): ?>
                <option value="<?= $center['id'] ?>" <?= (int)$filters['center_id']===(int)$center['id']?'selected':'' ?>><?= e($center['center_name']) ?></option>
                <?php endforeach; ?>
            </select>
            <?php endif; ?>
            <select class="form-select toolbar-select" name="term_id" data-auto-submit aria-label="ภาคเรียน">
                <?php foreach($terms as $term): ?>
                <option value="<?= $term['id'] ?>" <?= $termId===(int)$term['id']?'selected':'' ?>><?= e($term['term_name']) ?></option>
                <?php endforeach; ?>
            </select>
            <?php if ($hasFilter): ?>
            <a class="btn btn-sm btn-outline-secondary rounded-pill px-3" href="<?= e(url('surveys')) ?>"><i class="bi bi-x-lg me-1"></i>ล้าง</a>
            <?php endif; ?>
        </div>
    </form>

    <?php if (!$roster['data']): ?>
        <div class="card border-0 shadow-sm rounded-4 empty-state py-5 px-3 text-center">
            <i class="bi bi-clipboard2-check fs-1 text-muted d-block mb-2"></i>
            <p class="text-muted mb-0">ไม่พบผู้เรียนตามเงื่อนไขที่เลือก</p>
        </div>
    <?php else: ?>
    <!-- Split Master-Detail Workspace on Desktop (Matches Mockup 03) -->
    <div class="split-workspace">
        <div>
            <div class="roster-card-list mb-3" id="surveyRosterList">
                <?php foreach($roster['data'] as $idx => $row):
                    $count = (int)($row['survey_count'] ?? 0);
                    $latestId = (int)($row['latest_survey_id'] ?? 0);
                    $canSurvey = canCreateSurveyForCenter((int)($row['learning_center_id'] ?? 0));
                    $surveyUrl = url('surveys/' . (int)$row['id'] . '?term_id=' . $termId);
                ?>
                <div class="roster-card <?= $count ? 'is-muted' : '' ?>" data-survey-row="<?= (int)$row['id'] ?>">
                    <div class="roster-card-main">
                        <div class="avatar avatar-sm <?= $count ? 'bg-success-subtle text-success' : 'bg-primary-subtle text-primary' ?> fw-bold flex-shrink-0">
                            <?= e(avatarInitial($row['firstname'] ?? '', $row['prefix'] ?? '')) ?>
                        </div>
                        <div class="roster-card-info">
                            <div class="roster-card-title-row">
                                <span class="roster-card-name"><?= e($row['prefix'].$row['firstname'].' '.$row['lastname']) ?></span>
                                <span data-survey-badge>
                                <?php if ($count): ?>
                                    <span class="soft-badge soft-badge-sage"><i class="bi bi-check-circle-fill"></i>สำรวจแล้ว <?= $count ?> ครั้ง</span>
                                <?php else: ?>
                                    <span class="soft-badge soft-badge-gray">ยังไม่สำรวจ</span>
                                <?php endif; ?>
                                </span>
                            </div>
                            <div class="roster-card-meta">
                                <span><?= e($row['student_code']) ?></span>
                                <span>· <?= e(educationLevelName($row['education_level'])) ?></span>
                                <?php if ($count && !empty($row['last_survey_at'])): ?>
                                    <span>· <?= e(thaiDateTime($row['last_survey_at'])) ?></span>
                                <?php elseif (!empty($row['center_name'])): ?>
                                    <span>· <?= e($row['center_name']) ?></span>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                    <div class="roster-card-actions">
                        <?php if ($latestId): ?>
                            <a class="btn btn-outline-secondary" href="<?= e(url('surveys/view/'.$latestId)) ?>"><i class="bi bi-eye me-1"></i>ดูผล</a>
                        <?php endif; ?>
                        <?php if ($canSurvey): ?>
                            <a class="btn <?= $count ? 'btn-outline-primary' : 'btn-primary' ?>"
                               href="<?= e($surveyUrl) ?>"
                               data-survey-panel-url="<?= e($surveyUrl . '&embed=1') ?>"
                               data-survey-student="<?= (int)$row['id'] ?>">
                                <?= $count ? 'สำรวจเพิ่ม' : 'เริ่มสำรวจ →' ?>
                            </a>
                        <?php elseif (isTeacher()): ?>
                            <button type="button" class="btn btn-outline-secondary" disabled><i class="bi bi-lock me-1"></i>ปิดรับ</button>
                        <?php endif; ?>
                        <?php if ($latestId && canCancelRecords()): ?>
                        <form method="post" action="<?= e(url('surveys/cancel/'.$latestId)) ?>" class="d-inline" onsubmit="return confirm('ยืนยันยกเลิกการสำรวจครั้งล่าสุด? รายการนี้จะถูกนำออกจากประวัติ');">
                            <?= csrfField() ?>
                            <button class="btn btn-outline-danger btn-icon" title="ยกเลิกการสำรวจล่าสุด" aria-label="ยกเลิกการสำรวจล่าสุด"><i class="bi bi-x-circle"></i></button>
                        </form>
                        <?php endif; ?>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
            <?= paginationHtml($roster['page'], $roster['total_pages'], url('surveys'), $filters) ?>
        </div>

        <!-- Right Quick Survey Panel (Desktop >= 1024px) -->
        <aside class="split-detail-panel d-none d-lg-block" id="surveySplitPanel" aria-live="polite">
            <div class="text-center text-muted py-5">
                <i class="bi bi-clipboard2-check fs-1 text-primary opacity-50 d-block mb-2"></i>
                <p class="fw-semibold text-dark mb-1">เลือกผู้เรียนด้านซ้ายเพื่อเริ่มสำรวจทันที</p>
                <p class="small mb-0">สามารถคลิกไล่สำรวจทีละคนต่อเนื่องได้โดยไม่ต้องเปลี่ยนหน้า</p>
            </div>
        </aside>
    </div>
    <?php endif; ?>
</div>
