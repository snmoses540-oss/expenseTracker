function loadExpenses(){

fetch("fetch_expenses.php")
.then(res => res.json())
.then(data => {

let table = document.getElementById("expenseTable");

table.innerHTML="";

data.forEach(exp => {

table.innerHTML += `
<tr>
<td>${exp.expense_date}</td>
<td>${exp.category}</td>
<td>${exp.description}</td>
<td>$${parseFloat(exp.amount).toFixed(2)}</td>
<td>
<button class="edit">Edit</button>
<button class="delete">Delete</button>
</td>
</tr>
`;

});

});

}

setInterval(loadExpenses,5000);