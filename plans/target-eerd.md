# Target EERD — Blood Management System

## 1. Overview and scope

BloodLink is a blood donation management system that connects blood donors with individuals and organizations needing blood. The system manages user authentication, donor profiles, organization registrations, blood requests from individuals, donation drives organized by healthcare facilities, inventory tracking, and administrative oversight. The core workflow enables donors to respond to urgent blood requests, participate in scheduled donation drives, and allows organizations to manage their blood stock and coordinate collection events.

Out of scope: external laboratory systems integration, payment processing for premium services, real-time GPS tracking of blood transport, mobile device synchronization, third-party authentication providers, and multi-language localization. The system focuses on domestic operations within a single regulatory jurisdiction and does not handle cross-border blood shipment coordination or international standard compliance beyond basic data formats.

## 2. Entity catalog

### User
**Purpose**: Supertype entity representing all authenticated system users (donors, requesters, admins, and handlers).

**Attributes**:
- `id` (bigint, auto-increment) - surrogate key
- `name` (varchar 255, NOT NULL)
- `email` (varchar 255, NOT NULL)
- `email_verified_at` (timestamp, nullable)
- `password` (varchar 255, NOT NULL)
- `role` (enum: 'donor', 'requester', 'admin', nullable) - discriminator for specialization
- `phone` (varchar 20, nullable)
- `city` (varchar 100, nullable)
- `province` (varchar 100, nullable)
- `remember_token` (varchar 100, nullable)
- `created_at` (timestamp)
- `updated_at` (timestamp)

**Primary Key**: `id`

**Foreign Keys**: None (supertype entity)

**Constraints**:
- UNIQUE: `email`
- CHECK: `role IN ('donor', 'requester', 'admin') OR role IS NULL`

---

### DonorProfile
**Purpose**: Subtype entity storing donor-specific information (medical eligibility, blood type, verification status).

**Attributes**:
- `id` (bigint, auto-increment)
- `user_id` (bigint, NOT NULL) - identifying FK to User
- `blood_type` (enum: 'A+', 'A-', 'B+', 'B-', 'AB+', 'AB-', 'O+', 'O-', NOT NULL)
- `last_donation_date` (date, nullable)
- `is_available` (boolean, DEFAULT true)
- `verification_status` (enum: 'pending', 'approved', 'rejected', DEFAULT 'pending')
- `id_document_path` (varchar 255, nullable)
- `verified_at` (timestamp, nullable)
- `verified_by` (bigint, nullable) - FK to User (admin)
- `rejection_note` (text, nullable)
- `created_at` (timestamp)
- `updated_at` (timestamp)

**Primary Key**: `id`

**Foreign Keys**:
- `user_id` → `users.id` (CASCADE DELETE)
- `verified_by` → `users.id` (SET NULL)

**Constraints**:
- UNIQUE: `user_id` (1:1 with User)
- CHECK: `last_donation_date IS NULL OR last_donation_date <= CURRENT_DATE`
- CHECK: `verified_at IS NULL OR verified_by IS NOT NULL`

---

### Organization
**Purpose**: Standalone entity representing healthcare facilities, blood banks, NGOs managing blood collection and distribution.

**Attributes**:
- `id` (bigint, auto-increment)
- `handler_id` (bigint, NOT NULL) - FK to User (the managing user)
- `org_name` (varchar 255, NOT NULL)
- `org_type` (enum: 'hospital', 'blood_bank', 'ngo', 'other', NOT NULL)
- `phone` (varchar 20, nullable)
- `representative` (varchar 255, nullable)
- `position` (varchar 100, nullable)
- `description` (text, nullable)
- `has_blood_storage` (boolean, DEFAULT false)
- `facility_name` (varchar 255, nullable)
- `facility_address` (text, nullable)
- `facility_type` (varchar 100, nullable)
- `facility_contact` (varchar 20, nullable)
- `facility_person` (varchar 255, nullable)
- `city` (varchar 100, NOT NULL)
- `latitude` (decimal 10,7, nullable)
- `longitude` (decimal 10,7, nullable)
- `verification_status` (enum: 'pending', 'approved', 'rejected', DEFAULT 'pending')
- `verified_at` (timestamp, nullable)
- `verified_by` (bigint, nullable) - FK to User (admin)
- `document_path` (varchar 255, nullable)
- `created_at` (timestamp)
- `updated_at` (timestamp)

**Primary Key**: `id`

