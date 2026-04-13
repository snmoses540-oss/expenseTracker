function saveCategoryAction() {
  const value = document.getElementById("categoryInput").value;
  fetch("http://localhost:5000/api/categories", {
    method: "POST",
    headers: { "Content-Type": "application/json" },
    body: JSON.stringify({ name: value })
  });
  cancelForm("categoryForm");
}
