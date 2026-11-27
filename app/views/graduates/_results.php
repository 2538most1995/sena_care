<?php
if (!defined('APP_ROOT')) die();
$allTerms = $filters['term'] === 'all';
$unit = $allTerms ? 'รายการ' : 'คน';
?>
<section class="mb-4" aria-labelledby="graduateSummaryTitle">
    <h5 class="fw-bold mb-3" id="graduateSummaryTitle">
        <?= $allTerms ? 'สรุปทุกภาคเรียน' : 'สรุปภาคเรียน ' . e($filters['term']) ?>
    </h5>
    <div class="row g-2 g-md-3">
        <?php foreach ([
            'total' => ['primary', 'bi-award-fill', 'ผู้สำเร็จการศึกษาทั้งหมด'],
            'tracked' => ['success', 'bi-clipboard2-check-fill', 'ติดตามแล้ว'],
            'untracked' => ['warning', 'bi-hourglass-split', 'ยังไม่ได้ติดตาม'],
        ] as $key => [$color, $icon, $label]): ?>
        <div class="<?= $key === 'total' ? 'col-12' : 'col-6' ?> col-sm-4">
            <div class="stat-card stat-card-<?= $color ?> flex-row align-items-center gap-2 gap-lg-3">
                <div class="stat-icon mb-0" aria-hidden="true"><i class="bi <?= $icon ?>"></i></div>
                <div>
                    <div class="stat-label"><?= $label ?></div>
                    <div class="stat-value mb-0"><?= number_format($trackingSummary[$key]) ?> <span class="fs-6 text-muted fw-normal"><?= $unit ?></span></div>
                </div>
            </div>
        </div>
        <?php endforeach; ?>
    </div>
</section>

<section class="mb-4" aria-labelledby="graduateOutcomesTitle">
    <h5 class="fw-bold mb-1" id="graduateOutcomesTitle">ผลลัพธ์หลังสำเร็จการศึกษา</h5>
    <p class="text-muted small mb-3">นับจากผลการติดตามที่ยังมีผล <?= $allTerms ? 'หนึ่งรายการ' : 'หนึ่งคน' ?>อาจอยู่ได้หลายหมวด</p>
    <div class="row g-2 g-md-3">
        <?php foreach ([
            'study' => ['primary', 'bi-mortarboard-fill'],
            'career' => ['success', 'bi-briefcase-fill'],
            'development' => ['info', 'bi-people-fill'],
        ] as $key => [$color, $icon]): ?>
        <div class="col-12 col-md-4">
            <div class="stat-card stat-card-<?= $color ?> flex-row align-items-center gap-2 gap-lg-3">
                <div class="stat-icon mb-0" aria-hidden="true"><i class="bi <?= $icon ?>"></i></div>
                <div>
                    <div class="stat-label"><?= e(Graduate::OUTCOME_LABELS[$key]) ?></div>
                    <div class="stat-value mb-0"><?= number_format($trackingSummary['outcomes'][$key]) ?> <span class="fs-6 text-muted fw-normal"><?= $unit ?></span></div>
                </div>
            </div>
        </div>
        <?php endforeach; ?>
    </div>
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
