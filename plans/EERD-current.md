# BloodLink EERD (current schema)

This is the Enhanced Entity-Relationship Diagram for BloodLink as the database is actually built. It was written from the migrations, up to and including `2026_10_14_000001_add_traceability_and_tighten_constraints`. Where it differs from an older draft in this folder, this file is the one to trust.

Not shown: Laravel's own tables (`sessions`, `cache`, `cache_locks`, `jobs`, `job_batches`, `failed_jobs`, `password_reset_tokens`, `migrations`). They hold no domain data.

The diagrams are Mermaid. They render on GitHub and in VS Code with a Mermaid preview extension.

## 1. Specialization: the User hierarchy

A user account is the supertype. It has three subtypes, and one account can be any combination of them.

```mermaid
flowchart TB
    U["USER<br/>(users)"]
    S(("o"))
    D["DONOR<br/>(donor_profiles)"]
    O["ORGANIZATION ACCOUNT<br/>(organizations)"]
    A["ADMIN<br/>(no table: users.role = 'admin')"]
    U --- S
    S --- D
    S --- O
    S --- A
```

| Property | Value | Why |
|---|---|---|
| Disjointness | **Overlapping** (the "o" in the circle) | One user may hold a donor profile, an organization, and the admin role at the same time. Nothing in the schema forbids any combination. |
| Completeness | **Partial** (single line from USER to the circle) | A user may belong to no subtype. A plain requester has no donor profile, no organization, and is not an admin. |
| Subtype discriminator | `users.role` for ADMIN only | DONOR and ORGANIZATION ACCOUNT are not decided by an attribute. A user is a donor because a `donor_profiles` row exists for them, and an organization account because an `organizations` row exists. |
| How each subtype is stored | DONOR and ORGANIZATION ACCOUNT: own table, primary key `id`, with a **unique** foreign key `user_id` (1:1 with the user). ADMIN: no table, because it has no attributes of its own. | |

Two points that older drafts got wrong:

- **"Organization" is not a value of `users.role`.** The role is only `donor`, `requester` or `admin`. An organization is a user who also has an `organizations` row; `organizations.org_type` says what kind (`hospital`, `blood_bank`, `ngo`, `other`).
- **`users.role = 'donor'` does not make someone a donor.** The application treats anyone with a donor profile as a donor. The `donor` value still exists in the enum but nothing depends on it; new accounts default to `requester`.

## 2. Entity-relationship diagram

Crow's foot notation. `PK` primary key, `FK` foreign key, `UK` unique.

