<?php
session_start();
if(!isset($_SESSION['user_id'])){
  header('Location: login.html');
  exit;
}
$groupId = isset($_GET['group_id']) ? intval($_GET['group_id']) : 0;
if($groupId <= 0){
  header('Location: groups.php');
  exit;
}
$user_name = $_SESSION['name'] ?? 'User';
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8" />
  <meta name="viewport" content="width=device-width,initial-scale=1" />
  <title>Group Details · Splitwise Plus</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">
  <link rel="stylesheet" href="css/dashboard.css" />
</head>
<body class="bg-light" style="min-height:100vh;">
  <nav class="navbar navbar-expand-lg bg-white shadow-sm">
    <div class="container">
      <a class="navbar-brand fw-semibold" href="dashboard.php"><i class="bi bi-people"></i> Splitwise Plus</a>
      <div class="d-flex align-items-center gap-2">
        <span class="text-muted">Hi, <?php echo htmlspecialchars($user_name); ?>!</span>
        <a class="btn btn-outline-secondary btn-sm" href="groups.php"><i class="bi bi-arrow-left"></i> Back to Groups</a>
        <a class="btn btn-outline-secondary btn-sm" href="backend/logout.php"><i class="bi bi-box-arrow-right"></i> Logout</a>
      </div>
    </div>
  </nav>

  <main class="container py-5" data-group-id="<?php echo $groupId; ?>">
    <div id="group-header" class="mb-4"></div>
    <div class="row g-4">
      <div class="col-lg-4">
        <div class="list-card h-100" id="group-summary"></div>
      </div>
      <div class="col-lg-8">
        <div class="list-card h-100">
          <div class="d-flex justify-content-between align-items-center mb-3">
            <h5 class="mb-0">Expenses</h5>
            <div class="d-flex gap-2">
              <button class="btn btn-sm btn-outline-primary" id="btn-add-expense"><i class="bi bi-plus-circle"></i> Add Expense</button>
              <button class="btn btn-sm btn-outline-secondary" id="btn-refresh-expenses"><i class="bi bi-arrow-clockwise"></i></button>
            </div>
          </div>
          <div id="expense-list" class="recent-expenses"></div>
          <div class="text-muted small" id="expenses-empty" style="display:none;">No expenses yet. Add one to get started.</div>
        </div>
      </div>
    </div>
  </main>

  <div class="toast" id="group-toast"></div>

  <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
  <script src="js/group-details.js"></script>
</body>
</html>
