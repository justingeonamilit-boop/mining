<template>
  <div class="platform-shell">
    <section v-if="!isDashboardUser && !selectedLoginType" class="login-screen">
      <div class="login-choice-panel">
        <p class="eyebrow">Company</p>
        <h1>Choose Login Type</h1>
        <p class="login-subtitle">Select how you want to access the system</p>
        
        <div class="login-choice-grid">
          <button type="button" class="login-choice-card" @click="selectLoginType('company')">
            <div class="choice-icon">🔐</div>
            <h3>Company</h3>
            <p>Company management and attendance control</p>
          </button>

          <button v-if="!isCompanyRoute" type="button" class="login-choice-card" @click="selectLoginType('super_admin')">
            <div class="choice-icon">SA</div>
            <h3>Super Admin</h3>
            <p>Monitor companies and company access</p>
          </button>

          <button type="button" class="login-choice-card" @click="selectLoginType('user')">
            <div class="choice-icon">👤</div>
            <h3>User</h3>
            <p>QR scanner attendance and user dashboard</p>
          </button>
        </div>
      </div>
    </section>

    <section v-else-if="!isDashboardUser && ['company', 'super_admin'].includes(selectedLoginType)" class="login-screen">
      <form class="login-panel" @submit.prevent="submitLogin">
        <div class="login-panel-header">
          <button v-if="isCompanyRoute" type="button" class="back-button" @click="selectedLoginType = null">← Back</button>
        </div>
        <h1>{{ selectedLoginType === 'company' ? 'Company' : 'Super Admin' }}</h1>
        <label for="super-admin-id">Employee ID</label>
        <input id="super-admin-id" v-model="loginForm.employee_id" required autocomplete="username" />
        <label for="super-admin-password">Password</label>
        <input id="super-admin-password" v-model="loginForm.password" required type="password" autocomplete="current-password" />
        <div class="remember-row">
          <input id="super-admin-remember" v-model="loginForm.remember" class="remember-checkbox" type="checkbox" />
          <label for="super-admin-remember">Remember me</label>
        </div>
        <button type="submit">Sign in</button>
        <p v-if="loginError" class="form-message error">{{ loginError }}</p>
      </form>
    </section>

    <section v-else-if="!isDashboardUser && selectedLoginType === 'user'" class="login-screen">
      <div v-if="showLoginForm" class="login-panel">
        <div class="login-panel-header">
          <button type="button" class="back-button" @click="selectedLoginType = null">← Back</button>
        </div>
        <p class="eyebrow">Company</p>
        <h1>User Login</h1>
        <label for="user-id">Employee ID</label>
        <input id="user-id" v-model="userLoginForm.employee_id" required autocomplete="username" placeholder="e.g., SUPER001" />
        <label for="user-password">Password (Last Name)</label>
        <input id="user-password" v-model="userLoginForm.password" required type="password" autocomplete="current-password" placeholder="e.g., Namilit" />
        <div class="remember-row">
          <input id="user-remember" v-model="userLoginForm.remember" class="remember-checkbox" type="checkbox" />
          <label for="user-remember">Remember me</label>
        </div>
        <button type="submit" @click.prevent="submitUserLogin">Sign in</button>
        <p v-if="userLoginError" class="form-message error">{{ userLoginError }}</p>
        <p class="login-alt-action">Scanner not working? <button type="button" class="link-button" @click="showLoginForm = false">Use QR Scanner</button></p>
      </div>

      <SuperAdminUserQRScanner
        v-else
        ref="qrScannerPageRef"
        :message="qrStatusMessage"
        :message-type="qrStatusClass"
        @scanned="onQRScanned"
        @manual-login="showLoginForm = true"
        @back="selectedLoginType = null"
      />
    </section>

    <div v-else class="console">
      <aside class="rail">
        <div class="brand"><img :src="brandLogo" :alt="brandName" class="brand-logo" /><div><strong>{{ brandName }}</strong><small>{{ brandSubtitle }}</small></div></div>
        <nav aria-label="Platform sections">
          <button v-for="item in navigation" :key="item.id" :class="{ active: section === item.id }" @click="section = item.id">{{ item.label }}</button>
        </nav>
        <div class="rail-footer"><span>{{ isCompanyRoute ? 'Company' : 'Super Admin' }}</span><button @click="logout">Sign out</button></div>
      </aside>

      <main class="workspace">
        <header class="workspace-header">
          <div><p class="eyebrow">Platform control</p><h1>{{ sectionTitle }}</h1></div>
          <div class="header-actions"><button class="quiet-button" :disabled="loading" @click="loadOverview">Refresh</button></div>
        </header>

        <p v-if="message" :class="['form-message', messageType]">{{ message }}</p>
        <section v-if="createdCredentials" class="credentials-panel" aria-live="polite">
          <div><strong>{{ createdCredentials.type === 'contractor' ? 'Contractor created' : 'Company created' }}</strong><button class="link-button" @click="createdCredentials = null">Dismiss</button></div>
          <p><span>{{ createdCredentials.type === 'contractor' ? 'System URL' : 'Company URL' }}</span><a :href="createdCredentials.url">{{ createdCredentials.url }}</a></p>
          <p v-if="createdCredentials.adminUrl"><span>Admin URL</span><a :href="createdCredentials.adminUrl">{{ createdCredentials.adminUrl }}</a></p>
          <p><span>Login ID</span><strong>{{ createdCredentials.employeeId }}</strong></p>
          <p><span>Password</span><strong>{{ createdCredentials.password }}</strong></p>
        </section>

        <section v-if="section === 'overview'" class="section-stack">
          <div class="metric-grid">
            <article><span>{{ overviewCountLabel }}</span><strong>{{ stats.organizations }}</strong><small>{{ stats.active_organizations }} active</small></article>
            <article><span>{{ overviewUsersLabel }}</span><strong>{{ stats.platform_users }}</strong><small>{{ overviewUsersHelp }}</small></article>
            <article v-if="isCompanyRoute"><span>Past due</span><strong>{{ stats.past_due }}</strong><small>{{ pastDueHelp }}</small></article>
          </div>
          <div class="content-grid">
            <section class="table-panel"><div class="panel-heading"><div><h2>{{ organizationPanelTitle }}</h2><p>{{ organizationPanelDescription }}</p></div><button @click="section = 'organizations'">Manage</button></div>
              <div class="table-wrap"><table><thead><tr><th>{{ organizationColumnLabel }}</th><th>Members</th></tr></thead><tbody>
                <tr v-for="organization in organizations.slice(0, 5)" :key="organization.id"><td><strong>{{ organization.name }}</strong><small>{{ organization.contact_email || 'No contact email' }}</small></td><td>{{ organization.users_count }}</td></tr>
                <tr v-if="!organizations.length"><td colspan="2" class="empty-cell">{{ organizationEmptyMessage }}</td></tr>
              </tbody></table></div>
            </section>
            <section class="activity-panel"><div class="panel-heading"><div><h2>System activity</h2><p>Recent platform changes.</p></div><button @click="section = 'activity'">View all</button></div>
              <ol class="activity-list"><li v-for="activity in activities.slice(0, 6)" :key="activity.id"><span class="activity-dot"></span><div><strong>{{ activity.event }}</strong><small>{{ activity.user?.name || 'System' }} · {{ formatDate(activity.created_at) }}</small></div></li><li v-if="!activities.length" class="empty-cell">Activity will appear here as the platform is managed.</li></ol>
            </section>
          </div>
        </section>

        <section v-else-if="section === 'workers'" class="section-stack">
          <div class="panel-heading"><div><p class="eyebrow">Workforce</p><h2>Workers</h2></div><button @click="openAddWorkerModal">Add Worker</button></div>
          <div class="metric-grid">
            <article><span>Total workers</span><strong>{{ workerStats.total }}</strong><small>In company</small></article>
            <article><span>Active workers</span><strong>{{ workerStats.active }}</strong><small>Currently active</small></article>
            <article><span>With accounts</span><strong>{{ workerStats.with_accounts }}</strong><small>Have user accounts</small></article>
          </div>
          <div class="table-panel"><div class="table-wrap"><table><thead><tr><th>ID</th><th>Name</th><th>Department</th><th>Location</th><th>Status</th><th>Actions</th></tr></thead><tbody>
            <tr v-if="workersLoading"><td colspan="6" class="empty-cell">Loading workers...</td></tr>
            <tr v-else-if="!workers.length"><td colspan="6" class="empty-cell">No workers found.</td></tr>
            <tr v-for="w in workers" :key="w.id">
              <td><strong>{{ w.employee_id }}</strong></td>
              <td>{{ w.name }}</td>
              <td>{{ w.department }}</td>
              <td>{{ w.location }}</td>
              <td><span :class="['pill', w.status]">{{ formatStatus(w.status) }}</span></td>
              <td><div class="table-actions"><button class="table-action" @click="openProfileModal(w)">Profile</button><button class="table-action" @click="openQrModal(w)">QR</button><button class="table-action" @click="openEditWorkerModal(w)">Edit</button><button class="table-action danger" @click="deleteWorker(w)">Del</button></div></td>
            </tr>
          </tbody></table></div></div>
        </section>

        <section v-else-if="section === 'status'" class="section-stack">
          <div class="panel-heading"><div><p class="eyebrow">Attendance</p><h2>Attendance Status</h2></div><select v-model="selectedWeek" class="quiet-button"><option v-for="w in weekOptions" :key="w" :value="w">{{ w }}</option></select></div>
          <div class="table-panel"><div class="table-wrap"><table><thead><tr><th>ID</th><th>Name</th><th>Department</th><th>Location</th><th>Mon</th><th>Tue</th><th>Wed</th><th>Thu</th><th>Fri</th><th>Status</th></tr></thead><tbody>
            <tr v-if="attendanceLoading"><td colspan="10" class="empty-cell">Loading attendance...</td></tr>
            <tr v-else-if="attendanceRecords.length===0"><td colspan="10" class="empty-cell">No attendance records for today</td></tr>
            <tr v-for="r in attendanceRecords" :key="r.employee_id"><td>{{ r.employee_id }}</td><td>{{ r.name }}</td><td>{{ r.department }}</td><td>{{ r.location }}</td><td style="text-align:center;"><div style="display:grid;gap:0.2rem;font-size:0.85rem;"><span>In: {{ r.check_in_time ? formatTime(r.check_in_time) : 'X' }}</span><span>Out: {{ r.check_out_time ? formatTime(r.check_out_time) : 'X' }}</span></div></td><td style="text-align:center;">-</td><td style="text-align:center;">-</td><td style="text-align:center;">-</td><td style="text-align:center;">-</td><td><span class="status-badge" :class="r.status==='checked-in'?'active':'inactive'">{{ r.status==='checked-in'?'On Duty':'Off Duty' }}</span></td></tr>
          </tbody></table></div></div>
        </section>

        <section v-else-if="section === 'organizations'" class="section-stack">
          <div class="panel-heading"><div><h2>{{ organizationSectionTitle }}</h2></div><button @click="openCompanyForm()">{{ isCompanyRoute ? 'Add contractor' : 'Add company' }}</button></div>
          <form v-if="organizationFormOpen" class="editor-grid" @submit.prevent="saveCompany">
            <input v-model="organizationForm.name" required :placeholder="isCompanyRoute ? 'Contractor name' : 'Company name'" :aria-label="isCompanyRoute ? 'Contractor name' : 'Company name'" />
            <input v-model="organizationForm.contact_email" type="email" placeholder="Contact email" aria-label="Contact email" />
            <select v-model="organizationForm.status" aria-label="Status"><option value="active">Active</option><option value="suspended">Suspended</option></select>
            <div class="editor-actions"><button type="button" class="quiet-button" @click="organizationFormOpen = false">Cancel</button><button type="submit">{{ organizationForm.id ? (isCompanyRoute ? 'Save contractor' : 'Save company') : (isCompanyRoute ? 'Create contractor' : 'Create company') }}</button></div>
          </form>
          <div class="table-panel"><div class="table-wrap"><table><thead><tr><th>{{ organizationColumnLabel }}</th><th>{{ isCompanyRoute ? 'System URL' : 'Company URL' }}</th><th v-if="isCompanyRoute">Admin URL</th><th>Members</th><th></th></tr></thead><tbody>
            <tr v-for="organization in organizations" :key="organization.id"><td><strong>{{ organization.name }}</strong><small>{{ organization.contact_email || 'No contact email' }}</small></td><td><a :href="organization.system_url" class="org-link">{{ organization.system_url }}</a></td><td v-if="isCompanyRoute"><a :href="organization.admin_url" class="org-link">{{ organization.admin_url }}</a></td><td>{{ organization.users_count }}</td><td><div class="table-actions"><button class="table-action" @click="openCompanyForm(organization)">Edit</button><button class="table-action danger" @click="deleteCompany(organization)">Delete</button></div></td></tr>
            <tr v-if="!organizations.length"><td :colspan="isCompanyRoute ? 5 : 4" class="empty-cell">{{ organizationEmptyMessage }}</td></tr>
          </tbody></table></div></div>
        </section>

        <section v-else-if="section === 'activity'" class="section-stack"><div class="panel-heading"><div><p class="eyebrow">Audit trail</p><h2>System activity</h2></div><button v-if="!tenantCompanyRoute" class="danger-action" :disabled="!activities.length" @click="clearSystemActivity">Clear activity</button></div><section class="activity-panel full"><ol class="activity-list"><li v-for="activity in activities" :key="activity.id"><span class="activity-dot"></span><div><strong>{{ activity.event }}</strong><small>{{ activity.user?.name || 'System' }} · {{ formatDate(activity.created_at) }}</small></div></li><li v-if="!activities.length" class="empty-cell">{{ tenantCompanyRoute ? 'Company activity will appear here.' : 'No platform activity recorded yet.' }}</li></ol></section></section>

        <section v-else class="section-stack"><div class="panel-heading"><div><p class="eyebrow">Configuration</p><h2>System settings</h2></div></div><section v-if="tenantCompanyRoute" class="settings-panel"><label>Company name<input :value="currentOrganization?.name || brandName" readonly /></label><label>Contact email<input :value="currentOrganization?.contact_email || ''" readonly /></label></section><form v-else class="settings-panel" @submit.prevent="saveSettings"><label>Platform name<input v-model="settings.platform_name" required /></label><label>Support email<input v-model="settings.support_email" type="email" /></label><label class="switch-field maintenance"><input v-model="settings.maintenance_mode" type="checkbox" /> <span><strong>Maintenance mode</strong><small>Disable normal platform access while maintenance is underway.</small></span></label><div><button type="submit">Save settings</button></div></form></section>
      </main>
    </div>

    <!-- Worker Modal -->
    <div class="admin-modal" :style="{ display: showWorkerModal ? 'flex' : 'none' }" @click.self="showWorkerModal = false">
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
            <div class="form-group worker-form-group worker-form-group--wide">
              <label>Employee ID</label>
              <input v-model="workerForm.employee_id" type="text" readonly placeholder="Auto-generated employee ID" :disabled="Boolean(editingWorkerId)" />
            </div>
            <div class="form-group worker-form-group worker-form-group--wide">
              <label>Name</label>
              <input v-model="workerForm.name" type="text" required />
            </div>
            <div class="form-group worker-form-group">
              <label>Department</label>
              <select v-model="workerForm.department" required>
                <option value="">Select Department</option>
                <option value="Administration">Administration</option>
                <option value="IT Support">IT Support</option>
                <option value="Security">Security</option>
                <option value="Maintenance">Maintenance</option>
              </select>
            </div>
            <div class="form-group worker-form-group">
              <label>Position</label>
              <select v-model="workerForm.position">
                <option value="">Select Position</option>
                <option value="Executive">Executive</option>
                <option value="Management">Management</option>
                <option value="Senior Staff">Senior Staff</option>
                <option value="Staff">Staff</option>
                <option value="Intern">Intern</option>
              </select>
            </div>
            <div class="form-group worker-form-group">
              <label>Title</label>
              <input v-model="workerForm.title" type="text" placeholder="e.g., CEO, President, Manager" />
            </div>
            <div class="form-group worker-form-group">
              <label>Location</label>
              <select v-model="workerForm.location" required>
                <option value="">Select Location</option>
                <option value="Main Office">Main Office</option>
                <option value="Server Room">Server Room</option>
                <option value="Security Office">Security Office</option>
                <option value="Data Center">Data Center</option>
              </select>
            </div>
            <div class="form-group worker-form-group worker-form-group--wide">
              <label>Birthdate</label>
              <input v-model="workerForm.birthdate" type="date" required />
            </div>
            <p v-if="editingWorkerId" class="eyebrow worker-form-payroll-heading">Payroll Details</p>
            <div v-if="editingWorkerId" class="form-group worker-form-group">
              <label>Base Salary</label>
              <input v-model.number="workerForm.base_salary" type="number" min="0" step="0.01" required />
            </div>
            <div v-if="editingWorkerId" class="form-group worker-form-group">
              <label>Deductions</label>
              <input v-model.number="workerForm.deductions" type="number" min="0" step="0.01" required />
            </div>
          </div>
          <div class="modal-actions modal-actions--worker">
            <button type="submit">{{ editingWorkerId ? 'Save Worker & Payroll' : 'Save Worker' }}</button>
            <button type="button" class="quiet-button" @click="showWorkerModal = false">Cancel</button>
          </div>
        </form>
      </div>
    </div>

    <!-- Profile Modal -->
    <div class="admin-modal" :style="{ display: showProfileModal ? 'flex' : 'none' }" @click.self="showProfileModal = false">
      <div class="admin-modal-card admin-modal-card--profile">
        <div class="admin-modal-header">
          <div>
            <p class="admin-modal-eyebrow">Employee Profile</p>
            <h3>{{ selectedWorker?.name || 'Employee Details' }}</h3>
          </div>
          <button type="button" class="admin-modal-close" @click="showProfileModal = false">×</button>
        </div>
        <div v-if="profileLoading" class="profile-loading-state">Loading employee profile...</div>
        <div v-else-if="profileError" class="status-message error">{{ profileError }}</div>
        <div v-else-if="selectedWorker" class="profile-modal-body">
          <div class="profile-hero">
            <div class="profile-avatar-container">
              <div v-if="selectedWorker.profile_picture" class="profile-avatar-image">
                <img :src="selectedWorker.profile_picture_url" :alt="selectedWorker.name" />
              </div>
              <div v-else class="profile-avatar">{{ getInitials(selectedWorker.name) }}</div>
            </div>
            <div class="profile-hero-copy">
              <p class="profile-hero-id">{{ selectedWorker.employee_id }}</p>
              <p class="profile-hero-meta">{{ selectedWorker.department }} - {{ selectedWorker.location }}</p>
              <span class="status-badge" :class="selectedWorker.status === 'active' ? 'active' : 'inactive'">
                {{ selectedWorker.status === 'active' ? 'Active' : 'Inactive' }}
              </span>
              <div class="profile-photo-actions">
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
                  v-if="selectedWorker.profile_picture"
                  type="button"
                  class="btn btn-danger btn-small"
                  @click="removeProfilePicture"
                >
                  Remove Photo
                </button>
              </div>
            </div>
          </div>

          <div class="profile-grid">
            <section class="profile-card">
              <h4>Employment Information</h4>
              <dl class="profile-list">
                <div><dt>Employee ID</dt><dd>{{ selectedWorker.employee_id || '-' }}</dd></div>
                <div><dt>Department</dt><dd>{{ selectedWorker.department || '-' }}</dd></div>
                <div><dt>Location</dt><dd>{{ selectedWorker.location || '-' }}</dd></div>
                <div><dt>Joined</dt><dd>{{ formatDateTime(selectedWorker.created_at) }}</dd></div>
              </dl>
            </section>

            <section class="profile-card">
              <h4>Account Information</h4>
              <dl class="profile-list">
                <div><dt>Full Name</dt><dd>{{ selectedWorker.name || '-' }}</dd></div>
                <div><dt>Email</dt><dd>{{ selectedWorker.user?.email || '-' }}</dd></div>
                <div><dt>Role</dt><dd>{{ selectedWorker.user?.role || '-' }}</dd></div>
                <div><dt>Birthdate</dt><dd>{{ selectedWorker.birthdate || '-' }}</dd></div>
                <div><dt>Email Verified</dt><dd>{{ formatDateTime(selectedWorker.user?.email_verified_at) }}</dd></div>
              </dl>
            </section>

            <section class="profile-card">
              <div class="profile-card-header">
                <h4>Emergency Contact</h4>
                <button type="button" class="btn btn-secondary btn-small" @click="openEmergencyContactModal">Edit</button>
              </div>
              <dl class="profile-list">
                <div><dt>Contact Name</dt><dd>{{ selectedWorker.emergency_contact_name || '-' }}</dd></div>
                <div><dt>Relationship</dt><dd>{{ selectedWorker.emergency_contact_relationship || '-' }}</dd></div>
                <div><dt>Phone</dt><dd>{{ selectedWorker.emergency_contact_phone || '-' }}</dd></div>
              </dl>
            </section>
          </div>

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

    <!-- Emergency Contact Modal -->
    <div class="admin-modal" :style="{ display: showEmergencyContactModal ? 'flex' : 'none' }" @click.self="showEmergencyContactModal = false">
      <div class="admin-modal-card">
        <div class="admin-modal-header">
          <div>
            <p class="admin-modal-eyebrow">Emergency Contact</p>
            <h3>Edit Emergency Contact Information</h3>
          </div>
          <button type="button" class="admin-modal-close" @click="showEmergencyContactModal = false">×</button>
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
            <button type="button" class="btn btn-secondary" @click="showEmergencyContactModal = false">Cancel</button>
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
            <h3>{{ selectedWorker?.name }}</h3>
          </div>
          <button type="button" class="admin-modal-close" @click="closeEmployeeIDModal">×</button>
        </div>
        
        <div class="id-card-container">
          <div class="id-card-stack">
          <div class="id-card-flip-wrap" :class="{ 'is-flipped': showEmployeeIDBack }">
          <div ref="idCardRef" class="id-card id-card-face id-card-face--front">
            <div class="id-card-header">
              <div class="id-card-logo">
                <img :src="brandLogo" alt="Company" />
              </div>
              <div class="id-card-org-text">
                <p class="id-org-line">Company</p>
                <p class="id-org-line id-org-line--sub">COMPLIANCE & ATTENDANCE</p>
                <p class="id-org-address">{{ selectedWorker?.location || 'Main Office' }}</p>
              </div>
            </div>

            <div class="id-photo-wrap">
              <div v-if="selectedWorker?.profile_picture" class="id-photo">
                <img :src="selectedWorker.profile_picture_url" :alt="selectedWorker.name" />
              </div>
              <div v-else class="id-photo-placeholder">
                {{ selectedWorker?.name?.charAt(0).toUpperCase() }}
              </div>
            </div>

            <div class="id-name">{{ selectedWorker?.name || '-' }}</div>
            <div class="id-status" :class="selectedWorker?.status === 'active' ? 'active' : 'inactive'">
              {{ selectedWorker?.user?.role ? String(selectedWorker.user.role).toUpperCase() : 'EMPLOYEE' }}
            </div>

            <div class="id-details">
              <div class="id-detail-row"><span class="id-label">ID NO.:</span><span class="id-value">{{ selectedWorker?.employee_id || '-' }}</span></div>
              <div class="id-detail-row"><span class="id-label">ADDRESS:</span><span class="id-value">{{ selectedWorker?.location || '-' }}</span></div>
              <div class="id-detail-row"><span class="id-label">BIRTHDATE:</span><span class="id-value">{{ formatDateOnly(selectedWorker?.birthdate) }}</span></div>
            </div>

            <div class="id-front-qr" v-if="employeeIDQrDataUrl">
              <img :src="employeeIDQrDataUrl" alt="Employee QR Code" class="id-front-qr-image" />
              <div class="id-front-qr-label">Employee QR Code</div>
            </div>

            <div class="id-signature">
              <div class="id-signature-line">{{ selectedWorker?.name || 'EMPLOYEE NAME' }}</div>
              <div class="id-signature-rule" aria-hidden="true"></div>
              <div class="id-signature-label">SIGNATURE</div>
            </div>
          </div>

          <div ref="idCardBackRef" class="id-card id-card-face id-card-face--back id-card--back">
            <div class="id-back-top">
              <p class="id-back-alert">IN CASE OF EMERGENCY, PLEASE NOTIFY</p>
              <p class="id-back-name">{{ selectedWorker?.emergency_contact_name || selectedWorker?.name || '-' }}</p>
              <p class="id-back-address">{{ selectedWorker?.emergency_contact_relationship || 'N/A' }}</p>
              <p class="id-back-contact">{{ selectedWorker?.emergency_contact_phone || selectedWorker?.employee_id || '-' }}</p>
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
            <button :disabled="isDownloadingIDCard" @click="downloadIDCard" class="btn btn-primary">
              {{ isDownloadingIDCard ? 'Generating PDF…' : '📥 Download as PDF' }}
            </button>
          </div>
        </div>
      </div>
    </div>

    <!-- QR Modal -->
    <div class="admin-modal" :style="{ display: showQrModal ? 'flex' : 'none' }" @click.self="showQrModal = false">
      <div class="admin-modal-card admin-modal-card--qr">
        <div class="admin-modal-header">
          <div>
            <p class="admin-modal-eyebrow">QR Code</p>
            <h3>{{ selectedWorker?.employee_id }}</h3>
          </div>
          <button type="button" class="admin-modal-close" @click="showQrModal = false">×</button>
        </div>
        <div class="qr-container">
          <div class="qr-code-display">
            <img :src="`/super-admin/qr/generate/${selectedWorker?.employee_id}`" :alt="`QR Code for ${selectedWorker?.employee_id}`" />
          </div>
          <p>{{ selectedWorker?.name }}</p>
        </div>
      </div>
    </div>

  </div>
