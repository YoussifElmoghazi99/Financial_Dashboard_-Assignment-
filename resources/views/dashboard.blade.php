<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Dashboard — FinanceDash</title>
    <link rel="stylesheet" href="{{ asset('css/app.css') }}">
</head>
<body class="dash-body">

<!-- ═══════════════════════════════════════════
     SIDEBAR
     ═══════════════════════════════════════════ -->
<aside class="sidebar" id="sidebar">

    <!-- Logo -->
    <div class="sidebar-logo">
        <div class="logo-text">FINANCE<span>DASH</span></div>
        <div class="logo-sub">Management System</div>
    </div>

    <!-- User info -->
    <div class="sidebar-user">
        <div class="sidebar-avatar" id="sidebarInitials">U</div>
        <div class="sidebar-user-info">
            <div class="sidebar-user-name" id="sidebarName">—</div>
            <div class="sidebar-user-role" id="sidebarRole">—</div>
        </div>
    </div>

    <!-- Navigation -->
    <nav class="sidebar-nav">
        <div class="nav-section-label">Main</div>

        <div class="nav-item active" id="nav-records"
             onclick="setNav('records'); loadRecords();">
            <span class="nav-icon">📊</span>
            Dashboard
        </div>

        {{-- Admin-only nav item --}}
        <div class="nav-item" id="usersNavItem" style="display:none"
             onclick="setNav('users'); loadUsers();">
            <span class="nav-icon">👥</span>
            All Users
        </div>

    </nav>

    <!-- Logout -->
    <div class="sidebar-footer">
        <button class="btn-logout" onclick="logout()">
            <span>🚪</span> Logout
        </button>
    </div>

</aside>


<!-- ═══════════════════════════════════════════
     MAIN CONTENT
     ═══════════════════════════════════════════ -->
<div class="main-wrap">

    <!-- Topbar -->
    <header class="topbar">
        <div style="display:flex;align-items:center;gap:.75rem;">
            <!-- mobile hamburger -->
            <button onclick="toggleSidebar()"
                    style="display:none;background:none;color:var(--text-muted);font-size:1.3rem;"
                    id="hamburger">☰</button>
            <span class="topbar-title" id="topbarTitle">Dashboard</span>
        </div>

        <div class="topbar-actions">
            {{-- Add Record — admin only, shown by JS --}}
            <button id="addRecordBtn" class="btn-add" onclick="showAddModal()" style="display:none">
                + Add Record
            </button>

            {{-- Add User — shows only on users view, controlled in JS --}}
            <button id="addUserBtn" class="btn-add" onclick="openAddUserModal()" style="display:none">
                + Add User
            </button>
        </div>
    </header>


    <!-- Page content -->
    <main class="page-content">

        <!-- Loading spinner -->
        <div id="pageSpinner" style="display:none;align-items:center;justify-content:center;padding:4rem;">
            <div class="spinner"></div>
        </div>


        <!-- ── SUMMARY CARDS ──────────────────────────── -->
        <div class="stats-grid">
            <div class="stat-card income">
                <div class="stat-icon">💰</div>
                <div class="stat-label">Total Income</div>
                <div class="stat-value" id="totalIncome">—</div>
            </div>
            <div class="stat-card expense">
                <div class="stat-icon">💸</div>
                <div class="stat-label">Total Expense</div>
                <div class="stat-value" id="totalExpense">—</div>
            </div>
            <div class="stat-card balance">
                <div class="stat-icon">📈</div>
                <div class="stat-label">Net Balance</div>
                <div class="stat-value" id="netBalance">—</div>
            </div>
        </div>


        <!-- ── ANALYST INSIGHTS ───────────────────────── -->
        <div id="insightsSection" class="section-card" style="display:none">
            <div class="section-header">
                <h2 class="section-title">📂 Category Breakdown</h2>
            </div>
            <div class="section-body">
                <div class="category-grid" id="categoriesListAnalyst">
                    <p style="color:var(--text-dim);font-size:.875rem;">Loading…</p>
                </div>
            </div>
        </div>


        <!-- ── ADMIN INSIGHTS ─────────────────────────── -->
        <div id="adminInsightsSection" class="section-card" style="display:none">
            <div class="section-header">
                <h2 class="section-title">📂 Category Breakdown</h2>
            </div>
            <div class="section-body">
                <div class="category-grid" id="categoriesListAdmin">
                    <p style="color:var(--text-dim);font-size:.875rem;">Loading…</p>
                </div>
            </div>
        </div>


        <!-- ── RECORDS / USERS TABLE ──────────────────── -->
        <div class="section-card">
            <div class="section-header">
                <h2 class="section-title">📋 Transactions</h2>

                <!-- Filters (shown in records view) -->
                <div class="filters" id="filterBar">
                    <input type="text"
                           id="searchFilter"
                           class="filter-input"
                           placeholder="Search category…"
                           onkeyup="loadRecords()">

                    <select id="typeFilter" class="filter-input" onchange="loadRecords()">
                        <option value="">All Types</option>
                        <option value="income">Income</option>
                        <option value="expense">Expense</option>
                    </select>

                    <input type="date" id="startDate" class="filter-input" onchange="loadRecords()">
                    <input type="date" id="endDate"   class="filter-input" onchange="loadRecords()">
                </div>
            </div>

            <div id="recordsContent">
                <div class="table-wrap">
                    <table>
                        <thead id="tableHead">
                            <tr>
                                <th>Date</th>
                                <th>Category</th>
                                <th>Type</th>
                                <th>Amount</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody id="recordsTableBody"></tbody>
                    </table>
                </div>
            </div>
        </div>

    </main>
