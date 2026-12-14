<?php
if (!defined('APP_ROOT')) die();
$baseUrl = rtrim((require APP_ROOT . '/app/config/config.php')['app_url'], '/');
$navigationUrl = googleMapsUrl($student['latitude'] ?? null, $student['longitude'] ?? null);
$draft = $_SESSION['visit_draft'][(int)$student['enrollment_id']] ?? [];
$defaultVisitDate = date('Y-m-d');
$defaultNextFollowup = date('Y-m-d', strtotime('+14 days'));
$visitTypes = [
    'home_visit'     => ['bi-house-heart-fill', 'ลงพื้นที่จริง'],
    'phone'          => ['bi-telephone-fill', 'โทรศัพท์'],
    'line'           => ['bi-chat-dots-fill', 'LINE'],
    'at_center'      => ['bi-building', 'พบที่ ศกร.'],
    'parent_meeting' => ['bi-people-fill', 'ประชุมผู้ปกครอง'],
    'online'         => ['bi-camera-video-fill', 'ออนไลน์'],
];
$riskOptions = [
    'low'      => ['เสี่ยงต่ำ', 'ปกติ เรียบร้อยดี', 'risk-opt-low'],
    'medium'   => ['ปานกลาง', 'มีอุปสรรคเล็กน้อย', 'risk-opt-medium'],
    'high'     => ['เสี่ยงสูง', 'ต้องช่วยเหลือ', 'risk-opt-high'],
    'critical' => ['สูงมาก', 'เร่งด่วน', 'risk-opt-critical'],
];
?>
<div class="container-fluid px-3 px-md-4 py-3 visit-record-page">

    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
        <a href="<?= e(url('visits?term_id='.$termId)) ?>" data-back-link class="text-decoration-none text-secondary small fw-medium">
            <i class="bi bi-arrow-left me-1"></i> ย้อนกลับ
        </a>
        <span class="badge rounded-pill bg-success-subtle text-success"><i class="bi bi-cloud-check me-1"></i>เก็บฉบับร่างอัตโนมัติในเครื่อง</span>
    </div>

    <!-- Student Info Header -->
    <div class="card border-0 shadow-sm rounded-4 mb-3 bg-primary text-white p-4">
        <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3">
            <div class="d-flex align-items-center gap-3">
                <div class="avatar avatar-lg fw-bold flex-shrink-0" style="background:rgba(255,255,255,0.18);color:#fff;">
                    <?= e(avatarInitial($student['firstname'] ?? '', $student['prefix'] ?? '')) ?>
                </div>
                <div>
                    <span class="badge bg-white text-primary mb-1">บันทึกผลการเยี่ยมบ้าน</span>
                    <h3 class="fw-bold mb-1"><?= e($student['prefix'] . $student['firstname'] . ' ' . $student['lastname']) ?></h3>
                    <div class="opacity-75 small d-flex flex-wrap gap-3">
                        <span><i class="bi bi-card-heading me-1"></i><?= e($student['student_code']) ?> · ภาคเรียน <?= e($student['term_name']) ?></span>
                        <span><i class="bi bi-mortarboard me-1"></i><?= e(educationLevelName($student['education_level'] ?? '')) ?></span>
                        <span><i class="bi bi-geo-alt me-1"></i>บ้านเลขที่ <?= e(trim((string)($student['house_no'] ?? '')) ?: '-') ?> ต.<?= e(trim((string)($student['subdistrict'] ?? '')) ?: '-') ?></span>
                    </div>
                </div>
            </div>
            <div class="d-flex flex-wrap gap-2">
                <?php if ($navigationUrl !== null): ?>
                <a href="<?= e($navigationUrl) ?>" target="_blank" rel="noopener noreferrer" class="btn btn-light text-primary fw-semibold">
                    <i class="bi bi-sign-turn-right-fill me-1"></i> นำทาง GPS
                </a>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- 3-Step Visual Field Guide -->
    <div class="visit-stepper mb-3" aria-label="ขั้นตอนการบันทึกเยี่ยมบ้าน">
        <a href="#visitStep1" class="visit-step-item is-active">
            <span class="visit-step-num">1</span>
            <div>
                <div class="fw-semibold small">เช็คอิน &amp; รูปหลักฐาน</div>
                <div class="text-muted" style="font-size:.75rem;">พิกัด GPS และถ่ายรูป 1–2 ภาพ</div>
            </div>
        </a>
        <a href="#visitStep2" class="visit-step-item">
            <span class="visit-step-num">2</span>
            <div>
                <div class="fw-semibold small">วันที่ พ.ศ. &amp; ความเสี่ยง</div>
                <div class="text-muted" style="font-size:.75rem;">เลือกวิธีลงพื้นที่และการ์ดความเสี่ยง</div>
            </div>
        </a>
        <a href="#visitStep3" class="visit-step-item">
            <span class="visit-step-num">3</span>
            <div>
                <div class="fw-semibold small">สิ่งที่พบ &amp; ช่วยเหลือ</div>
                <div class="text-muted" style="font-size:.75rem;">แตะแท็กเติมคำเร็วแล้วกดบันทึก</div>
            </div>
        </a>
    </div>

    <?php if(!empty($surveySeed)): ?><div class="alert alert-info border-0 rounded-3 small">ดูข้อมูลจาก <a class="alert-link" href="<?= e(url('surveys/view/' . $surveySeed['id'])) ?>">แบบสำรวจผู้เรียนครั้งล่าสุด</a> ประกอบการบันทึกสิ่งที่พบ</div><?php endif; ?>
    <div class="alert bg-primary-subtle text-primary-emphasis border-0 rounded-3 small d-flex flex-wrap align-items-center justify-content-between gap-2">
        <span><i class="bi bi-info-circle me-1"></i>บันทึกนี้จะเพิ่มเป็นการเยี่ยมครั้งใหม่ โดยเก็บบันทึกและรูปภาพครั้งก่อนทั้งหมดไว้</span>
        <a class="fw-semibold" href="<?= e(url('visits/history?student_id=' . (int)$student['id'] . '&term_id=' . $termId)) ?>"><i class="bi bi-clock-history me-1"></i>ดูประวัติการเยี่ยม</a>
    </div>
    <form method="POST" action="<?= $baseUrl ?>/visits/create/<?= $student['id'] ?>" enctype="multipart/form-data" id="visitForm" data-visit-form
          data-home-lat="<?= $navigationUrl !== null ? e($student['latitude']) : '' ?>"
          data-home-lng="<?= $navigationUrl !== null ? e($student['longitude']) : '' ?>"
          data-visit-draft="<?= e(json_encode($draft, JSON_INVALID_UTF8_SUBSTITUTE)) ?>">
        <?= csrfField() ?>
        <input type="hidden" name="term_id" value="<?= (int)$termId ?>">

        <div class="row g-4">
            <!-- Left Column: Step 1 (Check-in & Photos) + Step 2 (Date, Type, Risk) + Followup -->
            <div class="col-12 col-lg-5">

                <!-- Step 1: GPS Check-in + Camera Dropzones -->
                <div class="card border-0 shadow-sm rounded-4 mb-4" id="visitStep1">
                    <div class="card-header bg-white border-0 pt-4 px-4 pb-0">
                        <h5 class="fw-bold mb-0 text-dark"><i class="bi bi-geo-alt-fill text-danger me-2"></i>1. เช็คอินพิกัด &amp; ถ่ายรูปหลักฐาน</h5>
                    </div>
                    <div class="card-body p-4">
                        <p class="small text-muted mb-3">กดเช็คอินเมื่ออยู่ ณ สถานที่จริง และแนบภาพหลักฐานได้สูงสุด 2 รูป (ย่อขนาดอัตโนมัติ)</p>

                        <button type="button" class="btn btn-outline-danger w-100 py-2 mb-3 fw-semibold" id="btnCheckin">
                            <i class="bi bi-pin-map-fill me-2"></i> กดเช็คอินตำแหน่งปัจจุบัน
                        </button>

                        <!-- Distance Result Alert -->
                        <div id="distanceAlert" role="status" class="alert alert-light border rounded-3 p-2 small mb-3 text-center text-muted">
                            <i class="bi bi-compass me-1"></i> ยังไม่ได้กดเช็คอิน
                        </div>
                        <input type="hidden" name="distance_from_home" id="inputDistance" value="">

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

                        <!-- Mini Map Preview -->
                        <div class="map-container rounded-3 border d-none mb-3" id="checkinMap" style="height: 200px;"></div>

                        <!-- 2 Big Tappable Photo Dropzones -->
                        <div class="pt-2 border-top">
                            <label class="form-label small fw-semibold mb-2">ภาพหลักฐานการลงพื้นที่ (ถ้ามี)</label>
                            <div class="row g-2">
                                <div class="col-6">
                                    <label class="photo-dropzone" for="visitPhoto1">
                                        <input type="file" id="visitPhoto1" name="photos[]" accept="image/jpeg,image/png,image/webp" class="visually-hidden photo-input" data-preview="preview1">
                                        <div id="preview1" class="photo-dropzone-preview">
                                            <img src="" alt="ตัวอย่างภาพหลักฐานที่ 1" class="d-none">
                                        </div>
                                        <div class="photo-dropzone-empty">
                                            <span class="photo-dropzone-icon"><i class="bi bi-camera-fill"></i></span>
                                            <span class="fw-semibold small d-block">รูปที่ 1</span>
                                            <span class="text-muted" style="font-size:.72rem;">สภาพบ้าน/สิ่งแวดล้อม</span>
                                        </div>
                                    </label>
                                </div>
                                <div class="col-6">
                                    <label class="photo-dropzone" for="visitPhoto2">
                                        <input type="file" id="visitPhoto2" name="photos[]" accept="image/jpeg,image/png,image/webp" class="visually-hidden photo-input" data-preview="preview2">
                                        <div id="preview2" class="photo-dropzone-preview">
                                            <img src="" alt="ตัวอย่างภาพหลักฐานที่ 2" class="d-none">
                                        </div>
                                        <div class="photo-dropzone-empty">
                                            <span class="photo-dropzone-icon"><i class="bi bi-camera-fill"></i></span>
                                            <span class="fw-semibold small d-block">รูปที่ 2</span>
                                            <span class="text-muted" style="font-size:.72rem;">ขณะพบผู้เรียน/ผู้ปกครอง</span>
                                        </div>
                                    </label>
                                </div>
                            </div>
                            <div class="form-text small text-muted mt-1"><i class="bi bi-info-circle me-1"></i>แตะที่กรอบเพื่อถ่ายภาพหรือเลือกรูป (JPG, PNG, WebP ไม่เกิน 10 MB)</div>
                        </div>
                    </div>
                </div>

                <!-- Step 2: Date (Thai BE), Visit Type Pills, Risk Cards -->
                <div class="card border-0 shadow-sm rounded-4 mb-4" id="visitStep2">
                    <div class="card-header bg-white border-0 pt-4 px-4 pb-0">
                        <h5 class="fw-bold mb-0 text-dark"><i class="bi bi-calendar-check text-primary me-2"></i>2. วันที่ วิธีติดตาม &amp; ความเสี่ยง</h5>
                    </div>
                    <div class="card-body p-4">
                        <div class="mb-3">
                            <label class="form-label small fw-semibold" for="visitDateDisplay">วันที่เยี่ยม (ปฏิทิน พ.ศ.) <span class="text-danger">*</span></label>
                            <div class="input-group">
                                <span class="input-group-text bg-white border-end-0"><i class="bi bi-calendar3 text-primary"></i></span>
                                <input type="text" id="visitDateDisplay" class="form-control border-start-0 thai-date" data-target="visitDateIso" readonly value="<?= e(thaiDate($defaultVisitDate)) ?>" placeholder="เลือกวันที่ (พ.ศ.)" required>
                            </div>
                            <input type="hidden" id="visitDateIso" name="visit_date" value="<?= e($defaultVisitDate) ?>">
                        </div>

                        <div class="mb-3">
                            <label class="form-label small fw-semibold">ประเภทการติดตาม</label>
                            <div class="visit-type-pills" role="radiogroup" aria-label="ประเภทการติดตาม">
                                <?php foreach ($visitTypes as $val => [$icon, $label]): ?>
                                <label class="visit-type-pill">
                                    <input type="radio" name="visit_type" value="<?= e($val) ?>" <?= $val === 'home_visit' ? 'checked' : '' ?>>
                                    <span><i class="bi <?= e($icon) ?> me-1"></i><?= e($label) ?></span>
                                </label>
                                <?php endforeach; ?>
                            </div>
                        </div>

                        <div class="mb-0">
                            <label class="form-label small fw-semibold">ระดับความเสี่ยงที่ประเมิน <span class="text-danger">*</span></label>
                            <div class="risk-card-grid" role="radiogroup" aria-label="ระดับความเสี่ยง">
                                <?php foreach ($riskOptions as $val => [$title, $desc, $cls]): ?>
                                <label class="risk-card-option <?= e($cls) ?>">
                                    <input type="radio" name="risk_level" value="<?= e($val) ?>" <?= $val === 'low' ? 'checked' : '' ?> required>
                                    <span class="risk-opt-title"><?= e($title) ?></span>
                                    <span class="risk-opt-desc"><?= e($desc) ?></span>
                                </label>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Followup Option -->
                <div class="card border-0 shadow-sm rounded-4 mb-4">
                    <div class="card-body p-4">
                        <div class="form-check form-switch mb-0">
                            <input class="form-check-input" type="checkbox" name="followup_required" id="checkFollowup" value="1">
                            <label class="form-check-label fw-bold text-dark" for="checkFollowup">
                                ต้องการส่งต่อ / ติดตามช่วยเหลือเพิ่มเติม
                            </label>
                        </div>

                        <div id="followupBox" class="mt-3 pt-3 border-top" style="display: none;">
                            <div class="mb-3">
                                <label class="form-label small fw-semibold" for="followupTitleInput">หัวข้อที่ต้องติดตาม</label>
                                <input type="text" id="followupTitleInput" name="followup_title" class="form-control" placeholder="เช่น ประสานขอรับทุนการศึกษา, ตรวจสอบการส่งงาน...">
                            </div>
                            <div class="mb-0">
                                <label class="form-label small fw-semibold" for="nextFollowupDisplay">วันที่ครบกำหนดติดตาม (พ.ศ.)</label>
                                <div class="input-group">
                                    <span class="input-group-text bg-white border-end-0"><i class="bi bi-calendar-event text-primary"></i></span>
                                    <input type="text" id="nextFollowupDisplay" class="form-control border-start-0 thai-date" data-target="nextFollowupIso" readonly value="<?= e(thaiDate($defaultNextFollowup)) ?>" placeholder="เลือกวันที่ครบกำหนด">
                                </div>
                                <input type="hidden" id="nextFollowupIso" name="next_followup_date" value="<?= e($defaultNextFollowup) ?>">
                            </div>
                        </div>
                    </div>
                </div>

            </div>

            <!-- Step 3: Observations and support agreed during this visit -->
            <div class="col-12 col-lg-7">
                <div class="card border-0 shadow-sm rounded-4 mb-4" id="visitStep3">
                    <div class="card-header bg-white border-0 pt-4 px-4 pb-0">
                        <h5 class="fw-bold mb-0 text-dark"><i class="bi bi-ui-checks text-success me-2"></i>3. สิ่งที่พบและการช่วยเหลือ</h5>
                        <p class="text-muted small mb-0">แตะแท็กข้อความด่วนหรือพิมพ์เพิ่มเติมเพื่อบันทึกสิ่งที่พบและแผนติดตาม</p>
                    </div>

                    <div class="card-body p-4">
                        <?php include __DIR__ . '/_observations.php'; ?>

                        <div class="d-flex justify-content-end gap-2 visit-actions sticky-submit-bar">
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
