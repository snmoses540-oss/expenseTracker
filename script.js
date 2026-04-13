// ============================================
// ExpenseTrack Pro - Complete Dashboard Script
// Version: 1.0
// ============================================

// Global Variables
let currentChartInstances = {};

// ============================================
// Initialization
// ============================================
document.addEventListener('DOMContentLoaded', function() {
    // Initialize all charts
    initAllCharts();
    
    // Initialize event listeners
    initEventListeners();
    
    // Setup auto-refresh for dashboard
    setupAutoRefresh();
    
    // Initialize tooltips
    initTooltips();
    
    // Setup keyboard shortcuts
    setupKeyboardShortcuts();
    
    // Initialize offline detection
    initOfflineDetection();
    
    // Load any saved preferences
    loadUserPreferences();
    
    // Initialize expense form validation
    initExpenseValidation();
});

// ============================================
// Expense Form Validation
// ============================================
function initExpenseValidation() {
    const expenseDate = document.getElementById('expenseDate');
    const expenseCategory = document.getElementById('expenseCategory');
    const expenseDesc = document.getElementById('expenseDesc');
    const expenseAmount = document.getElementById('expenseAmount');
    const expenseReceipt = document.getElementById('expenseReceipt');
    
    if (expenseDate) expenseDate.addEventListener('change', validateExpenseDate);
    if (expenseCategory) expenseCategory.addEventListener('change', validateCategory);
    if (expenseDesc) expenseDesc.addEventListener('input', validateDescription);
    if (expenseAmount) expenseAmount.addEventListener('input', validateAmount);
    if (expenseReceipt) expenseReceipt.addEventListener('change', validateReceipt);
    
    // Add large amount warning
    if (expenseAmount) expenseAmount.addEventListener('blur', checkLargeAmount);
}

function validateExpense() {
    let isValid = true;
    const errors = [];
    
    const expenseDate = document.getElementById('expenseDate');
    const expenseCategory = document.getElementById('expenseCategory');
    const expenseDesc = document.getElementById('expenseDesc');
    const expenseAmount = document.getElementById('expenseAmount');
    const expenseReceipt = document.getElementById('expenseReceipt');
    
    clearErrors();
    
    if (!expenseDate.value) {
        showError('expenseDate', 'Date is required');
        isValid = false;
        errors.push('Date is required');
    } else {
        const selectedDate = new Date(expenseDate.value);
        const today = new Date();
        today.setHours(0, 0, 0, 0);
        
        if (selectedDate > today) {
            showError('expenseDate', 'Expense date cannot be in the future');
            isValid = false;
            errors.push('Expense date cannot be in the future');
        }
        
        const oneYearAgo = new Date();
        oneYearAgo.setFullYear(oneYearAgo.getFullYear() - 1);
        if (selectedDate < oneYearAgo) {
            showError('expenseDate', 'Date is more than 1 year old. Please check the date.');
            isValid = false;
            errors.push('Date is too old');
        }
    }
    
    if (!expenseCategory.value) {
        showError('expenseCategory', 'Please select a category');
        isValid = false;
        errors.push('Category is required');
    }
    
    if (!expenseDesc.value.trim()) {
        showError('expenseDesc', 'Description is required');
        isValid = false;
        errors.push('Description is required');
    } else if (expenseDesc.value.trim().length < 3) {
        showError('expenseDesc', 'Description must be at least 3 characters');
        isValid = false;
        errors.push('Description must be at least 3 characters');
    } else if (expenseDesc.value.trim().length > 255) {
        showError('expenseDesc', 'Description cannot exceed 255 characters');
        isValid = false;
        errors.push('Description is too long');
    }
    
    if (!expenseAmount.value) {
        showError('expenseAmount', 'Amount is required');
        isValid = false;
        errors.push('Amount is required');
    } else {
        const amount = parseFloat(expenseAmount.value);
        
        if (isNaN(amount) || amount <= 0) {
            showError('expenseAmount', 'Amount must be greater than 0');
            isValid = false;
            errors.push('Amount must be greater than 0');
        } else if (amount > 10000000) {
            showError('expenseAmount', 'Amount cannot exceed 10,000,000');
            isValid = false;
            errors.push('Amount is too high');
        } else if (amount.toString().includes('e')) {
            showError('expenseAmount', 'Invalid amount format');
            isValid = false;
            errors.push('Invalid amount format');
        }
    }
    
    if (expenseReceipt && expenseReceipt.files.length > 0) {
        const file = expenseReceipt.files[0];
        const validTypes = ['image/jpeg', 'image/png', 'image/jpg', 'image/gif', 'application/pdf'];
        const maxSize = 5 * 1024 * 1024;
        
        if (!validTypes.includes(file.type)) {
            showError('expenseReceipt', 'Invalid file type. Please upload JPG, PNG, GIF, or PDF');
            isValid = false;
            errors.push('Invalid file type');
        } else if (file.size > maxSize) {
            showError('expenseReceipt', 'File size must be less than 5MB');
            isValid = false;
            errors.push('File size too large');
        }
    }
    
    return { isValid, errors };
}

function showError(fieldId, message) {
    const field = document.getElementById(fieldId);
    if (!field) return;
    
    const existingError = field.parentElement.querySelector('.error-message');
    if (existingError) existingError.remove();
    
    field.classList.add('error-field');
    
    const errorDiv = document.createElement('div');
    errorDiv.className = 'error-message';
    errorDiv.style.cssText = 'color: #dc2626; font-size: 0.85rem; margin-top: 0.25rem; display: flex; align-items: center; gap: 0.25rem;';
    errorDiv.innerHTML = `<i class="fas fa-exclamation-circle" style="font-size: 0.75rem;"></i> ${message}`;
    
    field.parentElement.appendChild(errorDiv);
}

function clearErrors() {
    const errorFields = document.querySelectorAll('.error-field');
    errorFields.forEach(field => field.classList.remove('error-field'));
    
    const errorMessages = document.querySelectorAll('.error-message');
    errorMessages.forEach(msg => msg.remove());
}

function validateExpenseDate() {
    const dateField = document.getElementById('expenseDate');
    if (!dateField) return true;
    
    if (!dateField.value) {
        showError('expenseDate', 'Date is required');
        return false;
    }
    
    const selectedDate = new Date(dateField.value);
    const today = new Date();
    today.setHours(0, 0, 0, 0);
    
    if (selectedDate > today) {
        showError('expenseDate', 'Expense date cannot be in the future');
        return false;
    }
    
    const oneYearAgo = new Date();
    oneYearAgo.setFullYear(oneYearAgo.getFullYear() - 1);
    if (selectedDate < oneYearAgo) {
        showError('expenseDate', 'Date is more than 1 year old. Please check the date.');
        return false;
    }
    
    const errorMsg = dateField.parentElement.querySelector('.error-message');
    if (errorMsg) errorMsg.remove();
    dateField.classList.remove('error-field');
    return true;
}

function validateCategory() {
    const categoryField = document.getElementById('expenseCategory');
    if (!categoryField) return true;
    
    if (!categoryField.value) {
        showError('expenseCategory', 'Please select a category');
        return false;
    }
    
    const errorMsg = categoryField.parentElement.querySelector('.error-message');
    if (errorMsg) errorMsg.remove();
    categoryField.classList.remove('error-field');
    return true;
}

