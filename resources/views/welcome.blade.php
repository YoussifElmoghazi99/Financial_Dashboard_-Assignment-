<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Finance Dashboard - Laravel</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Segoe UI', 'Poppins', 'Arial', sans-serif;
            background: #0a0a0a;
            min-height: 100vh;
            color: #ffffff;
            display: flex;
            justify-content: center;
            align-items: center;
        }

        /* Navbar */
        .navbar {
            background: #0a0a0a;
            border-bottom: 1px solid rgba(255, 255, 255, 0.1);
            padding: 1.2rem 2rem;
            position: fixed;
            width: 100%;
            top: 0;
            z-index: 1000;
        }

        .nav-container {
            max-width: 1400px;
            margin: 0 auto;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .logo {
            font-size: 1.5rem;
            font-weight: 700;
            color: #ffffff;
            text-decoration: none;
        }

        .logo span {
            color: #e53e3e;
        }

        .nav-links {
            display: flex;
            gap: 20px;
            align-items: center;
        }

        .user-info {
            display: flex;
            align-items: center;
            gap: 15px;
            background: rgba(255, 255, 255, 0.05);
            padding: 8px 16px;
            border-radius: 30px;
        }

        .user-name {
            font-weight: 500;
            font-size: 0.9rem;
        }

        .user-role {
            background: #e53e3e;
            color: #ffffff;
            padding: 4px 12px;
            border-radius: 20px;
            font-weight: 600;
            font-size: 0.7rem;
        }

        .logout-btn {
            background: none;
            border: 1px solid #e53e3e;
            color: #e53e3e;
            padding: 6px 16px;
            border-radius: 8px;
            cursor: pointer;
            font-weight: 500;
            transition: all 0.3s;
        }

        .logout-btn:hover {
            background: #e53e3e;
            color: #ffffff;
        }

        /* Main Container */
        .container {
            max-width: 1400px;
            margin: 0 auto;
            padding: 80px 2rem 2rem;
            width: 100%;
        }

        /* Forms - Login Box */
        .form-container {
            max-width: 480px;
            margin: 60px auto;
            background: #0a0a0a;
            border-radius: 24px;
            padding: 2.5rem;
            box-shadow: 0 8px 32px rgba(255, 255, 255, 0.08);
            border: 1px solid rgba(255, 255, 255, 0.1);
        }

        .form-title {
            text-align: center;
            margin-bottom: 2rem;
            font-size: 1.8rem;
            font-weight: 600;
            color: #ffffff;
        }

        .form-group {
            margin-bottom: 1.5rem;
        }

        label {
            display: block;
            margin-bottom: 0.5rem;
            font-weight: 400;
            font-size: 0.85rem;
            color: #aaaaaa;
        }

        input, select, textarea {
            width: 100%;
            padding: 12px 16px;
            background: rgba(255, 255, 255, 0.05);
            border: 1px solid rgba(255, 255, 255, 0.15);
            border-radius: 30px;
            color: #ffffff;
            font-size: 0.9rem;
            transition: all 0.3s;
        }

        input:focus, select:focus, textarea:focus {
            outline: none;
            border-color: #e53e3e;
            box-shadow: 0 4px 12px rgba(229, 62, 62, 0.3);
            background: rgba(255, 255, 255, 0.08);
        }

        button {
            background: #e53e3e;
            color: #ffffff;
            border: none;
            padding: 12px 24px;
            border-radius: 30px;
            font-size: 0.9rem;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s;
            width: 100%;
        }

        button:hover {
            background: #c53030;
            transform: translateY(-1px);
        }

        button:disabled {
            opacity: 0.6;
            cursor: not-allowed;
        }

        .toggle-form {
            text-align: center;
            margin-top: 1.5rem;
            color: #aaaaaa;
            font-size: 0.85rem;
        }

        .toggle-form a {
            color: #e53e3e;
            text-decoration: none;
            font-weight: 500;
            cursor: pointer;
        }

        .forgot-password {
            text-align: right;
            margin-top: 0.5rem;
        }

        .forgot-password a {
            color: #aaaaaa;
            text-decoration: none;
            font-size: 0.75rem;
        }

        .error-message {
            background: rgba(229, 62, 62, 0.15);
            border: 1px solid #e53e3e;
            padding: 10px;
            border-radius: 12px;
            margin-bottom: 1rem;
            color: #e53e3e;
            font-size: 0.8rem;
        }

        .success-message {
            background: rgba(72, 187, 120, 0.15);
            border: 1px solid #48bb78;
            padding: 10px;
            border-radius: 12px;
            margin-bottom: 1rem;
            color: #48bb78;
            font-size: 0.8rem;
        }

        /* Dashboard */
        .dashboard {
            display: none;
        }

        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }

        .stat-card {
            background: #0a0a0a;
            border-radius: 20px;
            padding: 1.5rem;
            border: 1px solid rgba(255, 255, 255, 0.1);
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.3);
        }

        .stat-title {
            font-weight: 400;
            font-size: 0.8rem;
            margin-bottom: 8px;
            color: #aaaaaa;
        }

        .stat-value {
            font-size: 2rem;
            font-weight: 700;
            color: #ffffff;
        }

        /* Table */
        .table-container {
            background: #0a0a0a;
            border-radius: 20px;
            padding: 1.5rem;
            border: 1px solid rgba(255, 255, 255, 0.1);
            overflow-x: auto;
        }

        .table-container h3 {
            margin-bottom: 1.5rem;
            font-size: 1.2rem;
            font-weight: 600;
            color: #ffffff;
        }

        table {
            width: 100%;
            border-collapse: collapse;
        }

        th, td {
            padding: 12px;
            text-align: left;
            border-bottom: 1px solid rgba(255, 255, 255, 0.1);
        }

        th {
            font-weight: 600;
            font-size: 0.85rem;
            color: #aaaaaa;
        }

        td {
            font-weight: 400;
            font-size: 0.85rem;
        }

        .action-buttons {
            display: flex;
            gap: 10px;
        }

        .edit-btn, .delete-btn {
            padding: 4px 12px;
            font-size: 0.7rem;
            width: auto;
            border-radius: 20px;
        }

        .edit-btn {
            background: #3182ce;
        }

        .delete-btn {
            background: #e53e3e;
        }

        .add-btn {
            width: auto;
            margin-bottom: 20px;
            display: inline-block;
            padding: 10px 20px;
            font-size: 0.85rem;
            border-radius: 30px;
        }

        .filters {
            display: flex;
            gap: 12px;
            margin-bottom: 20px;
            flex-wrap: wrap;
        }

        .filters input, .filters select {
            width: auto;
            min-width: 140px;
        }

        /* Modal */
        .modal {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0, 0, 0, 0.8);
            z-index: 2000;
            justify-content: center;
            align-items: center;
        }

        .modal-content {
            background: #0a0a0a;
            border-radius: 24px;
            padding: 2rem;
            max-width: 500px;
            width: 90%;
            border: 1px solid rgba(255, 255, 255, 0.1);
            box-shadow: 0 8px 32px rgba(0, 0, 0, 0.5);
        }

        .modal-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 1.5rem;
        }

        .modal-header h3 {
            font-size: 1.3rem;
            font-weight: 600;
        }

        .close-modal {
            cursor: pointer;
            font-size: 1.5rem;
            color: #aaaaaa;
        }

        /* Loading */
        .loading {
            text-align: center;
            padding: 20px;
            color: #aaaaaa;
        }
    </style>
