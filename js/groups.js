const groupState = { groups: [], friends: [] };
let groupModal = null;

document.addEventListener('DOMContentLoaded', () => {
  const modalEl = document.getElementById('modalCreateGroup');
  if(modalEl){
    groupModal = new bootstrap.Modal(modalEl);
  }

  document.getElementById('group-form')?.addEventListener('submit', handleGroupCreate);
  document.getElementById('refresh-groups')?.addEventListener('click', loadGroups);

  Promise.all([loadFriends(), loadGroups()]).then(highlightGroupFromQuery).catch(() => {});
});

async function loadFriends(){
  try{
    const res = await fetch('backend/getFriendList.php');
    const data = await res.json();
    if(!data.success) throw new Error(data.message || 'Unable to load friends');
    groupState.friends = data.friends;
    renderFriendCheckboxes();
  }catch(err){
    toast(err.message || 'Could not fetch friends', true);
  }
}

async function loadGroups(){
  try{
    const res = await fetch('backend/getGroups.php');
    const data = await res.json();
    if(!data.success) throw new Error(data.message || 'Unable to load groups');
    groupState.groups = data.groups;
    renderGroups();
  }catch(err){
    toast(err.message || 'Could not fetch groups', true);
  }
}

function renderFriendCheckboxes(){
  const container = document.getElementById('group-member-checkboxes');
  if(!container) return;
  if(!groupState.friends.length){
    container.innerHTML = '<div class="col-12 small text-muted">Invite friends first from the dashboard.</div>';
    return;
  }
  container.innerHTML = groupState.friends.map(friend => `
    <div class="col-md-4">
      <div class="form-check">
        <input class="form-check-input" type="checkbox" value="${friend.id}" id="friend-${friend.id}">
        <label class="form-check-label" for="friend-${friend.id}">${esc(friend.name)}</label>
      </div>
    </div>`).join('');
}

function renderGroups(){
  const container = document.getElementById('groups-container');
  const empty = document.getElementById('groups-empty');
  if(!container || !empty) return;
  if(!groupState.groups.length){
    container.innerHTML = '';
    empty.style.display = 'block';
    return;
  }
  empty.style.display = 'none';
  container.innerHTML = groupState.groups.map(group => {
    const members = (group.members || []).map(member => esc(member.name)).join(', ');
    return `<div class="group-card" data-group-card="${group.id}" onclick="window.location.href='group_details.php?group_id=${group.id}'">
      <div class="d-flex justify-content-between">
        <strong>${esc(group.name)}</strong>
        <span class="pill">${group.member_count} members</span>
      </div>
      <div class="small text-muted">${group.trip_date ? formatDate(group.trip_date) : 'Trip date TBD'}</div>
      <div class="small text-muted">${members || 'Just you so far'}</div>
      <div class="fw-semibold mt-1">Total spent: ${formatAmount(group.total_spent)}</div>
      <div class="mt-3 d-flex gap-2">
        <button class="btn btn-sm btn-outline-primary" onclick="event.stopPropagation(); goToDashboardExpense(${group.id});">Add Expense</button>
        <button class="btn btn-sm btn-outline-secondary" onclick="event.stopPropagation(); viewGroupDetails(${group.id});">View Details</button>
      </div>
    </div>`;
  }).join('');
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
    if(!data.success) throw new Error(data.message || 'Could not create group');
    toast('Group created successfully');
    groupModal?.hide();
    form.reset();
    await loadGroups();
    if(data.redirect){
      window.location.href = data.redirect;
    }
  }catch(err){
    toast(err.message || 'Unable to create group', true);
  }
}

function goToDashboardExpense(groupId){
  window.location.href = `dashboard.php?group_id=${groupId}`;
}

function viewGroupDetails(groupId){
  window.location.href = `group_details.php?group_id=${groupId}`;
}

function highlightGroupFromQuery(){
  const params = new URLSearchParams(window.location.search);
  const groupId = Number(params.get('group_id') || 0);
  if(params.get('created') === '1'){
    toast('Group created successfully');
  }
  if(!groupId) return;
  const card = document.querySelector(`[data-group-card="${groupId}"]`);
  if(card){
    card.classList.add('highlight');
    setTimeout(() => card.classList.remove('highlight'), 3000);
  }
  if(params.has('created') || params.has('group_id')){
    params.delete('created');
    params.delete('group_id');
    const query = params.toString();
    const newUrl = `${window.location.pathname}${query ? `?${query}` : ''}`;
    window.history.replaceState({}, '', newUrl);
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
  const toastEl = document.getElementById('groups-toast');
  if(!toastEl) return;
  toastEl.textContent = message;
  toastEl.style.background = isError ? '#ff6b6b' : '#1e293b';
  toastEl.classList.add('show');
  setTimeout(() => toastEl.classList.remove('show'), 3000);
}

function formatAmount(value){
  const symbol = '₹';
  const formatter = new Intl.NumberFormat('en-IN', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
  return `${symbol}${formatter.format(Number(value) || 0)}`;
}

function formatDate(value){
  if(!value) return '';
  return new Intl.DateTimeFormat('en-US', { month: 'short', day: 'numeric' }).format(new Date(value));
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