</template>

<script setup>
import { computed, onMounted, ref, nextTick, watch } from 'vue';
import SuperAdminUserQRScanner from './SuperAdminUserQRScanner.vue';
import { downloadEmployeeIdPdf } from '../utils/employeeIdPdf';

const currentUser = ref(window.laravelUser || null);
const isSuperAdmin = computed(() => currentUser.value?.role === 'super_admin');
const tenantCompanyRoute = computed(() => /^\/company\/[^/]+\/dashboard$/.test(window.location.pathname));
const isCompanyRoute = computed(() => window.location.pathname.startsWith('/company/dashboard') || tenantCompanyRoute.value);
const isDashboardUser = computed(() => tenantCompanyRoute.value
  ? currentUser.value?.role === 'admin' && currentUser.value?.organization_slug === window.tenantOrganization?.slug
  : isSuperAdmin.value);
const brandLogo = computed(() => isCompanyRoute.value ? '/images/ngma-logo.png' : '/images/super-admin-logo.svg');
const brandName = computed(() => tenantCompanyRoute.value ? (window.tenantOrganization?.name || 'Company') : isCompanyRoute.value ? 'NGMA' : 'Super Admin');
const brandSubtitle = computed(() => isCompanyRoute.value ? 'Company' : '');
const overviewCountLabel = computed(() => tenantCompanyRoute.value ? 'Company' : isCompanyRoute.value ? 'Contractors' : 'Company');
const overviewUsersLabel = computed(() => tenantCompanyRoute.value ? 'Company users' : isCompanyRoute.value ? 'Contractor users' : 'Company users');
const overviewUsersHelp = computed(() => tenantCompanyRoute.value ? 'Assigned to this company' : isCompanyRoute.value ? 'Assigned to contractors' : 'Assigned to the company');
const pastDueHelp = computed(() => isCompanyRoute.value ? 'Needs contractor attention' : 'Needs subscription attention');
const organizationPanelTitle = computed(() => tenantCompanyRoute.value ? 'Company profile' : isCompanyRoute.value ? 'Contractors' : 'Company');
const organizationPanelDescription = computed(() => tenantCompanyRoute.value ? 'Your company workspace.' : isCompanyRoute.value ? 'Contractors under platform.' : 'Companies registered on the platform.');
const organizationSectionTitle = computed(() => isCompanyRoute.value ? 'Contractor Data' : 'Company Data');
const organizationColumnLabel = computed(() => isCompanyRoute.value ? 'Contractor' : 'Company');
const organizationEmptyMessage = computed(() => isCompanyRoute.value ? 'No contractors are available yet.' : 'Company data is not available yet.');
const selectedLoginType = ref(!currentUser.value ? (isCompanyRoute.value ? 'company' : 'super_admin') : (tenantCompanyRoute.value ? 'company' : null));
const section = ref('overview');
const loading = ref(false);
const message = ref('');
const messageType = ref('success');
const createdCredentials = ref(null);
const stats = ref({ organizations: 0, active_organizations: 0, past_due: 0, platform_users: 0 });
const organizations = ref([]);
const activities = ref([]);
const settings = ref({ platform_name: 'QR Attendance Management', support_email: '', maintenance_mode: false });
const workers = ref([]);
const workersLoading = ref(false);
const workerStats = ref({ total: 0, active: 0, with_accounts: 0 });
const attendanceRecords = ref([]);
const attendanceLoading = ref(false);
const selectedWeek = ref('December 2025 1st Week');
const weekOptions = ref(['December 2025 1st Week', 'December 2025 2nd Week', 'December 2025 3rd Week', 'December 2025 4th Week']);
const orgHierarchy = ref(null);
const orgChartLoading = ref(false);
const orgChartStats = ref({ total: 0, total_workers: 0 });
const showWorkerModal = ref(false);
const editingWorkerId = ref(null);
const workerForm = ref({ employee_id: '', name: '', department: '', position: '', title: '', location: '', birthdate: '' });
const showProfileModal = ref(false);
const selectedWorker = ref(null);
const showQrModal = ref(null);
const profileLoading = ref(false);
const profileError = ref('');
const showEmergencyContactModal = ref(false);
const emergencyContactForm = ref({ name: '', relationship: '', phone: '' });
const showEmployeeIDModal = ref(false);
const idCardRef = ref(null);
const idCardBackRef = ref(null);
const showEmployeeIDBack = ref(false);
const employeeIDQrDataUrl = ref('');
const isDownloadingIDCard = ref(false);
const loginForm = ref({ employee_id: '', password: '', remember: false });
const loginError = ref('');
const userLoginForm = ref({ employee_id: '', password: '', remember: false });
const userLoginError = ref('');
const showLoginForm = ref(false);
const organizationFormOpen = ref(false);
const organizationForm = ref(newCompanyForm());
const organizationsLoading = ref(false);
const currentOrganization = ref(null);
const platformNavigation = [{ id: 'overview', label: 'Overview' }, { id: 'organizations', label: 'Company' }, { id: 'activity', label: 'System activity' }, { id: 'settings', label: 'System settings' }];
const companyNavigation = [{ id: 'overview', label: 'Overview' }, { id: 'organizations', label: 'Contractors' }, { id: 'workers', label: 'Workers' }, { id: 'status', label: 'Status' }, { id: 'activity', label: 'System activity' }, { id: 'settings', label: 'System settings' }];
const tenantCompanyNavigation = companyNavigation;
const navigation = computed(() => tenantCompanyRoute.value ? tenantCompanyNavigation : isCompanyRoute.value ? companyNavigation : platformNavigation);
const sectionTitle = computed(() => navigation.value.find((item) => item.id === section.value)?.label || 'Overview');
const qrStatusMessage = ref('');
const qrStatusClass = ref('info');
const qrScannerPageRef = ref(null);
const isProcessingQrScan = ref(false);

