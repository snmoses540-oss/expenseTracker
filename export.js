// Export table to Excel
document.getElementById('exportExcelBtn').addEventListener('click', () => {
  const table = document.getElementById('expenseTable');
  const wb = XLSX.utils.book_new();
  const ws = XLSX.utils.table_to_sheet(table);
  XLSX.utils.book_append_sheet(wb, ws, "Expenses");
  XLSX.writeFile(wb, "ExpenseReport.xlsx");
});

// Export table to PDF
document.getElementById('exportPdfBtn').addEventListener('click', () => {
  const { jsPDF } = window.jspdf;
  const doc = new jsPDF();
  doc.text("Expense Report", 14, 20);

  // Get table rows
  const table = document.getElementById('expenseTable');
  const headers = ["Date", "Category", "Description", "Amount"];
  const rows = Array.from(table.rows).map(r => Array.from(r.cells).slice(0,4).map(c => c.innerText));

  // Add to PDF using autoTable (optional)
  doc.autoTable({
    head: [headers],
    body: rows,
    startY: 30
  });

  doc.save("ExpenseReport.pdf");
});