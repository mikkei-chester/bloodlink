# BloodLink EERD — Formal Specification

**Version**: 5.0 (zoocode compliant)  
**Date**: 2026-10-09  
**Notation**: Coronel & Rob Enhanced Entity-Relationship Diagram

---

## 1. Specialization Hierarchy (Flowchart with PK/FK Labels)

```mermaid
flowchart TD
    USER["<b>USER</b> (Supertype)<br/>───────────────<br/>PK: id<br/>────<br/>name, email, password<br/>role enum<br/>phone, city, province"]
    
    USER ---|"│ Single line<br/>PARTIAL"| OVERLAP
    
    OVERLAP(("o"))
    
    OVERLAP -->|"Existence<br/>discriminator"| DONOR["<b>DONOR</b> (Subtype)<br/>───────────────<br/>table: donor_profiles<br/>────<br/>PK: id<br/>FK: user_id → users.id<br/>────<br/>blood_type<br/>is_available<br/>verification_status"]
    
    OVERLAP -->|"Existence<br/>discriminator"| REQUESTER["<b>REQUESTER</b> (Subtype)<br/>───────────────<br/>table: requester_profiles<br/>PLANNED<br/>────<br/>PK: id<br/>FK: user_id → users.id"]
    
    USER ---|"│ Single line<br/>PARTIAL"| DISJOINT
    
    DISJOINT(("d"))
    
    DISJOINT -->|"Attribute<br/>discriminator"| ADMIN["<b>ADMIN</b> (Subtype)<br/>───────────────<br/>NO TABLE<br/>────<br/>Discriminator:<br/>users.role = 'admin'<br/>────<br/>Separation of duties"]
    
    style USER fill:#0F172A,stroke:#38BDF8,stroke-width:3px,color:#F8FAFC
    style OVERLAP fill:#22D3EE,stroke:#0F172A,stroke-width:3px,color:#0B0E14
    style DISJOINT fill:#F97316,stroke:#0F172A,stroke-width:3px,color:#0B0E14
    style DONOR fill:#1E293B,stroke:#4FD1C5,stroke-width:2px,color:#F8FAFC
    style REQUESTER fill:#1E293B,stroke:#4FD1C5,stroke-width:2px,color:#F8FAFC
    style ADMIN fill:#1E293B,stroke:#F59E0B,stroke-width:2px,color:#F8FAFC
```

**Notation Guide**:
- **Circle (o)**: OVERLAPPING constraint — Donor and Requester can overlap (one user can have both profiles)
- **Circle (d)**: DISJOINT constraint — Admin cannot overlap with Donor or Requester (separation of duties)
- **Single line (│)**: PARTIAL completeness — User may have 0, 1, or 2 subtype rows
- **PK**: Primary Key
- **FK**: Foreign Key
- **Discriminators**:
  - **Existence-defined**: Donor (row in donor_profiles), Requester (row in requester_profiles - PLANNED)
  - **Attribute-defined**: Admin (users.role = 'admin')

---

## 2. Complete Entity-Relationship Diagram

