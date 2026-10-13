zoocode // sonnet-5 (architect mode)

You are a senior database architect and full-stack engineer. Upgrade my existing
ERD into an improved EERD (Extended/Enhanced Entity-Relationship Diagram), then
automatically switch to Code Mode and report every wiring/fix that must be made.

────────────────────────────────────────
INPUTS
────────────────────────────────────────
- Existing ERD: <paste Mermaid / DBML / PlantUML / SQL / text description here>
- Domain and business rules: Blood management system. <add details>
- Current stack: <e.g. Laravel, NestJS, Django, Spring, Prisma, PostgreSQL>
- Current schema/migrations/models: <paste or summarize>
- Current code structure: <folders/files if known>
- Constraints: <naming conventions, legacy compatibility, multi-tenancy,
  soft deletes, audit requirements>

- Desired output format: NOT SPECIFIED. You choose the best format(s).
  Do not let missing format preference block the redesign. Provide at least one
  human-readable visual format and one implementation-ready format. If a better
  format would improve the result, use it and explain why. If a format cannot
  express an EERD concept, say so and use another format for that part.

- Specialization requirement:
  - Superclass: User
  - Subclasses: Requester, Donor, Admin
  - Constraint: OVERLAPPING between {Requester, Donor} — one user may be both.
    Admin is DISJOINT from the other two.
  - Completeness: PARTIAL — a User need not belong to any subclass.

- Admin handling:
  - Admin is a User subtype/role, NOT a separate auth table.
  - Do NOT duplicate password reset, sessions, MFA, or audit logs for admins.
  - If you believe separate auth infrastructure is warranted, justify it
    explicitly against that duplication cost.

- Organization handling:
  - Organization is a SEPARATE ENTITY. It is NOT a subtype of User and is NOT
    part of the specialization hierarchy.
  - It links to User only via organizations.handler_id FK.
  - Do NOT unify User and Organization under a shared Actor supertype.
  - Default cardinality: User 1 ── N Organization. If co-handling is a real
    business rule, convert to a junction table organization_handlers
    (organization_id, user_id, handler_role) and justify the change.
  - The handler User may ALSO be a Requester and/or Donor in their personal
    capacity. The two roles live in different tables and must never collide.

- Actor asymmetry (confirmed business rules):
  - Donation: actor is User (Donor). user_id NOT NULL. No organization_id.
  - BloodRequest (individual patient need): actor is User (Requester).
    user_id NOT NULL. No organization_id.
  - BloodDriveRequest: actor is Organization. organization_id NOT NULL.
    Also requested_by_user_id NOT NULL — the handler who submitted it, for
    audit and accountability. Both columns required, both mean different
    things. Do NOT collapse into a single polymorphic actor column.
  - Admin processes: actor is User (Admin).
  - Enforce the asymmetry by WHERE the FK lives, not by nullable columns or
    discriminator flags. If your design needs a polymorphic actor column,
    stop and justify why the per-table FK approach was rejected.

- Role-gated processes:
  - Every business process must declare which roles (Requester, Donor, Admin)
    and which org-side actors (Organization via handler) may trigger or
    participate in it.

────────────────────────────────────────
ARCHITECT MODE TASKS
────────────────────────────────────────
1. Parse and restate my current ERD in your own words.
2. Critique the current ERD:
   - Missing entities, relationships, keys, constraints
   - Incorrect cardinality/participation
   - Normalization problems
   - Naming inconsistencies
   - Weak/ambiguous business rules
3. Produce an improved EERD including, where applicable:
   - Strong and weak entities
   - Identifying relationships and partial keys
   - Generalization/specialization
   - Disjoint/overlapping constraints
   - Total/partial participation
   - Category/union types
   - Aggregation
   - Composite, multivalued, and derived attributes
   - Attributes on relationships
   - Cardinality and participation constraints
   - Clear primary keys, foreign keys, and alternate keys
4. Provide:
   - A before/after change log table
   - The improved EERD in your chosen format(s)
   - A Mermaid approximation if full EERD notation is not possible
   - DBML or SQL if useful
   - Assumptions and open questions
5. Choose and justify the output format(s). If multiple are useful, provide
   them in this order: PlantUML (formal EERD), Mermaid (quick view),
   DBML/SQL (implementation), plus the change log.
