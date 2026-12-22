<?php
$active = 'departments';
$page_title = 'Manage Departments - CarePoint Admin';
require_once __DIR__ . '/_layout_top.php';

$editId = isset($_GET['edit']) ? (int)$_GET['edit'] : 0;
$editDep = null;
if ($editId > 0) {
    $s = $pdo->prepare("SELECT * FROM departments WHERE id=?");
    $s->execute([$editId]);
    $editDep = $s->fetch();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    try {
        if ($action === 'create' || $action === 'update') {
            $id = (int)($_POST['id'] ?? 0);
            $name = trim($_POST['name'] ?? '');
            $description = trim($_POST['description'] ?? '');
            $icon = trim($_POST['icon'] ?? 'stethoscope');
            if ($name === '') { set_flash('error', 'Department name is required.'); redirect('/admin/departments.php'.($id?'?edit='.$id:'')); }
            if ($action === 'create') {
                $pdo->prepare("INSERT INTO departments (name, description, icon) VALUES (?,?,?)")->execute([$name,$description,$icon]);
                set_flash('success', 'Department added.');
            } else {
                $pdo->prepare("UPDATE departments SET name=?, description=?, icon=? WHERE id=?")->execute([$name,$description,$icon,$id]);
                set_flash('success', 'Department updated.');
            }
            redirect('/admin/departments.php');
        } elseif ($action === 'delete') {
            $id = (int)($_POST['id'] ?? 0);
            $count = $pdo->prepare("SELECT COUNT(*) FROM doctors WHERE department_id=?");
            $count->execute([$id]);
            if ((int)$count->fetchColumn() > 0) {
                set_flash('error', 'Cannot delete department because doctors are assigned to it. Reassign or remove those doctors first.');
            } else {
                $pdo->prepare("DELETE FROM departments WHERE id=?")->execute([$id]);
                set_flash('success', 'Department deleted.');
            }
            redirect('/admin/departments.php');
        }
    } catch (Throwable $e) {
        if ($e instanceof PDOException && $e->getCode() === '23000') {
            set_flash('error', 'Cannot complete action due to related records or duplicate name.');
        } else {
            set_flash('error', 'Action failed. Please try again.');
        }
        redirect('/admin/departments.php');
    }
}

$departments = $pdo->query("SELECT dep.*, (SELECT COUNT(*) FROM doctors d WHERE d.department_id=dep.id) AS doctor_count FROM departments dep ORDER BY dep.name")->fetchAll();
?>
<div class="dash-page-head">
  <div>
    <h1>Manage Departments</h1>
    <p>Add, edit, or remove hospital departments.</p>
  </div>
</div>

<div class="card form-card mb-24">
  <h2 style="font-family:'Fraunces',Georgia,serif;font-size:1.4rem;color:var(--blue-900);margin-bottom:6px;"><?php echo $editDep ? 'Edit Department' : 'Add New Department'; ?></h2>
  <p class="muted" style="margin-bottom:22px;font-size:0.9rem;">Departments are shown on the website and used for booking.</p>
  <form method="post" action="<?= BASE_URL ?>/admin/departments.php<?php echo $editDep ? '?edit='.(int)$editDep['id'] : ''; ?>">
    <input type="hidden" name="action" value="<?php echo $editDep ? 'update' : 'create'; ?>">
    <?php if ($editDep): ?><input type="hidden" name="id" value="<?php echo (int)$editDep['id']; ?>"><?php endif; ?>
    <div class="field-row">
      <label class="field"><span>Department name <b class="req">*</b></span><input type="text" name="name" required value="<?php echo e($editDep['name'] ?? ''); ?>" placeholder="e.g. Cardiology"></label>
      <label class="field"><span>Icon key</span>
        <select name="icon">
          <?php foreach (['stethoscope','heart','baby','bone','skin','brain'] as $ic): ?>
            <option value="<?php echo $ic; ?>" <?php echo (($editDep['icon'] ?? 'stethoscope') === $ic) ? 'selected' : ''; ?>><?php echo ucfirst($ic); ?></option>
          <?php endforeach; ?>
        </select>
      </label>
    </div>
    <label class="field"><span>Description</span><textarea name="description" rows="3" placeholder="Short department description"><?php echo e($editDep['description'] ?? ''); ?></textarea></label>
    <div class="form-actions" style="margin-top:10px;">
      <?php if ($editDep): ?><a class="btn btn-ghost" href="<?= BASE_URL ?>/admin/departments.php">Cancel edit</a><?php else: ?><span></span><?php endif; ?>
      <button type="submit" class="btn btn-primary"><?php echo $editDep ? 'Update Department' : 'Add Department'; ?></button>
    </div>
  </form>
</div>

<div class="table-card">
  <div class="table-head">
    <h2>All Departments</h2>
    <span class="muted" style="font-size:0.84rem;"><?php echo count($departments); ?> department(s)</span>
  </div>
  <div class="table-wrap">
    <table class="data-table">
      <thead><tr><th>Name</th><th>Description</th><th>Doctors</th><th>Actions</th></tr></thead>
      <tbody>
        <?php foreach ($departments as $d): ?>
          <tr>
            <td class="td-strong"><?php echo e($d['name']); ?></td>
            <td class="td-muted" style="max-width:420px;"><?php echo e($d['description']); ?></td>
            <td><?php echo (int)$d['doctor_count']; ?></td>
            <td>
              <div class="action-row">
                <a class="btn btn-light btn-sm" href="<?= BASE_URL ?>/admin/departments.php?edit=<?php echo (int)$d['id']; ?>">Edit</a>
                <form method="post" action="<?= BASE_URL ?>/admin/departments.php" class="inline-form" onsubmit="return confirm('Delete this department?');">
                  <input type="hidden" name="action" value="delete">
                  <input type="hidden" name="id" value="<?php echo (int)$d['id']; ?>">
                  <button type="submit" class="btn btn-danger btn-sm">Delete</button>
                </form>
              </div>
            </td>
          </tr>
        <?php endforeach; ?>
        <?php if (empty($departments)): ?><tr><td colspan="4" class="table-empty">No departments found.</td></tr><?php endif; ?>
      </tbody>
    </table>
  </div>
</div>

<?php require_once __DIR__ . '/_layout_bottom.php'; ?>
