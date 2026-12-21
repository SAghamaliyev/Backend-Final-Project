# Task Manager

A single-user PHP and MySQL application for managing personal tasks. The working application starts at `public/index.php`. Open `index.html` directly to see the original static mockup.

## Start locally

1. Use PHP 8.1 or later with `pdo_mysql` and `mbstring`, and MySQL 8.0.16 or later or MariaDB 10.6 or later. Check the PHP setup with `php -v` and `php -m`.
2. Create an empty database, such as `task_manager`, in your database administration interface. With that database selected, import `schema.sql` and then `seed.sql`. Import `demo.sql` once if you want six sample tasks.
3. Copy `app/config.example.php` to `app/config.php` and enter the database host, name and credentials. A separate application account needs SELECT, INSERT, UPDATE and DELETE on this database. Keep `config.php` out of the submission archive. The example timezone is Asia/Baku.
4. From the project folder, start the local server with `php -S 127.0.0.1:8000 -t public`. Open [the local application](http://127.0.0.1:8000/).

## Verify the main flows

1. Add a task with two tags, reload, and check that its fields and tags persist. Add a second task using one of the same tags.
2. Edit a task, then change its status to Completed directly in the table. Check for 100% progress and an updated Completed count. Change it to Pending and check for 0%.
3. Search for the shared tag and confirm that both tasks appear. Combine the search with category, priority, status, and creation-date filters. Verify that the task count, chart totals, and completion rate use the same selection. Try each sort order and check an empty result.
4. Archive and restore a task. Then delete it from the confirmation page and verify that the other task with the shared tag still displays that tag.
5. Check the filters, editor and horizontally scrollable task table on a narrow screen.

## Database model

```mermaid
erDiagram
    CATEGORIES ||..o{ TASKS : categorizes
    PRIORITIES ||..o{ TASKS : ranks
    STATUSES ||..o{ TASKS : describes
    TASKS ||--o{ TASKS_TAGS : has
    TAGS ||--o{ TASKS_TAGS : assigned_through

    CATEGORIES {
        int idCategory PK
        varchar(50) categoryName UK
    }
    PRIORITIES {
        int idPriority PK
        varchar(30) priorityName UK
        tinyint sortOrder UK
    }
    STATUSES {
        int idStatus PK
        varchar(20) statusCode UK
        varchar(30) statusName UK
    }
    TASKS {
        int idTask PK
        varchar(100) titleTask
        text descriptionTask "optional"
        date deadlineTask "optional"
        datetime createdTask
        datetime updatedTask
        tinyint progressTask "0 to 100"
        datetime archivedTask "empty for active tasks"
        int idCategory FK
        int idPriority FK
        int idStatus FK
    }
    TASKS_TAGS {
        int idTask PK, FK
        int idTag PK, FK
    }
    TAGS {
        int idTag PK
        varchar(50) tagName UK
    }
```

**PK** marks a primary key, **FK** a foreign key, and **UK** a unique key. In `tasks_tags`, `idTask` and `idTag` form one composite primary key.

A task requires one category, priority and status. Its description and deadline are optional. Lookup tables let multiple tasks share the same category, priority or status. `tasks_tags` models the many-to-many relation and uses both foreign keys as its primary key. Deleting a task or tag removes its assignments. The status determines whether a task is completed. The separate progress field records partial progress.

The creation-date filter includes both selected days in the configured timezone. The dashboard and reports share the same filters and active or archived view. Completion rate divides completed tasks by all tasks in that selection, including cancelled tasks. Overdue indicators apply to active tasks with a past deadline whose status is Pending or In Progress.

## Publish and submit

1. Set up a PHP hosting site and an empty MySQL database. Configure the website document root to point to the project's `public` folder, with the `app` folder above it.
2. Upload the project files, import the schema and seed into the hosting database, and create `app/config.php` on the host with its database settings. Use HTTPS.
3. Open the public URL in a browser and run the main checks above. Submit the public URL, the GitHub repository URL, the source archive, and [the technical report](TECHNICAL-REPORT.md). Use the masked `app/config.example.php` in the repository and archive.

The single-user assignment uses a shared task list. Any visitor with access to the hosted application can modify it. Use sample tasks on the public submission site.
