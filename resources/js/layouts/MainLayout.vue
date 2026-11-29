<template>

    <!-- Main App Container -->
    <div id="mainAppContainer" style="display:none;">
        <div class="container">
            <!-- Sidebar -->
            <aside class="sidebar">
                <div class="sidebar-header">
                    <div class="logo">Jul'z Gold Ore Mining</div>
                    <div class="company-info">Admin Panel</div>
                    <div class="auth-controls">
                        <span id="appUserName" class="sidebar-username" style="display: none;"></span>
                        <button id="appLogoutBtn" class="btn sidebar-logout" style="display: none;">Logout</button>
                    </div>
                </div>
                <!-- Live clock placed below the header -->
                <div id="sidebarClock" class="sidebar-clock" aria-live="polite">--:--:-- --</div>
                <nav class="sidebar-nav">
                    <button class="nav-btn active" data-section="workers">Workers</button>
                    <button class="nav-btn" data-section="status">Status</button>
                    <button class="nav-btn" data-section="reports"> eports</button>
                    <button class="nav-btn" data-section="payroll">Payroll</button>
                </nav>
            </aside>

            <main class="main-content">
                 <slot/>
            </main>
        </div>

        <footer class="footer">
            <p>&copy; {{ date('Y') }} Jul'z Gold Ore Mining. All rights reserved. | System Version 1.0</p>
        </footer>
    </div>
 

</template>
