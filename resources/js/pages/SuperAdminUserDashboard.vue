<template>
  <div class="super-admin-user-dashboard">
    <div class="container">
      <aside class="sidebar">
        <div class="sidebar-header">
          <div class="logo">
            <img src="/images/ngma-logo.png" alt="Company" class="logo-image" />
            <span>Company</span>
          </div>
          <div class="company-info">Compliance & Attendance Tracking System</div>
          <div class="auth-controls">
            <span class="sidebar-username">{{ currentUser?.name }}</span>
            <button class="sidebar-logout" @click="logout">Logout</button>
          </div>
        </div>
        <div class="sidebar-clock" aria-live="polite">{{ clockTime }}</div>
        <nav class="sidebar-nav">
          <template v-for="item in navItems" :key="item.id">
            <button v-if="item.id !== 'payslips' || currentUser?.role === 'user'" class="nav-btn" :class="{ active: activeSection === item.id }" @click="activeSection = item.id">{{ item.label }}</button>
          </template>
        </nav>
        <div class="sidebar-qr-section">
          <p class="sidebar-qr-title">My QR Code</p>
          <div class="sidebar-qr-image" v-if="currentUser?.employee_id">
            <img :src="`/qr/generate/${currentUser.employee_id}`" :alt="`QR Code for ${currentUser.employee_id}`" @error="handleQrError" @load="handleQrLoad" />
          </div>
          <div class="sidebar-qr-placeholder" v-else>
            <p>No employee ID available</p>
          </div>
          <p class="sidebar-qr-label">QR Code for {{ currentUser?.employee_id }}</p>
          <p class="sidebar-qr-name">{{ currentUser?.name }}</p>
          <p class="sidebar-qr-id">{{ currentUser?.employee_id }}</p>
          <p class="sidebar-qr-instruction">Scan for direct login</p>
        </div>
      </aside>

      <main class="main-content">
        <section class="section" :class="{ active: activeSection === 'checkin' }">
          <h2>Employee CheckIn/Checkout</h2>

          <div class="form-container">
            <div class="form-group">
              <label for="employeeId">Employee ID:</label>
              <input v-model="employeeId" type="text" id="employeeId" placeholder="Enter Employee ID (e.g., SUPER001)" maxlength="10" :readonly="!!currentUser?.employee_id" />
            </div>

            <div class="form-group">
              <label for="fullName">Full Name:</label>
              <input v-model="fullName" type="text" id="fullName" placeholder="Full Name" readonly />
            </div>

            <div class="form-group">
              <label for="department">Department:</label>
              <select id="department" v-model="department" :disabled="!departmentOptions.length">
                <option value="">Select Department</option>
                <option v-for="opt in departmentOptions" :key="opt" :value="opt">{{ opt }}</option>
              </select>
            </div>

            <div class="form-group">
              <label for="location">Location:</label>
              <select id="location" v-model="location" :disabled="!locationOptions.length">
                <option value="">Select Location</option>
                <option v-for="opt in locationOptions" :key="opt" :value="opt">{{ opt }}</option>
              </select>
            </div>

            <div class="button-group">
              <button type="button" id="loginBtn" class="btn btn-login" :disabled="checkInDisabled" @click="checkIn">Check In</button>
              <button type="button" id="logoutBtn" class="btn btn-logout" :disabled="checkOutDisabled" @click="checkOut">Check Out</button>
            </div>

            <div v-if="statusMessage" :class="['status-message', statusType]">{{ statusMessage }}</div>
          </div>

          <div class="status-card">
            <h3>Current Status</h3>
            <div class="current-status">
              <template v-if="currentStatusEntry">
                <p><strong>{{ currentStatusEntry.name }}</strong></p>
                <p>Status: <span :class="'status-' + (currentStatusEntry.status === 'checked-in' ? 'checked-in' : 'checked-out')">{{ (currentStatusEntry.status || '').replace('-', ' ').toUpperCase() }}</span></p>
                <p>Check-in: {{ formatTime(currentStatusEntry.checkInTime) }}</p>
                <p v-if="currentStatusEntry.checkOutTime">Check-out: {{ formatTime(currentStatusEntry.checkOutTime) }}</p>
                <p v-if="currentStatusEntry.checkOutTime && currentStatusEntry.checkInTime">Duration: {{ calculateDuration(currentStatusEntry.checkInTime, currentStatusEntry.checkOutTime) }}</p>
              </template>
              <p v-else>Not logged in</p>
            </div>
          </div>
        </section>

        <section class="section" :class="{ active: activeSection === 'attendance' }">
          <h2>Attendance Status</h2>

          <div class="dashboard-top">
            <div class="stat-card">
              <div class="stat-number">{{ totalEmployees }}</div>
              <div class="stat-label">Total Employees</div>
            </div>
            <div class="stat-card">
              <div class="stat-number">{{ currentlyOnDuty }}</div>
              <div class="stat-label">Currently On Duty</div>
            </div>
          </div>

          <div class="active-sessions-card">
            <h3>Today's Latest Attendance</h3>
            <div class="table-container">
              <table>
                <thead>
                  <tr>
                    <th>Employee ID</th>
                    <th>Name</th>
                    <th>Department</th>
                    <th>Location</th>
                    <th>Check In</th>
                    <th>Check Out</th>
                    <th>Status</th>
                  </tr>
                </thead>
                <tbody>
                  <tr v-for="attendanceRecord in attendanceRecords" :key="attendanceRecord.employeeId">
                    <td>{{ attendanceRecord.employeeId }}</td>
                    <td>{{ attendanceRecord.name }}</td>
                    <td>{{ attendanceRecord.department }}</td>
                    <td>{{ attendanceRecord.location }}</td>
                    <td>{{ formatTime(attendanceRecord.checkInTime) }}</td>
                    <td>{{ formatTime(attendanceRecord.checkOutTime) }}</td>
                    <td>
                      <span class="status-badge" :class="attendanceRecord.status === 'checked-in' ? 'active' : 'inactive'">
                        {{ attendanceRecord.status === 'checked-in' ? 'On Duty' : 'Off Duty' }}
                      </span>
                    </td>
                  </tr>
                  <tr v-if="attendanceRecords.length === 0">
                    <td colspan="7" style="text-align:center;color:#666;">No attendance records for today</td>
                  </tr>
                </tbody>
              </table>
            </div>
          </div>

          <div class="active-sessions-card dtr-logs-card">
            <div class="dtr-card-header">
              <div>
                <h3>My DTR Logs</h3>
                <p>{{ currentEmployeeLabel }}</p>
              </div>
              <div class="dtr-filter-actions">
                <input v-model="selectedDtrDate" type="date" class="dtr-date-input" :max="todayDate" />
                <button type="button" class="dtr-refresh-btn" :disabled="dtrLoading || !dtrLogs.length" @click="printMyDtr">
                  Print DTR
                </button>
                <button type="button" class="dtr-refresh-btn" :disabled="dtrLoading || !currentEmployeeId" @click="findDtrLogs">
                  Find
                </button>
                <button type="button" class="dtr-refresh-btn dtr-refresh-btn--secondary" :disabled="dtrLoading || !currentEmployeeId" @click="clearDtrDate">
                  Recent
                </button>
              </div>
            </div>

            <div v-if="dtrError" class="status-message error">{{ dtrError }}</div>
            <div v-else-if="dtrLoading" class="dtr-empty-state">Loading DTR logs...</div>

            <div v-else class="table-container">
              <table>
                <thead>
                  <tr>
                    <th>Date</th>
                    <th>AM Check In</th>
                    <th>AM Check Out</th>
                    <th>PM Check In</th>
                    <th>PM Check Out</th>
                    <th>Duration</th>
                    <th>Status</th>
                    <th>Actions</th>
                  </tr>
                </thead>
                <tbody>
                  <template v-for="dtrLog in dtrLogs" :key="dtrLog.id">
                    <tr>
                      <td>{{ formatDtrDate(dtrLog.date, dtrLog.checkedInAt) }}</td>
                      <td>{{ formatTime(dtrLog.amCheckedInAt) }}</td>
                      <td>{{ formatTime(dtrLog.amCheckedOutAt) }}</td>
                      <td>{{ formatTime(dtrLog.pmCheckedInAt) }}</td>
                      <td>{{ formatTime(dtrLog.pmCheckedOutAt) }}</td>
                      <td>{{ formatDuration(dtrLog.durationMinutes, dtrLog.checkedInAt, dtrLog.checkedOutAt) }}</td>
                      <td>
                        <span class="status-badge" :class="dtrLog.status === 'checked-in' ? 'active' : 'inactive'">
                          {{ dtrLog.status === 'checked-in' ? 'On Duty' : 'Completed' }}
                        </span>
                      </td>
                      <td>
                        <button type="button" class="view-sessions-btn" @click="toggleSessions(dtrLog.id)">
                          {{ expandedSessions[dtrLog.id] ? 'Hide' : 'View' }} Sessions
                        </button>
                      </td>
                    </tr>
                    <tr v-if="expandedSessions[dtrLog.id]" :key="`${dtrLog.id}-sessions`">
                      <td colspan="8" class="sessions-cell">
                        <div class="sessions-container">
                          <h4>All Check-In/Check-Out Sessions</h4>
                          <div v-if="dtrLog.sessions && dtrLog.sessions.length > 0" class="sessions-list">
                            <div v-for="(session, index) in dtrLog.sessions" :key="index" class="session-item">
                              <span class="session-number">Session {{ index + 1 }}</span>
                              <div class="session-times">
                                <span class="session-time">
                                  <strong>In:</strong> {{ formatTime(session.check_in_at) }}
                                </span>
                                <span class="session-time">
                                  <strong>Out:</strong> {{ formatTime(session.check_out_at) }}
                                </span>
                                <span class="session-duration">
                                  {{ formatDuration(session.duration_minutes, session.check_in_at, session.check_out_at) }}
                                </span>
                              </div>
                            </div>
                          </div>
                          <div v-else class="no-sessions">No session details available</div>
                        </div>
                      </td>
                    </tr>
                  </template>
                  <tr v-if="dtrLogs.length === 0">
                    <td colspan="8" style="text-align:center;color:#666;">No DTR logs yet</td>
                  </tr>
                </tbody>
              </table>
            </div>
          </div>
        </section>

        <section class="section" :class="{ active: activeSection === 'payslips' }">
          <h2>My Payslips</h2>
          <div v-if="payslipError" class="status-message error">{{ payslipError }}</div>
          <div v-else-if="payslipLoading" class="dtr-empty-state">Loading payslips...</div>
          <div v-else class="active-sessions-card">
            <div class="table-container">
              <table>
                <thead><tr><th>Payroll period</th><th>Worked</th><th>Overtime</th><th>Gross base</th><th>Deductions</th><th>Net pay</th><th>Document</th></tr></thead>
                <tbody>
                  <tr v-for="payslip in payslips" :key="payslip.id">
                    <td>{{ formatPayrollPeriod(payslip.run) }}</td>
                    <td>{{ formatDuration(payslip.worked_minutes) }}</td>
                    <td>{{ formatDuration(payslip.overtime_minutes) }} · {{ formatPeso(payslip.overtime_pay) }}</td>
                    <td>{{ formatPeso(payslip.base_pay) }}</td>
                    <td>{{ formatPeso(Number(payslip.absence_deduction) + Number(payslip.late_deduction) + Number(payslip.other_deductions)) }}</td>
                    <td><strong>{{ formatPeso(payslip.net_pay) }}</strong></td>
                    <td><button type="button" class="dtr-refresh-btn" @click="printMyPayslip(payslip)">Print / Save PDF</button></td>
                  </tr>
                  <tr v-if="payslips.length === 0"><td colspan="7" style="text-align:center;color:#666;">No approved payslips yet.</td></tr>
                </tbody>
              </table>
            </div>
          </div>
        </section>

        <section class="section" :class="{ active: activeSection === 'compliance' }">
          <h2>Compliance & Issues</h2>

          <div class="filter-group">
            <input v-model="complianceSearch" type="text" placeholder="Search by Employee ID or Name" />
            <select v-model="filterStatus">
              <option value="">All Issues</option>
              <option value="Critical">Critical</option>
              <option value="Warning">Warning</option>
              <option value="Info">Info</option>
              <option value="Resolved">Resolved</option>
            </select>
          </div>

          <div class="issues-container">
            <table>
              <thead>
                <tr>
                  <th>Employee ID</th>
                  <th>Employee Name</th>
                  <th>Issue Type</th>
                  <th>Description</th>
                  <th>Status</th>
                  <th>Date</th>
                  <th>Actions</th>
                </tr>
              </thead>
              <tbody>
                <tr v-if="filteredIssues.length === 0">
                  <td colspan="7" style="text-align:center;color:#666;">No issues to display</td>
                </tr>
                <tr v-for="issue in filteredIssues" :key="issue.id">
                  <td>{{ issue.employee_id }}</td>
                  <td>{{ issue.employee_name }}</td>
                  <td>{{ issue.type }}</td>
                  <td>{{ issue.description }}</td>
                  <td>{{ issue.status }}</td>
                  <td>{{ issue.date }}</td>
                  <td>--</td>
                </tr>
              </tbody>
            </table>
          </div>

          <div class="issue-categories">
            <h3>Common Compliance Issues</h3>
            <div class="categories-grid">
              <div class="category-card"><strong>&#9888;&#65039; Late Arrival</strong><p>Logged in after shift start time</p></div>
              <div class="category-card"><strong>&#10060; Unclocked Exit</strong><p>Left without logging out properly</p></div>
              <div class="category-card"><strong>&#128274; Unauthorized Access</strong><p>Access to restricted areas</p></div>
              <div class="category-card"><strong>&#9201;&#65039; Extended Breaks</strong><p>Break duration exceeds policy</p></div>
              <div class="category-card"><strong>&#128683; No-Show</strong><p>Scheduled but did not arrive</p></div>
              <div class="category-card"><strong>&#128260; System Errors</strong><p>Login/Logout system failures</p></div>
            </div>
          </div>
        </section>

        <section class="section" :class="{ active: activeSection === 'profile' }">
          <h2>My Profile</h2>
          
          <div class="profile-summary-card">
            <div class="profile-avatar">{{ profileInitials }}</div>
            <div class="profile-summary-info">
              <h3>{{ currentUser?.employee_id }}</h3>
              <p class="profile-name">{{ currentUser?.name }}</p>
              <p class="profile-meta">{{ currentUser?.department || '-' }} - {{ currentUser?.location || '-' }}</p>
              <span class="status-badge" :class="currentUser?.status === 'active' ? 'active' : 'inactive'">
                {{ currentUser?.status || 'inactive' }}
              </span>
            </div>
          </div>

          <div class="profile-cards-grid">
            <div class="profile-card">
              <h4>Employment Information</h4>
              <dl class="profile-list">
                <div><dt>Employee ID</dt><dd>{{ currentUser?.employee_id || '-' }}</dd></div>
                <div><dt>Department</dt><dd>{{ currentUser?.department || '-' }}</dd></div>
                <div><dt>Location</dt><dd>{{ currentUser?.location || '-' }}</dd></div>
                <div><dt>Joined</dt><dd>{{ formatDate(currentUser?.created_at) }}</dd></div>
              </dl>
            </div>

            <div class="profile-card">
              <h4>Account Information</h4>
              <dl class="profile-list">
                <div><dt>Full Name</dt><dd>{{ currentUser?.name || '-' }}</dd></div>
                <div><dt>Email</dt><dd>{{ currentUser?.email || '-' }}</dd></div>
                <div><dt>Role</dt><dd>{{ currentUser?.role || '-' }}</dd></div>
                <div><dt>Birthdate</dt><dd>{{ currentUser?.birthdate || '-' }}</dd></div>
                <div><dt>Email Verified</dt><dd>{{ formatDate(currentUser?.email_verified_at) }}</dd></div>
              </dl>
            </div>

            <div class="profile-card profile-card--full">
              <h4>Payroll Snapshot</h4>
              <div class="profile-pay-grid">
                <div><span>Base Salary</span><strong>P{{ formatPeso(currentUser?.base_salary || 0) }}</strong></div>
                <div><span>Deductions</span><strong>P{{ formatPeso(currentUser?.deductions || 0) }}</strong></div>
                <div><span>Net Salary</span><strong>P{{ formatPeso((currentUser?.base_salary || 0) - (currentUser?.deductions || 0)) }}</strong></div>
                <div><span>Last Updated</span><strong>{{ formatDate(currentUser?.updated_at) }}</strong></div>
              </div>
            </div>
          </div>
        </section>
      </main>
    </div>
    <footer class="footer">
      <p>&copy; {{ new Date().getFullYear() }} Company. All rights reserved. | System Version 1.0</p>
    </footer>

    <!-- Profile Modal -->
    <div class="modal" :style="{ display: showProfileModal ? 'flex' : 'none' }" @click.self="showProfileModal = false">
      <div class="modal-card">
        <div class="modal-header">
          <h3>Worker Profile</h3>
          <button type="button" class="modal-close" @click="showProfileModal = false">×</button>
        </div>
        <div class="modal-body">
          <div class="profile-avatar">{{ profileInitials }}</div>
          <dl class="profile-list">
            <div><dt>Employee ID</dt><dd>{{ selectedWorker?.employee_id }}</dd></div>
            <div><dt>Name</dt><dd>{{ selectedWorker?.name }}</dd></div>
            <div><dt>Department</dt><dd>{{ selectedWorker?.department }}</dd></div>
            <div><dt>Location</dt><dd>{{ selectedWorker?.location }}</dd></div>
            <div><dt>Position</dt><dd>{{ selectedWorker?.position || '-' }}</dd></div>
            <div><dt>Title</dt><dd>{{ selectedWorker?.title || '-' }}</dd></div>
            <div><dt>Birthdate</dt><dd>{{ selectedWorker?.birthdate || '-' }}</dd></div>
            <div><dt>Status</dt><dd>{{ selectedWorker?.status }}</dd></div>
          </dl>
        </div>
      </div>
    </div>

    <!-- QR Modal -->
    <div class="modal" :style="{ display: showQrModal ? 'flex' : 'none' }" @click.self="showQrModal = false">
      <div class="modal-card modal-card--qr">
        <div class="modal-header">
          <h3>QR Code</h3>
          <button type="button" class="modal-close" @click="showQrModal = false">×</button>
        </div>
        <div class="modal-body modal-body--qr">
          <div class="qr-display">
            <img :src="`/qr/generate/${selectedWorker?.employee_id}`" :alt="`QR Code for ${selectedWorker?.employee_id}`" />
          </div>
          <p>{{ selectedWorker?.employee_id }}</p>
          <p>{{ selectedWorker?.name }}</p>
        </div>
      </div>
    </div>
  </div>
