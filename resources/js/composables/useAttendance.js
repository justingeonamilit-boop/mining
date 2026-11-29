import { computed, ref } from 'vue';

const csrfToken = () => document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';

export function useAttendance(currentUser) {
  const attendance = ref({});

  const fetchWorker = async (employeeId) => {
    const id = (employeeId || '').trim().toUpperCase();

    if (!id) {
      return null;
    }

    const res = await fetch(`/api/attendance/worker/${encodeURIComponent(id)}`, {
      method: 'GET',
      headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
      credentials: 'same-origin',
    });

    const payload = await res.json().catch(() => null);

    if (!res.ok || !payload?.success) {
      return null;
    }

    return payload.data;
  };

  const fetchAttendanceStatus = async (employeeId) => {
    const id = (employeeId || '').trim().toUpperCase();

    if (!id) {
      return null;
    }

    const res = await fetch(`/api/attendance/status/${encodeURIComponent(id)}`, {
      method: 'GET',
      headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
      credentials: 'same-origin',
    });

    const payload = await res.json().catch(() => null);

    if (!res.ok || !payload?.success) {
      return null;
    }

    return payload.data;
  };

  const loadAttendanceData = async () => {
    try {
      const res = await fetch('/api/attendance/today', {
        method: 'GET',
        headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
        credentials: 'same-origin',
      });

      const payload = await res.json().catch(() => null);

      if (!res.ok || !payload?.success || !Array.isArray(payload?.data)) {
        return;
      }

      const next = {};

      payload.data.forEach((row) => {
        const id = String(row.employee_id || '').trim().toUpperCase();

        if (!id) {
          return;
        }

        next[id] = {
          employeeId: id,
          name: row.name || '',
          department: row.department || '',
          location: row.location || '',
          status: row.status || 'checked-out',
          checkInTime: row.check_in_time ? new Date(row.check_in_time) : null,
          checkOutTime: row.check_out_time ? new Date(row.check_out_time) : null,
          complianceIssues: Array.isArray(row.compliance_issues) ? row.compliance_issues : [],
        };
      });

      attendance.value = next;
    } catch (error) {
      // ignore
    }
  };

  const syncButtonsFromServerStatus = async (employeeIdOverride) => {
    const id = String(employeeIdOverride || currentUser.value?.employee_id || '').trim().toUpperCase();

    if (!id) {
      return;
    }

    const status = await fetchAttendanceStatus(id);

    if (!status) {
      return;
    }

    attendance.value = {
      ...attendance.value,
      [id]: {
        ...attendance.value[id],
        employeeId: id,
        name: status.name || attendance.value[id]?.name || '',
        department: status.department || attendance.value[id]?.department || '',
        location: status.location || attendance.value[id]?.location || '',
        status: status.status || 'checked-out',
        checkInTime: status.check_in_time ? new Date(status.check_in_time) : null,
        checkOutTime: status.check_out_time ? new Date(status.check_out_time) : null,
        complianceIssues: Array.isArray(status.compliance_issues) ? status.compliance_issues : [],
      },
    };
  };

  const currentEmployee = computed(() => {
    const id = currentUser.value?.employee_id;

    if (!id) {
      return null;
    }

    return attendance.value[id] || null;
  });

  return {
    attendance,
    currentEmployee,
    fetchWorker,
    fetchAttendanceStatus,
    loadAttendanceData,
    syncButtonsFromServerStatus,
    csrfToken,
  };
}

export function calculateDuration(checkInTime, checkOutTime) {
  if (!checkInTime || !checkOutTime) {
    return '--';
  }

  const duration = Math.floor((new Date(checkOutTime) - new Date(checkInTime)) / (1000 * 60));
  const hours = Math.floor(duration / 60);
  const minutes = duration % 60;

  return `${hours}h ${minutes}m`;
}
