<?php
if (!defined('APP_ROOT')) die();
$baseUrl = rtrim((require APP_ROOT . '/app/config/config.php')['app_url'], '/');
$navigationUrl = googleMapsUrl($student['latitude'] ?? null, $student['longitude'] ?? null);
$draft = $_SESSION['visit_draft'][(int)$student['enrollment_id']] ?? [];
$defaultVisitDate = date('Y-m-d');
$defaultNextFollowup = date('Y-m-d', strtotime('+14 days'));
$visitTypes = [
    'home_visit'     => ['bi-house-heart-fill', 'เยี่ยมที่บ้าน'],
    'phone'          => ['bi-telephone-fill', 'โทรศัพท์'],
    'line'           => ['bi-chat-dots-fill', 'LINE'],
    'at_center'      => ['bi-building', 'ที่ ศกร.'],
    'parent_meeting' => ['bi-people-fill', 'ผู้ปกครอง'],
    'online'         => ['bi-camera-video-fill', 'ออนไลน์'],
];
$riskOptions = [
    'low'      => ['เสี่ยงต่ำ', 'ปกติเรียบร้อย', 'risk-opt-low'],
    'medium'   => ['ปานกลาง', 'อุปสรรคเล็กน้อย', 'risk-opt-medium'],
    'high'     => ['เสี่ยงสูง', 'ต้องช่วยเหลือ', 'risk-opt-high'],
    'critical' => ['สูงมาก', 'เร่งด่วน', 'risk-opt-critical'],
];
?>
<div class="container-fluid px-3 px-md-4 py-3 visit-record-page">

    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-2">
        <a href="<?= e(url('visits?term_id='.$termId)) ?>" data-back-link class="text-decoration-none text-secondary small fw-medium">
            <i class="bi bi-arrow-left me-1"></i>ย้อนกลับ
        </a>
        <a class="small text-decoration-none text-primary fw-medium" href="<?= e(url('visits/history?student_id=' . (int)$student['id'] . '&term_id=' . $termId)) ?>">
            <i class="bi bi-clock-history me-1"></i>ดูประวัติการเยี่ยมเดิม
        </a>
    </div>

    <!-- Compact Single-Row Navy Student Bar (Matches Mockup 06) -->
    <div class="teacher-hero-banner p-3 mb-3">
        <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-2">
            <div class="d-flex align-items-center gap-3 min-w-0">
                <div class="avatar avatar-md fw-bold flex-shrink-0" style="background:rgba(255,255,255,0.18);color:#fff;">
                    <?= e(avatarInitial($student['firstname'] ?? '', $student['prefix'] ?? '')) ?>
                </div>
                <div class="min-w-0">
                    <div class="fw-bold text-white fs-5 mb-0 text-truncate">
                        บันทึกเยี่ยมบ้าน: <?= e($student['prefix'] . $student['firstname'] . ' ' . $student['lastname']) ?>
                    </div>
                    <div class="small text-white-50 d-flex flex-wrap gap-2">
                        <span><?= e($student['student_code']) ?> · <?= e(educationLevelName($student['education_level'] ?? '')) ?></span>
                        <span>· บ้านเลขที่ <?= e(trim((string)($student['house_no'] ?? '')) ?: '-') ?> ต.<?= e(trim((string)($student['subdistrict'] ?? '')) ?: '-') ?></span>
                        <?php if (!empty($surveySeed)): ?>
                        <span>· <a class="text-white text-decoration-underline" href="<?= e(url('surveys/view/' . (int)$surveySeed['id'])) ?>">ดูแบบสำรวจล่าสุด</a></span>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
            <div class="d-flex flex-wrap align-items-center gap-2 flex-shrink-0">
                <span class="hero-status-pill is-open"><i class="bi bi-cloud-check me-1"></i>เก็บฉบับร่างอัตโนมัติ</span>
                <?php if ($navigationUrl !== null): ?>
                <a href="<?= e($navigationUrl) ?>" target="_blank" rel="noopener noreferrer" class="btn btn-sm btn-light text-primary fw-semibold rounded-pill px-3">
                    <i class="bi bi-sign-turn-right-fill me-1"></i>นำทาง GPS
                </a>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- Interactive 3-Step Bar (Matches Mockup 06) -->
    <div class="visit-stepper mb-3" aria-label="ขั้นตอนการบันทึกเยี่ยมบ้าน">
        <a href="#visitStep1" class="visit-step-item is-active" id="stepBadge1">
            <span class="visit-step-num">1</span>
            <div>
                <div class="fw-semibold small">ขั้นที่ 1 · เช็คอิน &amp; รูปภาพ</div>
                <div class="text-muted" style="font-size:.75rem;" id="step1Meta">กดเช็คอินและถ่ายรูปหลักฐาน</div>
            </div>
        </a>
        <a href="#visitStep2" class="visit-step-item" id="stepBadge2">
            <span class="visit-step-num">2</span>
            <div>
                <div class="fw-semibold small">ขั้นที่ 2 · วันที่ พ.ศ. &amp; ความเสี่ยง</div>
                <div class="text-muted" style="font-size:.75rem;">เลือกวิธีเยี่ยมและการ์ดความเสี่ยง</div>
            </div>
        </a>
        <a href="#visitStep3" class="visit-step-item" id="stepBadge3">
            <span class="visit-step-num">3</span>
            <div>
                <div class="fw-semibold small">ขั้นที่ 3 · สิ่งที่พบ &amp; ช่วยเหลือ</div>
                <div class="text-muted" style="font-size:.75rem;">แตะแท็กเติมคำเร็วแล้วกดบันทึก</div>
            </div>
        </a>
    </div>

    <form method="POST" action="<?= $baseUrl ?>/visits/create/<?= $student['id'] ?>" enctype="multipart/form-data" id="visitForm" data-visit-form
          data-home-lat="<?= $navigationUrl !== null ? e($student['latitude']) : '' ?>"
          data-home-lng="<?= $navigationUrl !== null ? e($student['longitude']) : '' ?>"
          data-visit-draft="<?= e(json_encode($draft, JSON_INVALID_UTF8_SUBSTITUTE)) ?>">
        <?= csrfField() ?>
        <input type="hidden" name="term_id" value="<?= (int)$termId ?>">
        <input type="hidden" name="checkin_latitude" id="checkinLat" value="">
        <input type="hidden" name="checkin_longitude" id="checkinLng" value="">
        <input type="hidden" name="distance_from_home" id="inputDistance" value="">

        <!-- 2 Clean Unified Cards Side-by-Side (Matches Mockup 06) -->
        <div class="row g-3 align-items-start">
            <!-- Left Card: Check-in + Camera Dropzones -->
            <div class="col-12 col-lg-5" id="visitStep1">
                <div class="card border-0 shadow-sm rounded-4">
                    <div class="card-body p-3 p-md-4">
                        <div class="d-flex justify-content-between align-items-center mb-3">
                            <h6 class="fw-bold mb-0"><i class="bi bi-pin-map-fill text-danger me-2"></i>1. เช็คอินพิกัด &amp; ถ่ายรูปหลักฐาน</h6>
                        </div>

                        <div class="checkin-status-card mb-3" id="checkinCardBox">
                            <div class="min-w-0">
                                <div id="distanceAlert" role="status" class="small fw-semibold text-dark">
                                    <i class="bi bi-compass me-1 text-muted"></i>ยังไม่ได้กดเช็คอินตำแหน่ง
                                </div>
                                <div class="small text-muted" id="checkinCoordHint" style="font-size:.75rem;">ใช้เมื่อลงพื้นที่จริง (ไม่บังคับ)</div>
                            </div>
                            <button type="button" class="btn btn-sm btn-outline-primary rounded-pill px-3 flex-shrink-0 fw-semibold" id="btnCheckin">
                                <i class="bi bi-crosshair me-1"></i>เช็คอิน
                            </button>
                        </div>

                        <!-- Mini Map Preview (appears when coordinates exist) -->
                        <div class="map-container rounded-3 border d-none mb-3" id="checkinMap" style="height: 175px;"></div>

                        <!-- 2 Big Tappable Camera Dropzones -->
                        <label class="form-label small fw-bold mb-2">แนบภาพหลักฐาน (ย่อขนาดอัตโนมัติ สูงสุด 2 รูป)</label>
                        <div class="row g-2">
                            <div class="col-6">
                                <label class="photo-dropzone" for="visitPhoto1">
                                    <input type="file" id="visitPhoto1" name="photos[]" accept="image/jpeg,image/png,image/webp" class="visually-hidden photo-input" data-preview="preview1">
                                    <div id="preview1" class="photo-dropzone-preview"><img src="" alt="ตัวอย่างภาพที่ 1" class="d-none"></div>
                                    <div class="photo-dropzone-empty">
                                        <span class="photo-dropzone-icon"><i class="bi bi-camera-fill"></i></span>
                                        <span class="fw-semibold small d-block">แตะถ่ายรูปที่ 1</span>
                                        <span class="text-muted" style="font-size:.72rem;">สภาพบ้าน/สิ่งแวดล้อม</span>
                                    </div>
                                </label>
                            </div>
                            <div class="col-6">
                                <label class="photo-dropzone" for="visitPhoto2">
                                    <input type="file" id="visitPhoto2" name="photos[]" accept="image/jpeg,image/png,image/webp" class="visually-hidden photo-input" data-preview="preview2">
                                    <div id="preview2" class="photo-dropzone-preview"><img src="" alt="ตัวอย่างภาพที่ 2" class="d-none"></div>
                                    <div class="photo-dropzone-empty">
                                        <span class="photo-dropzone-icon"><i class="bi bi-camera-fill"></i></span>
                                        <span class="fw-semibold small d-block">แตะถ่ายรูปที่ 2</span>
                                        <span class="text-muted" style="font-size:.72rem;">ขณะพบผู้เรียน/ผู้ปกครอง</span>
                                    </div>
                                </label>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Right Card: Date (Thai BE) + Type Pills + 4-in-a-Row Risk Cards + Observations + Followup + Submit -->
            <div class="col-12 col-lg-7" id="visitStep2">
                <div class="card border-0 shadow-sm rounded-4">
                    <div class="card-body p-3 p-md-4">
                        <div class="row g-3 mb-3">
                            <div class="col-12 col-sm-5">
                                <label class="form-label small fw-bold mb-1" for="visitDateDisplay">วันที่เยี่ยม (ปฏิทิน พ.ศ.) <span class="text-danger">*</span></label>
                                <div class="input-group">
                                    <span class="input-group-text bg-white border-end-0"><i class="bi bi-calendar3 text-primary"></i></span>
                                    <input type="text" id="visitDateDisplay" class="form-control border-start-0 thai-date fw-semibold" data-target="visitDateIso" readonly value="<?= e(thaiDate($defaultVisitDate)) ?>" required>
                                </div>
                                <input type="hidden" id="visitDateIso" name="visit_date" value="<?= e($defaultVisitDate) ?>">
                            </div>
                            <div class="col-12 col-sm-7">
                                <label class="form-label small fw-bold mb-1">วิธีลงพื้นที่</label>
                                <div class="visit-type-pills" role="radiogroup" aria-label="วิธีลงพื้นที่">
                                    <?php foreach ($visitTypes as $val => [$icon, $label]): ?>
                                    <label class="visit-type-pill">
                                        <input type="radio" name="visit_type" value="<?= e($val) ?>" <?= $val === 'home_visit' ? 'checked' : '' ?>>
                                        <span><i class="bi <?= e($icon) ?> me-1"></i><?= e($label) ?></span>
                                    </label>
                                    <?php endforeach; ?>
                                </div>
                            </div>
                        </div>

                        <!-- 4-in-a-Row Compact Risk Cards -->
                        <div class="mb-3">
                            <label class="form-label small fw-bold mb-1">ประเมินระดับความเสี่ยง (แตะเลือก 1 การ์ด) <span class="text-danger">*</span></label>
                            <div class="risk-card-grid risk-grid-4" role="radiogroup" aria-label="ระดับความเสี่ยง">
                                <?php foreach ($riskOptions as $val => [$title, $desc, $cls]): ?>
                                <label class="risk-card-option <?= e($cls) ?>">
                                    <input type="radio" name="risk_level" value="<?= e($val) ?>" <?= $val === 'low' ? 'checked' : '' ?> required>
                                    <span class="risk-opt-title"><?= e($title) ?></span>
                                    <span class="risk-opt-desc"><?= e($desc) ?></span>
                                </label>
                                <?php endforeach; ?>
                            </div>
                        </div>

                        <!-- Step 3: Observations -->
                        <div id="visitStep3">
                            <?php include __DIR__ . '/_observations.php'; ?>
                        </div>

                        <!-- Expandable Followup Fields -->
                        <div id="followupBox" class="p-3 bg-light rounded-3 mb-3" style="display: none;">
                            <div class="row g-2">
                                <div class="col-12 col-sm-7">
                                    <label class="form-label small fw-semibold mb-1" for="followupTitleInput">หัวข้อที่ต้องติดตาม</label>
                                    <input type="text" id="followupTitleInput" name="followup_title" class="form-control form-control-sm" placeholder="เช่น ประสานขอรับทุนการศึกษา...">
                                </div>
                                <div class="col-12 col-sm-5">
                                    <label class="form-label small fw-semibold mb-1" for="nextFollowupDisplay">ครบกำหนด (พ.ศ.)</label>
                                    <input type="text" id="nextFollowupDisplay" class="form-control form-control-sm thai-date" data-target="nextFollowupIso" readonly value="<?= e(thaiDate($defaultNextFollowup)) ?>">
                                    <input type="hidden" id="nextFollowupIso" name="next_followup_date" value="<?= e($defaultNextFollowup) ?>">
                                </div>
                            </div>
                        </div>

                        <!-- Clean Bottom Footer: Inline Followup Toggle + Actions -->
                        <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 pt-3 border-top visit-actions sticky-submit-bar">
                            <div class="form-check form-switch mb-0">
                                <input class="form-check-input" type="checkbox" name="followup_required" id="checkFollowup" value="1">
                                <label class="form-check-label small fw-semibold text-dark" for="checkFollowup">ต้องการติดตามช่วยเหลือต่อ</label>
                            </div>
                            <div class="d-flex gap-2">
                                <a href="<?= $baseUrl ?>/students/<?= $student['id'] ?>" class="btn btn-outline-secondary px-3">ยกเลิก</a>
                                <button type="submit" class="btn btn-primary px-4 fw-semibold">
                                    <i class="bi bi-check2-circle me-1"></i>บันทึกผลการเยี่ยมบ้าน
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </form>
</div>
