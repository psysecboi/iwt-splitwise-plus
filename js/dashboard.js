const appState = {
  walletCurrency: 'INR',
  groups: [],
  groupMembers: {},
  friends: [],
  incoming: [],
  outgoing: [],
  charts: { monthly: null, wallet: null, owe: null }
};

const modals = { expense: null, group: null };

const currencySymbols = { INR: '₹', USD: '$', EUR: '€', GBP: '£' };

document.addEventListener('DOMContentLoaded', () => {
  bindUi();
  hydrateDashboard();
});

async function hydrateDashboard(){
  await Promise.all([loadDashboardData(), loadGroups(), loadFriendLists()]);
  await refreshFriendSelectors();
  await maybeOpenGroupFromQuery();
}

function bindUi(){
  const sidebar = document.getElementById('sidebar');
  const toggleBtn = document.getElementById('toggle-sidebar');
  toggleBtn?.addEventListener('click', () => {
    if(window.innerWidth < 960){
      sidebar.classList.toggle('open');
    } else {
      sidebar.classList.toggle('collapsed');
    }
  });

  document.querySelectorAll('#sidebar-nav .nav-link[data-target]').forEach(link => {
    link.addEventListener('click', e => {
      e.preventDefault();
      activateSection(link.dataset.target);
    });
  });

  const addExpenseModalEl = document.getElementById('modalAddExpense');
  if(addExpenseModalEl){
    modals.expense = new bootstrap.Modal(addExpenseModalEl);
  }
  const createGroupModalEl = document.getElementById('modalCreateGroup');
  if(createGroupModalEl){
    modals.group = new bootstrap.Modal(createGroupModalEl);
  }

  document.getElementById('open-add-expense')?.addEventListener('click', () => modals.expense?.show());
  document.getElementById('floating-add-expense')?.addEventListener('click', () => modals.expense?.show());

  document.getElementById('expense-group')?.addEventListener('change', onExpenseGroupChange);
  document.getElementById('expense-split-type')?.addEventListener('change', onSplitTypeChange);
  document.getElementById('add-payer')?.addEventListener('click', () => addPayerRow());
  document.getElementById('add-share')?.addEventListener('click', () => addShareRow());
  document.getElementById('expense-form')?.addEventListener('submit', handleExpenseSubmit(() => modals.expense));

  document.getElementById('group-form')?.addEventListener('submit', handleGroupCreate);
  document.getElementById('modal-add-friend-form')?.addEventListener('submit', handleFriendAdd());
  document.getElementById('friend-search')?.addEventListener('input', debounce(handleFriendSearch, 320));

  document.getElementById('form-topup')?.addEventListener('submit', handleTopUp);
  document.getElementById('form-settle')?.addEventListener('submit', handleSettleUp);
  document.getElementById('profile-form')?.addEventListener('submit', handleProfileUpdate);
  document.getElementById('profile-form')?.addEventListener('reset', () => populateProfileForm(appState.profile));
  document.getElementById('refresh-groups')?.addEventListener('click', loadGroups);
  document.getElementById('go-to-expenses')?.addEventListener('click', () => activateSection('section-groups'));

  document.body.addEventListener('click', e => {
    if(e.target.matches('[data-action="accept-friend"]')) respondFriend(e.target.dataset.id, 'accepted');
    if(e.target.matches('[data-action="decline-friend"]')) respondFriend(e.target.dataset.id, 'declined');
    if(e.target.matches('[data-action="remove-friend"]')) removeFriend(e.target.dataset.id);
    if(e.target.matches('[data-action="add-friend"]')) quickAddFriend(e.target.dataset.id);
  });
}

function activateSection(id){
  document.querySelectorAll('.content-section').forEach(section => {
    section.classList.toggle('active', section.id === id);
  });
  document.querySelectorAll('#sidebar-nav .nav-link[data-target]').forEach(link => {
    link.classList.toggle('active', link.dataset.target === id);
  });
}

