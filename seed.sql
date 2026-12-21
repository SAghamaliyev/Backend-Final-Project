INSERT INTO categories (idCategory, categoryName) VALUES
    (1, 'Study'), (2, 'Work'), (3, 'Sport'), (4, 'Home');

INSERT INTO priorities (idPriority, priorityName, sortOrder) VALUES
    (1, 'Low', 1), (2, 'Medium', 2), (3, 'High', 3);

INSERT INTO statuses (idStatus, statusCode, statusName) VALUES
    (1, 'pending', 'Pending'), (2, 'in_progress', 'In Progress'),
    (3, 'completed', 'Completed'), (4, 'cancelled', 'Cancelled');
