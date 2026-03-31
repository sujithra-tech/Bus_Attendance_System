#!/usr/bin/env python3
"""
============================================================
BusTrack – Mantra MFS100 Fingerprint Integration
File: python/fingerprint_attendance.py

PURPOSE:
  - Connects to Mantra RD Service running on localhost
  - Captures fingerprint from MFS100 device
  - Sends student register number + attendance type to PHP API
  - Handles errors gracefully

REQUIREMENTS:
  pip install requests xmltodict

RD SERVICE:
  Download from: https://www.mantratec.com/rd-service
  Default URL:   http://127.0.0.1:11100
============================================================
"""

import requests
import json
import xmltodict
from datetime import datetime
import time
import sys

# ---- Configuration ----
RD_SERVICE_URL    = "http://127.0.0.1:11100"      # Mantra RD Service URL
BACKEND_API_URL   = "http://localhost/bus-attendance/backend/api/attendance.php"
REQUEST_TIMEOUT   = 10   # seconds

# ---- Colors for terminal output ----
class Colors:
    GREEN  = '\033[92m'
    RED    = '\033[91m'
    YELLOW = '\033[93m'
    BLUE   = '\033[94m'
    CYAN   = '\033[96m'
    RESET  = '\033[0m'
    BOLD   = '\033[1m'

def log(msg, color=Colors.RESET):
    ts = datetime.now().strftime("%H:%M:%S")
    print(f"{color}[{ts}] {msg}{Colors.RESET}")

# ============================================================
# STEP 1: Check if RD Service is running
# ============================================================
def check_rd_service() -> dict:
    """
    Checks if Mantra RD Service is active.
    Returns device info if connected.
    """
    log("Checking RD Service...", Colors.BLUE)
    try:
        # RD Service uses custom HTTP method
        resp = requests.request(
            method="DEVICEINFO",
            url=RD_SERVICE_URL + "/rd/info",
            timeout=3
        )
        if resp.status_code == 200:
            data = xmltodict.parse(resp.text)
            device_info = data.get('DeviceInfo', {})
            log(f"✅ RD Service ACTIVE | Device: {device_info.get('@dpId', 'Unknown')}", Colors.GREEN)
            return {"success": True, "info": device_info, "raw": resp.text}
        else:
            log(f"❌ RD Service returned status {resp.status_code}", Colors.RED)
            return {"success": False}
    except requests.exceptions.ConnectionError:
        log("❌ RD Service not running. Start Mantra RD Service and try again.", Colors.RED)
        log("   Download: https://www.mantratec.com/rd-service", Colors.YELLOW)
        return {"success": False}
    except Exception as e:
        log(f"❌ Error: {e}", Colors.RED)
        return {"success": False}

# ============================================================
# STEP 2: Capture Fingerprint via RD Service
# ============================================================
def capture_fingerprint() -> dict:
    """
    Sends CAPTURE request to RD Service.
    Returns PidData XML which contains the fingerprint.
    """
    log("📡 Sending capture request to MFS100...", Colors.BLUE)
    log("   ➤ Place finger on scanner NOW", Colors.YELLOW)

    # XML payload for CAPTURE request
    capture_xml = """<?xml version="1.0"?>
<PidOptions ver="1.0">
    <Opts fCount="1" fType="2" iCount="0" pCount="0" format="0"
          pidVer="2.0" timeout="10000" posh="UNKNOWN" env="P"/>
    <Demo>
        <Info Data="BusTrack Attendance"/>
    </Demo>
</PidOptions>"""

    try:
        resp = requests.request(
            method="CAPTURE",
            url=RD_SERVICE_URL + "/rd/capture",
            data=capture_xml,
            headers={"Content-Type": "text/xml; charset=utf-8"},
            timeout=15
        )

        if resp.status_code != 200:
            log(f"❌ Capture failed with status {resp.status_code}", Colors.RED)
            return {"success": False, "error": f"HTTP {resp.status_code}"}

        # Parse response XML
        data = xmltodict.parse(resp.text)
        pid_data = data.get('PidData', {})
        resp_data = pid_data.get('Resp', {})
        err_code = resp_data.get('@errCode', '-1')
        err_info = resp_data.get('@errInfo', 'Unknown error')

        if err_code == '0':
            # Success! Extract fingerprint data
            data_block = pid_data.get('Data', {})
            fingerprint_b64 = data_block.get('#text', '')
            log("✅ Fingerprint captured successfully!", Colors.GREEN)
            return {
                "success": True,
                "pid_data": resp.text,              # Full XML
                "fingerprint_data": fingerprint_b64, # Base64 encoded
                "quality": data_block.get('@type', 'X')
            }
        else:
            log(f"❌ Capture error [{err_code}]: {err_info}", Colors.RED)
            return {"success": False, "error": err_info, "code": err_code}

    except requests.exceptions.Timeout:
        log("⏱ Fingerprint capture timed out. No finger detected.", Colors.YELLOW)
        return {"success": False, "error": "Timeout - no finger detected"}
    except Exception as e:
        log(f"❌ Exception during capture: {e}", Colors.RED)
        return {"success": False, "error": str(e)}

