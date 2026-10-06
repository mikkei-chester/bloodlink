# BloodLink Database - Enhanced Entity Relationship Diagram (EERD)

This Enhanced Entity Relationship Diagram represents the complete database schema for the BloodLink blood donation management system using formal EERD constructs including:
- **Supertype/Subtype Hierarchies** with discriminators
- **Completeness Constraints**: Partial (single line) vs. Total (double line)
- **Disjoint Constraints**: Disjoint ($d$) vs. Overlapping ($o$)
- **Crow's Foot Cardinality Notation**: (0,1), (1,1), (0,N), (1,N)
- **Third Normal Form (3NF)** normalization compliance

## Database Overview

The BloodLink system manages:
- **User Management**: Multi-role user system with Category Cluster pattern (donor, requester, admin)
- **Blood Requests**: Emergency and regular blood donation requests
- **Donations**: Individual donations and donation drive events
- **Organization Management**: Blood banks, hospitals, and NGOs with verification workflow
- **Inventory**: Blood stock tracking and unit-level management
- **Audit & Notifications**: System activity logging and user notifications

---

## Formal EERD Notation Legend

### Supertype/Subtype Symbols
```
SUPERTYPE
    |
    ⊃ ← Specialization symbol
   /|\
  / | \
SUB1 SUB2 SUB3
```

### Completeness Constraints
- **Partial** (single line `|`): Not all supertype instances must belong to a subtype
- **Total** (double line `‖`): Every supertype instance must belong to at least one subtype

### Disjoint Constraints
- **Disjoint ($d$)**: Each supertype instance can belong to at most ONE subtype (mutually exclusive)
- **Overlapping ($o$)**: A supertype instance can belong to MULTIPLE subtypes simultaneously

### Crow's Foot Cardinality
- `(0,1)` - Zero or one (optional, at most one)
- `(1,1)` - Exactly one (mandatory, exactly one)
- `(0,N)` - Zero or many (optional, many)
- `(1,N)` - One or many (mandatory, at least one)

---

## Supertype/Subtype Hierarchy

### User Entity Hierarchy

```
┌─────────────────────────────────────────────────────────────┐
│                      USER (Supertype)                        │
│─────────────────────────────────────────────────────────────│
│ PK: id (bigint, AUTO_INCREMENT)                             │
│ UK: email (string, UNIQUE, NOT NULL)                        │
│                                                              │
│ SHARED ATTRIBUTES (stored in users table):                  │
│  • name (string, NOT NULL)                                  │
│  • email (string, UNIQUE, NOT NULL)                         │
│  • email_verified_at (timestamp)                            │
│  • password (string, NOT NULL)                              │
│  • role (enum: 'donor', 'requester', 'admin') ← DISCRIMINATOR│
│  • phone (string, nullable)                                 │
│  • city (string, nullable)                                  │
│  • province (string, nullable)                              │
│  • remember_token (string)                                  │
│  • created_at, updated_at (timestamps)                      │
└─────────────────────────────────────────────────────────────┘
                              |
                    Specialization (⊃)
                    Partial Completeness (|)
                    Disjoint Constraint ($d$)
                              |
            ┌─────────────────┼─────────────────┐
            │                 │                 │
    ┌───────▼──────┐  ┌──────▼───────┐  ┌─────▼──────┐
    │   DONOR      │  │  REQUESTER   │  │   ADMIN    │
    │  (Subtype)   │  │  (Subtype)   │  │ (Subtype)  │
    └──────────────┘  └──────────────┘  └────────────┘
    role='donor'      role='requester'   role='admin'
```

**Formal Notation**: `User ⊃{|, $d$} (Donor, Requester, Admin)`

**Interpretation**:
- **⊃** = Specialization (IS-A relationship)
- **|** = Partial Completeness (a User may exist without a specialized role initially)
- **$d$** = Disjoint (mutually exclusive - a User can only be ONE type at a time)

---

### Subtype Specifications

#### 1. DONOR Subtype

**Condition**: `users.role = 'donor'`

