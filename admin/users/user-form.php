<?php
if (!isset($editing)) { http_response_code(404); exit; }
$title = $editing ? 'Edit User' : 'Add User';
$pageTitle = 'FloodCare | '.$title;
$error = '';
$name = $email = $phone = '';
$role = 'donor';
if ($editing) {
    $id = userIdFrom(INPUT_GET);
    $account = userQuery('SELECT name,email,phone,role FROM users WHERE user_id=?', $id)->fetch_assoc();
    if (!$account || !in_array($account['role'], $roles, true) || $id === $adminId) {
        userNotice('Account missing or protected.');
    }
    $name = $account['name'];
    $email = $account['email'];
    $phone = $account['phone'] ?? '';
    $role = $account['role'];
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    checkUserPost();
    $name = trim((string)filter_input(INPUT_POST,'name'));
    $email = trim((string)filter_input(INPUT_POST,'email'));
    $phone = trim((string)filter_input(INPUT_POST,'phone'));
    $role = (string)filter_input(INPUT_POST,'role');
    $password = (string)filter_input(INPUT_POST,'password');

    if (!$name || strlen($name)>100) {
        $error = 'Enter a name of up to 100 bytes.';
    } elseif (!filter_var($email,FILTER_VALIDATE_EMAIL) || strlen($email)>150) {
        $error = 'Enter a valid email address.';
    } elseif ($phone!=='' && !preg_match('/^[0-9+() -]{7,20}$/D',$phone)) {
        $error = 'Enter a phone number with 7–20 characters.';
    } elseif (!in_array($role, $roles, true)) {
        $error = 'Choose a valid role.';
    } elseif (!$editing && (strlen($password)<8 || strlen($password)>72 || strpos($password,chr(0))!==false)) {
        $error = 'Use a password of 8–72 bytes.';
    } elseif (!$editing && $password !== filter_input(INPUT_POST,'confirm_password')) {
        $error = 'The passwords do not match.';
    } else {
        try {
            if ($editing) {
                if ($role !== 'coordinator' && userQuery('SELECT centre_id FROM relief_centres WHERE coordinator_id=? LIMIT 1',$id)->num_rows) {
                    userNotice('Reassign this coordinator’s centres before changing the role.');
                }
                userQuery("UPDATE users SET name=?,email=?,phone=?,role=?
                    WHERE user_id=? AND role <> 'admin'", $name,$email,$phone,$role,$id);
                userNotice('User updated successfully.',true);
            } else {
                $hash = password_hash($password, PASSWORD_DEFAULT);
                userQuery('INSERT INTO users(name,email,phone,role,password) VALUES(?,?,?,?,?)',
                    $name,$email,$phone,$role,$hash);
                userNotice('User added successfully.',true);
            }
        } catch (mysqli_sql_exception $e) {
            if ($e->getCode()===1062) {
                $error = 'This email is already registered.';
            } else {
                error_log($e->getMessage());
                $error = 'Unable to save this account.';
            }
        }
    }
}
include __DIR__.'/../../includes/admin-header.php';
?>
<div class="page-heading"><h1><?= $title ?></h1>
<p><?= $editing ? 'Update contact information and role. The password stays unchanged.' : 'Create a FloodCare account.' ?></p></div>
<form method="post" class="content-card">
    <input type="hidden" name="csrf_token" value="<?= csrfToken() ?>">
    <?php if ($error): ?><div class="alert alert-danger" role="alert"><?= userHtml($error) ?></div><?php endif; ?>
    <div class="row g-3">
        <div class="col-md-6">
            <label for="name" class="form-label">Full Name *</label>
            <input class="form-control" id="name" name="name" required maxlength="100" value="<?= userHtml($name) ?>">
        </div>
        <div class="col-md-6">
            <label for="email" class="form-label">Email *</label>
            <input type="email" class="form-control" id="email" name="email" required maxlength="150" value="<?= userHtml($email) ?>">
        </div>
        <div class="col-md-6">
            <label for="phone" class="form-label">Phone</label>
            <input type="tel" class="form-control" id="phone" name="phone" maxlength="20" value="<?= userHtml($phone) ?>">
        </div>
        <div class="col-md-6">
            <label for="role" class="form-label">Role *</label>
            <select class="form-select" id="role" name="role" required>
                <?php foreach ($roles as $option): ?>
                    <option value="<?= $option ?>" <?= $role===$option?'selected':'' ?>><?= ucfirst($option) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <?php if (!$editing): ?>
            <?php foreach (['password'=>'Password','confirm_password'=>'Confirm Password'] as $key=>$label): ?>
                <div class="col-md-6">
                    <label for="<?= $key ?>" class="form-label"><?= $label ?> *</label>
                    <input type="password" autocomplete="new-password" class="form-control" name="<?= $key ?>" id="<?= $key ?>" minlength="8" maxlength="72" required>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>
    <div class="d-flex gap-2 justify-content-end mt-4">
        <a class="btn btn-outline-secondary" href="users.php">Cancel</a>
        <button type="submit" class="btn btn-primary"><?= $editing?'Save Changes':'Create User' ?></button>
    </div>
</form>
<?php include __DIR__.'/../../includes/admin-footer.php'; ?>
