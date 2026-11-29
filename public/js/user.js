document.addEventListener('DOMContentLoaded', () => {
    // --- DOM Elements ---
    const userLoginScreen = document.getElementById('userLoginScreen');
    const userLoginForm = document.getElementById('userLoginForm');
    const mainAppContainer = document.getElementById('mainAppContainer');
    const globalClock = document.getElementById('globalClock');
    const sidebarClock = document.getElementById('sidebarClock');
    const appUserName = document.getElementById('appUserName');
    const appLogoutBtn = document.getElementById('appLogoutBtn');
    const debugConsole = document.getElementById('debugConsole');


    // --- Check-In / Check-Out Elements ---
    const loginBtn = document.getElementById('loginBtn');
    const logoutBtn = document.getElementById('logoutBtn');
    const employeeIdInput = document.getElementById('employeeId');
    const fullNameInput = document.getElementById('fullName');
    const departmentSelect = document.getElementById('department');
    const locationSelect = document.getElementById('location');
    const statusMessage = document.getElementById('statusMessage');
    const currentStatus = document.getElementById('currentStatus');

    const fetchWorker = async (employeeId) => {
        const id = (employeeId || '').trim().toUpperCase();
        if (!id) return null;

        const response = await fetch(`/api/attendance/worker/${encodeURIComponent(id)}`, {
            method: 'GET',
            headers: {
                'Accept': 'application/json',
                'X-Requested-With': 'XMLHttpRequest'
            },
            credentials: 'same-origin'
        });

        const payload = await response.json().catch(() => null);
        if (!response.ok || !payload?.success) {
            return null;
        }
        return payload.data;
    };

    const fetchAttendanceStatus = async (employeeId) => {
        const id = (employeeId || '').trim().toUpperCase();
        if (!id) return null;

        const response = await fetch(`/api/attendance/status/${encodeURIComponent(id)}`, {
            method: 'GET',
            headers: {
                'Accept': 'application/json',
                'X-Requested-With': 'XMLHttpRequest'
            },
            credentials: 'same-origin'
        });

        const payload = await response.json().catch(() => null);
        if (!response.ok || !payload?.success) {
            return null;
        }

        return payload.data;
    };

    // --- Attendance Tracking ---
    let attendance = {};
    let currentUser = null;

    const autoFillEmployeeFormForUser = async () => {
        const employeeId = String(currentUser?.employee_id || '').trim().toUpperCase();
        if (!employeeId) {
            return;
        }

        if (employeeIdInput) {
            employeeIdInput.value = employeeId;
            employeeIdInput.readOnly = true;
        }

        // Always fill what we can from the session immediately
        if (fullNameInput && currentUser?.name) {
            fullNameInput.value = currentUser.name;
        }

        const worker = await fetchWorker(employeeId);
        if (!worker) {
            showStatus(`Unable to load employee details for ${employeeId}`, 'error');
            return;
        }

        if (fullNameInput) fullNameInput.value = worker.name || '';

        if (departmentSelect) {
            const dept = worker.department || '';
            if (dept && !Array.from(departmentSelect.options).some(o => o.value === dept)) {
                const opt = document.createElement('option');
                opt.value = dept;
                opt.textContent = dept;
                departmentSelect.appendChild(opt);
            }
            departmentSelect.value = dept;
            departmentSelect.dispatchEvent(new Event('change'));
        }

        if (locationSelect) {
            const loc = worker.location || '';
            if (loc && !Array.from(locationSelect.options).some(o => o.value === loc)) {
                const opt = document.createElement('option');
                opt.value = loc;
                opt.textContent = loc;
                locationSelect.appendChild(opt);
            }
            locationSelect.value = loc;
            locationSelect.dispatchEvent(new Event('change'));
        }
    };

    const syncButtonsFromServerStatus = async (employeeIdOverride) => {
        const employeeId = String(employeeIdOverride || currentUser?.employee_id || '').trim().toUpperCase();
        if (!employeeId) return;

        const status = await fetchAttendanceStatus(employeeId);
        if (!status) {
            if (loginBtn) loginBtn.disabled = false;
            if (logoutBtn) logoutBtn.disabled = true;
            updateCurrentStatus(null);
            return;
        }

        const checkInTime = status.check_in_time ? new Date(status.check_in_time) : null;
        const checkOutTime = status.check_out_time ? new Date(status.check_out_time) : null;

        attendance[employeeId] = {
            employeeId,
            name: status.name || attendance[employeeId]?.name || '',
            department: status.department || attendance[employeeId]?.department || '',
            location: status.location || attendance[employeeId]?.location || '',
            status: status.status || 'checked-out',
            checkInTime,
            checkOutTime,
        };

        if (attendance[employeeId].status === 'checked-in') {
            if (loginBtn) loginBtn.disabled = true;
            if (logoutBtn) logoutBtn.disabled = false;
            updateCurrentStatus(employeeId);
        } else {
            if (loginBtn) loginBtn.disabled = false;
            if (logoutBtn) logoutBtn.disabled = true;
            updateCurrentStatus(null);
        }
    };

    // --- Clock Functions ---
    const updateClock = () => {
        const now = new Date();
        const options = {
            hour: '2-digit',
            minute: '2-digit',
            second: '2-digit',
            hour12: true,
            timeZone: 'Asia/Manila'
        };
        const timeString = now.toLocaleTimeString('en-US', options);

        if (globalClock) globalClock.textContent = timeString;
        if (sidebarClock) sidebarClock.textContent = timeString;
    };

    // Update clock every second
    setInterval(updateClock, 1000);
    updateClock();

    // --- Utility Functions ---
    const showStatus = (message, type = 'info') => {
        if (statusMessage) {
            statusMessage.textContent = message;
            statusMessage.className = `status-message ${type}`;
            statusMessage.style.display = 'block';

            // Auto-hide after 5 seconds (except errors)
            if (type !== 'error') {
                setTimeout(() => {
                    statusMessage.style.display = 'none';
                }, 5000);
            }
        }
    };

    const appendDebug = (message) => {
        if (!debugConsole) return;
        debugConsole.style.display = 'block';
        const line = document.createElement('div');
        line.textContent = message;
        debugConsole.appendChild(line);
    };

    window.addEventListener('error', (event) => {
        appendDebug(`JS Error: ${event.message}`);
    });

    window.addEventListener('unhandledrejection', (event) => {
        appendDebug(`Promise Rejection: ${String(event.reason)}`);
    });

    const clearForm = () => {
        employeeIdInput.value = '';
        fullNameInput.value = '';
        departmentSelect.value = '';
        locationSelect.value = '';
        loginBtn.disabled = false;
        logoutBtn.disabled = true;
    };

    const updateCurrentStatus = (employeeId) => {
        const currentStatusDiv = document.getElementById('currentStatus');
        if (!currentStatusDiv) return;

        if (!employeeId || !attendance[employeeId]) {
            currentStatusDiv.innerHTML = '<p>Not logged in</p>';
            return;
        }

        const att = attendance[employeeId];
        const status = att.status === 'checked-in' ? 'checked-in' : 'checked-out';

        currentStatusDiv.innerHTML = `
            <p><strong>${att.name}</strong></p>
            <p>Status: <span class="status-${status}">${status.replace('-', ' ').toUpperCase()}</span></p>
            <p>Check-in: ${att.checkInTime.toLocaleTimeString()}</p>
            ${att.checkOutTime ? `<p>Check-out: ${att.checkOutTime.toLocaleTimeString()}</p>` : ''}
            ${att.checkOutTime ? `<p>Duration: ${calculateDuration(att.checkInTime, att.checkOutTime)}</p>` : ''}
        `;
    };

    const calculateDuration = (checkInTime, checkOutTime) => {
        const duration = Math.floor((checkOutTime - checkInTime) / (1000 * 60)); // minutes
        const hours = Math.floor(duration / 60);
        const minutes = duration % 60;
        return `${hours}h ${minutes}m`;
    };

    // --- Section Navigation ---
    const showSection = (sectionId) => {
        // Hide all sections
        document.querySelectorAll('.section').forEach(section => {
            section.classList.remove('active');
            section.style.display = 'none';
        });

        // Show selected section
        const targetSection = document.getElementById(sectionId);
        if (targetSection) {
            targetSection.classList.add('active');
            targetSection.style.display = 'block';
        }
    };

    // Navigation button handlers
    const setupNavigationHandlers = () => {
        document.querySelectorAll('.nav-btn').forEach(btn => {
            btn.addEventListener('click', () => {
                // Remove active class from all buttons
                document.querySelectorAll('.nav-btn').forEach(b => b.classList.remove('active'));
                // Add active class to clicked button
                btn.classList.add('active');

                const sectionId = btn.getAttribute('data-section');
                showSection(sectionId);
            });
        });
    };

    // Set up initial navigation handlers
    setupNavigationHandlers();

    // --- Logout Handler ---
    if (appLogoutBtn) {
        appLogoutBtn.addEventListener('click', async () => {
            try {
                await fetch('/logout', {
                    method: 'POST',
                    headers: {
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '',
                        'X-Requested-With': 'XMLHttpRequest'
                    },
                    credentials: 'same-origin'
                });
            } finally {
                window.location.href = '/user/dashboard';
            }
        });
    }

    // --- Check-In Handler ---
    if (loginBtn) {
        loginBtn.addEventListener('click', async () => {
            const id = employeeIdInput.value.trim().toUpperCase();

            if (!id) {
                showStatus('Please enter Employee ID', 'error');
                return;
            }

            const worker = await fetchWorker(id);
            if (!worker) {
                showStatus(`Employee ${id} not found`, 'error');
                loginBtn.disabled = false;
                return;
            }

            loginBtn.disabled = true;
            try {
                const response = await fetch('/api/attendance/checkin', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '',
                        'X-Requested-With': 'XMLHttpRequest'
                    },
                    credentials: 'same-origin',
                    body: JSON.stringify({ employee_id: id })
                });

                const payload = await response.json().catch(() => null);
                if (!response.ok || !payload?.success) {
                    const msg = payload?.message || 'Failed to check in';
                    showStatus(msg, 'error');
                    // If server says already checked in, enable checkout instead.
                    if (String(msg).toLowerCase().includes('already checked in')) {
                        loginBtn.disabled = true;
                        logoutBtn.disabled = false;
                        syncButtonsFromServerStatus(id).catch(() => {
                            // ignore
                        });
                        updateCurrentStatus(id);
                        return;
                    }

                    loginBtn.disabled = false;
                    return;
                }

                const now = payload.data?.check_in_time ? new Date(payload.data.check_in_time) : new Date();
                attendance[id] = {
                    name: worker.name,
                    department: worker.department,
                    location: worker.location,
                    employeeId: id,
                    status: 'checked-in',
                    checkInTime: now,
                    checkOutTime: null
                };

                // Autofill UI fields
                if (fullNameInput) fullNameInput.value = worker.name;
                if (departmentSelect) departmentSelect.value = worker.department;
                if (locationSelect) locationSelect.value = worker.location;

                // Keep local copy for UI, but DB is now source of truth
                localStorage.setItem('attendanceData', JSON.stringify(attendance));

                showStatus(payload.message || `${worker.name} checked in successfully`, 'success');
                updateCurrentStatus(id);
                updateDashboard();
                logoutBtn.disabled = false;
            } catch (e) {
                showStatus('Network error: failed to check in', 'error');
                loginBtn.disabled = false;
            }
        });
    }

    // --- Check-Out Handler ---
    if (logoutBtn) {
        logoutBtn.addEventListener('click', async () => {
            const id = employeeIdInput.value.trim().toUpperCase();

            if (!id) {
                showStatus('Please enter Employee ID', 'error');
                return;
            }

            logoutBtn.disabled = true;
            try {
                const response = await fetch('/api/attendance/checkout', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '',
                        'X-Requested-With': 'XMLHttpRequest'
                    },
                    credentials: 'same-origin',
                    body: JSON.stringify({ employee_id: id })
                });

                const payload = await response.json().catch(() => null);
                if (!response.ok || !payload?.success) {
                    const msg = payload?.message || 'Failed to check out';
                    showStatus(msg, 'error');
                    logoutBtn.disabled = false;
                    return;
                }

                const now = payload.data?.check_out_time ? new Date(payload.data.check_out_time) : new Date();
                attendance[id] = {
                    ...(attendance[id] || {}),
                    employeeId: id,
                    status: 'checked-out',
                    checkInTime: attendance[id]?.checkInTime || (payload.data?.check_in_time ? new Date(payload.data.check_in_time) : null),
                    checkOutTime: now
                };
                localStorage.setItem('attendanceData', JSON.stringify(attendance));

                const durationText = payload.data?.duration || calculateDuration(attendance[id].checkInTime, now);
                showStatus(payload.message || `Checked out. Duration: ${durationText}`, 'success');
                updateCurrentStatus(null);

                loginBtn.disabled = false;
                logoutBtn.disabled = true;

                updateDashboard();
            } catch (e) {
                showStatus('Network error: failed to check out', 'error');
                logoutBtn.disabled = false;
            }
        });
    }

    const loadAttendanceData = async () => {
        try {
            const raw = localStorage.getItem('attendanceData');
            if (raw) {
                const parsed = JSON.parse(raw);
                if (parsed && typeof parsed === 'object') {
                    Object.entries(parsed).forEach(([id, att]) => {
                        if (!att || typeof att !== 'object') return;
                        attendance[id] = {
                            ...att,
                            checkInTime: att.checkInTime ? new Date(att.checkInTime) : null,
                            checkOutTime: att.checkOutTime ? new Date(att.checkOutTime) : null,
                        };
                    });
                }
            }
        } catch (e) {
            // ignore
        }

        try {
            const response = await fetch('/api/attendance/active', {
                method: 'GET',
                headers: {
                    'Accept': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest'
                },
                credentials: 'same-origin'
            });

            const payload = await response.json().catch(() => null);
            if (!response.ok || !payload?.success || !Array.isArray(payload?.data)) {
                return;
            }

            payload.data.forEach((row) => {
                const id = String(row.employee_id || '').trim().toUpperCase();
                if (!id) return;
                attendance[id] = {
                    employeeId: id,
                    name: row.name || attendance[id]?.name || '',
                    department: row.department || attendance[id]?.department || '',
                    location: row.location || attendance[id]?.location || '',
                    status: row.status || 'checked-in',
                    checkInTime: row.check_in_time ? new Date(row.check_in_time) : attendance[id]?.checkInTime || new Date(),
                    checkOutTime: row.check_out_time ? new Date(row.check_out_time) : null,
                };
            });
        } catch (e) {
            // ignore
        }
    };

    // --- Dashboard Functions ---
    const updateDashboard = () => {
        // Update stats
        const totalEmployeesEl = document.getElementById('totalEmployees');
        const currentlyOnDutyEl = document.getElementById('currentlyOnDuty');

        if (totalEmployeesEl) {
            totalEmployeesEl.textContent = '—';
        }

        if (currentlyOnDutyEl) {
            const onDuty = Object.values(attendance).filter(a => a.status === 'checked-in').length;
            currentlyOnDutyEl.textContent = onDuty;
        }

        // Update active sessions table
        const activeSessionsBody = document.querySelector('#activeSessions tbody');
        if (activeSessionsBody) {
            activeSessionsBody.innerHTML = '';

            Object.entries(attendance).forEach(([id, att]) => {
                if (att.status === 'checked-in') {
                    const duration = calculateDuration(att.checkInTime, new Date());
                    const row = document.createElement('tr');
                    row.innerHTML = `
                        <td>${id}</td>
                        <td>${att.name}</td>
                        <td>${att.department}</td>
                        <td>${att.location}</td>
                        <td>${att.checkInTime.toLocaleTimeString()}</td>
                        <td>${duration}</td>
                        <td><span class="status-badge active">On Duty</span></td>
                    `;
                    activeSessionsBody.appendChild(row);
                }
            });

            if (activeSessionsBody.children.length === 0) {
                activeSessionsBody.innerHTML = '<tr><td colspan="7" style="text-align:center;color:#666;">No active sessions</td></tr>';
            }
        }

        // Update employees list in admin
        updateEmployeesList();
    };

    // --- Admin Functions ---
    const updateEmployeesList = () => {
        const workersTableBody = document.getElementById('workersTableBody');
        if (workersTableBody) {
            workersTableBody.innerHTML = '';
        }
    };

    // Make functions globally available for onclick handlers
    window.editWorker = (id) => {
        // TODO: Implement edit worker functionality
        alert('Edit worker functionality not yet implemented');
    };

    window.deleteWorker = (id) => {
        // TODO: Implement delete worker functionality
        alert('Delete worker functionality not yet implemented');
    };

    // --- QR Code Scanner Functions ---
    let html5QrcodeScanner = null;
    let isProcessingQR = false;

    const startQRScanner = () => {
        const qrReaderContainer = document.getElementById('qr-reader');
        if (!qrReaderContainer) return;
        
        // Remove enable camera button if it exists
        const enableBtn = document.getElementById('enableCameraBtn');
        if (enableBtn) {
            enableBtn.remove();
        }
        
        if (html5QrcodeScanner) {
            // Scanner already running
            return;
        }

        // Library should be loaded in layout, but check anyway
        if (typeof Html5Qrcode === 'undefined') {
            showQRStatus('Loading scanner library...', 'info');
            // Wait for library to load (it's in the layout)
            const checkLibrary = setInterval(() => {
                if (typeof Html5Qrcode !== 'undefined') {
                    clearInterval(checkLibrary);
                    setTimeout(() => {
                        initializeQRScanner();
                    }, 100);
                }
            }, 100);
            
            // Timeout after 5 seconds
            setTimeout(() => {
                clearInterval(checkLibrary);
                if (typeof Html5Qrcode === 'undefined') {
                    showQRStatus('Failed to load scanner library. Please refresh the page.', 'error');
                    const permissionPrompt = document.getElementById('cameraPermissionPrompt');
                    if (permissionPrompt) {
                        permissionPrompt.style.display = 'block';
                        permissionPrompt.innerHTML = '<p style="color: #d32f2f;">Failed to load scanner. Please refresh the page.</p>';
                    }
                }
            }, 5000);
        } else {
            // Library already loaded, initialize immediately
            setTimeout(() => {
                initializeQRScanner();
            }, 200);
        }
    };

    const requestCameraPermission = async () => {
        try {
            // Request camera permission explicitly first
            const stream = await navigator.mediaDevices.getUserMedia({ 
                video: { 
                    facingMode: 'environment' 
                } 
            });
            // Stop the stream immediately - we just needed permission
            stream.getTracks().forEach(track => track.stop());
            return true;
        } catch (err) {
            console.error('Camera permission error:', err);
            return false;
        }
    };

    const initializeQRScanner = async () => {
        const qrReaderContainer = document.getElementById('qr-reader');
        if (!qrReaderContainer || html5QrcodeScanner) return;

        // Clear any previous error messages
        const statusEl = document.getElementById('qrStatusMessage');
        const permissionPrompt = document.getElementById('cameraPermissionPrompt');
        if (statusEl) {
            statusEl.style.display = 'none';
        }
        if (permissionPrompt) {
            permissionPrompt.style.display = 'none';
        }

        // Check if camera is available
        if (!navigator.mediaDevices || !navigator.mediaDevices.getUserMedia) {
            showQRStatus('Camera access is not supported in your browser. Please use manual login.', 'error');
            if (permissionPrompt) {
                permissionPrompt.style.display = 'block';
                permissionPrompt.innerHTML = '<p style="color: #d32f2f;">Camera is not supported in this browser.</p>';
            }
            return;
        }

        // Check if we're on HTTPS or localhost (required for camera)
        const isSecure = window.location.protocol === 'https:' || 
                        window.location.hostname === 'localhost' || 
                        window.location.hostname === '127.0.0.1';
        
        if (!isSecure) {
            showQRStatus('Camera access requires HTTPS. Please use manual login.', 'error');
            return;
        }

        try {
            html5QrcodeScanner = new Html5Qrcode("qr-reader");
            
            showQRStatus('Requesting camera access...', 'info');
            
            // Try to get available cameras
            let devices = [];
            try {
                devices = await Html5Qrcode.getCameras();
            } catch (camError) {
                console.warn('Could not enumerate cameras, using facingMode:', camError);
            }
            
            if (devices && devices.length > 0) {
                // Try back camera first (environment), then front camera (user)
                let cameraId = null;
                
                // Find back camera
                const backCamera = devices.find(device => 
                    device.label.toLowerCase().includes('back') || 
                    device.label.toLowerCase().includes('rear') ||
                    device.label.toLowerCase().includes('environment')
                );
                
                if (backCamera) {
                    cameraId = backCamera.id;
                } else {
                    // Use first available camera
                    cameraId = devices[0].id;
                }

                showQRStatus('Starting camera...', 'info');
                
                // Calculate responsive QR box size based on container
                const container = document.getElementById('qr-reader-container');
                const containerWidth = container ? container.clientWidth - 40 : 300; // Account for padding
                const qrBoxSize = Math.min(containerWidth, 300); // Max 300px, but responsive
                
                await html5QrcodeScanner.start(
                    cameraId,
                    {
                        fps: 10,
                        qrbox: { width: qrBoxSize, height: qrBoxSize },
                        aspectRatio: 1.0
                    },
                    onQRScanSuccess,
                    onQRScanFailure
                );
                
                // Clear loading message on success
                if (statusEl) {
                    statusEl.style.display = 'none';
                }
                if (permissionPrompt) {
                    permissionPrompt.style.display = 'none';
                }
            } else {
                // Fallback to facingMode if device enumeration fails
                showQRStatus('Starting camera...', 'info');
                
                // Calculate responsive QR box size based on container
                const container = document.getElementById('qr-reader-container');
                const containerWidth = container ? container.clientWidth - 40 : 300; // Account for padding
                const qrBoxSize = Math.min(containerWidth, 300); // Max 300px, but responsive
                
                await html5QrcodeScanner.start(
                    { facingMode: "environment" },
                    {
                        fps: 10,
                        qrbox: { width: qrBoxSize, height: qrBoxSize }
                    },
                    onQRScanSuccess,
                    onQRScanFailure
                );
                
                // Clear loading message on success
                if (statusEl) {
                    statusEl.style.display = 'none';
                }
                if (permissionPrompt) {
                    permissionPrompt.style.display = 'none';
                }
            }
        } catch (err) {
            console.error("Unable to start scanning", err);
            html5QrcodeScanner = null;
            
            let errorMessage = 'Unable to access camera. ';
            
            if (err.name === 'NotAllowedError' || err.name === 'PermissionDeniedError') {
                errorMessage += 'Please allow camera access and click "Allow Camera Access" below.';
                if (permissionPrompt) {
                    permissionPrompt.style.display = 'block';
                    setupCameraPermissionButton(); // Ensure button handler is attached
                }
            } else if (err.name === 'NotFoundError' || err.name === 'DevicesNotFoundError') {
                errorMessage += 'No camera found on your device.';
            } else if (err.name === 'NotReadableError' || err.name === 'TrackStartError') {
                errorMessage += 'Camera is being used by another application. Please close other apps using the camera.';
            } else {
                errorMessage += 'Please check your camera permissions or use manual login.';
                if (permissionPrompt) {
                    permissionPrompt.style.display = 'block';
                    setupCameraPermissionButton(); // Ensure button handler is attached
                }
            }
            
            showQRStatus(errorMessage, 'error');
        }
    };

    // Setup camera permission button handler (using event delegation for reliability)
    const setupCameraPermissionButton = () => {
        const requestCameraBtn = document.getElementById('requestCameraBtn');
        if (requestCameraBtn && !requestCameraBtn.dataset.listenerAttached) {
            requestCameraBtn.dataset.listenerAttached = 'true';
            requestCameraBtn.addEventListener('click', async () => {
                requestCameraBtn.disabled = true;
                requestCameraBtn.textContent = 'Requesting camera access...';
                
                try {
                    // Request camera permission explicitly
                    const hasPermission = await requestCameraPermission();
                    
                    if (hasPermission) {
                        // Stop any existing scanner
                        stopQRScanner();
                        
                        // Wait a bit then restart
                        setTimeout(() => {
                            startQRScanner();
                            requestCameraBtn.textContent = '📷 Allow Camera Access';
                            requestCameraBtn.disabled = false;
                        }, 500);
                    } else {
                        requestCameraBtn.disabled = false;
                        requestCameraBtn.textContent = '📷 Allow Camera Access';
                        showQRStatus('Camera access denied. Please allow camera access in your browser settings (click the camera icon in the address bar).', 'error');
                    }
                } catch (err) {
                    console.error('Camera permission error:', err);
                    requestCameraBtn.disabled = false;
                    requestCameraBtn.textContent = '📷 Allow Camera Access';
                    showQRStatus('Camera access denied. Please allow camera access in your browser settings.', 'error');
                }
            });
        }
    };

    const stopQRScanner = () => {
        if (html5QrcodeScanner) {
            html5QrcodeScanner.stop().then(() => {
                html5QrcodeScanner.clear();
                html5QrcodeScanner = null;
            }).catch(err => {
                console.error("Error stopping scanner", err);
            });
        }
    };

    const onQRScanSuccess = async (decodedText, decodedResult) => {
        if (isProcessingQR) return;
        
        isProcessingQR = true;
        console.log(`QR Code scanned: ${decodedText}`);
        
        // Extract employee ID from QR code
        let employeeId = decodedText;
        if (decodedText.includes('/scan/')) {
            employeeId = decodedText.split('/scan/')[1];
        } else if (decodedText.includes('employee_id=')) {
            employeeId = decodedText.split('employee_id=')[1].split('&')[0];
        }
        
        employeeId = employeeId.trim().toUpperCase();
        
        if (!employeeId) {
            showQRStatus('Invalid QR code format', 'error');
            setTimeout(() => {
                isProcessingQR = false;
            }, 2000);
            return;
        }

        // Stop scanner temporarily
        stopQRScanner();

        // Process check-in/out
        await processQRCheckInOut(employeeId);
    };

    const onQRScanFailure = (error) => {
        // Ignore scan failures - they happen frequently during scanning
    };

    const processQRCheckInOut = async (employeeId) => {
        try {
            // First, get worker info
            const worker = await fetchWorker(employeeId);
            if (!worker) {
                showQRStatus(`Employee ${employeeId} not found`, 'error');
                setTimeout(() => {
                    startQRScanner();
                    isProcessingQR = false;
                }, 3000);
                return;
            }

            // Check current status
            const status = await fetchAttendanceStatus(employeeId);
            const isCheckedIn = status && status.status === 'checked-in';

            showQRStatus(`Processing ${isCheckedIn ? 'check-out' : 'check-in'} for ${worker.name}...`, 'info');

            // Perform check-in or check-out
            const endpoint = isCheckedIn ? '/api/attendance/checkout' : '/api/attendance/checkin';
            const response = await fetch(endpoint, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '',
                    'X-Requested-With': 'XMLHttpRequest'
                },
                credentials: 'same-origin',
                body: JSON.stringify({ employee_id: employeeId })
            });

            const payload = await response.json().catch(() => null);
            
            if (!response.ok || !payload?.success) {
                const msg = payload?.message || 'Failed to process attendance';
                showQRStatus(msg, 'error');
                setTimeout(() => {
                    startQRScanner();
                    isProcessingQR = false;
                }, 3000);
                return;
            }

            // Success
            showQRStatus(payload.message || `${worker.name} ${isCheckedIn ? 'checked out' : 'checked in'} successfully!`, 'success');
            
            // Update dashboard if logged in
            if (currentUser) {
                await loadAttendanceData();
                updateDashboard();
            }

            // Restart scanner after 3 seconds
            setTimeout(() => {
                startQRScanner();
                isProcessingQR = false;
            }, 3000);

        } catch (error) {
            console.error('Error processing QR check-in/out:', error);
            showQRStatus('Error processing attendance. Please try again.', 'error');
            setTimeout(() => {
                startQRScanner();
                isProcessingQR = false;
            }, 3000);
        }
    };

    const showQRStatus = (message, type) => {
        const statusEl = document.getElementById('qrStatusMessage');
        if (statusEl) {
            statusEl.textContent = message;
            statusEl.className = `status-message ${type}`;
            statusEl.style.display = 'block';
        }
    };

    // Toggle between QR scanner and login form
    const showLoginFormBtn = document.getElementById('showLoginFormBtn');
    const backToScannerBtn = document.getElementById('backToScannerBtn');
    const userLoginFormScreen = document.getElementById('userLoginFormScreen');

    if (showLoginFormBtn) {
        showLoginFormBtn.addEventListener('click', () => {
            stopQRScanner();
            if (userLoginScreen) userLoginScreen.style.display = 'none';
            if (userLoginFormScreen) userLoginFormScreen.style.display = 'flex';
        });
    }

    if (backToScannerBtn) {
        backToScannerBtn.addEventListener('click', () => {
            if (userLoginScreen) userLoginScreen.style.display = 'flex';
            if (userLoginFormScreen) userLoginFormScreen.style.display = 'none';
            setTimeout(() => {
                startQRScanner();
            }, 100);
        });
    }

    // --- Employee QR Codes in Sidebar ---
    const loadSidebarQRCodes = async () => {
        const container = document.getElementById('sidebarQRCodesContainer');
        if (!container) return;

        try {
            container.innerHTML = '<div style="text-align: center; color: rgba(255,255,255,0.7); padding: 10px; font-size: 12px;">Loading QR codes...</div>';

            // Try to fetch QR codes from API
            let qrCodesData = null;
            try {
                const response = await fetch('/api/qr/all', {
                    method: 'GET',
                    headers: {
                        'Accept': 'application/json',
                        'X-Requested-With': 'XMLHttpRequest'
                    },
                    credentials: 'same-origin'
                });

                const payload = await response.json().catch(() => null);
                
                if (response.ok && payload?.success && Array.isArray(payload?.data)) {
                    qrCodesData = payload.data;
                }
            } catch (apiError) {
                console.warn('QR API failed, trying workers API:', apiError);
            }

            // Fallback: fetch workers directly if QR API fails
            if (!qrCodesData || qrCodesData.length === 0) {
                try {
                    const workersResponse = await fetch('/api/admin/workers', {
                        method: 'GET',
                        headers: {
                            'Accept': 'application/json',
                            'X-Requested-With': 'XMLHttpRequest'
                        },
                        credentials: 'same-origin'
                    });

                    const workers = await workersResponse.json().catch(() => null);
                    
                    if (workersResponse.ok && Array.isArray(workers) && workers.length > 0) {
                        // Generate QR data from workers
                        qrCodesData = workers.map(worker => ({
                            employee_id: worker.employee_id || worker.id,
                            name: worker.name,
                            department: worker.department || '',
                            location: worker.location || '',
                            status: worker.status || 'active',
                            qr_data: window.location.origin + '/scan/' + (worker.employee_id || worker.id)
                        }));
                    }
                } catch (workersError) {
                    console.error('Workers API also failed:', workersError);
                }
            }

            if (!qrCodesData || qrCodesData.length === 0) {
                container.innerHTML = '<div style="text-align: center; color: rgba(255,255,255,0.7); padding: 10px; font-size: 12px;">No employees found.</div>';
                return;
            }

            renderSidebarQRCodes(qrCodesData);

        } catch (error) {
            console.error('Error loading QR codes:', error);
            container.innerHTML = '<div style="text-align: center; color: rgba(255,255,255,0.7); padding: 10px; font-size: 12px;">Error loading QR codes.</div>';
        }
    };

    const renderSidebarQRCodes = (qrCodes) => {
        const container = document.getElementById('sidebarQRCodesContainer');
        if (!container) return;

        // Wait for QRCode library to be available (it's loaded in the layout)
        const checkQRCodeLibrary = () => {
            if (typeof QRCode !== 'undefined') {
                generateQRCodeItems(qrCodes);
            } else {
                // Wait a bit and try again (max 5 seconds)
                setTimeout(checkQRCodeLibrary, 200);
            }
        };
        
        checkQRCodeLibrary();
    };

    const generateQRCodeItems = (qrCodes) => {
        const container = document.getElementById('sidebarQRCodesContainer');
        if (!container) return;

        container.innerHTML = '';

        qrCodes.forEach((employee, index) => {
            const qrItem = document.createElement('div');
            qrItem.style.cssText = 'background: rgba(255,255,255,0.1); border-radius: 8px; padding: 10px; text-align: center; margin-bottom: 10px;';
            qrItem.dataset.employeeId = employee.employee_id;
            qrItem.dataset.employeeName = (employee.name || '').toLowerCase();

            const canvas = document.createElement('canvas');
            canvas.id = `sidebar-qr-canvas-${employee.employee_id}-${index}`;
            canvas.style.cssText = 'width: 100px; height: 100px; margin: 0 auto 8px; background: white; border-radius: 4px; padding: 5px; display: block;';

            const nameDiv = document.createElement('div');
            nameDiv.style.cssText = 'color: white; font-size: 11px; font-weight: 600; margin-bottom: 4px; overflow: hidden; text-overflow: ellipsis; white-space: nowrap;';
            nameDiv.textContent = employee.name || employee.employee_id;

            const idDiv = document.createElement('div');
            idDiv.style.cssText = 'color: rgba(255,255,255,0.8); font-size: 10px;';
            idDiv.textContent = employee.employee_id;

            qrItem.appendChild(canvas);
            qrItem.appendChild(nameDiv);
            qrItem.appendChild(idDiv);

            container.appendChild(qrItem);

            // Generate QR code with retry logic
            const qrData = employee.qr_data || employee.qr_url || (window.location.origin + '/scan/' + employee.employee_id);
            
            QRCode.toCanvas(canvas, qrData, {
                width: 100,
                margin: 1,
                color: {
                    dark: '#000000',
                    light: '#FFFFFF'
                },
                errorCorrectionLevel: 'M'
            }, (error) => {
                if (error) {
                    console.error(`Error generating QR code for ${employee.employee_id}:`, error);
                    canvas.style.display = 'none';
                    const errorDiv = document.createElement('div');
                    errorDiv.style.cssText = 'color: rgba(255,255,255,0.5); font-size: 10px; padding: 5px;';
                    errorDiv.textContent = 'QR Error';
                    qrItem.insertBefore(errorDiv, nameDiv);
                }
            });
        });
    };


    // --- Initialize App ---
    const initializeApp = async () => {
        const laravelUser = window.laravelUser || null;
        
        if (!laravelUser) {
            // Not logged in - show QR scanner by default
            if (userLoginScreen) userLoginScreen.style.display = 'flex';
            if (userLoginFormScreen) userLoginFormScreen.style.display = 'none';
            if (mainAppContainer) mainAppContainer.style.display = 'none';
            if (appUserName) appUserName.style.display = 'none';
            if (appLogoutBtn) appLogoutBtn.style.display = 'none';
            
            // Setup camera permission button handler
            setupCameraPermissionButton();
            
            // Start QR scanner
            setTimeout(() => {
                startQRScanner();
            }, 500);
            return;
        }

        // Logged in user
        currentUser = laravelUser;

        if (userLoginScreen) userLoginScreen.style.display = 'none';
        if (userLoginFormScreen) userLoginFormScreen.style.display = 'none';
        if (mainAppContainer) mainAppContainer.style.display = 'block';
        if (appUserName) {
            appUserName.textContent = currentUser.name;
            appUserName.style.display = 'inline';
        }
        if (appLogoutBtn) appLogoutBtn.style.display = 'inline';

        await loadAttendanceData();
        updateCurrentStatus(null);
        updateDashboard();

        // Auto-fill check-in form for logged-in employee
        autoFillEmployeeFormForUser().catch(() => {
            // ignore
        });

        syncButtonsFromServerStatus().catch(() => {
            // ignore
        });

        setInterval(updateDashboard, 60000);

        // QR codes are now generated server-side in the Blade template
        // No need to load them via JavaScript
    };

    // Initialize the app
    initializeApp();
});