</template>

<script setup>
import { computed, onMounted, ref, watch } from 'vue';
import { calculateDuration, useAttendance } from '../composables/useAttendance';

const currentUser = ref(window.laravelUser || null);
const clockTime = ref('--:--:-- --');
const activeSection = ref('checkin');
const navItems = [{ id: 'checkin', label: 'Checkin/Checkout' }, { id: 'attendance', label: 'Attendance' }, { id: 'payslips', label: 'Payslips' }, { id: 'compliance', label: 'Compliance' }, { id: 'profile', label: 'Profile' }];

const { attendance, loadAttendanceData, syncButtonsFromServerStatus, fetchWorker, csrfToken } = useAttendance(currentUser);

const employeeId = ref('');
const fullName = ref('');
const department = ref('');
const location = ref('');
const statusMessage = ref('');
const statusType = ref('info');
const checkInDisabled = ref(false);
const checkOutDisabled = ref(true);

const departmentOptions = ref(['Administration', 'IT Support', 'Security', 'Maintenance']);
const locationOptions = ref(['Main Office', 'Server Room', 'Security Office', 'Data Center']);

const dtrLogs = ref([]);
const dtrLoading = ref(false);
const dtrError = ref('');
const payslips = ref([]);
const payslipLoading = ref(false);
const payslipError = ref('');
const selectedDtrDate = ref('');
const expandedSessions = ref({});
const todayDate = new Intl.DateTimeFormat('en-CA', {
  year: 'numeric',
  month: '2-digit',
  day: '2-digit',
  timeZone: 'Asia/Manila',
}).format(new Date());

