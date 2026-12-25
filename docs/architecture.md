# Scola System Architecture

**Date:** 2026-12-25
**Status:** Proposed Architecture
**Target Repository:** Scola Web Application

---

## 1. Overview

Scola is a web application built for student project groups of 1 or more members with no upper limit. The system is structured as a single unified web application where the server handles business rules, database access, and security checks, while the browser renders an interactive React interface without needing a separate public API.

This architecture focuses on three goals:
- **Strict Server-Side Privacy:** Every task visibility check and role boundary is enforced on the server before any data is sent to the browser.
- **Clear Two-Developer Ownership:** Backend logic and frontend screens connect through thin server controllers and clearly defined page data contracts.
- **Safe Multi-Step Updates:** Critical actions such as joining a group, transferring leadership, removing members, and casting secret votes run as atomic database transactions so partial failures never corrupt data.

---

## 2. Runtime Topology and External Services

The live system connects four main components over encrypted connections:

- **Web Server on Render:** Runs the Laravel 12 application and serves the React and TypeScript interface through Inertia.js over HTTPS.
- **Database on Neon:** A managed PostgreSQL database storing user accounts, groups, roles, projects, tasks, file records, requests, notifications, polls, and elections, as well as the background job queue.
- **Private File Storage on Supabase:** A private storage bucket holding uploaded task files with all public web access disabled. Only the web server communicates with this bucket using private server credentials.
- **Background Worker on Render:** A separate worker process that polls the database job queue to send email notifications without slowing down page loads.
- **External Providers:** Google sign-in for verified student authentication, an email delivery service for verification and alerts, and outbound links to Messenger for public support and optional peer contact.

```mermaid
flowchart LR
    Browser["Student Browser - React and Inertia"] -->|HTTPS| Web["Render Web Service - Laravel 12"]
    Web -->|SQL, Sessions, and Jobs| Neon[("Neon PostgreSQL Database")]
    Web -->|Private File Storage| Supabase[("Supabase Private Bucket")]
    Web -->|OAuth 2.0| Google["Google Sign-In"]
    Worker["Render Background Worker"] -->|Polls Job Queue| Neon
    Worker -->|Sends Emails| Mail["Email Delivery Service"]
    Browser -.->|External Support Link| Messenger["Messenger"]
```

---

## 3. Application Structure and Team Boundaries

To keep the codebase organized for a two-developer team, server logic is grouped into four business domains rather than one large flat folder:

- **Identity Domain:** Handles account registration, email verification, Google sign-in, user profiles, and notifications.
- **Groups Domain:** Handles group creation, invite links and codes, group membership, custom group roles, and role leader designations.
- **Tasks Domain:** Handles projects, tasks, single-member task assignments, versioned file uploads, review feedback, task reopening, deadline extension requests, and clarification questions.
- **Decisions Domain:** Handles secret-ballot polls, willing-candidate leader elections, and the casual tiebreaker wheel.

Each domain separates its code into three responsibilities:
- **Actions:** Single-purpose operations that perform state changes inside database transactions.
- **Policies:** Permission rules that decide who can view, edit, upload, review, or approve a record.
- **Queries:** Reusable database filters that fetch only the records a signed-in user is allowed to see.

On the frontend, React pages, shared layouts, reusable interface components, and TypeScript data types live in their own dedicated folders. The Backend and Security Lead owns the domain logic, database migrations, routes, and automated tests, while the Frontend and Design Lead owns the React pages, layouts, and design components.

---

## 4. Authorization, Multi-Role Access, and Task Privacy

Scola enforces zero trust on the client. Hiding a button on screen is never treated as security. Every list query and every direct page request checks permissions on the server first.

### Task Visibility Rules
A signed-in user can view a task if and only if they meet at least one of these four conditions:
1. They are the **Group Leader** of the task's group.
2. They are the **Role Leader** of the custom group role assigned to that task.
3. They are the **Task Assignee** for that task.
4. They are the **Assigned Reviewer** for that task.

Regular group members and non-leader role members who share the same custom role cannot see each other's task titles, statuses, or task counts in any view or server response.

```mermaid
flowchart TD
    Req["Incoming Task Request"] --> Auth{"Signed In and Group Member?"}
    Auth -->|No| Deny404["Not Found Page - No Details Leaked"]
    Auth -->|Yes| CheckLeader{"Group Leader?"}
    CheckLeader -->|Yes| Allow["Return Scoped Page Data"]
    CheckLeader -->|No| CheckRole{"Role Leader for Task Role?"}
    CheckRole -->|Yes| Allow
    CheckRole -->|No| CheckAssignee{"Task Assignee or Assigned Reviewer?"}
    CheckAssignee -->|Yes| Allow
    CheckAssignee -->|No| Deny404
```

