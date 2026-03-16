<?php
session_start();
include 'db.php';
include 'app_layout.php';

$msg = '';
$msgType = 'success';
$edit_mode = false;
$edit = ['donor_id' => '', 'donor_name' => '', 'phone' => '', 'email' => '', 'address' => ''];
if (isset($_GET['delete'])) {
    $id = (int)$_GET['delete'];
    if ($conn->query("DELETE FROM donors WHERE donor_id=$id")) {
        $msg = 'Donor deleted successfully.';
    } else {
        $msg = 'Delete failed: ' . $conn->error;
        $msgType = 'danger';
    }
}
if (isset($_GET['edit'])) {
    $id = (int)$_GET['edit'];
    $q = $conn->query("SELECT * FROM donors WHERE donor_id=$id");
    if ($q && $q->num_rows) {
        $edit = $q->fetch_assoc();
        $edit_mode = true;
    }
}
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['donor_name'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $address = trim($_POST['address'] ?? '');
    if ($name === '') {
        $msg = 'Donor name is required.';
        $msgType = 'danger';
    } elseif (isset($_POST['add_donor'])) {
        $stmt = $conn->prepare("INSERT INTO donors (donor_name, phone, email, address) VALUES (?,?,?,?)");
        $stmt->bind_param('ssss', $name, $phone, $email, $address);
        if ($stmt->execute()) $msg = 'Donor added successfully.';
        else {
            $msg = 'Error: ' . $stmt->error;
            $msgType = 'danger';
        }
    } elseif (isset($_POST['update_donor'])) {
        $id = (int)($_POST['donor_id'] ?? 0);
        $stmt = $conn->prepare("UPDATE donors SET donor_name=?, phone=?, email=?, address=? WHERE donor_id=?");
        $stmt->bind_param('ssssi', $name, $phone, $email, $address, $id);
        if ($stmt->execute()) {
            $msg = 'Donor updated successfully.';
            $edit_mode = false;
            $edit = ['donor_id' => '', 'donor_name' => '', 'phone' => '', 'email' => '', 'address' => ''];
        } else {
            $msg = 'Update failed: ' . $stmt->error;
            $msgType = 'danger';
        }
    }
}
$list = $conn->query("SELECT * FROM donors ORDER BY donor_id DESC");
app_page_header('Donor Management', 'donar.php');
?>
<div class="card page-card p-4 mb-4">
    <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">
        <h4 class="section-title mb-0"><?= $edit_mode ? 'Edit Donor' : 'Add New Donor' ?></h4><span class="badge text-bg-primary">Total: <?= (int)app_scalar($conn, "SELECT COUNT(*) FROM donors", 0) ?></span>
    </div>
    <?php if ($msg): ?><div class="alert alert-<?= app_e($msgType) ?> rounded-4"><?= app_e($msg) ?></div><?php endif; ?>
    <form method="post" class="row g-3">
        <?php if ($edit_mode): ?><input type="hidden" name="donor_id" value="<?= app_e($edit['donor_id']) ?>"><?php endif; ?>
        <div class="col-md-6"><label class="form-label">Donor Name</label><input class="form-control form-control-lg rounded-4" type="text" name="donor_name" required value="<?= app_e($edit['donor_name']) ?>"></div>
        <div class="col-md-6"><label class="form-label">Phone</label><input class="form-control form-control-lg rounded-4" type="text" name="phone" value="<?= app_e($edit['phone']) ?>"></div>
        <div class="col-md-6"><label class="form-label">Email</label><input class="form-control form-control-lg rounded-4" type="email" name="email" value="<?= app_e($edit['email']) ?>"></div>
        <div class="col-md-6"><label class="form-label">Address</label><input class="form-control form-control-lg rounded-4" type="text" name="address" value="<?= app_e($edit['address']) ?>"></div>
        <div class="col-12 d-flex gap-2"><?php if ($edit_mode): ?><button class="btn btn-success rounded-pill px-4" name="update_donor">Update Donor</button><a class="btn btn-secondary rounded-pill px-4" href="donar.php">Cancel</a><?php else: ?><button class="btn btn-primary rounded-pill px-4" name="add_donor">Save Donor</button><?php endif; ?></div>
    </form>
</div>
<div class="card page-card p-4">
    <h4 class="section-title mb-3">Donor List</h4>
    <div class="table-responsive table-wrap">
        <table class="table table-hover align-middle mb-0">
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Name</th>
                    <th>Phone</th>
                    <th>Email</th>
                    <th>Address</th>
                    <th>Action</th>
                </tr>
            </thead>
            <tbody><?php while ($row = $list->fetch_assoc()): ?><tr>
                        <td><?= (int)$row['donor_id'] ?></td>
                        <td><?= app_e($row['donor_name']) ?></td>
                        <td><?= app_e($row['phone']) ?></td>
                        <td><?= app_e($row['email']) ?></td>
                        <td><?= app_e($row['address']) ?></td>
                        <td><a class="btn btn-sm btn-outline-primary rounded-pill" href="donar.php?edit=<?= (int)$row['donor_id'] ?>">Edit</a> <a class="btn btn-sm btn-outline-danger rounded-pill" href="donar.php?delete=<?= (int)$row['donor_id'] ?>" onclick="return confirm('Delete this donor?')">Delete</a></td>
                    </tr><?php endwhile; ?></tbody>
        </table>
    </div>
</div>
<?php app_page_footer(); ?>