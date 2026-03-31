#!/usr/bin/env python3
"""
============================================================
BusTrack – Simple Attendance Test Script
File: python/test_attendance.py

PURPOSE: Test the PHP API without fingerprint hardware.
Sends a direct POST request to mark attendance.
============================================================
"""

import requests
import json
from datetime import datetime

# ---- Config ----
API_URL = "http://localhost/bus-attendance/backend/api/attendance.php"

def test_mark_attendance(student_id: str, att_type: str):
    """Test marking attendance via API"""
    print(f"\n[TEST] Marking {att_type} attendance for {student_id}")
    print(f"[TEST] URL: {API_URL}")
    print(f"[TEST] Time: {datetime.now().strftime('%H:%M:%S')}")

    try:
        response = requests.post(
            API_URL,
            data={
                "student_id": student_id,
                "type": att_type,
                "pid_data": "TEST_MANUAL_ENTRY"
            },
            timeout=10
        )

        print(f"[TEST] Status: {response.status_code}")

        try:
            result = response.json()
            print(f"[TEST] Response:")
            print(json.dumps(result, indent=2))

            if result.get("success"):
                print(f"\n✅ SUCCESS: {att_type.upper()} attendance marked for {result.get('student_name', student_id)}")
                print(f"   Time: {result.get('time', 'N/A')}")
                print(f"   SMS Sent: {result.get('sms_sent', False)}")
            else:
                print(f"\n❌ FAILED: {result.get('message', 'Unknown error')}")

        except json.JSONDecodeError:
            print(f"[TEST] Raw response: {response.text[:300]}")

    except requests.exceptions.ConnectionError:
        print("\n❌ CONNECTION ERROR: PHP server not running?")
        print(f"   Make sure Apache/XAMPP is running and accessible at:")
        print(f"   {API_URL}")
    except Exception as e:
        print(f"\n❌ ERROR: {e}")

def test_get_attendance(student_id: str):
    """Test fetching attendance records"""
    print(f"\n[TEST] Fetching attendance for {student_id}")
    try:
        response = requests.get(API_URL, params={"student_id": student_id}, timeout=10)
        print(f"[TEST] Status: {response.status_code}")
        result = response.json()
        print(json.dumps(result, indent=2))
    except Exception as e:
        print(f"❌ ERROR: {e}")

if __name__ == "__main__":
    print("=" * 50)
    print("  BusTrack API Test Script")
    print("=" * 50)

    # Run tests
    test_mark_attendance("23UCA137", "morning")
    test_mark_attendance("23UCS118", "evening")
    test_get_attendance("23UCA137")

    print("\n[TEST] All tests complete!")