function validateDescription() {
    const descField = document.getElementById('expenseDesc');
    if (!descField) return true;
    
    const description = descField.value.trim();
    
    if (!description) {
        showError('expenseDesc', 'Description is required');
        return false;
    }
    
    if (description.length < 3) {
        showError('expenseDesc', 'Description must be at least 3 characters');
        return false;
    }
    
    if (description.length > 255) {
        showError('expenseDesc', 'Description cannot exceed 255 characters');
        return false;
    }
    
    const errorMsg = descField.parentElement.querySelector('.error-message');
    if (errorMsg) errorMsg.remove();
    descField.classList.remove('error-field');
    return true;
}

function validateAmount() {
    const amountField = document.getElementById('expenseAmount');
    if (!amountField) return true;
    
    if (!amountField.value) {
        showError('expenseAmount', 'Amount is required');
        return false;
    }
    
    const amount = parseFloat(amountField.value);
    
    if (isNaN(amount)) {
        showError('expenseAmount', 'Please enter a valid number');
        return false;
    }
    
    if (amount <= 0) {
        showError('expenseAmount', 'Amount must be greater than 0');
        return false;
    }
    
    if (amount > 10000000) {
        showError('expenseAmount', 'Amount cannot exceed 10,000,000');
        return false;
    }
    
    if (amount.toString().includes('e')) {
        showError('expenseAmount', 'Invalid amount format');
        return false;
    }
    
    const errorMsg = amountField.parentElement.querySelector('.error-message');
    if (errorMsg) errorMsg.remove();
    amountField.classList.remove('error-field');
    return true;
}

function validateReceipt() {
    const receiptField = document.getElementById('expenseReceipt');
    if (!receiptField || receiptField.files.length === 0) return true;
    
    const file = receiptField.files[0];
    const validTypes = ['image/jpeg', 'image/png', 'image/jpg', 'image/gif', 'application/pdf'];
    const maxSize = 5 * 1024 * 1024;
    
    if (!validTypes.includes(file.type)) {
        showError('expenseReceipt', 'Invalid file type. Please upload JPG, PNG, GIF, or PDF');
        return false;
    }
    
    if (file.size > maxSize) {
        showError('expenseReceipt', 'File size must be less than 5MB');
        return false;
    }
    
    const errorMsg = receiptField.parentElement.querySelector('.error-message');
    if (errorMsg) errorMsg.remove();
    receiptField.classList.remove('error-field');
    return true;
}

function checkLargeAmount() {
    const amountField = document.getElementById('expenseAmount');
    if (!amountField) return;
    
    const amount = parseFloat(amountField.value);
    if (!isNaN(amount) && amount > 10000) {
        const existingWarning = amountField.parentElement.querySelector('.warning-message');
        if (!existingWarning) {
            const warningDiv = document.createElement('div');
            warningDiv.className = 'warning-message';
            warningDiv.style.cssText = 'color: #f59e0b; font-size: 0.85rem; margin-top: 0.25rem; display: flex; align-items: center; gap: 0.25rem;';
            warningDiv.innerHTML = `<i class="fas fa-exclamation-triangle"></i> Large amount: KES ${formatNumber(amount)}. Please double-check.`;
            amountField.parentElement.appendChild(warningDiv);
            
            setTimeout(() => {
                if (warningDiv.parentElement) warningDiv.remove();
            }, 5000);
        }
    } else {
        const warningMsg = amountField.parentElement.querySelector('.warning-message');
        if (warningMsg) warningMsg.remove();
    }
}

// ============================================
// Chart Initialization Functions
// ============================================
function initAllCharts() {
    initTrendChart();
    initCategoryPieChart();
    initDayChart();
    initMonthlyChart();
    initComparisonChart();
    initTopCategoriesChart();
    initEssentialVsDiscretionaryChart();
}

