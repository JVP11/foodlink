# FoodLink Database

Engine: InnoDB · Charset: utf8mb4 · File: `database/foodlink.sql`

## Core tables
- **users** — auth identities and roles (`admin`, `provider`, `receiver`)
- **organizations** — business/NGO profiles and verification status
- **organization_verifications** — review history
- **food_listings** — surplus meals, portions, deadlines, handling fields
- **food_requests** — reservation requests and status
- **request_status_history** — status transitions
- **collection_records** — confirmed redistributions
- **safety_reports** / **food_safety_records** — safety workflow
- **notifications** — in-app notices
- **subscription_plans** / **business_subscriptions**
- **sponsorship_enquiries** / **sponsorship_records**
- **service_fees** / **payment_records** / **expense_records**
- **business_enquiries** / **contact_messages**
- **site_settings** / **audit_logs**

## Relationships
users 1—1 organizations · organizations 1—n food_listings · food_listings 1—n food_requests · food_requests 1—1 collection_records (when confirmed)

## Important indexes
`food_listings(status, collection_deadline)`, `food_listings(town, meal_category)`, `notifications(user_id, is_read)`, `payment_records(status, paid_at)`

## Reservation transaction logic
1. Begin transaction
2. `SELECT ... FOR UPDATE` on listing
3. Validate eligibility and remaining portions
4. Decrement `available_portions`, increment `reserved_portions`
5. Insert `food_requests` + history
6. Commit (rollback on failure)

Cancellation/rejection releases portions once; collection reduces reserved portions without reopening sold inventory.

## Impact calculation
Portions collected and completed collections come only from `collection_records` with `status = 'confirmed'`. Uncollected reservations are not counted as redistributed.
