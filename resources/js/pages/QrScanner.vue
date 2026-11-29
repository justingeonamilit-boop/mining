<template>
  <div class="user-login-screen" id="userLoginScreen">
    <div class="user-login-card user-login-card--scanner">
      <div class="scanner-panel">
        <div class="scanner-card-header">
          <h2>Scan QR Code to Check In/Out</h2>
        </div>

        <p class="login-subtitle">Point your camera at your employee QR code</p>

        <QRScannerCard ref="qrScannerRef" @scanned="$emit('scanned', $event)" />

        <div v-if="message" :class="['status-message', messageType]">{{ message }}</div>

        <div class="scanner-footer-actions">
          <p>Scanner not working?</p>
          <button type="button" class="btn btn-manual btn-manual-scanner" @click="$emit('manual-login')">
            Log In Manually
          </button>
        </div>
      </div>
    </div>
  </div>
</template>

<script setup>
import { ref } from 'vue';
import QRScannerCard from '../components/QRScannerCard.vue';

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

defineEmits(['manual-login', 'scanned']);

const qrScannerRef = ref(null);

function start() {
  qrScannerRef.value?.start?.();
}

function stop() {
  qrScannerRef.value?.stop?.();
}

defineExpose({
  start,
  stop,
});
</script>
