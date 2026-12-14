<?php if (!defined('APP_ROOT')) die(); $section=null; $sectionIndex=0; ?>
<?php foreach ($questions as $q): $value=$answersMap[$q['id']]??null;
$required = $q['required'] && empty($assessmentOptional);
if ($q['section_name']!==$section): $section=$q['section_name']; $sectionIndex++; ?>
<div class="survey-section-head <?= $sectionIndex > 1 ? 'mt-4 pt-3 border-top' : '' ?>">
    <span class="survey-section-num"><?= $sectionIndex ?></span>
    <h5 class="fw-bold mb-0 text-primary"><?= e($section) ?></h5>
</div>
<?php endif; ?>
<fieldset class="survey-question-block mb-4"><legend class="fs-6 fw-semibold mb-2"><?= e($q['question_text']) ?> <?= $required?'<span class="text-danger">*</span>':'' ?></legend>
<?php if (in_array($q['question_type'],['radio','checkbox','yes_no'],true)):
    $options=$q['question_type']==='yes_no'?['ใช่','ไม่ใช่']:(json_decode($q['options_json']??'[]',true)?:[]);
    $selected=$q['question_type']==='checkbox'?(is_array($value)?$value:(json_decode($value??'[]',true)?:[])):[$value]; ?>
    <div class="survey-choice-grid">
    <?php foreach($options as $i=>$option): $inputId='sq_'.$q['id'].'_'.$i; ?>
    <label class="survey-choice-tile" for="<?= e($inputId) ?>">
        <input class="form-check-input" type="<?= $q['question_type']==='checkbox'?'checkbox':'radio' ?>" name="answers[<?= e($q['id']) ?>]<?= $q['question_type']==='checkbox'?'[]':'' ?>" id="<?= e($inputId) ?>" value="<?= e($option) ?>" <?= in_array($option,$selected,true)?'checked':'' ?> <?= $required&&$q['question_type']!=='checkbox'?'required':'' ?>>
        <span class="survey-choice-label"><?= e($option) ?></span>
    </label>
    <?php endforeach; ?></div>
<?php elseif ($q['question_type']==='select'): ?>
<select aria-label="<?= e($q['question_text']) ?>" name="answers[<?= e($q['id']) ?>]" class="form-select" <?= $required?'required':'' ?>>
    <option value="">เลือกคำตอบ</option>
    <?php foreach (json_decode($q['options_json'] ?? '[]', true) ?: [] as $option): ?>
        <option value="<?= e($option) ?>" <?= $value === $option ? 'selected' : '' ?>><?= e($option) ?></option>
    <?php endforeach; ?>
</select>
<?php elseif ($q['question_type']==='textarea'): ?>
<textarea aria-label="<?= e($q['question_text']) ?>" name="answers[<?= e($q['id']) ?>]" class="form-control" rows="2" maxlength="<?= (int)($q['max_length'] ?? 10000) ?>" <?= $required?'required':'' ?>><?= e(is_scalar($value)?(string)$value:'') ?></textarea>
<?php else: ?>
<input aria-label="<?= e($q['question_text']) ?>" name="answers[<?= e($q['id']) ?>]" type="<?= $q['question_type']==='number'?'number':'text' ?>" class="form-control" value="<?= e(is_scalar($value)?(string)$value:'') ?>" <?= $q['question_type']==='number'?'min="0"':'' ?> <?= $required?'required':'' ?>>
<?php endif; ?></fieldset>
<?php endforeach; ?>
