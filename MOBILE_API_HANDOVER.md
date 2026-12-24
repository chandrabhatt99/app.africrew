# AfriCrew Mobile API Handover (React Native)

This document summarizes the **Mail, Messaging, Phone OTP, and Third-Party API integrations** for the AfriCrew React Native (Client & Crew) mobile applications.

---

## 1. Authentication & Common Headers

Protected mobile endpoints use a Bearer token issued on login/registration (`api_token` stored as SHA-256 on `users` or `professionals`):

```http
Accept: application/json
Content-Type: application/json
Authorization: Bearer <API_TOKEN>
```

> For endpoints with file uploads (`attachment`), use `Content-Type: multipart/form-data`.

---

## 2. Mail, Messaging & Phone OTP APIs

### A. In-App Direct Messaging

#### 1. Client Send Message to Crew
- **Endpoint:** `POST /api/v1/client/messages`
- **Auth:** Required (`Bearer <client_token>`)
- **Request Body (`application/json` or `multipart/form-data`):**
  ```json
  {
    "professional_id": 12,
    "staffing_request_id": 45,
    "message": "Hello, are you available for sound check at 8 AM?"
  }
  ```
  *(You may pass `receiver_id` (`users.id`), `professional_id` (`professionals.id`), or `staffing_request_id`. Either `message` or `attachment` is required.)*
- **Success Response (`201 Created`):**
  ```json
  {
    "status": true,
    "message": "Message sent successfully.",
    "data": {
      "id": 101,
      "sender_id": 5,
      "receiver_id": 18,
      "message": "Hello, are you available for sound check at 8 AM?",
      "attachment_url": null,
      "created_at": "2026-12-23T09:30:00+00:00"
    }
  }
  ```
- **Error Responses:**
  - `401`: `{ "status": false, "message": "Unauthenticated." }`
  - `422`: `{ "status": false, "errors": { "message": ["The message field is required when attachment is not present."] } }`

#### 2. Crew Send Message to Client
- **Endpoint:** `POST /api/v1/crew/messages`
- **Auth:** Required (`Bearer <crew_token>`)
- **Request Body:**
  ```json
  {
    "receiver_id": 5,
    "staffing_request_id": 45,
    "message": "Confirmed, I will be on site by 7:45 AM."
  }
  ```
- **Success Response (`201 Created`):** Same shape as Client Send Message (`status: true`, `data: { ... }`).

#### 3. Crew Propose Custom Rate / Quotation
- **Endpoint:** `POST /api/v1/crew/messages/propose-rate`
- **Auth:** Required (`Bearer <crew_token>`)

#### 4. Fetch Conversations
- **Client:** `GET /api/v1/client/messages`
- **Crew:** `GET /api/v1/crew/messages`

---

### B. Transactional Email Actions

#### 1. Crew Send Quick Bid / Pitch Email
- **Endpoint:** `POST /api/v1/crew/bids/send`
- **Auth:** Required (`Bearer <crew_token>`)
- **Request Body:**
  ```json
  {
    "recipient_name": "Sarah Events",
    "recipient_email": "sarah@events.co.ke",
    "gig_title": "Nairobi Tech Gala",
    "note": "Experienced FOH sound engineer available with verified CV."
  }
  ```
- **Success Response (`200 OK`):**
  ```json
  {
    "status": true,
    "message": "Bid email and verified profile sent successfully."
  }
  ```
- **Error Responses:**
  - `422`: `{ "status": false, "message": "Validation errors occurred.", "errors": { ... } }`
  - `500`: `{ "status": false, "message": "Failed to send bid email. Please try again later." }`

#### 2. Resend Referee Verification Email (Crew)
- **Endpoint:** `POST /api/v1/crew/profile/referees/{index}/resend`
- **Auth:** Required (`Bearer <crew_token>`)

#### 3. Forgot Password & Reset Password Emails
- **Client:** `POST /api/v1/client/forgot-password` & `POST /api/v1/client/reset-password`
- **Crew:** `POST /api/v1/crew/forgot-password` & `POST /api/v1/crew/reset-password`
- **Request Body (`forgot-password`):**
  ```json
  { "email": "user@example.com" }
  ```

---

### C. Phone Registration OTP (SMS)

Rate-limited to `5` requests per minute (`throttle:5,1`).

