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
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>Dashboard | EuFile Admin</title>
    <link href="../styles.css" rel="stylesheet" />
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800;900&display=swap" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <script src="https://unpkg.com/lucide@latest"></script>
    <style>
        body { font-family: 'Inter', sans-serif; letter-spacing: -0.01em; }
        ::-webkit-scrollbar { width: 6px; }
        ::-webkit-scrollbar-track { background: transparent; }
        ::-webkit-scrollbar-thumb { background: #e2e8f0; border-radius: 10px; }
        .dropdown-container { max-height: 0; overflow: hidden; transition: all 0.4s cubic-bezier(0.4, 0, 0.2, 1); }
        .dropdown-container.show { max-height: 500px; }
        #sidebar { transition: transform 0.3s ease-in-out; }
        @media (max-width: 1024px) {
            #sidebar { transform: translateX(-100%); }
            #sidebar.open { transform: translateX(0); }
        }
    </style>
</head>
<body class="bg-slate-50 text-slate-900 flex h-screen overflow-hidden font-sans">

    <div id="overlay" onclick="toggleSidebar()" class="fixed inset-0 bg-black/50 z-40 hidden lg:hidden"></div>

    <aside id="sidebar" class="fixed lg:static w-72 bg-[#00001e] text-white flex flex-col h-full z-50 shrink-0 overflow-y-auto border-r border-white/5">
        <!-- Logo -->
        <div class="p-8 flex items-center justify-between">
            <div class="flex items-center gap-3">
                <div class="w-10 h-10 flex items-center justify-center">
                    <img src="../EUGRACE_LOGO-removebg-preview.png" alt="EuFile Logo" class="w-full h-full object-contain mix-blend-screen">
                </div>
                <div class="flex flex-col">
                    <span class="font-black text-xl tracking-tight text-white uppercase leading-none">EuFile</span>
                    <span class="text-[9px] font-bold text-slate-500 uppercase tracking-[1px] mt-1">Admin Panel</span>
                </div>
            </div>
            <button onclick="toggleSidebar()" class="lg:hidden text-slate-400 p-1 hover:text-white">
                <i data-lucide="x" class="w-6 h-6"></i>
            </button>
        </div>

        <!-- Navigation -->
        <nav class="flex-1 px-4 space-y-8 pt-4">

            <div>
                <p class="px-4 text-[11px] font-bold text-slate-600 uppercase tracking-[2px] mb-4">Workspace</p>
                <div class="space-y-1">
                    <a href="Admin_Dashboard.php" class="flex items-center gap-3 px-4 py-3 bg-[#03acfa] text-white rounded-xl shadow-md shadow-[#03acfa]/20 transition-all group">
                    <i data-lucide="layout-dashboard" class="w-5 h-5"></i>
                    <span class="font-semibold text-sm">Dashboard</span>
                </a>
                    <a href="Admin_Requests.php" class="flex items-center justify-between px-4 py-3 text-slate-400 hover:bg-slate-800 hover:text-white rounded-xl transition-all duration-300 group">
                        <div class="flex items-center gap-3">
                            <i data-lucide="bell" class="w-5 h-5 group-hover:text-[#03acfa] transition-colors"></i>
                            <span class="font-semibold text-sm">Access Requests</span>
                        </div>
                        <span id="badge-requests" class="nav-badge hidden">0</span>
                    </a>

                    <a href="Admin_Cabinet.php" class="flex items-center gap-3 px-4 py-3 text-slate-400 hover:bg-slate-800 hover:text-white rounded-xl transition-all duration-300 group">
                        <i data-lucide="hard-drive" class="w-5 h-5 group-hover:text-[#03acfa] transition-colors"></i>
                        <span class="font-semibold text-sm">E-Cabinet</span>
                    </a>
                </div>
            </div>

            <div>
                <p class="px-4 text-[11px] font-bold text-slate-600 uppercase tracking-[2px] mb-4">Records & Analytics</p>
                <div class="space-y-1">
                    <a href="Admin_Reports.php" class="flex items-center gap-3 px-4 py-3 text-slate-400 hover:bg-slate-800 hover:text-white rounded-xl transition-all duration-300 group">
                        <i data-lucide="bar-chart-3" class="w-5 h-5 group-hover:text-[#03acfa] transition-colors"></i>
                        <span class="font-semibold text-sm">Reports</span>
                    </a>
                    <a href="Admin_Logs.php" class="flex items-center gap-3 px-4 py-3 text-slate-400 hover:bg-slate-800 hover:text-white rounded-xl transition-all duration-300 group">
                        <i data-lucide="scroll-text" class="w-5 h-5 group-hover:text-[#03acfa] transition-colors"></i>
                        <span class="font-semibold text-sm">Activity Logs</span>
                    </a>
                    <a href="Admin_Archive.php" class="flex items-center gap-3 px-4 py-3 text-slate-400 hover:bg-slate-800 hover:text-white rounded-xl transition-all duration-300 group">
                        <i data-lucide="archive" class="w-5 h-5 group-hover:text-[#03acfa] transition-colors"></i>
                        <span class="font-semibold text-sm">Archives</span>
                    </a>
                    <a href="Admin_Trash.php" class="flex items-center gap-3 px-4 py-3 text-slate-400 hover:bg-slate-800 hover:text-white rounded-xl transition-all duration-300 group">
                        <i data-lucide="trash-2" class="w-5 h-5 group-hover:text-[#03acfa] transition-colors"></i>
                        <span class="font-semibold text-sm">Trash Bin</span>
                    </a>
                </div>
            </div>

            <div>
                <p class="px-4 text-[11px] font-bold text-slate-600 uppercase tracking-[2px] mb-4">Account</p>
                <div class="space-y-1">
                    <a href="Admin_Profile.php" class="flex items-center gap-3 px-4 py-3 text-slate-400 hover:bg-slate-800 hover:text-white rounded-xl transition-all duration-300 group">
                        <i data-lucide="user" class="w-5 h-5 group-hover:text-[#03acfa] transition-colors"></i>
                        <span class="font-semibold text-sm">My Profile</span>
                    </a>
                </div>
            </div>
        </nav>

        <!-- Logout -->
        <div class="p-6 border-t border-slate-800">
            <button onclick="handleLogout()" class="w-full flex items-center justify-center gap-2 px-4 py-3 text-rose-400 border border-rose-400/20 hover:bg-rose-500 hover:text-white rounded-xl font-bold transition-all text-sm">
                <i data-lucide="log-out" class="w-4 h-4"></i> Log Out
            </button>
        </div>
    </aside>

    <main class="flex-1 overflow-y-auto scroll-smooth w-full">
        <div class="lg:hidden bg-white border-b border-slate-200 p-4 flex items-center justify-between sticky top-0 z-30">
            <span class="font-black text-slate-900 uppercase">EuFile Admin</span>
            <button onclick="toggleSidebar()" class="p-2 bg-slate-100 rounded-lg"><i data-lucide="menu"></i></button>
        </div>

        <div class="p-6 lg:p-10 max-w-[1600px] mx-auto w-full">
            
            <!-- HEADER -->
            <div class="flex flex-col md:flex-row md:items-end justify-between gap-4 bg-white p-8 rounded-[40px] border border-slate-200 shadow-sm mb-8">
                <div>
                    <h1 class="text-3xl font-black tracking-tight text-slate-900 mb-2">Dashboard Overview 👋</h1>
                    <div class="flex items-center gap-3">
                        <span id="currentDate" class="text-xs font-bold uppercase tracking-widest text-slate-400"></span>
                        <span class="w-1 h-1 bg-slate-300 rounded-full"></span>
                        <span class="text-xs font-bold text-[#03acfa] bg-[#03acfa]/10 px-2 py-1 rounded-md uppercase tracking-tighter">Admin Workspace</span>
                    </div>
                </div>
                <button id="refreshBtn" onclick="fetchVaultData()" class="p-3 bg-white border border-slate-200 text-slate-600 rounded-xl hover:bg-slate-50 shadow-sm transition-all w-fit active:scale-95">
                    <i id="refreshIcon" data-lucide="refresh-cw" class="w-5 h-5"></i>
                </button>
            </div>

            <!-- STANDARDIZED 3 METRICS CARDS -->
            <div class="grid grid-cols-1 sm:grid-cols-3 gap-6 mb-10">
                
                <div class="bg-white p-6 rounded-[28px] border border-slate-200 shadow-sm hover:shadow-md transition-all duration-300 group">
                    <div class="flex items-center justify-between mb-4">
                        <div class="w-12 h-12 bg-sky-50 text-[#03acfa] rounded-2xl flex items-center justify-center group-hover:scale-110 transition-transform">
                            <i data-lucide="database" class="w-6 h-6"></i>
                        </div>
                        <span class="text-[10px] font-black text-[#03acfa] bg-sky-50 px-3 py-1 rounded-full uppercase tracking-wider">System</span>
                    </div>
                    <h3 id="statCapacity" class="text-3xl font-black text-slate-900 mb-1 tracking-tighter">0 KB</h3>
                    <p class="text-[11px] font-bold text-slate-400 uppercase tracking-widest">Total Storage Used</p>
                </div>

                <div class="bg-white p-6 rounded-[28px] border border-slate-200 shadow-sm hover:shadow-md transition-all duration-300 group">
                    <div class="flex items-center justify-between mb-4">
                        <div class="w-12 h-12 bg-emerald-50 text-emerald-600 rounded-2xl flex items-center justify-center group-hover:scale-110 transition-transform">
                            <i data-lucide="users" class="w-6 h-6"></i>
                        </div>
                        <span class="text-[10px] font-black text-emerald-600 bg-emerald-50 px-3 py-1 rounded-full uppercase tracking-wider">Personnel</span>
                    </div>
                    <h3 id="statUsers" class="text-3xl font-black text-slate-900 mb-1 tracking-tighter">0</h3>
                    <p class="text-[11px] font-bold text-slate-400 uppercase tracking-widest">Active System Users</p>
                </div>

                <div class="bg-white p-6 rounded-[28px] border border-slate-200 shadow-sm hover:shadow-md transition-all duration-300 group">
                    <div class="flex items-center justify-between mb-4">
                        <div class="w-12 h-12 bg-amber-50 text-amber-500 rounded-2xl flex items-center justify-center group-hover:scale-110 transition-transform">
                            <i data-lucide="shield-alert" class="w-6 h-6"></i>
                        </div>
                        <span class="text-[10px] font-black text-amber-600 bg-amber-50 px-3 py-1 rounded-full uppercase tracking-wider">Status</span>
                    </div>
                    <h3 id="statRequests" class="text-3xl font-black text-slate-900 mb-1 tracking-tighter">0</h3>
                    <p class="text-[11px] font-bold text-slate-400 uppercase tracking-widest">Pending Requests</p>
                </div>

            </div>

            <!-- DUAL CHARTS SECTION -->
            <div class="grid grid-cols-1 lg:grid-cols-3 gap-8 mb-10">
                <div class="lg:col-span-1 bg-white p-8 rounded-[32px] border border-slate-200 shadow-sm">
                    <h2 class="text-sm font-black text-slate-900 uppercase tracking-widest mb-6">Dept Distribution</h2>
                    <div class="h-64"><canvas id="storageChart"></canvas></div>
                </div>
                <div class="lg:col-span-2 bg-white p-8 rounded-[32px] border border-slate-200 shadow-sm">
                    <h2 class="text-sm font-black text-slate-900 uppercase tracking-widest mb-6">Weekly Activity</h2>
                    <div class="h-64"><canvas id="activityChart"></canvas></div>
                </div>
            </div>

            <!-- SYSTEM ACTIVITY LOGS -->
            <div class="bg-white rounded-[32px] border border-slate-200 shadow-sm mb-10 overflow-hidden flex flex-col">
                <div class="p-8 border-b border-slate-100 flex flex-col xl:flex-row justify-between items-start xl:items-center gap-4">
                    <h2 class="text-sm font-black text-slate-900 uppercase tracking-widest shrink-0">System Activity Logs</h2>
                    <div class="flex flex-wrap items-center gap-3 w-full xl:w-auto">
                        <select id="deptFilter" onchange="loadActivityLogs(1)" class="text-[10px] font-black uppercase tracking-widest bg-slate-50 border border-slate-200 rounded-xl px-4 py-2.5 outline-none cursor-pointer">
                            <option value="all">All Departments</option>
                        </select>
                        <select id="roleFilter" onchange="loadActivityLogs(1)" class="text-[10px] font-black uppercase tracking-widest bg-slate-50 border border-slate-200 rounded-xl px-4 py-2.5 outline-none cursor-pointer">
                            <option value="all">All Roles</option>
                            <option value="admin">Admin</option>
                            <option value="manager">Manager</option>
                            <option value="team_leader">Team Leader</option>
                            <option value="employee">Employee</option>
                        </select>
                        <input type="date" id="dateFilter" onchange="loadActivityLogs(1)" class="text-[10px] font-black uppercase tracking-widest bg-slate-50 border border-slate-200 rounded-xl px-4 py-2.5 outline-none cursor-pointer">
                    </div>
                </div>

                <div class="overflow-x-auto flex-1">
                    <table class="w-full text-left">
                        <thead>
                            <tr class="bg-slate-50/50">
                                <th class="px-8 py-4 text-[11px] font-black text-slate-400 uppercase tracking-widest">User</th>
                                <th class="px-8 py-4 text-[11px] font-black text-slate-400 uppercase tracking-widest">Action</th>
                                <th class="px-8 py-4 text-[11px] font-black text-slate-400 uppercase tracking-widest">Item</th>
                                <th class="px-8 py-4 text-[11px] font-black text-slate-400 uppercase tracking-widest text-right">Date</th>
                            </tr>
                        </thead>
                        <tbody id="logs-body" class="divide-y divide-slate-50">
                            <tr><td colspan="4" class="px-8 py-10 text-center font-black text-slate-300 uppercase text-xs">Loading activity logs...</td></tr>
                        </tbody>
                    </table>
                </div>

                <div id="logs-pagination" class="p-8 bg-slate-50/30 flex items-center justify-between flex-wrap gap-4 mt-auto"></div>
            </div>

            <!-- RECENT FILES TABLE & SEARCH -->
            <div class="bg-white p-4 rounded-t-[32px] border-x border-t border-slate-200 flex flex-col md:flex-row gap-4">
                <div class="relative flex-1">
                    <i data-lucide="search" class="absolute left-4 top-1/2 -translate-y-1/2 w-4 h-4 text-slate-400"></i>
                    <input type="text" id="searchInput" onkeyup="applyFilters()" placeholder="Quick search recent files..." class="w-full pl-10 pr-4 py-3 bg-slate-50 border-none rounded-2xl text-sm font-semibold outline-none focus:ring-2 focus:ring-[#03acfa]/20 transition-all">
                </div>
                <select id="extFilter" onchange="applyFilters()" class="px-4 py-3 bg-slate-50 border-none rounded-2xl text-[10px] font-black uppercase tracking-widest outline-none cursor-pointer">
                    <option value="all">All Files</option>
                    <option value="pdf">PDF</option>
                    <option value="image">Images</option>
                    <option value="spreadsheet">Sheets</option>
                </select>
            </div>

            <div class="bg-white rounded-b-[32px] border border-slate-200 shadow-sm overflow-hidden mb-10">
                <div class="overflow-x-auto">
                    <table class="w-full text-left min-w-[700px]">
                        <thead>
                            <tr class="bg-slate-50/50">
                                <th class="px-8 py-4 text-[11px] font-black text-slate-400 uppercase tracking-widest">File</th>
                                <th class="px-8 py-4 text-[11px] font-black text-slate-400 uppercase tracking-widest">Role</th>
                                <th class="px-8 py-4 text-[11px] font-black text-slate-400 uppercase tracking-widest">Dept</th>
                                <th class="px-8 py-4 text-[11px] font-black text-slate-400 uppercase tracking-widest text-right">Date</th>
                            </tr>
                        </thead>
                        <tbody id="recentUploadsBody" class="divide-y divide-slate-50"></tbody>
                    </table>
                </div>
                <div id="paginationContainer" class="p-8 bg-slate-50/30 flex items-center justify-between flex-wrap gap-4"></div>
            </div>

        </div>
    </main>

    <!-- Logout Modal -->
    <div id="logoutModal" class="fixed inset-0 bg-slate-900/60 backdrop-blur-md z-[9999] hidden items-center justify-center p-4">
        <div class="bg-white rounded-[40px] p-12 w-full max-w-sm text-center shadow-2xl animate-toast my-auto">
            <div class="w-20 h-20 bg-rose-50 text-rose-500 rounded-[32px] flex items-center justify-center mx-auto mb-6 shadow-inner italic">
                <i data-lucide="log-out" class="w-10 h-10"></i>
            </div>
            <h3 class="text-2xl font-black text-slate-900 mb-3 uppercase tracking-tight font-sans">Logout?</h3>
            <p class="text-[10px] font-bold text-slate-400 uppercase tracking-widest mb-10 leading-relaxed px-4 font-sans font-normal">Are you sure you want to securely log out of the system?</p>
            <div class="flex gap-4 font-sans">
                <button onclick="closeLogoutModal()" class="flex-1 py-4 text-xs font-black text-slate-400 uppercase tracking-widest hover:text-slate-900 transition-colors">Cancel</button>
                <button onclick="window.location.href='../Backend/logout.php'" class="flex-1 py-5 bg-rose-500 text-white rounded-2xl font-black text-xs uppercase tracking-widest shadow-xl shadow-rose-500/20 active:scale-95 transition-all">Log Out</button>
            </div>
        </div>
    </div>

    <script src="../common.js"></script>
    <script>
        lucide.createIcons();
        let vaultData = [], filteredData = [], statsData = {}, currentPage = 1;
        let storageChartInstance = null, activityChartInstance = null;
        const itemsPerPage = 6;

        document.addEventListener("DOMContentLoaded", () => {
            displayCurrentDate();
            fetchVaultData();
            loadActivityLogs(1);
            loadDepartments();
        });

        function displayCurrentDate() {
            const el = document.getElementById("currentDate");
            if (el) el.innerText = new Date().toLocaleDateString("en-US", { weekday: "long", year: "numeric", month: "long", day: "numeric" });
        }

        async function fetchVaultData() {
            const refreshIcon = document.getElementById("refreshIcon");
            const refreshBtn = document.getElementById("refreshBtn");
            if (refreshIcon) refreshIcon.classList.add("animate-spin");
            if (refreshBtn) refreshBtn.disabled = true;

            try {
                const res = await fetch("../Admin_Backend/Admin_get_dashboard.php");
                const result = await res.json();

                if (result.status === "error" || result.error) {
                    window.location.href = "../login.php";
                    return;
                }

                vaultData = result.recent_uploads || [];
                filteredData = [...vaultData];
                statsData = {
                    access_requests: result.access_requests || 0,
                    total_size_bytes: result.total_size_bytes || 0,
                    total_users: result.total_users || 0,
                    storage_distribution: result.storage_distribution || [],
                    weekly_activity: result.weekly_activity || { labels: [], data: [] }
                };

                renderDashboard();
                applyFilters();
            } catch (e) {
                console.error("Fetch Error:", e);
            } finally {
                setTimeout(() => {
                    if (refreshIcon) refreshIcon.classList.remove("animate-spin");
                    if (refreshBtn) refreshBtn.disabled = false;
                }, 500);
            }
        }

        function renderDashboard() {
            document.getElementById('statRequests').innerText = statsData.access_requests;
            document.getElementById('statUsers').innerText = statsData.total_users;
            document.getElementById('statCapacity').innerText = formatSize(statsData.total_size_bytes);

            renderRecentTable();
            renderCharts();
        }

        function applyFilters() {
            const query = document.getElementById("searchInput").value.toLowerCase();
            const ext = document.getElementById("extFilter").value;

            filteredData = vaultData.filter((d) => {
                const nameMatch = (d.display_name || '').toLowerCase().includes(query) || (d.role || '').toLowerCase().includes(query);
                const fileExt = (d.display_name || '').split(".").pop().toLowerCase();
                let extMatch = ext === "all" ||
                    (ext === "pdf" && fileExt === "pdf") ||
                    (ext === "image" && ["png", "jpg", "jpeg", "gif"].includes(fileExt)) ||
                    (ext === "spreadsheet" && ["xlsx", "xls", "csv"].includes(fileExt));
                return nameMatch && extMatch;
            });

            currentPage = 1;
            renderRecentTable();
        }

        function renderRecentTable() {
            const tbody = document.getElementById("recentUploadsBody");
            const paginated = filteredData.slice((currentPage - 1) * itemsPerPage, currentPage * itemsPerPage);

            tbody.innerHTML = paginated.length ? paginated.map((d) => `
                <tr class="hover:bg-slate-50 transition-colors group">
                    <td class="px-8 py-5 flex items-center gap-4">
                        <div class="w-10 h-10 bg-slate-100 rounded-xl flex items-center justify-center shadow-sm">
                            <i data-lucide="file" class="w-4 h-4 text-slate-400"></i>
                        </div>
                        <span class="text-sm font-bold text-slate-900 truncate max-w-[150px] md:max-w-[250px]">${d.display_name}</span>
                    </td>
                    <td class="px-8 py-5 text-sm font-semibold text-slate-600">${(d.role || 'N/A').toUpperCase()}</td>
                    <td class="px-8 py-5">
                        <span class="text-[10px] font-black bg-slate-100 text-slate-500 px-2 py-1 rounded-md uppercase">${d.dept_name || "General"}</span>
                    </td>
                    <td class="px-8 py-5 text-[11px] font-bold text-slate-400 text-right uppercase tracking-widest">${new Date(d.uploaded_at).toLocaleDateString()}</td>
                </tr>`).join("") : '<tr><td colspan="4" class="px-8 py-10 text-center font-black text-slate-300 uppercase text-xs">No records found</td></tr>';

            lucide.createIcons();
            renderPagination();
        }

        function renderPagination() {
            const container = document.getElementById("paginationContainer");
            const totalPages = Math.ceil(filteredData.length / itemsPerPage) || 1;
            if (!filteredData.length) { container.innerHTML = ""; return; }
            container.innerHTML = `<p class="text-[10px] font-black text-slate-400 uppercase tracking-widest">Entry ${currentPage} of ${totalPages}</p>
                <div class="flex gap-2">
                    <button class="p-2 border border-slate-200 rounded-lg hover:bg-white transition-all disabled:opacity-20" ${currentPage === 1 ? "disabled" : ""} onclick="changePage(${currentPage - 1})"><i data-lucide="chevron-left" class="w-4 h-4"></i></button>
                    <button class="p-2 border border-slate-200 rounded-lg hover:bg-white transition-all disabled:opacity-20" ${currentPage === totalPages ? "disabled" : ""} onclick="changePage(${currentPage + 1})"><i data-lucide="chevron-right" class="w-4 h-4"></i></button>
                </div>`;
            lucide.createIcons();
        }

        function changePage(p) { currentPage = p; renderRecentTable(); }

        function renderCharts() {
            const palette = ["#03acfa", "#10b981", "#f59e0b", "#8b5cf6", "#f43f5e", "#ec4899"];

            if (storageChartInstance) storageChartInstance.destroy();
            if (activityChartInstance) activityChartInstance.destroy();

            const distData = statsData.storage_distribution || [];
            const labels = distData.map(d => d.name || 'General');
            const counts = distData.map(d => d.file_count || 0);

            storageChartInstance = new Chart(document.getElementById("storageChart"), {
                type: "doughnut",
                data: {
                    labels: labels.length ? labels : ['No Data'],
                    datasets: [{ data: counts.length ? counts : [1], backgroundColor: palette, borderWidth: 0, hoverOffset: 15 }]
                },
                options: { responsive: true, maintainAspectRatio: false, cutout: "75%", plugins: { legend: { position: "bottom", labels: { usePointStyle: true, font: { weight: "bold", size: 10 } } } } }
            });

            activityChartInstance = new Chart(document.getElementById("activityChart"), {
                type: "bar",
                data: {
                    labels: statsData.weekly_activity.labels || ['Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat', 'Sun'],
                    datasets: [{ label: "Uploads", data: statsData.weekly_activity.data || [0,0,0,0,0,0,0], backgroundColor: palette, borderRadius: 10, barThickness: 25 }]
                },
                options: { responsive: true, maintainAspectRatio: false, scales: { y: { beginAtZero: true, grid: { color: "#f8fafc" }, border: { display: false } }, x: { grid: { display: false }, border: { display: false } } }, plugins: { legend: { display: false } } }
            });
        }

        function toggleSidebar() { document.getElementById('sidebar').classList.toggle('open'); document.getElementById('overlay').classList.toggle('hidden'); }

        function loadActivityLogs(page = 1) {
            const dept = document.getElementById('deptFilter').value;
            const role = document.getElementById('roleFilter').value;
            const date = document.getElementById('dateFilter').value;

            fetch(`../Admin_Backend/Admin_get_logs.php?page=${page}&dept=${dept}&role=${role}&date=${date}`)
                .then(res => res.json())
                .then(response => {
                    const tbody = document.getElementById('logs-body');
                    const pagContainer = document.getElementById('logs-pagination');
                    tbody.innerHTML = response.data && response.data.length ? '' : '<tr><td colspan="4" class="px-8 py-10 text-center font-black text-slate-300 uppercase text-xs">No activity found</td></tr>';

                    if (response.data) {
                        response.data.forEach(log => {
                            const userName = log.user_name || 'System';
                            tbody.innerHTML += `
                                <tr class="hover:bg-slate-50 transition-colors">
                                    <td class="px-8 py-5 font-bold text-slate-700 text-sm">${userName}</td>
                                    <td class="px-8 py-5"><span class="text-[10px] font-black bg-slate-100 text-slate-500 px-2 py-1 rounded-md uppercase">${log.action}</span></td>
                                    <td class="px-8 py-5 text-slate-500 italic text-sm truncate max-w-[200px]">"${log.item_name || '-'}"</td>
                                    <td class="px-8 py-5 text-slate-400 text-[11px] font-bold text-right uppercase tracking-widest">${new Date(log.timestamp).toLocaleDateString()}</td>
                                </tr>`;
                        });
                    }

                    pagContainer.innerHTML = `
                        <p class="text-[10px] font-black text-slate-400 uppercase tracking-widest">Page ${page} of ${response.total_pages || 1}</p>
                        <div class="flex gap-2">
                            <button onclick="loadActivityLogs(${page - 1})" ${page === 1 ? 'disabled' : ''} class="p-2 border border-slate-200 rounded-lg hover:bg-white transition-all disabled:opacity-20"><i data-lucide="chevron-left" class="w-4 h-4"></i></button>
                            <button onclick="loadActivityLogs(${page + 1})" ${page >= (response.total_pages || 1) ? 'disabled' : ''} class="p-2 border border-slate-200 rounded-lg hover:bg-white transition-all disabled:opacity-20"><i data-lucide="chevron-right" class="w-4 h-4"></i></button>
                        </div>`;
                    lucide.createIcons();
                }).catch(e => console.error("Logs error:", e));
        }

        async function loadDepartments() {
            try {
                const res = await fetch("../Backend/get_Departments.php");
                const depts = await res.json();
                const deptFilter = document.getElementById('deptFilter');
                if (depts && Array.isArray(depts)) {
                    depts.forEach(d => { deptFilter.innerHTML += `<option value="${d.id}">${d.name}</option>`; });
                }
            } catch(e) { console.error(e); }
        }

        function formatSize(bytes) {
            if (!bytes) return "0 KB";
            const kb = bytes / 1024;
            if (kb < 1024) return kb.toFixed(1) + ' KB';
            const mb = kb / 1024;
            if (mb < 1024) return mb.toFixed(1) + ' MB';
            const gb = mb / 1024;
            return gb.toFixed(1) + ' GB';
        }

        function handleLogout() { document.getElementById('logoutModal').classList.remove('hidden'); document.getElementById('logoutModal').classList.add('flex'); }
        function closeLogoutModal() { document.getElementById('logoutModal').classList.add('hidden'); document.getElementById('logoutModal').classList.remove('flex'); }
    </script>
</body>
</html>