</div><!-- /main-wrap -->


<!-- ═══════════════════════════════════════════
     RECORD MODAL
     ═══════════════════════════════════════════ -->
<div class="modal-overlay" id="recordModal">
    <div class="modal">
        <div class="modal-header">
            <span class="modal-title" id="recordModalTitle">Add Transaction</span>
            <button class="modal-close" onclick="closeRecordModal()">×</button>
        </div>
        <div class="modal-body">
            <div class="form-group">
                <label>Amount <span style="color:var(--red)">*</span></label>
                <input type="number" id="recordAmount" class="form-control"
                       placeholder="0.00" step="0.01" min="0.01">
            </div>
            <div class="form-group">
                <label>Type <span style="color:var(--red)">*</span></label>
                <select id="recordType" class="form-control">
                    <option value="income">Income</option>
                    <option value="expense">Expense</option>
                </select>
            </div>
            <div class="form-group">
                <label>Category <span style="color:var(--red)">*</span></label>
                <input type="text" id="recordCategory" class="form-control"
                       placeholder="e.g. Salary, Food…">
            </div>
            <div class="form-group">
                <label>Date <span style="color:var(--red)">*</span></label>
                <input type="date" id="recordDate" class="form-control">
            </div>
            <div class="form-group">
                <label>Description</label>
                <textarea id="recordDescription" class="form-control"
                          rows="3" placeholder="Optional note…"
                          style="border-radius:8px;resize:vertical;"></textarea>
            </div>
        </div>
        <div class="modal-footer">
            <button class="btn-secondary" onclick="closeRecordModal()">Cancel</button>
            <button class="btn-primary" onclick="saveRecord()">Save</button>
        </div>
    </div>
</div>


<!-- ═══════════════════════════════════════════
     USER MODAL  (Admin only)
     ═══════════════════════════════════════════ -->
<div class="modal-overlay" id="userModal">
    <div class="modal">
        <div class="modal-header">
            <span class="modal-title" id="userModalTitle">Add User</span>
            <button class="modal-close" onclick="closeUserModal()">×</button>
        </div>
        <div class="modal-body">

            <div class="form-group">
                <label for="userName">Name <span style="color:var(--red)">*</span></label>
                <input type="text" id="userName" class="form-control"
                       placeholder="Full name" autocomplete="off">
            </div>

            <div class="form-group">
                <label for="userEmail">Email <span style="color:var(--red)">*</span></label>
                <input type="email" id="userEmail" class="form-control"
                       placeholder="email@example.com" autocomplete="off">
            </div>

            {{-- Password group — shown for both add (required) and edit (optional) --}}
            <div class="form-group" id="userPasswordGroup">
                <label for="userPassword">
                    Password
                    <span id="userPasswordHint"
                          style="font-size:.7rem;color:var(--text-dim);font-weight:400;
                                 text-transform:none;letter-spacing:0;margin-left:.3rem;">
                        (required)
                    </span>
                </label>
                <input type="password" id="userPassword" class="form-control"
                       placeholder="••••••••  (required)" autocomplete="new-password">
            </div>

            <div class="form-group">
                <label for="userRole">Role <span style="color:var(--red)">*</span></label>
                <select id="userRole" class="form-control">
                    <option value="viewer">Viewer</option>
                    <option value="analyst">Analyst</option>
                    <option value="admin">Admin</option>
                </select>
            </div>

            <div class="form-group">
                <label for="userActive">Status</label>
                <select id="userActive" class="form-control">
                    <option value="1">✅ Active</option>
                    <option value="0">🚫 Blocked</option>
                </select>
            </div>

        </div>
        <div class="modal-footer">
            <button class="btn-secondary" onclick="closeUserModal()">Cancel</button>
            <button class="btn-primary" onclick="saveUser()">Save</button>
        </div>
    </div>
</div>


<!-- Toast -->
<div id="toastContainer"></div>

<!-- Dashboard JS -->
<script src="{{ asset('js/dashboard.js') }}"></script>

<script>
    // Show "Add User" button only when in users view
    const _origSetNav = window.setNav;
    window.setNav = function(view) {
        _origSetNav(view);
        const addRecord = document.getElementById('addRecordBtn');
        const addUser   = document.getElementById('addUserBtn');
        const filterBar = document.getElementById('filterBar');
        const sectionTitle = document.querySelector('.section-title');

        if (view === 'users') {
            if (addRecord) addRecord.style.display = 'none';
            if (addUser && (JSON.parse(localStorage.getItem('user'))?.role === 'admin')) {
                addUser.style.display = '';
            }
            if (filterBar) filterBar.style.display = 'none';
            if (sectionTitle) sectionTitle.textContent = '👥 Users';
        } else {
            const user = JSON.parse(localStorage.getItem('user'));
            if (addRecord && user?.role === 'admin') addRecord.style.display = '';
            if (addUser) addUser.style.display = 'none';
            if (filterBar) filterBar.style.display = '';
            if (sectionTitle) sectionTitle.textContent = '📋 Transactions';
        }
    };

    // mobile hamburger visibility
    if (window.innerWidth <= 768) {
        document.getElementById('hamburger').style.display = 'block';
    }
</script>

</body>
</html>
