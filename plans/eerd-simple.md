# BloodLink EERD — Two-Column Academic Format

**Version**: 5.2 (Academic ER Diagram Style)  
**Date**: 2026-10-09  
**Notation**: Coronel & Rob Enhanced Entity-Relationship Diagram

---

## Complete Entity-Relationship Diagram with Actor Asymmetry

```mermaid
erDiagram
    %% ============================================
    %% COLUMN 1: USER HIERARCHY & DONOR PROCESSES
    %% ============================================
    
    users ||--o| donor_profiles : "specializes (o)"
    users ||--o| requester_profiles : "specializes (o)"
    users ||--o| admin_profiles : "discriminates (d)"
    
    users {
        bigint id PK
        string name
        string email UK
        enum role "donor_requester_admin"
        string phone
        string city
        string province
    }
    
    %% DONOR SUBTYPE
    donor_profiles {
        bigint id PK
        bigint user_id FK "→users.id"
        enum blood_type
        boolean is_available
        enum verification_status
        bigint verified_by FK "→admin"
    }
    
    %% DONOR PROCESSES
    donor_profiles ||--o{ responses : "submits"
    donor_profiles ||--o{ donations : "creates"
    donor_profiles ||--o{ drive_donations : "attends"
    donor_profiles ||--o{ blood_units : "sources"
    
    responses {
        bigint id PK
        bigint blood_request_id FK
        bigint donor_id FK
        enum status
    }
    
    donations {
        bigint id PK
        bigint donor_id FK
        bigint blood_request_id FK
        date donation_date
        string location
    }
    
    drive_donations {
        bigint id PK
        bigint drive_id FK "WEAK"
        bigint donor_id FK
        string walk_in_name
        enum blood_type
        int units_donated
    }
    
    blood_units {
        bigint id PK
        bigint organization_id FK
        bigint donor_id FK
        enum blood_type
        enum source
        enum status
        date expires_at
    }
    
    %% ============================================
    %% COLUMN 2: ADMIN, REQUESTER & ORG PROCESSES
    %% ============================================
    
    %% ADMIN SUBTYPE (VIRTUAL)
    admin_profiles {
        string VIRTUAL "role=admin"
        bigint user_id PK_FK
    }
    
    %% ADMIN PROCESSES
    admin_profiles ||--o{ donor_profiles : "verifies"
    admin_profiles ||--o{ organizations : "verifies"
    admin_profiles ||--o{ audit_logs : "records"
    
    audit_logs {
        bigint id PK
        bigint admin_id FK
        string action
        text description
    }
    
    %% REQUESTER SUBTYPE
    requester_profiles {
        bigint id PK "PLANNED"
        bigint user_id FK "PLANNED"
    }
    
    %% REQUESTER PROCESSES
    requester_profiles ||--o{ blood_requests : "posts"
    
    blood_requests {
        bigint id PK
        bigint requester_id FK
        bigint organization_id FK
        enum blood_type_needed
        int units_needed
        enum urgency
        enum status
        boolean priority_confirmed "3NF_FLAG"
    }
    
    blood_requests ||--o{ responses : "receives"
    blood_requests ||--o{ donations : "fulfills"
    
    %% ORGANIZATION PROCESSES
    users ||--|| organizations : "manages"
    
    organizations {
        bigint id PK
        bigint user_id FK
        string org_name
        enum org_type
        enum verification_status
        bigint verified_by FK "→admin"
        boolean has_blood_storage
    }
    
    organizations ||--o{ blood_requests : "escalates"
    organizations ||--o{ donation_drives : "organizes"
    organizations ||--o{ blood_stock : "maintains"
    organizations ||--o{ blood_units : "manages"
    organizations ||--o{ stock_movements : "logs"
    
    donation_drives {
        bigint id PK
        bigint organization_id FK
        string title
        date date
        time start_time
        time end_time
        enum status
    }
    
    donation_drives ||--o{ drive_donations : "collects WEAK"
    
    blood_stock {
        bigint id PK "WEAK"
        bigint organization_id FK
        enum blood_type
        int units_available "3NF_FLAG"
    }
    
    stock_movements {
        bigint id PK
        bigint organization_id FK
        enum blood_type
        string type
        int change
        bigint user_id FK
    }
    
    %% POLYMORPHIC (ALL SUBTYPES)
    users ||--o{ notifications : "receives ALL"
    
    notifications {
        uuid id PK
        string notifiable_type
        bigint notifiable_id
        text data
        timestamp read_at
    }
```

