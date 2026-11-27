<?php if (!defined('APP_ROOT')) die(); ?>
<div class="mb-3">
    <label class="form-label" for="visitSummary">สิ่งที่พบจากการเยี่ยม <?= isset($visit) ? '' : '<span class="text-danger">*</span>' ?></label>
    <textarea id="visitSummary" name="summary" class="form-control" rows="3" maxlength="10000" <?= isset($visit) ? '' : 'required' ?>
              placeholder="เช่น พบผู้เรียนที่บ้านหลังเลิกงาน ผู้เรียนอธิบายวิธีเรียนและการส่งงานในช่วงที่ผ่านมา"><?= e($visit['summary'] ?? '') ?></textarea>
</div>
<div class="mb-3">
    <label class="form-label" for="visitProblem">อุปสรรคที่พบหรือข้อสังเกตของครู</label>
    <textarea id="visitProblem" name="problem" class="form-control" rows="2" maxlength="10000"
              placeholder="เช่น เวลาเรียนชนกับกะงาน หรือจุดที่ใช้อินเทอร์เน็ตไม่สะดวก"><?= e($visit['problem'] ?? '') ?></textarea>
</div>
<div class="mb-3">
    <label class="form-label" for="visitNeed">ความช่วยเหลือที่ผู้เรียนขอหรือได้ตกลงกัน</label>
    <textarea id="visitNeed" name="student_need" class="form-control" rows="2" maxlength="10000"
              placeholder="เช่น นัดส่งงานนอกเวลาเรียน หรือใช้คอมพิวเตอร์ที่ ศกร."><?= e($visit['student_need'] ?? '') ?></textarea>
</div>
<div class="mb-4">
    <label class="form-label" for="visitRecommendation">แนวทางช่วยเหลือและสิ่งที่ครูจะติดตามต่อ</label>
    <textarea id="visitRecommendation" name="teacher_recommendation" class="form-control" rows="3" maxlength="10000"
              placeholder="เช่น นัดตรวจงานชดเชยและโทรติดตามหลังผู้เรียนเปลี่ยนกะงาน"><?= e($visit['teacher_recommendation'] ?? '') ?></textarea>
</div>

<?php if ($questions): ?>
<details class="border rounded-3 p-3 mb-4">
    <summary class="fw-semibold">รายละเอียดสภาพบ้านและสภาพแวดล้อมเพิ่มเติม (ถ้ามี)</summary>
    <?php
    $answersMap ??= [];
    $assessmentOptional = true;
    include APP_ROOT . '/app/views/assessments/fields.php';
    ?>
</details>
<?php endif; ?>
