# BloodLink EERD (current schema)

This is the Enhanced Entity-Relationship Diagram for BloodLink as the database is actually built. It was written from the migrations, up to and including `2026_10_14_000001_add_traceability_and_tighten_constraints`. Where it differs from an older draft in this folder, this file is the one to trust.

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

### 1.2 What BloodLink's database actually has: two specializations of USER

USER is specialized twice, on two different grounds. The two are independent, which is how one account can be an admin and also a donor.

**Specialization A: by role. Disjoint, total.**

| | |
|---|---|
| Subtypes | **ADMIN** (`role = 'admin'`) and **MEMBER** (`role = 'requester'` or `'donor'`) |
| Discriminator | `users.role` (write it beside the line from USER to the circle) |
| Why disjoint | `role` is one column holding one value, so an account cannot be both. |
| Why total | `role` is NOT NULL with a default, so every account has a role. |
| How it is stored | In the `users` table itself. Neither subtype has a table or attributes of its own. They are *predicate-defined* subclasses: membership is decided by the value of `role`. |

MEMBER is a name for "every account that is not an admin". The application treats the `requester` and `donor` role values the same way, so they are one subtype, not two.

**Specialization B: by profile. Overlapping, partial.**

| | |
|---|---|
| Subtypes | **DONOR** (table `donor_profiles`) and **ORGANIZATION ACCOUNT** (table `organizations`) |
| Discriminator | None. Membership is decided by whether a row exists for the user in that table. |
| Why overlapping | Nothing stops one user from having both a donor profile and an organization. |
| Why partial | Most accounts start with neither: a person who only posts blood requests has no donor profile and no organization. |
| How it is stored | Each subtype has its own table with its own attributes and a **unique** foreign key `user_id`, so each user has at most one row in each (1 : 0..1). |

Rough sketch (the real notation is in section 6):

```mermaid
flowchart TB
    U["USER<br/>(users)"]
    A(("d"))
    B(("o"))
    AD["ADMIN<br/>role = admin<br/>(no table)"]
    ME["MEMBER<br/>role = requester or donor<br/>(no table)"]
    DO["DONOR<br/>(donor_profiles)"]
    OR["ORGANIZATION ACCOUNT<br/>(organizations)"]
    U == "role  (total)" ==> A
    U -- "(partial)" --> B
    A --- AD
    A --- ME
    B --- DO
    B --- OR
```

### 1.3 Summary

| Specialization | Subtypes | Disjointness | Completeness | Discriminator | Subtype tables |
|---|---|---|---|---|---|
| A, by role | ADMIN, MEMBER | Disjoint (d) | Total | `users.role` | none |
| B, by profile | DONOR, ORGANIZATION ACCOUNT | Overlapping (o) | Partial | none (row exists) | `donor_profiles`, `organizations` |

Reading the two together: every account is exactly one of ADMIN or MEMBER, and on top of that it may be a DONOR, an ORGANIZATION ACCOUNT, both, or neither.

### 1.4 Points to keep right

- **"Organization" is not a role.** `users.role` is only `donor`, `requester` or `admin`. An organization is a user who also has an `organizations` row; `organizations.org_type` says what kind (`hospital`, `blood_bank`, `ngo`, `other`). So ORGANIZATION ACCOUNT belongs in specialization B, never beside ADMIN in specialization A.
- **`role = 'donor'` does not make someone a DONOR.** The application treats anyone with a `donor_profiles` row as a donor, whatever their role. New accounts default to `requester`.
- **REQUESTER is not a subtype.** Any account may post a blood request, there is no requester table, and a requester has no attributes of its own. It is shown as the relationship USER *posts* BLOOD REQUEST.
- **ADMIN has no table.** It has no attributes beyond those of USER, so it is drawn as a subtype box with no attribute rows.
- Do not add attributes that are not in the migrations. There is no `date_of_birth` or `emergency_num` anywhere in the schema.

### 1.5 Simplified view: each process drawn at the subtype that does it

In the detailed diagram (section 2) almost every "who did it" line ends at `users`, because that is where the foreign keys point. That is correct for the keys but hard to read: USERS looks as if it does everything.

In an EERD a relationship may be attached to a **subtype** when only that subtype takes part in it. Doing so here moves each process to the role that performs it and leaves USERS with only the three things every account shares.