async function loadDashboardData(){
  try{
    const res = await fetch('backend/dashboard_data.php');
    const data = await res.json();
    if(!data.success) throw new Error(data.message || 'Unable to load dashboard data');
    appState.walletCurrency = data.wallet_summary.currency ?? 'INR';
    appState.profile = data.profile;
    renderSummary(data.wallet_summary);
    renderCharts(data);
    renderActivity(data.recent_activity);
    renderRecentExpenses(data.recent_expenses);
    renderSettlements(data.settlements);
    renderDashboardGroups(data.groups);
    renderFriendBalances(data.friend_balances);
    populateProfile(data.profile);
    updatePendingBadge(data.pending_requests);
  }catch(err){
    toast(err.message || 'Unable to connect', true);
  }
}

function renderSummary(summary){
  const symbol = currencySymbols[summary.currency] || '₹';
  document.getElementById('wallet-value').textContent = formatAmount(summary.wallet, symbol);
  document.getElementById('you-owe-value').textContent = formatAmount(summary.you_owe, symbol);
  document.getElementById('owed-to-you-value').textContent = formatAmount(summary.owed_to_you, symbol);
  document.getElementById('wallet-total-paid').textContent = formatAmount(summary.paid_total, symbol);
  document.getElementById('wallet-total-share').textContent = formatAmount(summary.share_total, symbol);
  document.getElementById('wallet-net').textContent = formatAmount(summary.net, symbol);
  document.getElementById('wallet-you-owe').textContent = formatAmount(summary.you_owe, symbol);
  document.getElementById('wallet-owed').textContent = formatAmount(summary.owed_to_you, symbol);
  document.getElementById('wallet-currency').textContent = symbol;
  document.getElementById('settle-currency').textContent = symbol;
}

function renderCharts(data){
  const ctxMonthly = document.getElementById('monthlyChart');
  const ctxWallet = document.getElementById('walletOverviewChart');
  const ctxOwe = document.getElementById('oweChart');
  const months = data.monthly_spending?.map(r => r.month) ?? [];
  const monthValues = data.monthly_spending?.map(r => Number(r.total)) ?? [];
  document.getElementById('monthly-spend-total').textContent = formatAmount(sumArray(monthValues), currencySymbols[appState.walletCurrency] || '₹');

  if(ctxMonthly){
    if(appState.charts.monthly) appState.charts.monthly.destroy();
    appState.charts.monthly = new Chart(ctxMonthly, {
      type: 'line',
      data: { labels: months, datasets: [{ label: 'You spent', data: monthValues, borderColor: '#1e90ff', backgroundColor: 'rgba(30,144,255,0.2)', tension: 0.35, fill: true, pointRadius: 4 }] },
      options: { scales: { y: { beginAtZero: true } }, plugins: { legend: { display: false } } }
    });
  }

  if(ctxWallet){
    if(appState.charts.wallet) appState.charts.wallet.destroy();
    const summary = data.wallet_summary;
    appState.charts.wallet = new Chart(ctxWallet, {
      type: 'doughnut',
      data: {
        labels: ['Total Paid', 'Total Share'],
        datasets: [{
          data: [summary.paid_total, summary.share_total],
          backgroundColor: ['#2ec4b6', '#ff6b6b'],
          hoverOffset: 8
        }]
      },
      options: { plugins: { legend: { position: 'bottom' } } }
    });
  }

  if(ctxOwe){
    if(appState.charts.owe) appState.charts.owe.destroy();
    const friends = data.friend_balances ?? [];
    appState.charts.owe = new Chart(ctxOwe, {
      type: 'bar',
      data: {
        labels: friends.map(f => f.name),
        datasets: [{
          label: 'Net balance',
          data: friends.map(f => f.net),
          backgroundColor: friends.map(f => f.net >= 0 ? 'rgba(46,196,182,0.6)' : 'rgba(255,107,107,0.6)')
        }]
      },
      options: {
        responsive: true,
        plugins: { legend: { display: false } },
        scales: { y: { beginAtZero: true } }
      }
    });
  }
}

function renderActivity(list){
  const container = document.getElementById('activity-list');
  const empty = document.getElementById('activity-empty');
  const count = document.getElementById('activity-count');
  if(!list || !list.length){
    container.innerHTML = '';
    empty.style.display = 'block';
    count.textContent = '0';
    return;
  }
  empty.style.display = 'none';
  count.textContent = list.length;
  container.innerHTML = list.map(item => {
    const metaString = item.meta && item.meta.description ? `<div class="small text-muted">${esc(item.meta.description)}</div>` : '';
    return `<li class="activity-item">
      <div>
        <strong>${esc(item.action)}</strong>
        ${metaString}
      </div>
      <span class="small text-muted">${formatDate(item.created_at)}</span>
    </li>`;
  }).join('');
}

