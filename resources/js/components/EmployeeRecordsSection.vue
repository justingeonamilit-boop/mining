<template>
  <section class="section active">
    <h2>My DTR & Payslips</h2>

    <section class="profile-card">
      <div class="records-header">
        <div>
          <h3>Daily Time Record</h3>
          <p>Attendance times are shown in Asia/Manila time.</p>
        </div>
        <button type="button" class="dtr-refresh-btn" :disabled="dtrLoading || dtrLogs.length === 0" @click="printDtr">
          Print / Save DTR PDF
        </button>
      </div>
      <div v-if="dtrError" class="status-message error">{{ dtrError }}</div>
      <div v-else-if="dtrLoading" class="status-message info">Loading DTR...</div>
      <div v-else class="records-table-wrap">
        <table class="records-table">
          <thead>
            <tr><th>Date</th><th>AM In</th><th>AM Out</th><th>PM In</th><th>PM Out</th><th>Worked</th><th>Status</th></tr>
          </thead>
          <tbody>
            <tr v-for="log in dtrLogs" :key="log.id">
              <td>{{ formatDate(log.date) }}</td>
              <td>{{ formatTime(log.am_checked_in_at) }}</td>
              <td>{{ formatTime(log.am_checked_out_at) }}</td>
              <td>{{ formatTime(log.pm_checked_in_at) }}</td>
              <td>{{ formatTime(log.pm_checked_out_at) }}</td>
              <td>{{ formatDuration(log.duration_minutes) }}</td>
              <td>{{ log.status === 'checked-in' ? 'On duty' : 'Completed' }}</td>
            </tr>
            <tr v-if="dtrLogs.length === 0"><td colspan="7" class="records-empty">No attendance records found.</td></tr>
          </tbody>
        </table>
      </div>
    </section>

    <section class="profile-card">
      <div class="records-header">
        <div>
          <h3>Individual Payslips</h3>
          <p>Only approved payroll runs are shown.</p>
        </div>
        <button type="button" class="dtr-refresh-btn" :disabled="dtrLoading || payslipLoading" @click="loadRecords">
          Refresh
        </button>
      </div>
      <div v-if="payslipError" class="status-message error">{{ payslipError }}</div>
      <div v-else-if="payslipLoading" class="status-message info">Loading payslips...</div>
      <div v-else class="records-table-wrap">
        <table class="records-table">
          <thead>
            <tr><th>Period</th><th>Worked</th><th>Overtime</th><th>Base pay</th><th>Deductions</th><th>Net pay</th><th></th></tr>
          </thead>
          <tbody>
            <tr v-for="payslip in payslips" :key="payslip.id">
              <td>{{ formatPayrollPeriod(payslip.run) }}</td>
              <td>{{ formatDuration(payslip.worked_minutes) }}</td>
              <td>{{ formatDuration(payslip.overtime_minutes) }} · {{ formatPeso(payslip.overtime_pay) }}</td>
              <td>{{ formatPeso(payslip.base_pay) }}</td>
              <td>{{ formatPeso(totalDeductions(payslip)) }}</td>
              <td><strong>{{ formatPeso(payslip.net_pay) }}</strong></td>
              <td><button type="button" class="dtr-refresh-btn" @click="printPayslip(payslip)">Print / Save PDF</button></td>
            </tr>
            <tr v-if="payslips.length === 0"><td colspan="7" class="records-empty">No approved payslips yet.</td></tr>
          </tbody>
        </table>
      </div>
    </section>
  </section>
</template>

<script setup>
import { ref, watch } from 'vue';

const props = defineProps({
  employeeId: { type: String, default: '' },
  employeeName: { type: String, default: '' },
});

const dtrLogs = ref([]);
const payslips = ref([]);
const dtrLoading = ref(false);
const payslipLoading = ref(false);
const dtrError = ref('');
const payslipError = ref('');

watch(() => props.employeeId, (employeeId) => {
  if (employeeId) {
    loadRecords();
    return;
  }

  dtrLogs.value = [];
  payslips.value = [];
  dtrError.value = '';
  payslipError.value = '';
}, { immediate: true });

async function loadRecords() {
  await Promise.all([loadDtr(), loadPayslips()]);
}

async function loadDtr() {
  if (!props.employeeId) {
    dtrLogs.value = [];
    return;
  }

  dtrLoading.value = true;
  dtrError.value = '';
  try {
    const response = await fetch(`/api/attendance/logs/${encodeURIComponent(props.employeeId)}`, {
      headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
      credentials: 'same-origin',
    });
    const payload = await response.json().catch(() => ({}));
    if (!response.ok || !payload?.success || !Array.isArray(payload?.data)) {
      throw new Error(payload?.message || 'Failed to load DTR.');
    }
    dtrLogs.value = payload.data;
  } catch (error) {
    dtrError.value = error.message || 'Failed to load DTR.';
  } finally {
    dtrLoading.value = false;
  }
}

async function loadPayslips() {
  payslipLoading.value = true;
  payslipError.value = '';
  try {
    const response = await fetch('/api/payroll/mine', {
      headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
      credentials: 'same-origin',
    });
    const payload = await response.json().catch(() => ({}));
    if (!response.ok || !payload?.success || !Array.isArray(payload?.data)) {
      throw new Error(payload?.message || 'Failed to load payslips.');
    }
    payslips.value = payload.data;
  } catch (error) {
    payslipError.value = error.message || 'Failed to load payslips.';
  } finally {
    payslipLoading.value = false;
  }
}

