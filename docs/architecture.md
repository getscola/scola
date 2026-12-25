# SCOLA System Architecture Design Specification

**Date:** 2026-12-25  
**Status:** Draft for Review  
**Target Repository:** `getscola/scola` (Fresh Laravel 12 + Inertia.js React)  
**Source Requirements:** `docs/project-charter.md`, `docs/srs.md`, `docs/superpowers/specs/2026-12-24-multi-role-and-role-leaders-design.md`

---

## 1. Overview & Architectural Approach

SCOLA is a **Domain-Grouped Monolith** built with **Laravel 12** and **Inertia.js (React + TypeScript)**, deployed on **Render**, backed by **PostgreSQL on Neon**, and using **Supabase Storage** for private file uploads.

This architecture prioritizes:
- **Strict Server-Side Privacy:** Task visibility and role boundaries are enforced in database query scopes and Laravel Policies before any data is serialized into Inertia props.
- **Clear 2-Developer Ownership:** Backend business rules (`app/Domains/*`) and frontend UI (`resources/js/*`) communicate through thin controllers, typed FormRequests, and explicit Inertia page prop contracts.
- **Atomic State Transitions:** Critical multi-step operations (1–5 member cap, leadership transfers, role/member removals, voting) execute inside `DB::transaction()` Action classes.

---

## 2. Runtime Topology & External Services

- **Browser ↔ Render Web Service (HTTPS):** All page navigation, form submissions, and file upload requests flow through Inertia.js over HTTPS. No separate REST API, token auth, or CORS layer is required.
- **Render ↔ Neon (PostgreSQL):** Stores all 21 relational tables, Laravel sessions, and the `jobs` queue table.
- **Render ↔ Supabase Storage (Private Bucket):** Stores uploaded task submissions in a private bucket (`scola-submissions`) with public access disabled. Laravel communicates with Supabase Storage via its `s3` filesystem driver using server-side credentials.
- **Render ↔ External Providers:**
  - **Google OAuth (`laravel/socialite`):** Sign-in and account linking.
  - **SMTP / Mail Provider:** Email verification, password resets, and queued event notifications.
  - **Messenger (`https://m.me/...`):** Outbound external links only (public support link and optional peer links).

```mermaid
flowchart LR
    Browser["Student Browser (React + Inertia.js)"] -->|HTTPS| Web["Render Web Service (Laravel 12)"]
    Web -->|SQL / Sessions / Jobs| Neon[("Neon PostgreSQL (21 Tables)")]
    Web -->|S3 Private Bucket| Supabase[("Supabase Storage (scola-submissions)")]
    Web -->|OAuth 2.0| Google["Google OAuth"]
    Worker["Render Background Worker (queue:work)"] -->|Polls Jobs| Neon
    Worker -->|Sends Emails| Mail["SMTP / Mail Provider"]
    Browser -.->|"External Link (m.me)"| Messenger["Messenger"]
```

---

## 3. Codebase Structure & Team Boundaries

```text
app/
├── Domains/
│   ├── Identity/          # Auth, Google OAuth, Profile, Notifications
│   │   ├── Actions/
│   │   ├── Policies/
│   │   └── Queries/
│   ├── Groups/            # Groups, 1-5 cap, Invites, GroupRoles, RoleLeaders
│   │   ├── Actions/
│   │   ├── Policies/
│   │   └── Queries/
│   ├── Tasks/             # Projects, Tasks, Submissions, Feedback, Extensions, Clarifications
│   │   ├── Actions/
│   │   ├── Policies/
│   │   └── Queries/
│   └── Decisions/         # Polls, Elections, Spin-the-Wheel (Could Have)
│       ├── Actions/
│       ├── Policies/
│       └── Queries/
├── Models/                # Eloquent models with relationships and visibility scopes
└── Http/
    ├── Controllers/       # Thin controllers grouped by domain; call Actions/Queries -> Inertia::render()
    ├── Middleware/        # HandleInertiaRequests (shares auth user + active group metadata only)
    └── Requests/          # FormRequest validation classes

resources/js/
├── pages/                 # Inertia page components (Auth, Groups, Tasks, Decisions)
├── components/            # Reusable Design System primitives & domain components
├── layouts/               # PublicLayout, AppLayout (navigation, alerts, group switcher)
└── types/                 # TypeScript interfaces matching Inertia controller props
```

- **Backend & Security Lead (Adriele):** Owns `app/Domains/*`, `app/Models/*`, `database/migrations/*`, `routes/web.php`, and Pest/PHPUnit tests.
- **Frontend & Design Lead (Jerish):** Owns `resources/js/*`, Tailwind/CSS tokens, and UI components.

---