**Foreign Keys**:
- `handler_id` → `users.id` (CASCADE DELETE)
- `verified_by` → `users.id` (SET NULL)

**Constraints**:
- CHECK: `verified_at IS NULL OR verified_by IS NOT NULL`
- INDEX: `handler_id` (supports 1:N relationship)

---

### Donation
**Purpose**: Records individual blood donations made by donors (may be linked to a specific request or independent).

**Attributes**:
- `id` (bigint, auto-increment)
- `donor_id` (bigint, NOT NULL) - FK to User (Donor actor)
- `blood_request_id` (bigint, nullable) - FK to BloodRequest (if fulfilling a request)
- `donation_date` (date, NOT NULL)
- `location` (varchar 255, NOT NULL)
- `created_at` (timestamp)
- `updated_at` (timestamp)

**Primary Key**: `id`

**Foreign Keys**:
- `donor_id` → `users.id` (CASCADE DELETE)
- `blood_request_id` → `blood_requests.id` (SET NULL)

**Constraints**:
- CHECK: `donation_date <= CURRENT_DATE`
- INDEX: `donor_id`, `blood_request_id`

---

### BloodRequest
**Purpose**: Individual patient blood requests created by requesters (User actor, not Organization).

**Attributes**:
- `id` (bigint, auto-increment)
- `requester_id` (bigint, NOT NULL) - FK to User (Requester actor)
- `blood_type_needed` (enum: 'A+', 'A-', 'B+', 'B-', 'AB+', 'AB-', 'O+', 'O-', NOT NULL)
- `units_needed` (integer, DEFAULT 1, NOT NULL)
- `urgency` (enum: 'low', 'medium', 'critical', NOT NULL)
- `hospital_location` (varchar 255, NOT NULL)
- `city` (varchar 100, NOT NULL)
- `province` (varchar 100, nullable)
- `notes` (text, nullable)
- `document_path` (varchar 255, nullable)
- `priority_confirmed` (boolean, DEFAULT false)
- `confirmed_urgency` (enum: 'low', 'medium', 'critical', nullable)
- `status` (enum: 'open', 'awaiting_stock', 'fulfilled', 'expired', DEFAULT 'open')
- `expires_at` (timestamp, nullable)
- `created_at` (timestamp)
- `updated_at` (timestamp)

**Primary Key**: `id`

**Foreign Keys**:
- `requester_id` → `users.id` (CASCADE DELETE)

**Constraints**:
- CHECK: `units_needed > 0`
- CHECK: `expires_at IS NULL OR expires_at > created_at`
- INDEX: `requester_id`, `status`, `urgency`

---

### BloodDriveRequest (donation_drives table)
**Purpose**: Organization-initiated blood collection drives with dual accountability (organization + requesting handler).

**Attributes**:
- `id` (bigint, auto-increment)
- `organization_id` (bigint, NOT NULL) - FK to Organization (owner actor)
- `requested_by_user_id` (bigint, NOT NULL) - FK to User (handler who submitted)
- `title` (varchar 255, NOT NULL)
- `description` (text, nullable)
- `latitude` (decimal 10,7, nullable)
- `longitude` (decimal 10,7, nullable)
- `city` (varchar 100, NOT NULL)
- `date` (date, NOT NULL)
- `start_time` (time, nullable)
- `end_time` (time, nullable)
- `status` (enum: 'pending', 'approved', 'ongoing', 'completed', 'cancelled', DEFAULT 'pending')
- `created_at` (timestamp)
- `updated_at` (timestamp)

**Primary Key**: `id`

**Foreign Keys**:
- `organization_id` → `organizations.id` (CASCADE DELETE)
- `requested_by_user_id` → `users.id` (CASCADE DELETE)

**Constraints**:
- CHECK: `end_time IS NULL OR start_time IS NULL OR end_time > start_time`
- CHECK: `date >= CURRENT_DATE`
- INDEX: `organization_id`, `requested_by_user_id`, `status`

---

### BloodStock (weak entity)
**Purpose**: Aggregate blood inventory counter per organization per blood type (existence-dependent on Organization).

**Attributes**:
- `id` (bigint, auto-increment) - surrogate key
- `organization_id` (bigint, NOT NULL) - identifying FK
- `blood_type` (enum: 'A+', 'A-', 'B+', 'B-', 'AB+', 'AB-', 'O+', 'O-', NOT NULL) - partial key
- `units_available` (integer, DEFAULT 0, NOT NULL)
- `created_at` (timestamp)
- `updated_at` (timestamp)

