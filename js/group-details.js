document.addEventListener('DOMContentLoaded', () => {
  const container = document.querySelector('main[data-group-id]');
  if(!container){
    toast('Group context missing', true);
    return;
  }
  const groupId = Number(container.dataset.groupId);
  if(!groupId){
    toast('Invalid group selected', true);
    return;
  }

  document.getElementById('btn-add-expense')?.addEventListener('click', () => goToDashboardExpense(groupId));
  document.getElementById('btn-refresh-expenses')?.addEventListener('click', () => loadExpenses(groupId));

  loadGroupInfo(groupId).then(() => loadExpenses(groupId));
});

async function loadGroupInfo(groupId){
  try{
    const res = await fetch('backend/getGroups.php');
    const data = await res.json();
    if(!data.success) throw new Error(data.message || 'Unable to fetch groups');
    const group = data.groups.find(g => Number(g.id) === groupId);
    if(!group){
      throw new Error('Group not found or you no longer belong to it');
    }
    renderGroupHeader(group);
    renderGroupSummary(group);
  }catch(err){
    toast(err.message || 'Failed to load group details', true);
  }
}

async function loadExpenses(groupId){
  try{
    const res = await fetch(`backend/getExpenses.php?group_id=${groupId}`);
    const data = await res.json();
    if(!data.success) throw new Error(data.message || 'Unable to fetch expenses');
    renderExpenses(data.expenses || []);
  }catch(err){
    toast(err.message || 'Failed to load expenses', true);
  }
}

function renderGroupHeader(group){
  const header = document.getElementById('group-header');
  if(!header) return;
  const members = (group.members || []).map(member => esc(member.name)).join(', ');
  header.innerHTML = `
    <div class="group-card">
      <div class="d-flex justify-content-between align-items-start">
        <div>
          <h3 class="mb-1">${esc(group.name)}</h3>
          <div class="small text-muted">${group.trip_date ? formatDate(group.trip_date) : 'Trip date TBD'}</div>
        </div>
        <span class="pill">${group.member_count} members</span>
      </div>
      <p class="mb-2 text-muted">${group.description ? esc(group.description) : 'No description added yet.'}</p>
      <div class="small text-muted">Members: ${members || 'Just you so far'}</div>
      <div class="d-flex gap-2 mt-3">
        <button class="btn btn-outline-primary btn-sm" onclick="goToDashboardExpense(${group.id})"><i class="bi bi-plus-circle"></i> Add Expense</button>
        <button class="btn btn-outline-secondary btn-sm" onclick="window.location.href='groups.php'">Back to Groups</button>
      </div>
    </div>`;
}

function renderGroupSummary(group){
  const summary = document.getElementById('group-summary');
  if(!summary) return;
  const members = group.members || [];
  summary.innerHTML = `
    <h5 class="mb-3">Group Snapshot</h5>
    <div class="mb-3">
      <div class="text-muted small">Total spent</div>
      <div class="fw-semibold">${formatAmount(group.total_spent)}</div>
    </div>
    <div class="mb-3">
      <div class="text-muted small">Members</div>
      <ul class="list-unstyled mb-0" id="group-member-list">
        ${members.map(member => `<li class="small">${esc(member.name)} <span class="text-muted">(${esc(member.email || '')})</span></li>`).join('')}
      </ul>
    </div>
    <div class="mb-3">
      <div class="text-muted small">Trip date</div>
      <div>${group.trip_date ? formatDate(group.trip_date) : 'Not set yet'}</div>
    </div>
    <div class="mb-0">
      <div class="text-muted small">Created</div>
      <div>${group.created_at ? formatDateTime(group.created_at) : '—'}</div>
    </div>`;
}

function renderExpenses(expenses){
  const container = document.getElementById('expense-list');
  const empty = document.getElementById('expenses-empty');
  if(!container || !empty) return;
  if(!expenses.length){
    container.innerHTML = '';
    empty.style.display = 'block';
    return;
  }
  empty.style.display = 'none';
  container.innerHTML = expenses.map(expense => {
    const payers = (expense.payments || []).map(pay => `${esc(pay.name)} paid ${formatAmount(pay.amount)}`).join('<br>');
    const shares = (expense.shares || []).map(share => `${esc(share.name)} owes ${formatAmount(share.share_amount)}`).join('<br>');
    return `<div class="recent-expense">
      <div class="d-flex justify-content-between">
        <strong>${esc(expense.description)}</strong>
        <span class="pill">${esc(expense.category)}</span>
      </div>
      <div class="small text-muted">${formatDate(expense.occurred_on)} • ${esc(expense.split_type)} split</div>
      <div class="fw-semibold">${formatAmount(expense.total_amount)}</div>
      <div class="small mt-2"><strong>Payers:</strong><br>${payers || '—'}</div>
      <div class="small mt-2"><strong>Participants:</strong><br>${shares || '—'}</div>
    </div>`;
  }).join('');
}

function goToDashboardExpense(groupId){
  window.location.href = `dashboard.php?group_id=${groupId}`;
}

function toast(message, isError=false){
  if(window.Swal){
    Swal.fire({
      toast: true,
      position: 'top-end',
      icon: isError ? 'error' : 'success',
      title: message,
      showConfirmButton: false,
      timer: 2600,
      timerProgressBar: true
    });
    return;
  }
  const toastEl = document.getElementById('group-toast');
  if(!toastEl) return;
  toastEl.textContent = message;
  toastEl.style.background = isError ? '#ff6b6b' : '#1e293b';
  toastEl.classList.add('show');
  setTimeout(() => toastEl.classList.remove('show'), 3000);
}

function formatAmount(value){
  const formatter = new Intl.NumberFormat('en-IN', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
  return `₹${formatter.format(Number(value) || 0)}`;
}

function formatDate(value){
  if(!value) return '';
  return new Intl.DateTimeFormat('en-US', { month: 'short', day: 'numeric' }).format(new Date(value));
}

function formatDateTime(value){
  if(!value) return '';
  return new Intl.DateTimeFormat('en-US', { month: 'short', day: 'numeric', hour: 'numeric', minute: 'numeric' }).format(new Date(value));
}

function esc(value){
  if(value === null || value === undefined) return '';
  return String(value).replace(/[&<>"']/g, match => ({
    '&': '&amp;',
    '<': '&lt;',
    '>': '&gt;',
    '"': '&quot;',
    "'": '&#39;'
  }[match]));
}