function renderRecentExpenses(list){
  const container = document.getElementById('recent-expenses');
  const empty = document.getElementById('recent-expenses-empty');
  if(!list || !list.length){
    container.innerHTML = '';
    empty.style.display = 'block';
    return;
  }
  empty.style.display = 'none';
  const symbol = currencySymbols[appState.walletCurrency] || '₹';
  container.innerHTML = list.map(exp => `
    <div class="recent-expense">
      <div class="d-flex justify-content-between">
        <strong>${esc(exp.description)}</strong>
        <span class="pill">${esc(exp.group_name)}</span>
      </div>
      <div class="small text-muted">${esc(exp.category)} • ${formatDate(exp.occurred_on)}</div>
      <div class="fw-semibold">${formatAmount(exp.total_amount, symbol)}</div>
    </div>
  `).join('');
}

function renderSettlements(list){
  const container = document.getElementById('settlements-list');
  const empty = document.getElementById('settlements-empty');
  if(!list || !list.length){
    container.innerHTML = '';
    empty.style.display = 'block';
    return;
  }
  empty.style.display = 'none';
  const symbol = currencySymbols[appState.walletCurrency] || '₹';
  container.innerHTML = list.map(item => `
    <div class="settlement-card">
      <div class="d-flex justify-content-between fw-semibold">
        <span>${esc(item.payer_name)} → ${esc(item.receiver_name)}</span>
        <span>${formatAmount(item.amount, symbol)}</span>
      </div>
      <div class="small text-muted">${formatDateTime(item.created_at)}</div>
    </div>
  `).join('');
}

function renderDashboardGroups(groups){
  const cardContainer = document.getElementById('dashboard-groups');
  const empty = document.getElementById('dashboard-groups-empty');
  if(!groups || !groups.length){
    cardContainer.innerHTML = '';
    empty.style.display = 'block';
    return;
  }
  empty.style.display = 'none';
  cardContainer.innerHTML = groups.map(group => `
    <div class="group-card">
      <div class="d-flex justify-content-between">
        <strong>${esc(group.name)}</strong>
        <span class="pill">${group.member_count} members</span>
      </div>
      <div class="small text-muted">${group.trip_date ? formatDate(group.trip_date) : 'Trip date TBD'}</div>
      <div class="fw-semibold">Spent ${formatAmount(group.total_spent, currencySymbols[appState.walletCurrency] || '₹')}</div>
    </div>
  `).join('');
}

function renderFriendBalances(list){
  const container = document.getElementById('wallet-friend-balances');
  const empty = document.getElementById('wallet-friend-empty');
  if(!list || !list.length){
    container.innerHTML = '';
    empty.style.display = 'block';
    return;
  }
  empty.style.display = 'none';
  const symbol = currencySymbols[appState.walletCurrency] || '₹';
  container.innerHTML = list.map(friend => {
    const status = friend.net >= 0 ? 'owed' : 'owe';
    return `<div class="friend-card ${status}">
      <div class="d-flex justify-content-between">
        <strong>${esc(friend.name)}</strong>
        <span class="fw-semibold">${formatAmount(friend.net, symbol)}</span>
      </div>
      <div class="small text-muted">${status === 'owed' ? 'They paid more than their share.' : 'They owe more than they paid.'}</div>
    </div>`;
  }).join('');
}

async function loadFriendLists(){
  try{
    const res = await fetch('backend/getFriendList.php');
    const data = await res.json();
    if(!data.success) throw new Error(data.message || 'Unable to load friends');
    appState.friends = data.friends;
    appState.incoming = data.incoming;
    appState.outgoing = data.outgoing;
    renderFriendSection();
    populateGroupMemberCheckboxes();
  }catch(err){
    toast(err.message || 'Could not fetch friends', true);
  }
}

