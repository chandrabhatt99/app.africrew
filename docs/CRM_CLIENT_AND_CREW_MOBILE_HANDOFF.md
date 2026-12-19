# AfriCrew CRM — Client & Crew Mobile Developer Handoff Specification

**CRM Repository:** `c:\Users\RentEz\Desktop\projects\africrew`  
**Base URL:** `https://app.africrew.com`  
**Auth Mechanism:** Laravel Sanctum (`Authorization: Bearer <token>`)

---

## 1. High-Level Architecture & Differences

| Dimension | Crew Flow (`Professional`) | Client Flow (`User`) |
|---|---|---|
| **Primary Model** | `App\Models\Professional` | `App\Models\User` |
| **Entry Points** | `/api/v1/crew/register`, `/api/v1/crew/login`, `/api/v1/crew/google-login`, `/api/v1/crew/linkedin-login` | `/api/v1/client/register`, `/api/v1/client/login`, `/api/v1/client/google-login`, `/api/v1/client/linkedin-login` |
| **Onboarding Steps** | Multi-tab profile: Personal → About → Qualifications → Portfolio → Attire → Journey → Rates → Review & Submit | Single-step registration + immediate access to Crew Discovery & Event Booking |
| **Approval Gate** | **Required** (`pending` → `submitted_for_review_at` → `approved` / `rejected` + interview & referee consent) | **None** (active immediately upon registration) |
| **Default Status** | `status = 'pending'`, `is_public = false`, `is_onboarded = false` | `is_admin = false` |
| **Wallet / Payouts** | `wallet_pending`, `wallet_balance`, `wallet_withdrawn`, `payment_details` | Pays into Escrow via M-Pesa STK Push or Paystack |

---

## 2. Flowcharts (Mermaid.js)

### Crew Creation & Onboarding Flowchart

```mermaid
flowchart TD
    A["Crew Register / Social Login"] --> B["Account Created (status: pending, is_public: false)"]
    B --> C["Complete Profile Tabs (Personal, About, Qualifications, Portfolio, Attire, Journey, Rates)"]
    C --> D{"Save Draft or Submit?"}
    D -- "Save Draft" --> C
    D -- "Submit for Review" --> E["submitted_for_review_at = now()"]
    E --> F{"Admin Review & Interview"}
    F -- "Rejected" --> G["status = rejected (Edit & Resubmit)"]
    G --> C
    F -- "Approved" --> H["status = approved, is_public = true"]
    H --> I["Visible to Clients & Eligible for Gigs"]
```

### Client Creation & Onboarding Flowchart

```mermaid
flowchart TD
    A["Client Register / Google / LinkedIn / Phone OTP"] --> B["User Created (is_admin: false)"]
    B --> C["Browse Categories & Approved Crew"]
    C --> D["Submit Event Enquiry / Booking Request"]
    D --> E["Receive Crew Quotations / Proposals"]
    E --> F{"Accept or Counteroffer?"}
    F -- "Counter" --> E
    F -- "Accept" --> G["Pay Escrow Deposit (M-Pesa / Paystack)"]
    G --> H["Sign Engagement Contract (Client & Crew)"]
    H --> I["Job Execution & Milestone Payouts"]
    I --> J["Completion & Client Review"]
```

---

## 3. Step-by-Step Field & Validation Matrix

### A. Crew Registration & Profile (`Professional`)
*Sources:* `app/Models/Professional.php`, `app/Http/Controllers/ProfessionalDashboardController.php`, `app/Http/Controllers/Api/CrewMobileController.php`, `resources/views/professional/profile.blade.php`