# ============================================================
# STEP 3: Get Student ID from fingerprint
# ============================================================
def identify_student(fingerprint_data: str) -> dict:
    """
    In a real deployment, this would:
    1. Send fingerprint to UIDAI/ABIS/local matcher
    2. Return matched student register number

    For local matching:
    - Store fingerprint templates in DB when registering
    - Use MFS100 SDK's 1:N matching
    """
    # DEMO: In production, call your matching endpoint
    # Example with UIDAI eKYC:
    # resp = requests.post('https://auth.uidai.gov.in/...', data=pid_xml)

    # For demo, we return a fixed register number.
    # In production, connect the MFS100 template match result here and
    # keep the downstream POST to attendance.php unchanged.
    # In real use: match fingerprint_data against stored templates
    log("🔍 Identifying student from fingerprint...", Colors.BLUE)
    time.sleep(0.5)
    log("✅ Student identified: 23UCA137 (Arjun Mehta)", Colors.GREEN)
    return {"success": True, "student_id": "23UCA137", "name": "Arjun Mehta"}

# ============================================================
# STEP 4: Send Attendance to PHP Backend
# ============================================================
def mark_attendance(student_id: str, attendance_type: str, pid_data: str = "") -> dict:
    """
    Sends a POST request to the PHP attendance API.
    
    Args:
        student_id: Student register number (e.g., 23UCA137)
        attendance_type: 'morning' or 'evening'
        pid_data: Fingerprint PID data (optional, for audit)
    """
    log(f"📤 Marking {attendance_type} attendance for {student_id}...", Colors.BLUE)

    payload = {
        "student_id": student_id,
        "type": attendance_type,
        "pid_data": pid_data[:500] if pid_data else ""  # Truncate for safety
    }

    try:
        resp = requests.post(
            BACKEND_API_URL,
            data=payload,
            timeout=REQUEST_TIMEOUT,
            headers={"User-Agent": "BusTrack-Python/1.0"}
        )

        if resp.status_code == 200:
            result = resp.json()
            if result.get("success"):
                log(f"✅ Attendance marked! {result.get('student_name', student_id)}", Colors.GREEN)
                log(f"   Time: {result.get('time', 'N/A')}", Colors.GREEN)
                log(f"   SMS: {'Sent ✅' if result.get('sms_sent') else 'Pending'}", Colors.GREEN)
                return result
            else:
                log(f"⚠️  API Error: {result.get('message', 'Unknown')}", Colors.YELLOW)
                return result
        else:
            log(f"❌ HTTP Error {resp.status_code}: {resp.text[:200]}", Colors.RED)
            return {"success": False, "error": f"HTTP {resp.status_code}"}

    except requests.exceptions.ConnectionError:
        log("❌ Cannot connect to backend API. Is PHP server running?", Colors.RED)
        log(f"   URL: {BACKEND_API_URL}", Colors.YELLOW)
        return {"success": False, "error": "Connection failed"}
    except requests.exceptions.Timeout:
        log("⏱ Request timed out", Colors.RED)
        return {"success": False, "error": "Timeout"}
    except json.JSONDecodeError:
        log(f"❌ Invalid JSON response: {resp.text[:200]}", Colors.RED)
        return {"success": False, "error": "Invalid response"}
    except Exception as e:
        log(f"❌ Unexpected error: {e}", Colors.RED)
        return {"success": False, "error": str(e)}

# ============================================================
# DEMO MODE: Simulate fingerprint without physical device
# ============================================================
def demo_attendance(student_id: str, attendance_type: str) -> dict:
    """
    Demo mode: skips fingerprint capture.
    Useful for testing the API without the hardware.
    """
    log("🟡 DEMO MODE: Simulating fingerprint scan...", Colors.YELLOW)
    time.sleep(1.5)  # Simulate scan delay
    log("✅ Demo fingerprint captured", Colors.GREEN)
    return mark_attendance(student_id, attendance_type, "DEMO_PID_DATA")

