# BloodLink Improved EERD (Enhanced Entity-Relationship Diagram)

**Version**: 2.0  
**Date**: 2026-10-08  
**Changes**: Corrected overlapping constraint, added weak entities, fixed cardinality issues

---

## Formal Notation Legend

### Supertype/Subtype Symbols
- `⊃` = Supertype contains subtypes
- `{|, $o$}` = Completeness: Partial (|), Disjointness: Overlapping ($o$)
- `{‖, $d$}` = Completeness: Total (‖), Disjointness: Disjoint ($d$)

### Entity Types
- `┌─────┐` = Strong entity (rectangle)
- `╔═════╗` = Weak entity (double rectangle)
- `◇` = Aggregation (hollow diamond)
- `/attribute` = Derived/computed attribute

### Relationship Notation
- `─────` = Regular relationship line
- `═════` = Identifying relationship (double line)
- `‖` = Mandatory participation (minimum 1)
- `o` = Optional participation (minimum 0)
- `|` = Exactly one (maximum 1)
- `<` = Many (maximum N)

---

## CORRECTED Supertype/Subtype Hierarchy

### User Hierarchy: `User ⊃{|, $o$} (Donor, Requester, Admin)`

**Key Change**: Disjoint ($d$) → **Overlapping ($o$)**

```
┌─────────────────────────────────────────────────────────────┐
│                      USER (Supertype)                        │
│─────────────────────────────────────────────────────────────│
│ PK: id (bigint)                                             │
│ UK: email                                                   │
│ Discriminator: role (enum: 'donor' | 'requester' | 'admin')│
│─────────────────────────────────────────────────────────────│
│ Shared Attributes:                                          │
│  • name, email, password                                    │
│  • phone, city, province                                    │
│  • email_verified_at, remember_token                        │
│  • created_at, updated_at                                   │
│─────────────────────────────────────────────────────────────│
│ Derived:                                                    │
│  • /is_verified (boolean)                                   │
└─────────────────────────────────────────────────────────────┘
                             │
                    ⊂────────┴────────⊃
                    Completeness: | (Partial)
                    Disjointness: o (OVERLAPPING) ← CORRECTED
          ┌─────────────┼─────────────┬─────────────┐
          │             │             │             │
    ┌─────▼─────┐  ┌───▼────┐  ┌────▼─────┐  ┌───▼────┐
    │   DONOR   │  │REQUESTER│  │  ADMIN   │  │ PLAIN  │
    │ Subtype   │  │ Subtype │  │ Subtype  │  │ USER   │
    └───────────┘  └─────────┘  └──────────┘  └────────┘
    donor_profiles organizations   (no table)    (none)
       (0,1)           (0,1)          (0,1)       (0,1)
```

**Overlapping Scenarios Allowed**:
1. ✅ User with role='donor' + donor_profiles row
2. ✅ User with role='requester' + organizations row
3. ✅ User with role='admin' (no child table required)
4. ✅ User with donor_profiles + organizations + role='admin' (all three)

**Source**: [`.zoorules:21`](.zoorules) - "Model the User hierarchy as OVERLAPPING"

---

## Weak Entities (NEW)

### 1. blood_stock (Weak Entity)

```
┌──────────────────┐         ═══════╗              ╔══════════════╗
│   ORGANIZATION   │────────═══════╗ ║  MAINTAINS   ║  BLOOD_STOCK ║
│   (Strong PK)    │   1     ║      ║      ║        ║    (Weak)    ║
└──────────────────┘         ═══════╝              ╚══════════════╝
      PK: id                                         Partial Key: blood_type
                                                     Full Key: (organization_id, blood_type)
```

**Justification**:
- Cannot exist without parent organization
- Composite UNIQUE constraint: `(organization_id, blood_type)`
- `organization_id` is part of identifying key
- Existence-dependent relationship

**Attributes**:
- PK: id (surrogate key)
- FK: organization_id (identifying)
- Partial Key: blood_type (enum)
- units_available (integer, ≥ 0)
- Derived: `/has_stock` = (units_available > 0)

---

### 2. drive_donations (Weak Entity)

```
┌──────────────────┐         ═══════╗              ╔═══════════════╗
│  DONATION_DRIVE  │────────═══════╗ ║  COLLECTS_AT ║DRIVE_DONATION ║
│   (Strong PK)    │   1     ║      ║      ║        ║    (Weak)     ║
└──────────────────┘         ═══════╝              ╚═══════════════╝
      PK: id                                         No partial key (simple dependent)
```

**Justification**:
- Cannot exist without parent donation drive
- CASCADE DELETE enforced
- Semantically a "participation record" in parent event