**Primary Key**: `id`

**Foreign Keys**:
- `organization_id` → `organizations.id` (CASCADE DELETE) - identifying relationship

**Constraints**:
- UNIQUE: `(organization_id, blood_type)` - composite key
- CHECK: `units_available >= 0`

---

### DriveDonation (weak entity)
**Purpose**: Participation records for blood drive events (existence-dependent on BloodDriveRequest).

**Attributes**:
- `id` (bigint, auto-increment)
- `drive_id` (bigint, NOT NULL) - identifying FK
- `donor_id` (bigint, nullable) - FK to User (nullable for walk-in donors)
- `walk_in_name` (varchar 255, nullable) - for anonymous walk-ins
- `blood_type` (enum: 'A+', 'A-', 'B+', 'B-', 'AB+', 'AB-', 'O+', 'O-', NOT NULL)
- `units_donated` (integer, DEFAULT 1, NOT NULL)
- `attended` (boolean, DEFAULT true)
- `created_at` (timestamp)
- `updated_at` (timestamp)

**Primary Key**: `id`

**Foreign Keys**:
- `drive_id` → `donation_drives.id` (CASCADE DELETE) - identifying relationship
- `donor_id` → `users.id` (SET NULL)

**Constraints**:
- CHECK: `units_donated > 0`
- CHECK: `donor_id IS NOT NULL OR walk_in_name IS NOT NULL`

---

### Response
**Purpose**: Donor interest/confirmation responses to BloodRequest postings.

**Attributes**:
- `id` (bigint, auto-increment)
- `blood_request_id` (bigint, NOT NULL)
- `donor_id` (bigint, NOT NULL)
- `status` (enum: 'interested', 'confirmed', 'declined', NOT NULL)
- `created_at` (timestamp)
- `updated_at` (timestamp)

**Primary Key**: `id`

**Foreign Keys**:
- `blood_request_id` → `blood_requests.id` (CASCADE DELETE)
- `donor_id` → `users.id` (CASCADE DELETE)

**Constraints**:
- UNIQUE: `(blood_request_id, donor_id)` - one response per donor per request

---

### AuditLog
**Purpose**: Administrative action audit trail for compliance and accountability.

**Attributes**:
- `id` (bigint, auto-increment)
- `admin_id` (bigint, NOT NULL) - FK to User (Admin actor)
- `action` (varchar 255, NOT NULL)
- `description` (text, NOT NULL)
- `created_at` (timestamp)
- `updated_at` (timestamp)

**Primary Key**: `id`

**Foreign Keys**:
- `admin_id` → `users.id` (CASCADE DELETE)

**Constraints**:
- INDEX: `admin_id`, `created_at`

## 3. User specialization

### Hierarchy A: User ⊃ {Donor, Requester} — Overlapping, Partial

```
        ┌─────────────┐
        │    USER     │
        │ (Supertype) │
        └──────┬──────┘
               │
          ┌────┴────┐
          │    o    │  ← Overlapping constraint (user may be both)
          └────┬────┘
               │
       ┌───────┴───────┐
       │               │
┌──────▼──────┐  ┌────▼─────┐
│    DONOR    │  │ REQUESTER│
│ (Subtype)   │  │ (Subtype)│
└─────────────┘  └──────────┘
 donor_profiles   (via handler
                   relationship
                   to orgs)
```

**EERD Notation**:
- Circle with `o` inside = Overlapping (one user may belong to multiple subtypes)
- Single line from User to circle = Partial completeness (user may belong to neither subtype)
- Single line from circle to each subtype = Optional specialization (user need not be Donor or Requester)

**Business Rule**: A user may have both a `donor_profiles` row (Donor) and act as handler for organizations (Requester role). The two roles are independent and maintained in separate tables.

---

### Hierarchy B: Admin — Cross-Hierarchy Exclusion Constraint

Admin is NOT modeled as a third branch of Hierarchy A. Instead, it is enforced as a **disjoint exclusion rule** across the hierarchy:

**Exclusion Rule**: `IF user.role = 'admin' THEN user MUST NOT have a donor_profiles row AND user MUST NOT be referenced as handler_id in any organization row.`

**Rationale**: Admin users perform system oversight (verification, approval, audit logging) and must remain operationally separate from donation/request activities to avoid conflicts of interest. This is a business policy constraint, not a structural specialization.

