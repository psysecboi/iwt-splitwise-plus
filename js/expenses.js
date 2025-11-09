
// Add expense AJAX logic
async function addExpense(expenseObj) {
  const res = await fetch('backend/addExpense.php', {
    method: 'POST',
    headers: {'Content-Type':'application/json'},
    body: JSON.stringify(expenseObj)
  });
  const data = await res.json();
  if (data.success) {
    showToast('Expense added!', '#4CAF50');
    fetchWallet();
    fetchExpenses(expenseObj.group_id);
  } else {
    showToast(data.message, '#FF6B6B');
  }
}
