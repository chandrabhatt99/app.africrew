# AfriCrew Mobile API Collection (Client & Crew)

**Base URL:** `https://app.africrew.com` (`{{base_url}}`)

**Authentication:** Endpoints marked `Bearer Token (Sanctum)` require header:
```
Authorization: Bearer <token>
Accept: application/json
```

---

## Auth & Shared (4 endpoints)

### `GET /api/check-username`
- **Auth:** Public

| Field | Requirement | Type | Validation Rules |
|---|---|---|---|
| `full_name` | **Required** | `string` | `['required', 'string', 'max:150']` |
| `username` | **Required** | `string` | `['required', 'string', 'max:100', 'regex:/^[a-zA-Z0-9_\-]` |
| `category` | **Required** | `string` | `['required', 'string', 'max:100']` |
| `email` | **Required** | `email` | `['required', 'email', 'max:150', 'unique:professionals,email']` |
| `password` | **Required** | `string` | `['required', Password::min(8)->mixedCase()->numbers()->symbols(), 'confirmed']` |
| `terms` | **Optional** | `string` | `['accepted']` |

**Sample Request Body:**
```json
{
  "full_name": "sample_full_name",
  "username": "sample_username",
  "category": "sample_category",
  "email": "user@example.com",
  "password": "Secret@123",
  "terms": "sample_terms"
}
```

**Sample Success Response (200 OK):**
```json
{
  "success": true,
  "message": "Operation successful",
  "data": {}
}
```

### `POST /api/v1/admin/skills`
- **Auth:** Public

| Field | Requirement | Type | Validation Rules |
|---|---|---|---|
| `category_id` | **Required** | `string` | `['required', 'exists:categories,id']` |
| `name` | **Required** | `string` | `['required', 'string', 'max:150']` |
| `description` | **Optional** | `string` | `['nullable', 'string', 'max:500']` |
| `is_active` | **Optional** | `boolean` | `['nullable', 'boolean']` |

**Sample Request Body:**
```json
{
  "category_id": "sample_category_id",
  "name": "sample_name",
  "description": "sample_description",
  "is_active": true
}
```

**Sample Success Response (200 OK):**
```json
{
  "success": true,
  "message": "Operation successful",
  "data": {}
}
```

### `GET /api/v1/categories-with-skills`
- **Auth:** Public

| Field | Requirement | Type | Validation Rules |
|---|---|---|---|
| `category_id` | **Required** | `string` | `['required', 'exists:categories,id']` |
| `name` | **Required** | `string` | `['required', 'string', 'max:150']` |
| `description` | **Optional** | `string` | `['nullable', 'string', 'max:500']` |
| `is_active` | **Optional** | `boolean` | `['nullable', 'boolean']` |

**Sample Request Body:**
```json
{
  "category_id": "sample_category_id",
  "name": "sample_name",
  "description": "sample_description",
  "is_active": true
}
```

**Sample Success Response (200 OK):**
```json
{
  "success": true,
  "message": "Operation successful",
  "data": {}
}
```

### `GET /api/v1/categories/{category}/skills`
- **Auth:** Public

| Field | Requirement | Type | Validation Rules |
|---|---|---|---|
| `category_id` | **Required** | `string` | `['required', 'exists:categories,id']` |
| `name` | **Required** | `string` | `['required', 'string', 'max:150']` |
| `description` | **Optional** | `string` | `['nullable', 'string', 'max:500']` |
| `is_active` | **Optional** | `boolean` | `['nullable', 'boolean']` |

**Sample Request Body:**
```json
{
  "category_id": "sample_category_id",
  "name": "sample_name",
  "description": "sample_description",
  "is_active": true
}
```

**Sample Success Response (200 OK):**
```json
{
  "success": true,
  "message": "Operation successful",
  "data": {}
}
```

---

## Client APIs (25 endpoints)

### `POST /api/v1/client/bookings`
- **Auth:** Public
- **Parameters:** None / Path or Query parameters

**Sample Success Response (200 OK):**
```json
{
  "success": true,
  "message": "Operation successful",
  "data": {}
}
```

