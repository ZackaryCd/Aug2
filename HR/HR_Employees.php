    
    <?php
session_start();
if (!isset($_SESSION['user_id']) || !in_array($_SESSION['role'], ['hr', 'admin', 'super_admin'])) {
    header("Location: ../login.php");
    exit();
}
?>
    <!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Employee Management | EuFile HR</title>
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
                    <span class="text-[9px] font-bold text-slate-500 uppercase tracking-[1px] mt-1">HR Panel</span>
                </div>
            </div>
            <button onclick="toggleSidebar()" class="lg:hidden text-slate-400 p-1 hover:text-white">
                <i data-lucide="x" class="w-6 h-6"></i>
            </button>
        </div>

        <nav class="flex-1 px-4 space-y-8 pt-4">
            <div>
                <p class="px-4 text-[11px] font-bold text-slate-600 uppercase tracking-[2px] mb-4">Workspace</p>
                <a href="HR_Dashboard.php" data-nav="dashboard" class="flex items-center gap-3 px-4 py-3 text-slate-400 hover:bg-slate-800 hover:text-white rounded-xl transition-all group">
                    <i data-lucide="layout-dashboard" class="w-5 h-5 group-hover:text-[#03acfa] transition-colors"></i>
                    <span class="font-semibold text-sm">Dashboard</span>
                </a>
                <a href="HR_Employees.php" data-nav="employees" class="nav-link flex items-center gap-3 px-4 py-3 bg-[#03acfa] text-white rounded-xl shadow-md shadow-[#03acfa]/20 transition-all group">
                    <i data-lucide="users" class="w-5 h-5"></i>
                    <span class="font-semibold text-sm">Employees</span>
                </a>
                <a href="HR_Requests.php" data-nav="requests" class="nav-link flex items-center justify-between px-4 py-3 text-slate-400 hover:bg-slate-800 hover:text-white rounded-xl transition-all group">
                    <div class="flex items-center gap-3">
                        <i data-lucide="shield-check" class="w-5 h-5 group-hover:text-[#03acfa] transition-colors"></i>
                        <span class="font-semibold text-sm">Access Requests</span>
                    </div>
                    <span id="badge-requests" class="text-xs font-bold bg-amber-500 text-white px-2 py-0.5 rounded-full hidden">0</span>
                </a>
                <a href="HR_Ecabinet.php" data-nav="ecabinet" class="nav-link flex items-center gap-3 px-4 py-3 text-slate-400 hover:bg-slate-800 hover:text-white rounded-xl transition-all group">
                    <i data-lucide="folder-open" class="w-5 h-5 group-hover:text-[#03acfa] transition-colors"></i>
                    <span class="font-semibold text-sm">Shared E-Cabinet</span>
                </a>
            </div>
            <div>
                <p class="px-4 text-[11px] font-bold text-slate-600 uppercase tracking-[2px] mb-4">Records</p>
                <a href="HR_Archive.php" data-nav="archives" class="nav-link flex items-center gap-3 px-4 py-3 text-slate-400 hover:bg-slate-800 hover:text-white rounded-xl transition-all group">
                    <i data-lucide="archive-restore" class="w-5 h-5 group-hover:text-[#03acfa] transition-colors"></i>
                    <span class="font-semibold text-sm">Archive</span>
                </a>
                <a href="HR_Trash.php" data-nav="trash" class="nav-link flex items-center gap-3 px-4 py-3 text-slate-400 hover:bg-slate-800 hover:text-white rounded-xl transition-all group">
                    <i data-lucide="trash-2" class="w-5 h-5 group-hover:text-[#03acfa] transition-colors"></i>
                    <span class="font-semibold text-sm">Trash</span>
                </a>
            </div>
            <div>
                <p class="px-4 text-[11px] font-bold text-slate-600 uppercase tracking-[2px] mb-4">Account</p>
                <a href="HR_Profile.php" data-nav="profile" class="nav-link flex items-center gap-3 px-4 py-3 text-slate-400 hover:bg-slate-800 hover:text-white rounded-xl transition-all group">
                    <i data-lucide="user" class="w-5 h-5 group-hover:text-[#03acfa] transition-colors"></i>
                    <span class="font-semibold text-sm">Profile</span>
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

    <main class="flex-1 overflow-y-auto scroll-smooth w-full">
        <div class="lg:hidden bg-white border-b border-slate-200 p-4 flex items-center justify-between sticky top-0 z-30">
            <span class="font-black text-slate-900 uppercase">EuFile HR</span>
            <button onclick="toggleSidebar()" class="p-2 bg-slate-100 rounded-lg"><i data-lucide="menu"></i></button>
        </div>

        <div class="p-6 lg:p-10 max-w-[1600px] mx-auto w-full">
            
            <div class="flex flex-col md:flex-row md:items-end justify-between gap-4 bg-white p-8 rounded-[40px] border border-slate-200 shadow-sm mb-8">
                <div>
                    <h1 class="text-3xl font-black tracking-tight text-slate-900 mb-2">Employee Records</h1>
                    <div class="flex items-center gap-3">
                        <span class="text-xs font-bold uppercase tracking-widest text-slate-400">Manage Company Personnel</span>
                    </div>
                </div>
                <div class="flex gap-3">
                    <button onclick="openModal('bulkImportModal')" class="flex items-center gap-2 px-5 py-3 bg-white border border-slate-200 text-slate-700 rounded-xl font-bold text-sm hover:bg-slate-50 transition-all active:scale-95">
                        <i data-lucide="upload" class="w-4 h-4"></i> Bulk Import
                    </button>
                    <button onclick="openModal('employeeModal')" class="flex items-center gap-2 px-5 py-3 bg-[#03acfa] text-white rounded-xl font-bold text-sm shadow-md shadow-[#03acfa]/20 hover:bg-sky-500 transition-all active:scale-95">
                        <i data-lucide="user-plus" class="w-4 h-4"></i> Add Employee
                    </button>
                </div>
            </div>

            <div class="bg-white rounded-[32px] border border-slate-200 shadow-sm overflow-hidden flex flex-col mb-10">
                <div class="p-8 border-b border-slate-100 flex flex-col xl:flex-row justify-between items-start xl:items-center gap-4">
                    <div class="flex flex-wrap items-center gap-3 w-full xl:w-auto">
                        <div class="relative flex-1 xl:w-80">
                            <i data-lucide="search" class="w-4 h-4 text-slate-400 absolute left-4 top-1/2 -translate-y-1/2"></i>
                            <input type="text" id="empSearch" onkeyup="filterEmployees()" placeholder=" Search by name or email..." class="w-full pl-10 pr-4 py-3 bg-slate-50 border border-slate-200 rounded-xl outline-none text-xs font-bold text-slate-900 focus:ring-2 focus:ring-[#03acfa]/20 transition-all">
                        </div>
                        <select id="deptFilter" onchange="filterEmployees()" class="px-4 py-3 bg-slate-50 border border-slate-200 rounded-xl outline-none text-xs font-bold text-slate-900 focus:ring-2 focus:ring-[#03acfa]/20 cursor-pointer appearance-none">
                            <option value="">All Departments</option>
                        </select>
                    </div>
                </div>

                <div class="overflow-x-auto flex-1">
                    <table class="w-full text-left">
                        <thead>
                            <tr class="bg-slate-50/50">
                                <th class="px-8 py-4 text-[11px] font-black text-slate-400 uppercase tracking-widest">Employee Name</th>
                                <th class="px-8 py-4 text-[11px] font-black text-slate-400 uppercase tracking-widest">Department</th>
                                <th class="px-8 py-4 text-[11px] font-black text-slate-400 uppercase tracking-widest">System Role</th>
                                <th class="px-8 py-4 text-[11px] font-black text-slate-400 uppercase tracking-widest">Status</th>
                                <th class="px-8 py-4 text-[11px] font-black text-slate-400 uppercase tracking-widest text-right">Actions</th>
                            </tr>
                        </thead>
                        <tbody id="employeesTableBody" class="divide-y divide-slate-50">
                            <tr><td colspan="5" class="px-8 py-10 text-center font-black text-slate-300 uppercase text-xs">Loading employees...</td></tr>
                        </tbody>
                    </table>
                </div>
                <div id="employeesPagination" class="p-8 bg-slate-50/30 flex items-center justify-between flex-wrap gap-4 mt-auto"></div>
            </div>
        </div>
    </main>

    <!-- Add/Edit Employee Modal -->
    <div id="employeeModal" class="fixed inset-0 bg-slate-900/60 backdrop-blur-md z-[9999] hidden items-center justify-center p-4">
        <div class="bg-white rounded-[32px] p-8 w-full max-w-md shadow-2xl">
            <div class="flex justify-between items-center mb-6">
                <h3 id="modalTitle" class="text-xl font-black text-slate-900 uppercase tracking-tight">Add New Employee</h3>
                <button onclick="closeModal('employeeModal')" class="text-slate-400 hover:text-slate-900"><i data-lucide="x" class="w-5 h-5"></i></button>
            </div>
            
            <form id="employeeForm" onsubmit="handleEmployeeSubmit(event)" class="space-y-4">
                <input type="hidden" id="empId" name="empId">
                <input type="hidden" id="actionType" name="action" value="add">
                
                <div class="grid grid-cols-2 gap-4">
                    <div>
                        <label class="text-[10px] font-bold text-slate-400 uppercase tracking-widest">First Name</label>
                        <input type="text" id="firstName" name="firstName" required class="w-full mt-1 px-4 py-3 bg-slate-50 border border-slate-200 rounded-xl outline-none text-xs font-bold text-slate-900 focus:ring-2 focus:ring-[#03acfa]/20 transition-all">
                    </div>
                    <div>
                        <label class="text-[10px] font-bold text-slate-400 uppercase tracking-widest">Last Name</label>
                        <input type="text" id="lastName" name="lastName" required class="w-full mt-1 px-4 py-3 bg-slate-50 border border-slate-200 rounded-xl outline-none text-xs font-bold text-slate-900 focus:ring-2 focus:ring-[#03acfa]/20 transition-all">
                    </div>
                </div>

                <div>
                    <label class="text-[10px] font-bold text-slate-400 uppercase tracking-widest">Email Address</label>
                    <input type="email" id="email" name="email" required class="w-full mt-1 px-4 py-3 bg-slate-50 border border-slate-200 rounded-xl outline-none text-xs font-bold text-slate-900 focus:ring-2 focus:ring-[#03acfa]/20 transition-all">
                </div>

                <div class="grid grid-cols-2 gap-4">
                    <div>
                        <label class="text-[10px] font-bold text-slate-400 uppercase tracking-widest">Department</label>
                        <select id="department" name="department" required class="w-full mt-1 px-4 py-3 bg-slate-50 border border-slate-200 rounded-xl outline-none text-xs font-bold text-slate-900 focus:ring-2 focus:ring-[#03acfa]/20 transition-all appearance-none">
                            <!-- Populated by JS -->
                        </select>
                    </div>
                    <div>
                        <label class="text-[10px] font-bold text-slate-400 uppercase tracking-widest">Role</label>
                        <select id="role" name="role" required class="w-full mt-1 px-4 py-3 bg-slate-50 border border-slate-200 rounded-xl outline-none text-xs font-bold text-slate-900 focus:ring-2 focus:ring-[#03acfa]/20 transition-all appearance-none">
                            <option value="employee">Employee</option>
                            <option value="staff">Staff</option>
                            <option value="team_leader">Team Leader</option>
                            <option value="manager">Manager</option>
                        </select>
                    </div>
                </div>

                <div id="passwordField">
                    <label class="text-[10px] font-bold text-slate-400 uppercase tracking-widest">Initial Password</label>
                    <input type="password" id="password" name="password" class="w-full mt-1 px-4 py-3 bg-slate-50 border border-slate-200 rounded-xl outline-none text-xs font-bold text-slate-900 focus:ring-2 focus:ring-[#03acfa]/20 transition-all">
                </div>

                <button type="submit" class="w-full py-4 mt-4 bg-[#03acfa] text-white rounded-xl font-black text-xs uppercase tracking-widest shadow-md hover:bg-sky-500 transition-all active:scale-95">Save Employee</button>
            </form>
        </div>
    </div>

    <!-- Bulk Import Modal -->
    <div id="bulkImportModal" class="fixed inset-0 bg-slate-900/60 backdrop-blur-md z-[9999] hidden items-center justify-center p-4">
        <div class="bg-white rounded-[32px] p-8 w-full max-w-md shadow-2xl">
            <div class="flex justify-between items-center mb-6">
                <h3 class="text-xl font-black text-slate-900 uppercase tracking-tight">Bulk Import</h3>
                <button onclick="closeModal('bulkImportModal')" class="text-slate-400 hover:text-slate-900"><i data-lucide="x" class="w-5 h-5"></i></button>
            </div>
            <p class="text-xs font-bold text-slate-500 mb-6 leading-relaxed">Upload a CSV file containing employee records. Columns required: first_name, last_name, email, password, dept_id, role.</p>
            
            <form id="importForm" onsubmit="handleBulkImport(event)" class="space-y-4">
                <div class="border-2 border-dashed border-slate-200 rounded-2xl p-8 text-center bg-slate-50 relative hover:border-[#03acfa] transition-colors">
                    <input type="file" id="csvFile" accept=".csv" required class="absolute inset-0 w-full h-full opacity-0 cursor-pointer">
                    <i data-lucide="upload-cloud" class="w-8 h-8 text-slate-400 mx-auto mb-3"></i>
                    <p class="text-xs font-bold text-slate-600">Drag & Drop CSV or Click to Browse</p>
                </div>
                <button type="submit" class="w-full py-4 mt-4 bg-slate-900 text-white rounded-xl font-black text-xs uppercase tracking-widest shadow-md hover:bg-slate-800 transition-all active:scale-95">Upload & Process</button>
            </form>
        </div>
    </div>

    <!-- Employee Action Modal -->
    <div id="actionModal" class="fixed inset-0 bg-slate-900/60 backdrop-blur-md z-[9999] hidden items-center justify-center p-4">
        <div class="bg-white rounded-[32px] p-8 w-full max-w-sm shadow-2xl text-center">
            <div class="flex justify-between items-center mb-4">
                <h3 class="text-xl font-black text-slate-900 uppercase tracking-tight">Manage Account</h3>
                <button onclick="closeModal('actionModal')" class="text-slate-400 hover:text-slate-900"><i data-lucide="x" class="w-5 h-5"></i></button>
            </div>
            <p id="actionEmpName" class="text-sm font-bold text-[#03acfa] mb-6">Employee Name</p>
            
            <div class="flex flex-col gap-3">
                <button id="btnEdit" class="flex items-center gap-3 w-full p-4 border border-slate-200 rounded-xl text-slate-700 hover:border-[#03acfa] hover:text-[#03acfa] font-bold text-sm transition-all group">
                    <div class="w-8 h-8 bg-sky-50 rounded-lg flex items-center justify-center group-hover:bg-[#03acfa] group-hover:text-white transition-colors">
                        <i data-lucide="edit" class="w-4 h-4"></i>
                    </div>
                    Edit Information
                </button>
                <button id="btnReset" class="flex items-center gap-3 w-full p-4 border border-slate-200 rounded-xl text-slate-700 hover:border-amber-500 hover:text-amber-500 font-bold text-sm transition-all group">
                    <div class="w-8 h-8 bg-amber-50 rounded-lg flex items-center justify-center group-hover:bg-amber-500 group-hover:text-white transition-colors">
                        <i data-lucide="key" class="w-4 h-4"></i>
                    </div>
                    Reset Password
                </button>
                <button id="btnToggle" class="flex items-center gap-3 w-full p-4 border border-slate-200 rounded-xl text-slate-700 hover:border-rose-500 hover:text-rose-500 font-bold text-sm transition-all group">
                    <div class="w-8 h-8 bg-rose-50 rounded-lg flex items-center justify-center group-hover:bg-rose-500 group-hover:text-white transition-colors">
                        <i data-lucide="power" class="w-4 h-4"></i>
                    </div>
                    <span id="txtToggleStatus">Toggle Status</span>
                </button>
            </div>
        </div>
    </div>

    <!-- Shared common.js -->
    <script src="../common.js"></script>

    <script>
        lucide.createIcons();
        let allEmployees = [];
        let filteredEmployees = [];
        let allDepartments = [];
        
        // Variables para sa Pagination
        let currentEmpPage = 1;
        const empsPerPage = 6;

        document.addEventListener('DOMContentLoaded', () => {
            fetchEmployeeData();
        });

        async function fetchEmployeeData() {
            try {
                const res = await fetch('../HR_Backend/HR_get_employees.php');
                const result = await res.json();
                
                if (result.status === 'success') {
                    allEmployees = result.employees;
                    allDepartments = result.departments;
                    populateDepartmentFilter();
                    filterEmployees();
                }
            } catch (err) {
                console.error("Failed to load employees:", err);
            }
        }

        function populateDepartmentFilter() {
            const filter = document.getElementById('deptFilter');
            filter.innerHTML = '<option value="">All Departments</option>';
            allDepartments.forEach(dept => {
                filter.innerHTML += `<option value="${dept.name}">${dept.name}</option>`;
            });
        }

        function filterEmployees() {
            const search = document.getElementById('empSearch').value.toLowerCase();
            const dept = document.getElementById('deptFilter').value;

            filteredEmployees = allEmployees.filter(emp => {
                const matchSearch = emp.first_name.toLowerCase().includes(search) || 
                                    emp.last_name.toLowerCase().includes(search) || 
                                    emp.email.toLowerCase().includes(search);
                const matchDept = dept === "" || emp.department_name === dept;
                return matchSearch && matchDept;
            });

            currentEmpPage = 1; 
            renderPaginatedEmployees();
        }

        function renderPaginatedEmployees() {
            const totalPages = Math.ceil(filteredEmployees.length / empsPerPage) || 1;
            if (currentEmpPage > totalPages) currentEmpPage = totalPages;

            const startIndex = (currentEmpPage - 1) * empsPerPage;
            const paginatedData = filteredEmployees.slice(startIndex, startIndex + empsPerPage);

            renderTable(paginatedData);
            renderEmployeesPagination(totalPages);
        }

        function renderTable(employees) {
            const tbody = document.getElementById('employeesTableBody');
            
            if (employees.length === 0) {
                tbody.innerHTML = '<tr><td colspan="5" class="px-8 py-10 text-center font-black text-slate-300 uppercase text-xs">No employees found</td></tr>';
                return;
            }

            tbody.innerHTML = employees.map(emp => {
                const statusColor = emp.status === 'Active' ? 'bg-emerald-100 text-emerald-600' : 'bg-rose-100 text-rose-600';
                
                return `
                    <tr class="hover:bg-slate-50 transition-colors group">
                        <td class="px-8 py-5">
                            <div class="flex flex-col">
                                <span class="text-sm font-black text-slate-900 tracking-tight">${emp.first_name} ${emp.last_name}</span>
                                <span class="text-xs font-bold text-slate-400">${emp.email}</span>
                            </div>
                        </td>
                        <td class="px-8 py-5 text-sm font-bold text-slate-700">${emp.department_name || 'Unassigned'}</td>
                        <td class="px-8 py-5 text-sm font-bold text-slate-700 uppercase tracking-tighter">${emp.role.replace('_', ' ')}</td>
                        <td class="px-8 py-5">
                            <span class="text-[10px] font-black px-3 py-1 rounded-full uppercase tracking-wider ${statusColor}">${emp.status}</span>
                        </td>
                        <td class="px-8 py-5 text-right">
                            <button onclick="openActionModal(${emp.id})" class="inline-flex items-center gap-2 px-3 py-2 bg-white border border-slate-200 text-slate-600 hover:text-[#03acfa] hover:border-[#03acfa] rounded-lg font-bold text-[11px] uppercase tracking-wider transition-all active:scale-95 shadow-sm">
                                <i data-lucide="settings-2" class="w-4 h-4"></i> Manage
                            </button>
                        </td>
                    </tr>
                `;
            }).join('');
            
            lucide.createIcons();
        }

        function renderEmployeesPagination(totalPages) {
            const pagContainer = document.getElementById('employeesPagination');
            
            if (!filteredEmployees.length) {
                pagContainer.innerHTML = '';
                return;
            }

            pagContainer.innerHTML = `
                <p class="text-[10px] font-black text-slate-400 uppercase tracking-widest">Page ${currentEmpPage} of ${totalPages}</p>
                <div class="flex gap-2">
                    <button onclick="changePage(${currentEmpPage - 1})" ${currentEmpPage === 1 ? 'disabled' : ''} class="p-2 border border-slate-200 rounded-lg hover:bg-white transition-all disabled:opacity-20">
                        <i data-lucide="chevron-left" class="w-4 h-4"></i>
                    </button>
                    <button onclick="changePage(${currentEmpPage + 1})" ${currentEmpPage >= totalPages ? 'disabled' : ''} class="p-2 border border-slate-200 rounded-lg hover:bg-white transition-all disabled:opacity-20">
                        <i data-lucide="chevron-right" class="w-4 h-4"></i>
                    </button>
                </div>
            `;
            lucide.createIcons();
        }

        function changePage(page) {
            currentEmpPage = page;
            renderPaginatedEmployees();
        }

        // Logic for Modals
        function openActionModal(id) {
            const emp = allEmployees.find(e => e.id === id);
            if (!emp) return;

            document.getElementById('actionEmpName').innerText = `${emp.first_name} ${emp.last_name}`;
            
            // Set functions with current ID
            document.getElementById('btnEdit').onclick = () => { closeModal('actionModal'); editEmployee(id); };
            document.getElementById('btnReset').onclick = () => { closeModal('actionModal'); resetPassword(id); };
            
            // Set toggle text based on current status
            const nextAction = emp.status === 'Active' ? 'Deactivate' : 'Activate';
            document.getElementById('txtToggleStatus').innerText = `${nextAction} Account`;
            document.getElementById('btnToggle').onclick = () => { closeModal('actionModal'); toggleStatus(id, emp.status); };

            const modal = document.getElementById('actionModal');
            modal.classList.remove('hidden');
            modal.classList.add('flex');
        }

        function openModal(id) {
            const modal = document.getElementById(id);
            if (!modal) return;
            
            if (id === 'employeeModal') {
                document.getElementById('modalTitle').innerText = 'Add New Employee';
                document.getElementById('employeeForm').reset();
                document.getElementById('actionType').value = 'add';
                document.getElementById('empId').value = '';
                document.getElementById('passwordField').classList.remove('hidden');
                document.getElementById('password').required = true;
                document.getElementById('email').readOnly = false;
                
                const deptSelect = document.getElementById('department');
                deptSelect.innerHTML = '<option value="">Select Department</option>';
                allDepartments.forEach(dept => {
                    deptSelect.innerHTML += `<option value="${dept.id}">${dept.name}</option>`;
                });
            }
            
            modal.classList.remove('hidden');
            modal.classList.add('flex');
            lucide.createIcons();
        }

        function closeModal(id) {
            const modal = document.getElementById(id);
            if (modal) {
                modal.classList.add('hidden');
                modal.classList.remove('flex');
            }
        }

        function editEmployee(id) {
            const emp = allEmployees.find(e => e.id === id);
            if (!emp) return;

            openModal('employeeModal');
            document.getElementById('modalTitle').innerText = 'Edit Employee';
            document.getElementById('actionType').value = 'update';
            document.getElementById('empId').value = emp.id;
            
            document.getElementById('firstName').value = emp.first_name;
            document.getElementById('lastName').value = emp.last_name;
            document.getElementById('email').value = emp.email;
            document.getElementById('email').readOnly = true; 
            document.getElementById('role').value = emp.role;
            
            setTimeout(() => {
                document.getElementById('department').value = emp.dept_id || "";
            }, 50);

            document.getElementById('passwordField').classList.add('hidden');
            document.getElementById('password').required = false;
        }

        // Backend Integration
        async function handleEmployeeSubmit(e) {
            e.preventDefault();
            const form = document.getElementById('employeeForm');
            const formData = new FormData(form);

            try {
                const res = await fetch('../HR_Backend/HR_employee_actions.php', { method: 'POST', body: formData });
                const result = await res.json();
                
                if (result.status === 'success') {
                    showToast(result.message, 'success');
                    closeModal('employeeModal');
                    fetchEmployeeData();
                } else {
                    showToast(result.message, 'error');
                }
            } catch (err) {
                showToast("System error occurred.", "error");
            }
        }

        async function handleBulkImport(e) {
            e.preventDefault();
            const fileInput = document.getElementById('csvFile');
            if (!fileInput.files[0]) return;

            const formData = new FormData();
            formData.append('action', 'bulk_import');
            formData.append('csv_file', fileInput.files[0]);

            try {
                const res = await fetch('../HR_Backend/HR_employee_actions.php', { method: 'POST', body: formData });
                const result = await res.json();
                
                if (result.status === 'success') {
                    showToast(result.message, 'success');
                    closeModal('bulkImportModal');
                    fetchEmployeeData();
                } else {
                    showToast(result.message, 'error');
                }
            } catch (err) {
                showToast("Import failed.", "error");
            }
        }

        async function toggleStatus(id, currentStatus) {
            const newStatus = currentStatus === 'Active' ? 'Archived' : 'Active';
            if (!confirm(`Switch status to ${newStatus}?`)) return;

            const formData = new FormData();
            formData.append('action', 'toggle_status');
            formData.append('empId', id);
            formData.append('newStatus', newStatus);

            try {
                const res = await fetch('../HR_Backend/HR_employee_actions.php', { method: 'POST', body: formData });
                const result = await res.json();
                
                if (result.status === 'success') {
                    showToast("Account status updated.", "success");
                    fetchEmployeeData();
                }
            } catch (err) {
                showToast("Update failed.", "error");
            }
        }

        async function resetPassword(id) {
            if (!confirm("Reset password for this account to 'EuFile123!'?")) return;

            const formData = new FormData();
            formData.append('action', 'reset_password');
            formData.append('empId', id);

            try {
                const res = await fetch('../HR_Backend/HR_employee_actions.php', { method: 'POST', body: formData });
                const result = await res.json();
                
                if (result.status === 'success') {
                    showToast("Password reset successful.", "success");
                }
            } catch (err) {
                showToast("Reset failed.", "error");
            }
        }
    </script>
</body>
</html>