#### 1. Send Registration OTP
- **Endpoint:** `POST /api/v1/auth/phone/send-otp`
- **Auth:** Public
- **Request Body (`type: "client"`):**
  ```json
  {
    "type": "client",
    "name": "Jane Doe",
    "email": "jane@example.com",
    "phone_country_iso2": "KE",
    "phone": "+254712345678",
    "company_name": "Events Ltd",
    "password": "StrongPassword1!",
    "password_confirmation": "StrongPassword1!"
  }
  ```
  *(For `type: "crew"`, include `full_name`, `username`, `category`, `email`, `phone_country_iso2`, `phone`, `password`, `password_confirmation`, `terms: true`.)*
- **Success Response (`200 OK`):**
  ```json
  {
    "success": true,
    "message": "Verification code sent via SMS.",
    "phone": "+254712345678",
    "phone_masked": "+2547 •••• 5678"
  }
  ```

#### 2. Verify Registration OTP
- **Endpoint:** `POST /api/v1/auth/phone/verify-otp`
- **Auth:** Public
- **Request Body:**
  ```json
  {
    "type": "client",
    "phone": "+254712345678",
    "otp": "123456"
  }
  ```
- **Success Response (`200 OK`):**
  ```json
  {
    "success": true,
    "message": "Mobile number verified and Client account created successfully!",
    "token": "<API_TOKEN>",
    "token_type": "Bearer",
    "user": { "id": 10, "name": "Jane Doe", "email": "jane@example.com", "role": "client" }
  }
  ```
  *(For `type: "crew"`, returns `crew` object instead of `user`.)*

#### 3. Resend Registration OTP
- **Endpoint:** `POST /api/v1/auth/phone/resend-otp`
- **Auth:** Public
- **Request Body:**
  ```json
  {
    "type": "client",
    "phone": "+254712345678"
  }
  ```

---

## 3. Third-Party Integrations Summary

| Service | Purpose | Integration Mode | Backend Env Vars (Placeholder Names) | Client-Side RN Config / Keys |
| :--- | :--- | :--- | :--- | :--- |
| **Google OAuth (OpenID Connect)** | Social Sign-In (`client` & `crew`) | **RN SDK -> Laravel API** (`POST /api/v1/{role}/google-login`) | `GOOGLE_CLIENT_ID`, `GOOGLE_CLIENT_SECRET`, `GOOGLE_REDIRECT_URI` | `GOOGLE_WEB_CLIENT_ID` (pass as `webClientId` in `@react-native-google-signin/google-signin` to obtain `id_token`) |
| **LinkedIn OAuth (OpenID Connect)** | Social Sign-In (`client` & `crew`) | **RN OAuth -> Laravel API** (`POST /api/v1/{role}/linkedin-login`) | `LINKEDIN_CLIENT_ID`, `LINKEDIN_CLIENT_SECRET`, `LINKEDIN_REDIRECT_URI` | `LINKEDIN_CLIENT_ID`, registered mobile `redirect_uri`, scopes `openid profile email` |
| **Paystack** | Card / Online Checkout & Webhooks | **RN SDK/WebView + Laravel Backend** (`POST /api/paystack/webhook`) | `PAYSTACK_PUBLIC_KEY`, `PAYSTACK_SECRET_KEY`, `PAYSTACK_PAYMENT_URL`, `PAYSTACK_CURRENCY`, `PAYSTACK_MERCHANT_EMAIL` | `PAYSTACK_PUBLIC_KEY` (never embed `PAYSTACK_SECRET_KEY` in RN) |
| **Safaricom M-Pesa (Daraja)** | STK Push & B2C Crew Payouts | **Via Laravel Backend API Only** (`POST /api/mpesa/stkpush`, `GET /api/mpesa/status/{checkoutRequestId}`) | `MPESA_ENV`, `MPESA_CONSUMER_KEY`, `MPESA_CONSUMER_SECRET`, `MPESA_SHORTCODE`, `MPESA_PASSKEY`, `MPESA_TRANSACTION_TYPE`, `MPESA_CALLBACK_URL`, `MPESA_B2C_*` | None |
| **Africa's Talking (Primary SMS)** | Registration OTP & Transactional SMS | **Via Laravel Backend API Only** (`POST /api/v1/auth/phone/send-otp`) | `SMS_DEFAULT_PROVIDER`, `SMS_ENABLED`, `SMS_SENDER_ID`, `AT_USERNAME`, `AT_API_KEY` | None |
| **Twilio (Fallback SMS Driver)** | Optional SMS Driver (`config/sms.php`) | **Via Laravel Backend API Only** | `TWILIO_SID`, `TWILIO_AUTH_TOKEN`, `TWILIO_NUMBER` | None |
| **Zoho Mail (SMTP)** | Transactional & Bid Emails | **Via Laravel Backend API Only** | `MAIL_MAILER`, `MAIL_HOST`, `MAIL_PORT`, `MAIL_USERNAME`, `MAIL_PASSWORD`, `MAIL_ENCRYPTION`, `MAIL_FROM_ADDRESS` | None |
| **WhatsApp (`wa.me` link)** | Support chat link in web footer | **Deep Link Only** (no WhatsApp Cloud API in backend) | N/A | Optional `Linking.openURL('https://wa.me/<SUPPORT_NUMBER>')` |

