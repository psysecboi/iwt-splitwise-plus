
// Friend search AJAX
async function searchFriends(query) {
  const res = await fetch('backend/getFriends.php?query=' + encodeURIComponent(query));
  const data = await res.json();
  if (data.success) {
    // show autocomplete results
  }
}

// Add friend AJAX
async function addFriend(friend_id) {
  const res = await fetch('backend/addFriend.php', {
    method: 'POST',
    body: new URLSearchParams({friend_id})
  });
  const data = await res.json();
  if (data.success) {
    showToast('Friend added!', '#4CAF50');
    // refresh friend list
  } else {
    showToast(data.message, '#FF6B6B');
  }
}