```mermaid
erDiagram
    %% ============================================
    %% USER SPECIALIZATION HIERARCHY
    %% ============================================
    
    users ||--o| donor_profiles : "specializes (o) OVERLAPPING"
    users ||--o| requester_profiles : "specializes (o) OVERLAPPING"
    
    users {
        bigint id PK
        string name
        string email UK
        timestamp email_verified_at
        string password
        enum role "donor_requester_admin_DEFAULT_donor"
        string phone
        string city
        string province
        string remember_token
        timestamp created_at
        timestamp updated_at
    }
    
    %% DONOR subtype (OVERLAPPING with Requester, DISJOINT from Admin)
    donor_profiles {
        bigint id PK
        bigint user_id FK "→users.id_UNIQUE"
        enum blood_type "A+_A-_B+_B-_AB+_AB-_O+_O-"
        date last_donation_date
        boolean is_available "DEFAULT_true"
        enum verification_status "pending_approved_rejected"
        string id_document_path
        timestamp verified_at
        bigint verified_by FK "→users.id_admin"
        text rejection_note
        timestamp created_at
        timestamp updated_at
    }
    
    %% REQUESTER subtype (OVERLAPPING with Donor, DISJOINT from Admin)
    requester_profiles {
        bigint id PK "PLANNED"
        bigint user_id FK "→users.id_UNIQUE_PLANNED"
        timestamp created_at "PLANNED"
        timestamp updated_at "PLANNED"
    }
    
    %% ============================================
    %% ADMIN SUBTYPE (DISJOINT from Donor and Requester)
    %% ============================================
    
    %% ADMIN subtype - attribute-defined discriminator (users.role = 'admin')
    %% No separate table, but treating as distinct entity for process clarity
    
    users ||--o| admin_profiles : "role=admin discriminator"
    
    admin_profiles {
        string VIRTUAL_ENTITY "Discriminated_by_users.role=admin"
        bigint user_id PK_FK "→users.id_WHERE_role=admin"
        string note "No_physical_table_attribute_discriminator"
    }
    
    %% ADMIN process relationships
    admin_profiles ||--o{ donor_profiles : "verifies via verified_by"
    admin_profiles ||--o{ organizations : "verifies via verified_by"
    
    %% ============================================
    %% ORGANIZATIONS (NOT a User subtype)
    %% ============================================
    
    users ||--|| organizations : "manages via user_id"
    
    organizations {
        bigint id PK
        bigint user_id FK "→users.id_UNIQUE"
        string org_name
        enum org_type "hospital_blood_bank_ngo_other"
        string phone
        string representative
        string position
        text description
        boolean has_blood_storage
        string facility_name
        text facility_address
        string facility_type
        string facility_contact
        string facility_person
        string city
        decimal latitude
        decimal longitude
        enum verification_status "pending_approved_rejected"
        timestamp verified_at
        bigint verified_by FK "→users.id_admin"
        string document_path
        timestamp created_at
        timestamp updated_at
    }
    
    %% ============================================
    %% BLOOD REQUESTS (Actor: REQUESTER subtype)
    %% ============================================
    
    requester_profiles ||--o{ blood_requests : "posts (actor asymmetry)"
    organizations ||--|{ blood_requests : "escalates to"
    
    blood_requests {
        bigint id PK
        bigint requester_id FK "→requester_profiles.user_id"
        bigint organization_id FK "→organizations.id"
        enum blood_type_needed "A+_A-_B+_B-_AB+_AB-_O+_O-"
        int units_needed "DEFAULT_1"
        enum urgency "low_medium_critical"
        string hospital_location
        string city
        string province
        text notes
        string document_path
        boolean priority_confirmed "DERIVABLE_3NF_FLAG"
        enum confirmed_urgency "DERIVABLE_3NF_FLAG"
        enum status "open_awaiting_stock_fulfilled_expired"
        timestamp expires_at
        timestamp created_at
        timestamp updated_at
    }
    
    blood_requests ||--o{ responses : "receives"
    blood_requests ||--o{ donations : "fulfills"
    
    %% ============================================
    %% RESPONSES (Actor: DONOR subtype)
    %% ============================================
    
    donor_profiles ||--o{ responses : "submits (actor asymmetry)"
    
    responses {
        bigint id PK
        bigint blood_request_id FK "→blood_requests.id"
        bigint donor_id FK "→donor_profiles.user_id"
        enum status "interested_confirmed_declined"
        timestamp created_at
        timestamp updated_at
        string UK "blood_request_id,donor_id"
    }
    
    %% ============================================
    %% DONATIONS (Actor: DONOR subtype)
    %% ============================================
    
    donor_profiles ||--o{ donations : "creates (actor asymmetry)"
    
    donations {
        bigint id PK
        bigint donor_id FK "→donor_profiles.user_id"
        bigint blood_request_id FK "→blood_requests.id_NULLABLE"
        date donation_date
        string location
        timestamp created_at
        timestamp updated_at
    }
    
    %% ============================================
    %% DONATION DRIVES
    %% ============================================
    
    organizations ||--o{ donation_drives : "organizes"
    
    donation_drives {
        bigint id PK
        bigint organization_id FK "→organizations.id"
        string title
        text description
        decimal latitude
        decimal longitude
        string city
        date date
        time start_time
        time end_time
        enum status "pending_approved_ongoing_completed_cancelled"
        timestamp created_at
        timestamp updated_at
    }
    
    donation_drives ||--o{ drive_donations : "IDENTIFYING collects"
    
    %% ============================================
    %% DRIVE DONATIONS (Weak Entity - Actor: DONOR subtype)
    %% ============================================
    
    donor_profiles ||--o{ drive_donations : "attends (actor asymmetry)"
    
    drive_donations {
        bigint id PK "WEAK_ENTITY"
        bigint drive_id FK "IDENTIFYING_→donation_drives.id"
        bigint donor_id FK "→donor_profiles.user_id_NULLABLE"
        string walk_in_name "for_walk-ins"
        enum blood_type "A+_A-_B+_B-_AB+_AB-_O+_O-"
        int units_donated
        boolean attended
        timestamp created_at
        timestamp updated_at
    }
    
    %% ============================================
    %% BLOOD STOCK (Weak Entity - Derived Summary)
    %% ============================================
    
    organizations ||--o{ blood_stock : "IDENTIFYING maintains"
    
    blood_stock {
        bigint id PK "WEAK_ENTITY"
        bigint organization_id FK "IDENTIFYING_→organizations.id"
        enum blood_type "PARTIAL_KEY"
        int units_available "DERIVED_3NF_FLAG"
        timestamp created_at
        timestamp updated_at
        string UK "organization_id,blood_type"
    }
    
    %% ============================================
    %% BLOOD UNITS (Actor: DONOR subtype sources)
    %% ============================================
    
    organizations ||--o{ blood_units : "manages"
    donor_profiles ||--o{ blood_units : "sources (actor asymmetry)"
    
    blood_units {
        bigint id PK
        bigint organization_id FK "→organizations.id"
        enum blood_type "A+_A-_B+_B-_AB+_AB-_O+_O-"
        enum source "drive_walk_in_transfer"
        bigint donor_id FK "→donor_profiles.user_id_NULLABLE"
        date expires_at
        enum status "available_used_expired"
        timestamp created_at
        timestamp updated_at
    }
    
    %% ============================================
    %% STOCK MOVEMENTS (Actor: Organization handler)
    %% ============================================
    
    organizations ||--o{ stock_movements : "logs and performs"
    
    stock_movements {
        bigint id PK
        bigint organization_id FK "→organizations.id"
        enum blood_type "A+_A-_B+_B-_AB+_AB-_O+_O-"
        string type "INTAKE_DISPATCH_EXPIRE_ADJUST"
        int change
        bigint user_id FK "→organizations.user_id_NULLABLE"
        string reference
        timestamp created_at
        timestamp updated_at
    }
    
    %% ============================================
    %% AUDIT LOGS (Actor: ADMIN subtype)
    %% ============================================
    
    admin_profiles ||--o{ audit_logs : "records admin actions"
    
    audit_logs {
        bigint id PK
        bigint admin_id FK "→admin_profiles.user_id"
        string action
        text description
        timestamp created_at
        timestamp updated_at
    }
    
    %% ============================================
    %% NOTIFICATIONS (Polymorphic to all user types)
    %% ============================================
    
    users ||--o{ notifications : "all subtypes receive"
    
    notifications {
        uuid id PK
        string type
        string notifiable_type "User"
        bigint notifiable_id "→user.id"
        text data "JSON"
        timestamp read_at
        timestamp created_at
        timestamp updated_at
    }
    
    %% ============================================
    %% DRIVE RSVPS (PLANNED)
    %% ============================================
    
    donation_drives ||--o{ drive_rsvps : "receives"
    users ||--o{ drive_rsvps : "submits"
    
    drive_rsvps {
        bigint id PK "PLANNED"
        bigint drive_id FK "PLANNED_→donation_drives.id"
        bigint user_id FK "PLANNED_→users.id"
        enum status "PLANNED_pending_confirmed_cancelled"
        timestamp created_at "PLANNED"
        timestamp updated_at "PLANNED"
        string UK "PLANNED_drive_id,user_id"
    }
```

