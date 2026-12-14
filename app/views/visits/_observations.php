<?php if (!defined('APP_ROOT')) die(); ?>
<div class="mb-3">
    <label class="form-label small fw-bold mb-1" for="visitSummary">สิ่งที่พบและแนวทางช่วยเหลือ <?= isset($visit) ? '' : '<span class="text-danger">*</span>' ?></label>
    <div class="d-flex flex-wrap gap-1 mb-2" aria-label="แท็กเติมคำเร็ว">
        <?php foreach (['พบผู้เรียนที่บ้าน เรียบร้อยดี', 'อาศัยกับผู้ปกครอง ครอบครัวสนับสนุน', 'ส่งงานครบตามนัด', 'ทำงานไปด้วยเรียนไปด้วย', 'ต้องการทุนการศึกษา', 'สะดวกส่งงานทาง LINE'] as $tag): ?>
        <button type="button" class="quick-tag-chip" data-quick-tag="<?= e($tag) ?>" data-quick-target="visitSummary"><i class="bi bi-plus"></i><?= e($tag) ?></button>
        <?php endforeach; ?>
    </div>
    <textarea id="visitSummary" name="summary" class="form-control" rows="3" maxlength="10000" <?= isset($visit) ? '' : 'required' ?>
              placeholder="เช่น พบผู้เรียนที่บ้านหลังเลิกงาน มีความตั้งใจเรียน ครอบครัวสนับสนุน สะดวกส่งใบงานทุกวันอาทิตย์"><?= e($visit['summary'] ?? '') ?></textarea>
</div>

<?php $hasExtra = !empty($visit['problem']) || !empty($visit['student_need']) || !empty($visit['teacher_recommendation']); ?>
<details class="visit-extra-details mb-3" <?= $hasExtra ? 'open' : '' ?>>
    <summary><i class="bi bi-plus-circle me-1"></i>เพิ่มรายละเอียดอุปสรรค ความช่วยเหลือ และสภาพบ้านเพิ่มเติม (ถ้ามี)</summary>
    <div class="pt-3 mt-2 border-top">
        <div class="mb-3">
            <label class="form-label small fw-semibold" for="visitProblem">อุปสรรคที่พบหรือข้อสังเกตของครู</label>
            <textarea id="visitProblem" name="problem" class="form-control" rows="2" maxlength="10000"
                      placeholder="เช่น เวลาเรียนชนกับกะงาน หรือจุดที่ใช้อินเทอร์เน็ตไม่สะดวก"><?= e($visit['problem'] ?? '') ?></textarea>
        </div>
        <div class="mb-3">
            <label class="form-label small fw-semibold" for="visitNeed">ความช่วยเหลือที่ผู้เรียนขอหรือได้ตกลงกัน</label>
            <textarea id="visitNeed" name="student_need" class="form-control" rows="2" maxlength="10000"
                      placeholder="เช่น นัดส่งงานนอกเวลาเรียน หรือใช้คอมพิวเตอร์ที่ ศกร."><?= e($visit['student_need'] ?? '') ?></textarea>
        </div>
        <div class="mb-3">
            <label class="form-label small fw-semibold" for="visitRecommendation">แนวทางช่วยเหลือและสิ่งที่ครูจะติดตามต่อ</label>
            <textarea id="visitRecommendation" name="teacher_recommendation" class="form-control" rows="2" maxlength="10000"
                      placeholder="เช่น นัดตรวจงานชดเชยและโทรติดตามหลังผู้เรียนเปลี่ยนกะงาน"><?= e($visit['teacher_recommendation'] ?? '') ?></textarea>
        </div>
        <?php if (!empty($questions)): ?>
        <div class="pt-2 border-top">
            <?php
            $answersMap ??= [];
            $assessmentOptional = true;
            include APP_ROOT . '/app/views/assessments/fields.php';
            ?>
        </div>
        <?php endif; ?>
    </div>
</details>
