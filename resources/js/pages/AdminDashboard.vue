<template>
  <div>
    <div v-if="!isAdmin" class="admin-login-screen">
      <div class="admin-login-card">
        <h2>{{ systemName }} Admin Login</h2>
        <form @submit.prevent="submitLogin">
          <input type="hidden" name="intended_role" value="admin" />
          <div class="form-group"><label for="employee_id_login">Admin ID</label><input id="employee_id_login" v-model="loginForm.employee_id" type="text" required placeholder="Enter Employee ID" /></div>
          <div class="form-group"><label for="password_login">Password</label><input id="password_login" v-model="loginForm.password" type="password" required placeholder="Enter Password" /></div>
          <div class="remember-row"><input id="remember_me" class="remember-checkbox" v-model="loginForm.remember" type="checkbox" /><label for="remember_me">Remember me</label></div>
          <button type="submit" class="btn btn-login">Login</button>
          <div v-if="loginMessage" class="status-message error">{{ loginMessage }}</div>
        </form>
      </div>
    </div>

    <div v-else id="mainAppContainer">
      <div class="container">
        <aside class="sidebar">
          <div class="sidebar-header">
            <div class="logo">{{ systemName }}</div>
            <div class="company-info">Admin Panel</div>
            <div class="auth-controls"><span class="sidebar-username">{{ currentUser?.name }}</span><button class="sidebar-logout" @click="logout">Logout</button></div>
          </div>
          <div class="sidebar-clock" aria-live="polite">{{ clockTime }}</div>
          <nav class="sidebar-nav">
            <button v-for="item in navItems" :key="item.id" class="nav-btn" :class="{ active: activeSection === item.id }" @click="activeSection = item.id">{{ item.label }}</button>
          </nav>
        </aside>

        <main class="main-content">
          <section class="section" :class="{ active: activeSection === 'workers' }">
            <div class="section-toolbar"><h2>Workers Management</h2><div class="toolbar-actions"><input v-model="workerSearch" type="text" class="toolbar-input" placeholder="Search workers..." /><button class="btn btn-login" @click="openAddWorkerModal">+ Add Worker</button></div></div>
            <div class="table-container"><table><thead><tr><th>ID</th><th>Name</th><th>Department</th><th>Location</th><th>Status</th><th>Actions</th></tr></thead><tbody>
              <tr v-if="workersLoading"><td colspan="6" class="empty-cell">Loading workers...</td></tr>
              <tr v-else-if="filteredWorkers.length===0"><td colspan="6" class="empty-cell">No workers found</td></tr>
              <tr v-for="w in filteredWorkers" :key="w.id"><td>{{ w.employee_id || w.id }}</td><td>{{ w.name }}</td><td>{{ w.department }}</td><td>{{ w.location }}</td><td><span class="status-badge" :class="w.status==='active'?'active':'inactive'">{{ w.status || 'inactive' }}</span></td><td><button class="btn-icon" @click="openEmployeeProfile(w)">Profile</button><button class="btn-icon" @click="openQrModal(w)">QR</button><button class="btn-icon" @click="openEditWorkerModal(w)">Edit</button><button class="btn-icon btn-icon-danger" @click="deleteWorker(w)">Del</button></td></tr>
            </tbody></table></div>
          </section>

          <section class="section" :class="{ active: activeSection === 'status' }">
            <div class="section-toolbar"><h2>Attendance Status</h2><select v-model="selectedWeek" class="toolbar-select"><option v-for="w in weekOptions" :key="w" :value="w">{{ w }}</option></select></div>
            <div class="table-container"><table><thead><tr><th>ID</th><th>Name</th><th>Department</th><th>Location</th><th>Mon</th><th>Tue</th><th>Wed</th><th>Thu</th><th>Fri</th><th>Status</th></tr></thead><tbody>
              <tr v-if="attendanceLoading"><td colspan="10" class="empty-cell">Loading attendance...</td></tr>
              <tr v-else-if="attendanceRecords.length===0"><td colspan="10" class="empty-cell">No attendance records for today</td></tr>
              <tr v-for="r in attendanceRecords" :key="r.employee_id"><td>{{ r.employee_id }}</td><td>{{ r.name }}</td><td>{{ r.department }}</td><td>{{ r.location }}</td><td style="text-align:center;"><div style="display:grid;gap:0.2rem;font-size:0.85rem;"><span>In: {{ r.check_in_time ? formatTime(r.check_in_time) : 'X' }}</span><span>Out: {{ r.check_out_time ? formatTime(r.check_out_time) : 'X' }}</span></div></td><td style="text-align:center;">-</td><td style="text-align:center;">-</td><td style="text-align:center;">-</td><td style="text-align:center;">-</td><td><span class="status-badge" :class="r.status==='checked-in'?'active':'inactive'">{{ r.status==='checked-in'?'On Duty':'Off Duty' }}</span></td></tr>
            </tbody></table></div>
          </section>

          <section class="section" :class="{ active: activeSection === 'reports' }">
            <h2>Generate Report</h2>
            <div class="split-form-row">
              <div class="form-group"><label>Report Type</label><div class="select-chevron-wrap"><select v-model="reportType" class="select-with-chevron"><option value="attendance">Attendance Report</option><option value="payroll">Payroll Report</option><option value="compliance">Compliance Report</option><option value="summary">Summary Report</option></select></div></div>
              <div class="form-group"><label>Time Period</label><div class="select-chevron-wrap"><select v-model="timePeriod" class="select-with-chevron"><option value="daily">Daily</option><option value="weekly">Weekly</option><option value="monthly">Monthly</option><option value="yearly">Yearly</option></select></div></div>
            </div>
            <div class="toolbar-actions">
              <button class="btn btn-login" :disabled="reportLoading" @click="generateReport">{{ reportLoading ? 'Generating...' : 'Generate' }}</button>
              <button class="btn btn-secondary" :disabled="reportLoading || reportRows.length===0" @click="exportReport">Export</button>
            </div>
            <div class="report-output" style="display:block;margin-top:1.5rem;">
              <div class="report-header-card">
                <div>
                  <h3>{{ reportTitle }}</h3>
                  <p>{{ reportPeriodLabel }}</p>
                </div>
              </div>
              <div v-if="reportMessage" :class="['status-message', reportMessageType]">{{ reportMessage }}</div>
              <div class="table-container">
                <table>
                  <thead>
                    <tr>
                      <th v-for="column in reportColumns" :key="column.key">{{ column.label }}</th>
                    </tr>
                  </thead>
                  <tbody>
                    <tr v-if="reportRows.length===0">
                      <td :colspan="reportColumns.length || 1" class="empty-cell">No report data available</td>
                    </tr>
                    <tr v-for="(row, rowIndex) in reportRows" :key="row.employee_id || row.department || row.name || rowIndex">
                      <td v-for="column in reportColumns" :key="`${rowIndex}-${column.key}`">{{ formatReportValue(row[column.key], column.format) }}</td>
                    </tr>
                  </tbody>
                </table>
              </div>
            </div>
          </section>

          <section class="section" :class="{ active: activeSection === 'payroll' }">
            <h2>Payroll, Payslips & DTR</h2>
            <div class="admin-stat-grid">
              <div class="stat-card"><div class="stat-label">Period Net Pay</div><div class="stat-number">{{ formatPeso(selectedPayrollTotal) }}</div></div>
              <div class="stat-card"><div class="stat-label">Employees in Run</div><div class="stat-number">{{ selectedPayrollRun?.items?.length || 0 }}</div></div>
              <div class="stat-card"><div class="stat-label">Run Status</div><div class="stat-number stat-number--small">{{ selectedPayrollRun?.status || 'Not created' }}</div></div>
            </div>
            <div class="payroll-run-controls">
              <label>Payroll cycle
                <select v-model="newPayrollPeriodType">
                  <option value="weekly">Weekly (Monday–Sunday)</option>
                  <option value="semi_monthly">Semi-monthly (1st–15th / 16th–month-end)</option>
                </select>
              </label>
              <label>{{ newPayrollPeriodType === 'weekly' ? 'Choose a date in the week' : 'Payroll month' }}
                <input v-model="newPayrollReference" :type="newPayrollPeriodType === 'weekly' ? 'date' : 'month'" />
              </label>
              <label v-if="newPayrollPeriodType === 'semi_monthly'">Half
                <select v-model.number="newPayrollHalf">
                  <option :value="1">1st–15th</option>
                  <option :value="2">16th–month-end</option>
                </select>
              </label>
              <button type="button" class="btn btn-login" :disabled="payrollBusy" @click="createPayrollRun">Create draft payroll</button>
              <button type="button" class="btn btn-secondary" @click="openPayrollSettingsModal">Payroll settings</button>
            </div>
            

            <div class="sample-preview-panel">
              <h3>Sample Payslip Preview</h3>
              <p>Select an active employee to calculate a sample payslip using sample attendance records only. This does not create an actual payroll record.</p>

              <div class="payroll-run-controls">
                <label>Sample employee
                  <select v-model="sampleWorkerId">
                    <option value="">Select employee</option>
                    <option
                      v-for="worker in workers.filter(w => w.status === 'active')"
                      :key="worker.id"
                      :value="worker.id"
                    >
                      {{ worker.name }} — {{ worker.employee_id }}
                    </option>
                  </select>
                </label>

                <button
                  type="button"
                  class="btn btn-secondary"
                  :disabled="samplePreviewBusy || !sampleWorkerId"
                  @click="generateSamplePreview"
                >
                  {{ samplePreviewBusy ? 'Calculating...' : 'Preview Sample Payslip' }}
                </button>
              </div>

              <div v-if="samplePreviewMessage" class="status-message info">
                {{ samplePreviewMessage }}
              </div>

              <div v-if="samplePreview" class="table-container">
                <h4>{{ samplePreview.worker_name }} — {{ samplePreview.employee_id }}</h4>
                <p>{{ samplePreview.period_start }} to {{ samplePreview.period_end }}</p>

                <table>
                  <tbody>
                    <tr><th>Total Paid Hours</th><td>{{ formatHours(samplePreview.worked_minutes) }}</td></tr>
                    <tr><th>Payable Days</th><td>{{ samplePreview.payable_days }}</td></tr>
                    <tr><th>Base Pay</th><td>{{ formatPeso(samplePreview.base_pay) }}</td></tr>
                    <tr><th>Overtime Pay</th><td>{{ formatPeso(samplePreview.overtime_pay) }}</td></tr>
                    <tr><th>Absence Deduction</th><td>{{ formatPeso(samplePreview.absence_deduction) }}</td></tr>
                    <tr><th>Late Deduction</th><td>{{ formatPeso(samplePreview.late_deduction) }}</td></tr>
                    <tr><th>Other Deductions</th><td>{{ formatPeso(samplePreview.other_deductions) }}</td></tr>
                    <tr><th>Net Pay</th><td><strong>{{ formatPeso(samplePreview.net_pay) }}</strong></td></tr>
                  </tbody>
                </table>

                <h4>Sample Daily Attendance</h4>
                <table>
                  <thead>
                    <tr>
                      <th>Date</th>
                      <th>Check In</th>
                      <th>Check Out</th>
                      <th>Paid Hours</th>
                      <th>Status</th>
                    </tr>
                  </thead>
                  <tbody>
                    <tr v-for="day in samplePreview.daily_records" :key="day.date">
                      <td>{{ day.date }}</td>
                      <td>{{ day.check_in || '—' }}</td>
                      <td>{{ day.check_out || '—' }}</td>
                      <td>{{ formatHours(day.worked_minutes) }}</td>
                      <td>{{ day.status }}</td>
                    </tr>
                  </tbody>
                </table>
              </div>
            </div>

