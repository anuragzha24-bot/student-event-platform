
# CampusEvents – Student Event Management Platform

## 1. Project Overview

CampusEvents is a web-based Student Event Management Platform developed as part of the Software Engineering Group Project at Ravensbourne University London.

The platform provides a centralised system where students can discover university events, make bookings and manage their event registrations. Event organisers can manage events and attendees, while administrators can monitor system activities.

## 2. Project Objectives

- Simplify university event discovery and registration.
- Provide a user-friendly and responsive interface.
- Allow students to book, cancel and rebook events.
- Prevent duplicate bookings and event overbooking.
- Enable organisers to manage university events.
- Provide administrators with system-wide information.
- Apply professional software engineering practices.

## 3. Main Features

### Student Features

- Student registration and authentication.
- Personal student dashboard.
- Browse upcoming university events.
- Search events by keywords.
- Filter events by category.
- Book available events.
- View and cancel bookings.
- Rebook cancelled events.

### Organiser Features

- Organiser authentication.
- Organiser dashboard.
- Create new events.
- Edit existing events.
- Delete events.
- View registered attendees.
- Monitor event and booking statistics.

### Administrator Features

- Administrator authentication.
- Admin dashboard.
- View registered users and their roles.
- Monitor university events.
- View system-wide booking statistics.
- Role-based access control.

## 4. Technologies Used

| Technology | Purpose |
|---|---|
| HTML5 | Website structure |
| CSS3 | Styling and responsive design |
| PHP | Backend development |
| MySQL | Database management |
| PDO | Database connectivity |
| XAMPP | Local development server |
| VS Code | Code development |
| Git | Version control |
| GitHub | Repository and collaboration |
| Chrome DevTools | Responsive layout testing |

## 5. System Architecture

CampusEvents uses a three-tier architecture:

1. Presentation Layer: HTML and CSS user interfaces.
2. Application Layer: PHP business logic and authentication.
3. Data Layer: MySQL relational database.

## 6. Database Structure

The database is named `student_event_platform`.

The system contains four main tables:

- `users`: Stores user accounts and roles.
- `categories`: Stores event categories.
- `events`: Stores university event information.
- `bookings`: Stores student event registrations.

Primary keys, foreign keys and unique constraints support database integrity.

## 7. Installation Instructions

### Prerequisites

- XAMPP
- Git
- Web browser
- Visual Studio Code (optional)

### Step 1: Clone the Repository

Open a terminal and run:

```bash
cd C:\xampp\htdocs
git clone https://github.com/anuragzha24-bot/student-event-platform.git student-event-platform-git
```

Repository access is required because the repository is private.

### Step 2: Start XAMPP

Open the XAMPP Control Panel and start:

- Apache
- MySQL

### Step 3: Set Up the Database

1. Open http://localhost/phpmyadmin
2. Create a database named `student_event_platform`.
3. Select the database.
4. Open the Import tab.
5. Select `database/student_event_platform.sql`.
6. Import the SQL file.

### Step 4: Configure Database Connection

1. Open the `config` folder.
2. Copy `database.example.php`.
3. Rename the copied file to `database.php`.
4. Configure your local database username and password.

For a default XAMPP installation, the username is normally `root` and the password may be empty.

Do not commit database credentials to GitHub.

### Step 5: Run the Application

Open the following URL in your browser:

http://localhost/student-event-platform-git/

Register a student account to access student features.

Organiser and administrator demonstration accounts and sample event data must be prepared separately if they are not included in the database setup.

## 8. Security Features

- Password hashing.
- PHP session-based authentication.
- Role-based access restrictions.
- PDO prepared statements.
- CSRF protection for sensitive operations.
- Duplicate booking prevention.
- Event capacity validation.
- Protected local database configuration.

## 9. Software Testing

Testing activities include:

- User authentication testing.
- Event search and category filtering.
- Successful event booking.
- Duplicate booking prevention.
- Booking cancellation and rebooking.
- Database record verification.
- Role-based access testing.
- PHP syntax validation.
- Responsive layout testing using Chrome DevTools.

Testing evidence and results are documented in the project technical report.

## 10. Development Methodology

The project follows an iterative development approach.

Git and GitHub support collaborative development through:

- Feature branches.
- Meaningful commits.
- Pull requests.
- Peer reviews.
- Branch merging.
- Version control history.

## 11. Project Limitations

- The application currently runs in a local development environment.
- Online payments are not supported.
- Automated email notifications are not included.
- Further accessibility, performance and security testing is required before production deployment.

## 12. Future Improvements

- Email booking confirmations.
- QR code event tickets.
- Event reminders.
- University single sign-on integration.
- Advanced reporting and analytics.
- Cloud deployment.

## 13. Academic Information

- Project: CampusEvents
- Module: Software Engineering Group Project
- Module Code: CMS22202
- Course: BSc (Hons) Computer Science
- University: Ravensbourne University London
- Academic Year: 2026–2027
- Project Type: Group Project

## 14. Repository

https://github.com/anuragzha24-bot/student-event-platform

Developed for academic and educational purposes.
