-- ============================================================
--  StudySpace — MySQL database
--  Import this file in phpMyAdmin (Import tab) or run:
--      mysql -u root < database.sql
--
--  This script creates the studyspace_db database and its tables.
--  NOTE: It drops existing StudySpace tables for a clean install.
-- ============================================================

CREATE DATABASE IF NOT EXISTS `studyspace_db`
    CHARACTER SET utf8mb4
    COLLATE utf8mb4_unicode_ci;

USE `studyspace_db`;

SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

DROP TABLE IF EXISTS `notifications`;
DROP TABLE IF EXISTS `study_sessions`;
DROP TABLE IF EXISTS `tasks`;
DROP TABLE IF EXISTS `calendar_events`;
DROP TABLE IF EXISTS `notes`;
DROP TABLE IF EXISTS `note_categories`;
DROP TABLE IF EXISTS `user_settings`;
DROP TABLE IF EXISTS `users`;
DROP TABLE IF EXISTS `study_methods`;
DROP TABLE IF EXISTS `quotes`;

SET FOREIGN_KEY_CHECKS = 1;

-- ------------------------------------------------------------
-- users
-- ------------------------------------------------------------
CREATE TABLE `users` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `full_name` VARCHAR(120) NOT NULL,
    `username` VARCHAR(40) NOT NULL,
    `email` VARCHAR(190) NOT NULL,
    `password_hash` VARCHAR(255) NOT NULL,
    `avatar` VARCHAR(255) DEFAULT NULL,
    `bio` TEXT DEFAULT NULL,
    `remember_token` VARCHAR(64) DEFAULT NULL,
    `remember_expires` DATETIME DEFAULT NULL,
    `last_login_at` DATETIME DEFAULT NULL,
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_users_username` (`username`),
    UNIQUE KEY `uq_users_email` (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- note_categories
-- ------------------------------------------------------------
CREATE TABLE `note_categories` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `user_id` INT UNSIGNED NOT NULL,
    `name` VARCHAR(80) NOT NULL,
    `color` CHAR(7) NOT NULL DEFAULT '#8B7EC8',
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_categories_user_name` (`user_id`, `name`),
    CONSTRAINT `fk_categories_user` FOREIGN KEY (`user_id`)
        REFERENCES `users` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- notes
