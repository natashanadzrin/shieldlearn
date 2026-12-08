-- ShieldLearn test data. Import AFTER schema.sql.
-- Passwords are stored as bcrypt hashes. The plain test passwords are listed
-- in README.txt. Change or remove these accounts before any real use.

USE shieldlearn;
SET NAMES utf8mb4;

INSERT INTO tenant (tenant_id, name, status) VALUES
  (1, 'Kopi Cerah Sdn Bhd', 'active'),
  (2, 'Maju Print Services', 'active');

SET @platform = '$2y$12$/jBvh1Ixfr.zZEIVtKYmB.Axh0lr/SIjaLmPll/rSviFlfiwWv8Y6';
SET @smeadmin = '$2y$12$flsMtXOEHpVcXuVigEov/.cHRmMUpZZsgDOEtbG0sKTZ3dBLZ8l7u';
SET @employee = '$2y$12$WhfoeLa3jezuw3cCL6due.o6YuxH1xbZoXzVXrWUF6Bi/hE2FeUQW';

INSERT INTO `user` (user_id, tenant_id, full_name, email, password_hash, role) VALUES
  (1, NULL, 'ShieldLearn Admin', 'admin@shieldlearn.test', @platform, 'platform_admin'),
  -- Tenant 1: Kopi Cerah Sdn Bhd
  (2, 1, 'Farah Aziz',      'admin@kopicerah.test',  @smeadmin, 'sme_admin'),
  (3, 1, 'Hafiz Rahman',    'hafiz@kopicerah.test',  @employee, 'employee'),
  (4, 1, 'Mei Ling Tan',    'meiling@kopicerah.test',@employee, 'employee'),
  (5, 1, 'Priya Nair',      'priya@kopicerah.test',  @employee, 'employee'),
  -- Tenant 2: Maju Print Services
  (6, 2, 'Daniel Wong',     'admin@majuprint.test',  @smeadmin, 'sme_admin'),
  (7, 2, 'Siti Omar',       'siti@majuprint.test',   @employee, 'employee'),
  (8, 2, 'Arjun Kumar',     'arjun@majuprint.test',  @employee, 'employee'),
  (9, 2, 'Aisyah Ismail',   'aisyah@majuprint.test', @employee, 'employee');

-- Training modules: one per topic, each with a placeholder video and a 5-question quiz.
-- The video files are in database/sample_videos (see README.txt).

INSERT INTO module (module_id, title, topic, description, video_path, duration) VALUES
  (1, 'Spotting phishing messages', 'phishing', 'Learn how to recognise a phishing message and what to do when you receive one.', '7c1f0a94e2b85d36a1907f4ec85b2d13.mp4', 29),
  (2, 'Protecting your work from ransomware', 'ransomware', 'Understand how ransomware gets in, how backups protect you, and what to do in an attack.', 'b3e96d2058fa4c71930de7a6214f8c5b.mp4', 29),
  (3, 'Creating strong passwords', 'password_security', 'Make passwords that are hard to guess, and keep your accounts safe if one is stolen.', '04d8a7c3f16e49b2857ac0e93d61fb28.mp4', 29),
  (4, 'Recognising social engineering', 'social_engineering', 'See how attackers trick people instead of computers, and how to check a request safely.', 'e65b19f7d0384ca2b7f10c8e92a4d653.mp4', 29),
  (5, 'Using email safely', 'email_security', 'Avoid sending data to the wrong person, and handle attachments and payment requests safely.', '2f90c7e81b5d43a6902e6bd7f4183ca9.mp4', 29);

INSERT INTO quiz (quiz_id, module_id, title, pass_mark, question_count) VALUES
  (1, 1, 'Spotting phishing messages quiz', 50, 5),
  (2, 2, 'Protecting your work from ransomware quiz', 50, 5),
  (3, 3, 'Creating strong passwords quiz', 50, 5),
  (4, 4, 'Recognising social engineering quiz', 50, 5),
  (5, 5, 'Using email safely quiz', 50, 5);