</head>
<body>

<nav class="navbar" id="navbar" style="display: none;">
    <div class="nav-container">
        <a href="#" class="logo">FINANCE<span>DASH</span></a>
        <div class="nav-links">
            <div class="user-info" id="userInfo">
                <span class="user-name" id="userName"></span>
                <span class="user-role" id="userRole"></span>
                <button class="logout-btn" onclick="logout()">LOGOUT</button>
            </div>
        </div>
    </div>
</nav>

<div class="container">
    <!-- Login/Register Form -->
    <div id="authContainer">
        <div class="form-container">
            <h2 class="form-title" id="formTitle">LOGIN</h2>
            <div id="message"></div>
            
            <div id="loginForm">
                <div class="form-group">
                    <label>EMAIL</label>
                    <input type="email" id="email" placeholder="admin@example.com">
                </div>
                <div class="form-group">
                    <label>PASSWORD</label>
                    <input type="password" id="password" placeholder="********">
                </div>
                <button onclick="login()">LOGIN</button>
                <div class="forgot-password">
                    <a href="#">Forgot password?</a>
                </div>
                <div class="toggle-form">
                    Don't have an account? <a onclick="showRegister()">CREATE ACCOUNT</a>
                </div>
            </div>

            <div id="registerForm" style="display: none;">
                <div class="form-group">
                    <label>NAME</label>
                    <input type="text" id="regName" placeholder="John Doe">
                </div>
                <div class="form-group">
                    <label>EMAIL</label>
                    <input type="email" id="regEmail" placeholder="john@example.com">
                </div>
                <div class="form-group">
                    <label>PASSWORD</label>
                    <input type="password" id="regPassword" placeholder="********">
                </div>
                <div class="form-group">
                    <label>CONFIRM PASSWORD</label>
                    <input type="password" id="regPasswordConfirmation" placeholder="********">
                </div>
                <button onclick="register()">REGISTER</button>
                <div class="toggle-form">
                    Already have an account? <a onclick="showLogin()">LOGIN</a>
                </div>
            </div>
        </div>
    </div>

    <!-- Dashboard -->
    <div id="dashboard" class="dashboard">
        <div class="stats-grid">
            <div class="stat-card">
                <div class="stat-title">💰 TOTAL INCOME</div>
                <div class="stat-value" id="totalIncome">0 EGP</div>
            </div>
            <div class="stat-card">
                <div class="stat-title">💸 TOTAL EXPENSE</div>
                <div class="stat-value" id="totalExpense">0 EGP</div>
            </div>
            <div class="stat-card">
                <div class="stat-title">📊 NET BALANCE</div>
                <div class="stat-value" id="netBalance">0 EGP</div>
            </div>
        </div>

        <div class="table-container">
            <h3>📋 FINANCIAL TRANSACTIONS</h3>
            
            <button class="add-btn" id="addRecordBtn" onclick="showAddModal()" style="display: none;">+ ADD TRANSACTION</button>
            
            <div class="filters">
                <input type="text" id="searchFilter" placeholder="SEARCH..." onkeyup="loadRecords()">
                <select id="typeFilter" onchange="loadRecords()">
                    <option value="">ALL</option>
                    <option value="income">INCOME</option>
                    <option value="expense">EXPENSE</option>
                </select>
                <input type="date" id="startDate" onchange="loadRecords()" placeholder="START DATE">
                <input type="date" id="endDate" onchange="loadRecords()" placeholder="END DATE">
            </div>

            <div id="recordsLoading" class="loading">LOADING...</div>
            <div id="recordsContent" style="display: none;">
                <table>
                    <thead>
                        <tr><th>DATE</th><th>CATEGORY</th><th>TYPE</th><th>AMOUNT</th><th>ACTIONS</th></tr>
                    </thead>
                    <tbody id="recordsTable"></tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<!-- Modal -->
