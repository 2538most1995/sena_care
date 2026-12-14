<?php if (!defined('APP_ROOT')) die(); ?>
<div class="d-flex flex-wrap justify-content-between align-items-start gap-2 mb-3">
    <div>
        <span class="soft-badge soft-badge-navy mb-1">แบบสำรวจผู้เรียนรายบุคคล · ครั้งที่ <?= (int)$surveyRevision + 1 ?></span>
        <h5 class="fw-bold mb-0"><?= e(($student['prefix'] ?? '') . $student['firstname'] . ' ' . $student['lastname']) ?></h5>
        <div class="small text-muted">
            <?= e($student['student_code']) ?> · <?= e(educationLevelName($student['education_level'] ?? '')) ?> · <?= e($student['center_name'] ?? '-') ?>
        </div>
    </div>
    <a href="<?= e(url('students/' . (int)$student['id'])) ?>" class="btn btn-sm btn-outline-secondary rounded-pill px-3">
        <i class="bi bi-person me-1"></i>ดูโปรไฟล์
    </a>
</div>

<?php if ($readOnly && !isExecutive()): ?>
<div class="alert alert-warning border-0 rounded-3 small mb-3"><i class="bi bi-lock me-1"></i>ปิดรับการสำรวจสำหรับศกร.นี้ตามช่วงเวลาที่อำเภอกำหนด</div>
<?php endif; ?>

<?php if ($survey): ?>
<div class="alert alert-success border-0 rounded-3 small py-2 px-3 mb-3 d-flex justify-content-between align-items-center gap-2 flex-wrap">
    <span><i class="bi bi-check-circle-fill me-1"></i>สำรวจล่าสุดครั้งที่ <?= (int)$survey['revision'] ?> · <?= e(thaiDateTime($survey['surveyed_at'])) ?></span>
    <a href="<?= e(url('surveys/view/' . (int)$survey['id'])) ?>" class="fw-semibold text-decoration-none">ดูคำตอบเดิม →</a>
</div>
<?php endif; ?>

<?php if (!$readOnly): ?>
<form method="post" action="<?= e(url('surveys/' . (int)$student['id'] . '?term_id=' . (int)$termId)) ?>" data-survey-ajax-form data-student-id="<?= (int)$student['id'] ?>">
    <?= csrfField() ?>
    <input type="hidden" name="term_id" value="<?= (int)$termId ?>">
    <input type="hidden" name="revision" value="<?= (int)$surveyRevision ?>">
    <?php include APP_ROOT . '/app/views/assessments/fields.php'; ?>
    <div class="mb-3">
        <label class="form-label fw-semibold small" for="surveyNoteEmbed_<?= (int)$student['id'] ?>">บันทึกเพิ่มเติม (ถ้ามี)</label>
        <textarea class="form-control" id="surveyNoteEmbed_<?= (int)$student['id'] ?>" name="note" maxlength="10000" rows="2" placeholder="เช่น ทำงานกะเช้า สะดวกมาพบกลุ่มวันอาทิตย์ หรือรับใบงานผ่าน LINE"><?= e(is_string($draft['note'] ?? null) ? $draft['note'] : ($survey['note'] ?? '')) ?></textarea>
    </div>
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 pt-2 border-top">
        <span class="small text-muted"><i class="bi bi-clock-history me-1"></i>บันทึกเป็นประวัติครั้งใหม่ไม่ทับของเดิม</span>
        <button type="submit" class="btn btn-primary px-4 fw-semibold">
            <i class="bi bi-check2-circle me-1"></i>บันทึกผลสำรวจ
        </button>
    </div>
</form>
<?php elseif (!$surveyHistory): ?>
<p class="text-muted small mb-0">ยังไม่มีประวัติการสำรวจในภาคเรียนนี้</p>
<?php endif; ?>
