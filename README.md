# 🚌 BusTrack – Automated Bus Attendance & Notification System

A complete, production-ready system for tracking student bus attendance using Mantra MFS100 fingerprint scanner, with instant SMS notifications to parents.

---

## 📁 Project Structure

```
bus-attendance/
├── index.html                  # About / Home page
├── login.html                  # Login page (Student + Admin)
├── routes.html                 # Public routes page
├── contact.html                # Contact page
│
├── student/
│   ├── dashboard.html          # Student dashboard
│   ├── attendance.html         # Fingerprint attendance page
│   ├── history.html            # Attendance history
│   ├── businfo.html            # Bus details
│   └── notifications.html     # SMS notification log
│
├── admin/
│   ├── dashboard.html          # Admin overview
│   ├── students.html           # Manage students
│   ├── attendance.html         # Attendance reports
│   ├── alerts.html             # Absence alerts
│   └── sms-log.html           # SMS history
│
├── public/
│   ├── css/style.css           # Main stylesheet
│   └── js/main.js             # Shared JavaScript
│
├── backend/
│   ├── config/
│   │   ├── db.php              # Database connection
│   │   └── database.sql        # MySQL schema + seed data
│   └── api/
│       ├── attendance.php      # Main attendance API
│       ├── login.php           # Login API
│       ├── students.php        # Student management API
│       └── check_absences.php  # Cron job for absence alerts
│
└── python/
    ├── fingerprint_attendance.py  # Main biometric integration
    ├── sms_helper.py              # SMS sending utilities
    ├── test_attendance.py         # API testing script
    └── requirements.txt           # Python dependencies
```

---

## ⚙️ Setup Instructions

### 1. Prerequisites

| Software | Purpose | Download |
|----------|---------|----------|
| XAMPP / WAMP | PHP + Apache + MySQL | xampp.apachefriends.org |
| Python 3.8+ | Fingerprint script | python.org |
| Mantra MFS100 | Fingerprint device | mantratec.com |
| Mantra RD Service | Device driver/service | mantratec.com/rd-service |

---

### 2. Database Setup

1. Start **XAMPP** → Start **Apache** + **MySQL**
2. Open **phpMyAdmin** → `http://localhost/phpmyadmin`
3. Click **Import** → Select `backend/config/database.sql`
4. Click **Go** → Database `bustrack_db` will be created

Or run via terminal:
```bash
mysql -u root -p < backend/config/database.sql
```

---

### 3. Configure Database Connection

Edit `backend/config/db.php`:
```php
define('DB_HOST', 'localhost');
define('DB_NAME', 'bustrack_db');
define('DB_USER', 'root');      // Your MySQL username
define('DB_PASS', '');          // Your MySQL password (blank for XAMPP default)
```

---

### 4. Copy to XAMPP Web Root

Copy the entire `bus-attendance/` folder to:
```
C:\xampp\htdocs\bus-attendance\   (Windows)
/var/www/html/bus-attendance/     (Linux)
/Applications/XAMPP/htdocs/bus-attendance/  (Mac)
```

Access at: `http://localhost/bus-attendance/`

---

### 5. Python Setup

```bash
cd python/
pip install -r requirements.txt
```

---

### 6. Mantra RD Service Setup

1. Connect **MFS100** via USB
2. Install **Mantra RD Service** driver
3. RD Service starts automatically at: `http://127.0.0.1:11100`
4. Verify: Open browser → `http://127.0.0.1:11100/rd/info`

---

## 🔐 Demo Login Credentials

| Role | ID | Password |
|------|----|----------|
| Student | STU001 | student123 |
| Admin | admin | admin123 |

---

## 🖐️ Fingerprint Integration

### How It Works

```
MFS100 Device
    ↓ USB
RD Service (localhost:11100)
    ↓ HTTP CAPTURE request
Python Script
    ↓ POST (student_id + pid_data)
PHP API (attendance.php)
    ↓ MySQL query
Database → SMS trigger
    ↓ Fast2SMS API
Parent's Phone 📱
```

### Run the Fingerprint Script

**Demo mode** (no hardware needed):
```bash
python fingerprint_attendance.py --demo --type morning
```

**Real device - single scan:**
```bash
python fingerprint_attendance.py --type morning
python fingerprint_attendance.py --type evening
```

**Kiosk mode** (continuous loop for bus):
```bash
python fingerprint_attendance.py --kiosk
```

**Check RD Service only:**
```bash
python fingerprint_attendance.py --check
```

### Test API directly:
```bash
python test_attendance.py
```

---

## 📡 API Reference

### POST `/backend/api/attendance.php`
Mark attendance.

**Request:**
```json
{
  "student_id": "STU001",
  "type": "morning",
  "pid_data": "base64_fingerprint_data"
}
```