```mermaid
erDiagram
    USERS ||--o| ADMIN : "is a (d, total, by role)"
    USERS ||--o| MEMBER : "is a (d, total, by role)"
    USERS ||--o| DONOR : "is a (o, partial)"
    USERS ||--o| ORGANIZATION_ACCOUNT : "is a (o, partial)"

    USERS |o--o{ BLOOD_REQUESTS : "posts"
    USERS ||--o{ NOTIFICATIONS : "receives"
    USERS |o--o{ AUDIT_LOGS : "performs"

    ADMIN |o--o{ ORGANIZATION_ACCOUNT : "verifies"
    ADMIN |o--o{ DONOR : "verifies card"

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
    DRIVE_DONATIONS |o--o{ BLOOD_UNITS : "yields"
    DONATIONS |o--o{ BLOOD_UNITS : "yields"
```

The four "is a" lines stand in for the two specialization circles of section 1.2; Mermaid has no symbol for them. Attributes are left out here on purpose. They are all in section 2.

**Who does what, and how each line is stored**

| Scope | Process | Stored as | Why it belongs to that subtype |
|---|---|---|---|
| ADMIN | Verifies an organization | `organizations.verified_by` → `users.id` | Only an admin can approve or reject an organization. |
| ADMIN | Verifies a donor card | `donor_profiles.verified_by` → `users.id` | Admins approve or reject submitted cards. See the first exception below. |
| DONOR | Offers to help with a request | `responses.donor_id` → `users.id` | The application refuses a response from a user with no donor profile. |
| DONOR | Gives a donation for a request | `donations.donor_id` → `users.id` | A request donation can only be recorded for a confirmed response, so always a donor. |
| DONOR | Donates at a drive | `drive_donations.donor_id` → `users.id` | Logging an attended donation creates the donor profile if there is none. Null for a walk-in. |
| DONOR | Is the source of a blood unit | `blood_units.donor_id` → `users.id` | Set from one of the two donations above. |
| ORGANIZATION ACCOUNT | Receives a blood request | `blood_requests.organization_id` → `organizations.id` | A request is always addressed to one organization. |
| ORGANIZATION ACCOUNT | Dispatches a blood request | `blood_requests.dispatched_by` → `users.id` | Only an approved organization's account can reach the dispatch action. |
| ORGANIZATION ACCOUNT | Hosts drives; keeps stock totals; holds units | `organization_id` → `organizations.id` on each table | These tables belong to an organization. |
| ORGANIZATION ACCOUNT | Records stock movements | `stock_movements.organization_id` → `organizations.id`, and `user_id` → `users.id` for the staff member | Stock is changed only from the organization portal. `user_id` is null for automatic expiry. |
| USERS (any account) | Posts a blood request | `blood_requests.requester_id` → `users.id` | Any logged-in account may post one. This is why REQUESTER is not a subtype. |
| USERS (any account) | Receives notifications | `notifications.notifiable_id` | Requesters and donors both receive them. |
| USERS (any account) | Performs an audited action | `audit_logs.admin_id` → `users.id` | Despite the column name, every state-changing action by any account is logged. |

**Where the simplified view bends the truth, so you can answer if asked**

- **A donor can also be verified by organization staff.** Logging a donor's attended donation marks them verified and stores that staff member in `verified_by`. The diagram shows only the admin path because it is the formal one. If you want both, add a second line: ORGANIZATION ACCOUNT "verifies by donation" DONOR.
- **The donor and admin lines end at `users.id` in the database**, not at `donor_profiles.id` or an admin table. The subtype is where the process belongs conceptually; the key is stored on the supertype. This is the usual result of mapping a subtype relationship to tables, and section 3 gives the exact key for every line.
- **MEMBER has no processes of its own.** It is "every account that is not an admin". What a member does is either shared by all accounts (posting a request) or belongs to DONOR or ORGANIZATION ACCOUNT.

## 2. Entity-relationship diagram (detailed, as stored)

This is the physical view: every line follows a real foreign key, so the "who did it" lines end at `users`. For the easier-to-read view with each process at its subtype, see section 1.5.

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

## 6. Building the specialization in draw.io

These steps use the notation in section 1.1: a circle holding **d** or **o**, a double line for total and a single line for partial, and a subset symbol on each subtype line. If your course uses a different convention for total and partial, keep the letters and swap only the line style.

### 6.1 Layout

Put USERS at the top centre. Leave room below it for two circles side by side: the role circle on the left, the profile circle on the right.

```
                         USERS
                        /     \
              (double) /       \ (single)
                      /         \
                    ( d )       ( o )
             role   /   \       /   \
                   /     \     /     \
               ADMIN   MEMBER  DONOR  ORGANIZATION
                                       ACCOUNT
```