---

## 3. Relationship Cardinality Table

| Relationship | Parent Entity | Child Entity | Parent (min,max) | Child (min,max) | Enforced By |
|--------------|---------------|--------------|------------------|-----------------|-------------|
| **Specialization** | users | donor_profiles | (1,1) | (0,1) | FK `donor_profiles.user_id` → `users.id` UNIQUE |
| **Specialization** | users | requester_profiles | (1,1) | (0,1) | FK `requester_profiles.user_id` → `users.id` UNIQUE (PLANNED) |
| **Specialization (attribute)** | users | admin_profiles | (1,1) | (0,1) | Attribute discriminator `users.role='admin'` (virtual entity) |
| **Manages** | users | organizations | (1,1) | (0,1) | FK `organizations.user_id` → `users.id` UNIQUE |
| **Verifies Donors** | admin_profiles | donor_profiles | (1,1) | (0,N) | FK `donor_profiles.verified_by` → `users.id` WHERE `role='admin'` NULLABLE |
| **Verifies Orgs** | admin_profiles | organizations | (1,1) | (0,N) | FK `organizations.verified_by` → `users.id` WHERE `role='admin'` NULLABLE |
| **Records Audit** | admin_profiles | audit_logs | (1,1) | (0,N) | FK `audit_logs.admin_id` → `users.id` WHERE `role='admin'` |
| **Posts Request** | requester_profiles | blood_requests | (1,1) | (0,N) | FK `blood_requests.requester_id` → `users.id` (subtype actor) NOT NULL |
| **Escalates To** | organizations | blood_requests | (1,1) | (1,N) | FK `blood_requests.organization_id` → `organizations.id` NOT NULL |
| **Receives Response** | blood_requests | responses | (1,1) | (0,N) | FK `responses.blood_request_id` → `blood_requests.id` |
| **Submits Response** | donor_profiles | responses | (1,1) | (0,N) | FK `responses.donor_id` → `donor_profiles.user_id` (subtype actor) |
| **Fulfills Request** | blood_requests | donations | (1,1) | (0,N) | FK `donations.blood_request_id` → `blood_requests.id` NULLABLE |
| **Creates Donation** | donor_profiles | donations | (1,1) | (0,N) | FK `donations.donor_id` → `donor_profiles.user_id` (subtype actor) |
| **Organizes Drive** | organizations | donation_drives | (1,1) | (0,N) | FK `donation_drives.organization_id` → `organizations.id` |
| **Collects (IDENTIFYING)** | donation_drives | drive_donations | (1,1) | (0,N) | FK `drive_donations.drive_id` → `donation_drives.id` CASCADE (weak entity) |
| **Attends Drive** | donor_profiles | drive_donations | (1,1) | (0,N) | FK `drive_donations.donor_id` → `donor_profiles.user_id` (subtype actor) NULLABLE |
| **Maintains Stock (IDENTIFYING)** | organizations | blood_stock | (1,1) | (0,N) | FK `blood_stock.organization_id` → `organizations.id` CASCADE (weak entity) |
| **Manages Units** | organizations | blood_units | (1,1) | (0,N) | FK `blood_units.organization_id` → `organizations.id` |
| **Sources Unit** | donor_profiles | blood_units | (1,1) | (0,N) | FK `blood_units.donor_id` → `donor_profiles.user_id` (subtype actor) NULLABLE |
| **Logs Movement** | organizations | stock_movements | (1,1) | (0,N) | FK `stock_movements.organization_id` → `organizations.id` |
| **Performs Movement** | organizations | stock_movements | (1,1) | (0,N) | FK `stock_movements.user_id` → `organizations.user_id` (org handler) NULLABLE |
| **Receives Notification** | users | notifications | (1,1) | (0,N) | Polymorphic `notifiable_type='User', notifiable_id=user.id` (ALL subtypes) |
| **Receives RSVP** | donation_drives | drive_rsvps | (1,1) | (0,N) | FK `drive_rsvps.drive_id` → `donation_drives.id` (PLANNED) |
| **Submits RSVP** | users | drive_rsvps | (1,1) | (0,N) | FK `drive_rsvps.user_id` → `users.id` (PLANNED) |