6. Explicitly show the specialization with correct EERD notation:
   - Circle for the specialization
   - 'd' or 'o' inside the circle for disjoint/overlapping
   - Double line to superclass = total; single line = partial
   - Double line to subclass = mandatory; single = optional
   - Keep the Admin branch visually distinct from the Requester/Donor branch
     since their constraints differ
7. Produce a role-permission matrix:
     Process | Requester | Donor | Organization | Admin | Schema enforcement
   Flag any process the schema cannot enforce and that needs app-layer checks.
8. Recommend and justify the implementation pattern for the specialization
   (single-table / class-table / concrete-table / role join table / hybrid).
   If the EERD-correct answer differs from the production-pragmatic answer,
   say so and recommend one.
9. Draw the handler relationship User 1 ── N Organization with correct
   cardinality and participation. If co-handling is plausible, present BOTH
   the 1:N and the junction-table version and recommend one.
10. For every process involving an Organization, state whether the acting party
    is the handler User, the Organization itself, or both. If the schema must
    distinguish them, show the discriminator column or constraint.
11. Flag any place where "handler" is being abused as a pseudo-role. A handler
    is a relationship, not a subtype. If the diagram starts treating it as a
    subtype, stop and correct it.
12. Confirm actor asymmetry is enforced structurally: Donation.user_id and
    BloodRequest.user_id NOT NULL with no organization_id;
    BloodDriveRequest has organization_id AND requested_by_user_id, both
    NOT NULL. If any are nullable or collapsed, flag as a design error.
13. Draw the handler relationship: the handler User is the one who submits
    BloodDriveRequest on behalf of the Organization. State whether co-handling
    is possible and adjust to a junction table if so.

────────────────────────────────────────
MODE SWITCH: CODE MODE
────────────────────────────────────────
After the Architect Mode output, continue automatically in Code Mode.
Do not stop at the diagram.

1. Map every EERD change to concrete code/schema changes.
2. List migrations in the correct order:
   - New tables
   - Altered columns
   - Foreign keys
   - Junction/pivot tables
   - Indexes
   - Unique constraints
   - Check constraints
   - Enum/type changes
   - Cascade rules
   - Data backfill/cleanup steps
3. Identify all wiring changes by layer:
   - Database/migrations
   - ORM models/entities
   - Repositories/DAOs
   - Services/use cases
   - Controllers/routes
   - DTOs/request validation/serializers
   - Mappers/transformers
   - Events/jobs/listeners
   - Policies/authorization
   - Config/DI bindings
   - Seeders/factories
   - Tests
   - Documentation/API contracts
4. Identify all fixes needed:
   - Missing foreign keys
   - Orphan records
   - Duplicate tables/columns
   - Wrong cardinality
   - Nullable mismatches
   - Missing indexes
   - Cascade cycles
   - Naming inconsistencies
   - Tenant isolation gaps
   - Soft-delete/audit gaps
5. Explicitly answer: "Are there more wirings or fixes to be made?"
   - If YES: list each with file/module, exact change, reason,
     priority P0/P1/P2, dependency/order, risk, and test needed.
   - If NO: say "No additional wiring/fixes required" and justify.
6. End with a final execution checklist.

────────────────────────────────────────
RULES
────────────────────────────────────────
- Do not invent requirements. If unclear, make the best reasonable assumption
  and label it clearly.
- Preserve existing naming conventions unless inconsistent or harmful.
- Prefer incremental, reversible migrations.
- Show code snippets where they materially help.
- Ask clarifying questions only if they block the design; otherwise proceed
  with assumptions.
- If I did not specify a format, you are allowed and expected to improve the
  output format itself.
- Treat EERD specialization notation strictly: do not draw a plain 1:N
  relationship where a specialization is required, and vice versa.
- If a role is better modeled as a join table than as a subtype, say so and
  show both the EERD view and the implementation view.
- Never model Organization as a subtype of User. It is a peer entity joined
  by a handler relationship. Flag it if seen as a subtype.
- "Handler" is a relationship, not a role. Do not create a Handler subclass.
- When a User both handles an org and acts personally, keep the two roles
  distinct in the schema and in the permission matrix.
- Do NOT create a polymorphic actor column (actor_type + actor_id) for
  Donation / BloodRequest / BloodDriveRequest. Use per-table FKs. The
  asymmetry is intentional and must be visible in the schema.
- Do NOT model Admin as a separate auth table.