<div v-if="payrollMessage" :class="['status-message', payrollMessageType]">{{ payrollMessage }}</div>
            <div class="payroll-run-list">
              <strong>Recent runs:</strong>
              <button v-for="run in payrollRuns" :key="run.id" type="button" class="btn btn-secondary" @click="loadPayrollRun(run.id)">
                {{ formatPeriod(run) }} · {{ run.status }}
              </button>
              <span v-if="!payrollRuns.length">No payroll runs yet.</span>
            </div>
            <template v-if="selectedPayrollRun">
              <div class="section-toolbar section-toolbar--tight">
                <h3>{{ formatPeriod(selectedPayrollRun) }} — {{ selectedPayrollRun.status }}</h3>
                <button v-if="selectedPayrollRun.status === 'draft'" type="button" class="btn btn-login" :disabled="payrollBusy" @click="approvePayrollRun">Approve and issue payslips</button>
              </div>
              <p class="payroll-review-note">Review suggested absence deductions and mark approved leave or holidays before approval. Scan times are shown in Asia/Manila time.</p>
              <div class="table-container"><table><thead><tr><th>Employee</th><th>Days paid</th><th>Hours</th><th>Overtime</th><th>Absence</th><th>Late</th><th>Net Pay</th><th>Documents</th></tr></thead><tbody>
                <template v-for="item in selectedPayrollRun.items" :key="item.id">
                  <tr>
                    <td>{{ item.worker_name }}<small class="payroll-employee-id">{{ item.employee_id }}</small></td>
                    <td>{{ item.payable_days }}</td>
                    <td>{{ formatHours(item.worked_minutes) }}</td>
                    <td>{{ formatHours(item.overtime_minutes) }} · {{ formatPeso(item.overtime_pay) }}</td>
                    <td>{{ item.absent_days }} · {{ formatPeso(item.absence_deduction) }}</td>
                    <td>{{ formatHours(item.late_minutes) }} · {{ formatPeso(item.late_deduction) }}</td>
                    <td>{{ formatPeso(item.net_pay) }}</td>
                    <td class="payroll-document-actions">
                      <button type="button" class="btn btn-secondary btn-small" @click="togglePayrollDetails(item.id)">Review</button>
                      <button type="button" class="btn btn-secondary btn-small" @click="printPayrollDocument(item, 'dtr')">Print DTR</button>
                      <button type="button" class="btn btn-secondary btn-small" @click="printPayrollDocument(item, 'payslip')">Payslip</button>
                    </td>
                  </tr>
                  <tr v-if="expandedPayrollItems[item.id]">
                    <td colspan="8">
                      <div class="table-container"><table class="payroll-daily-table"><thead><tr><th>Date</th><th>Check In (Manila)</th><th>Check Out (Manila)</th><th>Hours</th><th>Late</th><th>Overtime</th><th>Absence / Leave</th></tr></thead><tbody>
                        <tr v-for="day in item.daily_records" :key="day.date">
                          <td>{{ day.date }}</td><td>{{ day.check_in || '—' }}</td><td>{{ day.check_out || '—' }}</td>
                          <td>{{ formatHours(day.worked_minutes) }}</td><td>{{ formatHours(day.late_minutes) }}</td><td>{{ formatHours(day.overtime_minutes) }}</td>
                          <td>
                            <label v-if="day.status === 'absence_suggested' || day.status === 'upcoming' || day.exempt" class="payroll-exempt-toggle">
                              <input type="checkbox" :checked="day.exempt" :disabled="selectedPayrollRun.status !== 'draft' || payrollBusy" @change="togglePayrollExemption(item, day)" />
                              Approved leave/holiday
                            </label>
                            <span v-else>{{ day.status === 'present' ? 'Present' : '—' }}</span>
                          </td>
                        </tr>
                      </tbody></table></div>
                    </td>
                  </tr>
                </template>
                <tr v-if="!selectedPayrollRun.items?.length"><td colspan="8" class="empty-cell">No active employees found for this organization.</td></tr>
              </tbody></table></div>
            </template>
          </section>

        </main>
      </div>
      <footer class="footer"><p>&copy; {{ new Date().getFullYear() }} {{ systemName }}. All rights reserved. | System Version 1.0</p></footer>
    </div>

    <div class="admin-modal" :style="{ display: showWorkerModal ? 'flex' : 'none' }" @click.self="showWorkerModal=false">
      <div class="admin-modal-card admin-modal-card--worker">
        <div class="admin-modal-header admin-modal-header--worker">
          <div>
            <p class="admin-modal-eyebrow">Worker Management</p>
            <h3>{{ editingWorkerId ? 'Edit Worker' : 'Add Worker' }}</h3>
          </div>
          <button type="button" class="admin-modal-close" aria-label="Close worker modal" @click="showWorkerModal = false">×</button>
        </div>
        <form class="worker-form" @submit.prevent="saveWorker">
          <div class="worker-form-grid">
            <div class="form-group worker-form-group worker-form-group--wide"><label>Employee ID</label><input v-model="workerForm.employee_id" type="text" readonly placeholder="Auto-generated employee ID" :disabled="Boolean(editingWorkerId)" /></div>
            <div class="form-group worker-form-group worker-form-group--wide"><label>Name</label><input v-model="workerForm.name" type="text" required /></div>
            <div class="form-group worker-form-group"><label>Department</label><select v-model="workerForm.department" required><option value="">Select Department</option><option value="Mining Operations">Mining Operations</option><option value="Ore Processing">Ore Processing</option><option value="Equipment Maintenance">Equipment Maintenance</option><option value="Safety and Compliance">Safety and Compliance</option></select></div>
            <div class="form-group worker-form-group"><label>Location</label><select v-model="workerForm.location" required><option value="">Select Location</option><option value="Pit A">Pit A</option><option value="Pit B">Pit B</option><option value="Pit C">Pit C</option><option value="Processing Plant">Processing Plant</option><option value="Main Office">Main Office</option></select></div>
            <div class="form-group worker-form-group worker-form-group--wide"><label>Birthdate</label><input v-model="workerForm.birthdate" type="date" required /></div>
            <div class="form-group worker-form-group worker-form-group--wide">
              <label>Scheduled Workdays</label>
              <div class="schedule-days">
                <label v-for="day in scheduleDays" :key="day.value"><input v-model="workerForm.work_days" type="checkbox" :value="day.value" /> {{ day.label }}</label>
              </div>
            </div>
            <div class="form-group worker-form-group"><label>Shift Start</label><input v-model="workerForm.shift_start_time" type="time" required /></div>
            <div class="form-group worker-form-group"><label>Shift End</label><input v-model="workerForm.shift_end_time" type="time" required /></div>
            <div class="form-group worker-form-group worker-form-group--wide"><label>Unpaid Break (minutes)</label><input v-model.number="workerForm.shift_break_minutes" type="number" min="0" max="240" required /></div>
            <div class="form-group worker-form-group worker-form-group--wide"><label>Emergency Contact Name</label><input v-model="workerForm.emergency_contact_name" type="text" placeholder="Emergency contact person" /></div>
            <div class="form-group worker-form-group"><label>Relationship</label><input v-model="workerForm.emergency_contact_relationship" type="text" placeholder="e.g., Spouse, Parent" /></div>
            <div class="form-group worker-form-group"><label>Emergency Phone</label><input v-model="workerForm.emergency_contact_phone" type="text" placeholder="Contact phone number" /></div>
          </div>
          <div v-if="workerSaveError" class="status-message error">{{ workerSaveError }}</div>
          <div class="modal-actions modal-actions--worker"><button type="submit" class="btn btn-login" :disabled="workerSaving">{{ workerSaving ? 'Saving…' : 'Save Worker' }}</button><button type="button" class="btn btn-secondary" :disabled="workerSaving" @click="showWorkerModal=false">Cancel</button></div>
        </form>
      </div>
    </div>

    <div class="admin-modal admin-modal--scroll" :style="{ display: showPayrollModal ? 'flex' : 'none' }" @click.self="showPayrollModal=false">
      <div class="admin-modal-card admin-modal-card--payroll">
        <div class="admin-modal-header admin-modal-header--payroll">
          <div>
            <p class="admin-modal-eyebrow">Payroll Management</p>
            <h3>Edit Payroll Settings</h3>
          </div>
          <button type="button" class="admin-modal-close" aria-label="Close payroll settings modal" @click="showPayrollModal = false">x</button>
        </div>
        <div class="payroll-modal-body">
          <div class="admin-stat-grid admin-stat-grid--modal">
            <div class="stat-card"><div class="stat-label">Total Net Pay</div><div class="stat-number">{{ formatPeso(payrollModalTotals.net) }}</div></div>
            <div class="stat-card stat-card--info"><div class="stat-label">Total Base Salary</div><div class="stat-number">{{ formatPeso(payrollModalTotals.base) }}</div></div>
            <div class="stat-card stat-card--warning"><div class="stat-label">Total Deductions</div><div class="stat-number">{{ formatPeso(payrollModalTotals.deductions) }}</div></div>
            <div class="stat-card"><div class="stat-label">Total Employees</div><div class="stat-number">{{ editablePayrollWorkers.length }}</div></div>
          </div>
          <div class="table-container table-container--payroll"><table class="payroll-settings-table"><thead><tr><th>Employee ID</th><th>Name</th><th>Base Salary</th><th>Deductions</th><th>Net Pay</th><th>Action</th></tr></thead><tbody>
            <tr v-for="w in editablePayrollWorkers" :key="`edit-pay-${w.id}`"><td>{{ w.employee_id || w.id }}</td><td>{{ w.name }}</td><td><input v-model.number="w.base_salary" class="payroll-edit-input" type="number" min="0" step="0.01" /></td><td><input v-model.number="w.deductions" class="payroll-edit-input" type="number" min="0" step="0.01" /></td><td style="font-weight:600;">{{ formatPeso((w.base_salary||0)-(w.deductions||0)) }}</td><td><button class="btn btn-primary btn-save-inline" @click="savePayrollRow(w)">Save</button></td></tr>
          </tbody></table></div>
          <div v-if="payrollModalMessage" :class="['status-message', payrollModalMessageType]">{{ payrollModalMessage }}</div>
          <div class="modal-actions modal-actions--payroll"><button class="btn btn-login" @click="saveAllPayrollChanges">Save All Changes</button><button class="btn btn-secondary" @click="showPayrollModal=false">Close</button></div>
        </div>
      </div>
    </div>

    <div class="admin-modal" :style="{ display: showQrModal ? 'flex' : 'none' }" @click.self="showQrModal=false">
      <div class="admin-modal-card admin-modal-card--qr admin-modal-card--center">
        <h3>{{ qrTitle }}</h3>
        <div class="qr-modal-canvas"><img :src="qrImageUrl" :alt="qrTitle" style="width:300px;height:300px;border:2px solid #ddd;border-radius:8px;padding:10px;background:#fff;" /></div>
        <p class="qr-modal-info">{{ qrInfo }}</p>
        <div class="modal-actions"><button class="btn btn-secondary" @click="showQrModal=false">Close</button></div>
      </div>
    </div>

    <div class="admin-modal admin-modal--scroll" :style="{ display: showProfileModal ? 'flex' : 'none' }" @click.self="closeEmployeeProfile">
      <div class="admin-modal-card admin-modal-card--profile">
        <div class="admin-modal-header">
          <div>
            <p class="admin-modal-eyebrow">Employee Profile</p>
            <h3>{{ selectedWorkerProfile?.name || 'Employee Details' }}</h3>
          </div>
          <button type="button" class="admin-modal-close" aria-label="Close employee profile modal" @click="closeEmployeeProfile">x</button>
        </div>
        <div v-if="profileLoading" class="profile-loading-state">Loading employee profile...</div>
        <div v-else-if="profileError" class="status-message error">{{ profileError }}</div>
        <div v-else-if="selectedWorkerProfile" class="profile-modal-body">
          <div class="profile-hero">
            <div class="profile-avatar-container">
              <div v-if="selectedWorkerProfile.profile_picture" class="profile-avatar-image">
                <img :src="selectedWorkerProfile.profile_picture_url" :alt="selectedWorkerProfile.name" />
              </div>
              <div v-else class="profile-avatar">{{ profileInitials }}</div>
              <div class="profile-picture-upload">
                <input 
                  type="file" 
                  id="profilePictureUpload" 
                  accept="image/*" 
                  @change="handleProfilePictureUpload"
                  style="display: none;"
                />
                <button 
                  type="button" 
                  class="btn btn-secondary btn-small" 
                  @click="triggerProfilePictureUpload"
                >
                  📷 Change Photo
                </button>
                <button
                  v-if="selectedWorkerProfile.profile_picture"
                  type="button"
                  class="btn btn-danger btn-small"
                  @click="removeProfilePicture"
                >
                  Remove Photo
                </button>
              </div>
            </div>
            <div class="profile-hero-copy">
              <p class="profile-hero-id">{{ selectedWorkerProfile.employee_id }}</p>
              <p class="profile-hero-meta">{{ selectedWorkerProfile.department }} - {{ selectedWorkerProfile.location }}</p>
              <span class="status-badge" :class="selectedWorkerProfile.status === 'active' ? 'active' : 'inactive'">
                {{ selectedWorkerProfile.status === 'active' ? 'Active' : 'Inactive' }}
              </span>
            </div>
          </div>

          <div class="profile-grid">
            <section class="profile-card">
              <h4>Employment Information</h4>
              <dl class="profile-list">
                <div><dt>Employee ID</dt><dd>{{ selectedWorkerProfile.profile?.employment?.employee_id || '-' }}</dd></div>
                <div><dt>Department</dt><dd>{{ selectedWorkerProfile.profile?.employment?.department || '-' }}</dd></div>
                <div><dt>Location</dt><dd>{{ selectedWorkerProfile.profile?.employment?.location || '-' }}</dd></div>
                <div><dt>Joined</dt><dd>{{ formatDateTime(selectedWorkerProfile.profile?.employment?.joined_at) }}</dd></div>
              </dl>
            </section>

            <section class="profile-card">
              <h4>Account Information</h4>
              <dl class="profile-list">
                <div><dt>Full Name</dt><dd>{{ selectedWorkerProfile.name || '-' }}</dd></div>
                <div><dt>Email</dt><dd>{{ selectedWorkerProfile.profile?.account?.email || '-' }}</dd></div>
                <div><dt>Role</dt><dd>{{ selectedWorkerProfile.profile?.account?.role || '-' }}</dd></div>
                <div><dt>Birthdate</dt><dd>{{ selectedWorkerProfile.profile?.account?.birthdate || '-' }}</dd></div>
                <div><dt>Email Verified</dt><dd>{{ formatDateTime(selectedWorkerProfile.profile?.account?.email_verified_at) }}</dd></div>
              </dl>
            </section>

            <section class="profile-card">
              <div class="profile-card-header">
                <h4>Emergency Contact</h4>
                <button type="button" class="btn btn-secondary btn-small" @click="openEmergencyContactModal">Edit</button>
              </div>
              <dl class="profile-list">
                <div><dt>Contact Name</dt><dd>{{ selectedWorkerProfile.profile?.emergency_contact?.name || '-' }}</dd></div>
                <div><dt>Relationship</dt><dd>{{ selectedWorkerProfile.profile?.emergency_contact?.relationship || '-' }}</dd></div>
                <div><dt>Phone</dt><dd>{{ selectedWorkerProfile.profile?.emergency_contact?.phone || '-' }}</dd></div>
              </dl>
            </section>

            <section class="profile-card profile-card--wide">
              <h4>Payroll Snapshot</h4>
              <div class="profile-pay-grid">
                <div><span>Base Salary</span><strong>{{ formatPeso(selectedWorkerProfile.profile?.compensation?.base_salary || 0) }}</strong></div>
                <div><span>Deductions</span><strong>{{ formatPeso(selectedWorkerProfile.profile?.compensation?.deductions || 0) }}</strong></div>
                <div><span>Net Salary</span><strong>{{ formatPeso(selectedWorkerProfile.profile?.compensation?.net_salary || 0) }}</strong></div>
                <div><span>Last Updated</span><strong>{{ formatDateTime(selectedWorkerProfile.profile?.employment?.last_updated_at) }}</strong></div>
              </div>
            </section>

          <!-- Generate ID Section -->
          <div class="profile-actions">
            <button 
              type="button" 
              class="btn btn-primary" 
              @click="generateEmployeeID"
            >
              🆔 Generate Employee ID
            </button>
          </div>
          </div>
        </div>
      </div>
    </div>

    <!-- Emergency Contact Modal -->
    <div class="admin-modal" :style="{ display: showEmergencyContactModal ? 'flex' : 'none' }" @click.self="showEmergencyContactModal=false">
      <div class="admin-modal-card">
        <div class="admin-modal-header">
          <div>
            <p class="admin-modal-eyebrow">Emergency Contact</p>
            <h3>Edit Emergency Contact Information</h3>
          </div>
          <button type="button" class="admin-modal-close" aria-label="Close emergency contact modal" @click="showEmergencyContactModal = false">×</button>
        </div>
        <form class="worker-form" @submit.prevent="saveEmergencyContact">
          <div class="worker-form-grid">
            <div class="form-group worker-form-group worker-form-group--wide">
              <label>Contact Name</label>
              <input v-model="emergencyContactForm.name" type="text" placeholder="Emergency contact person" />
            </div>
            <div class="form-group worker-form-group">
              <label>Relationship</label>
              <input v-model="emergencyContactForm.relationship" type="text" placeholder="e.g., Spouse, Parent" />
            </div>
            <div class="form-group worker-form-group">
              <label>Phone</label>
              <input v-model="emergencyContactForm.phone" type="text" placeholder="Contact phone number" />
            </div>
          </div>
          <div class="modal-actions">
            <button type="submit" class="btn btn-login">Save Emergency Contact</button>
            <button type="button" class="btn btn-secondary" @click="showEmergencyContactModal=false">Cancel</button>
          </div>
        </form>
      </div>
    </div>

    <!-- Employee ID Modal -->
    <div class="admin-modal" :style="{ display: showEmployeeIDModal ? 'flex' : 'none' }" @click.self="closeEmployeeIDModal">
      <div class="admin-modal-card admin-modal-card--id">
        <div class="admin-modal-header">
          <div>
            <p class="admin-modal-eyebrow">Employee ID Card</p>
            <h3>{{ selectedWorkerProfile?.name || 'Employee ID' }}</h3>
          </div>
          <button type="button" class="admin-modal-close" aria-label="Close employee ID modal" @click="closeEmployeeIDModal">x</button>
        </div>
        
        <div class="id-card-container">
          <div class="id-card-stack">
          <div class="id-card-flip-wrap" :class="{ 'is-flipped': showEmployeeIDBack }">
          <div ref="employeeIdCardRef" class="id-card id-card-face id-card-face--front">
            <div class="id-card-header">
              <p class="id-org-line">JUL'Z GOLD ORE MINING</p>
              <p class="id-org-line id-org-line--sub">ASSOCIATION (MINE)</p>
              <p class="id-org-address">{{ selectedWorkerProfile?.location || 'Surigao del Norte' }}</p>
            </div>

            <div class="id-photo-wrap">
              <div v-if="selectedWorkerProfile?.profile_picture" class="id-photo">
                <img :src="selectedWorkerProfile.profile_picture_url" :alt="selectedWorkerProfile.name" />
              </div>
              <div v-else class="id-photo-placeholder">
                {{ selectedWorkerProfile?.name?.charAt(0).toUpperCase() }}
              </div>
            </div>

            <div class="id-name">{{ selectedWorkerProfile?.name || '-' }}</div>
            <div class="id-status" :class="selectedWorkerProfile?.status === 'active' ? 'active' : 'inactive'">
              {{ selectedWorkerProfile?.profile?.account?.role ? String(selectedWorkerProfile.profile.account.role).toUpperCase() : 'EMPLOYEE' }}
            </div>

            <div class="id-details">
              <div class="id-detail-row"><span class="id-label">ID NO.:</span><span class="id-value">{{ selectedWorkerProfile?.employee_id || '-' }}</span></div>
              <div class="id-detail-row"><span class="id-label">ADDRESS:</span><span class="id-value">{{ selectedWorkerProfile?.location || '-' }}</span></div>
              <div class="id-detail-row"><span class="id-label">BIRTHDATE:</span><span class="id-value">{{ selectedWorkerProfile?.profile?.account?.birthdate || '-' }}</span></div>
            </div>

            <div class="id-front-qr" v-if="employeeIDQrDataUrl">
              <img :src="employeeIDQrDataUrl" alt="Employee QR Code" class="id-front-qr-image" />
              <div class="id-front-qr-label">Employee QR Code</div>
            </div>

            <div class="id-signature">
              <div class="id-signature-line">{{ selectedWorkerProfile?.name || 'EMPLOYEE NAME' }}</div>
              <div class="id-signature-rule" aria-hidden="true"></div>
              <div class="id-signature-label">SIGNATURE</div>
            </div>
          </div>

          <div ref="employeeIdCardBackRef" class="id-card id-card-face id-card-face--back id-card--back">
            <div class="id-back-top">
              <p class="id-back-alert">IN CASE OF EMERGENCY, PLEASE NOTIFY</p>
              <p class="id-back-name">{{ selectedWorkerProfile?.emergency_contact_name || selectedWorkerProfile?.name || '-' }}</p>
              <p class="id-back-address">{{ selectedWorkerProfile?.emergency_contact_relationship || 'N/A' }}</p>
              <p class="id-back-contact">{{ selectedWorkerProfile?.emergency_contact_phone || selectedWorkerProfile?.employee_id || '-' }}</p>
            </div>

            <div class="id-back-important">IMPORTANT</div>

            <div class="id-back-notice">
              This card is NONTRANSFERABLE.<br />
              This must be carried by the person<br />
              whose name and signature appear herein.
            </div>

            <div class="id-back-sign-box">
              <div class="id-back-sign-name">Mr. Edwin A. Namilit</div>
              <div class="id-back-sign-role">President</div>
            </div>
          </div>
          </div>
          </div>
          <div class="id-flip-row">
            <button
              @click="toggleEmployeeIDFace"
              class="btn btn-secondary btn-flip-bottom"
              :title="showEmployeeIDBack ? 'Show front side' : 'Flip card'"
              :aria-label="showEmployeeIDBack ? 'Show front side' : 'Flip card'"
            >
              <svg viewBox="0 0 24 24" class="flip-icon-svg" aria-hidden="true">
                <path d="M20 7H7" />
                <path d="M11 3L7 7L11 11" />
                <path d="M4 17H17" />
                <path d="M13 13L17 17L13 21" />
              </svg>
            </button>
          </div>
          
          <!-- Action Buttons -->
          <div class="id-card-actions">
            <button :disabled="isDownloadingEmployeeID" @click="downloadEmployeeID" class="btn btn-primary">
              {{ isDownloadingEmployeeID ? 'Generating PDF…' : '📥 Download as PDF' }}
            </button>
          </div>
          <div v-if="employeeIDDownloadError" class="status-message error">{{ employeeIDDownloadError }}</div>
        </div>
      </div>
    </div>
  </div>
