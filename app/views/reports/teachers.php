<?php
if (!defined('APP_ROOT')) die();
$baseUrl = rtrim(url(), '/');
$assignedCount = $report ? (int)$report['assigned'] : 0;
$visitedCount = $report ? (int)$report['visitedStudents'] : 0;
$visitPct = $assignedCount > 0 ? round(($visitedCount / $assignedCount) * 100, 1) : 0;
?>
<div class="container-fluid px-3 px-md-4 py-3 teacher-report-page">
    <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-2 mb-3">
        <div>
            <h4 class="fw-bold mb-1"><i class="bi bi-file-earmark-pdf text-primary me-2"></i>รายงานผลการเยี่ยมบ้านรายครู</h4>
            <p class="text-muted small mb-0">สรุปผลการเยี่ยมบ้านประจำกลุ่มพร้อมรูปหลักฐานและช่องลงนาม รองรับ PDF และ Word</p>
        </div>
    </div>

    <?php if($reportError): ?><div class="alert alert-danger border-0 rounded-3" role="alert"><?= e($reportError) ?></div><?php endif; ?>

    <form method="get" action="<?= $baseUrl ?>/reports/teachers" class="card border-0 shadow-sm rounded-4 mb-4">
        <div class="card-body p-3 p-md-4"><div class="row g-3 align-items-end">
            <div class="col-12 col-md-4"><label for="reportTeacher" class="form-label small fw-semibold">ครูผู้รับผิดชอบ</label><select id="reportTeacher" name="teacher_id" class="form-select" required><option value="">เลือกครู</option><?php foreach($teachers as $teacher): ?><option value="<?= $teacher['id'] ?>" <?= $teacherId===$teacher['id']?'selected':'' ?>><?= e(($teacher['prefix']??'').$teacher['firstname'].' '.$teacher['lastname']) ?></option><?php endforeach; ?></select></div>
            <div class="col-12 col-sm-6 col-md-3"><label for="reportTerm" class="form-label small fw-semibold">ภาคเรียน</label><select id="reportTerm" name="term_id" class="form-select" required><?php foreach($terms as $term): ?><option value="<?= $term['id'] ?>" <?= $termId===$term['id']?'selected':'' ?>><?= e($term['term_name']) ?></option><?php endforeach; ?></select></div>
            <div class="col-12 col-sm-6 col-md-5"><label for="reportDirector" class="form-label small fw-semibold">ชื่อผู้อำนวยการ (เว้นว่างเพื่อลงนามภายหลัง)</label><input id="reportDirector" name="director" maxlength="150" class="form-control" placeholder="ระบุชื่อผู้อำนวยการ (ถ้ามี)" value="<?= e($director) ?>"></div>
            <div class="col-12 d-flex flex-wrap gap-2 pt-1">
                <button class="btn btn-primary report-download" type="submit" formaction="<?= e(url('reports/teachers/pdf')) ?>"><i class="bi bi-file-earmark-pdf-fill me-1"></i>ดาวน์โหลด PDF พร้อมรูปแนบ</button>
                <button class="btn btn-outline-primary report-download" type="submit" formaction="<?= e(url('reports/teachers/docx')) ?>"><i class="bi bi-file-earmark-word me-1"></i>ดาวน์โหลด Word</button>
                <button class="btn btn-outline-secondary" type="submit"><i class="bi bi-arrow-clockwise me-1"></i>แสดงสรุป</button>
            </div>
        </div></div>
    </form>

    <?php if($report): ?>
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
        <div class="d-flex align-items-center gap-2">
            <div class="avatar avatar-sm bg-primary-subtle text-primary fw-bold">
                <?= e(avatarInitial($report['teacher']['firstname'] ?? '', $report['teacher']['prefix'] ?? '')) ?>
            </div>
            <div>
                <h5 class="fw-bold mb-0"><?= e(($report['teacher']['prefix'] ?? '') . $report['teacher']['firstname'] . ' ' . $report['teacher']['lastname']) ?></h5>
                <small class="text-muted">ภาคเรียน <?= e($report['term']['term_name']) ?> · เยี่ยมบ้านแล้ว <?= $visitPct ?>%</small>
            </div>
        </div>
        <span class="badge rounded-pill bg-primary-subtle text-primary"><i class="bi bi-check-circle-fill me-1"></i>รูปแบบราชการ THSarabunNew พร้อมช่องลงนาม</span>
    </div>

    <div class="report-stats mb-3">
        <div class="card border-0 shadow-sm rounded-4"><div class="card-body p-3"><div class="small text-muted">ผู้เรียนที่รับผิดชอบ</div><strong class="fs-3 text-primary"><?= number_format($assignedCount) ?></strong> <span class="small text-muted">คน</span></div></div>
        <div class="card border-0 shadow-sm rounded-4"><div class="card-body p-3"><div class="small text-muted">เยี่ยมแล้ว</div><strong class="fs-3 text-success"><?= number_format($visitedCount) ?></strong> <span class="badge rounded-pill bg-success-subtle text-success ms-1"><?= $visitPct ?>%</span></div></div>
        <div class="card border-0 shadow-sm rounded-4"><div class="card-body p-3"><div class="small text-muted">บันทึกเยี่ยมทั้งหมด</div><strong class="fs-3 text-dark"><?= number_format(count($report['visits'])) ?></strong> <span class="small text-muted">ครั้ง</span></div></div>
        <div class="card border-0 shadow-sm rounded-4"><div class="card-body p-3"><div class="small text-muted">รูปหลักฐานแนบ</div><strong class="fs-3 text-dark"><?= number_format((int)$report['photoCount']) ?></strong> <span class="small text-muted">รูป</span></div></div>
    </div>

    <p class="small text-muted mb-3"><i class="bi bi-info-circle me-1"></i>ผู้เรียนที่เยี่ยมซ้ำนับเป็น 1 คน · นับบันทึกที่เสร็จสมบูรณ์ของผู้เรียนในความรับผิดชอบ แม้ผู้ดูแลระบบเป็นผู้บันทึกแทน · ทั้ง PDF และ Word รวมรายละเอียดและรูปทั้งหมดที่แนบไว้</p>

    <div class="card border-0 shadow-sm rounded-4 overflow-hidden">
        <?php if(!$report['visits']): ?>
            <div class="empty-state py-5 px-3 text-center">
                <i class="bi bi-file-earmark-text fs-1 text-muted d-block mb-2"></i>
                <p class="text-muted mb-0">ยังไม่มีบันทึกเยี่ยมที่เสร็จสมบูรณ์ในภาคเรียนนี้</p>
            </div>
        <?php else: ?>
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0 records-table">
                <thead class="table-light">
                    <tr><th class="ps-4">ผู้เรียน</th><th>วันที่เยี่ยม</th><th>กลุ่มเรียน</th><th>ครูผู้เยี่ยม</th><th class="text-center">ความเสี่ยง</th><th class="text-center">รูปแนบ</th><th class="text-end pe-4">รายละเอียด</th></tr>
                </thead>
                <tbody>
                <?php foreach($report['visits'] as $v): ?>
                    <tr>
                        <td class="ps-4"><strong class="text-dark"><?= e($v['prefix'].$v['firstname'].' '.$v['lastname']) ?></strong><br><small class="text-muted"><?= e($v['student_code']) ?></small></td>
                        <td class="text-nowrap"><?= e(thaiDate($v['visit_date'], 'short')) ?></td>
                        <td><small><?= e($v['center_name']??'-') ?></small></td>
                        <td><small><?= e($v['group_teacher_name'] ?: 'ยังไม่ระบุครูประจำกลุ่ม') ?></small></td>
                        <td class="text-center"><?= riskBadge($v['risk_level']) ?></td>
                        <td class="text-center"><span class="badge rounded-pill bg-light text-dark border"><?= count($v['photos']) ?> รูป</span></td>
                        <td class="text-end pe-4"><a href="<?= $baseUrl ?>/visits/<?= $v['id'] ?>" class="btn btn-sm btn-outline-primary rounded-pill px-3">เปิดบันทึก</a></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php endif; ?>
    </div>
    <?php else: ?>
    <div class="card border-0 shadow-sm rounded-4 p-4 text-center text-muted">
        <i class="bi bi-file-earmark-pdf fs-2 mb-2 text-primary"></i>
        <p class="mb-0">เลือกครูผู้รับผิดชอบและภาคเรียนด้านบนเพื่อดูสรุปหรือดาวน์โหลดรายงาน</p>
    </div>
    <?php endif; ?>
</div>
