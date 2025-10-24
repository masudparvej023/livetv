<?php include 'config.php'; ?>
<?php
session_start();
if(!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true){
    header("Location: login.php");
    exit;
}

// Category add/delete (same as before)
if(isset($_POST['add_category'])){
  $name = trim($_POST['category_name']);
  if($name != "") {
    $stmt = $connect->prepare("INSERT IGNORE INTO categories (name) VALUES (?)");
    $stmt->bind_param("s",$name);
    $stmt->execute();
  }
  header("Location: admin.php"); exit;
}
if(isset($_GET['del_cat'])){
  $id = intval($_GET['del_cat']);
  $stmt = $connect->prepare("DELETE FROM categories WHERE id=?");
  $stmt->bind_param("i",$id); $stmt->execute();
  header("Location: admin.php"); exit;
}

// Add channel
if(isset($_POST['add'])){
  $name = $_POST['name']; $logo = $_POST['logo']; $stream_url = $_POST['stream_url'];
  $category_id = $_POST['category_id']; $status = $_POST['status'];
  $stmt = $connect->prepare("INSERT INTO channels (name, logo, stream_url, category_id, status) VALUES (?,?,?,?,?)");
  $stmt->bind_param("sssis",$name,$logo,$stream_url,$category_id,$status);
  $stmt->execute();
  header("Location: admin.php"); exit;
}

// Edit channel
if(isset($_POST['edit'])){
  $id = intval($_POST['id']); $name = $_POST['name']; $logo = $_POST['logo']; $stream_url = $_POST['stream_url'];
  $category_id = $_POST['category_id']; $status = $_POST['status'];
  $stmt = $connect->prepare("UPDATE channels SET name=?, logo=?, stream_url=?, category_id=?, status=? WHERE id=?");
  $stmt->bind_param("sssisi",$name,$logo,$stream_url,$category_id,$status,$id);
  $stmt->execute();
  header("Location: admin.php"); exit;
}

// Delete channel
if(isset($_GET['delete'])){
  $id = intval($_GET['delete']);
  $stmt = $connect->prepare("DELETE FROM channels WHERE id=?");
  $stmt->bind_param("i",$id); $stmt->execute();
  header("Location: admin.php"); exit;
}

