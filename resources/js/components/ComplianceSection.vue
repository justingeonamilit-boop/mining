<template>
  <section class="section active">
    <h2>Compliance & Issues</h2>

    <div class="filter-group">
      <input v-model="searchEmployee" type="text" placeholder="Search by Employee ID or Name" />
      <select v-model="filterStatus">
        <option value="">All Issues</option>
        <option value="Critical">Critical</option>
        <option value="Warning">Warning</option>
        <option value="Info">Info</option>
        <option value="Resolved">Resolved</option>
      </select>
    </div>

    <div class="issues-container">
      <table>
        <thead>
          <tr>
            <th>Employee ID</th>
            <th>Employee Name</th>
            <th>Issue Type</th>
            <th>Description</th>
            <th>Status</th>
            <th>Date</th>
            <th>Actions</th>
          </tr>
        </thead>
        <tbody>
          <tr v-if="filteredIssues.length === 0">
            <td colspan="7" style="text-align:center;color:#666;">No issues to display</td>
          </tr>
          <tr v-for="issue in filteredIssues" :key="issue.id">
            <td>{{ issue.employee_id }}</td>
            <td>{{ issue.employee_name }}</td>
            <td>{{ issue.type }}</td>
            <td>{{ issue.description }}</td>
            <td>{{ issue.status }}</td>
            <td>{{ issue.date }}</td>
            <td>--</td>
          </tr>
        </tbody>
      </table>
    </div>

    <div class="issue-categories">
      <h3>Common Compliance Issues</h3>
      <div class="categories-grid">
        <div class="category-card"><strong>&#9888;&#65039; Late Arrival</strong><p>Logged in after shift start time</p></div>
        <div class="category-card"><strong>&#10060; Unclocked Exit</strong><p>Left without logging out properly</p></div>
        <div class="category-card"><strong>&#128274; Unauthorized Access</strong><p>Access to restricted areas</p></div>
        <div class="category-card"><strong>&#9201;&#65039; Extended Breaks</strong><p>Break duration exceeds policy</p></div>
        <div class="category-card"><strong>&#128683; No-Show</strong><p>Scheduled but did not arrive</p></div>
        <div class="category-card"><strong>&#128260; System Errors</strong><p>Login/Logout system failures</p></div>
      </div>
    </div>
  </section>
</template>

<script setup>
import { computed, ref } from 'vue';

const props = defineProps({
  attendance: { type: Object, default: () => ({}) },
  currentUser: { type: Object, default: null },
});