function initTrendChart() {
    const trendCtx = document.getElementById('trendChart')?.getContext('2d');
    if (trendCtx && window.trendLabels && window.trendLabels.length > 0) {
        if (currentChartInstances.trendChart) {
            currentChartInstances.trendChart.destroy();
        }
        
        currentChartInstances.trendChart = new Chart(trendCtx, {
            type: 'line',
            data: {
                labels: window.trendLabels,
                datasets: [{
                    label: 'Daily Spending (KES)',
                    data: window.trendData,
                    borderColor: '#4361ee',
                    backgroundColor: 'rgba(67, 97, 238, 0.1)',
                    tension: 0.4,
                    fill: true,
                    pointBackgroundColor: '#4361ee',
                    pointBorderColor: '#fff',
                    pointRadius: 4,
                    pointHoverRadius: 6
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: { display: false },
                    tooltip: {
                        callbacks: {
                            label: function(context) {
                                return 'KES ' + context.raw.toLocaleString();
                            }
                        }
                    }
                },
                scales: {
                    y: { 
                        beginAtZero: true,
                        ticks: {
                            callback: function(value) {
                                return 'KES ' + value.toLocaleString();
                            }
                        }
                    }
                }
            }
        });
    }
}

function initCategoryPieChart() {
    const pieCtx = document.getElementById('categoryPieChart')?.getContext('2d');
    if (pieCtx && window.categoryLabels && window.categoryLabels.length > 0) {
        if (currentChartInstances.categoryPieChart) {
            currentChartInstances.categoryPieChart.destroy();
        }
        
        const total = window.categoryData.reduce((a, b) => a + b, 0);
        
        currentChartInstances.categoryPieChart = new Chart(pieCtx, {
            type: 'doughnut',
            data: {
                labels: window.categoryLabels,
                datasets: [{
                    data: window.categoryData,
                    backgroundColor: generateColorPalette(window.categoryLabels.length),
                    borderWidth: 2,
                    borderColor: '#fff',
                    hoverOffset: 15
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: { 
                        position: 'bottom',
                        labels: {
                            boxWidth: 12,
                            font: { size: 11 }
                        }
                    },
                    tooltip: {
                        callbacks: {
                            label: function(context) {
                                const label = context.label || '';
                                const value = context.raw;
                                const percentage = ((value / total) * 100).toFixed(1);
                                return `${label}: KES ${value.toLocaleString()} (${percentage}%)`;
                            }
                        }
                    }
                },
                cutout: '65%'
            }
        });
    }
}

function initDayChart() {
    const dayCtx = document.getElementById('dayChart')?.getContext('2d');
    if (dayCtx && window.daySpending && window.daySpending.some(v => v > 0)) {
        if (currentChartInstances.dayChart) {
            currentChartInstances.dayChart.destroy();
        }
        
        currentChartInstances.dayChart = new Chart(dayCtx, {
            type: 'bar',
            data: {
                labels: window.dayNames,
                datasets: [{
                    label: 'Average Spending (KES)',
                    data: window.daySpending,
                    backgroundColor: '#4cc9f0',
                    borderRadius: 8,
                    barPercentage: 0.7,
                    categoryPercentage: 0.8
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: { display: false },
                    tooltip: {
                        callbacks: {
                            label: function(context) {
                                return 'KES ' + context.raw.toLocaleString();
                            }
                        }
                    }
                },
                scales: {
                    y: { 
                        beginAtZero: true,
                        ticks: {
                            callback: function(value) {
                                return 'KES ' + value.toLocaleString();
                            }
                        }
                    }
                }
            }
        });
    }
}

function initMonthlyChart() {
    const monthlyCtx = document.getElementById('monthlyChart')?.getContext('2d');
    if (monthlyCtx && window.monthlyData) {
        if (currentChartInstances.monthlyChart) {
            currentChartInstances.monthlyChart.destroy();
        }
        
        currentChartInstances.monthlyChart = new Chart(monthlyCtx, {
            type: 'bar',
            data: {
                labels: ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'],
                datasets: [{
                    label: 'Monthly Spending (KES)',
                    data: window.monthlyData,
                    backgroundColor: '#06d6a0',
                    borderRadius: 8,
                    barPercentage: 0.6,
                    categoryPercentage: 0.8
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: { display: false },
                    tooltip: {
                        callbacks: {
                            label: function(context) {
                                return 'KES ' + context.raw.toLocaleString();
                            }
                        }
                    }
                },
                scales: {
                    y: { 
                        beginAtZero: true,
                        ticks: {
                            callback: function(value) {
                                return 'KES ' + value.toLocaleString();
                            }
                        }
                    }
                }
            }
        });
    }
}

function initComparisonChart() {
    const comparisonCtx = document.getElementById('comparisonChart')?.getContext('2d');
    if (comparisonCtx) {
        if (currentChartInstances.comparisonChart) {
            currentChartInstances.comparisonChart.destroy();
        }
        
        currentChartInstances.comparisonChart = new Chart(comparisonCtx, {
            type: 'bar',
            data: {
                labels: ['Essential', 'Discretionary'],
                datasets: [{
                    label: 'Spending (KES)',
                    data: [window.essentialSpending || 0, window.discretionarySpending || 0],
                    backgroundColor: ['#06d6a0', '#ef476f'],
                    borderRadius: 8,
                    barPercentage: 0.5
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: { display: false },
                    tooltip: {
                        callbacks: {
                            label: function(context) {
                                const value = context.raw;
                                const total = (window.essentialSpending || 0) + (window.discretionarySpending || 0);
                                const percentage = total > 0 ? ((value / total) * 100).toFixed(1) : 0;
                                return `KES ${value.toLocaleString()} (${percentage}%)`;
                            }
                        }
                    }
                },
                scales: {
                    y: { 
                        beginAtZero: true,
                        ticks: {
                            callback: function(value) {
                                return 'KES ' + value.toLocaleString();
                            }
                        }
                    }
                }
            }
        });
    }
}

function initTopCategoriesChart() {
    const topCtx = document.getElementById('topCategoriesChart')?.getContext('2d');
    if (topCtx && window.topCategoryLabels && window.topCategoryLabels.length > 0) {
        if (currentChartInstances.topCategoriesChart) {
            currentChartInstances.topCategoriesChart.destroy();
        }
        
        currentChartInstances.topCategoriesChart = new Chart(topCtx, {
            type: 'bar',
            data: {
                labels: window.topCategoryLabels,
                datasets: [{
                    label: 'Spending (KES)',
                    data: window.topCategoryData,
                    backgroundColor: '#f8961e',
                    borderRadius: 8,
                    barPercentage: 0.7
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                indexAxis: 'y',
                plugins: {
                    legend: { display: false },
                    tooltip: {
                        callbacks: {
                            label: function(context) {
                                return 'KES ' + context.raw.toLocaleString();
                            }
                        }
                    }
                },
                scales: {
                    x: { 
                        beginAtZero: true,
                        ticks: {
                            callback: function(value) {
                                return 'KES ' + value.toLocaleString();
                            }
                        }
                    },
                    y: {
                        grid: {
                            display: false
                        }
                    }
                }
            }
        });
    }
}

function initEssentialVsDiscretionaryChart() {
    const ctx = document.getElementById('essentialVsDiscretionaryChart')?.getContext('2d');
    if (ctx) {
        if (currentChartInstances.essentialChart) {
            currentChartInstances.essentialChart.destroy();
        }
        
        currentChartInstances.essentialChart = new Chart(ctx, {
            type: 'doughnut',
            data: {
                labels: ['Essential', 'Discretionary'],
                datasets: [{
                    data: [window.essentialSpending || 0, window.discretionarySpending || 0],
                    backgroundColor: ['#06d6a0', '#ef476f'],
                    borderWidth: 2,
                    borderColor: '#fff'
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        position: 'bottom',
                        labels: {
                            boxWidth: 12,
                            font: { size: 11 }
                        }
                    },
                    tooltip: {
                        callbacks: {
                            label: function(context) {
                                const value = context.raw;
                                const total = (window.essentialSpending || 0) + (window.discretionarySpending || 0);
                                const percentage = total > 0 ? ((value / total) * 100).toFixed(1) : 0;
                                return `KES ${value.toLocaleString()} (${percentage}%)`;
                            }
                        }
                    }
                },
                cutout: '60%'
            }
        });
    }
}

// ============================================
// Helper Functions
// ============================================
function generateColorPalette(count) {
    const baseColors = [
        '#4361ee', '#7209b7', '#f72585', '#4cc9f0',
        '#f8961e', '#95cf00', '#ff006e', '#8338ec',
        '#3b82f6', '#10b981', '#ef4444', '#f59e0b',
        '#8b5cf6', '#ec489a', '#14b8a6', '#f97316'
    ];
    
    const colors = [];
    for (let i = 0; i < count; i++) {
        colors.push(baseColors[i % baseColors.length]);
    }
    return colors;
}

function formatNumber(num) {
    return parseFloat(num).toLocaleString('en-KE', {
        minimumFractionDigits: 2,
        maximumFractionDigits: 2
    });
}

function escapeHtml(str) {
    if (!str) return '';
    const div = document.createElement('div');
    div.textContent = str;
    return div.innerHTML;
}

function addExpenseToTable(expense) {
    const tableBody = document.getElementById('expenseTable');
    if (!tableBody) return;
    
    if (tableBody.children.length === 1 && tableBody.children[0].cells && 
        tableBody.children[0].cells.length === 1 && 
        tableBody.children[0].innerText.includes('No expenses')) {
        tableBody.innerHTML = '';
    }
    
    const newRow = document.createElement('tr');
    newRow.id = `expense-row-${expense.id}`;
    newRow.innerHTML = `
        <td>${expense.date}</td>
        <td><span style="padding:0.25rem 0.75rem; background:#e8f0fe; color:#4361ee; border-radius:20px;">${escapeHtml(expense.category)}</span></td>
        <td>${escapeHtml(expense.description)}</td>
        <td><strong>KES ${expense.amount}</strong></td>
        <td><span class="sync-badge success">MANUAL</span></td>
        <td class="expense-actions"><button class="delete" onclick="deleteExpense(${expense.id})"><i class="fas fa-trash"></i></button></td>
    `;
    
    tableBody.insertBefore(newRow, tableBody.firstChild);
}

// ============================================
// Event Listeners
// ============================================
function initEventListeners() {
    document.querySelectorAll('.modal').forEach(modal => {
        modal.addEventListener('click', function(e) {
            if (e.target === this) {
                this.classList.remove('active');
            }
        });
    });
    
    let resizeTimeout;
    window.addEventListener('resize', function() {
        clearTimeout(resizeTimeout);
        resizeTimeout = setTimeout(() => {
            Object.values(currentChartInstances).forEach(chart => {
                if (chart && typeof chart.resize === 'function') {
                    chart.resize();
                }
            });
        }, 250);
    });
}

// ============================================
// Modal Functions
// ============================================
function openExpenseModal() {
    const modal = document.getElementById('expenseModal');
    if (modal) {
        modal.classList.add('active');
        const form = document.getElementById('expenseForm');
        if (form) form.reset();
        const dateField = document.getElementById('expenseDate');
        if (dateField) dateField.value = new Date().toISOString().split('T')[0];
        clearErrors();
    }
}

function closeExpenseModal() {
    const modal = document.getElementById('expenseModal');
    if (modal) modal.classList.remove('active');
    clearErrors();
}

function showBudgetModal() {
    const modal = document.getElementById('budgetModal');
    if (modal) modal.classList.add('active');
}

function closeBudgetModal() {
    const modal = document.getElementById('budgetModal');
    if (modal) modal.classList.remove('active');
}

function showMpesaSettingsModal() {
    const modal = document.getElementById('mpesaSettingsModal');
    if (modal) modal.classList.add('active');
}

function closeMpesaSettingsModal() {
    const modal = document.getElementById('mpesaSettingsModal');
    if (modal) modal.classList.remove('active');
}

function showDeleteAccountModal() {
    const modal = document.getElementById('deleteAccountModal');
    if (modal) {
        modal.classList.add('active');
        document.getElementById('deletePassword').value = '';
    }
    toggleProfileMenu();
}

function closeDeleteAccountModal() {
    const modal = document.getElementById('deleteAccountModal');
    if (modal) modal.classList.remove('active');
}

// ============================================
// AJAX Functions with Button State Reset
// ============================================

function submitExpense() {
    const validation = validateExpense();
    
    if (!validation.isValid) {
        if (typeof toastr !== 'undefined') {
            toastr.error('Please fix the errors above before submitting.', 'Validation Error');
        } else {
            alert('Please fix the errors above before submitting.');
        }
        return;
    }
    
    const expenseDate = document.getElementById('expenseDate').value;
    const expenseCategory = document.getElementById('expenseCategory').value;
    const expenseDesc = document.getElementById('expenseDesc').value.trim();
    const expenseAmount = document.getElementById('expenseAmount').value;
    const expenseReceipt = document.getElementById('expenseReceipt').files[0];
    
    const submitBtn = document.getElementById('submitExpenseBtn');
    const originalText = submitBtn.innerHTML;
    submitBtn.disabled = true;
    submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Saving...';
    
    const formData = new FormData();
    formData.append('action', 'add_expense');
    formData.append('expense_date', expenseDate);
    formData.append('category_id', expenseCategory);
    formData.append('description', expenseDesc);
    formData.append('amount', expenseAmount);
    
    if (expenseReceipt) {
        formData.append('receipt', expenseReceipt);
    }
    
    fetch(window.location.href, {
        method: 'POST',
        body: formData,
        credentials: 'same-origin'
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            if (typeof toastr !== 'undefined') {
                toastr.success(data.message, 'Success');
            } else {
                alert(data.message);
            }
            
            closeExpenseModal();
            
            if (data.new_total !== undefined && document.getElementById('totalExpensesDisplay')) {
                document.getElementById('totalExpensesDisplay').innerHTML = 'KES ' + formatNumber(data.new_total);
            }
            if (data.new_monthly !== undefined && document.getElementById('monthlyExpensesDisplay')) {
                document.getElementById('monthlyExpensesDisplay').innerHTML = 'KES ' + formatNumber(data.new_monthly);
            }
            
            if (data.expense && document.getElementById('expenseTable')) {
                addExpenseToTable(data.expense);
            }
            
            setTimeout(() => {
                location.reload();
            }, 500);
        } else {
            if (typeof toastr !== 'undefined') {
                toastr.error(data.message || 'Error adding expense', 'Error');
            } else {
                alert(data.message || 'Error adding expense');
            }
        }
    })
    .catch(error => {
        console.error('Error:', error);
        if (typeof toastr !== 'undefined') {
            toastr.error('Network error. Please try again.', 'Error');
        } else {
            alert('Network error. Please try again.');
        }
    })
    .finally(() => {
        // ALWAYS reset button state
        submitBtn.disabled = false;
        submitBtn.innerHTML = originalText;
    });
}

function deleteExpense(id) {
    if (!confirm('Are you sure you want to delete this expense?')) return;
    
    // Find the delete button and store its original state
    const deleteBtn = event?.target?.closest('button');
    const originalText = deleteBtn ? deleteBtn.innerHTML : 'Delete';
    
    if (deleteBtn) {
        deleteBtn.disabled = true;
        deleteBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i>';
    }
    
    const formData = new URLSearchParams();
    formData.append('action', 'delete_expense');
    formData.append('expense_id', id);
    
    fetch(window.location.href, {
        method: 'POST',
        headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
        body: formData
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            toastr.success(data.message || 'Expense deleted');
            location.reload();
        } else {
            toastr.error(data.message || 'Error deleting expense');
        }
    })
    .catch(error => {
        console.error('Error:', error);
        toastr.error('An error occurred. Please try again.');
    })
    .finally(() => {
        // Reset button state
        if (deleteBtn) {
            deleteBtn.disabled = false;
            deleteBtn.innerHTML = originalText;
        }
    });
}

function updateBudget() {
    const formData = new URLSearchParams();
    formData.append('action', 'update_budget');
    formData.append('monthly_income', document.getElementById('monthlyIncome').value);
    formData.append('monthly_budget', document.getElementById('monthlyBudget').value);
    formData.append('alert_threshold', document.getElementById('alertThreshold').value);
    
    const saveBtn = document.getElementById('saveBudgetBtn');
    const originalText = saveBtn.innerHTML;
    saveBtn.disabled = true;
    saveBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Saving...';
    
    fetch(window.location.href, {
        method: 'POST',
        headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
        body: formData
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            toastr.success(data.message || 'Budget updated successfully');
            location.reload();
        } else {
            toastr.error(data.message || 'Error updating budget');
        }
    })
    .catch(error => {
        console.error('Error:', error);
        toastr.error('An error occurred. Please try again.');
    })
    .finally(() => {
        saveBtn.disabled = false;
        saveBtn.innerHTML = originalText;
    });
}

function updateMpesaSettings(event) {
    if (event) event.preventDefault();
    
    const formData = new URLSearchParams();
    formData.append('action', 'update_mpesa_settings');
    formData.append('phone_number', document.getElementById('mpesaPhone')?.value || '');
    formData.append('auto_sync', document.getElementById('autoSync')?.checked ? '1' : '0');
    formData.append('sync_frequency', document.getElementById('syncFrequency')?.value || 'daily');
    
    const saveBtn = document.getElementById('saveMpesaBtn');
    const originalText = saveBtn.innerHTML;
    saveBtn.disabled = true;
    saveBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Saving...';
    
    fetch(window.location.href, {
        method: 'POST',
        headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
        body: formData
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            toastr.success(data.message || 'M-PESA settings updated');
        } else {
            toastr.error(data.message || 'Error updating settings');
        }
    })
    .catch(error => {
        console.error('Error:', error);
        toastr.error('An error occurred. Please try again.');
    })
    .finally(() => {
        saveBtn.disabled = false;
        saveBtn.innerHTML = originalText;
    });
}

function updateMpesaSettingsFromModal() {
    const formData = new URLSearchParams();
    formData.append('action', 'update_mpesa_settings');
    formData.append('phone_number', document.getElementById('mpesaPhoneModal')?.value || '');
    formData.append('auto_sync', document.getElementById('autoSyncModal')?.checked ? '1' : '0');
    formData.append('sync_frequency', document.getElementById('syncFrequencyModal')?.value || 'daily');
    
    const saveBtn = document.getElementById('saveMpesaModalBtn');
    const originalText = saveBtn.innerHTML;
    saveBtn.disabled = true;
    saveBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Saving...';
    
    fetch(window.location.href, {
        method: 'POST',
        headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
        body: formData
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            toastr.success(data.message || 'M-PESA settings updated');
            closeMpesaSettingsModal();
        } else {
            toastr.error(data.message || 'Error updating settings');
        }
    })
    .catch(error => {
        console.error('Error:', error);
        toastr.error('An error occurred. Please try again.');
    })
    .finally(() => {
        saveBtn.disabled = false;
        saveBtn.innerHTML = originalText;
    });
}

function updateSettings(event) {
    if (event) event.preventDefault();
    
    const formData = new URLSearchParams();
    formData.append('action', 'update_user_settings');
    formData.append('language', document.getElementById('language')?.value || 'en');
    formData.append('currency', document.getElementById('currency')?.value || 'KES');
    formData.append('date_format', document.getElementById('date_format')?.value || 'Y-m-d');
    formData.append('timezone', document.getElementById('timezone')?.value || 'Africa/Nairobi');
    formData.append('notification_email', document.getElementById('notification_email')?.checked ? '1' : '0');
    formData.append('notification_sms', document.getElementById('notification_sms')?.checked ? '1' : '0');
    
    const saveBtn = document.getElementById('saveSettingsBtn');
    const originalText = saveBtn.innerHTML;
    saveBtn.disabled = true;
    saveBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Saving...';
    
    fetch(window.location.href, {
        method: 'POST',
        headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
        body: formData
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            toastr.success(data.message || 'Settings updated successfully');
            if (formData.get('language') !== document.documentElement.lang) {
                setTimeout(() => location.reload(), 1500);
            }
        } else {
            toastr.error(data.message || 'Error updating settings');
        }
    })
    .catch(error => {
        console.error('Error:', error);
        toastr.error('An error occurred. Please try again.');
    })
    .finally(() => {
        saveBtn.disabled = false;
        saveBtn.innerHTML = originalText;
    });
}

function addPaymentMethod(event) {
    if (event) event.preventDefault();
    
    const formData = new URLSearchParams();
    formData.append('action', 'add_payment_method');
    formData.append('method_type', document.getElementById('methodType')?.value || '');
    formData.append('account_number', document.getElementById('accountNumber')?.value || '');
    formData.append('account_name', document.getElementById('accountName')?.value || '');
    formData.append('is_default', document.getElementById('isDefault')?.checked ? '1' : '0');
    
    const addBtn = document.getElementById('addPaymentBtn');
    const originalText = addBtn.innerHTML;
    addBtn.disabled = true;
    addBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Adding...';
    
    fetch(window.location.href, {
        method: 'POST',
        headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
        body: formData
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            toastr.success(data.message || 'Payment method added successfully');
            setTimeout(() => location.reload(), 1000);
        } else {
            toastr.error(data.message || 'Error adding payment method');
        }
    })
    .catch(error => {
        console.error('Error:', error);
        toastr.error('An error occurred. Please try again.');
    })
    .finally(() => {
        addBtn.disabled = false;
        addBtn.innerHTML = originalText;
    });
}