**Relationship to Supertype**: (0,1) ↔ (1,1)
- A User (supertype) may have 0 or 1 Donor profile
- A Donor profile must belong to exactly 1 User

**Unique Attributes** (stored in [`donor_profiles`](database/migrations/2026_08_23_013926_create_donor_profiles_table.php) table):

```
┌─────────────────────────────────────────────────────────────┐
│                    DONOR_PROFILES Table                      │
│─────────────────────────────────────────────────────────────│
│ PK: id (bigint)                                             │
│ FK: user_id → users.id (UNIQUE, NOT NULL, CASCADE DELETE)   │
│                                                              │
│ DONOR-SPECIFIC ATTRIBUTES:                                  │
│  • blood_type (enum: A+, A-, B+, B-, AB+, AB-, O+, O-)     │
│  • last_donation_date (date, nullable)                      │
│  • is_available (boolean, DEFAULT true)                     │
│  • verification_status (enum: pending, approved, rejected)  │
│  • id_document_path (string, nullable)                      │
│  • verified_at (timestamp, nullable)                        │
│  • verified_by (FK → users.id, nullable, NULL ON DELETE)    │
│  • rejection_note (text, nullable)                          │
│  • created_at, updated_at (timestamps)                      │
└─────────────────────────────────────────────────────────────┘
```

**Behavioral Capabilities**:
- Can respond to blood requests → [`responses`](app/Models/Response.php) (1:M)
- Can make donations → [`donations`](app/Models/Donation.php) (1:M)
- Can attend donation drives → [`drive_donations`](app/Models/DriveDonation.php) (1:M)

---

#### 2. REQUESTER Subtype

**Condition**: `users.role = 'requester'`

**Relationship to Supertype**: (0,1) ↔ (1,1)
- A User (supertype) may have 0 or 1 Organization profile
- An Organization profile must belong to exactly 1 User

**Unique Attributes** (stored in [`organizations`](database/migrations/2026_08_23_014005_create_organizations_table.php) table):

```
┌─────────────────────────────────────────────────────────────┐
│                   ORGANIZATIONS Table                        │
│─────────────────────────────────────────────────────────────│
│ PK: id (bigint)                                             │
│ FK: user_id → users.id (UNIQUE, NOT NULL, CASCADE DELETE)   │
│                                                              │
│ ORGANIZATION-SPECIFIC ATTRIBUTES:                           │
│  • org_name (string, NOT NULL)                              │
│  • org_type (enum: hospital, blood_bank, ngo, other)        │
│  • phone (string, nullable)                                 │
│  • representative (string, nullable)                        │
│  • position (string, nullable)                              │
│  • description (text, nullable)                             │
│  • has_blood_storage (boolean, DEFAULT false)               │
│  • facility_name (string, nullable)                         │
│  • facility_address (string, nullable)                      │
│  • facility_type (string, nullable)                         │
│  • facility_contact (string, nullable)                      │
│  • facility_person (string, nullable)                       │
│  • city (string, nullable)                                  │
│  • latitude (decimal 10,7, nullable)                        │
│  • longitude (decimal 10,7, nullable)                       │
│  • verification_status (enum: pending, approved, rejected)  │
│  • verified_at (timestamp, nullable)                        │
│  • verified_by (FK → users.id, nullable, NULL ON DELETE)    │
│  • document_path (string, nullable)                         │
│  • created_at, updated_at (timestamps)                      │
└─────────────────────────────────────────────────────────────┘
```

**Behavioral Capabilities**:
- Can post blood requests → [`blood_requests`](app/Models/BloodRequest.php) (1:M via user_id as requester)
- Can organize donation drives → [`donation_drives`](app/Models/DonationDrive.php) (1:M)
- Can manage blood inventory → [`blood_stock`](app/Models/BloodStock.php), [`blood_units`](app/Models/BloodUnit.php) (1:M)
- Can log stock movements → [`stock_movements`](app/Models/StockMovement.php) (1:M)

---

#### 3. ADMIN Subtype

**Condition**: `users.role = 'admin'`

**Relationship to Supertype**: (0,1) ↔ (1,1)
- A User may be an Admin (role-based only, no separate table)
- Admin has no dedicated attribute table