const complianceSearch = ref('');
const filterStatus = ref('');

const showProfileModal = ref(false);
const selectedWorker = ref(null);
const showQrModal = ref(null);

const attendanceRecords = computed(() => Object.values(attendance.value));
const totalEmployees = computed(() => attendanceRecords.value.length);
const currentlyOnDuty = computed(() => attendanceRecords.value.filter((r) => r?.status === 'checked-in').length);
const currentEmployeeId = computed(() => (currentUser.value?.employee_id || '').trim().toUpperCase());
const currentEmployeeLabel = computed(() => {
  if (!currentEmployeeId.value) {
    return 'Log in as an employee to view your recent DTR entries.';
  }
  return `${currentUser.value?.name || 'Employee'} (${currentEmployeeId.value})`;
});

const currentStatusEntry = computed(() => {
  const id = employeeId.value.trim().toUpperCase();
  if (!id || !attendance.value[id]) {
    return null;
  }
  return attendance.value[id];
});

const profileInitials = computed(() => {
  const name = String(currentUser.value?.name || '').trim();
  if (!name) return 'SA';
  return name.split(/\s+/).slice(0, 2).map((part) => part.charAt(0).toUpperCase()).join('');
});

const issues = computed(() => {
  const currentEmployeeId = String(currentUser.value?.employee_id || '').trim().toUpperCase();
  const attendanceRows = Object.values(attendance.value || {}).filter((row) => {
    if (!currentEmployeeId) {
      return true;
    }
    return String(row?.employeeId || '').trim().toUpperCase() === currentEmployeeId;
  });
  const generatedIssues = [];
  const now = new Date();

  attendanceRows.forEach((row) => {
    if (Array.isArray(row?.complianceIssues) && row.complianceIssues.length > 0) {
      generatedIssues.push(...row.complianceIssues);
      return;
    }

    if (!row?.employeeId || !row?.checkInTime) {
      return;
    }

    const checkIn = new Date(row.checkInTime);
    if (Number.isNaN(checkIn.getTime())) {
      return;
    }

    const workDate = new Date(checkIn);
    const morningStart = new Date(workDate);
    morningStart.setHours(7, 0, 0, 0);
    const morningEnd = new Date(workDate);
    morningEnd.setHours(11, 0, 0, 0);

    const afternoonStart = new Date(workDate);
    afternoonStart.setHours(13, 0, 0, 0);
    const afternoonEnd = new Date(workDate);
    afternoonEnd.setHours(17, 0, 0, 0);

    let shiftLabel = '';
    let lateMinutes = 0;
    let shiftEnd = null;

    if (checkIn >= morningStart && checkIn <= morningEnd) {
      shiftLabel = 'Morning';
      lateMinutes = Math.max(0, Math.floor((checkIn.getTime() - morningStart.getTime()) / 60000));
      shiftEnd = morningEnd;
    } else if (checkIn >= afternoonStart && checkIn <= afternoonEnd) {
      shiftLabel = 'Afternoon';
      lateMinutes = Math.max(0, Math.floor((checkIn.getTime() - afternoonStart.getTime()) / 60000));
      shiftEnd = afternoonEnd;
    } else {
      generatedIssues.push({
        id: `${row.employeeId}-${checkIn.toISOString()}-unauthorized-access`,
        employee_id: row.employeeId,
        employee_name: row.name || '-',
        type: 'Unauthorized Access',
        description: `Check-in recorded outside working hours at ${checkIn.toLocaleTimeString('en-US', { hour: '2-digit', minute: '2-digit', hour12: true })}. Allowed windows: 7:00 AM-11:00 AM, 1:00 PM-5:00 PM.`,
        status: 'Critical',
        date: checkIn.toLocaleDateString('en-US', {
          year: 'numeric',
          month: 'short',
          day: 'numeric',
        }),
      });
      return;
    }

    if (lateMinutes > 0) {
      const severity = lateMinutes >= 60 ? 'Critical' : 'Warning';
      generatedIssues.push({
        id: `${row.employeeId}-${checkIn.toISOString()}-late`,
        employee_id: row.employeeId,
        employee_name: row.name || '-',
        type: 'Late Arrival',
        description: `${shiftLabel} shift: arrived ${lateMinutes} minute${lateMinutes === 1 ? '' : 's'} late (Work starts at ${shiftLabel === 'Morning' ? '7:00 AM' : '1:00 PM'})`,
        status: severity,
        date: checkIn.toLocaleDateString('en-US', {
          year: 'numeric',
          month: 'short',
          day: 'numeric',
        }),
      });
    }

    const checkOut = row?.checkOutTime ? new Date(row.checkOutTime) : null;

    if (checkOut && Number.isNaN(checkOut.getTime())) {
      generatedIssues.push({
        id: `${row.employeeId}-${checkIn.toISOString()}-system-error`,
        employee_id: row.employeeId,
        employee_name: row.name || '-',
        type: 'System Errors',
        description: 'Invalid check-out timestamp detected in attendance record.',
        status: 'Warning',
        date: checkIn.toLocaleDateString('en-US', {
          year: 'numeric',
          month: 'short',
          day: 'numeric',
        }),
      });
      return;
    }

    if (checkOut && checkOut < checkIn) {
      generatedIssues.push({
        id: `${row.employeeId}-${checkIn.toISOString()}-time-sequence-error`,
        employee_id: row.employeeId,
        employee_name: row.name || '-',
        type: 'System Errors',
        description: 'Check-out time occurs earlier than check-in time.',
        status: 'Critical',
        date: checkIn.toLocaleDateString('en-US', {
          year: 'numeric',
          month: 'short',
          day: 'numeric',
        }),
      });
      return;
    }

    if (!checkOut) {
      if (shiftEnd && now > shiftEnd) {
        generatedIssues.push({
          id: `${row.employeeId}-${checkIn.toISOString()}-unclocked-exit`,
          employee_id: row.employeeId,
          employee_name: row.name || '-',
          type: 'Unclocked Exit',
          description: `${shiftLabel} shift appears incomplete. No check-out logged before shift end.`,
          status: 'Warning',
          date: checkIn.toLocaleDateString('en-US', {
            year: 'numeric',
            month: 'short',
            day: 'numeric',
          }),
        });
      }
      return;
    }

    const sessionMinutes = Math.floor((checkOut.getTime() - checkIn.getTime()) / 60000);
    if (sessionMinutes > 300) {
      generatedIssues.push({
        id: `${row.employeeId}-${checkIn.toISOString()}-extended-break`,
        employee_id: row.employeeId,
        employee_name: row.name || '-',
        type: 'Extended Breaks',
        description: `Session length ${sessionMinutes} minutes exceeded expected shift duration.`,
        status: 'Info',
        date: checkIn.toLocaleDateString('en-US', {
          year: 'numeric',
          month: 'short',
          day: 'numeric',
        }),
      });
    }
  });

  return generatedIssues;
});