onMounted(() => { document.title = isCompanyRoute.value ? `QR Attendance Management - ${brandName.value}` : 'QR Attendance Management - Super Admin'; if (isDashboardUser.value) { loadOverview(); } if (isCompanyRoute.value && !tenantCompanyRoute.value) { loadCurrentOrganization(); } if (tenantCompanyRoute.value && isDashboardUser.value) { loadWorkers(); loadAttendance(); } });

watch(section, (newSection) => {
  if (newSection === 'workers' && isDashboardUser.value) {
    loadWorkers();
  }
  if (newSection === 'status' && isDashboardUser.value) {
    loadAttendance();
  }
});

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
function newCompanyForm() { return { id: null, name: '', contact_email: '', status: 'active' }; }
function flash(text, type = 'success') { message.value = text; messageType.value = type; window.setTimeout(() => { message.value = ''; }, 4000); }
function formatStatus(value) { return String(value || '').replaceAll('_', ' '); }
function formatCurrency(value) { return new Intl.NumberFormat('en-PH', { style: 'currency', currency: 'PHP' }).format(Number(value || 0)); }
function formatShortDate(value) { return value ? new Intl.DateTimeFormat('en-PH', { month: 'short', day: 'numeric', year: 'numeric' }).format(new Date(value)) : 'Not set'; }
function formatDate(value) { return value ? new Intl.DateTimeFormat('en-PH', { month: 'short', day: 'numeric', hour: 'numeric', minute: '2-digit' }).format(new Date(value)) : 'Just now'; }
function formatDateOnly(value) { return value ? new Intl.DateTimeFormat('en-PH', { month: 'short', day: 'numeric', year: 'numeric' }).format(new Date(value)) : '-'; }
function formatTime(value) { if (!value) return ''; const d = new Date(value); if (Number.isNaN(d.getTime())) return ''; return d.toLocaleTimeString('en-US', { hour: '2-digit', minute: '2-digit', hour12: true, timeZone: 'Asia/Manila' }); }
async function request(url, options = {}) {
  const method = (options.method || 'GET').toUpperCase();
  const token = ['GET', 'HEAD', 'OPTIONS'].includes(method) ? csrf() : await refreshCsrfToken();
  const response = await fetch(url, {
    ...options,
    credentials: 'same-origin',
    headers: {
      Accept: 'application/json',
      'Content-Type': 'application/json',
      'X-Requested-With': 'XMLHttpRequest',
      ...(options.headers || {}),
      'X-CSRF-TOKEN': token,
    },
  });
  const payload = await response.json().catch(() => ({}));

  if (!response.ok) {
    throw new Error(payload.message || Object.values(payload.errors || {}).flat()[0] || 'Request failed.');
  }

  return payload;
}
async function loadOverview() { loading.value = true; organizationsLoading.value = true; try { const overviewUrl = tenantCompanyRoute.value ? '/company/workspace/overview' : isCompanyRoute.value ? '/super-admin/overview?scope=contractors' : '/super-admin/overview'; const payload = await request(overviewUrl); stats.value = payload.stats; organizations.value = payload.organizations; activities.value = payload.activities; settings.value = { ...settings.value, ...Object.fromEntries(Object.entries(payload.settings || {}).map(([key, value]) => [key, key === 'maintenance_mode' ? value === 'true' || value === '1' : value])) }; if (tenantCompanyRoute.value) { currentOrganization.value = payload.organization; } else if (isCompanyRoute.value && organizations.value.length > 0) { currentOrganization.value = organizations.value[0]; } } catch (error) { flash(error.message, 'error'); } finally { loading.value = false; organizationsLoading.value = false; } }
async function loadCurrentOrganization() { try { const token = await refreshCsrfToken(); const response = await fetch('/super-admin/overview?scope=contractors', { credentials: 'same-origin', headers: { Accept: 'application/json', 'X-CSRF-TOKEN': token, 'X-Requested-With': 'XMLHttpRequest' } }); const payload = await response.json().catch(() => ({})); if (response.ok && payload.organizations && payload.organizations.length > 0) { currentOrganization.value = payload.organizations[0]; } } catch (error) { console.error('Failed to load current organization:', error); } }
async function loadWorkers() { workersLoading.value = true; try { const payload = await request(tenantCompanyRoute.value ? '/api/admin/workers' : '/api/super-admin/workers'); workers.value = tenantCompanyRoute.value ? (Array.isArray(payload) ? payload : payload.workers || []) : payload.workers; workerStats.value = tenantCompanyRoute.value ? { total: workers.value.length, active: workers.value.filter((worker) => worker.status === 'active').length, with_accounts: workers.value.filter((worker) => worker.user).length } : payload.stats; } catch (error) { flash(error.message, 'error'); } finally { workersLoading.value = false; } }
async function loadAttendance() { attendanceLoading.value = true; try { const payload = await request(tenantCompanyRoute.value ? '/api/attendance/today' : '/api/attendance/super-admin/today'); attendanceRecords.value = Array.isArray(payload.data) ? payload.data : []; } catch (error) { flash(error.message, 'error'); } finally { attendanceLoading.value = false; } }
function getInitials(name) { if (!name) return '??'; return name.split(' ').slice(0, 2).map(n => n.charAt(0).toUpperCase()).join(''); }
function openAddWorkerModal() { editingWorkerId.value = null; workerForm.value = { employee_id: '', name: '', department: '', position: '', title: '', location: '', birthdate: '', base_salary: 25000, deductions: 1500 }; showWorkerModal.value = true; }
function openEditWorkerModal(w) { 
  editingWorkerId.value = w.id; 
  workerForm.value = { 
    employee_id: w.employee_id || '', 
    name: w.name || '', 
    department: w.department || '', 
    position: w.position || '', 
    title: w.title || '', 
    location: w.location || '', 
    birthdate: w.birthdate || '',
    base_salary: Number(w.base_salary || 0),
    deductions: Number(w.deductions || 0)
  }; 
  showWorkerModal.value = true; 
}
async function deleteWorker(w) { 
  if (!window.confirm(`Delete worker ${w.employee_id} - ${w.name}? This action cannot be undone.`)) return; 
  try { 
    const token = await refreshCsrfToken(); 
    const response = await fetch(`/api/super-admin/workers/${w.id}`, { 
      method: 'DELETE', 
      headers: { 
        'X-CSRF-TOKEN': token, 
        'X-Requested-With': 'XMLHttpRequest' 
      } 
    }); 
    if (!response.ok) { 
      const result = await response.json().catch(() => ({})); 
      throw new Error(result.message || 'Failed to delete worker'); 
    } 
    flash('Worker deleted successfully'); 
    await loadWorkers(); 
  } catch (error) { 
    flash(error.message, 'error'); 
  } 
}
async function openProfileModal(w) {
  selectedWorker.value = w;
  profileLoading.value = true;
  profileError.value = '';
  showProfileModal.value = true;
  try {
    const payload = await request(`/api/super-admin/workers/${w.id}`);
    selectedWorker.value = payload;
  } catch (error) {
    profileError.value = error.message;
  } finally {
    profileLoading.value = false;
  }
}
function openQrModal(w) {
  selectedWorker.value = w;
  showQrModal.value = true;
}
function openEmergencyContactModal() {
  emergencyContactForm.value = {
    name: selectedWorker.value?.emergency_contact_name || '',
    relationship: selectedWorker.value?.emergency_contact_relationship || '',
    phone: selectedWorker.value?.emergency_contact_phone || '',
  };
  showEmergencyContactModal.value = true;
}
async function saveEmergencyContact() {
  try {
    const token = await refreshCsrfToken();
    const response = await fetch(`/api/super-admin/workers/${selectedWorker.value.id}/emergency-contact`, {
      method: 'PUT',
      headers: {
        'Content-Type': 'application/json',
        'X-CSRF-TOKEN': token,
        'X-Requested-With': 'XMLHttpRequest',
      },
      body: JSON.stringify({
        emergency_contact_name: emergencyContactForm.value.name,
        emergency_contact_relationship: emergencyContactForm.value.relationship,
        emergency_contact_phone: emergencyContactForm.value.phone,
      }),
    });
    if (response.ok) {
      showEmergencyContactModal.value = false;
      await loadWorkers();
      flash('Emergency contact updated successfully');
    } else {
      throw new Error('Failed to update emergency contact');
    }
  } catch (error) {
    flash(error.message, 'error');
  }
}
function triggerProfilePictureUpload() {
  document.getElementById('profilePictureUpload').click();
}
async function handleProfilePictureUpload(event) {
  const file = event.target.files[0];
  if (!file) return;
  
  const formData = new FormData();
  formData.append('profile_picture', file);
  
  try {
    const token = await refreshCsrfToken();
    const response = await fetch(`/api/super-admin/workers/${selectedWorker.value.id}/profile-picture`, {
      method: 'POST',
      headers: {
        'X-CSRF-TOKEN': token,
        'X-Requested-With': 'XMLHttpRequest',
      },
      body: formData,
    });
    if (response.ok) {
      const result = await response.json();
      selectedWorker.value.profile_picture = result.data?.profile_picture || null;
      selectedWorker.value.profile_picture_url = result.data?.profile_picture_url || null;
      await loadWorkers();
      flash('Profile picture updated successfully');
    } else {
      throw new Error('Failed to upload profile picture');
    }
  } catch (error) {
    flash(error.message, 'error');
  }
}
async function removeProfilePicture() {
  try {
    const token = await refreshCsrfToken();
    const response = await fetch(`/api/super-admin/workers/${selectedWorker.value.id}/profile-picture`, {
      method: 'DELETE',
      headers: {
        'X-CSRF-TOKEN': token,
        'X-Requested-With': 'XMLHttpRequest',
      },
    });
    if (response.ok) {
      selectedWorker.value.profile_picture = null;
      selectedWorker.value.profile_picture_url = null;
      await loadWorkers();
      flash('Profile picture removed successfully');
    } else {
      throw new Error('Failed to remove profile picture');
    }
  } catch (error) {
    flash(error.message, 'error');
  }
}
function generateEmployeeID() {
  showEmployeeIDModal.value = true;
  showEmployeeIDBack.value = false;
  generateQRCodeDataUrl();
}
function closeEmployeeIDModal() {
  showEmployeeIDModal.value = false;
  showEmployeeIDBack.value = false;
  employeeIDQrDataUrl.value = '';
}
function toggleEmployeeIDFace() {
  showEmployeeIDBack.value = !showEmployeeIDBack.value;
}
async function generateQRCodeDataUrl() {
  if (!selectedWorker.value?.employee_id) return;

  try {
    const qrUrl = `/super-admin/qr/generate/${selectedWorker.value.employee_id}`;
    const response = await fetch(qrUrl);
    if (response.ok) {
      const blob = await response.blob();
      employeeIDQrDataUrl.value = URL.createObjectURL(blob);
    }
  } catch (error) {
    console.error('Failed to generate QR code:', error);
  }
}
async function downloadIDCard() {
  const frontCard = idCardRef.value;
  const backCard = idCardBackRef.value;

  if (!frontCard || !backCard || !selectedWorker.value || isDownloadingIDCard.value) return;

  isDownloadingIDCard.value = true;
  try {
    await downloadEmployeeIdPdf(frontCard, backCard, `ID-${selectedWorker.value.employee_id}.pdf`);
  } catch (error) {
    flash(error.message || 'Failed to download employee ID card PDF.', 'error');
  } finally {
    isDownloadingIDCard.value = false;
  }
}
function formatDateTime(value) {
  if (!value) return '-';
  return new Intl.DateTimeFormat('en-PH', { month: 'short', day: 'numeric', hour: 'numeric', minute: '2-digit' }).format(new Date(value));
}
async function saveWorker() { 
  const payload = { 
    name: workerForm.value.name, 
    department: workerForm.value.department, 
    position: workerForm.value.position, 
    title: workerForm.value.title, 
    location: workerForm.value.location, 
    birthdate: workerForm.value.birthdate,
    ...(editingWorkerId.value ? {
      base_salary: Number(workerForm.value.base_salary || 0),
      deductions: Number(workerForm.value.deductions || 0)
    } : {})
  }; 
  
  try { 
    const token = await refreshCsrfToken(); 
    const url = editingWorkerId.value 
      ? `/api/super-admin/workers/${editingWorkerId.value}` 
      : '/api/super-admin/workers'; 
    const method = editingWorkerId.value ? 'PUT' : 'POST'; 
    
    const response = await fetch(url, { 
      method, 
      headers: { 
        'Content-Type': 'application/json', 
        'X-CSRF-TOKEN': token, 
        'X-Requested-With': 'XMLHttpRequest' 
      }, 
      body: JSON.stringify(payload) 
    }); 
    
    const result = await response.json().catch(() => ({})); 
    
    if (!response.ok) { 
      throw new Error(result.message || result.errors?.name?.[0] || result.errors?.base_salary?.[0] || result.errors?.deductions?.[0] || 'Failed to save worker'); 
    } 
    
    showWorkerModal.value = false; 
    flash(editingWorkerId.value ? 'Worker and payroll saved successfully' : 'Worker saved successfully'); 
    await loadWorkers(); 
  } catch (error) { 
    flash(error.message, 'error'); 
  } 
}
function openCompanyForm(organization = null) { organizationForm.value = organization ? { id: organization.id, name: organization.name, contact_email: organization.contact_email || '', status: organization.status || 'active' } : newCompanyForm(); organizationFormOpen.value = true; }
async function saveCompany() { const { id, ...payload } = organizationForm.value; const contractorBaseUrl = tenantCompanyRoute.value ? '/company/workspace/contractors' : '/super-admin/contractors'; const endpoint = isCompanyRoute.value ? contractorBaseUrl : '/super-admin/organizations'; try { const response = await request(id ? `${endpoint}/${id}` : endpoint, { method: id ? 'PUT' : 'POST', body: JSON.stringify(payload) }); organizationFormOpen.value = false; if (id) { flash(isCompanyRoute.value ? 'Contractor updated.' : 'Company updated.'); } else if (isCompanyRoute.value) { createdCredentials.value = { type: 'contractor', url: response.system_url, adminUrl: response.admin_url, employeeId: response.administrator.employee_id, password: response.administrator.password }; flash('Contractor created. Save the admin login credentials below.'); } else { createdCredentials.value = { type: 'company', url: response.company_url, employeeId: response.administrator.employee_id, password: response.administrator.password }; flash('Company created. Save the company login credentials below.'); } await loadOverview(); } catch (error) { flash(error.message, 'error'); } }
async function enterCompany(organization) { try { const token = await refreshCsrfToken(); const response = await fetch(`/super-admin/organizations/${organization.id}/enter`, { method: 'POST', credentials: 'same-origin', headers: { 'X-CSRF-TOKEN': token, 'X-Requested-With': 'XMLHttpRequest' } }); window.location.href = response.redirected ? response.url : organization.admin_url; } catch (error) { flash(error.message || 'Unable to enter company.', 'error'); } }
async function deleteCompany(organization) { const isContractor = isCompanyRoute.value; if (!window.confirm(`Delete ${organization.name}? This will remove its users and company data.`)) return; const endpoint = isContractor ? `${tenantCompanyRoute.value ? '/company/workspace/contractors' : '/super-admin/contractors'}/${organization.id}` : `/super-admin/organizations/${organization.id}`; try { await request(endpoint, { method: 'DELETE' }); if (organizationForm.value.id === organization.id) organizationFormOpen.value = false; flash(isContractor ? 'Contractor deleted.' : 'Company deleted.'); await loadOverview(); } catch (error) { flash(error.message, 'error'); } }
async function clearSystemActivity() { if (!window.confirm('Clear all system activity?')) return; try { await request('/super-admin/activity', { method: 'DELETE' }); activities.value = []; flash('System activity cleared.'); await loadOverview(); } catch (error) { flash(error.message, 'error'); } }
async function saveSettings() { try { await request('/super-admin/settings', { method: 'PUT', body: JSON.stringify(settings.value) }); flash('Platform settings saved.'); await loadOverview(); } catch (error) { flash(error.message, 'error'); } }
async function submitLogin() { loginError.value = ''; try { const token = await refreshCsrfToken(); const form = new FormData(); form.append('_token', token); form.append('employee_id', loginForm.value.employee_id); form.append('password', loginForm.value.password); form.append('remember', loginForm.value.remember ? '1' : '0'); form.append('intended_role', tenantCompanyRoute.value ? 'admin' : selectedLoginType.value === 'company' ? 'company' : 'super_admin'); if (tenantCompanyRoute.value) form.append('organization_slug', window.tenantOrganization.slug); const response = await fetch('/login', { method: 'POST', credentials: 'same-origin', headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest', 'X-CSRF-TOKEN': token }, body: form }); const payload = await response.json().catch(() => ({})); if (!response.ok) throw new Error(payload.message || payload.errors?.employee_id?.[0] || 'Sign in failed.'); window.location.href = tenantCompanyRoute.value ? window.location.pathname : selectedLoginType.value === 'company' ? '/company/dashboard' : '/super-admin/dashboard'; } catch (error) { loginError.value = error.message; } }
async function submitUserLogin() { 
  userLoginError.value = ''; 
  try { 
    const token = await refreshCsrfToken(); 
    const form = new FormData(); 
    form.append('_token', token); 
    form.append('employee_id', userLoginForm.value.employee_id); 
    form.append('password', userLoginForm.value.password); 
    form.append('remember', userLoginForm.value.remember ? '1' : '0'); 
    form.append('intended_role', 'user'); 
    
    const response = await fetch('/login', { 
      method: 'POST', 
      credentials: 'same-origin', 
      headers: { 
        Accept: 'application/json', 
        'X-Requested-With': 'XMLHttpRequest', 
        'X-CSRF-TOKEN': token 
      }, 
      body: form 
    }); 
    const payload = await response.json().catch(() => ({})); 
    
    if (!response.ok) { 
      throw new Error(payload.message || payload.errors?.employee_id?.[0] || 'Sign in failed.'); 
    } 
    window.location.href = '/super-admin/user-dashboard'; 
  } catch (error) { 
    userLoginError.value = error.message; 
  } 
}
async function logout() { await fetch('/logout', { method: 'POST', credentials: 'same-origin', headers: { 'X-CSRF-TOKEN': csrf(), 'X-Requested-With': 'XMLHttpRequest' } }); window.location.href = tenantCompanyRoute.value ? window.location.pathname : isCompanyRoute.value ? '/company/dashboard' : '/super-admin/dashboard'; }
function selectLoginType(type) { selectedLoginType.value = type; }
async function startQRScanner() { await nextTick(); qrScannerPageRef.value?.start?.(); }
function stopQRScanner() { qrScannerPageRef.value?.stop?.(); }
function onQRScanned(employeeId) { processScannedEmployee(employeeId); }
async function processScannedEmployee(employeeId) { const normalizedEmployeeId = (employeeId || '').trim().toUpperCase(); if (!normalizedEmployeeId || isProcessingQrScan.value) return; isProcessingQrScan.value = true; qrStatusMessage.value = `Processing ${normalizedEmployeeId}...`; qrStatusClass.value = 'info'; try { const res = await fetch('/attendance/scan', { method: 'POST', headers: { 'Content-Type': 'application/json', Accept: 'application/json', 'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '', 'X-Requested-With': 'XMLHttpRequest' }, credentials: 'same-origin', body: JSON.stringify({ employee_id: normalizedEmployeeId }) }); const payload = await res.json().catch(() => ({})); if (!res.ok || !payload?.success) { qrStatusMessage.value = payload?.message || 'Failed to process scan'; qrStatusClass.value = 'error'; return; } const scanSessionState = payload?.data?.session; if (scanSessionState === 'logged_out') { showLoginForm.value = true; qrStatusMessage.value = payload.message || `${normalizedEmployeeId} logged out.`; qrStatusClass.value = 'success'; setTimeout(() => startQRScanner(), 500); return; } const scannedUser = payload?.data?.user || null; if (scannedUser?.role === 'admin') { window.location.href = '/super-admin/user-dashboard'; return; } currentUser.value = scannedUser; showLoginForm.value = false; selectedLoginType.value = null; qrStatusMessage.value = payload.message || `${normalizedEmployeeId} logged in successfully.`; qrStatusClass.value = 'success'; setTimeout(() => { window.location.href = '/super-admin/user-dashboard'; }, 1000); } catch (error) { qrStatusMessage.value = 'Network error while processing QR scan'; qrStatusClass.value = 'error'; } finally { isProcessingQrScan.value = false; } }
</script>

<style scoped>
.platform-shell { min-height: 100vh; background: #f4f6f8; color: #18222d; font-family: Inter, ui-sans-serif, system-ui, sans-serif; }
.login-screen { min-height: 100vh; display: grid; place-items: center; padding: 24px; background: #12221f; }
.login-panel { width: min(100%, 420px); max-width: 420px; padding: 28px 32px; background: #ffffff; border: 1px solid #d8e0df; border-radius: 8px; box-shadow: 0 20px 50px rgba(0,0,0,.22); box-sizing: border-box; }
.login-panel-header { display: flex; justify-content: flex-start; margin-bottom: 8px; }
.login-choice-panel { width: min(100%, 600px); padding: 36px; background: #ffffff; border: 1px solid #d8e0df; border-radius: 8px; box-shadow: 0 20px 50px rgba(0,0,0,.22); }
.login-subtitle { margin: 8px 0 24px; color: #64717e; font-size: 0.95rem; }
.login-choice-grid { display: grid; grid-template-columns: repeat(2, 1fr); gap: 16px; }
.login-choice-card { padding: 24px; border: 2px solid #d8e0df; border-radius: 8px; background: #f8fafb; cursor: pointer; transition: all 0.2s; text-align: center; }
.login-choice-card:hover { border-color: #0d7563; background: #edf2f4; transform: translateY(-2px); }
.choice-icon { font-size: 2.5rem; margin-bottom: 12px; }
.login-choice-card h3 { margin: 0 0 8px; color: #18222d; font-size: 1.1rem; }
.login-choice-card p { margin: 0; color: #64717e; font-size: 0.85rem; line-height: 1.4; }
.back-button { background: transparent; border: none; color: #64717e; cursor: pointer; font-size: 0.9rem; padding: 8px 0; }
.back-button:hover { color: #0d7563; }
.back-button:hover { color: #0d7563; }
.link-button { background: none; border: none; color: #0d7563; cursor: pointer; text-decoration: underline; font-size: 0.85rem; }
.link-button:hover { color: #0a6353; }
.login-alt-action { margin-top: 16px; text-align: center; color: #64717e; font-size: 0.85rem; }
.login-panel h1,.workspace-header h1,.panel-heading h2 { margin: 0; letter-spacing: 0; }.login-panel p { color: #64717e; line-height: 1.5; }.org-link { color: #0d7563; text-decoration: none; word-break: break-all; }.org-link:hover { text-decoration: underline; }.login-panel label,.settings-panel label { display: grid; gap: 7px; margin-top: 18px; font-size: 13px; font-weight: 700; color: #3d4b59; }.remember-row { display: flex; align-items: center; gap: 8px; margin-top: 14px; }.remember-row label { display: inline; margin: 0; font-weight: 600; cursor: pointer; }.remember-checkbox { width: 16px; min-height: 16px; margin: 0; accent-color: #0d7563; cursor: pointer; }
input,select { width: 100%; min-height: 42px; padding: 9px 11px; border: 1px solid #cbd5dc; border-radius: 5px; background: #fff; color: #18222d; font: inherit; } input:focus,select:focus { outline: 2px solid #78b7aa; outline-offset: 1px; }
button { min-height: 38px; padding: 8px 14px; border: 1px solid #0d7563; border-radius: 5px; background: #0d7563; color: #fff; font: inherit; font-weight: 700; cursor: pointer; } button:hover { background: #0a6353; } button:disabled { opacity: .6; cursor: wait; }.login-panel > button[type="submit"] { width: 100%; margin-top: 20px; }.quiet-button,.table-action,.panel-heading button { background: #fff; border-color: #cbd5dc; color: #334250; }.quiet-button:hover,.table-action:hover,.panel-heading button:hover { background: #edf2f4; }.table-action.danger,.danger-action { border-color:#efb4b4; color:#a33b3b; }.table-action.danger:hover,.danger-action:hover { background:#fde4e4; }
.header-actions { display:flex; flex-wrap:wrap; gap:8px; justify-content:flex-end; }.quiet-link { min-height:38px; display:inline-flex; align-items:center; padding:8px 14px; border:1px solid #cbd5dc; border-radius:5px; background:#fff; color:#334250; font-weight:700; text-decoration:none; }.quiet-link:hover { background:#edf2f4; }
.console { min-height: 100vh; display: grid; grid-template-columns: 244px minmax(0, 1fr); }.rail { display: flex; flex-direction: column; padding: 24px 14px; background: #142621; color: #e8f1ef; }.brand { display:flex; align-items:center; gap:10px; padding:0 10px 28px; }.brand-logo { width:40px; height:40px; flex:none; object-fit:contain; border-radius:4px; }.brand strong,.brand small { display:block; }.brand small { margin-top:3px; color:#9bb0ab; font-size:11px; }.rail nav { display:grid; gap:5px; }.rail nav button { border:0; background:transparent; color:#c5d3d0; text-align:left; font-weight:600; }.rail nav button.active,.rail nav button:hover { background:#285047; color:#fff; }.rail-footer { margin-top:auto; display:grid; gap:10px; padding:18px 10px 0; border-top:1px solid #315149; font-size:13px; }.rail-footer button { background:transparent; border-color:#4e766c; color:#e8f1ef; }
.workspace { min-width:0; padding:32px clamp(20px,4vw,56px); }.workspace-header,.panel-heading { display:flex; align-items:start; justify-content:space-between; gap:16px; }.workspace-header { margin-bottom:26px; }.workspace-header h1 { font-size:26px; text-transform:capitalize; }.eyebrow { margin:0 0 5px; color:#0d7563; font-size:11px; font-weight:800; letter-spacing:0; text-transform:uppercase; }.section-stack { display:grid; gap:22px; }.metric-grid { display:grid; grid-template-columns:repeat(3,minmax(0,1fr)); gap:14px; }.metric-grid article,.table-panel,.activity-panel,.settings-panel { background:#fff; border:1px solid #dce4e7; border-radius:6px; }.metric-grid article { min-height:130px; display:flex; flex-direction:column; justify-content:space-between; padding:18px; }.metric-grid span,.metric-grid small,.panel-heading p,.activity-list small,td small { color:#6b7986; font-size:12px; }.metric-grid strong { font-size:30px; line-height:1; }.content-grid { display:grid; grid-template-columns:minmax(0,1.45fr) minmax(290px,.8fr); gap:22px; }.panel-heading { padding:18px; border-bottom:1px solid #e4eaec; }.panel-heading h2 { font-size:18px; }.panel-heading p { margin:5px 0 0; }.panel-heading button { min-height:32px; font-size:12px; }.table-wrap { overflow:auto; } table { width:100%; border-collapse:collapse; font-size:13px; } th { padding:11px 18px; background:#f8fafb; color:#536372; text-align:left; font-size:11px; text-transform:uppercase; } td { padding:14px 18px; border-top:1px solid #e6ecee; vertical-align:middle; } td strong,td small { display:block; } td small { margin-top:3px; }.table-actions { display:flex; flex-wrap:wrap; gap:8px; justify-content:flex-end; }.empty-cell { padding:24px; color:#6b7986; text-align:center; }.pill { display:inline-flex; align-items:center; min-height:23px; padding:3px 8px; border-radius:999px; background:#e6ebed; color:#4f5e68; font-size:11px; font-weight:800; text-transform:capitalize; }.pill.active,.pill.paid { background:#dff2eb; color:#08765e; }.pill.trial,.pill.pending { background:#fff2cc; color:#88620b; }.pill.past_due,.pill.failed,.pill.suspended { background:#fde4e4; color:#a33b3b; }.pill.cancelled { background:#e9ecef; color:#5d6670; }.activity-panel.full { padding:0; }.activity-list { display:grid; gap:0; padding:0; margin:0; list-style:none; }.activity-list li { display:flex; gap:11px; padding:14px 18px; border-bottom:1px solid #e6ecee; }.activity-list li:last-child { border-bottom:0; }.activity-list strong,.activity-list small { display:block; }.activity-list small { margin-top:4px; }.activity-dot { flex:none; width:9px; height:9px; margin-top:4px; border-radius:50%; background:#0d7563; }.editor-grid { display:grid; grid-template-columns:repeat(3,minmax(0,1fr)); gap:12px; padding:18px; background:#ecf5f3; border:1px solid #c9ded9; border-radius:6px; }.editor-actions { display:flex; gap:8px; align-items:center; justify-content:end; }.switch-field { display:flex !important; align-items:center; gap:9px; margin:0 !important; }.switch-field input { width:18px; min-height:18px; }.settings-panel { display:grid; gap:20px; max-width:610px; padding:24px; }.settings-panel label { margin:0; }.maintenance { align-items:flex-start; }.maintenance small { display:block; margin-top:4px; color:#6b7986; font-weight:400; }.form-message { margin:0 0 18px; padding:10px 12px; border-radius:5px; font-size:13px; }.form-message.success { background:#dff2eb; color:#08765e; }.form-message.error { background:#fde4e4; color:#a33b3b; }
 .credentials-panel { display:grid; gap:8px; margin-bottom:18px; padding:16px; border:1px solid #a8d5c8; border-radius:6px; background:#eff9f5; }.credentials-panel > div { display:flex; justify-content:space-between; align-items:center; }.credentials-panel p { display:grid; grid-template-columns:130px minmax(0,1fr); gap:12px; margin:0; font-size:13px; }.credentials-panel p span { color:#536372; }.credentials-panel a { overflow-wrap:anywhere; color:#08765e; }
@media (max-width: 980px) { .metric-grid { grid-template-columns:repeat(2,minmax(0,1fr)); }.content-grid { grid-template-columns:1fr; }.editor-grid { grid-template-columns:repeat(2,minmax(0,1fr)); } }
@media (max-width: 700px) { .console { grid-template-columns:1fr; }.rail { padding:16px; }.brand { padding-bottom:15px; }.rail nav { grid-template-columns:repeat(2,minmax(0,1fr)); }.rail nav button { text-align:center; font-size:12px; }.rail-footer { display:flex; align-items:center; justify-content:space-between; margin-top:16px; padding-top:14px; }.workspace { padding:24px 16px; }.metric-grid,.editor-grid { grid-template-columns:1fr; }.workspace-header h1 { font-size:22px; }.editor-actions { justify-content:stretch; }.editor-actions button { flex:1; } .worker-form-grid { grid-template-columns: 1fr; } .form-group--wide { grid-column: span 1; } }
.admin-modal { position: fixed; top: 0; left: 0; right: 0; bottom: 0; background: rgba(0, 0, 0, 0.5); display: none; align-items: center; justify-content: center; z-index: 1000; }
.admin-modal-card { background: #fff; border-radius: 8px; max-width: 600px; width: 90%; max-height: 90vh; overflow-y: auto; }
.admin-modal-header { display: flex; justify-content: space-between; align-items: center; padding: 20px; border-bottom: 1px solid #e4eaec; }
.admin-modal-eyebrow { margin: 0; color: #6b7986; font-size: 0.75rem; text-transform: uppercase; letter-spacing: 0.05em; }
.admin-modal-header h3 { margin: 4px 0 0; color: #18222d; }
.admin-modal-close { background: transparent; border: none; color: #6b7986; font-size: 1.5rem; cursor: pointer; padding: 4px 8px; }
.admin-modal-card--qr { max-width: 350px; }
.admin-modal-card--worker { max-width: 500px; }
.worker-form { padding: 20px; }
.worker-form-grid { display: grid; grid-template-columns: repeat(2, 1fr); gap: 16px; }
.worker-form-payroll-heading { grid-column: 1 / -1; margin: 0; padding-top: 4px; }
.form-group { display: flex; flex-direction: column; gap: 6px; }
.form-group--wide { grid-column: span 2; }
.form-group label { color: #3d4b59; font-size: 13px; font-weight: 700; }
.form-group input, .form-group select { padding: 9px 11px; border: 1px solid #cbd5dc; border-radius: 5px; background: #fff; color: #18222d; font: inherit; }
.modal-actions { display: flex; gap: 8px; justify-content: flex-end; padding: 20px; border-top: 1px solid #e4eaec; }
.modal-actions--worker { padding: 0 20px 20px; border-top: none; }
.profile-details-modal { padding: 24px; }
.profile-avatar-large { width: 80px; height: 80px; border-radius: 50%; background: #3b82f6; color: white; display: flex; align-items: center; justify-content: center; font-size: 1.5rem; font-weight: 700; margin: 0 auto 24px; }
.profile-info-grid { display: grid; gap: 12px; }
.detail-item { display: flex; justify-content: space-between; padding: 12px; background: #f8fafc; border-radius: 6px; }
.detail-label { color: #64748b; font-size: 0.9rem; }
.detail-value { color: #18222d; font-weight: 600; font-size: 0.9rem; }
.qr-container { padding: 32px; display: flex; justify-content: center; }
.qr-code-display { text-align: center; }
.qr-code-display img { width: 200px; height: 200px; border: 2px solid #3b82f6; border-radius: 8px; margin-bottom: 16px; }
.qr-code-display p { color: #18222d; font-weight: 600; margin: 8px 0; }
.profile-modal-body { padding: 24px; }
.profile-loading-state { padding: 48px; text-align: center; color: #6b7986; }
.profile-hero { display: flex; gap: 20px; margin-bottom: 24px; padding-bottom: 24px; border-bottom: 1px solid #e4eaec; }
.profile-avatar-container { position: relative; }
.profile-avatar { width: 100px; height: 100px; border-radius: 50%; background: #3b82f6; color: white; display: flex; align-items: center; justify-content: center; font-size: 2rem; font-weight: 700; }
.profile-avatar-image { width: 100%; height: 100%; border-radius: 50%; overflow: hidden; }
.profile-avatar-image img { width: 100%; height: 100%; object-fit: cover; }
.profile-picture-upload { position: absolute; bottom: -5px; right: -5px; display: flex; gap: 4px; }
.profile-hero-copy { flex: 1; }
.profile-hero-id { font-size: 1.5rem; font-weight: 700; color: #18222d; margin: 0 0 4px; }
.profile-hero-meta { color: #6b7986; font-size: 0.9rem; margin: 0 0 8px; }
.profile-photo-actions { margin-top: 12px; display: flex; gap: 8px; }
.profile-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(280px, 1fr)); gap: 20px; }
.profile-card { background: #f8fafc; padding: 20px; border-radius: 8px; }
.profile-card h4 { margin: 0 0 16px; color: #18222d; font-size: 1rem; font-weight: 600; }
.profile-card-header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 16px; }
.profile-card-header h4 { margin: 0; }
.profile-list { display: flex; flex-direction: column; gap: 12px; }
.profile-list div { display: flex; justify-content: space-between; padding-bottom: 8px; border-bottom: 1px solid #e4eaec; }
.profile-list div:last-child { border-bottom: none; }
.profile-list dt { color: #6b7986; font-size: 0.85rem; font-weight: 500; }
.profile-list dd { color: #18222d; font-weight: 600; font-size: 0.9rem; }
.profile-card--wide { grid-column: 1 / -1; }
.profile-actions { padding-top: 24px; border-top: 1px solid #e4eaec; display: flex; justify-content: center; }
.id-card-container { padding: 1rem; }
.id-card { width: 340px; margin: 0 auto; background: #fff; border-radius: 14px; padding: 1rem 1rem 1.75rem; color: #14532d; border: 10px solid #3b82f6; box-shadow: 0 8px 24px rgba(59, 130, 246, 0.2); position: relative; display: flex; flex-direction: column; min-height: 620px; overflow: visible; }
.id-card-header { text-align: center; margin-bottom: 0.75rem; display: flex; align-items: center; gap: 12px; justify-content: center; }
.id-card-logo { flex-shrink: 0; }
.id-card-logo img { width: 50px; height: 50px; }
.id-card-org-text { flex: 0 0 auto; text-align: left; }
.id-org-line { font-size: 1.25rem; font-weight: 800; letter-spacing: 0.05em; margin: 0; color: #3b82f6; text-transform: uppercase; }
.id-org-line--sub { font-size: 0.9rem; font-weight: 600; letter-spacing: 0.1em; margin: 0.25rem 0 0.5rem; color: #64748b; text-transform: uppercase; }
.id-org-address { font-size: 0.75rem; font-weight: 500; margin: 0; color: #94a3b8; text-transform: uppercase; letter-spacing: 0.05em; }
.id-photo-wrap { display: flex; justify-content: center; margin: 0.75rem 0; align-items: center; }
.id-photo { width: 85px; height: 100px; border-radius: 8px; overflow: hidden; border: 3px solid #3b82f6; background: #f8fafc; }
.id-photo img { width: 100%; height: 100%; object-fit: cover; }
.id-photo-placeholder { width: 85px; height: 100px; border-radius: 8px; border: 3px solid #3b82f6; background: #3b82f6; color: white; display: flex; align-items: center; justify-content: center; font-size: 2rem; font-weight: 700; }
.id-name { text-align: center; font-size: 1.1rem; font-weight: 700; margin: 0.5rem 0; color: #1e293b; }
.id-status { text-align: center; font-size: 0.7rem; font-weight: 700; letter-spacing: 0.1em; margin: 0.25rem auto 0.75rem; padding: 0.25rem 0.5rem; display: inline-block; border-radius: 4px; background: #f1f5f9; color: #64748b; }
.id-status.active { background: #dcfce7; color: #166534; }
.id-status.inactive { background: #fee2e2; color: #991b1b; }
.id-details { margin: 0.75rem auto; border-top: 1px solid #e2e8f0; border-bottom: 1px solid #e2e8f0; padding: 0.5rem 0; text-align: center; }
.id-detail-row { display: flex; justify-content: center; gap: 1rem; margin: 0.35rem 0; font-size: 0.75rem; }
.id-label { font-weight: 600; color: #64748b; letter-spacing: 0.05em; }
.id-value { font-weight: 500; color: #1e293b; }
.id-front-qr { margin: 0.75rem auto; text-align: center; display: flex; flex-direction: column; align-items: center; }
.id-front-qr-image { width: 70px; height: 70px; border: 2px solid #3b82f6; border-radius: 8px; }
.id-front-qr-label { font-size: 0.65rem; font-weight: 600; margin-top: 0.25rem; color: #64748b; letter-spacing: 0.05em; }
.id-signature { margin-top: auto; padding-top: 0.5rem; padding-bottom: 0.5rem; text-align: center; }
.id-signature-line { font-size: 0.8rem; font-weight: 600; color: #1e293b; margin-bottom: 0.25rem; }
.id-signature-rule { height: 1px; background: #e2e8f0; margin: 0 auto 0.25rem; width: 80%; }
.id-signature-label { font-size: 0.65rem; font-weight: 600; color: #64748b; letter-spacing: 0.05em; }
.id-card-stack { display: grid; gap: 1rem; justify-items: center; }
.id-card-flip-wrap { position: relative; width: 340px; height: 585px; perspective: 1000px; }
.id-card-face { position: absolute; inset: 0; backface-visibility: hidden; transition: transform 0.6s ease; transform-style: preserve-3d; }
.id-card-face--front { transform: rotateY(0deg); }
.id-card-face--back { transform: rotateY(180deg); }
.id-card-flip-wrap.is-flipped .id-card-face--front { transform: rotateY(-180deg); }
.id-card-flip-wrap.is-flipped .id-card-face--back { transform: rotateY(0deg); }
.id-card--back { background: linear-gradient(165deg, #eff6ff 0%, #dbeafe 55%, #bfdbfe 100%); border-color: #3b82f6; }
.id-back-top { text-align: center; padding: 1rem 0; border-bottom: 2px solid #3b82f6; margin-bottom: 0.75rem; }
.id-back-alert { font-size: 0.7rem; font-weight: 700; color: #3b82f6; letter-spacing: 0.05em; margin: 0 0 0.5rem; text-transform: uppercase; }
.id-back-name { font-size: 1rem; font-weight: 700; color: #1e293b; margin: 0.25rem 0; }
.id-back-address { font-size: 0.75rem; font-weight: 500; color: #64748b; margin: 0.25rem 0; }
.id-back-contact { font-size: 0.85rem; font-weight: 600; color: #3b82f6; margin: 0.25rem 0; }
.id-back-important { text-align: center; font-size: 0.7rem; font-weight: 700; color: #3b82f6; letter-spacing: 0.15em; margin: 0.75rem 0; }
.id-back-notice { text-align: center; font-size: 0.7rem; font-weight: 500; color: #64748b; line-height: 1.5; margin: 0.5rem 0; }
.id-back-sign-box { margin-top: auto; padding: 0.75rem; background: rgba(59, 130, 246, 0.1); border-radius: 8px; text-align: center; }
.id-back-sign-name { display: inline-block; font-size: 0.85rem; font-weight: 700; color: #1e293b; margin-bottom: 0.25rem; white-space: nowrap; }
.id-back-sign-role { margin-left: 0.25em; font-size: inherit; font-weight: 600; color: #3b82f6; letter-spacing: 0.03em; white-space: nowrap; }
.id-flip-row { display: flex; justify-content: center; padding: 0.5rem 0; }
.btn-flip-bottom { padding: 0.5rem 1rem; background: #3b82f6; color: white; border: none; border-radius: 6px; cursor: pointer; display: flex; align-items: center; gap: 0.5rem; }
.flip-icon-svg { width: 18px; height: 18px; fill: none; stroke: currentColor; stroke-width: 2; stroke-linecap: round; stroke-linejoin: round; }
.id-card-actions { display: grid; grid-template-columns: minmax(0, 1fr) minmax(0, 1fr); gap: 0.5rem; align-items: center; width: min(360px, 100%); margin: 1.7rem auto 0; padding: 0.55rem 0.35rem 0.45rem; box-sizing: border-box; }
.id-card-actions .btn { min-width: 0; width: 100%; white-space: nowrap; text-align: center; padding: 0.75rem 1rem; font-size: 0.9rem; font-weight: 600; border-radius: 6px; border: none; cursor: pointer; transition: all 0.2s; }
.id-card-actions .btn-primary { background: #3b82f6; color: white; }
.id-card-actions .btn-primary:hover { background: #2563eb; }
.id-card-actions .btn-secondary { background: #64748b; color: white; }
.id-card-actions .btn-secondary:hover { background: #475569; }
@media print { .admin-modal { position: fixed !important; top: 0 !important; left: 0 !important; right: 0 !important; bottom: 0 !important; display: flex !important; background: white !important; } .admin-modal-card { box-shadow: none !important; border: none !important; margin: auto !important; } .id-card-actions { display: none !important; } .id-flip-row { display: none !important; } .admin-modal-header { display: none !important; } .id-card-flip-wrap { height: auto !important; } .id-card-face { position: relative !important; transform: none !important; backface-visibility: visible !important; } body { background: #fff !important; margin: 0 !important; padding: 0 !important; } }
.btn-small { padding: 6px 12px; font-size: 0.85rem; }
.status-badge { display:inline-flex; align-items:center; min-height:23px; padding:3px 8px; border-radius:999px; background:#e6ebed; color:#4f5e68; font-size:11px; font-weight:800; text-transform:capitalize; }.status-badge.active { background:#dff2e1; color:#0d6e45; }.status-badge.inactive { background:#fff4e6; color:#8a5a00; }
@media (max-width: 700px) { .org-level-workers { grid-template-columns: 1fr; } .worker-form-grid { grid-template-columns: 1fr; } .form-group--wide { grid-column: span 1; } .profile-grid { grid-template-columns: 1fr; } .profile-hero { flex-direction: column; align-items: center; text-align: center; } }
</style>
