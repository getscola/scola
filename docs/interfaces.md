# Scola Interface Contracts

**Date:** 2026-12-27
**Status:** Active Interface Baseline

---

## 1. Overview and Contract Conventions

This document defines the communication contracts between the Scola server and browser interface, as well as outbound external service boundaries. It complements the system layout in [architecture.md](./architecture.md) and the data model in [database.md](./database.md).

Because Scola is a unified web application using server-driven page rendering rather than a separate public JSON API, every internal interface follows these rules:

- **Page Navigation Requests:** Standard read routes return a rendered page component along with its typed page data and shared layout data.
- **Form and Action Submissions:** State-changing routes validate inputs on the server, execute atomic updates, and return a redirect to the destination page with a status banner message.
- **Validation Failures:** Invalid form inputs redirect back to the previous page with structured field-level error messages keyed by input field name.
- **Business Rule Failures:** Denied state transitions such as joining an archived group or leaving as the last leader without transferring ownership return a clean banner error message.
- **Strict Privacy and Opaque Links:** Groups, projects, tasks, and file submissions use opaque public identifiers in all web addresses, while secondary resource parameters such as invites, roles, extensions, clarifications, access requests, notifications, polls, and elections use internal identifiers protected by server-side scoped route binding and group and task authorization checks. Scoped route binding ensures every nested child resource belongs to the parent group in the web address, preventing a leader of one group from targeting an identifier from another group. Non-members, guests, and broken links receive a strict not-found page with zero leaked titles, counts, or member names. Signed-in active group members opening a working task, submission download, or role task board link without permission intentionally receive an access-denied page with zero leaked metadata and the option to ask permission; this is an intentional trade-off accepting a minor existence leak only to active members of that same group.

---

## 2. Shared Page Data Contract

Every rendered page and shared error page receives a common baseline data object from the server:

| Field | Type | Presence | Purpose |
| :--- | :--- | :--- | :--- |
| auth.user | object or null | Always | Signed-in user identifier, full name, school email, verification timestamp, and optional personal Messenger link |
| unread_notifications_count | integer | Signed-in users | Count of unread in-app alerts for the navigation badge |
| groups | list of objects | Signed-in users | Active groups the user belongs to, including group public identifier, name, and whether the user is Group Leader |
| flash.success | string or null | After redirect | Confirmation banner message after a successful action |
| flash.error | string or null | After redirect | Error banner message when a business rule blocks an action |
| errors | map of strings | On validation failure | Field-level validation messages keyed by form field name |

---

## 3. Identity and Account Interfaces

### Public and Authentication Routes

| Method and Path | Allowed Actor | Request Inputs | Response Behavior and Data |
| :--- | :--- | :--- | :--- |
| GET / | Guest or Signed-in | None | Renders public home page with public Messenger support link |
| GET /login | Guest | None | Renders sign-in page with email form and Google sign-in button |
| POST /login | Guest | Email, password, remember flag | Validates credentials; redirects to dashboard or returns field error |
| GET /register | Guest | None | Renders registration page |
| POST /register | Guest | Full name, school email, password, password confirmation | Password must be at least 8 characters with at least 1 letter and 1 number; creates account, sends verification email, redirects to verification notice |
| POST /logout | Signed-in | None | Ends session immediately and redirects to public home page |
| GET /verify-email | Signed-in | None | Renders email verification prompt |
| GET /verify-email/{id}/{hash} | Signed-in | Signed verification parameters | Marks email verified and redirects to dashboard |
| POST /email/verification-notification | Signed-in | None | Resends verification email with flash confirmation |
| GET /forgot-password | Guest | None | Renders password reset request form |
| POST /forgot-password | Guest | Email | Sends password reset link if account exists |
| GET /reset-password/{token} | Guest | Reset token | Renders new password form |
| POST /reset-password | Guest | Token, email, password, password confirmation | Updates hashed password and redirects to sign-in |
| GET /auth/google/redirect | Guest | None | Redirects browser to Google sign-in consent screen |
| GET /auth/google/callback | Guest | Google authorization code | Verifies raw email-verified flag; creates or links account and redirects to dashboard, or redirects to sign-in with error banner |

### Profile and Notifications Routes

