To run the project on your local machine

1. Download the project files.
2. Download and install XAMPP.
3. Go to the installation folder:
   - Open `htdocs`.
   - Create a folder there (for example `career`).
   - Paste the project files into that folder.
4. Open XAMPP Control Panel:
   - Start Apache and MySQL.
5. In your browser:
   - Go to `http://localhost/phpmyadmin`.
   - Create a database named `career_coach` using the **+** icon on the left.
   - Open **Import**, choose the SQL file in the `sqlfile` folder (`career_coach_schema.sql`), and import it.
   - Open a new tab and go to `http://localhost/career` (use your actual folder name if different).

The app expects the MySQL database name `career_coach` (see `pages/connect.php`). Configure application users and roles in the database or through the registration flow as you implement it.
