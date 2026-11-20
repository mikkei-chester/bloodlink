# BloodLink EERD (current schema)

This is the Enhanced Entity-Relationship Diagram for BloodLink as the database is actually built. It was written from the migrations, up to and including `2026_10_14_000001_add_traceability_and_tighten_constraints`, and from the account-type rule the application enforces (section 1.4). Where it differs from an older draft in this folder, this file is the one to trust.

Not shown: Laravel's own tables (`sessions`, `cache`, `cache_locks`, `jobs`, `job_batches`, `failed_jobs`, `password_reset_tokens`, `migrations`). They hold no domain data.

The diagrams are Mermaid. They render on GitHub and in VS Code with a Mermaid preview extension. Mermaid has no specialization symbol, so the hierarchy in section 1 is only sketched there; section 6 explains how to draw it properly in draw.io.

## 1. Specialization: the User hierarchy

Mermaid cannot draw the specialization circle properly, so this section explains the constraints in words and tables, gives a rough sketch, and section 6 gives step-by-step instructions for building it in draw.io.

### 1.1 The two constraints every specialization has

A specialization answers two separate questions about a supertype and its subtypes.

| Constraint | Question it answers | The two possible answers |
|---|---|---|
| **Disjointness** | Can one supertype instance be in more than one subtype? | **Disjoint (d):** no, at most one. **Overlapping (o):** yes, any number. |
| **Completeness** | Must every supertype instance be in some subtype? | **Total:** yes, every one. **Partial:** no, some belong to none. |

That gives four combinations. The letter goes inside the circle; the line between the supertype and the circle shows completeness.

| | Total (double line to the circle) | Partial (single line to the circle) |
|---|---|---|
| **Disjoint (d)** | Every instance is in exactly one subtype. | Every instance is in at most one subtype; some in none. |
| **Overlapping (o)** | Every instance is in one or more subtypes. | An instance may be in none, one, or several. |

### 1.2 BloodLink's hierarchy: two levels

Every account is exactly one of three account types, and only one of those types can go on to be a donor.

```
                      USERS
                        ║            double line: total
                      ( d )          d: disjoint
                 ┌──────┼────────────────┐
               ADMIN  ORGANIZATION      MEMBER
                       ACCOUNT            │   single line: partial
                                          ∪   (subset symbol, no circle)
                                        DONOR
```

**Level 1: account type. Disjoint, total.**

| | |
|---|---|
| Subtypes | **ADMIN**, **ORGANIZATION ACCOUNT**, **MEMBER** |
| Why disjoint | An account is never two of these at once. An admin cannot hold an organization; an organization account cannot be made an admin. |
| Why total | MEMBER is "every account that is neither an admin nor an organization account", so every account falls into exactly one. |
| How membership is decided | ADMIN: `users.role = 'admin'`. ORGANIZATION ACCOUNT: an `organizations` row exists for the user. MEMBER: neither. There is no single discriminator column, so this is a *predicate-defined* specialization. |
| How it is stored | ADMIN and MEMBER: in `users` only, with no table or attributes of their own. ORGANIZATION ACCOUNT: the `organizations` table, with a **unique** foreign key `user_id` (1 : 0..1). |

**Level 2: a member may be a donor. Partial.**

| | |
|---|---|
| Subtype | **DONOR** (table `donor_profiles`) |
| Why partial | A member is a donor only once they have a donor card. Many members only post blood requests. |
| Disjoint or overlapping? | Neither applies. With a single subtype there is nothing to overlap with, so it is drawn as a plain subclass: a line with the subset symbol and no circle. |
| How membership is decided | A `donor_profiles` row exists for the user. |
| How it is stored | The `donor_profiles` table, with a **unique** foreign key `user_id` (1 : 0..1). |

### 1.3 Summary

| Level | Supertype | Subtypes | Disjointness | Completeness | Decided by |
|---|---|---|---|---|---|
| 1 | USERS | ADMIN, ORGANIZATION ACCOUNT, MEMBER | Disjoint (d) | Total | `role = 'admin'`; an `organizations` row; otherwise member |
| 2 | MEMBER | DONOR | not applicable (one subtype) | Partial | a `donor_profiles` row |

### 1.4 Points to keep right

