-- OPTIONAL sample training activity, so the dashboards and reports have something to show.
-- Import it ONLY on a fresh install, straight after schema.sql and seed.sql:
--   mysql -u root shieldlearn < database/demo_activity.sql
-- It adds assignments, watched videos, quiz attempts with their answers, and progress for
-- the seeded employees, with dates counted back from today. Nothing is added to the audit log.
-- If any of it already exists, the import stops with an error and changes nothing.

USE shieldlearn;
SET sql_mode = CONCAT(@@sql_mode, ',STRICT_ALL_TABLES');
START TRANSACTION;

SET @hafiz = (SELECT user_id FROM `user` WHERE email = 'hafiz@kopicerah.test' AND role = 'employee');
SET @meiling = (SELECT user_id FROM `user` WHERE email = 'meiling@kopicerah.test' AND role = 'employee');
SET @priya = (SELECT user_id FROM `user` WHERE email = 'priya@kopicerah.test' AND role = 'employee');
SET @siti = (SELECT user_id FROM `user` WHERE email = 'siti@majuprint.test' AND role = 'employee');
SET @arjun = (SELECT user_id FROM `user` WHERE email = 'arjun@majuprint.test' AND role = 'employee');
SET @aisyah = (SELECT user_id FROM `user` WHERE email = 'aisyah@majuprint.test' AND role = 'employee');
SET @quiz1 = (SELECT quiz_id FROM quiz WHERE module_id = 1);
SET @quiz2 = (SELECT quiz_id FROM quiz WHERE module_id = 2);
SET @quiz3 = (SELECT quiz_id FROM quiz WHERE module_id = 3);
SET @quiz4 = (SELECT quiz_id FROM quiz WHERE module_id = 4);
SET @quiz5 = (SELECT quiz_id FROM quiz WHERE module_id = 5);

-- A missing employee gives NULL here, which strict mode refuses, so the import stops.
INSERT INTO assignment (tenant_id, module_id, user_id, assigned_date, due_date) VALUES
  ((SELECT tenant_id FROM `user` WHERE user_id = @hafiz), 1, @hafiz, NOW() - INTERVAL 24 DAY - INTERVAL 3 HOUR, CURDATE() + INTERVAL -10 DAY),
  ((SELECT tenant_id FROM `user` WHERE user_id = @meiling), 1, @meiling, NOW() - INTERVAL 24 DAY - INTERVAL 3 HOUR, CURDATE() + INTERVAL -10 DAY),
  ((SELECT tenant_id FROM `user` WHERE user_id = @priya), 1, @priya, NOW() - INTERVAL 24 DAY - INTERVAL 3 HOUR, CURDATE() + INTERVAL -10 DAY),
  ((SELECT tenant_id FROM `user` WHERE user_id = @hafiz), 2, @hafiz, NOW() - INTERVAL 24 DAY - INTERVAL 3 HOUR, CURDATE() + INTERVAL 7 DAY),
  ((SELECT tenant_id FROM `user` WHERE user_id = @meiling), 2, @meiling, NOW() - INTERVAL 24 DAY - INTERVAL 3 HOUR, CURDATE() + INTERVAL 7 DAY),
  ((SELECT tenant_id FROM `user` WHERE user_id = @priya), 2, @priya, NOW() - INTERVAL 24 DAY - INTERVAL 3 HOUR, CURDATE() + INTERVAL 7 DAY),
  ((SELECT tenant_id FROM `user` WHERE user_id = @hafiz), 3, @hafiz, NOW() - INTERVAL 12 DAY - INTERVAL 3 HOUR, NULL),
  ((SELECT tenant_id FROM `user` WHERE user_id = @meiling), 3, @meiling, NOW() - INTERVAL 12 DAY - INTERVAL 3 HOUR, NULL),
  ((SELECT tenant_id FROM `user` WHERE user_id = @priya), 3, @priya, NOW() - INTERVAL 12 DAY - INTERVAL 3 HOUR, NULL),
  ((SELECT tenant_id FROM `user` WHERE user_id = @hafiz), 4, @hafiz, NOW() - INTERVAL 5 DAY - INTERVAL 3 HOUR, CURDATE() + INTERVAL 14 DAY),
  ((SELECT tenant_id FROM `user` WHERE user_id = @siti), 1, @siti, NOW() - INTERVAL 20 DAY - INTERVAL 3 HOUR, NULL),
  ((SELECT tenant_id FROM `user` WHERE user_id = @arjun), 1, @arjun, NOW() - INTERVAL 20 DAY - INTERVAL 3 HOUR, NULL),
  ((SELECT tenant_id FROM `user` WHERE user_id = @aisyah), 1, @aisyah, NOW() - INTERVAL 20 DAY - INTERVAL 3 HOUR, NULL),
  ((SELECT tenant_id FROM `user` WHERE user_id = @siti), 4, @siti, NOW() - INTERVAL 20 DAY - INTERVAL 3 HOUR, CURDATE() + INTERVAL -3 DAY),
  ((SELECT tenant_id FROM `user` WHERE user_id = @arjun), 4, @arjun, NOW() - INTERVAL 20 DAY - INTERVAL 3 HOUR, CURDATE() + INTERVAL -3 DAY),
  ((SELECT tenant_id FROM `user` WHERE user_id = @aisyah), 4, @aisyah, NOW() - INTERVAL 20 DAY - INTERVAL 3 HOUR, CURDATE() + INTERVAL -3 DAY),
  ((SELECT tenant_id FROM `user` WHERE user_id = @siti), 5, @siti, NOW() - INTERVAL 9 DAY - INTERVAL 3 HOUR, CURDATE() + INTERVAL 10 DAY),
  ((SELECT tenant_id FROM `user` WHERE user_id = @arjun), 5, @arjun, NOW() - INTERVAL 9 DAY - INTERVAL 3 HOUR, CURDATE() + INTERVAL 10 DAY);