**Enforcement**: Application-layer validation in User service. When setting `user.role = 'admin'`, verify:
1. No `donor_profiles` row exists for this user
2. User is not referenced as `handler_id` in `organizations` table

When creating `donor_profiles` or assigning `handler_id`, verify `user.role != 'admin'`.

---

### Implementation Pattern Recommendation: **Class-Table Inheritance (Hybrid)**

**Pattern**:
- One shared `users` table (supertype) containing all common attributes
- Separate subtype tables: `donor_profiles` (Donor-specific), organizations linked via `handler_id` (Requester role)
- Discriminator column: `users.role` (enum: 'donor', 'requester', 'admin', nullable)
- 1:1 FK from subtype tables to `users.id` with UNIQUE constraint for Donor
- 1:N FK from organizations to users via `handler_id` (no UNIQUE) for Requester

**Justification**:
- Supports overlapping constraint naturally (user can have multiple subtype rows)
- Avoids NULL pollution (subtype-specific attributes isolated)
- Partial completeness enforced (users without subtypes remain in users table only)
- Query efficiency: JOIN only when subtype data needed
- Laravel Eloquent compatibility: `hasOne(DonorProfile)`, `hasMany(Organization, 'handler_id')`
- Admin exclusion implemented as app-layer business rule rather than schema constraint

**Tradeoffs**:
- Requires JOIN for full user profile retrieval
- Discriminator `role` may drift from actual subtype membership (requires validation)
- Cannot enforce overlapping/disjoint constraints purely in schema (needs app-layer checks)

## 4. Organization and the handler relationship

Organization is a **standalone entity**, not a User subtype. It does not participate in the User specialization hierarchy described in Section 3.

### Relationship: User ──< Organization

**Cardinality**: One User may manage zero or more Organizations (1:N).

**Foreign Key**: `organizations.handler_id` → `users.id` (NOT NULL, no UNIQUE constraint)

**Business Semantics**:
- `handler_id` represents the **managing user** responsible for the organization's operations
- Handler is a **relationship role**, not a user type or specialization subtype
- The handler User may simultaneously hold Donor role (with `donor_profiles` row) and/or Requester role (by being handler of an organization)
- Organizations belong to users, not the reverse: one user may handle multiple facilities (e.g., regional blood bank manager overseeing multiple branch locations)

### Co-handling (Multi-Handler Variant)

If multiple users need shared management access to one organization:

**Junction Table Pattern**: `organization_handlers`
```
organization_handlers
- id (PK)
- organization_id (FK → organizations.id, CASCADE DELETE)
- user_id (FK → users.id, CASCADE DELETE)
- role (enum: 'primary', 'secondary', 'viewer')
- created_at
UNIQUE(organization_id, user_id)
```

**Current Implementation**: Single handler only. If co-handling is needed, replace `organizations.handler_id` with `organization_handlers` junction table and migrate existing handler mappings.

## 5. Actor asymmetry

Actor asymmetry enforces **who may initiate or own which resource types** by placing foreign keys in specific tables rather than using polymorphic actor columns.

### Design Principle

Instead of a generic `actor_id` + `actor_type` (polymorphic), each table has **explicit, typed foreign keys** to the appropriate User specialization or entity:

| Table | Actor FK Column | Actor Type | Constraint |
|-------|----------------|------------|------------|
| **donations** | `donor_id` | User (Donor) | NOT NULL |
| **blood_requests** | `requester_id` | User (Requester) | NOT NULL |
| **donation_drives** | `organization_id` + `requested_by_user_id` | Organization + User (handler) | Both NOT NULL |
| **audit_logs** | `admin_id` | User (Admin) | NOT NULL |
| **responses** | `donor_id` | User (Donor) | NOT NULL |

### Rules by Entity

**Donation**: Always created by a Donor (User with `donor_profiles` row).
- FK: `donations.donor_id` → `users.id` (NOT NULL)
- No `organization_id` column
- Constraint enforced at application layer: verify `donor_id` has corresponding `donor_profiles` row

**BloodRequest**: Always created by a Requester (individual User, NOT an Organization).
- FK: `blood_requests.requester_id` → `users.id` (NOT NULL)
- **No `organization_id` column** (critical: organizations cannot create BloodRequests)
- Represents individual patient needs, not institutional demand

**BloodDriveRequest (donation_drives)**: Always initiated by an Organization, submitted by a handler User.
- FK: `donation_drives.organization_id` → `organizations.id` (NOT NULL)
- FK: `donation_drives.requested_by_user_id` → `users.id` (NOT NULL)
- Dual accountability: organization owns the drive, handler is auditably responsible

