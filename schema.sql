-- MySQL schema for a new, empty database selected by the caller.
-- Target: MySQL 8.0.16+ or MariaDB 10.6+.

CREATE TABLE categories (
    idCategory INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    categoryName VARCHAR(50) NOT NULL UNIQUE,
    CONSTRAINT chk_category_name CHECK (CHAR_LENGTH(TRIM(categoryName)) > 0)
) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4 COLLATE = utf8mb4_unicode_ci;

CREATE TABLE priorities (
    idPriority INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    priorityName VARCHAR(30) NOT NULL UNIQUE,
    sortOrder TINYINT UNSIGNED NOT NULL UNIQUE,
    CONSTRAINT chk_priority_order CHECK (sortOrder > 0)
) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4 COLLATE = utf8mb4_unicode_ci;

CREATE TABLE statuses (
    idStatus INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    statusCode VARCHAR(20) NOT NULL UNIQUE,
    statusName VARCHAR(30) NOT NULL UNIQUE
) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4 COLLATE = utf8mb4_unicode_ci;

CREATE TABLE tags (
    idTag INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    tagName VARCHAR(50) NOT NULL UNIQUE,
    CONSTRAINT chk_tag_name CHECK (CHAR_LENGTH(TRIM(tagName)) > 0)
) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4 COLLATE = utf8mb4_unicode_ci;

CREATE TABLE tasks (
    idTask INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    titleTask VARCHAR(100) NOT NULL,
    descriptionTask TEXT NULL,
    deadlineTask DATE NULL,
    createdTask DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updatedTask DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    progressTask TINYINT UNSIGNED NOT NULL DEFAULT 0,
    archivedTask DATETIME NULL,
    idCategory INT UNSIGNED NOT NULL,
    idPriority INT UNSIGNED NOT NULL,
    idStatus INT UNSIGNED NOT NULL,
    CONSTRAINT chk_task_title CHECK (CHAR_LENGTH(TRIM(titleTask)) > 0),
    CONSTRAINT chk_task_progress CHECK (progressTask <= 100),
    CONSTRAINT fk_task_category FOREIGN KEY (idCategory) REFERENCES categories (idCategory),
    CONSTRAINT fk_task_priority FOREIGN KEY (idPriority) REFERENCES priorities (idPriority),
    CONSTRAINT fk_task_status FOREIGN KEY (idStatus) REFERENCES statuses (idStatus),
    INDEX idx_tasks_created (createdTask),
    INDEX idx_tasks_archive_deadline (archivedTask, deadlineTask)
) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4 COLLATE = utf8mb4_unicode_ci;

CREATE TABLE tasks_tags (
    idTask INT UNSIGNED NOT NULL,
    idTag INT UNSIGNED NOT NULL,
    PRIMARY KEY (idTask, idTag),
    INDEX idx_tasks_tags_tag (idTag),
    CONSTRAINT fk_task_tag_task FOREIGN KEY (idTask) REFERENCES tasks (idTask) ON DELETE CASCADE,
    CONSTRAINT fk_task_tag_tag FOREIGN KEY (idTag) REFERENCES tags (idTag) ON DELETE CASCADE
) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4 COLLATE = utf8mb4_unicode_ci;
