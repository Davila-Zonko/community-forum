# 🏛️ Agora — Community Forum

A fully functional community forum with a warm, editorial aesthetic.

## Stack
- **Frontend**: HTML5, CSS3, Vanilla JavaScript (no frameworks)
- **Backend**: PHP 7.4+
- **Database**: MySQL 5.7+

## Features Implemented
- ✅ Login / Register (Activity 1)
- ✅ Thread List with search, filter by category, and sort (Activity 2)
- ✅ Thread Details with full content view (Activity 3)
- ✅ Reply to threads (Activity 4)
- ✅ Upvote threads and replies (Activity 5)
- ✅ User Profile with stats and thread history (Activity 6)

## Setup Instructions

### 1. Database
```sql
-- Open Laragon's HeidiSQL or run in terminal:
mysql -u root -p < database.sql
```

### 2. Configure Database
Edit `api/config.php`:
```php
define('DB_HOST', 'localhost');
define('DB_USER', 'root');     // your MySQL user
define('DB_PASS', '');          // your MySQL password
define('DB_NAME', 'community_forum');
```

### 3. Deploy
- Copy the entire `community-forum/` folder to Laragon's `www/` directory
- Access at: `http://localhost/community-forum/`

### 4. Test Accounts
Two sample accounts are seeded (password: `password` for all):
- **alexmora** — alex@example.com
- **leenguyen** — lee@example.com

## Project Structure
```
community-forum/
├── index.html          ← Single-page app (all screens)
├── database.sql        ← DB schema + sample data
├── api/
│   ├── config.php      ← DB connection & helpers
│   ├── auth.php        ← Login / Register / Logout
│   ├── threads.php     ← Thread CRUD + upvote
│   ├── replies.php     ← Reply CRUD + upvote
│   └── profile.php     ← User profile & stats
└── README.md
```

## Design Notes
- **Aesthetic**: Warm editorial / magazine — Parchment, Charcoal, Amber
- **Typography**: Playfair Display (serif) + DM Sans (sans-serif) + Fira Code (mono)
- **Animations**: Staggered fade-up cards, amber glow on hover
- **Responsive**: Collapses to single column on mobile
