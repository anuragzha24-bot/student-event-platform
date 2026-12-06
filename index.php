<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Student Event Management Platform</title>
    <link rel="stylesheet" href="css/style.css">
</head>
<body>

    <header class="navbar">
        <div class="logo">CampusEvents</div>

        <nav aria-label="Main navigation">
            <a href="index.php">Home</a>
            <a href="events.php">Events</a>
            <a href="#about">About</a>
            <a href="login.php">Login</a>
            <a href="register.php" class="register-btn">Register</a>
        </nav>
    </header>

    <main>
        <section class="hero">
            <h1>Discover. Connect. Experience.</h1>

            <p>Explore university events, meet new people
                and make the most of your student life.</p>

            <a href="#events" class="primary-btn">
                Explore Events
            </a>
        </section>

        <section class="events-section" id="events">
            <h2>Upcoming Events</h2>
            <p>Discover exciting activities on campus.</p>

            <div class="event-grid">

                <article class="event-card">
                    <span class="category">Technology</span>
                    <h3>Coding Workshop</h3>
                    <p>Develop your programming skills.</p>
                </article>

                <article class="event-card">
                    <span class="category">Career</span>
                    <h3>Student Career Fair</h3>
                    <p>Explore career opportunities.</p>
                </article>

                <article class="event-card">
                    <span class="category">Social</span>
                    <h3>Student Networking</h3>
                    <p>Connect with other students.</p>
                </article>

            </div>
        </section>

        <section class="about-section" id="about">
            <h2>About Our Platform</h2>
            <p>CampusEvents helps students discover,
                register for and manage university events
                in one convenient place.</p>
        </section>
    </main>

    <footer>
        <p>&copy; 2026 Student Event Management Platform.</p>
        <p>Designed for students, by students.</p>
    </footer>

</body>
</html>