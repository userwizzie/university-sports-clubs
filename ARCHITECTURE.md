# University Sports Clubs Hub - Target Architecture

## 1) Frontend Layer

### Web App
- Stack: React + TypeScript + Vite
- UI Scope:
  - Student registration and profile management
  - Tournament bracket and leaderboard views
  - Inventory operations (issue, return, alerts)
  - Event calendar and announcements

### Mobile App
- Stack: React Native (Expo)
- Mobile Scope:
  - Match reminders and announcements
  - Personal schedule and attendance check-in
  - Quick score submission for authorized roles

### Frontend Design Approach
- Shared design tokens between web and mobile
- Role-based screens: Admin, Coach, Player
- Optimistic updates for live score and inventory changes

## 2) Backend Layer

### Stack
- Preferred: Node.js (NestJS or Express + TypeScript)
- Alternative: Django + Django REST Framework

### Core Modules
- Auth and Profiles:
  - OAuth sign-in via university identity provider
  - Role assignment and profile lifecycle
- Tournament Engine:
  - Single elimination
  - Double elimination
  - Round robin
  - Leaderboard and ranking calculation
- Inventory Manager:
  - Stock management
  - Borrow and return transaction logging
  - Low-stock alerts and reorder thresholds
- Analytics:
  - Win/loss rates
  - Rally statistics
  - Attendance trends
  - Fee and payment summaries
- Notifications:
  - Queue-based dispatch for reminders and announcements

### API Style
- REST first, optional GraphQL gateway later
- Versioned routes: /api/v1/...
- WebSocket channel for live match updates and in-app notifications

## 3) Data Layer

### Relational Database (Primary)
- Engine: PostgreSQL (recommended) or MySQL

### Core Tables
- Players:
  - id, student_id, full_name, email, phone, skill_level, preferred_times, role, created_at
- Memberships:
  - id, player_id, fee_amount, paid_amount, status, due_date
- Tournaments:
  - id, name, format, venue, start_date, status
- TournamentEntries:
  - id, tournament_id, player_id, seed
- Matches:
  - id, tournament_id, round, bracket_stage, player1_id, player2_id, winner_id, scheduled_at, status
- Equipment:
  - id, name, category, total_qty, available_qty, reorder_level, condition
- EquipmentTransactions:
  - id, equipment_id, player_id, action, qty, due_back_at, created_at
- Events:
  - id, title, type, start_at, location, details
- Attendance:
  - id, event_id, player_id, status, recorded_at
- DiscussionPosts:
  - id, author_id, title, body, created_at
- GalleryItems:
  - id, title, media_url, media_type, created_at

### NoSQL and Cache Layer
- Redis:
  - Live match state cache
  - Notification queue and rate limiting
  - Session and token cache
- Optional MongoDB:
  - Event streams, audit logs, activity feed snapshots

## 4) Integration Layer

### University Portal Integration
- OAuth 2.0 / OpenID Connect
- Student ID and enrollment verification claims

### Payments Integration
- Stripe or PayPal for:
  - Membership fees
  - Tournament entry fees
- Webhook receiver for payment status updates

### Messaging Integration
- Firebase Cloud Messaging for push notifications
- Twilio for SMS fallback
- Email provider for non-mobile users

## 5) Scalability and Reliability

### Deployment Topology
- Frontend: Static hosting + CDN
- Backend: Containerized services behind API gateway
- Database: Managed PostgreSQL with read replicas (future)
- Cache/Queue: Managed Redis

### Reliability Controls
- Background job workers for notifications, reports, analytics aggregation
- Idempotent webhook processing
- Structured logs + centralized monitoring + alerting
- Daily backups and point-in-time recovery for primary DB

## 6) Security and Compliance

- OAuth-only authentication, no local password storage for students
- RBAC and permission boundaries per module
- Input validation at API boundary and DB constraints
- Audit trails for inventory, score updates, and payment state changes
- Secrets management via environment vault

## 7) Future Add-ons

- ML model for match outcome prediction and pairing suggestions
- Gamification engine (badges, streaks, attendance rewards)
- Multi-club tenancy to support additional sports on same platform

## 8) Suggested Migration Path from Current Project

1. Extract backend API from current monolith into Node.js service while preserving data model.
2. Move UI to React web with API parity and identical workflows.
3. Add Redis for live updates and notification queue.
4. Integrate OAuth and payment gateway in staging first.
5. Launch React Native app using same API contracts.
