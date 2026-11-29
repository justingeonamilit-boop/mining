<template>
  <div>
    <!-- QR Scanner Screen -->
    <div v-show="showScanner" class="user-login-screen">
      <div class="user-login-card" style="max-width:600px;width:100%;">
        <h2>📱 Scan QR Code to Check In/Out</h2>
        <p class="muted-text">Point your camera at your employee QR code</p>

        <div id="qr-reader-container">
          <div id="qr-reader"></div>

          <div id="cameraPermissionPrompt" class="camera-permission" v-show="cameraDenied">
            <p>Camera access is required to scan QR codes.</p>

            <button @click="requestCamera" class="btn btn-primary">
              📷 Allow Camera Access
            </button>
          </div>
        </div>

        <div id="qrStatusMessage" class="status-message" v-show="qrMessage">
          {{ qrMessage }}
        </div>

        <div class="alt-login">
          <p>Scanner not working?</p>
          <button @click="openManualLogin" class="btn btn-primary">
            Log In Manually
          </button>
        </div>
      </div>
    </div>

    <!-- Manual Login -->
    <div v-show="showLoginForm" class="user-login-screen">
      <div class="user-login-card">
        <h2>System Login</h2>

        <button @click="backToScanner" class="btn small-btn">
          ← Back to QR Scanner
        </button>

        <form @submit.prevent="submitLogin">
          <div class="form-group">
            <label>Employee ID</label>
            <input v-model="login.employee_id" required placeholder="Enter Employee ID" />
          </div>

          <div class="form-group">
            <label>Password</label>
            <input v-model="login.password" type="password" required placeholder="Enter Password" />
          </div>

          <div class="form-group" style="display:flex;gap:.5rem;">
            <input type="checkbox" v-model="login.remember" />
            <label>Remember me</label>
          </div>

          <button type="submit" class="btn btn-primary">Login</button>

          <div class="status-message">
            {{ loginMessage }}
          </div>
        </form>
      </div>
    </div>

    <!-- Main App -->
    <div v-show="!showScanner && !showLoginForm" id="mainAppContainer">
      <div class="container">

        <!-- Sidebar -->
        <aside class="sidebar">
          <div class="sidebar-header">
            <div class="logo">Jul'z Gold Ore Mining</div>
            <div class="company-info">Compliance & Attendance Tracking System</div>

            <div class="auth-controls">
              <span v-if="user" class="username">{{ user.name }}</span>
              <button v-if="user" @click="logout" class="btn logout-btn">Logout</button>
            </div>
          </div>

          <div id="sidebarClock" class="sidebar-clock">{{ clock }}</div>

          <nav class="sidebar-nav">
            <button class="nav-btn" :class="{active: section=='login'}" @click="section='login'">CheckIn/Checkout</button>
            <button class="nav-btn" :class="{active: section=='dashboard'}" @click="section='dashboard'">Dashboard</button>
            <button class="nav-btn" :class="{active: section=='compliance'}" @click="section='compliance'">Compliance</button>
          </nav>

          <!-- QR Codes for Logged-in Employee -->
          <div id="sidebarQRCodes" class="qr-section" v-if="user">
            <h3>My QR Code</h3>

            <div id="sidebarQRCodesContainer">
              <div id="employeeQRCode" v-if="qrImage">
                <img :src="qrImage" alt="QR Code" class="qr-img" />
                <div class="qr-name">{{ user.name }}</div>
                <div class="qr-id">{{ user.employee_id }}</div>
                <div class="qr-note">Scan for direct login</div>
              </div>
            </div>
          </div>
        </aside>

        <main class="main-content">
          <!-- Renders child pages -->
          <slot />
        </main>
      </div>

      <footer class="footer">
        <p>&copy; {{ new Date().getFullYear() }} Jul'z Gold Ore Mining | System Version 1.0</p>
      </footer>
    </div>

    <!-- Debug Console -->
    <div v-show="debug" id="debugConsole">{{ debug }}</div>
  </div>
</template>

<script>
import QRCode from 'qrcode';

