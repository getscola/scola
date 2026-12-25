# Scola Database Schema Design

**Date:** 2026-12-25
**Status:** Proposed Schema
**Target Database:** PostgreSQL on Neon

---

## 1. Overview

Scola uses 21 linked relational tables organized across four functional areas: identity and groups, projects and tasks, requests and alerts, and optional group decisions. Every table enforces foreign key integrity and strict uniqueness rules at the database level so privacy, group capacity, and secret-ballot voting cannot be bypassed.

For how the server enforces task privacy, transactions, and private file storage on top of this schema, see the [Scola System Architecture](https://github.com/getscola/scola/blob/docs/system-architecture/docs/architecture.md).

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

- **Users:** Stores each student account, including full name, school email address, email verification timestamp, password hash, optional Google sign-in identifier, and optional personal Messenger link.
- **Groups:** Stores each student group's name and links to the single current Group Leader in Users.
- **Group Members:** Connects Users to Groups. A unique database rule on each user and group pair prevents duplicate joins. Group size is strictly capped at up to 5 members inside a locked database transaction when joining.
- **Group Invitations:** Belongs to a group and stores unique, expiring invite codes and links.
- **Group Roles:** Belongs to a group and stores custom functional roles created by the Group Leader, such as Frontend, Backend, or Research. Each role name is unique within its group and may link to at most one Role Leader in Users.
- **Group Role Members:** Connects Users to Group Roles with a unique rule per role and user so members, including the Group Leader, can hold zero, one, or multiple roles.
- **Role Assignments:** Tracks member role assignments inside each group for audit and history.

---

## 4. Projects and Tasks - 5 Tables

- **Projects:** Belongs to a group and stores project title, description, target deadline, and active or archived status.
- **Tasks:** Belongs to a project and stores title, description, priority, four-state workflow status, and optional due date. Each task may optionally link to one Group Role and one Assigned Reviewer in Users.
- **Task Assignments:** Connects each task to at most one assigned member in Users.
- **Task Submissions:** Belongs to a task and uploader in Users. Stores version number, original file name, file type, file size in bytes, and private storage path so every revision stays preserved.
- **Task Feedback:** Belongs to a task and author in Users. Records review notes, change requests, approvals, and required written reasons when reopening a completed task.

---

## 5. Requests and Alerts - 3 Tables

- **Deadline Extension Requests:** Belongs to a task and requesting member in Users. Stores the proposed new due date, required written reason, pending or decided status, and the approving Group Leader or Role Leader.
- **Task Clarification Requests:** Belongs to a task and asking member in Users. Stores the clarification question, optional answer text, and the answering Group Leader or Role Leader.
- **Notifications:** Belongs to a recipient in Users. Stores alert category, message details, read timestamp, and email delivery tracking.

---

## 6. Optional Decisions - 6 Tables

- **Polls:** Belongs to a group and stores the poll question, majority or unanimous agreement rule, and closing timestamp.
- **Poll Options:** Belongs to a poll and stores each selectable choice label.
- **Poll Votes:** Links a poll, chosen option, and voter in Users. A unique rule on each poll and voter pair enforces one final vote per member.
- **Elections:** Belongs to a group and tracks leader election stage and closing timestamp.
- **Election Candidates:** Links an election and nominated user, storing whether the nominee has confirmed consent to appear on the ballot.
- **Election Votes:** Links an election, chosen candidate, and voter in Users. A unique rule on each election and voter pair enforces one final vote per voter.

---

## 7. Data Integrity and Deletion Rules

- **Deleting a Group Role:** Clears the role link on matching tasks rather than deleting those tasks, converting them into general group tasks managed by the Group Leader.
- **Removing a Member or Role Leader:** Clears any Role Leader designation held by that member, returns their unfinished tasks to unassigned, and preserves all past file submissions and feedback notes.
- **Removing a Group Leader:** Blocked while other members remain in the group; the Group Leader must transfer leadership first or be the last remaining member.
- **Secret Ballots:** Live vote counts in Poll Votes and Election Votes are never queried or exposed to the browser while voting is open.