| Method and Path | Allowed Actor | Request Inputs | Response Behavior and Data |
| :--- | :--- | :--- | :--- |
| GET /settings | Verified User | None | Redirects to profile settings page |
| GET /settings/profile | Verified User | None | Renders profile settings page with current name, email, and personal Messenger link |
| PATCH /settings/profile | Verified User | Full name, optional Messenger link | Validates URL format if provided; updates profile and redirects back with success banner |
| GET /settings/password | Verified User | None | Renders password settings page |
| PUT /settings/password | Verified User | Current password when set, new password, password confirmation | Updates hashed password and redirects back |
| GET /settings/appearance | Verified User | None | Renders appearance settings page |
| GET /notifications | Verified User | Optional unread filter | Renders notifications center with paginated alert items containing event type, message, target link, and read timestamp |
| POST /notifications/{notification}/read | Notification Owner | None | Marks single alert as read and redirects back |
| POST /notifications/read-all | Verified User | None | Marks all unread alerts as read and redirects back |

---

## 4. Groups and Custom Roles Interfaces

### Group Workspace and Membership

| Method and Path | Allowed Actor | Request Inputs | Response Behavior and Data |
| :--- | :--- | :--- | :--- |
| GET /dashboard | Verified User | None | Renders dashboard with shared user summary, shared active groups list, and only the signed-in user's assigned tasks across active groups with zero peer tasks, aggregate counts, or progress bars |
| GET /groups | Verified User | None | Renders My Groups directory |
| POST /groups | Verified User | Group name | Creates group, assigns creator as Group Leader, adds membership record, and redirects to group workspace |
| GET /groups/{group} | Active Member | None | Renders group workspace; returns member directory with optional peer Messenger links and projects list without aggregate task counts |
| POST /groups/join | Verified User | Join code | Validates active non-archived group and unexpired, unrevoked invite; blocks duplicate joins; adds member and redirects to group workspace |
| GET /invites/{code} | Signed-in or Guest | Invite code | Publicly renders invite preview with validity, authentication, and membership flags plus group summary when valid; stores intended destination for guests so signing in resumes the invite page; invalid, expired, revoked, or archived invites return a generic error and no group details |
| POST /groups/{group}/invites | Group Leader | Optional expiration hours | Generates unique invite code and shareable link; redirects back with invite details |
| DELETE /groups/{group}/invites/{invite} | Group Leader | None | Revokes invite code immediately and redirects back |
| POST /groups/{group}/leave | Active Member | None | Requires Group Leader to transfer leadership first unless last remaining member, which archives the group and revokes invites; clears reviewer assignments, unassigns unfinished tasks, and redirects to groups list |
| DELETE /groups/{group}/members/{member} | Group Leader | None | Removes member, clears any Role Leader status and reviewer assignments, unassigns their unfinished tasks while preserving past files and notes, and redirects back |
| POST /groups/{group}/transfer-leadership | Group Leader | Target member identifier | Atomically transfers Group Leader role to an active member and logs role history |

### Group Settings and Custom Role Management

| Method and Path | Allowed Actor | Request Inputs | Response Behavior and Data |
| :--- | :--- | :--- | :--- |
| GET /groups/{group}/settings | Group Leader | None | Renders group settings page with active members, custom roles, Role Leader assignments, active invites, and pending access requests |
| POST /groups/{group}/roles | Group Leader | Role name | Enforces unique role name per group; creates role and redirects back |
| PATCH /groups/{group}/roles/{role} | Group Leader | Role name | Renames custom role and redirects back |
| DELETE /groups/{group}/roles/{role} | Group Leader | None | Deletes role, sets role reference to null on matching tasks so they become general group tasks, and redirects back |
| PUT /groups/{group}/roles/{role}/members | Group Leader | List of member identifiers, optional Role Leader identifier | Updates role membership and optional single Role Leader; unassigns unfinished tasks in that role for removed members |

---

## 5. Projects, Tasks, Submissions, and Requests Interfaces

### Projects

| Method and Path | Allowed Actor | Request Inputs | Response Behavior and Data |
| :--- | :--- | :--- | :--- |
| GET /groups/{group}/projects | Active Member | None | Renders group projects list with title, description, target deadline, and status; hides peer tasks and progress counts |
| POST /groups/{group}/projects | Group Leader | Title, optional description, optional target deadline | Creates active project and redirects to project overview |
| GET /groups/{group}/projects/{project} | Active Member | None | Renders project overview; returns only tasks the viewer is permitted to see, with zero peer task counts or progress bars |
| PATCH /groups/{group}/projects/{project} | Group Leader | Title, description, target deadline, status | Updates project details or archives project and redirects back |

### Task Boards and Task Lifecycle

Every task board and task detail route enforces strict server-side visibility. A user only receives tasks where they are the Group Leader, the Role Leader of the task's role, the Task Assignee, the Assigned Reviewer, or an Approved Read-Only Viewer. Approved read-only viewers cannot mutate task state, upload files, or submit review feedback.