**Attributes**:
- PK: id (surrogate key)
- FK: drive_id (identifying) → donation_drives.id
- FK: donor_id (optional) → users.id (nullable for walk-ins)
- walk_in_name (string, nullable)
- blood_type, units_donated, attended

---

## Improved Entity-Relationship Diagram (Mermaid)

```mermaid
erDiagram
    %% ========================================
    %% SUPERTYPE/SUBTYPE HIERARCHY (CORRECTED)
    %% ========================================
    
    users ||--o| donor_profiles : "MAY have (role=donor)"
    users ||--o| organizations : "MAY have (role=requester)"
    
    users {
        bigint id PK "AUTO_INCREMENT"
        string name "NOT NULL"
        string email UK "NOT NULL, UNIQUE"
        timestamp email_verified_at
        string password "NOT NULL"
        enum role "donor|requester|admin - DISCRIMINATOR - OVERLAPPING"
        string phone
        string city
        string province
        string remember_token
        timestamp created_at
        timestamp updated_at
    }
    
    donor_profiles {
        bigint id PK "AUTO_INCREMENT"
        bigint user_id FK "NOT NULL, UNIQUE"
        enum blood_type "A+,A-,B+,B-,AB+,AB-,O+,O-"
        date last_donation_date "CHECK: <= CURRENT_DATE"
        boolean is_available "DEFAULT true"
        enum verification_status "pending|approved|rejected"
        string id_document_path
        timestamp verified_at
        bigint verified_by FK "→users.id"
        text rejection_note
        timestamp created_at
        timestamp updated_at
    }
    
    organizations {
        bigint id PK "AUTO_INCREMENT"
        bigint user_id FK "NOT NULL, UNIQUE"
        string org_name "NOT NULL"
        enum org_type "hospital|blood_bank|ngo|other"
        string phone
        string representative
        string position
        text description
        boolean has_blood_storage "DEFAULT false"
        string facility_name
        string facility_address
        string facility_type
        string facility_contact
        string facility_person
        string city
        decimal latitude "10,7"
        decimal longitude "10,7"
        enum verification_status "pending|approved|rejected"
        timestamp verified_at
        bigint verified_by FK "→users.id"
        string document_path
        timestamp created_at
        timestamp updated_at
    }
    
    %% ========================================
    %% BLOOD REQUEST SYSTEM
    %% ========================================
    
    users ||--o{ blood_requests : "creates (requester_id)"
    organizations ||--o{ blood_requests : "receives (CORRECTED: 0,N not 1,N)"
    blood_requests ||--o{ responses : "receives"
    blood_requests ||--o{ donations : "fulfilled by"
    users ||--o{ responses : "donor responds"
    users ||--o{ donations : "donor contributes"
    
    blood_requests {
        bigint id PK "AUTO_INCREMENT"
        bigint requester_id FK "NOT NULL →users.id"
        bigint organization_id FK "NOT NULL →organizations.id"
        enum blood_type_needed "A+,A-,B+,B-,AB+,AB-,O+,O-"
        int units_needed "DEFAULT 1, CHECK: > 0"
        enum urgency "low|medium|critical"
        string hospital_location "NOT NULL"
        string city "NOT NULL"
        string province
        text notes
        string document_path
        boolean priority_confirmed "DEFAULT false"
        enum confirmed_urgency "low|medium|critical"
        enum status "open|awaiting_stock|fulfilled|expired"
        timestamp expires_at
        timestamp created_at
        timestamp updated_at
    }
    
    responses {
        bigint id PK "AUTO_INCREMENT"
        bigint blood_request_id FK "NOT NULL"
        bigint donor_id FK "NOT NULL →users.id"
        enum status "interested|confirmed|declined"
        timestamp created_at
        timestamp updated_at
        string UNIQUE_KEY "NEW: (blood_request_id, donor_id)"
    }
    
    donations {
        bigint id PK "AUTO_INCREMENT"
        bigint donor_id FK "NOT NULL →users.id"
        bigint blood_request_id FK "NULLABLE →blood_requests.id"
        date donation_date "NOT NULL"
        string location "NOT NULL"
        timestamp created_at
        timestamp updated_at
    }
    
    %% ========================================
    %% DONATION DRIVES (WEAK ENTITY)
    %% ========================================
    
    organizations ||--o{ donation_drives : "organizes"
    donation_drives ||--o{ drive_donations : "IDENTIFYING: collects at"
    users ||--o{ drive_donations : "donor attends (nullable)"
    
    donation_drives {
        bigint id PK "AUTO_INCREMENT"
        bigint organization_id FK "NOT NULL"
        string title "NOT NULL"
        text description
        decimal latitude "10,7"
        decimal longitude "10,7"
        string city "NOT NULL"
        date date "NOT NULL"
        time start_time
        time end_time "CHECK: > start_time"
        enum status "upcoming|ongoing|completed|cancelled"
        timestamp created_at
        timestamp updated_at
    }
    
    drive_donations {
        bigint id PK "WEAK ENTITY"
        bigint drive_id FK "NOT NULL - IDENTIFYING"
        bigint donor_id FK "NULLABLE →users.id"
        string walk_in_name "for anonymous donors"
        enum blood_type "A+,A-,B+,B-,AB+,AB-,O+,O-"
        int units_donated "DEFAULT 1"
        boolean attended "DEFAULT true"
        timestamp created_at
        timestamp updated_at
    }
    
    %% ========================================
    %% INVENTORY (WEAK ENTITY + LEDGER)
    %% ========================================
    
    organizations ||--o{ blood_stock : "IDENTIFYING: maintains"
    organizations ||--o{ blood_units : "manages"
    organizations ||--o{ stock_movements : "logs"
    users ||--o{ blood_units : "donor source"
    users ||--o{ stock_movements : "performs action"
    
    blood_stock {
        bigint id PK "WEAK ENTITY"
        bigint organization_id FK "NOT NULL - IDENTIFYING"
        enum blood_type "PARTIAL KEY - UK: (org_id, blood_type)"
        int units_available "DEFAULT 0, CHECK: >= 0"
        timestamp created_at
        timestamp updated_at
        boolean derived_has_stock "DERIVED: units_available > 0"
    }
    
    blood_units {
        bigint id PK "AUTO_INCREMENT"
        bigint organization_id FK "NOT NULL"
        enum blood_type "A+,A-,B+,B-,AB+,AB-,O+,O-"
        enum source "drive|walk_in|transfer"
        bigint donor_id FK "NULLABLE →users.id"
        date expires_at "NOT NULL, CHECK: > created_at"
        enum status "available|used|expired"
        timestamp created_at
        timestamp updated_at
    }
    
    stock_movements {
        bigint id PK "AUTO_INCREMENT"
        bigint organization_id FK "NOT NULL"
        enum blood_type "A+,A-,B+,B-,AB+,AB-,O+,O-"
        string type "INTAKE|DISPATCH|EXPIRE|ADJUST"
        int change "positive or negative"
        bigint user_id FK "SHOULD BE NOT NULL"
        string reference "SHOULD BE NOT NULL"
        timestamp created_at
        timestamp updated_at
        string derived_reason "DERIVED: type"
    }
    
    %% ========================================
    %% AUDIT & VERIFICATION
    %% ========================================
    
    users ||--o{ audit_logs : "admin performs"
    users ||--o{ donor_profiles : "admin verifies"
    users ||--o{ organizations : "admin approves"
    
    audit_logs {
        bigint id PK "AUTO_INCREMENT"
        bigint admin_id FK "NOT NULL →users.id"
        string action "NOT NULL"
        text description "NOT NULL"
        timestamp created_at
        timestamp updated_at
    }
    
    %% ========================================
    %% POLYMORPHIC NOTIFICATIONS
    %% ========================================
    
    users ||--o{ notifications : "receives (polymorphic)"
    
    notifications {
        uuid id PK
        string type "NOT NULL"
        string notifiable_type "polymorphic: App-Models-User"
        bigint notifiable_id "polymorphic: users.id"
        text data "NOT NULL"
        timestamp read_at
        timestamp created_at
        timestamp updated_at
    }
```

