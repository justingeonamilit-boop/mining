<template>
  <div class="user-login-screen" id="userLoginFormScreen">
    <div class="user-login-card">
      <h2>System Login</h2>

      <div v-if="showScannerButton" class="login-card-actions">
        <button type="button" class="btn btn-manual btn-manual-scanner" @click="$emit('back-to-scanner')">
          Back to QR Scanner
        </button>
      </div>

      <form @submit.prevent="$emit('submit')">
        <input type="hidden" name="intended_role" value="user" />

        <div class="form-group">
          <label for="employee_id_login">Employee ID</label>
          <input
            :value="form.employee_id"
            type="text"
            id="employee_id_login"
            required
            placeholder="Enter Employee ID"
            @input="$emit('update:employee-id', $event.target.value)"
          />
        </div>

        <div class="form-group">
          <label for="password_login">Password</label>
          <input
            :value="form.password"
            type="password"
            id="password_login"
            required
            placeholder="Enter Password"
            @input="$emit('update:password', $event.target.value)"
          />
        </div>

        <div class="remember-row">
          <input
            id="remember_me"
            class="remember-checkbox"
            type="checkbox"
            :checked="form.remember"
            @change="$emit('update:remember', $event.target.checked)"
          />
          <label for="remember_me">Remember me</label>
        </div>

        <button type="submit" class="btn btn-primary">Login</button>
        <div v-if="message" :class="['status-message', messageType]">{{ message }}</div>
      </form>
    </div>
  </div>
</template>

<script setup>
defineProps({
  form: {
    type: Object,
    required: true,
  },
  message: {
    type: String,
    default: '',
  },
  messageType: {
    type: String,
    default: 'info',
  },
  showScannerButton: {
    type: Boolean,
    default: true,
  },
});

defineEmits([
  'back-to-scanner',
  'submit',
  'update:employee-id',
  'update:password',
  'update:remember',
]);
</script>
