# BloodLink EERD — Complete Two-Column Format

**Version**: 6.2 (Complete Attributes, Two-Column Layout)  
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
        timestamp email_verified_at
        string password
        enum role
        string phone
        string city
        string province
        string remember_token
        timestamp created_at
        timestamp updated_at
    }
    
    %% =============================================
    %% LEFT COLUMN: DONOR & REQUESTER
    %% =============================================
    
    users ||--o| donor_profiles : "o"
    
    donor_profiles {
        bigint id PK
        bigint user_id FK
        enum blood_type
        date last_donation_date
        boolean is_available
        enum verification_status
        string id_document_path
        timestamp verified_at
        bigint verified_by FK
        text rejection_note
        timestamp created_at
        timestamp updated_at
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
        timestamp created_at
        timestamp updated_at
    }
    
    donations {
        bigint id PK
        bigint donor_id FK
        bigint blood_request_id FK
        date donation_date
        string location
        timestamp created_at
        timestamp updated_at
    }
    
    drive_donations {
        bigint id PK
        bigint drive_id FK
        bigint donor_id FK
        string walk_in_name
        enum blood_type
        int units_donated
        boolean attended
        timestamp created_at
        timestamp updated_at
    }
    
    blood_units {
        bigint id PK
        bigint organization_id FK
        bigint donor_id FK
        enum blood_type
        enum source
        date expires_at
        enum status
        timestamp created_at
        timestamp updated_at
    }
    
    users ||--o| requester_profiles : "o"
    
    requester_profiles {
        bigint id PK
        bigint user_id FK
        timestamp created_at
        timestamp updated_at
    }
    
    requester_profiles ||--o{ blood_requests : ""
    
    blood_requests {
        bigint id PK
        bigint requester_id FK
        bigint organization_id FK
        enum blood_type_needed
        int units_needed
        enum urgency
        string hospital_location
        string city
        string province
        text notes
        string document_path
        boolean priority_confirmed
        enum confirmed_urgency
        enum status
        timestamp expires_at
        timestamp created_at
        timestamp updated_at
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
        text description
        timestamp created_at
        timestamp updated_at
    }
    
    users ||--|| organizations : ""
    
    organizations {
        bigint id PK
        bigint user_id FK
        string org_name
        enum org_type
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
        enum verification_status
        timestamp verified_at
        bigint verified_by FK
        string document_path
        timestamp created_at
        timestamp updated_at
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
        text description
        decimal latitude
        decimal longitude
        string city
        date date
        time start_time
        time end_time
        enum status
        timestamp created_at
        timestamp updated_at
    }
    
    donation_drives ||--o{ drive_donations : ""
    
    blood_stock {
        bigint id PK
        bigint organization_id FK
        enum blood_type
        int units_available
        timestamp created_at
        timestamp updated_at
    }
    
    stock_movements {
        bigint id PK
        bigint organization_id FK
        enum blood_type
        string type
        int change
        bigint user_id FK
        string reference
        timestamp created_at
        timestamp updated_at
    }
    
    users ||--o{ notifications : ""
    
    notifications {
        uuid id PK
        string type
        string notifiable_type
        bigint notifiable_id
        text data
        timestamp read_at
        timestamp created_at
        timestamp updated_at
    }
```

---

## Specialization Hierarchy

**USER (Supertype)**
- **(o) OVERLAPPING**: DONOR + REQUESTER can coexist
- **(d) DISJOINT**: ADMIN cannot be DONOR or REQUESTER
- **PARTIAL**: User may have 0, 1, or 2 subtype rows

---

## Actor Asymmetry Summary

| Subtype | Performs Processes |
|---------|-------------------|
| **DONOR** | responses, donations, drive_donations, blood_units (sourcing) |
| **REQUESTER** | blood_requests |
| **ADMIN** | verifications (donor_profiles, organizations), audit_logs |
| **ORGANIZATION** | blood_requests (escalation), donation_drives, blood_stock, blood_units, stock_movements |
| **USER** | notifications only (polymorphic to ALL subtypes) |

---

## Annotations

- **PK** = Primary Key
- **FK** = Foreign Key
- **UK** = Unique Key
- **(o)** = OVERLAPPING constraint
- **(d)** = DISJOINT constraint

---

**End of Complete EERD**
