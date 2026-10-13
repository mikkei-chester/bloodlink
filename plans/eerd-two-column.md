# BloodLink EERD — Two-Column Academic Format

**Version**: 5.3 (Strict Two-Column Layout)  
**Date**: 2026-10-09  
**Notation**: Coronel & Rob Enhanced Entity-Relationship Diagram

---

## Entity-Relationship Diagram (Two-Column Layout)

```mermaid
erDiagram
    %% ===== LEFT COLUMN =====
    
    users {
        bigint id PK
        string name
        string email UK
        enum role
        string phone
        string city
    }
    
    users ||--o| donor_profiles : "o"
    users ||--o| requester_profiles : "o"
    users ||--o| admin_profiles : "d"
    
    donor_profiles {
        bigint id PK
        bigint user_id FK
        enum blood_type
        enum verification_status
        bigint verified_by FK
    }
    
    requester_profiles {
        bigint id PK
        bigint user_id FK
    }
    
    admin_profiles {
        string VIRTUAL
        bigint user_id PK_FK
    }
    
    blood_requests {
        bigint id PK
        bigint requester_id FK
        bigint organization_id FK
        enum blood_type_needed
        enum urgency
        enum status
    }
    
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
    }
    
    audit_logs {
        bigint id PK
        bigint admin_id FK
        string action
        text description
    }
    
    %% ===== RIGHT COLUMN =====
    
    organizations {
        bigint id PK
        bigint user_id FK
        string org_name
        enum org_type
        enum verification_status
        bigint verified_by FK
    }
    
    donation_drives {
        bigint id PK
        bigint organization_id FK
        string title
        date date
        time start_time
        enum status
    }
    
    drive_donations {
        bigint id PK
        bigint drive_id FK
        bigint donor_id FK
        enum blood_type
        int units_donated
    }
    
    blood_stock {
        bigint id PK
        bigint organization_id FK
        enum blood_type
        int units_available
    }
    
    blood_units {
        bigint id PK
        bigint organization_id FK
        bigint donor_id FK
        enum blood_type
        enum status
        date expires_at
    }
    
    stock_movements {
        bigint id PK
        bigint organization_id FK
        enum blood_type
        string type
        int change
    }
    
    notifications {
        uuid id PK
        string notifiable_type
        bigint notifiable_id
        text data
    }
    
    %% === RELATIONSHIPS ===
    
    admin_profiles ||--o{ donor_profiles : "verifies"
    admin_profiles ||--o{ organizations : "verifies"
    admin_profiles ||--o{ audit_logs : "records"
    
    requester_profiles ||--o{ blood_requests : "posts"
    organizations ||--o{ blood_requests : "escalates"
    
    donor_profiles ||--o{ responses : "submits"
    blood_requests ||--o{ responses : "receives"
    
    donor_profiles ||--o{ donations : "creates"
    blood_requests ||--o{ donations : "fulfills"
    
    organizations ||--o{ donation_drives : "organizes"
    donation_drives ||--o{ drive_donations : "collects"
    donor_profiles ||--o{ drive_donations : "attends"
    
    organizations ||--o{ blood_stock : "maintains"
    organizations ||--o{ blood_units : "manages"
    donor_profiles ||--o{ blood_units : "sources"
    
    organizations ||--o{ stock_movements : "logs"
    
    users ||--o{ notifications : "receives"
    users ||--|| organizations : "manages"
```

---

## Specialization Hierarchy

**USER (Supertype)**
- Specializes into three subtypes:
  - **DONOR** (o) - overlapping with REQUESTER
  - **REQUESTER** (o) - overlapping with DONOR
  - **ADMIN** (d) - disjoint from both

**Constraints:**
- (o) = OVERLAPPING: User can be both DONOR and REQUESTER
- (d) = DISJOINT: ADMIN cannot be DONOR or REQUESTER
- (│) = PARTIAL: User may have 0, 1, or 2 subtype rows

---

## Actor Asymmetry Summary

| Subtype | Performs Processes |
|---------|-------------------|
| **DONOR** | responses, donations, drive_donations, blood_units (sourcing) |
| **REQUESTER** | blood_requests |
| **ADMIN** | donor verification, org verification, audit_logs |
| **ORGANIZATION** | blood_requests (escalation), donation_drives, blood_stock, blood_units, stock_movements |
| **USER** | notifications (polymorphic only) |

---

## Annotations

- **PK** = Primary Key
- **FK** = Foreign Key  
- **UK** = Unique Key
- **VIRTUAL** = No physical table (attribute discriminator)
- **(o)** = Overlapping constraint
- **(d)** = Disjoint constraint

---

**End of Two-Column EERD**