-- hafiz, module 1: 80% passed
INSERT INTO attempt (quiz_id, user_id, score, status, attempt_date) VALUES (@quiz1, @hafiz, 80, 'passed', NOW() - INTERVAL 20 DAY - INTERVAL 1 HOUR);
SET @attempt = LAST_INSERT_ID();
INSERT INTO attempt_answer (attempt_id, question_id, selected_option, is_correct)
  SELECT @attempt, b.question_id,
         IF(FIND_IN_SET(b.n, '9,11'), IF(b.correct_option = 'A', 'B', 'A'), b.correct_option),
         IF(FIND_IN_SET(b.n, '9,11'), 0, 1)
  FROM (SELECT question_id, correct_option, ROW_NUMBER() OVER (ORDER BY question_id) AS n FROM question WHERE quiz_id = @quiz1) b
  WHERE FIND_IN_SET(b.n, '5,9,14,4,11,13,19,18,2,20') ORDER BY FIND_IN_SET(b.n, '5,9,14,4,11,13,19,18,2,20');
-- meiling, module 1: 30% failed
INSERT INTO attempt (quiz_id, user_id, score, status, attempt_date) VALUES (@quiz1, @meiling, 30, 'failed', NOW() - INTERVAL 19 DAY - INTERVAL 2 HOUR);
SET @attempt = LAST_INSERT_ID();
INSERT INTO attempt_answer (attempt_id, question_id, selected_option, is_correct)
  SELECT @attempt, b.question_id,
         IF(FIND_IN_SET(b.n, '14,5,1,9,2,17,4'), IF(b.correct_option = 'A', 'B', 'A'), b.correct_option),
         IF(FIND_IN_SET(b.n, '14,5,1,9,2,17,4'), 0, 1)
  FROM (SELECT question_id, correct_option, ROW_NUMBER() OVER (ORDER BY question_id) AS n FROM question WHERE quiz_id = @quiz1) b
  WHERE FIND_IN_SET(b.n, '2,5,9,12,1,14,13,4,17,10') ORDER BY FIND_IN_SET(b.n, '2,5,9,12,1,14,13,4,17,10');
