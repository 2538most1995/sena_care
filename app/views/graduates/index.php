<?php if (!defined('APP_ROOT')) die(); ?>
<div class="container-fluid px-3 px-md-4 py-3">
    <div class="d-flex flex-wrap justify-content-between align-items-start gap-3 mb-4">
        <div>
            <h4 class="fw-bold mb-1"><i class="bi bi-award-fill text-primary me-2"></i>ติดตามผู้สำเร็จการศึกษา</h4>
            <p class="text-muted mb-0 small">ผู้สำเร็จการศึกษาจาก SDL_school · <?= isTeacher() ? 'แสดงเฉพาะกลุ่มเรียนที่ท่านรับผิดชอบ' : 'ทุกกลุ่มเรียน' ?> · บันทึกผลการนำวุฒิการศึกษาไปใช้</p>
        </div>
        <?php if (isAdmin()): ?>
        <form method="post" action="<?= e(url('graduates/sync')) ?>" class="d-inline">
            <?= csrfField() ?>
            <input type="hidden" id="gradSyncTerm" name="term" value="<?= e($filters['term']) ?>">
            <button class="btn btn-outline-primary"><i class="bi bi-arrow-repeat me-1"></i>ดึงข้อมูลจาก API</button>
            <small class="d-block text-muted mt-2">ทุกภาคเรียนตั้งแต่ <?= e(GraduateSyncService::HISTORY_START_TERM) ?> ถึงล่าสุด</small>
        </form>
        <?php endif; ?>
    </div>

    <!-- 1-Tap Graduate Tracking Chips -->
    <div class="filter-chips mb-3" role="group" aria-label="กรองสถานะติดตามผู้สำเร็จการศึกษา">
        <?php foreach (['untracked' => 'ยังไม่ติดตาม', 'tracked' => 'ติดตามแล้ว', '' => 'ทั้งหมด'] as $chipVal => $chipLabel): ?>
        <button type="button" class="filter-chip <?= $filters['tracking_status'] === $chipVal ? 'active' : '' ?>" data-grad-chip="<?= e($chipVal) ?>">
            <span><?= e($chipLabel) ?></span>
        </button>
        <?php endforeach; ?>
    </div>

    <form method="get" id="graduateFilters" action="<?= e(url('graduates')) ?>" class="card card-body border-0 shadow-sm rounded-4 mb-4">
        <div class="row g-2 align-items-end">
            <div class="col-6 col-md-2">
                <label class="form-label small" for="gradTerm">ภาคเรียนที่สำเร็จ</label>
                <select class="form-select" id="gradTerm" name="term">
                    <option value="all" <?= $filters['term'] === 'all' ? 'selected' : '' ?>>ทุกภาคเรียน</option>
                    <?php foreach ($terms as $term): ?>
                    <option value="<?= e($term) ?>" <?= $filters['term'] === $term ? 'selected' : '' ?>><?= e($term) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-6 col-md-3">
                <label class="form-label small" for="gradCenter">กลุ่มเรียน / ศกร.</label>
                <select class="form-select" id="gradCenter" name="center_id">
                    <option value="">ทุกกลุ่มเรียน</option>
                    <?php foreach ($centers as $center): ?>
                    <option value="<?= (int)$center['id'] ?>" <?= (int)$filters['center_id'] === (int)$center['id'] ? 'selected' : '' ?>><?= e($center['center_name']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-12 col-md-3">
                <label class="form-label small" for="gradSearch">ค้นหา</label>
                <input class="form-control" type="search" id="gradSearch" name="search" maxlength="100" value="<?= e($filters['search']) ?>" placeholder="ชื่อ หรือรหัสนักศึกษา">
            </div>
            <div class="col-6 col-md-2">
                <label class="form-label small" for="gradTrack">สถานะติดตาม</label>
                <select class="form-select" id="gradTrack" name="tracking_status">
                    <?php foreach (['' => 'ทั้งหมด', 'tracked' => 'ติดตามแล้ว', 'untracked' => 'ยังไม่ติดตาม'] as $value => $label): ?>
                    <option value="<?= $value ?>" <?= $filters['tracking_status'] === $value ? 'selected' : '' ?>><?= $label ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-6 col-md-2 d-flex gap-2">
                <button class="btn btn-primary flex-grow-1"><i class="bi bi-funnel me-1"></i>กรอง</button>
                <?php if ($filters['search'] !== '' || !empty($filters['center_id']) || $filters['tracking_status'] !== ''): ?>
                <a class="btn btn-outline-secondary" href="<?= e(url('graduates')) ?>" title="ล้างตัวกรอง" aria-label="ล้างตัวกรอง"><i class="bi bi-arrow-counterclockwise"></i></a>
                <?php endif; ?>
            </div>
        </div>
    </form>

    <p class="small d-none" id="graduateFilterStatus" role="status"></p>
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