</template>

<script setup>
import { computed, onBeforeUnmount, onMounted, ref, watch } from 'vue';
import QRCode from 'qrcode';
import { downloadEmployeeIdPdf } from '../utils/employeeIdPdf';

const currentUser = ref(window.laravelUser || null);
const tenantOrganization = window.tenantOrganization || null;
const isSuperAdminCompanyAccess = Boolean(window.superAdminCompanyAccess);
const defaultOrganizationSlug = tenantOrganization?.slug || window.laravelUser?.organization_slug || 'julz-gold-ore-mining';
const systemName = computed(() => currentUser.value?.organization_name || tenantOrganization?.name || "Jul'z Gold Ore Mining");
const organizationSlug = computed(() => tenantOrganization?.slug || currentUser.value?.organization_slug || defaultOrganizationSlug);
const adminDashboardUrl = computed(() => `/organizations/${organizationSlug.value}/admin`);
const isAdmin = computed(() => currentUser.value?.role === 'admin' || isSuperAdminCompanyAccess);
const clockTime = ref('--:--:-- --');
const activeSection = ref('workers');
const navItems = [{ id: 'workers', label: 'Workers' }, { id: 'status', label: 'Status' }, { id: 'reports', label: 'Reports' }, { id: 'payroll', label: 'Payroll' }];
const workers = ref([]); const workersLoading = ref(false); const workerSearch = ref(''); const payrollSearch = ref('');
const attendanceRecords = ref([]); const attendanceLoading = ref(false);
const selectedWeek = ref('December 2025 1st Week');
const weekOptions = ref(['December 2025 1st Week', 'December 2025 2nd Week', 'December 2025 3rd Week', 'December 2025 4th Week']);
const reportType = ref('attendance'); const timePeriod = ref('daily'); const reportRows = ref([]); const reportColumns = ref([]); const reportLoading = ref(false); const reportTitle = ref('Attendance Report'); const reportPeriodLabel = ref(''); const reportMessage = ref(''); const reportMessageType = ref('info');
const payrollSettings = ref({ payday: 15 }); const processedPayrollIds = ref(new Set());
const payrollRuns = ref([]); const selectedPayrollRun = ref(null); const payrollBusy = ref(false); const payrollMessage = ref(''); const payrollMessageType = ref('info');
const sampleWorkerId = ref(''); const samplePreview = ref(null); const samplePreviewBusy = ref(false); const samplePreviewMessage = ref('');
const newPayrollPeriodType = ref('semi_monthly'); const newPayrollReference = ref(new Intl.DateTimeFormat('en-CA', { year: 'numeric', month: '2-digit', timeZone: 'Asia/Manila' }).format(new Date())); const newPayrollHalf = ref(1); const expandedPayrollItems = ref({});
const loginForm = ref({ employee_id: '', password: '', remember: false }); const loginMessage = ref('');
const showWorkerModal = ref(false); const editingWorkerId = ref(null);
const workerForm = ref({ employee_id: '', name: '', department: '', location: '', birthdate: '', work_days: [1, 2, 3, 4, 5], shift_start_time: '08:00', shift_end_time: '17:00', shift_break_minutes: 60, emergency_contact_name: '', emergency_contact_relationship: '', emergency_contact_phone: '' });
const workerSaving = ref(false);
const workerSaveError = ref('');
const scheduleDays = [{ value: 1, label: 'Mon' }, { value: 2, label: 'Tue' }, { value: 3, label: 'Wed' }, { value: 4, label: 'Thu' }, { value: 5, label: 'Fri' }, { value: 6, label: 'Sat' }, { value: 7, label: 'Sun' }];
const showPayrollModal = ref(false); const editablePayrollWorkers = ref([]); const payrollModalMessage = ref(''); const payrollModalMessageType = ref('success');
const showQrModal = ref(false); const qrTitle = ref('Employee QR Code'); const qrInfo = ref(''); const qrImageUrl = ref('');
const showProfileModal = ref(false); const selectedWorkerProfile = ref(null); const profileLoading = ref(false); const profileError = ref('');
const showEmployeeIDModal = ref(false);
const showEmployeeIDBack = ref(false);
const employeeIDQrDataUrl = ref('');
const employeeIdCardRef = ref(null);
const employeeIdCardBackRef = ref(null);
const isDownloadingEmployeeID = ref(false);
const employeeIDDownloadError = ref('');
const showEmergencyContactModal = ref(false);
const emergencyContactForm = ref({ name: '', relationship: '', phone: '' });
let clockInterval = null; let refreshInterval = null;