-- meiling, module 1: 60% passed
INSERT INTO attempt (quiz_id, user_id, score, status, attempt_date) VALUES (@quiz1, @meiling, 60, 'passed', NOW() - INTERVAL 18 DAY - INTERVAL 3 HOUR);
SET @attempt = LAST_INSERT_ID();
INSERT INTO attempt_answer (attempt_id, question_id, selected_option, is_correct)
  SELECT @attempt, b.question_id,
         IF(FIND_IN_SET(b.n, '5,7,9,12'), IF(b.correct_option = 'A', 'B', 'A'), b.correct_option),
         IF(FIND_IN_SET(b.n, '5,7,9,12'), 0, 1)
  FROM (SELECT question_id, correct_option, ROW_NUMBER() OVER (ORDER BY question_id) AS n FROM question WHERE quiz_id = @quiz1) b
  WHERE FIND_IN_SET(b.n, '17,14,16,5,12,7,1,10,9,15') ORDER BY FIND_IN_SET(b.n, '17,14,16,5,12,7,1,10,9,15');
-- hafiz, module 2: 40% failed
INSERT INTO attempt (quiz_id, user_id, score, status, attempt_date) VALUES (@quiz2, @hafiz, 40, 'failed', NOW() - INTERVAL 15 DAY - INTERVAL 4 HOUR);
SET @attempt = LAST_INSERT_ID();
INSERT INTO attempt_answer (attempt_id, question_id, selected_option, is_correct)
  SELECT @attempt, b.question_id,
         IF(FIND_IN_SET(b.n, '19,5,4,11,17,2'), IF(b.correct_option = 'A', 'B', 'A'), b.correct_option),
         IF(FIND_IN_SET(b.n, '19,5,4,11,17,2'), 0, 1)
  FROM (SELECT question_id, correct_option, ROW_NUMBER() OVER (ORDER BY question_id) AS n FROM question WHERE quiz_id = @quiz2) b
  WHERE FIND_IN_SET(b.n, '17,1,2,12,15,20,19,5,11,4') ORDER BY FIND_IN_SET(b.n, '17,1,2,12,15,20,19,5,11,4');
-- hafiz, module 2: 70% passed
INSERT INTO attempt (quiz_id, user_id, score, status, attempt_date) VALUES (@quiz2, @hafiz, 70, 'passed', NOW() - INTERVAL 14 DAY - INTERVAL 5 HOUR);
SET @attempt = LAST_INSERT_ID();
INSERT INTO attempt_answer (attempt_id, question_id, selected_option, is_correct)
  SELECT @attempt, b.question_id,
         IF(FIND_IN_SET(b.n, '12,17,2'), IF(b.correct_option = 'A', 'B', 'A'), b.correct_option),
         IF(FIND_IN_SET(b.n, '12,17,2'), 0, 1)
  FROM (SELECT question_id, correct_option, ROW_NUMBER() OVER (ORDER BY question_id) AS n FROM question WHERE quiz_id = @quiz2) b
  WHERE FIND_IN_SET(b.n, '16,8,17,12,6,15,11,5,2,19') ORDER BY FIND_IN_SET(b.n, '16,8,17,12,6,15,11,5,2,19');
-- meiling, module 2: 30% failed
INSERT INTO attempt (quiz_id, user_id, score, status, attempt_date) VALUES (@quiz2, @meiling, 30, 'failed', NOW() - INTERVAL 9 DAY - INTERVAL 6 HOUR);
SET @attempt = LAST_INSERT_ID();
INSERT INTO attempt_answer (attempt_id, question_id, selected_option, is_correct)
  SELECT @attempt, b.question_id,
         IF(FIND_IN_SET(b.n, '19,8,17,1,11,2,13'), IF(b.correct_option = 'A', 'B', 'A'), b.correct_option),
         IF(FIND_IN_SET(b.n, '19,8,17,1,11,2,13'), 0, 1)
  FROM (SELECT question_id, correct_option, ROW_NUMBER() OVER (ORDER BY question_id) AS n FROM question WHERE quiz_id = @quiz2) b
  WHERE FIND_IN_SET(b.n, '1,13,11,17,18,2,8,10,15,19') ORDER BY FIND_IN_SET(b.n, '1,13,11,17,18,2,8,10,15,19');