const filteredIssues = computed(() => {
  let filtered = [...issues.value];
  const query = (complianceSearch.value || '').toLowerCase();

  if (query) {
    filtered = filtered.filter((issue) => {
      return (issue.employee_id || '').toLowerCase().includes(query) || (issue.employee_name || '').toLowerCase().includes(query);
    });
  }

  if (filterStatus.value) {
    filtered = filtered.filter((issue) => issue.status === filterStatus.value);
  }

  return filtered;
});

onMounted(async () => {
  document.title = 'Super Admin - User Dashboard';
  updateClock();
  setInterval(updateClock, 1000);
  
  if (currentUser.value?.employee_id) {
    employeeId.value = (currentUser.value.employee_id || '').trim().toUpperCase();
    await autoFill();
  }
  
  await loadAttendanceData();
  await loadDtrLogs();
  if (currentUser.value?.role === 'user') {
    await loadMyPayslips();
  }
  await syncButtonsFromServerStatus(employeeId.value || currentUser.value?.employee_id);
  setInterval(loadAttendanceData, 60000);
  setInterval(loadDtrLogs, 120000);
});

watch(() => currentUser.value, (user) => {
  if (user?.employee_id) {
    employeeId.value = (user.employee_id || '').trim().toUpperCase();
    autoFill();
  }
}, { immediate: true });

watch(() => attendance.value, (attendanceMap) => {
  const id = employeeId.value.trim().toUpperCase();
  if (!id) return;
  
  const status = attendanceMap[id];
  if (status?.status === 'checked-in') {
    checkInDisabled.value = true;
    checkOutDisabled.value = false;
    return;
  }
  
  checkInDisabled.value = false;
  checkOutDisabled.value = true;
}, { deep: true });