```mermaid
erDiagram
    users ||--o| donor_profiles : "is a donor"
    users ||--o| organizations : "manages"
    users |o--o{ donor_profiles : "verifies"
    users |o--o{ organizations : "verifies"
    users |o--o{ blood_requests : "posts"
    users |o--o{ blood_requests : "dispatches"
    organizations |o--o{ blood_requests : "receives"
    organizations ||--o{ blood_stock : "holds totals"
    organizations ||--o{ blood_units : "holds"
    organizations ||--o{ stock_movements : "logs"
    organizations ||--o{ donation_drives : "hosts"
    donation_drives ||--o{ drive_donations : "collects"
    users |o--o{ drive_donations : "donates at"
    blood_requests ||--o{ responses : "gets"
    users |o--o{ responses : "offers"
    blood_requests |o--o{ donations : "is helped by"
    users |o--o{ donations : "gives"
    drive_donations |o--o{ blood_units : "yields"
    donations |o--o{ blood_units : "yields"
    blood_requests |o--o{ blood_units : "is issued"
    users |o--o{ blood_units : "donated"
    users |o--o{ stock_movements : "recorded by"
    blood_requests |o--o{ stock_movements : "concerns"
    donation_drives |o--o{ stock_movements : "concerns"
    users |o--o{ audit_logs : "performed"
    users ||--o{ notifications : "receives"

    users {
        bigint id PK
        string name
        string email UK
        string password
        enum role "donor, requester, admin (default requester)"
        string phone "nullable"
        string city "nullable"
        string province "nullable"
    }
    donor_profiles {
        bigint id PK
        bigint user_id FK, UK
        enum blood_type "A+ A- B+ B- AB+ AB- O+ O-"
        enum verification_status "pending, approved, rejected"
        string id_document_path "nullable"
        datetime verified_at "nullable"
        bigint verified_by FK "nullable"
        text rejection_note "nullable"
        date last_donation_date "nullable"
        boolean is_available
    }
    organizations {
        bigint id PK
        bigint user_id FK, UK
        string org_name
        enum org_type "hospital, blood_bank, ngo, other"
        enum verification_status "pending, approved, rejected"
        datetime verified_at "nullable"
        bigint verified_by FK "nullable"
        string document_path "nullable"
        string phone "nullable"
        string representative "nullable"
        string position "nullable"
        text description "nullable"
        string city "nullable"
        decimal latitude "nullable"
        decimal longitude "nullable"
        boolean has_blood_storage
        string facility_name "nullable"
        string facility_address "nullable"
        string facility_type "nullable"
        string facility_contact "nullable"
        string facility_person "nullable"
    }
    blood_requests {
        bigint id PK
        bigint requester_id FK "nullable"
        bigint organization_id FK "nullable"
        enum blood_type_needed "8 blood types"
        int units_needed
        enum urgency "low, medium, critical"
        boolean priority_confirmed
        enum confirmed_urgency "nullable"
        string hospital_location
        string city
        string province "nullable"
        text notes "nullable"
        string document_path "nullable"
        enum status "open, awaiting_stock, fulfilled, expired"
        datetime dispatched_at "nullable"
        bigint dispatched_by FK "nullable"
        datetime expires_at "nullable"
    }
    responses {
        bigint id PK
        bigint blood_request_id FK
        bigint donor_id FK "nullable"
        enum status "interested, confirmed, declined"
    }
    donations {
        bigint id PK
        bigint donor_id FK "nullable"
        bigint blood_request_id FK "nullable"
        enum blood_type "nullable"
        int units
        date donation_date
        string location
    }
    donation_drives {
        bigint id PK
        bigint organization_id FK
        string title
        text description "nullable"
        string city
        decimal latitude "nullable"
        decimal longitude "nullable"
        date date
        time start_time "nullable"
        time end_time "nullable"
        enum status "upcoming, ongoing, completed, cancelled"
    }
    drive_donations {
        bigint id PK
        bigint drive_id FK
        bigint donor_id FK "nullable (walk-in)"
        string walk_in_name "nullable"
        enum blood_type "8 blood types"
        int units_donated
        boolean attended
    }
    blood_stock {
        bigint id PK
        bigint organization_id FK
        enum blood_type "8 blood types"
        int units_available "running total"
    }
    blood_units {
        bigint id PK
        bigint organization_id FK
        enum blood_type "8 blood types"
        enum source "drive, walk_in, transfer"
        bigint donor_id FK "nullable"
        bigint drive_donation_id FK "nullable"
        bigint donation_id FK "nullable"
        bigint dispatched_request_id FK "nullable"
        date expires_at
        enum status "available, used, expired"
    }
    stock_movements {
        bigint id PK
        bigint organization_id FK
        enum blood_type "8 blood types"
        enum type "INTAKE, DISPATCH, DISCARD, ADJUST"
        int change "positive in, negative out"
        bigint user_id FK "nullable"
        bigint blood_request_id FK "nullable"
        bigint drive_id FK "nullable"
        string reference "nullable"
    }
    audit_logs {
        bigint id PK
        bigint admin_id FK "nullable; the acting user"
        string action
        text description
    }
    notifications {
        uuid id PK
        string type
        string notifiable_type
        bigint notifiable_id
        text data
        datetime read_at "nullable"
    }
```

Every table except `notifications` also has `created_at` and `updated_at`; `users` also has `email_verified_at` and `remember_token`. They are left out of the diagram to keep it readable.

## 3. Relationships, with the delete rule for each foreign key

"Optional" on the child side means the foreign key is nullable.

| Parent | Child (foreign key) | Cardinality | On delete | Meaning |
|---|---|---|---|---|
| users | donor_profiles (`user_id`, unique) | 1 : 0..1 | cascade | A user's donor card. |
| users | organizations (`user_id`, unique) | 1 : 0..1 | cascade | The organization a user manages. |
| users | donor_profiles (`verified_by`) | 0..1 : many | set null | The admin, or the staff member logging a donation, who verified the donor. |
| users | organizations (`verified_by`) | 0..1 : many | set null | The admin who approved or rejected the organization. |
| users | blood_requests (`requester_id`) | 0..1 : many | set null | Who posted the request. Kept if the account is deleted. |
| users | blood_requests (`dispatched_by`) | 0..1 : many | set null | The staff member who dispatched it. |
| organizations | blood_requests (`organization_id`) | 0..1 : many | set null | The organization the request was sent to. |
| blood_requests | responses (`blood_request_id`) | 1 : many | cascade | Donors' offers to help with a request. |
| users | responses (`donor_id`) | 0..1 : many | set null | The donor who offered. |
| blood_requests | donations (`blood_request_id`) | 0..1 : many | set null | Donations made for a request. |
| users | donations (`donor_id`) | 0..1 : many | set null | Who donated. |
| organizations | donation_drives (`organization_id`) | 1 : many | cascade | Drives an organization hosts. |
| donation_drives | drive_donations (`drive_id`) | 1 : many | cascade | Donations logged at a drive. |
| users | drive_donations (`donor_id`) | 0..1 : many | set null | The registered donor; null for a walk-in. |
| organizations | blood_stock (`organization_id`) | 1 : many | cascade | One total per blood type. |
| organizations | blood_units (`organization_id`) | 1 : many | cascade | Each unit of blood held. |
| users | blood_units (`donor_id`) | 0..1 : many | set null | Who the unit came from, if known. |
| drive_donations | blood_units (`drive_donation_id`) | 0..1 : many | set null | The drive donation that produced the unit. |
| donations | blood_units (`donation_id`) | 0..1 : many | set null | The request donation that produced the unit. |
| blood_requests | blood_units (`dispatched_request_id`) | 0..1 : many | set null | The request the unit was issued to. |
| organizations | stock_movements (`organization_id`) | 1 : many | cascade | The stock ledger. |
| users | stock_movements (`user_id`) | 0..1 : many | set null | Who recorded the movement; null for automatic expiry. |
| blood_requests | stock_movements (`blood_request_id`) | 0..1 : many | set null | The request a movement concerns. |
| donation_drives | stock_movements (`drive_id`) | 0..1 : many | set null | The drive a movement concerns. |
| users | audit_logs (`admin_id`) | 0..1 : many | set null | Who performed the action. |
| users | notifications (`notifiable_type`, `notifiable_id`) | 1 : many | not enforced | Laravel's polymorphic notifications table. |

