<template>
  <section class="section active">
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
              <tr v-if="expandedSessions[dtrLog.id]">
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
</template>

<script setup>
import { computed, onMounted, ref, watch } from 'vue';

const props = defineProps({
  attendance: { type: Object, default: () => ({}) },
  currentUser: { type: Object, default: null },
});

const dtrLogs = ref([]);
const dtrLoading = ref(false);
const dtrError = ref('');
const selectedDtrDate = ref('');
const expandedSessions = ref({});
const todayDate = new Intl.DateTimeFormat('en-CA', {
  year: 'numeric',
  month: '2-digit',
  day: '2-digit',
  timeZone: 'Asia/Manila',
}).format(new Date());

const attendanceRecords = computed(() => Object.values(props.attendance));
const totalEmployees = computed(() => attendanceRecords.value.length);
const currentlyOnDuty = computed(() => attendanceRecords.value.filter((attendanceRecord) => attendanceRecord?.status === 'checked-in').length);
const currentEmployeeId = computed(() => (props.currentUser?.employee_id || '').trim().toUpperCase());
const currentEmployeeLabel = computed(() => {
  if (!currentEmployeeId.value) {
    return 'Log in as an employee to view your recent DTR entries.';
  }

  return `${props.currentUser?.name || 'Employee'} (${currentEmployeeId.value})`;
});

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

function toggleSessions(logId) {
  expandedSessions.value[logId] = !expandedSessions.value[logId];
}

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

function formatDate(dateValue) {
  if (!dateValue) {
    return '--';
  }

  return new Date(dateValue).toLocaleDateString('en-US', {
    month: 'short',
    day: 'numeric',
    year: 'numeric',
    timeZone: 'Asia/Manila',
  });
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

  if (minutes === null) {
    return '--';
  }

  return `${Math.floor(minutes / 60)}h ${minutes % 60}m`;
}

onMounted(loadDtrLogs);

watch(currentEmployeeId, loadDtrLogs);
</script>

<style scoped>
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
