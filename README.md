# 🎬 CINEFLIX — Full Stack Cinema Booking System

A production-grade, Netflix-inspired cinema booking and management system built with Vanilla PHP, MySQL, HTML, CSS, and JavaScript.

---

## 📁 Project Structure

```
cineflix/
├── config/
│   ├── database.php          # DB connection (PDO-style via mysqli)
│   └── schema.sql            # Full DB schema + seed data
│
├── includes/
│   ├── functions.php         # Auth, helpers, utilities
│   ├── header.php            # Global navbar + flash messages
│   └── footer.php            # Global footer
│
├── user/                     # Customer-facing pages
│   ├── login.php
│   ├── register.php
│   ├── logout.php
│   ├── profile.php
│   ├── branches.php          # Browse all branches
│   ├── branch.php            # Single branch + movie schedules
│   ├── movies.php            # Now showing list
│   ├── movie.php             # Movie detail + showtimes
│   ├── book.php              # Seat selection + food + payment
│   ├── process-booking.php   # Booking form handler (POST)
│   ├── ticket.php            # Digital ticket + receipt
│   ├── my-bookings.php       # Booking history
│   └── cancel-booking.php    # Cancellation handler
│
├── admin/                    # Admin panel
│   ├── admin-header.php      # Sidebar + top bar
│   ├── admin-footer.php      # Closing tags
│   ├── dashboard.php         # Stats overview
│   ├── movies.php            # CRUD movies
│   ├── branches.php          # CRUD branches
│   ├── rooms.php             # CRUD rooms (auto-generates seats)
│   ├── schedules.php         # CRUD schedules
│   ├── food.php              # CRUD food menu
│   ├── bookings.php          # View/cancel bookings
│   ├── payments.php          # Payment records + filters
│   └── revenue.php           # Revenue analytics
│
├── assets/
│   ├── css/main.css          # 1,800+ line Netflix dark theme
│   └── js/main.js            # Seat selection, food qty, payment, countdown
│
└── index.php                 # Homepage
```

---

## ⚡ Quick Setup

### 1. Requirements
- PHP 8.0+
- MySQL 5.7+ or MariaDB 10.4+
- Apache/Nginx with mod_rewrite

### 2. Database Setup
```sql
-- In MySQL/phpMyAdmin, run:
SOURCE /path/to/cineflix/config/schema.sql;
```
This creates the database, all 12 tables, and seeds realistic data.

### 3. Configure Database
Edit `config/database.php`:
```php
define('DB_HOST', 'localhost');
define('DB_USER', 'your_mysql_user');
define('DB_PASS', 'your_mysql_password');
define('DB_NAME', 'cineflix');
```

### 4. Web Server Setup (Apache)
Place the `cineflix/` folder in your web root (e.g., `htdocs/` or `www/`).

```apache
# Optional: .htaccess for clean URLs
Options -Indexes
```

### 5. Access the App
- **Frontend:** `http://localhost/cineflix/`
- **Admin Panel:** `http://localhost/cineflix/admin/dashboard.php`

---

## 🔐 Demo Credentials

| Role  | Email                 | Password  |
|-------|-----------------------|-----------|
| Admin | admin@cineflix.ph     | admin123  |
| User  | juan@email.com        | user123   |

---

## 🎬 Movies (Seeded)

| Movie                      | Genre           | Duration | Discount |
|----------------------------|-----------------|----------|----------|
| Avengers: Endgame          | Action/Sci-Fi   | 181 min  | 20% OFF  |
| Spider-Man: No Way Home    | Action/Adventure| 148 min  | 15% OFF  |
| Oppenheimer                | Biography/Drama | 180 min  | —        |
| Barbie                     | Comedy/Fantasy  | 114 min  | 10% OFF  |
| Interstellar               | Sci-Fi/Drama    | 169 min  | 25% OFF  |

---

## 🏢 Branches (Seeded)

