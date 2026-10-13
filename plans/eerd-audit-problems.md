# EERD Audit: Problems and Fixes

## 1 [P0] Organization modeled as User subtype instead of standalone entity

**Problem**: Current schema models Organization as a User subtype via 1:1 relationship (`organizations.user_id → users.id` UNIQUE), treating it as part of the User specialization hierarchy.

**Why**: Violates target model requirement: "Organization is a SEPARATE ENTITY. It is NOT a subtype of User and is NOT part of the specialization hierarchy."

**Fix**: 
- Drop `organizations.user_id` column (currently UNIQUE FK)
- Add `organizations.handler_id` column (FK to users.id, NOT UNIQUE)
- Update cardinality from User 1:1 Organization to User 1:N Organization
- Remove Organization from User specialization diagram

**Location**: 
- [`database/migrations/2026_08_23_014005_create_organizations_table.php:16`](database/migrations/2026_08_23_014005_create_organizations_table.php:16)
- [`app/Models/Organization.php:31-34`](app/Models/Organization.php:31-34)
- [`app/Models/User.php:46-49`](app/Models/User.php:46-49)
- [`plans/improved-eerd-diagram.md:65`](plans/improved-eerd-diagram.md:65) - documentation shows organizations as subtype
- [`plans/database-erd.md`](plans/database-erd.md) - EERD diagrams

**Verify**: 
- Query `SELECT handler_id, COUNT(*) FROM organizations GROUP BY handler_id HAVING COUNT(*) > 1` returns rows (proving 1:N is enforced)
- `User::find(1)->organization` throws error (hasOne removed)
- `User::find(1)->handledOrganizations` returns collection (hasMany added)
- `Organization::find(1)->handler` returns User (belongsTo updated)

---

## 2 [P0] Admin marked as Overlapping with Requester/Donor instead of Disjoint

**Problem**: Current EERD shows User hierarchy as fully Overlapping: `User ⊃{|, $o$} (Donor, Requester, Admin)` allowing Admin to overlap with both Requester and Donor.

**Why**: Violates target model: "Admin is DISJOINT from the other two [Requester, Donor]." Only Requester and Donor may overlap with each other.

**Fix**:
- Split into TWO specialization hierarchies on User:
  - **Hierarchy A**: `User ⊃{|, $o$} (Donor, Requester)` - Overlapping, Partial
  - **Hierarchy B**: Model Admin as cross-hierarchy exclusion constraint (Admin users forbidden from having donor_profiles rows or handler_id in organizations)
- Implement via application-layer validation in User service: when setting role='admin', verify user has no donor_profiles row and is not referenced as handler_id in organizations; when creating donor_profiles or setting handler_id, verify user.role != 'admin'. Application-layer is chosen because cross-hierarchy exclusion cannot be expressed as a single EERD specialization and requires business logic enforcement.
- Update all EERD diagrams to show two separate specialization symbols with Admin exclusion documented separately

**Location**:
- [`plans/improved-eerd-diagram.md:34-67`](plans/improved-eerd-diagram.md:34-67) - Shows single Overlapping constraint
- [`plans/database-erd.md`](plans/database-erd.md) - All Mermaid diagrams
- [`plans/schema.puml`](plans/schema.puml) - PlantUML shows single (d) circle
- [`app/Models/User.php`](app/Models/User.php) - Add validation logic
- [`.zoorules:21`](.zoorules) - Misinterpreted: "OVERLAPPING" applies only to Donor/Requester pair

**Verify**:
- Admin users have no donor_profiles rows
- Admin users have no handler_id references in organizations
- Diagram shows Hierarchy A (Donor/Requester overlapping) separately from Admin constraint
- Application throws validation error when attempting to make Admin a Donor or handler

---

## 3 [P0] BloodRequest allows organization_id (violates actor asymmetry)

**Problem**: Current schema has `blood_requests.organization_id` NOT NULL FK, making Organization the primary actor instead of User (Requester).

**Why**: Violates target model: "BloodRequest (individual patient need): actor is User (Requester). user_id NOT NULL. No organization_id."