function deletePaymentMethod(id) {
    if (!confirm('Are you sure you want to delete this payment method?')) return;
    
    const deleteBtn = event?.target?.closest('button');
    const originalText = deleteBtn ? deleteBtn.innerHTML : 'Delete';
    
    if (deleteBtn) {
        deleteBtn.disabled = true;
        deleteBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i>';
    }
    
    const formData = new URLSearchParams();
    formData.append('action', 'delete_payment_method');
    formData.append('method_id', id);
    
    fetch(window.location.href, {
        method: 'POST',
        headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
        body: formData
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            toastr.success(data.message || 'Payment method deleted');
            const element = document.getElementById('payment-method-' + id);
            if (element) element.remove();
        } else {
            toastr.error(data.message || 'Error deleting payment method');
        }
    })
    .catch(error => {
        console.error('Error:', error);
        toastr.error('An error occurred. Please try again.');
    })
    .finally(() => {
        if (deleteBtn) {
            deleteBtn.disabled = false;
            deleteBtn.innerHTML = originalText;
        }
    });
}

function syncTransactions(source) {
    let formData = new URLSearchParams();
    formData.append('action', 'sync_transactions');
    formData.append('source', source);
    
    if (source === 'MPESA') {
        const phone = document.getElementById('mpesaPhone')?.value;
        if (!phone) {
            if (confirm('Please set your M-PESA phone number first. Set it now?')) {
                showMpesaSettingsModal();
            }
            return;
        }
        formData.append('phone_number', phone);
    }
    
    const syncBtn = document.getElementById(source === 'MPESA' ? 'syncMpesaBtn' : 'syncBankBtn');
    const originalText = syncBtn.innerHTML;
    syncBtn.disabled = true;
    syncBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Syncing...';
    
    fetch(window.location.href, {
        method: 'POST',
        headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
        body: formData
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            toastr.success(data.message);
            if (data.reload) {
                setTimeout(() => location.reload(), 1500);
            }
        } else {
            toastr.error(data.message || `Error syncing ${source}`);
        }
    })
    .catch(error => {
        console.error('Error:', error);
        toastr.error('An error occurred. Please try again.');
    })
    .finally(() => {
        syncBtn.disabled = false;
        syncBtn.innerHTML = originalText;
    });
}

