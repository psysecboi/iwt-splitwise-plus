<?php
session_start();
if(!isset($_SESSION['user_id'])){
  header('Location: login.html');
  exit;
}
$user_name = $_SESSION['name'] ?? 'User';
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8" />
  <meta name="viewport" content="width=device-width,initial-scale=1" />
  <title>Groups & Trips · Splitwise Plus</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">
  <link rel="stylesheet" href="css/dashboard.css" />
</head>
<body class="bg-light" style="min-height:100vh;">
  <nav class="navbar navbar-expand-lg bg-white shadow-sm">
    <div class="container">
      <a class="navbar-brand fw-semibold" href="dashboard.php"><i class="bi bi-people"></i> Splitwise Plus</a>
      <div class="d-flex align-items-center gap-2">
        <span class="text-muted">Hey, <?php echo htmlspecialchars($user_name); ?>!</span>
        <a class="btn btn-outline-secondary btn-sm" href="dashboard.php"><i class="bi bi-speedometer2"></i> Dashboard</a>
        <a class="btn btn-outline-secondary btn-sm" href="backend/logout.php"><i class="bi bi-box-arrow-right"></i> Logout</a>
      </div>
    </div>
  </nav>

  <main class="container py-5">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
      <div>
        <h2 class="mb-1">Your Groups & Trips</h2>
        <p class="text-muted mb-0">Create groups, invite friends, and start splitting expenses with ease.</p>
      </div>
      <div class="d-flex gap-2">
        <button class="btn btn-outline-secondary" id="refresh-groups" type="button"><i class="bi bi-arrow-clockwise"></i></button>
        <button class="btn btn-new" data-bs-toggle="modal" data-bs-target="#modalCreateGroup" type="button"><i class="bi bi-plus-circle"></i> Create Group</button>
      </div>
    </div>

    <div id="groups-container" class="recent-expenses"></div>
    <div class="text-muted small" id="groups-empty" style="display:none;">No groups yet. Create one to get started.</div>
  </main>

  <div class="toast" id="groups-toast"></div>

  <div class="modal fade" id="modalCreateGroup" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered">
      <div class="modal-content">
        <form id="group-form">
          <div class="modal-header">
            <h5 class="modal-title"><i class="bi bi-people"></i> Create Group / Trip</h5>
            <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
          </div>
          <div class="modal-body">
            <div class="row g-3">
              <div class="col-md-6">
                <label class="form-label">Group Name</label>
                <input type="text" class="form-control" name="name" required />
              </div>
              <div class="col-md-6">
                <label class="form-label">Trip Date</label>
                <input type="date" class="form-control" name="trip_date" />
              </div>
              <div class="col-md-12">
                <label class="form-label">Description</label>
                <textarea class="form-control" name="description" rows="2" placeholder="Weekend getaway to Goa"></textarea>
              </div>
            </div>
            <hr />
            <h6>Select friends to invite</h6>
            <div id="group-member-checkboxes" class="row g-2"></div>
          </div>
          <div class="modal-footer">
            <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
            <button type="submit" class="btn btn-new">Create Group</button>
          </div>
        </form>
      </div>
    </div>
  </div>

  <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
  <script src="js/groups.js"></script>
</body>
</html>