### `GET /api/v1/client/bookings`
- **Auth:** Public
- **Parameters:** None / Path or Query parameters

**Sample Success Response (200 OK):**
```json
{
  "success": true,
  "message": "Operation successful",
  "data": {}
}
```

### `GET /api/v1/client/bookings/{id}`
- **Auth:** Public
- **Parameters:** None / Path or Query parameters

**Sample Success Response (200 OK):**
```json
{
  "success": true,
  "message": "Operation successful",
  "data": {}
}
```

### `POST /api/v1/client/bookings/{id}/cancel`
- **Auth:** Public
- **Parameters:** None / Path or Query parameters

**Sample Success Response (200 OK):**
```json
{
  "success": true,
  "message": "Operation successful",
  "data": {}
}
```

### `POST /api/v1/client/contracts/{id}/sign`
- **Auth:** Public
- **Parameters:** None / Path or Query parameters

**Sample Success Response (200 OK):**
```json
{
  "success": true,
  "message": "Operation successful",
  "data": {}
}
```

### `GET /api/v1/client/crew`
- **Auth:** Public
- **Parameters:** None / Path or Query parameters

**Sample Success Response (200 OK):**
```json
{
  "success": true,
  "message": "Operation successful",
  "data": {}
}
```

### `GET /api/v1/client/crew/{idOrUsername}`
- **Auth:** Public
- **Parameters:** None / Path or Query parameters

**Sample Success Response (200 OK):**
```json
{
  "success": true,
  "message": "Operation successful",
  "data": {}
}
```

### `POST /api/v1/client/crew/{id}/reviews`
- **Auth:** Public
- **Parameters:** None / Path or Query parameters

**Sample Success Response (200 OK):**
```json
{
  "success": true,
  "message": "Operation successful",
  "data": {}
}
```

### `GET /api/v1/client/dashboard`
- **Auth:** Public
- **Parameters:** None / Path or Query parameters

**Sample Success Response (200 OK):**
```json
{
  "success": true,
  "message": "Operation successful",
  "data": {}
}
```

### `GET /api/v1/client/favorites`
- **Auth:** Public
- **Parameters:** None / Path or Query parameters

**Sample Success Response (200 OK):**
```json
{
  "success": true,
  "message": "Operation successful",
  "data": {}
}
```

### `POST /api/v1/client/favorites/{professionalId}/toggle`
- **Auth:** Public
- **Parameters:** None / Path or Query parameters

**Sample Success Response (200 OK):**
```json
{
  "success": true,
  "message": "Operation successful",
  "data": {}
}
```

### `POST /api/v1/client/forgot-password`
- **Auth:** Public

| Field | Requirement | Type | Validation Rules |
|---|---|---|---|
| `email` | **Required** | `email` | `'required|email'` |

**Sample Request Body:**
```json
{
  "email": "user@example.com"
}
```

**Sample Success Response (200 OK):**
```json
{
  "success": true,
  "message": "Operation successful",
  "data": {}
}
```

### `POST /api/v1/client/google-login`
- **Auth:** Public
- **Parameters:** None / Path or Query parameters

**Sample Success Response (200 OK):**
```json
{
  "success": true,
  "message": "Operation successful",
  "data": {}
}
```

### `POST /api/v1/client/login`
- **Auth:** Public
- **Parameters:** None / Path or Query parameters

**Sample Success Response (200 OK):**
```json
{
  "success": true,
  "message": "Operation successful",
  "data": {}
}
```

### `POST /api/v1/client/logout`
- **Auth:** Public
- **Parameters:** None / Path or Query parameters

**Sample Success Response (200 OK):**
```json
{
  "success": true,
  "message": "Operation successful",
  "data": {}
}
```

### `GET /api/v1/client/messages`
- **Auth:** Public
- **Parameters:** None / Path or Query parameters

**Sample Success Response (200 OK):**
```json
{
  "success": true,
  "message": "Operation successful",
  "data": {}
}
```

### `POST /api/v1/client/messages`
- **Auth:** Public
- **Parameters:** None / Path or Query parameters

**Sample Success Response (200 OK):**
```json
{
  "success": true,
  "message": "Operation successful",
  "data": {}
}
```

