# BloodLink EERD — Two-Column Academic Format

**Version**: 6.0 (Strict Two-Column Layout)  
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
        string email UK
        enum role "donor_req_admin"
        string phone
        string city
        string province
    }
    
    %% =============================================
    %% LEFT COLUMN: DONOR & REQUESTER SUBTYPES
    %% =============================================
    
    users ||--o| donor_profiles : "o OVERLAP"
    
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
        int units_donated
    }
    
    blood_units {
        bigint id PK
        bigint organization_id FK
        bigint donor_id FK
        enum blood_type
        enum status
    }
    
    users ||--o| requester_profiles : "o OVERLAP"
    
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
        enum status
    }
    
    blood_requests ||--o{ responses : ""
    blood_requests ||--o{ donations : ""
    
    %% =============================================
    %% RIGHT COLUMN: ADMIN & ORGANIZATION
    %% =============================================
    
    users ||--o| admin_profiles : "d DISJOINT"
    
    admin_profiles {
        string VIRTUAL "role=admin"
        bigint user_id PK_FK
    }
    
    admin_profiles ||--o{ donor_profiles : "verifies"
    admin_profiles ||--o{ organizations : "verifies"
    admin_profiles ||--o{ audit_logs : ""
    
    audit_logs {
        bigint id PK
        bigint admin_id FK
        string action
        text description
    }
    
    users ||--|| organizations : "manages"
    
    organizations {
        bigint id PK
        bigint user_id FK
        string org_name
        enum org_type
        enum verification_status
        bigint verified_by FK
    }
    
    organizations ||--o{ blood_requests : "escalates"
    organizations ||--o{ donation_drives : ""
    organizations ||--o{ blood_stock : ""
    organizations ||--o{ blood_units : ""
    organizations ||--o{ stock_movements : ""
    
    donation_drives {
        bigint id PK
        bigint organization_id FK
        string title
        date date
        enum status
    }
    
    donation_drives ||--o{ drive_donations : "collects"
    
    blood_stock {
        bigint id PK
        bigint organization_id FK
        enum blood_type
        int units_available
    }
    
    stock_movements {
        bigint id PK
        bigint organization_id FK
        enum blood_type
        string type
        int change
    }
    
    users ||--o{ notifications : "ALL"
    
    notifications {
        uuid id PK
        string notifiable_type
        bigint notifiable_id
    }
```

---

## Layout Structure

```
                    USER (Supertype)
                          │
        ┌─────────────────┼─────────────────┐
        │                 │                 │
    (o) OVERLAP       (o) OVERLAP      (d) DISJOINT
        │                 │                 │
   DONOR_PROFILES    REQUESTER_PROFILES  ADMIN_PROFILES
   
   LEFT COLUMN              RIGHT COLUMN
   ───────────              ────────────
   • DONOR                  • ADMIN
     - responses              - audit_logs
     - donations              - verifications
     - drive_donations      
     - blood_units          • ORGANIZATION
                              - blood_requests
   • REQUESTER                - donation_drives
     - blood_requests         - blood_stock
                              - blood_units
                              - stock_movements
```

---

## Specialization Constraints

- **(o) OVERLAPPING**: DONOR + REQUESTER can coexist (same user can donate and request)
- **(d) DISJOINT**: ADMIN cannot be DONOR or REQUESTER (separation of duties)
- **PARTIAL**: User may have 0, 1, or 2 subtype rows

---

## Entity Annotations

- **PK** = Primary Key
- **FK** = Foreign Key
- **UK** = Unique Key
- **VIRTUAL** = No physical table (attribute discriminator: `users.role='admin'`)

---

**End of Two-Column EERD**
