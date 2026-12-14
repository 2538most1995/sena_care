<?php
if (!defined('APP_ROOT')) die();
$baseUrl = rtrim((require APP_ROOT . '/app/config/config.php')['app_url'], '/');
$navigationUrl = googleMapsUrl($student['latitude'] ?? null, $student['longitude'] ?? null);
$draft = $_SESSION['visit_edit_draft'][$visit['id']] ?? [];
$checkinLat = $visit['checkin_latitude'] ?? null;
$checkinLng = $visit['checkin_longitude'] ?? null;
$distMeters = isset($visit['distance_from_home']) ? (int)$visit['distance_from_home'] : null;
?>
<div class="container-fluid px-3 px-md-4 py-3 visit-record-page">

    <div class="mb-3">
        <a href="<?= $baseUrl ?>/visits/<?= $visit['id'] ?>" data-back-link class="text-decoration-none text-secondary small fw-medium">
            <i class="bi bi-arrow-left me-1"></i> ย้อนกลับ
        </a>
    </div>

    <!-- Student Info Header -->
    <div class="card border-0 shadow-sm rounded-4 mb-4 bg-primary text-white p-4">
        <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3">
            <div>
                <span class="badge bg-white text-primary mb-2">แก้ไขผลการเยี่ยมบ้าน #<?= $visit['id'] ?></span>
                <h3 class="fw-bold mb-1"><?= e($student['prefix'] . $student['firstname'] . ' ' . $student['lastname']) ?></h3>
                <div class="opacity-75 small">
                    <span class="me-3"><i class="bi bi-card-heading me-1"></i> รหัสนักศึกษา: <?= e($student['student_code']) ?></span>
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

    <form method="POST" action="<?= $baseUrl ?>/visits/<?= $visit['id'] ?>/edit" enctype="multipart/form-data" id="visitEditForm" data-visit-form
          data-home-lat="<?= $navigationUrl !== null ? e($student['latitude']) : '' ?>"
          data-home-lng="<?= $navigationUrl !== null ? e($student['longitude']) : '' ?>"
          data-visit-draft="<?= e(json_encode($draft, JSON_INVALID_UTF8_SUBSTITUTE)) ?>">
        <?= csrfField() ?>

        <div class="row g-4">
            <!-- Left Column: Check-in, Meta, Photos -->
            <div class="col-12 col-lg-5">

                <!-- 1. GPS Check-in Card -->
                <div class="card border-0 shadow-sm rounded-4 mb-4">
                    <div class="card-header bg-white border-0 pt-4 px-4 pb-0">
                        <h5 class="fw-bold mb-0 text-dark"><i class="bi bi-geo-alt-fill text-danger me-2"></i>1. พิกัดการลงพื้นที่ (ถ้ามี)</h5>
                    </div>
                    <div class="card-body p-4">
                        <p class="small text-muted mb-3">กดปุ่มเพื่อดึงพิกัดปัจจุบันจากอุปกรณ์ใหม่ หากต้องการอัปเดตตำแหน่งที่เช็คอิน</p>

                        <button type="button" class="btn btn-outline-danger w-100 py-2 mb-3 fw-bold" id="btnCheckin">
                            <i class="bi bi-pin-map-fill me-2 fs-5"></i> กดเช็คอินตำแหน่งปัจจุบันใหม่
                        </button>

                        <div class="row g-2 mb-3">
                            <div class="col-6">
                                <label class="form-label small text-muted" for="checkinLat">ละติจูด</label>
                                <input type="text" inputmode="decimal" name="checkin_latitude" id="checkinLat" class="form-control form-control-sm coord-input" readonly value="<?= $checkinLat !== null ? number_format($checkinLat, 6, '.', '') : '' ?>" placeholder="รอเช็คอิน">
                            </div>
                            <div class="col-6">
                                <label class="form-label small text-muted" for="checkinLng">ลองจิจูด</label>
                                <input type="text" inputmode="decimal" name="checkin_longitude" id="checkinLng" class="form-control form-control-sm coord-input" readonly value="<?= $checkinLng !== null ? number_format($checkinLng, 6, '.', '') : '' ?>" placeholder="รอเช็คอิน">
                            </div>
                        </div>

                        <!-- Distance Result Alert -->
                        <div id="distanceAlert" role="status" class="alert <?= $distMeters !== null ? ($distMeters <= 200 ? 'alert-success fw-bold' : 'alert-warning fw-bold') : 'alert-light border text-muted' ?> rounded-3 p-2 small mb-3 text-center">
                            <?php if ($distMeters !== null): ?>
                                <i class="bi bi-check-circle-fill me-1"></i> เช็คอินแล้ว: ระยะห่าง <?= number_format($distMeters) ?> เมตร จากพิกัดบ้าน
                            <?php else: ?>
                                <i class="bi bi-compass me-1"></i> ยังไม่ได้กดเช็คอิน
                            <?php endif; ?>
                        </div>
                        <input type="hidden" name="distance_from_home" id="inputDistance" value="<?= $distMeters ?? '' ?>">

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
                        <?php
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
                        <div class="mb-3">
                            <label class="form-label small fw-semibold" for="visitEditDateDisplay">วันที่เยี่ยม (ปฏิทิน พ.ศ.) <span class="text-danger">*</span></label>
                            <div class="input-group">
                                <span class="input-group-text bg-white border-end-0"><i class="bi bi-calendar3 text-primary"></i></span>
                                <input type="text" id="visitEditDateDisplay" class="form-control border-start-0 thai-date" data-target="visitEditDateIso" readonly value="<?= e(thaiDate($visit['visit_date'])) ?>" required>
                            </div>
                            <input type="hidden" id="visitEditDateIso" name="visit_date" value="<?= e($visit['visit_date']) ?>">
                        </div>

                        <div class="mb-3">
                            <label class="form-label small fw-semibold">ประเภทการติดตาม</label>
                            <div class="visit-type-pills" role="radiogroup" aria-label="ประเภทการติดตาม">
                                <?php foreach ($visitTypes as $val => [$icon, $label]): ?>
                                <label class="visit-type-pill">
                                    <input type="radio" name="visit_type" value="<?= e($val) ?>" <?= ($visit['visit_type'] ?? 'home_visit') === $val ? 'checked' : '' ?>>
                                    <span><i class="bi <?= e($icon) ?> me-1"></i><?= e($label) ?></span>
                                </label>
                                <?php endforeach; ?>
                            </div>
                        </div>

                        <div class="mb-3">
                            <label class="form-label small fw-semibold">ระดับความเสี่ยงที่ประเมิน <span class="text-danger">*</span></label>
                            <div class="risk-card-grid" role="radiogroup" aria-label="ระดับความเสี่ยง">
                                <?php foreach ($riskOptions as $val => [$title, $desc, $cls]): ?>
                                <label class="risk-card-option <?= e($cls) ?>">
                                    <input type="radio" name="risk_level" value="<?= e($val) ?>" <?= ($visit['risk_level'] ?? 'low') === $val ? 'checked' : '' ?> required>
                                    <span class="risk-opt-title"><?= e($title) ?></span>
                                    <span class="risk-opt-desc"><?= e($desc) ?></span>
                                </label>
                                <?php endforeach; ?>
                            </div>
                        </div>

                        <!-- Existing Photos -->
                        <?php if (!empty($visit['photos'])): ?>
                        <div class="mb-3">
                            <label class="form-label small fw-semibold text-dark">ภาพถ่ายเดิมที่บันทึกไว้</label>
                            <div class="row g-2">
                                <?php foreach ($visit['photos'] as $p): ?>
                                    <div class="col-6">
                                        <div class="border rounded-3 p-2 bg-light position-relative">
                                            <a href="<?= $baseUrl ?>/public/uploads/visits/<?= e($p['stored_name']) ?>"
                                               data-lightbox
                                               data-alt="ภาพถ่ายเดิมที่บันทึกไว้"
                                               title="คลิกเพื่อดูรูปขนาดเต็ม">
                                                <img src="<?= $baseUrl ?>/public/uploads/visits/<?= e($p['stored_name']) ?>" class="img-fluid rounded border mb-2" alt="ภาพถ่ายเดิมที่บันทึกไว้" style="height: 100px; width: 100%; object-fit: cover;">
                                            </a>
                                            <div class="form-check">
                                                <input class="form-check-input" type="checkbox" name="delete_photos[]" value="<?= $p['id'] ?>" id="del_photo_<?= $p['id'] ?>">
                                                <label class="form-check-label small text-danger fw-semibold" for="del_photo_<?= $p['id'] ?>">
                                                    <i class="bi bi-trash me-1"></i> ลบรูปนี้
                                                </label>
                                            </div>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        </div>
                        <?php endif; ?>

                        <!-- New Photos Upload (2 Photos) -->
                        <div class="mb-3">
                            <label class="form-label small fw-semibold">อัปโหลดภาพถ่ายใหม่ (2 ภาพ)</label>

                            <div class="row g-3">
                                <div class="col-12 col-sm-6">
                                    <label class="form-label small text-muted">ภาพที่ 1: สภาพแวดล้อมที่เกี่ยวข้องกับการเรียน</label>
                                    <input type="file" name="photos[]" accept="image/jpeg,image/png,image/webp" class="form-control form-control-sm photo-input" data-preview="previewEdit1">
                                    <div id="previewEdit1" class="mt-2"><img src="" alt="ตัวอย่างภาพหลักฐานที่ 1" class="img-thumbnail d-none" style="max-height:120px;"></div>
                                </div>
                                <div class="col-12 col-sm-6">
                                    <label class="form-label small text-muted">ภาพที่ 2: หลักฐานการพบหรือกิจกรรมที่ผู้เรียนยินยอม</label>
                                    <input type="file" name="photos[]" accept="image/jpeg,image/png,image/webp" class="form-control form-control-sm photo-input" data-preview="previewEdit2">
                                    <div id="previewEdit2" class="mt-2"><img src="" alt="ตัวอย่างภาพหลักฐานที่ 2" class="img-thumbnail d-none" style="max-height:120px;"></div>
                                </div>
                            </div>
                            <div class="form-text small text-muted mt-1"><i class="bi bi-info-circle me-1"></i>แนบรูปภาพใหม่เฉพาะภาพที่ต้องการเพิ่มหรือแทนที่ (JPG, PNG, WEBP)</div>
                        </div>
                    </div>
                </div>

                <!-- 3. Followup Option -->
                <div class="card border-0 shadow-sm rounded-4 mb-4">
                    <div class="card-body p-4">
                        <div class="form-check form-switch mb-3">
                            <input class="form-check-input" type="checkbox" name="followup_required" id="checkFollowup" value="1" <?= !empty($visit['followup_required']) ? 'checked' : '' ?>>
                            <label class="form-check-label fw-bold text-dark" for="checkFollowup">
                                ต้องการส่งต่อ / ติดตามช่วยเหลือเพิ่มเติม
                            </label>
                        </div>

                        <div id="followupBox" style="display: <?= !empty($visit['followup_required']) ? 'block' : 'none' ?>;">
                            <div class="mb-3">
                                <label class="form-label small fw-semibold">หัวข้อที่ต้องติดตาม</label>
                                <input type="text" name="followup_title" class="form-control" value="<?= e($followup['title'] ?? '') ?>" placeholder="เช่น ประสานขอรับทุนการศึกษา, ตรวจสอบการส่งงาน...">
                            </div>
                            <div class="mb-3">
                                <?php $editNextFollowup = $visit['next_followup_date'] ?? date('Y-m-d', strtotime('+14 days')); ?>
                                <label class="form-label small fw-semibold" for="editNextFollowupDisplay">วันที่ครบกำหนดติดตาม (พ.ศ.)</label>
                                <div class="input-group">
                                    <span class="input-group-text bg-white border-end-0"><i class="bi bi-calendar-event text-primary"></i></span>
                                    <input type="text" id="editNextFollowupDisplay" class="form-control border-start-0 thai-date" data-target="editNextFollowupIso" readonly value="<?= e(thaiDate($editNextFollowup)) ?>">
                                </div>
                                <input type="hidden" id="editNextFollowupIso" name="next_followup_date" value="<?= e($editNextFollowup) ?>">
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

                        <div class="d-flex justify-content-end gap-2 visit-actions sticky-submit-bar">
                            <a href="<?= $baseUrl ?>/visits/<?= $visit['id'] ?>" class="btn btn-outline-secondary px-4">ยกเลิก</a>
                            <button type="submit" class="btn btn-primary px-5 fw-semibold">
                                <i class="bi bi-check2-circle me-1"></i> บันทึกการแก้ไข
                            </button>
                        </div>

                    </div>
                </div>
            </div>
        </div>
    </form>
</div>
