<template>
  <main class="subscription-shell">
    <section class="subscription-panel">
      <div class="subscription-copy">
        <p class="eyebrow">Online subscription</p>
        <h1>Subscribe your company</h1>
        <p>Create a contractor workspace and receive admin login credentials instantly.</p>
      </div>

      <form v-if="!createdSubscription" class="subscription-form" @submit.prevent="submit">
        <label>
          Company name
          <input v-model="form.name" required placeholder="Company name" />
        </label>
        <label>
          Contact email
          <input v-model="form.contact_email" required type="email" placeholder="admin@example.com" />
        </label>
        <label>
          Subscription plan
          <select v-model="form.subscription_plan_id" required>
            <option value="">Select plan</option>
            <option v-for="plan in plans" :key="plan.id" :value="plan.id">
              {{ plan.name }} - {{ formatPeso(plan.price) }}/{{ plan.billing_interval }}
            </option>
          </select>
        </label>
        <label>
          Payment method
          <select v-model="form.payment_method" required>
            <option value="">Select payment method</option>
            <option value="online_banking">Online Banking</option>
            <option value="gcash">GCash</option>
            <option value="maya">Maya</option>
            <option value="paypal">PayPal</option>
            <option value="credit_card">Credit Card</option>
            <option value="bank_transfer">Bank Transfer</option>
          </select>
        </label>
        <button type="submit" :disabled="loading">{{ loading ? 'Processing...' : 'Subscribe online' }}</button>
        <p v-if="message" :class="['form-message', messageType]">{{ message }}</p>
      </form>

      <section v-else class="subscription-result">
        <p class="eyebrow">{{ createdSubscription.is_renewal ? 'Subscription renewed' : 'Subscription created' }}</p>
        <h2>{{ createdSubscription.organization.name }}</h2>
        <dl v-if="!createdSubscription.is_renewal">
          <div><dt>Admin ID</dt><dd>{{ createdSubscription.administrator.employee_id }}</dd></div>
          <div><dt>Password</dt><dd>{{ createdSubscription.administrator.password }}</dd></div>
          <div><dt>Payment Method</dt><dd>{{ formatPaymentMethod(form.payment_method) }}</dd></div>
          <div><dt>Payment Status</dt><dd>{{ createdSubscription.organization.payment_status }}</dd></div>
        </dl>
        <dl v-else>
          <div><dt>Subscription Status</dt><dd>{{ createdSubscription.organization.subscription_status }}</dd></div>
          <div><dt>Payment Method</dt><dd>{{ formatPaymentMethod(form.payment_method) }}</dd></div>
          <div><dt>Payment Status</dt><dd>{{ createdSubscription.organization.payment_status }}</dd></div>
          <div><dt>Renewal Date</dt><dd>{{ formatDate(createdSubscription.organization.subscription_renews_at) }}</dd></div>
        </dl>
        <div class="payment-instructions">
          <h3>Payment Instructions</h3>
          <div v-if="form.payment_method === 'online_banking'" class="payment-details">
            <p>Please transfer the payment to:</p>
            <p><strong>Bank:</strong> BDO</p>
            <p><strong>Account Name:</strong> NGMA Corporation</p>
            <p><strong>Account Number:</strong> 1234567890</p>
          </div>
          <div v-else-if="form.payment_method === 'gcash'" class="payment-details">
            <p>Please send payment to:</p>
            <p><strong>GCash Number:</strong> 09123456789</p>
            <p><strong>Account Name:</strong> NGMA Corporation</p>
          </div>
          <div v-else-if="form.payment_method === 'maya'" class="payment-details">
            <p>Please send payment to:</p>
            <p><strong>Maya Number:</strong> 09123456789</p>
            <p><strong>Account Name:</strong> NGMA Corporation</p>
          </div>
          <div v-else-if="form.payment_method === 'paypal'" class="payment-details">
            <p>Please send payment to:</p>
            <p><strong>PayPal Email:</strong> payments@ngma.com</p>
          </div>
          <div v-else-if="form.payment_method === 'credit_card'" class="payment-details">
            <p>Credit card payment will be processed. Please have your card ready.</p>
          </div>
          <div v-else-if="form.payment_method === 'bank_transfer'" class="payment-details">
            <p>Please transfer to:</p>
            <p><strong>Bank:</strong> BPI</p>
            <p><strong>Account Name:</strong> NGMA Corporation</p>
            <p><strong>Account Number:</strong> 0987654321</p>
          </div>
        </div>
        <div class="result-actions">
          <a :href="createdSubscription.organization.admin_url">Open admin login</a>
          <a :href="createdSubscription.organization.system_url">Open company system</a>
        </div>
      </section>
    </section>
  </main>
</template>

<script setup>
import { onMounted, ref } from 'vue';

const plans = ref([]);
const loading = ref(false);
const message = ref('');
const messageType = ref('info');
const createdSubscription = ref(null);
const form = ref({
  name: '',
  contact_email: '',
  subscription_plan_id: '',
  payment_method: '',
});

onMounted(async () => {
  document.title = 'Company Subscription';
  await loadPlans();
});