const searchEmployee = ref('');
const filterStatus = ref('');
const issues = computed(() => {
  const currentEmployeeId = String(props.currentUser?.employee_id || '').trim().toUpperCase();
  const attendanceRows = Object.values(props.attendance || {}).filter((row) => {
    if (!currentEmployeeId) {
      return true;
    }

    return String(row?.employeeId || '').trim().toUpperCase() === currentEmployeeId;
  });
  const generatedIssues = [];
  const now = new Date();

  attendanceRows.forEach((row) => {
    if (Array.isArray(row?.complianceIssues) && row.complianceIssues.length > 0) {
      generatedIssues.push(...row.complianceIssues);
      return;
    }

    if (!row?.employeeId || !row?.checkInTime) {
      return;
    }

    const checkIn = new Date(row.checkInTime);
    if (Number.isNaN(checkIn.getTime())) {
      return;
    }

    const workDate = new Date(checkIn);
    const morningStart = new Date(workDate);
    morningStart.setHours(7, 0, 0, 0);
    const morningEnd = new Date(workDate);
    morningEnd.setHours(11, 0, 0, 0);

    const afternoonStart = new Date(workDate);
    afternoonStart.setHours(13, 0, 0, 0);
    const afternoonEnd = new Date(workDate);
    afternoonEnd.setHours(17, 0, 0, 0);

    let shiftLabel = '';
    let lateMinutes = 0;
    let shiftEnd = null;

    if (checkIn >= morningStart && checkIn <= morningEnd) {
      shiftLabel = 'Morning';
      lateMinutes = Math.max(0, Math.floor((checkIn.getTime() - morningStart.getTime()) / 60000));
      shiftEnd = morningEnd;
    } else if (checkIn >= afternoonStart && checkIn <= afternoonEnd) {
      shiftLabel = 'Afternoon';
      lateMinutes = Math.max(0, Math.floor((checkIn.getTime() - afternoonStart.getTime()) / 60000));
      shiftEnd = afternoonEnd;
    } else {
      // Outside allowed windows: flag as unauthorized access attempt/time.
      generatedIssues.push({
        id: `${row.employeeId}-${checkIn.toISOString()}-unauthorized-access`,
        employee_id: row.employeeId,
        employee_name: row.name || '-',
        type: 'Unauthorized Access',
        description: `Check-in recorded outside working hours at ${checkIn.toLocaleTimeString('en-US', { hour: '2-digit', minute: '2-digit', hour12: true })}. Allowed windows: 7:00 AM-11:00 AM, 1:00 PM-5:00 PM.`,
        status: 'Critical',
        date: checkIn.toLocaleDateString('en-US', {
          year: 'numeric',
          month: 'short',
          day: 'numeric',
        }),
      });
      return;
    }

    if (lateMinutes > 0) {
      const severity = lateMinutes >= 60 ? 'Critical' : 'Warning';

      generatedIssues.push({
        id: `${row.employeeId}-${checkIn.toISOString()}-late`,
        employee_id: row.employeeId,
        employee_name: row.name || '-',
        type: 'Late Arrival',
        description: `${shiftLabel} shift: arrived ${lateMinutes} minute${lateMinutes === 1 ? '' : 's'} late (Work starts at ${shiftLabel === 'Morning' ? '7:00 AM' : '1:00 PM'})`,
        status: severity,
        date: checkIn.toLocaleDateString('en-US', {
          year: 'numeric',
          month: 'short',
          day: 'numeric',
        }),
      });
    }

    const checkOut = row?.checkOutTime ? new Date(row.checkOutTime) : null;

    if (checkOut && Number.isNaN(checkOut.getTime())) {
      generatedIssues.push({
        id: `${row.employeeId}-${checkIn.toISOString()}-system-error`,
        employee_id: row.employeeId,
        employee_name: row.name || '-',
        type: 'System Errors',
        description: 'Invalid check-out timestamp detected in attendance record.',
        status: 'Warning',
        date: checkIn.toLocaleDateString('en-US', {
          year: 'numeric',
          month: 'short',
          day: 'numeric',
        }),
      });
      return;
    }

    if (checkOut && checkOut < checkIn) {
      generatedIssues.push({
        id: `${row.employeeId}-${checkIn.toISOString()}-time-sequence-error`,
        employee_id: row.employeeId,
        employee_name: row.name || '-',
        type: 'System Errors',
        description: 'Check-out time occurs earlier than check-in time.',
        status: 'Critical',
        date: checkIn.toLocaleDateString('en-US', {
          year: 'numeric',
          month: 'short',
          day: 'numeric',
        }),
      });
      return;
    }

    if (!checkOut) {
      // Past shift end but still no checkout -> unclocked exit.
      if (shiftEnd && now > shiftEnd) {
        generatedIssues.push({
          id: `${row.employeeId}-${checkIn.toISOString()}-unclocked-exit`,
          employee_id: row.employeeId,
          employee_name: row.name || '-',
          type: 'Unclocked Exit',
          description: `${shiftLabel} shift appears incomplete. No check-out logged before shift end.`,
          status: 'Warning',
          date: checkIn.toLocaleDateString('en-US', {
            year: 'numeric',
            month: 'short',
            day: 'numeric',
          }),
        });
      }
      return;
    }

    // Use session duration as an indicator for extended break/compliance anomaly.
    const sessionMinutes = Math.floor((checkOut.getTime() - checkIn.getTime()) / 60000);
    if (sessionMinutes > 300) {
      generatedIssues.push({
        id: `${row.employeeId}-${checkIn.toISOString()}-extended-break`,
        employee_id: row.employeeId,
        employee_name: row.name || '-',
        type: 'Extended Breaks',
        description: `Session length ${sessionMinutes} minutes exceeded expected shift duration.`,
        status: 'Info',
        date: checkIn.toLocaleDateString('en-US', {
          year: 'numeric',
          month: 'short',
          day: 'numeric',
        }),
      });
    }
  });

  return generatedIssues;
});

const filteredIssues = computed(() => {
  let filtered = [...issues.value];
  const query = (searchEmployee.value || '').toLowerCase();

  if (query) {
    filtered = filtered.filter((issue) => {
      return (issue.employee_id || '').toLowerCase().includes(query) || (issue.employee_name || '').toLowerCase().includes(query);
    });
  }

  if (filterStatus.value) {
    filtered = filtered.filter((issue) => issue.status === filterStatus.value);
  }

  return filtered;
});
</script>
