# ⚡ CloudDesk 2.0 — Multi-Page Edition

A proper multi-page PHP web application for IT helpdesk ticketing.
Each page is its own `.php` file — works exactly like a normal website.

---

## 📁 File Structure

```
clouddesk/
├── index.php           ← Login / Register
├── dashboard.php       ← Home dashboard
├── tickets.php         ← My tickets list
├── ticket.php?id=X     ← Single ticket detail & comments
├── new-ticket.php      ← Submit a new ticket
├── all-tickets.php     ← All tickets (admin/technician)
├── reports.php         ← Performance reports (admin/technician)
├── users.php           ← User management (admin only)
├── logout.php          ← Signs out and redirects
├── notifications.php   ← Mark notifications as read
├── clouddesk.db        ← Auto-created SQLite database
│
├── includes/
│   ├── db.php          ← Database, auth helpers, shared functions
│   ├── header.php      ← Shared HTML header + sidebar + topbar
│   └── footer.php      ← Closing HTML tags + JS
│
└── assets/
    ├── css/app.css     ← All styles
    └── js/app.js       ← Minimal UI interactions
```

---

## 🚀 How to Run

### Option A — PHP Built-in Server (Easiest)

Requirements: PHP 7.4+ with the `pdo_sqlite` extension (included by default).

```bash
# Navigate to the clouddesk folder, then:
php -S localhost:8080

# Visit: http://localhost:8080
```

### Option B — XAMPP (Windows)
1. Install XAMPP from https://www.apachefriends.org/
2. Copy `clouddesk/` into `C:\xampp\htdocs\`
3. Start Apache in XAMPP Control Panel
4. Visit: http://localhost/clouddesk

### Option C — MAMP (Mac)
1. Install MAMP from https://www.mamp.info/
2. Copy `clouddesk/` into `/Applications/MAMP/htdocs/`
3. Start servers in MAMP
4. Visit: http://localhost:8888/clouddesk

---

## 🔐 Demo Accounts

| Email | Password | Role |
|-------|----------|------|
| admin@clouddesk.com | admin123 | Admin |
| tech@clouddesk.com  | tech123  | Technician |
| user@clouddesk.com  | user123  | User |

---

## ✨ Pages & Features

| Page | URL | Who can access |
|------|-----|----------------|
| Login/Register | index.php | Everyone (unauthenticated) |
| Dashboard | dashboard.php | All logged-in users |
| My Tickets | tickets.php | All logged-in users |
| Ticket Detail | ticket.php?id=N | Owner + staff |
| New Ticket | new-ticket.php | All logged-in users |
| All Tickets | all-tickets.php | Admin + Technician |
| Reports | reports.php | Admin + Technician |
| Users | users.php | Admin only |

---

## 🛡️ Tech Stack

| Layer | Technology |
|-------|-----------|
| Language | PHP 7.4+ |
| Database | SQLite (via PDO — no server needed) |
| Frontend | HTML + CSS + Vanilla JS |
| Session | PHP native sessions |
| Fonts | Google Fonts (Syne + DM Sans) |