function renderFriendSection(){
  const friendList = document.getElementById('friend-list');
  const friendEmpty = document.getElementById('friend-empty');
  const friendCount = document.getElementById('friend-count');
  const pendingContainer = document.getElementById('friend-pending');
  const pendingEmpty = document.getElementById('pending-empty');
  const outgoingContainer = document.getElementById('friend-outgoing');
  const outgoingEmpty = document.getElementById('outgoing-empty');

  friendCount.textContent = appState.friends.length;
  if(appState.friends.length){
    friendEmpty.style.display = 'none';
    friendList.innerHTML = appState.friends.map(friend => `
      <div class="friend-card">
        <div class="d-flex justify-content-between align-items-center">
          <div>
            <strong>${esc(friend.name)}</strong>
            <div class="small text-muted">${esc(friend.email ?? '')}</div>
          </div>
          <button class="btn btn-sm btn-outline-danger" data-action="remove-friend" data-id="${friend.id}"><i class="bi bi-x"></i></button>
        </div>
      </div>`).join('');
  } else {
    friendEmpty.style.display = 'block';
    friendList.innerHTML = '';
  }

  if(appState.incoming.length){
    pendingEmpty.style.display = 'none';
    pendingContainer.innerHTML = appState.incoming.map(friend => `
      <div class="friend-card pending">
        <strong>${esc(friend.name)}</strong>
        <div class="small text-muted">${esc(friend.email ?? '')}</div>
        <div class="d-flex gap-2 mt-2">
          <button class="btn btn-primary btn-sm" data-action="accept-friend" data-id="${friend.id}">Accept</button>
          <button class="btn btn-outline-secondary btn-sm" data-action="decline-friend" data-id="${friend.id}">Decline</button>
        </div>
      </div>`).join('');
  } else {
    pendingEmpty.style.display = 'block';
    pendingContainer.innerHTML = '';
  }

  if(appState.outgoing.length){
    outgoingEmpty.style.display = 'none';
    outgoingContainer.innerHTML = appState.outgoing.map(friend => `
      <div class="friend-card pending">
        <strong>${esc(friend.name)}</strong>
        <div class="small text-muted">Waiting for them to accept</div>
        <button class="btn btn-outline-danger btn-sm mt-2" data-action="remove-friend" data-id="${friend.id}">Cancel</button>
      </div>`).join('');
  } else {
    outgoingEmpty.style.display = 'block';
    outgoingContainer.innerHTML = '';
  }
}

async function loadGroups(){
  try{
    const res = await fetch('backend/getGroups.php');
    const data = await res.json();
    if(!data.success) throw new Error(data.message || 'Unable to load groups');
    appState.groups = data.groups;
    appState.groupMembers = {};
    const groupGrid = document.getElementById('group-grid');
    const empty = document.getElementById('group-grid-empty');
    if(!appState.groups.length){
      groupGrid.innerHTML = '';
      empty.style.display = 'block';
    } else {
      empty.style.display = 'none';
      groupGrid.innerHTML = appState.groups.map(group => {
        const members = group.members.map(m => esc(m.name)).join(', ');
        appState.groupMembers[group.id] = group.members.map(m => ({ id: m.id, name: m.name }));
        return `<div class="group-card" onclick="goToGroupDetails(${group.id})">
          <div class="d-flex justify-content-between">
            <strong>${esc(group.name)}</strong>
            <span class="pill">${group.member_count} members</span>
          </div>
          <div class="small text-muted">${group.trip_date ? formatDate(group.trip_date) : 'Trip date TBD'}</div>
          <div class="small text-muted">${members || 'Just you so far'}</div>
          <div class="fw-semibold mt-1">Total spent: ${formatAmount(group.total_spent, currencySymbols[appState.walletCurrency] || '₹')}</div>
          <div class="mt-3 d-flex gap-2">
            <button class="btn btn-sm btn-outline-primary" onclick="event.stopPropagation(); openExpenseForGroup(${group.id});">Add Expense</button>
            <button class="btn btn-sm btn-outline-secondary" onclick="event.stopPropagation(); loadExpenses(${group.id});">View Expenses</button>
          </div>
        </div>`;
      }).join('');
    }
    populateExpenseGroupSelect();
    populateGroupMemberCheckboxes();
  }catch(err){
    toast(err.message || 'Could not fetch groups', true);
  }
}

