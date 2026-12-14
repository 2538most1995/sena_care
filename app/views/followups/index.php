<?php
if (!defined('APP_ROOT')) die();
$baseUrl = rtrim((require APP_ROOT . '/app/config/config.php')['app_url'], '/');
$followups = $followupsData['data'] ?? [];
$total = $followupsData['total'] ?? 0;
$page = $followupsData['page'] ?? 1;
$totalPages = $followupsData['total_pages'] ?? 1;
?>
<div class="container-fluid px-3 px-md-4 py-3">

    <!-- Header -->
    <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3 mb-4">
        <div>
            <h4 class="fw-bold mb-1"><i class="bi bi-clipboard2-check text-warning me-2"></i>การติดตามช่วยเหลือผู้เรียน</h4>
            <p class="text-muted small mb-0">รายการและสถานะการดำเนินการช่วยเหลือผู้เรียนที่มีความเสี่ยง (ทั้งหมด <?= number_format($total) ?> รายการ)</p>
        </div>
        <div class="d-flex gap-2">
            <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#createFollowupModal">
                <i class="bi bi-plus-circle me-1"></i> เพิ่มรายการติดตาม
            </button>
        </div>
    </div>

    <!-- 1-Tap Status Chips -->
    <div class="filter-chips mb-3" role="navigation" aria-label="กรองสถานะงานติดตาม">
        <?php foreach (['' => 'ทั้งหมด', 'pending' => 'รอดำเนินการ', 'in_progress' => 'กำลังดำเนินการ', 'completed' => 'เสร็จสิ้น'] as $stVal => $stLabel): ?>
        <a href="<?= e($baseUrl . '/followups' . ($stVal !== '' ? '?status=' . urlencode($stVal) : '')) ?>" class="filter-chip <?= ($filters['status'] ?? '') === $stVal ? 'active' : '' ?>">
            <span><?= e($stLabel) ?></span>
        </a>
        <?php endforeach; ?>
    </div>

    <!-- Filters -->
    <div class="card border-0 shadow-sm rounded-4 mb-4">
        <div class="card-body p-3 p-md-4">
            <form method="GET" action="<?= $baseUrl ?>/followups" class="row g-3">
                <div class="col-6 col-md-3">
                    <label class="form-label small fw-semibold text-secondary">สถานะ</label>
                    <select name="status" class="form-select">
                        <option value="">ทั้งหมด</option>
                        <option value="pending" <?= ($filters['status'] ?? '') === 'pending' ? 'selected' : '' ?>>รอดำเนินการ</option>
                        <option value="in_progress" <?= ($filters['status'] ?? '') === 'in_progress' ? 'selected' : '' ?>>กำลังดำเนินการ</option>
                        <option value="completed" <?= ($filters['status'] ?? '') === 'completed' ? 'selected' : '' ?>>เสร็จสิ้น</option>
                    </select>
                </div>

                <div class="col-6 col-md-3">
                    <label class="form-label small fw-semibold text-secondary">ระดับความสำคัญ</label>
                    <select name="priority" class="form-select">
                        <option value="">ทุกระดับ</option>
                        <option value="urgent" <?= ($filters['priority'] ?? '') === 'urgent' ? 'selected' : '' ?>>เร่งด่วน</option>
                        <option value="high" <?= ($filters['priority'] ?? '') === 'high' ? 'selected' : '' ?>>สูง</option>
                        <option value="normal" <?= ($filters['priority'] ?? '') === 'normal' ? 'selected' : '' ?>>ปกติ</option>
                        <option value="low" <?= ($filters['priority'] ?? '') === 'low' ? 'selected' : '' ?>>ต่ำ</option>
                    </select>
                </div>

                <div class="col-12 col-md-2 d-flex align-items-end gap-2">
                    <button type="submit" class="btn btn-primary w-100"><i class="bi bi-funnel me-1"></i>กรอง</button>
                    <?php if (!empty(array_filter($filters))): ?>
                        <a href="<?= $baseUrl ?>/followups" class="btn btn-outline-secondary" title="ล้างตัวกรอง" aria-label="ล้างตัวกรอง"><i class="bi bi-arrow-counterclockwise"></i></a>
                    <?php endif; ?>
                </div>
            </form>
        </div>
    </div>

    <!-- Followup Checklist Card -->
    <div class="card border-0 shadow-sm rounded-4 overflow-hidden">
        <?php if (empty($followups)): ?>
        <div class="empty-state py-5 px-3 text-center">
            <div class="empty-state-icon bg-warning-subtle text-warning mx-auto mb-2">
                <i class="bi bi-check2-square fs-4"></i>
            </div>
            <p class="fw-medium text-dark mb-1">ไม่พบรายการติดตามช่วยเหลือ</p>
            <p class="text-muted small mb-0">กดปุ่ม “เพิ่มรายการติดตาม” ด้านบนเพื่อสร้างงานติดตามใหม่</p>
        </div>
        <?php else: ?>
        <div class="card-body p-3 p-md-4">
            <div class="followup-checklist">
                <?php foreach ($followups as $f): ?>
                    <?php
                        $isDone = ($f['status'] === 'completed');
                        $isOverdue = !$isDone && !empty($f['due_date']) && strtotime($f['due_date']) < strtotime('today');
                        $stripeCls = $isDone ? 'stripe-done' : (in_array($f['priority'] ?? '', ['urgent', 'high'], true) || $isOverdue ? 'stripe-urgent' : 'stripe-normal');
                    ?>
                    <div class="followup-task-card <?= $stripeCls ?>">
                        <div class="min-w-0 flex-grow-1">
                            <div class="d-flex flex-wrap align-items-center gap-2 mb-1">
                                <?= priorityBadge($f['priority']) ?>
                                <?= statusBadge($f['status'], 'followup') ?>
                                <?php if (!empty($f['due_date'])): ?>
                                    <span class="small <?= $isOverdue ? 'text-danger fw-bold' : 'text-muted' ?>">
                                        <i class="bi bi-calendar-event me-1"></i><?= e(thaiDate($f['due_date'], 'short')) ?><?= $isOverdue ? ' (เกินกำหนด)' : '' ?>
                                    </span>
                                <?php endif; ?>
                            </div>
                            <div class="fw-bold text-dark <?= $isDone ? 'text-decoration-line-through text-muted' : '' ?>"><?= e($f['title']) ?></div>
                            <?php if (!empty($f['description'])): ?>
                                <div class="small text-muted mt-1"><?= e(truncate($f['description'], 120)) ?></div>
                            <?php endif; ?>
                            <div class="small text-muted mt-2 d-flex flex-wrap gap-3">
                                <a href="<?= $baseUrl ?>/students/<?= $f['student_id'] ?>" class="fw-semibold text-primary text-decoration-none">
                                    <i class="bi bi-person me-1"></i><?= e($f['prefix'] . $f['firstname'] . ' ' . $f['lastname']) ?> (<?= e($f['student_code']) ?>)
                                </a>
                                <span><i class="bi bi-person-badge me-1"></i><?= e(trim(($f['assigned_firstname'] ?? '') . ' ' . ($f['assigned_lastname'] ?? '')) ?: '-') ?></span>
                            </div>
                            <?php if (!empty($f['result'])): ?>
                                <div class="mt-2 small text-success bg-success-subtle rounded-3 px-2 py-1 d-inline-block"><i class="bi bi-check2-circle me-1"></i><strong>ผล:</strong> <?= e($f['result']) ?></div>
                            <?php endif; ?>
                        </div>
                        <div class="followup-task-actions flex-shrink-0">
                            <?php if (!$isDone): ?>
                                <button type="button" class="btn btn-sm btn-outline-success fw-semibold" onclick="openUpdateModal(<?= (int)$f['id'] ?>, <?= e(json_encode((string)$f['title'], JSON_UNESCAPED_UNICODE)) ?>)">
                                    <i class="bi bi-check-lg me-1"></i>ทำเสร็จแล้ว / อัปเดต
                                </button>
                            <?php else: ?>
                                <span class="badge rounded-pill bg-success-subtle text-success px-3 py-2"><i class="bi bi-check-all me-1"></i>เสร็จสิ้น</span>
                            <?php endif; ?>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
        <?php endif; ?>

        <?php if ($totalPages > 1): ?>
        <div class="card-footer bg-white border-0 py-3">
            <?= paginationHtml($page, $totalPages, $baseUrl . '/followups', $filters) ?>
        </div>
        <?php endif; ?>
    </div>