- **The database cannot enforce level 1 by itself.** "A user with an `organizations` row has no `donor_profiles` row and is not an admin" spans two tables, which a foreign key or unique index cannot express. The application enforces it:
  - Admin and organization accounts are turned away from every donor and requester page, and from the donor login tab.
  - An account with a donor card or an organization cannot be promoted to admin.
  - Organization registration always creates a new account.
  - An admin or organization account cannot be logged as a donor at a drive.
- **"Organization" is still not a value of `users.role`.** The role column holds `donor`, `requester` or `admin`. A member has `requester` or `donor`; the application treats those two the same.
- **`role = 'donor'` does not make someone a DONOR.** Having a `donor_profiles` row does.
- **REQUESTER is not a subtype.** It has no table and no attributes of its own. Posting a request is something every member may do, so it is the relationship MEMBER *posts* BLOOD REQUEST.
- **ADMIN and MEMBER have no tables.** They are drawn as boxes with a title and no attribute rows.
- Do not add attributes that are not in the migrations. There is no `date_of_birth` or `emergency_num` anywhere in the schema.

### 1.5 Simplified view: each process drawn at the subtype that does it

In the detailed diagram (section 2) almost every "who did it" line ends at `users`, because that is where the foreign keys point. That is correct for the keys but hard to read: USERS looks as if it does everything.

In an EERD a relationship may be attached to a **subtype** when only that subtype takes part in it. Doing so moves each process to the account type that performs it.

```mermaid
erDiagram
    USERS ||--o| ADMIN : "is a (d, total)"
    USERS ||--o| ORGANIZATION_ACCOUNT : "is a (d, total)"
    USERS ||--o| MEMBER : "is a (d, total)"
    MEMBER ||--o| DONOR : "may be a (partial)"

    USERS |o--o{ AUDIT_LOGS : "performs"

    ADMIN |o--o{ ORGANIZATION_ACCOUNT : "verifies"
    ADMIN |o--o{ DONOR : "verifies card"

    MEMBER |o--o{ BLOOD_REQUESTS : "posts"
    MEMBER ||--o{ NOTIFICATIONS : "receives"
    MEMBER ||--o{ DRIVE_SIGNUPS : "signs up"

    DONOR |o--o{ RESPONSES : "offers to help"
    DONOR |o--o{ DONATIONS : "gives"
    DONOR |o--o{ DRIVE_DONATIONS : "donates at"
    DONOR |o--o{ BLOOD_UNITS : "is the source of"

    ORGANIZATION_ACCOUNT |o--o{ BLOOD_REQUESTS : "receives and dispatches"
    ORGANIZATION_ACCOUNT ||--o{ DONATION_DRIVES : "hosts"
    ORGANIZATION_ACCOUNT ||--o{ BLOOD_STOCK : "keeps totals"
    ORGANIZATION_ACCOUNT ||--o{ BLOOD_UNITS : "holds"
    ORGANIZATION_ACCOUNT ||--o{ STOCK_MOVEMENTS : "records"

    BLOOD_REQUESTS ||--o{ RESPONSES : "gets"
    BLOOD_REQUESTS |o--o{ DONATIONS : "is helped by"
    BLOOD_REQUESTS |o--o{ BLOOD_UNITS : "is issued"
    DONATION_DRIVES ||--o{ DRIVE_DONATIONS : "collects"
    DONATION_DRIVES ||--o{ DRIVE_SIGNUPS : "is signed up for"
    DRIVE_DONATIONS |o--o{ BLOOD_UNITS : "yields"
    DONATIONS |o--o{ BLOOD_UNITS : "yields"
```

The "is a" lines stand in for the specialization symbols of section 1.2; Mermaid has none. Attributes are left out here on purpose. They are all in section 2.

**Who does what, and how each line is stored**