| Method and Path | Allowed Actor | Request Inputs | Response Behavior and Data |
| :--- | :--- | :--- | :--- |
| GET /groups/{group}/my-tasks | Active Member | Optional status or priority filter | Renders My Tasks view containing strictly tasks assigned to the signed-in user |
| GET /groups/{group}/tasks | Group Leader | Optional project, role, status, or assignee filter | Renders Leader Group Task Board with all group tasks |
| GET /groups/{group}/roles/{role}/tasks | Group Leader, that Role Leader, or Approved Role Viewer | Optional status filter | Renders Role Task Board scoped strictly to tasks tagged to that role; guests, non-members, and broken links receive strict not-found; unauthorized active group members on a working link intentionally receive access-denied with the option to ask permission |
| POST /groups/{group}/tasks | Group Leader or Role Leader | Project identifier, optional role identifier, title, optional description, single assignee identifier, optional reviewer identifier, priority, optional due date | Role Leaders may only create tasks for roles they lead; role-tagged tasks require assignee to hold that role; reviewer must differ from assignee; triggers assignment alert |
| GET /groups/{group}/tasks/{task} | Permitted Task Viewer | None | Renders Task Details with task fields, submission versions, feedback timeline, extension requests, clarification thread, and allowed action flags; approved read-only viewers receive read-only data with mutation flags disabled; guests, non-members, and broken links receive strict not-found; unauthorized active group members on a working link intentionally receive access-denied with the option to ask permission |
| PATCH /groups/{group}/tasks/{task} | Group Leader or that Role Leader | Title, description, role, assignee, reviewer, priority, due date | Role Leaders may only update tasks in roles they lead and cannot move a task to another role they do not lead; updates task metadata; triggers assignment or due-date alert if changed |
| PATCH /groups/{group}/tasks/{task}/status | Assignee, Reviewer, Role Leader, or Group Leader | Target status | Assignees may move To Do to In Progress or For Review; only Group Leader, task Role Leader, or Assigned Reviewer may move For Review to Completed or back to In Progress; Role Leaders cannot review their own assigned tasks, and Group Leaders can self-approve only when no Assigned Reviewer is set |

### Submissions and Private File Downloads

| Method and Path | Allowed Actor | Request Inputs | Response Behavior and Data |
| :--- | :--- | :--- | :--- |
| POST /groups/{group}/tasks/{task}/submissions | Task Assignee | Up to 5 files, max 10 MB each | Validates approved formats including PDF, Word, PowerPoint, Excel, text, Markdown, PNG, JPG, and ZIP; stores files in private storage under one shared incremented version number for the batch, alerts reviewer and leaders |
| GET /groups/{group}/submissions/{submission}/download | Permitted Task Viewer | None | Verifies task view permission; generates a signed download URL with a 5-minute expiration and an attachment content-disposition header so potentially unsafe files download rather than render inline in the browser, and redirects browser to storage; guests, non-members, and broken links receive strict not-found; unauthorized active group members on a working link intentionally receive access-denied with the option to request access to the parent task |

### Review Feedback, Extensions, Clarifications, and Access Requests

| Method and Path | Allowed Actor | Request Inputs | Response Behavior and Data |
| :--- | :--- | :--- | :--- |
| POST /groups/{group}/tasks/{task}/feedback | Group Leader, task Role Leader, or Assigned Reviewer | Action type and written body | Supports note, approve, request changes, or reopen; Role Leaders cannot review or reopen their own assigned tasks, and Group Leaders can self-approve only when no Assigned Reviewer is set; reopening a Completed task requires a written reason, moves status to In Progress, and alerts assignee |
| POST /groups/{group}/tasks/{task}/extensions | Task Assignee | Proposed new due date, required reason | Creates pending deadline extension request and alerts leaders |
| POST /groups/{group}/extensions/{extension}/decide | Group Leader or task Role Leader | Decision status | Approving updates the task due date; rejecting keeps the existing due date; Role Leaders cannot decide extensions for their own assigned tasks; Group Leaders can decide their own only when no Assigned Reviewer is set; alerts requesting assignee |
| POST /groups/{group}/tasks/{task}/clarifications | Task Assignee | Question text | Posts clarification question on task timeline and alerts leaders |
| POST /groups/{group}/clarifications/{clarification}/answer | Group Leader or task Role Leader | Answer text | Saves answer on task timeline; Role Leaders cannot answer clarifications for their own assigned tasks; Group Leaders can answer their own only when no Assigned Reviewer is set; alerts asking assignee |
| POST /groups/{group}/tasks/{task}/access-requests | Active Group Member without view access | Optional reason | Creates a pending task access request, notifies Group Leader and task Role Leader in-app and by email, and redirects back with confirmation banner; if a pending or approved request already exists for that member and task, redirects back with a friendly error banner instead of throwing a database error |
| POST /groups/{group}/roles/{role}/access-requests | Active Group Member without role board access | Optional reason | Creates a pending role board access request, notifies Group Leader and that Role Leader in-app and by email, and redirects back with confirmation banner; if a pending or approved request already exists for that member and role, redirects back with a friendly error banner instead of throwing a database error |
| GET /groups/{group}/access-requests | Group Leader or Role Leader | Optional status filter | Lists pending and historical access requests scoped strictly to the group or custom roles led by the viewer |
| POST /groups/{group}/access-requests/{accessRequest}/decide | Group Leader, or matching Role Leader | Decision status | Approving grants read-only view access; denying keeps access blocked; notifies requester in-app and by email and redirects back |
| POST /groups/{group}/access-requests/{accessRequest}/revoke | Group Leader, or matching Role Leader | None | Marks an approved read-only access request as revoked, immediately blocking further view and download access without removing the member from the group, and notifies the member |