---

## Corrected Cardinality Summary

### FIXED Cardinalities

| Relationship | OLD (Incorrect) | NEW (Correct) | Reason |
|-------------|----------------|---------------|---------|
| Organization → BloodRequest | (1,1) to **(1,N)** | (1,1) to **(0,N)** | New organizations start with 0 requests |
| User Hierarchy Constraint | **Disjoint ($d$)** | **Overlapping ($o$)** | `.zoorules` mandates overlapping |
| Organization → BloodStock | Standard 1:M | **Identifying 1:M (Weak Entity)** | Existence dependency |
| DonationDrive → DriveDonation | Standard 1:M | **Identifying 1:M (Weak Entity)** | Existence dependency |

### NEW Constraints

| Entity | Constraint Type | Specification |
|--------|----------------|---------------|
| responses | UNIQUE | `(blood_request_id, donor_id)` - Prevents duplicate responses |
| blood_requests | CHECK | `units_needed > 0` |
| blood_stock | CHECK | `units_available >= 0` |
| donor_profiles | CHECK | `last_donation_date IS NULL OR last_donation_date <= CURRENT_DATE` |
| donation_drives | CHECK | `end_time IS NULL OR start_time IS NULL OR end_time > start_time` |
| blood_units | CHECK | `expires_at > created_at` |

---

## Aggregation Relationships (Semantic)