function formatPeso(value) {
  return new Intl.NumberFormat('en-PH', { style: 'currency', currency: 'PHP' }).format(Number(value) || 0);
}

function formatDuration(value) {
  const minutes = Math.max(0, Number(value) || 0);
  return `${Math.floor(minutes / 60)}h ${minutes % 60}m`;
}

function formatDate(value) {
  if (!value) return '--';
  const [year, month, day] = String(value).slice(0, 10).split('-').map(Number);
  if (!year || !month || !day) return '--';
  return new Date(year, month - 1, day).toLocaleDateString('en-PH', { month: 'short', day: 'numeric', year: 'numeric' });
}

function formatTime(value) {
  if (!value) return '--';
  return new Date(value).toLocaleTimeString('en-PH', {
    hour: '2-digit',
    minute: '2-digit',
    hour12: true,
    timeZone: 'Asia/Manila',
  });
}

function formatPayrollPeriod(run) {
  if (!run) return '--';
  return `${formatDate(run.period_start)} – ${formatDate(run.period_end)}`;
}

function totalDeductions(payslip) {
  return Number(payslip.absence_deduction) + Number(payslip.late_deduction) + Number(payslip.other_deductions);
}

function escapeHtml(value) {
  return String(value ?? '').replace(/[&<>"']/g, (character) => ({
    '&': '&amp;',
    '<': '&lt;',
    '>': '&gt;',
    '"': '&quot;',
    "'": '&#39;',
  })[character]);
}

function openPrintableDocument(title, content) {
  const popup = window.open('', '_blank');
  if (!popup) {
    window.alert('Allow pop-ups to print or save this document as PDF.');
    return;
  }
  popup.document.write(`<!doctype html><html><head><title>${escapeHtml(title)}</title><style>body{font:14px Arial,sans-serif;margin:32px;color:#111}h1,p{text-align:center}table{width:100%;border-collapse:collapse;margin-top:24px}th,td{border:1px solid #444;padding:8px;text-align:left}th{background:#eee}@media print{body{margin:12mm}}</style></head><body>${content}</body></html>`);
  popup.document.close();
  popup.focus();
  window.setTimeout(() => popup.print(), 250);
}

function printDtr() {
  const rows = dtrLogs.value.map((log) => `
    <tr>
      <td>${escapeHtml(formatDate(log.date))}</td>
      <td>${escapeHtml(formatTime(log.am_checked_in_at))}</td>
      <td>${escapeHtml(formatTime(log.am_checked_out_at))}</td>
      <td>${escapeHtml(formatTime(log.pm_checked_in_at))}</td>
      <td>${escapeHtml(formatTime(log.pm_checked_out_at))}</td>
      <td>${escapeHtml(formatDuration(log.duration_minutes))}</td>
    </tr>`).join('');
  openPrintableDocument('Daily Time Record', `<h1>Daily Time Record</h1><p>${escapeHtml(props.employeeName)} (${escapeHtml(props.employeeId)}) · Asia/Manila time</p><table><thead><tr><th>Date</th><th>AM In</th><th>AM Out</th><th>PM In</th><th>PM Out</th><th>Worked</th></tr></thead><tbody>${rows}</tbody></table>`);
}

function printPayslip(payslip) {
  openPrintableDocument('Individual Payslip', `<h1>Individual Payslip</h1><p>${escapeHtml(props.employeeName)} (${escapeHtml(props.employeeId)})</p><p>${escapeHtml(formatPayrollPeriod(payslip.run))}</p><table><tbody><tr><th>Base pay</th><td>${escapeHtml(formatPeso(payslip.base_pay))}</td></tr><tr><th>Overtime pay</th><td>${escapeHtml(formatPeso(payslip.overtime_pay))}</td></tr><tr><th>Absence deduction</th><td>${escapeHtml(formatPeso(payslip.absence_deduction))}</td></tr><tr><th>Late deduction</th><td>${escapeHtml(formatPeso(payslip.late_deduction))}</td></tr><tr><th>Other deductions</th><td>${escapeHtml(formatPeso(payslip.other_deductions))}</td></tr><tr><th>Total deductions</th><td>${escapeHtml(formatPeso(totalDeductions(payslip)))}</td></tr><tr><th>Net pay</th><td><strong>${escapeHtml(formatPeso(payslip.net_pay))}</strong></td></tr></tbody></table><p>Worked: ${escapeHtml(formatDuration(payslip.worked_minutes))} · Overtime: ${escapeHtml(formatDuration(payslip.overtime_minutes))}</p>`);
}
</script>

<style scoped>
.profile-card {
  margin-bottom: 1.5rem;
}

.records-header {
  align-items: center;
  display: flex;
  gap: 1rem;
  justify-content: space-between;
  margin-bottom: 1rem;
}

.records-header h3,
.records-header p {
  margin: 0;
}

.records-header p {
  color: #64748b;
  margin-top: 0.25rem;
}

.records-table-wrap {
  overflow-x: auto;
}

.records-table {
  border-collapse: collapse;
  min-width: 760px;
  width: 100%;
}

.records-table th,
.records-table td {
  border-bottom: 1px solid #e2e8f0;
  padding: 0.75rem;
  text-align: left;
  white-space: nowrap;
}

.records-empty {
  color: #64748b;
  text-align: center !important;
}
</style>