**Fix**:
- Drop `blood_requests.organization_id` column entirely
- Keep `blood_requests.requester_id` (user_id) NOT NULL
- BloodRequest is ALWAYS created by individual User (Requester), never by Organization
- If Organization needs to receive/fulfill requests, model via separate junction table or status workflow, NOT as actor

**Location**:
- [`database/migrations/2026_08_23_014019_create_blood_requests_table.php:17`](database/migrations/2026_08_23_014019_create_blood_requests_table.php:17)
- [`database/migrations/2026_09_18_065719_modify_blood_requests_table.php:12-28`](database/migrations/2026_09_18_065719_modify_blood_requests_table.php:12-28) - Made organization_id NOT NULL
- [`app/Models/BloodRequest.php:41-44`](app/Models/BloodRequest.php:41-44)
- All EERD diagrams showing Organization → BloodRequest relationship

**Verify**:
- `blood_requests` table has NO `organization_id` column
- `BloodRequest` model has NO `organization()` relationship
- All blood requests trace back to `requester_id` (User) only
- Test: Create BloodRequest without organization_id succeeds

---

## 4 [P1] Missing BloodDriveRequest dual FKs in donation_drives

**Problem**: Current `donation_drives` table has `organization_id` FK but lacks `requested_by_user_id` FK for handler accountability.

**Why**: Violates target model: "BloodDriveRequest: actor is Organization. organization_id NOT NULL. Also requested_by_user_id NOT NULL — the handler who submitted it, for audit and accountability."

**Fix**:
- Keep existing table name `donation_drives` (it IS the BloodDriveRequest)
- Add `requested_by_user_id` column (FK to users.id, NOT NULL)
- Add `status` column enum('pending', 'approved', 'ongoing', 'completed', 'cancelled') if not already present
- Update `DonationDrive` model to include `requestedBy()` belongsTo relationship
- Both FKs required: organization_id = owning org, requested_by_user_id = handler who submitted

**Location**:
- [`database/migrations/2026_09_18_065722_create_donation_drives_table.php:16`](database/migrations/2026_09_18_065722_create_donation_drives_table.php:16) - Has organization_id
- [`database/migrations/2026_10_03_040512_add_status_to_donation_drives_table.php`](database/migrations/2026_10_03_040512_add_status_to_donation_drives_table.php) - Status column exists
- [`app/Models/DonationDrive.php:30-33`](app/Models/DonationDrive.php:30-33) - Only has organization() relationship

**Verify**:
- `donation_drives` has both `organization_id` and `requested_by_user_id` columns, both NOT NULL
- `DonationDrive` model has `organization()` AND `requestedBy()` relationships
- Test: Creating drive without both FKs fails validation
- Query: All donation_drives rows have valid requested_by_user_id values

---

## 5 [P1] EERD diagrams show incorrect User-Organization cardinality

**Problem**: All EERD diagrams show User 1:1 Organization via `organizations.user_id` UNIQUE constraint.

**Why**: Target model specifies: "Default cardinality: User 1 ── N Organization" (one handler may manage multiple organizations).

**Fix**:
- Remove UNIQUE constraint from `organizations.user_id` (or handler_id after rename)
- Update all Mermaid/PlantUML diagrams to show User 1:N Organization
- Update Crow's Foot notation from `||--||` to `||--o{`
- Document: One User can handle multiple Organizations

**Location**:
- [`plans/improved-eerd-diagram.md`](plans/improved-eerd-diagram.md) - Shows 1:1 relationships
- [`plans/database-erd.md`](plans/database-erd.md) - All cardinality tables
- [`plans/schema.puml`](plans/schema.puml) - PlantUML class relationships
- Migration creating organizations.user_id with unique()

**Verify**:
- Database index check shows NO unique constraint on organizations.handler_id
- Create two organizations with same handler_id succeeds
- Diagram cardinality notation shows (1,N) on Organization side

---

## 6 [P1] Missing role-permission matrix and role-gated process documentation

**Problem**: No documentation of which roles (Requester, Donor, Admin) and which org-side actors (Organization via handler) may trigger each business process.