**The many-to-many relationship.** Donors and blood requests are related many-to-many: one donor can offer to help with many requests, and one request can get offers from many donors. `responses` is the associative entity that resolves it, with its own attribute `status` and a unique pair (`blood_request_id`, `donor_id`).

**The delete policy in one sentence.** Deleting a user removes what is purely theirs (donor profile, organization, and with the organization its stock, units, movements and drives), and keeps every record that is part of someone else's history (requests, responses, donations, audit entries) with the reference set to null.

## 4. Constraints beyond the keys

| Constraint | Where | Purpose |
|---|---|---|
| Unique `email` | users | One account per email. |
| Unique `user_id` | donor_profiles, organizations | At most one donor card and one organization per user (the 1 : 0..1 in the specialization). |
| Unique (`organization_id`, `blood_type`) | blood_stock | One total per blood type per organization. |
| Unique (`drive_id`, `donor_id`) | drive_donations | A registered donor is logged once per drive. Walk-ins (null donor) are not limited. |
| Unique (`blood_request_id`, `donor_id`) | responses | A donor responds to a request once. |
| Enumerations | blood types, statuses, urgency, roles, sources, movement types | The database rejects any value outside the list. |

Rules enforced by the application, not by the database:

- A unit's `drive_donation_id` and `donation_id` are never both set: a unit comes from one source.
- `blood_stock.units_available` equals the number of `blood_units` with status `available` for that organization and blood type. Every stock change writes the units, the total and a `stock_movements` row in one transaction.
- A request is dispatched only after its priority is confirmed, and only from unexpired units, oldest expiry first.

## 5. Normalization

The schema is in third normal form apart from the deliberate exceptions below. Each is a known trade-off, not an oversight.

| Deviation | Why it is kept |
|---|---|
| `blood_stock.units_available` is derivable from `blood_units`. | A stored total avoids counting units on every page that shows stock. The application keeps the two in step. |
| `blood_requests.priority_confirmed` repeats "`confirmed_urgency` is not null". | Kept for readable queries. |
| `donations.location` copies the organization's address at the time of donation. | It is a snapshot: it stays correct if the organization later moves or is deleted. |
| The `facility_*` columns on `organizations` only apply when `has_blood_storage` is true. | A separate one-to-one `facilities` table would be the stricter design. Proposal only. |
| City and province are free text on `users`, `organizations`, `blood_requests` and `donation_drives`. | A reference table of places is out of scope. |
| `stock_movements.reference` is free text alongside the two foreign keys. | It holds the human-readable reason (for example "Hospital Order"); the links themselves are in `blood_request_id` and `drive_id`. |

**Proposal, not built:** `drive_donations` and `donations` both record "a donor gave some units of a blood type on a date". They could be one DONATION supertype with two disjoint subtypes (at a drive, for a request). They are separate tables today, and the diagram shows them that way.

## 6. Drawing this by hand or in draw.io

- Draw USER as a rectangle. Draw one line from it down to a small circle containing **o** (overlapping). A single line means partial completeness; a double line would mean every user must be in a subtype, which is not true here.
- From the circle, draw a line to each subtype rectangle: DONOR, ORGANIZATION ACCOUNT, ADMIN. Put the subset symbol (∪ opening toward the supertype) on each of those lines.
- Write `role` beside the line to ADMIN as its discriminator. Leave the other two unlabeled, or note "exists in table".
- Give DONOR and ORGANIZATION ACCOUNT their own attributes (from `donor_profiles` and `organizations`). ADMIN has none.
- Draw every other relationship from the tables in section 3. `responses` is the associative entity between USER (as donor) and BLOOD REQUEST.
