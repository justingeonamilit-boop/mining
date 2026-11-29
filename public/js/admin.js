document.addEventListener('DOMContentLoaded', () => {
    // --- DOM Elements ---
    const userLoginScreen = document.getElementById('userLoginScreen');
    const mainAppContainer = document.getElementById('mainAppContainer');
    const sidebarClock = document.getElementById('sidebarClock');
    const appUserName = document.getElementById('appUserName');
    const appLogoutBtn = document.getElementById('appLogoutBtn');

    // --- Employee Database ---
    let employees = {
        "EMP001": {
            name: "Justin Geo R. Namilit",
            department: "Mining Operation",
            location: "Pit A",
            status: "active",
            baseSalary: 30000,
            deductions: 2000,
            lastCheckIn: null,
            lastCheckOut: null
        },
        "EMP002": {
            name: "Jhedelson Mosa",
            department: "Ore Processing",
            location: "Processing Plant",
            status: "active",
            baseSalary: 28000,
            deductions: 1800,
            lastCheckIn: null,
            lastCheckOut: null
        },
        "EMP003": {
            name: "Sanger Santillana",
            department: "Equipment Maintenance",
            location: "Main Office",
            status: "inactive",
            baseSalary: 32000,
            deductions: 2500,
            lastCheckIn: null,
            lastCheckOut: null
        },
    };

    // --- Attendance Tracking ---
    let attendance = {};
    let currentUser = null;
    let nextEmployeeId = 4;

    // --- Clock Functions ---
    const updateClock = () => {
        const now = new Date();
        const options = {
            hour: '2-digit',
            minute: '2-digit',
            second: '2-digit',
            hour12: true,
            timeZone: 'Asia/Manila'
        };
        const timeString = now.toLocaleTimeString('en-US', options);

        if (sidebarClock) sidebarClock.textContent = timeString;
    };

    updateClock();
    setInterval(updateClock, 1000);

    if (appLogoutBtn) {
        appLogoutBtn.addEventListener('click', async () => {
            try {
                await fetch('/logout', {
                    method: 'POST',
                    headers: {
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '',
                        'X-Requested-With': 'XMLHttpRequest'
                    },
                    credentials: 'same-origin'
                });
            } finally {
                window.location.href = '/admin/dashboard';
            }
        });
    }

    // --- Navigation ---
    const navBtns = document.querySelectorAll('.nav-btn');
    const sections = document.querySelectorAll('.section');

    navBtns.forEach(btn => {
        btn.addEventListener('click', () => {
            const sectionId = btn.dataset.section;
            navBtns.forEach(b => b.classList.remove('active'));
            btn.classList.add('active');
            sections.forEach(section => {
                section.classList.toggle('active', section.id === sectionId);
            });
        });
    });

    // --- Workers Section ---
    const renderWorkersTable = async () => {
        const tbody = document.getElementById('workersTableBody');
        if (!tbody) return;

        const hadExistingRows = tbody.querySelectorAll('tr').length > 0;
        tbody.innerHTML = '<tr><td colspan="6" style="text-align: center; padding: 2rem;">Loading workers...</td></tr>';
        
        try {
            // Fetch workers from Laravel API
            const response = await fetch('/api/admin/workers', {
                method: 'GET',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || ''
                }
            });

            if (!response.ok) {
                throw new Error('Failed to fetch workers');
            }

            const workers = await response.json();
            tbody.innerHTML = '';

            if (workers.length === 0) {
                tbody.innerHTML = '<tr><td colspan="6" style="text-align: center; padding: 2rem;">No workers found</td></tr>';
                return;
            }

            workers.forEach(worker => {
                const statusClass = worker.status === 'active' ? 'active' : 'inactive';
                const row = document.createElement('tr');
                row.innerHTML = `
                    <td>${worker.employee_id || worker.id}</td>
                    <td>${worker.name}</td>
                    <td>${worker.department}</td>
                    <td>${worker.location}</td>
                    <td><span class="status-badge ${statusClass}">${worker.status || 'inactive'}</span></td>
                    <td>
                        <button onclick="showQRCode('${worker.employee_id || worker.id}', '${worker.name}')" style="background: none; border: none; cursor: pointer; padding: 0.25rem; margin-right: 0.5rem;" title="View QR Code">QR</button>
                        <button onclick="editWorker('${worker.id}')" style="background: none; border: none; cursor: pointer; padding: 0.25rem; margin-right: 0.5rem;" title="Edit">Edit</button>
                        <button onclick="deleteWorker('${worker.id}')" style="background: none; border: none; cursor: pointer; padding: 0.25rem; color: var(--error-color);" title="Delete">Delete</button>
                    </td>
                `;
                tbody.appendChild(row);
            });
        } catch (error) {
            console.error('Error fetching workers:', error);
            if (!hadExistingRows) {
                tbody.innerHTML = '<tr><td colspan="6" style="text-align: center; padding: 2rem; color: var(--error-color);">Error loading workers. Please refresh the page.</td></tr>';
            }
        }
    };

    // Search Workers
    const searchWorkers = document.getElementById('searchWorkers');
    if (searchWorkers) {
        searchWorkers.addEventListener('input', (e) => {
            const searchTerm = e.target.value.toLowerCase();
            const rows = document.querySelectorAll('#workersTableBody tr');
            rows.forEach(row => {
                const text = row.textContent.toLowerCase();
                row.style.display = text.includes(searchTerm) ? '' : 'none';
            });
        });
    }

    // Add Worker
    const addWorkerBtn = document.getElementById('addWorkerBtn');
    const workerModal = document.getElementById('workerModal');
    const workerForm = document.getElementById('workerForm');
    const modalTitle = document.getElementById('modalTitle');
    const cancelWorkerBtn = document.getElementById('cancelWorkerBtn');

    if (addWorkerBtn) {
        addWorkerBtn.addEventListener('click', () => {
            modalTitle.textContent = 'Add Worker';
            workerForm.reset();
            document.getElementById('editWorkerId').value = '';
            document.getElementById('workerEmployeeId').disabled = false; // Enable employee_id for new workers
            document.getElementById('workerStatus').value = 'active'; // Set default status
            document.getElementById('workerBaseSalary').value = '25000'; // Set default salary
            document.getElementById('workerDeductions').value = '1500'; // Set default deductions
            workerModal.style.display = 'flex';
        });
    }

    if (cancelWorkerBtn) {
        cancelWorkerBtn.addEventListener('click', () => {
            workerModal.style.display = 'none';
        });
    }

    if (workerForm) {
        workerForm.addEventListener('submit', async (e) => {
            e.preventDefault();
            const editId = document.getElementById('editWorkerId').value;
            const employeeId = document.getElementById('workerEmployeeId').value.trim();
            const name = document.getElementById('workerName').value.trim();
            const department = document.getElementById('workerDepartment').value;
            const location = document.getElementById('workerLocation').value;
            const status = document.getElementById('workerStatus').value;
            const baseSalary = parseFloat(document.getElementById('workerBaseSalary').value) || 0;
            const deductions = parseFloat(document.getElementById('workerDeductions').value) || 0;

            // Validate required fields
            if (!editId && !employeeId) {
                alert('Please enter an Employee ID');
                return;
            }
            if (!name) {
                alert('Please enter a name');
                return;
            }
            if (!department) {
                alert('Please select a department');
                return;
            }
            if (!location) {
                alert('Please select a location');
                return;
            }
            if (baseSalary < 0) {
                alert('Base salary must be 0 or greater');
                return;
            }
            if (deductions < 0) {
                alert('Deductions must be 0 or greater');
                return;
            }

            const workerData = {
                employee_id: employeeId,
                name: name,
                department: department,
                location: location,
                status: status,
                base_salary: baseSalary,
                deductions: deductions
            };

            try {
                let response;
                let url;
                let method;

                if (editId) {
                    // Update existing worker
                    url = `/api/admin/workers/${editId}`;
                    method = 'PUT';
                } else {
                    // Create new worker
                    url = '/api/admin/workers';
                    method = 'POST';
                }

                console.log('Saving worker:', workerData);
                console.log('URL:', url);
                console.log('Method:', method);

                response = await fetch(url, {
                    method: method,
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-Requested-With': 'XMLHttpRequest'
                    },
                    body: JSON.stringify(workerData),
                    credentials: 'same-origin'
                });

                let responseData;
                try {
                    responseData = await response.json();
                } catch (e) {
                    responseData = { message: 'Invalid response from server' };
                }

                console.log('Response status:', response.status);
                console.log('Response data:', responseData);

                if (!response.ok) {
                    let errorMessage = `Failed to ${editId ? 'update' : 'create'} worker`;
                    
                    if (responseData) {
                        if (responseData.message) {
                            errorMessage = responseData.message;
                        } else if (responseData.errors) {
                            const errors = Object.values(responseData.errors).flat();
                            errorMessage = errors.join(', ');
                        }
                    }
                    
                    console.error('Error response:', responseData);
                    alert(`Error: ${errorMessage}`);
                    return;
                }

                console.log('Worker saved successfully:', responseData);

                // Success - close modal and refresh table
                workerModal.style.display = 'none';
                workerForm.reset();
                document.getElementById('editWorkerId').value = '';
                document.getElementById('workerEmployeeId').disabled = false;
                
                // Refresh the table
                await renderWorkersTable();
                renderAttendanceStatus();
                renderPayrollTable();
                
                // Show success message
                alert(`Worker ${editId ? 'updated' : 'created'} successfully!`);
            } catch (error) {
                console.error('Error saving worker:', error);
                alert(`Error: ${error.message}. Please check the browser console (F12) for details.`);
            }
        });
    }

    window.editWorker = async (id) => {
        try {
            // Fetch worker data from API
            const response = await fetch(`/api/admin/workers/${id}`, {
                method: 'GET',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json'
                }
            });

            if (!response.ok) {
                throw new Error('Failed to fetch worker data');
            }

            const worker = await response.json();
            
            modalTitle.textContent = 'Edit Worker';
            document.getElementById('editWorkerId').value = worker.id;
            document.getElementById('workerEmployeeId').value = worker.employee_id || '';
            document.getElementById('workerEmployeeId').disabled = true; // Don't allow editing employee_id
            document.getElementById('workerName').value = worker.name || '';
            document.getElementById('workerDepartment').value = worker.department || '';
            document.getElementById('workerLocation').value = worker.location || '';
            document.getElementById('workerStatus').value = worker.status || 'active';
            document.getElementById('workerBaseSalary').value = worker.base_salary || 0;
            document.getElementById('workerDeductions').value = worker.deductions || 0;
            workerModal.style.display = 'flex';
        } catch (error) {
            console.error('Error fetching worker:', error);
            alert('Error loading worker data. Please try again.');
        }
    };

    window.deleteWorker = async (id) => {
        // First fetch the worker to get the name for confirmation
        try {
            const response = await fetch(`/api/admin/workers/${id}`, {
                method: 'GET',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json'
                }
            });

            if (!response.ok) {
                throw new Error('Failed to fetch worker data');
            }

            const worker = await response.json();
            
            if (confirm(`Are you sure you want to delete ${worker.name}?`)) {
                const deleteResponse = await fetch(`/api/admin/workers/${id}`, {
                    method: 'DELETE',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '',
                        'Accept': 'application/json'
                    }
                });

                if (!deleteResponse.ok) {
                    throw new Error('Failed to delete worker');
                }

                // Refresh tables after deletion
                await renderWorkersTable();
                renderAttendanceStatus();
                renderPayrollTable();
            }
        } catch (error) {
            console.error('Error deleting worker:', error);
            alert('Error deleting worker. Please try again.');
        }
    };

    // --- Status Section (Attendance Status) ---
    const renderAttendanceStatus = async () => {
        const tbody = document.getElementById('attendanceStatusBody');
        if (!tbody) return;

        tbody.innerHTML = '<tr><td colspan="10" style="text-align:center;padding:1.5rem;">Loading...</td></tr>';

        const formatTime = (isoString) => {
            if (!isoString) return '';
            const d = new Date(isoString);
            if (Number.isNaN(d.getTime())) return '';
            return d.toLocaleTimeString('en-US', { hour: '2-digit', minute: '2-digit', hour12: true });
        };

        const getMonday = (date) => {
            const d = new Date(date);
            const day = d.getDay();
            const diff = d.getDate() - day + (day === 0 ? -6 : 1);
            d.setDate(diff);
            d.setHours(0, 0, 0, 0);
            return d;
        };

        const today = new Date();
        today.setHours(0, 0, 0, 0);
        const monday = getMonday(today);
        const weekDates = Array.from({ length: 5 }, (_, i) => {
            const d = new Date(monday);
            d.setDate(monday.getDate() + i);
            return d;
        });

        try {
            const response = await fetch('/api/attendance/today', {
                method: 'GET',
                headers: {
                    'Accept': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest'
                },
                credentials: 'same-origin'
            });

            const payload = await response.json().catch(() => null);
            const sessions = payload?.data || [];

            tbody.innerHTML = '';

            if (!response.ok || payload?.success === false) {
                const msg = payload?.message || 'Failed to load attendance status';
                tbody.innerHTML = `<tr><td colspan="10" style="text-align:center;padding:1.5rem;color:var(--error-color);">${msg}</td></tr>`;
                return;
            }

            if (sessions.length === 0) {
                tbody.innerHTML = '<tr><td colspan="10" style="text-align:center;padding:1.5rem;color:#666;">No attendance records for today</td></tr>';
                return;
            }

            sessions.forEach((s) => {
                const row = document.createElement('tr');
                const isOnDuty = (s.status === 'checked-in' && !s.check_out_time);
                const statusText = isOnDuty ? 'On Duty' : 'Off Duty';
                const statusClass = isOnDuty ? 'active' : 'inactive';

                const inMark = s.check_in_time ? `Yes${inTime ? ` ${inTime}` : ''}` : 'No';
                const outMark = s.check_out_time ? `Yes${outTime ? ` ${outTime}` : ''}` : 'No';

                const cells = weekDates.map((d) => {
                    const isSameDay = d.getTime() === today.getTime();
                    if (!isSameDay) {
                        return '<td style="text-align:center;color:#666;">-</td>';
                    }
                    return `
                        <td style="text-align:center;">
                            <div style="display:grid;grid-template-columns:1fr;gap:0.25rem;font-size:0.85rem;">
                                <span>In: ${inMark}</span>
                                <span>Out: ${outMark}</span>
                            </div>
                        </td>
                    `;
                }).join('');

                row.innerHTML = `
                    <td>${s.employee_id || ''}</td>
                    <td>${s.name || ''}</td>
                    <td>${s.department || ''}</td>
                    <td>${s.location || ''}</td>
                    ${cells}
                    <td><span class="status-badge ${statusClass}">${statusText}</span></td>
                `;
                tbody.appendChild(row);
            });
        } catch (e) {
            tbody.innerHTML = '<tr><td colspan="10" style="text-align:center;padding:1.5rem;color:var(--error-color);">Network error loading attendance status</td></tr>';
        }
    };

    // --- Reports Section ---
    const generateReportBtn = document.getElementById('generateReportBtn');
    if (generateReportBtn) {
        generateReportBtn.addEventListener('click', () => {
            const reportType = document.getElementById('reportType').value;
            const timePeriod = document.getElementById('timePeriod').value;
            const reportOutput = document.getElementById('reportOutput');
            const reportTableHead = document.getElementById('reportTableHead');
            const reportTableBody = document.getElementById('reportTableBody');

            reportOutput.style.display = 'block';

            // Generate report based on type
            if (reportType === 'attendance') {
                reportTableHead.innerHTML = `
                    <tr>
                        <th>ID</th>
                        <th>Name</th>
                        <th>Department</th>
                        <th>Total Days</th>
                        <th>Present</th>
                        <th>Absent</th>
                    </tr>
                `;
                reportTableBody.innerHTML = '';
                Object.entries(employees).forEach(([id, emp]) => {
                    const row = document.createElement('tr');
                    row.innerHTML = `
                        <td>${id}</td>
                        <td>${emp.name}</td>
                        <td>${emp.department}</td>
                        <td>5</td>
                        <td>${emp.status === 'active' ? '5' : '0'}</td>
                        <td>${emp.status === 'active' ? '0' : '5'}</td>
                    `;
                    reportTableBody.appendChild(row);
                });
            }
        });
    }

    // --- Payroll Section ---
    const renderPayrollTable = async () => {
        const tbody = document.getElementById('payrollTableBody');
        if (!tbody) return;

        tbody.innerHTML = '';

        try {
            // Fetch workers from Laravel API
            const response = await fetch('/api/admin/workers', {
                method: 'GET',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || ''
                }
            });

            if (!response.ok) {
                throw new Error('Failed to fetch workers');
            }

            const workers = await response.json();
            tbody.innerHTML = '';

            if (workers.length === 0) {
                tbody.innerHTML = '<tr><td colspan="7" style="text-align: center; padding: 2rem;">No workers found</td></tr>';
                return;
            }

            let totalNetPay = 0;
            let paidCount = 0;

            workers.forEach((worker) => {
                const baseSalary = parseFloat(worker.base_salary || 0);
                const deductions = parseFloat(worker.deductions || 0);
                const netPay = baseSalary - deductions;
                totalNetPay += netPay;

                const row = document.createElement('tr');
                row.innerHTML = `
                    <td>${worker.employee_id || worker.id}</td>
                    <td>${worker.name}</td>
                    <td>P${baseSalary.toLocaleString('en-US', {minimumFractionDigits: 2})}</td>
                    <td>P${deductions.toLocaleString('en-US', {minimumFractionDigits: 2})}</td>
                    <td>P${netPay.toLocaleString('en-US', {minimumFractionDigits: 2})}</td>
                    <td><span class="status-badge inactive">Pending</span></td>
                    <td>
                        <button onclick="processPayroll('${worker.employee_id || worker.id}')" class="btn btn-primary" style="padding: 0.5rem 1rem; font-size: 0.9rem;">
                            Process
                        </button>
                    </td>
                `;
                tbody.appendChild(row);
            });

            // Update metrics
            document.getElementById('totalPayroll').textContent = `P${totalNetPay.toLocaleString('en-US', {minimumFractionDigits: 2})}`;
            document.getElementById('employeesPaid').textContent = `${paidCount}/${workers.length}`;
        } catch (error) {
            console.error('Error loading payroll data:', error);
            tbody.innerHTML = '<tr><td colspan="7" style="text-align: center; padding: 2rem; color: #dc3545;">Error loading payroll data</td></tr>';
        }
    };

    window.processPayroll = (id) => {
        if (confirm(`Process payroll for ${employees[id].name}?`)) {
            const row = event.target.closest('tr');
            const statusCell = row.querySelector('td:nth-child(6)');
            statusCell.innerHTML = '<span class="status-badge active">Paid</span>';
            const actionCell = row.querySelector('td:nth-child(7)');
            actionCell.innerHTML = '<span style="color: #666;">Processed</span>';
            
            const paidCount = document.querySelectorAll('.status-badge.active').length;
            const totalEmployees = Object.keys(employees).length;
            document.getElementById('employeesPaid').textContent = `${paidCount}/${totalEmployees}`;
        }
    };

    // --- Payroll Settings ---
    const payrollSettingsBtn = document.getElementById('payrollSettingsBtn');
    const payrollSettingsModal = document.getElementById('payrollSettingsModal');
    const payrollSettingsForm = document.getElementById('payrollSettingsForm');
    const cancelPayrollSettingsBtn = document.getElementById('cancelPayrollSettingsBtn');
    const payrollSettingsMessage = document.getElementById('payrollSettingsMessage');

    // Load and display payroll summary in modal with editable fields
    const loadPayrollSummary = async () => {
        try {
            const response = await fetch('/api/admin/workers', {
                method: 'GET',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || ''
                }
            });

            if (!response.ok) {
                throw new Error('Failed to fetch workers');
            }

            const workers = await response.json();
            const tbody = document.getElementById('payrollSummaryTableBody');
            
            if (!tbody) return;

            tbody.innerHTML = '';

            if (workers.length === 0) {
                tbody.innerHTML = '<tr><td colspan="6" style="text-align: center; padding: 2rem;">No workers found</td></tr>';
                updateModalTotals(0, 0, 0, 0);
                return;
            }

            workers.forEach((worker) => {
                const baseSalary = parseFloat(worker.base_salary || 0);
                const deductions = parseFloat(worker.deductions || 0);
                const netPay = baseSalary - deductions;

                const row = document.createElement('tr');
                row.dataset.workerId = worker.id;
                row.innerHTML = `
                    <td>${worker.employee_id || worker.id}</td>
                    <td>${worker.name}</td>
                    <td>
                        <input type="number" class="payroll-edit-input" data-field="base_salary" 
                               data-worker-id="${worker.id}"
                               value="${baseSalary}" min="0" step="0.01" 
                               style="width: 100%; padding: 0.5rem; border: 1px solid #ddd; border-radius: 4px; text-align: right;">
                    </td>
                    <td>
                        <input type="number" class="payroll-edit-input" data-field="deductions" 
                               data-worker-id="${worker.id}"
                               value="${deductions}" min="0" step="0.01" 
                               style="width: 100%; padding: 0.5rem; border: 1px solid #ddd; border-radius: 4px; text-align: right;">
                    </td>
                    <td class="net-pay-cell" style="font-weight: 600;">P${netPay.toLocaleString('en-US', {minimumFractionDigits: 2})}</td>
                    <td>
                        <button class="btn btn-primary save-single-payroll-btn" data-worker-id="${worker.id}" 
                                style="padding: 0.4rem 0.8rem; font-size: 0.85rem;">
                            Save
                        </button>
                    </td>
                `;
                tbody.appendChild(row);
            });

            // Update modal totals
            updateModalTotals(workers);
            
            // Attach event listeners for input changes
            attachPayrollEditListeners();
        } catch (error) {
            console.error('Error loading payroll summary:', error);
            const tbody = document.getElementById('payrollSummaryTableBody');
            if (tbody) {
                tbody.innerHTML = '<tr><td colspan="6" style="text-align: center; padding: 2rem; color: #dc3545;">Error loading payroll summary</td></tr>';
            }
        }
    };

    const updateModalTotals = (workers) => {
        let totalNetPay = 0;
        let totalBaseSalary = 0;
        let totalDeductions = 0;

        if (Array.isArray(workers)) {
            workers.forEach((worker) => {
                const baseSalary = parseFloat(worker.base_salary || 0);
                const deductions = parseFloat(worker.deductions || 0);
                const netPay = baseSalary - deductions;
                
                totalNetPay += netPay;
                totalBaseSalary += baseSalary;
                totalDeductions += deductions;
            });
        } else {
            // Calculate from table inputs
            document.querySelectorAll('#payrollSummaryTableBody tr').forEach(row => {
                const baseSalaryInput = row.querySelector('input[data-field="base_salary"]');
                const deductionsInput = row.querySelector('input[data-field="deductions"]');
                
                if (baseSalaryInput && deductionsInput) {
                    const baseSalary = parseFloat(baseSalaryInput.value) || 0;
                    const deductions = parseFloat(deductionsInput.value) || 0;
                    const netPay = baseSalary - deductions;
                    
                    totalNetPay += netPay;
                    totalBaseSalary += baseSalary;
                    totalDeductions += deductions;
                }
            });
        }

        document.getElementById('modalTotalNetPay').textContent = `P${totalNetPay.toLocaleString('en-US', {minimumFractionDigits: 2})}`;
        document.getElementById('modalTotalBaseSalary').textContent = `P${totalBaseSalary.toLocaleString('en-US', {minimumFractionDigits: 2})}`;
        document.getElementById('modalTotalDeductions').textContent = `P${totalDeductions.toLocaleString('en-US', {minimumFractionDigits: 2})}`;
        document.getElementById('modalTotalEmployees').textContent = Array.isArray(workers) ? workers.length : document.querySelectorAll('#payrollSummaryTableBody tr').length;
    };

    const attachPayrollEditListeners = () => {
        // Update net pay when base salary or deductions change
        document.querySelectorAll('.payroll-edit-input').forEach(input => {
            input.addEventListener('input', function() {
                const row = this.closest('tr');
                const baseSalaryInput = row.querySelector('input[data-field="base_salary"]');
                const deductionsInput = row.querySelector('input[data-field="deductions"]');
                const netPayCell = row.querySelector('.net-pay-cell');
                
                const baseSalary = parseFloat(baseSalaryInput.value) || 0;
                const deductions = parseFloat(deductionsInput.value) || 0;
                const netPay = baseSalary - deductions;
                
                netPayCell.textContent = `P${netPay.toLocaleString('en-US', {minimumFractionDigits: 2})}`;
                
                // Recalculate totals
                updateModalTotals();
            });
        });

        // Save single row button handlers
        document.querySelectorAll('.save-single-payroll-btn').forEach(btn => {
            btn.addEventListener('click', async function() {
                const workerId = this.dataset.workerId;
                const row = this.closest('tr');
                await savePayrollRow(row, workerId, this);
            });
        });
    };

    const savePayrollRow = async (row, workerId, saveBtn) => {
        const baseSalaryInput = row.querySelector('input[data-field="base_salary"]');
        const deductionsInput = row.querySelector('input[data-field="deductions"]');

        const baseSalary = parseFloat(baseSalaryInput.value) || 0;
        const deductions = parseFloat(deductionsInput.value) || 0;

        if (baseSalary < 0 || deductions < 0) {
            showPayrollMessage('Base salary and deductions must be non-negative numbers.', 'error');
            return;
        }

        const originalText = saveBtn.textContent;
        saveBtn.disabled = true;
        saveBtn.textContent = 'Saving...';

        try {
            const response = await fetch(`/api/admin/workers/${workerId}`, {
                method: 'PUT',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '',
                    'X-Requested-With': 'XMLHttpRequest'
                },
                credentials: 'same-origin',
                body: JSON.stringify({
                    base_salary: baseSalary,
                    deductions: deductions
                })
            });

            if (!response.ok) {
                throw new Error('Failed to save payroll data');
            }

            saveBtn.textContent = 'Saved!';
            saveBtn.style.background = '#28a745';
            
            setTimeout(() => {
                saveBtn.textContent = originalText;
                saveBtn.style.background = '';
                saveBtn.disabled = false;
            }, 2000);

            // Update totals
            updateModalTotals();
            
            // Also refresh the main payroll table
            await renderPayrollTable();
        } catch (error) {
            console.error('Error saving payroll:', error);
            showPayrollMessage('Failed to save payroll data. Please try again.', 'error');
            saveBtn.disabled = false;
            saveBtn.textContent = originalText;
        }
    };

    const saveAllPayrollChanges = async () => {
        const saveAllBtn = document.getElementById('saveAllPayrollBtn');
        const rows = document.querySelectorAll('#payrollSummaryTableBody tr');
        
        if (rows.length === 0) {
            showPayrollMessage('No payroll data to save.', 'error');
            return;
        }

        const originalText = saveAllBtn.textContent;
        saveAllBtn.disabled = true;
        saveAllBtn.textContent = 'Saving All...';

        let successCount = 0;
        let errorCount = 0;

        for (const row of rows) {
            const workerId = row.dataset.workerId;
            if (!workerId) continue;

            const baseSalaryInput = row.querySelector('input[data-field="base_salary"]');
            const deductionsInput = row.querySelector('input[data-field="deductions"]');

            if (!baseSalaryInput || !deductionsInput) continue;

            const baseSalary = parseFloat(baseSalaryInput.value) || 0;
            const deductions = parseFloat(deductionsInput.value) || 0;

            try {
                const response = await fetch(`/api/admin/workers/${workerId}`, {
                    method: 'PUT',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '',
                        'X-Requested-With': 'XMLHttpRequest'
                    },
                    credentials: 'same-origin',
                    body: JSON.stringify({
                        base_salary: baseSalary,
                        deductions: deductions
                    })
                });

                if (response.ok) {
                    successCount++;
                } else {
                    errorCount++;
                }
            } catch (error) {
                console.error('Error saving payroll for worker:', workerId, error);
                errorCount++;
            }
        }

        saveAllBtn.disabled = false;
        saveAllBtn.textContent = originalText;

        if (errorCount === 0) {
            showPayrollMessage(`Successfully saved ${successCount} employee payroll(s)!`, 'success');
            // Refresh the main payroll table
            await renderPayrollTable();
            
            // Close modal after 2 seconds
            setTimeout(() => {
                if (payrollSettingsModal) {
                    payrollSettingsModal.style.display = 'none';
                }
            }, 2000);
        } else {
            showPayrollMessage(`Saved ${successCount} employee(s), but ${errorCount} failed. Please try again.`, 'error');
        }
    };

    const showPayrollMessage = (message, type) => {
        const messageEl = document.getElementById('payrollSettingsMessage');
        if (messageEl) {
            messageEl.textContent = message;
            messageEl.className = `status-message ${type}`;
            messageEl.style.display = 'block';
            
            if (type === 'success') {
                setTimeout(() => {
                    messageEl.style.display = 'none';
                }, 3000);
            }
        }
    };

    // Show payroll settings modal
    if (payrollSettingsBtn) {
        payrollSettingsBtn.addEventListener('click', async () => {
            await loadPayrollSummary();
            if (payrollSettingsModal) {
                payrollSettingsModal.style.display = 'flex';
            }
        });
    }

    // Save all payroll changes button
    const saveAllPayrollBtn = document.getElementById('saveAllPayrollBtn');
    if (saveAllPayrollBtn) {
        saveAllPayrollBtn.addEventListener('click', async () => {
            await saveAllPayrollChanges();
        });
    }

    // Close payroll settings modal
    if (cancelPayrollSettingsBtn) {
        cancelPayrollSettingsBtn.addEventListener('click', () => {
            if (payrollSettingsModal) {
                payrollSettingsModal.style.display = 'none';
            }
            const messageEl = document.getElementById('payrollSettingsMessage');
            if (messageEl) {
                messageEl.style.display = 'none';
            }
        });
    }

    // Close modal when clicking outside
    if (payrollSettingsModal) {
        payrollSettingsModal.addEventListener('click', (e) => {
            if (e.target === payrollSettingsModal) {
                payrollSettingsModal.style.display = 'none';
                if (payrollSettingsMessage) {
                    payrollSettingsMessage.style.display = 'none';
                }
            }
        });
    }

    // Handle payroll settings form submission
    if (payrollSettingsForm) {
        payrollSettingsForm.addEventListener('submit', async (e) => {
            e.preventDefault();
            
            if (payrollSettingsMessage) {
                payrollSettingsMessage.style.display = 'none';
            }

            const formData = {
                payday: parseInt(document.getElementById('payday').value),
                tax_rate: parseFloat(document.getElementById('tax_rate').value),
                sss_rate: parseFloat(document.getElementById('sss_rate').value),
                philhealth_rate: parseFloat(document.getElementById('philhealth_rate').value),
                pagibig_rate: parseFloat(document.getElementById('pagibig_rate').value),
                overtime_rate: parseFloat(document.getElementById('overtime_rate').value),
                working_hours_per_day: parseInt(document.getElementById('working_hours_per_day').value),
                working_days_per_week: parseInt(document.getElementById('working_days_per_week').value),
            };

            try {
                const response = await fetch('/api/payroll-settings/', {
                    method: 'PUT',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '',
                        'X-Requested-With': 'XMLHttpRequest'
                    },
                    credentials: 'same-origin',
                    body: JSON.stringify(formData)
                });

                const result = await response.json();

                if (result.success) {
                    if (payrollSettingsMessage) {
                        payrollSettingsMessage.textContent = result.message || 'Payroll settings saved successfully!';
                        payrollSettingsMessage.className = 'status-message success';
                        payrollSettingsMessage.style.display = 'block';
                    }
                    
                    // Update next payday display
                    const nextPaydayEl = document.getElementById('nextPayday');
                    if (nextPaydayEl) {
                        const today = new Date();
                        const currentMonth = today.getMonth();
                        const currentYear = today.getFullYear();
                        const payday = formData.payday;
                        
                        let nextPayday = new Date(currentYear, currentMonth, payday);
                        if (nextPayday < today) {
                            nextPayday = new Date(currentYear, currentMonth + 1, payday);
                        }
                        
                        const options = { month: 'short', day: 'numeric', year: 'numeric' };
                        nextPaydayEl.textContent = nextPayday.toLocaleDateString('en-US', options);
                    }
                    
                    // Close modal after 2 seconds
                    setTimeout(() => {
                        if (payrollSettingsModal) {
                            payrollSettingsModal.style.display = 'none';
                        }
                        if (payrollSettingsMessage) {
                            payrollSettingsMessage.style.display = 'none';
                        }
                    }, 2000);
                } else {
                    if (payrollSettingsMessage) {
                        payrollSettingsMessage.textContent = result.message || 'Failed to save payroll settings. Please check your inputs.';
                        payrollSettingsMessage.className = 'status-message error';
                        payrollSettingsMessage.style.display = 'block';
                    }
                }
            } catch (error) {
                console.error('Error saving payroll settings:', error);
                if (payrollSettingsMessage) {
                    payrollSettingsMessage.textContent = 'Error saving payroll settings. Please try again.';
                    payrollSettingsMessage.className = 'status-message error';
                    payrollSettingsMessage.style.display = 'block';
                }
            }
        });
    }

    // --- Initialize Admin App ---
    const initializeAdminApp = async () => {
        renderWorkersTable();
        renderAttendanceStatus();
        await renderPayrollTable();
        
        // Load and display payroll settings (especially next payday)
        try {
            const response = await fetch('/api/payroll-settings/', {
                method: 'GET',
                headers: {
                    'Accept': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest'
                },
                credentials: 'same-origin'
            });

            const result = await response.json();
            
            if (result.success && result.data) {
                const settings = result.data;
                const nextPaydayEl = document.getElementById('nextPayday');
                if (nextPaydayEl && settings.payday) {
                    const today = new Date();
                    const currentMonth = today.getMonth();
                    const currentYear = today.getFullYear();
                    const payday = settings.payday;
                    
                    let nextPayday = new Date(currentYear, currentMonth, payday);
                    if (nextPayday < today) {
                        nextPayday = new Date(currentYear, currentMonth + 1, payday);
                    }
                    
                    const options = { month: 'short', day: 'numeric', year: 'numeric' };
                    nextPaydayEl.textContent = nextPayday.toLocaleDateString('en-US', options);
                }
            }
        } catch (error) {
            console.error('Error loading payroll settings:', error);
        }
    };

    const laravelUser = window.laravelUser || null;
    if (!laravelUser || laravelUser.role !== 'admin') {
        if (userLoginScreen) userLoginScreen.style.display = 'flex';
        if (mainAppContainer) mainAppContainer.style.display = 'none';
        return;
    }

    currentUser = laravelUser;
    if (userLoginScreen) userLoginScreen.style.display = 'none';
    if (mainAppContainer) mainAppContainer.style.display = 'block';
    if (appUserName) {
        appUserName.textContent = currentUser.name;
        appUserName.style.display = 'inline';
    }
    if (appLogoutBtn) appLogoutBtn.style.display = 'inline';

    initializeAdminApp();
});