function submitComplaint(event) {
    if (event) event.preventDefault();
    
    const description = document.getElementById('complaintDescription')?.value;
    if (!description) {
        toastr.error('Please describe your issue');
        return;
    }
    
    const formData = new URLSearchParams();
    formData.append('action', 'send_complaint');
    formData.append('description', description);
    
    const submitBtn = document.getElementById('submitComplaintBtn');
    const originalText = submitBtn.innerHTML;
    submitBtn.disabled = true;
    submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Submitting...';
    
    fetch(window.location.href, {
        method: 'POST',
        headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
        body: formData
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            toastr.success(data.message || 'Complaint submitted successfully');
            document.getElementById('complaintDescription').value = '';
            setTimeout(() => location.reload(), 1500);
        } else {
            toastr.error(data.message || 'Error submitting complaint');
        }
    })
    .catch(error => {
        console.error('Error:', error);
        toastr.error('An error occurred. Please try again.');
    })
    .finally(() => {
        submitBtn.disabled = false;
        submitBtn.innerHTML = originalText;
    });
}

function submitSupportTicket(event) {
    if (event) event.preventDefault();
    
    const subject = document.getElementById('ticketSubject')?.value;
    const message = document.getElementById('ticketMessage')?.value;
    const priority = document.getElementById('ticketPriority')?.value || 'medium';
    
    if (!subject || !message) {
        toastr.error('Please fill in all fields');
        return;
    }
    
    const formData = new URLSearchParams();
    formData.append('action', 'submit_support_ticket');
    formData.append('subject', subject);
    formData.append('message', message);
    formData.append('priority', priority);
    
    const submitBtn = document.getElementById('submitTicketBtn');
    const originalText = submitBtn.innerHTML;
    submitBtn.disabled = true;
    submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Submitting...';
    
    fetch(window.location.href, {
        method: 'POST',
        headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
        body: formData
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            toastr.success(data.message || 'Support ticket submitted successfully');
            document.getElementById('supportTicketForm').reset();
            setTimeout(() => location.reload(), 1500);
        } else {
            toastr.error(data.message || 'Error submitting ticket');
        }
    })
    .catch(error => {
        console.error('Error:', error);
        toastr.error('An error occurred. Please try again.');
    })
    .finally(() => {
        submitBtn.disabled = false;
        submitBtn.innerHTML = originalText;
    });
}