### `GET /api/v1/client/notifications`
- **Auth:** Public
- **Parameters:** None / Path or Query parameters

**Sample Success Response (200 OK):**
```json
{
  "success": true,
  "message": "Operation successful",
  "data": {}
}
```

### `POST /api/v1/client/notifications/mark-read`
- **Auth:** Public
- **Parameters:** None / Path or Query parameters

**Sample Success Response (200 OK):**
```json
{
  "success": true,
  "message": "Operation successful",
  "data": {}
}
```

### `GET /api/v1/client/profile`
- **Auth:** Public
- **Parameters:** None / Path or Query parameters

**Sample Success Response (200 OK):**
```json
{
  "success": true,
  "message": "Operation successful",
  "data": {}
}
```

### `PUT /api/v1/client/profile`
- **Auth:** Public
- **Parameters:** None / Path or Query parameters

**Sample Success Response (200 OK):**
```json
{
  "success": true,
  "message": "Operation successful",
  "data": {}
}
```

### `POST /api/v1/client/register`
- **Auth:** Public
- **Parameters:** None / Path or Query parameters

**Sample Success Response (200 OK):**
```json
{
  "success": true,
  "message": "Operation successful",
  "data": {}
}
```

### `POST /api/v1/client/reset-password`
- **Auth:** Public
- **Parameters:** None / Path or Query parameters

**Sample Success Response (200 OK):**
```json
{
  "success": true,
  "message": "Operation successful",
  "data": {}
}
```

### `GET /api/v1/client/support/tickets`
- **Auth:** Public
- **Parameters:** None / Path or Query parameters

**Sample Success Response (200 OK):**
```json
{
  "success": true,
  "message": "Operation successful",
  "data": {}
}
```

### `POST /api/v1/client/support/tickets`
- **Auth:** Public
- **Parameters:** None / Path or Query parameters

**Sample Success Response (200 OK):**
```json
{
  "success": true,
  "message": "Operation successful",
  "data": {}
}
```

---

## Crew APIs (42 endpoints)

### `POST /api/v1/crew/availability`
- **Auth:** Public
- **Parameters:** None / Path or Query parameters

**Sample Success Response (200 OK):**
```json
{
  "success": true,
  "message": "Operation successful",
  "data": {}
}
```

### `POST /api/v1/crew/contracts/{id}/sign`
- **Auth:** Public
- **Parameters:** None / Path or Query parameters

**Sample Success Response (200 OK):**
```json
{
  "success": true,
  "message": "Operation successful",
  "data": {}
}
```

### `GET /api/v1/crew/dashboard`
- **Auth:** Public
- **Parameters:** None / Path or Query parameters

**Sample Success Response (200 OK):**
```json
{
  "success": true,
  "message": "Operation successful",
  "data": {}
}
```

### `POST /api/v1/crew/forgot-password`
- **Auth:** Public

| Field | Requirement | Type | Validation Rules |
|---|---|---|---|
| `email` | **Required** | `email` | `'required|email'` |

**Sample Request Body:**
```json
{
  "email": "user@example.com"
}
```

**Sample Success Response (200 OK):**
```json
{
  "success": true,
  "message": "Operation successful",
  "data": {}
}
```

### `POST /api/v1/crew/google-login`
- **Auth:** Public
- **Parameters:** None / Path or Query parameters

**Sample Success Response (200 OK):**
```json
{
  "success": true,
  "message": "Operation successful",
  "data": {}
}
```

### `POST /api/v1/crew/login`
- **Auth:** Public
- **Parameters:** None / Path or Query parameters

**Sample Success Response (200 OK):**
```json
{
  "success": true,
  "message": "Operation successful",
  "data": {}
}
```

### `POST /api/v1/crew/logout`
- **Auth:** Public
- **Parameters:** None / Path or Query parameters

**Sample Success Response (200 OK):**
```json
{
  "success": true,
  "message": "Operation successful",
  "data": {}
}
```

### `GET /api/v1/crew/messages`
- **Auth:** Public
- **Parameters:** None / Path or Query parameters