async function loadExpenses(groupId){
  try{
    const res = await fetch(`backend/getExpenses.php?group_id=${groupId}`);
    const data = await res.json();
    if(!data.success) throw new Error(data.message || 'Unable to load expenses');
    toast(`Loaded ${data.expenses.length} expenses`);
    activateSection('section-dashboard');
  }catch(err){
    toast(err.message || 'Could not load expenses', true);
  }
}

function populateExpenseGroupSelect(){
  const select = document.getElementById('expense-group');
  if(!select) return;
  if(!appState.groups.length){
    select.innerHTML = '<option value="">No groups yet</option>';
    onExpenseGroupChange();
    return;
  }
  const options = ['<option value="">Select group</option>'];
  options.push(...appState.groups.map(group => `<option value="${group.id}">${esc(group.name)}</option>`));
  select.innerHTML = options.join('');
  if(!select.value && appState.groups[0]){
    select.value = appState.groups[0].id;
  }
  onExpenseGroupChange();
}

function populateGroupMemberCheckboxes(){
  const container = document.getElementById('group-member-checkboxes');
  if(!container) return;
  const friends = appState.friends;
  if(!friends.length){
    container.innerHTML = '<div class="col-12 small text-muted">Add friends first to invite them.</div>';
    return;
  }
  container.innerHTML = friends.map(friend => `
    <div class="col-md-4">
      <div class="form-check">
        <input class="form-check-input" type="checkbox" value="${friend.id}" id="member-${friend.id}">
        <label class="form-check-label" for="member-${friend.id}">${esc(friend.name)}</label>
      </div>
    </div>`).join('');
}

async function onExpenseGroupChange(){
  const select = document.getElementById('expense-group');
  if(!select) return;
  const groupId = Number(select.value);
  const payerContainer = document.getElementById('expense-payers');
  const shareContainer = document.getElementById('expense-shares');
  if(!groupId){
    payerContainer.innerHTML = '<div class="small text-muted">Select a group to add payers.</div>';
    shareContainer.innerHTML = '<div class="small text-muted">Select a group to add participants.</div>';
    return;
  }
  let members = appState.groupMembers[groupId];
  if(!members){
    try{
      const res = await fetch(`backend/get_members.php?group_id=${groupId}`);
      const data = await res.json();
      if(!data.success) throw new Error(data.message || 'Unable to load group members');
      members = data.members.map(member => ({ id: member.id, name: member.name }));
      appState.groupMembers[groupId] = members;
    }catch(err){
      payerContainer.innerHTML = `<div class="small text-danger">${esc(err.message)}</div>`;
      shareContainer.innerHTML = '';
      return;
    }
  }
  payerContainer.innerHTML = '';
  shareContainer.innerHTML = '';
  addPayerRow();
  members.forEach(member => addShareRow(member.id));
}

function onSplitTypeChange(){
  const type = document.getElementById('expense-split-type').value;
  document.querySelectorAll('[data-share-row]').forEach(row => {
    const input = row.querySelector('input[type="number"]');
    if(!input) return;
    if(type === 'equal'){
      input.value = '';
      input.disabled = true;
      input.placeholder = 'Auto';
    } else {
      input.disabled = false;
      input.placeholder = type === 'percentage' ? '%' : 'Amount';
    }
  });
}

function addPayerRow(selectedId, amount){
  const groupId = Number(document.getElementById('expense-group').value);
  const members = appState.groupMembers[groupId] || [];
  const container = document.getElementById('expense-payers');
  if(!members.length){
    container.innerHTML = '<div class="small text-muted">Add group members first.</div>';
    return;
  }
  const row = document.createElement('div');
  row.className = 'd-flex align-items-center gap-2 mb-2';
  row.innerHTML = `
    <select class="form-select" data-payer-select>
      ${members.map(m => `<option value="${m.id}" ${selectedId == m.id ? 'selected' : ''}>${esc(m.name)}</option>`).join('')}
    </select>
    <input type="number" class="form-control" data-payer-amount min="0" step="0.01" placeholder="Amount" value="${amount || ''}">
    <button type="button" class="btn btn-outline-danger" aria-label="Remove"><i class="bi bi-x"></i></button>`;
  row.querySelector('button').addEventListener('click', () => row.remove());
  container.appendChild(row);
}

