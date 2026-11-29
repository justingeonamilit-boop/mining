<template>
  <aside class="sidebar">
    <div class="sidebar-header">
      <div class="logo">{{ systemName }}</div>
      <div class="company-info">Compliance & Attendance Tracking System</div>
      <div class="auth-controls">
        <button v-if="userName" type="button" class="sidebar-username sidebar-username-btn" @click="$emit('open-profile')">{{ userName }}</button>
        <button type="button" class="sidebar-logout" @click="$emit('logout')">Logout</button>
      </div>
    </div>

    <div class="sidebar-clock" aria-live="polite">{{ clockTime }}</div>

    <nav class="sidebar-nav">
      <button type="button" class="nav-btn" :class="{ active: currentSection === 'login' }" data-section="login" @click="$emit('nav', 'login')">CheckIn/Checkout</button>
      <button type="button" class="nav-btn" :class="{ active: currentSection === 'dashboard' }" data-section="dashboard" @click="$emit('nav', 'dashboard')">Dashboard</button>
      <button type="button" class="nav-btn" :class="{ active: currentSection === 'compliance' }" data-section="compliance" @click="$emit('nav', 'compliance')">Compliance</button>
      <button type="button" class="nav-btn" :class="{ active: currentSection === 'records' }" data-section="records" @click="$emit('nav', 'records')">My DTR & Payslips</button>
    </nav>

    <div v-if="currentEmployee" id="sidebarQRCodes" class="sidebar-qr">
      <div class="sidebar-qr-inner">
        <h3>My QR Code</h3>
        <div class="sidebar-qr-card">
          <img :src="qrImageUrl" :alt="'QR Code for ' + currentEmployee.employee_id" loading="lazy" />
          <div class="sidebar-qr-label">
            QR Code for {{ currentEmployee.employee_id }}
          </div>
          <div class="sidebar-qr-name" :title="currentEmployee.name">
            {{ currentEmployee.name }}
          </div>
          <div class="sidebar-qr-id">{{ currentEmployee.employee_id }}</div>
          <div class="sidebar-qr-note">Scan for direct login</div>
        </div>
      </div>
    </div>
  </aside>
</template>

<script setup>
import { ref, watch } from 'vue';
import QRCode from 'qrcode';

const props = defineProps({
  systemName: { type: String, default: "Jul'z Gold Ore Mining" },
  organizationSlug: { type: String, default: '' },
  userName: { type: String, default: '' },
  currentEmployee: { type: Object, default: null },
  clockTime: { type: String, default: '--:--:-- --' },
  currentSection: { type: String, default: 'login' },
});

defineEmits(['logout', 'nav', 'open-profile']);

const qrImageUrl = ref('');

watch(() => props.currentEmployee?.employee_id, async (employeeId) => {
  if (!employeeId) {
    qrImageUrl.value = '';
    return;
  }

  const normalizedEmployeeId = String(employeeId).trim().toUpperCase();
  const scanPath = props.organizationSlug
    ? `/organizations/${props.organizationSlug}/scan/${normalizedEmployeeId}`
    : `/scan/${normalizedEmployeeId}`;
  const qrUrl = `${window.location.origin}${scanPath}`;

  try {
    qrImageUrl.value = await QRCode.toDataURL(qrUrl, {
      width: 100,
      margin: 1,
      color: {
        dark: '#14532d',
        light: '#ffffff',
      },
    });
  } catch {
    qrImageUrl.value = '';
  }
}, { immediate: true });
</script>

<style scoped>
.sidebar-qr {
  align-items: center;
  display: flex;
  flex-direction: column;
  margin-top: auto;
  padding: 2rem 1rem 1.25rem;
  text-align: center;
  width: 100%;
}

.sidebar-qr-inner,
.sidebar-qr-card {
  align-items: center;
  display: flex;
  flex-direction: column;
  margin-inline: auto;
  text-align: center;
  width: 100%;
}

.sidebar-qr-card img {
  display: block;
  margin-inline: auto;
}

.sidebar-username-btn {
  background: transparent;
  border: none;
  padding: 0;
  cursor: pointer;
  font: inherit;
  text-decoration: underline;
  text-underline-offset: 2px;
}
</style>
