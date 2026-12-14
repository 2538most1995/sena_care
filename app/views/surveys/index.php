<?php
if (!defined('APP_ROOT')) die();
$summary = $rosterSummary ?? ['total' => $roster['total'], 'surveyed' => 0, 'not_surveyed' => 0, 'survey_pct' => 0];
$chipBase = array_filter([
    'term_id'   => $termId,
    'search'    => $filters['search'] ?? '',
    'center_id' => !empty($filters['center_id']) ? (int)$filters['center_id'] : '',
    'level'     => $filters['level'] ?? '',
], static fn($v) => $v !== '' && $v !== null);
$chipUrl = static function (string $status) use ($chipBase): string {
    $q = $chipBase;
    if ($status !== '') $q['survey_status'] = $status;
    return url('surveys') . ($q ? '?' . http_build_query($q) : '');
};
?>
<div class="container-fluid px-3 px-md-4 py-3">
    <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-2 mb-3">
        <div>
            <h4 class="fw-bold mb-1"><i class="bi bi-clipboard2-data text-primary me-2"></i>สำรวจผู้เรียนรายบุคคล</h4>
            <p class="text-muted small mb-0">สอบถามความพร้อม เวลาเรียน และสิ่งที่ผู้เรียนต้องการให้ครูช่วยในภาคเรียนนี้</p>
        </div>
    </div>

    <!-- Calm Progress Strip -->
    <div class="card border-0 shadow-sm rounded-4 mb-3">
        <div class="card-body p-3 p-md-4 d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3">
            <div class="d-flex align-items-center gap-3">
                <div class="avatar avatar-md bg-primary-subtle text-primary flex-shrink-0">
                    <i class="bi bi-clipboard2-check-fill"></i>
                </div>
                <div>
                    <div class="fw-bold text-dark">สำรวจแล้ว <?= number_format($summary['surveyed']) ?> / <?= number_format($summary['total']) ?> คน <span class="badge bg-primary-subtle text-primary rounded-pill ms-1"><?= (int)$summary['survey_pct'] ?>%</span></div>
                    <div class="small text-muted">เหลือยังไม่สำรวจ <?= number_format($summary['not_surveyed']) ?> คน</div>
                </div>
            </div>
            <div style="min-width:200px;max-width:300px;width:100%;">
                <div class="progress" style="height:8px;">
                    <div class="progress-bar bg-primary" style="width:<?= min(100, (int)$summary['survey_pct']) ?>%"></div>
                </div>
            </div>
        </div>
    </div>

    <!-- 1-Tap Status Chips -->
    <div class="filter-chips mb-3" role="navigation" aria-label="สถานะการสำรวจ">
        <a href="<?= e($chipUrl('not_surveyed')) ?>" class="filter-chip <?= ($filters['survey_status'] ?? '') === 'not_surveyed' ? 'active' : '' ?>">
            <span>ยังไม่สำรวจ</span><span class="chip-cnt"><?= number_format($summary['not_surveyed']) ?></span>
        </a>
        <a href="<?= e($chipUrl('surveyed')) ?>" class="filter-chip <?= ($filters['survey_status'] ?? '') === 'surveyed' ? 'active' : '' ?>">
            <span>สำรวจแล้ว</span><span class="chip-cnt"><?= number_format($summary['surveyed']) ?></span>
        </a>
        <a href="<?= e($chipUrl('')) ?>" class="filter-chip <?= empty($filters['survey_status']) ? 'active' : '' ?>">
            <span>ทั้งหมด</span><span class="chip-cnt"><?= number_format($summary['total']) ?></span>
        </a>
    </div>

    <form method="get" action="<?= e(url('surveys')) ?>" class="card card-body border-0 shadow-sm rounded-4 mb-4">
        <div class="filter-grid">
            <div><label class="form-label" for="surveySearch">ค้นหาผู้เรียน</label><input class="form-control" id="surveySearch" name="search" placeholder="ชื่อ, นามสกุล หรือรหัสนักศึกษา" value="<?= e($filters['search']) ?>"></div>
            <div><label class="form-label" for="surveyTerm">ภาคเรียน</label><select class="form-select" id="surveyTerm" name="term_id"><?php foreach($terms as $term): ?><option value="<?= $term['id'] ?>" <?= $termId===(int)$term['id']?'selected':'' ?>><?= e($term['term_name']) ?></option><?php endforeach; ?></select></div>
            <div><label class="form-label" for="surveyGroup">กลุ่มเรียน / ศกร.</label><select class="form-select" id="surveyGroup" name="center_id"><option value="">ทุกกลุ่มเรียน</option><?php foreach($centers as $center): ?><option value="<?= $center['id'] ?>" <?= (int)$filters['center_id']===(int)$center['id']?'selected':'' ?>><?= e($center['center_name']) ?></option><?php endforeach; ?></select></div>
            <div><label class="form-label" for="surveyLevel">ระดับการศึกษา</label><select class="form-select" id="surveyLevel" name="level"><?php foreach([''=>'ทุกระดับ','primary'=>'ประถมศึกษา','lower_secondary'=>'มัธยมศึกษาตอนต้น','upper_secondary'=>'มัธยมศึกษาตอนปลาย'] as $value=>$label): ?><option value="<?= $value ?>" <?= $filters['level']===$value?'selected':'' ?>><?= $label ?></option><?php endforeach; ?></select></div>
            <div><label class="form-label" for="surveyState">สถานะสำรวจ</label><select class="form-select" id="surveyState" name="survey_status"><?php foreach([''=>'ทั้งหมด','not_surveyed'=>'ยังไม่สำรวจ','surveyed'=>'สำรวจแล้ว'] as $value=>$label): ?><option value="<?= $value ?>" <?= $filters['survey_status']===$value?'selected':'' ?>><?= $label ?></option><?php endforeach; ?></select></div>
            <div class="filter-actions"><button class="btn btn-primary"><i class="bi bi-funnel me-1"></i>กรอง</button><a class="btn btn-outline-secondary" href="<?= e(url('surveys')) ?>">ล้างตัวกรอง</a></div>
        </div>
    </form>

    <p class="small text-muted mb-2">แสดงผล <?= number_format($roster['total']) ?> คน</p>
    <div class="card border-0 shadow-sm rounded-4 overflow-hidden">
        <?php if (!$roster['data']): ?>
            <div class="empty-state py-5 px-3 text-center">
                <i class="bi bi-clipboard2-check fs-1 text-muted d-block mb-2"></i>
                <p class="text-muted mb-0">ไม่พบผู้เรียนตามเงื่อนไขที่เลือก</p>
            </div>
        <?php else: ?>
        <div class="table-responsive"><table class="table table-hover align-middle mb-0 records-table surveys-table"><thead><tr><th class="ps-4">ผู้เรียน</th><th>กลุ่มเรียน / ครู</th><th>สถานะสำรวจ</th><th class="text-end pe-4">ดำเนินการ</th></tr></thead><tbody>
        <?php foreach($roster['data'] as $row): $count=(int)($row['survey_count'] ?? 0); $latestId=(int)($row['latest_survey_id'] ?? 0); ?>
        <tr>
            <td class="ps-4">
                <div class="d-flex align-items-center gap-2">
                    <div class="avatar avatar-sm <?= $count ? 'bg-success-subtle text-success' : 'bg-primary-subtle text-primary' ?> fw-bold flex-shrink-0">
                        <?= e(avatarInitial($row['firstname'] ?? '', $row['prefix'] ?? '')) ?>
                    </div>
                    <div>
                        <strong class="text-dark"><?= e($row['prefix'].$row['firstname'].' '.$row['lastname']) ?></strong>
                        <br><small class="text-muted"><?= e($row['student_code']) ?> · <?= e(educationLevelName($row['education_level'])) ?></small>
                    </div>
                </div>
            </td>
            <td><?= e($row['center_name']??'-') ?><br><small class="text-muted"><?= e($row['group_teacher_name'] ?: 'ยังไม่ระบุครูประจำกลุ่ม') ?></small></td>
            <td>
                <?php if ($count): ?>
                    <span class="badge bg-success rounded-pill"><i class="bi bi-check-circle me-1"></i>สำรวจแล้ว <?= $count ?> ครั้ง</span>
                    <?php if (!empty($row['last_survey_at'])): ?><br><small class="text-muted">ล่าสุด <?= e(thaiDateTime($row['last_survey_at'])) ?></small><?php endif; ?>
                <?php else: ?>
                    <span class="badge bg-secondary rounded-pill">ยังไม่สำรวจ</span>
                <?php endif; ?>
            </td>
            <td class="text-end pe-4">
                <div class="action-buttons justify-content-end gap-1 flex-wrap">
                    <?php if ($latestId): ?>
                        <a class="btn btn-sm btn-outline-secondary" href="<?= e(url('surveys/view/'.$latestId)) ?>"><i class="bi bi-eye me-1"></i>ดูผล</a>
                    <?php endif; ?>
                    <?php if (canCreateSurveyForCenter((int)($row['learning_center_id'] ?? 0))): ?>
                        <a class="btn btn-sm <?= $count?'btn-outline-primary':'btn-primary' ?>" href="<?= e(url('surveys/'.$row['id'].'?term_id='.$termId)) ?>"><i class="bi <?= $count?'bi-plus-lg':'bi-clipboard2-check' ?> me-1"></i><?= $count?'สำรวจเพิ่ม':'เริ่มสำรวจ' ?></a>
                    <?php elseif (isTeacher()): ?>
                        <button type="button" class="btn btn-sm btn-outline-secondary" disabled title="ปิดรับการสำรวจสำหรับศกร.นี้"><i class="bi bi-lock me-1"></i>ปิดรับ</button>
                    <?php endif; ?>
                    <?php if ($latestId && canCancelRecords()): ?>
                    <form method="post" action="<?= e(url('surveys/cancel/'.$latestId)) ?>" class="d-inline" onsubmit="return confirm('ยืนยันยกเลิกการสำรวจครั้งล่าสุด? รายการนี้จะถูกนำออกจากประวัติ');">
                        <?= csrfField() ?>
                        <button class="btn btn-sm btn-outline-danger btn-icon" title="ยกเลิกการสำรวจล่าสุด" aria-label="ยกเลิกการสำรวจล่าสุด" data-bs-toggle="tooltip" data-bs-placement="top"><i class="bi bi-x-circle"></i></button>
                    </form>
                    <?php endif; ?>
                </div>
            </td>
        </tr>
        <?php endforeach; ?>
        </tbody></table></div>
        <?php endif; ?>
    </div>
    <div class="mt-3"><?= paginationHtml($roster['page'],$roster['total_pages'],url('surveys'),$filters) ?></div>
</div>
