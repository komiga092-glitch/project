<?php
session_start();
include 'db.php';
include 'app_layout.php';

$msg = '';
$msgType = 'success';
$edit_mode = false;
$hasTotal = app_column_exists($conn, 'funds', 'total_amount');
$edit = ['fund_id' => '', 'fund_name' => '', 'description' => ''];
if (isset($_GET['delete'])) {
  $id = (int)$_GET['delete'];
  if ($conn->query("DELETE FROM funds WHERE fund_id=$id")) $msg = 'Fund deleted successfully.';
  else {
    $msg = 'Delete failed: ' . $conn->error;
    $msgType = 'danger';
  }
}
if (isset($_GET['edit'])) {
  $id = (int)$_GET['edit'];
  $q = $conn->query("SELECT * FROM funds WHERE fund_id=$id");
  if ($q && $q->num_rows) {
    $edit = $q->fetch_assoc();
    $edit_mode = true;
  }
}
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  $name = trim($_POST['fund_name'] ?? '');
  $desc = trim($_POST['description'] ?? '');
  if ($name === '') {
    $msg = 'Fund name is required.';
    $msgType = 'danger';
  } elseif (isset($_POST['add_fund'])) {
    $sql = $hasTotal ? "INSERT INTO funds (ngo_id, fund_name, description, total_amount) VALUES (NULL,?,?,0)" : "INSERT INTO funds (ngo_id, fund_name, description) VALUES (NULL,?,?)";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param('ss', $name, $desc);
    if ($stmt->execute()) $msg = 'Fund added successfully.';
    else {
      $msg = 'Error: ' . $stmt->error;
      $msgType = 'danger';
    }
  } elseif (isset($_POST['update_fund'])) {
    $id = (int)($_POST['fund_id'] ?? 0);
    $stmt = $conn->prepare("UPDATE funds SET fund_name=?, description=? WHERE fund_id=?");
    $stmt->bind_param('ssi', $name, $desc, $id);
    if ($stmt->execute()) {
      $msg = 'Fund updated successfully.';
      $edit_mode = false;
      $edit = ['fund_id' => '', 'fund_name' => '', 'description' => ''];
    } else {
      $msg = 'Update failed: ' . $stmt->error;
      $msgType = 'danger';
    }
  }
}
$list = $conn->query("SELECT * FROM funds ORDER BY fund_id DESC");
app_page_header('Fund Management', 'fund.php');
?>
<div class="card page-card p-4 mb-4">
  <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">
    <h4 class="section-title mb-0"><?= $edit_mode ? 'Edit Fund' : 'Add New Fund' ?></h4><span class="badge text-bg-primary">Total: <?= (int)app_scalar($conn, "SELECT COUNT(*) FROM funds", 0) ?></span>
  </div><?php if ($msg): ?><div class="alert alert-<?= app_e($msgType) ?> rounded-4"><?= app_e($msg) ?></div><?php endif; ?><form method="post" class="row g-3"><?php if ($edit_mode): ?><input type="hidden" name="fund_id" value="<?= app_e($edit['fund_id']) ?>"><?php endif; ?><div class="col-md-5"><label class="form-label">Fund Name</label><input class="form-control form-control-lg rounded-4" name="fund_name" required value="<?= app_e($edit['fund_name']) ?>"></div>
    <div class="col-md-7"><label class="form-label">Description</label><input class="form-control form-control-lg rounded-4" name="description" value="<?= app_e($edit['description']) ?>"></div>
    <div class="col-12 d-flex gap-2"><?php if ($edit_mode): ?><button class="btn btn-success rounded-pill px-4" name="update_fund">Update Fund</button><a class="btn btn-secondary rounded-pill px-4" href="fund.php">Cancel</a><?php else: ?><button class="btn btn-primary rounded-pill px-4" name="add_fund">Save Fund</button><?php endif; ?></div>
  </form>
</div>
<div class="card page-card p-4">
  <h4 class="section-title mb-3">Fund List</h4>
  <div class="table-responsive table-wrap">
    <table class="table table-hover align-middle mb-0">
      <thead>
        <tr>
          <th>ID</th>
          <th>Fund Name</th>
          <th>Description</th><?php if ($hasTotal): ?><th>Total Amount</th><?php endif; ?><th>Action</th>
        </tr>
      </thead>
      <tbody><?php while ($row = $list->fetch_assoc()): ?><tr>
            <td><?= (int)$row['fund_id'] ?></td>
            <td><?= app_e($row['fund_name']) ?></td>
            <td><?= app_e($row['description']) ?></td><?php if ($hasTotal): ?><td><?= number_format((float)($row['total_amount'] ?? 0), 2) ?></td><?php endif; ?><td><a class="btn btn-sm btn-outline-primary rounded-pill" href="fund.php?edit=<?= (int)$row['fund_id'] ?>">Edit</a> <a class="btn btn-sm btn-outline-danger rounded-pill" href="fund.php?delete=<?= (int)$row['fund_id'] ?>" onclick="return confirm('Delete this fund?')">Delete</a></td>
          </tr><?php endwhile; ?></tbody>
    </table>
  </div>
</div>
<?php app_page_footer(); ?>