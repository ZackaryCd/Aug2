<?php
session_start();
if (!isset($_SESSION['user_id']) || !in_array($_SESSION['role'], ['admin', 'super_admin'])) {
    header("Location: ../login.php");
    exit();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Activity Logs | EuFile Admin</title>
    <link href="../styles.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800;900&display=swap" rel="stylesheet">
    <script src="https://unpkg.com/lucide@latest"></script>
    <style>
        body { font-family: 'Inter', sans-serif; letter-spacing: -0.01em; }
        ::-webkit-scrollbar { width: 6px; }
        ::-webkit-scrollbar-track { background: transparent; }
        ::-webkit-scrollbar-thumb { background: #e2e8f0; border-radius: 10px; }
        #sidebar { transition: transform 0.3s ease-in-out; }
        @media (max-width: 1024px) {
            #sidebar { transform: translateX(-100%); }
            #sidebar.open { transform: translateX(0); }
        }
        .no-scrollbar::-webkit-scrollbar { display: none; }
        @media print {
            #sidebar, header, .no-print { display: none !important; }
            main { padding: 0 !important; overflow: visible !important; }
            .print-card { border: 1px solid #e2e8f0 !important; box-shadow: none !important; }
        }
    </style>
</head>
<body class="bg-slate-50 text-slate-900 flex h-screen overflow-hidden font-sans">

    <div id="overlay" onclick="toggleSidebar()" class="fixed inset-0 bg-black/50 z-40 hidden lg:hidden"></div>

    <aside id="sidebar" class="fixed lg:static w-72 bg-[#00001e] text-white flex flex-col h-full z-50 shrink-0 overflow-y-auto border-r border-white/5">
        <div class="p-8 flex items-center justify-between">
            <div class="flex items-center gap-3">
                <div class="w-10 h-10 bg-transparent flex items-center justify-center">
                    <img src="../EUGRACE_LOGO-removebg-preview.png" alt="EuFile Logo" class="w-full h-full object-contain mix-blend-screen">
                </div>
                <div class="flex flex-col">
                    <span class="font-black text-xl tracking-tight text-white uppercase leading-none">EuFile</span>
                    <span class="text-[9px] font-bold text-slate-500 uppercase tracking-[1px] mt-1">Admin Panel</span>
                </div>
            </div>
            <button onclick="toggleSidebar()" class="lg:hidden text-slate-400 p-1 hover:text-white"><i data-lucide="x" class="w-6 h-6"></i></button>
        </div>

        <nav class="flex-1 px-4 space-y-8 pt-4">
            <!-- Workspace Section -->
            <div>
                <p class="px-4 text-[11px] font-bold text-slate-600 uppercase tracking-[2px] mb-4">Workspace</p>
                <div class="space-y-1">
                    <a href="Admin_Dashboard.php" class="flex items-center gap-3 px-4 py-3 text-slate-400 hover:bg-slate-800 hover:text-white rounded-xl transition-all group">
                        <i data-lucide="layout-dashboard" class="w-5 h-5 group-hover:text-[#03acfa]"></i>
                        <span class="font-semibold text-sm">Dashboard</span>
                    </a>
                    <a href="Admin_Requests.php" class="flex items-center justify-between px-4 py-3 text-slate-400 hover:bg-slate-800 hover:text-white rounded-xl transition-all group">
                        <div class="flex items-center gap-3">
                            <i data-lucide="bell" class="w-5 h-5 group-hover:text-[#03acfa]"></i>
                            <span class="font-semibold text-sm">Access Requests</span>
                        </div>
                        <span id="badge-requests" class="nav-badge hidden">0</span>
                    </a>
                    <a href="Admin_Cabinet.php" class="flex items-center gap-3 px-4 py-3 text-slate-400 hover:bg-slate-800 hover:text-white rounded-xl transition-all group">
                        <i data-lucide="hard-drive" class="w-5 h-5 group-hover:text-[#03acfa]"></i>
                        <span class="font-semibold text-sm">E-Cabinet</span>
                    </a>
                </div>
            </div>

            <!-- Records & Analytics Section -->
            <div>
                <p class="px-4 text-[11px] font-bold text-slate-600 uppercase tracking-[2px] mb-4">Records & Analytics</p>
                <div class="space-y-1">
                    <a href="Admin_Reports.php" class="flex items-center gap-3 px-4 py-3 text-slate-400 hover:bg-slate-800 hover:text-white rounded-xl transition-all group">
                        <i data-lucide="bar-chart-3" class="w-5 h-5 group-hover:text-[#03acfa]"></i>
                        <span class="font-semibold text-sm">Reports</span>
                    </a>
                    <a href="Admin_Logs.php" class="flex items-center gap-3 px-4 py-3 bg-[#03acfa] text-white rounded-xl shadow-md shadow-[#03acfa]/20 transition-all group">
                        <i data-lucide="scroll-text" class="w-5 h-5"></i>
                        <span class="font-semibold text-sm">Activity Logs</span>
                    </a>
                    <a href="Admin_Archive.php" class="flex items-center gap-3 px-4 py-3 text-slate-400 hover:bg-slate-800 hover:text-white rounded-xl transition-all group">
                        <i data-lucide="archive" class="w-5 h-5 group-hover:text-[#03acfa]"></i>
                        <span class="font-semibold text-sm">Archives</span>
                    </a>
                    <a href="Admin_Trash.php" class="flex items-center gap-3 px-4 py-3 text-slate-400 hover:bg-slate-800 hover:text-white rounded-xl transition-all group">
                        <i data-lucide="trash-2" class="w-5 h-5 group-hover:text-[#03acfa]"></i>
                        <span class="font-semibold text-sm">Trash Bin</span>
                    </a>
                </div>
            </div>

            <!-- Account Section -->
            <div>
                <p class="px-4 text-[11px] font-bold text-slate-600 uppercase tracking-[2px] mb-4">Account</p>
                <div class="space-y-1">
                    <a href="Admin_Profile.php" class="flex items-center gap-3 px-4 py-3 text-slate-400 hover:bg-slate-800 hover:text-white rounded-xl transition-all group">
                        <i data-lucide="user" class="w-5 h-5 group-hover:text-[#03acfa]"></i>
                        <span class="font-semibold text-sm">My Profile</span>
                    </a>
                </div>
            </div>
        </nav>

        <div class="p-6 border-t border-slate-800">
            <button onclick="handleLogout()" class="w-full flex items-center justify-center gap-2 px-4 py-3 text-rose-400 border border-rose-400/20 hover:bg-rose-500 hover:text-white rounded-xl font-bold transition-all text-sm">
                <i data-lucide="log-out" class="w-4 h-4"></i> Log Out
            </button>
        </div>
    </aside>

    <main class="flex-1 overflow-y-auto scroll-smooth w-full relative">
        <div class="lg:hidden bg-white border-b border-slate-200 p-4 flex items-center justify-between sticky top-0 z-30 no-print">
            <span class="font-black text-slate-900 uppercase">EuFile Admin</span>
            <button onclick="toggleSidebar()" class="p-2 bg-slate-100 rounded-lg"><i data-lucide="menu"></i></button>
        </div>

        <div class="p-6 lg:p-12 max-w-[1600px] mx-auto w-full">
            
            <!-- HEADER WITH CONTROLS -->
            <div class="bg-white p-8 rounded-[40px] border border-slate-200 shadow-sm mb-6 print-card">
                <div class="flex flex-col xl:flex-row xl:items-center justify-between gap-6 mb-8">
                    <div>
                        <h1 class="text-3xl font-black tracking-tight text-slate-900 mb-2 uppercase leading-none">System Activity Logs</h1>
                        <div class="flex items-center gap-3">
                            <span class="text-[10px] font-black text-[#03acfa] bg-[#03acfa]/10 px-3 py-1.5 rounded-lg uppercase tracking-widest">Audit Trail & Action Monitoring</span>
                        </div>
                    </div>

                    <div class="flex flex-wrap items-center gap-3 no-print">
                        <button onclick="window.print()" class="flex items-center gap-2 px-5 py-3 bg-white border border-slate-200 text-slate-700 rounded-xl font-bold text-xs uppercase tracking-widest hover:bg-slate-50 transition-all shadow-sm active:scale-95">
                            <i data-lucide="printer" class="w-4 h-4"></i> Print Logs
                        </button>
                        <button onclick="loadLogs(1)" class="p-3 bg-white border border-slate-200 text-slate-600 rounded-xl hover:bg-slate-50 transition-all shadow-sm active:scale-95">
                            <i id="refreshIcon" data-lucide="refresh-cw" class="w-5 h-5"></i>
                        </button>
                    </div>
                </div>

                <!-- ALIGNED FILTERS SEQUENCE: All Departments > All Roles > Date > Search Bar > Grid/List Toggle -->
                <div class="flex flex-col xl:flex-row items-center justify-between gap-4 pt-6 border-t border-slate-100 no-print">
                    <div class="flex flex-col sm:flex-row items-center gap-3 w-full xl:w-auto">
                        <!-- 1. All Departments -->
                        <select id="deptFilter" onchange="loadLogs(1)" class="w-full sm:w-auto px-5 py-3 bg-slate-50 border border-slate-200 rounded-xl text-xs font-bold text-slate-700 outline-none focus:ring-4 focus:ring-[#03acfa]/10 transition-all cursor-pointer">
                            <option value="all">All Departments</option>
                        </select>

                        <!-- 2. All Roles -->
                        <select id="roleFilter" onchange="loadLogs(1)" class="w-full sm:w-auto px-5 py-3 bg-slate-50 border border-slate-200 rounded-xl text-xs font-bold text-slate-700 outline-none focus:ring-4 focus:ring-[#03acfa]/10 transition-all cursor-pointer">
                            <option value="all">All Roles</option>
                            <option value="admin">Admin</option>
                            <option value="hr_manager">HR Manager</option>
                            <option value="hr_staff">HR Staff</option>
                            <option value="manager">Manager</option>
                            <option value="team_leader">Team Leader</option>
                            <option value="employee">Employee</option>
                        </select>

                        <!-- 3. Date -->
                        <input type="date" id="dateFilter" onchange="loadLogs(1)" class="w-full sm:w-auto px-5 py-3 bg-slate-50 border border-slate-200 rounded-xl text-xs font-bold text-slate-700 outline-none focus:ring-4 focus:ring-[#03acfa]/10 transition-all cursor-pointer">
                    </div>

                    <div class="flex flex-col sm:flex-row items-center gap-3 w-full xl:w-auto">
                        <!-- 4. Search Bar -->
                        <div class="relative w-full sm:w-72">
                            <i data-lucide="search" class="absolute left-4 top-1/2 -translate-y-1/2 w-4 h-4 text-slate-400"></i>
                            <input type="text" id="logSearch" onkeyup="loadLogs(1)" placeholder="Search user or action..." class="w-full pl-11 pr-4 py-3 bg-slate-50 border border-slate-200 rounded-xl text-xs font-bold outline-none focus:ring-4 focus:ring-[#03acfa]/10 transition-all">
                        </div>

                        <!-- 5. Grid & List Toggle -->
                        <div class="flex gap-1 bg-slate-50 p-1 rounded-xl border border-slate-200 shadow-sm shrink-0 self-end sm:self-auto">
                            <button id="view-list" onclick="switchView('list')" class="p-2.5 rounded-lg transition-all bg-[#03acfa] text-white shadow-sm"><i data-lucide="list" class="w-4 h-4"></i></button>
                            <button id="view-grid" onclick="switchView('grid')" class="p-2.5 rounded-lg transition-all text-slate-400 hover:text-slate-900"><i data-lucide="layout-grid" class="w-4 h-4"></i></button>
                        </div>
                    </div>
                </div>
            </div>

            <!-- TABLE VIEW (LIST) -->
            <div id="listViewContainer" class="bg-white rounded-[40px] border border-slate-200 shadow-sm overflow-hidden mb-8 print-card">
                <div class="overflow-x-auto">
                    <table class="w-full text-left min-w-[900px]">
                        <thead>
                            <tr class="bg-slate-50/50">
                                <th class="px-8 py-5 text-[10px] font-black text-slate-400 uppercase tracking-widest">User</th>
                                <th class="px-8 py-5 text-[10px] font-black text-slate-400 uppercase tracking-widest">Role</th>
                                <th class="px-8 py-5 text-[10px] font-black text-slate-400 uppercase tracking-widest">Action Executed</th>
                                <th class="px-8 py-5 text-[10px] font-black text-slate-400 uppercase tracking-widest">Target Item / Details</th>
                                <th class="px-8 py-5 text-[10px] font-black text-slate-400 uppercase tracking-widest text-right">Timestamp</th>
                            </tr>
                        </thead>
                        <tbody id="logsTableBody" class="divide-y divide-slate-50">
                            <tr><td colspan="5" class="px-8 py-10 text-center font-black text-slate-300 uppercase text-xs">Loading logs...</td></tr>
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- GRID VIEW -->
            <div id="gridViewContainer" class="hidden grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-3 gap-6 mb-8"></div>

            <!-- PAGINATION -->
            <div id="paginationContainer" class="flex justify-between items-center w-full py-6 px-4 no-print"></div>

        </div>
    </main>

    <!-- LOGOUT MODAL -->
    <div id="logoutModal" class="fixed inset-0 bg-slate-900/60 backdrop-blur-md z-[9999] hidden items-center justify-center p-4 no-print">
        <div class="bg-white rounded-[40px] p-12 w-full max-w-sm text-center shadow-2xl animate-toast my-auto">
            <div class="w-20 h-20 bg-rose-50 text-rose-500 rounded-[32px] flex items-center justify-center mx-auto mb-6 shadow-inner italic">
                <i data-lucide="log-out" class="w-10 h-10"></i>
            </div>
            <h3 class="text-2xl font-black text-slate-900 mb-3 uppercase tracking-tight font-sans">Logout?</h3>
            <p class="text-[10px] font-bold text-slate-400 uppercase tracking-widest mb-10 leading-relaxed px-4 font-sans font-normal">Are you sure you want to log out?</p>
            <div class="flex gap-4 font-sans">
                <button onclick="closeLogoutModal()" class="flex-1 py-4 text-xs font-black text-slate-400 uppercase tracking-widest hover:text-slate-900 transition-colors">Cancel</button>
                <button onclick="window.location.href='../Backend/logout.php'" class="flex-1 py-5 bg-rose-500 text-white rounded-2xl font-black text-xs uppercase tracking-widest shadow-xl shadow-rose-500/20 active:scale-95 transition-all">Log Out</button>
            </div>
        </div>
    </div>

    <script src="../common.js"></script>
    <script>
        lucide.createIcons();
        let currentPage = 1, currentView = 'list', cachedLogs = [];

        document.addEventListener('DOMContentLoaded', () => {
            loadDepartments();
            loadLogs(1);
        });

        async function loadDepartments() {
            try {
                const res = await fetch("../Admin_Backend/Admin_get_reports.php");
                const result = await res.json();
                if (result.status === 'success' && result.departments) {
                    const sel = document.getElementById('deptFilter');
                    result.departments.forEach(d => {
                        sel.innerHTML += `<option value="${d.dept_name}">${d.dept_name}</option>`;
                    });
                }
            } catch(e) {}
        }

        function switchView(mode) {
            currentView = mode;
            document.getElementById('listViewContainer').classList.toggle('hidden', mode !== 'list');
            document.getElementById('gridViewContainer').classList.toggle('hidden', mode !== 'grid');

            document.getElementById('view-list').className = mode === 'list' ? 'p-2.5 rounded-lg transition-all bg-[#03acfa] text-white shadow-sm' : 'p-2.5 rounded-lg transition-all text-slate-400 hover:text-slate-900';
            document.getElementById('view-grid').className = mode === 'grid' ? 'p-2.5 rounded-lg transition-all bg-[#03acfa] text-white shadow-sm' : 'p-2.5 rounded-lg transition-all text-slate-400 hover:text-slate-900';

            renderLogs();
        }

        async function loadLogs(page = 1) {
            currentPage = page;
            const icon = document.getElementById('refreshIcon');
            if (icon) icon.classList.add('animate-spin');

            const dept = document.getElementById('deptFilter').value;
            const role = document.getElementById('roleFilter').value;
            const date = document.getElementById('dateFilter').value;
            const search = document.getElementById('logSearch').value;

            try {
                const res = await fetch(`../Admin_Backend/Admin_get_logs_page.php?page=${page}&dept=${dept}&role=${role}&date=${date}&search=${encodeURIComponent(search)}`);
                const response = await res.json();

                if (response.status === 'success') {
                    cachedLogs = response.data || [];
                    renderLogs();
                    renderPagination(response.current_page, response.total_pages);
                } else {
                    cachedLogs = [];
                    renderLogs();
                    renderPagination(1, 1);
                }

                lucide.createIcons();
            } catch (e) {
                console.error("Logs fetch error:", e);
            } finally {
                if (icon) setTimeout(() => icon.classList.remove('animate-spin'), 500);
            }
        }

        function renderLogs() {
            if (currentView === 'list') {
                renderTable();
            } else {
                renderGrid();
            }
        }

        function renderTable() {
            const tbody = document.getElementById('logsTableBody');
            if (!cachedLogs.length) {
                tbody.innerHTML = '<tr><td colspan="5" class="px-8 py-10 text-center font-black text-slate-300 uppercase text-xs">No activity logs found</td></tr>';
                return;
            }

            tbody.innerHTML = cachedLogs.map(log => {
                const userName = `${log.first_name || 'System'} ${log.last_name || ''}`.trim();
                const userRole = (log.role || 'System').replace('_', ' ').toUpperCase();

                let roleClass = 'bg-slate-100 text-slate-600';
                if (log.role === 'admin' || log.role === 'super_admin') roleClass = 'bg-sky-100 text-[#03acfa]';
                if (log.role === 'manager' || log.role === 'hr_manager') roleClass = 'bg-purple-100 text-purple-600';
                if (log.role === 'hr_staff') roleClass = 'bg-indigo-100 text-indigo-600';

                return `
                    <tr class="hover:bg-slate-50 transition-colors">
                        <td class="px-8 py-5">
                            <div class="flex flex-col">
                                <span class="text-sm font-black text-slate-900 uppercase tracking-tight">${userName}</span>
                                <span class="text-[10px] font-bold text-slate-400">${log.email || 'N/A'}</span>
                            </div>
                        </td>
                        <td class="px-8 py-5">
                            <span class="text-[9px] font-black px-2.5 py-1 rounded-md uppercase tracking-wider ${roleClass}">${userRole}</span>
                        </td>
                        <td class="px-8 py-5">
                            <span class="text-[10px] font-black bg-slate-100 text-slate-700 px-2.5 py-1 rounded-md uppercase tracking-wider">${log.action}</span>
                        </td>
                        <td class="px-8 py-5 text-xs font-medium text-slate-600 italic max-w-xs truncate">"${log.item_name || '-'}"</td>
                        <td class="px-8 py-5 text-[11px] font-bold text-slate-400 text-right uppercase tracking-widest">${new Date(log.timestamp).toLocaleString()}</td>
                    </tr>
                `;
            }).join('');
        }

        function renderGrid() {
            const container = document.getElementById('gridViewContainer');
            if (!cachedLogs.length) {
                container.innerHTML = '<div class="col-span-full p-12 text-center font-black text-slate-300 uppercase text-xs">No activity logs found</div>';
                return;
            }

            container.innerHTML = cachedLogs.map(log => {
                const userName = `${log.first_name || 'System'} ${log.last_name || ''}`.trim();
                const userRole = (log.role || 'System').replace('_', ' ').toUpperCase();

                let roleClass = 'bg-slate-100 text-slate-600';
                if (log.role === 'admin' || log.role === 'super_admin') roleClass = 'bg-sky-100 text-[#03acfa]';
                if (log.role === 'manager' || log.role === 'hr_manager') roleClass = 'bg-purple-100 text-purple-600';
                if (log.role === 'hr_staff') roleClass = 'bg-indigo-100 text-indigo-600';

                return `
                    <div class="bg-white p-6 rounded-[28px] border border-slate-200 shadow-sm flex flex-col justify-between group hover:border-[#03acfa]/40 transition-all">
                        <div>
                            <div class="flex items-center justify-between mb-4">
                                <div class="w-10 h-10 rounded-full bg-slate-100 flex items-center justify-center font-black text-[#03acfa] uppercase text-sm border border-slate-200">${userName.charAt(0)}</div>
                                <span class="text-[9px] font-black px-2.5 py-1 rounded-md uppercase tracking-wider ${roleClass}">${userRole}</span>
                            </div>
                            <h4 class="text-sm font-black text-slate-900 uppercase tracking-tight mb-1">${userName}</h4>
                            <p class="text-[10px] font-bold text-slate-400 mb-4">${log.email || 'N/A'}</p>
                            
                            <div class="bg-slate-50 p-3 rounded-xl mb-4">
                                <span class="text-[9px] font-black text-slate-400 uppercase tracking-widest block mb-1">Action</span>
                                <span class="text-xs font-bold text-slate-800 uppercase">${log.action}</span>
                            </div>

                            <p class="text-xs font-medium text-slate-600 italic truncate mb-4">"${log.item_name || '-'}"</p>
                        </div>

                        <div class="pt-4 border-t border-slate-100 text-right">
                            <span class="text-[10px] font-bold text-slate-400 uppercase tracking-widest">${new Date(log.timestamp).toLocaleString()}</span>
                        </div>
                    </div>
                `;
            }).join('');

            lucide.createIcons();
        }

        function renderPagination(curr, total) {
            const container = document.getElementById("paginationContainer");
            if (!cachedLogs.length) { 
                container.innerHTML = ""; 
                return; 
            }
            
            container.innerHTML = `
                <span class="text-[10px] font-black text-slate-400 uppercase tracking-widest">
                    ENTRY ${curr} OF ${total || 1}
                </span>
                <div class="flex items-center gap-2">
                    <button onclick="loadLogs(${curr - 1})" class="w-10 h-10 flex items-center justify-center bg-white border border-slate-200 rounded-xl disabled:opacity-30 hover:bg-slate-50 transition-all active:scale-95 shadow-sm" ${curr === 1 ? 'disabled' : ''}>
                        <i data-lucide="chevron-left" class="w-4 h-4 text-slate-600"></i>
                    </button>
                    <button onclick="loadLogs(${curr + 1})" class="w-10 h-10 flex items-center justify-center bg-white border border-slate-200 rounded-xl disabled:opacity-30 hover:bg-slate-50 transition-all active:scale-95 shadow-sm" ${curr >= total ? 'disabled' : ''}>
                        <i data-lucide="chevron-right" class="w-4 h-4 text-slate-600"></i>
                    </button>
                </div>
            `;
            lucide.createIcons();
        }

        function closeLogoutModal() { document.getElementById('logoutModal').classList.add('hidden'); document.getElementById('logoutModal').classList.remove('flex'); }
        function handleLogout() { document.getElementById('logoutModal').classList.remove('hidden'); document.getElementById('logoutModal').classList.add('flex'); }
        function toggleSidebar() { document.getElementById('sidebar').classList.toggle('open'); document.getElementById('overlay').classList.toggle('hidden'); }
    </script>
</body>
</html>