const filteredWorkers = computed(() => { const q = workerSearch.value.trim().toLowerCase(); if (!q) return workers.value; return workers.value.filter((w) => [w.employee_id, w.name, w.department, w.location, w.status].filter(Boolean).some((v) => String(v).toLowerCase().includes(q))); });
const filteredPayrollWorkers = computed(() => { const q = payrollSearch.value.trim().toLowerCase(); if (!q) return workers.value; return workers.value.filter((w) => [w.employee_id, w.name, w.department, w.location, w.status].filter(Boolean).some((v) => String(v).toLowerCase().includes(q))); });
const nextEmployeeId = computed(() => {
  const orgSlug = organizationSlug.value || '';
  const prefix = orgSlug === 'julz-gold-ore-mining' ? '' : `${orgSlug.split('-')[0].toUpperCase().substring(0, 6)}-`;
  const escapedPrefix = prefix.replace(/[.*+?^${}()|[\]\\]/g, '\\$&');

  const highestSequence = workers.value.reduce((highest, worker) => {
    const pattern = new RegExp(`^${escapedPrefix}EMP(\\d+)$`, 'i');
    const match = String(worker.employee_id || '').trim().match(pattern);

    if (!match) {
      return highest;
    }

    return Math.max(highest, Number(match[1]));
  }, 0);

  return `${prefix}EMP${String(highestSequence + 1).padStart(3, '0')}`;
});
const totalNetPay = computed(() => workers.value.reduce((s, w) => s + (Number(w.base_salary || 0) - Number(w.deductions || 0)), 0));
const employeesPaidCount = computed(() => workers.value.filter((w) => processedPayrollIds.value.has(w.id)).length);
const nextPaydayLabel = computed(() => { const t = new Date(); const d = Number(payrollSettings.value.payday || 15); const n = new Date(t.getFullYear(), t.getMonth(), d); if (n < t) n.setMonth(n.getMonth() + 1); return n.toLocaleDateString('en-US', { month: 'short', day: 'numeric', year: 'numeric' }); });
const payrollModalTotals = computed(() => { let base = 0; let deductions = 0; editablePayrollWorkers.value.forEach((w) => { base += Number(w.base_salary || 0); deductions += Number(w.deductions || 0); }); return { base, deductions, net: base - deductions }; });
const selectedPayrollTotal = computed(() => (selectedPayrollRun.value?.items || []).reduce((total, item) => total + Number(item.net_pay || 0), 0));
const profileInitials = computed(() => {
  const name = String(selectedWorkerProfile.value?.name || '').trim();
  if (!name) {
    return 'EP';
  }

  return name
    .split(/\s+/)
    .slice(0, 2)
    .map((part) => part.charAt(0).toUpperCase())
    .join('');
});

