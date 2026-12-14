<?php
if (!defined('APP_ROOT')) die();
$baseUrl = rtrim((require APP_ROOT . '/app/config/config.php')['app_url'], '/');
$navigationUrl = googleMapsUrl($student['latitude'] ?? null, $student['longitude'] ?? null);
$draft = $_SESSION['visit_draft'][(int)$student['enrollment_id']] ?? [];
?>
<div class="container-fluid px-3 px-md-4 py-3 visit-record-page">

    <div class="mb-3">
        <a href="<?= e(url('visits?term_id='.$termId)) ?>" data-back-link class="text-decoration-none text-secondary small fw-medium">
            <i class="bi bi-arrow-left me-1"></i> ย้อนกลับ
        </a>
    </div>

    <!-- Student Info Header -->
    <div class="card border-0 shadow-sm rounded-4 mb-4 bg-primary text-white p-4">
        <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3">
            <div>
                <span class="badge bg-white text-primary mb-2">บันทึกผลการเยี่ยมบ้าน</span>
                <h3 class="fw-bold mb-1"><?= e($student['prefix'] . $student['firstname'] . ' ' . $student['lastname']) ?></h3>
                <div class="opacity-75 small">
                    <span class="me-3"><i class="bi bi-card-heading me-1"></i> รหัสนักศึกษา: <?= e($student['student_code']) ?> · ภาคเรียน <?= e($student['term_name']) ?></span>
                    <span class="me-3"><i class="bi bi-mortarboard me-1"></i> <?= e(educationLevelName($student['education_level'] ?? '')) ?></span>
                    <span><i class="bi bi-geo-alt me-1"></i> บ้านเลขที่ <?= e(trim((string)($student['house_no'] ?? '')) ?: '-') ?> ต.<?= e(trim((string)($student['subdistrict'] ?? '')) ?: '-') ?></span>
                </div>
            </div>
            <div>
                <?php if ($navigationUrl !== null): ?>
                <a href="<?= e($navigationUrl) ?>" target="_blank" rel="noopener noreferrer" class="btn btn-light text-primary fw-medium">
                    <i class="bi bi-sign-turn-right-fill me-1"></i> นำทาง GPS
                </a>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <?php if(!empty($surveySeed)): ?><div class="alert alert-info">ดูข้อมูลจาก <a class="alert-link" href="<?= e(url('surveys/view/' . $surveySeed['id'])) ?>">แบบสำรวจผู้เรียนครั้งล่าสุด</a> ประกอบการบันทึกสิ่งที่พบ</div><?php endif; ?>
    <div class="alert bg-primary-subtle text-primary-emphasis border-0 d-flex flex-wrap align-items-center justify-content-between gap-2">
        <span>บันทึกนี้จะเพิ่มเป็นการเยี่ยมครั้งใหม่ โดยเก็บบันทึกและรูปภาพครั้งก่อนทั้งหมดไว้</span>
        <a class="fw-semibold" href="<?= e(url('visits/history?student_id=' . (int)$student['id'] . '&term_id=' . $termId)) ?>"><i class="bi bi-clock-history me-1"></i>ดูประวัติการเยี่ยม</a>
    </div>
    <form method="POST" action="<?= $baseUrl ?>/visits/create/<?= $student['id'] ?>" enctype="multipart/form-data" id="visitForm" data-visit-form
          data-home-lat="<?= $navigationUrl !== null ? e($student['latitude']) : '' ?>"
          data-home-lng="<?= $navigationUrl !== null ? e($student['longitude']) : '' ?>"
          data-visit-draft="<?= e(json_encode($draft, JSON_INVALID_UTF8_SUBSTITUTE)) ?>">
        <?= csrfField() ?>
        <input type="hidden" name="term_id" value="<?= (int)$termId ?>">

        <div class="row g-4">
            <!-- Left Column: Check-in, Meta, Photos -->
            <div class="col-12 col-lg-5">

                <!-- 1. GPS Check-in Card -->
                <div class="card border-0 shadow-sm rounded-4 mb-4">
                    <div class="card-header bg-white border-0 pt-4 px-4 pb-0">
                        <h5 class="fw-bold mb-0 text-dark"><i class="bi bi-geo-alt-fill text-danger me-2"></i>1. พิกัดการลงพื้นที่ (ถ้ามี)</h5>
                    </div>
                    <div class="card-body p-4">
                        <p class="small text-muted mb-3">ใช้เมื่อพบผู้เรียน ณ สถานที่จริง หากตำแหน่งบ้านยังไม่ถูกบันทึก ระบบจะแสดงเฉพาะพิกัดเช็คอิน</p>

                        <button type="button" class="btn btn-outline-danger w-100 py-2 mb-3 fw-bold" id="btnCheckin">
                            <i class="bi bi-pin-map-fill me-2 fs-5"></i> กดเช็คอินตำแหน่งปัจจุบัน
                        </button>

                        <div class="row g-2 mb-3">
                            <div class="col-6">
                                <label class="form-label small text-muted" for="checkinLat">ละติจูด</label>
                                <input type="text" inputmode="decimal" name="checkin_latitude" id="checkinLat" class="form-control form-control-sm coord-input" readonly placeholder="รอเช็คอิน">
                            </div>
                            <div class="col-6">
                                <label class="form-label small text-muted" for="checkinLng">ลองจิจูด</label>
                                <input type="text" inputmode="decimal" name="checkin_longitude" id="checkinLng" class="form-control form-control-sm coord-input" readonly placeholder="รอเช็คอิน">
                            </div>
                        </div>

                        <!-- Distance Result Alert -->
                        <div id="distanceAlert" role="status" class="alert alert-light border rounded-3 p-2 small mb-3 text-center text-muted">
                            <i class="bi bi-compass me-1"></i> ยังไม่ได้กดเช็คอิน
                        </div>
                        <input type="hidden" name="distance_from_home" id="inputDistance" value="">

                        <!-- Mini Map Preview -->
                        <div class="map-container rounded-3 border d-none" id="checkinMap" style="height: 220px;"></div>
                    </div>
                </div>

                <!-- 2. Visit Info -->
                <div class="card border-0 shadow-sm rounded-4 mb-4">
                    <div class="card-header bg-white border-0 pt-4 px-4 pb-0">
                        <h5 class="fw-bold mb-0 text-dark"><i class="bi bi-calendar-check text-primary me-2"></i>2. วันที่ วิธีติดตาม และหลักฐาน</h5>
                    </div>
                    <div class="card-body p-4">
                        <div class="mb-3">
                            <label class="form-label small fw-semibold">วันที่เยี่ยม <span class="text-danger">*</span></label>
                            <input type="date" name="visit_date" class="form-control" value="<?= date('Y-m-d') ?>" required>
                        </div>

                        <div class="mb-3">
                            <label class="form-label small fw-semibold">ประเภทการติดตาม</label>
                            <select name="visit_type" class="form-select">
                                <option value="home_visit" selected>ลงพื้นที่เยี่ยมบ้านจริง</option>
                                <option value="phone">ติดต่อทางโทรศัพท์</option>
                                <option value="line">ติดต่อผ่าน LINE</option>
                                <option value="at_center">พบที่ ศกร.ตำบล</option>
                                <option value="parent_meeting">ประชุมผู้ปกครอง</option>
                                <option value="online">พบกลุ่มออนไลน์</option>
                            </select>
                        </div>

                        <div class="mb-3">
                            <label class="form-label small fw-semibold">ระดับความเสี่ยงที่ประเมิน <span class="text-danger">*</span></label>
                            <select name="risk_level" class="form-select fw-bold" required>
                                <option value="low" class="text-success" selected>เสี่ยงต่ำ (Low) - ปกติ เรียบร้อยดี</option>
                                <option value="medium" class="text-warning">เสี่ยงปานกลาง (Medium) - มีอุปสรรคเล็กน้อย</option>
                                <option value="high" class="text-orange">เสี่ยงสูง (High) - ต้องการการช่วยเหลือ</option>
                                <option value="critical" class="text-danger">เสี่ยงสูงมาก (Critical) - เสี่ยงหลุดจากระบบเร่งด่วน</option>
                            </select>
                        </div>

                        <div class="mb-3">
                            <label class="form-label small fw-semibold">แนบภาพหลักฐาน (ถ้ามี)</label>

                            <div class="row g-3">
                                <div class="col-12 col-sm-6">
                                    <label class="form-label small text-muted">ภาพที่ 1: สภาพแวดล้อมที่เกี่ยวข้องกับการเรียน</label>
                                    <input type="file" name="photos[]" accept="image/jpeg,image/png,image/webp" class="form-control form-control-sm photo-input" data-preview="preview1">
                                    <div id="preview1" class="mt-2"><img src="" alt="ตัวอย่างภาพหลักฐานที่ 1" class="img-thumbnail d-none" style="max-height:150px;"></div>
                                </div>
                                <div class="col-12 col-sm-6">
                                    <label class="form-label small text-muted">ภาพที่ 2: หลักฐานการพบหรือกิจกรรมที่ผู้เรียนยินยอม</label>
                                    <input type="file" name="photos[]" accept="image/jpeg,image/png,image/webp" class="form-control form-control-sm photo-input" data-preview="preview2">
                                    <div id="preview2" class="mt-2"><img src="" alt="ตัวอย่างภาพหลักฐานที่ 2" class="img-thumbnail d-none" style="max-height:150px;"></div>
                                </div>
                            </div>
                            <div class="form-text small text-muted mt-1"><i class="bi bi-info-circle me-1"></i>แนบได้สูงสุด 2 รูป (JPG, PNG หรือ WebP) ไม่เกินรูปละ 10 MB</div>
                        </div>
                    </div>
                </div>

                <!-- 3. Followup Option -->
                <div class="card border-0 shadow-sm rounded-4 mb-4">
                    <div class="card-body p-4">
                        <div class="form-check form-switch mb-3">
                            <input class="form-check-input" type="checkbox" name="followup_required" id="checkFollowup" value="1">
                            <label class="form-check-label fw-bold text-dark" for="checkFollowup">
                                ต้องการส่งต่อ / ติดตามช่วยเหลือเพิ่มเติม
                            </label>
                        </div>

                        <div id="followupBox" style="display: none;">
                            <div class="mb-3">
                                <label class="form-label small fw-semibold">หัวข้อที่ต้องติดตาม</label>
                                <input type="text" name="followup_title" class="form-control" placeholder="เช่น ประสานขอรับทุนการศึกษา, ตรวจสอบการส่งงาน...">
                            </div>
                            <div class="mb-3">
                                <label class="form-label small fw-semibold">วันที่ครบกำหนดติดตาม</label>
                                <input type="date" name="next_followup_date" class="form-control" value="<?= date('Y-m-d', strtotime('+14 days')) ?>">
                            </div>
                        </div>
                    </div>
                </div>

            </div>

            <!-- Observations and support agreed during this visit -->
            <div class="col-12 col-lg-7">
                <div class="card border-0 shadow-sm rounded-4 mb-4">
                    <div class="card-header bg-white border-0 pt-4 px-4 pb-0">
                        <h5 class="fw-bold mb-0 text-dark"><i class="bi bi-ui-checks text-success me-2"></i>3. ผลการเยี่ยมและการช่วยเหลือ</h5>
                        <p class="text-muted small mb-0">บันทึกสิ่งที่ตรวจพบ การช่วยเหลือที่ได้ตกลง และแผนติดตามของครู</p>
                    </div>

                    <div class="card-body p-4">
                        <?php include __DIR__ . '/_observations.php'; ?>

                        <div class="d-flex justify-content-end gap-2 visit-actions">
                            <a href="<?= $baseUrl ?>/students/<?= $student['id'] ?>" class="btn btn-outline-secondary px-4">ยกเลิก</a>
                            <button type="submit" class="btn btn-primary px-5 fw-semibold">
                                <i class="bi bi-check2-circle me-1"></i> บันทึกผลการเยี่ยมบ้าน
                            </button>
                        </div>

                    </div>
                </div>
            </div>
        </div>
    </form>
</div>
