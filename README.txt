SHIELDLEARN
Multi-Tenant Cybersecurity Awareness Training Platform for SMEs

SETUP (XAMPP)
1. Put this folder at C:\xampp\htdocs\shieldlearn
2. Start Apache and MySQL in the XAMPP Control Panel.
3. In phpMyAdmin, use the Import tab to import database/schema.sql, then
   database/seed.sql.
   Importing schema.sql again deletes all ShieldLearn data and starts fresh.
   Optional: also import database/demo_activity.sql to fill the dashboards and
   reports with sample training activity. Only do this on a fresh install. If
   any of its data is already there, it stops and changes nothing.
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

QUIZZES
Each topic has a bank of 20 questions. Every attempt draws 10 of them at random
and shuffles the answer order (True/False questions keep their order). Reloading
the quiz page keeps the same questions, and each retry gets a new draw. Once an
employee passes, the quiz closes. Watching the video is optional, but it is
recorded when the employee watches it to the end. The Platform Administrator
sets how many questions each attempt draws on the Edit module page. Once a
question appears in an employee's result, it cannot be edited or deleted.

DASHBOARDS AND REPORTS
After logging in, each administrator lands on their dashboard.
- Platform Administrator: Dashboard shows the number of SMEs, users and modules,
  overall completion, and usage per SME and per module. It shows totals only,
  never employee names or individual scores.
- SME Administrator: Dashboard shows stat cards, each employee's progress and
  the average score per topic. Reports shows topics needing more training,
  participation per module and the questions answered wrong most often, and
  can be printed. Opening an employee shows their modules and quiz attempts.
- SME Employee: My progress shows their own modules, scores and quiz history.
How the figures are counted:
- Only active employee accounts count.
- A module is completed when its quiz is passed.
- A module is overdue when its due date has passed and the quiz is not passed.
- The average score includes every quiz attempt, retakes too.

ACCOUNTS AND THE AUDIT LOG
- Everyone can change their own password with "Change password" at the bottom
  of the menu. It asks for the current password. Other devices are logged out
  afterwards.
- 5 wrong passwords lock an account for 15 minutes, at login or on the Change
  password page. The SME Administrator can unlock an employee early on the
  employee's page, or reset their password.
- 30 failed logins from one IP address within 15 minutes block logins from that
  address for 15 minutes. On XAMPP every test comes from the same address, so
  if you hit this, wait 15 minutes or run in phpMyAdmin:
    DELETE FROM audit_log WHERE action IN ('login_failed', 'login_blocked', 'login_throttled')
      AND created_at > NOW() - INTERVAL 15 MINUTE;
- Common passwords such as Password123 are refused.
- Audit log: the SME Administrator sees their own organisation's log. The
  Platform Administrator sees everything and can filter by SME. Both can search
  and filter by action and date.

FOLDERS
includes/   Shared code: login, sessions, CSRF, audit log, layout
platform/   Platform Administrator pages
admin/      SME Administrator pages
employee/   SME Employee pages
assets/     CSS, JavaScript, font and images
database/   schema.sql, seed.sql, demo_activity.sql and the placeholder videos
docs/       security-notes.txt: where each security requirement is built
storage/    Videos, logs and sessions
(includes/, database/, docs/ and storage/ are all blocked from the browser.)

Error messages are written to storage/logs/app.log.
