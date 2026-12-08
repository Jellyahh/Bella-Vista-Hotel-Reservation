# Bella Vista Hotel & Events Place - Reservation and Management System

Native PHP 7.4+ / MySQL (MariaDB) / XAMPP. Local URL: `http://localhost/bella_vista_hotel/`
Database name: `bella_vista_uno` (a technical name only - it is never shown on the website).

## Setup
1. Extract the project to `C:\xampp\htdocs\bella_vista_hotel\`.
2. Start **Apache** and **MySQL** in XAMPP.
3. phpMyAdmin > Import > `database/bella_vista_uno.sql` (first install only).
4. The administrator account already exists in your database. (A brand-new empty database would need the one-time first-run admin page regenerated.)
5. Open `/diagnose.php` - everything should be green. Delete it when finished.
6. Before going live set `APP_DEBUG` to `false` in `config/constants.php`.

## Automatic one-time upgrade
On the first page load after installing this release the system (once per browser session, data step only once ever):
adds `reviews.image`, creates `contact_messages`, installs the four facilities, the seven gallery categories and the ten
gallery photos, and points room cover images at your real photo files. Existing role-based accounts are split into the
`User` (guest) and `admin` tables while preserving account IDs, booking/payment history, and admin activity attribution.
Guest and administrator sign-ins then read only from their respective tables. The upgrade also inserts missing
hotel-content defaults in the existing `hotel_settings` table. Your own data is never deleted; only the untouched setup
placeholders are replaced.

## Where things are
| Area | Location |
|---|---|
| Public landing page and authentication | `index.php`, `includes/navbar.php`, `login.php`, `register.php`, `gallery.php` |
| Guest area | `user/` (dashboard, booking wizard, reservations, payments, tickets, My Reviews, profile) |
| Admin area | `admin/` (dashboard, reservations, rooms, categories, facilities, calendar, content management, payments, gallery, guest accounts, tickets, messages, reviews, chatbot, reports, settings, logs) |
| Booking engine and pricing | `includes/booking_functions.php` (server-side only) |
| Hotel content and hero/About images | Admin > Content Management (`admin/content-management.php`) |
| Settings (name, contact, downpayment, add-ons, policies, mission/vision) | Admin > Hotel Settings |

## Testing the current account and content updates
1. Open `/` and confirm the landing page appears. Open `/login.php` and `/register.php`; each should have a **Back to landing** link, and registration should still link back to login.
2. Sign in at `/admin/login.php` and open **Content Management**. Change a hero/about heading, save, reload, and confirm the saved value persists.
3. Replace a hero or About image with a JPG, PNG, or WEBP up to 5 MB; confirm the admin preview displays it. Invalid or oversized files should be rejected.
4. Use **Hotel Settings**, **Room Categories**, **Facilities**, and **Gallery Management** for the database-backed content linked from Content Management.
5. Open `/register.php`, leave the agreement unchecked, and submit otherwise valid details. Registration must show an error and create no account. Open the Terms link and verify the configured policy text is readable.
6. Register with First Name and Last Name, then edit the profile. Confirm the admin Guest Accounts page displays and can update the separate name fields.
7. On the admin dashboard, click **Refresh** after changing reservation, payment, or notification data. Cards, charts, pending reservations, and notifications should update without a page reload.
8. Open Guest Accounts from the admin sidebar; search/filter accounts, open a profile, and verify editing and activation controls remain separate from reservations and room management.

## Photos (assets/images)
`hero/hero-photo-1.jpg` (home) - `hotel-exterior/hotel-exterior-photo-1.jpg` (About) - `logo/hotel-logo.jpg` (navbar, footer, login) -
`rooms/sr-a|sr-b|sr-c|fr1|fr2|fr3-rooms-photo-1..3.jpg` (room detail galleries) - `amenities/pool.jpg`, `coffe-area.jpg`, `kids-playroom.jpg` -
`events/indoor.jpg`, `outdoor.jpg` - `gallery/gallery-photo-1..10.jpg` - `hotel-interior/*` - `restaurant/*`.
`amenities/spa.jpg` is not used because a spa is not one of the four confirmed facilities.
Photos uploaded through the admin go to `uploads/` (never to `assets/`).

## Security summary
PDO prepared statements everywhere, password hashing, session regeneration, CSRF tokens on every form and API, role checks on every
page (admins and guests are separated), login lockout, output escaping, MIME-checked uploads with random filenames and a 5 MB limit,
payment proofs and ticket attachments served only to their owner or an admin, booking totals calculated on the server and checked again
inside a transaction with row locking.

## Backup
- Database: phpMyAdmin > `bella_vista_uno` > Export > Quick > SQL.
- Files: copy the whole project folder, especially `uploads/` and `assets/images/`.

## Notes
- Mission and Vision text still reads "Bella Vista Uno Hotel" exactly as supplied. Edit it in Admin > Hotel Settings once approved.
- Extra-guest fees are charged per extra guest, per night. Reservations are one room each.
- Privacy policy and payment instructions are placeholders until you enter real text in Hotel Settings.