**Sample Success Response (200 OK):**
```json
{
  "success": true,
  "message": "Operation successful",
  "data": {}
}
```

### `POST /api/v1/crew/messages`
- **Auth:** Public
- **Parameters:** None / Path or Query parameters

**Sample Success Response (200 OK):**
```json
{
  "success": true,
  "message": "Operation successful",
  "data": {}
}
```

### `POST /api/v1/crew/messages/propose-rate`
- **Auth:** Public
- **Parameters:** None / Path or Query parameters

**Sample Success Response (200 OK):**
```json
{
  "success": true,
  "message": "Operation successful",
  "data": {}
}
```

### `GET /api/v1/crew/notifications`
- **Auth:** Public
- **Parameters:** None / Path or Query parameters

**Sample Success Response (200 OK):**
```json
{
  "success": true,
  "message": "Operation successful",
  "data": {}
}
```

### `POST /api/v1/crew/notifications/mark-read`
- **Auth:** Public
- **Parameters:** None / Path or Query parameters

**Sample Success Response (200 OK):**
```json
{
  "success": true,
  "message": "Operation successful",
  "data": {}
}
```

### `GET /api/v1/crew/profile`
- **Auth:** Public
- **Parameters:** None / Path or Query parameters

**Sample Success Response (200 OK):**
```json
{
  "success": true,
  "message": "Operation successful",
  "data": {}
}
```

### `POST /api/v1/crew/profile/education`
- **Auth:** Public
- **Parameters:** None / Path or Query parameters

**Sample Success Response (200 OK):**
```json
{
  "success": true,
  "message": "Operation successful",
  "data": {}
}
```

### `POST /api/v1/crew/profile/experience`
- **Auth:** Public
- **Parameters:** None / Path or Query parameters

**Sample Success Response (200 OK):**
```json
{
  "success": true,
  "message": "Operation successful",
  "data": {}
}
```

### `POST /api/v1/crew/profile/expertises`
- **Auth:** Public
- **Parameters:** None / Path or Query parameters

**Sample Success Response (200 OK):**
```json
{
  "success": true,
  "message": "Operation successful",
  "data": {}
}
```

### `POST /api/v1/crew/profile/gallery`
- **Auth:** Public
- **Parameters:** None / Path or Query parameters

**Sample Success Response (200 OK):**
```json
{
  "success": true,
  "message": "Operation successful",
  "data": {}
}
```

### `DELETE /api/v1/crew/profile/gallery`
- **Auth:** Public
- **Parameters:** None / Path or Query parameters

**Sample Success Response (200 OK):**
```json
{
  "success": true,
  "message": "Operation successful",
  "data": {}
}
```

### `POST /api/v1/crew/profile/journey-blogs`
- **Auth:** Public
- **Parameters:** None / Path or Query parameters

**Sample Success Response (200 OK):**
```json
{
  "success": true,
  "message": "Operation successful",
  "data": {}
}
```

### `POST /api/v1/crew/profile/referees`
- **Auth:** Public
- **Parameters:** None / Path or Query parameters

**Sample Success Response (200 OK):**
```json
{
  "success": true,
  "message": "Operation successful",
  "data": {}
}
```

### `POST /api/v1/crew/profile/referees/{index}/resend`
- **Auth:** Public
- **Parameters:** None / Path or Query parameters

**Sample Success Response (200 OK):**
```json
{
  "success": true,
  "message": "Operation successful",
  "data": {}
}
```

### `POST /api/v1/crew/profile/submit`
- **Auth:** Public
- **Parameters:** None / Path or Query parameters

**Sample Success Response (200 OK):**
```json
{
  "success": true,
  "message": "Operation successful",
  "data": {}
}
```

### `POST /api/v1/crew/profile/update`
- **Auth:** Public
- **Parameters:** None / Path or Query parameters

**Sample Success Response (200 OK):**
```json
{
  "success": true,
  "message": "Operation successful",
  "data": {}
}
```

### `POST /api/v1/crew/profile/upload-documents`
- **Auth:** Public
- **Parameters:** None / Path or Query parameters