## 4. Authorization, Multi-Role & Strict Task Privacy

### 4.1 Single Source of Truth for Task Visibility
Every task list query (Dashboard, My Tasks, Project Overview, Role Task Board) must apply `Task::scopeVisibleTo(Builder $query, User $user, Group $group)`. A task is returned **only if** `$user` satisfies at least one condition:
1. `$user->id === $group->leader_user_id` (**Group Leader**)
2. `$user` is the **Role Leader** of `tasks.role_id` (`group_roles.leader_user_id === $user->id`)
3. `$user` is the **Task Assignee** (`task_assignments.user_id === $user->id`)
4. `$user` is the **Assigned Reviewer** (`tasks.reviewer_user_id === $user->id`)

Regular Group Members and non-leader Role Members sharing the same `Group Role` never receive peers' task titles, statuses, or task counts in any query or Inertia prop.

```mermaid
flowchart TD
    Req["Incoming Request (/groups/{group}/tasks/...)"] --> Auth{"Authenticated & Group Member?"}
    Auth -->|No| Deny403["403 ErrorPage (Zero Leaked Details)"]
    Auth -->|Yes| Scope["TaskPolicy + Task::scopeVisibleTo"]
    Scope --> CheckLeader{"Group Leader?"}
    CheckLeader -->|Yes| Allow["Return Scoped Inertia Props"]
    CheckLeader -->|No| CheckRole{"Role Leader for task.role_id?"}
    CheckRole -->|Yes| Allow
    CheckRole -->|No| CheckAssignee{"Task Assignee or Assigned Reviewer?"}
    CheckAssignee -->|Yes| Allow
    CheckAssignee -->|No| Deny403
```

### 4.2 Policy Gate on Direct Routes
- Every task, submission, extension, and clarification route applies route-model binding with Laravel Policy middleware (`can:view,task`, `can:updateStatus,task`, `can:review,task`, `can:reopen,task`, etc.).
- Unauthorized direct URL access returns `403 Forbidden` without leaking whether a task exists or who owns it.
- Action-level permissions enforce the exact workflow matrix:
  - Only the **Assignee** moves a task `To Do -> In Progress -> For Review` or uploads submissions.
  - Only the **Group Leader**, the task's **Role Leader**, or the **Assigned Reviewer** moves `For Review -> Completed`, requests changes (`For Review -> In Progress`), or reopens `Completed -> In Progress` (with a required written reason).
  - Only the **Group Leader** or the task's **Role Leader** approves/rejects deadline extensions and answers clarification questions.

### 4.3 Role-Scoped Assignment & Shared Props
- Creating or reassigning a role-tagged task validates via `FormRequest` + `Action` that the target assignee belongs to `group_role_members` for that `role_id` (or is left `Unassigned`).
- `HandleInertiaRequests` shares only `auth.user`, `unreadNotificationsCount`, and the user's own group/role membership metadata—never peer task counts or unpermitted task lists.

---

## 5. Data Model & Transaction Boundaries

### 5.1 Database Schema (21 Tables on Neon PostgreSQL)
Builds on the 19 tables defined in `docs/srs.md` plus the 2 multi-role tables defined in `docs/superpowers/specs/2026-12-24-multi-role-and-role-leaders-design.md`:
- `group_roles`: `id`, `group_id`, `name`, `leader_user_id` (nullable), unique `(group_id, name)`.
- `group_role_members`: `id`, `role_id`, `user_id`, unique `(role_id, user_id)`.
- `tasks`: adds nullable `role_id` referencing `group_roles(id)` with `ON DELETE SET NULL`.

### 5.2 Database-Level Invariants
- `group_members`: `UNIQUE (group_id, user_id)` prevents duplicate membership.
- `poll_votes`: `UNIQUE (poll_id, user_id)` and `election_votes`: `UNIQUE (election_id, voter_user_id)` guarantee one vote per member.
- Live poll/election vote counts are never queried or serialized to Inertia props while the vote is open.

### 5.3 Atomic `DB::transaction()` Actions
- **`JoinGroupAction`:** Locks the `groups` row with `lockForUpdate()`, counts `group_members` inside the transaction, and throws `GroupFullException` if `count >= 5`.
- **`LeaveGroupAction` / `RemoveMemberAction` / `RemoveFromRoleAction`:** Atomically clears `group_roles.leader_user_id` for any roles the user led, sets unfinished tasks (`status != 'completed'`) to `Unassigned` while preserving `task_submissions` and `task_feedback`, and queues alerts. `LeaveGroupAction` blocks the Group Leader from leaving unless they are the last member or transfer leadership first.
- **`ApproveExtensionAction` & `ReopenTaskAction`:** Atomically updates task state/due date, records feedback/decision history, and dispatches notifications.
- **`AcceptElectionWinnerAction`:** Transfers `groups.leader_user_id` only upon explicit winner acceptance.