function addShareRow(selectedId){
  const groupId = Number(document.getElementById('expense-group').value);
  const members = appState.groupMembers[groupId] || [];
  const container = document.getElementById('expense-shares');
  if(!members.length){
    container.innerHTML = '<div class="small text-muted">Add group members first.</div>';
    return;
  }
  const row = document.createElement('div');
  row.className = 'd-flex align-items-center gap-2 mb-2';
  row.dataset.shareRow = '1';
  row.innerHTML = `
    <select class="form-select" data-share-select>
      ${members.map(m => `<option value="${m.id}" ${selectedId == m.id ? 'selected' : ''}>${esc(m.name)}</option>`).join('')}
    </select>
    <input type="number" class="form-control" data-share-value min="0" step="0.01" placeholder="Value">
    <button type="button" class="btn btn-outline-danger" aria-label="Remove"><i class="bi bi-x"></i></button>`;
  row.querySelector('button').addEventListener('click', () => row.remove());
  container.appendChild(row);
  onSplitTypeChange();
}

function handleExpenseSubmit(getModal){
  return async evt => {
    evt.preventDefault();
    const form = evt.currentTarget;
    const total = parseFloat(form.total_amount.value);
    if(total <= 0) return toast('Enter a valid amount', true);
    const groupId = Number(form.group_id.value);
    const splitType = form.split_type.value;
    const payers = Array.from(form.querySelectorAll('[data-payer-select]')).map((select, idx) => ({
      user_id: Number(select.value),
      amount: parseFloat(select.parentElement.querySelector('[data-payer-amount]').value || '0')
    })).filter(p => p.user_id && p.amount > 0);
    const shares = Array.from(form.querySelectorAll('[data-share-select]')).map((select, idx) => ({
      user_id: Number(select.value),
      value: parseFloat(select.parentElement.querySelector('[data-share-value]').value || '0')
    }));

    if(!payers.length) return toast('Add at least one payer', true);

    const payload = {
      group_id: groupId,
      description: form.description.value,
      category: form.category.value,
      total_amount: total,
      split_type: splitType,
      occurred_on: form.occurred_on.value,
      payers,
      shares
    };

    try{
      const res = await fetch('backend/addExpense.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify(payload)
      });
      const data = await res.json();
      if(!data.success) throw new Error(data.message || 'Expense failed');
      toast('Expense added!', false);
      const modal = typeof getModal === 'function' ? getModal() : null;
      modal?.hide();
      form.reset();
      await Promise.all([loadDashboardData(), loadGroups()]);
    }catch(err){
      toast(err.message || 'Could not add expense', true);
    }
  };
}

async function handleGroupCreate(evt){
  evt.preventDefault();
  const form = evt.currentTarget;
  const memberIds = Array.from(document.querySelectorAll('#group-member-checkboxes input:checked')).map(el => Number(el.value));
  const formData = new FormData(form);
  formData.append('member_ids', JSON.stringify(memberIds));
  try{
    const res = await fetch('backend/addGroup.php', { method: 'POST', body: formData });
    const data = await res.json();
    if(!data.success) throw new Error(data.message || 'Group creation failed');
    toast('Group created successfully');
    modals.group?.hide();
    form.reset();
    await loadGroups();
    await loadDashboardData();
    if(data.redirect){
      window.location.href = data.redirect;
    }
  }catch(err){
    toast(err.message || 'Could not create group', true);
  }
}

function handleFriendAdd(){
  return async evt => {
    evt.preventDefault();
    const form = evt.currentTarget;
    try{
      const res = await fetch('backend/addFriend.php', { method: 'POST', body: new FormData(form) });
      const data = await res.json();
      if(!data.success) throw new Error(data.message || 'Unable to add friend');
      toast(data.message || 'Friend request sent');
      bootstrap.Modal.getInstance(document.getElementById('modalAddFriend'))?.hide();
      form.reset();
      await loadFriendLists();
    }catch(err){
      toast(err.message || 'Friend request failed', true);
    }
  };
}

async function respondFriend(friendId, decision){
  try{
    const res = await fetch('backend/manageFriends.php', {
      method: 'POST',
      body: new URLSearchParams({ action: 'respond', friend_id: friendId, decision })
    });
    const data = await res.json();
    if(data.error) throw new Error(data.error);
    toast(data.message || 'Updated');
    await loadFriendLists();
    await refreshFriendSelectors();
  }catch(err){
    toast(err.message || 'Unable to update request', true);
  }
}

