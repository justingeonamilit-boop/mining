<script setup lang="ts">
import AppLayout from '@/layouts/AppLayout.vue';
import UserLayout from '@/layouts/UserLayout.vue';

</script>
<template>
<UserLayout>
<body>
    <!-- Global clock visible before login (PH time) -->
    <div id="globalClock" class="sidebar-clock" aria-live="polite" style="position:fixed;right:16px;top:16px;z-index:10001;display:none;">--:--:-- --</div>

    <!-- Main App Container -->
    <div id="mainAppContainer" style="display:none;">
        <div class="container">
            <!-- Sidebar -->
            <aside class="sidebar">
                <div class="sidebar-header">
                    <div class="logo">Jul'z Gold Ore Mining</div>
                    <div class="company-info">Compliance & Attendance Tracking System</div>
                    <div class="auth-controls">
                        <span id="appUserName" class="sidebar-username" style="display: none;"></span>
                        <button id="appLogoutBtn" class="btn sidebar-logout" style="display: none;">Logout</button>
                    </div>
                </div>
                <!-- Live clock placed below the header -->
                <div id="sidebarClock" class="sidebar-clock" aria-live="polite">--:--:-- --</div>
                <nav class="sidebar-nav">
                    <button class="nav-btn active" data-section="login">CheckIn/Checkout</button>
                    <button class="nav-btn" data-section="dashboard">Dashboard</button>
                    <button class="nav-btn" data-section="compliance">Compliance</button>
                </nav>
                
                
               
            </aside>

            <main class="main-content">
                @yield('content')
            </main>
        </div>

        <footer class="footer">
            <p>&copy; {{ date('Y') }} Jul'z Gold Ore Mining. All rights reserved. | System Version 1.0</p>
        </footer>
    </div>

    <!-- Debug console (appears when runtime errors occur) -->
    <div id="debugConsole" style="position:fixed;right:10px;bottom:10px;max-width:420px;max-height:240px;overflow:auto;background:#111;color:#fff;padding:10px;border-radius:6px;display:none;z-index:9999;font-size:12px;line-height:1.2;box-shadow:0 6px 18px rgba(0,0,0,0.4)"></div>

 
</body>
</UserLayout>
</template>