async function loadPlans() {
  try {
    const response = await fetch('/subscribe/plans', {
      headers: {
        Accept: 'application/json',
        'X-Requested-With': 'XMLHttpRequest',
      },
    });
    const payload = await response.json().catch(() => ({}));

    if (!response.ok) {
      throw new Error(payload.message || 'Unable to load subscription plans.');
    }

    plans.value = payload.plans || [];
    form.value.subscription_plan_id = plans.value[0]?.id || '';
  } catch (error) {
    message.value = error.message || 'Unable to load subscription plans.';
    messageType.value = 'error';
  }
}

async function refreshCsrfToken() {
  try {
    const response = await fetch('/sanctum/csrf-cookie', {
      credentials: 'same-origin',
    });
    const token = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content');
    return token || '';
  } catch (error) {
    console.error('Failed to refresh CSRF token:', error);
    return document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
  }
}

async function submit() {
  loading.value = true;
  message.value = '';

  try {
    const token = await refreshCsrfToken();
    const response = await fetch('/subscribe', {
      method: 'POST',
      credentials: 'same-origin',
      headers: {
        'Content-Type': 'application/json',
        Accept: 'application/json',
        'X-Requested-With': 'XMLHttpRequest',
        'X-CSRF-TOKEN': token,
      },
      body: JSON.stringify(form.value),
    });
    const payload = await response.json().catch(() => ({}));

    if (!response.ok) {
      throw new Error(payload.message || Object.values(payload.errors || {})?.[0]?.[0] || 'Subscription failed.');
    }

    createdSubscription.value = payload;
    message.value = payload.message || 'Subscription created.';
    messageType.value = 'success';
  } catch (error) {
    message.value = error.message || 'Subscription failed.';
    messageType.value = 'error';
  } finally {
    loading.value = false;
  }
}

function formatPeso(value) {
  return new Intl.NumberFormat('en-PH', {
    style: 'currency',
    currency: 'PHP',
  }).format(Number(value || 0));
}

function formatDate(date) {
  if (!date) return 'N/A';
  return new Date(date).toLocaleDateString('en-PH', {
    year: 'numeric',
    month: 'long',
    day: 'numeric',
  });
}

function formatPaymentMethod(method) {
  const methods = {
    online_banking: 'Online Banking',
    gcash: 'GCash',
    maya: 'Maya',
    paypal: 'PayPal',
    credit_card: 'Credit Card',
    bank_transfer: 'Bank Transfer',
  };
  return methods[method] || method;
}
</script>

<style scoped>
.subscription-shell { min-height: 100vh; display: grid; place-items: center; padding: 24px; background: #eef4f2; }
.subscription-panel { width: min(920px, 100%); display: grid; grid-template-columns: minmax(0, .85fr) minmax(320px, 1fr); gap: 28px; align-items: start; }
.subscription-copy { padding: 24px 0; }
.subscription-copy h1 { margin: 0; color: #142621; font-size: 38px; line-height: 1.1; }
.subscription-copy p { color: #536372; line-height: 1.6; }
.eyebrow { margin: 0 0 8px; color: #0d7563; font-size: 12px; font-weight: 800; text-transform: uppercase; }
.subscription-form,.subscription-result { display: grid; gap: 16px; padding: 24px; border: 1px solid #dce4e7; border-radius: 8px; background: #fff; }
label { display: grid; gap: 7px; color: #3d4b59; font-weight: 700; font-size: 13px; }
input,select { min-height: 42px; padding: 9px 11px; border: 1px solid #cbd5dc; border-radius: 5px; font: inherit; }
button,.result-actions a { min-height: 40px; display: inline-flex; align-items: center; justify-content: center; padding: 9px 14px; border: 1px solid #0d7563; border-radius: 5px; background: #0d7563; color: #fff; font-weight: 800; text-decoration: none; cursor: pointer; }
button:disabled { opacity: .65; cursor: wait; }
.form-message { margin: 0; padding: 10px 12px; border-radius: 5px; font-size: 13px; }
.form-message.success { background: #dff2eb; color: #08765e; }
.form-message.error { background: #fde4e4; color: #a33b3b; }
.subscription-result h2 { margin: 0; color: #142621; }
dl { display: grid; gap: 10px; margin: 0; }
dl div { display: flex; justify-content: space-between; gap: 16px; padding-bottom: 10px; border-bottom: 1px solid #e6ecee; }
dt { color: #536372; font-weight: 700; }
dd { margin: 0; color: #142621; font-weight: 800; }
.result-actions { display: flex; flex-wrap: wrap; gap: 10px; }
.payment-instructions { margin-top: 20px; padding: 16px; background: #f8fafc; border: 1px solid #dce4e7; border-radius: 6px; }
.payment-instructions h3 { margin: 0 0 12px; color: #142621; font-size: 1rem; }
.payment-details p { margin: 0 0 8px; color: #536372; }
.payment-details strong { color: #18222d; }
@media (max-width: 760px) { .subscription-panel { grid-template-columns: 1fr; } .subscription-copy h1 { font-size: 30px; } }
</style>