async function removeFriend(friendId){
  try{
    const res = await fetch('backend/manageFriends.php', {
      method: 'POST',
      body: new URLSearchParams({ action: 'remove', friend_id: friendId })
    });
    const data = await res.json();
    if(data.error) throw new Error(data.error);
    toast('Friend removed');
    await loadFriendLists();
    await refreshFriendSelectors();
  }catch(err){
    toast(err.message || 'Unable to remove friend', true);
  }
}

async function quickAddFriend(friendId){
  try{
    const res = await fetch('backend/addFriend.php', {
      method: 'POST',
      body: new URLSearchParams({ friend_id: friendId })
    });
    const data = await res.json();
    if(!data.success) throw new Error(data.message || 'Unable to add friend');
    toast(data.message || 'Friend request sent');
    await loadFriendLists();
  }catch(err){
    toast(err.message || 'Request failed', true);
  }
}

async function handleFriendSearch(evt){
  const query = evt.target.value.trim();
  const container = document.getElementById('friend-search-results');
  if(!query){ container.innerHTML = ''; return; }
  try{
    const res = await fetch(`backend/getFriends.php?query=${encodeURIComponent(query)}`);
    const data = await res.json();
    if(!data.success) throw new Error(data.message || 'Search failed');
    if(!data.users.length){
      container.innerHTML = '<div class="small text-muted">No users found.</div>';
      return;
    }
    container.innerHTML = data.users.map(user => {
      let actionButton = '';
      if(user.relationship === 'none'){
        actionButton = `<button class="btn btn-sm btn-primary" data-action="add-friend" data-id="${user.id}">Add</button>`;
      } else if(user.relationship === 'pending'){
        actionButton = '<span class="badge bg-warning text-dark">Pending</span>';
      } else {
        actionButton = '<span class="badge bg-success">Friend</span>';
      }
      return `<div class="friend-card">
        <div class="d-flex justify-content-between align-items-center">
          <div>
            <strong>${esc(user.name)}</strong>
            <div class="small text-muted">${esc(user.email)}</div>
          </div>
          ${actionButton}
        </div>
      </div>`;
    }).join('');
  }catch(err){
    container.innerHTML = `<div class="small text-danger">${esc(err.message)}</div>`;
  }
}

async function refreshFriendSelectors(){
  const select = document.getElementById('settle-friend');
  if(!select) return;
  select.innerHTML = '<option value="">Select friend</option>' + appState.friends.map(friend => `<option value="${friend.id}">${esc(friend.name)}</option>`).join('');
}

async function handleTopUp(evt){
  evt.preventDefault();
  const amount = parseFloat(document.getElementById('topup-amount').value);
  if(!amount || amount <= 0) return toast('Enter a valid amount', true);
  try{
    const res = await fetch('backend/update_wallet.php', {
      method: 'POST',
      body: new URLSearchParams({ amount })
    });
    const data = await res.json();
    if(!data.success) throw new Error(data.message || 'Unable to top up');
    toast('Wallet updated');
    evt.target.reset();
    await loadDashboardData();
  }catch(err){
    toast(err.message || 'Top up failed', true);
  }
}

async function handleSettleUp(evt){
  evt.preventDefault();
  const friendId = Number(document.getElementById('settle-friend').value);
  const amount = parseFloat(document.getElementById('settle-amount').value);
  if(!friendId || !amount || amount <= 0) return toast('Provide friend and amount', true);
  try{
    const res = await fetch('backend/settleUp.php', {
      method: 'POST',
      body: new URLSearchParams({ receiver_id: friendId, amount })
    });
    const data = await res.json();
    if(!data.success) throw new Error(data.message || 'Settlement failed');
    toast('Settlement recorded');
    evt.target.reset();
    await loadDashboardData();
  }catch(err){
    toast(err.message || 'Could not settle', true);
  }
}