**Why**: Target model requires: "Every business process must declare which roles (Requester, Donor, Admin) and which org-side actors (Organization via handler) may trigger or participate in it."

**Fix**:
- Create role-permission matrix table with columns: Process | Requester | Donor | Organization | Admin | Schema enforcement
- Document each process:
  - CreateBloodRequest: Requester ✓, Schema: requester_id NOT NULL
  - CreateDonation: Donor ✓, Schema: donor_id NOT NULL
  - CreateDonationDrive: Organization ✓, Schema: organization_id + requested_by_user_id NOT NULL
  - VerifyDonor: Admin ✓, App-layer check on user.role
  - ApproveOrganization: Admin ✓, App-layer check
- Flag processes requiring app-layer enforcement vs schema enforcement

**Location**:
- [`plans/improved-eerd-diagram.md`](plans/improved-eerd-diagram.md) - Add new section
- [`plans/eerd-analysis-and-improvements.md`](plans/eerd-analysis-and-improvements.md) - Add matrix
- New file: `plans/role-permission-matrix.md`

**Verify**:
- Matrix covers all CRUD operations on all entities
- Each process explicitly states schema vs app-layer enforcement
- No process allows ambiguous actor (e.g., "User or Organization")

---

## 7 [P2] Weak entity notation inconsistent across diagram files for blood_stock and drive_donations

**Problem**: `blood_stock` and `drive_donations` correctly identified as weak entities in improved-eerd-diagram.md but earlier diagrams show as strong entities.

**Why**: Mixed notation across documentation creates confusion. Target model emphasizes formal EERD constructs.

**Fix**:
- Ensure ALL diagrams consistently show blood_stock and drive_donations as weak entities (double rectangle ╔═══╗ or comment notation in Mermaid)
- Show identifying relationships (double line ═════) from Organization to blood_stock and from donation_drives to drive_donations
- Document blood_stock composite key: (organization_id, blood_type) as UNIQUE constraint
- Verify CASCADE DELETE enforced for both entities

**Location**:
- [`plans/database-erd.md`](plans/database-erd.md) - May show single rectangles
- [`plans/improved-eerd-diagram.md:83-128`](plans/improved-eerd-diagram.md:83-128) - Correctly documented
- [`database/migrations/2026_09_18_065721_create_blood_stock_table.php`](database/migrations/2026_09_18_065721_create_blood_stock_table.php)
- [`database/migrations/2026_09_18_065725_create_drive_donations_table.php`](database/migrations/2026_09_18_065725_create_drive_donations_table.php)

**Verify**:
- All Mermaid diagrams use consistent weak entity notation (comment or visual indicator)
- blood_stock migration has UNIQUE constraint on (organization_id, blood_type)
- drive_donations migration has cascadeOnDelete() on drive_id FK
- Deleting organization cascades to blood_stock rows
- Deleting donation_drive cascades to drive_donations rows

---

## 8 [P2] Handler relationship not clearly distinguished from role

**Problem**: Documentation may conflate "handler" as a role vs. handler as a relationship (User → Organization).

**Why**: Target model warns: "Handler is a relationship, not a role. Do not create a Handler subclass."

**Fix**:
- Clarify in all docs: "handler" is a RELATIONSHIP (User manages Organization), NOT a User subtype
- Do NOT add 'handler' to users.role enum
- Document: User with handler relationship may ALSO be Donor/Requester in personal capacity
- Use `handler_id` column name (not user_id) to emphasize relationship semantics

**Location**:
- [`plans/improved-eerd-diagram.md`](plans/improved-eerd-diagram.md) - Terminology section
- [`plans/eerd-analysis-and-improvements.md`](plans/eerd-analysis-and-improvements.md)
- All documentation mentioning "handler"

**Verify**:
- users.role enum contains ONLY: donor, requester, admin (no 'handler')
- Documentation uses "handler relationship" not "handler role"
- UML shows association/relationship line, NOT generalization arrow

---

## 9 [P2] users.role enum may not align with actual subtype membership

**Problem**: `users.role` discriminator may not accurately reflect subtype table membership (e.g., role='donor' but no donor_profiles row).