**Sample Success Response (200 OK):**
```json
{
  "success": true,
  "message": "Operation successful",
  "data": {}
}
```

### `POST /api/v1/crew/register`
- **Auth:** Public
- **Parameters:** None / Path or Query parameters

**Sample Success Response (200 OK):**
```json
{
  "success": true,
  "message": "Operation successful",
  "data": {}
}
```

### `POST /api/v1/crew/reset-password`
- **Auth:** Public
- **Parameters:** None / Path or Query parameters

**Sample Success Response (200 OK):**
```json
{
  "success": true,
  "message": "Operation successful",
  "data": {}
}
```

### `GET /api/v1/crew/reviews`
- **Auth:** Public
- **Parameters:** None / Path or Query parameters

**Sample Success Response (200 OK):**
```json
{
  "success": true,
  "message": "Operation successful",
  "data": {}
}
```

### `POST /api/v1/crew/reviews/{id}/toggle-visibility`
- **Auth:** Public
- **Parameters:** None / Path or Query parameters

**Sample Success Response (200 OK):**
```json
{
  "success": true,
  "message": "Operation successful",
  "data": {}
}
```

### `GET /api/v1/crew/shifts`
- **Auth:** Public
- **Parameters:** None / Path or Query parameters

**Sample Success Response (200 OK):**
```json
{
  "success": true,
  "message": "Operation successful",
  "data": {}
}
```

### `GET /api/v1/crew/shifts/{id}`
- **Auth:** Public
- **Parameters:** None / Path or Query parameters

**Sample Success Response (200 OK):**
```json
{
  "success": true,
  "message": "Operation successful",
  "data": {}
}
```

### `POST /api/v1/crew/shifts/{id}/advance-stage`
- **Auth:** Public
- **Parameters:** None / Path or Query parameters

**Sample Success Response (200 OK):**
```json
{
  "success": true,
  "message": "Operation successful",
  "data": {}
}
```

### `POST /api/v1/crew/shifts/{id}/check-in`
- **Auth:** Public
- **Parameters:** None / Path or Query parameters

**Sample Success Response (200 OK):**
```json
{
  "success": true,
  "message": "Operation successful",
  "data": {}
}
```

### `POST /api/v1/crew/shifts/{id}/complete`
- **Auth:** Public
- **Parameters:** None / Path or Query parameters

**Sample Success Response (200 OK):**
```json
{
  "success": true,
  "message": "Operation successful",
  "data": {}
}
```

### `POST /api/v1/crew/shifts/{id}/respond`
- **Auth:** Public
- **Parameters:** None / Path or Query parameters

**Sample Success Response (200 OK):**
```json
{
  "success": true,
  "message": "Operation successful",
  "data": {}
}
```

### `POST /api/v1/crew/skills/suggest`
- **Auth:** Public
- **Parameters:** None / Path or Query parameters

**Sample Success Response (200 OK):**
```json
{
  "success": true,
  "message": "Operation successful",
  "data": {}
}
```

### `GET /api/v1/crew/status`
- **Auth:** Public
- **Parameters:** None / Path or Query parameters

**Sample Success Response (200 OK):**
```json
{
  "success": true,
  "message": "Operation successful",
  "data": {}
}
```

### `GET /api/v1/crew/support/tickets`
- **Auth:** Public
- **Parameters:** None / Path or Query parameters

**Sample Success Response (200 OK):**
```json
{
  "success": true,
  "message": "Operation successful",
  "data": {}
}
```

### `POST /api/v1/crew/support/tickets`
- **Auth:** Public
- **Parameters:** None / Path or Query parameters

**Sample Success Response (200 OK):**
```json
{
  "success": true,
  "message": "Operation successful",
  "data": {}
}
```

### `GET /api/v1/crew/wallet`
- **Auth:** Public
- **Parameters:** None / Path or Query parameters

**Sample Success Response (200 OK):**
```json
{
  "success": true,
  "message": "Operation successful",
  "data": {}
}
```

### `POST /api/v1/crew/wallet/payout-method`
- **Auth:** Public
- **Parameters:** None / Path or Query parameters

