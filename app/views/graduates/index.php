<?php if (!defined('APP_ROOT')) die(); ?>
<div class="container-fluid px-3 px-md-4 py-3">
    <form method="get" id="graduateFilters" action="<?= e(url('graduates')) ?>">
        <div class="page-head-row">
            <div>
                <h4 class="fw-bold mb-0"><i class="bi bi-award-fill text-primary me-2"></i>ติดตามผู้สำเร็จการศึกษา</h4>
                <p class="text-muted mb-0 small mt-1">ผู้สำเร็จการศึกษาจาก SDL_school · <?= isTeacher() ? 'แสดงเฉพาะกลุ่มเรียนที่ท่านรับผิดชอบ' : 'ทุกกลุ่มเรียน' ?> · บันทึกผลการนำวุฒิการศึกษาไปใช้</p>
            </div>
            <div class="d-flex flex-wrap align-items-center gap-2">
                <div class="inline-search-box">
                    <i class="bi bi-search" aria-hidden="true"></i>
                    <input class="form-control" type="search" id="gradSearch" name="search" maxlength="100" value="<?= e($filters['search']) ?>" placeholder="ค้นหาชื่อ หรือรหัสผู้จบ..." aria-label="ค้นหาชื่อ หรือรหัสผู้สำเร็จการศึกษา">
                </div>
                <?php if (isAdmin()): ?>
                <button type="submit" form="gradSyncForm" class="btn btn-outline-primary btn-sm rounded-pill px-3 text-nowrap"
                        title="ดึงทุกภาคเรียนตั้งแต่ <?= e(GraduateSyncService::HISTORY_START_TERM) ?> ถึงล่าสุด">
                    <i class="bi bi-arrow-repeat me-1"></i>ดึงข้อมูล API
                </button>
                <?php endif; ?>
            </div>
        </div>

        <div class="toolbar-row">
            <div class="filter-chips" role="group" aria-label="กรองสถานะติดตามผู้สำเร็จการศึกษา">
                <?php
                $gradChips = [
                    'untracked' => ['ยังไม่ติดตาม', (int)($trackingSummary['untracked'] ?? 0)],
                    'tracked'   => ['ติดตามแล้ว', (int)($trackingSummary['tracked'] ?? 0)],
                    ''          => ['ทั้งหมด', (int)($trackingSummary['total'] ?? 0)],
                ];
                foreach ($gradChips as $chipVal => [$chipLabel, $chipCount]):
                ?>
                <button type="button" class="filter-chip <?= $filters['tracking_status'] === $chipVal ? 'active' : '' ?>" data-grad-chip="<?= e($chipVal) ?>">
                    <span><?= e($chipLabel) ?></span>
                    <span class="chip-cnt" data-grad-chip-count="<?= e($chipVal) ?>"><?= number_format($chipCount) ?></span>
                </button>
                <?php endforeach; ?>
            </div>

            <div class="toolbar-controls">
                <select class="form-select toolbar-select" id="gradTerm" name="term" aria-label="ภาคเรียนที่สำเร็จ">
                    <option value="all" <?= $filters['term'] === 'all' ? 'selected' : '' ?>>ทุกภาคเรียน</option>
                    <?php foreach ($terms as $term): ?>
                    <option value="<?= e($term) ?>" <?= $filters['term'] === $term ? 'selected' : '' ?>>ภาคเรียน <?= e($term) ?></option>
                    <?php endforeach; ?>
                </select>
                <?php if (!isTeacher() || count($centers) > 1): ?>
                <select class="form-select toolbar-select" id="gradCenter" name="center_id" aria-label="กลุ่มเรียน / ศกร.">
                    <option value="">ทุกกลุ่มเรียน</option>
                    <?php foreach ($centers as $center): ?>
                    <option value="<?= (int)$center['id'] ?>" <?= (int)$filters['center_id'] === (int)$center['id'] ? 'selected' : '' ?>><?= e($center['center_name']) ?></option>
                    <?php endforeach; ?>
                </select>
                <?php else: ?>
                <input type="hidden" name="center_id" value="<?= (int)$filters['center_id'] ?>">
                <?php endif; ?>
                <select class="d-none" id="gradTrack" name="tracking_status" aria-hidden="true" tabindex="-1">
                    <?php foreach (['' => 'ทั้งหมด', 'tracked' => 'ติดตามแล้ว', 'untracked' => 'ยังไม่ติดตาม'] as $value => $label): ?>
                    <option value="<?= $value ?>" <?= $filters['tracking_status'] === $value ? 'selected' : '' ?>><?= $label ?></option>
                    <?php endforeach; ?>
                </select>
                <?php if ($filters['search'] !== '' || !empty($filters['center_id']) || $filters['tracking_status'] !== ''): ?>
                <a class="btn btn-sm btn-outline-secondary rounded-pill" href="<?= e(url('graduates')) ?>" title="ล้างตัวกรอง" aria-label="ล้างตัวกรอง">
                    <i class="bi bi-arrow-counterclockwise"></i>
                </a>
                <?php endif; ?>
            </div>
        </div>
    </form>

    <?php if (isAdmin()): ?>
    <form method="post" id="gradSyncForm" action="<?= e(url('graduates/sync')) ?>" class="d-none">
        <?= csrfField() ?>
        <input type="hidden" id="gradSyncTerm" name="term" value="<?= e($filters['term']) ?>">
    </form>
    <?php endif; ?>

    <p class="small d-none mb-2" id="graduateFilterStatus" role="status"></p>
    <div id="graduateResults">
        <?php include __DIR__ . '/_results.php'; ?>
    </div>
</div>

<div class="modal fade" id="graduatePanelModal" tabindex="-1" aria-labelledby="graduatePanelTitle" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content">
            <div class="modal-header gap-3">
                <h5 class="modal-title fw-bold" id="graduatePanelTitle"><i class="bi bi-clipboard2-check text-primary me-2" aria-hidden="true"></i>ผลการติดตามผู้สำเร็จการศึกษา</h5>
                <button type="button" class="btn-close ms-auto flex-shrink-0" data-bs-dismiss="modal" aria-label="ปิด"></button>
            </div>
            <div class="modal-body" id="graduatePanelBody" aria-live="polite" tabindex="-1"></div>
            <div class="modal-footer d-none"></div>
        </div>
    </div>
</div>