### Workflow Permission Boundaries
- **Task Progress:** Only the assigned member can move their task from To Do to In Progress and For Review, or upload work files.
- **Review and Reopening:** Only the Group Leader, the task's Role Leader, or the Assigned Reviewer can approve a task to Completed, request changes back to In Progress, or reopen a Completed task with a required written reason. A Role Leader cannot review or reopen their own assigned task, and a Group Leader can self-approve their own task only when no Assigned Reviewer is set.
- **Requests:** Only the Group Leader or the task's Role Leader can approve or reject deadline extensions and answer clarification questions. A Role Leader cannot approve extensions or answer clarifications for their own assigned task.
- **Role-Scoped Assignment:** When assigning a task tagged with a custom role, the server verifies that the chosen member actually belongs to that role.
- **Unassigned Task Privacy:** Tasks without an assignee are visible only to the Group Leader and that task's Role Leader, never to regular Group Members.
- **Anti-Enumeration Responses:** Groups, projects, tasks, and file submissions expose time-ordered opaque universally unique identifiers in web links rather than sequential numeric database keys, and unauthorized direct links return a not-found error with zero leaked metadata.
- **Polls and Elections:** Any active Group Member can create a secret-ballot poll, only the poll creator or Group Leader can close or cancel it early, and live vote counts stay hidden until voting closes.
- **Minimal Shared Data:** Global page data shared across all screens includes only the signed-in user's basic profile, unread alert count, and their own group memberships, never peer task counts or progress bars.

---

## 5. Data Model and Transaction Boundaries

The database schema on Neon PostgreSQL spans 21 linked tables across four areas: identity and groups, custom group roles, projects and tasks, and requests and group decisions. For the complete table-by-table breakdown and Entity Relationship Diagram, see the [Scola Database Schema Design](database.md).

### Database-Level Protections
- **One Membership Per User Per Group:** A unique database rule prevents the same user from joining the same group twice.
- **One Vote Per Member:** Unique database rules on poll votes and election votes guarantee that no member can vote more than once. Live vote counts are never queried or sent to the browser while voting is open.
- **Safe Role Deletion:** Deleting a custom group role clears the role reference on related tasks so they become general group tasks instead of being deleted.

### Atomic Transactions
- **Joining a Group:** The server validates the invite link or code and adds the member inside a transaction, preventing duplicate joins.
- **Leaving or Removing a Member:** The server clears any Role Leader status held by the departing user, clears their reviewer assignments on tasks, returns their unfinished tasks to unassigned, preserves all past file uploads and review notes, and sends alerts. A Group Leader cannot leave unless they are the last member or transfer leadership first.
- **Leadership Elections:** Group leadership transfers only after the elected winner explicitly accepts the result.

---

## 6. File Storage, Notifications, and External Integrations

### Private File Storage
- **Upload Rules:** Assignees can upload up to 5 files per submission, with a maximum size of 10 MB per file, restricted to approved document, image, and archive formats. File types and sizes are validated on the server before saving.
- **Private Storage Path:** The server connects to the private Supabase bucket using path-style object storage requests with server-only service credentials so the server acts as the single authorization gate. Each uploaded file is stored under a unique system-generated identifier, while its original file name, shared batch version number, and size are saved in PostgreSQL. All files in a single upload share the same incremented version number, and past versions are preserved across revisions.
- **Authorized Downloads:** Download requests pass through the server, which checks task view permissions before issuing a short-lived signed download link with attachment headers so files download directly from private storage without slowing down the web server. Permanent public links are never exposed.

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
    Server->>Storage: Request short-lived signed download link
    Server-->>Browser: Redirect to signed download link
    Browser->>Storage: Download file as attachment
```

### Notifications
Important events such as task assignments, due date changes, file uploads, review notes, reopened tasks, clarification answers, and voting updates trigger both an immediate in-app alert and a queued email alert. Queuing emails in PostgreSQL keeps normal web requests fast.

### Google Sign-In and Messenger Links
- **Google Sign-In:** The server explicitly checks the verified email flag in the raw identity payload returned by Google before automatically linking an existing Scola account or creating a new verified profile. Canceled or failed sign-ins redirect back to the login screen with a clear error message.
- **Messenger Links:** Public pages display an external Messenger link for visitor support. Signed-in members may optionally add a personal Messenger link to their profile, visible only to active members of the same group.

---

## 7. Error Handling, Testing, and Deployment

### Error Handling
- **Validation Errors:** Invalid form inputs return structured field-level error messages directly to the React form.
- **Business Rule Errors:** Rule violations such as a full group, a leader leaving without transferring leadership, or an invalid task status change return a clean banner message rather than a server crash page.
- **Access and Missing Pages:** Unauthorized requests and missing pages display a clean shared error screen without revealing whether a private task or group exists. The server exception handler explicitly attaches shared layout data such as the signed-in user profile, unread alert count, and group memberships to these error pages because unmatched routes bypass normal page middleware.

### Testing Strategy
- **Privacy and Permission Tests:** Automated tests verify that every role receives an access-denied response on unauthorized task links and file downloads, and that peer task data is never included in page data.
- **Transaction and Edge-Case Tests:** Automated tests verify duplicate-join prevention, role removal and role deletion behavior, required reopening reasons, and one-vote-per-member rules.
- **Fast Test Doubles:** File storage and notifications use isolated test fakes during automated runs so tests stay fast and reliable without needing live external services.

### Deployment on Render
- **Web Service:** Built from a multi-stage container that compiles frontend assets first and then serves the Laravel application with database migrations applied on release.
- **Background Worker:** Runs the queue worker continuously to process outgoing email notifications.
- **Environment Secrets:** Database connection strings, private storage keys, Google sign-in credentials, email settings, and application encryption keys are stored strictly in Render environment variables and never committed to Git.
