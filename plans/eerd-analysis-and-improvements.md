# BloodLink EERD Analysis & Improvement Plan

**Date**: 2026-10-08  
**Architect**: Senior Database Architect (Sonnet-5)  
**Task**: Upgrade existing ERD to improved EERD with full formal constructs

---

## 1. CURRENT ERD RESTATEMENT

### Current Schema Overview

The BloodLink database implements a **blood donation management system** with the following structure:

#### Core Entities (19 tables)
1. **users** - Supertype entity with role discriminator (donor | requester | admin)
2. **donor_profiles** - Subtype for donors, 1:1 with users
3. **organizations** - Subtype for requesters, 1:1 with users
4. **blood_requests** - Requests for blood from organizations
5. **responses** - Junction table: donors respond to blood requests (M:N)
6. **donations** - Donation records linked to requests or standalone
7. **donation_drives** - Blood drive events organized by organizations
8. **drive_donations** - Junction table: donations collected at drives (M:N)
9. **blood_stock** - Aggregate inventory per blood type per organization
10. **blood_units** - Individual blood unit ledger with expiration tracking
11. **stock_movements** - Audit trail for inventory changes
12. **audit_logs** - Admin action audit trail
13. **notifications** - Polymorphic notification system
14. **password_reset_tokens** - Authentication support
15. **sessions** - Laravel session management
16. **cache**, **cache_locks**, **jobs** - Infrastructure tables

#### Current Supertype/Subtype Model

**Hierarchy**: `User ⊃{|, $d$} (Donor, Requester, Admin)`

- **Discriminator**: `users.role` enum ('donor', 'requester', 'admin')
- **Completeness**: Partial (|) - Not all users have subtype records
- **Disjointness**: Documented as Disjoint ($d$) but `.zoorules` says OVERLAPPING

**CRITICAL ISSUE**: Documentation contradiction detected:
- [`plans/database-erd.md:88`](plans/database-erd.md) claims Disjoint ($d$)
- [`.zoorules:21`](.zoorules) mandates OVERLAPPING: "One user can have a donor_profiles row, an organizations row, and be an admin at once"

#### Current Relationships (23 FK relationships)

**1:1 Relationships**:
- User ‖——o| DonorProfile (mandatory user, optional profile)
- User ‖——o| Organization (mandatory user, optional organization)

**1:M Relationships**:
- User → BloodRequest (requester creates requests)
- User → Donation (donor makes donations)
- User → Response (donor responds to requests)
- User → AuditLog (admin performs actions)
- User → BloodUnit (donor as source)
- User → StockMovement (user performs inventory action)
- Organization → BloodRequest (organization receives requests)
- Organization → DonationDrive (organization organizes drives)
- Organization → BloodStock (organization maintains stock)
- Organization → BloodUnit (organization manages units)
- Organization → StockMovement (organization logs movements)
- BloodRequest → Response (request receives responses)
- BloodRequest → Donation (request fulfilled by donations)
- DonationDrive → DriveDonation (drive collects donations)

**M:N Relationships** (via junction tables):
- User (Donor) ↔ BloodRequest via [`responses`](app/Models/Response.php)
- User (Donor) ↔ DonationDrive via [`drive_donations`](app/Models/DriveDonation.php)

**Polymorphic Relationships**:
- Notification → User (notifiable_type, notifiable_id)

---

## 2. CRITICAL ERD CRITIQUE

### 🔴 CRITICAL ISSUES

#### 2.1 Disjoint vs. Overlapping Constraint Violation

**Problem**: Documentation states Disjoint ($d$), but business rules require Overlapping ($o$).

**Evidence**:
- [`.zoorules:21`](.zoorules): "Model the User hierarchy as OVERLAPPING. One user can have a donor_profiles row, an organizations row, and be an admin at once."
- Current schema allows `user_id=1` to have both `donor_profiles.user_id=1` AND `organizations.user_id=1`
- Admin subtype has NO child table, allowing dual donor+admin or requester+admin roles

