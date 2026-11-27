<?php
if (!defined('APP_ROOT')) die();
$allTerms = $filters['term'] === 'all';
$unit = $allTerms ? 'รายการ' : 'คน';
$cards = [
    ['primary', 'bi-award-fill', 'ผู้สำเร็จการศึกษาทั้งหมด', $trackingSummary['total']],
    ['success', 'bi-clipboard2-check-fill', 'ติดตามแล้ว', $trackingSummary['tracked']],
    ['warning', 'bi-hourglass-split', 'ยังไม่ได้ติดตาม', $trackingSummary['untracked']],
    ['primary', 'bi-mortarboard-fill', Graduate::OUTCOME_LABELS['study'], $trackingSummary['outcomes']['study']],
    ['success', 'bi-briefcase-fill', Graduate::OUTCOME_LABELS['career'], $trackingSummary['outcomes']['career']],
    ['info', 'bi-people-fill', Graduate::OUTCOME_LABELS['development'], $trackingSummary['outcomes']['development']],
];
?>
<section class="mb-4" aria-labelledby="graduateSummaryTitle">
    <h5 class="fw-bold mb-2" id="graduateSummaryTitle">
        <?= $allTerms ? 'สรุปทุกภาคเรียน' : 'สรุปภาคเรียน ' . e($filters['term']) ?>
    </h5>
    <div class="graduate-summary-row gap-2" tabindex="0" role="group" aria-label="การ์ดสรุปผล">
        <?php foreach ($cards as [$color, $icon, $label, $count]): ?>
        <div class="stat-card stat-card-<?= e($color) ?> p-2 p-lg-3 justify-content-between gap-2">
            <div class="stat-label"><?= e($label) ?></div>
            <div class="d-flex align-items-center gap-2">
                <div class="stat-icon mb-0" aria-hidden="true"><i class="bi <?= e($icon) ?>"></i></div>
                <div class="stat-value mb-0"><?= number_format($count) ?> <span class="small text-muted fw-normal"><?= $unit ?></span></div>
            </div>
        </div>
        <?php endforeach; ?>
    </div>
    <p class="text-muted small mt-1 mb-0">ผลลัพธ์อ้างอิงจากการติดตามที่ยังมีผล <?= $allTerms ? 'หนึ่งรายการ' : 'หนึ่งคน' ?>อาจอยู่ได้หลายหมวด</p>
</section>

<p>พบ <?= number_format($roster['total']) ?> <?= $unit ?></p>

<div class="card border-0 shadow-sm">
    <div class="table-responsive">
        <table class="table records-table align-middle mb-0">
            <thead>
                <tr>
                    <th>ผู้สำเร็จการศึกษา</th>
                    <th>ระดับ</th>
                    <th>กลุ่มเรียน</th>
                    <th>ภาคเรียน</th>
                    <th>ผลการติดตาม</th>
                    <th class="text-center">จัดการ</th>
                </tr>
            </thead>
            <tbody>
            <?php foreach ($roster['data'] as $g): $count = (int)$g['tracking_count']; ?>
                <tr data-graduate-id="<?= (int)$g['id'] ?>">
                    <td>
                        <strong><?= e($g['full_name']) ?></strong>
                        <br><small class="text-muted"><?= e($g['student_code']) ?></small>
                    </td>
                    <td><span class="badge bg-light text-dark border"><?= e($g['level_label'] ?: '-') ?></span></td>
                    <td><?= e($g['group_name'] ?: '-') ?></td>
                    <td><?= e($g['graduation_term']) ?></td>
                    <td data-tracking-status>
                        <?php if ($count): ?>
                        <span class="badge bg-success">ติดตามแล้ว <?= $count ?> ครั้ง</span>
                        <?php if (!empty($g['latest_tracked_at'])): ?><br><small class="text-muted">ล่าสุด <?= e(thaiDateTime($g['latest_tracked_at'])) ?></small><?php endif; ?>
                        <?php else: ?>
                        <span class="badge bg-secondary">ยังไม่ติดตาม</span>
                        <?php endif; ?>
                    </td>
                    <td class="text-center">
                        <a class="btn btn-sm <?= $count ? 'btn-outline-primary' : 'btn-primary' ?> btn-icon"
                           href="<?= e(url('graduates/' . $g['id'])) ?>"
                           data-panel-url="<?= e(url('graduates/' . $g['id'])) ?>"
                           aria-haspopup="dialog" aria-controls="graduatePanelModal"
                           aria-label="<?= e((hasRole('executive') ? 'ดูผลการติดตาม: ' : 'จัดการผลการติดตาม: ') . $g['full_name']) ?>"
                           title="<?= hasRole('executive') ? 'ดูรายละเอียด' : 'บันทึกหรือจัดการผลการติดตาม' ?>"
                           data-bs-toggle="tooltip" data-bs-placement="top">
                            <i class="bi <?= hasRole('executive') ? 'bi-eye' : 'bi-clipboard2-check' ?>"></i>
                        </a>
                    </td>
                </tr>
            <?php endforeach; ?>
            <?php if (!$roster['data']): ?>
                <tr>
                    <td colspan="6" class="text-center py-5 text-muted">
                        <i class="bi bi-award fs-1 d-block mb-2 text-secondary opacity-50"></i>
                        <span class="d-block">ไม่พบผู้สำเร็จการศึกษาตามตัวกรอง</span>
                        <?php if (isAdmin() && !$filters['center_id'] && !$trackingSummary['total']): ?>
                        <small class="d-block mt-1">กด "ดึงข้อมูลจาก API" เพื่อนำเข้าข้อมูลผู้สำเร็จการศึกษาของภาคเรียนที่เลือก</small>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<div class="mt-3"><?= paginationHtml($roster['page'], $roster['total_pages'], url('graduates'), ['term' => $filters['term'], 'search' => $filters['search'], 'center_id' => $filters['center_id'], 'tracking_status' => $filters['tracking_status']]) ?></div>
