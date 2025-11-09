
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
  <title>Dashboard · Splitwise Plus</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">
  <link rel="stylesheet" href="css/dashboard.css" />
  <link rel="stylesheet" href="css/animations.css" />
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
  <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
</head>
<body>
  <div class="dashboard-layout">
    <aside class="sidebar" id="sidebar">
      <div class="sidebar-brand mb-4">
        <i class="bi bi-pie-chart"></i>
        <span>Splitwise Plus</span>
      </div>
      <nav class="nav flex-column" id="sidebar-nav">
        <a class="nav-link active" data-target="section-dashboard" href="#"><i class="bi bi-speedometer2"></i> <span>Dashboard</span></a>
        <a class="nav-link" data-target="section-friends" href="#"><i class="bi bi-people"></i> <span>Friends</span></a>
        <a class="nav-link" data-target="section-groups" href="#"><i class="bi bi-compass"></i> <span>Groups & Trips</span></a>
        <a class="nav-link" data-target="section-wallet" href="#"><i class="bi bi-wallet2"></i> <span>Wallet</span></a>
        <a class="nav-link" data-target="section-profile" href="#"><i class="bi bi-person-circle"></i> <span>My Profile</span></a>
        <a class="nav-link" href="backend/logout.php"><i class="bi bi-box-arrow-right"></i> <span>Logout</span></a>
      </nav>
      <div class="mt-auto small text-light-50" id="sidebar-summary">
        <div class="pill mt-3"><i class="bi bi-lightning"></i> Live synced</div>
      </div>
    </aside>

    <main class="main-content" id="main-content">
      <header class="topbar">
        <div class="d-flex align-items-center gap-2">
          <button class="btn btn-outline-secondary" id="toggle-sidebar" type="button"><i class="bi bi-list"></i></button>
          <span class="fw-semibold text-secondary">Welcome back, <?php echo htmlspecialchars($user_name); ?>!</span>
        </div>
        <div class="d-flex align-items-center gap-2">
          <div class="user-info"><i class="bi bi-person-circle"></i> <span id="topbar-user-name"><?php echo htmlspecialchars($user_name); ?></span></div>
          <button class="btn btn-new" id="open-add-expense" type="button"><i class="bi bi-plus-circle"></i> Add Expense</button>
        </div>
      </header>

      <section class="content-section active" id="section-dashboard">
        <div class="dashboard-cards">
          <div class="dashboard-card wallet fade-in">
            <div class="icon"><i class="bi bi-wallet2"></i></div>
            <div class="value" id="wallet-value">₹0.00</div>
            <div class="text-uppercase small">Wallet Balance</div>
          </div>
          <div class="dashboard-card owe fade-in">
            <div class="icon"><i class="bi bi-arrow-up-right-circle"></i></div>
            <div class="value" id="you-owe-value">₹0.00</div>
            <div class="text-uppercase small">You Owe</div>
          </div>
          <div class="dashboard-card owed fade-in">
            <div class="icon"><i class="bi bi-arrow-down-left-circle"></i></div>
            <div class="value" id="owed-to-you-value">₹0.00</div>
            <div class="text-uppercase small">Owed To You</div>
          </div>
        </div>

        <div class="chart-grid mb-4">
          <div class="chart-card">
            <div class="d-flex justify-content-between align-items-center mb-2">
              <h5 class="mb-0">Monthly Spend</h5>
              <span class="pill" id="monthly-spend-total">0</span>
            </div>
            <canvas id="monthlyChart" height="180"></canvas>
          </div>
          <div class="chart-card">
            <div class="d-flex justify-content-between align-items-center mb-2">
              <h5 class="mb-0">Balance Snapshot</h5>
            </div>
            <canvas id="walletOverviewChart" height="180"></canvas>
          </div>
          <div class="chart-card">
            <div class="d-flex justify-content-between align-items-center mb-2">
              <h5 class="mb-0">Who Owes Whom</h5>
            </div>
            <canvas id="oweChart" height="180"></canvas>
          </div>
        </div>

        <div class="row g-4 mb-4">
          <div class="col-lg-6">
            <div class="list-card h-100">
              <div class="d-flex justify-content-between align-items-center mb-3">
                <h5 class="mb-0">Recent Activity</h5>
                <span class="badge bg-light text-primary" id="activity-count">0</span>
              </div>
              <ul class="activity-list" id="activity-list"></ul>
              <div class="text-center" id="activity-empty" style="display:none;">
                <div class="small text-muted">No activity yet. Start by adding expenses!</div>
              </div>
            </div>
          </div>
          <div class="col-lg-6">
            <div class="list-card h-100">
              <div class="d-flex justify-content-between align-items-center mb-3">
                <h5 class="mb-0">Recent Expenses</h5>
                <button class="btn btn-outline-secondary btn-sm" id="go-to-expenses" type="button">View Groups</button>
              </div>
              <div class="recent-expenses" id="recent-expenses"></div>
              <div class="text-center" id="recent-expenses-empty" style="display:none;">
                <div class="small text-muted">No expenses recorded yet.</div>
              </div>
            </div>
          </div>
        </div>

        <div class="row g-4">
          <div class="col-lg-6">
            <div class="list-card h-100">
              <div class="d-flex justify-content-between align-items-center mb-3">
                <h5 class="mb-0">Upcoming Settlements</h5>
                <button class="btn btn-outline-primary btn-sm" id="open-settle-modal" type="button">Settle Up</button>
              </div>
              <div class="settlements-list" id="settlements-list"></div>
              <div class="text-center" id="settlements-empty" style="display:none;">
                <div class="small text-muted">You are all settled up.</div>
              </div>
            </div>
          </div>
          <div class="col-lg-6">
            <div class="list-card h-100">
              <div class="d-flex justify-content-between align-items-center mb-3">
                <h5 class="mb-0">Your Groups & Trips</h5>
                <button class="btn btn-outline-secondary btn-sm" data-bs-toggle="modal" data-bs-target="#modalCreateGroup" type="button">New Group</button>
              </div>
              <div class="recent-expenses" id="dashboard-groups"></div>
              <div class="text-center" id="dashboard-groups-empty" style="display:none;">
                <div class="small text-muted">Create a group to start tracking shared expenses.</div>
              </div>
            </div>
          </div>
        </div>
      </section>

      <section class="content-section" id="section-friends">
        <div class="d-flex justify-content-between align-items-center mb-3">
          <h3 class="mb-0">Friends & Connections</h3>
          <button class="btn btn-new" data-bs-toggle="modal" data-bs-target="#modalAddFriend" type="button"><i class="bi bi-person-plus"></i> Add Friend</button>
        </div>
        <div class="row g-4 mb-4">
          <div class="col-lg-4">
            <div class="form-card">
              <h5>Search people</h5>
              <div class="input-group">
                <span class="input-group-text"><i class="bi bi-search"></i></span>
                <input type="text" id="friend-search" class="form-control" placeholder="Search by name, email, or ID" />
              </div>
              <div id="friend-search-results" class="mt-3"></div>
            </div>
          </div>
          <div class="col-lg-4">
            <div class="form-card h-100">
              <h5>Pending Invites</h5>
              <div id="friend-pending" class="friend-list"></div>
              <div class="text-muted small" id="pending-empty">No pending requests.</div>
            </div>
          </div>
          <div class="col-lg-4">
            <div class="form-card h-100">
              <h5>Outgoing Requests</h5>
              <div id="friend-outgoing" class="friend-list"></div>
              <div class="text-muted small" id="outgoing-empty">You haven't sent any invites.</div>
            </div>
          </div>
        </div>
        <div class="form-card">
          <div class="d-flex justify-content-between align-items-center mb-3">
            <h5 class="mb-0">My Friends</h5>
            <span class="badge bg-primary" id="friend-count">0</span>
          </div>
          <div id="friend-list" class="friend-list"></div>
          <div class="text-muted small" id="friend-empty">Add friends to start splitting expenses.</div>
        </div>
      </section>

      <section class="content-section" id="section-groups">
        <div class="d-flex justify-content-between align-items-center mb-3">
          <h3 class="mb-0">Groups & Trips</h3>
          <div class="d-flex gap-2">
            <button class="btn btn-outline-secondary" id="refresh-groups" type="button"><i class="bi bi-arrow-clockwise"></i></button>
            <button class="btn btn-new" data-bs-toggle="modal" data-bs-target="#modalCreateGroup" type="button"><i class="bi bi-plus-circle"></i> Create Group</button>
          </div>
        </div>
        <div id="group-grid" class="recent-expenses"></div>
        <div class="text-muted small" id="group-grid-empty">No groups yet. Create one and invite friends.</div>
      </section>

      <section class="content-section" id="section-wallet">
        <div class="row g-4">
          <div class="col-lg-4">
            <div class="form-card h-100">
              <h5>Wallet Actions</h5>
              <form id="form-topup" class="mb-3">
                <label for="topup-amount" class="form-label">Top up amount</label>
                <div class="input-group mb-3">
                  <span class="input-group-text" id="wallet-currency">₹</span>
                  <input type="number" class="form-control" id="topup-amount" min="1" step="0.01" required>
                </div>
                <button class="btn btn-new w-100" type="submit"><i class="bi bi-upload"></i> Top Up Wallet</button>
              </form>
              <hr />
              <form id="form-settle" class="mt-3">
                <h6>Settle with a friend</h6>
                <select class="form-select mb-2" id="settle-friend" required></select>
                <div class="input-group mb-2">
                  <span class="input-group-text" id="settle-currency">₹</span>
                  <input type="number" class="form-control" id="settle-amount" min="1" step="0.01" placeholder="Amount" required>
                </div>
                <button class="btn btn-outline-primary w-100" type="submit"><i class="bi bi-handshake"></i> Settle Up</button>
              </form>
            </div>
          </div>
          <div class="col-lg-8">
            <div class="list-card h-100">
              <div class="d-flex justify-content-between align-items-center mb-3">
                <h5 class="mb-0">Wallet Summary</h5>
                <span class="pill" id="wallet-last-updated">Just now</span>
              </div>
              <div class="table-responsive">
                <table class="table align-middle mb-0">
                  <tbody>
                    <tr><th>Total Paid</th><td id="wallet-total-paid">₹0.00</td></tr>
                    <tr><th>Total Share</th><td id="wallet-total-share">₹0.00</td></tr>
                    <tr><th>Net Balance</th><td id="wallet-net">₹0.00</td></tr>
                    <tr><th>You Owe</th><td id="wallet-you-owe">₹0.00</td></tr>
                    <tr><th>Owed To You</th><td id="wallet-owed">₹0.00</td></tr>
                  </tbody>
                </table>
              </div>
              <hr />
              <h6>Friend Balances</h6>
              <div id="wallet-friend-balances" class="recent-expenses"></div>
              <div class="text-muted small" id="wallet-friend-empty">No balances yet. Add expenses with friends.</div>
            </div>
          </div>
        </div>
      </section>

      <section class="content-section" id="section-profile">
        <div class="row g-4">
          <div class="col-lg-5">
            <div class="form-card h-100">
              <h5>Profile Overview</h5>
              <div class="d-flex align-items-center gap-3 mb-3">
                <div class="rounded-circle bg-light d-flex align-items-center justify-content-center" style="width:72px;height:72px;">
                  <i class="bi bi-person" style="font-size:2rem;"></i>
                </div>
                <div>
                  <div class="fw-semibold" id="profile-name">—</div>
                  <div class="small text-muted" id="profile-email">—</div>
                  <div class="small text-muted" id="profile-joined">—</div>
                </div>
              </div>
              <p class="text-muted" id="profile-bio">Add a short bio to let friends know a bit about you.</p>
            </div>
          </div>
          <div class="col-lg-7">
            <div class="form-card h-100">
              <h5>Edit Profile</h5>
              <form id="profile-form">
                <div class="row g-3">
                  <div class="col-md-6">
                    <label class="form-label" for="profile-name-input">Full Name</label>
                    <input type="text" class="form-control" id="profile-name-input" required>
                  </div>
                  <div class="col-md-6">
                    <label class="form-label" for="profile-email-input">Email</label>
                    <input type="email" class="form-control" id="profile-email-input" required>
                  </div>
                  <div class="col-md-12">
                    <label class="form-label" for="profile-bio-input">Bio</label>
                    <textarea class="form-control" id="profile-bio-input" rows="3" placeholder="Tell others about your travel style, favourite cuisine, etc."></textarea>
                  </div>
                  <div class="col-md-6">
                    <label class="form-label" for="profile-currency">Preferred Currency</label>
                    <select class="form-select" id="profile-currency">
                      <option value="INR">INR (₹)</option>
                      <option value="USD">USD ($)</option>
                      <option value="EUR">EUR (€)</option>
                      <option value="GBP">GBP (£)</option>
                    </select>
                  </div>
                  <div class="col-md-6">
                    <label class="form-label" for="profile-password">Change Password</label>
                    <input type="password" class="form-control" id="profile-password" placeholder="Leave blank to keep current">
                  </div>
                </div>
                <div class="d-flex justify-content-end gap-2 mt-4">
                  <button class="btn btn-outline-secondary" type="reset">Reset</button>
                  <button class="btn btn-new" type="submit"><i class="bi bi-save"></i> Save Changes</button>
                </div>
              </form>
            </div>
          </div>
        </div>
      </section>
    </main>
  </div>

  <button class="floating-action" id="floating-add-expense" type="button"><i class="bi bi-plus-circle"></i> Quick Expense</button>

  <div class="toast" id="dashboard-toast"></div>

  <!-- Add Expense Modal -->
  <div class="modal fade" id="modalAddExpense" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered">
      <div class="modal-content">
        <div class="modal-header">
          <h5 class="modal-title"><i class="bi bi-plus-circle"></i> New Expense</h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
        </div>
        <form id="expense-form">
          <div class="modal-body">
            <div class="row g-3">
              <div class="col-md-6">
                <label class="form-label">Description</label>
                <input type="text" class="form-control" name="description" required placeholder="Dinner at Goa shack" />
              </div>
              <div class="col-md-3">
                <label class="form-label">Amount</label>
                <input type="number" class="form-control" name="total_amount" min="1" step="0.01" required />
              </div>
              <div class="col-md-3">
                <label class="form-label">Category</label>
                <select class="form-select" name="category">
                  <option>Food</option>
                  <option>Travel</option>
                  <option>Stay</option>
                  <option>Shopping</option>
                  <option>Entertainment</option>
                  <option selected>General</option>
                </select>
              </div>
              <div class="col-md-4">
                <label class="form-label">Group / Trip</label>
                <select class="form-select" name="group_id" id="expense-group" required></select>
              </div>
              <div class="col-md-4">
                <label class="form-label">Date</label>
                <input type="date" class="form-control" name="occurred_on" value="<?php echo date('Y-m-d'); ?>" />
              </div>
              <div class="col-md-4">
                <label class="form-label">Split Type</label>
                <select class="form-select" name="split_type" id="expense-split-type">
                  <option value="equal" selected>Equal</option>
                  <option value="percentage">Percentage</option>
                  <option value="exact">Exact Amount</option>
                </select>
              </div>
            </div>
            <hr />
            <div class="row g-4">
              <div class="col-lg-6">
                <h6>Payers</h6>
                <div id="expense-payers"></div>
                <button class="btn btn-outline-secondary btn-sm mt-2" id="add-payer" type="button"><i class="bi bi-plus"></i> Add Payer</button>
              </div>
              <div class="col-lg-6">
                <h6>Shares</h6>
                <div id="expense-shares"></div>
                <button class="btn btn-outline-secondary btn-sm mt-2" id="add-share" type="button"><i class="bi bi-plus"></i> Add Participant</button>
              </div>
            </div>
          </div>
          <div class="modal-footer">
            <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
            <button type="submit" class="btn btn-new">Save Expense</button>
          </div>
        </form>
      </div>
    </div>
  </div>

  <!-- Create Group Modal -->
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
                <input type="text" class="form-control" name="name" required>
              </div>
              <div class="col-md-6">
                <label class="form-label">Trip Date</label>
                <input type="date" class="form-control" name="trip_date">
              </div>
              <div class="col-md-12">
                <label class="form-label">Description</label>
                <textarea class="form-control" name="description" rows="2" placeholder="Weekend getaway to Manali"></textarea>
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

  <!-- Add Friend Modal -->
  <div class="modal fade" id="modalAddFriend" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
      <div class="modal-content">
        <form id="modal-add-friend-form">
          <div class="modal-header">
            <h5 class="modal-title"><i class="bi bi-person-plus"></i> Add Friend</h5>
            <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
          </div>
          <div class="modal-body">
            <label class="form-label">Friend email / name / ID</label>
            <input type="text" class="form-control" name="identifier" placeholder="friend@example.com" required>
            <small class="text-muted">We will send a request if they aren't already connected.</small>
          </div>
          <div class="modal-footer">
            <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Close</button>
            <button type="submit" class="btn btn-new">Send Request</button>
          </div>
        </form>
      </div>
    </div>
  </div>

  <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
  <script src="js/dashboard.js"></script>
</body>
</html>
