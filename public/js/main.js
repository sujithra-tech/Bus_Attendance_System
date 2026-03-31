// ============================================
// BusTrack - Shared JavaScript Utilities
// ============================================

window.BusTrackConfig = {
  routes: [
    {
      route: 'Tirupur',
      area: 'Tirupur New Bus Stand Corridor',
      busNumber: 'TN 28 BZ 9988',
      startPoint: 'Tirupur New Bus Stand',
      endPoint: 'Campus Main Gate',
      morningTime: '7:15 AM',
      eveningTime: '4:30 PM',
      totalSeats: 40,
      assignedStudents: 32,
      availableSeats: 8,
      driver: 'Ramesh Kumar',
      driverPhone: '+91 98765 00001',
      stops: ['Tirupur New Bus Stand', 'PN Road', 'Pushpa Theatre', 'Kumar Nagar', 'Campus Main Gate']
    },
    {
      route: 'Padiyur',
      area: 'Padiyur Textile Belt',
      busNumber: 'TN 28 CA 4521',
      startPoint: 'Padiyur Junction',
      endPoint: 'Campus Main Gate',
      morningTime: '6:55 AM',
      eveningTime: '4:45 PM',
      totalSeats: 38,
      assignedStudents: 29,
      availableSeats: 9,
      driver: 'Suresh Yadav',
      driverPhone: '+91 98765 00002',
      stops: ['Padiyur Junction', 'Veerapandi Pirivu', 'Mangalam Road', 'Railway Feeder Road', 'Campus Main Gate']
    },
    {
      route: 'Avinashi',
      area: 'Avinashi Highway Stretch',
      busNumber: 'TN 39 AK 7712',
      startPoint: 'Avinashi Bus Stand',
      endPoint: 'Campus Main Gate',
      morningTime: '7:30 AM',
      eveningTime: '4:15 PM',
      totalSeats: 42,
      assignedStudents: 31,
      availableSeats: 11,
      driver: 'Mahesh Singh',
      driverPhone: '+91 98765 00003',
      stops: ['Avinashi Bus Stand', 'Palangarai', 'Perumanallur', 'Ring Road', 'Campus Main Gate']
    },
    {
      route: 'Palladam',
      area: 'Palladam Town Route',
      busNumber: 'TN 37 CQ 1034',
      startPoint: 'Palladam Depot',
      endPoint: 'Campus Main Gate',
      morningTime: '7:00 AM',
      eveningTime: '5:00 PM',
      totalSeats: 36,
      assignedStudents: 27,
      availableSeats: 9,
      driver: 'Dinesh Patel',
      driverPhone: '+91 98765 00004',
      stops: ['Palladam Depot', 'Kethanur', 'Semmipalayam', 'Market Road', 'Campus Main Gate']
    }
  ],
  demoStudent: {
    registerNumber: '23UCA137',
    name: 'Arjun Mehta',
    route: 'Tirupur',
    busNumber: 'TN 28 BZ 9988',
    startPoint: 'Tirupur New Bus Stand',
    endPoint: 'Campus Main Gate',
    availableSeats: 8,
    parentPhoneMasked: '+91 98765 ****',
    parentMessagePreview: 'Your child has boarded the bus at 8:45 AM.'
  }
};

// --- Navbar hamburger ---
document.addEventListener('DOMContentLoaded', () => {
  const hamburger = document.querySelector('.hamburger');
  const navLinks = document.querySelector('.navbar-links');
  if (hamburger && navLinks) {
    hamburger.addEventListener('click', () => navLinks.classList.toggle('open'));
  }

  // Sidebar toggle (for dashboard pages)
  const sidebarToggle = document.getElementById('sidebarToggle');
  const sidebar = document.querySelector('.sidebar');
  const overlay = document.querySelector('.sidebar-overlay');
  if (sidebarToggle && sidebar) {
    sidebarToggle.addEventListener('click', () => {
      sidebar.classList.toggle('open');
      overlay && overlay.classList.toggle('active');
    });
    overlay && overlay.addEventListener('click', () => {
      sidebar.classList.remove('open');
      overlay.classList.remove('active');
    });
  }

  // Highlight active nav link
  const path = window.location.pathname.split('/').pop();
  document.querySelectorAll('.navbar-links a, .sidebar-link').forEach(link => {
    if (link.getAttribute('href') === path) link.classList.add('active');
  });

  // Auto-dismiss alerts
  document.querySelectorAll('.alert[data-autohide]').forEach(alert => {
    setTimeout(() => alert.remove(), 4000);
  });
});

// --- Toast Notification ---
function showToast(message, type = 'success') {
  let container = document.getElementById('toast-container');
  if (!container) {
    container = document.createElement('div');
    container.id = 'toast-container';
    container.style.cssText = 'position:fixed;bottom:1.5rem;right:1.5rem;z-index:9999;display:flex;flex-direction:column;gap:0.5rem;';
    document.body.appendChild(container);
  }
  const toast = document.createElement('div');
  const colors = { success: '#10b981', danger: '#ef4444', warning: '#f59e0b', info: '#3b8de0' };
  toast.style.cssText = `
    background:white; border-left:4px solid ${colors[type] || colors.info};
    border-radius:10px; padding:0.85rem 1.25rem;
    box-shadow:0 8px 24px rgba(0,0,0,0.12);
    font-family:'Plus Jakarta Sans',sans-serif; font-size:0.92rem; font-weight:500;
    color:#0f1f3d; min-width:260px; max-width:340px;
    animation: slideInToast 0.3s ease;
  `;
  toast.textContent = message;
  container.appendChild(toast);
  setTimeout(() => { toast.style.opacity = '0'; toast.style.transition = 'opacity 0.3s'; setTimeout(() => toast.remove(), 300); }, 3500);
}

// Add keyframe for toast
const toastStyle = document.createElement('style');
toastStyle.textContent = `@keyframes slideInToast { from { transform: translateX(40px); opacity:0; } to { transform:translateX(0); opacity:1; } }`;
document.head.appendChild(toastStyle);

// --- Form validation ---
function validateForm(formId) {
  const form = document.getElementById(formId);
  if (!form) return true;
  let valid = true;
  form.querySelectorAll('[required]').forEach(field => {
    if (!field.value.trim()) {
      field.style.borderColor = 'var(--danger)';
      valid = false;
    } else {
      field.style.borderColor = '';
    }
  });
  return valid;
}

// --- POST helper ---
async function postData(url, data) {
  const formData = new FormData();
  Object.entries(data).forEach(([k, v]) => formData.append(k, v));
  const res = await fetch(url, { method: 'POST', body: formData });
  return res.json();
}

// --- Format date ---
function formatDate(dateStr) {
  return new Date(dateStr).toLocaleDateString('en-IN', { day: '2-digit', month: 'short', year: 'numeric' });
}

// --- Confirm dialog ---
function confirmAction(message, callback) {
  if (window.confirm(message)) callback();
}