**Notation**: (min,max) where min = minimum participation, max = maximum participation  
- (1,1) = exactly one (mandatory, single)
- (0,1) = optional, at most one
- (0,N) = optional, many
- (1,N) = mandatory, many

---

## 4. Design Justifications

### 4.1 Why Admin is DISJOINT (Separation of Duties)

Admin accounts are DISJOINT from Donor and Requester subtypes to enforce separation of duties and maintain audit integrity. Admins perform sensitive operations:
- Verify donor profiles (medical safety)
- Verify organization credentials (trust establishment)
- Review audit logs (accountability)

If an admin account could also be a donor or requester, it creates conflict of interest scenarios (self-verification, preferential treatment). Medical privacy regulations and audit trail reliability demand that admins use separate personal accounts for donation/request activities. This is enforced by the DISJOINT constraint circle (d) in the specialization hierarchy.

### 4.2 Why Requester is a Subtype (Corrected Assumption)

Per the zoocode specification, Requester is defined as a formal subtype with its own `requester_profiles` table (PLANNED). While the current migrations show `blood_requests.requester_id → users.id` without a subtype table, the zoocode specification represents the intended design where:
- Requester subtype tracks user-specific request history and eligibility
- Existence of `requester_profiles` row discriminates Requester from non-requester users
- Requester can OVERLAP with Donor (users can both donate and request blood)
- Future migrations will add `requester_profiles` table with metadata (request history, verification status, location preferences)