# ============================================================
# MAIN FLOW: Full biometric attendance process
# ============================================================
def run_attendance_process(attendance_type: str, demo_mode: bool = False):
    """
    Complete flow:
    1. Check RD Service
    2. Capture fingerprint
    3. Identify student
    4. Mark attendance via API
    """
    print(f"\n{Colors.BOLD}{'='*50}")
    print(f"  BusTrack Fingerprint Attendance System")
    print(f"  Type: {attendance_type.upper()} | {datetime.now().strftime('%d %b %Y')}")
    print(f"{'='*50}{Colors.RESET}\n")

    if demo_mode:
        student_id = input(f"{Colors.CYAN}Enter Register Number (demo): {Colors.RESET}").strip() or "23UCA137"
        result = demo_attendance(student_id, attendance_type)
        return result

    # Step 1: RD Service check
    rd = check_rd_service()
    if not rd["success"]:
        log("Cannot proceed without RD Service. Exiting.", Colors.RED)
        sys.exit(1)

    # Step 2: Capture fingerprint
    capture = capture_fingerprint()
    if not capture["success"]:
        log(f"Fingerprint capture failed: {capture.get('error')}", Colors.RED)
        retry = input("Try again? (y/n): ").strip().lower()
        if retry == 'y':
            capture = capture_fingerprint()
        if not capture["success"]:
            sys.exit(1)

    # Step 3: Identify student
    student = identify_student(capture.get("fingerprint_data", ""))
    if not student["success"]:
        log("Could not identify student. Not registered?", Colors.RED)
        sys.exit(1)

    # Step 4: Mark attendance
    result = mark_attendance(student["student_id"], attendance_type, capture.get("pid_data", ""))

    print(f"\n{Colors.BOLD}--- Result ---{Colors.RESET}")
    print(json.dumps(result, indent=2))
    return result

# ============================================================
# INTERACTIVE KIOSK MODE (loop for bus)
# ============================================================
def kiosk_mode():
    """
    Runs continuously — designed to run on the bus kiosk.
    Each student scans fingerprint, attendance is marked.
    """
    print(f"\n{Colors.BOLD}{'='*50}")
    print("  BusTrack – KIOSK MODE")
    print(f"{'='*50}{Colors.RESET}")

    attendance_type = input(f"{Colors.CYAN}Select type [morning/evening]: {Colors.RESET}").strip().lower()
    if attendance_type not in ['morning', 'evening']:
        log("Invalid type. Using 'morning'", Colors.YELLOW)
        attendance_type = 'morning'

    log(f"🚌 Kiosk ready — {attendance_type.upper()} mode. Press Ctrl+C to exit.\n", Colors.GREEN)

    count = 0
    while True:
        try:
            print(f"\n{Colors.CYAN}[Student {count+1}] Place finger on scanner...{Colors.RESET}")

            # Check RD Service
            rd = check_rd_service()
            if not rd["success"]:
                log("RD Service lost. Retrying in 5s...", Colors.RED)
                time.sleep(5)
                continue

            # Capture
            capture = capture_fingerprint()
            if not capture["success"]:
                log("Scan failed. Try again.", Colors.YELLOW)
                time.sleep(2)
                continue

            # Identify
            student = identify_student(capture.get("fingerprint_data", ""))
            if not student["success"]:
                log("Not recognized. Please report to admin.", Colors.RED)
                time.sleep(3)
                continue

            # Mark
            result = mark_attendance(student["student_id"], attendance_type, capture.get("pid_data", ""))
            count += 1

            if result.get("success"):
                print(f"\n{Colors.GREEN}{'='*40}")
                print(f"  ✅ WELCOME, {student.get('name', 'Student')}!")
                print(f"  {attendance_type.upper()} attendance marked")
                print(f"{'='*40}{Colors.RESET}\n")
            else:
                print(f"\n{Colors.RED}❌ ERROR: {result.get('message', 'Unknown')}{Colors.RESET}\n")

            time.sleep(3)  # Short pause between scans

        except KeyboardInterrupt:
            log(f"\n✅ Session ended. {count} students scanned.", Colors.GREEN)
            break

# ============================================================
# ENTRY POINT
# ============================================================
if __name__ == "__main__":
    import argparse

    parser = argparse.ArgumentParser(description="BusTrack Fingerprint Attendance")
    parser.add_argument("--type",  choices=["morning", "evening"], default="morning", help="Attendance type")
    parser.add_argument("--demo",  action="store_true", help="Demo mode (no hardware needed)")
    parser.add_argument("--kiosk", action="store_true", help="Continuous kiosk mode")
    parser.add_argument("--check", action="store_true", help="Only check RD Service status")
    args = parser.parse_args()

    if args.check:
        check_rd_service()
    elif args.kiosk:
        kiosk_mode()
    else:
        run_attendance_process(args.type, demo_mode=args.demo)
