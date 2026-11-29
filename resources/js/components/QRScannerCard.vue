<template>
  <div class="qr-scanner-wrapper">
    <div class="qr-reader-shell">
      <div id="qr-reader"></div>
    </div>

    <p v-if="browserWarning" class="qr-browser-warning">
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

function onScanSuccess(decodedText) {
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

  html5QrcodeScanner = new Html5Qrcode('qr-reader');

  const scannerConfig = {
    fps: 10,
    qrbox: { width: 285, height: 285 },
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
.qr-scanner-wrapper {
  width: 100%;
}

.qr-reader-shell {
  width: 100%;
  min-height: 390px;
  overflow: hidden;
  border-radius: 12px;
  background: #eeeeee;
}

#qr-reader {
  width: 100%;
  min-height: 390px;
}

:deep(#qr-reader) {
  border: none !important;
}

:deep(#qr-reader > div:first-child),
:deep(#qr-reader__dashboard) {
  display: none !important;
}

:deep(#qr-reader__scan_region) {
  position: relative;
  display: flex;
  align-items: center;
  justify-content: center;
  min-height: 390px;
  overflow: hidden;
  border-radius: 12px;
}

:deep(#qr-reader__scan_region video),
:deep(#qr-reader video) {
  width: 100% !important;
  height: 390px !important;
  object-fit: cover;
  transform: scaleX(-1);
  transform-origin: center;
}

:deep(#qr-reader__scan_region canvas),
:deep(#qr-reader canvas) {
  display: none !important;
}

.qr-browser-warning {
  margin: 0.85rem 0 0;
  color: #7a2230;
  font-size: 0.9rem;
  text-align: center;
}

@media (max-width: 640px) {
  .qr-reader-shell,
  #qr-reader,
  :deep(#qr-reader__scan_region) {
    min-height: 330px;
  }

  :deep(#qr-reader__scan_region video),
  :deep(#qr-reader video) {
    height: 330px !important;
  }
}
</style>