<div id="recordModal" class="modal">
    <div class="modal-content">
        <div class="modal-header">
            <h3 id="modalTitle">ADD TRANSACTION</h3>
            <span class="close-modal" onclick="closeModal()">&times;</span>
        </div>
        <div id="modalMessage"></div>
        <form id="recordForm">
            <div class="form-group">
                <label>AMOUNT</label>
                <input type="number" id="recordAmount" step="0.01" required>
            </div>
            <div class="form-group">
                <label>TYPE</label>
                <select id="recordType">
                    <option value="income">INCOME</option>
                    <option value="expense">EXPENSE</option>
                </select>
            </div>
            <div class="form-group">
                <label>CATEGORY</label>
                <input type="text" id="recordCategory" required>
            </div>
            <div class="form-group">
                <label>DATE</label>
                <input type="date" id="recordDate" required>
            </div>
            <div class="form-group">
                <label>DESCRIPTION</label>
                <textarea id="recordDescription" rows="3"></textarea>
            </div>
            <button type="button" id="modalSubmitBtn" onclick="saveRecord()">SAVE</button>
        </form>
    </div>
</div>

<script>
    let token = null;
    let currentUser = null;
    let editRecordId = null;

    const API_BASE = '/api';

    function showMessage(elementId, text, type) {
        const div = document.getElementById(elementId);
        div.innerHTML = `<div class="${type}-message">${text}</div>`;
        setTimeout(() => div.innerHTML = '', 3000);
    }

    // Auth
    async function login() {
        const email = document.getElementById('email').value;
        const password = document.getElementById('password').value;

        try {
            const res = await fetch(`${API_BASE}/login`, {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ email, password })
            });
            const data = await res.json();
            if (res.ok) {
                token = data.token;
                currentUser = data.user;
                localStorage.setItem('token', token);
                localStorage.setItem('user', JSON.stringify(currentUser));
                showDashboard();
            } else {
                showMessage('message', data.message || 'Invalid credentials', 'error');
            }
        } catch (err) {
            showMessage('message', 'Connection error', 'error');
        }
    }

    async function register() {
        const name = document.getElementById('regName').value;
        const email = document.getElementById('regEmail').value;
        const password = document.getElementById('regPassword').value;
        const password_confirmation = document.getElementById('regPasswordConfirmation').value;

        try {
            const res = await fetch(`${API_BASE}/register`, {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ name, email, password, password_confirmation })
            });
            const data = await res.json();
            if (res.ok) {
                showMessage('message', 'Registration successful! Please login.', 'success');
                showLogin();
            } else {
                const msg = data.errors ? Object.values(data.errors).flat()[0] : data.message;
                showMessage('message', msg, 'error');
            }
        } catch (err) {
            showMessage('message', 'Connection error', 'error');
        }
    }

    function logout() {
        if (token) {
            fetch(`${API_BASE}/logout`, {
                method: 'POST',
                headers: { 'Authorization': `Bearer ${token}` }
            }).catch(() => {});
        }
        localStorage.removeItem('token');
        localStorage.removeItem('user');
        token = null;
        currentUser = null;
        showAuth();
    }

    // UI
    function showAuth() {
        document.getElementById('authContainer').style.display = 'block';
        document.getElementById('dashboard').style.display = 'none';
        document.getElementById('navbar').style.display = 'none';
    }

    function showDashboard() {
        document.getElementById('authContainer').style.display = 'none';
        document.getElementById('dashboard').style.display = 'block';
        document.getElementById('navbar').style.display = 'block';
        
        document.getElementById('userName').innerText = currentUser.name;
        document.getElementById('userRole').innerText = currentUser.role.toUpperCase();
        
        if (currentUser.role === 'viewer') {
            document.getElementById('addRecordBtn').style.display = 'none';
        } else {
            document.getElementById('addRecordBtn').style.display = 'inline-block';
        }
        
        loadDashboard();
        loadRecords();
    }

    function showRegister() {
        document.getElementById('loginForm').style.display = 'none';
        document.getElementById('registerForm').style.display = 'block';
        document.getElementById('formTitle').innerText = 'REGISTER';
    }

    function showLogin() {
        document.getElementById('loginForm').style.display = 'block';
        document.getElementById('registerForm').style.display = 'none';
        document.getElementById('formTitle').innerText = 'LOGIN';
    }

    // Dashboard
    async function loadDashboard() {
        try {
            const res = await fetch(`${API_BASE}/dashboard/summary`, {
                headers: { 'Authorization': `Bearer ${token}` }
            });
            const data = await res.json();
            document.getElementById('totalIncome').innerHTML = `${data.total_income || 0} EGP`;
            document.getElementById('totalExpense').innerHTML = `${data.total_expense || 0} EGP`;
            document.getElementById('netBalance').innerHTML = `${data.net_balance || 0} EGP`;
        } catch (err) {
            console.error(err);
        }
    }

    // Records
    async function loadRecords() {
        document.getElementById('recordsLoading').style.display = 'block';
        document.getElementById('recordsContent').style.display = 'none';
        
        const search = document.getElementById('searchFilter').value;
        const type = document.getElementById('typeFilter').value;
        const startDate = document.getElementById('startDate').value;
        const endDate = document.getElementById('endDate').value;
        
        let url = `${API_BASE}/financial-records?`;
        if (search) url += `search=${search}&`;
        if (type) url += `type=${type}&`;
        if (startDate) url += `start_date=${startDate}&`;
        if (endDate) url += `end_date=${endDate}&`;
        
        try {
            const res = await fetch(url, {
                headers: { 'Authorization': `Bearer ${token}` }
            });
            const data = await res.json();
            const records = data.data || data;
            
            let html = '';
            for (let record of records) {
                html += `<tr>
                    <td>${record.date}</td>
                    <td>${record.category}</td>
                    <td>${record.type === 'income' ? '💰 INCOME' : '💸 EXPENSE'}</td>
                    <td>${record.amount} EGP</td>
                    <td class="action-buttons">`;
                
                if (currentUser.role !== 'viewer') {
                    html += `<button class="edit-btn" onclick="editRecord(${record.id})">EDIT</button>`;
                }
                if (currentUser.role === 'admin') {
                    html += `<button class="delete-btn" onclick="deleteRecord(${record.id})">DELETE</button>`;
                }
                
                html += `</td></tr>`;
            }
            
            document.getElementById('recordsTable').innerHTML = html || '<tr><td colspan="5">No records found</td></tr>';
            document.getElementById('recordsLoading').style.display = 'none';
            document.getElementById('recordsContent').style.display = 'block';
        } catch (err) {
            document.getElementById('recordsLoading').innerHTML = 'Error loading records';
        }
    }

    // Modal
    function showAddModal() {
        editRecordId = null;
        document.getElementById('modalTitle').innerText = 'ADD TRANSACTION';
        document.getElementById('recordAmount').value = '';
        document.getElementById('recordType').value = 'income';
        document.getElementById('recordCategory').value = '';
        document.getElementById('recordDate').value = new Date().toISOString().split('T')[0];
        document.getElementById('recordDescription').value = '';
        document.getElementById('recordModal').style.display = 'flex';
    }

    function editRecord(id) {
        editRecordId = id;
        document.getElementById('modalTitle').innerText = 'EDIT TRANSACTION';
        
        fetch(`${API_BASE}/financial-records`, {
            headers: { 'Authorization': `Bearer ${token}` }
        })
        .then(res => res.json())
        .then(data => {
            const records = data.data || data;
            const record = records.find(r => r.id === id);
            if (record) {
                document.getElementById('recordAmount').value = record.amount;
                document.getElementById('recordType').value = record.type;
                document.getElementById('recordCategory').value = record.category;
                document.getElementById('recordDate').value = record.date;
                document.getElementById('recordDescription').value = record.description || '';
                document.getElementById('recordModal').style.display = 'flex';
            }
        });
    }

    async function saveRecord() {
        const amount = document.getElementById('recordAmount').value;
        const type = document.getElementById('recordType').value;
        const category = document.getElementById('recordCategory').value;
        const date = document.getElementById('recordDate').value;
        const description = document.getElementById('recordDescription').value;
        
        const url = editRecordId ? `${API_BASE}/financial-records/${editRecordId}` : `${API_BASE}/financial-records`;
        const method = editRecordId ? 'PUT' : 'POST';
        
        try {
            const res = await fetch(url, {
                method: method,
                headers: {
                    'Content-Type': 'application/json',
                    'Authorization': `Bearer ${token}`
                },
                body: JSON.stringify({ amount, type, category, date, description })
            });
            
            if (res.ok) {
                closeModal();
                loadRecords();
                loadDashboard();
                showMessage('modalMessage', 'Saved successfully!', 'success');
            } else {
                const data = await res.json();
                showMessage('modalMessage', data.message || 'Error occurred', 'error');
            }
        } catch (err) {
            showMessage('modalMessage', 'Connection error', 'error');
        }
    }

    async function deleteRecord(id) {
        if (confirm('Are you sure you want to delete?')) {
            try {
                const res = await fetch(`${API_BASE}/financial-records/${id}`, {
                    method: 'DELETE',
                    headers: { 'Authorization': `Bearer ${token}` }
                });
                if (res.ok) {
                    loadRecords();
                    loadDashboard();
                }
            } catch (err) {
                alert('Error deleting record');
            }
        }
    }

    function closeModal() {
        document.getElementById('recordModal').style.display = 'none';
        editRecordId = null;
    }

    // Check existing session
    const savedToken = localStorage.getItem('token');
    const savedUser = localStorage.getItem('user');
    if (savedToken && savedUser) {
        token = savedToken;
        currentUser = JSON.parse(savedUser);
        showDashboard();
    } else {
        showAuth();
    }

    window.onclick = function(event) {
        const modal = document.getElementById('recordModal');
        if (event.target === modal) closeModal();
    }
</script>

</body>
</html>