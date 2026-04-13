const API = "http://localhost:5000"

let allTransactions = []

async function loadTransactions(){

const userId = localStorage.getItem("user_id")

const res = await fetch(`${API}/api/transactions/${userId}`)

const data = await res.json()

allTransactions = data

renderTransactions(data)

}

function renderTransactions(transactions){

const table = document.getElementById("transactionTable")

table.innerHTML = ""

transactions.forEach(txn=>{

const action = txn.status === "uncategorized"
? `<button class="categorize" onclick="categorize(${txn.id},${txn.amount},'${txn.description}')">Categorize</button>`
: `<button class="done">Done</button>`

table.innerHTML += `

<tr>
<td>${txn.transaction_date}</td>
<td>${txn.description}</td>
<td>$${txn.amount}</td>
<td>${txn.status}</td>
<td>${action}</td>
</tr>

`

})

}

function filterTransactions(){

const type = document.getElementById("filterType").value

if(type === "all"){
renderTransactions(allTransactions)
return
}

const filtered = allTransactions.filter(t=>t.status===type)

renderTransactions(filtered)

}

function categorize(id,amount,description){

localStorage.setItem("txn_id",id)
localStorage.setItem("txn_amount",amount)
localStorage.setItem("txn_desc",description)

window.location.href="sme_dashboard.html"

}

window.onload = loadTransactions