**Impact**: 
- ERD notation `User ⊃{|, $d$}` is **incorrect**
- Should be `User ⊃{|, $o$}` (Overlapping)
- PlantUML diagram shows disjoint circle "(d)" which is **wrong**

**Fix Required**: Change all formal notation from Disjoint to Overlapping.

---

#### 2.2 Missing Weak Entity Identification

**Problem**: No weak entities documented, but potential candidates exist.

**Weak Entity Candidates**:

1. **`blood_stock`** - Identifying relationship with `organizations`
   - Cannot exist without parent organization
   - Composite key: `(organization_id, blood_type)` - UNIQUE constraint
   - `organization_id` is part of PK semantics
   - **Classification**: Weak entity with partial key `blood_type`

2. **`drive_donations`** - Identifying relationship with `donation_drives`
   - Cannot exist without parent drive
   - Depends on `drive_id` for existence
   - **Classification**: Weak entity (no partial key needed - simple dependent entity)

**Missing Notation**: Double-rectangle weak entity boxes, double-diamond identifying relationships

---

#### 2.3 Missing Entity: Donation Request Lifecycle

**Problem**: No explicit state machine entity for blood request workflow.

**Current Status Tracking**:
- [`blood_requests.status`](database/migrations/2026_08_23_014019_create_blood_requests_table.php): 'open', 'awaiting_stock', 'fulfilled', 'expired'
- [`blood_requests.priority_confirmed`](database/migrations/2026_09_18_065719_modify_blood_requests_table.php): boolean
- [`blood_requests.confirmed_urgency`](database/migrations/2026_09_18_065719_modify_blood_requests_table.php): 'low', 'medium', 'critical'

**Missing**:
- No audit trail of status changes (who changed, when, why)
- No explicit state transition validation
- No relationship to fulfilling donations

**Proposed**: Consider `blood_request_status_history` entity for ILM compliance.

---

#### 2.4 Ambiguous Cardinality: Organization → BloodRequest

**Problem**: Documentation shows conflicting cardinality.

**Current Documentation**:
- [`plans/database-erd.md:519`](plans/database-erd.md): Claims "Organization ‖——‖{ BloodRequest (1,1) to (1,N)"
- States: "An organization *must* receive at least one blood request (mandatory FK in blood_requests)"

**Actual Schema**:
- [`blood_requests.organization_id`](database/migrations/2026_09_18_065719_modify_blood_requests_table.php): `foreignId()->constrained()->cascadeOnDelete()` - NOT NULL
- BUT: A newly created organization has ZERO blood requests initially