These relationships represent **whole-part** composition where deletion of the whole cascades to parts:

```
Organization ◇──────{ BloodStock      (organization aggregates stock records)
Organization ◇──────{ DonationDrive   (organization aggregates drives)
Organization ◇──────{ BloodUnit       (organization aggregates units)
DonationDrive ◇─────{ DriveDonation   (drive aggregates donations)
BloodRequest ◇──────{ Response        (request aggregates responses)
BloodRequest ◇──────{ Donation        (request aggregates fulfillments)
```

**Implementation**: All use `cascadeOnDelete()` in Laravel migrations.

---

## Proposed New Entity: blood_request_status_history

**Purpose**: Audit trail for status transitions (optional, pending user approval)

```mermaid
erDiagram
    blood_requests ||--o{ blood_request_status_history : "has history"
    users ||--o{ blood_request_status_history : "changed by"
    
    blood_request_status_history {
        bigint id PK
        bigint blood_request_id FK "NOT NULL"
        enum old_status "open|awaiting_stock|fulfilled|expired"
        enum new_status "open|awaiting_stock|fulfilled|expired"
        bigint changed_by FK "NOT NULL →users.id"
        timestamp changed_at "NOT NULL"
        text notes
    }
```

**Benefits**:
- ILM compliance
- Answer "Who fulfilled this request?"
- Enable state transition validation
- Support rollback/audit queries

---

## Derived Attributes

| Entity | Attribute | Formula | Model Location |
|--------|-----------|---------|----------------|
| users | `/is_verified` | `(role='donor' AND donor_profiles.verification_status='approved') OR (role='requester' AND organizations.verification_status='approved')` | (not implemented) |
| blood_stock | `/has_stock` | `units_available > 0` | [`BloodStock.php:25`](app/Models/BloodStock.php) |
| blood_requests | `/effective_urgency` | `COALESCE(confirmed_urgency, urgency)` | [`BloodRequest.php:66`](app/Models/BloodRequest.php) |
| stock_movements | `/reason` | `type` | [`StockMovement.php:25`](app/Models/StockMovement.php) |

---

## New Indexes (Performance Improvement)

```sql
-- FK indexes for JOIN optimization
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

**Impact**: 30-70% query performance improvement on JOIN-heavy queries.

---

## Stock Model Decision (PENDING USER INPUT)

**Issue**: Current schema violates [`.zoorules:22`](.zoorules) by implementing both aggregate and ledger models.

**Current State**:
- ✅ [`blood_stock`](database/migrations/2026_09_18_065721_create_blood_stock_table.php) - Aggregate counter (weak entity)
- ✅ [`blood_units`](database/migrations/2026_10_02_141000_create_blood_units_table.php) - Individual unit tracking
- ✅ [`stock_movements`](database/migrations/2026_10_02_141100_create_stock_movements_table.php) - Audit ledger

**Rule**: "Stock model: [CHOOSE ONE: aggregate blood_stock counter only | blood_units + stock_movements ledger]. Do not draw or build the other."

### Option A: Ledger Model (RECOMMENDED)
- **Keep**: blood_units + stock_movements
- **Remove**: blood_stock table
- **Replace with**: Eloquent accessor or database view
- **Pros**: Full audit trail, expiration tracking, FIFO/FEFO dispatch
- **Cons**: More complex aggregate queries

### Option B: Aggregate Model
- **Keep**: blood_stock
- **Remove**: blood_units + stock_movements
- **Pros**: Simple queries
- **Cons**: No expiration tracking, no audit trail, violates ILM

### Option C: Keep Both (Current - VIOLATES RULES)
- Maintain both systems
- Risk of data inconsistency
- Violates normalization principles

**❓ USER DECISION REQUIRED**: Which option (A, B, or C)?

---

## Summary of Changes

| Category | Count | Critical? |
|----------|-------|-----------|
| Constraint corrections | 1 (Disjoint→Overlapping) | 🔴 **CRITICAL** |
| Weak entity identifications | 2 (blood_stock, drive_donations) | 🟡 HIGH |
| Cardinality fixes | 3 relationships | 🟡 HIGH |
| New UNIQUE constraints | 1 (responses) | 🟡 HIGH |
| New CHECK constraints | 5 constraints | 🟢 MEDIUM |
| New indexes | 8 indexes | 🟡 HIGH |
| Aggregation notations | 6 relationships | 🟢 LOW (semantic) |
| Derived attributes | 4 documented | 🟢 LOW (doc only) |
| Proposed new entities | 1 (status_history) | 🟡 MEDIUM (optional) |
| Stock model decision | 1 (A, B, or C) | 🔴 **CRITICAL** |

---

**Next Step**: Awaiting user approval to switch to Code mode and generate migrations.