-- priya, module 2: 40% failed
INSERT INTO attempt (quiz_id, user_id, score, status, attempt_date) VALUES (@quiz2, @priya, 40, 'failed', NOW() - INTERVAL 8 DAY - INTERVAL 1 HOUR);
SET @attempt = LAST_INSERT_ID();
INSERT INTO attempt_answer (attempt_id, question_id, selected_option, is_correct)
  SELECT @attempt, b.question_id,
         IF(FIND_IN_SET(b.n, '11,18,9,2,16,17'), IF(b.correct_option = 'A', 'B', 'A'), b.correct_option),
         IF(FIND_IN_SET(b.n, '11,18,9,2,16,17'), 0, 1)
  FROM (SELECT question_id, correct_option, ROW_NUMBER() OVER (ORDER BY question_id) AS n FROM question WHERE quiz_id = @quiz2) b
  WHERE FIND_IN_SET(b.n, '1,16,17,2,9,3,6,11,20,18') ORDER BY FIND_IN_SET(b.n, '1,16,17,2,9,3,6,11,20,18');
-- priya, module 2: 50% passed
INSERT INTO attempt (quiz_id, user_id, score, status, attempt_date) VALUES (@quiz2, @priya, 50, 'passed', NOW() - INTERVAL 6 DAY - INTERVAL 2 HOUR);
SET @attempt = LAST_INSERT_ID();
INSERT INTO attempt_answer (attempt_id, question_id, selected_option, is_correct)
  SELECT @attempt, b.question_id,
         IF(FIND_IN_SET(b.n, '11,9,10,6,17'), IF(b.correct_option = 'A', 'B', 'A'), b.correct_option),
         IF(FIND_IN_SET(b.n, '11,9,10,6,17'), 0, 1)
  FROM (SELECT question_id, correct_option, ROW_NUMBER() OVER (ORDER BY question_id) AS n FROM question WHERE quiz_id = @quiz2) b
  WHERE FIND_IN_SET(b.n, '5,10,17,9,11,19,2,6,12,4') ORDER BY FIND_IN_SET(b.n, '5,10,17,9,11,19,2,6,12,4');
-- hafiz, module 3: 90% passed
INSERT INTO attempt (quiz_id, user_id, score, status, attempt_date) VALUES (@quiz3, @hafiz, 90, 'passed', NOW() - INTERVAL 10 DAY - INTERVAL 3 HOUR);
SET @attempt = LAST_INSERT_ID();
INSERT INTO attempt_answer (attempt_id, question_id, selected_option, is_correct)
  SELECT @attempt, b.question_id,
         IF(FIND_IN_SET(b.n, '16'), IF(b.correct_option = 'A', 'B', 'A'), b.correct_option),
         IF(FIND_IN_SET(b.n, '16'), 0, 1)
  FROM (SELECT question_id, correct_option, ROW_NUMBER() OVER (ORDER BY question_id) AS n FROM question WHERE quiz_id = @quiz3) b
  WHERE FIND_IN_SET(b.n, '3,12,15,14,16,1,4,7,19,6') ORDER BY FIND_IN_SET(b.n, '3,12,15,14,16,1,4,7,19,6');
