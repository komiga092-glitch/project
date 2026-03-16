<?php
session_start();
include 'db.php';
include 'app_layout.php';

$msg = '';
$msgType = 'success';
$edit_mode = false;
$edit = ['employee_id' => '', 'employee_name' => '', 'nic' => '', 'phone' => '', 'email' => '', 'position' => '', 'basic_salary' => '', 'join_date' => ''];
if (isset($_GET['delete'])) {
    $id = (int)$_GET['delete'];
    if ($conn->query("DELETE FROM employees WHERE employee_id=$id")) $msg = 'Employee deleted successfully.';
    else {
        $msg = 'Delete failed: ' . $conn->error;
        $msgType = 'danger';
    }
}
if (isset($_GET['edit'])) {
    $id = (int)$_GET['edit'];
    $q = $conn->query("SELECT * FROM employees WHERE employee_id=$id");
    if ($q && $q->num_rows) {
        $edit = $q->fetch_assoc();
        $edit_mode = true;
    }
}
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['employee_name'] ?? '');
    $nic = trim($_POST['nic'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $position = trim($_POST['position'] ?? '');
    $basic = (float)($_POST['basic_salary'] ?? 0);
    $join = trim($_POST['join_date'] ?? '');
    if ($name === '' || $join === '') {
        $msg = 'Employee name and join date are required.';
        $msgType = 'danger';
    } elseif (isset($_POST['add_employee'])) {
        $stmt = $conn->prepare("INSERT INTO employees (ngo_id, employee_name, nic, phone, email, position, basic_salary, join_date) VALUES (NULL,?,?,?,?,?,?,?)");
        $stmt->bind_param('sssssds', $name, $nic, $phone, $email, $position, $basic, $join);
        if ($stmt->execute()) $msg = 'Employee added successfully.';
        else {
            $msg = 'Error: ' . $stmt->error;
            $msgType = 'danger';
        }
    } elseif (isset($_POST['update_employee'])) {
        $id = (int)($_POST['employee_id'] ?? 0);
        $stmt = $conn->prepare("UPDATE employees SET employee_name=?, nic=?, phone=?, email=?, position=?, basic_salary=?, join_date=? WHERE employee_id=?");
        $stmt->bind_param('sssssdsi', $name, $nic, $phone, $email, $position, $basic, $join, $id);
        if ($stmt->execute()) {
            $msg = 'Employee updated successfully.';
            $edit_mode = false;
            $edit = ['employee_id' => '', 'employee_name' => '', 'nic' => '', 'phone' => '', 'email' => '', 'position' => '', 'basic_salary' => '', 'join_date' => ''];
        } else {
            $msg = 'Update failed: ' . $stmt->error;
            $msgType = 'danger';
        }
    }
}
$list = $conn->query("SELECT * FROM employees ORDER BY employee_id DESC");
app_page_header('Employee Management', 'employee.php');
?>
<div class="card page-card p-4 mb-4">
    <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">
        <h4 class="section-title mb-0"><?= $edit_mode ? 'Edit Employee' : 'Add New Employee' ?></h4><span class="badge text-bg-primary">Total: <?= (int)app_scalar($conn, "SELECT COUNT(*) FROM employees", 0) ?></span>
    </div><?php if ($msg): ?><div class="alert alert-<?= app_e($msgType) ?> rounded-4"><?= app_e($msg) ?></div><?php endif; ?><form method="post" class="row g-3"><?php if ($edit_mode): ?><input type="hidden" name="employee_id" value="<?= app_e($edit['employee_id']) ?>"><?php endif; ?><div class="col-md-6"><label class="form-label">Employee Name</label><input class="form-control form-control-lg rounded-4" name="employee_name" required value="<?= app_e($edit['employee_name']) ?>"></div>
        <div class="col-md-3"><label class="form-label">NIC</label><input class="form-control form-control-lg rounded-4" name="nic" value="<?= app_e($edit['nic']) ?>"></div>
        <div class="col-md-3"><label class="form-label">Phone</label><input class="form-control form-control-lg rounded-4" name="phone" value="<?= app_e($edit['phone']) ?>"></div>
        <div class="col-md-4"><label class="form-label">Email</label><input class="form-control form-control-lg rounded-4" type="email" name="email" value="<?= app_e($edit['email']) ?>"></div>
        <div class="col-md-4"><label class="form-label">Position</label><input class="form-control form-control-lg rounded-4" name="position" value="<?= app_e($edit['position']) ?>"></div>
        <div class="col-md-2"><label class="form-label">Basic Salary</label><input class="form-control form-control-lg rounded-4" type="number" step="0.01" name="basic_salary" value="<?= app_e($edit['basic_salary']) ?>"></div>
        <div class="col-md-2"><label class="form-label">Join Date</label><input class="form-control form-control-lg rounded-4" type="date" name="join_date" required value="<?= app_e($edit['join_date']) ?>"></div>
        <div class="col-12 d-flex gap-2"><?php if ($edit_mode): ?><button class="btn btn-success rounded-pill px-4" name="update_employee">Update Employee</button><a class="btn btn-secondary rounded-pill px-4" href="employee.php">Cancel</a><?php else: ?><button class="btn btn-primary rounded-pill px-4" name="add_employee">Save Employee</button><?php endif; ?></div>
    </form>
</div>
<div class="card page-card p-4">
    <h4 class="section-title mb-3">Employee List</h4>
    <div class="table-responsive table-wrap">
        <table class="table table-hover align-middle mb-0">
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Name</th>
                    <th>Position</th>
                    <th>Phone</th>
                    <th>Email</th>
                    <th>Basic Salary</th>
                    <th>Action</th>
                </tr>
            </thead>
            <tbody><?php while ($row = $list->fetch_assoc()): ?><tr>
                        <td><?= (int)$row['employee_id'] ?></td>
                        <td><?= app_e($row['employee_name']) ?></td>
                        <td><?= app_e($row['position']) ?></td>
                        <td><?= app_e($row['phone']) ?></td>
                        <td><?= app_e($row['email']) ?></td>
                        <td><?= number_format((float)$row['basic_salary'], 2) ?></td>
                        <td><a class="btn btn-sm btn-outline-primary rounded-pill" href="employee.php?edit=<?= (int)$row['employee_id'] ?>">Edit</a> <a class="btn btn-sm btn-outline-danger rounded-pill" href="employee.php?delete=<?= (int)$row['employee_id'] ?>" onclick="return confirm('Delete this employee?')">Delete</a></td>
                    </tr><?php endwhile; ?></tbody>
        </table>
    </div>
</div>
<?php app_page_footer(); ?>