export default {
  props: {
    user: Object, // passed from Inertia or Vue router
  },

  data() {
    return {
      section: "login",
      showScanner: true,
      showLoginForm: false,
      cameraDenied: false,
      qrMessage: "",
      loginMessage: "",
      login: {
        employee_id: "",
        password: "",
        remember: false,
      },
      clock: "--:--:--",
      qrImage: null,
      debug: "",
    };
  },

  mounted() {
    this.startClock();

    if (this.user) {
      this.generateQRCode();
      this.showScanner = false;
    }
  },

  methods: {
    startClock() {
      setInterval(() => {
        this.clock = new Date().toLocaleTimeString("en-PH", { hour12: true });
      }, 1000);
    },

    requestCamera() {
      // Implement QR scanner activation
    },

    openManualLogin() {
      this.showScanner = false;
      this.showLoginForm = true;
    },

    backToScanner() {
      this.showLoginForm = false;
      this.showScanner = true;
    },

    submitLogin() {
      this.loginMessage = "Attempting login...";
      // Send API request
    },

    logout() {
      // API logout
    },

    async generateQRCode() {
      const employeeId = String(this.user.employee_id || '').trim().toUpperCase();
      const url = `${window.location.origin}/scan/${employeeId}`;

      try {
        this.qrImage = await QRCode.toDataURL(url, {
          width: 100,
          margin: 1,
          color: {
            dark: '#14532d',
            light: '#ffffff',
          },
        });
      } catch {
        this.qrImage = null;
      }
    },
  },
};
</script>

<style scoped>
 * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        body {
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Oxygen, Ubuntu, Cantarell, sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px;
        }
        .scanner-container {
            background: white;
            border-radius: 20px;
            box-shadow: 0 20px 60px rgba(0,0,0,0.3);
            padding: 30px;
            max-width: 500px;
            width: 100%;
            text-align: center;
        }
        h1 {
            color: #333;
            margin-bottom: 10px;
            font-size: 24px;
        }
        .subtitle {
            color: #666;
            margin-bottom: 30px;
            font-size: 14px;
        }
        #qr-reader {
            width: 100%;
            margin: 20px 0;
            border-radius: 10px;
            overflow: hidden;
        }
        #qr-reader__scan_region {
            border-radius: 10px;
        }
        .status-message {
            margin-top: 20px;
            padding: 15px;
            border-radius: 8px;
            font-weight: 500;
            display: none;
        }
        .status-message.success {
            background: #d4edda;
            color: #155724;
            border: 1px solid #c3e6cb;
            display: block;
        }
        .status-message.error {
            background: #f8d7da;
            color: #721c24;
            border: 1px solid #f5c6cb;
            display: block;
        }
        .status-message.info {
            background: #d1ecf1;
            color: #0c5460;
            border: 1px solid #bee5eb;
            display: block;
        }
        .manual-input {
            margin-top: 30px;
            padding-top: 30px;
            border-top: 2px solid #eee;
        }
        .manual-input input {
            width: 100%;
            padding: 12px;
            border: 2px solid #ddd;
            border-radius: 8px;
            font-size: 16px;
            margin-bottom: 10px;
        }
        .manual-input button {
            width: 100%;
            padding: 12px;
            background: #667eea;
            color: white;
            border: none;
            border-radius: 8px;
            font-size: 16px;
            font-weight: 600;
            cursor: pointer;
            transition: background 0.3s;
        }
        .manual-input button:hover {
            background: #5568d3;
        }
        .back-link {
            display: inline-block;
            margin-top: 20px;
            color: #667eea;
            text-decoration: none;
            font-weight: 500;
        }
        .back-link:hover {
            text-decoration: underline;
        }
        .qr-section {
            align-items: center;
            display: flex;
            flex-direction: column;
            margin-top: auto;
            padding: 2rem 1rem 1.25rem;
            text-align: center;
            width: 100%;
        }
        .qr-section h3,
        #sidebarQRCodesContainer,
        #employeeQRCode,
        .qr-name,
        .qr-id,
        .qr-note {
            text-align: center;
            width: 100%;
        }
        #sidebarQRCodesContainer,
        #employeeQRCode {
            align-items: center;
            display: flex;
            flex-direction: column;
            margin-inline: auto;
        }
        .qr-img {
            display: block;
            margin: 0 auto 0.8rem;
        }
</style>
