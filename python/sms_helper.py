#!/usr/bin/env python3
"""
============================================================
BusTrack – SMS Notification Helper
File: python/sms_helper.py

Supports:
  - Fast2SMS (India, recommended)
  - Twilio (International)

Usage:
  from sms_helper import send_sms
  send_sms("+919876543210", "Your child boarded the bus.")
============================================================
"""

import requests
import json
from datetime import datetime

# ---- Choose your SMS provider ----
SMS_PROVIDER = "fast2sms"   # Options: "fast2sms" | "twilio"

# ---- Fast2SMS Config (India) ----
FAST2SMS_API_KEY = "YOUR_FAST2SMS_API_KEY"  # Get from fast2sms.com

# ---- Twilio Config ----
TWILIO_ACCOUNT_SID = "YOUR_TWILIO_ACCOUNT_SID"
TWILIO_AUTH_TOKEN  = "YOUR_TWILIO_AUTH_TOKEN"
TWILIO_FROM_NUMBER = "+1XXXXXXXXXX"  # Your Twilio number


def send_sms(phone: str, message: str) -> dict:
    """
    Send SMS using the configured provider.
    Returns: dict with success, message, response
    """
    phone = clean_phone(phone)
    print(f"[SMS] Sending to {phone}: {message[:60]}...")

    if SMS_PROVIDER == "fast2sms":
        return _send_fast2sms(phone, message)
    elif SMS_PROVIDER == "twilio":
        return _send_twilio(phone, message)
    else:
        return {"success": False, "error": "Unknown SMS provider"}


def clean_phone(phone: str) -> str:
    """Remove non-digits and ensure country code."""
    digits = ''.join(c for c in phone if c.isdigit())
    if len(digits) == 10:
        digits = '91' + digits   # Add India country code
    return digits


def _send_fast2sms(phone: str, message: str) -> dict:
    """
    Send via Fast2SMS Quick/Transactional route.
    Get API key: https://www.fast2sms.com/
    """
    url = "https://www.fast2sms.com/dev/bulkV2"
    headers = {
        "authorization": FAST2SMS_API_KEY,
        "Content-Type": "application/json"
    }
    payload = {
        "route":    "q",         # 'q' = Quick route (no DLT needed for testing)
        "message":  message,
        "language": "english",
        "flash":    0,
        "numbers":  phone
    }

    try:
        resp = requests.post(url, json=payload, headers=headers, timeout=10)
        data = resp.json()
        success = data.get("return", False) is True
        print(f"[SMS] Fast2SMS: {'✅ Sent' if success else '❌ Failed'}")
        return {"success": success, "response": data}
    except Exception as e:
        print(f"[SMS] Fast2SMS error: {e}")
        return {"success": False, "error": str(e)}


def _send_twilio(phone: str, message: str) -> dict:
    """
    Send via Twilio REST API.
    Get credentials: https://www.twilio.com/
    """
    from base64 import b64encode
    url = f"https://api.twilio.com/2010-04-01/Accounts/{TWILIO_ACCOUNT_SID}/Messages.json"
    auth = b64encode(f"{TWILIO_ACCOUNT_SID}:{TWILIO_AUTH_TOKEN}".encode()).decode()
    payload = {
        "From": TWILIO_FROM_NUMBER,
        "To":   f"+{phone}",
        "Body": message
    }
    try:
        resp = requests.post(url, data=payload, headers={"Authorization": f"Basic {auth}"}, timeout=10)
        data = resp.json()
        success = resp.status_code in [200, 201]
        print(f"[SMS] Twilio: {'✅ Sent' if success else '❌ Failed'} — SID: {data.get('sid','N/A')}")
        return {"success": success, "response": data}
    except Exception as e:
        print(f"[SMS] Twilio error: {e}")
        return {"success": False, "error": str(e)}


# ---- Pre-built message templates ----
def msg_morning_board(student_name: str, time_str: str = None) -> str:
    t = time_str or datetime.now().strftime("%I:%M %p")
    return f"Dear Parent, {student_name} has boarded the MORNING school bus at {t}. Have a great day! - BusTrack"

def msg_evening_board(student_name: str, time_str: str = None) -> str:
    t = time_str or datetime.now().strftime("%I:%M %p")
    return f"Dear Parent, {student_name} has boarded the EVENING bus at {t} and is on the way home. - BusTrack"

def msg_morning_absent(student_name: str) -> str:
    return f"ALERT: {student_name} did NOT board the morning school bus today. Please contact school. - BusTrack"

def msg_evening_missing(student_name: str) -> str:
    return f"URGENT: {student_name} boarded the morning bus but has NOT boarded the evening bus. Please verify immediately. - BusTrack"

def msg_full_absent(student_name: str) -> str:
    return f"INFO: {student_name} was absent from the school bus today. Contact school if unexpected. - BusTrack"


if __name__ == "__main__":
    # Quick test (demo mode)
    print("=" * 50)
    print("  BusTrack SMS Helper - Test")
    print("=" * 50)
    print()
    print("Message templates preview:")
    print()
    print(msg_morning_board("Arjun Mehta"))
    print(msg_evening_board("Arjun Mehta"))
    print(msg_morning_absent("Priya Sharma"))
    print(msg_evening_missing("Ravi Kumar"))
    print(msg_full_absent("Anjali Patel"))
    print()
    print("To send a real SMS, set your API key and call send_sms()")
