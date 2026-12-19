# AfriCrew React Native Developer — Complete Workflow, Conditions & API Map

**Backend Base URL:** `https://app.africrew.com`  
**Auth Header:** `Authorization: Bearer <sanctum_token>` + `Accept: application/json`

---

## 1. Crew Side — Post-Login Routing Conditions & Workflow

When a Crew member logs in (`POST /api/v1/crew/login`, `google-login`, or `linkedin-login`) or launches the app, **call `GET /api/v1/crew/profile`** (or `GET /api/v1/crew/status`) and route using these exact conditions:

| Condition | Screen to Open | Allowed Actions |
|---|---|---|
| `!crew.is_onboarded` **OR** (`crew.status === 'pending'` && `!crew.submitted_for_review_at`) | **Resume Builder Wizard** (Personal → About → Qualifications → Portfolio → Attire → Journey → Rates → Review) | Save draft (`POST /api/v1/crew/profile`) or Submit for review (`POST /api/v1/crew/submit-review-request`) |
| `crew.status === 'pending'` && `crew.submitted_for_review_at != null` | **Under Admin Review Banner / Status Screen** | View status (`GET /api/v1/crew/status`), view interview details if scheduled |
| `crew.status === 'rejected'` | **Resume Builder (Edit & Resubmit)** | Fix feedback and resubmit |
| `crew.status === 'approved'` && `crew.is_public === true` | **Crew Dashboard (My Gigs)** | Full access: Shifts, Availability Calendar, Wallet, Reviews, Connect |

### Crew Screen-to-API Mapping
- **Auth & OTP:** `POST /api/v1/crew/register`, `POST /api/v1/crew/login`, `POST /api/v1/crew/google-login`, `POST /api/v1/crew/linkedin-login`, `POST /api/v1/phone/send-otp`, `POST /api/v1/phone/verify-otp`
- **Resume Builder & Lookups:** `GET /api/v1/categories-with-skills`, `GET /api/check-username`, `GET /api/v1/crew/profile`, `POST /api/v1/crew/profile`
- **Availability Calendar:** `GET /api/v1/crew/availability-calendar`, `POST /api/v1/crew/availability-calendar`
- **Shifts / Gigs:** `GET /api/v1/crew/shifts`, `POST /api/v1/crew/shifts/{id}/respond`, `POST /api/v1/crew/shifts/{id}/check-in`, `POST /api/v1/crew/shifts/{id}/complete`
- **Contracts:** `POST /api/v1/contracts/{id}/sign-post-payment`
- **Reviews:** `POST /api/v1/crew/reviews/{id}/respond`, `POST /api/v1/crew/reviews/{id}/report`
- **Wallet & Payouts:** `GET /api/v1/crew/wallet`, `GET /api/v1/crew/wallet/transactions`, `POST /api/v1/crew/wallet/payout-method`, `POST /api/v1/crew/wallet/withdraw`
- **Connect & Support:** `GET /api/v1/messages/groups`, `GET /api/v1/messages/complaints`, `GET /api/v1/crew/support/tickets`, `POST /api/v1/crew/support/tickets`

---

## 2. Client Side — Workflow & Screen-to-API Mapping

Clients have **no approval gate** — after login/registration they go straight to **Home / Browse Crew**:

1. **Auth & OTP:** `POST /api/v1/client/register`, `POST /api/v1/client/login`, `POST /api/v1/client/google-login`, `POST /api/v1/client/linkedin-login`
2. **Browse Approved Crew:** `GET /api/v1/categories-with-skills`, `GET /api/v1/client/crew` *(returns only `status === 'approved'` & `is_public === true`)*
3. **Create Event Enquiry / Booking:** `POST /api/v1/client/bookings`
4. **Quotations & Negotiation:** `GET /api/v1/client/bookings`, `GET /api/v1/client/bookings/{id}` *(negotiation only appears after a quotation/proposal exists)*
5. **Escrow Payment:**
   - **M-Pesa STK Push:** `POST /api/mpesa/stk-push` → poll `GET /api/mpesa/status/{checkoutRequestId}`
   - **Paystack:** `POST /payments/paystack/initialize` → WebView → `GET /payments/paystack/status/{reference}`
6. **Post-Payment Contract Signing:** `POST /api/v1/contracts/{id}/sign-post-payment` *(both Client and Crew must sign)*
7. **Completion & Review:** Client rates crew after job completion.

---

## 3. Pending Backend APIs
**None** — all 79+ core routes plus the 7 mobile parity endpoints (`availability-calendar`, `sign-post-payment`, `reviews/respond`, `reviews/report`, `messages/groups`, `messages/complaints`) are now implemented in `africrew`.
