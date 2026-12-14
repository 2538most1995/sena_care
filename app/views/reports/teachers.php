<?php
if (!defined('APP_ROOT')) die();
$baseUrl = rtrim(url(), '/');
$assignedCount = $report ? (int)$report['assigned'] : 0;
$visitedCount = $report ? (int)$report['visitedStudents'] : 0;
$visitPct = $assignedCount > 0 ? round(($visitedCount / $assignedCount) * 100, 1) : 0;
?>
<div class="container-fluid px-3 px-md-4 py-3 teacher-report-page">
    <div class="page-head-row">
        <div>
            <h4 class="fw-bold mb-0"><i class="bi bi-file-earmark-pdf text-primary me-2"></i>รายงานผลการเยี่ยมบ้านรายครู</h4>
            <p class="text-muted small mb-0 mt-1">สรุปผลการเยี่ยมบ้านประจำกลุ่มพร้อมรูปหลักฐานและช่องลงนาม รองรับ PDF และ Word</p>
        </div>
        <span class="soft-badge soft-badge-navy"><i class="bi bi-check-circle-fill"></i>รูปแบบราชการ THSarabunNew พร้อมช่องลงนาม</span>
    </div>

    <?php if ($reportError): ?><div class="alert alert-danger border-0 rounded-3" role="alert"><?= e($reportError) ?></div><?php endif; ?>

    <form method="get" action="<?= $baseUrl ?>/reports/teachers" class="card border-0 shadow-sm rounded-4 mb-3">
        <div class="card-body p-3">
            <div class="row g-2 align-items-end">
                <div class="col-12 col-md-4">
                    <label for="reportTeacher" class="form-label small fw-semibold mb-1">ครูผู้รับผิดชอบ</label>
                    <select id="reportTeacher" name="teacher_id" class="form-select" data-auto-submit required>
                        <option value="">เลือกครู</option>
                        <?php foreach ($teachers as $teacher): ?>
                        <option value="<?= $teacher['id'] ?>" <?= $teacherId === $teacher['id'] ? 'selected' : '' ?>><?= e(($teacher['prefix'] ?? '') . $teacher['firstname'] . ' ' . $teacher['lastname']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-12 col-sm-6 col-md-3">
                    <label for="reportTerm" class="form-label small fw-semibold mb-1">ภาคเรียน</label>
                    <select id="reportTerm" name="term_id" class="form-select" data-auto-submit required>
                        <?php foreach ($terms as $term): ?>
                        <option value="<?= $term['id'] ?>" <?= $termId === $term['id'] ? 'selected' : '' ?>><?= e($term['term_name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-12 col-sm-6 col-md-5">
                    <label for="reportDirector" class="form-label small fw-semibold mb-1">ชื่อผู้อำนวยการ <span class="text-muted fw-normal">(เว้นว่างเพื่อลงนามภายหลัง)</span></label>
                    <input id="reportDirector" name="director" maxlength="150" class="form-control" placeholder="ระบุชื่อผู้อำนวยการ (ถ้ามี)" value="<?= e($director) ?>">
                </div>
                <div class="col-12 d-flex flex-wrap gap-2 pt-1">
                    <button class="btn btn-primary rounded-pill px-3 report-download" type="submit" formaction="<?= e(url('reports/teachers/pdf')) ?>">
                        <i class="bi bi-file-earmark-pdf-fill me-1"></i>ดาวน์โหลด PDF พร้อมรูปแนบ
                    </button>
                    <button class="btn btn-outline-primary rounded-pill px-3 report-download" type="submit" formaction="<?= e(url('reports/teachers/docx')) ?>">
                        <i class="bi bi-file-earmark-word me-1"></i>ดาวน์โหลด Word
                    </button>
                    <button class="btn btn-outline-secondary rounded-pill px-3" type="submit">
                        <i class="bi bi-arrow-clockwise me-1"></i>แสดงสรุป
                    </button>
                </div>
            </div>
        </div>
    </form>

    <?php if ($report): ?>
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3 px-1">
        <div class="d-flex align-items-center gap-2">
            <div class="avatar avatar-sm bg-primary-subtle text-primary fw-bold">
                <?= e(avatarInitial($report['teacher']['firstname'] ?? '', $report['teacher']['prefix'] ?? '')) ?>
            </div>
            <div>
                <h5 class="fw-bold mb-0"><?= e(($report['teacher']['prefix'] ?? '') . $report['teacher']['firstname'] . ' ' . $report['teacher']['lastname']) ?></h5>
                <small class="text-muted">ภาคเรียน <?= e($report['term']['term_name']) ?> · เยี่ยมบ้านแล้ว <?= $visitPct ?>%</small>
            </div>
        </div>
        <span class="small text-muted">รายการเยี่ยมที่จะรวมในเอกสาร (<?= number_format(count($report['visits'])) ?> ครั้ง)</span>
    </div>

    <div class="report-kpi-grid mb-3">
        <div class="grad-kpi-card">
            <div class="grad-kpi-label">ผู้เรียนที่รับผิดชอบ</div>
            <div class="grad-kpi-val"><?= number_format($assignedCount) ?> <span class="small fw-normal text-muted">คน</span></div>
        </div>
        <div class="grad-kpi-card is-sage">
            <div class="grad-kpi-label">เยี่ยมแล้ว</div>
            <div class="grad-kpi-val">
                <?= number_format($visitedCount) ?>
                <span class="soft-badge soft-badge-sage align-middle ms-1"><?= $visitPct ?>%</span>
            </div>
        </div>
        <div class="grad-kpi-card">
            <div class="grad-kpi-label">บันทึกเยี่ยมทั้งหมด</div>
            <div class="grad-kpi-val"><?= number_format(count($report['visits'])) ?> <span class="small fw-normal text-muted">ครั้ง</span></div>
        </div>
        <div class="grad-kpi-card is-sand">
            <div class="grad-kpi-label">รูปหลักฐานแนบ</div>
            <div class="grad-kpi-val"><?= number_format((int)$report['photoCount']) ?> <span class="small fw-normal opacity-75">รูป</span></div>
        </div>
    </div>

    <p class="small text-muted mb-3 px-1"><i class="bi bi-info-circle me-1"></i>ผู้เรียนที่เยี่ยมซ้ำนับเป็น 1 คน · นับบันทึกที่เสร็จสมบูรณ์ของผู้เรียนในความรับผิดชอบ แม้ผู้ดูแลระบบเป็นผู้บันทึกแทน · ทั้ง PDF และ Word รวมรายละเอียดและรูปทั้งหมดที่แนบไว้</p>

    <?php if (!$report['visits']): ?>
        <div class="card border-0 shadow-sm rounded-4 p-5 text-center text-muted">
            <i class="bi bi-file-earmark-text fs-1 d-block mb-2 opacity-50"></i>
            <p class="mb-0">ยังไม่มีบันทึกเยี่ยมที่เสร็จสมบูรณ์ในภาคเรียนนี้</p>
        </div>
    <?php else: ?>
        <div class="roster-card-list">
            <?php foreach ($report['visits'] as $v): ?>
            <div class="roster-card">
                <div class="roster-card-main">
                    <div class="avatar avatar-sm bg-primary-subtle text-primary fw-bold flex-shrink-0">
                        <?= e(avatarInitial($v['firstname'] ?? '', $v['prefix'] ?? '')) ?>
                    </div>
                    <div class="roster-card-info">
                        <div class="roster-card-title-row">
                            <a href="<?= $baseUrl ?>/visits/<?= (int)$v['id'] ?>" class="roster-card-name">
                                <?= e($v['prefix'] . $v['firstname'] . ' ' . $v['lastname']) ?>
                            </a>
                            <?= riskBadge($v['risk_level']) ?>
                            <span class="soft-badge soft-badge-gray"><i class="bi bi-images"></i><?= count($v['photos']) ?> รูป</span>
                        </div>
                        <div class="roster-card-meta">
                            <span><?= e($v['student_code']) ?></span>
                            <span>· <?= e(thaiDate($v['visit_date'], 'short')) ?></span>
                            <span>· <?= e($v['center_name'] ?? '-') ?></span>
                            <span>· ครู<?= e($v['group_teacher_name'] ?: 'ยังไม่ระบุประจำกลุ่ม') ?></span>
                        </div>
                    </div>
                </div>
                <div class="roster-card-actions">
                    <a href="<?= $baseUrl ?>/visits/<?= (int)$v['id'] ?>" class="btn btn-sm btn-outline-primary">
                        <i class="bi bi-file-earmark-text me-1"></i>เปิดบันทึก
                    </a>
                    <a href="<?= $baseUrl ?>/visits/<?= (int)$v['id'] ?>/pdf" target="_blank" rel="noopener" class="btn btn-sm btn-outline-secondary btn-icon"
                       title="พิมพ์ PDF บันทึกนี้" aria-label="พิมพ์ PDF บันทึกนี้">
                        <i class="bi bi-printer"></i>
                    </a>
                    <a href="<?= $baseUrl ?>/visits/<?= (int)$v['id'] ?>/docx" download class="btn btn-sm btn-outline-primary btn-icon"
                       title="ดาวน์โหลด Word บันทึกนี้" aria-label="ดาวน์โหลด Word บันทึกนี้">
                        <i class="bi bi-file-earmark-word"></i>
                    </a>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
    <?php else: ?>
    <div class="card border-0 shadow-sm rounded-4 p-5 text-center text-muted">
        <i class="bi bi-file-earmark-pdf fs-2 mb-2 text-primary opacity-75"></i>
        <p class="mb-0">เลือกครูผู้รับผิดชอบและภาคเรียนด้านบนเพื่อดูสรุปหรือดาวน์โหลดรายงาน</p>
    </div>
    <?php endif; ?>
</div>
