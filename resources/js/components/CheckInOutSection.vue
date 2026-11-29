<template>
  <section class="section active">
    <h2>Employee CheckIn/Checkout</h2>

    <div class="form-container">
      <div class="form-group">
        <label for="employeeId">Employee ID:</label>
        <input v-model="employeeId" type="text" id="employeeId" placeholder="Enter Employee ID (e.g., EMP001)" maxlength="10" :readonly="!!currentUser?.employee_id" />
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
</template>

<script setup>
import { computed, onMounted, ref, toRef, watch } from 'vue';
import { calculateDuration, useAttendance } from '../composables/useAttendance';

const props = defineProps({
  currentUser: { type: Object, default: null },
  attendance: { type: Object, default: () => ({}) },
});

const emit = defineEmits(['updated']);

const { fetchWorker, syncButtonsFromServerStatus, csrfToken } = useAttendance(toRef(props, 'currentUser'));

const employeeId = ref('');
const fullName = ref('');
const department = ref('');
const location = ref('');
const statusMessage = ref('');
const statusType = ref('info');
const checkInDisabled = ref(false);
const checkOutDisabled = ref(true);

const departmentOptions = ref(['Mining Operations', 'Ore Processing', 'Equipment Maintenance', 'Safety and Compliance']);
const locationOptions = ref(['Pit A', 'Pit B', 'Pit C', 'Processing Plant', 'Main Office']);

const currentStatusEntry = computed(() => {
  const id = employeeId.value.trim().toUpperCase();

  if (!id || !props.attendance[id]) {
    return null;
  }

  return props.attendance[id];
});

function formatTime(dateValue) {
  if (!dateValue) {
    return '--';
  }

  return new Date(dateValue).toLocaleTimeString('en-US', {
    hour: '2-digit',
    minute: '2-digit',
    hour12: true,
    timeZone: 'Asia/Manila',
  });
}

function showStatus(message, type = 'info') {
  statusMessage.value = message;
  statusType.value = type;
}

watch(() => props.currentUser, (user) => {
  if (user?.employee_id) {
    employeeId.value = (user.employee_id || '').trim().toUpperCase();
    autoFill();
  }
}, { immediate: true });

watch(() => props.attendance, (attendanceMap) => {
  const id = employeeId.value.trim().toUpperCase();

  if (!id) {
    return;
  }

  const status = attendanceMap[id];

  if (status?.status === 'checked-in') {
    checkInDisabled.value = true;
    checkOutDisabled.value = false;
    return;
  }

  checkInDisabled.value = false;
  checkOutDisabled.value = true;
}, { deep: true });

async function autoFill() {
  const id = (props.currentUser?.employee_id || employeeId.value || '').trim().toUpperCase();

  if (!id) {
    return;
  }

  if (props.currentUser?.name) {
    fullName.value = props.currentUser.name;
  }

  const worker = await fetchWorker(id);

  if (!worker) {
    return;
  }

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
    emit('updated');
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
    emit('updated');
  } catch (error) {
    showStatus('Network error: failed to check out', 'error');
    checkOutDisabled.value = false;
  }
}

onMounted(async () => {
  if (props.currentUser?.employee_id) {
    await autoFill();
  }

  await syncButtonsFromServerStatus(employeeId.value || props.currentUser?.employee_id);
});
</script>
