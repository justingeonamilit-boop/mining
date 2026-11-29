<template>
  <SuperAdminDashboard v-if="isSuperAdminDashboardRoute" />
  <SuperAdminUserDashboard v-else-if="isSuperAdminUserRoute" />
  <CompanySubscription v-else-if="isSubscriptionRoute" />
  <AdminDashboard v-else-if="isAdminRoute" />

  <div v-else class="app-root">
    <LoginPage
      v-show="showLoginForm"
      :form="loginForm"
      :message="loginMessage"
      :message-type="loginMessageType"
      @submit="submitLogin"
      @back-to-scanner="openScanner"
      @update:employee-id="loginForm.employee_id = $event"
      @update:password="loginForm.password = $event"
      @update:remember="loginForm.remember = $event"
    />

    <QrScannerPage
      v-if="showScannerPanel && !showLoginForm"
      ref="qrScannerPageRef"
      :message="qrStatusMessage"
      :message-type="qrStatusClass"
      @scanned="onQRScanned"
      @manual-login="openManualLogin"
    />

    <div v-show="currentUser && !showScannerPanel" id="mainAppContainer">
      <div class="container">
        <Sidebar
          :system-name="systemName"
          :organization-slug="organizationSlug"
          :user-name="currentUser?.name"
          :current-employee="sidebarEmployee"
          :clock-time="clockTime"
          :current-section="activeSection"
          @logout="logout"
          @nav="activeSection = $event"
          @open-profile="openEmployeeProfile"
        />
        <main class="main-content">
          <CheckInOutSection
            v-show="activeSection === 'login'"
            :current-user="currentUser"
            :attendance="attendance"
            @updated="loadAttendanceData"
          />
          <DashboardSection
            v-show="activeSection === 'dashboard'"
            :attendance="attendance"
            :current-user="currentUser"
          />
          <EmployeeProfileSection
            v-show="activeSection === 'profile'"
            :profile="employeeProfile"
            :loading="employeeProfileLoading"
            :error="employeeProfileError"
          />
          <EmployeeRecordsSection
            v-show="activeSection === 'records'"
            :employee-id="currentUser?.employee_id || ''"
            :employee-name="currentUser?.name || ''"
          />
          <ComplianceSection v-show="activeSection === 'compliance'" :attendance="attendance" :current-user="currentUser" />
        </main>
      </div>
      <footer class="footer">
        <p>&copy; {{ new Date().getFullYear() }} {{ systemName }}. All rights reserved. | System Version 1.0</p>
      </footer>
    </div>
  </div>
</template>

<script setup>
import { ref, computed, nextTick, onMounted, watch } from 'vue';
import AdminDashboard from './pages/AdminDashboard.vue';
import CompanySubscription from './pages/CompanySubscription.vue';
import SuperAdminDashboard from './pages/SuperAdminDashboard.vue';
import SuperAdminUserDashboard from './pages/SuperAdminUserDashboard.vue';
import LoginPage from './pages/auth/Login.vue';
import QrScannerPage from './pages/QrScanner.vue';
import Sidebar from './components/Sidebar.vue';
import CheckInOutSection from './components/CheckInOutSection.vue';
import DashboardSection from './components/DashboardSection.vue';
import ComplianceSection from './components/ComplianceSection.vue';
import EmployeeRecordsSection from './components/EmployeeRecordsSection.vue';
import EmployeeProfileSection from './components/EmployeeProfileSection.vue';
import { useAttendance } from './composables/useAttendance';

const tenantOrganization = window.tenantOrganization || null;
const defaultOrganizationSlug = tenantOrganization?.slug || window.laravelUser?.organization_slug || 'julz-gold-ore-mining';
const isAdminRoute = /\/organizations\/[^/]+\/admin$/.test(window.location.pathname);
const isSubscriptionRoute = window.location.pathname === '/subscribe';
const isSuperAdminDashboardRoute = window.location.pathname.startsWith('/super-admin/dashboard') || window.location.pathname.startsWith('/company/dashboard') || /^\/company\/[^/]+\/dashboard$/.test(window.location.pathname);
const isSuperAdminUserRoute = window.location.pathname.startsWith('/super-admin/user-dashboard');
const currentUser = ref(window.laravelUser || null);
const systemName = computed(() => currentUser.value?.organization_name || tenantOrganization?.name || "Jul'z Gold Ore Mining");
const organizationSlug = computed(() => tenantOrganization?.slug || currentUser.value?.organization_slug || defaultOrganizationSlug);
const organizationSystemUrl = computed(() => `/organizations/${organizationSlug.value}`);
const organizationAdminUrl = computed(() => `/organizations/${organizationSlug.value}/admin`);
const showLoginForm = ref(false);
const showScannerPanel = ref(!window.laravelUser);
const activeSection = ref('login');
const clockTime = ref('--:--:-- --');
const qrStatusMessage = ref('');
const qrStatusClass = ref('info');
const loginMessage = ref('');
const loginMessageType = ref('info');
const qrScannerPageRef = ref(null);
const isProcessingQrScan = ref(false);
const employeeProfile = ref(null);
const employeeProfileLoading = ref(false);
const employeeProfileError = ref('');

