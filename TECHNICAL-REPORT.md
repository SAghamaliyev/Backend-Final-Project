# Task Manager technical report

- The application uses PHP, MySQL and PDO to create, edit, archive and delete tasks.
- PHP classes represent tasks, categories, priorities, statuses and tags.
- Six related tables store task data, with `tasks_tags` linking tasks and tags in a many-to-many relationship.
- A repository handles SQL queries, and transactions save task details and tag assignments together.
- Prepared statements bind input values, and PHP limits sorting to predefined SQL expressions.
- Server-side validation checks dates and the four-tag limit. HTML escaping and session-based CSRF tokens protect form interactions.
- Searching, filtering and status updates run on the server. Status changes also update task progress.
- SQL counts feed reports by status, priority and category. The dashboard and reports use the same filters.
- CSS Grid and Flexbox support desktop and mobile layouts. Priority colours and overdue indicators help users scan the task list.
- JavaScript expands long descriptions in place. The application runs on Alwaysdata with database credentials stored outside the public directory.
