# AfriCrew — Crew Resume Builder Specification (8-Tab Mobile Guide)

**Target:** React Native Mobile App (`AfricrewApp`)  
**Backend APIs:**
- **Load Profile:** `GET /api/v1/crew/profile`
- **Save Draft / Tab:** `POST /api/v1/crew/profile` (`multipart/form-data`)
- **Username Check:** `GET /api/check-username?username=...`
- **Categories & Skills Lookup:** `GET /api/v1/categories-with-skills`
- **Final Submit for Admin Review:** `POST /api/v1/crew/submit-review-request`

---

## Global Behavior Across All 8 Tabs
- **Draft Saving:** Each tab has **Save** (stays on current tab) and **Save & Next** (saves via `POST /api/v1/crew/profile` and advances to the next tab).
- **Post-Login Routing:** If `!is_onboarded` or `status === 'pending'` with `!submitted_for_review_at`, open this 8-tab Resume Builder.

---

## Tab 1: Personal
| Field (DB Key) | Input Type | Required / Optional | Validation & Functionality |
|---|---|---|---|
| `full_name`, `first_name`, `last_name` | Text | **Required** | Legal name; `string|max:255` |
| `username` | Text | **Required** | Unique slug; live check via `GET /api/check-username` |
| `email` | Email | **Required** | Read-only if verified / registered |
| `phone` | Phone | **Required** | Verified via OTP (`/api/v1/phone/send-otp`) |
| `date_of_birth` | Date Picker | Optional | `date|before:today` |
| `gender` | Select | Optional | `Male`, `Female`, `Other` |
| `city`, `state`, `country` | Select / Text | **Required** (`city`, `country`) | Primary working location |
| `preferred_locations`, `other_cities` | Multi-select | Optional | Additional cities willing to work in |
| `languages` | Multi-select | Optional | Spoken languages array |
| `social_links` | Key-Value / URLs | Optional | Instagram, YouTube, LinkedIn, X/Twitter URLs |

---

## Tab 2: About
| Field (DB Key) | Input Type | Required / Optional | Validation & Functionality |
|---|---|---|---|
| `category` | Select | **Required** | Primary crew role (from `/api/v1/categories-with-skills`) |
| `about` | Textarea | **Required** | Bio / introduction shown on public profile |
| `experience_summary` | Textarea | Optional | Short career summary |
| `highlight_quote` | Text | Optional | Featured tagline on profile card |
| `my_update` | Text | Optional | Latest status update |
| `lets_connect` | Toggle / Text | Optional | Open-to-connect note |

---

## Tab 3: Qualifications
| Field (DB Key) | Input Type | Required / Optional | Validation & Functionality |
|---|---|---|---|
| `skills` | Multi-select | **Required** | Dynamic skills filtered by `category` |
| `featured_skills` | Multi-select | Optional | Top highlighted skills |
| `expertises`, `services` | Multi-select / Tags | Optional | Specific event services offered |
| `experience_years` | Number | Optional | Total years of experience (`numeric|min:0`) |
| `experience_records` | Repeater | Optional | Past events/roles (`role`, `company`, `year`) |
| `education` | Repeater | Optional | `institution`, `degree`, `year` |
| `show_education_on_cv` | Toggle | Optional | Controls whether education renders on public CV |
| `referees` | Repeater | Optional | `name`, `email`, `phone`, `relationship` — **triggers consent email** via `RefereeConsentController` |

---

## Tab 4: Portfolio
| Field (DB Key) | Input Type | Required / Optional | Validation & Functionality |
|---|---|---|---|
| `profile_photo` | Image Upload | **Required** | `image|mimes:jpg,jpeg,png,webp|max:5120` |
| `cover_photo` | Image Upload | Optional | `image|mimes:jpg,jpeg,png,webp|max:5120` |
| `gallery_photos` | Multi-Image Upload | Optional | Portfolio event photos array |
| `resume` | File Upload | Optional | PDF/DOC/DOCX (`max:10240`) |
| `government_id` | File / Image Upload | **Conditionally Required** (for KYC) | National ID / Passport for admin verification |

---

## Tab 5: Attire
| Field (DB Key) | Input Type | Required / Optional | Validation & Functionality |
|---|---|---|---|
| `uniform` | JSON / Select | Optional | Uniform sizes (shirt/blazer/shoe size) & attire readiness |

---

## Tab 6: Journey
| Field (DB Key) | Input Type | Required / Optional | Validation & Functionality |
|---|---|---|---|
| `journey_blogs` | Repeater | Optional | Career milestones / stories (`title`, `story`, `date`, `image`) |

---

## Tab 7: Rates
| Field (DB Key) | Input Type | Required / Optional | Validation & Functionality |
|---|---|---|---|
| `currency` | Select | **Required** | Default `KES` / `USD` / `NGN` |
| `rate_type` | Select | **Required** | `Hourly`, `Half Day`, `Full Day`, `Per Event` |
| `hourly_rate`, `half_day_rate`, `full_day_rate`, `one_day_rate`, `two_day_rate`, `rehearsal_rate` | Number | **Required** (at least base rate) | `numeric|min:0` |
| `working_hours` | Text / Number | Optional | Standard shift hours (e.g. `8`) |
| `rehearsal_option` | Toggle / Select | Optional | Whether rehearsal rate applies |
| `has_multi_day_discount`, `multi_day_discount_pct`, `multi_day_min_days` | Toggle / Number | Optional | Auto-discount for multi-day bookings |
| `booking_policy` | Textarea | Optional | Cancellation / travel terms |

---

## Tab 8: Review & Submit
- **Read-Only Summary:** Displays completion % and previews all 7 tabs.
- **Submit Action:** Calls `POST /api/v1/crew/submit-review-request` → sets `submitted_for_review_at = now()`, keeps `status = 'pending'`, and moves the Crew user to the **Under Admin Review** screen.