function sendAdminMessage(event) {
    if (event) event.preventDefault();
    
    const subject = document.getElementById('messageSubject')?.value;
    const message = document.getElementById('messageContent')?.value;
    
    if (!subject || !message) {
        toastr.error('Please fill in all fields');
        return;
    }
    
    const formData = new URLSearchParams();
    formData.append('action', 'send_admin_message');
    formData.append('subject', subject);
    formData.append('message', message);
    
    const sendBtn = document.getElementById('sendMessageBtn');
    const originalText = sendBtn.innerHTML;
    sendBtn.disabled = true;
    sendBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Sending...';
    
    fetch(window.location.href, {
        method: 'POST',
        headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
        body: formData
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            toastr.success(data.message || 'Message sent to admin successfully');
            document.getElementById('messageSubject').value = '';
            document.getElementById('messageContent').value = '';
        } else {
            toastr.error(data.message || 'Error sending message');
        }
    })
    .catch(error => {
        console.error('Error:', error);
        toastr.error('An error occurred. Please try again.');
    })
    .finally(() => {
        sendBtn.disabled = false;
        sendBtn.innerHTML = originalText;
    });
}

function refreshAIInsights() {
    const formData = new URLSearchParams();
    formData.append('action', 'generate_ai_insights');
    
    const refreshBtn = document.querySelector('.refresh-insights');
    const originalText = refreshBtn.innerHTML;
    refreshBtn.disabled = true;
    refreshBtn.innerHTML = '<i class="fas fa-sync-alt fa-spin"></i> Refreshing...';
    
    fetch(window.location.href, {
        method: 'POST',
        headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
        body: formData
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            toastr.success('AI insights refreshed successfully');
            setTimeout(() => location.reload(), 1000);
        } else {
            toastr.error('Failed to refresh insights');
        }
    })
    .catch(error => {
        console.error('Error:', error);
        toastr.error('An error occurred. Please try again.');
    })
    .finally(() => {
        refreshBtn.disabled = false;
        refreshBtn.innerHTML = originalText;
    });
}

function markNotificationRead(id) {
    const formData = new URLSearchParams();
    formData.append('action', 'mark_notification_read');
    formData.append('notification_id', id);
    
    fetch(window.location.href, {
        method: 'POST',
        headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
        body: formData
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            location.reload();
        }
    })
    .catch(error => console.error('Error:', error));
}

function markAllNotificationsRead() {
    const formData = new URLSearchParams();
    formData.append('action', 'mark_all_notifications_read');
    
    const markBtn = document.querySelector('.mark-all-read');
    if (markBtn) {
        const originalText = markBtn.innerHTML;
        markBtn.disabled = true;
        markBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Marking...';
        
        fetch(window.location.href, {
            method: 'POST',
            headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
            body: formData
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                toastr.success(data.message || 'All notifications marked as read');
                location.reload();
            }
        })
        .catch(error => console.error('Error:', error))
        .finally(() => {
            markBtn.disabled = false;
            markBtn.innerHTML = originalText;
        });
    } else {
        fetch(window.location.href, {
            method: 'POST',
            headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
            body: formData
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                toastr.success(data.message || 'All notifications marked as read');
                location.reload();
            }
        })
        .catch(error => console.error('Error:', error));
    }
}
// ============================================
// Report Functions
// ============================================
function generateReport(period, format) {
    const formData = new URLSearchParams();
    formData.append('action', 'generate_report');
    formData.append('period', period);
    formData.append('format', format);
    
    // Get the button that triggered the event
    const btn = event?.target?.closest('button');
    if (btn) {
        // Store original content and disable button
        const originalText = btn.innerHTML;
        btn.disabled = true;
        btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Generating...';
        
        fetch(window.location.href, {
            method: 'POST',
            headers: { 
                'Content-Type': 'application/x-www-form-urlencoded',
                'X-Requested-With': 'XMLHttpRequest'
            },
            body: formData
        })
        .then(response => {
            if (!response.ok) {
                throw new Error('Network response was not ok');
            }
            return response.json();
        })
        .then(data => {
            if (data.success) {
                if (format === 'pdf' && data.pdf) {
                    downloadFile(data.pdf, data.filename || `report_${period}.pdf`, 'application/pdf');
                    if (typeof toastr !== 'undefined') {
                        toastr.success('PDF report generated successfully');
                    }
                } else if (format === 'csv' && data.csv) {
                    downloadFile(data.csv, data.filename || `report_${period}.csv`, 'text/csv');
                    if (typeof toastr !== 'undefined') {
                        toastr.success('CSV report generated successfully');
                    }
                }
            } else {
                if (typeof toastr !== 'undefined') {
                    toastr.error(data.message || 'Error generating report');
                } else {
                    alert(data.message || 'Error generating report');
                }
            }
        })
        .catch(error => {
            console.error('Error:', error);
            if (typeof toastr !== 'undefined') {
                toastr.error('An error occurred: ' + error.message);
            } else {
                alert('An error occurred: ' + error.message);
            }
        })
        .finally(() => {
            // ALWAYS reset button state - this runs whether success or error
            btn.disabled = false;
            btn.innerHTML = originalText;
        });
    }
}

