# Interactive Quiz System
### Real-Time Kahoot-Style Quiz Platform

**Version:** 1.0  
**Stack:** PHP · MySQL · JavaScript · Bootstrap 5  
**Type:** Multi-player real-time quiz platform with host control panel

---

## Table of Contents

1. [System Overview](#system-overview)
2. [Core Features](#core-features)
3. [User Roles](#user-roles)
4. [How It Works](#how-it-works)
5. [File Structure](#file-structure)
6. [Database Structure](#database-structure)
7. [API Endpoints](#api-endpoints)
8. [Installation](#installation)

---

## System Overview

A real-time interactive quiz platform similar to Kahoot. Players join a live session via a PIN code or QR code, answer questions in real-time, and compete on a live leaderboard. The host controls the flow of the quiz from a dedicated host panel.

**Core capabilities:**
- Host creates and manages quizzes with multiple-choice questions
- Players join via PIN code or QR code scan — no account needed
- Real-time session state syncing (lobby → question → reveal → leaderboard)
- Live leaderboard with scoring based on speed and accuracy
- Admin panel for full quiz and session management
- Session featuring — pin a live session to the landing page

---

## Core Features

### 🎮 Player Experience
- Join via PIN code or QR code scan
- No account required — just enter a display name
- Answer questions in real-time with countdown timer
- See personal score and rank after each question
- View final results and leaderboard at end of session

### 🎙️ Host Panel
- Real-time dashboard showing player count and session state
- Control question flow: next question, reveal answer, show leaderboard
- Live leaderboard display for screen projection
- Session state indicators: `lobby → starting → question → reveal → ended`
- Sound controls and background customization

### 🛠️ Admin Panel
- Create, edit, delete quizzes
- Add/edit/delete questions and answer options
- Mark correct answers per question
- Manage all sessions and view results
- Winners tracking per session
- Settings management

---

## User Roles

| Role | Access |
|---|---|
| `admin` | Full access — quiz management, sessions, settings |
| `host` | Control live session flow via host panel |
| `player` | Join session via PIN, answer questions |

---

## How It Works

```
Admin creates Quiz
        │
        ▼
Admin starts Session → PIN generated
        │
        ▼
Players join via PIN / QR code
  • Enter display name
  • Wait in lobby
        │
        ▼
Host starts Quiz (host.php)
  • Advances questions one by one
  • Reveals answers after each question
  • Shows leaderboard between rounds
        │
        ▼
Session ends → Final leaderboard + Winners recorded
```

---

## File Structure

```
/
├── index.php               # Landing page — featured session + active sessions list
├── join.php                # Player join page (enter PIN + name)
├── play.php                # Player game screen (answer questions in real-time)
├── host.php                # Host control panel (advance questions, reveal answers)
├── display.php             # Projector/display view (leaderboard, question display)
├── session_landing.php     # Pretty URL handler (/s/PIN → session_landing.php)
│
├── admin/
│   ├── login.php           # Admin login
│   ├── quizzes.php         # Quiz list
│   ├── quiz_edit.php       # Edit quiz questions and options
│   ├── sessions.php        # All sessions management
│   ├── leaderboard.php     # Session leaderboard view
│   ├── winners.php         # Winners per session
│   └── settings.php        # System settings
│
├── api/
│   ├── session_state.php           # Poll current session state
│   ├── host_action.php             # Host controls (next, reveal, end)
│   ├── submit_answer.php           # Player answer submission
│   ├── leaderboard.php             # Live leaderboard data
│   ├── session_create.php          # Create new session
│   ├── session_feature.php         # Feature a session on landing page
│   ├── quiz_create.php             # Create quiz
│   ├── question_create.php         # Add question
│   ├── option_create.php           # Add answer option
│   ├── option_mark_correct.php     # Mark correct answer
│   ├── results_summary.php         # End-of-session results
│   └── winners_for_session.php     # Winners data
│
├── includes/
│   ├── db.php              # MySQL connection
│   ├── header.php          # Nav + Bootstrap
│   └── footer.php          # Footer + JS
│
└── assets/                 # CSS, JS, images
```

---

## Database Structure

| Table | Purpose |
|---|---|
| `quizzes` | Quiz titles and metadata |
| `questions` | Questions linked to a quiz |
| `options` | Answer options per question (with correct flag) |
| `sessions` | Live game sessions (pin_code, state, quiz_id, is_featured) |
| `players` | Players who joined a session (display name, score) |
| `answers` | Player answer submissions per question |
| `winners` | Final winners recorded per session |

### Session States
```
lobby → starting → question → reveal → leaderboard → ended
```

---

## API Endpoints

| Endpoint | Method | Purpose |
|---|---|---|
| `api/session_state.php` | GET | Poll current session state (players poll this) |
| `api/host_action.php` | POST | Host advances session (next/reveal/end) |
| `api/submit_answer.php` | POST | Player submits answer |
| `api/leaderboard.php` | GET | Get live leaderboard data |
| `api/session_create.php` | POST | Create new session from quiz |
| `api/quiz_create.php` | POST | Create new quiz |
| `api/question_create.php` | POST | Add question to quiz |
| `api/option_create.php` | POST | Add answer option to question |
| `api/option_mark_correct.php` | POST | Set correct answer |
| `api/results_summary.php` | GET | Get end-of-session results |

---

## Installation

### 1. Database Setup
```sql
CREATE DATABASE your_db_name CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
```

### 2. Configure DB Connection
Edit `includes/db.php`:
```php
$conn = new mysqli('localhost', 'YOUR_DB_USER', 'YOUR_DB_PASS', 'YOUR_DB_NAME');
```

### 3. Configure Web Server
Point document root to the project root. Ensure `.htaccess` is enabled (for pretty session URLs `/s/PIN`).

### 4. Seed Admin Account
Visit `/admin/seed_admin.php` once to create the first admin account, then delete the file.

### 5. Log In
Go to `/admin/login.php` and log in with your admin credentials.

---

## Tech Stack

- **Backend:** PHP 8+
- **Database:** MySQL
- **Frontend:** Bootstrap 5, vanilla JavaScript
- **Fonts:** DM Sans, DM Mono (Google Fonts)
- **QR Code:** api.qrserver.com (external QR generation)
- **Real-time:** Polling-based state sync via AJAX

---

*Built by C2 Dev — Interactive Quiz System*