**Correct Cardinality**: Organization ‖——o{ BloodRequest (1,1) to (0,N)
- An organization *may* have zero or many blood requests
- A blood request *must* belong to exactly one organization

---

#### 2.5 Dual Inventory Model Violation

**Problem**: Implements BOTH aggregate counters AND detailed ledger, violating [`.zoorules:22`](.zoorules).

**Current Implementation**:
- [`blood_stock`](database/migrations/2026_09_18_065721_create_blood_stock_table.php) - Aggregate counter per blood type
- [`blood_units`](database/migrations/2026_10_02_141000_create_blood_units_table.php) - Individual unit tracking with expiration
- [`stock_movements`](database/migrations/2026_10_02_141100_create_stock_movements_table.php) - Movement audit ledger

**Rule**: "Stock model: [CHOOSE ONE: aggregate blood_stock counter only | blood_units + stock_movements ledger]. Do not draw or build the other."

**Decision Required**: User must choose which model to keep.

**Recommendation**: Keep `blood_units + stock_movements` ledger model:
- Provides expiration tracking (required for blood safety)
- Full audit trail
- Denormalized `blood_stock` can be a materialized view or computed property

---

#### 2.6 Missing Indexes for Foreign Keys

**Problem**: Not all FKs have performance indexes.

**Missing Indexes**:
- `responses.blood_request_id` - No explicit index (FK creates one, but not documented)
- `responses.donor_id` - No explicit index
- `donations.donor_id` - No explicit index
- `donations.blood_request_id` - No explicit index
- `drive_donations.drive_id` - No explicit index
- `drive_donations.donor_id` - No explicit index

**Impact**: Slow JOIN queries on large datasets.

---

### 🟡 MODERATE ISSUES

#### 2.7 Inconsistent Naming Conventions

**Problem**: Mixed naming styles across tables.

**Examples**:
- `blood_requests.blood_type_needed` (verbose, underscored)
- `blood_units.blood_type` (concise)
- `organizations.org_name` (abbreviated prefix)
- `donation_drives.organization_id` (full word)

**Recommendation**: Standardize to full words without redundant prefixes.

---

#### 2.8 Missing Constraints

**Problem**: Business rules not enforced at database level.

**Missing CHECK Constraints**:
- `blood_requests.units_needed > 0`
- `blood_stock.units_available >= 0`
- `blood_units.expires_at > created_at`
- `donation_drives.end_time > start_time`
- `donor_profiles.last_donation_date <= CURRENT_DATE`

**Missing UNIQUE Constraints**:
- `audit_logs` - No compound unique constraint to prevent duplicate log entries
- `responses` - No compound unique constraint on `(blood_request_id, donor_id)` - allows duplicate responses

---

#### 2.9 Nullable Foreign Keys Ambiguity

**Problem**: Some nullable FKs lack clear business rationale.

**Cases**:
- [`blood_requests.province`](database/migrations/2026_08_23_014019_create_blood_requests_table.php) - Nullable, but location should be complete
- [`stock_movements.user_id`](database/migrations/2026_10_02_141100_create_stock_movements_table.php) - Nullable, but who performed the action should be mandatory for audit
- [`stock_movements.reference`](database/migrations/2026_10_02_141100_create_stock_movements_table.php) - Nullable, but reference to source should be mandatory for traceability

---

### 🟢 MINOR ISSUES

#### 2.10 Missing Aggregation Relationships

**Problem**: No formal aggregation (◇) notation for composition relationships.

**Candidates for Aggregation**:
- Organization ◇——{ BloodStock (organization aggregates blood stock)
- Organization ◇——{ DonationDrive (organization aggregates drives)
- DonationDrive ◇——{ DriveDonation (drive aggregates donations)

**Note**: Aggregation is a semantic distinction, not a schema change.

---

#### 2.11 Missing Derived Attributes Documentation

**Problem**: Computed attributes in models not shown in ERD.

**Examples**:
- [`BloodStock::getHasStockAttribute()`](app/Models/BloodStock.php:25) - Derived: `has_stock` (boolean)
- [`BloodRequest::getEffectiveUrgencyAttribute()`](app/Models/BloodRequest.php:66) - Derived: `effective_urgency` (uses confirmed_urgency or urgency)
- [`StockMovement::getReasonAttribute()`](app/Models/StockMovement.php:25) - Derived: `reason` (alias for type)

**Recommendation**: Add derived attributes section to EERD with formula notation.

---

#### 2.12 Notifications Polymorphic Target Ambiguity

**Problem**: Polymorphic relationship only documented for User, but schema allows any model.

**Current Schema**: [`notifications.notifiable_type`](database/migrations/2026_10_04_051008_create_notifications_table.php) is string - can reference any model

**Missing**: Documentation of which entities actually receive notifications.

---

## 3. IMPROVED EERD SPECIFICATION

### 3.1 Corrected Supertype/Subtype Hierarchy

**Formal Notation**: `User ⊃{|, $o$} (Donor, Requester, Admin)`

```
┌─────────────────────────────────────────────────────────────┐
│                      USER (Supertype)                        │
│─────────────────────────────────────────────────────────────│
│ PK: id (bigint, AUTO_INCREMENT)                             │
│ UK: email (string, UNIQUE)                                  │
│─────────────────────────────────────────────────────────────│
│ SHARED ATTRIBUTES:                                          │
│  • name (string, NOT NULL)                                  │
│  • email (string, NOT NULL, UNIQUE)                         │
│  • email_verified_at (timestamp, nullable)                  │
│  • password (string, NOT NULL)                              │
│  • role (enum: donor|requester|admin) — DISCRIMINATOR       │
│  • phone (string, nullable)                                 │
│  • city (string, nullable)                                  │
│  • province (string, nullable)                              │
│  • remember_token, created_at, updated_at                   │
└─────────────────────────────────────────────────────────────┘
                             │
                    ⊂────────┴────────⊃
                    Completeness: | (Partial)
                    Disjointness: o (OVERLAPPING)
          ┌─────────────┼─────────────┬─────────────┐
          │             │             │             │
    ┌─────▼─────┐  ┌───▼────┐  ┌────▼─────┐  ┌───▼────┐
    │   DONOR   │  │REQUESTER│  │  ADMIN   │  │ PLAIN  │
    │ (profile) │  │  (org)  │  │(no table)│  │ USER   │
    └───────────┘  └─────────┘  └──────────┘  └────────┘
    donor_profiles organizations    (role only)   (none)
```

**Overlapping Scenarios**:
1. User with `role='donor'` + `donor_profiles` row ✓
2. User with `role='requester'` + `organizations` row ✓
3. User with `role='admin'` (no child table) ✓
4. User with `donor_profiles` row + `organizations` row + `role='admin'` ✓ (allowed by schema)

**Completeness**: Partial (|) - A user may exist with role='donor' but no donor_profiles row (not yet registered as donor).

---

### 3.2 Weak Entity Identification

#### Weak Entity: blood_stock

```
┌───────────────┐         ═══╗            ╔══════════════╗
│ ORGANIZATION  │────────═╗   ║  MAINTAINS ║  BLOOD_STOCK ║
│  (Strong)     │  1:N     ║   ║    ║       ║   (Weak)     ║
└───────────────┘         ═══╝            ╚══════════════╝
     PK: id                                 Partial Key: blood_type
                                            Full Key: (organization_id, blood_type)
```

**Notation**:
- Double rectangle (╔══╗) = Weak entity
- Double diamond (═══) = Identifying relationship
- Partial key underlined with dashed line

---

#### Weak Entity: drive_donations

```
┌───────────────┐         ═══╗              ╔══════════════╗
│ DONATION_DRIVE│────────═╗   ║  COLLECTS_AT ║DRIVE_DONATION║
│  (Strong)     │  1:N     ║   ║      ║      ║   (Weak)     ║
└───────────────┘         ═══╝              ╚══════════════╝
     PK: id                                  No partial key (simple dependent)
```

---

### 3.3 Added Entities (Proposed)

#### NEW: blood_request_status_history

**Purpose**: Track status transitions for audit and ILM compliance.

```sql
CREATE TABLE blood_request_status_history (
    id BIGINT PRIMARY KEY AUTO_INCREMENT,
    blood_request_id BIGINT NOT NULL,
    old_status ENUM('open','awaiting_stock','fulfilled','expired'),
    new_status ENUM('open','awaiting_stock','fulfilled','expired') NOT NULL,
    changed_by BIGINT NOT NULL,
    changed_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    notes TEXT,
    FOREIGN KEY (blood_request_id) REFERENCES blood_requests(id) CASCADE DELETE,
    FOREIGN KEY (changed_by) REFERENCES users(id) SET NULL,
    INDEX (blood_request_id, changed_at)
);
```

**Relationship**: BloodRequest ‖——o{ StatusHistory (1:N)

---

### 3.4 Corrected Cardinality

| Relationship | OLD Notation | NEW Notation | Reason |
|-------------|-------------|-------------|---------|
| Organization → BloodRequest | Organization ‖——‖{ BloodRequest (1,1) to (1,N) | Organization ‖——o{ BloodRequest (1,1) to (0,N) | New organizations start with 0 requests |
| BloodRequest → Response | (not specified) | BloodRequest ‖——o{ Response (1,1) to (0,N) | Requests may receive no responses |
| User (Verifier) → DonorProfile | User o——o{ DonorProfile | User ‖——o{ DonorProfile (1,1) to (0,N) | Verifier must be a valid user |

---

### 3.5 Added Constraints

#### UNIQUE Constraints

```sql
-- Prevent duplicate responses from same donor to same request
ALTER TABLE responses ADD UNIQUE KEY unique_donor_response (blood_request_id, donor_id);
```

#### CHECK Constraints

```sql
-- Business rule validations
ALTER TABLE blood_requests ADD CONSTRAINT check_units_positive CHECK (units_needed > 0);
ALTER TABLE blood_stock ADD CONSTRAINT check_stock_non_negative CHECK (units_available >= 0);
ALTER TABLE donor_profiles ADD CONSTRAINT check_last_donation_past CHECK (last_donation_date IS NULL OR last_donation_date <= CURRENT_DATE);
ALTER TABLE donation_drives ADD CONSTRAINT check_time_sequence CHECK (end_time IS NULL OR start_time IS NULL OR end_time > start_time);
```

---

### 3.6 Added Indexes

```sql
-- Performance indexes for FK joins
CREATE INDEX idx_responses_blood_request ON responses(blood_request_id);
CREATE INDEX idx_responses_donor ON responses(donor_id);
CREATE INDEX idx_donations_donor ON donations(donor_id);
CREATE INDEX idx_donations_request ON donations(blood_request_id);
CREATE INDEX idx_drive_donations_drive ON drive_donations(drive_id);
CREATE INDEX idx_drive_donations_donor ON drive_donations(donor_id);

-- Composite indexes for common query patterns
CREATE INDEX idx_blood_requests_status_urgency ON blood_requests(status, urgency);
CREATE INDEX idx_donor_profiles_blood_available ON donor_profiles(blood_type, is_available);
```

---

### 3.7 Aggregation Relationships

Add semantic aggregation (◇) to show whole-part relationships:

| Whole Entity | Part Entity | Notation |
|-------------|------------|----------|
| Organization | BloodStock | Organization ◇——{ BloodStock |
| Organization | DonationDrive | Organization ◇——{ DonationDrive |
| Organization | BloodUnit | Organization ◇——{ BloodUnit |
| DonationDrive | DriveDonation | DonationDrive ◇——{ DriveDonation |
| BloodRequest | Response | BloodRequest ◇——{ Response |

**Semantics**: When the whole is deleted, the parts are deleted (implemented via CASCADE).

---

### 3.8 Derived Attributes

Add to ERD documentation:

```
users {
    -- (all base attributes)
    /is_verified: boolean = (role='donor' AND donor_profiles.verification_status='approved') 
                          OR (role='requester' AND organizations.verification_status='approved')
}

blood_stock {
    -- (all base attributes)
    /has_stock: boolean = (units_available > 0)
}

blood_requests {
    -- (all base attributes)
    /effective_urgency: enum = COALESCE(confirmed_urgency, urgency)
}

stock_movements {
    -- (all base attributes)
    /reason: string = type
}
```

**Notation**: Forward slash (/) indicates derived/computed attribute.

---

## 4. BEFORE/AFTER CHANGE LOG

| # | Change Type | Before | After | Impact |
|---|------------|--------|-------|---------|
| 1 | **Constraint** | Disjoint ($d$) | Overlapping ($o$) | **CRITICAL** - Aligns with `.zoorules` business rules |
| 2 | **Entity Type** | blood_stock (strong) | blood_stock (weak) | **HIGH** - Changes ERD notation, adds identifying relationship |
| 3 | **Entity Type** | drive_donations (junction) | drive_donations (weak) | **HIGH** - Recognizes existence dependency |
| 4 | **Cardinality** | Organization ‖——‖{ BloodRequest (1,N) | Organization ‖——o{ BloodRequest (0,N) | **HIGH** - Fixes logical error |
| 5 | **New Entity** | (none) | blood_request_status_history | **MEDIUM** - Adds audit capability (optional) |
| 6 | **Constraint** | (none) | UNIQUE(blood_request_id, donor_id) on responses | **HIGH** - Prevents data integrity issue |
| 7 | **Constraint** | (none) | CHECK constraints (5 added) | **MEDIUM** - Enforces business rules at DB level |
| 8 | **Index** | (none) | 8 indexes on FKs and composite keys | **HIGH** - Performance improvement |
| 9 | **Relationship** | (none) | 5 aggregation relationships (◇) | **LOW** - Semantic clarification only |
| 10 | **Documentation** | (none) | 4 derived attributes | **LOW** - Documentation improvement |
| 11 | **Normalization** | Dual inventory model | Recommend: Remove blood_stock, keep blood_units + stock_movements | **CRITICAL** - Violates `.zoorules:22` |

---

## 5. OUTPUT FORMAT JUSTIFICATION

### Chosen Formats

1. **Mermaid.js ERD** ([`plans/database-erd.md`](plans/database-erd.md))
   - **Pros**: Renders in markdown, version-controllable, GitHub-compatible
   - **Cons**: Limited EERD notation (no weak entities, no aggregation diamonds)
   - **Use**: Primary documentation for developers

2. **PlantUML Class Diagram** ([`plans/schema.puml`](plans/schema.puml))
   - **Pros**: Full UML support, can show generalization/specialization, constraint circles
   - **Cons**: Requires renderer, not native markdown
   - **Use**: Formal EERD with supertype/subtype hierarchy

3. **ASCII Art Diagrams** (this document)
   - **Pros**: Universal, no tooling required, shows weak entities with double borders
   - **Cons**: Limited scalability, manual updates
   - **Use**: Quick reference for specific constructs

4. **Markdown Tables** (this document)
   - **Pros**: Precise cardinality specification, easy to compare before/after
   - **Cons**: Not visual
   - **Use**: Detailed relationship catalog

### Recommended Additions

- **Chen Notation Diagram**: For formal academic EERD with diamonds, double rectangles, double diamonds
- **Crow's Foot ERD Tool** (draw.io, Lucidchart): For presentation-quality diagrams
- **Database Schema Visualization**: Generate from actual schema using `php artisan schema:dump` or DBeaver

---

## 6. ASSUMPTIONS & OPEN QUESTIONS

### Assumptions

1. ✅ `.zoorules` is the authoritative source for business rules
2. ✅ Overlapping constraint is intentional and required (not a future feature)
3. ✅ Admin users can have donor/requester profiles simultaneously
4. ✅ Walk-in donors (no user account) are allowed at donation drives
5. ✅ Blood units expire and must be tracked individually
6. ✅ Stock movements are write-only audit logs (no updates/deletes)

### Open Questions for User

#### Q1: Stock Model Decision (CRITICAL)

**Question**: Which inventory model should be the source of truth?

**Option A**: Keep `blood_units` + `stock_movements` (ledger model)
- Remove `blood_stock` table
- Compute aggregate via database view or Eloquent accessor
- **Pros**: Full audit trail, expiration tracking, FIFO/FEFO support
- **Cons**: More complex queries

**Option B**: Keep `blood_stock` (aggregate model)
- Remove `blood_units` and `stock_movements` tables
- **Pros**: Simple queries
- **Cons**: No expiration tracking, no audit trail

**Option C**: Keep both (current state)
- Violates `.zoorules:22`
- Risk of data inconsistency

**Recommendation**: Option A (ledger model)

---

#### Q2: Overlapping Hierarchy Implementation

**Question**: Should we enforce mutual exclusivity at application level or allow database-level overlaps?

**Current State**: Schema allows overlaps, but no UI/logic supports dual roles

**Options**:
1. Add middleware to prevent creating both profiles for one user
2. Build UI for role switching (user can toggle between donor/requester views)
3. Allow fully overlapping (user can donate blood AND request blood)

---

#### Q3: blood_request_status_history Entity

**Question**: Should status history be implemented?

**Impact**:
- Adds audit trail for ILM compliance
- Supports answering "Who marked this request as fulfilled and when?"
- Enables status transition validation (prevent open → fulfilled without awaiting_stock)

**Decision**: Recommend YES for compliance, optional for MVP

---

#### Q4: Missing Relationships

**Question**: Should the following relationships be added?

1. `donations` → `blood_units` (track which blood unit came from which donation)
   - **Use case**: Trace blood unit back to donor
   - **Schema change**: Add `blood_unit_id` FK to donations table

2. `blood_requests` → `blood_units` (track which units fulfilled which request)
   - **Use case**: FIFO dispatch, prevent duplicate fulfillment
   - **Schema change**: Add `fulfilled_by_units` JSON or separate junction table

---

## 7. NEXT STEPS (ARCHITECT MODE COMPLETE)

This completes the ARCHITECT MODE analysis. The following sections will be completed in CODE MODE:

### Code Mode Tasks (To Do After User Approval)

1. **Map EERD Changes to Schema Changes**
   - Create migration: `add_unique_constraint_to_responses_table`
   - Create migration: `add_check_constraints_to_tables`
   - Create migration: `add_indexes_for_foreign_keys`
   - Create migration: `create_blood_request_status_history_table` (if approved)
   - Create migration: `add_weak_entity_comments_to_schema` (metadata only)

2. **List Migrations in Correct Order**
   - Order by dependency graph
   - Identify rollback risks

3. **Identify Wiring Changes by Layer**
   - **Database**: Schema changes listed above
   - **ORM (Models)**: Update fillable arrays, add relationships, add derived attributes
   - **Repositories**: Add queries for new indexes, update inventory methods
   - **Services**: Add status history tracking, inventory model decision
   - **Controllers**: Add validation for unique constraints, update error handling
   - **DTOs**: Add status history DTO (if implemented)
   - **Events**: Add BloodRequestStatusChanged event (if implemented)
   - **Policies**: Update authorization for overlapping roles
   - **Seeders**: Update to match new constraints
   - **Tests**: Add constraint violation tests, update cardinality tests

4. **Identify All Fixes**
   - Fix PlantUML diagram: change "(d)" to "(o)"
   - Fix database-erd.md: change all Disjoint ($d$) to Overlapping ($o$)
   - Fix database-erd.md line 519: Organization → BloodRequest cardinality
   - Fix missing indexes (8 indexes)
   - Fix missing UNIQUE constraint on responses
   - Add 5 CHECK constraints
   - Decision: Remove blood_stock or blood_units+stock_movements

5. **Answer: Are there more wirings or fixes?**
   - After implementing above, verify no orphaned code
   - Check for hardcoded enum values that need updating
   - Verify all Eloquent relationships match schema

6. **Provide Final Execution Checklist**
   - Pre-flight: Backup database
   - Step-by-step migration order with rollback plan
   - Verification queries after each migration
   - Model update checklist
   - Test execution plan

---

**STATUS**: Awaiting user approval to proceed with Code Mode implementation.

**DECISION POINTS REQUIRED**:
1. ✋ **CRITICAL**: Stock model decision (A, B, or C from Q1)
2. ✋ **HIGH**: Implement blood_request_status_history? (YES/NO)
3. ✋ **MEDIUM**: Add donations → blood_units relationship? (YES/NO)
4. ✋ **LOW**: Enforce role exclusivity at app level? (YES/NO)

---