**Sample Success Response (200 OK):**
```json
{
  "success": true,
  "message": "Operation successful",
  "data": {}
}
```

### `GET /api/v1/crew/wallet/transactions`
- **Auth:** Public
- **Parameters:** None / Path or Query parameters

**Sample Success Response (200 OK):**
```json
{
  "success": true,
  "message": "Operation successful",
  "data": {}
}
```

### `POST /api/v1/crew/wallet/withdraw`
- **Auth:** Public
- **Parameters:** None / Path or Query parameters

**Sample Success Response (200 OK):**
```json
{
  "success": true,
  "message": "Operation successful",
  "data": {}
}
```

---

## Payments & Other (8 endpoints)

### `POST /api/mpesa/c2b/confirmation`
- **Auth:** Public
- **Parameters:** None / Path or Query parameters

**Sample Success Response (200 OK):**
```json
{
  "success": true,
  "message": "Operation successful",
  "data": {}
}
```

### `POST /api/mpesa/c2b/validation`
- **Auth:** Public
- **Parameters:** None / Path or Query parameters

**Sample Success Response (200 OK):**
```json
{
  "success": true,
  "message": "Operation successful",
  "data": {}
}
```

### `POST /api/mpesa/callback`
- **Auth:** Public
- **Parameters:** None / Path or Query parameters

**Sample Success Response (200 OK):**
```json
{
  "success": true,
  "message": "Operation successful",
  "data": {}
}
```

### `GET /api/mpesa/status/{checkoutRequestId}`
- **Auth:** Public
- **Parameters:** None / Path or Query parameters

**Sample Success Response (200 OK):**
```json
{
  "success": true,
  "message": "Operation successful",
  "data": {}
}
```

### `POST /api/mpesa/stk-callback`
- **Auth:** Public
- **Parameters:** None / Path or Query parameters

**Sample Success Response (200 OK):**
```json
{
  "success": true,
  "message": "Operation successful",
  "data": {}
}
```

### `POST /api/mpesa/stk-push`
- **Auth:** Public

| Field | Requirement | Type | Validation Rules |
|---|---|---|---|
| `phone` | **Required** | `string` | `['required', 'string']` |
| `amount` | **Required** | `number` | `['required', 'numeric', 'min:1']` |
| `staffing_request_id` | **Optional** | `number` | `['nullable', 'integer', 'exists:staffing_requests,id']` |
| `account_reference` | **Optional** | `string` | `['nullable', 'string', 'max:12']` |
| `transaction_desc` | **Optional** | `string` | `['nullable', 'string', 'max:20']` |

**Sample Request Body:**
```json
{
  "phone": "+254712345678",
  "amount": 100,
  "staffing_request_id": 100,
  "account_reference": "sample_account_reference",
  "transaction_desc": "sample_transaction_desc"
}
```

**Sample Success Response (200 OK):**
```json
{
  "success": true,
  "message": "Operation successful",
  "data": {}
}
```

### `POST /api/mpesa/stkpush`
- **Auth:** Public

| Field | Requirement | Type | Validation Rules |
|---|---|---|---|
| `phone` | **Required** | `string` | `['required', 'string']` |
| `amount` | **Required** | `number` | `['required', 'numeric', 'min:1']` |
| `staffing_request_id` | **Optional** | `number` | `['nullable', 'integer', 'exists:staffing_requests,id']` |
| `account_reference` | **Optional** | `string` | `['nullable', 'string', 'max:12']` |
| `transaction_desc` | **Optional** | `string` | `['nullable', 'string', 'max:20']` |

**Sample Request Body:**
```json
{
  "phone": "+254712345678",
  "amount": 100,
  "staffing_request_id": 100,
  "account_reference": "sample_account_reference",
  "transaction_desc": "sample_transaction_desc"
}
```

**Sample Success Response (200 OK):**
```json
{
  "success": true,
  "message": "Operation successful",
  "data": {}
}
```

### `POST /api/paystack/webhook`
- **Auth:** Public
- **Parameters:** None / Path or Query parameters

**Sample Success Response (200 OK):**
```json
{
  "success": true,
  "message": "Operation successful",
  "data": {}
}
```

