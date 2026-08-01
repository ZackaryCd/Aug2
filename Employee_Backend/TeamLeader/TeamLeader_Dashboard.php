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
    <title>Team Leader Dashboard | EuFile</title>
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
    </style>
</head>
<body class="bg-slate-50 text-slate-900 flex h-screen overflow-hidden">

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
                <a href="TeamLeader_Dashboard.php" class="flex items-center gap-3 px-4 py-3 bg-[#03acfa] text-white rounded-xl shadow-md shadow-[#03acfa]/20 transition-all group">
                    <i data-lucide="layout-dashboard" class="w-5 h-5"></i>
                    <span class="font-semibold text-sm">Dashboard</span>
                </a>
                <a href="TeamLeader_Requests.php" class="flex items-center justify-between px-4 py-3 text-slate-400 hover:bg-slate-800 hover:text-white rounded-xl transition-all group">
                    <div class="flex items-center gap-3">
                        <i data-lucide="shield-check" class="w-5 h-5 group-hover:text-[#03acfa] transition-colors"></i>
                        <span class="font-semibold text-sm">Access Requests</span>
                    </div>
                    <span id="badge-requests" class="text-xs font-bold bg-amber-500 text-white px-2 py-0.5 rounded-full hidden">0</span>
                </a>
                <a href="TeamLeader_Cabinet.php" class="flex items-center gap-3 px-4 py-3 text-slate-400 hover:bg-slate-800 hover:text-white rounded-xl transition-all group">
                    <i data-lucide="folder-open" class="w-5 h-5 group-hover:text-[#03acfa] transition-colors"></i>
                    <span class="font-semibold text-sm">Team E-Cabinet</span>
                </a>
            </div>

            <div>
                <p class="px-4 text-[11px] font-bold text-slate-600 uppercase tracking-[2px] mb-4">Records</p>
                <a href="TeamLeader_Logs.php" class="flex items-center gap-3 px-4 py-3 text-slate-400 hover:bg-slate-800 hover:text-white rounded-xl transition-all group">
                    <i data-lucide="scroll-text" class="w-5 h-5 group-hover:text-[#03acfa] transition-colors"></i>
                    <span class="font-semibold text-sm">Activity Logs</span>
                </a>
            </div>

            <div>
                <p class="px-4 text-[11px] font-bold text-slate-600 uppercase tracking-[2px] mb-4">Account</p>
                <a href="TeamLeader_Profile.php" class="flex items-center gap-3 px-4 py-3 text-slate-400 hover:bg-slate-800 hover:text-white rounded-xl transition-all group">
                    <i data-lucide="user" class="w-5 h-5 group-hover:text-[#03acfa] transition-colors"></i>
                    <span class="font-semibold text-sm">My Profile</span>
                </a>
            </div>
        </nav>

        <div class="p-6 border-t border-slate-800">
            <button onclick="handleLogout()" class="w-full flex items-center justify-center gap-2 px-4 py-3 text-rose-400 border border-rose-400/20 hover:bg-rose-500 hover:text-white rounded-xl font-bold transition-all text-sm">
                <i data-lucide="log-out" class="w-4 h-4"></i> Log Out
            </button>
        </div>
    </aside>

    <!-- MAIN CONTENT -->
    <main class="flex-1 overflow-y-auto scroll-smooth w-full">
        <div class="lg:hidden bg-white border-b border-slate-200 p-4 flex items-center justify-between sticky top-0 z-30">
            <span class="font-black text-slate-900 uppercase">EuFile Team Leader</span>
            <button onclick="toggleSidebar()" class="p-2 bg-slate-100 rounded-lg"><i data-lucide="menu"></i></button>
        </div>

        <div class="p-6 lg:p-10 max-w-[1600px] mx-auto w-full">
            
            <!-- HEADER -->
            <div class="flex flex-col md:flex-row md:items-end justify-between gap-4 bg-white p-8 rounded-[40px] border border-slate-200 shadow-sm mb-8">
                <div>
                    <h1 id="greetingText" class="text-3xl font-black tracking-tight text-slate-900 mb-2">Team Overview 👋</h1>
                    <div class="flex items-center gap-3">
                        <span id="currentDate" class="text-xs font-bold uppercase tracking-widest text-slate-400"></span>
                        <span class="w-1 h-1 bg-slate-300 rounded-full"></span>
                        <span id="deptBadge" class="text-xs font-bold text-[#03acfa] bg-[#03acfa]/10 px-2 py-1 rounded-md uppercase tracking-tighter">Team Leader Workspace</span>
                    </div>
                </div>
                <button id="refreshBtn" onclick="fetchDashboardData()" class="p-3 bg-white border border-slate-200 text-slate-600 rounded-xl hover:bg-slate-50 shadow-sm transition-all w-fit active:scale-95">
                    <i id="refreshIcon" data-lucide="refresh-cw" class="w-5 h-5"></i>
                </button>
            </div>

            <!-- METRICS CARDS -->
            <div class="grid grid-cols-1 sm:grid-cols-3 gap-6 mb-10">
                <div class="bg-white p-6 rounded-[28px] border border-slate-200 shadow-sm hover:shadow-md transition-all duration-300 group">
                    <div class="flex items-center justify-between mb-4">
                        <div class="w-12 h-12 bg-sky-50 text-[#03acfa] rounded-2xl flex items-center justify-center group-hover:scale-110 transition-transform">
                            <i data-lucide="hard-drive" class="w-6 h-6"></i>
                        </div>
                        <span class="text-[10px] font-black text-[#03acfa] bg-sky-50 px-3 py-1 rounded-full uppercase tracking-wider">Storage</span>
                    </div>
                    <h3 id="statStorage" class="text-3xl font-black text-slate-900 mb-1 tracking-tighter">0 KB</h3>
                    <p class="text-[11px] font-bold text-slate-400 uppercase tracking-widest">Team Storage Used</p>
                </div>

                <div class="bg-white p-6 rounded-[28px] border border-slate-200 shadow-sm hover:shadow-md transition-all duration-300 group">
                    <div class="flex items-center justify-between mb-4">
                        <div class="w-12 h-12 bg-emerald-50 text-emerald-600 rounded-2xl flex items-center justify-center group-hover:scale-110 transition-transform">
                            <i data-lucide="users" class="w-6 h-6"></i>
                        </div>
                        <span class="text-[10px] font-black text-emerald-600 bg-emerald-50 px-3 py-1 rounded-full uppercase tracking-wider">Personnel</span>
                    </div>
                    <h3 id="statTeamMembers" class="text-3xl font-black text-slate-900 mb-1 tracking-tighter">0</h3>
                    <p class="text-[11px] font-bold text-slate-400 uppercase tracking-widest">Team Size</p>
                </div>

                <div class="bg-white p-6 rounded-[28px] border border-slate-200 shadow-sm hover:shadow-md transition-all duration-300 group">
                    <div class="flex items-center justify-between mb-4">
                        <div class="w-12 h-12 bg-amber-50 text-amber-500 rounded-2xl flex items-center justify-center group-hover:scale-110 transition-transform">
                            <i data-lucide="clock" class="w-6 h-6"></i>
                        </div>
                        <span class="text-[10px] font-black text-amber-600 bg-amber-50 px-3 py-1 rounded-full uppercase tracking-wider">Queue</span>
                    </div>
                    <h3 id="statPending" class="text-3xl font-black text-slate-900 mb-1 tracking-tighter">0</h3>
                    <p class="text-[11px] font-bold text-slate-400 uppercase tracking-widest">Pending Endorsements</p>
                </div>
            </div>

            <!-- SECTION: ACTIVITIES & QUICK ACTIONS / CHART -->
            <div class="grid grid-cols-1 lg:grid-cols-3 gap-8 mb-10">
                
                <div class="lg:col-span-2 bg-white rounded-[32px] border border-slate-200 shadow-sm overflow-hidden flex flex-col">
                    <div class="p-8 border-b border-slate-100 flex flex-col xl:flex-row justify-between items-start xl:items-center gap-4">
                        <h2 class="text-sm font-black text-slate-900 uppercase tracking-widest shrink-0">Team Activity Logs</h2>
                        
                        <div class="flex flex-wrap items-center gap-3 w-full xl:w-auto">
                            <div class="relative flex-1 xl:w-60">
                                <i data-lucide="search" class="w-4 h-4 text-slate-400 absolute left-3 top-1/2 -translate-y-1/2"></i>
                                <input type="text" id="logSearch" onkeyup="filterLogs()" placeholder=" Search logs..." class="w-full pl-9 pr-3 py-2.5 bg-slate-50 border border-slate-200 rounded-xl outline-none text-xs font-bold text-slate-900 focus:ring-2 focus:ring-[#03acfa]/20 transition-all">
                            </div>
                            <input type="date" id="logDate" onchange="filterLogs()" class="px-3 py-2.5 bg-slate-50 border border-slate-200 rounded-xl outline-none text-xs font-bold text-slate-900 uppercase tracking-widest focus:ring-2 focus:ring-[#03acfa]/20 transition-all cursor-pointer">
                        </div>
                    </div>

                    <div class="overflow-x-auto flex-1">
                        <table class="w-full text-left">
                            <thead>
                                <tr class="bg-slate-50/50">
                                    <th class="px-8 py-4 text-[11px] font-black text-slate-400 uppercase tracking-widest">Team Member</th>
                                    <th class="px-8 py-4 text-[11px] font-black text-slate-400 uppercase tracking-widest">Action</th>
                                    <th class="px-8 py-4 text-[11px] font-black text-slate-400 uppercase tracking-widest">Document / Item</th>
                                    <th class="px-8 py-4 text-[11px] font-black text-slate-400 uppercase tracking-widest text-right">Date & Time</th>
                                </tr>
                            </thead>
                            <tbody id="activityLogsBody" class="divide-y divide-slate-50">
                                <tr><td colspan="4" class="px-8 py-10 text-center font-black text-slate-300 uppercase text-xs">Loading team logs...</td></tr>
                            </tbody>
                        </table>
                    </div>

                    <div id="logsPagination" class="p-8 bg-slate-50/30 flex items-center justify-between flex-wrap gap-4 mt-auto"></div>
                </div>

                <div class="space-y-8">
                    <div class="bg-white p-8 rounded-[32px] border border-slate-200 shadow-sm">
                        <h2 class="text-sm font-black text-slate-900 uppercase tracking-widest mb-6">Leader Actions</h2>
                        <div class="grid gap-3">
                            <button onclick="window.location.href='TeamLeader_Requests.php'" class="flex items-center gap-3 px-4 py-4 bg-white border border-slate-200 rounded-2xl transition-all duration-300 hover:border-amber-500 hover:shadow-lg hover:-translate-y-0.5 group text-sm font-bold text-slate-700">
                                <div class="w-10 h-10 rounded-xl bg-amber-50 flex items-center justify-center transition-all duration-300 group-hover:bg-amber-500">
                                    <i data-lucide="shield-alert" class="w-5 h-5 text-amber-500 group-hover:text-white"></i>
                                </div>
                                <span>Review & Endorse Requests</span>
                            </button>

                            <button onclick="window.location.href='TeamLeader_Cabinet.php'" class="flex items-center gap-3 px-4 py-4 bg-white border border-slate-200 rounded-2xl transition-all duration-300 hover:border-[#03acfa] hover:shadow-lg hover:-translate-y-0.5 group text-sm font-bold text-slate-700">
                                <div class="w-10 h-10 rounded-xl bg-sky-50 flex items-center justify-center transition-all duration-300 group-hover:bg-[#03acfa]">
                                    <i data-lucide="folder-open" class="w-5 h-5 text-[#03acfa] group-hover:text-white"></i>
                                </div>
                                <span>Manage Team E-Cabinet</span>
                            </button>
                        </div>
                    </div>

                    <div class="bg-white p-8 rounded-[32px] border border-slate-200 shadow-sm">
                        <h2 class="text-sm font-black text-slate-900 uppercase tracking-widest mb-6">Team File Distribution</h2>
                        <div class="h-56"><canvas id="teamStorageChart"></canvas></div>
                    </div>
                </div>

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
        let rawLogs = [];
        let filteredLogs = [];
        let currentLogPage = 1;
        const logsPerPage = 6;

        document.addEventListener('DOMContentLoaded', () => {
            setDynamicGreeting();
            fetchDashboardData();
        });

        function setDynamicGreeting() {
            const date = new Date();
            const hour = date.getHours();
            let greeting = 'Good Evening';
            
            if (hour >= 5 && hour < 12) greeting = 'Good Morning';
            else if (hour >= 12 && hour < 18) greeting = 'Good Afternoon';

            document.getElementById('currentDate').innerText = date.toLocaleDateString('en-US', { weekday: 'long', year: 'numeric', month: 'long', day: 'numeric' });
            document.getElementById('greetingText').innerText = `${greeting}, Team Leader! 👋`;
        }

        async function fetchDashboardData() {
            const refreshIcon = document.getElementById('refreshIcon');
            if (refreshIcon) refreshIcon.classList.add('animate-spin');

            try {
                const res = await fetch('../TeamLeader_Backend/TeamLeader_get_dashboard.php');
                const result = await res.json();

                if (result.status === 'success') {
                    const stats = result.stats;
                    
                    if (result.user_name) {
                        const currentGreeting = document.getElementById('greetingText').innerText.split(',')[0];
                        document.getElementById('greetingText').innerText = `${currentGreeting}, ${result.user_name}! 👋`;
                    }

                    if (result.dept_name) {
                        document.getElementById('deptBadge').innerText = `${result.dept_name} Team Leader`;
                    }
                    
                    document.getElementById('statStorage').innerText = formatSize(stats.total_storage || 0);
                    document.getElementById('statTeamMembers').innerText = stats.team_members || 0;
                    document.getElementById('statPending').innerText = stats.pending_requests || 0;

                    const badge = document.getElementById('badge-requests');
                    if (badge) {
                        if (stats.pending_requests > 0) {
                            badge.innerText = stats.pending_requests;
                            badge.classList.remove('hidden');
                        } else {
                            badge.classList.add('hidden');
                        }
                    }

                    rawLogs = result.team_logs || [];
                    filterLogs(1);
                    renderStorageChart(result.chart_data || []);
                }
            } catch (err) { 
                console.error("Dashboard fetch error:", err); 
            } finally {
                if (refreshIcon) setTimeout(() => refreshIcon.classList.remove('animate-spin'), 500);
            }
        }

        function filterLogs(page = 1) {
            const logSearch = document.getElementById('logSearch')?.value.toLowerCase() || '';
            const logDate = document.getElementById('logDate')?.value || '';

            filteredLogs = rawLogs.filter(log => {
                const userName = (log.user_name || '').toLowerCase();
                const matchesSearch = userName.includes(logSearch) || 
                                      (log.action || '').toLowerCase().includes(logSearch) || 
                                      (log.item_name || '').toLowerCase().includes(logSearch);
                const matchesDate = !logDate || (log.timestamp || '').includes(logDate);
                return matchesSearch && matchesDate;
            });

            currentLogPage = page;
            renderPaginatedLogs();
        }

        function renderPaginatedLogs() {
            const totalPages = Math.ceil(filteredLogs.length / logsPerPage) || 1;
            if (currentLogPage > totalPages) currentLogPage = totalPages;

            const startIndex = (currentLogPage - 1) * logsPerPage;
            const paginatedData = filteredLogs.slice(startIndex, startIndex + logsPerPage);

            renderLogsTable(paginatedData);
            renderLogsPagination(totalPages);
        }

        function renderLogsTable(logs) {
            const tbody = document.getElementById('activityLogsBody');
            if (!logs || logs.length === 0) {
                tbody.innerHTML = '<tr><td colspan="4" class="px-8 py-10 text-center font-black text-slate-300 uppercase text-xs">No team activity found</td></tr>';
                return;
            }

            tbody.innerHTML = logs.map(log => {
                const date = new Date(log.timestamp).toLocaleString();
                const userName = log.user_name || 'Team Member';
                return `
                    <tr class="hover:bg-slate-50 transition-colors group">
                        <td class="px-8 py-5 text-sm font-black text-slate-900 uppercase tracking-tight">${userName}</td>
                        <td class="px-8 py-5">
                            <span class="text-[10px] font-black bg-slate-100 text-slate-500 px-2 py-1 rounded-md uppercase">${log.action}</span>
                        </td>
                        <td class="px-8 py-5 text-sm font-bold text-slate-700 italic">"${log.item_name || '-'}"</td>
                        <td class="px-8 py-5 text-[11px] font-bold text-slate-400 text-right uppercase tracking-widest">${date}</td>
                    </tr>`;
            }).join('');
        }

        function renderLogsPagination(totalPages) {
            const pagContainer = document.getElementById('logsPagination');
            
            if (!filteredLogs.length) {
                pagContainer.innerHTML = '';
                return;
            }

            pagContainer.innerHTML = `
                <p class="text-[10px] font-black text-slate-400 uppercase tracking-widest">Page ${currentLogPage} of ${totalPages}</p>
                <div class="flex gap-2">
                    <button onclick="filterLogs(${currentLogPage - 1})" ${currentLogPage === 1 ? 'disabled' : ''} class="p-2 border border-slate-200 rounded-lg hover:bg-white transition-all disabled:opacity-20">
                        <i data-lucide="chevron-left" class="w-4 h-4"></i>
                    </button>
                    <button onclick="filterLogs(${currentLogPage + 1})" ${currentLogPage >= totalPages ? 'disabled' : ''} class="p-2 border border-slate-200 rounded-lg hover:bg-white transition-all disabled:opacity-20">
                        <i data-lucide="chevron-right" class="w-4 h-4"></i>
                    </button>
                </div>
            `;
            lucide.createIcons();
        }

        function renderStorageChart(chartData) {
            const labels = chartData.map(d => d.name);
            const data = chartData.map(d => d.count);
            const isEmpty = data.length === 0 || data.every(v => v === 0);

            const chartCanvas = document.getElementById('teamStorageChart');
            let existingChart = Chart.getChart(chartCanvas);
            if (existingChart) existingChart.destroy();

            new Chart(chartCanvas, {
                type: 'doughnut',
                data: {
                    labels: isEmpty ? ['No Files'] : labels,
                    datasets: [{
                        data: isEmpty ? [1] : data,
                        backgroundColor: isEmpty 
                            ? ['#f1f5f9'] 
                            : ['#03acfa', '#10b981', '#f59e0b', '#a855f7', '#ef4444', '#ec4899'],
                        borderWidth: 0,
                        hoverOffset: isEmpty ? 0 : 10
                    }]
                },
                options: { 
                    responsive: true, 
                    maintainAspectRatio: false, 
                    cutout: '75%',
                    layout: { padding: { bottom: 20 } },
                    plugins: { 
                        legend: { 
                            position: 'bottom', 
                            labels: { usePointStyle: true, padding: 15, font: { weight: 'bold', size: 10, family: 'Inter' } } 
                        },
                        tooltip: { enabled: !isEmpty }
                    }
                }
            });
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

        function toggleSidebar() { document.getElementById('sidebar').classList.toggle('open'); document.getElementById('overlay').classList.toggle('hidden'); }
        function handleLogout() { document.getElementById('logoutModal').classList.remove('hidden'); document.getElementById('logoutModal').classList.add('flex'); }
        function closeLogoutModal() { document.getElementById('logoutModal').classList.add('hidden'); document.getElementById('logoutModal').classList.remove('flex'); }
    </script>
</body>
</html>