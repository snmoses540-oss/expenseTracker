// modals.js

function openExpenseModal() {
  const modal = document.getElementById('expenseModal');
  modal.style.display = 'flex';
}

function closeExpenseModal() {
  document.getElementById('expenseModal').style.display = 'none';
}

function submitExpenseModal() {
  const date = document.getElementById('expDateModal').value;
  const category = document.getElementById('expCategoryModal').value;
  const desc = document.getElementById('expDescModal').value;
  const amount = parseFloat(document.getElementById('expAmountModal').value);

  submitExpense(date, category, desc, amount);

  // Clear form
  document.getElementById('expDateModal').value = '';
  document.getElementById('expCategoryModal').selectedIndex = 0;
  document.getElementById('expDescModal').value = '';
  document.getElementById('expAmountModal').value = '';

  closeExpenseModal();
}

window.addEventListener('click', function(event) {
  const modal = document.getElementById('expenseModal');
  if (event.target === modal) closeExpenseModal();
});