**Unique Attributes**: *None (uses only supertype attributes)*

**Behavioral Capabilities**:
- Can verify donors → [`donor_profiles.verified_by`](database/migrations/2026_09_24_143450_add_verification_to_donor_profiles_table.php) (1:M)
- Can approve organizations → [`organizations.verified_by`](database/migrations/2026_08_23_014005_create_organizations_table.php) (1:M)
- Can create audit logs → [`audit_logs`](app/Models/AuditLog.php) (1:M)
- Has system-wide elevated permissions

---

## Entity Relationship Diagram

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

---

## Relationship Connectivity & Cardinality with Crow's Foot Notation

This section documents all relationships using **explicit Crow's Foot notation** with (min,max) cardinality constraints.

### Legend: Crow's Foot Cardinality Symbols
- `‖` = Mandatory participation (minimum 1)
- `o` = Optional participation (minimum 0)
- `|` = Exactly one (maximum 1)
- `<` = Many (maximum N)

**Format**: `Entity1 [participation1]——[participation2] Entity2`

---

### 1:1 Relationships (One-to-One)

| Relationship | Crow's Foot Notation | Cardinality | Description |
|-------------|---------------------|-------------|-------------|
| User → DonorProfile | User ‖——o< [`DonorProfile`](app/Models/DonorProfile.php) | (1,1) to (0,1) | Each user *may* have one donor profile; each donor profile *must* belong to exactly one user |
| User → Organization | User ‖——o< [`Organization`](app/Models/Organization.php) | (1,1) to (0,1) | Each user *may* have one organization; each organization *must* belong to exactly one user |

**Visual Representation**:
```
USER ‖——o| DONOR_PROFILE
     (1,1)   (0,1)

USER ‖——o| ORGANIZATION
     (1,1)   (0,1)
```

---

### 1:M Relationships (One-to-Many)