| Scope | Process | Stored as | Why it belongs to that subtype |
|---|---|---|---|
| ADMIN | Verifies an organization | `organizations.verified_by` → `users.id` | Only an admin can approve or reject an organization. |
| ADMIN | Verifies a donor card | `donor_profiles.verified_by` → `users.id` | Admins approve or reject submitted cards. See the first note below. |
| MEMBER | Posts a blood request | `blood_requests.requester_id` → `users.id` | Only member accounts can reach the request form. |
| MEMBER | Receives notifications | `notifications.notifiable_id` | Notifications go to requesters and donors, who are all members. |
| DONOR | Offers to help with a request | `responses.donor_id` → `users.id` | The application refuses a response from a member with no donor card. |
| DONOR | Gives a donation for a request, or at a facility | `donations.donor_id` → `users.id` | Recorded for a confirmed response, or by Record intake for a registered member (no request), so always a member. |
| DONOR | Donates at a drive | `drive_donations.donor_id` → `users.id` | Logging an attended donation creates the donor card if there is none. Null for a walk-in. |
| DONOR | Is the source of a blood unit | `blood_units.donor_id` → `users.id` | Set from one of the two donations above. |
| ORGANIZATION ACCOUNT | Receives a blood request | `blood_requests.organization_id` → `organizations.id` | A request is always addressed to one organization. |
| ORGANIZATION ACCOUNT | Dispatches a blood request | `blood_requests.dispatched_by` → `users.id` | Only an approved organization's account can reach the dispatch action. |
| ORGANIZATION ACCOUNT | Hosts drives; keeps stock totals; holds units | `organization_id` → `organizations.id` on each table | These tables belong to an organization. |
| ORGANIZATION ACCOUNT | Records stock movements | `stock_movements.organization_id` → `organizations.id`, and `user_id` → `users.id` for the staff member | Stock is changed only from the organization portal. `user_id` is null for automatic expiry. |
| USERS (any account) | Performs an audited action | `audit_logs.admin_id` → `users.id` | Despite the column name, every state-changing action by any account is logged. |

**Notes, so you can answer if asked**

- **A donor can also be verified by organization staff.** Logging a donor's attended donation marks them verified and stores that staff member in `verified_by`. The diagram shows only the admin path because it is the formal one. To show both, add a second line: ORGANIZATION ACCOUNT "verifies by donation" DONOR.
- **The member, donor and admin lines end at `users.id` in the database**, not at a member or admin table, and not at `donor_profiles.id`. The subtype is where the process belongs; the key is stored on the supertype. Section 3 gives the exact key for every line.

## 2. Entity-relationship diagram (detailed, as stored)

This is the physical view: every line follows a real foreign key, so the "who did it" lines end at `users`. For the easier-to-read view with each process at its subtype, see section 1.5.

Crow's foot notation. `PK` primary key, `FK` foreign key, `UK` unique.

