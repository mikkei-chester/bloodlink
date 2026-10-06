```mermaid
erDiagram
    %% ========================================
    %% CORE ENTITIES
    %% ========================================
    
    users {
        bigint id PK "AUTO_INCREMENT"
        string name "NOT NULL"
        string email UK "NOT NULL, UNIQUE"
        timestamp email_verified_at
        string password "NOT NULL"
        enum role "donor, requester, admin - DEFAULT donor"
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
        enum blood_type "A+, A-, B+, B-, AB+, AB-, O+, O-"
        date last_donation_date
        boolean is_available "DEFAULT true"
        string verification_status "pending, approved, rejected - DEFAULT pending"
        string id_document_path
        timestamp verified_at
        bigint verified_by FK "references users.id"
        text rejection_note
        timestamp created_at
        timestamp updated_at
    }
    
    organizations {
        bigint id PK "AUTO_INCREMENT"
        bigint user_id FK "NOT NULL, UNIQUE"
        string org_name "NOT NULL"
        enum org_type "hospital, blood_bank, ngo, other"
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
        enum verification_status "pending, approved, rejected - DEFAULT pending"
        timestamp verified_at
        bigint verified_by FK "references users.id"
        string document_path
        timestamp created_at
        timestamp updated_at
    }
    
    %% ========================================
    %% BLOOD REQUEST & RESPONSE
    %% ========================================
    
    blood_requests {
        bigint id PK "AUTO_INCREMENT"
        bigint requester_id FK "NOT NULL"
        bigint organization_id FK "NOT NULL"
        enum blood_type_needed "A+, A-, B+, B-, AB+, AB-, O+, O-"
        int units_needed "DEFAULT 1"
        enum urgency "low, medium, critical"
        string hospital_location "NOT NULL"
        string city "NOT NULL"
        string province
        text notes
        string document_path
        boolean priority_confirmed "DEFAULT false"
        enum confirmed_urgency "low, medium, critical"
        enum status "open, awaiting_stock, fulfilled, expired - DEFAULT open"
        timestamp expires_at
        timestamp created_at
        timestamp updated_at
    }
    
    responses {
        bigint id PK "AUTO_INCREMENT"
        bigint blood_request_id FK "NOT NULL"
        bigint donor_id FK "NOT NULL"
        enum status "interested, confirmed, declined - DEFAULT interested"
        timestamp created_at
        timestamp updated_at
    }
    
    donations {
        bigint id PK "AUTO_INCREMENT"
        bigint donor_id FK "NOT NULL"
        bigint blood_request_id FK
        date donation_date "NOT NULL"
        string location "NOT NULL"
        timestamp created_at
        timestamp updated_at
    }
    
    %% ========================================
    %% DONATION DRIVES
    %% ========================================
    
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
        time end_time
        enum status "upcoming, ongoing, completed, cancelled - DEFAULT upcoming"
        timestamp created_at
        timestamp updated_at
    }
    
    drive_donations {
        bigint id PK "AUTO_INCREMENT"
        bigint drive_id FK "NOT NULL"
        bigint donor_id FK
        string walk_in_name "for anonymous donors"
        enum blood_type "A+, A-, B+, B-, AB+, AB-, O+, O-"
        int units_donated "DEFAULT 1"
        boolean attended "DEFAULT true"
        timestamp created_at
        timestamp updated_at
    }
    
    %% ========================================
    %% INVENTORY MANAGEMENT
    %% ========================================
    
    blood_stock {
        bigint id PK "AUTO_INCREMENT"
        bigint organization_id FK "NOT NULL"
        enum blood_type UK "A+, A-, B+, B-, AB+, AB-, O+, O-"
        int units_available "DEFAULT 0"
        timestamp created_at
        timestamp updated_at
    }
    
    blood_units {
        bigint id PK "AUTO_INCREMENT"
        bigint organization_id FK "NOT NULL"
        enum blood_type "A+, A-, B+, B-, AB+, AB-, O+, O-"
        enum source "drive, walk_in, transfer - DEFAULT walk_in"
        bigint donor_id FK
        date expires_at "NOT NULL"
        enum status "available, used, expired - DEFAULT available"
        timestamp created_at
        timestamp updated_at
    }
    
    stock_movements {
        bigint id PK "AUTO_INCREMENT"
        bigint organization_id FK "NOT NULL"
        enum blood_type "A+, A-, B+, B-, AB+, AB-, O+, O-"
        string type "INTAKE, DISPATCH, EXPIRE, ADJUST"
        int change "positive or negative"
        bigint user_id FK
        string reference "reference to related entity"
        timestamp created_at
        timestamp updated_at
    }
    
    %% ========================================
    %% AUDIT & NOTIFICATIONS
    %% ========================================
    
    audit_logs {
        bigint id PK "AUTO_INCREMENT"
        bigint admin_id FK "NOT NULL"
        string action "NOT NULL"
        text description "NOT NULL"
        timestamp created_at
        timestamp updated_at
    }
    
    notifications {
        uuid id PK
        string type "NOT NULL"
        string notifiable_type "polymorphic"
        bigint notifiable_id "polymorphic"
        text data "NOT NULL"
        timestamp read_at
        timestamp created_at
        timestamp updated_at
    }
    
    %% ========================================
    %% AUTHENTICATION & SESSIONS
    %% ========================================
    
    password_reset_tokens {
        string email PK
        string token "NOT NULL"
        timestamp created_at
    }
    
    sessions {
        string id PK
        bigint user_id FK
        string ip_address "45 chars max"
        text user_agent
        text payload "NOT NULL"
        int last_activity "indexed"
    }
    
    %% ========================================
    %% RELATIONSHIPS - CORE USER SYSTEM
    %% ========================================
    
    %% User to Donor Profile (1:1)
    users ||--o| donor_profiles : "has one profile if role=donor"
    
    %% User to Organization (1:1)
    users ||--o| organizations : "has one organization if role=requester"
    
    %% User as Verifier (1:M)
    users ||--o{ donor_profiles : "admin verifies"
    users ||--o{ organizations : "admin approves"
    
    %% ========================================
    %% RELATIONSHIPS - BLOOD REQUESTS
    %% ========================================
    
    %% Blood Requests
    users ||--o{ blood_requests : "requester creates"
    organizations ||--o{ blood_requests : "organization receives"
    blood_requests ||--o{ responses : "receives responses"
    blood_requests ||--o{ donations : "fulfills with donations"
    
    %% Responses (M:N resolution)
    users ||--o{ responses : "donor responds to"
    
    %% Donations
    users ||--o{ donations : "donor contributes"
    
    %% ========================================
    %% RELATIONSHIPS - DONATION DRIVES
    %% ========================================
    
    organizations ||--o{ donation_drives : "organizes drives"
    donation_drives ||--o{ drive_donations : "collects donations at"
    users ||--o{ drive_donations : "donor attends drive"
    
    %% ========================================
    %% RELATIONSHIPS - INVENTORY
    %% ========================================
    
    organizations ||--o{ blood_stock : "maintains stock summary"
    organizations ||--o{ blood_units : "manages individual units"
    organizations ||--o{ stock_movements : "logs inventory changes"
    users ||--o{ blood_units : "donor source"
    users ||--o{ stock_movements : "user performs action"
    
    %% ========================================
    %% RELATIONSHIPS - AUDIT & NOTIFICATIONS
    %% ========================================
    
    users ||--o{ audit_logs : "admin performs action"
    users ||--o{ sessions : "has active sessions"
```