| Tab / Step | Field / DB Key | Input Type | Required / Optional | Notes & Options |
|---|---|---|---|---|
| **Auth** | `full_name` / `first_name`, `last_name` | Text | **Required** | Legal name |
| **Auth** | `email` | Email | **Required** | Unique in `professionals` |
| **Auth** | `phone` | Phone | **Required** | Verified via `/api/v1/phone/send-otp` |
| **Auth** | `password` | Password | **Required** (unless OAuth) | Hashed via `Hash::make` |
| **Personal** | `username` | Text | **Required** | Unique slug checked via `/api/check-username` |
| **Personal** | `date_of_birth`, `gender` | Date / Select | Optional | |
| **Personal** | `city`, `state`, `country`, `preferred_locations`, `other_cities` | Select / Multi-select | **Required** (`city`, `country`) | Working locations |
| **Personal** | `languages`, `social_links` | Multi-select / JSON | Optional | |
| **About** | `category`, `about`, `experience_summary`, `highlight_quote`, `my_update`, `lets_connect` | Select / Textarea | **Required** (`category`, `about`) | |
| **Qualifications** | `skills`, `featured_skills`, `expertises`, `services` | Multi-select | **Required** (`skills`) | Dynamic from `/api/v1/categories-with-skills` |
| **Qualifications** | `education`, `show_education_on_cv`, `experience_records`, `experience_years`, `referees` | Repeater / Toggle | Optional | Referees trigger consent email (`RefereeConsentController`) |
| **Portfolio** | `profile_photo`, `cover_photo`, `gallery_photos`, `resume`, `government_id` | File / Image | **Conditionally Required** (`government_id` for KYC) | `multipart/form-data` |
| **Attire** | `uniform` | JSON / Text | Optional | |
| **Journey** | `journey_blogs` | Repeater | Optional | |
| **Rates** | `hourly_rate`, `half_day_rate`, `full_day_rate`, `one_day_rate`, `two_day_rate`, `rehearsal_rate`, `working_hours`, `rehearsal_option`, `has_multi_day_discount`, `multi_day_discount_pct`, `multi_day_min_days`, `rate_type`, `currency`, `booking_policy` | Number / Select / Toggle | **Required** (`rate_type`, `currency`, base rate) | |

### B. Client Registration & Booking (`User` & `StaffingRequest`)
*Sources:* `app/Http/Controllers/Api/ClientMobileController.php`, `app/Http/Controllers/StaffingRequestController.php`

| Step | Field / DB Key | Input Type | Required / Optional | Notes |
|---|---|---|---|---|
| **Auth** | `name` | Text | **Required** | |
| **Auth** | `email` | Email | **Required** | Unique in `users` |
| **Auth** | `password` | Password | **Required** (unless OAuth) | Min 8 chars |
| **Booking** | `event_type`, `event_date`, `location`, `shift_duration`, `budget` | Text / Date / Number | **Required** | Creates `StaffingRequest` |

---

## 4. Business Logic, Conditions & Edge Cases

- **Crew Visibility (`is_public`):** Only crews with `status === 'approved'` and `is_public === true` appear in client discovery (`GET /api/v1/client/crew`).
- **Save Draft vs. Submit:** Saving profile tabs updates fields without changing `status`; submitting for review sets `submitted_for_review_at` (`POST /professional/submit-review-request`).
- **Side Effects:** Referee entries send consent emails (`RefereeConsentController`); OTPs use Africa's Talking (`AT_USERNAME`, `AT_API_KEY`); Escrow payments use M-Pesa STK Push / Paystack.

> **⚠️ DISCREPANCY:** `CrewVerificationAndReviewTest::test_edits_to_an_approved_profile_require_admin_review_again` currently fails (`expected 'pending', actual 'approved'`). Align whether post-approval edits should lock core fields or trigger re-approval.

---

## 5. API Contract Specification (Mobile)

Full endpoint-by-endpoint request/response payloads and Postman collection are maintained in:
- `docs/AFRICREW_MOBILE_API.md` (79+ routes)
- `docs/AfriCrew_Mobile_API.postman_collection.json`
- `docs/AFRICREW_MOBILE_INTEGRATION_GUIDE.md`
- `docs/REACT_NATIVE_WORKFLOW_AND_API_MAP.md`

---

## 6. Mobile App Implementation Checklist

- [ ] Configure Sanctum Bearer token interceptor + 401 auto-logout.
- [ ] Implement Google Sign-In (`@react-native-google-signin/google-signin`) & LinkedIn OAuth (`react-native-app-auth`).
- [ ] Build multi-step Crew Profile wizard with local draft caching and `multipart/form-data` image/document upload.
- [ ] Gate Crew gig acceptance/visibility on `status === 'approved'`.
- [ ] Wire M-Pesa STK Push polling (`GET /api/mpesa/status/{checkoutRequestId}`) & Paystack WebView checkout.
