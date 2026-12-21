START TRANSACTION;

INSERT INTO tasks (titleTask, descriptionTask, deadlineTask, progressTask, idCategory, idPriority, idStatus) VALUES
    ('Finish Database Report', 'Review the relational model and write the technical report.', CURRENT_DATE + INTERVAL 2 DAY, 60, 1, 3, 2);
SET @report_task = LAST_INSERT_ID();

INSERT INTO tasks (titleTask, descriptionTask, deadlineTask, progressTask, idCategory, idPriority, idStatus) VALUES
    ('Gym Training', 'Leg day workout session.', CURRENT_DATE + INTERVAL 4 DAY, 0, 3, 2, 1),
    ('Team Meeting', 'Prepare the project discussion.', CURRENT_DATE - INTERVAL 1 DAY, 100, 2, 2, 3),
    ('Review SQL Notes', 'Practise joins and aggregation.', CURRENT_DATE - INTERVAL 2 DAY, 25, 1, 3, 2),
    ('Buy Groceries', 'Check the pantry and make a list.', CURRENT_DATE + INTERVAL 6 DAY, 0, 4, 1, 1),
    ('Draft Project Agenda', NULL, NULL, 0, 2, 2, 4);

INSERT INTO tags (tagName) VALUES ('important'), ('urgent')
ON DUPLICATE KEY UPDATE tagName = tags.tagName;

INSERT INTO tasks_tags (idTask, idTag)
SELECT @report_task, idTag FROM tags WHERE tagName IN ('important', 'urgent');

COMMIT;