async function handleProfileUpdate(evt){
  evt.preventDefault();
  const form = evt.currentTarget;
  const payload = new FormData();
  payload.append('name', form.querySelector('#profile-name-input').value);
  payload.append('email', form.querySelector('#profile-email-input').value);
  payload.append('bio', form.querySelector('#profile-bio-input').value);
  payload.append('currency', form.querySelector('#profile-currency').value);
  const password = form.querySelector('#profile-password').value;
  if(password) payload.append('password', password);
  try{
    const res = await fetch('backend/updateProfile.php', { method: 'POST', body: payload });
    const data = await res.json();
    if(!data.success) throw new Error(data.message || 'Profile update failed');
    toast('Profile updated');
    await loadDashboardData();
  }catch(err){
    toast(err.message || 'Could not update profile', true);
  }
}

function populateProfile(profile){
  if(!profile) return;
  document.getElementById('profile-name').textContent = profile.name ?? '—';
  document.getElementById('profile-email').textContent = profile.email ?? '—';
  document.getElementById('profile-joined').textContent = profile.created_at ? `Joined ${formatDate(profile.created_at)}` : '';
  document.getElementById('profile-bio').textContent = profile.bio || 'Add a short bio to let friends know a bit about you.';
  const topbarName = document.getElementById('topbar-user-name');
  if(topbarName) topbarName.textContent = profile.name ?? topbarName.textContent;
  populateProfileForm(profile);
}

function populateProfileForm(profile){
  if(!profile) return;
  document.getElementById('profile-name-input').value = profile.name ?? '';
  document.getElementById('profile-email-input').value = profile.email ?? '';
  document.getElementById('profile-bio-input').value = profile.bio ?? '';
  document.getElementById('profile-currency').value = profile.currency ?? 'INR';
  document.getElementById('profile-password').value = '';
}

function updatePendingBadge(count){
  const sidebarSummary = document.getElementById('sidebar-summary');
  if(count > 0){
    sidebarSummary.innerHTML = `<div class="pill mt-3 bg-warning text-dark"><i class="bi bi-bell"></i> ${count} pending invites</div>`;
  }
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
  const toastEl = document.getElementById('dashboard-toast');
  if(!toastEl) return;
  toastEl.textContent = message;
  toastEl.style.background = isError ? '#ff6b6b' : '#1e293b';
  toastEl.classList.add('show');
  setTimeout(() => toastEl.classList.remove('show'), 3000);
}

function formatAmount(value, symbol){
  const formatter = new Intl.NumberFormat('en-IN', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
  return `${symbol}${formatter.format(Number(value) || 0)}`;
}

function formatDate(date){
  if(!date) return '';
  return new Intl.DateTimeFormat('en-US', { month: 'short', day: 'numeric' }).format(new Date(date));
}

function formatDateTime(date){
  if(!date) return '';
  return new Intl.DateTimeFormat('en-US', { month: 'short', day: 'numeric', hour: 'numeric', minute: 'numeric' }).format(new Date(date));
}

function sumArray(arr){
  return arr.reduce((sum, value) => sum + (Number(value) || 0), 0);
}

function esc(str){
  if(str === null || str === undefined) return '';
  return String(str).replace(/[&<>"]+/g, s => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;'}[s]));
}

function debounce(fn, delay){
  let t; return function(...args){ clearTimeout(t); t = setTimeout(() => fn.apply(this, args), delay); };
}

async function maybeOpenGroupFromQuery(){
  const params = new URLSearchParams(window.location.search);
  const groupId = Number(params.get('group_id') || 0);
  if(!groupId) return;
  const select = document.getElementById('expense-group');
  if(!select) return;
  const exists = appState.groups.some(group => Number(group.id) === groupId);
  if(!exists){
    toast('Selected group is unavailable', true);
    return;
  }
  select.value = String(groupId);
  await onExpenseGroupChange();
  modals.expense?.show();
  params.delete('group_id');
  const query = params.toString();
  const newUrl = `${window.location.pathname}${query ? `?${query}` : ''}`;
  window.history.replaceState({}, '', newUrl);
}

async function openExpenseForGroup(groupId){
  const select = document.getElementById('expense-group');
  if(!select) return;
  select.value = String(groupId);
  await onExpenseGroupChange();
  modals.expense?.show();
}

function goToGroupDetails(groupId){
  window.location.href = `group_details.php?group_id=${groupId}`;
}

window.openExpenseForGroup = openExpenseForGroup;
window.goToGroupDetails = goToGroupDetails;