const loginForm = ref({
  employee_id: '',
  password: '',
  remember: false,
});

const {
  attendance,
  loadAttendanceData,
  syncButtonsFromServerStatus,
} = useAttendance(currentUser);

activeSection.value = 'login';

const sidebarEmployee = computed(() => {
  const user = currentUser.value;

  if (!user?.employee_id) {
    return null;
  }

  return {
    employee_id: user.employee_id,
    name: user.name || attendance.value[user.employee_id]?.name || user.employee_id,
  };
});

onMounted(async () => {
  if (isAdminRoute || isSuperAdminDashboardRoute || isSuperAdminUserRoute) {
    return;
  }

  const updateClock = () => {
    const now = new Date();

    clockTime.value = now.toLocaleTimeString('en-US', {
      hour: '2-digit',
      minute: '2-digit',
      second: '2-digit',
      hour12: true,
      timeZone: 'Asia/Manila',
    });
  };

  setInterval(updateClock, 1000);
  updateClock();

  const params = new URLSearchParams(window.location.search);
  const scanAction = params.get('action');
  const scannedEmployeeId = (params.get('employee_id') || '').trim().toUpperCase();

  if (scanAction === 'scan' && scannedEmployeeId) {
    await processScannedEmployee(scannedEmployeeId, true);

    if (!currentUser.value) {
      setTimeout(() => startQRScanner(), 500);
      return;
    }
  }

  if (showScannerPanel.value) {
    setTimeout(() => startQRScanner(), 500);
    return;
  }

  if (!currentUser.value) {
    showScannerPanel.value = true;
    setTimeout(() => startQRScanner(), 500);
    return;
  }

  await loadAttendanceData();
  await loadEmployeeProfile();
  syncButtonsFromServerStatus().catch(() => {});
  setInterval(loadAttendanceData, 60000);
  setInterval(loadEmployeeProfile, 120000);
});

watch(activeSection, (section) => {
  const sectionTitleMap = {
    login: `${systemName.value} - Compliance & Attendance System`,
    dashboard: `${systemName.value} - Compliance & Attendance System`,
    profile: `${systemName.value} - My Profile`,
    compliance: `${systemName.value} - Compliance`,
  };

  document.title = sectionTitleMap[section] || sectionTitleMap.dashboard;
});

async function startQRScanner() {
  await nextTick();
  qrScannerPageRef.value?.start?.();
}

function stopQRScanner() {
  qrScannerPageRef.value?.stop?.();
}

async function openScanner() {
  showLoginForm.value = false;
  showScannerPanel.value = true;
  await startQRScanner();
}

function openManualLogin() {
  stopQRScanner();
  showScannerPanel.value = false;
  showLoginForm.value = true;
}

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

function onQRScanned(employeeId) {
  processScannedEmployee(employeeId);
}

function openEmployeeProfile() {
  activeSection.value = 'profile';
  loadEmployeeProfile();
}

