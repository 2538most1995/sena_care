<?php
if (!defined('APP_ROOT')) die();
$baseUrl = rtrim((require APP_ROOT . '/app/config/config.php')['app_url'], '/');
$totalTrackings = count($trackings);
$activeCount = count(array_filter($trackings, static fn($tracking) => $tracking['cancelled_at'] === null));
?>
<div class="<?= !empty($isPanel) ? 'graduate-panel' : 'container-fluid px-3 px-md-4 py-3' ?>">
    <?php if (empty($isPanel)): ?>
    <a href="<?= e(url('graduates')) ?>" class="small">← กลับรายชื่อผู้สำเร็จการศึกษา</a>
    <?php endif; ?>

    <?php include __DIR__ . '/_profile.php'; ?>

    <?php if (!$activeCount): ?>
        <div class="w-100">
            <?php if ($canTrack): ?>
                <div class="alert bg-primary-subtle text-primary-emphasis border-0 d-flex align-items-start gap-2">
                    <i class="bi bi-info-circle-fill"></i>
                    <span>ยังไม่มีผลการติดตาม กรอกแบบฟอร์มด้านล่างเพื่อเริ่มบันทึก</span>
                </div>
                <?php
                $formAction = url('graduates/' . $graduate['id'] . '/track');
                $tracking = null;
                $graduateId = (int)$graduate['id'];
                include __DIR__ . '/_form.php';
                ?>
            <?php else: ?>
                <div class="alert alert-secondary"><i class="bi bi-info-circle me-1"></i>สิทธิ์ผู้บริหาร: ดูข้อมูลได้อย่างเดียว ยังไม่มีผลการติดตามสำหรับผู้สำเร็จการศึกษารายนี้</div>
            <?php endif; ?>
        </div>
    <?php endif; ?>

    <?php if ($totalTrackings): ?>
        <div class="graduate-history-heading d-flex align-items-center gap-2 mt-3 mb-3">
            <h5 class="fw-bold mb-0"><i class="bi bi-clock-history me-2 text-primary"></i>ประวัติการติดตาม</h5>
            <span class="badge bg-light text-secondary border"><?= $totalTrackings ?> รายการ</span>
        </div>
        <div class="alert alert-danger d-none" role="alert" data-tracking-cancel-error tabindex="-1"></div>

        <div class="tracking-list">
            <?php foreach ($trackings as $index => $t):
                $round = $totalTrackings - $index;
                $trackingPath = 'graduates/' . $graduate['id'] . '/track/' . $t['id'];
            ?>
                <div class="tracking-card">
                    <div class="tracking-card-head">
                        <span class="tracking-round">ครั้งที่ <?= $round ?></span>
                        <?php if ($t['cancelled_at'] !== null): ?>
                            <span class="badge bg-secondary">ยกเลิกแล้ว</span>
                        <?php elseif ($canTrack): ?>
                            <div class="d-flex flex-wrap gap-2 ms-auto">
                                <a class="btn btn-sm btn-outline-secondary" href="<?= e(url($trackingPath . '/edit')) ?>" data-panel-url="<?= e(url($trackingPath . '/edit')) ?>">
                                    <i class="bi bi-pencil me-1" aria-hidden="true"></i>แก้ไข
                                </a>
                                <form method="post" action="<?= e(url($trackingPath . '/cancel')) ?>" data-graduate-cancel
                                      onsubmit="return confirm('ยืนยันยกเลิกผลการติดตามครั้งนี้? ประวัติและรูปหลักฐานจะยังถูกเก็บไว้');">
                                    <?= csrfField() ?>
                                    <button class="btn btn-sm btn-outline-danger" type="submit">
                                        <i class="bi bi-x-circle me-1" aria-hidden="true"></i>ยกเลิกการติดตาม
                                    </button>
                                </form>
                            </div>
                        <?php endif; ?>
                    </div>

                    <div class="tracking-card-content <?= !empty($t['image_path']) ? 'has-photo' : '' ?>">
                        <div class="tracking-card-summary">
                            <div class="d-flex flex-wrap gap-2 mb-2">
                                <span class="tracking-date"><i class="bi bi-calendar3 me-1"></i><?= e(thaiDateTime($t['tracked_at'])) ?></span>
                                <span class="tracking-user"><i class="bi bi-person me-1"></i><?= e(($t['firstname'] ?? '') . ' ' . ($t['lastname'] ?? '')) ?></span>
                                <?php if ($t['cancelled_at'] !== null): ?>
                                    <span class="tracking-date">ยกเลิกเมื่อ <?= e(thaiDateTime($t['cancelled_at'])) ?></span>
                                <?php endif; ?>
                            </div>
                            <div class="d-flex flex-wrap gap-1 mb-2">
                                <?php if ($t['categories']): ?>
                                    <?php foreach ($t['categories'] as $cat): ?>
                                        <span class="badge bg-primary-subtle text-primary-emphasis"><?= e($categories[$cat] ?? $cat) ?></span>
                                    <?php endforeach; ?>
                                <?php else: ?>
                                    <span class="text-muted small">ไม่ได้ระบุหมวด</span>
                                <?php endif; ?>
                            </div>

                            <?php if (trim((string)($t['other_detail'] ?? '')) !== ''): ?>
                                <p class="tracking-detail"><?= nl2br(e($t['other_detail'])) ?></p>
                            <?php endif; ?>
                        </div>

                        <?php if (!empty($t['image_path'])): ?>
                            <a class="tracking-evidence" href="<?= e($baseUrl . '/' . $t['image_path']) ?>" data-lightbox data-alt="ภาพหลักฐานการติดตามผู้สำเร็จการศึกษา" title="คลิกเพื่อดูรูปขนาดเต็ม"
                               <?php if ($canTrack && $t['cancelled_at'] === null): ?>
                               data-photo-rotate-url="<?= e(url($trackingPath . '/rotate')) ?>" data-photo-key="<?= e(hash('sha256', $t['image_path'])) ?>"
                               <?php endif; ?>>
                                <img src="<?= e($baseUrl . '/' . $t['image_path']) ?>" alt="ภาพหลักฐานการติดตาม" class="tracking-photo" loading="lazy"
                                     data-photo-rotation="<?= (int)$t['image_rotation'] ?>">
                                <span><i class="bi bi-arrows-fullscreen me-1" aria-hidden="true"></i>ดูรูปหลักฐาน</span>
                            </a>
                        <?php endif; ?>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>
