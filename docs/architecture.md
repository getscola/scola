# Scola System Architecture

**Date:** 2026-12-27
**Status:** Active Architecture Baseline

---

## 1. Overview

Scola is a web application built for student project groups of 1 or more members with no upper limit. The system is structured as a single unified web application where the server handles business rules, database access, and security checks, while the browser renders an interactive React interface without needing a separate public API.

For project scope, formal requirements, and prioritized user stories, see the [SCOLA Project Charter](https://docs.google.com/document/d/1Q9po00n8O5n2Uw06qL_e5_m5qh9AbQwevi8s83K5wRs/edit?tab=t.0), [SCOLA Software Requirements Specification](https://docs.google.com/document/d/1Q9po00n8O5n2Uw06qL_e5_m5qh9AbQwevi8s83K5wRs/edit?tab=t.wdva7nqwa6kk), and [SCOLA Product Backlog Stories](https://docs.google.com/document/d/1Q9po00n8O5n2Uw06qL_e5_m5qh9AbQwevi8s83K5wRs/edit?tab=t.236bqdgphzr5). For the Use Case Diagram audit and Use Case Specifications, see the [SCOLA Docs Repository](https://github.com/getscola/scola-docs).

This architecture focuses on three goals:
- **Strict Server-Side Privacy:** Every task visibility check and role boundary is enforced on the server before any data is sent to the browser.
- **Clear Two-Developer Ownership:** Backend logic and frontend screens connect through thin server controllers and clearly defined page data contracts.
- **Safe Multi-Step Updates:** Critical actions such as joining a group, transferring leadership, removing members, and casting secret votes run as atomic database transactions so partial failures never corrupt data.

---

## 2. Runtime Topology and External Services

The live system connects three core infrastructure components and external providers over encrypted connections:

- **Web Server on Render:** Runs the Laravel 12 application and serves the React and TypeScript interface through Inertia.js over HTTPS.
- **Database on Neon:** A managed PostgreSQL database storing user accounts, groups, roles, projects, tasks, file records, requests, notifications, polls, and elections.
- **Private File Storage on Supabase:** A private storage bucket holding uploaded task files with all public web access disabled. Only the web server communicates with this bucket using private server credentials.
- **External Providers:** Google sign-in for verified student authentication, an HTTP-based email delivery service for verification and alerts, and outbound links to Messenger for public support and optional peer contact.

```mermaid
flowchart LR
    Browser["Student Browser - React and Inertia"] -->|HTTPS| Web["Render Web Service - Laravel 12"]
    Web -->|SQL and Sessions| Neon[("Neon PostgreSQL Database")]
    Web -->|Private File Storage| Supabase[("Supabase Private Bucket")]
    Web -->|OAuth 2.0| Google["Google Sign-In"]
    Web -->|Sends Emails via HTTP API| Mail["Email Delivery Service"]
    Browser -.->|External Support Link| Messenger["Messenger"]
```

---

## 3. Application Structure and Team Boundaries

To keep the codebase organized for a two-developer team, server logic is grouped into four business domains rather than one large flat folder:

- **Identity Domain:** Handles account registration, email verification, Google sign-in, user profiles, and notifications.
- **Groups Domain:** Handles group creation, invite links and codes, group membership, custom group roles, and role leader designations.
- **Tasks Domain:** Handles projects, tasks, single-member task assignments, versioned file uploads, review feedback, task reopening, deadline extension requests, and clarification questions.
- **Decisions Domain:** Handles secret-ballot polls, willing-candidate leader elections, and the casual tiebreaker wheel.

Each domain separates its code into focused responsibilities:
- **Actions:** Single-purpose operations that perform state changes inside database transactions.
- **Policies:** Permission rules that decide who can view, edit, upload, review, or approve a record.
- **Queries:** Reusable database filters that fetch only the records a signed-in user is allowed to see.
- **Services:** Focused integration helpers for external identity or provider flows such as Google sign-in account linking.

On the frontend, React pages, shared layouts, reusable interface components, and TypeScript data types live in their own dedicated folders. The Backend and Security Lead owns the domain logic, database migrations, routes, and automated tests, while the Frontend and Design Lead owns the React pages, layouts, and design components.

---

## 4. Authorization, Multi-Role Access, and Task Privacy

Scola enforces zero trust on the client. Hiding a button on screen is never treated as security. Every list query and every direct page request checks permissions on the server first.

### Task Visibility Rules
A signed-in user can view a task if and only if they meet at least one of these five conditions:
1. They are the **Group Leader** of the task's group.
2. They are the **Role Leader** of the custom group role assigned to that task.
3. They are the **Task Assignee** for that task.
4. They are the **Assigned Reviewer** for that task.
5. They are an **Approved Read-Only Viewer** who requested and received view permission from the Group Leader or that task's Role Leader.

Regular group members and non-leader role members who share the same custom role cannot see each other's task titles, statuses, or task counts in any view or server response unless explicitly granted read-only access. Approved read-only viewers can inspect the task or approved role task board and download submission files, but cannot edit, upload, review, reopen, or submit extension or clarification requests.

```mermaid
flowchart TD
    Req["Incoming Task Request"] --> Auth{"Signed In and Active Group Member?"}
    Auth -->|No| Deny404["Not Found Page - No Details Leaked"]
    Auth -->|Yes| CheckLeader{"Group Leader?"}
    CheckLeader -->|Yes| Allow["Return Scoped Page Data"]
    CheckLeader -->|No| CheckRole{"Role Leader for Task Role?"}
    CheckRole -->|Yes| Allow
    CheckRole -->|No| CheckAssignee{"Task Assignee or Assigned Reviewer?"}
    CheckAssignee -->|Yes| Allow
    CheckAssignee -->|No| CheckViewer{"Approved Read-Only Viewer?"}
    CheckViewer -->|Yes| AllowReadOnly["Return Read-Only Page Data"]
    CheckViewer -->|No| Deny403["Access Denied Page - Option to Ask Permission"]
```

### Workflow Permission Boundaries
- **Task Progress:** Only the assigned member can move their task from To Do to In Progress and For Review, or upload work files.
- **Review and Reopening:** Only the Group Leader, the task's Role Leader, or the Assigned Reviewer can approve a task to Completed, request changes back to In Progress, or reopen a Completed task with a required written reason. A Role Leader cannot review or reopen their own assigned task, and a Group Leader can self-approve their own task only when no Assigned Reviewer is set.
- **Requests:** Only the Group Leader or the task's Role Leader can approve or reject deadline extensions and answer clarification questions. A Role Leader cannot approve extensions or answer clarifications for their own assigned task. A Group Leader can handle their own task's requests only when no Assigned Reviewer is set.
- **Read-Only Access Revocation:** The Group Leader or matching Role Leader can manually revoke an approved read-only access grant at any time, immediately blocking further task, role board, or file download access without removing the member from the group.
- **Role-Scoped Assignment:** When assigning a task tagged with a custom role, the server verifies that the chosen member actually belongs to that role.
- **Unassigned Task Privacy:** Tasks without an assignee are visible only to the Group Leader and that task's Role Leader, never to regular Group Members.
- **Anti-Enumeration Responses:** Groups, projects, tasks, and file submissions expose time-ordered opaque universally unique identifiers in web links rather than sequential numeric database keys. Non-members, guests, and broken links return a strict not-found error with zero leaked metadata. Signed-in active group members who open a working task, file download, or role task board link without permission intentionally receive an access-denied screen with zero leaked metadata and the option to ask permission from the Group Leader or relevant Role Leader; this intentional trade-off accepts a minor existence leak only to active members of that same group.
- **Polls and Elections:** Any active Group Member can create a secret-ballot poll, only the poll creator or Group Leader can close or cancel it early, and live vote counts stay hidden until voting closes.
- **Minimal Shared Data:** Global page data shared across all screens includes only the signed-in user's basic profile, unread alert count, and their own group memberships, never peer task counts or progress bars.

---

## 5. Data Model and Transaction Boundaries

The database schema on Neon PostgreSQL spans 22 linked tables across four areas: identity and groups, custom group roles, projects and tasks, and requests and group decisions. For the complete table-by-table breakdown and Entity Relationship Diagram, see the [Scola Database Schema Design](database.md).

### Database-Level Protections
- **One Membership Per User Per Group:** A unique database rule prevents the same user from joining the same group twice.
- **One Vote Per Member:** Unique database rules on poll votes and election votes guarantee that no member can vote more than once. Live vote counts are never queried or sent to the browser while voting is open.
- **Safe Role Deletion:** Deleting a custom group role clears the role reference on related tasks so they become general group tasks instead of being deleted.

### Atomic Transactions
- **Joining a Group:** The server validates the invite link or code and adds the member inside a transaction, preventing duplicate joins.
- **Leaving or Removing a Member:** The server clears any Role Leader status held by the departing user, clears their reviewer assignments on tasks, returns their unfinished tasks to unassigned, marks their pending or approved access requests in that group as revoked so they retain zero view access, preserves all past file uploads and review notes, and sends alerts. A Group Leader cannot leave unless they are the last member or transfer leadership first.
- **Leadership Elections:** Group leadership transfers only after the elected winner explicitly accepts the result.

---

## 6. File Storage, Notifications, and External Integrations

### Private File Storage
- **Upload Rules:** Assignees can upload up to 5 files per submission, with a maximum size of 10 MB per file, restricted to approved document, image, and archive formats. File types and sizes are validated on the server before saving.
- **Private Storage Path:** The server connects to the private Supabase bucket using path-style object storage requests with server-only service credentials so the server acts as the single authorization gate. Each uploaded file is stored under a unique system-generated identifier, while its original file name, shared batch version number, and size are saved in PostgreSQL. All files in a single upload share the same incremented version number, and past versions are preserved across revisions.
- **Authorized Downloads:** Download requests pass through the server, which checks task view permissions before issuing a signed download link with a 5-minute expiration and an attachment content-disposition header so potentially unsafe files download directly from private storage rather than rendering inline in the browser, without slowing down the web server. Permanent public links are never exposed.

```mermaid
sequenceDiagram
    actor User as Assignee, Reviewer, or Leader
    participant Browser as React Interface
    participant Server as Laravel Server and Policy
    participant DB as Neon PostgreSQL
    participant Storage as Supabase Private Bucket

    Note over User,Storage: Upload Flow for Task Assignee
    User->>Browser: Select up to 5 files up to 10 MB each
    Browser->>Server: Send upload request
    Server->>Server: Verify assignee permission, file type, and size
    Server->>Storage: Save private file with unique generated name
    Server->>DB: Save submission version record
    Server-->>Browser: Redirect with updated version history

    Note over User,Storage: Download Flow for Authorized Roles
    User->>Browser: Request file download
    Browser->>Server: Send download request
    Server->>Server: Verify task view permission
    Server->>Storage: Request 5-minute signed attachment link
    Server-->>Browser: Redirect to signed download link
    Browser->>Storage: Download file as attachment
```

### Notifications
Important events such as task assignments, due date changes, file uploads, review notes, reopened tasks, clarification answers, and voting updates trigger both an immediate in-app alert and an email alert. Outgoing emails are sent over HTTPS through an email delivery API right after the web response is returned to the browser, keeping page loads fast without requiring a dedicated background worker or keeping the Neon database awake with continuous queue polling.

### Google Sign-In and Messenger Links
- **Google Sign-In:** The server explicitly checks the verified email flag in the raw identity payload returned by Google before automatically linking an existing Scola account or creating a new verified profile. Canceled or failed sign-ins redirect back to the login screen with a clear error message.
- **Messenger Links:** Public pages display an external Messenger link for visitor support configured through server environment settings. Signed-in members may optionally add a personal Messenger link to their profile, visible only to active members of the same group.

---

## 7. Error Handling, Testing, and Deployment

### Error Handling
- **Validation Errors:** Invalid form inputs return structured field-level error messages directly to the React form.
- **Business Rule Errors:** Rule violations such as an expired invite code, a duplicate group join, a leader leaving without transferring leadership, or an invalid task status change return a clean banner message rather than a server crash page.
- **Access and Missing Pages:** Broken links, guests, and non-members receive a clean not-found screen without revealing whether a private task or group exists. Signed-in active group members who open a working task, file download, or role task board link without permission receive a clean access-denied screen with zero leaked details and the option to ask permission. The server exception handler explicitly attaches shared layout data such as the signed-in user profile, unread alert count, and group memberships to these error pages because unmatched routes bypass normal page middleware.

### Testing Strategy
- **Privacy and Permission Tests:** Automated tests verify that non-members and broken links receive a not-found response, unauthorized active group members on working task, file download, and role board links receive an access-denied response with zero leaked task or file data and can ask permission, and approved read-only viewers can view without mutating.
- **Transaction and Edge-Case Tests:** Automated tests verify duplicate-join prevention, role removal and role deletion behavior, required reopening reasons, and one-vote-per-member rules.
- **Fast Test Doubles:** File storage and notifications use isolated test fakes during automated runs so tests stay fast and reliable without needing live external services.

### Deployment on Render
- **Web Service:** Built from a multi-stage container that compiles frontend assets first and then serves the Laravel application with database migrations applied on release.
- **Environment Secrets:** Database connection strings, private storage keys, Google sign-in credentials, email API settings, and application encryption keys are stored strictly in Render environment variables and never committed to Git.