-- priya, module 3: 80% passed
INSERT INTO attempt (quiz_id, user_id, score, status, attempt_date) VALUES (@quiz3, @priya, 80, 'passed', NOW() - INTERVAL 4 DAY - INTERVAL 4 HOUR);
SET @attempt = LAST_INSERT_ID();
INSERT INTO attempt_answer (attempt_id, question_id, selected_option, is_correct)
  SELECT @attempt, b.question_id,
         IF(FIND_IN_SET(b.n, '10,15'), IF(b.correct_option = 'A', 'B', 'A'), b.correct_option),
         IF(FIND_IN_SET(b.n, '10,15'), 0, 1)
  FROM (SELECT question_id, correct_option, ROW_NUMBER() OVER (ORDER BY question_id) AS n FROM question WHERE quiz_id = @quiz3) b
  WHERE FIND_IN_SET(b.n, '15,17,5,8,6,10,20,7,4,11') ORDER BY FIND_IN_SET(b.n, '15,17,5,8,6,10,20,7,4,11');
-- siti, module 1: 90% passed
INSERT INTO attempt (quiz_id, user_id, score, status, attempt_date) VALUES (@quiz1, @siti, 90, 'passed', NOW() - INTERVAL 17 DAY - INTERVAL 5 HOUR);
SET @attempt = LAST_INSERT_ID();
INSERT INTO attempt_answer (attempt_id, question_id, selected_option, is_correct)
  SELECT @attempt, b.question_id,
         IF(FIND_IN_SET(b.n, '9'), IF(b.correct_option = 'A', 'B', 'A'), b.correct_option),
         IF(FIND_IN_SET(b.n, '9'), 0, 1)
  FROM (SELECT question_id, correct_option, ROW_NUMBER() OVER (ORDER BY question_id) AS n FROM question WHERE quiz_id = @quiz1) b
  WHERE FIND_IN_SET(b.n, '13,10,4,17,9,18,16,2,14,5') ORDER BY FIND_IN_SET(b.n, '13,10,4,17,9,18,16,2,14,5');
-- arjun, module 1: 70% passed
INSERT INTO attempt (quiz_id, user_id, score, status, attempt_date) VALUES (@quiz1, @arjun, 70, 'passed', NOW() - INTERVAL 16 DAY - INTERVAL 6 HOUR);
SET @attempt = LAST_INSERT_ID();
INSERT INTO attempt_answer (attempt_id, question_id, selected_option, is_correct)
  SELECT @attempt, b.question_id,
         IF(FIND_IN_SET(b.n, '9,2,5'), IF(b.correct_option = 'A', 'B', 'A'), b.correct_option),
         IF(FIND_IN_SET(b.n, '9,2,5'), 0, 1)
  FROM (SELECT question_id, correct_option, ROW_NUMBER() OVER (ORDER BY question_id) AS n FROM question WHERE quiz_id = @quiz1) b
  WHERE FIND_IN_SET(b.n, '8,5,9,6,3,2,17,20,14,19') ORDER BY FIND_IN_SET(b.n, '8,5,9,6,3,2,17,20,14,19');
-- aisyah, module 1: 40% failed
INSERT INTO attempt (quiz_id, user_id, score, status, attempt_date) VALUES (@quiz1, @aisyah, 40, 'failed', NOW() - INTERVAL 15 DAY - INTERVAL 1 HOUR);
SET @attempt = LAST_INSERT_ID();
INSERT INTO attempt_answer (attempt_id, question_id, selected_option, is_correct)
  SELECT @attempt, b.question_id,
         IF(FIND_IN_SET(b.n, '5,17,9,14,11,16'), IF(b.correct_option = 'A', 'B', 'A'), b.correct_option),
         IF(FIND_IN_SET(b.n, '5,17,9,14,11,16'), 0, 1)
  FROM (SELECT question_id, correct_option, ROW_NUMBER() OVER (ORDER BY question_id) AS n FROM question WHERE quiz_id = @quiz1) b
  WHERE FIND_IN_SET(b.n, '14,2,16,5,1,11,20,17,4,9') ORDER BY FIND_IN_SET(b.n, '14,2,16,5,1,11,20,17,4,9');
