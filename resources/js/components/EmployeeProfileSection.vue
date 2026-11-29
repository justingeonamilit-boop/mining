<template>
  <section class="section active">
    <h2>My Employee Profile</h2>

    <div v-if="loading" class="status-message info">Loading profile...</div>
    <div v-else-if="error" class="status-message error">{{ error }}</div>

    <div v-else-if="profile" class="employee-profile">
      <div class="profile-hero">
        <div class="profile-avatar-container">
          <div v-if="profile.profile_picture" class="profile-avatar-image">
            <img :src="profile.profile_picture_url" :alt="profile.name" />
          </div>
          <div v-else class="profile-avatar">{{ initials }}</div>
        </div>
        <div class="profile-hero-copy">
          <p class="profile-hero-id">{{ profile.employee_id }}</p>
          <p class="profile-hero-name">{{ profile.name }}</p>
          <p class="profile-hero-meta">{{ profile.department }} - {{ profile.location }}</p>
          <span class="status-badge" :class="profile.status === 'active' ? 'active' : 'inactive'">
            {{ profile.status === 'active' ? 'Active' : 'Inactive' }}
          </span>
        </div>
      </div>

      <div class="profile-grid">
        <section class="profile-card">
          <h3>Employment Information</h3>
          <dl class="profile-list">
            <div><dt>Employee ID</dt><dd>{{ profile.profile?.employment?.employee_id || '-' }}</dd></div>
            <div><dt>Department</dt><dd>{{ profile.profile?.employment?.department || '-' }}</dd></div>
            <div><dt>Location</dt><dd>{{ profile.profile?.employment?.location || '-' }}</dd></div>
            <div><dt>Joined</dt><dd>{{ formatDateTime(profile.profile?.employment?.joined_at) }}</dd></div>
          </dl>
        </section>

        <section class="profile-card">
          <h3>Account Information</h3>
          <dl class="profile-list">
            <div><dt>Full Name</dt><dd>{{ profile.name || '-' }}</dd></div>
            <div><dt>Email</dt><dd>{{ profile.profile?.account?.email || '-' }}</dd></div>
            <div><dt>Role</dt><dd>{{ profile.profile?.account?.role || '-' }}</dd></div>
            <div><dt>Birthdate</dt><dd>{{ profile.profile?.account?.birthdate || '-' }}</dd></div>
            <div><dt>Email Verified</dt><dd>{{ formatDateTime(profile.profile?.account?.email_verified_at) }}</dd></div>
          </dl>
        </section>

        <section class="profile-card profile-card--wide">
          <h3>Payroll Snapshot</h3>
          <div class="profile-pay-grid">
            <div><span>Base Salary</span><strong>{{ formatPeso(profile.profile?.compensation?.base_salary || 0) }}</strong></div>
            <div><span>Deductions</span><strong>{{ formatPeso(profile.profile?.compensation?.deductions || 0) }}</strong></div>
            <div><span>Net Salary</span><strong>{{ formatPeso(profile.profile?.compensation?.net_salary || 0) }}</strong></div>
            <div><span>Last Updated</span><strong>{{ formatDateTime(profile.profile?.employment?.last_updated_at) }}</strong></div>
          </div>
        </section>
      </div>
    </div>
  </section>
</template>

<script setup>
import { computed } from 'vue';

const props = defineProps({
  profile: { type: Object, default: null },
  loading: { type: Boolean, default: false },
  error: { type: String, default: '' },
});

const initials = computed(() => {
  const name = String(props.profile?.name || '').trim();
  if (!name) return 'EP';

  return name
    .split(/\s+/)
    .slice(0, 2)
    .map((part) => part.charAt(0).toUpperCase())
    .join('');
});

function formatPeso(value) {
  const amount = Number(value || 0);

  return `P${amount.toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 })}`;
}

function formatDateTime(value) {
  if (!value) return '-';
  const date = new Date(value);
  if (Number.isNaN(date.getTime())) return '-';

  return date.toLocaleString('en-US', {
    month: 'short',
    day: 'numeric',
    year: 'numeric',
    hour: '2-digit',
    minute: '2-digit',
    hour12: true,
    timeZone: 'Asia/Manila',
  });
}
</script>

<style scoped>
.employee-profile { display: grid; gap: 1rem; }
.profile-hero { display: flex; gap: 1rem; align-items: center; padding: 1.25rem; border-radius: 1rem; background: linear-gradient(135deg, #fef3c7 0%, #fff7ed 100%); }
.profile-avatar-container { display: flex; align-items: center; justify-content: center; }
.profile-avatar-image { width: 120px; height: 120px; border-radius: 50%; overflow: hidden; border: 4px solid #e5e7eb; }
.profile-avatar-image img { width: 100%; height: 100%; object-fit: cover; }
.profile-avatar { display: grid; place-items: center; width: 4.5rem; height: 4.5rem; border-radius: 9999px; background: #b45309; color: #fff; font-size: 1.25rem; font-weight: 700; letter-spacing: 0.08em; }
.profile-hero-copy { display: grid; gap: 0.35rem; }
.profile-hero-id { margin: 0; color: #92400e; font-weight: 700; text-transform: uppercase; letter-spacing: 0.08em; }
.profile-hero-name { margin: 0; color: #101828; font-size: 1.5rem; font-weight: 700; }
.profile-hero-meta { margin: 0; color: #7c2d12; font-size: 0.95rem; }
.profile-grid { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 1rem; }
.profile-card { padding: 1.1rem; border: 1px solid #e4e7ec; border-radius: 1rem; background: #fff; }
.profile-card--wide { grid-column: 1 / -1; }
.profile-card h3 { margin: 0 0 0.9rem; color: #101828; }
.profile-list { display: grid; gap: 0.85rem; margin: 0; }
.profile-list div { display: flex; justify-content: space-between; gap: 1rem; padding-bottom: 0.75rem; border-bottom: 1px solid #f2f4f7; }
.profile-list div:last-child { padding-bottom: 0; border-bottom: none; }
.profile-list dt { color: #475467; font-weight: 500; }
.profile-list dd { margin: 0; color: #101828; text-align: right; font-weight: 600; }
.profile-pay-grid { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 0.85rem; }
.profile-pay-grid div { padding: 1rem; border-radius: 0.9rem; background: #f8fafc; border: 1px solid #e2e8f0; display: grid; gap: 0.35rem; }
.profile-pay-grid span { color: #475467; font-size: 0.9rem; }
.profile-pay-grid strong { color: #0f172a; font-size: 1rem; }
@media (max-width: 720px) {
  .profile-grid,
  .profile-pay-grid { grid-template-columns: 1fr; }
  .profile-list div { flex-direction: column; }
  .profile-list dd { text-align: left; }
}
</style>