This corrects the earlier assumption that "all users can post requests without a subtype." The formal EERD reflects the target architecture, not the current incomplete implementation.

### 4.3 Why blood_requests.requester_id Targets users (Actor Asymmetry)

While Requester is a subtype discriminated by `requester_profiles` existence, the FK `blood_requests.requester_id` correctly targets `users.id` (not `requester_profiles.user_id`) because:
- The requesting action is performed by the User identity (supertype)
- The Requester subtype provides additional profile metadata but doesn't replace the User identity
- Organizations create requests on behalf of users, so the FK must reference the shared User table
- This allows future queries to join `users → blood_requests → requester_profiles` for full context

Actor asymmetry is maintained: only users with Requester profiles (existence-defined) should create blood_requests, enforced by application logic and future CHECK constraints.

### 4.4 Why blood_stock is Derived Summary (3NF Violation Flag)

`blood_stock.units_available` is marked as a 3NF violation because it's derivable from `blood_units`:
```sql
SELECT organization_id, blood_type, COUNT(*) as units_available
FROM blood_units
WHERE status = 'available'
GROUP BY organization_id, blood_type
```

This is **controlled redundancy** for performance: querying aggregated stock for dashboard displays would be prohibitively expensive across large `blood_units` tables. The redundancy is acceptable because:
- Writes are relatively infrequent (unit registration, expiration, dispatch)
- Reads are frequent (dashboard, request matching, stock alerts)
- Consistency is maintained by triggers or application-level transactions
- The weak entity relationship ensures CASCADE DELETE when organization is removed