```mermaid
erDiagram
    users ||--o| donor_profiles : "is a donor"
    users ||--o| organizations : "manages"
    organizations ||--o{ organization_staff : "employs"
    users ||--o| organization_staff : "works as"
    users |o--o{ organization_staff : "added"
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
    donation_drives ||--o{ drive_signups : "is signed up for"
    users ||--o{ drive_signups : "signs up"
    users |o--o{ drive_donations : "donates at"
    blood_requests ||--o{ responses : "gets"
    users |o--o{ responses : "offers"
    blood_requests |o--o{ donations : "is helped by"
    users |o--o{ donations : "gives"
    organizations |o--o{ donations : "takes"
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
        string avatar_path "nullable"
        enum text_size "normal, large, larger"
        enum sidebar_theme "dark_crimson, crimson, charcoal"
        boolean reduce_motion
        boolean high_contrast
        boolean email_notifications "default true"
        boolean drive_announcements "default true; members only: told about new drives in their city (2026_11_20_000002)"
        string checkin_code UK "nullable; made when first shown"
        timestamp terms_accepted_at "nullable; set at registration"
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
        timestamp eligibility_reminded_at "nullable; last 'you can donate again' notice (2026_11_04_000001)"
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
        text rejection_note "nullable"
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
        enum urgency "nullable; legacy, requesters no longer set it"
        boolean priority_confirmed
        enum confirmed_urgency "nullable; the priority the blood bank sets"
        timestamp donors_alerted_at "nullable"
        timestamp closing_warned_at "nullable; requester warned the day before expires_at (2026_11_20_000002)"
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
        bigint organization_id FK "nullable"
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
        text donor_notes "nullable; shown under eligibility"
        string city
        string address "nullable; street address"
        string contact_name "nullable"
        string contact_phone "nullable"
        decimal latitude "nullable"
        decimal longitude "nullable"
        date date
        time start_time "nullable"
        time end_time "nullable"
        enum status "upcoming, ongoing, completed, cancelled"
        int max_signups "nullable (no limit)"
        timestamp donors_announced_at "nullable; matching donors told about the new drive (2026_11_20_000002)"
    }
    drive_blood_types {
        bigint id PK
        bigint drive_id FK
        enum blood_type "8 blood types; unique per drive"
    }
    drive_signups {
        bigint id PK
        bigint drive_id FK
        bigint user_id FK
        enum status "signed_up, cancelled"
        timestamp reminded_at "nullable; day-before reminder"
        timestamp day_of_reminded_at "nullable; morning-of reminder (2026_11_20_000002)"
    }
    organization_staff {
        bigint id PK
        bigint organization_id FK
        bigint user_id FK "unique: staff of one organization"
        enum role "manager, staff"
        bigint added_by FK "nullable"
        timestamp removed_at "nullable; removed staff cannot sign in"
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
        string unit_number UK "one bag: BL-org-year-sequence"
        bigint organization_id FK
        enum blood_type "8 blood types"
        smallint volume_ml "default 450"
        enum source "drive, walk_in, transfer"
        bigint donor_id FK "nullable"
        bigint drive_donation_id FK "nullable"
        bigint donation_id FK "nullable"
        bigint dispatched_request_id FK "nullable"
        date expires_at
        timestamp expiry_alerted_at "nullable; when staff were told it expires soon"
        enum status "available, used, expired, removed"
    }
    donor_calls {
        bigint id PK
        bigint organization_id FK
        enum blood_type "8 blood types"
        bigint user_id FK "nullable; who sent it"
        int recipients
    }
    stock_alerts {
        bigint id PK
        bigint organization_id FK
        enum blood_type "8 blood types"
        enum status "low, critical, out_of_stock"
        int units_on_hand
        decimal days_of_supply "nullable"
        timestamp resolved_at "nullable; null while open"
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
        boolean by_system "made by BloodLink itself, not a person"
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
| organizations | donations (`organization_id`) | 0..1 : many | set null | The organization that took the donation (added 2026-11-20). Null on older request donations, which reach it through the request. |
| organizations | donation_drives (`organization_id`) | 1 : many | cascade | Drives an organization hosts. |
| donation_drives | drive_blood_types (`drive_id`) | 1 : many | cascade | Blood types the organizer says the drive is asking for. |
| donation_drives | drive_donations (`drive_id`) | 1 : many | cascade | Donations logged at a drive. |
| users | drive_donations (`donor_id`) | 0..1 : many | set null | The registered donor; null for a walk-in. |
| donation_drives | drive_signups (`drive_id`) | 1 : many | cascade | Members who signed up for a drive. |
| organizations | organization_staff (`organization_id`) | 1 : many | cascade | Staff accounts of an organization (2026_11_04_000002). The owner is `organizations.user_id`, not a row here. |
| users | organization_staff (`user_id`, unique) | 1 : 0..1 | cascade | The account that works as staff. Removing staff sets `removed_at` instead, so the audit log keeps their name. |
| users | organization_staff (`added_by`) | 1 : many | set null | Who added them. |
| users | drive_signups (`user_id`) | 1 : many | cascade | The member who signed up. A sign-up is a plan, not history, so it goes with the account; the donation itself is kept in `drive_donations`. |
| organizations | blood_stock (`organization_id`) | 1 : many | cascade | One total per blood type. |
| organizations | blood_units (`organization_id`) | 1 : many | cascade | Each unit of blood held. |
| organizations | donor_calls (`organization_id`) | 1 : many | cascade | Each time it called donors for a blood type. |
| users | donor_calls (`user_id`) | 0..1 : many | set null | The staff member who sent the call. |
| organizations | stock_alerts (`organization_id`) | 1 : many | cascade | Automatic low-stock alerts; at most one open per blood type (kept by the application). |
| users | blood_units (`donor_id`) | 0..1 : many | set null | Who the unit came from, if known. |
| drive_donations | blood_units (`drive_donation_id`) | 0..1 : many | set null | The drive donation that produced the unit. |
| donations | blood_units (`donation_id`) | 0..1 : many | set null | The request or facility donation that produced the unit. |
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
| Unique `user_id` | donor_profiles, organizations | At most one donor card and one organization per user (the 1 : 0..1 in the specialization). It does not stop one user having both; the application does that. |
| Unique (`organization_id`, `blood_type`) | blood_stock | One total per blood type per organization. |
| Unique (`drive_id`, `donor_id`) | drive_donations | A registered donor is logged once per drive. Walk-ins (null donor) are not limited. |
| Unique (`blood_request_id`, `donor_id`) | responses | A donor responds to a request once. |
| Unique (`drive_id`, `user_id`) | drive_signups | A member signs up for a drive once; cancelling and signing up again reuses the row. |
| Enumerations | blood types, statuses, urgency, roles, sources, movement types | The database rejects any value outside the list. |

Rules enforced by the application, not by the database:

- An account is exactly one of admin, organization account or member, and only a member can hold a donor card or post a blood request (section 1.4). Since 2026-11-04 an organization account is either the owner (`organizations.user_id`) or a row in `organization_staff`, removed staff included; the application never lets one account be both owner and staff, and a staff account is created by the organization, never from a member account.
- A unit's `drive_donation_id` and `donation_id` are never both set: a unit comes from one source.
- `drive_signups` resolves the many-to-many between MEMBER and DONATION_DRIVES. It stores only `signed_up` or `cancelled`. Attended and no-show are derived, not stored: a member attended if `drive_donations` has a row for the same drive and donor, and is a no-show if there is none once the drive is completed. Any member may sign up; a donor card is not required. The application enforces `max_signups` and closes sign-up when the drive starts.
- `blood_stock.units_available` equals the number of `blood_units` with status `available` for that organization and blood type. Every stock change writes the units, the total and a `stock_movements` row in one transaction.
- A unit's status `removed` (added by `2026_10_28_000001_add_removed_status_to_blood_units`) means staff took it out of stock in a count correction (missing, damaged, mislabelled), with an `ADJUST` movement giving the reason. Unlike `expired`, it is not counted as wastage.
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

## 6. Building the specialization in draw.io

These steps use the notation in section 1.1: a circle holding **d** or **o**, a double line for total and a single line for partial, and a subset symbol on each subtype line. If your course uses a different convention for total and partial, keep the letters and swap only the line style.

### 6.1 Layout

```
                          USERS
                            ║
                          ( d )
              ┌─────────────┼──────────────────┐
              ∪             ∪                  ∪
            ADMIN      ORGANIZATION          MEMBER
        (title only)     ACCOUNT          (title only)
                      (organizations)          │
                                               ∪
                                             DONOR
                                        (donor_profiles)
