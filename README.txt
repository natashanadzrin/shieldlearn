SHIELDLEARN
Multi-Tenant Cybersecurity Awareness Training Platform for SMEs

SETUP (XAMPP)
1. Put this folder at C:\xampp\htdocs\shieldlearn
2. Start Apache and MySQL in the XAMPP Control Panel.
3. In phpMyAdmin, use the Import tab to import database/schema.sql, then
   database/seed.sql.
   Importing schema.sql again deletes all ShieldLearn data and starts fresh.
4. Copy the files in database/sample_videos into storage/videos.
5. Copy config.sample.php to config.php and set your database details.
6. Open http://localhost/shieldlearn

TEST LOGINS
Role                    Email                     Password
Platform Administrator  admin@shieldlearn.test    Platform#2026

SME 1: Kopi Cerah Sdn Bhd
SME Administrator       admin@kopicerah.test      SmeAdmin#2026
SME Employee            hafiz@kopicerah.test      Employee#2026
SME Employee            meiling@kopicerah.test    Employee#2026
SME Employee            priya@kopicerah.test      Employee#2026

SME 2: Maju Print Services
SME Administrator       admin@majuprint.test      SmeAdmin#2026
SME Employee            siti@majuprint.test       Employee#2026
SME Employee            arjun@majuprint.test      Employee#2026
SME Employee            aisyah@majuprint.test     Employee#2026

To unlock a locked account early, run this in phpMyAdmin:
  UPDATE `user` SET failed_attempts = 0, locked_until = NULL
  WHERE email = 'hafiz@kopicerah.test';

TRAINING VIDEOS
The five modules start with short placeholder videos. To use your own, log in as
the Platform Administrator, open Training modules, choose a module, then Edit
module and Replace video. MP4 or WebM, up to 100 MB.

FOLDERS
includes/   Shared code: login, sessions, CSRF, audit log, layout
platform/   Platform Administrator pages
admin/      SME Administrator pages
employee/   SME Employee pages
assets/     CSS, JavaScript, font and images
database/   schema.sql, seed.sql and the placeholder videos
storage/    Videos, logs and sessions (blocked from the browser)

Error messages are written to storage/logs/app.log.
