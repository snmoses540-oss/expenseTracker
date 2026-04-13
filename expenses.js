// expenses.js

let expenses = [
  { date: "2026-02-24", category: "Utilities", description: "Electricity Bill", amount: 250 },
  { date: "2026-02-25", category: "Supplies", description: "Stationery", amount: 75 }
];

const tableBody = document.getElementById("expenseTable");

// Render expenses
function renderExpenses() {
  tableBody.innerHTML = '';
  let total = 0;
  expenses.forEach((e, index) => {
    total += e.amount;
    const row = document.createElement('tr');
    row.innerHTML = `
      <td>${e.date}</td>
      <td>${e.category}</td>
      <td>${e.description}</td>
      <td>$${e.amount}</td>
      <td class="expense-actions">
        <button class="edit" onclick="editExpense(${index})">Edit</button>
        <button class="delete" onclick="deleteExpense(${index})">Delete</button>
      </td>
    `;
    tableBody.appendChild(row);
  });
  document.getElementById('totalExpenses').innerText = `$${total}`;
  updateExpenseTrends();
  refreshCharts();
}

// Add, edit, delete
function submitExpense(date, category, desc, amount) {
  if (date && category && desc && !isNaN(amount)) {
    expenses.push({ date, category, description: desc, amount });
    renderExpenses();
    showNotification("Expense added!");
  } else showNotification("Please fill all fields correctly!");
}

function editExpense(index) {
  const e = expenses[index];
  const date = prompt("Edit Date", e.date);
  const category = prompt("Edit Category", e.category);
  const desc = prompt("Edit Description", e.description);
  const amount = parseFloat(prompt("Edit Amount", e.amount));

  if (date && category && desc && !isNaN(amount)) {
    expenses[index] = { date, category, description: desc, amount };
    renderExpenses();
    showNotification("Expense updated!");
  }
}

function deleteExpense(index) {
  if (confirm("Delete this expense?")) {
    expenses.splice(index, 1);
    renderExpenses();
    showNotification("Expense deleted!");
  }
}

// Filter expenses
function filterExpenses(period) {
  const today = new Date();
  let filtered = expenses;

  if (period === 'daily') {
    filtered = expenses.filter(e => new Date(e.date).toDateString() === today.toDateString());
  } else if (period === 'monthly') {
    filtered = expenses.filter(e => {
      const d = new Date(e.date);
      return d.getMonth() === today.getMonth() && d.getFullYear() === today.getFullYear();
    });
  } else if (period === 'yearly') {
    filtered = expenses.filter(e => new Date(e.date).getFullYear() === today.getFullYear());
  }

  renderFilteredExpenses(filtered);
}

function renderFilteredExpenses(list) {
  tableBody.innerHTML = '';
  let total = 0;
  list.forEach((e, index) => {
    total += e.amount;
    const row = document.createElement('tr');
    row.innerHTML = `
      <td>${e.date}</td>
      <td>${e.category}</td>
      <td>${e.description}</td>
      <td>$${e.amount}</td>
      <td class="expense-actions">
        <button class="edit" onclick="editExpense(${index})">Edit</button>
        <button class="delete" onclick="deleteExpense(${index})">Delete</button>
      </td>
    `;
    tableBody.appendChild(row);
  });
  document.getElementById('totalExpenses').innerText = `$${total}`;
}

// Update totals
function updateExpenseTrends() {
  const today = new Date();
  let daily = 0, monthly = 0, yearly = 0;

  expenses.forEach(e => {
    const d = new Date(e.date);
    if (d.toDateString() === today.toDateString()) daily += e.amount;
    if (d.getMonth() === today.getMonth() && d.getFullYear() === today.getFullYear()) monthly += e.amount;
    if (d.getFullYear() === today.getFullYear()) yearly += e.amount;
  });

  document.getElementById('dailyTotal').innerText = `$${daily}`;
  document.getElementById('monthlyTotal').innerText = `$${monthly}`;
  document.getElementById('yearlyTotal').innerText = `$${yearly}`;
}

document.addEventListener('DOMContentLoaded', renderExpenses);

function searchExpenses() {
  let input = document.getElementById("searchExpense").value.toLowerCase();
  let rows = document.querySelectorAll("#expenseTable tr");

  rows.forEach(row => {
    let text = row.innerText.toLowerCase();
    row.style.display = text.includes(input) ? "" : "none";
  });
}

function submitExpenseModal(){

let formData = new FormData();

formData.append("date", document.getElementById("expDateModal").value);
formData.append("category", document.getElementById("expCategoryModal").value);
formData.append("description", document.getElementById("expDescModal").value);
formData.append("amount", document.getElementById("expAmountModal").value);

let receipt = document.getElementById("expReceiptModal").files[0];
if(receipt){
formData.append("receipt", receipt);
}

fetch("add_expense.php",{
method:"POST",
body:formData
})
.then(res=>res.text())
.then(data=>{
alert(data);
location.reload();
});

}