<?php
if (!defined('APP_ROOT')) die();
$isSelf = ((int)$account['id'] === (int)currentUserId());
$cleanEmail = displayEmail($account['email'] ?? '');
?>
<div class="container-fluid px-3 px-md-4 py-3">
    <div class="mx-auto" style="max-width:640px">
        <div class="d-flex justify-content-between align-items-center mb-3">
            <a href="<?= e(url($isSelf ? 'dashboard' : 'users')) ?>" data-back-link class="text-decoration-none text-secondary small fw-medium">
                <i class="bi bi-arrow-left me-1"></i><?= $isSelf ? 'กลับแดชบอร์ด' : 'กลับไปจัดการผู้ใช้งาน' ?>
            </a>
            <?php if ($isSelf && isAdmin()): ?>
            <a href="<?= e(url('users')) ?>" class="text-decoration-none small">จัดการผู้ใช้งานทั้งหมด</a>
            <?php endif; ?>
        </div>
        <div class="card border-0 shadow-sm rounded-4"><div class="card-body p-4">
            <div class="d-flex align-items-center gap-3 mb-4">
                <div class="avatar avatar-lg bg-primary-subtle text-primary fw-bold flex-shrink-0">
                    <?= e(avatarInitial($account['firstname'] ?? '', $account['prefix'] ?? '')) ?>
                </div>
                <div>
                    <h4 class="fw-bold mb-1"><?= $isSelf ? 'ข้อมูลบัญชีและรหัสผ่านของฉัน' : 'แก้ไขข้อมูลบัญชีและรหัสผ่าน' ?></h4>
                    <div class="d-flex flex-wrap align-items-center gap-2 text-muted small">
                        <span><?= e(($account['prefix']??'').$account['firstname'].' '.$account['lastname']) ?></span>
                        <span class="badge rounded-pill bg-primary-subtle text-primary"><?= e(roleLabel($account['role'] ?? '')) ?></span>
                    </div>
                </div>
            </div>
            <?php if ($linked): ?>
                <div class="alert alert-info border-0 rounded-3">บัญชีนี้ใช้ชื่อผู้ใช้และรหัสผ่านจาก SDL_school กรุณาแก้ไขที่ระบบต้นทาง แล้วซิงก์ข้อมูลอีกครั้ง</div>
            <?php else: ?>
            <form method="post" action="<?= e(url('users/'.$account['id'].'/edit')) ?>">
                <?= csrfField() ?>
                <div class="row g-3 mb-3">
                <?php foreach (['prefix'=>'คำนำหน้า','firstname'=>'ชื่อ','lastname'=>'นามสกุล','email'=>'อีเมล','phone'=>'โทรศัพท์'] as $key=>$label): ?>
                    <?php $val = $key === 'email' ? ($cleanEmail === '-' ? '' : $cleanEmail) : ($account[$key] ?? ''); ?>
                    <div class="col-12 col-sm-6"><label class="form-label small fw-semibold" for="profile_<?= $key ?>"><?= e($label) ?></label><input class="form-control" id="profile_<?= $key ?>" name="<?= $key ?>" type="<?= $key==='email'?'email':'text' ?>" value="<?= e($val) ?>" <?= in_array($key,['firstname','lastname'])?'required':'' ?>></div>
                <?php endforeach; ?></div>
                <hr class="my-4 text-muted">
                <div class="mb-3"><label class="form-label small fw-semibold" for="accountUsername">ชื่อผู้ใช้ (Username)</label><input id="accountUsername" type="text" name="username" class="form-control" value="<?= e($account['username']) ?>" maxlength="100" autocomplete="username" required></div>
                <div class="mb-3"><label class="form-label small fw-semibold" for="accountPassword">รหัสผ่านใหม่</label><input id="accountPassword" type="password" name="new_password" class="form-control" minlength="8" autocomplete="new-password" aria-describedby="passwordHelp"><div id="passwordHelp" class="form-text">อย่างน้อย 8 ตัวอักษร เว้นว่างทั้งสองช่องหากต้องการใช้รหัสผ่านเดิม</div></div>
                <div class="mb-4"><label class="form-label small fw-semibold" for="accountPasswordConfirm">ยืนยันรหัสผ่านใหม่</label><input id="accountPasswordConfirm" type="password" name="password_confirmation" class="form-control" minlength="8" autocomplete="new-password"></div>
                <div class="d-flex flex-wrap gap-2"><button class="btn btn-primary px-4" type="submit"><i class="bi bi-check2-circle me-1"></i>บันทึกการเปลี่ยนแปลง</button><a class="btn btn-outline-secondary" href="<?= e(url($isSelf ? 'dashboard' : 'users')) ?>">ยกเลิก</a></div>
            </form>
            <?php endif; ?>
        </div></div>
    </div>
</div>
