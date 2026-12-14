# PC You Connect

A web-based campus system for facility reservations, lost and found items and announcements. Built with PHP and MySQL.

## Features
- Facility reservations with calendar view
- Lost and found reports and claim requests
- Announcements and notifications
- Separate admin and user dashboards
- Reports and CSV export

## Setup
1. Import database/pc_you_connect.sql into MySQL.
2. Check the connection settings in config/database.php.
3. Run setup.php once to create demo accounts, then delete it.
4. Open index.php in your local PHP server.

## Built With
PHP, MySQL, Bootstrap, HTML, CSS and JavaScript.

## Author
Arril Ricajane O. Carlos

## License
MIT

## Security
- CSRF protection on all forms and requests
- Login throttling and secure remember-me tokens
- Input validation on reports, exports and user accounts

## Facility Availability
Admins can mark a facility unavailable with a reason and date range. Reservations are blocked during that period.

## Database Updates
Existing databases can apply database/migrations/2026-10-25_hardening.sql to add the new tables.