-- ------------------------------------------------------------
CREATE TABLE `notes` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `user_id` INT UNSIGNED NOT NULL,
    `category_id` INT UNSIGNED DEFAULT NULL,
    `title` VARCHAR(190) NOT NULL,
    `content` MEDIUMTEXT DEFAULT NULL,
    `tags` VARCHAR(255) DEFAULT NULL,
    `is_pinned` TINYINT(1) NOT NULL DEFAULT 0,
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `idx_notes_user_updated` (`user_id`, `is_pinned`, `updated_at`),
    KEY `idx_notes_category` (`category_id`),
    CONSTRAINT `fk_notes_user` FOREIGN KEY (`user_id`)
        REFERENCES `users` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT `fk_notes_category` FOREIGN KEY (`category_id`)
        REFERENCES `note_categories` (`id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- tasks
-- ------------------------------------------------------------
CREATE TABLE `tasks` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `user_id` INT UNSIGNED NOT NULL,
    `title` VARCHAR(190) NOT NULL,
    `description` TEXT DEFAULT NULL,
    `category` VARCHAR(60) NOT NULL DEFAULT 'General',
    `priority` ENUM('Low', 'Medium', 'High') NOT NULL DEFAULT 'Medium',
    `status` ENUM('Pending', 'In Progress', 'Completed') NOT NULL DEFAULT 'Pending',
    `due_date` DATE DEFAULT NULL,
    `completed_at` DATETIME DEFAULT NULL,
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `idx_tasks_user_status` (`user_id`, `status`),
    KEY `idx_tasks_user_due` (`user_id`, `due_date`),
    CONSTRAINT `fk_tasks_user` FOREIGN KEY (`user_id`)
        REFERENCES `users` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- calendar_events
-- ------------------------------------------------------------
CREATE TABLE `calendar_events` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `user_id` INT UNSIGNED NOT NULL,
    `title` VARCHAR(190) NOT NULL,
    `description` TEXT DEFAULT NULL,
    `event_date` DATE NOT NULL,
    `start_time` TIME DEFAULT NULL,
    `end_time` TIME DEFAULT NULL,
    `category` VARCHAR(50) NOT NULL DEFAULT 'Personal',
    `color` CHAR(7) NOT NULL DEFAULT '#8B7EC8',
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `idx_events_user_date` (`user_id`, `event_date`),
    CONSTRAINT `fk_events_user` FOREIGN KEY (`user_id`)
        REFERENCES `users` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- study_methods
-- ------------------------------------------------------------
CREATE TABLE `study_methods` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `name` VARCHAR(100) NOT NULL,
    `slug` VARCHAR(100) NOT NULL,
    `category` VARCHAR(50) NOT NULL,
    `difficulty` VARCHAR(30) NOT NULL,
    `icon` VARCHAR(60) NOT NULL DEFAULT 'bi-lightbulb',
    `accent` CHAR(7) NOT NULL DEFAULT '#8B7EC8',
    `summary` TEXT NOT NULL,
    `overview` TEXT NOT NULL,
    `how_it_works` TEXT NOT NULL,
    `steps` TEXT NOT NULL,
    `features` TEXT NOT NULL,
    `benefits` TEXT NOT NULL,
    `best_for` TEXT NOT NULL,
    `example` TEXT NOT NULL,
    `tips` TEXT NOT NULL,
    `focus_minutes` SMALLINT UNSIGNED NOT NULL DEFAULT 25,
    `break_minutes` SMALLINT UNSIGNED NOT NULL DEFAULT 5,
    `sort_order` SMALLINT UNSIGNED NOT NULL DEFAULT 0,
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_methods_slug` (`slug`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- study_sessions
-- ------------------------------------------------------------
CREATE TABLE `study_sessions` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `user_id` INT UNSIGNED NOT NULL,
    `method_id` INT UNSIGNED DEFAULT NULL,
    `method_name` VARCHAR(100) NOT NULL DEFAULT 'Free study',
    `duration_minutes` SMALLINT UNSIGNED NOT NULL DEFAULT 0,
    `break_minutes` SMALLINT UNSIGNED NOT NULL DEFAULT 0,
    `started_at` DATETIME NOT NULL,
    `ended_at` DATETIME NOT NULL,
    `notes` VARCHAR(255) DEFAULT NULL,
    `status` ENUM('completed', 'partial') NOT NULL DEFAULT 'completed',
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `idx_sessions_user_ended` (`user_id`, `ended_at`),
    KEY `idx_sessions_method` (`method_id`),
    CONSTRAINT `fk_sessions_user` FOREIGN KEY (`user_id`)
        REFERENCES `users` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT `fk_sessions_method` FOREIGN KEY (`method_id`)
        REFERENCES `study_methods` (`id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- quotes
-- ------------------------------------------------------------
CREATE TABLE `quotes` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `quote` TEXT NOT NULL,
    `author` VARCHAR(120) NOT NULL DEFAULT 'Unknown',
    `audience` VARCHAR(50) NOT NULL DEFAULT 'College',
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `idx_quotes_audience` (`audience`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- user_settings
-- ------------------------------------------------------------
CREATE TABLE `user_settings` (
    `user_id` INT UNSIGNED NOT NULL,
    `daily_goal_hours` DECIMAL(4,1) NOT NULL DEFAULT 2.0,
    `focus_minutes` SMALLINT UNSIGNED NOT NULL DEFAULT 25,
    `short_break` SMALLINT UNSIGNED NOT NULL DEFAULT 5,
    `long_break` SMALLINT UNSIGNED NOT NULL DEFAULT 15,
    `theme` ENUM('light', 'dark') NOT NULL DEFAULT 'light',
    `notify_exams` TINYINT(1) NOT NULL DEFAULT 1,
    `notify_tasks` TINYINT(1) NOT NULL DEFAULT 1,
    `notify_sessions` TINYINT(1) NOT NULL DEFAULT 1,
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`user_id`),
    CONSTRAINT `fk_settings_user` FOREIGN KEY (`user_id`)
        REFERENCES `users` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- notifications
-- ------------------------------------------------------------
CREATE TABLE `notifications` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `user_id` INT UNSIGNED NOT NULL,
    `title` VARCHAR(150) NOT NULL,
    `message` VARCHAR(255) NOT NULL,
    `type` VARCHAR(30) NOT NULL DEFAULT 'general',
    `link` VARCHAR(255) DEFAULT NULL,
    `dedupe_key` VARCHAR(150) NOT NULL,
    `is_read` TINYINT(1) NOT NULL DEFAULT 0,
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_notifications_dedupe` (`user_id`, `dedupe_key`),
    KEY `idx_notifications_user` (`user_id`, `is_read`, `created_at`),
    CONSTRAINT `fk_notifications_user` FOREIGN KEY (`user_id`)
        REFERENCES `users` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
--  SEED: study methods
-- ============================================================

INSERT INTO `study_methods`
(`id`, `name`, `slug`, `category`, `difficulty`, `icon`, `accent`, `summary`, `overview`, `how_it_works`, `steps`, `features`, `benefits`, `best_for`, `example`, `tips`, `focus_minutes`, `break_minutes`, `sort_order`) VALUES
(1, 'Pomodoro Technique', 'pomodoro-technique', 'Focus', 'Beginner', 'bi-stopwatch', '#8B7EC8',
 'Work in short, focused sprints with refreshing breaks in between.',
 'The Pomodoro Technique breaks study time into manageable intervals called pomodoros. A classic pomodoro is 25 minutes of distraction-free work followed by a 5-minute break. After four rounds, you take a longer 15 to 30 minute break. The rhythm protects you from burnout and makes big subjects feel less intimidating.',
 'You choose one task, set a timer, and focus only on that task until the timer ends. When it rings, you stop, stretch, hydrate, and reset. Each completed interval is one pomodoro. The method works because a short deadline creates gentle urgency, while the scheduled break gives your attention a chance to recover.',
 'Pick one clear task and close unrelated tabs.\nSet the timer for 25 minutes and start.\nStudy only that task until the timer rings.\nTake a 5-minute break away from the screen.\nAfter four pomodoros, take a longer 15 to 30-minute break.\nRecord what you completed before starting the next round.',
 'Distraction-free focus sprints\nBuilt-in rest periods\nCustomizable focus and break lengths\nProgress tracking by completed sessions',
 'Reduces procrastination and overwhelm\nTrains sustained attention\nPrevents mental fatigue\nMakes progress visible and measurable',
 'Long reading assignments\nProblem sets and practice questions\nReviewing lecture notes\nDays when motivation is low',
 'You have 30 accounting problems to answer. Instead of planning to study for four vague hours, you complete four pomodoros: 25 minutes for the first 10 problems, a break, 25 minutes for the next 10, and so on. The task becomes twelve small finishes instead of one giant mountain.',
 'Put your phone in another room, not just face down.\nWrite one intention before each pomodoro.\nKeep a tally of completed rounds, not just hours.\nIf a distraction appears, write it on a note and return to work.',
 25, 5, 1),

(2, 'Active Recall', 'active-recall', 'Memory', 'Beginner', 'bi-brains', '#7EA2C9',
 'Test yourself from memory instead of passively rereading notes.',
 'Active recall is the practice of retrieving information from your brain without looking at the answer first. Instead of highlighting a page and assuming you know it, you close the book and try to explain, write, or answer questions about the material. Retrieval strengthens memory far more than recognition does.',
 'The core loop is simple: study a small amount of material, look away, and produce the answer. Then check your notes and correct the gaps. Each attempt to remember builds a stronger pathway to that information. Mistakes are useful because they show exactly what needs another pass.',
 'Study a focused section of material once.\nClose the book or hide your notes.\nWrite or say everything you remember.\nCheck the source and mark missing or incorrect points.\nRepeat the retrieval after a short gap.\nMix the questions again the next day.',
 'Works with only paper and pen\nExposes real knowledge gaps\nCan be combined with any subject\nImproves long-term retention',
 'Builds stronger memory than rereading\nReveals what you do not actually know\nSaves time during review week\nIncreases confidence in exams',
 'Definitions and terminology\nProcesses and formulas\nEssay outlines and arguments\nAny subject with explanations to remember',
 'After reading about the stages of memory, close the book and write the stages from scratch. Then reopen the book, circle what you missed, and try again. The second attempt is more valuable than another silent reread.',
 'Ask questions before you read the answer.\nKeep answers short and checkable.\nReview mistakes the same day.\nExplain answers aloud if writing feels slow.',
 25, 5, 2),

(3, 'Spaced Repetition', 'spaced-repetition', 'Memory', 'Intermediate', 'bi-arrow-repeat', '#7FA88F',
 'Review material at increasing intervals to lock it into long-term memory.',
 'Spaced repetition schedules reviews just before you are likely to forget. Instead of cramming everything once, you revisit the same material after one day, three days, one week, and so on. The growing gaps make each review more efficient and dramatically slow down forgetting.',
 'Each topic has a review date based on how well you remembered it. When a recall attempt is easy, push the next review further away. When it is difficult, bring the next review closer. Flashcards, calendars, or a simple spreadsheet can all manage the schedule.',
 'Break the subject into small facts or concepts.\nCreate a card or question for each one.\nReview the set on day one.\nMark each item easy, medium, or hard.\nSchedule easy items later and hard items sooner.\nKeep the daily review short and consistent.',
 'Efficient long-term retention\nScales from a few cards to a full board exam\nWorks with flashcards or a calendar\nNaturally focuses time on weak areas',
 'Fights the forgetting curve\nReduces total review hours\nBuilds durable exam knowledge\nMakes revision more measurable',
 'Board examinations\nVocabulary and formulas\nFlashcard-heavy subjects\nLong-term subject mastery',
 'You learn 40 accounting terms. Day one you review all 40. Day three you review only the terms that felt shaky, plus a few easy ones. Day seven you review the remaining difficult terms. By exam week, the set feels familiar instead of brand new.',
 'Keep cards small, one idea per card.\nAnswer before flipping the card.\nDo not add new cards faster than you can review.\nTrust the schedule even when the material feels easy.',
 20, 5, 3),

(4, 'Feynman Technique', 'feynman-technique', 'Understanding', 'Intermediate', 'bi-chat-square-quote', '#E8B08A',
 'Explain a concept in plain language to expose gaps in understanding.',
 'The Feynman Technique asks you to teach a topic to an imaginary beginner. If you cannot explain it simply, you do not understand it well enough yet. The method turns confusing material into clear language, which makes it easier to remember and apply.',
 'You choose a concept, write it at the top of a blank page, and explain it without jargon. Whenever you get stuck, you return to the source, then rewrite that part more simply. A helpful final step is to create an analogy or read the explanation aloud.',
 'Choose one concept and write its name at the top of a page.\nExplain it in simple words as if teaching a friend.\nMark every point where you hesitate or use jargon.\nReturn to the source for those gaps.\nRewrite the explanation in shorter, clearer language.\nSay it aloud once without looking.',
 'Forces real understanding\nHighlights hidden knowledge gaps\nUses simple tools\nWorks well in study groups',
 'Improves explanation and essay answers\nMakes complex ideas memorable\nBuilds confidence for oral exams\nEncourages deeper reading',
 'Theory-heavy courses\nEssay and discussion exams\nConcepts with confusing vocabulary\nGroup study explanations',
 'For operant conditioning, write: a behavior becomes more likely when it is followed by a reward. Then test the explanation: does this cover punishment too? Return to the textbook, refine the statement, and add one everyday example.',
 'Avoid copying textbook wording.\nUse an analogy from daily life.\nIf you cannot explain it in two minutes, simplify again.\nTry teaching it to a classmate.',
 25, 5, 4),

(5, 'Mind Mapping', 'mind-mapping', 'Understanding', 'Beginner', 'bi-diagram-3', '#C9A24D',
 'Connect ideas visually around one central topic.',
 'A mind map places the main topic in the center and grows related ideas outward as branches. Colors, short labels, and simple drawings make relationships visible. It is especially useful for seeing how a large chapter fits together before memorizing details.',
 'Start with a central concept and add main branches for major themes. From each branch, add smaller details, examples, and connections. Keep words short. The map becomes a visual summary you can redraw from memory as a self-test.',
 'Write the central topic in the middle of a landscape page.\nAdd three to seven main branches for big ideas.\nAttach key facts, examples, and formulas to each branch.\nUse one color per branch to separate themes.\nDraw arrows for relationships between branches.\nRecreate the map from memory after studying.',
 'Visual overview of a whole chapter\nShows connections between ideas\nEncourages concise notes\nEasy to review before an exam',
 'Improves big-picture understanding\nSupports visual learners\nMakes revision faster\nHighlights missing connections',
 'Chapter overviews\nEssay planning\nComparing theories or systems\nGroup brainstorming',
 'For a chapter on memory, the center is Memory. Branches include encoding, storage, retrieval, forgetting, and research studies. Each branch holds five or six short keywords. Redrawing the map from a blank page reveals which branch you forgot.',
 'Use words, not full sentences.\nLimit each branch to one color.\nRedraw from memory rather than rereading the map.\nKeep the layout spacious enough to scan.',
 30, 5, 5),

(6, 'SQ3R Method', 'sq3r-method', 'Reading', 'Intermediate', 'bi-book', '#7EA2C9',
 'A five-step reading routine for textbooks: Survey, Question, Read, Recite, Review.',
 'SQ3R turns passive textbook reading into an active process. You preview the chapter, turn headings into questions, read to answer them, recite the answers, and review the whole section. Each step keeps your attention anchored to a purpose.',
 'The five steps are sequential. Survey gives your brain a map. Questions create curiosity. Reading becomes targeted instead of endless. Reciting checks comprehension immediately. Reviewing later moves the material toward long-term memory.',
 'Survey the chapter: headings, summaries, figures, and bold terms.\nTurn each heading into a question.\nRead one section to answer your question.\nRecite the answer aloud or in writing without looking.\nReview all answers at the end of the chapter.\nReturn to your questions the following day.',
 'Structured reading routine\nImmediate comprehension checks\nWorks with standard textbooks\nReduces passive highlighting',
 'Improves textbook focus\nBuilds exam-style questions\nIncreases retention of readings\nMakes long chapters less intimidating',
 'Dense textbook chapters\nCourses with assigned readings\nBoard exam review books\nSelf-study learners',
 'A heading says Causes of the Great Depression. Turn it into: What caused the Great Depression? Read only that section, close the book, and list four causes. Then check the text and continue with the next heading.',
 'Do not read a whole chapter before checking understanding.\nWrite questions in the margin.\nKeep survey time short, around three minutes.\nReview the questions, not the entire chapter, the next day.',
 30, 5, 6),

(7, 'Cornell Note-Taking', 'cornell-note-taking', 'Notes', 'Beginner', 'bi-journal-richtext', '#D49AA8',
 'Divide your page into cues, notes, and a summary for faster review.',
 'The Cornell layout splits a page into three areas: a narrow cue column, a wide notes column, and a summary strip at the bottom. During class you write notes in the main area. Afterwards you add questions or keywords in the cue column and summarize the page in your own words.',
 'The structure turns notes into a study tool. Cover the notes column, look only at the cues, and recall the details. The summary forces you to compress the page into its most important idea. This makes review active rather than passive.',
 'Draw a cue column on the left and a summary strip at the bottom.\nTake notes in the large right column during class.\nAdd questions or keywords in the cue column afterwards.\nWrite a two or three sentence summary at the bottom.\nCover the notes and answer the cues from memory.\nReview the cues before the next class.',
 'Simple paper or digital layout\nBuilt-in self-testing cues\nEncourages summaries\nEasy to scan during review',
 'Makes notes more useful after class\nImproves recall of lecture details\nSaves review time\nBuilds a habit of summarizing',
 'Lecture-heavy courses\nHistory and social science notes\nReviewing recorded classes\nBoard exam reviewers',
 'In the notes column you record the stages of sleep. Later, the cue column says stages and key features. Based on those cues, you recall the stages aloud. The summary reads: Sleep cycles through N1, N2, N3, and REM, each with distinct brain activity.',
 'Leave space between ideas so you can add questions.\nWrite cues after class, not during it.\nKeep summaries to three sentences.\nUse one page per major lecture topic.',
 25, 5, 7),

(8, 'Blurting Method', 'blurting-method', 'Memory', 'Beginner', 'bi-lightning-charge', '#C9A24D',
 'Write everything you remember on a blank page, then check and fill the gaps.',
 'Blurting is a fast, low-prep retrieval method. You study a section, close the book, and write down everything you can remember in a messy brain dump. Then you compare your page with the source, highlight omissions, and repeat until the gaps close.',
 'The value comes from the comparison step. The blank page reveals exactly what your memory produced without cues. The source check shows what is missing. Repeating the process a few times creates a sharper, more complete mental model.',
 'Read and understand one focused section.\nClose the book and set a blank page in front of you.\nWrite everything you remember for three to five minutes.\nOpen the book and highlight missing or wrong details.\nAdd the missing points in a different color.\nRepeat the blurting later without looking.',
 'Requires only paper and pen\nFast way to find gaps\nWorks for almost any subject\nEncourages active retrieval',
 'Quickly exposes weak areas\nBuilds exam recall under pressure\nMakes revision focused\nReduces rereading time',
 'Last-minute review\nMemorizing lists and processes\nChecking lecture comprehension\nExam recall practice',
 'After reading about cell division, close the book and write every stage you can remember. Reopen the chapter and circle what you missed: checkpoints, chromosome behavior, and timing. Then try again on a fresh page.',
 'Set a timer so you do not stop too early.\nDo not worry about neatness during the dump.\nUse a different color for corrections.\nRedo only the sections that had large gaps.',
 15, 5, 8),

(9, 'Leitner System', 'leitner-system', 'Review', 'Intermediate', 'bi-inboxes', '#7FA88F',
 'Sort flashcards into boxes and review them at different frequencies.',
 'The Leitner System is a practical spaced-repetition method using physical or digital boxes. Cards you answer correctly move to a higher box with a longer review interval. Cards you miss return to the first box. Difficult material naturally gets seen more often.',
 'Each box represents a review frequency. Box one might be reviewed daily, box two every two days, box three weekly, and so on. Every review session includes the lower boxes and only some higher boxes. Moving cards forward is a visible sign of progress.',
 'Create a deck of small question-and-answer cards.\nStart every card in box one.\nReview box one daily.\nMove correct cards one box higher.\nSend incorrect cards back to box one.\nAdd higher boxes to your review schedule as they fill.',
 'Simple physical or digital system\nAutomatic focus on weak cards\nVisible progress\nScales to large decks',
 'Prevents wasting time on mastered cards\nBuilds frequent contact with difficult items\nMakes review decisions quick\nSupports long-term exam preparation',
 'Vocabulary and definitions\nBoard exam question banks\nFormula recall\nTerminology-heavy subjects',
 'Your first box has 30 business law terms. Each morning you review it. Terms you know move to box two; terms you miss stay. On Friday you review boxes one and two. By exam week, only the hardest five cards still sit in box one.',
 'Keep each card to one question.\nSay the answer before turning the card.\nDo not skip lower boxes entirely.\nRewrite confusing cards in your own words.',
 20, 5, 9),

(10, 'Interleaving', 'interleaving', 'Practice', 'Advanced', 'bi-shuffle', '#8B7EC8',
 'Mix related problem types in one practice session instead of blocking one type.',
 'Interleaving means alternating between related topics or problem types during practice. Instead of doing twenty identical problems, you switch between several types. This feels harder, but it trains you to choose the right strategy when the problem is not labeled.',
 'Blocked practice creates a rhythm that makes problems feel easy. Interleaving disrupts that rhythm, forcing your brain to identify which approach is needed. The result is slower practice with stronger transfer to exams, where questions arrive in unpredictable order.',
 'Choose two or three related topics.\nCreate a shuffled set of problems from all topics.\nAttempt each problem without a topic label.\nAfter each one, note which strategy you used.\nReview mistakes and compare the strategies.\nRepeat the mixed set after a day or two.',
 'Mixes related skills\nBuilds strategy selection\nWorks well with practice tests\nExposes false confidence from blocked drills',
 'Improves transfer to exam questions\nBuilds flexible problem solving\nReduces reliance on pattern matching\nStrengthens discrimination between concepts',
 'Mathematics and statistics\nAccounting problem types\nGrammar and language exercises\nScience calculations',
 'Instead of ten integration problems in a row, mix five integration, five differentiation, and five word problems. You must first decide what kind of problem it is. That decision is exactly what exams demand.',
 'Mix only related topics at first.\nExpect it to feel harder; that is part of the benefit.\nReview the strategy choice, not just the final answer.\nUse interleaving after you learn each topic separately.',
 35, 5, 10),

(11, 'Practice Testing', 'practice-testing', 'Practice', 'Beginner', 'bi-pencil-square', '#7EA2C9',
 'Use mock tests and practice questions to study under realistic conditions.',
 'Practice testing is more than a final check. It is a study method. Answering exam-style questions strengthens memory, improves time management, and reveals which topics need attention. The closer the practice is to the real exam format, the more useful it becomes.',
 'You gather questions, set a realistic time limit, and complete the test without notes. Afterwards you score it and review every mistake, not just the total. The mistake review is where most of the learning happens.',
 'Collect questions from past exams, textbooks, or your notes.\nSet a quiet space and a realistic timer.\nComplete the test without looking at notes.\nScore it honestly.\nReview every mistake and classify the cause.\nSchedule another test for the weak topics.',
 'Realistic exam simulation\nImmediate feedback\nTime-management practice\nWorks for any subject',
 'Reduces exam anxiety\nBuilds stamina and timing\nExposes weak topics early\nConverts study into measurable progress',
 'Board examination preparation\nMidterms and finals\nMultiple-choice subjects\nEssay timing practice',
 'A week before your statistics exam, answer a 20-item practice test in 30 minutes. Score it, tag the five mistakes as formula errors or misread questions, and build next week around those categories.',
 'Use the real exam format when possible.\nReview errors with the notes closed first.\nTrack scores over time to see progress.\nDo not use the answer key during the test.',
 40, 10, 11),

(12, 'Retrieval Practice', 'retrieval-practice', 'Memory', 'Intermediate', 'bi-search', '#D49AA8',
 'Turn every review into an opportunity to pull information from memory.',
 'Retrieval practice is the umbrella strategy behind active recall and practice testing. It means that whenever you review, you first try to produce the information yourself. The act of retrieval, not the act of rereading, is what changes memory.',
 'Before opening your notes, answer a question, sketch a diagram, or explain a concept. Then check. This can be done with flashcards, free recall, closed-book quizzes, or verbal explanations. Frequent low-stakes retrieval builds confidence and durable knowledge.',
 'Choose a topic and write a question about it.\nAnswer from memory before opening any notes.\nCheck the answer and correct it.\nRepeat the question after a short delay.\nMix old questions into new study sessions.\nTrack which topics still need work.',
 'Flexible and low-prep\nWorks in every subject\nCan be verbal or written\nCombines well with spaced repetition',
 'Strengthens long-term memory\nImproves exam performance\nHighlights gaps quickly\nMakes study time more active',
 'Daily review sessions\nFlashcard practice\nGroup study questions\nBoard exam preparation',
 'Before reviewing a chapter, draw a blank timeline of the events and fill it from memory. Then open the chapter, correct the timeline, and add three details you missed. The attempt before checking is the practice.',
 'Retrieve first, review second.\nKeep the stakes low; mistakes are information.\nMix questions from earlier weeks.\nWrite short-answer questions while reading.',
 25, 5, 12);

-- ============================================================
--  SEED: motivational quotes
-- ============================================================

INSERT INTO `quotes` (`quote`, `author`, `audience`) VALUES
('Success is the sum of small efforts repeated day in and day out.', 'Robert Collier', 'College'),
('Do not study to earn a grade. Study to learn something.', 'Unknown', 'College'),
('Your future is created by what you do today, not tomorrow.', 'Robert Kiyosaki', 'College'),
('Small progress is still progress.', 'Unknown', 'Academic Pressure'),
('One chapter at a time. One day at a time.', 'Unknown', 'Academic Pressure'),
('The expert in anything was once a beginner.', 'Helen Hayes', 'College'),
('It always seems impossible until it is done.', 'Nelson Mandela', 'Major Exams'),
('The secret of getting ahead is getting started.', 'Mark Twain', 'College'),
('Discipline is choosing between what you want now and what you want most.', 'Abraham Lincoln', 'Academic Pressure'),
('You do not have to be perfect. You have to be present.', 'Unknown', 'Academic Pressure'),
('A little progress each day adds up to big results.', 'Satya Nani', 'College'),
('The pain of studying is temporary. The pride of passing is forever.', 'Unknown', 'Board Exam'),
('Review one more page. Answer one more question. Confidence is built in the repetition.', 'Unknown', 'Board Exam'),
('Board exams reward those who practice consistently, not those who panic loudly.', 'Unknown', 'Board Exam'),
('Your review today is your peace of mind tomorrow.', 'Unknown', 'Board Exam'),
('When pressure rises, return to the next small step.', 'Unknown', 'Academic Pressure'),
('You are allowed to rest. Rest is part of the plan, not a break from it.', 'Unknown', 'Academic Pressure'),
('You have survived every difficult exam before this one.', 'Unknown', 'Academic Pressure'),
('Focus on the question in front of you, not the entire exam.', 'Unknown', 'Major Exams'),
('Preparation turns nervous energy into quiet confidence.', 'Unknown', 'Major Exams'),
('The goal is not to know everything. The goal is to learn what you missed.', 'Unknown', 'Major Exams'),
('Study in a way that lets you sleep peacefully before the exam.', 'Unknown', 'Major Exams'),
('Today is a good day to understand one thing deeply.', 'Unknown', 'College'),
('You are building a future, not just finishing a syllabus.', 'Unknown', 'College'),
('Make your notes useful, and your future self will thank you.', 'Unknown', 'College'),
('Your pace is yours. Comparison is not a study method.', 'Unknown', 'College'),
('Consistency beats cramming, even when cramming feels louder.', 'Unknown', 'Board Exam'),
('Ready is built, not found.', 'Unknown', 'Major Exams'),
('Close the book and try again. That is where learning happens.', 'Unknown', 'College'),
('Difficult subjects are not proof that you cannot learn. They are proof that you are learning.', 'Unknown', 'Academic Pressure'),
('A cleared task is a promise kept to yourself.', 'Unknown', 'College'),
('Start with ten focused minutes. Motivation usually follows.', 'Unknown', 'Academic Pressure');

-- ============================================================
--  DEMO ACCOUNT + SAMPLE WORKSPACE
--  Email:    demo@studyspace.local
--  Password: StudySpace123!
--  You may delete this account after exploring the app.
-- ============================================================

INSERT INTO `users` (`id`, `full_name`, `username`, `email`, `password_hash`, `avatar`, `bio`, `created_at`) VALUES
(1, 'Alex Morgan', 'alex', 'demo@studyspace.local',
 '$2y$10$pTPKJAhGrD7KnYpBH2uPsuZSZ8veEzmJM/Ajusp61nMKViwcsXKFm',
 NULL,
 'Third-year psychology student preparing for the board exams. Learning to study with intention instead of panic.',
 DATE_SUB(NOW(), INTERVAL 45 DAY));

INSERT INTO `user_settings`
(`user_id`, `daily_goal_hours`, `focus_minutes`, `short_break`, `long_break`, `theme`, `notify_exams`, `notify_tasks`, `notify_sessions`) VALUES
(1, 3.0, 25, 5, 15, 'light', 1, 1, 1);

INSERT INTO `note_categories` (`id`, `user_id`, `name`, `color`) VALUES
(1, 1, 'Class Notes', '#8B7EC8'),
(2, 1, 'Board Exam Review', '#7EA2C9'),
(3, 1, 'Personal Notes', '#E8B08A'),
(4, 1, 'Research', '#7FA88F'),
(5, 1, 'Assignments', '#D49AA8'),
(6, 1, 'Important Reminders', '#C9A24D');

INSERT INTO `notes` (`user_id`, `category_id`, `title`, `content`, `tags`, `is_pinned`, `created_at`, `updated_at`) VALUES
(1, 1, 'Cognitive Psychology — Memory Models',
 '<h2>Three-stage model</h2><p>Sensory memory → short-term memory → long-term memory. Attention moves information into short-term storage; rehearsal and meaning move it into long-term storage.</p><ul><li><strong>Encoding:</strong> getting information in</li><li><strong>Storage:</strong> keeping it available</li><li><strong>Retrieval:</strong> getting it back out</li></ul><p>Review the working memory model next: phonological loop, visuospatial sketchpad, central executive, episodic buffer.</p>',
 'memory, midterm, cognition', 1,
 DATE_SUB(NOW(), INTERVAL 5 DAY), DATE_SUB(NOW(), INTERVAL 3 HOUR)),

(1, 2, 'Accounting Formulas to Memorize',
 '<h3>Core ratios</h3><ul><li>Current ratio = current assets ÷ current liabilities</li><li>Quick ratio = (current assets − inventory) ÷ current liabilities</li><li>Debt-to-equity = total liabilities ÷ total equity</li><li>Return on equity = net income ÷ average equity</li></ul><p>Practice one example for each formula, then cover the page and rewrite them from memory.</p>',
 'accounting, formulas, board exam', 1,
 DATE_SUB(NOW(), INTERVAL 8 DAY), DATE_SUB(NOW(), INTERVAL 1 DAY)),

(1, 4, 'Research Proposal — Key Sources',
 '<h2>Working title</h2><p>The effect of short study intervals on recall accuracy among college students.</p><h3>Sources to check</h3><ol><li>Roediger and Karpicke on retrieval practice</li><li>Cepeda et al. on distributed practice</li><li>Dunlosky et al. on effective learning techniques</li></ol><p>Next step: write the research gap in two sentences.</p>',
 'research, sources, methodology', 0,
 DATE_SUB(NOW(), INTERVAL 12 DAY), DATE_SUB(NOW(), INTERVAL 2 DAY)),

(1, 5, 'Literature Review Outline',
 '<h3>Structure</h3><ol><li>Introduction and scope</li><li>Retrieval practice studies</li><li>Spacing and timing studies</li><li>Classroom applications</li><li>Limitations and future research</li></ol><p>Remember to synthesize sources instead of summarizing them one by one.</p>',
 'assignment, literature review', 0,
 DATE_SUB(NOW(), INTERVAL 6 DAY), DATE_SUB(NOW(), INTERVAL 6 DAY)),

(1, 6, 'Exam Week Checklist',
 '<ul><li>Print two copies of the reviewer</li><li>Confirm exam room and time</li><li>Prepare calculator, pens, and student ID</li><li>Sleep at least seven hours</li><li>Review only the marked weak topics the night before</li></ul><p>No new material after 9 PM. Trust the preparation.</p>',
 'exam week, checklist', 1,
 DATE_SUB(NOW(), INTERVAL 2 DAY), DATE_SUB(NOW(), INTERVAL 4 HOUR)),

(1, 3, 'Weekly Reflection',
 '<p>This week I noticed that <strong>short sessions before class</strong> work better than long sessions at night. My best focus window is 9 to 11 AM.</p><p>Next week: protect two morning blocks and reduce phone breaks to five minutes.</p>',
 'reflection, habits', 0,
 DATE_SUB(NOW(), INTERVAL 3 DAY), DATE_SUB(NOW(), INTERVAL 3 DAY));

INSERT INTO `tasks` (`user_id`, `title`, `description`, `category`, `priority`, `status`, `due_date`, `completed_at`, `created_at`) VALUES
(1, 'Review Chapter 4: Memory', 'Focus on the working memory model and the encoding specificity principle.', 'Board Review', 'High', 'In Progress', CURDATE(), NULL, DATE_SUB(NOW(), INTERVAL 4 DAY)),
(1, 'Submit research outline', 'Upload the two-page outline to the course portal before 11:59 PM.', 'Research', 'High', 'Pending', DATE_ADD(CURDATE(), INTERVAL 1 DAY), NULL, DATE_SUB(NOW(), INTERVAL 3 DAY)),
(1, 'Practice 30 accounting problems', 'Use the board exam workbook. Mark every item you get wrong.', 'Board Review', 'High', 'Pending', DATE_ADD(CURDATE(), INTERVAL 2 DAY), NULL, DATE_SUB(NOW(), INTERVAL 2 DAY)),
(1, 'Read 20 pages of Cognitive Psychology', 'Read with the SQ3R method and summarize each heading.', 'Reading', 'Low', 'Pending', CURDATE(), NULL, DATE_SUB(NOW(), INTERVAL 2 DAY)),
(1, 'Prepare presentation slides', 'Ten slides for the group report on memory interventions.', 'Project', 'High', 'In Progress', DATE_SUB(CURDATE(), INTERVAL 1 DAY), NULL, DATE_SUB(NOW(), INTERVAL 6 DAY)),
(1, 'Answer practice quiz', 'Complete the online quiz and review the feedback.', 'Board Review', 'Medium', 'Pending', DATE_ADD(CURDATE(), INTERVAL 4 DAY), NULL, DATE_SUB(NOW(), INTERVAL 1 DAY)),
(1, 'Update flashcard deck', 'Add the new accounting formulas and archive mastered cards.', 'Board Review', 'Medium', 'Pending', DATE_ADD(CURDATE(), INTERVAL 3 DAY), NULL, DATE_SUB(NOW(), INTERVAL 2 DAY)),
(1, 'Watch statistics lecture', 'Take Cornell notes while watching the recorded lecture.', 'Class', 'Medium', 'Pending', DATE_ADD(CURDATE(), INTERVAL 5 DAY), NULL, DATE_SUB(NOW(), INTERVAL 1 DAY)),
(1, 'Print reviewer for midterms', 'Print the condensed two-page reviewer.', 'General', 'Low', 'Completed', CURDATE(), DATE_SUB(NOW(), INTERVAL 5 HOUR), DATE_SUB(NOW(), INTERVAL 3 DAY)),
(1, 'Group project meeting notes', 'Send the agreed task assignments to the group chat.', 'Project', 'Medium', 'Completed', DATE_SUB(CURDATE(), INTERVAL 2 DAY), DATE_SUB(NOW(), INTERVAL 2 DAY), DATE_SUB(NOW(), INTERVAL 7 DAY)),
(1, 'Clean up notes for Week 5', 'Move duplicate notes into the correct categories.', 'General', 'Low', 'Completed', DATE_SUB(CURDATE(), INTERVAL 3 DAY), DATE_SUB(NOW(), INTERVAL 3 DAY), DATE_SUB(NOW(), INTERVAL 8 DAY));

INSERT INTO `calendar_events` (`user_id`, `title`, `description`, `event_date`, `start_time`, `end_time`, `category`, `color`) VALUES
(1, 'Study session: Active Recall', 'Review cognition notes with closed-book prompts.', CURDATE(), '19:00:00', '20:00:00', 'Study Session', '#7FA88F'),
(1, 'Essay submission', 'Final draft due in the course portal.', CURDATE(), '23:59:00', NULL, 'Deadline', '#D49AA8'),
(1, 'Group project meeting', 'Meet in the library discussion room.', DATE_ADD(CURDATE(), INTERVAL 1 DAY), '15:00:00', '16:00:00', 'Personal', '#E8B08A'),
(1, 'Midterm Exam — Cognitive Psychology', 'Covers chapters 1 to 5. Bring student ID and two pens.', DATE_ADD(CURDATE(), INTERVAL 2 DAY), '09:00:00', '11:00:00', 'Examination', '#8B7EC8'),
(1, 'Review session: Spaced repetition', 'Accounting formulas and flashcards, 90 minutes.', DATE_ADD(CURDATE(), INTERVAL 4 DAY), '18:00:00', '19:30:00', 'Study Session', '#7FA88F'),
(1, 'Accounting Quiz 2', 'Quiz on cash flow and ratio analysis.', DATE_ADD(CURDATE(), INTERVAL 5 DAY), '10:00:00', '11:00:00', 'Quiz', '#7EA2C9'),
(1, 'Research paper outline deadline', 'Upload the outline and reference list.', DATE_ADD(CURDATE(), INTERVAL 7 DAY), '23:59:00', NULL, 'Assignment', '#D49AA8'),
(1, 'Board Exam Simulation', 'Full-length timed simulation in the review center.', DATE_ADD(CURDATE(), INTERVAL 9 DAY), '08:00:00', '12:00:00', 'Examination', '#8B7EC8'),
(1, 'Project presentation', 'Present the group report in class.', DATE_ADD(CURDATE(), INTERVAL 12 DAY), '13:00:00', '14:30:00', 'Project', '#C9A24D');

-- Study sessions across the past three weeks (real records that drive analytics).
INSERT INTO `study_sessions` (`user_id`, `method_id`, `method_name`, `duration_minutes`, `break_minutes`, `started_at`, `ended_at`, `notes`, `status`) VALUES
(1, 2, 'Active Recall', 50, 5, DATE_SUB(NOW(), INTERVAL 4 HOUR), DATE_SUB(NOW(), INTERVAL 3 HOUR), 'Cognition closed-book recall', 'completed'),
(1, 1, 'Pomodoro Technique', 25, 5, DATE_SUB(NOW(), INTERVAL 7 HOUR), DATE_SUB(NOW(), INTERVAL 6 HOUR), 'Accounting problems', 'completed'),
(1, 3, 'Spaced Repetition', 60, 10, DATE_SUB(NOW(), INTERVAL 1 DAY), DATE_SUB(NOW(), INTERVAL 1 DAY) + INTERVAL 1 HOUR, 'Flashcard review', 'completed'),
(1, 2, 'Active Recall', 45, 5, DATE_SUB(NOW(), INTERVAL 2 DAY), DATE_SUB(NOW(), INTERVAL 2 DAY) + INTERVAL 45 MINUTE, 'Memory models', 'completed'),
(1, 7, 'Cornell Note-Taking', 30, 5, DATE_SUB(NOW(), INTERVAL 2 DAY), DATE_SUB(NOW(), INTERVAL 2 DAY) + INTERVAL 30 MINUTE, 'Statistics lecture notes', 'completed'),
(1, 4, 'Feynman Technique', 90, 15, DATE_SUB(NOW(), INTERVAL 4 DAY), DATE_SUB(NOW(), INTERVAL 4 DAY) + INTERVAL 90 MINUTE, 'Explained working memory aloud', 'completed'),
(1, 1, 'Pomodoro Technique', 40, 5, DATE_SUB(NOW(), INTERVAL 5 DAY), DATE_SUB(NOW(), INTERVAL 5 DAY) + INTERVAL 40 MINUTE, 'Accounting drills', 'completed'),
(1, 8, 'Blurting Method', 30, 5, DATE_SUB(NOW(), INTERVAL 6 DAY), DATE_SUB(NOW(), INTERVAL 6 DAY) + INTERVAL 30 MINUTE, 'Research methods recall', 'completed'),
(1, 3, 'Spaced Repetition', 60, 10, DATE_SUB(NOW(), INTERVAL 7 DAY), DATE_SUB(NOW(), INTERVAL 7 DAY) + INTERVAL 1 HOUR, 'Board review cards', 'completed'),
(1, 10, 'Interleaving', 50, 5, DATE_SUB(NOW(), INTERVAL 9 DAY), DATE_SUB(NOW(), INTERVAL 9 DAY) + INTERVAL 50 MINUTE, 'Mixed statistics problems', 'completed'),
(1, 2, 'Active Recall', 75, 10, DATE_SUB(NOW(), INTERVAL 10 DAY), DATE_SUB(NOW(), INTERVAL 10 DAY) + INTERVAL 75 MINUTE, 'Chapter 3 recall', 'completed'),
(1, 1, 'Pomodoro Technique', 25, 5, DATE_SUB(NOW(), INTERVAL 11 DAY), DATE_SUB(NOW(), INTERVAL 11 DAY) + INTERVAL 25 MINUTE, 'Quick reading session', 'completed'),
(1, 5, 'Mind Mapping', 45, 5, DATE_SUB(NOW(), INTERVAL 12 DAY), DATE_SUB(NOW(), INTERVAL 12 DAY) + INTERVAL 45 MINUTE, 'Cognition chapter map', 'completed'),
(1, 11, 'Practice Testing', 60, 10, DATE_SUB(NOW(), INTERVAL 13 DAY), DATE_SUB(NOW(), INTERVAL 13 DAY) + INTERVAL 1 HOUR, 'Practice quiz', 'completed'),
(1, 6, 'SQ3R Method', 30, 5, DATE_SUB(NOW(), INTERVAL 14 DAY), DATE_SUB(NOW(), INTERVAL 14 DAY) + INTERVAL 30 MINUTE, 'Textbook reading', 'completed'),
(1, 4, 'Feynman Technique', 90, 15, DATE_SUB(NOW(), INTERVAL 16 DAY), DATE_SUB(NOW(), INTERVAL 16 DAY) + INTERVAL 90 MINUTE, 'Teach-back session', 'completed'),
(1, 12, 'Retrieval Practice', 35, 5, DATE_SUB(NOW(), INTERVAL 18 DAY), DATE_SUB(NOW(), INTERVAL 18 DAY) + INTERVAL 35 MINUTE, 'Self-quiz on research methods', 'completed'),
(1, 9, 'Leitner System', 50, 10, DATE_SUB(NOW(), INTERVAL 20 DAY), DATE_SUB(NOW(), INTERVAL 20 DAY) + INTERVAL 50 MINUTE, 'Box one and two review', 'completed');
