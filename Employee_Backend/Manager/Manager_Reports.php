<?php
session_start();
if (!isset($_SESSION['user_id']) || !in_array($_SESSION['role'], ['manager', 'admin', 'super_admin'])) {
    header("Location: ../login.php");
    exit();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Department Reports | EuFile Manager</title>
    <link href="../styles.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800;900&display=swap" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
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
                    <span class="text-[9px] font-bold text-slate-500 uppercase tracking-[1px] mt-1">Manager Panel</span>
                </div>
            </div>
            <button onclick="toggleSidebar()" class="lg:hidden text-slate-400 p-1 hover:text-white"><i data-lucide="x" class="w-6 h-6"></i></button>
        </div>

        <nav class="flex-1 px-4 space-y-8 pt-4">
            <!-- Workspace Section -->
            <div>
                <p class="px-4 text-[11px] font-bold text-slate-600 uppercase tracking-[2px] mb-4">Workspace</p>
                <div class="space-y-1">
                    <a href="Manager_Dashboard.php" class="flex items-center gap-3 px-4 py-3 text-slate-400 hover:bg-slate-800 hover:text-white rounded-xl transition-all group">
                        <i data-lucide="layout-dashboard" class="w-5 h-5 group-hover:text-[#03acfa]"></i>
                        <span class="font-semibold text-sm">Dashboard</span>
                    </a>
                    <a href="Manager_Requests.php" class="flex items-center justify-between px-4 py-3 text-slate-400 hover:bg-slate-800 hover:text-white rounded-xl transition-all group">
                        <div class="flex items-center gap-3">
                            <i data-lucide="shield-check" class="w-5 h-5 group-hover:text-[#03acfa]"></i>
                            <span class="font-semibold text-sm">Access Requests</span>
                        </div>
                        <span id="badge-requests" class="nav-badge hidden">0</span>
                    </a>
                    <a href="Manager_Cabinet.php" class="flex items-center gap-3 px-4 py-3 text-slate-400 hover:bg-slate-800 hover:text-white rounded-xl transition-all group">
                        <i data-lucide="folder-open" class="w-5 h-5 group-hover:text-[#03acfa]"></i>
                        <span class="font-semibold text-sm">Department E-Cabinet</span>
                    </a>
                </div>
            </div>

            <!-- Records & Analytics Section -->
            <div>
                <p class="px-4 text-[11px] font-bold text-slate-600 uppercase tracking-[2px] mb-4">Records & Analytics</p>
                <div class="space-y-1">
                    <a href="Manager_Reports.php" class="flex items-center gap-3 px-4 py-3 bg-[#03acfa] text-white rounded-xl shadow-md shadow-[#03acfa]/20 transition-all group">
                        <i data-lucide="bar-chart-3" class="w-5 h-5"></i>
                        <span class="font-semibold text-sm">Reports</span>
                    </a>
                    <a href="Manager_Logs.php" class="flex items-center gap-3 px-4 py-3 text-slate-400 hover:bg-slate-800 hover:text-white rounded-xl transition-all group">
                        <i data-lucide="scroll-text" class="w-5 h-5 group-hover:text-[#03acfa]"></i>
                        <span class="font-semibold text-sm">Activity Logs</span>
                    </a>
                    <a href="Manager_Archive.php" class="flex items-center gap-3 px-4 py-3 text-slate-400 hover:bg-slate-800 hover:text-white rounded-xl transition-all group">
                        <i data-lucide="archive-restore" class="w-5 h-5 group-hover:text-[#03acfa]"></i>
                        <span class="font-semibold text-sm">Archives</span>
                    </a>
                    <a href="Manager_Trash.php" class="flex items-center gap-3 px-4 py-3 text-slate-400 hover:bg-slate-800 hover:text-white rounded-xl transition-all group">
                        <i data-lucide="trash-2" class="w-5 h-5 group-hover:text-[#03acfa]"></i>
                        <span class="font-semibold text-sm">Trash Bin</span>
                    </a>
                </div>
            </div>

            <!-- Account Section -->
            <div>
                <p class="px-4 text-[11px] font-bold text-slate-600 uppercase tracking-[2px] mb-4">Account</p>
                <div class="space-y-1">
                    <a href="Manager_Profile.php" class="flex items-center gap-3 px-4 py-3 text-slate-400 hover:bg-slate-800 hover:text-white rounded-xl transition-all group">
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
            <span class="font-black text-slate-900 uppercase">EuFile Manager</span>
            <button onclick="toggleSidebar()" class="p-2 bg-slate-100 rounded-lg"><i data-lucide="menu"></i></button>
        </div>

        <div class="p-6 lg:p-12 max-w-[1600px] mx-auto w-full">
            
            <!-- HEADER -->
            <div class="flex flex-col xl:flex-row xl:items-end justify-between gap-6 bg-white p-8 rounded-[40px] border border-slate-200 shadow-sm mb-6 print-card">
                <div>
                    <h1 class="text-3xl font-black tracking-tight text-slate-900 mb-2 uppercase leading-none">Department Reports</h1>
                    <div class="flex items-center gap-3">
                        <span id="deptBadge" class="text-[10px] font-black text-[#03acfa] bg-[#03acfa]/10 px-3 py-1.5 rounded-lg uppercase tracking-widest">Department Analytics Overview</span>
                    </div>
                </div>

                <div class="flex flex-wrap items-center gap-3 no-print">
                    <select id="rangeFilter" onchange="fetchReports()" class="px-5 py-3 bg-slate-50 border border-slate-200 rounded-xl text-xs font-bold text-slate-700 outline-none focus:ring-2 focus:ring-[#03acfa]/20 transition-all cursor-pointer">
                        <option value="all">All Time</option>
                        <option value="month">This Month</option>
                        <option value="year">This Year</option>
                    </select>

                    <button onclick="exportCSV()" class="flex items-center gap-2 px-5 py-3 bg-sky-50 text-[#03acfa] border border-sky-200 rounded-xl font-bold text-xs uppercase tracking-widest hover:bg-[#03acfa] hover:text-white hover:border-[#03acfa] transition-all shadow-sm active:scale-95">
                        <i data-lucide="download" class="w-4 h-4"></i> CSV Export
                    </button>
                    
                    <button onclick="window.print()" class="flex items-center gap-2 px-5 py-3 bg-white border border-slate-200 text-slate-700 rounded-xl font-bold text-xs uppercase tracking-widest hover:bg-slate-50 transition-all shadow-sm active:scale-95">
                        <i data-lucide="printer" class="w-4 h-4"></i> Print
                    </button>
                    <button onclick="fetchReports()" class="p-3 bg-white border border-slate-200 text-slate-600 rounded-xl hover:bg-slate-50 transition-all shadow-sm active:scale-95">
                        <i id="refreshIcon" data-lucide="refresh-cw" class="w-5 h-5"></i>
                    </button>
                </div>
            </div>

            <!-- METRICS SUMMARY CARDS -->
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-6 mb-8">
                <div class="bg-white p-6 rounded-[28px] border border-slate-200 shadow-sm print-card">
                    <div class="flex items-center justify-between mb-2">
                        <p class="text-[10px] font-black text-slate-400 uppercase tracking-widest">Department Storage</p>
                        <i data-lucide="hard-drive" class="w-4 h-4 text-[#03acfa]"></i>
                    </div>
                    <h3 id="statTotalStorage" class="text-2xl font-black text-slate-900 leading-none mb-2">0 KB</h3>
                    <p id="statCapacityPercent" class="text-[10px] font-bold text-emerald-500 uppercase tracking-wider">0% Allocated Storage</p>
                </div>

                <div class="bg-white p-6 rounded-[28px] border border-slate-200 shadow-sm print-card">
                    <div class="flex items-center justify-between mb-2">
                        <p class="text-[10px] font-black text-slate-400 uppercase tracking-widest">Total Documents</p>
                        <i data-lucide="file-text" class="w-4 h-4 text-emerald-500"></i>
                    </div>
                    <h3 id="statTotalFiles" class="text-2xl font-black text-slate-900 leading-none mb-2">0</h3>
                    <p class="text-[10px] font-bold text-slate-400 uppercase tracking-wider">Active Vault Files</p>
                </div>

                <div class="bg-white p-6 rounded-[28px] border border-slate-200 shadow-sm print-card">
                    <div class="flex items-center justify-between mb-2">
                        <p class="text-[10px] font-black text-slate-400 uppercase tracking-widest">Total Folders</p>
                        <i data-lucide="folder" class="w-4 h-4 text-indigo-500"></i>
                    </div>
                    <h3 id="statTotalFolders" class="text-2xl font-black text-slate-900 leading-none mb-2">0</h3>
                    <p class="text-[10px] font-bold text-slate-400 uppercase tracking-wider">Department Directories</p>
                </div>

                <div class="bg-white p-6 rounded-[28px] border border-slate-200 shadow-sm print-card">
                    <div class="flex items-center justify-between mb-2">
                        <p class="text-[10px] font-black text-slate-400 uppercase tracking-widest">Access Requests</p>
                        <i data-lucide="shield-alert" class="w-4 h-4 text-amber-500"></i>
                    </div>
                    <h3 id="statTotalRequests" class="text-2xl font-black text-slate-900 leading-none mb-2">0</h3>
                    <p class="text-[10px] font-bold text-slate-400 uppercase tracking-wider">Processed & Pending</p>
                </div>
            </div>

            <!-- CHARTS SECTION -->
            <div class="grid grid-cols-1 lg:grid-cols-3 gap-8 mb-8 no-print">
                <div class="bg-white p-8 rounded-[32px] border border-slate-200 shadow-sm lg:col-span-2">
                    <h2 class="text-xs font-black text-slate-900 uppercase tracking-widest mb-6">File Formats Distribution</h2>
                    <div class="h-64"><canvas id="fileTypeChart"></canvas></div>
                </div>

                <div class="bg-white p-8 rounded-[32px] border border-slate-200 shadow-sm">
                    <h2 class="text-xs font-black text-slate-900 uppercase tracking-widest mb-6">Access Requests Status</h2>
                    <div class="h-64"><canvas id="requestStatusChart"></canvas></div>
                </div>
            </div>

            <!-- DEPARTMENT BREAKDOWN TABLE -->
            <div class="bg-white rounded-[32px] border border-slate-200 shadow-sm overflow-hidden mb-12 print-card">
                <div class="p-8 border-b border-slate-100 flex justify-between items-center">
                    <h2 class="text-xs font-black text-slate-900 uppercase tracking-widest">Recent Folder Breakdown</h2>
                </div>

                <div class="overflow-x-auto">
                    <table class="w-full text-left" id="reportTable">
                        <thead>
                            <tr class="bg-slate-50/50">
                                <th class="px-8 py-4 text-[11px] font-black text-slate-400 uppercase tracking-widest">Folder Name</th>
                                <th class="px-8 py-4 text-[11px] font-black text-slate-400 uppercase tracking-widest">File Count</th>
                                <th class="px-8 py-4 text-[11px] font-black text-slate-400 uppercase tracking-widest text-right">Storage Used</th>
                            </tr>
                        </thead>
                        <tbody id="reportsTableBody" class="divide-y divide-slate-50">
                            <tr><td colspan="3" class="px-8 py-10 text-center font-black text-slate-300 uppercase text-xs">Loading report records...</td></tr>
                        </tbody>
                    </table>
                </div>
            </div>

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
        let fileTypeChartInstance = null, requestChartInstance = null;
        let reportDataCache = [];

        document.addEventListener('DOMContentLoaded', () => {
            fetchReports();
        });

        async function fetchReports() {
    const icon = document.getElementById('refreshIcon');
    if (icon) icon.classList.add('animate-spin');

    const range = document.getElementById('rangeFilter').value;

    try {
        const res = await fetch(`../Manager_Backend/Manager_get_reports.php?range=${range}`);
        const result = await res.json();

        if (result.status === 'success' && result.overview) {
            const overview = result.overview;
            reportDataCache = result.folders || [];

            document.getElementById('statTotalStorage').innerText = formatSize(overview.total_storage || 0);
            document.getElementById('statTotalFiles').innerText = overview.total_files || 0;
            document.getElementById('statTotalFolders').innerText = overview.total_folders || 0;
            document.getElementById('statTotalRequests').innerText = overview.total_requests || 0;
            document.getElementById('deptBadge').innerText = `${result.dept_name || 'Department'} Analytics Overview`;

            const capLimitBytes = 50 * 1024 * 1024 * 1024; // 50GB allocated per department
            const percent = (((overview.total_storage || 0) / capLimitBytes) * 100).toFixed(2);
            document.getElementById('statCapacityPercent').innerText = `${percent}% Capacity Used`;

            renderTable(reportDataCache);
            renderCharts(result.file_types || [], result.request_status || {});
        } else {
            console.error("Backend error or empty data:", result.message);
            showToast(result.message || "Failed to load report overview.", "error");
        }
    } catch (err) {
        console.error("Error fetching report data:", err);
        showToast("Server connection error.", "error");
    } finally {
        if (icon) setTimeout(() => icon.classList.remove('animate-spin'), 500);
    }
}

        function renderTable(folders) {
            const tbody = document.getElementById('reportsTableBody');
            if (!folders || !folders.length) {
                tbody.innerHTML = '<tr><td colspan="3" class="px-8 py-10 text-center font-black text-slate-300 uppercase text-xs">No records found</td></tr>';
                return;
            }

            tbody.innerHTML = folders.map(f => `
                <tr class="hover:bg-slate-50 transition-colors">
                    <td class="px-8 py-5 text-sm font-black text-slate-900 uppercase">${f.folder_name}</td>
                    <td class="px-8 py-5 text-xs font-bold text-slate-600">${f.file_count} Files</td>
                    <td class="px-8 py-5 text-xs font-black text-[#03acfa] text-right uppercase">${formatSize(f.storage_bytes)}</td>
                </tr>
            `).join('');
        }

        function renderCharts(fileTypes, reqStatus) {
            if (fileTypeChartInstance) fileTypeChartInstance.destroy();
            if (requestChartInstance) requestChartInstance.destroy();

            fileTypeChartInstance = new Chart(document.getElementById('fileTypeChart'), {
                type: 'bar',
                data: {
                    labels: fileTypes.map(f => f.type.toUpperCase()),
                    datasets: [{
                        label: 'Files Count',
                        data: fileTypes.map(f => f.count),
                        backgroundColor: '#03acfa',
                        borderRadius: 10
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: { legend: { display: false } },
                    scales: { y: { beginAtZero: true, grid: { color: "#f8fafc" } }, x: { grid: { display: false } } }
                }
            });

            requestChartInstance = new Chart(document.getElementById('requestStatusChart'), {
                type: 'doughnut',
                data: {
                    labels: ['Pending', 'Approved', 'Denied'],
                    datasets: [{
                        data: [reqStatus.pending || 0, reqStatus.approved || 0, reqStatus.denied || 0],
                        backgroundColor: ['#f59e0b', '#10b981', '#ef4444'],
                        borderWidth: 0
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    cutout: '70%',
                    plugins: { legend: { position: 'bottom', labels: { usePointStyle: true, font: { weight: 'bold', size: 10 } } } }
                }
            });
        }

        function exportCSV() {
            if (!reportDataCache.length) return;
            let csv = 'Folder Name,File Count,Storage Bytes\n';
            reportDataCache.forEach(f => {
                csv += `"${f.folder_name}",${f.file_count},${f.storage_bytes}\n`;
            });

            const blob = new Blob([csv], { type: 'text/csv' });
            const url = window.URL.createObjectURL(blob);
            const a = document.createElement('a');
            a.setAttribute('href', url);
            a.setAttribute('download', 'EuFile_Department_Report.csv');
            a.click();
        }

        function formatSize(bytes) {
            if (!bytes) return "0 KB";
            const kb = bytes / 1024;
            if (kb < 1024) return kb.toFixed(1) + ' KB';
            const mb = kb / 1024;
            if (mb < 1024) return mb.toFixed(1) + ' MB';
            return (mb / 1024).toFixed(1) + ' GB';
        }

        function closeLogoutModal() { document.getElementById('logoutModal').classList.add('hidden'); document.getElementById('logoutModal').classList.remove('flex'); }
        function handleLogout() { document.getElementById('logoutModal').classList.remove('hidden'); document.getElementById('logoutModal').classList.add('flex'); }
        function toggleSidebar() { document.getElementById('sidebar').classList.toggle('open'); document.getElementById('overlay').classList.toggle('hidden'); }
    </script>
</body>
</html>