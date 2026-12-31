<div align="center">

  <p align="center">
    <img src=".github/assets/scola-logo.png" alt="Scola" width="120">
  </p>

  <h1 align="center">Scola</h1>

  <p align="center">A privacy-first web workspace for student project groups of one or more members, with role-scoped task visibility, versioned submissions, review workflows, and secret-ballot decisions.</p>

  <p align="center">
    <a href="https://github.com/getscola/scola/actions/workflows/ci.yml">
      <img src="https://img.shields.io/github/actions/workflow/status/getscola/scola/ci.yml?branch=main&style=flat-square&label=CI" alt="CI Status">
    </a>
    <img src="https://img.shields.io/badge/PHP-8.3-777BB4?style=flat-square&logo=php&logoColor=white" alt="PHP 8.3">
    <img src="https://img.shields.io/badge/Laravel-12-FF2D20?style=flat-square&logo=laravel&logoColor=white" alt="Laravel 12">
    <img src="https://img.shields.io/badge/React-19-61DAFB?style=flat-square&logo=react&logoColor=black" alt="React 19">
    <img src="https://img.shields.io/badge/PostgreSQL-16-4169E1?style=flat-square&logo=postgresql&logoColor=white" alt="PostgreSQL 16">
    <a href="LICENSE">
      <img src="https://img.shields.io/badge/License-All%20Rights%20Reserved-0F172A?style=flat-square" alt="License">
    </a>
  </p>

  <p align="center">
    <a href="#about">About</a> &middot;
    <a href="#key-features">Features</a> &middot;
    <a href="#tech-stack">Tech Stack</a> &middot;
    <a href="#documentation">Documentation</a> &middot;
    <a href="#license">License</a>
  </p>

</div>

---

## About

SCOLA gives college project teams one organized workspace to manage groups, projects, single-owner tasks, file submissions, reviews, deadline extensions, and clarification questions. Every authorization and privacy rule is enforced on the server through route checks, scoped database queries, record policies, and atomic database transactions.

---

## Key Features

- **Strict Personal Task Privacy:** Regular Group Members see only their own assigned tasks with zero peer counts or aggregate project progress leaks.
- **Flexible Groups and Custom Roles:** Supports groups of one or more members with no upper limit, expiring invite links and join codes, transferable leadership, custom functional roles, and per-role leaders.
- **Temporary Read-Only Access Requests:** Members opening restricted task, file, or role board links can request temporary read-only access that leaders can approve, deny, or revoke at any time.
- **Versioned File Submissions and Reviews:** Private S3-compatible file storage preserves submission versions while Group Leaders, Role Leaders, and Assigned Reviewers handle notes, approvals, change requests, and task reopening with required reasons.
- **Academic Request Workflows:** Structured deadline extension requests, task clarification timelines, and in-app plus email alerts.
- **Optional Secret-Ballot Decisions:** Group polls, willing-candidate leader elections with winner acceptance, and a casual Spin-the-Wheel tiebreaker.

---

## Tech Stack

| Layer | Technology |
| :--- | :--- |
| Backend | Laravel 12, PHP 8.3, Laravel Socialite |
| Frontend | React 19, TypeScript, Inertia.js, Tailwind CSS 4 |
| Database | PostgreSQL 16 |
| File Storage | Private S3-compatible storage |
| Testing | Pest 4, Vitest, Playwright |
| Formatting and Linting | Laravel Pint, Larastan, ESLint, Prettier |

---

## Documentation

Engineering contracts live directly in this repository:

- [System Architecture](docs/architecture.md)
- [Database Schema](docs/database.md)
- [Interfaces and Route Contracts](docs/interfaces.md)

---

## Operations

### Scheduled Cleanup

Scola defines scheduled cleanup commands for expired database sessions, expired database cache and lock entries, and read notifications older than ninety days. Trigger the scheduler every minute from a cron job or scheduled worker with this command:

```sh
php artisan schedule:run
```

Inspect the registered schedule and cadence with this command:

```sh
php artisan schedule:list
```

### Multi-Instance Deployments

The container entrypoint runs database migrations on startup for single-instance hosting. Before scaling beyond one web instance, set RUN_MIGRATIONS to false on the web service and move the migration step to a Render pre-deploy command so concurrent instances do not race on startup:

```sh
php artisan migrate --force
```

---

## Authors

- **Adriele Matthew Tosino** — Backend and Security Lead
- **Jerish Anne Sarmiento** — Frontend and Design Lead

---

## License

Copyright 2026 Adriele Matthew Tosino and Jerish Anne Sarmiento. All rights reserved. This source code is publicly visible for academic evaluation and portfolio review only. See [LICENSE](LICENSE) for full terms.
