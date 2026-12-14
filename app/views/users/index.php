<?php
if (!defined('APP_ROOT')) die();
$baseUrl = rtrim((require APP_ROOT . '/app/config/config.php')['app_url'], '/');
$users = $usersData['data'] ?? [];
$total = $usersData['total'] ?? 0;
$hasActiveFilter = !empty($filters['search']) || !empty($filters['role']) || !empty($filters['status']);
?>
<div class="container-fluid px-3 px-md-4 py-3">

    <!-- Header -->
    <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3 mb-4">
        <div>
            <h4 class="fw-bold mb-1"><i class="bi bi-people-fill text-primary me-2"></i>จัดการผู้ใช้งานระบบ</h4>
            <p class="text-muted small mb-0">รายชื่อผู้ดูแลระบบ ครูผู้สอน และผู้บริหาร (ทั้งหมด <?= number_format($total) ?> คน)</p>
        </div>
        <div class="d-flex flex-wrap gap-2">
            <a href="<?= $baseUrl ?>/users/<?= currentUserId() ?>/edit" class="btn btn-outline-primary">
                <i class="bi bi-person-lock me-1"></i> แก้ไขบัญชีของฉัน
            </a>
            <a class="btn btn-primary" href="<?= e(url('integrations/sdl')) ?>">
                <i class="bi bi-arrow-repeat me-1"></i> ข้อมูลครูจาก SDL_school
            </a>
        </div>
    </div>

    <!-- Filter Bar -->
    <div class="card border-0 shadow-sm rounded-4 mb-4">
        <div class="card-body p-3 p-md-4">
            <form method="GET" action="<?= $baseUrl ?>/users" class="filter-grid">
                <div>
                    <label class="form-label small fw-semibold text-secondary" for="userSearch">ค้นหาผู้ใช้</label>
                    <input type="text" id="userSearch" name="search" class="form-control" placeholder="ชื่อ, นามสกุล หรือชื่อผู้ใช้" value="<?= e($filters['search'] ?? '') ?>">
                </div>
                <div>
                    <label class="form-label small fw-semibold text-secondary" for="userRole">บทบาท</label>
                    <select id="userRole" name="role" class="form-select">
                        <option value="">ทุกบทบาท</option>
                        <option value="super_admin" <?= ($filters['role'] ?? '') === 'super_admin' ? 'selected' : '' ?>>ผู้ดูแลระบบสูงสุด</option>
                        <option value="admin" <?= ($filters['role'] ?? '') === 'admin' ? 'selected' : '' ?>>ผู้ดูแลระบบ</option>
                        <option value="teacher" <?= ($filters['role'] ?? '') === 'teacher' ? 'selected' : '' ?>>ครู</option>
                        <option value="executive" <?= ($filters['role'] ?? '') === 'executive' ? 'selected' : '' ?>>ผู้บริหาร</option>
                    </select>
                </div>
                <div class="filter-actions">
                    <button type="submit" class="btn btn-primary"><i class="bi bi-funnel me-1"></i>กรอง</button>
                    <?php if ($hasActiveFilter): ?>
                        <a href="<?= $baseUrl ?>/users" class="btn btn-outline-secondary" title="ล้างตัวกรอง">ล้างตัวกรอง</a>
                    <?php endif; ?>
                </div>
            </form>
        </div>
    </div>

    <!-- Users Table Card -->
    <div class="card border-0 shadow-sm rounded-4 overflow-hidden mb-4">
        <?php if (empty($users)): ?>
        <div class="empty-state py-5 text-center">
            <i class="bi bi-people fs-1 text-muted d-block mb-2"></i>
            <p class="text-muted mb-0">ไม่พบผู้ใช้งานตามเงื่อนไขที่เลือก</p>
        </div>
        <?php else: ?>
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0 records-table users-table">
                <thead class="table-light">
                    <tr>
                        <th class="ps-4">ชื่อ-นามสกุล</th>
                        <th>ชื่อผู้ใช้</th>
                        <th>ติดต่อ</th>
                        <th>บทบาท</th>
                        <th>ศกร.ตำบล</th>
                        <th class="text-center">สถานะ</th>
                        <th class="text-center">จัดการ</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($users as $u): ?>
                        <?php
                            $safeEmail = displayEmail($u['email'] ?? '');
                            $telHref = phoneTelHref($u['phone'] ?? '');
                            $roleBadge = [
                                'super_admin' => 'bg-danger',
                                'admin'       => 'bg-primary',
                                'teacher'     => 'bg-success',
                                'executive'   => 'bg-info',
                            ];
                        ?>
                        <tr>
                            <td class="ps-4">
                                <div class="d-flex align-items-center gap-2">
                                    <div class="avatar avatar-sm bg-primary-subtle text-primary fw-bold flex-shrink-0">
                                        <?= e(avatarInitial($u['firstname'] ?? '', $u['prefix'] ?? '')) ?>
                                    </div>
                                    <span class="fw-semibold text-dark user-fullname"><?= e(($u['prefix'] ?? '') . $u['firstname'] . ' ' . $u['lastname']) ?></span>
                                </div>
                            </td>
                            <td><code class="user-code"><?= e($u['username']) ?></code></td>
                            <td>
                                <div class="small">
                                    <?php if ($telHref): ?>
                                        <a href="<?= e($telHref) ?>" class="phone-link d-block"><?= e(formatPhone($u['phone'])) ?></a>
                                    <?php elseif (!empty($u['phone'])): ?>
                                        <span class="d-block"><?= e(formatPhone($u['phone'])) ?></span>
                                    <?php endif; ?>
                                    <?php if ($safeEmail !== '-'): ?>
                                        <span class="text-muted text-break d-block"><?= e($safeEmail) ?></span>
                                    <?php elseif (empty($u['phone'])): ?>
                                        <span class="text-muted">-</span>
                                    <?php endif; ?>
                                </div>
                            </td>
                            <td>
                                <span class="badge rounded-pill <?= $roleBadge[$u['role']] ?? 'bg-secondary' ?>"><?= e(roleLabel($u['role'])) ?></span>
                            </td>
                            <td><small class="text-body"><?= e($u['center_name'] ?: '-') ?></small></td>
                            <td class="text-center">
                                <span class="badge rounded-pill <?= $u['status'] === 'active' ? 'bg-success' : 'bg-secondary' ?>">
                                    <?= $u['status'] === 'active' ? 'ใช้งานปกติ' : 'ปิดใช้งาน' ?>
                                </span>
                            </td>
                            <td class="text-center">
                                <?php if ($u['role'] !== 'super_admin' || isSuperAdmin()): ?>
                                    <a class="btn btn-sm btn-outline-primary text-nowrap" href="<?= $baseUrl ?>/users/<?= $u['id'] ?>/edit">
                                        <i class="bi bi-pencil me-1"></i>แก้ไข
                                    </a>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php endif; ?>
    </div>
<?= paginationHtml($page, $usersData['total_pages'], $baseUrl.'/users', $filters) ?>
</div>