function generateCustomReport(format) {
    const startDate = document.getElementById('reportStartDate')?.value;
    const endDate = document.getElementById('reportEndDate')?.value;
    
    if (!startDate || !endDate) {
        if (typeof toastr !== 'undefined') {
            toastr.error('Please select both start and end dates');
        } else {
            alert('Please select both start and end dates');
        }
        return;
    }
    
    const formData = new URLSearchParams();
    formData.append('action', 'generate_report');
    formData.append('period', 'custom');
    formData.append('format', format);
    formData.append('start_date', startDate);
    formData.append('end_date', endDate);
    
    const btn = event?.target?.closest('button');
    if (btn) {
        // Store original content and disable button
        const originalText = btn.innerHTML;
        btn.disabled = true;
        btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Generating...';
        
        fetch(window.location.href, {
            method: 'POST',
            headers: { 
                'Content-Type': 'application/x-www-form-urlencoded',
                'X-Requested-With': 'XMLHttpRequest'
            },
            body: formData
        })
        .then(response => {
            if (!response.ok) {
                throw new Error('Network response was not ok');
            }
            return response.json();
        })
        .then(data => {
            if (data.success) {
                if (format === 'pdf' && data.pdf) {
                    downloadFile(data.pdf, data.filename || 'custom_report.pdf', 'application/pdf');
                    if (typeof toastr !== 'undefined') {
                        toastr.success('Custom report generated successfully');
                    }
                } else if (format === 'csv' && data.csv) {
                    downloadFile(data.csv, data.filename || 'custom_report.csv', 'text/csv');
                    if (typeof toastr !== 'undefined') {
                        toastr.success('Custom report generated successfully');
                    }
                }
            } else {
                if (typeof toastr !== 'undefined') {
                    toastr.error(data.message || 'Error generating report');
                } else {
                    alert(data.message || 'Error generating report');
                }
            }
        })
        .catch(error => {
            console.error('Error:', error);
            if (typeof toastr !== 'undefined') {
                toastr.error('An error occurred: ' + error.message);
            } else {
                alert('An error occurred: ' + error.message);
            }
        })
        .finally(() => {
            // ALWAYS reset button state - this runs whether success or error
            btn.disabled = false;
            btn.innerHTML = originalText;
        });
    }
}

function exportToPDF() {
    generateReport('monthly', 'pdf');
}

function exportToCSV() {
    generateReport('monthly', 'csv');
}

function downloadFile(content, filename, mimeType) {
    // Create a temporary link element
    const link = document.createElement('a');
    link.href = `data:${mimeType};base64,${content}`;
    link.download = filename;
    document.body.appendChild(link);
    link.click();
    
    // Clean up
    setTimeout(() => {
        document.body.removeChild(link);
    }, 100);
}

// ============================================
// Delete Account Function 
// ============================================
function deleteAccount() {
    const password = document.getElementById('deletePassword')?.value;
    
    if (!password) {
        toastr.error('Please enter your password to confirm account deletion');
        return;
    }
    
    // Second confirmation
    if (!confirm('⚠️ WARNING: This action is permanent and cannot be undone. All your data will be permanently deleted. Are you ABSOLUTELY sure?')) {
        return;
    }
    
    const formData = new URLSearchParams();
    formData.append('action', 'delete_account');
    formData.append('password', password);
    
    const deleteBtn = document.getElementById('confirmDeleteBtn');
    if (!deleteBtn) return;
    
    // Store original button state
    const originalText = deleteBtn.innerHTML;
    deleteBtn.disabled = true;
    deleteBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Deleting...';
    
    fetch(window.location.href, {
        method: 'POST',
        headers: { 
            'Content-Type': 'application/x-www-form-urlencoded',
            'X-Requested-With': 'XMLHttpRequest'
        },
        body: formData
    })
    .then(response => {
        if (!response.ok) {
            throw new Error('Network response was not ok');
        }
        return response.json();
    })
    .then(data => {
        if (data.success) {
            toastr.success(data.message || 'Account deleted successfully');
            // Redirect after successful deletion
            setTimeout(() => {
                window.location.href = data.redirect || '/expenseTracker/login.php';
            }, 2000);
        } else {
            toastr.error(data.message || 'Error deleting account. Please check your password.');
            // Reset button and clear password field
            deleteBtn.disabled = false;
            deleteBtn.innerHTML = originalText;
            document.getElementById('deletePassword').value = '';
        }
    })
    .catch(error => {
        console.error('Error:', error);
        toastr.error('An error occurred. Please try again.');
        // Reset button on error
        deleteBtn.disabled = false;
        deleteBtn.innerHTML = originalText;
    });
}

function refreshAIInsights() {
    const formData = new URLSearchParams();
    formData.append('action', 'generate_ai_insights');
    
    const refreshBtn = document.querySelector('.refresh-insights');
    if (refreshBtn) {
        const originalText = refreshBtn.innerHTML;
        refreshBtn.innerHTML = '<i class="fas fa-sync-alt fa-spin"></i> Refreshing...';
        refreshBtn.disabled = true;
        
        fetch(window.location.href, {
            method: 'POST',
            headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
            body: formData
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                toastr.success('AI insights refreshed successfully');
                setTimeout(() => location.reload(), 1000);
            } else {
                toastr.error('Failed to refresh insights');
            }
            refreshBtn.innerHTML = originalText;
            refreshBtn.disabled = false;
        })
        .catch(error => {
            console.error('Error:', error);
            toastr.error('An error occurred. Please try again.');
            refreshBtn.innerHTML = originalText;
            refreshBtn.disabled = false;
        });
    }
}

function handleInsightAction(title) {
    if (title.includes('Budget')) {
        showBudgetModal();
    } else if (title.includes('Add') || title.includes('expense')) {
        openExpenseModal();
    } else if (title.includes('Category')) {
        window.location.href = 'sme_dashboard.php?page=categories';
    } else {
        showBudgetModal();
    }
}

// ============================================
// Notification Functions
// ============================================
function toggleNotifications() {
    const panel = document.getElementById('notificationPanel');
    if (panel) panel.classList.toggle('show');
}

function markNotificationRead(id) {
    const formData = new URLSearchParams();
    formData.append('action', 'mark_notification_read');
    formData.append('notification_id', id);
    
    fetch(window.location.href, {
        method: 'POST',
        headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
        body: formData
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            location.reload();
        }
    })
    .catch(error => console.error('Error:', error));
}

function markAllNotificationsRead() {
    const formData = new URLSearchParams();
    formData.append('action', 'mark_all_notifications_read');
    
    fetch(window.location.href, {
        method: 'POST',
        headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
        body: formData
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            toastr.success(data.message || 'All notifications marked as read');
            location.reload();
        }
    })
    .catch(error => console.error('Error:', error));
}

// ============================================
// Profile Functions
// ============================================
function toggleProfileMenu() {
    const menu = document.getElementById('profileMenu');
    if (menu) menu.classList.toggle('show');
}

// ============================================
// Language Functions
// ============================================
function setLanguage(langCode) {
    const form = document.createElement('form');
    form.method = 'POST';
    form.action = window.location.pathname + window.location.search;
    
    const input = document.createElement('input');
    input.type = 'hidden';
    input.name = 'set_language';
    input.value = '1';
    form.appendChild(input);
    
    const input2 = document.createElement('input');
    input2.type = 'hidden';
    input2.name = 'language_code';
    input2.value = langCode;
    form.appendChild(input2);
    
    document.body.appendChild(form);
    form.submit();
}

function toggleLanguageDropdown() {
    const dropdown = document.getElementById('languageDropdown');
    if (dropdown) dropdown.classList.toggle('show');
}