async function processScannedEmployee(employeeId, fromRedirect = false) {
  const normalizedEmployeeId = (employeeId || '').trim().toUpperCase();

  if (!normalizedEmployeeId || isProcessingQrScan.value) {
    return;
  }

  isProcessingQrScan.value = true;
  qrStatusMessage.value = `Processing ${normalizedEmployeeId}...`;
  qrStatusClass.value = 'info';

  try {
    const res = await fetch('/attendance/scan', {
      method: 'POST',
      headers: {
        'Content-Type': 'application/json',
        Accept: 'application/json',
        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '',
        'X-Requested-With': 'XMLHttpRequest',
      },
      credentials: 'same-origin',
      body: JSON.stringify({ employee_id: normalizedEmployeeId }),
    });

    const payload = await res.json().catch(() => ({}));

    if (!res.ok || !payload?.success) {
      qrStatusMessage.value = payload?.message || 'Failed to process scan';
      qrStatusClass.value = 'error';
      return;
    }

    const scanSessionState = payload?.data?.session;
    const shouldStayOnScanner = !fromRedirect;

    if (shouldStayOnScanner) {
      currentUser.value = null;
      showLoginForm.value = false;
      showScannerPanel.value = true;
      activeSection.value = 'login';
      qrStatusMessage.value = payload.message || `${normalizedEmployeeId} attendance recorded.`;
      qrStatusClass.value = 'success';

      await nextTick();
      setTimeout(() => startQRScanner(), 500);

      return;
    }

    if (scanSessionState === 'logged_out') {
      currentUser.value = null;
      showScannerPanel.value = true;
      activeSection.value = 'login';
      qrStatusMessage.value = payload.message || `${normalizedEmployeeId} logged out.`;
      qrStatusClass.value = 'success';
      setTimeout(() => startQRScanner(), 500);
      return;
    }

    const scannedUser = payload?.data?.user || null;

    if (scannedUser?.role === 'admin') {
      window.location.href = organizationAdminUrl.value;
      return;
    }

    currentUser.value = scannedUser;
    showScannerPanel.value = false;
    showLoginForm.value = false;
    activeSection.value = 'profile';
    qrStatusMessage.value = payload.message || `${normalizedEmployeeId} logged in successfully.`;
    qrStatusClass.value = 'success';

    await loadAttendanceData();
    await loadEmployeeProfile();
    syncButtonsFromServerStatus().catch(() => {});
  } catch (error) {
    qrStatusMessage.value = 'Network error while processing QR scan';
    qrStatusClass.value = 'error';
  } finally {
    if (fromRedirect) {
      window.history.replaceState({}, '', organizationSystemUrl.value);
    }

    isProcessingQrScan.value = false;
  }
}

async function submitLogin() {
  loginMessage.value = '';

  try {
    const token = await refreshCsrfToken();
    const formData = new FormData();

    formData.append('_token', token);
    formData.append('employee_id', loginForm.value.employee_id);
    formData.append('password', loginForm.value.password);
    formData.append('remember', loginForm.value.remember ? '1' : '0');
    formData.append('intended_role', 'user');
    if (tenantOrganization?.slug) formData.append('organization_slug', tenantOrganization.slug);

    const res = await fetch('/login', {
      method: 'POST',
      body: formData,
      headers: {
        'X-Requested-With': 'XMLHttpRequest',
        Accept: 'application/json',
        'X-CSRF-TOKEN': token,
      },
      credentials: 'same-origin',
    });

    const data = await res.json().catch(() => ({}));

    if (res.ok && !data.errors) {
      window.location.reload();
      return;
    }

    loginMessage.value = data.message || 'Login failed';
    loginMessageType.value = 'error';
  } catch (error) {
    loginMessage.value = 'Network error';
    loginMessageType.value = 'error';
  }
}

async function logout() {
  try {
    const token = await refreshCsrfToken();

    await fetch('/logout', {
      method: 'POST',
      headers: {
        'X-CSRF-TOKEN': token,
        'X-Requested-With': 'XMLHttpRequest',
      },
      credentials: 'same-origin',
    });
  } finally {
    window.location.href = organizationSystemUrl.value;
  }
}

async function loadEmployeeProfile() {
  if (!currentUser.value) {
    employeeProfile.value = null;
    employeeProfileError.value = '';
    return;
  }

  employeeProfileLoading.value = true;
  employeeProfileError.value = '';

  try {
    const response = await fetch('/user/employee-profile', {
      credentials: 'same-origin',
      headers: {
        Accept: 'application/json',
        'X-Requested-With': 'XMLHttpRequest',
      },
    });
    const payload = await response.json().catch(() => ({}));

    if (!response.ok) {
      throw new Error(payload.message || 'Failed to load employee profile.');
    }

    employeeProfile.value = payload;
  } catch (error) {
    employeeProfileError.value = error.message || 'Failed to load employee profile.';
  } finally {
    employeeProfileLoading.value = false;
  }
}
</script>

<style scoped>
.app-root {
  min-height: 100vh;
}

.scanner-footer-actions p {
  margin: 0 0 0.75rem;
  font-weight: 600;
}

.btn-manual-scanner {
  background: linear-gradient(135deg, #2f9e44 0%, #237a35 100%);
  color: #ffffff;
}

.btn-manual-scanner:hover {
  background: linear-gradient(135deg, #27873a 0%, #1d652b 100%);
}
</style>