watch(currentEmployeeId, loadDtrLogs);
watch(activeSection, (section) => {
  if (section === 'payslips') {
    loadMyPayslips();
  }
});

function updateClock() {
  clockTime.value = new Date().toLocaleTimeString('en-US', {
    hour: '2-digit',
    minute: '2-digit',
    second: '2-digit',
    hour12: true,
    timeZone: 'Asia/Manila',
  });
}

function formatTime(dateValue) {
  if (!dateValue) return '--';
  return new Date(dateValue).toLocaleTimeString('en-US', {
    hour: '2-digit',
    minute: '2-digit',
    hour12: true,
    timeZone: 'Asia/Manila',
  });
}

function formatDate(dateValue) {
  if (!dateValue) return '--';
  return new Date(dateValue).toLocaleDateString('en-US', {
    month: 'short',
    day: 'numeric',
    year: 'numeric',
    timeZone: 'Asia/Manila',
  });
}

function showStatus(message, type = 'info') {
  statusMessage.value = message;
  statusType.value = type;
}

async function autoFill() {
  const id = (currentUser.value?.employee_id || employeeId.value || '').trim().toUpperCase();
  if (!id) return;
  
  if (currentUser.value?.name) {
    fullName.value = currentUser.value.name;
  }
  
  const worker = await fetchWorker(id);
  if (!worker) return;
  
  fullName.value = worker.name || '';
  department.value = worker.department || '';
  location.value = worker.location || '';
  
  await syncButtonsFromServerStatus(id);
}

async function checkIn() {
  const id = employeeId.value.trim().toUpperCase();
  if (!id) {
    showStatus('Please enter Employee ID', 'error');
    return;
  }
  
  const worker = await fetchWorker(id);
  if (!worker) {
    showStatus(`Employee ${id} not found`, 'error');
    return;
  }
  
  checkInDisabled.value = true;
  
  try {
    const res = await fetch('/api/attendance/checkin', {
      method: 'POST',
      headers: {
        'Content-Type': 'application/json',
        Accept: 'application/json',
        'X-CSRF-TOKEN': csrfToken(),
        'X-Requested-With': 'XMLHttpRequest',
      },
      credentials: 'same-origin',
      body: JSON.stringify({ employee_id: id }),
    });
    
    const payload = await res.json().catch(() => null);
    
    if (!res.ok || !payload?.success) {
      showStatus(payload?.message || 'Failed to check in', 'error');
      checkInDisabled.value = false;
      return;
    }
    
    fullName.value = worker.name;
    department.value = worker.department || '';
    location.value = worker.location || '';
    showStatus(payload.message || `${worker.name} checked in successfully`, 'success');
    checkOutDisabled.value = false;
    await syncButtonsFromServerStatus(id);
    await loadAttendanceData();
  } catch (error) {
    showStatus('Network error: failed to check in', 'error');
    checkInDisabled.value = false;
  }
}

async function checkOut() {
  const id = employeeId.value.trim().toUpperCase();
  if (!id) {
    showStatus('Please enter Employee ID', 'error');
    return;
  }
  
  checkOutDisabled.value = true;
  
  try {
    const res = await fetch('/api/attendance/checkout', {
      method: 'POST',
      headers: {
        'Content-Type': 'application/json',
        Accept: 'application/json',
        'X-CSRF-TOKEN': csrfToken(),
        'X-Requested-With': 'XMLHttpRequest',
      },
      credentials: 'same-origin',
      body: JSON.stringify({ employee_id: id }),
    });
    
    const payload = await res.json().catch(() => null);
    
    if (!res.ok || !payload?.success) {
      showStatus(payload?.message || 'Failed to check out', 'error');
      checkOutDisabled.value = false;
      return;
    }
    
    showStatus(payload.message || 'Checked out successfully', 'success');
    checkInDisabled.value = false;
    await syncButtonsFromServerStatus(id);
    await loadAttendanceData();
  } catch (error) {
    showStatus('Network error: failed to check out', 'error');
    checkOutDisabled.value = false;
  }
}

async function loadDtrLogs(date = '') {
  if (!currentEmployeeId.value) {
    dtrLogs.value = [];
    return;
  }
  
  dtrLoading.value = true;
  dtrError.value = '';
  
  try {
    const query = date ? `?date=${encodeURIComponent(date)}` : '';
    const response = await fetch(`/api/attendance/logs/${encodeURIComponent(currentEmployeeId.value)}${query}`, {
      headers: {
        Accept: 'application/json',
        'X-Requested-With': 'XMLHttpRequest',
      },
      credentials: 'same-origin',
    });
    const payload = await response.json().catch(() => ({}));
    
    if (!response.ok || !payload?.success || !Array.isArray(payload?.data)) {
      throw new Error(payload?.message || 'Failed to load DTR logs.');
    }
    
    dtrLogs.value = payload.data.map((log) => ({
      id: log.id,
      date: log.date || '',
      status: log.status || 'checked-out',
      checkedInAt: log.checked_in_at ? new Date(log.checked_in_at) : null,
      checkedOutAt: log.checked_out_at ? new Date(log.checked_out_at) : null,
      amCheckedInAt: log.am_checked_in_at ? new Date(log.am_checked_in_at) : null,
      amCheckedOutAt: log.am_checked_out_at ? new Date(log.am_checked_out_at) : null,
      pmCheckedInAt: log.pm_checked_in_at ? new Date(log.pm_checked_in_at) : null,
      pmCheckedOutAt: log.pm_checked_out_at ? new Date(log.pm_checked_out_at) : null,
      durationMinutes: log.duration_minutes,
      sessions: log.sessions || [],
    }));
  } catch (error) {
    dtrError.value = error.message || 'Failed to load DTR logs.';
  } finally {
    dtrLoading.value = false;
  }
}

function findDtrLogs() {
  loadDtrLogs(selectedDtrDate.value);
}

function clearDtrDate() {
  selectedDtrDate.value = '';
  loadDtrLogs();
}

async function loadMyPayslips() {
  if (currentUser.value?.role !== 'user') {
    payslips.value = [];
    return;
  }

  payslipLoading.value = true;
  payslipError.value = '';
  try {
    const response = await fetch('/api/payroll/mine', {
      headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
      credentials: 'same-origin',
    });
    const payload = await response.json().catch(() => ({}));
    if (!response.ok || !payload?.success || !Array.isArray(payload?.data)) {
      throw new Error(payload?.message || 'Failed to load payslips.');
    }
    payslips.value = payload.data;
  } catch (error) {
    payslipError.value = error.message || 'Failed to load payslips.';
  } finally {
    payslipLoading.value = false;
  }
}