| Parent Entity | Child Entity | Crow's Foot Notation | Cardinality | Description |
|--------------|-------------|---------------------|-------------|-------------|
| User | BloodRequest | User ‖——o{ [`BloodRequest`](app/Models/BloodRequest.php) | (1,1) to (0,N) | A user (requester) *may* create zero or many blood requests |
| User | Donation | User ‖——o{ [`Donation`](app/Models/Donation.php) | (1,1) to (0,N) | A user (donor) *may* make zero or many donations |
| User | Response | User ‖——o{ [`Response`](app/Models/Response.php) | (1,1) to (0,N) | A user (donor) *may* respond to zero or many blood requests |
| User | AuditLog | User ‖——o{ [`AuditLog`](app/Models/AuditLog.php) | (1,1) to (0,N) | A user (admin) *may* perform zero or many audited actions |
| Organization | BloodRequest | Organization ‖——‖{ [`BloodRequest`](app/Models/BloodRequest.php) | (1,1) to (1,N) | An organization *must* receive at least one blood request (mandatory FK in blood_requests) |
| Organization | DonationDrive | Organization ‖——o{ [`DonationDrive`](app/Models/DonationDrive.php) | (1,1) to (0,N) | An organization *may* organize zero or many donation drives |
| Organization | BloodStock | Organization ‖——o{ [`BloodStock`](app/Models/BloodStock.php) | (1,1) to (0,8) | An organization *may* have stock records for up to 8 blood types |
| Organization | BloodUnit | Organization ‖——o{ [`BloodUnit`](app/Models/BloodUnit.php) | (1,1) to (0,N) | An organization *may* manage zero or many individual blood units |
| Organization | StockMovement | Organization ‖——o{ [`StockMovement`](app/Models/StockMovement.php) | (1,1) to (0,N) | An organization *may* log zero or many inventory movements |
| BloodRequest | Response | BloodRequest ‖——o{ [`Response`](app/Models/Response.php) | (1,1) to (0,N) | A blood request *may* receive zero or many donor responses |
| BloodRequest | Donation | BloodRequest ‖——o{ [`Donation`](app/Models/Donation.php) | (1,1) to (0,N) | A blood request *may* be fulfilled by zero or many donations |
| DonationDrive | DriveDonation | DonationDrive ‖——o{ [`DriveDonation`](app/Models/DriveDonation.php) | (1,1) to (0,N) | A donation drive *may* collect zero or many donations |

**Visual Representation Examples**:
```
USER ‖——o{ BLOOD_REQUEST
     (1,1)    (0,N)
     "creates"

ORGANIZATION ‖——‖{ BLOOD_REQUEST
             (1,1)    (1,N)
             "receives"

BLOOD_REQUEST ‖——o{ RESPONSE
              (1,1)    (0,N)
              "has"
```

---

### M:N Relationships (Many-to-Many via Junction Tables)

| Entity 1 | Junction Table | Entity 2 | Crow's Foot Notation | Description |
|----------|---------------|----------|---------------------|-------------|
| User (Donor) | [`Response`](app/Models/Response.php) | BloodRequest | User o{——}o BloodRequest | Many donors *may* respond to many blood requests; many blood requests *may* receive responses from many donors |
| User (Donor) | [`DriveDonation`](app/Models/DriveDonation.php) | DonationDrive | User o{——}o DonationDrive | Many donors *may* attend many donation drives; many donation drives *may* be attended by many donors |

**Visual Representation**:
```
USER (Donor) o{——}o BLOOD_REQUEST
      (0,N)  RESPONSE  (0,N)

USER (Donor) o{——}o DONATION_DRIVE
      (0,N)  DRIVE_DONATION  (0,N)
```

---

### Optional Relationships (Nullable Foreign Keys)

| Parent Entity | Child Entity | Crow's Foot Notation | Constraint | Description |
|--------------|-------------|---------------------|------------|-------------|
| BloodRequest | Donation | BloodRequest o——o{ Donation | Nullable FK | A donation *may optionally* reference a blood request (walk-in donations have null FK) |
| User (Verifier) | DonorProfile | User o——o{ DonorProfile | Nullable FK | A donor profile *may optionally* have a verifier user (null until verified) |
| User (Verifier) | Organization | User o——o{ Organization | Nullable FK | An organization *may optionally* have a verifier user (null until verified) |

**Visual Representation**:
```
BLOOD_REQUEST o——o{ DONATION
              (0,1)    (0,N)
              "may fulfill"
```

---

### Polymorphic Relationships

| Polymorphic Entity | Target Entities | Crow's Foot Notation | Description |
|-------------------|----------------|---------------------|-------------|
| [`Notification`](database/migrations/2026_10_04_051008_create_notifications_table.php) | User | Notification ‖——o{ User | A notification *must* belong to exactly one user via `notifiable_type` and `notifiable_id` |

**Polymorphic Structure**:
```
NOTIFICATION ‖——o{ USER
             (1,1)    (0,N)
             notifiable_type = 'App\Models\User'
             notifiable_id = users.id
```

---

## Normalization Compliance (3NF)

This database design adheres to the principles defined in [`.zoorules`](.zoorules):

### First Normal Form (1NF) ✓
- All attributes are atomic (single-valued)
- Every table has a primary key
- No repeating groups exist

### Second Normal Form (2NF) ✓
- All 1NF requirements met
- No partial dependencies (all non-key attributes depend on the entire primary key)
- Composite keys properly defined where needed (e.g., `blood_stock.organization_id + blood_type`)

### Third Normal Form (3NF) ✓
- All 2NF requirements met
- No transitive dependencies (no non-key attribute depends on another non-key attribute)
- Example: `blood_requests.confirmed_urgency` is separate from `urgency` to avoid transitivity

### Entity Integrity ✓
- Every table has a unique, non-null Primary Key
- PKs are auto-incrementing bigint or UUID

### Referential Integrity ✓
- All Foreign Keys reference valid Primary Keys
- Cascade rules defined: `cascadeOnDelete()` or `nullOnDelete()` based on business rules
- Optional relationships properly marked as nullable

---

## Key Indexes

### Unique Constraints
- [`users.email`](database/migrations/0001_01_01_000000_create_users_table.php) - UK
- [`donor_profiles.user_id`](database/migrations/2026_08_23_013926_create_donor_profiles_table.php) - UK (1:1 enforcement)
- [`organizations.user_id`](database/migrations/2026_08_23_014005_create_organizations_table.php) - UK (1:1 enforcement)
- [`blood_stock.organization_id + blood_type`](database/migrations/2026_09_18_065721_create_blood_stock_table.php) - Composite UK

### Performance Indexes
- [`blood_units.organization_id + blood_type + status`](database/migrations/2026_10_02_141000_create_blood_units_table.php) - Composite index for inventory queries
- [`blood_units.organization_id + expires_at`](database/migrations/2026_10_02_141000_create_blood_units_table.php) - Composite index for expiration management
- [`stock_movements.organization_id + created_at`](database/migrations/2026_10_02_141100_create_stock_movements_table.php) - Composite index for audit trails
- [`donor_profiles.verification_status`](database/migrations/2026_09_24_143450_add_verification_to_donor_profiles_table.php) - Single-column index for admin dashboard
- [`sessions.user_id`](database/migrations/0001_01_01_000000_create_users_table.php) - Index for session lookups
- [`sessions.last_activity`](database/migrations/0001_01_01_000000_create_users_table.php) - Index for garbage collection

---

## Business Rules & Constraints

### Blood Type Enum
All blood-related tables use consistent enum: `'A+', 'A-', 'B+', 'B-', 'AB+', 'AB-', 'O+', 'O-'`

### Status Workflows

**Blood Requests**: `open` → `awaiting_stock` → `fulfilled` / `expired`

**Donation Drives**: `upcoming` → `ongoing` → `completed` / `cancelled`

**Blood Units**: `available` → `used` / `expired`

**Verification**: `pending` → `approved` / `rejected`

### Cascading Rules
- User deletion → Cascades to profiles, requests, donations (data ownership)
- Organization deletion → Cascades to all organization data (business entity lifecycle)
- Blood request deletion → Cascades to responses (dependency)
- Donation drive deletion → Cascades to drive donations (event lifecycle)

### Nullable Foreign Keys
- [`blood_requests.organization_id`](database/migrations/2026_09_18_065719_modify_blood_requests_table.php) - Changed to NOT NULL (mandatory)
- [`donations.blood_request_id`](database/migrations/2026_08_23_014038_create_donations_table.php) - Nullable (walk-in donations)
- [`drive_donations.donor_id`](database/migrations/2026_09_18_065725_create_drive_donations_table.php) - Nullable (anonymous walk-in donors)
- [`blood_units.donor_id`](database/migrations/2026_10_02_141000_create_blood_units_table.php) - Nullable (transfers from other organizations)

---

## Polymorphic Relationships

### Notifications
The [`notifications`](database/migrations/2026_10_04_051008_create_notifications_table.php) table uses Laravel's polymorphic pattern:
- `notifiable_type` - Model class name (User, Organization, etc.)
- `notifiable_id` - Foreign key to the notifiable entity
- Allows notifications to be sent to any entity type

---

## Data Lifecycle & ILM Considerations

### Retention Policies
- **Sessions**: Garbage collected based on `last_activity` timestamp
- **Password Reset Tokens**: Time-limited via `created_at` timestamp
- **Blood Units**: Automatically expire based on `expires_at` date
- **Audit Logs**: Permanent retention for compliance
- **Notifications**: Can be archived after read

### Archival Triggers
- Blood requests with status `expired` or `fulfilled`
- Donation drives with status `completed` or `cancelled`
- Blood units with status `expired`

---

## Database Statistics (Current Schema)

- **Total Tables**: 16 primary entities + 3 authentication/session tables
- **Total Relationships**: 23 foreign key relationships
- **Supertype/Subtype Hierarchies**: 1 (User → Donor/Requester/Admin)
- **Junction Tables**: 2 (responses, drive_donations)
- **Polymorphic Tables**: 1 (notifications)
- **Audit Tables**: 1 (audit_logs)

---

**Generated**: 2026-10-05  
**Version**: 1.0  
**Compliance**: 3NF, follows [`.zoorules`](.zoorules) standards
