# Scola Database Schema Design

**Date:** 2026-12-27
**Status:** Active Schema Baseline
**Target Database:** PostgreSQL on Neon

---

## 1. Overview

Scola uses 22 linked relational domain tables organized across four functional areas: identity and groups, projects and tasks, requests and alerts, and optional group decisions. Alongside these 22 domain tables, the database also stores standard framework support tables for user sessions and password reset tokens. Every table enforces foreign key integrity and strict uniqueness rules at the database level so privacy, membership uniqueness, and secret-ballot voting cannot be bypassed.

For how the server enforces task privacy, transactions, and private file storage on top of this schema, see the [Scola System Architecture](architecture.md). For project scope and requirements, see the [SCOLA Software Requirements Specification](https://docs.google.com/document/d/1Q9po00n8O5n2Uw06qL_e5_m5qh9AbQwevi8s83K5wRs/edit?tab=t.wdva7nqwa6kk). For use case diagrams and workflow specifications, see the [SCOLA Docs Repository](https://github.com/getscola/scola-docs).

---

## 2. Entity Relationship Diagram

```mermaid
erDiagram
    USERS ||--o{ GROUPS : leads
    USERS ||--o{ GROUP_MEMBERS : joins
    GROUPS ||--|{ GROUP_MEMBERS : has
    GROUPS ||--o{ GROUP_INVITATIONS : issues
    GROUPS ||--o{ GROUP_ROLES : defines
    USERS ||--o{ GROUP_ROLES : leads_role
    GROUP_ROLES ||--o{ GROUP_ROLE_MEMBERS : includes
    USERS ||--o{ GROUP_ROLE_MEMBERS : holds
    GROUPS ||--o{ ROLE_ASSIGNMENTS : records
    USERS ||--o{ ROLE_ASSIGNMENTS : receives

    GROUPS ||--o{ PROJECTS : owns
    PROJECTS ||--o{ TASKS : contains
    GROUP_ROLES ||--o{ TASKS : categorizes
    USERS ||--o{ TASKS : reviews
    TASKS ||--o| TASK_ASSIGNMENTS : assigned_to
    USERS ||--o{ TASK_ASSIGNMENTS : owns_task
    TASKS ||--o{ TASK_SUBMISSIONS : receives
    USERS ||--o{ TASK_SUBMISSIONS : uploads
    TASKS ||--o{ TASK_FEEDBACK : logs
    USERS ||--o{ TASK_FEEDBACK : writes

    TASKS ||--o{ DEADLINE_EXTENSION_REQUESTS : has
    USERS ||--o{ DEADLINE_EXTENSION_REQUESTS : requests_extension
    TASKS ||--o{ TASK_CLARIFICATION_REQUESTS : has
    USERS ||--o{ TASK_CLARIFICATION_REQUESTS : asks_question
    GROUPS ||--o{ ACCESS_REQUESTS : scopes
    USERS ||--o{ ACCESS_REQUESTS : requests_access
    TASKS ||--o{ ACCESS_REQUESTS : targets_task
    GROUP_ROLES ||--o{ ACCESS_REQUESTS : targets_role
    USERS ||--o{ NOTIFICATIONS : receives

    GROUPS ||--o{ POLLS : runs
    POLLS ||--|{ POLL_OPTIONS : offers
    POLLS ||--o{ POLL_VOTES : collects
    POLL_OPTIONS ||--o{ POLL_VOTES : selected_in
    USERS ||--o{ POLL_VOTES : casts

    GROUPS ||--o{ ELECTIONS : holds
    ELECTIONS ||--o{ ELECTION_CANDIDATES : lists
    USERS ||--o{ ELECTION_CANDIDATES : nominated_as
    ELECTIONS ||--o{ ELECTION_VOTES : collects
    ELECTION_CANDIDATES ||--o{ ELECTION_VOTES : receives
    USERS ||--o{ ELECTION_VOTES : casts
```

---

## 3. Identity and Groups - 7 Tables

### users
Stores student accounts and sign-in credentials.

| Column | Data Type | Rules | Purpose |
| :--- | :--- | :--- | :--- |
| id | big integer | primary key | Unique user identifier |
| name | short text | required | Student full name |
| email | short text | required, unique | School email address |
| email_verified_at | timestamp | nullable | Time email was verified |
| password | short text | nullable | One-way hashed password, null for Google-only sign-in |
| remember_token | short text | nullable | Persistent session token for remember-me sign-in |
| google_id | short text | nullable, unique | Verified Google account identifier |
| messenger_url | short text | nullable | Optional personal Messenger link |
| created_at | timestamp | required | Record creation time |
| updated_at | timestamp | required | Last update time |

A case-insensitive unique index on the lowercase email value prevents duplicate accounts that differ only by letter case.

### groups
Stores student project groups with flexible membership of 1 or more active members and no upper limit.

| Column | Data Type | Rules | Purpose |
| :--- | :--- | :--- | :--- |
| id | big integer | primary key | Internal unique group identifier |
| public_id | short text | required, unique | Opaque universally unique identifier used in web links |
| name | short text | required | Group display name |
| creator_user_id | big integer | required, foreign key to users, restrict delete | Original group creator |
| leader_user_id | big integer | required, foreign key to users, restrict delete | Current single Group Leader |
| archived_at | timestamp | nullable | Time the group was archived when the last member left |
| created_at | timestamp | required | Record creation time |
| updated_at | timestamp | required | Last update time |

### group_members
Connects users to groups with one membership record per user per group.

| Column | Data Type | Rules | Purpose |
| :--- | :--- | :--- | :--- |
| id | big integer | primary key | Unique membership identifier |
| group_id | big integer | required, foreign key to groups, cascade delete | Target group |
| user_id | big integer | required, foreign key to users, cascade delete | Member account |
| created_at | timestamp | required | Join timestamp |
| updated_at | timestamp | required | Last update time |

Unique constraint on group_id and user_id prevents duplicate joins.

### group_invitations
Stores expiring invite codes and links for joining a group.

| Column | Data Type | Rules | Purpose |
| :--- | :--- | :--- | :--- |
| id | big integer | primary key | Unique invitation identifier |
| group_id | big integer | required, foreign key to groups, cascade delete | Target group |
| created_by | big integer | nullable, foreign key to users, set null on delete | Leader who generated the invite |
| code | short text | required, unique | Shareable join code |
| expires_at | timestamp | required | Expiration deadline |
| revoked_at | timestamp | nullable | Time the invite was invalidated or revoked |
| created_at | timestamp | required | Creation time |
| updated_at | timestamp | required | Last update time |

### group_roles
Stores custom functional roles created by the Group Leader inside a group.

| Column | Data Type | Rules | Purpose |
| :--- | :--- | :--- | :--- |
| id | big integer | primary key | Unique role identifier |
| group_id | big integer | required, foreign key to groups, cascade delete | Owning group |
| name | short text | required | Role name such as Frontend or Backend |
| leader_user_id | big integer | nullable, foreign key to users, set null on delete | Optional Role Leader |
| created_at | timestamp | required | Creation time |
| updated_at | timestamp | required | Last update time |

Unique constraint on group_id and name prevents duplicate role names in the same group.

### group_role_members
Connects users to custom group roles so members can hold multiple roles.

| Column | Data Type | Rules | Purpose |
| :--- | :--- | :--- | :--- |
| id | big integer | primary key | Unique role membership identifier |
| role_id | big integer | required, foreign key to group_roles, cascade delete | Target custom role |
| user_id | big integer | required, foreign key to users, cascade delete | Assigned member |
| created_at | timestamp | required | Assignment time |
| updated_at | timestamp | required | Last update time |

Unique constraint on role_id and user_id prevents duplicate role membership.

### role_assignments
Tracks high-level leadership and membership role history inside each group.

| Column | Data Type | Rules | Purpose |
| :--- | :--- | :--- | :--- |
| id | big integer | primary key | Unique history identifier |
| group_id | big integer | required, foreign key to groups, cascade delete | Target group |
| user_id | big integer | required, foreign key to users, cascade delete | Target user |
| role_name | short text | required | Assigned role label such as Group Leader or Group Member |
| assigned_by | big integer | nullable, foreign key to users, set null on delete | Leader or system actor recording the change |
| ended_at | timestamp | nullable | Time the high-level role ended |
| created_at | timestamp | required | Assignment time |
| updated_at | timestamp | required | Last update time |

---

## 4. Projects and Tasks - 5 Tables

### projects
Stores project containers inside a group.

| Column | Data Type | Rules | Purpose |
| :--- | :--- | :--- | :--- |
| id | big integer | primary key | Internal unique project identifier |
| public_id | short text | required, unique | Opaque universally unique identifier used in web links |
| group_id | big integer | required, foreign key to groups, cascade delete | Owning group |
| created_by | big integer | nullable, foreign key to users, set null on delete | Leader who created the project |
| title | short text | required | Project title |
| description | long text | nullable | Project summary |
| target_deadline | date | nullable | Target completion date |
| status | short text | required, default active | Active or archived state |
| created_at | timestamp | required | Creation time |
| updated_at | timestamp | required | Last update time |

### tasks
Stores single-person work items inside a project.

| Column | Data Type | Rules | Purpose |
| :--- | :--- | :--- | :--- |
| id | big integer | primary key | Internal unique task identifier |
| public_id | short text | required, unique | Opaque universally unique identifier used in web links |
| project_id | big integer | required, foreign key to projects, cascade delete | Parent project |
| role_id | big integer | nullable, foreign key to group_roles, set null on delete | Optional custom group role |
| created_by | big integer | nullable, foreign key to users, set null on delete | Leader or Role Leader who created the task |
| reviewer_user_id | big integer | nullable, foreign key to users, set null on delete | Optional per-task Assigned Reviewer |
| title | short text | required | Task title |
| description | long text | nullable | Task instructions |
| priority | short text | required, default medium | Low, medium, high, or urgent |
| status | short text | required, default todo | To Do, In Progress, For Review, or Completed |
| due_at | timestamp | nullable | Optional due date and time |
| created_at | timestamp | required | Creation time |
| updated_at | timestamp | required | Last update time |

### task_assignments
Connects each task to at most one assigned member at a time.

| Column | Data Type | Rules | Purpose |
| :--- | :--- | :--- | :--- |
| id | big integer | primary key | Unique assignment identifier |
| task_id | big integer | required, unique, foreign key to tasks, cascade delete | Target task |
| user_id | big integer | required, foreign key to users, cascade delete | Assigned member |
| created_at | timestamp | required | Assignment time |
| updated_at | timestamp | required | Last update time |

### task_submissions
Stores versioned file metadata pointing to private storage.

| Column | Data Type | Rules | Purpose |
| :--- | :--- | :--- | :--- |
| id | big integer | primary key | Internal unique submission identifier |
| public_id | short text | required, unique | Opaque universally unique identifier used in download links |
| task_id | big integer | required, foreign key to tasks, cascade delete | Target task |
| user_id | big integer | nullable, foreign key to users, set null on delete | Uploading assignee; preserved if account is deleted |
| version | integer | required | Revision batch number starting at 1; all files uploaded in the same submission share the same version |
| original_name | short text | required | Original uploaded file name |
| mime_type | short text | required | Verified file MIME type |
| size_bytes | big integer | required | File size up to 10 MB |
| storage_path | short text | required | Unique private bucket path |
| created_at | timestamp | required | Upload time |
| updated_at | timestamp | required | Last update time |

### task_feedback
Stores review notes, change requests, approvals, and reopening reasons.

| Column | Data Type | Rules | Purpose |
| :--- | :--- | :--- | :--- |
| id | big integer | primary key | Unique feedback identifier |
| task_id | big integer | required, foreign key to tasks, cascade delete | Target task |
| user_id | big integer | nullable, foreign key to users, set null on delete | Reviewer or leader author; preserved if account is deleted |
| action_type | short text | required | Note, approve, request changes, or reopen |
| body | long text | required | Written feedback or reopening reason |
| created_at | timestamp | required | Feedback time |
| updated_at | timestamp | required | Last update time |

---

## 5. Requests and Alerts - 4 Tables

### deadline_extension_requests
Stores member requests to move a task due date.

| Column | Data Type | Rules | Purpose |
| :--- | :--- | :--- | :--- |
| id | big integer | primary key | Unique request identifier |
| task_id | big integer | required, foreign key to tasks, cascade delete | Target task |
| user_id | big integer | required, foreign key to users, cascade delete | Requesting assignee |
| proposed_due_at | timestamp | required | Requested new due date |
| reason | long text | required | Written justification |
| status | short text | required, default pending | Pending, approved, or rejected |
| decided_by | big integer | nullable, foreign key to users, set null on delete | Approving or rejecting leader |
| decided_at | timestamp | nullable | Time the extension decision was recorded |
| created_at | timestamp | required | Request time |
| updated_at | timestamp | required | Last update time |

### task_clarification_requests
Stores member questions and leader answers on a task.

| Column | Data Type | Rules | Purpose |
| :--- | :--- | :--- | :--- |
| id | big integer | primary key | Unique clarification identifier |
| task_id | big integer | required, foreign key to tasks, cascade delete | Target task |
| user_id | big integer | required, foreign key to users, cascade delete | Asking assignee |
| question | long text | required | Clarification question |
| answer | long text | nullable | Leader response |
| answered_by | big integer | nullable, foreign key to users, set null on delete | Answering leader |
| answered_at | timestamp | nullable | Time the clarification answer was recorded |
| created_at | timestamp | required | Question time |
| updated_at | timestamp | required | Last update time |

### access_requests
Stores member requests for read-only view access to a task or custom role task board and tracks leader decisions.

| Column | Data Type | Rules | Purpose |
| :--- | :--- | :--- | :--- |
| id | big integer | primary key | Unique access request identifier |
| group_id | big integer | required, foreign key to groups, cascade delete | Parent group |
| requester_id | big integer | required, foreign key to users, cascade delete | Requesting active group member |
| task_id | big integer | nullable, foreign key to tasks, cascade delete | Target task when requesting task or file access |
| group_role_id | big integer | nullable, foreign key to group_roles, cascade delete | Target custom role when requesting role board access |
| status | short text | required, default pending | Pending, approved, denied, or revoked |
| reason | long text | nullable | Optional explanation from requester |
| decided_by | big integer | nullable, foreign key to users, set null on delete | Approving or denying leader |
| decided_at | timestamp | nullable | Decision timestamp |
| created_at | timestamp | required | Request creation time |
| updated_at | timestamp | required | Last update time |

Exactly one of task_id or group_role_id must be set on each record. Unique partial constraints prevent duplicate pending or approved requests for the same requester and target task or role.

### notifications
Stores in-app alerts and read tracking per user using standard framework polymorphic notification columns.

| Column | Data Type | Rules | Purpose |
| :--- | :--- | :--- | :--- |
| id | short text | primary key | Unique notification identifier |
| type | short text | required | Alert event category |
| notifiable_type | short text | required | Target recipient model type |
| notifiable_id | big integer | required | Target recipient identifier |
| data | long text | required | Structured alert payload |
| read_at | timestamp | nullable | Time user read the alert |
| created_at | timestamp | required | Alert creation time |
| updated_at | timestamp | required | Last update time |

---

## 6. Optional Decisions - 6 Tables

### polls
Stores secret-ballot group polls.

| Column | Data Type | Rules | Purpose |
| :--- | :--- | :--- | :--- |
| id | big integer | primary key | Unique poll identifier |
| group_id | big integer | required, foreign key to groups, cascade delete | Owning group |
| created_by | big integer | required, foreign key to users, cascade delete | Member who created the poll |
| question | short text | required | Poll question |
| rule | short text | required, default majority | Majority or unanimous agreement rule |
| status | short text | required, default open | Open, closed, or cancelled state |
| closes_at | timestamp | required | Voting deadline |
| closed_at | timestamp | nullable | Time voting ended early or at deadline |
| created_at | timestamp | required | Creation time |
| updated_at | timestamp | required | Last update time |

### poll_options
Stores answer choices for each poll.

| Column | Data Type | Rules | Purpose |
| :--- | :--- | :--- | :--- |
| id | big integer | primary key | Unique option identifier |
| poll_id | big integer | required, foreign key to polls, cascade delete | Parent poll |
| label | short text | required | Choice text |
| created_at | timestamp | required | Creation time |
| updated_at | timestamp | required | Last update time |

### poll_votes
Records one final secret vote per member per poll.

| Column | Data Type | Rules | Purpose |
| :--- | :--- | :--- | :--- |
| id | big integer | primary key | Unique vote identifier |
| poll_id | big integer | required, foreign key to polls, cascade delete | Target poll |
| poll_option_id | big integer | required, foreign key to poll_options, cascade delete | Selected option |
| user_id | big integer | nullable, foreign key to users, set null on delete | Voting member; null if account is deleted so tallies stay intact |
| created_at | timestamp | required | Vote time |
| updated_at | timestamp | required | Last update time |

Unique constraint on poll_id and user_id enforces one vote per member.

### elections
Stores willing-candidate Group Leader elections.

| Column | Data Type | Rules | Purpose |
| :--- | :--- | :--- | :--- |
| id | big integer | primary key | Unique election identifier |
| group_id | big integer | required, foreign key to groups, cascade delete | Owning group |
| created_by | big integer | required, foreign key to users, cascade delete | Member or leader who started the election |
| winner_user_id | big integer | nullable, foreign key to users, set null on delete | Winning candidate awaiting acceptance or accepted |
| status | short text | required, default nominating | Nominating, open, closed, accepted, or declined |
| closes_at | timestamp | required | Voting deadline |
| closed_at | timestamp | nullable | Time voting ended early or at deadline |
| created_at | timestamp | required | Creation time |
| updated_at | timestamp | required | Last update time |

### election_candidates
Tracks nominated candidates and their consent to appear on the ballot.

| Column | Data Type | Rules | Purpose |
| :--- | :--- | :--- | :--- |
| id | big integer | primary key | Unique candidate identifier |
| election_id | big integer | required, foreign key to elections, cascade delete | Parent election |
| user_id | big integer | required, foreign key to users, cascade delete | Nominated member |
| consented | boolean | required, default false | Candidate consent flag |
| created_at | timestamp | required | Nomination time |
| updated_at | timestamp | required | Last update time |

Unique constraint on election_id and user_id prevents duplicate nominations in the same election.

### election_votes
Records one final secret vote per voter per election.

| Column | Data Type | Rules | Purpose |
| :--- | :--- | :--- | :--- |
| id | big integer | primary key | Unique vote identifier |
| election_id | big integer | required, foreign key to elections, cascade delete | Target election |
| candidate_id | big integer | required, foreign key to election_candidates, cascade delete | Selected candidate |
| voter_user_id | big integer | nullable, foreign key to users, set null on delete | Voting member; null if account is deleted so tallies stay intact |
| created_at | timestamp | required | Vote time |
| updated_at | timestamp | required | Last update time |

Unique constraint on election_id and voter_user_id enforces one vote per voter.

---

## 7. Data Integrity and Deletion Rules

- **Deleting a Group Role:** Sets role_id on matching tasks to null rather than deleting those tasks, converting them into general group tasks managed by the Group Leader, and cascade-deletes matching role access_requests.
- **Removing a Member or Role Leader:** Clears any Role Leader designation held by that member, clears their reviewer assignments on tasks, removes their unfinished task assignments, marks their pending or approved access_requests in that group as revoked so departed members retain zero view access, and preserves all past file submissions and feedback notes.
- **Removing a Group Leader:** Blocked while other members remain in the group; the Group Leader must transfer leadership first or be the last remaining member.
- **Preserving Historical Records:** File submissions, review feedback, poll votes, and election votes use set-null foreign keys to users rather than cascade delete so past work history and vote tallies cannot be wiped out.
- **Secret Ballots:** Live vote counts in poll_votes and election_votes are never queried or exposed to the browser while voting is open.

---

## 8. Allowed Status Values and Database Indexes

Database migrations should enforce allowed string values with database check constraints so invalid states cannot be written:

- **projects status:** active, archived
- **tasks priority:** low, medium, high, urgent
- **tasks status:** todo, in_progress, for_review, completed
- **task_feedback action_type:** note, approve, request_changes, reopen
- **deadline_extension_requests status:** pending, approved, rejected
- **access_requests status:** pending, approved, denied, revoked
- **polls rule:** majority, unanimous
- **polls status:** open, closed, cancelled
- **elections status:** nominating, open, closed, accepted, declined

Key secondary indexes should cover hot privacy-scoped queries:

- **tasks:** composite index on project_id and status, plus indexes on role_id and reviewer_user_id
- **task_assignments:** index on user_id
- **task_submissions:** composite index on task_id and version
- **notifications:** composite index on notifiable_type, notifiable_id, and read_at
- **access_requests:** composite index on group_id, requester_id, and status
- **users:** unique lowercase index on email
