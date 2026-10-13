# BloodLink EERD — Minimal Two-Column Format

**Version**: 6.1 (Minimal Academic Style)  
**Date**: 2026-10-09  
**Notation**: Coronel & Rob Enhanced Entity-Relationship Diagram

---

## Entity-Relationship Diagram

```mermaid
erDiagram
    %% =============================================
    %% SUPERTYPE (TOP CENTER)
    %% =============================================
    
    users {
        bigint id PK
        string name
        string email
        enum role
        string phone
        string city
    }
    
    %% =============================================
    %% LEFT COLUMN: DONOR & REQUESTER
    %% =============================================
    
    users ||--o| donor_profiles : "o"
    
    donor_profiles {
        bigint id PK
        bigint user_id FK
        enum blood_type
        enum verification_status
        bigint verified_by FK
    }
    
    donor_profiles ||--o{ responses : ""
    donor_profiles ||--o{ donations : ""
    donor_profiles ||--o{ drive_donations : ""
    donor_profiles ||--o{ blood_units : ""
    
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
    
    drive_donations {
        bigint id PK
        bigint drive_id FK
        bigint donor_id FK
        enum blood_type
    }
    
    blood_units {
        bigint id PK
        bigint organization_id FK
        bigint donor_id FK
        enum blood_type
    }
    
    users ||--o| requester_profiles : "o"
    
    requester_profiles {
        bigint id PK
        bigint user_id FK
    }
    
    requester_profiles ||--o{ blood_requests : ""
    
    blood_requests {
        bigint id PK
        bigint requester_id FK
        bigint organization_id FK
        enum blood_type_needed
        enum urgency
    }
    
    blood_requests ||--o{ responses : ""
    blood_requests ||--o{ donations : ""
    
    %% =============================================
    %% RIGHT COLUMN: ADMIN & ORGANIZATION
    %% =============================================
    
    users ||--o| admin_profiles : "d"
    
    admin_profiles {
        bigint user_id PK_FK
    }
    
    admin_profiles ||--o{ donor_profiles : "verifies"
    admin_profiles ||--o{ organizations : "verifies"
    admin_profiles ||--o{ audit_logs : ""
    
    audit_logs {
        bigint id PK
        bigint admin_id FK
        string action
    }
    
    users ||--|| organizations : ""
    
    organizations {
        bigint id PK
        bigint user_id FK
        string org_name
        enum org_type
        bigint verified_by FK
    }
    
    organizations ||--o{ blood_requests : ""
    organizations ||--o{ donation_drives : ""
    organizations ||--o{ blood_stock : ""
    organizations ||--o{ blood_units : ""
    organizations ||--o{ stock_movements : ""
    
    donation_drives {
        bigint id PK
        bigint organization_id FK
        string title
        date date
    }
    
    donation_drives ||--o{ drive_donations : ""
    
    blood_stock {
        bigint id PK
        bigint organization_id FK
        enum blood_type
    }
    
    stock_movements {
        bigint id PK
        bigint organization_id FK
        enum blood_type
    }
    
    users ||--o{ notifications : ""
    
    notifications {
        uuid id PK
        bigint notifiable_id
    }
```

---

## Notation

- **PK** = Primary Key
- **FK** = Foreign Key
- **(o)** = OVERLAPPING constraint
- **(d)** = DISJOINT constraint

---

**End of EERD**
