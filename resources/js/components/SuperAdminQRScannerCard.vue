<template>
  <div class="super-admin-qr-scanner-wrapper">
    <div class="super-admin-qr-reader-shell">
      <div id="super-admin-qr-reader"></div>
    </div>

    <p v-if="browserWarning" class="super-admin-qr-browser-warning">
      {{ browserWarning }}
    </p>
  </div>
</template>

<script setup>
import { onBeforeUnmount, ref } from 'vue';

const emit = defineEmits(['scanned']);

const browserWarning = ref('');

let html5QrcodeScanner = null;
let isProcessing = false;

function extractEmployeeId(qrData) {
  let employeeId = qrData;

  if (qrData.includes('/scan/')) {
    employeeId = qrData.split('/scan/')[1];
  } else if (qrData.includes('employee_id=')) {
    employeeId = qrData.split('employee_id=')[1].split('&')[0];
  }

  return employeeId.trim().toUpperCase();
}

function resetScannerState() {
  isProcessing = false;
}

async function onScanSuccess(decodedText) {
  if (isProcessing) {
    return;
  }

  const employeeId = extractEmployeeId(decodedText);

  if (!employeeId) {
    browserWarning.value = 'Invalid QR code format. Please try again.';

    window.setTimeout(() => {
      browserWarning.value = '';
      resetScannerState();
    }, 1800);

    return;
  }

  isProcessing = true;
  browserWarning.value = '';

  emit('scanned', employeeId);

  window.setTimeout(() => {
    resetScannerState();
  }, 1200);
}

function onScanFailure() {}

async function stop() {
  if (!html5QrcodeScanner) {
    return;
  }

  try {
    if (html5QrcodeScanner.isScanning) {
      await html5QrcodeScanner.stop();
    }
  } catch {}

  try {
    await html5QrcodeScanner.clear();
  } catch {}

  html5QrcodeScanner = null;
}

async function start() {
  const Html5Qrcode = window.Html5Qrcode;

  if (!Html5Qrcode) {
    browserWarning.value = 'QR scanner is unavailable in this browser.';
    return;
  }

  if (html5QrcodeScanner?.isScanning) {
    return;
  }

  browserWarning.value = '';
  await stop();

  html5QrcodeScanner = new Html5Qrcode('super-admin-qr-reader');

  const scannerConfig = {
    fps: 10,
    qrbox: { width: 220, height: 220 },
    aspectRatio: 1,
  };

  try {
    await html5QrcodeScanner.start(
      { facingMode: 'environment' },
      scannerConfig,
      onScanSuccess,
      onScanFailure
    );
  } catch {
    try {
      await html5QrcodeScanner.start(
        { facingMode: 'user' },
        scannerConfig,
        onScanSuccess,
        onScanFailure
      );
    } catch {
      browserWarning.value = 'Unable to access the camera. Please check permissions.';
      html5QrcodeScanner = null;
      resetScannerState();
    }
  }
}

onBeforeUnmount(() => {
  stop().catch(() => {});
});

defineExpose({
  start,
  stop,
});
</script>

<style scoped>
.super-admin-qr-scanner-wrapper {
  width: 100%;
}

.super-admin-qr-reader-shell {
  width: 100%;
  height: 280px;
  min-height: 280px;
  max-height: 280px;
  overflow: hidden;
  border-radius: 12px;
  background: #1e293b;
  border: 2px solid #3b82f6;
}

#super-admin-qr-reader {
  width: 100%;
  height: 280px;
  min-height: 280px;
}

:deep(#super-admin-qr-reader) {
  border: none !important;
}

:deep(#super-admin-qr-reader > div:first-child),
:deep(#super-admin-qr-reader__dashboard) {
  display: none !important;
}

:deep(#super-admin-qr-reader__scan_region) {
  position: relative;
  display: flex;
  align-items: center;
  justify-content: center;
  min-height: 280px;
  height: 280px;
  overflow: hidden;
  border-radius: 12px;
}

:deep(#super-admin-qr-reader__scan_region video),
:deep(#super-admin-qr-reader video) {
  width: 100% !important;
  height: 280px !important;
  object-fit: cover;
  transform: scaleX(-1);
  transform-origin: center;
}

:deep(#super-admin-qr-reader__scan_region canvas),
:deep(#super-admin-qr-reader canvas) {
  display: none !important;
}

.super-admin-qr-browser-warning {
  margin: 0.85rem 0 0;
  color: #fca5a5;
  font-size: 0.9rem;
  text-align: center;
  background: #450a0a;
  padding: 0.75rem;
  border-radius: 8px;
  border: 1px solid #7f1d1d;
}

@media (max-width: 640px) {
  .super-admin-qr-reader-shell,
  #super-admin-qr-reader,
  :deep(#super-admin-qr-reader__scan_region) {
    height: 240px;
    min-height: 240px;
    max-height: 240px;
  }

  :deep(#super-admin-qr-reader__scan_region video),
  :deep(#super-admin-qr-reader video) {
    height: 240px !important;
  }
}
</style>