---

## Specialization Constraints

### OVERLAPPING (o) - Donor + Requester
- User can have BOTH donor_profiles AND requester_profiles rows
- Enables users to both donate blood and request blood
- Existence-defined discriminators

### DISJOINT (d) - Admin
- User with `role='admin'` CANNOT have donor_profiles or requester_profiles
- Enforces separation of duties
- Attribute-defined discriminator (no physical table)

### PARTIAL (│) - Completeness
- User may have 0, 1, or 2 subtype rows
- Not all users must be donors, requesters, or admins

---

## Actor Asymmetry Design

### USER Supertype
**ONLY** manages notifications (polymorphic to all subtypes).  
No process-specific relationships on supertype.

### DONOR Subtype Processes
- [`responses`](plans/eerd-simple.md:70) - submits interest in blood requests
- [`donations`](plans/eerd-simple.md:77) - creates donation records
- [`drive_donations`](plans/eerd-simple.md:84) - attends donation drives
- [`blood_units`](plans/eerd-simple.md:92) - sources blood units

### REQUESTER Subtype Processes
- [`blood_requests`](plans/eerd-simple.md:132) - posts blood requests

### ADMIN Subtype Processes
- [`donor_profiles`](plans/eerd-simple.md:42) verification - via `verified_by` FK
- [`organizations`](plans/eerd-simple.md:162) verification - via `verified_by` FK
- [`audit_logs`](plans/eerd-simple.md:114) - records admin actions

### ORGANIZATION Processes
- [`blood_requests`](plans/eerd-simple.md:162) - escalates requests
- [`donation_drives`](plans/eerd-simple.md:178) - organizes drives
- [`blood_stock`](plans/eerd-simple.md:190) - maintains inventory (WEAK ENTITY)
- [`blood_units`](plans/eerd-simple.md:92) - manages unit lifecycle
- [`stock_movements`](plans/eerd-simple.md:198) - logs inventory changes

---

## Entity Annotations

| Annotation | Meaning | Example |
|------------|---------|---------|
| **PK** | Primary Key | `users.id` |
| **FK** | Foreign Key | `donor_profiles.user_id → users.id` |
| **UK** | Unique Key | `users.email` |
| **WEAK** | Weak Entity (identifying relationship) | `blood_stock`, `drive_donations` |
| **VIRTUAL** | No physical table (attribute discriminator) | `admin_profiles` |
| **PLANNED** | Not yet migrated | `requester_profiles` |
| **3NF_FLAG** | Controlled redundancy | `blood_stock.units_available` |

---

## Key Relationships

### Weak Entities (Identifying Relationships)
- [`blood_stock`](plans/eerd-simple.md:190) identified by `(organization_id, blood_type)`
- [`drive_donations`](plans/eerd-simple.md:84) identified by `(drive_id, donor_id)`

### 3NF Violations (Controlled Redundancy)
- [`blood_stock.units_available`](plans/eerd-simple.md:195) - derivable from `blood_units` count
- [`blood_requests.priority_confirmed`](plans/eerd-simple.md:140) - derivable from `confirmed_urgency IS NOT NULL`

Both justified for query performance on high-traffic dashboard operations.

---

## Cardinality Legend

- `||--||` : one-to-one (mandatory both sides)
- `||--o|` : one-to-zero-or-one (optional right side)
- `||--o{` : one-to-many (optional many)
- `||--|{` : one-to-many (mandatory many)

---

**End of EERD Specification**
