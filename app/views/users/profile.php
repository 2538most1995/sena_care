<?php if (!defined('APP_ROOT')) die(); $user = currentUser(); ?>
<div class="container-fluid px-3 px-md-4 py-3">
    <div class="mx-auto" style="max-width:640px">
        <div class="mb-3">
            <a href="<?= e(url('dashboard')) ?>" class="text-decoration-none text-secondary small fw-medium">
                <i class="bi bi-arrow-left me-1"></i>กลับแดชบอร์ด
            </a>
        </div>
        <div class="card border-0 shadow-sm rounded-4">
            <div class="card-body p-4">
                <div class="d-flex align-items-center gap-3 mb-4">
                    <div class="avatar avatar-lg bg-primary-subtle text-primary fw-bold flex-shrink-0">
                        <?= e(avatarInitial($user['firstname'] ?? '', $user['prefix'] ?? '')) ?>
                    </div>
                    <div>
                        <h4 class="fw-bold mb-1"><?= e(($user['prefix'] ?? '') . ($user['firstname'] ?? '') . ' ' . ($user['lastname'] ?? '')) ?></h4>
                        <span class="badge rounded-pill bg-primary-subtle text-primary"><?= e(roleLabel($user['role'] ?? '')) ?></span>
                    </div>
                </div>
                <div class="row g-3 mb-4 small">
                    <div class="col-4 text-muted">ชื่อผู้ใช้</div>
                    <div class="col-8 fw-semibold"><code><?= e($user['username'] ?? '-') ?></code></div>
                    <div class="col-4 text-muted">บทบาท</div>
                    <div class="col-8 fw-medium"><?= e(roleLabel($user['role'] ?? '')) ?></div>
                </div>
                <div class="alert alert-info border-0 rounded-3 small mb-4">
                    <i class="bi bi-info-circle me-1"></i>บัญชีครูใช้ชื่อผู้ใช้และรหัสผ่านเดียวกับ SDL_school กรุณาแก้ไขข้อมูลที่ระบบต้นทาง แล้วให้ผู้ดูแลซิงก์ข้อมูลล่าสุด
                </div>
                <a class="btn btn-outline-primary" href="<?= e(url('dashboard')) ?>">กลับแดชบอร์ด</a>
            </div>
        </div>
    </div>
</div>