function escapePrintHtml(value) {
  return String(value ?? '').replace(/[&<>"']/g, (character) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' })[character]);
}

function openPrintableDocument(title, content) {
  const popup = window.open('', '_blank');
  if (!popup) {
    showStatus('Allow pop-ups to print or save this document as PDF.', 'error');
    return;
  }
  popup.document.write(`<!doctype html><html><head><title>${escapePrintHtml(title)}</title><style>body{font:14px Arial,sans-serif;margin:32px;color:#111}h1{text-align:center}p{text-align:center}table{width:100%;border-collapse:collapse;margin-top:24px}th,td{border:1px solid #444;padding:8px;text-align:left}th{background:#eee}@media print{body{margin:12mm}}</style></head><body>${content}</body></html>`);
  popup.document.close();
  popup.focus();
  window.setTimeout(() => popup.print(), 250);
}

function printMyDtr() {
  const rows = dtrLogs.value.map((log) => {
    const sessions = (log.sessions || []).map((session) => `<tr><td>${escapePrintHtml(formatDtrDate(log.date, log.checkedInAt))}</td><td>${escapePrintHtml(formatTime(session.check_in_at))}</td><td>${escapePrintHtml(formatTime(session.check_out_at))}</td><td>${escapePrintHtml(formatDuration(session.duration_minutes, session.check_in_at, session.check_out_at))}</td></tr>`).join('');
    return sessions || `<tr><td>${escapePrintHtml(formatDtrDate(log.date, log.checkedInAt))}</td><td>${escapePrintHtml(formatTime(log.amCheckedInAt))}</td><td>${escapePrintHtml(formatTime(log.pmCheckedOutAt || log.checkedOutAt))}</td><td>${escapePrintHtml(formatDuration(log.durationMinutes, log.checkedInAt, log.checkedOutAt))}</td></tr>`;
  }).join('');
  openPrintableDocument('Daily Time Record', `<h1>Daily Time Record</h1><p>${escapePrintHtml(currentUser.value?.name)} (${escapePrintHtml(currentEmployeeId.value)})</p><p>All times in Asia/Manila</p><table><thead><tr><th>Date</th><th>Check In</th><th>Check Out</th><th>Duration</th></tr></thead><tbody>${rows}</tbody></table>`);
}

function formatPayrollPeriod(run) {
  if (!run) return '--';
  return `${String(run.period_start).slice(0, 10)} – ${String(run.period_end).slice(0, 10)}`;
}

function printMyPayslip(payslip) {
  const deductions = Number(payslip.absence_deduction) + Number(payslip.late_deduction) + Number(payslip.other_deductions);
  openPrintableDocument('Individual Payslip', `<h1>Individual Payslip</h1><p>${escapePrintHtml(currentUser.value?.name)} (${escapePrintHtml(currentEmployeeId.value)})</p><p>${escapePrintHtml(formatPayrollPeriod(payslip.run))}</p><table><tbody><tr><th>Base pay</th><td>${escapePrintHtml(formatPeso(payslip.base_pay))}</td></tr><tr><th>Overtime pay</th><td>${escapePrintHtml(formatPeso(payslip.overtime_pay))}</td></tr><tr><th>Absence deduction</th><td>${escapePrintHtml(formatPeso(payslip.absence_deduction))}</td></tr><tr><th>Late deduction</th><td>${escapePrintHtml(formatPeso(payslip.late_deduction))}</td></tr><tr><th>Other deductions</th><td>${escapePrintHtml(formatPeso(payslip.other_deductions))}</td></tr><tr><th>Total deductions</th><td>${escapePrintHtml(formatPeso(deductions))}</td></tr><tr><th>Net pay</th><td><strong>${escapePrintHtml(formatPeso(payslip.net_pay))}</strong></td></tr></tbody></table><p>Worked: ${escapePrintHtml(formatDuration(payslip.worked_minutes))} · Overtime: ${escapePrintHtml(formatDuration(payslip.overtime_minutes))}</p>`);
}

function toggleSessions(logId) {
  expandedSessions.value[logId] = !expandedSessions.value[logId];
}

function formatDtrDate(dateValue, fallbackDateValue) {
  if (dateValue) {
    const [year, month, day] = dateValue.split('-').map(Number);
    if (year && month && day) {
      return new Date(year, month - 1, day).toLocaleDateString('en-US', {
        month: 'short',
        day: 'numeric',
        year: 'numeric',
      });
    }
  }
  return formatDate(fallbackDateValue);
}

function formatDuration(durationMinutes, checkInTime, checkOutTime) {
  let minutes = Number.isFinite(Number(durationMinutes)) ? Number(durationMinutes) : null;
  
  if (minutes === null && checkInTime && checkOutTime) {
    minutes = Math.max(0, Math.floor((new Date(checkOutTime) - new Date(checkInTime)) / (1000 * 60)));
  }
  
  if (minutes === null) return '--';
  return `${Math.floor(minutes / 60)}h ${minutes % 60}m`;
}

function formatPeso(value) {
  const n = Number(value || 0);
  return n.toLocaleString('en-PH', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
}

function handleQrError() {
  console.error('Failed to load QR code');
}

function handleQrLoad() {
  console.log('QR code loaded successfully');
}

async function logout() {
  try {
    await fetch('/logout', {
      method: 'POST',
      credentials: 'same-origin',
      headers: { 'X-CSRF-TOKEN': csrfToken(), 'X-Requested-With': 'XMLHttpRequest' },
    });
    window.location.href = '/super-admin/dashboard';
  } catch (error) {
    console.error('Logout failed:', error);
  }
}

function openProfileModal(worker) {
  selectedWorker.value = worker;
  showProfileModal.value = true;
}

function openQrModal(worker) {
  selectedWorker.value = worker;
  showQrModal.value = true;
}
</script>

<style scoped>
.super-admin-user-dashboard {
  min-height: 100vh;
  background: #f1f5f9;
}

.container {
  display: grid;
  grid-template-columns: 280px minmax(0, 1fr);
  min-height: 100vh;
  background: #f1f5f9;
}

.sidebar {
  background: #0f172a;
  color: #e8f1ef;
  display: flex;
  flex-direction: column;
  padding: 24px 20px;
  border-right: 1px solid #1e293b;
}

.sidebar-header {
  padding: 0 10px 28px;
}

.logo {
  font-size: 1.5rem;
  font-weight: 700;
  color: #3b82f6;
  margin-bottom: 4px;
  display: flex;
  align-items: center;
  gap: 12px;
}

.logo-image {
  width: 40px;
  height: 40px;
  object-fit: contain;
}

.company-info {
  font-size: 0.85rem;
  color: #94a3b8;
  margin-bottom: 16px;
}

.auth-controls {
  display: flex;
  flex-direction: column;
  gap: 8px;
  padding: 16px 10px 0;
  border-top: 1px solid #334155;
}

.sidebar-username {
  font-size: 0.9rem;
  color: #f8fafc;
}

.sidebar-username {
  font-size: 0.9rem;
  color: #f8fafc;
}

.sidebar-logout {
  background: transparent;
  border: 1px solid #475569;
  color: #f8fafc;
  padding: 8px 12px;
  border-radius: 4px;
  cursor: pointer;
  font-size: 0.85rem;
  transition: all 0.2s;
}

.sidebar-logout:hover {
  background: #1e293b;
  border-color: #3b82f6;
}

.sidebar-clock {
  padding: 16px 10px;
  font-size: 1.25rem;
  font-weight: 600;
  color: #3b82f6;
  text-align: center;
}

.sidebar-nav {
  display: grid;
  gap: 5px;
  margin-top: 8px;
}

.nav-btn {
  border: none;
  background: transparent;
  color: #94a3b8;
  text-align: left;
  padding: 12px 16px;
  border-radius: 6px;
  cursor: pointer;
  font-weight: 500;
  font-size: 0.9rem;
  transition: all 0.2s;
}

.nav-btn:hover {
  background: #1e293b;
  color: #f8fafc;
}

.nav-btn.active {
  background: #3b82f6;
  color: white;
  font-weight: 600;
}

.sidebar-qr-section {
  margin-top: auto;
  padding: 20px 10px;
  border-top: 1px solid #334155;
  text-align: center;
}

.sidebar-qr-title {
  font-size: 0.85rem;
  color: #94a3b8;
  margin-bottom: 12px;
}

.sidebar-qr-image {
  width: 100px;
  height: 100px;
  margin: 0 auto 12px;
  background: #10b981;
  border-radius: 8px;
  display: flex;
  align-items: center;
  justify-content: center;
  overflow: hidden;
  border: 2px solid #ffffff;
}

.sidebar-qr-image img {
  width: 100%;
  height: 100%;
  object-fit: contain;
}

.sidebar-qr-placeholder {
  width: 100px;
  height: 100px;
  margin: 0 auto 12px;
  background: #10b981;
  border-radius: 8px;
  display: flex;
  align-items: center;
  justify-content: center;
  border: 2px solid #ffffff;
  color: #ffffff;
  font-size: 0.75rem;
}

.sidebar-qr-label {
  font-size: 0.8rem;
  color: #94a3b8;
  margin-bottom: 4px;
}

.sidebar-qr-name {
  font-size: 0.9rem;
  color: #f8fafc;
  font-weight: 600;
  margin-bottom: 2px;
}

.sidebar-qr-id {
  font-size: 0.85rem;
  color: #3b82f6;
  margin-bottom: 8px;
}

.sidebar-qr-instruction {
  font-size: 0.75rem;
  color: #64748b;
}

.main-content {
  padding: 32px clamp(20px, 4vw, 56px);
  background: #f1f5f9;
}

.section {
  display: none;
}

.section.active {
  display: block;
}

.section h2 {
  margin: 0 0 24px;
  color: #1e293b;
  font-size: 1.5rem;
}

.form-container {
  background: #ffffff;
  padding: 24px;
  border-radius: 12px;
  margin-bottom: 24px;
  border: 1px solid #e2e8f0;
  box-shadow: 0 1px 3px rgba(0, 0, 0, 0.1);
}

.form-group {
  margin-bottom: 16px;
}

.form-group label {
  display: block;
  margin-bottom: 8px;
  color: #475569;
  font-size: 0.9rem;
  font-weight: 500;
}

.form-group input,
.form-group select {
  width: 100%;
  padding: 10px 12px;
  background: #ffffff;
  border: 1px solid #cbd5e1;
  border-radius: 6px;
  color: #1e293b;
  font-size: 0.95rem;
}

.form-group input:focus,
.form-group select:focus {
  outline: none;
  border-color: #3b82f6;
  box-shadow: 0 0 0 3px rgba(59, 130, 246, 0.1);
}

.form-group input:disabled,
.form-group select:disabled {
  opacity: 0.6;
  cursor: not-allowed;
}

.button-group {
  display: flex;
  gap: 12px;
  margin-top: 20px;
}

.btn {
  padding: 10px 24px;
  border-radius: 6px;
  font-weight: 600;
  cursor: pointer;
  transition: all 0.2s;
  border: none;
  font-size: 0.95rem;
}

.btn-login {
  background: #10b981;
  color: white;
}

.btn-login:hover:not(:disabled) {
  background: #059669;
}

.btn-login:disabled {
  opacity: 0.5;
  cursor: not-allowed;
}

.btn-logout {
  background: #ef4444;
  color: white;
}

.btn-logout:hover:not(:disabled) {
  background: #dc2626;
}

.btn-logout:disabled {
  opacity: 0.5;
  cursor: not-allowed;
}

.status-message {
  margin-top: 16px;
  padding: 12px;
  border-radius: 6px;
  font-size: 0.9rem;
}

.status-message.success {
  background: rgba(16, 185, 129, 0.2);
  color: #10b981;
  border: 1px solid #10b981;
}

.status-message.error {
  background: rgba(239, 68, 68, 0.2);
  color: #ef4444;
  border: 1px solid #ef4444;
}

.status-message.info {
  background: rgba(59, 130, 246, 0.2);
  color: #3b82f6;
  border: 1px solid #3b82f6;
}

.status-card {
  background: #ffffff;
  padding: 24px;
  border-radius: 12px;
  border: 1px solid #e2e8f0;
  box-shadow: 0 1px 3px rgba(0, 0, 0, 0.1);
}

.status-card h3 {
  margin: 0 0 16px;
  color: #1e293b;
  font-size: 1.1rem;
}

.current-status p {
  margin: 8px 0;
  color: #64748b;
}

.current-status strong {
  color: #1e293b;
}

.status-checked-in {
  color: #10b981;
  font-weight: 600;
}

.status-checked-out {
  color: #64748b;
  font-weight: 600;
}

.dashboard-top {
  display: grid;
  grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
  gap: 16px;
  margin-bottom: 24px;
}

.stat-card {
  background: #ffffff;
  padding: 20px;
  border-radius: 8px;
  border: 1px solid #e2e8f0;
  text-align: center;
  box-shadow: 0 1px 3px rgba(0, 0, 0, 0.1);
}

.stat-number {
  font-size: 2rem;
  font-weight: 700;
  color: #3b82f6;
  margin-bottom: 4px;
}

.stat-label {
  color: #64748b;
  font-size: 0.9rem;
}

.active-sessions-card {
  background: #ffffff;
  padding: 24px;
  border-radius: 12px;
  margin-bottom: 24px;
  border: 1px solid #e2e8f0;
  box-shadow: 0 1px 3px rgba(0, 0, 0, 0.1);
}

.active-sessions-card h3 {
  margin: 0 0 16px;
  color: #1e293b;
  font-size: 1.1rem;
}

.table-container {
  overflow-x: auto;
}

.table-container table {
  width: 100%;
  border-collapse: collapse;
}

.table-container th {
  background: #f8fafc;
  color: #475569;
  padding: 12px;
  text-align: left;
  font-weight: 600;
  font-size: 0.85rem;
  border-bottom: 1px solid #e2e8f0;
}

.table-container td {
  padding: 12px;
  color: #1e293b;
  border-bottom: 1px solid #f1f5f9;
  font-size: 0.9rem;
}

.table-container tr:last-child td {
  border-bottom: none;
}

.empty-cell {
  text-align: center;
  color: #64748b;
  padding: 24px;
}

.status-badge {
  padding: 4px 10px;
  border-radius: 12px;
  font-size: 0.8rem;
  font-weight: 600;
}

.status-badge.active {
  background: rgba(16, 185, 129, 0.2);
  color: #10b981;
}

.status-badge.inactive {
  background: rgba(100, 116, 139, 0.2);
  color: #64748b;
}

.dtr-logs-card {
  background: #ffffff;
  padding: 24px;
  border-radius: 12px;
  border: 1px solid #e2e8f0;
  box-shadow: 0 1px 3px rgba(0, 0, 0, 0.1);
}

.dtr-card-header {
  display: flex;
  justify-content: space-between;
  align-items: center;
  margin-bottom: 16px;
  flex-wrap: wrap;
  gap: 16px;
}

.dtr-card-header h3 {
  margin: 0;
  color: #1e293b;
  font-size: 1.1rem;
}

.dtr-card-header p {
  margin: 4px 0 0;
  color: #64748b;
  font-size: 0.85rem;
}

.dtr-filter-actions {
  display: flex;
  gap: 8px;
  align-items: center;
}

.dtr-date-input {
  padding: 8px 12px;
  background: #ffffff;
  border: 1px solid #cbd5e1;
  border-radius: 6px;
  color: #1e293b;
  font-size: 0.9rem;
}

.dtr-refresh-btn {
  padding: 8px 16px;
  background: #3b82f6;
  color: white;
  border: none;
  border-radius: 6px;
  cursor: pointer;
  font-weight: 600;
  font-size: 0.85rem;
  transition: all 0.2s;
}

.dtr-refresh-btn:hover:not(:disabled) {
  background: #2563eb;
}

.dtr-refresh-btn:disabled {
  opacity: 0.5;
  cursor: not-allowed;
}

.dtr-refresh-btn--secondary {
  background: #475569;
}

.dtr-refresh-btn--secondary:hover:not(:disabled) {
  background: #64748b;
}

.dtr-empty-state {
  text-align: center;
  padding: 40px;
  color: #64748b;
}

.filter-group {
  display: flex;
  gap: 12px;
  margin-bottom: 24px;
  flex-wrap: wrap;
}

.filter-group input,
.filter-group select {
  padding: 10px 16px;
  background: #ffffff;
  border: 1px solid #cbd5e1;
  border-radius: 6px;
  color: #1e293b;
  font-size: 0.9rem;
}

.filter-group input {
  flex: 1;
  min-width: 200px;
}

.filter-group select {
  min-width: 150px;
}

.issues-container {
  background: #ffffff;
  padding: 24px;
  border-radius: 12px;
  margin-bottom: 24px;
  border: 1px solid #e2e8f0;
  box-shadow: 0 1px 3px rgba(0, 0, 0, 0.1);
}

.issue-categories {
  background: #ffffff;
  padding: 24px;
  border-radius: 12px;
  border: 1px solid #e2e8f0;
  box-shadow: 0 1px 3px rgba(0, 0, 0, 0.1);
}

.issue-categories h3 {
  margin: 0 0 16px;
  color: #1e293b;
  font-size: 1.1rem;
}

.categories-grid {
  display: grid;
  grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
  gap: 16px;
}

.category-card {
  background: #f8fafc;
  padding: 16px;
  border-radius: 8px;
  border: 1px solid #e2e8f0;
}

.category-card strong {
  display: block;
  color: #1e293b;
  margin-bottom: 8px;
  font-size: 0.95rem;
}

.category-card p {
  color: #64748b;
  font-size: 0.85rem;
  margin: 0;
}

.profile-summary-card {
  background: #3b82f6;
  padding: 24px;
  border-radius: 12px;
  margin-bottom: 24px;
  display: flex;
  align-items: center;
  gap: 20px;
  box-shadow: 0 1px 3px rgba(0, 0, 0, 0.1);
}

.profile-avatar {
  width: 80px;
  height: 80px;
  border-radius: 50%;
  background: #ffffff;
  color: #3b82f6;
  display: flex;
  align-items: center;
  justify-content: center;
  font-size: 1.5rem;
  font-weight: 700;
  flex-shrink: 0;
}

.profile-summary-info h3 {
  margin: 0 0 8px;
  color: #ffffff;
  font-size: 1.5rem;
  font-weight: 700;
}

.profile-name {
  margin: 0 0 4px;
  color: #e0f2fe;
  font-size: 1.1rem;
  font-weight: 600;
}

.profile-meta {
  margin: 0 0 12px;
  color: #bae6fd;
  font-size: 0.9rem;
}

.profile-cards-grid {
  display: grid;
  grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
  gap: 24px;
  margin-bottom: 24px;
}

.profile-card {
  background: #ffffff;
  padding: 24px;
  border-radius: 12px;
  border: 1px solid #e2e8f0;
  box-shadow: 0 1px 3px rgba(0, 0, 0, 0.1);
}

.profile-card h4 {
  margin: 0 0 16px;
  color: #1e293b;
  font-size: 1.1rem;
  font-weight: 600;
  padding-bottom: 12px;
  border-bottom: 1px solid #e2e8f0;
}

.profile-card--full {
  grid-column: 1 / -1;
}

.profile-list {
  display: flex;
  flex-direction: column;
  gap: 12px;
}

.profile-list div {
  display: flex;
  justify-content: space-between;
  padding: 8px 0;
  border-bottom: 1px solid #f1f5f9;
}

.profile-list div:last-child {
  border-bottom: none;
}

.profile-list dt {
  color: #64748b;
  font-size: 0.9rem;
  font-weight: 500;
}

.profile-list dd {
  color: #1e293b;
  font-size: 0.95rem;
  font-weight: 600;
  text-align: right;
}

.profile-pay-grid {
  display: grid;
  grid-template-columns: repeat(2, 1fr);
  gap: 16px;
}

.profile-pay-grid div {
  display: flex;
  flex-direction: column;
  gap: 4px;
  padding: 12px;
  background: #f8fafc;
  border-radius: 8px;
}

.profile-pay-grid span {
  color: #64748b;
  font-size: 0.85rem;
}

.profile-pay-grid strong {
  color: #1e293b;
  font-size: 1rem;
  font-weight: 700;
}

.footer {
  text-align: center;
  padding: 24px;
  color: #64748b;
  font-size: 0.85rem;
  border-top: 1px solid #e2e8f0;
  background: #f1f5f9;
}

@media (max-width: 768px) {
  .container {
    grid-template-columns: 1fr;
  }

  .sidebar {
    padding: 16px;
  }

  .button-group {
    flex-direction: column;
  }

  .dtr-card-header {
    flex-direction: column;
    align-items: stretch;
  }

  .dtr-filter-actions {
    flex-direction: column;
  }

  .filter-group {
    flex-direction: column;
  }

  .categories-grid {
    grid-template-columns: 1fr;
  }

  .profile-summary-card {
    flex-direction: column;
    text-align: center;
  }

  .profile-cards-grid {
    grid-template-columns: 1fr;
  }

  .profile-pay-grid {
    grid-template-columns: 1fr;
  }
}

.view-sessions-btn {
  padding: 4px 12px;
  font-size: 12px;
  background: #0d7563;
  color: white;
  border: none;
  border-radius: 4px;
  cursor: pointer;
}
.view-sessions-btn:hover {
  background: #0a6353;
}
.sessions-cell {
  padding: 0;
}
.sessions-container {
  padding: 16px;
  background: #f8fafc;
}
.sessions-container h4 {
  margin: 0 0 12px;
  color: #18222d;
  font-size: 14px;
}
.sessions-list {
  display: flex;
  flex-direction: column;
  gap: 8px;
}
.session-item {
  display: flex;
  flex-direction: column;
  gap: 4px;
  padding: 8px;
  background: white;
  border: 1px solid #e2e8f0;
  border-radius: 4px;
}
.session-number {
  font-size: 12px;
  font-weight: 700;
  color: #64748b;
}
.session-times {
  display: flex;
  gap: 16px;
  flex-wrap: wrap;
}
.session-time {
  font-size: 13px;
  color: #475467;
}
.session-time strong {
  color: #18222d;
}
.session-duration {
  font-size: 13px;
  color: #64748b;
  margin-left: auto;
}
.no-sessions {
  color: #64748b;
  font-size: 13px;
}
</style>