### 6.2 Steps

1. **Supertype.** Keep your USERS table as it is, with its attributes.
2. **Role circle.** Below and to the left of USERS, add a small circle (General shapes, Ellipse, about 30 by 30). Type **d** inside it.
3. **Total line.** Draw the connector from USERS to the **d** circle as a **double line**. In draw.io: select the connector, open Style in the right panel, and either choose a double-line pattern or draw two parallel connectors close together. Set both ends to "None" (no arrowhead, no crow's foot).
4. **Discriminator.** Add a text label beside that double line reading `role`.
5. **Role subtypes.** Below the circle, add two boxes titled ADMIN and MEMBER. Give them a title row only and no attribute rows, because neither has attributes of its own. Under each title you may add a note line: `role = admin` and `role = requester | donor`.
6. **Subtype lines.** Connect the **d** circle to ADMIN and to MEMBER with single plain lines. On each line, place the subset symbol **⊂** with its open side facing the subtype (type the character into a small text label and rotate it to follow the line).
7. **Profile circle.** Below and to the right of USERS, add a second circle containing **o**.
8. **Partial line.** Connect USERS to the **o** circle with a **single** plain line. No label: this specialization has no discriminator.
9. **Profile subtypes.** Below it, place your existing DONOR table (`donor_profiles`) and ORGANIZATION table (`organizations`) with all their attributes. Connect each to the **o** circle with a single line carrying the subset symbol, as in step 6.
10. **Keys.** In DONOR and ORGANIZATION, mark `user_id` as **FK** and add **UK** (unique) beside it. That unique key is what makes each user have at most one of each.
11. **Legend.** Add a small note in a corner: "d = disjoint, o = overlapping, double line = total, single line = partial".
12. **Attach each process to its subtype.** Use the table in section 1.5: admin processes start at ADMIN, donor processes at DONOR, organization processes at ORGANIZATION. Only "posts" (to BLOOD_REQUESTS), "receives" (to NOTIFICATIONS) and "performs" (to AUDIT_LOGS) stay on USERS.

### 6.3 Changes to make to the current drawing

Compared with the database, the existing draw.io diagram needs these corrections.

**The hierarchy**

| In the drawing | In the database | Change |
|---|---|---|
| One circle "D" with NORMAL USER, ADMIN and ORGANIZATION under it | An organization is not a role, and one account can be an admin, a donor and an organization at once | Move ORGANIZATION out from under the "D" circle into the overlapping circle with DONOR (section 6.2). |
| NORMAL USER as a table with `DATE_OF_BIRTH` and `EMERGENCY_NUM` | No such table and no such columns | Replace with the MEMBER box, title only. |
| REQUESTER as a table with `USER_ID` | No such table | Delete it. Draw "posts" from USERS straight to BLOOD_REQUESTS, since any account may post. |
| ADMIN as a table with `USER_ID` | No such table | Keep the box, remove the `USER_ID` row. |
| "O" circle under NORMAL USER with a double (total) line | A member may be neither a donor nor an organization | Use a single line (partial), attached to USERS. |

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
| ADMIN "reviews" AUDIT_LOG | Every account's actions are logged, not only an admin's. Draw it from USERS and name it "performs". This is one of the three lines that stay on USERS. |
| ADMIN "verifies" DONOR | Keep it at ADMIN. Organization staff also verify a donor by logging their donation; add a second line from ORGANIZATION if you want to show that. |
| Lines from DONOR to RESPONSES, DONATIONS, DRIVE_DONATIONS and BLOOD_UNITS | Keep them at DONOR; that is where these processes belong (section 1.5). Be ready to say that the key `donor_id` is stored against `users.id`. |
| Mandatory "one" ends (the double bar) on requester, organization and donor sides | These foreign keys are now nullable so history survives a deleted account. Change those ends to "zero or one" (bar with a circle). Section 3 lists which. |
| Not drawn | Add: BLOOD_UNITS to DRIVE_DONATIONS ("came from"), BLOOD_UNITS to DONATIONS ("came from"), BLOOD_UNITS to BLOOD_REQUESTS ("issued to"), STOCK_MOVEMENTS to BLOOD_REQUESTS and to DONATION_DRIVES ("concerns"), STOCK_MOVEMENTS to USERS ("recorded by"), USERS to BLOOD_REQUESTS ("dispatches"). |

Every relationship, with its cardinality and delete rule, is in section 3. Every attribute is in section 2.
