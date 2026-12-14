<?php
if (!defined('APP_ROOT')) die();
$baseUrl = rtrim((require APP_ROOT . '/app/config/config.php')['app_url'], '/');
$navigationUrl = googleMapsUrl($student['latitude'] ?? null, $student['longitude'] ?? null);
$draft = $_SESSION['visit_edit_draft'][$visit['id']] ?? [];
$checkinLat = $visit['checkin_latitude'] ?? null;
$checkinLng = $visit['checkin_longitude'] ?? null;
$distMeters = isset($visit['distance_from_home']) ? (int)$visit['distance_from_home'] : null;
$editNextFollowup = $visit['next_followup_date'] ?? date('Y-m-d', strtotime('+14 days'));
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

    <div class="mb-2">
        <a href="<?= $baseUrl ?>/visits/<?= $visit['id'] ?>" data-back-link class="text-decoration-none text-secondary small fw-medium">
            <i class="bi bi-arrow-left me-1"></i>ย้อนกลับ
        </a>
    </div>

    <!-- Compact Single-Row Navy Header -->
    <div class="teacher-hero-banner p-3 mb-3">
        <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-2">
            <div class="d-flex align-items-center gap-3 min-w-0">
                <div class="avatar avatar-md fw-bold flex-shrink-0" style="background:rgba(255,255,255,0.18);color:#fff;">
                    <?= e(avatarInitial($student['firstname'] ?? '', $student['prefix'] ?? '')) ?>
                </div>
                <div class="min-w-0">
                    <div class="fw-bold text-white fs-5 mb-0 text-truncate">
                        แก้ไขผลการเยี่ยม #<?= (int)$visit['id'] ?>: <?= e($student['prefix'] . $student['firstname'] . ' ' . $student['lastname']) ?>
                    </div>
                    <div class="small text-white-50 d-flex flex-wrap gap-2">
                        <span><?= e($student['student_code']) ?> · <?= e(educationLevelName($student['education_level'] ?? '')) ?></span>
                        <span>· บ้านเลขที่ <?= e(trim((string)($student['house_no'] ?? '')) ?: '-') ?> ต.<?= e(trim((string)($student['subdistrict'] ?? '')) ?: '-') ?></span>
                    </div>
                </div>
            </div>
            <?php if ($navigationUrl !== null): ?>
            <a href="<?= e($navigationUrl) ?>" target="_blank" rel="noopener noreferrer" class="btn btn-sm btn-light text-primary fw-semibold rounded-pill px-3 flex-shrink-0">
                <i class="bi bi-sign-turn-right-fill me-1"></i>นำทาง GPS
            </a>
            <?php endif; ?>
        </div>
    </div>

    <form method="POST" action="<?= $baseUrl ?>/visits/<?= $visit['id'] ?>/edit" enctype="multipart/form-data" id="visitEditForm" data-visit-form
          data-home-lat="<?= $navigationUrl !== null ? e($student['latitude']) : '' ?>"
          data-home-lng="<?= $navigationUrl !== null ? e($student['longitude']) : '' ?>"
          data-visit-draft="<?= e(json_encode($draft, JSON_INVALID_UTF8_SUBSTITUTE)) ?>">
        <?= csrfField() ?>
        <input type="hidden" name="checkin_latitude" id="checkinLat" value="<?= $checkinLat !== null ? number_format((float)$checkinLat, 6, '.', '') : '' ?>">
        <input type="hidden" name="checkin_longitude" id="checkinLng" value="<?= $checkinLng !== null ? number_format((float)$checkinLng, 6, '.', '') : '' ?>">
        <input type="hidden" name="distance_from_home" id="inputDistance" value="<?= $distMeters ?? '' ?>">

        <div class="row g-3 align-items-start">
            <!-- Left Card: Check-in + Existing & New Photos -->
            <div class="col-12 col-lg-5">
                <div class="card border-0 shadow-sm rounded-4">
                    <div class="card-body p-3 p-md-4">
                        <h6 class="fw-bold mb-3"><i class="bi bi-pin-map-fill text-danger me-2"></i>1. พิกัดเช็คอิน &amp; ภาพหลักฐาน</h6>

                        <div class="checkin-status-card <?= $checkinLat !== null ? ($distMeters !== null && $distMeters > 200 ? 'is-far' : 'is-checked') : '' ?> mb-3" id="checkinCardBox">
                            <div class="min-w-0">
                                <div id="distanceAlert" role="status" class="small fw-semibold text-dark">
                                    <?php if ($distMeters !== null): ?>
                                        <i class="bi bi-check-circle-fill text-success me-1"></i>เช็คอินแล้ว · ห่างบ้าน <?= number_format($distMeters) ?> ม.
                                    <?php elseif ($checkinLat !== null): ?>
                                        <i class="bi bi-check-circle-fill text-success me-1"></i>บันทึกพิกัดเช็คอินแล้ว
                                    <?php else: ?>
                                        <i class="bi bi-compass me-1 text-muted"></i>ยังไม่ได้กดเช็คอิน
                                    <?php endif; ?>
                                </div>
                                <div class="small text-muted" id="checkinCoordHint" style="font-size:.75rem;">
                                    <?= $checkinLat !== null ? e(number_format((float)$checkinLat, 6, '.', '') . ', ' . number_format((float)$checkinLng, 6, '.', '')) : 'กดปุ่มเพื่ออัปเดตตำแหน่งปัจจุบัน' ?>
                                </div>
                            </div>
                            <button type="button" class="btn btn-sm btn-outline-primary rounded-pill px-3 flex-shrink-0 fw-semibold" id="btnCheckin">
                                <i class="bi bi-crosshair me-1"></i>เช็คอินใหม่
                            </button>
                        </div>

                        <div class="map-container rounded-3 border d-none mb-3" id="checkinMap" style="height: 175px;"></div>

                        <?php if (!empty($visit['photos'])): ?>
                        <div class="mb-3">
                            <label class="form-label small fw-bold text-dark">ภาพถ่ายเดิมที่บันทึกไว้</label>
                            <div class="row g-2">
                                <?php foreach ($visit['photos'] as $p): ?>
                                <div class="col-6">
                                    <div class="border rounded-3 p-2 bg-light">
                                        <a href="<?= $baseUrl ?>/public/uploads/visits/<?= e($p['stored_name']) ?>" data-lightbox data-alt="ภาพถ่ายเดิมที่บันทึกไว้" title="คลิกเพื่อดูรูปขนาดเต็ม">
                                            <img src="<?= $baseUrl ?>/public/uploads/visits/<?= e($p['stored_name']) ?>" class="img-fluid rounded border mb-2" alt="ภาพถ่ายเดิมที่บันทึกไว้" style="height: 92px; width: 100%; object-fit: cover;">
                                        </a>
                                        <div class="form-check mb-0">
                                            <input class="form-check-input" type="checkbox" name="delete_photos[]" value="<?= $p['id'] ?>" id="del_photo_<?= $p['id'] ?>">
                                            <label class="form-check-label small text-danger fw-semibold" for="del_photo_<?= $p['id'] ?>"><i class="bi bi-trash me-1"></i>ลบรูปนี้</label>
                                        </div>
                                    </div>
                                </div>
                                <?php endforeach; ?>
                            </div>
                        </div>
                        <?php endif; ?>

                        <label class="form-label small fw-bold mb-2">แนบภาพใหม่เพิ่มเติม (ถ้ามี)</label>
                        <div class="row g-2">
                            <div class="col-6">
                                <label class="photo-dropzone" for="visitEditPhoto1">
                                    <input type="file" id="visitEditPhoto1" name="photos[]" accept="image/jpeg,image/png,image/webp" class="visually-hidden photo-input" data-preview="previewEdit1">
                                    <div id="previewEdit1" class="photo-dropzone-preview"><img src="" alt="ตัวอย่างภาพที่ 1" class="d-none"></div>
                                    <div class="photo-dropzone-empty">
                                        <span class="photo-dropzone-icon"><i class="bi bi-camera-fill"></i></span>
                                        <span class="fw-semibold small d-block">รูปใหม่ที่ 1</span>
                                    </div>
                                </label>
                            </div>
                            <div class="col-6">
                                <label class="photo-dropzone" for="visitEditPhoto2">
                                    <input type="file" id="visitEditPhoto2" name="photos[]" accept="image/jpeg,image/png,image/webp" class="visually-hidden photo-input" data-preview="previewEdit2">
                                    <div id="previewEdit2" class="photo-dropzone-preview"><img src="" alt="ตัวอย่างภาพที่ 2" class="d-none"></div>
                                    <div class="photo-dropzone-empty">
                                        <span class="photo-dropzone-icon"><i class="bi bi-camera-fill"></i></span>
                                        <span class="fw-semibold small d-block">รูปใหม่ที่ 2</span>
                                    </div>
                                </label>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Right Card: Date + Visit Type + 4 Risk Cards + Observations + Followup + Save -->
            <div class="col-12 col-lg-7">
                <div class="card border-0 shadow-sm rounded-4">
                    <div class="card-body p-3 p-md-4">
                        <div class="row g-3 mb-3">
                            <div class="col-12 col-sm-5">
                                <label class="form-label small fw-bold mb-1" for="visitEditDateDisplay">วันที่เยี่ยม (ปฏิทิน พ.ศ.) <span class="text-danger">*</span></label>
                                <div class="input-group">
                                    <span class="input-group-text bg-white border-end-0"><i class="bi bi-calendar3 text-primary"></i></span>
                                    <input type="text" id="visitEditDateDisplay" class="form-control border-start-0 thai-date fw-semibold" data-target="visitEditDateIso" readonly value="<?= e(thaiDate($visit['visit_date'])) ?>" required>
                                </div>
                                <input type="hidden" id="visitEditDateIso" name="visit_date" value="<?= e($visit['visit_date']) ?>">
                            </div>
                            <div class="col-12 col-sm-7">
                                <label class="form-label small fw-bold mb-1">วิธีลงพื้นที่</label>
                                <div class="visit-type-pills" role="radiogroup" aria-label="วิธีลงพื้นที่">
                                    <?php foreach ($visitTypes as $val => [$icon, $label]): ?>
                                    <label class="visit-type-pill">
                                        <input type="radio" name="visit_type" value="<?= e($val) ?>" <?= ($visit['visit_type'] ?? 'home_visit') === $val ? 'checked' : '' ?>>
                                        <span><i class="bi <?= e($icon) ?> me-1"></i><?= e($label) ?></span>
                                    </label>
                                    <?php endforeach; ?>
                                </div>
                            </div>
                        </div>

                        <div class="mb-3">
                            <label class="form-label small fw-bold mb-1">ระดับความเสี่ยงที่ประเมิน <span class="text-danger">*</span></label>
                            <div class="risk-card-grid risk-grid-4" role="radiogroup" aria-label="ระดับความเสี่ยง">
                                <?php foreach ($riskOptions as $val => [$title, $desc, $cls]): ?>
                                <label class="risk-card-option <?= e($cls) ?>">
                                    <input type="radio" name="risk_level" value="<?= e($val) ?>" <?= ($visit['risk_level'] ?? 'low') === $val ? 'checked' : '' ?> required>
                                    <span class="risk-opt-title"><?= e($title) ?></span>
                                    <span class="risk-opt-desc"><?= e($desc) ?></span>
                                </label>
                                <?php endforeach; ?>
                            </div>
                        </div>

                        <?php include __DIR__ . '/_observations.php'; ?>

                        <div id="followupBox" class="p-3 bg-light rounded-3 mb-3" style="display: <?= !empty($visit['followup_required']) ? 'block' : 'none' ?>;">
                            <div class="row g-2">
                                <div class="col-12 col-sm-7">
                                    <label class="form-label small fw-semibold mb-1" for="editFollowupTitle">หัวข้อที่ต้องติดตาม</label>
                                    <input type="text" id="editFollowupTitle" name="followup_title" class="form-control form-control-sm" value="<?= e($followup['title'] ?? '') ?>" placeholder="เช่น ประสานขอรับทุนการศึกษา...">
                                </div>
                                <div class="col-12 col-sm-5">
                                    <label class="form-label small fw-semibold mb-1" for="editNextFollowupDisplay">ครบกำหนด (พ.ศ.)</label>
                                    <input type="text" id="editNextFollowupDisplay" class="form-control form-control-sm thai-date" data-target="editNextFollowupIso" readonly value="<?= e(thaiDate($editNextFollowup)) ?>">
                                    <input type="hidden" id="editNextFollowupIso" name="next_followup_date" value="<?= e($editNextFollowup) ?>">
                                </div>
                            </div>
                        </div>

                        <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 pt-3 border-top visit-actions sticky-submit-bar">
                            <div class="form-check form-switch mb-0">
                                <input class="form-check-input" type="checkbox" name="followup_required" id="checkFollowup" value="1" <?= !empty($visit['followup_required']) ? 'checked' : '' ?>>
                                <label class="form-check-label small fw-semibold text-dark" for="checkFollowup">ต้องการติดตามช่วยเหลือต่อ</label>
                            </div>
                            <div class="d-flex gap-2">
                                <a href="<?= $baseUrl ?>/visits/<?= $visit['id'] ?>" class="btn btn-outline-secondary px-3">ยกเลิก</a>
                                <button type="submit" class="btn btn-primary px-4 fw-semibold">
                                    <i class="bi bi-check2-circle me-1"></i>บันทึกการแก้ไข
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </form>
</div>