-- aisyah, module 1: 60% passed
INSERT INTO attempt (quiz_id, user_id, score, status, attempt_date) VALUES (@quiz1, @aisyah, 60, 'passed', NOW() - INTERVAL 14 DAY - INTERVAL 2 HOUR);
SET @attempt = LAST_INSERT_ID();
INSERT INTO attempt_answer (attempt_id, question_id, selected_option, is_correct)
  SELECT @attempt, b.question_id,
         IF(FIND_IN_SET(b.n, '8,14,5,12'), IF(b.correct_option = 'A', 'B', 'A'), b.correct_option),
         IF(FIND_IN_SET(b.n, '8,14,5,12'), 0, 1)
  FROM (SELECT question_id, correct_option, ROW_NUMBER() OVER (ORDER BY question_id) AS n FROM question WHERE quiz_id = @quiz1) b
  WHERE FIND_IN_SET(b.n, '14,6,19,11,5,13,8,3,12,9') ORDER BY FIND_IN_SET(b.n, '14,6,19,11,5,13,8,3,12,9');
-- siti, module 4: 40% failed
INSERT INTO attempt (quiz_id, user_id, score, status, attempt_date) VALUES (@quiz4, @siti, 40, 'failed', NOW() - INTERVAL 13 DAY - INTERVAL 3 HOUR);
SET @attempt = LAST_INSERT_ID();
INSERT INTO attempt_answer (attempt_id, question_id, selected_option, is_correct)
  SELECT @attempt, b.question_id,
         IF(FIND_IN_SET(b.n, '19,12,6,3,8,7'), IF(b.correct_option = 'A', 'B', 'A'), b.correct_option),
         IF(FIND_IN_SET(b.n, '19,12,6,3,8,7'), 0, 1)
  FROM (SELECT question_id, correct_option, ROW_NUMBER() OVER (ORDER BY question_id) AS n FROM question WHERE quiz_id = @quiz4) b
  WHERE FIND_IN_SET(b.n, '15,6,4,18,19,12,20,7,3,8') ORDER BY FIND_IN_SET(b.n, '15,6,4,18,19,12,20,7,3,8');
-- siti, module 4: 60% passed
INSERT INTO attempt (quiz_id, user_id, score, status, attempt_date) VALUES (@quiz4, @siti, 60, 'passed', NOW() - INTERVAL 12 DAY - INTERVAL 4 HOUR);
SET @attempt = LAST_INSERT_ID();
INSERT INTO attempt_answer (attempt_id, question_id, selected_option, is_correct)
  SELECT @attempt, b.question_id,
         IF(FIND_IN_SET(b.n, '12,3,8,15'), IF(b.correct_option = 'A', 'B', 'A'), b.correct_option),
         IF(FIND_IN_SET(b.n, '12,3,8,15'), 0, 1)
  FROM (SELECT question_id, correct_option, ROW_NUMBER() OVER (ORDER BY question_id) AS n FROM question WHERE quiz_id = @quiz4) b
  WHERE FIND_IN_SET(b.n, '13,20,16,19,8,14,12,10,3,15') ORDER BY FIND_IN_SET(b.n, '13,20,16,19,8,14,12,10,3,15');
-- arjun, module 4: 30% failed
INSERT INTO attempt (quiz_id, user_id, score, status, attempt_date) VALUES (@quiz4, @arjun, 30, 'failed', NOW() - INTERVAL 11 DAY - INTERVAL 5 HOUR);
SET @attempt = LAST_INSERT_ID();
INSERT INTO attempt_answer (attempt_id, question_id, selected_option, is_correct)
  SELECT @attempt, b.question_id,
         IF(FIND_IN_SET(b.n, '12,1,3,19,8,16,17'), IF(b.correct_option = 'A', 'B', 'A'), b.correct_option),
         IF(FIND_IN_SET(b.n, '12,1,3,19,8,16,17'), 0, 1)
  FROM (SELECT question_id, correct_option, ROW_NUMBER() OVER (ORDER BY question_id) AS n FROM question WHERE quiz_id = @quiz4) b
  WHERE FIND_IN_SET(b.n, '1,19,8,17,9,7,12,6,16,3') ORDER BY FIND_IN_SET(b.n, '1,19,8,17,9,7,12,6,16,3');
