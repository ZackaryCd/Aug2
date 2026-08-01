<?php
session_start();
if (!isset($_SESSION['user_id']) || !in_array($_SESSION['role'], ['team_leader', 'manager', 'admin', 'super_admin'])) {
    header("Location: ../login.php");
    exit();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Activity Logs | EuFile Team Leader</title>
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
        @keyframes toast-in { from { transform: translateX(100%); opacity: 0; } to { transform: translateX(0); opacity: 1; } }
        .animate-toast { animation: toast-in 0.4s cubic-bezier(0.18, 0.89, 0.32, 1.28) forwards; }
    </style>
</head>
<body class="bg-slate-50 text-slate-900 flex h-screen overflow-hidden font-sans">

    <div id="overlay" onclick="toggleSidebar()" class="fixed inset-0 bg-black/50 z-40 hidden lg:hidden"></div>

    <!-- SIDEBAR -->
    <aside id="sidebar" class="fixed lg:static w-72 bg-[#00001e] text-white flex flex-col h-full z-50 shrink-0 overflow-y-auto border-r border-white/5">
        <div class="p-8 flex items-center justify-between">
            <div class="flex items-center gap-3">
                <div class="w-10 h-10 flex items-center justify-center">
                    <img src="../EUGRACE_LOGO-removebg-preview.png" alt="EuFile Logo" class="w-full h-full object-contain mix-blend-screen">
                </div>
                <div class="flex flex-col">
                    <span class="font-black text-xl tracking-tight text-white uppercase leading-none">EuFile</span>
                    <span class="text-[9px] font-bold text-slate-500 uppercase tracking-[1px] mt-1">Team Leader Panel</span>
                </div>
            </div>
            <button onclick="toggleSidebar()" class="lg:hidden text-slate-400 p-1 hover:text-white">
                <i data-lucide="x" class="w-6 h-6"></i>
            </button>
        </div>

        <nav class="flex-1 px-4 space-y-8 pt-4">
            <div>
                <p class="px-4 text-[11px] font-bold text-slate-600 uppercase tracking-[2px] mb-4">Workspace</p>
                <div class="space-y-1">
                    <a href="TeamLeader_Dashboard.php" class="flex items-center gap-3 px-4 py-3 text-slate-400 hover:bg-slate-800 hover:text-white rounded-xl transition-all group">
                        <i data-lucide="layout-dashboard" class="w-5 h-5 group-hover:text-[#03acfa]"></i>
                        <span class="font-semibold text-sm">Dashboard</span>
                    </a>
                    <a href="TeamLeader_Requests.php" class="flex items-center justify-between px-4 py-3 text-slate-400 hover:bg-slate-800 hover:text-white rounded-xl transition-all group">
                        <div class="flex items-center gap-3">
                            <i data-lucide="shield-check" class="w-5 h-5 group-hover:text-[#03acfa]"></i>
                            <span class="font-semibold text-sm">Access Requests</span>
                        </div>
                        <span id="badge-requests" class="text-xs font-bold bg-amber-500 text-white px-2 py-0.5 rounded-full hidden">0</span>
                    </a>
                    <a href="TeamLeader_Cabinet.php" class="flex items-center gap-3 px-4 py-3 text-slate-400 hover:bg-slate-800 hover:text-white rounded-xl transition-all group">
                        <i data-lucide="folder-open" class="w-5 h-5 group-hover:text-[#03acfa]"></i>
                        <span class="font-semibold text-sm">Team E-Cabinet</span>
                    </a>
                </div>
            </div>

            <div>
                <p class="px-4 text-[11px] font-bold text-slate-600 uppercase tracking-[2px] mb-4">Records</p>
                <div class="space-y-1">
                    <!-- ACTIVE PAGE -->
                    <a href="TeamLeader_Logs.php" class="flex items-center gap-3 px-4 py-3 bg-[#03acfa] text-white rounded-xl shadow-md shadow-[#03acfa]/20 transition-all group">
                        <i data-lucide="scroll-text" class="w-5 h-5"></i>
                        <span class="font-semibold text-sm">Activity Logs</span>
                    </a>
                </div>
            </div>

            <div>
                <p class="px-4 text-[11px] font-bold text-slate-600 uppercase tracking-[2px] mb-4">Account</p>
                <div class="space-y-1">
                    <a href="TeamLeader_Profile.php" class="flex items-center gap-3 px-4 py-3 text-slate-400 hover:bg-slate-800 hover:text-white rounded-xl transition-all group">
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

    <!-- MAIN CONTENT -->
    <main class="flex-1 overflow-y-auto scroll-smooth w-full relative">
        <div class="lg:hidden bg-white border-b border-slate-200 p-4 flex items-center justify-between sticky top-0 z-30">
            <span class="font-black text-slate-900 uppercase">EuFile Team Leader</span>
            <button onclick="toggleSidebar()" class="p-2 bg-slate-100 rounded-lg"><i data-lucide="menu"></i></button>
        </div>

        <div class="p-6 lg:p-12 max-w-[1600px] mx-auto w-full">
            
            <!-- HEADER AND CONTROLS -->
            <div class="flex flex-col xl:flex-row xl:items-end justify-between gap-6 bg-white p-8 rounded-[40px] border border-slate-200 shadow-sm mb-8">
                <div>
                    <h1 class="text-3xl font-black tracking-tight text-slate-900 mb-2 uppercase leading-none">Team Activity Logs</h1>
                    <div class="flex items-center gap-3">
                        <span id="deptBadge" class="text-[10px] font-black text-[#03acfa] bg-[#03acfa]/10 px-3 py-1.5 rounded-lg uppercase tracking-widest">Track your department's file operations</span>
                    </div>
                </div>

                <div class="flex flex-wrap items-center gap-3 w-full xl:w-auto">
                    <!-- Date Filter -->
                    <input type="date" id="filterDate" onchange="filterLogs()" class="px-5 py-3.5 bg-slate-50 border border-slate-200 rounded-xl text-xs font-bold outline-none text-slate-600 focus:ring-4 focus:ring-[#03acfa]/10 transition-all shadow-sm cursor-pointer shrink-0">
                    
                    <!-- Search Bar -->
                    <div class="relative flex-1 min-w-[200px] sm:w-72">
                        <i data-lucide="search" class="absolute left-4 top-1/2 -translate-y-1/2 w-4 h-4 text-slate-400"></i>
                        <input type="text" id="searchInput" onkeyup="filterLogs()" placeholder="Search team member, action, or item..." class="w-full pl-11 pr-4 py-3.5 bg-slate-50 border border-slate-200 rounded-xl text-xs font-bold outline-none focus:ring-4 focus:ring-[#03acfa]/10 transition-all shadow-sm">
                    </div>
                    
                    <!-- Refresh Button -->
                    <button onclick="fetchLogs()" class="p-3.5 bg-white border border-slate-200 text-slate-600 rounded-xl hover:bg-slate-50 transition-all active:scale-95 shadow-sm shrink-0">
                        <i id="refreshIcon" data-lucide="refresh-cw" class="w-5 h-5"></i>
                    </button>
                </div>
            </div>

            <!-- TABLE CONTAINER -->
            <div class="bg-white rounded-[40px] border border-slate-200 shadow-sm overflow-hidden mb-6">
                <div class="overflow-x-auto">
                    <table class="w-full text-left min-w-[900px]">
                        <thead>
                            <tr class="bg-slate-50/50">
                                <th class="px-8 py-6 text-[10px] font-black text-slate-400 uppercase tracking-[2px] border-b border-slate-100">Team Member</th>
                                <th class="px-8 py-6 text-[10px] font-black text-slate-400 uppercase tracking-[2px] border-b border-slate-100">Action / Protocol</th>
                                <th class="px-8 py-6 text-[10px] font-black text-slate-400 uppercase tracking-[2px] border-b border-slate-100">Document / Item Target</th>
                                <th class="px-8 py-6 text-[10px] font-black text-slate-400 uppercase tracking-[2px] border-b border-slate-100 text-right">Date & Time</th>
                            </tr>
                        </thead>
                        <tbody id="logsTableBody" class="divide-y divide-slate-50">
                            <tr><td colspan="4" class="p-24 text-center font-black text-slate-200 uppercase tracking-widest text-xs">Loading activity logs...</td></tr>
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- PAGINATION -->
            <div id="paginationContainer" class="flex justify-between items-center w-full py-4 px-4"></div>
        </div>
    </main>

    <!-- LOGOUT MODAL -->
    <div id="logoutModal" class="fixed inset-0 bg-slate-900/60 backdrop-blur-md z-[9999] hidden items-center justify-center p-4">
        <div class="bg-white rounded-[40px] p-12 w-full max-w-sm text-center shadow-2xl animate-toast my-auto">
            <div class="w-20 h-20 bg-rose-50 text-rose-500 rounded-[32px] flex items-center justify-center mx-auto mb-6 shadow-inner italic">
                <i data-lucide="log-out" class="w-10 h-10"></i>
            </div>
            <h3 class="text-2xl font-black text-slate-900 mb-3 uppercase tracking-tight">Logout?</h3>
            <p class="text-[10px] font-bold text-slate-400 uppercase tracking-widest mb-10 leading-relaxed px-4">Are you sure you want to log out?</p>
            <div class="flex gap-4">
                <button onclick="closeLogoutModal()" class="flex-1 py-4 text-xs font-black text-slate-400 uppercase tracking-widest hover:text-slate-900 transition-colors">Cancel</button>
                <button onclick="window.location.href='../Backend/logout.php'" class="flex-1 py-5 bg-rose-500 text-white rounded-2xl font-black text-xs uppercase tracking-widest shadow-xl shadow-rose-500/20 active:scale-95 transition-all">Log Out</button>
            </div>
        </div>
    </div>

    <script src="../common.js"></script>
    <script>
        lucide.createIcons();
        let rawLogs = [];
        let filteredLogs = [];
        let currentPage = 1;
        const limit = 15;

        document.addEventListener('DOMContentLoaded', () => {
            fetchLogs();
        });

        async function fetchLogs() {
            const icon = document.getElementById('refreshIcon');
            if (icon) icon.classList.add('animate-spin');

            try {
                const res = await fetch('../TeamLeader_Backend/TeamLeader_get_logs.php');
                const result = await res.json();

                if (result.status === 'success') {
                    if (result.dept_name) {
                        document.getElementById('deptBadge').innerText = `${result.dept_name} Activity Logs`;
                    }
                    rawLogs = result.data || [];
                    filterLogs(1);
                } else {
                    renderTable([]);
                }
            } catch (err) {
                console.error("Fetch error:", err);
                renderTable([]);
            } finally {
                if (icon) setTimeout(() => icon.classList.remove('animate-spin'), 500);
            }
        }

        function filterLogs(page = 1) {
            const query = document.getElementById('searchInput').value.toLowerCase();
            const dateFilter = document.getElementById('filterDate').value;

            filteredLogs = rawLogs.filter(log => {
                const searchStr = `${log.user_name} ${log.action} ${log.item_name} ${log.item_type}`.toLowerCase();
                const matchesSearch = searchStr.includes(query);
                
                let matchesDate = true;
                if (dateFilter) {
                    const logDateOnly = log.timestamp.split(' ')[0];
                    matchesDate = (logDateOnly === dateFilter);
                }
                
                return matchesSearch && matchesDate;
            });

            currentPage = page;
            renderPaginatedTable();
        }

        function renderPaginatedTable() {
            const totalPages = Math.ceil(filteredLogs.length / limit) || 1;
            if (currentPage > totalPages) currentPage = totalPages;

            const startIndex = (currentPage - 1) * limit;
            const paginatedData = filteredLogs.slice(startIndex, startIndex + limit);

            renderTable(paginatedData);
            renderPagination(totalPages);
        }

        function renderTable(logs) {
            const tbody = document.getElementById('logsTableBody');
            
            if (!logs || logs.length === 0) {
                tbody.innerHTML = `<tr><td colspan="4" class="p-24 text-center font-black text-slate-300 uppercase tracking-widest text-xs">No activity logs found</td></tr>`;
                return;
            }

            tbody.innerHTML = logs.map(log => {
                const dateObj = new Date(log.timestamp);
                const formattedDate = dateObj.toLocaleDateString('en-US', { month: 'short', day: 'numeric', year: 'numeric' });
                const formattedTime = dateObj.toLocaleTimeString('en-US', { hour: '2-digit', minute: '2-digit' });

                return `
                    <tr class="hover:bg-slate-50 transition-colors group">
                        <td class="px-8 py-6">
                            <div class="flex flex-col gap-1 font-sans">
                                <span class="text-sm font-black text-slate-900 uppercase tracking-tight">${log.user_name}</span>
                            </div>
                        </td>
                        <td class="px-8 py-6">
                            <span class="text-[10px] font-black bg-slate-100 text-slate-500 px-3 py-1.5 rounded-lg uppercase tracking-wider">${log.action}</span>
                        </td>
                        <td class="px-8 py-6">
                            <span class="text-xs font-bold text-slate-700 italic">"${log.item_name}"</span>
                        </td>
                        <td class="px-8 py-6 text-right">
                            <div class="flex flex-col items-end gap-1">
                                <span class="text-xs font-bold text-slate-900">${formattedDate}</span>
                                <span class="text-[9px] font-black text-slate-400 uppercase tracking-widest">${formattedTime}</span>
                            </div>
                        </td>
                    </tr>
                `;
            }).join('');
            lucide.createIcons();
        }

        function renderPagination(totalPages) {
            const container = document.getElementById("paginationContainer");
            if (totalPages <= 1 && filteredLogs.length === 0) { container.innerHTML = ""; return; }
            
            container.innerHTML = `
                <span class="text-[10px] font-black text-slate-400 uppercase tracking-widest">Page ${currentPage} of ${totalPages}</span>
                <div class="flex items-center gap-2">
                    <button onclick="filterLogs(${currentPage - 1})" class="w-10 h-10 flex items-center justify-center bg-white border border-slate-200 rounded-xl disabled:opacity-30 hover:bg-slate-50 transition-all active:scale-95 shadow-sm" ${currentPage === 1 ? 'disabled' : ''}>
                        <i data-lucide="chevron-left" class="w-4 h-4 text-slate-600"></i>
                    </button>
                    <button onclick="filterLogs(${currentPage + 1})" class="w-10 h-10 flex items-center justify-center bg-white border border-slate-200 rounded-xl disabled:opacity-30 hover:bg-slate-50 transition-all active:scale-95 shadow-sm" ${currentPage >= totalPages ? 'disabled' : ''}>
                        <i data-lucide="chevron-right" class="w-4 h-4 text-slate-600"></i>
                    </button>
                </div>
            `;
            lucide.createIcons();
        }

        function toggleSidebar() { document.getElementById('sidebar').classList.toggle('open'); document.getElementById('overlay').classList.toggle('hidden'); }
        function handleLogout() { document.getElementById('logoutModal').classList.remove('hidden'); document.getElementById('logoutModal').classList.add('flex'); }
        function closeLogoutModal() { document.getElementById('logoutModal').classList.add('hidden'); document.getElementById('logoutModal').classList.remove('flex'); }
    </script>
</body>
</html>