Normalization theory flags this as denormalization, but it's a conscious design tradeoff documented here.

### 4.5 Why priority_confirmed is Derivable (3NF Violation Flag)

`blood_requests.priority_confirmed` and `confirmed_urgency` are derivable from the verification workflow:
- `priority_confirmed = (confirmed_urgency IS NOT NULL)`
- `confirmed_urgency` is set by admin review

This redundancy simplifies query filtering:
```sql
-- Without redundancy (requires NULL check)
WHERE confirmed_urgency IS NOT NULL

-- With redundancy (boolean index)
WHERE priority_confirmed = true
```

The boolean flag enables efficient indexing and avoids NULL semantics in application code. Consistency is maintained by database triggers or ORM observers that sync the two fields. This is another **controlled redundancy** documented as a 3NF flag.

---

## 5. Schema Discrepancies (Current vs. Target)

### 5.1 Missing Tables (PLANNED)

| Table | Status | Reason |
|-------|--------|--------|
| `requester_profiles` | PLANNED | Zoocode spec defines Requester as subtype with table, but no migration exists yet |
| `drive_rsvps` | PLANNED | Mentioned in requirements, not yet migrated |

### 5.2 Misleading Column Names

| Table | Column | Issue | Reality |
|-------|--------|-------|---------|
| `audit_logs` | `admin_id` | Name implies admin-only access | FK → `users.id`, accessible to any authenticated user per `AuditLog::record()` |

### 5.3 Normalization Flags

| Table | Column | Issue | Justification |
|-------|--------|-------|---------------|
| `blood_stock` | `units_available` | 3NF violation (derivable from `blood_units`) | Controlled redundancy for dashboard performance |
| `blood_requests` | `priority_confirmed` | 3NF violation (derivable from `confirmed_urgency IS NOT NULL`) | Boolean index for query performance |

---

## 6. Coronel & Rob Notation Summary

### Specialization Symbols
- **Circle (o)**: OVERLAPPING constraint
- **Circle (d)**: DISJOINT constraint
- **Single line to circle**: PARTIAL completeness
- **Double line to circle**: TOTAL completeness

### Discriminator Types
- **Existence-defined**: Subtype determined by presence of row in subtype table (`donor_profiles`, `requester_profiles`)
- **Attribute-defined**: Subtype determined by supertype attribute value (`users.role = 'admin'`)

### Entity Types
- **Strong entity**: Has independent primary key
- **Weak entity**: Existence-dependent on parent, uses identifying relationship (double line), partial key + parent FK

### Relationship Notation
- **Solid line**: Regular relationship
- **Double line**: Identifying relationship (weak entity dependency)
- **(min,max)**: Cardinality constraints on relationship participation

---

## 7. Implementation Notes

### Current State (Migrations)
- `users` table exists with `role` enum
- `donor_profiles` table exists (NOT renamed to "donors")
- `organizations` table exists with `user_id` FK
- NO `requester_profiles` table (target architecture requires creation)
- NO `drive_rsvps` table (planned feature)

### Target State (Zoocode Specification)
- Create `requester_profiles` table with `user_id` FK UNIQUE
- Create `drive_rsvps` table with composite unique constraint
- Maintain `users.role` enum for backward compatibility
- Enforce DISJOINT constraint: `users.role = 'admin'` prevents donor_profiles/requester_profiles rows
- Enforce OVERLAPPING: Users can have BOTH donor_profiles AND requester_profiles rows

### Migration Strategy
1. Add `requester_profiles` table
2. Backfill existing `blood_requests.requester_id` with requester_profiles rows
3. Add CHECK constraint: `blood_requests.requester_id` must exist in `requester_profiles.user_id`
4. Add application-level validation: admin role blocks donor/requester subtype creation
5. Add `drive_rsvps` table with foreign keys and unique constraint

---

**End of Formal EERD Specification**