-- aisyah, module 4: 40% failed
INSERT INTO attempt (quiz_id, user_id, score, status, attempt_date) VALUES (@quiz4, @aisyah, 40, 'failed', NOW() - INTERVAL 7 DAY - INTERVAL 6 HOUR);
SET @attempt = LAST_INSERT_ID();
INSERT INTO attempt_answer (attempt_id, question_id, selected_option, is_correct)
  SELECT @attempt, b.question_id,
         IF(FIND_IN_SET(b.n, '8,3,19,11,1,4'), IF(b.correct_option = 'A', 'B', 'A'), b.correct_option),
         IF(FIND_IN_SET(b.n, '8,3,19,11,1,4'), 0, 1)
  FROM (SELECT question_id, correct_option, ROW_NUMBER() OVER (ORDER BY question_id) AS n FROM question WHERE quiz_id = @quiz4) b
  WHERE FIND_IN_SET(b.n, '4,1,2,12,8,11,19,3,5,7') ORDER BY FIND_IN_SET(b.n, '4,1,2,12,8,11,19,3,5,7');
-- siti, module 5: 70% passed
INSERT INTO attempt (quiz_id, user_id, score, status, attempt_date) VALUES (@quiz5, @siti, 70, 'passed', NOW() - INTERVAL 3 DAY - INTERVAL 1 HOUR);
SET @attempt = LAST_INSERT_ID();
INSERT INTO attempt_answer (attempt_id, question_id, selected_option, is_correct)
  SELECT @attempt, b.question_id,
         IF(FIND_IN_SET(b.n, '5,13,20'), IF(b.correct_option = 'A', 'B', 'A'), b.correct_option),
         IF(FIND_IN_SET(b.n, '5,13,20'), 0, 1)
  FROM (SELECT question_id, correct_option, ROW_NUMBER() OVER (ORDER BY question_id) AS n FROM question WHERE quiz_id = @quiz5) b
  WHERE FIND_IN_SET(b.n, '3,4,14,13,19,20,15,5,1,10') ORDER BY FIND_IN_SET(b.n, '3,4,14,13,19,20,15,5,1,10');

INSERT INTO progress (user_id, module_id, video_watched, quiz_passed, completed_date) VALUES
  (@hafiz, 1, 1, 1, NOW() - INTERVAL 20 DAY - INTERVAL 1 HOUR),
  (@hafiz, 2, 1, 1, NOW() - INTERVAL 14 DAY - INTERVAL 5 HOUR),
  (@hafiz, 3, 0, 1, NOW() - INTERVAL 10 DAY - INTERVAL 3 HOUR),
  (@meiling, 1, 1, 1, NOW() - INTERVAL 18 DAY - INTERVAL 3 HOUR),
  (@meiling, 2, 1, 0, NULL),
  (@priya, 2, 1, 1, NOW() - INTERVAL 6 DAY - INTERVAL 2 HOUR),
  (@priya, 3, 1, 1, NOW() - INTERVAL 4 DAY - INTERVAL 4 HOUR),
  (@siti, 1, 1, 1, NOW() - INTERVAL 17 DAY - INTERVAL 5 HOUR),
  (@siti, 4, 1, 1, NOW() - INTERVAL 12 DAY - INTERVAL 4 HOUR),
  (@siti, 5, 1, 1, NOW() - INTERVAL 3 DAY - INTERVAL 1 HOUR),
  (@arjun, 1, 1, 1, NOW() - INTERVAL 16 DAY - INTERVAL 6 HOUR),
  (@arjun, 4, 0, 0, NULL),
  (@aisyah, 1, 1, 1, NOW() - INTERVAL 14 DAY - INTERVAL 2 HOUR),
  (@aisyah, 4, 1, 0, NULL);

COMMIT;