</div>

<!-- Update Status Modal -->
<div class="modal fade" id="updateModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content rounded-4 border-0 shadow">
            <form method="POST" id="updateStatusForm">
                <?= csrfField() ?>
                <div class="modal-header">
                    <h5 class="modal-title fw-bold" id="modalTitle">อัปเดตสถานะการติดตาม</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">สถานะ</label>
                        <select name="status" class="form-select" required>
                            <option value="in_progress">กำลังดำเนินการ</option>
                            <option value="completed" selected>ดำเนินการเสร็จสิ้น</option>
                            <option value="cancelled">ยกเลิก</option>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">บันทึกผลการดำเนินการ / รายละเอียดการช่วยเหลือ</label>
                        <textarea name="result" class="form-control" rows="3" placeholder="ระบุสิ่งที่ได้ดำเนินการช่วยเหลือ เช่น มอบทุนเรียบร้อยแล้ว, ประสานงาน พม. แล้ว..."></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">ยกเลิก</button>
                    <button type="submit" class="btn btn-primary">บันทึกข้อมูล</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Create Followup Modal -->
<div class="modal fade" id="createFollowupModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content rounded-4 border-0 shadow">
            <form method="POST" action="<?= $baseUrl ?>/followups/create">
                <?= csrfField() ?>
                <div class="modal-header">
                    <h5 class="modal-title fw-bold">เพิ่มรายการติดตามช่วยเหลือ</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label small fw-semibold" for="followupStudentFilter">เลือกผู้เรียน <span class="text-danger">*</span></label>
                        <div class="input-group input-group-sm mb-2">
                            <span class="input-group-text bg-white border-end-0"><i class="bi bi-search text-muted"></i></span>
                            <input type="search" id="followupStudentFilter" class="form-control border-start-0" data-filter-select="followupStudentSelect" placeholder="พิมพ์ชื่อ นามสกุล หรือรหัสนักศึกษาเพื่อค้นหา..." autocomplete="off">
                        </div>
                        <select name="student_id" id="followupStudentSelect" class="form-select" required>
                            <option value="">เลือกจากรายชื่อผู้เรียน (<?= number_format(count($studentOptions)) ?> คน)</option>
                            <?php foreach ($studentOptions as $option): ?>
                                <option value="<?= $option['id'] ?>"><?= e($option['student_code'] . ' · ' . ($option['prefix'] ?? '') . $option['firstname'] . ' ' . $option['lastname']) ?></option>
                            <?php endforeach; ?>
                        </select>
                        <div class="form-text small" id="followupStudentCount" aria-live="polite"></div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">หัวข้อการติดตาม <span class="text-danger">*</span></label>
                        <input type="text" name="title" class="form-control" placeholder="เช่น ขอรับทุนการศึกษา, ติดตามการเรียน..." required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">รายละเอียด</label>
                        <textarea name="description" class="form-control" rows="2" placeholder="รายละเอียดเพิ่มเติม"></textarea>
                    </div>
                    <div class="row g-2 mb-3">
                        <div class="col-6">
                            <label class="form-label small fw-semibold">ความสำคัญ</label>
                            <select name="priority" class="form-select">
                                <option value="urgent">เร่งด่วน</option>
                                <option value="high">สูง</option>
                                <option value="normal" selected>ปกติ</option>
                                <option value="low">ต่ำ</option>
                            </select>
                        </div>
                        <div class="col-6">
                            <?php $defaultDueDate = date('Y-m-d', strtotime('+14 days')); ?>
                            <label class="form-label small fw-semibold" for="followupDueDisplay">กำหนดเสร็จ (พ.ศ.)</label>
                            <input type="text" id="followupDueDisplay" class="form-control thai-date" data-target="followupDueIso" readonly value="<?= e(thaiDate($defaultDueDate)) ?>">
                            <input type="hidden" id="followupDueIso" name="due_date" value="<?= e($defaultDueDate) ?>">
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">ยกเลิก</button>
                    <button type="submit" class="btn btn-primary">บันทึก</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
function openUpdateModal(id, title) {
    document.getElementById('modalTitle').innerText = 'อัปเดต: ' + title;
    document.getElementById('updateStatusForm').action = '<?= $baseUrl ?>/followups/' + id + '/update-status';
    new bootstrap.Modal(document.getElementById('updateModal')).show();
}
</script>