$categories = $connect->query("SELECT * FROM categories ORDER BY name ASC");
$channels = $connect->query("SELECT channels.*, categories.name AS category_name FROM channels LEFT JOIN categories ON channels.category_id = categories.id ORDER BY added_on DESC");
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<title>Admin Panel - Live TV</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
<style>
body{background:#0d0d0d;color:#fff;font-family:Arial, sans-serif}
header{background:linear-gradient(45deg,#ff0000,#ffcc00);padding:1rem;color:#000;font-weight:700;margin-bottom:20px}
.card{background:#1a1a1a;border:none}
</style>
</head>
<body>
<header class="text-center">Live TV Admin Panel <a href="logout.php" class="btn btn-sm btn-danger float-end me-3">Logout</a></header>
<div class="container">
  <!-- Category manager -->
  <div class="card mb-4">
    <div class="card-header bg-warning text-dark fw-bold">Manage Categories</div>
    <div class="card-body">
      <form method="post" class="row g-2">
        <div class="col-md-8"><input name="category_name" class="form-control" placeholder="New category name" required></div>
        <div class="col-md-4"><button name="add_category" class="btn btn-success">Add Category</button></div>
      </form>
      <ul class="list-group list-group-flush mt-3 bg-dark">
        <?php $catList = $connect->query("SELECT * FROM categories ORDER BY id DESC");
        while($cat = $catList->fetch_assoc()){
          echo "<li class='list-group-item bg-dark d-flex justify-content-between align-items-center text-white'>{$cat['name']} <a href='?del_cat={$cat['id']}' class='btn btn-danger btn-sm' onclick=\"return confirm('Delete category?')\">Delete</a></li>";
        } ?>
      </ul>
    </div>
  </div>

  <!-- Add Channel -->
  <div class="card mb-4">
    <div class="card-header bg-success fw-bold">Add Channel</div>
    <div class="card-body">
      <form method="post">
        <div class="row g-2">
          <div class="col-md-3"><input name="name" class="form-control" placeholder="Channel name" required></div>
          <div class="col-md-3"><input name="logo" class="form-control" placeholder="Logo URL" required></div>
          <div class="col-md-3"><input name="stream_url" class="form-control" placeholder="Stream URL" required></div>
          <div class="col-md-2">
            <select name="category_id" class="form-select" required>
              <option value="">Select category</option>
              <?php $categories->data_seek(0); while($c = $categories->fetch_assoc()){ echo "<option value='{$c['id']}'>{$c['name']}</option>"; } ?>
            </select>
          </div>
          <div class="col-md-1">
            <select name="status" class="form-select"><option value="active">Active</option><option value="inactive">Inactive</option></select>
          </div>
        </div>
        <button name="add" class="btn btn-primary btn-sm mt-2">Add Channel</button>
      </form>
    </div>
  </div>

  <!-- Channel list -->
  <div class="card">
    <div class="card-header bg-info text-dark fw-bold">Channels</div>
    <div class="card-body table-responsive">
      <table class="table table-dark table-striped align-middle">
        <thead><tr><th>ID</th><th>Logo</th><th>Name</th><th>Category</th><th>Status</th><th>Stream URL</th><th>Action</th></tr></thead>
        <tbody>
        <?php while($ch = $channels->fetch_assoc()): ?>
          <tr>
            <td><?= $ch['id'] ?></td>
            <td><img src="<?= $ch['logo'] ?>" width="50"></td>
            <td><?= htmlspecialchars($ch['name']) ?></td>
            <td><?= $ch['category_name'] ?: '<small class="text-danger">None</small>' ?></td>
            <td><?= ucfirst($ch['status']) ?></td>
            <td><small><?= htmlspecialchars($ch['stream_url']) ?></small></td>
            <td>
              <button class="btn btn-primary btn-sm" data-bs-toggle="modal" data-bs-target="#edit<?= $ch['id'] ?>">Edit</button>
              <a href="?delete=<?= $ch['id'] ?>" class="btn btn-danger btn-sm" onclick="return confirm('Delete channel?')">Delete</a>
            </td>
          </tr>

          <!-- Edit Modal -->
          <div class="modal fade" id="edit<?= $ch['id'] ?>" tabindex="-1">
            <div class="modal-dialog">
              <div class="modal-content bg-dark text-white">
                <div class="modal-header"><h5>Edit Channel</h5><button class="btn-close btn-close-white" data-bs-dismiss="modal"></button></div>
                <div class="modal-body">
                  <form method="post">
                    <input type="hidden" name="id" value="<?= $ch['id'] ?>">
                    <div class="mb-2"><input name="name" class="form-control" value="<?= htmlspecialchars($ch['name']) ?>" required></div>
                    <div class="mb-2"><input name="logo" class="form-control" value="<?= htmlspecialchars($ch['logo']) ?>" required></div>
                    <div class="mb-2"><input name="stream_url" class="form-control" value="<?= htmlspecialchars($ch['stream_url']) ?>" required></div>
                    <div class="mb-2">
                      <select name="category_id" class="form-select" required>
                        <?php
                        $opts = $connect->query("SELECT * FROM categories ORDER BY name ASC");
                        while($cat = $opts->fetch_assoc()){
                          $sel = ($cat['id'] == $ch['category_id']) ? 'selected' : '';
                          echo "<option value='{$cat['id']}' $sel>{$cat['name']}</option>";
                        }
                        ?>
                      </select>
                    </div>
                    <div class="mb-2">
                      <select name="status" class="form-select"><option value="active" <?= $ch['status']=='active'?'selected':'' ?>>Active</option><option value="inactive" <?= $ch['status']=='inactive'?'selected':'' ?>>Inactive</option></select>
                    </div>
                    <button name="edit" class="btn btn-success btn-sm">Save</button>
                  </form>
                </div>
              </div>
            </div>
          </div>

        <?php endwhile; ?>
        </tbody>
      </table>
    </div>
  </div>

</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
