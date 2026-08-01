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
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>Requests | EuFile Manager</title>
    <link href="../styles.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800;900&display=swap" rel="stylesheet">
    <script src="https://unpkg.com/lucide@latest"></script>
    <style>
        body { font-family: 'Inter', sans-serif; }
        ::-webkit-scrollbar { width: 6px; }
        ::-webkit-scrollbar-track { background: transparent; }
        ::-webkit-scrollbar-thumb { background: #e2e8f0; border-radius: 10px; }
        #sidebar { transition: transform 0.3s ease-in-out; }
        @media (max-width: 1024px) { #sidebar { transform: translateX(-100%); } #sidebar.open { transform: translateX(0); } }
        #sysModalOverlay { display: none; position: fixed; inset: 0; background: rgba(15, 23, 42, 0.6); backdrop-filter: blur(4px); z-index: 50000; align-items: center; justify-content: center; }
        .sys-modal { background: white; width: 100%; max-width: 400px; border-radius: 32px; padding: 40px; box-shadow: 0 25px 50px -12px rgba(0,0,0,0.25); }
        #bulkActionsBar { transition: all 0.5s cubic-bezier(0.18, 0.89, 0.32, 1.28); backdrop-filter: blur(16px); }
        .custom-checkbox {
            appearance: none; -webkit-appearance: none; background-color: white; background-position: center; background-repeat: no-repeat; background-size: 0% 0%; transition: background-size 0.18s cubic-bezier(0.18, 0.89, 0.32, 1.28), background-color 0.18s ease, border-color 0.18s ease, box-shadow 0.18s ease;
        }
        .custom-checkbox:hover { border-color: #03acfa; }
        .custom-checkbox:focus-visible { outline: none; box-shadow: 0 0 0 4px rgba(3, 172, 250, 0.15); }
        .custom-checkbox:checked { background-color: #03acfa; border-color: #03acfa; background-size: 65% 65%; box-shadow: 0 4px 10px -2px rgba(3, 172, 250, 0.5); background-image: url('data:image/svg+xml;utf8,<svg viewBox="0 0 16 16" fill="white" xmlns="http://www.w3.org/2000/svg"><path d="M12.207 4.793a1 1 0 010 1.414l-5 5a1 1 0 01-1.414 0l-2-2a1 1 0 011.414-1.414L6.5 9.086l4.293-4.293a1 1 0 011.414 0z"/></svg>'); }
        @keyframes toast-in { from { transform: translateX(100%); opacity: 0; } to { transform: translateX(0); opacity: 1; } }
        .animate-toast { animation: toast-in 0.4s cubic-bezier(0.18, 0.89, 0.32, 1.28) forwards; }

        .printable-form-container { font-family: Arial, sans-serif; font-size: 11pt; color: #000000; }
        .form-row { display: flex; margin-bottom: 16px; align-items: baseline; }
        .form-label-col { width: 170px; font-weight: bold; font-size: 10.5pt; flex-shrink: 0; color: #1e293b; }
        .form-input-col { flex-grow: 1; }
        @media print {
            body * { visibility: hidden; }
            #printableFormArea, #printableFormArea * { visibility: visible; }
            #printableFormArea { position: absolute; left: 0; top: 0; width: 100%; padding: 20px; border: none !important; box-shadow: none !important; }
            .no-print { display: none !important; }
        }
    </style>
</head>
<body class="bg-slate-50 text-slate-900 flex h-screen overflow-hidden">

    <div id="overlay" onclick="toggleSidebar()" class="fixed inset-0 bg-black/50 z-40 hidden lg:hidden"></div>

    <aside id="sidebar" class="fixed lg:static w-72 bg-[#00001e] text-white flex flex-col h-full z-50 shrink-0 overflow-y-auto border-r border-white/5">
        <div class="p-8 flex items-center justify-between">
            <div class="flex items-center gap-3">
                <div class="w-10 h-10 flex items-center justify-center">
                    <img src="../EUGRACE_LOGO-removebg-preview.png" alt="EuFile Logo" class="w-full h-full object-contain mix-blend-screen">
                </div>
                <div class="flex flex-col">
                    <span class="font-black text-xl tracking-tight text-white uppercase leading-none">EuFile</span>
                    <span class="text-[9px] font-bold text-slate-500 uppercase tracking-[1px] mt-1">Manager Panel</span>
                </div>
            </div>
            <button onclick="toggleSidebar()" class="lg:hidden text-slate-400 p-1 hover:text-white">
                <i data-lucide="x" class="w-6 h-6"></i>
            </button>
        </div>

        <nav class="flex-1 px-4 space-y-8 pt-4">
            <div>
                <p class="px-4 text-[11px] font-bold text-slate-600 uppercase tracking-[2px] mb-4">Workspace</p>
                <a href="Manager_Dashboard.php" class="flex items-center gap-3 px-4 py-3 text-slate-400 hover:bg-slate-800 hover:text-white rounded-xl transition-all group">
                    <i data-lucide="layout-dashboard" class="w-5 h-5 group-hover:text-[#03acfa] transition-colors"></i>
                    <span class="font-semibold text-sm">Dashboard</span>
                </a>
                <a href="Manager_Requests.php" class="flex items-center justify-between px-4 py-3 bg-[#03acfa] text-white rounded-xl shadow-md shadow-[#03acfa]/20 transition-all group">
                    <div class="flex items-center gap-3">
                        <i data-lucide="shield-check" class="w-5 h-5"></i>
                        <span class="font-semibold text-sm">Access Requests</span>
                    </div>
                    <span id="badge-requests" class="hidden">0</span>
                </a>
                <a href="Manager_Cabinet.php" class="flex items-center gap-3 px-4 py-3 text-slate-400 hover:bg-slate-800 hover:text-white rounded-xl transition-all group">
                    <i data-lucide="folder-open" class="w-5 h-5 group-hover:text-[#03acfa] transition-colors"></i>
                    <span class="font-semibold text-sm">Department E-Cabinet</span>
                </a>
            </div>

            <div>
                <p class="px-4 text-[11px] font-bold text-slate-600 uppercase tracking-[2px] mb-4">Records & Analytics</p>
                <a href="Manager_Reports.php" class="flex items-center gap-3 px-4 py-3 text-slate-400 hover:bg-slate-800 hover:text-white rounded-xl transition-all group">
                    <i data-lucide="bar-chart-3" class="w-5 h-5 group-hover:text-[#03acfa] transition-colors"></i>
                    <span class="font-semibold text-sm">Reports</span>
                </a>
                <a href="Manager_Logs.php" class="flex items-center gap-3 px-4 py-3 text-slate-400 hover:bg-slate-800 hover:text-white rounded-xl transition-all group">
                    <i data-lucide="scroll-text" class="w-5 h-5 group-hover:text-[#03acfa] transition-colors"></i>
                    <span class="font-semibold text-sm">Activity Logs</span>
                </a>
                <a href="Manager_Archive.php" class="flex items-center gap-3 px-4 py-3 text-slate-400 hover:bg-slate-800 hover:text-white rounded-xl transition-all group">
                    <i data-lucide="archive-restore" class="w-5 h-5 group-hover:text-[#03acfa] transition-colors"></i>
                    <span class="font-semibold text-sm">Archives</span>
                </a>
                <a href="Manager_Trash.php" class="flex items-center gap-3 px-4 py-3 text-slate-400 hover:bg-slate-800 hover:text-white rounded-xl transition-all group">
                    <i data-lucide="trash-2" class="w-5 h-5 group-hover:text-[#03acfa] transition-colors"></i>
                    <span class="font-semibold text-sm">Trash Bin</span>
                </a>
            </div>

            <div>
                <p class="px-4 text-[11px] font-bold text-slate-600 uppercase tracking-[2px] mb-4">Account</p>
                <a href="Manager_Profile.php" class="flex items-center gap-3 px-4 py-3 text-slate-400 hover:bg-slate-800 hover:text-white rounded-xl transition-all group">
                    <i data-lucide="user" class="w-5 h-5 group-hover:text-[#03acfa] transition-colors"></i>
                    <span class="font-semibold text-sm">My Profile</span>
                </a>
            </div>
        </nav>

        <div class="p-6 border-t border-slate-800">
            <button onclick="handleLogout()" class="w-full flex items-center justify-center gap-2 px-4 py-3 text-rose-400 border border-rose-400/20 hover:bg-rose-500 hover:text-white rounded-xl font-bold transition-all text-sm">
                <i data-lucide="log-out" class="w-4 h-4"></i>
                Log Out
            </button>
        </div>
    </aside>

    <main class="flex-1 overflow-y-auto scroll-smooth w-full relative">
        <div class="lg:hidden bg-white border-b border-slate-200 p-4 flex items-center justify-between sticky top-0 z-30">
            <span class="font-black text-slate-900 uppercase">EuFile Manager</span>
            <button onclick="toggleSidebar()" class="p-2 bg-slate-100 rounded-lg"><i data-lucide="menu"></i></button>
        </div>

        <div class="p-6 lg:p-12 max-w-[1600px] mx-auto w-full">
            <div class="flex items-center gap-6 border-b border-slate-200 mb-8">
                <button onclick="switchTab('mine')" id="tab-mine" class="px-6 py-4 text-sm font-black uppercase tracking-widest border-b-2 border-[#03acfa] text-[#03acfa] transition-all">My Requests</button>
                <button onclick="switchTab('department')" id="tab-department" class="px-6 py-4 text-sm font-black uppercase tracking-widest border-b-2 border-transparent text-slate-400 hover:text-slate-600 transition-all">Department Requests</button>
            </div>

            <div class="flex flex-col xl:flex-row xl:items-end justify-between gap-8 bg-white p-8 rounded-[40px] border border-slate-200 shadow-sm mb-6">
                <div>
                    <h1 id="pageTitle" class="text-3xl font-black tracking-tight text-slate-900 mb-2 uppercase leading-none">My Access Requests</h1>
                    <div class="flex items-center gap-3">
                        <span id="pageSubtitle" class="text-[10px] font-black text-[#03acfa] bg-[#03acfa]/10 px-3 py-1.5 rounded-lg uppercase tracking-widest">Track your file requests</span>
                    </div>
                </div>

                <div class="flex flex-wrap items-center justify-end gap-4 w-full xl:w-auto">
                    <button id="requestBtn" onclick="openRequestModal()" class="px-6 py-3.5 bg-[#03acfa] text-white rounded-2xl font-black text-xs uppercase tracking-widest shadow-lg shadow-[#03acfa]/20 hover:-translate-y-1 transition-all flex items-center gap-2 shrink-0">
                        <i data-lucide="plus" class="w-4 h-4"></i> Request Access
                    </button>

                    <select id="statusFilter" onchange="applyFilters()" class="px-5 py-3 bg-white border border-slate-200 rounded-xl text-sm font-bold outline-none text-slate-600 focus:ring-4 focus:ring-[#03acfa]/10 transition-all shadow-sm appearance-none cursor-pointer shrink-0">
                        <option value="all">All Status</option>
                        <option value="pending">Pending</option>
                        <option value="approved">Approved</option>
                        <option value="denied">Denied</option>
                        <option value="expired">Expired</option>
                    </select>

                    <div class="relative flex-1 min-w-[180px] sm:flex-none sm:w-64">
                        <i data-lucide="search" class="absolute left-4 top-1/2 -translate-y-1/2 w-4 h-4 text-slate-400"></i>
                        <input type="text" id="requestSearch" onkeyup="applyFilters()" placeholder="Search" class="w-full pl-11 pr-4 py-3 bg-white border border-slate-200 rounded-xl text-sm font-bold outline-none focus:ring-4 focus:ring-[#03acfa]/10 transition-all shadow-sm">
                    </div>

                    <button onclick="fetchRequestsData()" class="p-3.5 bg-white border border-slate-200 text-slate-600 rounded-2xl hover:bg-slate-50 transition-all active:scale-95 shadow-sm shrink-0">
                        <i id="refreshIcon" data-lucide="refresh-cw" class="w-5 h-5"></i>
                    </button>
                </div>
            </div>

            <div id="deptCards" class="grid grid-cols-1 sm:grid-cols-3 gap-8 mb-8 hidden">
                <div class="bg-white p-6 rounded-[32px] border border-slate-200 shadow-sm"><p class="text-[11px] font-black text-slate-400 uppercase tracking-widest mb-2">Pending</p><h3 id="countPending" class="text-3xl font-black text-amber-500">0</h3></div>
                <div class="bg-white p-6 rounded-[32px] border border-slate-200 shadow-sm"><p class="text-[11px] font-black text-slate-400 uppercase tracking-widest mb-2">Approved</p><h3 id="countApproved" class="text-3xl font-black text-emerald-500">0</h3></div>
                <div class="bg-white p-6 rounded-[32px] border border-slate-200 shadow-sm"><p class="text-[11px] font-black text-slate-400 uppercase tracking-widest mb-2">Declined</p><h3 id="countDeclined" class="text-3xl font-black text-rose-500">0</h3></div>
            </div>

            <div class="bg-white rounded-[40px] border border-slate-200 shadow-sm overflow-hidden mb-6">
                <div class="overflow-x-auto">
                    <table class="w-full text-left min-w-[1000px]">
                        <thead class="bg-slate-50/50">
                            <tr>
                                <th class="px-8 py-6 text-[10px] font-black text-slate-400 uppercase tracking-widest w-20 text-center border-b border-slate-100">
                                    <input type="checkbox" id="selectAll" onclick="toggleSelectAll()" class="custom-checkbox w-5 h-5 rounded-lg border-2 border-slate-300 cursor-pointer">
                                </th>
                                <th id="colTarget" class="px-8 py-6 text-[10px] font-black text-slate-400 uppercase tracking-widest border-b border-slate-100">Target File</th>
                                <th id="colDept" class="px-8 py-6 text-[10px] font-black text-slate-400 uppercase tracking-widest border-b border-slate-100">Department</th>
                                <th class="px-8 py-6 text-[10px] font-black text-slate-400 uppercase tracking-widest border-b border-slate-100">Date Requested</th>
                                <th class="px-8 py-6 text-[10px] font-black text-slate-400 uppercase tracking-widest border-b border-slate-100">Reason</th>
                                <th class="px-8 py-6 text-[10px] font-black text-slate-400 uppercase tracking-widest border-b border-slate-100 text-center">Status</th>
                                <th id="colAction" class="px-8 py-6 text-[10px] font-black text-slate-400 uppercase tracking-widest border-b border-slate-100 text-right">Action</th>
                            </tr>
                        </thead>
                        <tbody id="requestsBody" class="divide-y divide-slate-50">
                            <tr><td colspan="7" class="p-24 text-center font-black text-slate-200 uppercase tracking-widest text-xs">Loading requests...</td></tr>
                        </tbody>
                    </table>
                </div>
            </div>

            <div id="paginationContainer" class="flex justify-between items-center w-full py-6 px-4"></div>
        </div>

        <div id="bulkActionsBar" class="fixed bottom-10 left-1/2 -translate-x-1/2 bg-slate-900/90 text-white px-10 py-5 rounded-[32px] shadow-2xl z-[100] flex items-center gap-10 translate-y-[200%] opacity-0 border border-white/20">
            <div class="flex items-center gap-4 pr-10 border-r border-white/10">
                <div class="w-10 h-10 bg-[#03acfa] text-white rounded-full flex items-center justify-center font-black text-sm" id="selectedCount">0</div>
                <div class="text-left font-sans">
                    <p class="text-[10px] font-black uppercase tracking-widest text-[#03acfa]">Batch Protocol</p>
                    <p class="text-xs font-bold text-slate-300 italic">Requests Selected</p>
                </div>
            </div>
            <div id="mineActions" class="flex items-center gap-3">
                <button onclick="bulkDownload()" class="px-6 py-2.5 bg-emerald-500 text-white rounded-xl text-[10px] font-black uppercase tracking-widest shadow-lg">Download</button>
                <button onclick="bulkDeleteConfirm()" class="px-6 py-2.5 bg-rose-500 text-white rounded-xl text-[10px] font-black uppercase tracking-widest shadow-lg">Delete</button>
                <button onclick="clearSelection()" class="px-4 py-2 text-slate-400 hover:text-white text-[10px] font-black uppercase tracking-widest">Cancel</button>
            </div>
            <div id="deptActions" class="flex items-center gap-3 hidden">
                <button onclick="batchDeptAction('approved')" class="px-6 py-2.5 bg-emerald-500 text-white rounded-xl text-[10px] font-black uppercase tracking-widest shadow-lg">Approve</button>
                <button onclick="batchDeptAction('denied')" class="px-6 py-2.5 bg-rose-500 text-white rounded-xl text-[10px] font-black uppercase tracking-widest shadow-lg">Decline</button>
                <button onclick="clearSelection()" class="px-4 py-2 text-slate-400 hover:text-white text-[10px] font-black uppercase tracking-widest">Cancel</button>
            </div>
        </div>
    </main>

    <!-- CORPORATE DOCUMENT REQUEST FORM MODAL -->
    <div id="requestModal" class="fixed inset-0 bg-slate-900/60 backdrop-blur-md hidden items-center justify-center z-[2000] p-4 overflow-y-auto">
        <div id="printableFormArea" class="bg-white rounded-[32px] p-8 lg:p-10 w-full max-w-2xl shadow-2xl animate-toast my-auto border border-slate-200">
            <form id="requestForm" class="printable-form-container space-y-4">
                <div class="text-center border-b border-slate-200 pb-4 mb-6">
                    <h2 class="text-xl font-black text-slate-900 uppercase tracking-wide">Document Request Form</h2>
                </div>

                <div class="form-row">
                    <div class="form-label-col">Request No.</div>
                    <div class="form-input-col"><input type="text" class="w-full px-4 py-2 bg-slate-50 border border-slate-200 rounded-lg font-bold text-xs text-slate-500 outline-none" readonly value="AUTO-GENERATED"></div>
                </div>

                <div class="form-row">
                    <div class="form-label-col">Date</div>
                    <div class="form-input-col"><input type="text" id="formCurrentDate" class="w-full px-4 py-2 bg-slate-50 border border-slate-200 rounded-lg font-bold text-xs text-slate-500 outline-none" readonly></div>
                </div>

                <div class="form-row">
                    <div class="form-label-col">Name of Requestor</div>
                    <div class="form-input-col"><input type="text" id="formRequestorName" class="w-full px-4 py-2 bg-slate-50 border border-slate-200 rounded-lg font-bold text-xs text-slate-500 outline-none" readonly placeholder="Loading name..."></div>
                </div>

                <div class="form-row">
                    <div class="form-label-col">Office / Department</div>
                    <div class="form-input-col">
                        <select name="dept_id" id="deptSelect" class="w-full px-4 py-2.5 bg-slate-50 border border-slate-200 rounded-lg font-bold text-xs text-slate-800 outline-none focus:ring-2 focus:ring-[#03acfa]/20 transition-all" required>
                            <option value="" disabled selected>Select Department</option>
                        </select>
                    </div>
                </div>

                <div class="form-row">
                    <div class="form-label-col">Document Requested</div>
                    <div class="form-input-col">
                        <select name="file_id" id="fileSelect" class="w-full px-4 py-2.5 bg-slate-50 border border-slate-200 rounded-lg font-bold text-xs text-slate-800 outline-none focus:ring-2 focus:ring-[#03acfa]/20 transition-all" required disabled>
                            <option value="" disabled selected>Select department first...</option>
                        </select>
                        <input type="hidden" name="file_name" id="hiddenFileName">
                    </div>
                </div>

                <div class="form-row">
                    <div class="form-label-col">Purpose</div>
                    <div class="form-input-col">
                        <textarea name="reason" rows="2" placeholder="State purpose..." class="w-full px-4 py-2 bg-slate-50 border border-slate-200 rounded-lg font-bold text-xs text-slate-800 outline-none focus:ring-2 focus:ring-[#03acfa]/20 transition-all resize-none" required></textarea>
                    </div>
                </div>

                <div class="form-row">
                    <div class="form-label-col">Priority</div>
                    <div class="form-input-col flex items-center gap-6 pt-1">
                        <label class="inline-flex items-center gap-2 cursor-pointer"><input type="radio" name="priority" value="Low" class="w-4 h-4 text-[#03acfa]" checked><span class="text-xs font-bold text-slate-700">Low</span></label>
                        <label class="inline-flex items-center gap-2 cursor-pointer"><input type="radio" name="priority" value="Medium" class="w-4 h-4 text-[#03acfa]"><span class="text-xs font-bold text-slate-700">Medium</span></label>
                        <label class="inline-flex items-center gap-2 cursor-pointer"><input type="radio" name="priority" value="High" class="w-4 h-4 text-[#03acfa]"><span class="text-xs font-bold text-slate-700">High</span></label>
                        <label class="inline-flex items-center gap-2 cursor-pointer"><input type="radio" name="priority" value="Urgent" class="w-4 h-4 text-[#03acfa]"><span class="text-xs font-bold text-slate-700">Urgent</span></label>
                    </div>
                </div>

                <div class="form-row">
                    <div class="form-label-col">Date Needed</div>
                    <div class="form-input-col"><input type="date" name="date_needed" id="dateNeeded" class="w-full px-4 py-2 bg-slate-50 border border-slate-200 rounded-lg font-bold text-xs text-slate-800 outline-none cursor-pointer"></div>
                </div>

                <div class="form-row">
                    <div class="form-label-col">Remarks</div>
                    <div class="form-input-col"><input type="text" name="remarks" placeholder="Additional notes..." class="w-full px-4 py-2 bg-slate-50 border border-slate-200 rounded-lg font-bold text-xs text-slate-800 outline-none"></div>
                </div>

                <div class="flex gap-3 pt-6 border-t border-slate-100 no-print">
                    <button type="button" onclick="window.print()" class="px-5 py-3.5 bg-slate-100 text-slate-700 rounded-xl font-black text-xs uppercase tracking-wider hover:bg-slate-200 transition-all flex items-center gap-2"><i data-lucide="printer" class="w-4 h-4"></i> Print</button>
                    <button type="button" onclick="closeRequestModal()" class="flex-1 py-3.5 bg-white border border-slate-200 text-slate-500 rounded-xl font-black text-xs uppercase tracking-wider hover:bg-slate-50 transition-all">Cancel</button>
                    <button type="submit" class="flex-1 py-3.5 bg-[#03acfa] text-white rounded-xl font-black text-xs uppercase tracking-wider shadow-lg shadow-[#03acfa]/20 hover:bg-sky-500 transition-all active:scale-95">Submit Request</button>
                </div>
            </form>
        </div>
    </div>

    <!-- System Modal -->
    <div id="sysModalOverlay" class="flex">
        <div class="sys-modal animate-toast">
            <div id="modalIcon" class="w-16 h-16 bg-slate-100 rounded-2xl flex items-center justify-center mx-auto mb-6"></div>
            <h3 id="sysModalTitle" class="text-xl font-black text-slate-900 text-center uppercase mb-4">Notice</h3>
            <p id="sysModalMsg" class="text-sm font-bold text-slate-500 text-center mb-10"></p>
            <div id="modalButtons" class="flex gap-4"></div>
        </div>
    </div>

    <!-- LOGOUT MODAL -->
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

    <div id="toastContainer" class="fixed top-8 right-8 z-[30000] flex flex-col gap-4 w-80 font-sans"></div>

    <script src="../common.js"></script>
    <script>
        const sysModal = {
            overlay: document.getElementById('sysModalOverlay'),
            title: document.getElementById('sysModalTitle'),
            msg: document.getElementById('sysModalMsg'),
            icon: document.getElementById('modalIcon'),
            btnContainer: document.getElementById('modalButtons'),
            show(config) {
                this.title.innerText = config.title || 'Notice';
                this.msg.innerText = config.message || '';
                this.icon.innerHTML = `<i data-lucide="${config.icon || 'info'}" class="w-8 h-8 ${config.iconColor || 'text-[#03acfa]'}"></i>`;
                this.btnContainer.innerHTML = '';
                if(config.type === 'confirm') {
                    const cancelBtn = document.createElement('button');
                    cancelBtn.className = 'flex-1 py-4 bg-white border border-slate-200 text-slate-500 rounded-2xl font-black text-xs uppercase tracking-widest';
                    cancelBtn.innerText = 'Cancel';
                    cancelBtn.onclick = () => { this.close(); if(config.onCancel) config.onCancel(); };
                    this.btnContainer.appendChild(cancelBtn);
                }
                const confirmBtn = document.createElement('button');
                confirmBtn.className = `flex-1 py-4 ${config.danger ? 'bg-rose-500' : 'bg-[#03acfa]'} text-white rounded-2xl font-black text-xs uppercase tracking-widest shadow-xl`;
                confirmBtn.innerText = config.confirmText || 'Confirm';
                confirmBtn.onclick = () => { this.close(); if(config.onConfirm) config.onConfirm(); };
                this.btnContainer.appendChild(confirmBtn);
                this.overlay.style.display = 'flex';
                lucide.createIcons();
            },
            close() { this.overlay.style.display = 'none'; }
        };

        function showToast(message, type = "success") {
            const container = document.getElementById("toastContainer");
            const toast = document.createElement("div");
            const styles = { success: 'bg-white border-emerald-500 text-emerald-700', error: 'bg-white border-rose-500 text-rose-700' };
            toast.className = `p-4 rounded-[24px] border-l-4 shadow-xl flex items-center gap-4 animate-toast ${styles[type] || styles.success} font-sans`;
            toast.innerHTML = `<i data-lucide="${type === 'success' ? 'check-circle' : 'alert-circle'}" class="w-6 h-6 shrink-0"></i><span class="text-[10px] font-black uppercase tracking-[2px] leading-none">${message}</span>`;
            container.appendChild(toast); lucide.createIcons();
            setTimeout(() => { toast.classList.add('opacity-0', '-translate-y-4', 'transition-all', 'duration-500'); setTimeout(() => toast.remove(), 500); }, 3500);
        }

        let state = { currentTab: 'mine', mine: [], department: [], filteredMine: [], filteredDepartment: [], currentPage: 1, limit: 10 };
        let selectedItems = new Set();
        let globalDepartments = [];

        document.addEventListener("DOMContentLoaded", () => {
            sysModal.close();
            lucide.createIcons();
            fetchRequestsData();
            loadRequestorProfile();
        });

        async function loadRequestorProfile() {
            try {
                const res = await fetch('../Manager_Backend/Manager_get_profile.php');
                const data = await res.json();
                if (data.status === 'success' && data.user) {
                    document.getElementById('formRequestorName').value = `${data.user.first_name || ''} ${data.user.last_name || ''}`.toUpperCase();
                }
            } catch(e) {}
            const now = new Date();
            document.getElementById('formCurrentDate').value = now.toLocaleDateString('en-US', { year: 'numeric', month: 'long', day: 'numeric' });
        }

        function switchTab(tab) {
            state.currentTab = tab;
            state.currentPage = 1;
            selectedItems.clear();
            
            document.getElementById('tab-mine').className = tab === 'mine' ? "px-6 py-4 text-sm font-black uppercase tracking-widest border-b-2 border-[#03acfa] text-[#03acfa] transition-all" : "px-6 py-4 text-sm font-black uppercase tracking-widest border-b-2 border-transparent text-slate-400 hover:text-slate-600 transition-all";
            document.getElementById('tab-department').className = tab === 'department' ? "px-6 py-4 text-sm font-black uppercase tracking-widest border-b-2 border-[#03acfa] text-[#03acfa] transition-all" : "px-6 py-4 text-sm font-black uppercase tracking-widest border-b-2 border-transparent text-slate-400 hover:text-slate-600 transition-all";
            
            document.getElementById('pageTitle').innerText = tab === 'mine' ? 'My Access Requests' : 'Department Access Requests';
            document.getElementById('pageSubtitle').innerText = tab === 'mine' ? 'Track your file requests' : 'Approve or Decline Department Requests';
            
            document.getElementById('requestBtn').classList.toggle('hidden', tab !== 'mine');
            document.getElementById('deptCards').classList.toggle('hidden', tab !== 'department');
            
            document.getElementById('mineActions').classList.toggle('hidden', tab !== 'mine');
            document.getElementById('deptActions').classList.toggle('hidden', tab !== 'department');

            const filter = document.getElementById('statusFilter');
            filter.innerHTML = tab === 'mine' 
                ? '<option value="all">All Status</option><option value="pending">Pending</option><option value="approved">Approved</option><option value="denied">Denied</option><option value="expired">Expired</option>'
                : '<option value="all">All Status</option><option value="pending">Pending</option><option value="approved">Approved</option><option value="denied">Denied</option>';

            document.getElementById('colTarget').innerText = tab === 'mine' ? 'Target File' : 'Requester / Target File';
            document.getElementById('colDept').classList.toggle('hidden', tab !== 'mine');

            applyFilters();
        }

        async function fetchRequestsData() {
            const refreshIcon = document.getElementById('refreshIcon');
            if(refreshIcon) refreshIcon.classList.add('animate-spin');
            
            try {
                const res = await fetch('../Manager_Backend/Manager_get_requests.php');
                const result = await res.json();

                if (result.status === "success") {
                    state.mine = result.mine || [];
                    state.department = result.department || [];
                    globalDepartments = result.departments || [];

                    const deptSelect = document.getElementById("deptSelect");
                    if (deptSelect && deptSelect.options.length <= 1) {
                        deptSelect.innerHTML = '<option value="" disabled selected>Select Department</option>' + 
                            globalDepartments.map(dept => `<option value="${dept.id}">${dept.name}</option>`).join('');
                    }

                    document.getElementById('countPending').innerText = state.department.filter(r => r.status === 'pending').length;
                    document.getElementById('countApproved').innerText = state.department.filter(r => r.status === 'approved').length;
                    document.getElementById('countDeclined').innerText = state.department.filter(r => r.status === 'denied' || r.status === 'declined').length;

                    applyFilters();
                }
            } catch (err) { showToast("Failed to connect to server.", "error"); } 
            finally { setTimeout(() => { if(refreshIcon) refreshIcon.classList.remove('animate-spin'); }, 500); }
        }

        function applyFilters() {
            const query = (document.getElementById('requestSearch')?.value || '').toLowerCase();
            const statusFilterVal = (document.getElementById('statusFilter')?.value || 'all').toLowerCase();
            const isMine = state.currentTab === 'mine';
            const sourceArray = isMine ? state.mine : state.department;

            const filtered = sourceArray.filter(req => {
                const searchStr = isMine ? `${req.target_file_name} ${req.dept_name} ${req.reason}` : `${req.target_file_name} ${req.user_name} ${req.user_dept || ''} ${req.reason}`;
                const searchMatch = searchStr.toLowerCase().includes(query);

                let currentStatus = '';
                if (isMine) {
                    currentStatus = req.status ? req.status.toLowerCase() : '';
                    if (req.current_status === 'Expired') currentStatus = 'expired';
                } else {
                    currentStatus = req.status ? req.status.toLowerCase() : '';
                }

                if (currentStatus === 'declined') currentStatus = 'denied';
                const filterVal = statusFilterVal === 'declined' ? 'denied' : statusFilterVal;

                const statusMatch = filterVal === 'all' || currentStatus === filterVal;
                return searchMatch && statusMatch;
            });

            if (isMine) state.filteredMine = filtered;
            else state.filteredDepartment = filtered;

            state.currentPage = 1;
            selectedItems.clear();
            renderTable();
        }

        function renderTable() {
            const tbody = document.getElementById("requestsBody");
            const isMine = state.currentTab === 'mine';
            const activeData = isMine ? state.filteredMine : state.filteredDepartment;
            const paginated = activeData.slice((state.currentPage - 1) * state.limit, state.currentPage * state.limit);

            if (!paginated.length) {
                tbody.innerHTML = `<tr><td colspan="7" class="p-24 text-center font-black text-slate-200 uppercase tracking-widest text-xs">No requests found</td></tr>`;
                lucide.createIcons(); renderPagination(); updateSelectionUI(); return;
            }

            tbody.innerHTML = paginated.map(req => {
                const isSelected = selectedItems.has(req.id);
                
                if (isMine) {
                    const rawStatus = req.status ? req.status.toLowerCase() : '';
                    const isExpired = req.current_status === 'Expired';
                    let badgeClass = 'bg-amber-100 text-amber-600', actionBtn = '<span class="text-[10px] font-black text-slate-400 uppercase tracking-widest">Waiting...</span>', displayStatus = req.status;

                    if (isExpired) { badgeClass = 'bg-rose-100 text-rose-600'; displayStatus = 'Expired'; actionBtn = '<span class="text-[10px] font-black text-rose-500 uppercase tracking-widest">Closed</span>'; } 
                    else if (rawStatus === 'approved') { badgeClass = 'bg-emerald-100 text-emerald-600'; actionBtn = `<button class="px-5 py-2.5 bg-emerald-500 text-white rounded-xl text-[10px] font-black uppercase tracking-widest shadow-md" onclick="event.stopPropagation(); accessFile('${req.storage_name}')">Access</button>`; } 
                    else if (rawStatus === 'denied' || rawStatus === 'declined') { badgeClass = 'bg-slate-100 text-slate-500'; displayStatus = 'Denied'; actionBtn = '<span class="text-[10px] font-black text-slate-500 uppercase tracking-widest">Closed</span>'; }

                    return `<tr class="hover:bg-slate-50 transition-colors group cursor-pointer ${isSelected ? 'bg-indigo-50/70' : ''}" data-id="${req.id}" onclick="toggleSelect(${req.id}, event)">
                        <td class="px-8 py-6 text-center"><input type="checkbox" onclick="event.stopPropagation(); toggleSelect(${req.id}, event)" class="custom-checkbox w-5 h-5 rounded-lg border-2 border-slate-300" ${isSelected ? 'checked' : ''}></td>
                        <td class="px-8 py-6"><span class="text-xs font-black text-slate-900 uppercase tracking-tight">${req.target_file_name}</span></td>
                        <td class="px-8 py-6 text-[10px] font-black text-slate-400 uppercase tracking-widest">${req.dept_name || 'General'}</td>
                        <td class="px-8 py-6 text-[10px] font-black text-slate-400 uppercase tracking-widest">${new Date(req.request_date).toLocaleDateString()}</td>
                        <td class="px-8 py-6 text-xs font-semibold text-slate-500 italic max-w-[200px] truncate" title="${req.reason}">"${req.reason}"</td>
                        <td class="px-8 py-6 text-center"><span class="px-3 py-1.5 rounded-lg text-[9px] font-black uppercase tracking-widest ${badgeClass}">${displayStatus}</span></td>
                        <td class="px-8 py-6 text-right">${actionBtn}</td>
                    </tr>`;
                } else {
                    const rawStatus = req.status ? req.status.toLowerCase() : '';
                    let badgeClass = 'bg-amber-100 text-amber-600', actionBtns = '';

                    if (rawStatus === 'approved') badgeClass = 'bg-emerald-100 text-emerald-600';
                    else if (rawStatus === 'denied' || rawStatus === 'declined') badgeClass = 'bg-rose-100 text-rose-600';

                    if (rawStatus === 'pending') {
                        actionBtns = `
                            <div class="flex items-center justify-end gap-2">
                                <button onclick="processDeptRequest(${req.id}, 'approved')" class="p-2.5 bg-emerald-50 text-emerald-600 hover:bg-emerald-500 hover:text-white rounded-xl transition-all" title="Approve">
                                    <i data-lucide="check" class="w-4 h-4"></i>
                                </button>
                                <button onclick="processDeptRequest(${req.id}, 'denied')" class="p-2.5 bg-rose-50 text-rose-600 hover:bg-rose-500 hover:text-white rounded-xl transition-all" title="Decline">
                                    <i data-lucide="x" class="w-4 h-4"></i>
                                </button>
                            </div>`;
                    } else {
                        actionBtns = `<span class="text-[10px] font-black text-slate-400 uppercase tracking-widest">Closed</span>`;
                    }

                    return `<tr class="hover:bg-slate-50 transition-colors group cursor-pointer ${isSelected ? 'bg-indigo-50/70' : ''}" data-id="${req.id}" onclick="toggleSelect(${req.id}, event)">
                        <td class="px-8 py-6 text-center"><input type="checkbox" onclick="event.stopPropagation(); toggleSelect(${req.id}, event)" class="custom-checkbox w-5 h-5 rounded-lg border-2 border-slate-300" ${isSelected ? 'checked' : ''}></td>
                        <td class="px-8 py-6"><div class="flex flex-col gap-1 font-sans"><span class="text-sm font-black text-slate-900 uppercase tracking-tight">${req.user_name} <span class="text-[10px] font-black text-[#03acfa] bg-[#03acfa]/10 px-2 py-0.5 rounded ml-1">${req.user_dept || 'General'}</span></span><span class="text-xs font-bold text-slate-500">${req.target_file_name}</span></div></td>
                        <td class="px-8 py-6 text-[10px] font-black text-slate-400 uppercase tracking-widest">${new Date(req.request_date).toLocaleDateString()}</td>
                        <td class="px-8 py-6 text-xs font-semibold text-slate-500 italic max-w-[200px] truncate" title="${req.reason}">"${req.reason}"</td>
                        <td class="px-8 py-6 text-center"><span class="px-3 py-1.5 rounded-lg text-[9px] font-black uppercase tracking-widest ${badgeClass}">${req.status}</span></td>
                        <td class="px-8 py-6 text-right">${actionBtns}</td>
                    </tr>`;
                }
            }).join('');
            lucide.createIcons(); renderPagination(); updateSelectionUI();
        }

        function renderPagination() {
            const container = document.getElementById("paginationContainer");
            const activeData = state.currentTab === 'mine' ? state.filteredMine : state.filteredDepartment;
            const total = activeData.length, totalPages = Math.ceil(total / state.limit);
            if (!total) { container.innerHTML = ""; return; }
            container.innerHTML = `<span class="text-[10px] font-black text-slate-400 uppercase tracking-widest">PAGE ${state.currentPage} OF ${totalPages || 1}</span>
                <div class="flex items-center gap-2">
                    <button onclick="changePage(-1)" class="w-10 h-10 flex justify-center items-center bg-white border rounded-xl" ${state.currentPage === 1 ? 'disabled' : ''}><i data-lucide="chevron-left" class="w-4 h-4"></i></button>
                    <button onclick="changePage(1)" class="w-10 h-10 flex justify-center items-center bg-white border rounded-xl" ${state.currentPage === totalPages ? 'disabled' : ''}><i data-lucide="chevron-right" class="w-4 h-4"></i></button>
                </div>`;
            lucide.createIcons();
        }

        function changePage(d) { state.currentPage += d; renderTable(); }

        function toggleSelect(id, e) {
            selectedItems.has(id) ? selectedItems.delete(id) : selectedItems.add(id);
            updateSelectionUI();
        }

        function toggleSelectAll() {
            const check = document.getElementById('selectAll').checked;
            const activeData = state.currentTab === 'mine' ? state.filteredMine : state.filteredDepartment;
            activeData.forEach(r => check ? selectedItems.add(r.id) : selectedItems.delete(r.id));
            updateSelectionUI();
        }

        function clearSelection() {
            selectedItems.clear(); document.getElementById('selectAll').checked = false; updateSelectionUI();
        }

        function updateSelectionUI() {
            document.querySelectorAll('#requestsBody tr').forEach(tr => {
                const id = Number(tr.getAttribute('data-id')), isSelected = selectedItems.has(id), cb = tr.querySelector('input[type="checkbox"]');
                if (cb) cb.checked = isSelected;
                tr.classList.toggle('bg-indigo-50/70', isSelected);
            });
            const activeData = state.currentTab === 'mine' ? state.filteredMine : state.filteredDepartment;
            document.getElementById('selectAll').checked = (selectedItems.size === activeData.length && activeData.length > 0);
            
            const count = selectedItems.size;
            document.getElementById("selectedCount").innerText = count;
            document.getElementById("bulkActionsBar").classList.toggle("translate-y-[200%]", count === 0);
            document.getElementById("bulkActionsBar").classList.toggle("opacity-0", count === 0);
        }

        async function processDeptRequest(id, actionType) {
            const res = await fetch('../Manager_Backend/Manager_process_request.php', {
                method: 'POST', headers: { 'Content-Type': 'application/x-www-form-urlencoded' }, 
                body: new URLSearchParams({ id: id, action: actionType })
            });
            const result = await res.json();
            if(result.status === 'success') { showToast("Request updated successfully"); fetchRequestsData(); }
            else { showToast(result.message || "Action failed", "error"); }
        }

        function batchDeptAction(actionType) {
            const ids = Array.from(selectedItems);
            sysModal.show({
                type: 'confirm', title: actionType === 'approved' ? 'Approve Requests' : 'Decline Requests',
                message: `Proceed to ${actionType === 'approved' ? 'approve' : 'decline'} ${ids.length} department requests?`,
                danger: actionType === 'denied', confirmText: 'Confirm',
                onConfirm: async () => {
                    for(let id of ids) {
                        await fetch('../Manager_Backend/Manager_process_request.php', {
                            method: 'POST', headers: { 'Content-Type': 'application/x-www-form-urlencoded' }, 
                            body: new URLSearchParams({ id: id, action: actionType })
                        });
                    }
                    showToast("Batch action completed successfully"); clearSelection(); fetchRequestsData();
                }
            });
        }

        function bulkDownload() {
            const items = Array.from(selectedItems).map(id => state.mine.find(r => r.id === id)).filter(Boolean);
            const downloadable = items.filter(r => r.status === 'approved' && r.current_status !== 'Expired' && r.storage_name);
            if (!downloadable.length) { showToast("No approved files to download.", "error"); return; }
            downloadable.forEach((r, i) => { setTimeout(() => { const a = document.createElement('a'); a.href = `../uploads/documents/${r.storage_name}`; a.download = r.target_file_name; a.target = '_blank'; document.body.appendChild(a); a.click(); a.remove(); }, i * 400); });
            showToast("Download initiated.", "success");
        }

        function bulkDeleteConfirm() {
            sysModal.show({
                type: 'confirm', 
                title: 'Remove Requests', 
                message: `Delete ${selectedItems.size} personal requests?`,
                danger: true, 
                confirmText: 'Delete', 
                onConfirm: async () => {
                    try {
                        for (let id of selectedItems) {
                            const params = new URLSearchParams();
                            params.append('action', 'delete');
                            params.append('id', id);

                            await fetch('../User_Backend/manage_request.php', { 
                                method: 'POST', 
                                headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                                body: params.toString() 
                            });
                        }
                        clearSelection(); 
                        showToast("Requests deleted successfully."); 
                        fetchRequestsData();
                    } catch (err) {
                        showToast("Failed to delete requests.", "error");
                    }
                }
            });
        }

        function accessFile(storageName) { window.open(`../uploads/documents/${storageName}`, '_blank'); }

        document.getElementById('deptSelect').addEventListener('change', async function() {
            const fileSelect = document.getElementById('fileSelect');
            fileSelect.innerHTML = '<option value="" disabled selected>Loading files...</option>'; fileSelect.disabled = true;
            const res = await fetch(`../User_Backend/E_get_dept_files.php?dept_id=${this.value}`);
            const files = await res.json();
            fileSelect.innerHTML = files.length ? '<option value="" disabled selected>Select a file...</option>' + files.map(f => `<option value="${f.id}" data-name="${f.display_name}">${f.display_name}</option>`).join('') : '<option value="" disabled selected>No files found</option>';
            if(files.length) fileSelect.disabled = false;
        });

        document.getElementById('fileSelect').addEventListener('change', function() { document.getElementById('hiddenFileName').value = this.options[this.selectedIndex].getAttribute('data-name'); });
        document.getElementById('requestForm').addEventListener('submit', async function(e) {
            e.preventDefault();
            const res = await fetch('../User_Backend/manage_request.php', { method: 'POST', body: new FormData(this) });
            const data = await res.json();
            if(data.status === "success") { showToast(data.message); closeRequestModal(); this.reset(); fetchRequestsData(); }
        });
        function openRequestModal() { document.getElementById('requestModal').classList.replace('hidden', 'flex'); }
        function closeRequestModal() { document.getElementById('requestModal').classList.replace('flex', 'hidden'); }
        function toggleSidebar() { document.getElementById('sidebar').classList.toggle('open'); document.getElementById('overlay').classList.toggle('hidden'); }
        function handleLogout() { document.getElementById('logoutModal').classList.remove('hidden'); document.getElementById('logoutModal').classList.add('flex'); }
        function closeLogoutModal() { document.getElementById('logoutModal').classList.add('hidden'); document.getElementById('logoutModal').classList.remove('flex'); }
    </script>
</body>
</html>