// ============================================
// Search Functions
// ============================================
function searchExpenses() {
    const searchTerm = document.getElementById('searchExpense')?.value?.toLowerCase() || '';
    const rows = document.querySelectorAll('#expenseTable tr');
    
    rows.forEach(row => {
        const text = row.textContent.toLowerCase();
        row.style.display = text.includes(searchTerm) ? '' : 'none';
    });
}

// ============================================
// Auto Refresh Setup
// ============================================
let autoRefreshInterval = null;

function setupAutoRefresh() {
    if (window.location.search.includes('page=dashboard') || !window.location.search.includes('page=')) {
        autoRefreshInterval = setInterval(() => {
            if (!document.hidden) {
                refreshDashboardData();
            }
        }, 300000);
    }
}

function refreshDashboardData() {
    fetch(window.location.href + '?get_dashboard_data=1')
        .then(response => response.json())
        .then(data => {
            if (data && data.redirect) {
                window.location.href = data.redirect;
                return;
            }
            if (data) {
                updateDashboardStats(data);
            }
        })
        .catch(error => console.error('Error refreshing dashboard:', error));
}

function updateDashboardStats(data) {
    const elements = {
        totalExpensesDisplay: data.total_expenses,
        monthlyExpensesDisplay: data.monthly_expenses,
        dailyExpensesDisplay: data.daily_expenses,
        averageExpenseDisplay: data.average_expense,
        savingsRateDisplay: data.savings_rate,
        remainingDisplay: data.remaining
    };
    
    for (const [id, value] of Object.entries(elements)) {
        const element = document.getElementById(id);
        if (element && value !== undefined) {
            element.innerHTML = 'KES ' + formatNumber(value);
        }
    }
}

// ============================================
// Tooltip Initialization
// ============================================
function initTooltips() {
    const tooltips = document.querySelectorAll('[data-tooltip]');
    tooltips.forEach(el => {
        el.addEventListener('mouseenter', showTooltip);
        el.addEventListener('mouseleave', hideTooltip);
    });
}

function showTooltip(e) {
    const tooltipText = e.target.getAttribute('data-tooltip');
    if (!tooltipText) return;
    
    const tooltip = document.createElement('div');
    tooltip.className = 'custom-tooltip';
    tooltip.textContent = tooltipText;
    tooltip.style.cssText = `
        position: absolute;
        background: #1e293b;
        color: #fff;
        padding: 4px 8px;
        border-radius: 6px;
        font-size: 12px;
        z-index: 1000;
        white-space: nowrap;
        pointer-events: none;
    `;
    
    const rect = e.target.getBoundingClientRect();
    tooltip.style.top = rect.top - 30 + 'px';
    tooltip.style.left = rect.left + (rect.width / 2) - (tooltip.offsetWidth / 2) + 'px';
    
    document.body.appendChild(tooltip);
    e.target._tooltip = tooltip;
}

function hideTooltip(e) {
    if (e.target._tooltip) {
        e.target._tooltip.remove();
        delete e.target._tooltip;
    }
}

// ============================================
// Keyboard Shortcuts
// ============================================
function setupKeyboardShortcuts() {
    document.addEventListener('keydown', function(e) {
        if (e.ctrlKey && e.key === 'e') {
            e.preventDefault();
            openExpenseModal();
        }
        if (e.ctrlKey && e.key === 'b') {
            e.preventDefault();
            showBudgetModal();
        }
        if (e.key === 'Escape') {
            const modals = document.querySelectorAll('.modal.active');
            modals.forEach(modal => {
                modal.classList.remove('active');
            });
        }
    });
}

// ============================================
// Offline Detection
// ============================================
function initOfflineDetection() {
    window.addEventListener('online', function() {
        toastr.success('You are back online', 'Connection Restored');
    });
    
    window.addEventListener('offline', function() {
        toastr.warning('You are offline. Some features may not work', 'No Connection');
    });
}

// ============================================
// User Preferences
// ============================================
function loadUserPreferences() {
    const savedTheme = localStorage.getItem('expense_track_theme');
    if (savedTheme) {
        document.body.classList.toggle('dark-theme', savedTheme === 'dark');
    }
}

function saveUserPreference(key, value) {
    localStorage.setItem(`expense_track_${key}`, value);
}

function toggleTheme() {
    document.body.classList.toggle('dark-theme');
    saveUserPreference('theme', document.body.classList.contains('dark-theme') ? 'dark' : 'light');
}

// ============================================
// Logout Functions
// ============================================
function showLogoutModal(event) {
    if (event) event.preventDefault();
    
    const modal = document.getElementById('logoutModal');
    if (modal) {
        modal.classList.add('active');
    }
    
    const profileMenu = document.getElementById('profileMenu');
    if (profileMenu && profileMenu.classList.contains('show')) {
        profileMenu.classList.remove('show');
    }
    
    const langDropdown = document.getElementById('languageDropdown');
    if (langDropdown && langDropdown.classList.contains('show')) {
        langDropdown.classList.remove('show');
    }
}

function closeLogoutModal() {
    const modal = document.getElementById('logoutModal');
    if (modal) {
        modal.classList.remove('active');
    }
}

function performLogout() {
    window.location.href = '/expenseTracker/logout.php';
}

// ============================================
// Export for global access
// ============================================
window.openExpenseModal = openExpenseModal;
window.closeExpenseModal = closeExpenseModal;
window.submitExpense = submitExpense;
window.deleteExpense = deleteExpense;
window.showBudgetModal = showBudgetModal;
window.closeBudgetModal = closeBudgetModal;
window.updateBudget = updateBudget;
window.showMpesaSettingsModal = showMpesaSettingsModal;
window.closeMpesaSettingsModal = closeMpesaSettingsModal;
window.updateMpesaSettings = updateMpesaSettings;
window.updateMpesaSettingsFromModal = updateMpesaSettingsFromModal;
window.updateSettings = updateSettings;
window.addPaymentMethod = addPaymentMethod;
window.deletePaymentMethod = deletePaymentMethod;
window.syncTransactions = syncTransactions;
window.deleteAccount = deleteAccount;
window.submitComplaint = submitComplaint;
window.submitSupportTicket = submitSupportTicket;
window.sendAdminMessage = sendAdminMessage;
window.generateReport = generateReport;
window.generateCustomReport = generateCustomReport;
window.exportToPDF = exportToPDF;
window.exportToCSV = exportToCSV;
window.refreshAIInsights = refreshAIInsights;
window.handleInsightAction = handleInsightAction;
window.toggleNotifications = toggleNotifications;
window.markNotificationRead = markNotificationRead;
window.markAllNotificationsRead = markAllNotificationsRead;
window.toggleProfileMenu = toggleProfileMenu;
window.setLanguage = setLanguage;
window.toggleLanguageDropdown = toggleLanguageDropdown;
window.searchExpenses = searchExpenses;
window.showDeleteAccountModal = showDeleteAccountModal;
window.closeDeleteAccountModal = closeDeleteAccountModal;
window.toggleTheme = toggleTheme;
window.showLogoutModal = showLogoutModal;
window.closeLogoutModal = closeLogoutModal;
window.performLogout = performLogout;
window.validateExpense = validateExpense;
window.validateExpenseDate = validateExpenseDate;
window.validateCategory = validateCategory;
window.validateDescription = validateDescription;
window.validateAmount = validateAmount;
window.validateReceipt = validateReceipt;