---

## 4. Legal Documents APIs (Terms & Privacy Policy)

Public endpoints (no auth token required) parsed directly from the canonical web legal pages:

- **Summary / Links:** `GET /api/v1/legal`
- **Terms & Conditions:** `GET /api/v1/terms-conditions` (alias: `GET /api/v1/terms`)
- **Privacy Policy:** `GET /api/v1/privacy-policy` (alias: `GET /api/v1/privacy`)

**Sample Response (`200 OK`):**
```json
{
  "status": true,
  "document": {
    "type": "terms_and_conditions",
    "title": "Platform Terms & Conditions",
    "version": "2.1",
    "effective_date": "2026-09-28",
    "summary": "These Terms govern your use of AfriCrew’s website...",
    "company": {
      "name": "AfriCrew Limited",
      "registration_number": "PVT-VQ1EBZPZ",
      "support_email": "support@africrew.com",
      "legal_email": "legal@africrew.com"
    },
    "web_url": "https://app.africrew.com/terms-conditions",
    "sections_count": 27,
    "sections": [
      {
        "id": "sec-1",
        "number": "1",
        "title": "Who we are and what we provide",
        "content": "...",
        "html": "<p>...</p>"
      }
    ],
    "full_text": "...",
    "full_html": "..."
  }
}
```

---

## 5. Firebase Push Notifications (FCM)

The backend uses **Firebase Cloud Messaging (FCM HTTP v1)** (`project_id`: `africrew`, Android package: `com.africrewapp`).

### Register Device FCM Token (After Login / Token Refresh)
- **Client:** `POST /api/v1/client/device-token` (`Bearer <client_token>`)
- **Crew:** `POST /api/v1/crew/device-token` (`Bearer <crew_token>`)
- **Request Body:**
  ```json
  {
    "fcm_token": "<firebase_device_registration_token>",
    "platform": "android",
    "device_name": "Samsung Galaxy S24"
  }
  ```
- **Success Response (`200 OK`):**
  ```json
  {
    "status": true,
    "message": "Device FCM token registered successfully.",
    "device_token_id": 1,
    "firebase_configured": true
  }
  ```

### Unregister Device FCM Token (On Logout)
- **Client:** `DELETE /api/v1/client/device-token`
- **Crew:** `DELETE /api/v1/crew/device-token`
- **Request Body:**
  ```json
  { "fcm_token": "<firebase_device_registration_token>" }
  ```

### Test Push Endpoint
- **Client:** `POST /api/v1/client/notifications/test-push`
- **Crew:** `POST /api/v1/crew/notifications/test-push`

---

## 6. Environment & Setup Checklist for React Native

1. **Google Sign-In:**
   - Configure `GOOGLE_WEB_CLIENT_ID` as `webClientId` in Google Sign-In SDK so `idToken` is returned.
   - Add Android SHA-1 / SHA-256 fingerprints and iOS Bundle ID in Google Cloud Console.
2. **LinkedIn Sign-In:**
   - Register the mobile app's deep-link `redirect_uri` in LinkedIn Developer Portal under **Authorized redirect URLs for your app**.
   - Ensure the **Sign In with LinkedIn using OpenID Connect** product is enabled on the LinkedIn app.
3. **Paystack & M-Pesa:**
   - Never store `PAYSTACK_SECRET_KEY` or `MPESA_*` credentials in the mobile bundle.
   - For M-Pesa STK Push, call `POST /api/mpesa/stkpush` and poll `GET /api/mpesa/status/{checkoutRequestId}` until completed.
4. **Realtime & Storage Notes:**
   - `BROADCAST_CONNECTION` is currently `log` and `FILESYSTEM_DISK` is `local` (no Pusher/Reverb or S3 configured yet). Use API polling for chat/notifications and standard `multipart/form-data` uploads to Laravel endpoints.
