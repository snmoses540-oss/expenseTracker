function exportCSV() {

let table = document.querySelector("table");
let rows = table.querySelectorAll("tr");
let csv = [];

rows.forEach(row => {
let cols = row.querySelectorAll("td,th");
let data = [];

cols.forEach(col => data.push(col.innerText));

csv.push(data.join(","));
});

let csvFile = new Blob([csv.join("\n")], { type: "text/csv" });

let link = document.createElement("a");
link.download = "expenses.csv";
link.href = window.URL.createObjectURL(csvFile);
link.click();

}