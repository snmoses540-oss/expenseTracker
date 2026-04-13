// charts.js

let expenseTrendChart = null;
let categoryChart = null;

function renderExpenseTrendChart() {
  const grouped = expenses.reduce((acc, e) => {
    acc[e.date] = (acc[e.date] || 0) + e.amount;
    return acc;
  }, {});

  const sortedDates = Object.keys(grouped).sort((a, b) => new Date(a) - new Date(b));
  const totals = sortedDates.map(date => grouped[date]);

  const ctx = document.getElementById('expenseTrendChart').getContext('2d');
  if (expenseTrendChart) expenseTrendChart.destroy();

  expenseTrendChart = new Chart(ctx, {
    type: 'line',
    data: { labels: sortedDates, datasets: [{ label: 'Total Expense', data: totals, borderColor: '#004aad', backgroundColor: 'rgba(0,74,173,0.1)', tension: 0.3, fill: true }]},
    options: { responsive: true, scales: { y: { beginAtZero: true } } }
  });
}

function renderCategoryChart() {
  const categoryTotals = {};
  expenses.forEach(e => categoryTotals[e.category] = (categoryTotals[e.category] || 0) + e.amount);

  const ctx = document.getElementById('categoryChart').getContext('2d');
  if (categoryChart) categoryChart.destroy();

  categoryChart = new Chart(ctx, {
    type: 'bar',
    data: { labels: Object.keys(categoryTotals), datasets: [{ label: 'Amount Spent', data: Object.values(categoryTotals), backgroundColor: Object.keys(categoryTotals).map(() => 'rgba(0,74,173,0.6)'), borderColor: Object.keys(categoryTotals).map(() => 'rgba(0,74,173,1)'), borderWidth: 1 }]},
    options: { responsive: true, scales: { y: { beginAtZero: true } } }
  });
}

function refreshCharts() {
  renderExpenseTrendChart();
  renderCategoryChart();
}

async function loadChart(){

const res = await fetch("/api/expense-summary")

const data = await res.json()

new Chart(document.getElementById("expenseChart"),{
type:"pie",
data:{
labels:data.categories,
datasets:[{
data:data.amounts
}]
}
})
}

const ctx = document.getElementById('expenseTrendChart');

new Chart(ctx, {
type: 'line',
data: {
labels: expenseLabels,
datasets: [{
label: 'Expenses',
data: expenseData,
borderWidth: 3,
tension: 0.4,
fill:true
}]
},
options: {
responsive:true,
plugins:{
legend:{display:true}
},
scales:{
y:{beginAtZero:true}
}
}
});

const pieCtx = document.getElementById("categoryPieChart");

if(pieCtx){

new Chart(pieCtx, {
type: "pie",
data: {
labels: pieLabels,
datasets: [{
data: pieData,
backgroundColor: [
"#4CAF50",
"#2196F3",
"#FFC107",
"#E91E63",
"#9C27B0",
"#FF5722",
"#00BCD4"
]
}]
},
options:{
responsive:true,
plugins:{
legend:{
position:'bottom'
}
}
}
});

}