---

## 6. File Storage, Notifications & External Integrations

### 6.1 Private File Storage (Supabase Storage)
- **Upload Flow:** React posts up to 5 files per upload. `UploadSubmissionRequest` and `TaskPolicy::uploadSubmission` verify assignee permission, allowed extensions (`pdf, doc, docx, ppt, pptx, xls, xlsx, txt, md, png, jpg, jpeg, zip`), and size (`<= 10 MB` per file) on the server. `UploadSubmissionAction` increments the task submission version, writes to `groups/{group_id}/tasks/{task_id}/v{n}/{uuid}.{ext}` on the private `supabase` disk, and inserts a `task_submissions` record.
- **Download Flow:** Requests hit `/groups/{group}/tasks/{task}/submissions/{submission}/download`, pass `TaskPolicy::view`, and stream from Supabase Storage (or redirect to a 60-second signed URL) with `Content-Disposition: attachment` and `X-Content-Type-Options: nosniff`. No permanent public URLs are ever exposed.

```mermaid
sequenceDiagram
    actor Member as Task Assignee / Reviewer / Leader
    participant React as React + Inertia
    participant Laravel as Laravel Controller & Policy
    participant DB as Neon PostgreSQL
    participant Bucket as Supabase Private Bucket

    Note over Member,Bucket: Upload Flow (Assignee Only)
    Member->>React: Select up to 5 files (<= 10 MB each)
    React->>Laravel: POST /tasks/{task}/submissions
    Laravel->>Laravel: TaskPolicy::uploadSubmission + MIME/size check
    Laravel->>Bucket: Put private object (groups/{g}/tasks/{t}/v{n}/{uuid}.ext)
    Laravel->>DB: Insert task_submissions version row
    Laravel-->>React: Redirect with updated submission history

    Note over Member,Bucket: Download Flow (Authorized Roles Only)
    Member->>React: Click download on version
    React->>Laravel: GET /tasks/{task}/submissions/{submission}/download
    Laravel->>Laravel: TaskPolicy::view (Assignee, Leader, Role Leader, Reviewer)
    Laravel->>Bucket: Stream file or generate 60s signed URL
    Laravel-->>Member: File stream (Content-Disposition: attachment)
```

### 6.2 Notifications
- Laravel Notification classes use both `database` (synchronous write to `notifications` for in-app alerts) and `mail` (`ShouldQueue` via PostgreSQL `jobs` table) so email sending never blocks HTTP responses.

### 6.3 Google OAuth & External Messenger
- **Google OAuth:** `laravel/socialite` checks `email_verified === true` before linking to an existing account or creating a new verified `users` record. Canceled or failed callbacks redirect to `/login` with an Inertia flash error.
- **Messenger Links:** Public support `https://m.me/...` link is rendered on public pages; optional personal `m.me` links on `users` are validated as `https://m.me/...` and visible only to active members of the same group.

---

## 7. Error Handling, Testing & Deployment

### 7.1 Error Handling
- `422` validation errors flow from Laravel `FormRequest` classes into Inertia's field `errors` object.
- Domain rule violations (group full, last leader cannot leave, invalid state transition) catch typed domain exceptions and redirect back with clean Inertia flash/error messages.
- `403` and `404` responses render a shared React `ErrorPage` (`Inertia::render('Error', ['status' => ...])`) with no leaked resource metadata.

### 7.2 Testing Strategy (Pest / PHPUnit)
- **Privacy & Policy Suite:** Feature tests verifying `403` responses on direct URLs and asserting via `assertInertia()` that peer task counts and unpermitted tasks are absent from props across all 5 user classes.
- **Action & Concurrency Suite:** Tests for the 5-member cap, `Role Leader` removal, `Group Role` deletion (`ON DELETE SET NULL`), task reopening with required reason, and unique secret-ballot constraints.
- **Test Doubles:** `Storage::fake('supabase')` and `Notification::fake()` for fast, offline-safe CI runs.

### 7.3 Render Deployment
- **Web Service (Docker):** Multi-stage Dockerfile builds Vite/React assets (`npm run build`), caches Laravel config/routes/views, and runs `php artisan migrate --force` on release against Neon PostgreSQL.
- **Background Worker:** Render Background Worker runs `php artisan queue:work --tries=3` for queued email notifications (plus scheduled command execution if poll/election auto-closing is enabled).
- **Configuration:** All secrets (`APP_KEY`, `DATABASE_URL`, Supabase S3 keys, Google OAuth keys, Mail credentials) are stored exclusively in Render environment variables.