**Why**: Overlapping constraint allows inconsistency. Partial completeness allows users with no subtype.

**Fix**:
- Document valid states:
  - role='donor' + donor_profiles row = Donor
  - role='requester' + handler_id in organizations = Requester (via Organization)
  - role='admin' + no subtype tables = Admin
  - role=NULL or other + no subtypes = Plain User
- Add application-layer validation or database triggers to maintain consistency
- Consider CHECK constraints or foreign key enforcement

**Location**:
- [`database/migrations/2026_08_23_014123_add_role_and_location_to_users_table.php`](database/migrations/2026_08_23_014123_add_role_and_location_to_users_table.php)
- [`.zoorules:19`](.zoorules) - "users.role is only donor | requester | admin"
- [`plans/improved-eerd-diagram.md:44`](plans/improved-eerd-diagram.md:44) - Discriminator documentation

**Verify**:
- Query: Users with role='donor' but no donor_profiles row (should be empty or documented as valid)
- Query: Users with donor_profiles row but role != 'donor' (should be empty)
- Application enforces role assignment when creating subtype records

---

## 10 [P1] Admin sharing users table not verified

**Problem**: The audit does not confirm whether Admin currently uses the same users table or a separate admin table. If separate, this violates the target model.

**Why**: Target model states: "Admin is a User subtype/role, NOT a separate auth table. Do NOT duplicate password reset, sessions, MFA, or audit logs for admins."

**Fix**:
- Inspect current schema for separate admins table
- Verification shows: No separate Admin model exists, no admins migration exists, [`config/auth.php:67`](config/auth.php:67) uses single User model
- Current implementation is CORRECT: Admin shares users table with role discriminator
- Document as verified: Admin uses users table with role='admin', no separate auth infrastructure

**Location**:
- [`config/auth.php:64-68`](config/auth.php:64-68) - Single 'users' provider with User model
- [`app/Models/User.php`](app/Models/User.php) - Single User model, no Admin model
- [`database/migrations/`](database/migrations/) - No create_admins_table migration
- [`database/migrations/2026_08_23_014123_add_role_and_location_to_users_table.php`](database/migrations/2026_08_23_014123_add_role_and_location_to_users_table.php) - Added role column to users

**Verify**:
- Query: `SELECT table_name FROM information_schema.tables WHERE table_name = 'admins'` returns empty (no admins table)
- Query: `SELECT COUNT(*) FROM users WHERE role = 'admin'` returns admin count (confirms shared table)
- Config check: auth.providers.users.model = App\Models\User (single model)
- No separate admin guards, providers, or password brokers in auth config

---

## Verified Correct (no action needed)

- **donations.donor_id is NOT NULL**: Current schema correctly enforces `donations.donor_id` as NOT NULL FK to users.id, complying with actor asymmetry requirement.
- **No polymorphic actor columns exist**: Schema correctly uses per-table FKs (donor_id, requester_id, organization_id) instead of polymorphic actor_type/actor_id columns.

---

## Backlog (not yet audited)

Migration order and dependency management • Model relationship method updates (hasOne → hasMany, belongsTo FK column renames) • Controller authorization checks for role-gated processes • Request validation rule changes (remove organization_id from BloodRequest validation) • Seeder/factory updates for new dual-FK requirements • Test suite updates for new cardinality and constraints • API response serializer changes (remove organization from BloodRequest responses) • Policy updates for handler-based Organization access • Database view/accessor creation for aggregate queries post-migration • Index creation for new handler_id FK • Cascade rule verification and testing • Data migration scripts for existing organization records • Documentation updates across all README/API docs • Frontend form validation alignment with new schema • Event listener updates for audit logging • Job queue handlers for async processes • Cache invalidation strategy for relationship changes • Backup/rollback procedures for breaking changes • Performance testing for new 1:N queries • Security audit for handler permission escalation risks • Monitoring/alerting setup for constraint violations • Third-party integration updates if any consume organization data • Mobile app schema sync if applicable • Elasticsearch/search index reindexing if used • Reporting/analytics query rewrites for new relationships