```

### 6.2 Steps

1. **Supertype.** Keep your USERS table at the top, with its attributes.
2. **The circle.** Below USERS, add a small circle (General shapes, Ellipse, about 30 by 30). Type **d** inside it.
3. **Total line.** Connect USERS to the circle with a **double line**. In draw.io: select the connector and choose a double-line style, or draw two parallel connectors close together. Set both ends to "None" (no arrowhead, no crow's foot).
4. **Three subtypes.** Below the circle, place three boxes side by side: ADMIN, ORGANIZATION ACCOUNT, MEMBER.
   - ADMIN and MEMBER: a title row only, no attribute rows. You may add one note line under each title: `role = admin` for ADMIN, and `not admin, no organization` for MEMBER.
   - ORGANIZATION ACCOUNT: your existing ORGANIZATION table with all the `organizations` attributes.
5. **Subtype lines.** Connect the circle to each of the three boxes with a single plain line. On each line place the subset symbol **⊂**, open side facing the subtype (type the character into a small text label and rotate it to follow the line).
6. **The second level.** Place your DONOR table (`donor_profiles`, all attributes) below MEMBER. Connect MEMBER to DONOR with a **single** line carrying the subset symbol. **No circle here**: a circle is only needed when there are two or more subtypes to be disjoint or overlapping.
7. **Keys.** In ORGANIZATION ACCOUNT and DONOR, mark `user_id` as **FK** and add **UK** (unique). That unique key is what gives each user at most one of each.
8. **Legend.** Add a small note in a corner: "d = disjoint, double line = total, single line = partial, ⊂ = is a subtype of".
9. **Attach each process to its subtype.** Use the table in section 1.5: admin processes start at ADMIN, organization processes at ORGANIZATION ACCOUNT, "posts" and "receives notifications" at MEMBER, and the donation processes at DONOR. Only "performs" (to AUDIT_LOGS) stays on USERS.

### 6.3 Changes to make to the current drawing

The existing draw.io diagram already has the right top level. These are the corrections it needs to match the database.

**The hierarchy**

| In the drawing | In the database | Change |
|---|---|---|
| "D" circle with NORMAL USER, ADMIN, ORGANIZATION | Correct: disjoint and total | Keep it. Rename NORMAL USER to MEMBER. |
| NORMAL USER with `DATE_OF_BIRTH` and `EMERGENCY_NUM` | No such columns anywhere | Remove both rows; MEMBER is a title-only box. |
| ADMIN as a table with `USER_ID` | No admin table | Keep the box, remove the `USER_ID` row. |
| "O" circle under NORMAL USER with REQUESTER and DONOR | DONOR is the only subtype; there is no requester table | Delete the circle and the REQUESTER table. Connect MEMBER straight to DONOR with a single line and the subset symbol. |
| REQUESTER "creates" BLOOD_REQUESTS | Any member may post a request | Draw "posts" from MEMBER to BLOOD_REQUESTS. |

**Missing or wrong attributes**

| Table | Fix |
|---|---|
| USERS | Add `EMAIL_VERIFIED_AT`. |
| NOTIFICATIONS | `NOTIFICATION_TYPE` should be `NOTIFIABLE_TYPE`. `ID` is a UUID, not a number. |
| DONOR | `IS_AVAILABE` should be `IS_AVAILABLE`. Mark `USER_ID` unique. |
| ORGANIZATION | Mark `VERIFIED_BY` as FK. Mark `USER_ID` unique. |
| AUDIT_LOG | The table is `AUDIT_LOGS`. |
| BLOOD_REQUESTS | Add `UNITS_NEEDED`, `DISPATCHED_AT`, and `DISPATCHED_BY` (FK to USERS). |
| DONATIONS | Add `BLOOD_TYPE` and `UNITS`. The FK is `BLOOD_REQUEST_ID` (singular). |
| BLOOD_UNITS | Add `DRIVE_DONATION_ID`, `DONATION_ID` and `DISPATCHED_REQUEST_ID` (all FK, nullable). |
| STOCK_MOVEMENTS | Add `BLOOD_REQUEST_ID` and `DRIVE_ID` (both FK, nullable). |

**Relationships**

| In the drawing | Change |
|---|---|
| ADMIN "reviews" AUDIT_LOG | Every account's actions are logged, not only an admin's. Draw it from USERS and name it "performs". It is the one line that stays on USERS. |
| USERS "receives" NOTIFICATIONS | Only members receive them. Draw it from MEMBER. |
| ADMIN "verifies" DONOR | Keep it at ADMIN. Organization staff also verify a donor by logging their donation; add a second line from ORGANIZATION if you want to show that. |
| Lines from DONOR to RESPONSES, DONATIONS, DRIVE_DONATIONS and BLOOD_UNITS | Keep them at DONOR (section 1.5). Be ready to say that the key `donor_id` is stored against `users.id`. |
| Mandatory "one" ends (the double bar) on requester, organization and donor sides | These foreign keys are now nullable so history survives a deleted account. Change those ends to "zero or one" (bar with a circle). Section 3 lists which. |
| Not drawn | Add: BLOOD_UNITS to DRIVE_DONATIONS ("came from"), BLOOD_UNITS to DONATIONS ("came from"), BLOOD_UNITS to BLOOD_REQUESTS ("issued to"), STOCK_MOVEMENTS to BLOOD_REQUESTS and to DONATION_DRIVES ("concerns"), STOCK_MOVEMENTS to the ORGANIZATION ACCOUNT's user ("recorded by"), ORGANIZATION ACCOUNT to BLOOD_REQUESTS ("dispatches"). |

Every relationship, with its cardinality and delete rule, is in section 3. Every attribute is in section 2.
