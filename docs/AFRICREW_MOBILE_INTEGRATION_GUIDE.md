# AfriCrew Mobile App — Complete API & Integration Guide

**Base URL:** `https://app.africrew.com`  
**Full Endpoint Reference (79+ routes):** `docs/AFRICREW_MOBILE_API.md`  
**Postman Collection:** `docs/AfriCrew_Mobile_API.postman_collection.json`

---

## 1. Authentication & Social Integrations

All protected endpoints use **Laravel Sanctum** Bearer tokens:
```http
Authorization: Bearer <token>
Accept: application/json
Content-Type: application/json
```

### A. Email / Phone + Password & OTP
- **Client:** `POST /api/v1/client/register`, `POST /api/v1/client/login`, `POST /api/v1/client/logout`
- **Crew:** `POST /api/v1/crew/register`, `POST /api/v1/crew/login`, `POST /api/v1/crew/logout`
- **Phone OTP (Africa's Talking SMS):**
  1. `POST /api/v1/phone/send-otp` (`phone`)
  2. `POST /api/v1/phone/verify-otp` (`phone`, `otp`)
  - *Backend `.env`:* `AT_USERNAME`, `AT_API_KEY`, `SMS_SENDER_ID`

### B. Google OAuth 2.0
- **Endpoints:** `POST /api/v1/client/google-login`, `POST /api/v1/crew/google-login`
- **Mobile Flow (`@react-native-google-signin/google-signin`):**
  1. Configure `GoogleSignin.configure({ webClientId: GOOGLE_WEB_CLIENT_ID })`.
  2. Sign in on device to get `idToken`.
  3. Send `{ "id_token": "..." }` to `/api/v1/client/google-login` or `/api/v1/crew/google-login`.
  4. Backend verifies the token, creates/finds the user, and returns `{ token, user/crew }`.

### C. LinkedIn Login (OpenID Connect)
- **Endpoints:** `POST /api/v1/client/linkedin-login`, `POST /api/v1/crew/linkedin-login`
- **Mobile Flow (`react-native-app-auth`):**
  1. Open LinkedIn OAuth (`openid`, `profile`, `email`) with your `LINKEDIN_CLIENT_ID` and redirect URI (e.g. `africrew://linkedin-callback`).
  2. Send `{ "code": "...", "redirect_uri": "..." }` (or `{ "access_token": "..." }`) to the endpoint.
  3. Backend exchanges `code` at `https://www.linkedin.com/oauth/v2/accessToken`, fetches `https://api.linkedin.com/v2/userinfo`, and returns `{ token, user/crew }`.
  - *Backend `.env`:* `LINKEDIN_CLIENT_ID`, `LINKEDIN_CLIENT_SECRET`

---

## 2. Payment & Escrow Integrations

### A. M-Pesa (Safaricom Daraja STK Push)
- **Initiate Payment:** `POST /api/mpesa/stk-push` (`phone`, `amount`, `staffing_request_id` optional)
- **Check Status:** `GET /api/mpesa/status/{checkoutRequestId}`
- **Callback (Server-to-Server):** `POST /api/mpesa/stk-callback`
- **How it works in Mobile App:**
  1. Call `POST /api/mpesa/stk-push` with the client's phone (`2547...`) and amount.
  2. Save `checkout_request_id` from the response; user enters M-Pesa PIN on their phone.
  3. Poll `GET /api/mpesa/status/{checkoutRequestId}` every 3–5 seconds until `status` is completed/failed.

### B. Paystack (Card / Bank / Mobile Money)
- **Initialize:** `POST /payments/paystack/initialize` (returns `authorization_url` and `reference`)
- **Verify / Status:** `GET /payments/paystack/status/{reference}`
- **Webhook (Server-to-Server):** `POST /api/paystack/webhook`
- **How it works in Mobile App:**
  1. Open `authorization_url` in an in-app `WebView` or browser.
  2. On redirect/close, call `GET /payments/paystack/status/{reference}` to confirm payment.

---

## 3. Core Mobile App Workflows

### Client Journey
1. **Browse Categories & Crew:** `GET /api/v1/categories-with-skills`, `GET /api/v1/client/crew`
2. **Create Booking / Event Enquiry:** `POST /api/v1/client/bookings`
3. **Review Quotations & Negotiate:** `GET /api/v1/client/bookings/{id}`, respond to proposals
4. **Pay Escrow:** `POST /api/mpesa/stk-push` or Paystack initialize
5. **View Contracts & Sign:** Contract endpoints
6. **Leave Review:** Submit rating after job completion

### Crew Journey
1. **Profile & KYC:** `GET /api/v1/crew/profile`, `POST /api/v1/crew/profile`
2. **Manage Availability & Shifts:** `GET /api/v1/crew/shifts`, `POST /api/v1/crew/shifts/{id}/respond`, `check-in`, `complete`
3. **Wallet & Withdrawals:** `GET /api/v1/crew/wallet`, `GET /api/v1/crew/wallet/transactions`, `POST /api/v1/crew/wallet/payout-method`, `POST /api/v1/crew/wallet/withdraw`
4. **Support Tickets:** `GET /api/v1/crew/support/tickets`, `POST /api/v1/crew/support/tickets`