**AuditLog**: Always recorded by an Admin.
- FK: `audit_logs.admin_id` → `users.id` (NOT NULL)
- Constraint enforced at application layer: verify `admin_id` has `users.role = 'admin'`

**Response**: Always made by a Donor responding to a BloodRequest.
- FK: `responses.donor_id` → `users.id` (NOT NULL)
- Constraint enforced at application layer: verify `donor_id` has corresponding `donor_profiles` row

### Rationale

**Type Safety**: Database enforces that only appropriate actors own each resource type.

**Query Efficiency**: Direct FK allows indexed lookups without discriminator filtering (`WHERE actor_type = 'User'`).

**Auditability**: Clear provenance — no ambiguity about who created what.

**Schema Clarity**: Column names express intent (`donor_id` vs. generic `actor_id`).

### Anti-Pattern Avoided

**Polymorphic Actor Column** (what we do NOT use):
```sql
-- ANTI-PATTERN (not used in BloodLink)
CREATE TABLE resources (
    id BIGINT PRIMARY KEY,
    actor_id BIGINT NOT NULL,
    actor_type ENUM('User', 'Organization') NOT NULL
);
```

Problems with polymorphic pattern:
- Cannot enforce FK constraint (actor_id may point to different tables)
- Requires application-layer validation for referential integrity
- Queries need JOIN with CASE logic
- No database-level guarantee that actor_id exists

## 6. Weak entities and identifying relationships

### BloodStock (weak entity)

**Owner**: Organization

**Identifying Relationship**: `organizations.id` ←──≡ `blood_stock.organization_id` (CASCADE DELETE)

**Partial Key**: `blood_type` (unique within each organization)

**Composite Uniqueness**: `UNIQUE(organization_id, blood_type)` — one stock record per blood type per organization.

**Existence Dependency**: BloodStock row cannot exist without its owning Organization. If an organization is deleted, all its blood_stock rows CASCADE DELETE.

**EERD Notation**:
```
┌──────────────┐        ┌──────────────┐
│ Organization │──────≡─│  BloodStock  │
│      (1)     │   1:N  │  (weak)      │
└──────────────┘        └──────────────┘
                        PK: id
                        FK (identifying): organization_id
                        Partial key: blood_type
                        UNIQUE: (organization_id, blood_type)
```

**Rationale**: BloodStock aggregates inventory counts per organization per blood type. The concept "blood stock" has no independent meaning without an organization context. An organization may have up to 8 blood_stock rows (one per blood type), or zero rows if no inventory has been recorded.

---

### DriveDonation (weak entity)

**Owner**: BloodDriveRequest (donation_drives table)

**Identifying Relationship**: `donation_drives.id` ←──≡ `drive_donations.drive_id` (CASCADE DELETE)

**Partial Key**: None explicit (uses surrogate PK `id`; logical partial key could be `donor_id` or `walk_in_name` + `created_at`)

**Existence Dependency**: DriveDonation row represents participation in a specific donation drive. If the drive is cancelled or deleted, all participation records CASCADE DELETE.

**EERD Notation**:
```
┌──────────────────┐        ┌──────────────┐
│ BloodDriveRequest│──────≡─│ DriveDonation│
│      (1)         │   1:N  │  (weak)      │
└──────────────────┘        └──────────────┘
                            PK: id
                            FK (identifying): drive_id
                            Optional FK: donor_id (nullable for walk-ins)
```

**Rationale**: DriveDonation records are event-scoped participation logs. They have no meaning outside the context of a specific donation drive. Walk-in donors (unregistered) may donate at drives, so `donor_id` is nullable; in such cases, `walk_in_name` records the anonymous participant.

---

### Identifying Relationships Summary

| Weak Entity | Owner Entity | Identifying FK | CASCADE DELETE | Partial Key |
|-------------|--------------|----------------|----------------|-------------|
| BloodStock | Organization | `organization_id` | Yes | `blood_type` |
| DriveDonation | BloodDriveRequest | `drive_id` | Yes | None explicit (surrogate PK) |

**Implementation in Laravel**:
- Weak entities use `$table->foreignId('owner_id')->constrained('owner_table')->onDelete('cascade')`
- Eloquent models define `belongsTo()` relationships to owners
- Owner models define `hasMany()` relationships to weak entities
- UNIQUE constraints in migrations enforce partial key uniqueness where applicable