| Branch              | City        | Room Types               |
|---------------------|-------------|--------------------------|
| Cineflix SM Megamall| Mandaluyong | Regular, 3D, VIP, IMAX   |
| Cineflix BGC        | Taguig      | Regular, 3D, VIP         |
| Cineflix Trinoma    | Quezon City | Regular, 3D, 4DX         |

---

## 🗄️ Database Tables

| Table          | Purpose                              |
|----------------|--------------------------------------|
| users          | Registered users + loyalty points    |
| branches       | Cinema branches                      |
| rooms          | Rooms per branch (type, price, size) |
| movies         | Movie catalog with discounts         |
| schedules      | Movie × Room × Date/Time combos      |
| seats          | Individual seats per room            |
| bookings       | Booking records                      |
| booking_seats  | Many seats per booking (core!)       |
| food_items     | Snacks, drinks, combos               |
| orders         | Food orders per booking              |
| payments       | Payment records by method            |
| reviews        | User movie reviews                   |

---

## 💳 Payment Methods

| Method      | Flow                                          |
|-------------|-----------------------------------------------|
| Cash        | Pending → pay at counter with QR code         |
| GCash       | Enter number → GCash request (simulated)      |
| Maya        | Enter number → SMS link (simulated)           |
| Credit Card | Card details form → instant paid (simulated)  |
| Debit Card  | Card + PIN form → instant paid (simulated)    |

---

## 🪑 Seat System

- **Auto-generated** on room creation (rows × seats per row)
- **Seat types:**
  - Regular: base price
  - Premium (first 2 rows): +20%
  - VIP: +50%
- **Multi-seat booking:** select 1–10 seats per booking
- **Real-time highlighting** with click-to-select/deselect
- **Booked seats** locked from selection
- **10-minute countdown** timer for reservation

---

## ✨ Key Features

### User Features
- ✅ Multi-seat selection with visual seat map
- ✅ Real-time price calculation
- ✅ 5 payment methods (GCash, Maya, Card, Debit, Cash)
- ✅ Food & drink pre-ordering
- ✅ Digital ticket with QR code
- ✅ Printable receipt
- ✅ Booking history with filters
- ✅ Cancellation (2+ hours before show)
- ✅ Loyalty points (+1 per ₱10 spent)
- ✅ 10-minute booking countdown

### Admin Features
- ✅ Dashboard with KPIs + revenue charts
- ✅ CRUD: Movies, Branches, Rooms, Schedules, Food
- ✅ Booking management + cancellation
- ✅ Payment records filtered by method/status
- ✅ Revenue report (today/week/month/year)
- ✅ Revenue by branch + by movie
- ✅ Ticket/food revenue split

---

## 🎨 UI/UX

- Netflix-inspired dark theme
- Animated hero with particle effects
- Smooth hover transitions on movie/branch cards
- Responsive (mobile-first)
- Sticky booking summary panel
- Interactive seat map with row labels + aisle gap
- Seat pop animation on selection
- Flash messages (auto-dismiss)
- Empty states with call-to-action
- Admin sidebar navigation

---

## 🔧 Customization

### Adding a New Branch
1. Go to Admin → Branches → Add Branch
2. Go to Admin → Rooms → Add Room (seats auto-generated)
3. Go to Admin → Schedules → Add Schedule

### Adding a New Movie
1. Admin → Movies → Add Movie
2. Admin → Schedules → Add Schedule (links movie to a room/branch)

### Changing Seat Prices
- Room base price: Admin → Rooms → Edit
- Per-schedule override: Admin → Schedules → Edit → Price Override
- Movie discount: Admin → Movies → Edit → Discount %

---

## 📱 Mobile Support

All pages are responsive with:
- Collapsible mobile navigation
- Scrollable seat map
- Stacked grid layouts on small screens
- Touch-friendly seat/food controls

---

*Built for the Philippines — supports GCash, Maya, and Philippine Peso (₱)*
