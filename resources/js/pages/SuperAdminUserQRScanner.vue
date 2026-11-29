<template>
  <div class="super-admin-user-qr-scanner">
    <div class="super-admin-scanner-container">
      <div class="super-admin-scanner-card">
        <div class="super-admin-scanner-header">
          <div class="scanner-title">
            <div class="scanner-icon">📷</div>
            <h2>QR Scanner</h2>
          </div>
        </div>

        <p class="scanner-subtitle">Point your camera at your employee QR code to check in/out</p>

        <SuperAdminQRScannerCard ref="qrScannerRef" @scanned="handleScan" />

        <div v-if="message" :class="['status-message', messageType]">{{ message }}</div>

        <div class="scanner-footer">
          <p>Scanner not working?</p>
          <div class="scanner-buttons">
            <button type="button" class="btn btn-secondary" @click="$emit('manual-login')">
              Log In Manually
            </button>
            <button type="button" class="btn btn-secondary" @click="$emit('back')">
              ← Back
            </button>
          </div>
        </div>
      </div>
    </div>
  </div>
</template>

<script setup>
import { onBeforeUnmount, onMounted, ref } from 'vue';
import SuperAdminQRScannerCard from '../components/SuperAdminQRScannerCard.vue';

defineProps({
  message: {
    type: String,
    default: '',
  },
  messageType: {
    type: String,
    default: 'info',
  },
});

const emit = defineEmits(['back', 'manual-login', 'scanned']);

const qrScannerRef = ref(null);

function handleScan(employeeId) {
  emit('scanned', employeeId);
}

onMounted(() => {
  setTimeout(() => qrScannerRef.value?.start?.(), 500);
});

onBeforeUnmount(() => {
  qrScannerRef.value?.stop?.();
});
</script>

<style scoped>
.super-admin-user-qr-scanner {
  position: fixed;
  inset: 0;
  z-index: 10;
  box-sizing: border-box;
  width: 100%;
  min-height: 100vh;
  overflow-y: auto;
  background: linear-gradient(135deg, #0f172a 0%, #1e293b 100%);
  display: flex;
  align-items: center;
  justify-content: center;
  padding: 2rem;
}

.super-admin-scanner-container {
  width: 100%;
  max-width: 420px;
}

.super-admin-scanner-card {
  background: #1e293b;
  border-radius: 16px;
  border: 2px solid #3b82f6;
  padding: 1.5rem 1.5rem 1.25rem;
  box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.5);
  box-sizing: border-box;
  overflow: hidden;
}

.super-admin-scanner-header {
  display: flex;
  align-items: center;
  justify-content: space-between;
  margin-bottom: 1.5rem;
}

.back-button {
  background: transparent;
  border: none;
  color: #94a3b8;
  cursor: pointer;
  font-size: 0.9rem;
  padding: 8px 0;
}

.back-button:hover {
  color: #60a5fa;
}

.scanner-title {
  display: flex;
  align-items: center;
  gap: 12px;
}

.scanner-icon {
  font-size: 2rem;
}

.scanner-title h2 {
  margin: 0;
  color: #f8fafc;
  font-size: 1.5rem;
  font-weight: 700;
}

.scanner-subtitle {
  margin: 0 0 1.5rem;
  color: #94a3b8;
  font-size: 0.9rem;
  text-align: center;
}

.status-message {
  margin: 1rem 0;
  padding: 1rem;
  border-radius: 8px;
  text-align: center;
  font-weight: 500;
}

.status-message.success {
  background: #064e3b;
  color: #6ee7b7;
  border: 1px solid #065f46;
}

.status-message.error {
  background: #450a0a;
  color: #fca5a5;
  border: 1px solid #7f1d1d;
}

.status-message.info {
  background: #1e3a5f;
  color: #93c5fd;
  border: 1px solid #1e40af;
}

.scanner-footer {
  margin-top: 1.5rem;
  padding-top: 1.5rem;
  border-top: 1px solid #334155;
  text-align: center;
}

.scanner-footer p {
  margin: 0 0 1rem;
  color: #94a3b8;
  font-size: 0.85rem;
}

.scanner-buttons {
  display: flex;
  gap: 1rem;
  justify-content: center;
}

.btn {
  padding: 10px 20px;
  border: none;
  border-radius: 6px;
  cursor: pointer;
  font-weight: 600;
  font-size: 0.9rem;
}

.btn-secondary {
  background: #475569;
  color: #f8fafc;
}

.btn-secondary:hover {
  background: #64748b;
}

@media (max-width: 640px) {
  .super-admin-user-qr-scanner {
    padding: 1rem;
  }

  .super-admin-scanner-card {
    padding: 1.5rem;
  }

  .scanner-title h2 {
    font-size: 1.25rem;
  }
}
</style>