---

## 6. Decisions Domain Interfaces

These interfaces support optional group decision features. Live vote counts are never exposed in any page data while a poll or election is open.

| Method and Path | Allowed Actor | Request Inputs | Response Behavior and Data |
| :--- | :--- | :--- | :--- |
| GET /groups/{group}/polls | Active Member | None | Renders group polls; shows open polls without vote counts and closed polls with final counts and agreement outcome |
| POST /groups/{group}/polls | Active Member | Question, 2 or more options, agreement rule, closing time | Creates secret-ballot poll and alerts group members |
| POST /groups/{group}/polls/{poll}/vote | Eligible Member | Selected option identifier | Enforces one final vote per member per poll; rejects votes after closing time or when closed or cancelled |
| POST /groups/{group}/polls/{poll}/close | Poll Creator or Group Leader | None | Closes an open poll early, records closing time, and reveals final results |
| POST /groups/{group}/polls/{poll}/cancel | Poll Creator or Group Leader | None | Cancels an open poll early without publishing vote results |
| GET /groups/{group}/elections | Active Member | None | Renders leader elections with candidate consent status; hides live tallies until closed |
| POST /groups/{group}/elections | Active Member or Leader | Closing time | Starts a willing-candidate leader election in nominating state |
| POST /groups/{group}/elections/{election}/nominate | Active Member | Candidate member identifier | Records nomination requiring candidate consent before ballot placement |
| POST /groups/{group}/elections/{election}/consent | Nominated Candidate | Consent flag | Confirms or declines ballot appearance |
| POST /groups/{group}/elections/{election}/open | Election Creator or Group Leader | None | Opens secret-ballot voting for consented candidates |
| POST /groups/{group}/elections/{election}/vote | Active Member | Candidate identifier | Enforces one final vote per voter per election while open |
| POST /groups/{group}/elections/{election}/close | Election Creator or Group Leader | None | Closes voting early, tallies secret votes, records winner if no tie, and alerts winner |
| POST /groups/{group}/elections/{election}/respond | Election Winner | Accept or decline decision | Accepting marks election accepted and transfers Group Leader role atomically; declining marks election declined, leaves leadership unchanged, and prompts a new election |
| GET /groups/{group}/wheel | Active Member | None | Deferred pending frontend issue #26; route is not yet registered until the Spin-the-Wheel page exists; intended to provide an optional casual tiebreaker with zero impact on formal polls or elections |

---

## 7. External Service Contracts

| External Service | Direction | Protocol and Auth | Purpose and Failure Handling |
| :--- | :--- | :--- | :--- |
| Neon PostgreSQL | Server to Database | Encrypted PostgreSQL connection via environment secret | Stores all 22 application tables and user sessions |
| Supabase Storage | Server to Storage | Private object storage API using server-only credentials | Stores versioned task files in a private bucket; issues 5-minute signed attachment download links only after server permission checks |
| Google Sign-In | Browser and Server to Google | OAuth 2.0 flow | Verifies raw email-verified flag before creating or linking accounts; canceled or failed flows redirect to sign-in with an error banner |
| Email Delivery Service | Server to Mail Provider | Encrypted HTTPS API via environment secret | Sends email verification, password reset links, and event notifications after the web response is sent |
| Messenger | Browser Outbound | External HTTPS link | Public support link on public pages and optional peer Messenger links visible only to active members of the same group |