watch(newPayrollPeriodType, (periodType) => {
  newPayrollReference.value = periodType === 'weekly'
    ? localDateString(new Date())
    : new Intl.DateTimeFormat('en-CA', { year: 'numeric', month: '2-digit', timeZone: 'Asia/Manila' }).format(new Date());
});

onMounted(async () => { document.title = `${systemName.value} - Admin Panel`; updateClock(); clockInterval = window.setInterval(updateClock, 1000); if (isAdmin.value) { await init(); refreshInterval = window.setInterval(async () => { await Promise.all([loadWorkers(), loadAttendance()]); }, 60000); } });
onBeforeUnmount(() => { if (clockInterval) window.clearInterval(clockInterval); if (refreshInterval) window.clearInterval(refreshInterval); });

function updateClock() { clockTime.value = new Date().toLocaleTimeString('en-US', { hour: '2-digit', minute: '2-digit', second: '2-digit', hour12: true, timeZone: 'Asia/Manila' }); }
function csrf() { return document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || ''; }
function setCsrfToken(token) {
  const metaTag = document.querySelector('meta[name="csrf-token"]');

  if (metaTag) {
    metaTag.setAttribute('content', token);
  }
}
async function refreshCsrfToken() {
  const response = await fetch('/csrf-token', {
    credentials: 'same-origin',
    headers: {
      Accept: 'application/json',
      'X-Requested-With': 'XMLHttpRequest',
    },
  });
  const payload = await response.json().catch(() => ({}));

  if (!response.ok || !payload.token) {
    throw new Error('Unable to refresh the security token. Please reload the page and try again.');
  }

  setCsrfToken(payload.token);

  return payload.token;
}
async function fetchJson(url, options = {}) { const r = await fetch(url, { credentials: 'same-origin', headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest', ...(options.headers || {}) }, ...options }); const p = await r.json().catch(() => ({})); if (!r.ok) { const validationMessage = Object.values(p.errors || {}).flat().find(Boolean); throw new Error(validationMessage || p.message || `Request failed (HTTP ${r.status}).`); } return p; }
async function init() { await Promise.all([loadWorkers(), loadAttendance(), loadPayrollSettings(), loadPayrollRuns()]); await generateReport(); }
async function submitLogin() { loginMessage.value = ''; try { const token = await refreshCsrfToken(); const f = new FormData(); f.append('_token', token); f.append('employee_id', loginForm.value.employee_id); f.append('password', loginForm.value.password); f.append('remember', loginForm.value.remember ? '1' : '0'); f.append('intended_role', 'admin'); if (tenantOrganization?.slug) f.append('organization_slug', tenantOrganization.slug); const r = await fetch('/login', { method: 'POST', body: f, credentials: 'same-origin', headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest', 'X-CSRF-TOKEN': token } }); const p = await r.json().catch(() => ({})); if (!r.ok) throw new Error(p.message || p.errors?.employee_id?.[0] || 'Login failed.'); window.location.href = r.redirected ? r.url : adminDashboardUrl.value; } catch (e) { loginMessage.value = e.message || 'Login failed.'; } }
async function logout() { try { await fetch(isSuperAdminCompanyAccess ? '/super-admin/organizations/exit' : '/logout', { method: 'POST', credentials: 'same-origin', headers: { 'X-CSRF-TOKEN': csrf(), 'X-Requested-With': 'XMLHttpRequest' } }); } finally { window.location.href = `/organizations/${organizationSlug.value}/admin`; } }
async function loadWorkers() { workersLoading.value = true; try { const p = await fetchJson('/api/admin/workers'); workers.value = Array.isArray(p) ? p : []; } finally { workersLoading.value = false; } }
async function loadAttendance() { attendanceLoading.value = true; try { const p = await fetchJson('/api/attendance/today'); attendanceRecords.value = Array.isArray(p.data) ? p.data : []; } finally { attendanceLoading.value = false; } }
async function loadPayrollSettings() { try { const p = await fetchJson('/api/payroll-settings/'); if (p.success && p.data) payrollSettings.value = { ...payrollSettings.value, ...p.data }; } catch {} }
async function loadPayrollRuns() { const p = await fetchJson('/api/payroll/runs'); payrollRuns.value = p.data || []; }
async function loadPayrollRun(id) { payrollBusy.value = true; payrollMessage.value = ''; try { const p = await fetchJson(`/api/payroll/runs/${id}`); selectedPayrollRun.value = p.data; } catch (error) { payrollMessage.value = error.message; payrollMessageType.value = 'error'; } finally { payrollBusy.value = false; } }
function localDateString(date) { const parts = new Intl.DateTimeFormat('en-CA', { year: 'numeric', month: '2-digit', day: '2-digit', timeZone: 'Asia/Manila' }).formatToParts(date); return `${parts.find((part) => part.type === 'year').value}-${parts.find((part) => part.type === 'month').value}-${parts.find((part) => part.type === 'day').value}`; }
async function createPayrollRun() {
  if (!newPayrollReference.value) {
    payrollMessage.value = 'Choose a payroll date or month.';
    payrollMessageType.value = 'error';
    return;
  }

  let start;
  let end;
  if (newPayrollPeriodType.value === 'weekly') {
    const reference = new Date(`${newPayrollReference.value}T12:00:00`);
    const offset = (reference.getDay() + 6) % 7;
    reference.setDate(reference.getDate() - offset);
    start = localDateString(reference);
    reference.setDate(reference.getDate() + 6);
    end = localDateString(reference);
  } else {
    const [year, month] = newPayrollReference.value.split('-').map(Number);
    const lastDay = new Date(year, month, 0).getDate();
    start = `${newPayrollReference.value}-${newPayrollHalf.value === 1 ? '01' : '16'}`;
    end = `${newPayrollReference.value}-${newPayrollHalf.value === 1 ? '15' : String(lastDay).padStart(2, '0')}`;
  }

  const existingRun = payrollRuns.value.find((run) => (
    run.period_type === newPayrollPeriodType.value
    && String(run.period_start).slice(0, 10) === start
    && String(run.period_end).slice(0, 10) === end
  ));

  if (existingRun) {
    await loadPayrollRun(existingRun.id);
    payrollMessage.value = `A ${newPayrollPeriodType.value === 'weekly' ? 'weekly' : 'semi-monthly'} payroll run already exists for ${start} – ${end}. The existing run is open below.`;
    payrollMessageType.value = 'info';
    return;
  }

  payrollBusy.value = true;
  payrollMessage.value = '';
  try {
    const payload = await fetchJson('/api/payroll/runs', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrf() },
      body: JSON.stringify({
        period_type: newPayrollPeriodType.value,
        period_start: start,
        period_end: end,
      }),
    });
    selectedPayrollRun.value = payload.data;
    await loadPayrollRuns();
    payrollMessage.value = 'Draft payroll created. Review the suggested deductions before approval.';
    payrollMessageType.value = 'success';
  } catch (error) {
    payrollMessage.value = error.message;
    payrollMessageType.value = 'error';
  } finally {
    payrollBusy.value = false;
  }
}


async function generateSamplePreview() {
  if (!sampleWorkerId.value) {
    samplePreviewMessage.value = 'Please select a worker.';
    samplePreview.value = null;
    return;
  }

  if (!newPayrollReference.value) {
    samplePreviewMessage.value = 'Please choose a payroll date or month.';
    samplePreview.value = null;
    return;
  }

  let start;
  let end;

  if (newPayrollPeriodType.value === 'weekly') {
    const reference = new Date(`${newPayrollReference.value}T12:00:00`);
    const offset = (reference.getDay() + 6) % 7;
    reference.setDate(reference.getDate() - offset);
    start = localDateString(reference);
    reference.setDate(reference.getDate() + 6);
    end = localDateString(reference);
  } else {
    const [year, month] = newPayrollReference.value.split('-').map(Number);
    const lastDay = new Date(year, month, 0).getDate();
    start = `${newPayrollReference.value}-${newPayrollHalf.value === 1 ? '01' : '16'}`;
    end = `${newPayrollReference.value}-${newPayrollHalf.value === 1 ? '15' : String(lastDay).padStart(2, '0')}`;
  }

  samplePreviewBusy.value = true;
  samplePreviewMessage.value = '';
  samplePreview.value = null;

  try {
    const params = new URLSearchParams({
      worker_id: String(sampleWorkerId.value),
      period_start: start,
      period_end: end,
    });

    const payload = await fetchJson(`/api/payroll/sample-preview?${params.toString()}`);

    samplePreview.value = payload.data;
    samplePreviewMessage.value = 'Sample preview calculated successfully. No actual payroll records were created.';
  } catch (error) {
    samplePreviewMessage.value = error.message || 'Unable to generate sample preview.';
  } finally {
    samplePreviewBusy.value = false;
  }
}

async function togglePayrollExemption(item, day) { const exemptDates = new Set(item.exempt_dates || []); if (day.exempt) exemptDates.delete(day.date); else exemptDates.add(day.date); payrollBusy.value = true; try { const p = await fetchJson(`/api/payroll/runs/${selectedPayrollRun.value.id}/items/${item.id}`, { method: 'PUT', headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrf() }, body: JSON.stringify({ exempt_dates: [...exemptDates] }) }); selectedPayrollRun.value.items = selectedPayrollRun.value.items.map((row) => row.id === item.id ? p.data : row); } catch (error) { payrollMessage.value = error.message; payrollMessageType.value = 'error'; } finally { payrollBusy.value = false; } }
async function approvePayrollRun() { if (!selectedPayrollRun.value || !window.confirm('Approve this payroll run and make its payslips visible to employees?')) return; payrollBusy.value = true; try { const p = await fetchJson(`/api/payroll/runs/${selectedPayrollRun.value.id}/approve`, { method: 'POST', headers: { 'X-CSRF-TOKEN': csrf() } }); selectedPayrollRun.value = p.data; await loadPayrollRuns(); payrollMessage.value = 'Payroll approved. Employees can now view their payslips.'; payrollMessageType.value = 'success'; } catch (error) { payrollMessage.value = error.message; payrollMessageType.value = 'error'; } finally { payrollBusy.value = false; } }
function togglePayrollDetails(id) { expandedPayrollItems.value = { ...expandedPayrollItems.value, [id]: !expandedPayrollItems.value[id] }; }
function formatPeriod(run) { const start = String(run.period_start).slice(0, 10); const end = String(run.period_end).slice(0, 10); return `${run.period_type === 'weekly' ? 'Weekly' : 'Semi-monthly'} ${start} – ${end}`; }
function formatHours(minutes) { const value = Number(minutes || 0); return `${Math.floor(value / 60)}h ${value % 60}m`; }
function escapeHtml(value) { return String(value ?? '').replace(/[&<>"']/g, (character) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' })[character]); }
function printPayrollDocument(item, type) { const popup = window.open('', '_blank'); if (!popup) { payrollMessage.value = 'Allow pop-ups to print or save this document as PDF.'; payrollMessageType.value = 'error'; return; } const period = formatPeriod(selectedPayrollRun.value); const rows = (item.daily_records || []).map((day) => `<tr><td>${escapeHtml(day.date)}</td><td>${escapeHtml(day.check_in || '—')}</td><td>${escapeHtml(day.check_out || '—')}</td><td>${escapeHtml(formatHours(day.worked_minutes))}</td><td>${escapeHtml(formatHours(day.late_minutes))}</td><td>${escapeHtml(formatHours(day.overtime_minutes))}</td><td>${escapeHtml(day.status === 'excused' ? 'Approved leave/holiday' : day.status === 'absence_suggested' ? 'Absence deduction suggested' : 'Present')}</td></tr>`).join(''); const isDtr = type === 'dtr'; const content = isDtr ? `<h1>Daily Time Record</h1><p>${escapeHtml(item.worker_name)} (${escapeHtml(item.employee_id)})</p><p>${escapeHtml(period)}</p><table><thead><tr><th>Date</th><th>Check In (Asia/Manila)</th><th>Check Out (Asia/Manila)</th><th>Hours</th><th>Late</th><th>Overtime</th><th>Attendance</th></tr></thead><tbody>${rows}</tbody></table>` : `<h1>Individual Payslip</h1><p>${escapeHtml(item.worker_name)} (${escapeHtml(item.employee_id)})</p><p>${escapeHtml(period)}</p><table><tbody><tr><th>Base pay</th><td>${escapeHtml(formatPeso(item.base_pay))}</td></tr><tr><th>Overtime pay</th><td>${escapeHtml(formatPeso(item.overtime_pay))}</td></tr><tr><th>Absence deduction</th><td>${escapeHtml(formatPeso(item.absence_deduction))}</td></tr><tr><th>Late deduction</th><td>${escapeHtml(formatPeso(item.late_deduction))}</td></tr><tr><th>Other deductions</th><td>${escapeHtml(formatPeso(item.other_deductions))}</td></tr><tr><th>Net pay</th><td><strong>${escapeHtml(formatPeso(item.net_pay))}</strong></td></tr></tbody></table><p>Worked: ${escapeHtml(formatHours(item.worked_minutes))} · Overtime: ${escapeHtml(formatHours(item.overtime_minutes))}</p>`; popup.document.write(`<!doctype html><html><head><title>${isDtr ? 'Daily Time Record' : 'Payslip'}</title><style>body{font:14px Arial,sans-serif;margin:32px;color:#111}h1{text-align:center}p{text-align:center}table{width:100%;border-collapse:collapse;margin-top:24px}th,td{border:1px solid #444;padding:8px;text-align:left}th{background:#eee}@media print{body{margin:12mm}}</style></head><body>${content}</body></html>`); popup.document.close(); popup.focus(); window.setTimeout(() => popup.print(), 250); }
function formatTime(v) { if (!v) return ''; const d = new Date(v); if (Number.isNaN(d.getTime())) return ''; return d.toLocaleTimeString('en-US', { hour: '2-digit', minute: '2-digit', hour12: true, timeZone: 'Asia/Manila' }); }
function formatPeso(v) { const n = Number(v || 0); return `P${n.toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 })}`; }
function formatDateTime(v) { if (!v) return '-'; const d = new Date(v); if (Number.isNaN(d.getTime())) return '-'; return d.toLocaleString('en-US', { month: 'short', day: 'numeric', year: 'numeric', hour: '2-digit', minute: '2-digit', hour12: true, timeZone: 'Asia/Manila' }); }
function formatReportValue(value, format) {
  if (format === 'currency') {
    return formatPeso(value || 0);
  }

  if (format === 'percent') {
    return `${Number(value || 0).toFixed(2)}%`;
  }

  if (typeof value === 'number') {
    return Number.isInteger(value) ? value : value.toFixed(2);
  }

  return value ?? '-';
}
async function generateReport() { reportLoading.value = true; reportMessage.value = ''; try { const response = await fetchJson(`/api/reports?type=${encodeURIComponent(reportType.value)}&period=${encodeURIComponent(timePeriod.value)}`); const report = response.data || {}; reportTitle.value = report.title || 'Generated Report'; reportPeriodLabel.value = report.period_label || ''; reportColumns.value = Array.isArray(report.columns) && report.columns.length > 0 ? report.columns : [{ key: 'message', label: 'Message' }]; reportRows.value = Array.isArray(report.rows) ? report.rows : []; } catch (e) { reportTitle.value = 'Report Unavailable'; reportPeriodLabel.value = ''; reportColumns.value = [{ key: 'message', label: 'Message' }]; reportRows.value = []; reportMessage.value = e.message || 'Failed to generate report.'; reportMessageType.value = 'error'; } finally { reportLoading.value = false; } }
function exportReport() { if (reportLoading.value || reportRows.value.length === 0) return; const params = new URLSearchParams({ type: reportType.value, period: timePeriod.value }); window.location.href = `/api/reports/export?${params.toString()}`; }
function isProcessed(id) { return processedPayrollIds.value.has(id); }
function processSalary(id) { const s = new Set(processedPayrollIds.value); s.add(id); processedPayrollIds.value = s; }
function openAddWorkerModal() { workerSaveError.value = ''; editingWorkerId.value = null; workerForm.value = { employee_id: nextEmployeeId.value, name: '', department: '', location: '', birthdate: '', work_days: [1, 2, 3, 4, 5], shift_start_time: '08:00', shift_end_time: '17:00', shift_break_minutes: 60, emergency_contact_name: '', emergency_contact_relationship: '', emergency_contact_phone: '' }; showWorkerModal.value = true; }
function openEditWorkerModal(w) { workerSaveError.value = ''; editingWorkerId.value = w.id; workerForm.value = { employee_id: w.employee_id || '', name: w.name || '', department: w.department || '', location: w.location || '', birthdate: String(w.birthdate || '').slice(0, 10), work_days: w.work_days || [1, 2, 3, 4, 5], shift_start_time: String(w.shift_start_time || '08:00').slice(0, 5), shift_end_time: String(w.shift_end_time || '17:00').slice(0, 5), shift_break_minutes: Number(w.shift_break_minutes ?? 60), emergency_contact_name: w.emergency_contact_name || '', emergency_contact_relationship: w.emergency_contact_relationship || '', emergency_contact_phone: w.emergency_contact_phone || '' }; showWorkerModal.value = true; }
async function saveWorker() {
  if (workerSaving.value) return;

  workerSaveError.value = '';
  workerSaving.value = true;
  const payload = {
    name: workerForm.value.name,
    department: workerForm.value.department,
    location: workerForm.value.location,
    birthdate: workerForm.value.birthdate,
    work_days: workerForm.value.work_days,
    shift_start_time: workerForm.value.shift_start_time,
    shift_end_time: workerForm.value.shift_end_time,
    shift_break_minutes: workerForm.value.shift_break_minutes,
    emergency_contact_name: workerForm.value.emergency_contact_name,
    emergency_contact_relationship: workerForm.value.emergency_contact_relationship,
    emergency_contact_phone: workerForm.value.emergency_contact_phone,
  };

  try {
    if (editingWorkerId.value) {
      await fetchJson(`/api/admin/workers/${editingWorkerId.value}`, {
        method: 'PUT',
        headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrf() },
        body: JSON.stringify(payload),
      });
    } else {
      await fetchJson('/api/admin/workers', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrf() },
        body: JSON.stringify(payload),
      });
    }

    showWorkerModal.value = false;
    await loadWorkers();
    await generateReport();
  } catch (error) {
    workerSaveError.value = error.message || 'Failed to save worker. Please try again.';
  } finally {
    workerSaving.value = false;
  }
}
async function deleteWorker(w) { if (!window.confirm(`Are you sure you want to delete ${w.name}?`)) return; await fetchJson(`/api/admin/workers/${w.id}`, { method: 'DELETE', headers: { 'X-CSRF-TOKEN': csrf() } }); await loadWorkers(); await generateReport(); }
function openPayrollSettingsModal() { editablePayrollWorkers.value = workers.value.map((w) => ({ id: w.id, employee_id: w.employee_id, name: w.name, base_salary: Number(w.base_salary || 0), deductions: Number(w.deductions || 0) })); payrollModalMessage.value = ''; showPayrollModal.value = true; }
async function savePayrollRow(w) { await fetchJson(`/api/admin/workers/${w.id}`, { method: 'PUT', headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrf() }, body: JSON.stringify({ base_salary: Number(w.base_salary || 0), deductions: Number(w.deductions || 0) }) }); payrollModalMessage.value = `Saved payroll for ${w.employee_id || w.id}.`; payrollModalMessageType.value = 'success'; await loadWorkers(); }
async function saveAllPayrollChanges() { try { await Promise.all(editablePayrollWorkers.value.map((w) => fetchJson(`/api/admin/workers/${w.id}`, { method: 'PUT', headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrf() }, body: JSON.stringify({ base_salary: Number(w.base_salary || 0), deductions: Number(w.deductions || 0) }) }))); payrollModalMessage.value = 'Payroll settings saved successfully.'; payrollModalMessageType.value = 'success'; await loadWorkers(); } catch (e) { payrollModalMessage.value = e.message || 'Failed to save payroll settings.'; payrollModalMessageType.value = 'error'; } }
async function openQrModal(w) { const employeeId = String(w.employee_id || w.id).trim().toUpperCase(); const scanPath = organizationSlug.value ? `/organizations/${organizationSlug.value}/scan/${employeeId}` : `/scan/${employeeId}`; qrTitle.value = `${w.name} - QR Code`; qrInfo.value = `Employee ID: ${employeeId}`; qrImageUrl.value = ''; try { qrImageUrl.value = await QRCode.toDataURL(`${window.location.origin}${scanPath}`, { width: 300, margin: 1, color: { dark: '#14532d', light: '#ffffff' } }); } catch { qrInfo.value = 'Failed to generate QR code.'; } showQrModal.value = true; }
async function openEmployeeProfile(w) { showProfileModal.value = true; profileLoading.value = true; profileError.value = ''; selectedWorkerProfile.value = null; try { selectedWorkerProfile.value = await fetchJson(`/api/admin/workers/${w.id}`); } catch (e) { profileError.value = e.message || 'Failed to load employee profile.'; } finally { profileLoading.value = false; } }
function triggerProfilePictureUpload() { const input = document.querySelector('#profilePictureUpload'); if (input) { input.click(); } }
async function handleProfilePictureUpload(event) {
  const file = event.target.files[0];
  if (!file || !selectedWorkerProfile.value) return;

  const formData = new FormData();
  formData.append('profile_picture', file);
  formData.append('_token', csrf());

  try {
    profileLoading.value = true;
    profileError.value = '';

    const response = await fetch(`/api/admin/workers/${selectedWorkerProfile.value.id}/profile-picture`, {
      method: 'POST',
      body: formData,
      credentials: 'same-origin',
      headers: {
        Accept: 'application/json',
        'X-Requested-With': 'XMLHttpRequest',
      },
    });
    const result = await response.json().catch(() => ({}));

    if (!response.ok) {
      throw new Error(result.message || result.errors?.profile_picture?.[0] || 'Failed to upload profile picture.');
    }

    selectedWorkerProfile.value.profile_picture = result.profile_picture;
    selectedWorkerProfile.value.profile_picture_url = result.profile_picture_url;
    await loadWorkers();
  } catch (e) {
    profileError.value = e.message || 'Failed to upload profile picture.';
  } finally {
    profileLoading.value = false;
    event.target.value = '';
  }
}
async function removeProfilePicture() {
  if (!selectedWorkerProfile.value || !selectedWorkerProfile.value.profile_picture) return;
  if (!window.confirm('Remove this worker profile photo?')) return;

  try {
    profileLoading.value = true;
    profileError.value = '';

    const response = await fetch(`/api/admin/workers/${selectedWorkerProfile.value.id}/profile-picture`, {
      method: 'DELETE',
      credentials: 'same-origin',
      headers: {
        Accept: 'application/json',
        'X-Requested-With': 'XMLHttpRequest',
        'X-CSRF-TOKEN': csrf(),
      },
    });
    const result = await response.json().catch(() => ({}));

    if (!response.ok) {
      throw new Error(result.message || 'Failed to remove profile picture.');
    }

    selectedWorkerProfile.value.profile_picture = null;
    selectedWorkerProfile.value.profile_picture_url = null;
    await loadWorkers();
  } catch (e) {
    profileError.value = e.message || 'Failed to remove profile picture.';
  } finally {
    profileLoading.value = false;
  }
}
function closeEmployeeProfile() { showProfileModal.value = false; profileLoading.value = false; profileError.value = ''; selectedWorkerProfile.value = null; }
function openEmergencyContactModal() {
  if (!selectedWorkerProfile.value) return;
  emergencyContactForm.value = {
    name: selectedWorkerProfile.value.emergency_contact_name || '',
    relationship: selectedWorkerProfile.value.emergency_contact_relationship || '',
    phone: selectedWorkerProfile.value.emergency_contact_phone || ''
  };
  showEmergencyContactModal.value = true;
}
async function saveEmergencyContact() {
  if (!selectedWorkerProfile.value) return;
  try {
    const payload = {
      emergency_contact_name: emergencyContactForm.value.name,
      emergency_contact_relationship: emergencyContactForm.value.relationship,
      emergency_contact_phone: emergencyContactForm.value.phone
    };
    await fetchJson(`/api/admin/workers/${selectedWorkerProfile.value.id}`, {
      method: 'PUT',
      headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrf() },
      body: JSON.stringify(payload)
    });
    selectedWorkerProfile.value.emergency_contact_name = emergencyContactForm.value.name;
    selectedWorkerProfile.value.emergency_contact_relationship = emergencyContactForm.value.relationship;
    selectedWorkerProfile.value.emergency_contact_phone = emergencyContactForm.value.phone;
    showEmergencyContactModal.value = false;
    await loadWorkers();
  } catch (e) {
    alert('Failed to save emergency contact: ' + e.message);
  }
}
async function generateEmployeeID() {
  if (!selectedWorkerProfile.value) return;

  const employeeId = selectedWorkerProfile.value.employee_id || selectedWorkerProfile.value.id;
  const qrPath = organizationSlug.value ? `/organizations/${organizationSlug.value}/scan/${employeeId}` : `/scan/${employeeId}`;
  const qrTarget = `${window.location.origin}${qrPath}`;

  try {
    employeeIDQrDataUrl.value = await QRCode.toDataURL(qrTarget, {
      width: 150,
      margin: 1,
      color: {
        dark: '#14532d',
        light: '#ffffff',
      },
    });
  } catch {
    profileError.value = 'Failed to generate employee QR code.';
    return;
  }

  showEmployeeIDModal.value = true;
  showEmployeeIDBack.value = false;
}
function closeEmployeeIDModal() { showEmployeeIDModal.value = false; showEmployeeIDBack.value = false; employeeIDQrDataUrl.value = ''; }
function toggleEmployeeIDFace() { showEmployeeIDBack.value = !showEmployeeIDBack.value; }
async function downloadEmployeeID() {
  if (!employeeIdCardRef.value || !employeeIdCardBackRef.value || !selectedWorkerProfile.value || isDownloadingEmployeeID.value) return;

  isDownloadingEmployeeID.value = true;
  employeeIDDownloadError.value = '';
  try {
    const employeeId = selectedWorkerProfile.value.employee_id || selectedWorkerProfile.value.id;
    const safeName = String(selectedWorkerProfile.value.name || 'employee')
      .trim()
      .toLowerCase()
      .replace(/[^a-z0-9]+/g, '-')
      .replace(/(^-|-$)/g, '');
    await downloadEmployeeIdPdf(
      employeeIdCardRef.value,
      employeeIdCardBackRef.value,
      `employee-id-${safeName || employeeId}-${employeeId}.pdf`,
    );
  } catch (error) {
    employeeIDDownloadError.value = error.message || 'Failed to download employee ID card PDF.';
  } finally {
    isDownloadingEmployeeID.value = false;
  }
}
function formatValidityDate() { const validityDate = new Date(); validityDate.setFullYear(validityDate.getFullYear() + 2); return validityDate.toLocaleDateString('en-US', { year: 'numeric', month: 'long', day: 'numeric' }); }
function formatDate(date) { return date.toLocaleDateString('en-US', { year: 'numeric', month: 'short', day: 'numeric' }); }
</script>

<style scoped>
.btn-icon { border: none; background: none; padding: 0.25rem; margin-right: 0.5rem; cursor: pointer; color: #4b5563; font-size: 0.8rem; }
.remember-row {
  display: flex;
  align-items: center;
  gap: 0.5rem;
  margin: 0.5rem 0 1rem;
}
.remember-checkbox {
  appearance: auto;
  -webkit-appearance: checkbox;
  width: 16px;
  height: 16px;
  margin: 0;
  accent-color: #166534;
  cursor: pointer;
}
.btn-icon-danger { color: #b42318; }
.btn-process { padding: 0.45rem 0.9rem; font-size: 0.85rem; }
.btn-save-inline { padding: 0.4rem 0.8rem; font-size: 0.85rem; }
.payroll-edit-input { width: 100%; padding: 0.5rem; border: 1px solid #ddd; border-radius: 4px; text-align: right; }
.schedule-days { display: flex; flex-wrap: wrap; gap: 0.45rem 0.8rem; }
.schedule-days label, .payroll-exempt-toggle { display: inline-flex; align-items: center; gap: 0.35rem; font-size: 0.85rem; }
.schedule-days input, .payroll-exempt-toggle input { width: auto; }
.payroll-run-controls, .payroll-run-list { display: flex; flex-wrap: wrap; align-items: end; gap: 0.75rem; margin: 1rem 0; }
.payroll-run-controls label { display: grid; gap: 0.35rem; font-weight: 600; }
.payroll-run-controls input, .payroll-run-controls select { min-height: 2.5rem; padding: 0.4rem 0.6rem; border: 1px solid #cbd5e1; border-radius: 0.4rem; }
.payroll-run-list { align-items: center; padding: 0.75rem; background: #f8fafc; border-radius: 0.5rem; }
.payroll-review-note { margin: 0.75rem 0; color: #475569; }
.payroll-employee-id { display: block; color: #64748b; }
.payroll-document-actions { display: flex; flex-wrap: wrap; gap: 0.3rem; }
.payroll-daily-table { min-width: 760px; }
.admin-modal-card--profile { max-width: 860px; width: min(860px, calc(100vw - 2rem)); }
.profile-loading-state { padding: 2rem; text-align: center; color: #475467; font-weight: 600; }
.profile-card-header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 1rem; }
.profile-card-header h4 { margin: 0; }
.profile-avatar-container { position: relative; display: flex; flex-direction: column; align-items: center; gap: 1rem; }
.profile-avatar-image { width: 120px; height: 120px; border-radius: 50%; overflow: hidden; border: 4px solid #e5e7eb; }
.profile-avatar-image img { width: 100%; height: 100%; object-fit: cover; }
.profile-picture-upload { text-align: center; }
.btn-small { padding: 0.25rem 0.5rem; font-size: 0.75rem; }
.btn-danger { background: #b42318; color: #fff; border: 1px solid #b42318; margin-left: 0.5rem; }
.btn-danger:hover { background: #912018; border-color: #912018; }
.profile-actions { text-align: center; padding: 1rem 0; border-top: 1px solid #e5e7eb; margin-top: 1rem; }
.admin-modal-card--id { max-width: 600px; width: min(600px, calc(100vw - 2rem)); }
.id-card-container { padding: 1rem; }
.id-card { width: 340px; margin: 0 auto; background: #fff; border-radius: 14px; padding: 1rem 1rem 1.5rem; color: #14532d; border: 10px solid #16a34a; box-shadow: 0 8px 24px rgba(22, 163, 74, 0.2); position: relative; display: flex; flex-direction: column; min-height: 575px; overflow: visible; }
.id-card-header { text-align: center; margin-bottom: 0.75rem; }
.id-org-line { margin: 0; font-size: 0.72rem; line-height: 1.2; font-weight: 700; color: #0f5132; letter-spacing: 0.02em; }
.id-org-line--sub { margin-top: 0.1rem; font-size: 0.68rem; font-weight: 600; }
.id-org-address { margin: 0.15rem 0 0; font-size: 0.62rem; color: #166534; }
.id-photo-wrap { display: flex; justify-content: center; margin-bottom: 0.7rem; }
.id-photo { width: 95px; height: 115px; border-radius: 4px; overflow: hidden; border: 4px solid #16a34a; }
.id-photo img { width: 100%; height: 100%; object-fit: cover; }
.id-photo-placeholder { width: 95px; height: 115px; border-radius: 4px; background: #dcfce7; display: flex; align-items: center; justify-content: center; font-size: 2rem; font-weight: 700; border: 4px solid #16a34a; color: #166534; }
.id-name { text-align: center; font-size: 1.55rem; font-weight: 800; margin: 0 0 0.45rem; color: #111827; }
.id-status { display: inline-flex; align-items: center; justify-content: center; margin: 0 auto 0.75rem; white-space: nowrap; line-height: 1.1; min-height: 1.5rem; padding: 0.2rem 0.95rem; border-radius: 999px; font-size: 0.72rem; font-weight: 700; width: fit-content; text-transform: uppercase; letter-spacing: 0.03em; }
.id-status.active { background: #16a34a; color: #ffffff; }
.id-status.inactive { background: #ef4444; }
.id-details { margin-top: 0.3rem; border-top: 1px solid #d1fae5; padding-top: 0.6rem; display: grid; gap: 0.35rem; }
.id-detail-row { display: grid; grid-template-columns: 84px 1fr; gap: 0.45rem; align-items: start; font-size: 0.78rem; line-height: 1.25; color: #0f172a; }
.id-label { font-weight: 700; color: #166534; text-transform: uppercase; }
.id-value { font-weight: 600; }
.id-front-qr { margin-top: 0.55rem; text-align: center; padding-top: 0.45rem; }
.id-front-qr-image { width: 95px; height: 95px; border: 2px solid #16a34a; border-radius: 8px; background: #fff; padding: 5px; display: block; margin: 0 auto; }
.id-front-qr-label { margin-top: 0.25rem; font-size: 0.72rem; font-weight: 700; color: #166534; text-transform: uppercase; letter-spacing: 0.03em; }
.id-signature { margin-top: 0.5rem; text-align: center; padding-bottom: 0.35rem; }
.id-signature-line { font-size: clamp(0.72rem, 2.3vw, 0.86rem); font-weight: 700; display: inline-block; padding: 0 0.35rem 0; max-width: 92%; line-height: 1.2; white-space: normal; overflow-wrap: anywhere; word-break: break-word; margin-bottom: 0.12rem; }
.id-signature-rule { width: min(92%, 220px); height: 1px; margin: 0 auto; background: #111827; }
.id-signature-label { margin-top: 0.14rem; font-size: 0.75rem; font-weight: 700; letter-spacing: 0.04em; color: #0f172a; }
.id-card-stack { display: grid; gap: 1rem; justify-items: center; }
.id-card-flip-wrap { position: relative; width: 340px; height: 540px; perspective: 1000px; }
.id-card-face { position: absolute; inset: 0; backface-visibility: hidden; transition: transform 0.6s ease; transform-style: preserve-3d; }
.id-card-face--front { transform: rotateY(0deg); }
.id-card-face--back { transform: rotateY(180deg); }
.id-card-flip-wrap.is-flipped .id-card-face--front { transform: rotateY(-180deg); }
.id-card-flip-wrap.is-flipped .id-card-face--back { transform: rotateY(0deg); }
.id-card--back { background: linear-gradient(165deg, #e8fff1 0%, #d6f5e4 55%, #b7e6cf 100%); border-color: #16a34a; }
.id-back-top { text-align: center; padding: 0.3rem 0.4rem 0.5rem; border-radius: 8px; background: rgba(255,255,255,0.75); }
.id-back-alert { margin: 0; font-size: 0.7rem; font-weight: 800; letter-spacing: 0.05em; color: #0f5132; text-transform: uppercase; }
.id-back-name { margin: 0.5rem 0 0.15rem; font-size: 1.55rem; font-weight: 800; color: #111827; text-transform: uppercase; }
.id-back-address { margin: 0; font-size: 0.8rem; font-weight: 700; color: #14532d; text-transform: uppercase; line-height: 1.25; }
.id-back-contact { margin: 0.3rem 0 0; font-size: 0.85rem; font-weight: 700; color: #166534; letter-spacing: 0.04em; }
.id-back-important { margin: 0.9rem auto 0.8rem; width: 78%; text-align: center; padding: 0.35rem 0.5rem; border-radius: 6px; background: #16a34a; color: #fff; font-size: 0.9rem; font-weight: 800; letter-spacing: 0.06em; text-transform: uppercase; }
.id-back-notice { text-align: center; font-size: 0.92rem; line-height: 1.45; color: #1f2937; font-weight: 600; margin: 0 0.4rem; }
.id-back-sign-box { margin-top: 1.1rem; padding: 0.65rem; border: 3px solid #16a34a; border-radius: 8px; background: #fff; text-align: center; }
.id-back-sign-name { font-size: clamp(0.65rem, 3.2vw, 1rem); font-weight: 800; color: #111827; text-transform: uppercase; border-bottom: 1px solid #111827; display: inline-block; padding: 0 0.1rem 0.15rem; white-space: nowrap; }
.id-back-sign-role { margin-left: 0.25em; font-size: inherit; font-weight: 800; color: #166534; letter-spacing: 0.02em; text-transform: uppercase; white-space: nowrap; }
.id-card-actions { display: grid; grid-template-columns: minmax(0, 1fr) minmax(0, 1fr); gap: 0.5rem; align-items: center; width: min(360px, 100%); margin: 1.7rem auto 0; padding: 0.55rem 0.35rem 0.45rem; box-sizing: border-box; }
.id-card-actions .btn { min-width: 0; width: 100%; white-space: nowrap; text-align: center; }
.id-flip-row { display: flex; justify-content: center; width: 100%; margin-top: 0.85rem; }
.btn-flip-bottom { width: 56px; height: 44px; padding: 0; display: inline-flex; align-items: center; justify-content: center; border-radius: 10px; }
.flip-icon-svg { width: 24px; height: 24px; stroke: currentColor; stroke-width: 2.2; fill: none; stroke-linecap: round; stroke-linejoin: round; }
@media print { .admin-modal { position: fixed !important; top: 0 !important; left: 0 !important; right: 0 !important; bottom: 0 !important; display: flex !important; background: white !important; } .admin-modal-card { box-shadow: none !important; border: none !important; margin: auto !important; } .id-card-actions { display: none !important; } .id-flip-row { display: none !important; } .admin-modal-header { display: none !important; } .id-card-flip-wrap { height: auto !important; } .id-card-face { position: relative !important; transform: none !important; backface-visibility: visible !important; } }
.profile-modal-body { display: grid; gap: 1.25rem; }
.profile-hero { display: flex; gap: 1rem; align-items: center; padding: 1.25rem; border-radius: 1rem; background: linear-gradient(135deg, #fef3c7 0%, #fff7ed 100%); }
.profile-avatar { display: grid; place-items: center; width: 4.5rem; height: 4.5rem; border-radius: 9999px; background: #b45309; color: #fff; font-size: 1.25rem; font-weight: 700; letter-spacing: 0.08em; }
.profile-hero-copy { display: grid; gap: 0.35rem; }
.profile-hero-id { margin: 0; color: #92400e; font-weight: 700; text-transform: uppercase; letter-spacing: 0.08em; }
.profile-hero-meta { margin: 0; color: #7c2d12; font-size: 0.95rem; }
.profile-grid { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 1rem; }
.profile-card { padding: 1.1rem; border: 1px solid #e4e7ec; border-radius: 1rem; background: #fff; }
.profile-card--wide { grid-column: 1 / -1; }
.profile-card h4 { margin: 0 0 0.9rem; color: #101828; }
.profile-list { display: grid; gap: 0.85rem; margin: 0; }
.profile-list div { display: flex; justify-content: space-between; gap: 1rem; padding-bottom: 0.75rem; border-bottom: 1px solid #f2f4f7; }
.profile-list div:last-child { padding-bottom: 0; border-bottom: none; }
.profile-list dt { color: #475467; font-weight: 500; }
.profile-list dd { margin: 0; color: #101828; text-align: right; font-weight: 600; }
.profile-pay-grid { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 0.85rem; }
.profile-pay-grid div { padding: 1rem; border-radius: 0.9rem; background: #f8fafc; border: 1px solid #e2e8f0; display: grid; gap: 0.35rem; }
.profile-pay-grid span { color: #475467; font-size: 0.9rem; }
.profile-pay-grid strong { color: #0f172a; font-size: 1rem; }
@media (max-width: 720px) {
  .profile-grid,
  .profile-pay-grid { grid-template-columns: 1fr; }

  .profile-list div { flex-direction: column; }

  .profile-list dd { text-align: left; }
}
</style>
