<?php
if (!defined('APP_ROOT')) die();
$allTerms = $filters['term'] === 'all';
$unit = $allTerms ? 'รายการ' : 'คน';
$summaryCards = [
    ['', '', 'ผู้จบทั้งหมด', $trackingSummary['total'], true],
    ['is-sage', '', 'ติดตามแล้ว', $trackingSummary['tracked'], true],
    ['is-sand', '', 'ยังไม่ติดตาม', $trackingSummary['untracked'], true],
    ['', 'bi-mortarboard-fill text-primary', 'ศึกษาต่อ', $trackingSummary['outcomes']['study'], false],
    ['', 'bi-briefcase-fill text-success', 'ประกอบอาชีพ', $trackingSummary['outcomes']['career'], false],
    ['', 'bi-people-fill text-secondary', 'พัฒนาตนเอง', $trackingSummary['outcomes']['development'], false],
];
?>
<section class="mb-3" aria-label="สรุปผลผู้สำเร็จการศึกษา">
    <div class="grad-kpi-grid"
         data-summary-total="<?= (int)$trackingSummary['total'] ?>"
         data-summary-tracked="<?= (int)$trackingSummary['tracked'] ?>"
         data-summary-untracked="<?= (int)$trackingSummary['untracked'] ?>">
        <?php foreach ($summaryCards as [$tone, $icon, $label, $count, $showUnit]): ?>
        <div class="grad-kpi-card <?= e($tone) ?>">
            <div class="grad-kpi-label">
                <?php if ($icon): ?><i class="bi <?= e($icon) ?> me-1" aria-hidden="true"></i><?php endif; ?>
                <?= e($label) ?>
            </div>
            <div class="grad-kpi-val">
                <?= number_format($count) ?>
                <?php if ($showUnit): ?><span class="small fw-normal opacity-75"><?= $unit ?></span><?php endif; ?>
            </div>
        </div>
        <?php endforeach; ?>
    </div>
</section>

<?php if (!$roster['data']): ?>
    <div class="card border-0 shadow-sm rounded-4 p-5 text-center text-muted">
        <i class="bi bi-award fs-1 d-block mb-2 text-secondary opacity-50"></i>
        <p class="fw-semibold text-dark mb-1">ไม่พบผู้สำเร็จการศึกษาตามตัวกรอง</p>
        <?php if (isAdmin() && !$filters['center_id'] && !$trackingSummary['total']): ?>
        <small class="d-block">กด "ดึงข้อมูล API" ด้านบนเพื่อนำเข้าข้อมูลผู้สำเร็จการศึกษา</small>
        <?php else: ?>
        <small class="d-block">ลองเปลี่ยนคำค้นหา ภาคเรียน หรือสถานะการติดตาม</small>
        <?php endif; ?>
    </div>
<?php else: ?>
<div class="split-workspace">
    <div>
        <div class="d-flex justify-content-between align-items-center mb-2 px-1">
            <span class="small text-muted">พบ <?= number_format($roster['total']) ?> <?= $unit ?> · <?= $allTerms ? 'ทุกภาคเรียน' : 'ภาคเรียน ' . e($filters['term']) ?></span>
            <span class="small text-muted d-none d-lg-inline">คลิกรายชื่อเพื่อบันทึกผลด้านขวา</span>
        </div>

        <div class="roster-card-list">
            <?php foreach ($roster['data'] as $g):
                $count = (int)$g['tracking_count'];
                $panelUrl = url('graduates/' . $g['id']);
            ?>
            <div class="roster-card <?= $count ? 'is-muted' : '' ?>" data-graduate-id="<?= (int)$g['id'] ?>">
                <div class="roster-card-main">
                    <div class="avatar avatar-sm <?= $count ? 'bg-light text-secondary' : 'bg-primary-subtle text-primary' ?> fw-bold flex-shrink-0">
                        <?= e(avatarInitial($g['full_name'] ?? '')) ?>
                    </div>
                    <div class="roster-card-info">
                        <div class="roster-card-title-row">
                            <a class="roster-card-name" href="<?= e($panelUrl) ?>" data-panel-url="<?= e($panelUrl) ?>" aria-controls="graduatePanelModal">
                                <?= e($g['full_name']) ?>
                            </a>
                            <span data-tracking-status>
                                <?php if ($count): ?>
                                <span class="soft-badge soft-badge-sage">ติดตามแล้ว <?= $count ?> ครั้ง</span>
                                <?php else: ?>
                                <span class="soft-badge soft-badge-sand">ยังไม่ติดตาม</span>
                                <?php endif; ?>
                            </span>
                        </div>
                        <div class="roster-card-meta">
                            <span><?= e($g['student_code']) ?></span>
                            <span>· <?= e($g['level_label'] ?: '-') ?></span>
                            <span>· จบ <?= e($g['graduation_term']) ?></span>
                            <?php if (!empty($g['group_name'])): ?>
                            <span>· <?= e($g['group_name']) ?></span>
                            <?php endif; ?>
                            <?php if ($count && !empty($g['latest_tracked_at'])): ?>
                            <span data-tracking-latest>· ล่าสุด <?= e(thaiDateTime($g['latest_tracked_at'])) ?></span>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
                <div class="roster-card-actions">
                    <a class="btn btn-sm <?= $count ? 'btn-outline-primary' : 'btn-primary' ?>"
                       href="<?= e($panelUrl) ?>"
                       data-panel-url="<?= e($panelUrl) ?>"
                       aria-controls="graduatePanelModal"
                       aria-label="<?= e((hasRole('executive') ? 'ดูผลการติดตาม: ' : 'จัดการผลการติดตาม: ') . $g['full_name']) ?>">
                        <?php if (hasRole('executive')): ?>
                            <i class="bi bi-eye me-1"></i>ดูผล
                        <?php elseif ($count): ?>
                            <i class="bi bi-eye me-1"></i>ดูหลักฐาน
                        <?php else: ?>
                            บันทึกผล <i class="bi bi-arrow-right ms-1"></i>
                        <?php endif; ?>
                    </a>
                </div>
            </div>
            <?php endforeach; ?>
        </div>

        <div class="mt-3"><?= paginationHtml($roster['page'], $roster['total_pages'], url('graduates'), ['term' => $filters['term'], 'search' => $filters['search'], 'center_id' => $filters['center_id'], 'tracking_status' => $filters['tracking_status']]) ?></div>
    </div>

    <aside class="split-detail-panel d-none d-lg-block" id="graduateSplitPanel" aria-live="polite">
        <div class="text-center text-muted py-5">
            <i class="bi bi-award fs-2 d-block mb-2 text-primary opacity-50"></i>
            <div class="fw-semibold text-dark mb-1">เลือกผู้สำเร็จการศึกษาทางซ้าย</div>
            <div class="small">เพื่อบันทึกผลการนำวุฒิไปใช้หรือดูรูปหลักฐานได้ทันที</div>
        </div>
    </aside>
</div>
<?php endif; ?>
