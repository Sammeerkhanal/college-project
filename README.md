# 🎟️ Sajilo Ticketing Sewa

A centralized event ticket booking platform for Nepal, built with Laravel 12.
Customers browse events by category, book tickets online and get QR e-tickets;
administrators manage events, ticket types, orders, refunds, users and sales reports.

## Features

### Users' portal
- Register and log in (email verification required before booking)
- Browse and search events by category: exhibitions, concerts, festivals, movies, kids, party, sports
- Event page with every ticket type, its price and **live seat availability** (refreshed by AJAX every 10 seconds)
- Book up to 10 tickets per order; free tickets are confirmed instantly
- Checkout with a **simulated payment** (eSewa, Khalti, ConnectIPS, card) — see the note below
- E-tickets with QR code, printable or saved as PDF from the browser
- Booking history, cancellation of unpaid orders and refund requests for paid orders (until the event starts)

### Admin portal (`/admin/login`)
- Create, edit and delete events, each with a category and one or more ticket types (name, price, quota)
- Orders: confirm payment, cancel, approve or reject refund requests
- Users: search, view booking history, block / unblock, change role, delete
- Reports: revenue, tickets sold, sales by event and category, daily revenue, date range filter, CSV export

> **Payment is a demo.** No payment gateway is connected and no money is charged.
> Confirming the checkout simply marks the order as paid and issues the tickets.
> To accept real payments, replace `PaymentController` with an eSewa or Khalti integration.

## Tech stack

- **Backend** — PHP 8.2+, Laravel 12 (Blade templates, authentication, role-based access)
- **Frontend** — HTML, CSS, JavaScript; Bootstrap 5 on the checkout, e-ticket, admin users and admin reports pages; AJAX for live availability
- **Database** — MySQL (SQLite also works for local development)
- **Build** — Vite

## Installation

Requirements: PHP 8.2 – 8.5, Composer, Node.js, and MySQL (for example through XAMPP).

```bash
composer install
npm install
cp .env.example .env
php artisan key:generate
```

Create a MySQL database named `sajilo_ticketing` and set the `DB_*` values in `.env`.
To use SQLite instead, set `DB_CONNECTION=sqlite`, remove the other `DB_*` lines and run `touch database/database.sqlite`.

```bash
php artisan migrate --seed    # tables + sample events and accounts
php artisan storage:link      # event images
npm run build                 # or: npm run dev
php artisan serve
```

Open http://127.0.0.1:8000

## Sample accounts

| Role | Email | Password | Login page |
|------|-------|----------|------------|
| Admin | `admin@mail.com` | `password` | `/admin/login` |
| Customer | `test@example.com` | `password` | `/login` |

New registrations must verify their email. With `MAIL_MAILER=log` (the default) the
verification link is written to `storage/logs/laravel.log`; configure SMTP in `.env` to send real emails.

## Tests

```bash
php artisan test
```

## Project structure

```
app/
├── Http/Controllers/
│   ├── Admin/               # Dashboard, events, orders, users, reports, admin login
│   ├── Auth/                # Registration, login, email verification
│   ├── EventController.php      # Browse, event page, availability (AJAX), booking
│   ├── PaymentController.php    # Simulated checkout
│   ├── UserOrderController.php  # Booking history, cancel, refund request
│   └── TicketController.php     # E-tickets
├── Models/                  # User, Event, TicketType, Order, OrderItem, Payment, Ticket
├── Services/OrderService.php    # Booking, payment, cancellation and refund rules
└── Support/helpers.php      # money(), category_label(), category_icon()
config/sajilo.php            # Categories, currency, payment methods, order limit
```
