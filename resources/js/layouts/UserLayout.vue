<template>


<body>

    <!-- User Login Form (Hidden by default) -->
    <div id="userLoginFormScreen" class="user-login-screen" style="display: none;">
        <div class="user-login-card">
            <h2>System Login</h2>
            <div style="text-align: center; margin-bottom: 15px;">
                <button id="backToScannerBtn" class="btn" style="padding: 8px 16px; background: #667eea; color: white; border: none; border-radius: 6px; cursor: pointer;">
                    ← Back to QR Scanner
                </button>
            </div>
            <form id="userLoginForm" method="POST" action="{{ route('login') }}">
                @csrf
                <input type="hidden" name="intended_role" value="user">
                <div class="form-group">
                    <label for="employee_id_login">Employee ID</label>
                    <input type="text" id="employee_id_login" name="employee_id" required placeholder="Enter Employee ID">
                </div>
                <div class="form-group">
                    <label for="password_login">Password (Last Name)</label>
                    <input type="password" id="password_login" name="password" required placeholder="Enter Password">
                </div>
                <div class="form-group" style="display:flex;align-items:center;gap:0.5rem;">
                    <input id="remember_me" type="checkbox" name="remember" style="width:auto;">
                    <label for="remember_me" style="margin:0;">Remember me</label>
                </div>
                <button type="submit" class="btn btn-primary">Login</button>
                <div id="userLoginMessage" class="status-message"></div>
            </form>
        </div>
    </div>
    </body>
</template>