INSERT INTO question (quiz_id, question_text, option_a, option_b, option_c, option_d, correct_option) VALUES
  (1, 'What is phishing?',
   'A way to send email faster', 'A fake message that tries to steal information or money', 'A type of antivirus software', 'A method of backing up files', 'B'),
  (1, 'An email says "Your account will be closed in 1 hour. Click here." What should you do first?',
   'Click the link quickly', 'Reply with your password', 'Forward it to all your colleagues', 'Stop and check who really sent it', 'D'),
  (1, 'How can you see where a link really goes before you click it?',
   'Hover over the link', 'Look at the colour of the link', 'Read the subject of the email', 'Check the time it was sent', 'A'),
  (1, 'A message shows your manager''s name, but it came from a free email address you do not know. What should you do?',
   'Trust it, because the name is correct', 'Reply to ask if it is real', 'Treat it as possible phishing and confirm with your manager another way', 'Save the new address in your contacts', 'C'),
  (1, 'A message that shows a company''s real logo is always genuine.',
   'True', 'False', NULL, NULL, 'B'),
  (2, 'What does ransomware do?',
   'Locks your files and demands payment', 'Makes your computer faster', 'Blocks adverts on websites', 'Updates your software', 'A'),
  (2, 'How does ransomware often get onto a computer?',
   'By charging the laptop', 'By opening an unexpected attachment', 'By printing a document', 'By locking the screen', 'B'),
  (2, 'Which backup protects you best against ransomware?',
   'A copy in the same folder', 'A copy elsewhere on the same computer', 'A copy that is kept disconnected from your computer', 'No backup, if you have antivirus', 'C'),
  (2, 'A ransom message appears on your screen. What should you do first?',
   'Pay the ransom', 'Restart and carry on working', 'Delete your files', 'Disconnect from the network and report it', 'D'),
  (2, 'Installing software updates helps to prevent ransomware.',
   'True', 'False', NULL, NULL, 'A'),
  (3, 'Which of these is the strongest password?',
   'password123', 'Malaysia2026', 'qwerty99', 'river-lantern-42-mango-cloud', 'D'),
  (3, 'Why should each account have a different password?',
   'It is easier to remember', 'If one is stolen, the others stay safe', 'It makes logging in faster', 'It saves storage space', 'B'),
  (3, 'What does two-step login add?',
   'A second check, such as a code on your phone', 'A second username', 'A longer password', 'A faster way to log in', 'A'),
  (3, 'Someone who says they are from IT support calls and asks for your password. What should you do?',
   'Give it to them', 'Give them half of it', 'Refuse and report the call', 'Send it by email instead', 'C'),
  (3, 'It is safe to share your password with a colleague you trust.',
   'True', 'False', NULL, NULL, 'B'),
  (4, 'What does social engineering take advantage of?',
   'Slow computers', 'Weak Wi-Fi signals', 'People''s trust', 'Old printers', 'C'),
  (4, 'A caller says they are from your bank and asks for your one-time code. What should you do?',
   'Read out the code', 'Hang up and call the bank on its official number', 'Ask them to call back, then give the code', 'Send the code by text message', 'B'),
  (4, 'A stranger carrying a parcel asks you to hold the office door open. What is the best response?',
   'Politely ask them to sign in at reception', 'Hold the door for them', 'Lend them your access card', 'Pretend not to see them', 'A'),
  (4, 'Your "boss" messages you to buy gift cards urgently. What should you do?',
   'Buy them quickly', 'Ask a colleague to buy them', 'Reply with your card number', 'Call your boss on a number you already know', 'D'),
  (4, 'You find a USB drive in the car park. What should you do?',
   'Plug it in to find the owner', 'Hand it to IT without plugging it in', 'Take it home and use it', 'Lend it to a colleague', 'B'),
  (5, 'What should you check before you email customer information?',
   'That the font is easy to read', 'That the recipient''s address is correct', 'That it is before lunchtime', 'That your signature has a logo', 'B'),
  (5, 'A supplier you know sends an invoice you were not expecting. What should you do?',
   'Open the attachment', 'Forward it to a colleague to open', 'Phone the supplier to confirm it', 'Reply to the email to ask if it is safe', 'C'),
  (5, 'A supplier emails you new bank details. What should you do before paying?',
   'Call the supplier on a number you already have', 'Pay into the new account', 'Reply to the email to confirm', 'Pay half into each account', 'A'),
  (5, 'Which of these should you never send in an ordinary email?',
   'A meeting time', 'A public brochure', 'Your office opening hours', 'A password', 'D'),
  (5, 'An email from a colleague''s real address is always safe to trust.',
   'True', 'False', NULL, NULL, 'B');
