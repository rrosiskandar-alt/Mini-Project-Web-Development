<?php
require __DIR__.'/common.php';
$pageTitle = 'FloodCare | Manage Users';
$search = trim((string)filter_input(INPUT_GET, 'search'));
$filters = array_merge(['admin'], $roles);
$role = filter_input(INPUT_GET, 'role');
if (!in_array($role, $filters, true)) $role = '';

$users = userQuery("SELECT u.user_id,u.name,u.email,u.phone,u.role,u.created_at,
    (SELECT COUNT(*) FROM relief_centres c WHERE c.coordinator_id=u.user_id) AS centres
    FROM users u WHERE (?='' OR u.role=?)
    AND LOCATE(?, CONCAT_WS(' ',u.name,u.email,u.phone)) > 0
    ORDER BY u.user_id DESC", $role, $role, $search);
$colors = ['admin'=>'primary','donor'=>'success','coordinator'=>'dark','recipient'=>'secondary'];
include __DIR__.'/../../includes/admin-header.php';
?>
<div class="page-heading d-flex justify-content-between align-items-center flex-wrap gap-2 mb-4">
    <div><h1>Manage Users</h1><p class="mb-0">Manage accounts and review coordinator assignments.</p></div>
    <a href="add-user.php" class="btn btn-primary"><i class="bi bi-person-plus"></i> Add User</a>
</div>
<?php foreach (['flash_success'=>'success','flash_error'=>'danger'] as $key=>$color): ?>
    <?php if (isset($_SESSION[$key])): ?>
        <div class="alert alert-<?= $color ?> alert-dismissible fade show" role="alert">
            <?= userHtml($_SESSION[$key]) ?>
            <button class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
        <?php unset($_SESSION[$key]); ?>
    <?php endif; ?>
<?php endforeach; ?>
<form method="get" class="content-card mb-4">
    <div class="row g-3 align-items-end">
        <div class="col-lg-6">
            <label class="form-label" for="search">Search Users</label>
            <input class="form-control" type="search" id="search" name="search"
                   placeholder="Name, email or phone" value="<?= userHtml($search) ?>">
        </div>
        <div class="col-lg-3">
            <label class="form-label" for="role">Role</label>
            <select id="role" name="role" class="form-select">
                <option value="">All Roles</option>
                <?php foreach ($filters as $item): ?>
                    <option value="<?= $item ?>" <?= $role===$item?'selected':'' ?>><?= ucfirst($item) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-lg-3 d-flex gap-2">
            <button class="btn btn-primary"><i class="bi bi-search"></i> Search</button>
            <a href="users.php" class="btn btn-outline-secondary">Reset</a>
        </div>
    </div>
</form>
<section class="content-card">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h4 class="mb-0"><i class="bi bi-people me-2"></i>User List</h4>
        <span class="badge rounded-pill bg-primary"><?= $users->num_rows ?> results</span>
    </div>
    <div class="table-responsive">
        <table class="table table-hover align-middle">
            <thead class="table-light"><tr>
                <th>Name</th><th>Contact</th><th>Role</th><th>Registered</th><th>Actions</th>
            </tr></thead>
            <tbody>
            <?php if (!$users->num_rows): ?>
                <tr><td colspan="5" class="text-center py-4">No matching users.</td></tr>
            <?php endif; ?>
            <?php foreach ($users as $u): $id = (int)$u['user_id']; ?>
                <tr>
                    <th scope="row"><?= userHtml($u['name']) ?></th>
                    <td><?= userHtml($u['email']) ?><br><small class="text-muted"><?= userHtml($u['phone'] ?: '—') ?></small></td>
                    <td>
                        <span class="badge bg-<?= $colors[$u['role']] ?? 'secondary' ?>"><?= userHtml(ucfirst($u['role'])) ?></span>
                        <?php if ($u['centres']): ?><br><small>Assigned centres: <?= (int)$u['centres'] ?></small><?php endif; ?>
                    </td>
                    <td><?= userHtml(substr($u['created_at'] ?? '', 0, 10)) ?></td>
                    <td>
                    <?php if ($u['role']==='admin'): ?>
                        <small class="text-muted"><?= $id===$adminId?'Your account':'Protected' ?></small>
                    <?php else: ?>
                        <div class="d-flex gap-2 flex-nowrap">
                            <a class="btn btn-sm btn-outline-primary" href="edit-user.php?id=<?= $id ?>"
                               title="Edit user" aria-label="Edit <?= userHtml($u['name']) ?>"><i class="bi bi-pencil-square"></i></a>
                            <form method="post" action="delete-user.php" class="m-0"
                                  onsubmit="return confirm('Permanently delete ' + this.dataset.account + '?')"
                                  data-account="<?= userHtml($u['email']) ?>">
                                <input type="hidden" name="id" value="<?= $id ?>">
                                <input type="hidden" name="csrf_token" value="<?= csrfToken() ?>">
                                <button class="btn btn-sm btn-outline-danger" title="Delete user"
                                        aria-label="Delete <?= userHtml($u['name']) ?>" <?= $u['centres']?'disabled':'' ?>><i class="bi bi-trash"></i></button>
                            </form>
                        </div>
                    <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</section>
<?php include __DIR__.'/../../includes/admin-footer.php'; ?>