**Response:**
```json
{
  "success": true,
  "message": "Morning attendance marked successfully",
  "student_name": "Arjun Mehta",
  "student_id": "STU001",
  "type": "morning",
  "time": "07:22:15",
  "date": "2025-06-15",
  "sms_sent": true
}
```

### GET `/backend/api/attendance.php?student_id=STU001`
Fetch today's attendance for a student.

### GET `/backend/api/attendance.php?date=2025-06-15`
Fetch all student attendance for a date (admin).

### POST `/backend/api/login.php`
Login. Params: `id`, `password`, `role` (student/admin).

### GET/POST `/backend/api/students.php`
List or add students.

---

## 📱 SMS Integration

### Option 1: Fast2SMS (Recommended for India)

1. Register at [fast2sms.com](https://fast2sms.com)
2. Get your API key from Dashboard
3. Edit `backend/api/attendance.php`:
   ```php
   $apiKey = 'YOUR_ACTUAL_API_KEY_HERE';
   ```
4. Edit `python/sms_helper.py`:
   ```python
   FAST2SMS_API_KEY = "YOUR_ACTUAL_API_KEY_HERE"
   ```

### Option 2: Twilio (International)

1. Register at [twilio.com](https://twilio.com)
2. Get Account SID, Auth Token, and Phone Number
3. Edit `python/sms_helper.py`:
   ```python
   SMS_PROVIDER = "twilio"
   TWILIO_ACCOUNT_SID = "ACxxxxxxxx"
   TWILIO_AUTH_TOKEN  = "your_token"
   TWILIO_FROM_NUMBER = "+1XXXXXXXXXX"
   ```

---

## 🤖 Attendance Logic

| Scenario | Action |
|----------|--------|
| Morning ✅ + Evening ✅ | Full present. SMS sent both times. |
| Morning ✅ + Evening ❌ | Evening alert SMS to parent at 5 PM. |
| Morning ❌ + Evening ❌ | Full absence alert. School notified. |
| Evening ✅ but no Morning | Evening SMS sent. Morning absence flagged. |

---

## ⏰ Cron Job (Absence Alerts)

Set up cron to check absences at 5:30 PM daily:

**Linux/Mac:**
```bash
crontab -e
# Add this line:
30 17 * * * php /var/www/html/bus-attendance/backend/api/check_absences.php
```

**Windows (Task Scheduler):**
- Program: `C:\xampp\php\php.exe`
- Arguments: `C:\xampp\htdocs\bus-attendance\backend\api\check_absences.php`
- Trigger: Daily at 5:30 PM

---

## 🔧 Testing & Debugging

### Test RD Service
```bash
# Check if RD Service is running:
curl -X DEVICEINFO http://127.0.0.1:11100/rd/info

# Expected response: XML with device info
```

### Test PHP API
```bash
# Mark morning attendance (cURL):
curl -X POST http://localhost/bus-attendance/backend/api/attendance.php \
  -d "student_id=STU001&type=morning"

# Test via Python:
python test_attendance.py
```

### Common Errors & Fixes

| Error | Cause | Fix |
|-------|-------|-----|
| `Connection refused :11100` | RD Service not running | Install & start Mantra RD Service |
| `errCode: 700` | No finger on device | Place finger on scanner |
| `errCode: 720` | Poor quality scan | Clean finger, press firmly |
| `Database connection failed` | Wrong DB credentials | Check `backend/config/db.php` |
| `Student not found` | Wrong student ID | Check DB, use exact ID |
| `Already marked` | Duplicate scan | Already recorded for today |
| SMS not received | Wrong API key | Set correct Fast2SMS key |
| `HTTP 500` | PHP error | Check Apache error log |

### PHP Error Log Location
```
C:\xampp\apache\logs\error.log      (Windows XAMPP)
/var/log/apache2/error.log          (Linux)
```

### Enable PHP Error Display (Development only)
Add to top of PHP files:
```php
ini_set('display_errors', 1);
error_reporting(E_ALL);
```

---

## 🔒 Security Notes

- Passwords are hashed with SHA-256 in the database
- In production: use `password_hash()` / `password_verify()` instead
- Add session authentication to all admin API endpoints
- Use HTTPS in production
- Never expose DB credentials in client-side code
- Rate-limit the attendance API to prevent abuse

---

## 📋 Fingerprint Registration Flow

To register a new student's fingerprint:

1. Admin opens registration screen
2. Student places finger on MFS100
3. Python captures fingerprint template (PID data)
4. Store fingerprint template in `students.fingerprint_id`
5. Use 1:N matching during attendance to identify student

> **Note:** For full biometric matching, use Mantra's SDK or integrate with UIDAI eKYC for Aadhaar-based verification.

---

## 📞 Support

- Email: admin@bustrack.school  
- Phone: +91 98765 43210  
- Hours: Mon–Sat, 8AM–5PM

---

*BusTrack v1.0 — Automated Bus Attendance System*
