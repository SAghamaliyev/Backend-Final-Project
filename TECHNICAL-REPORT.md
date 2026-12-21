# Task Manager technical report

Task Manager is a PHP and MySQL application for creating, editing, deleting and archiving personal tasks. Users can also change a task’s status directly from the dashboard.  
The PHP entry point handles requests and renders the HTML. The task repository keeps SQL out of the templates, while separate PHP classes represent tasks, categories, priorities, statuses and tags.  
Foreign keys connect tasks to their categories, priorities and statuses. A junction table lets several tasks share the same tag and prevents duplicate assignments.  
Task details and tag assignments are saved in one database transaction, so a failed update cannot leave a task with only part of its changes applied.  
PDO prepared statements bind user input as query parameters. The available sort orders are defined in PHP so that input cannot become part of an SQL ordering expression.  
PHP validates form input, including due dates and the four-tag limit, and escapes task data before rendering it. Sessions store the tokens that protect forms against cross-site request forgery.  
The task list and reports share the same server-side search and filters. For example, searching for a tag changes both the visible tasks and the report totals.  
The reports use SQL counts by status, priority and category. The completion rate is calculated from the filtered task list.  
The responsive interface uses colour to distinguish priorities and marks overdue tasks. A small JavaScript enhancement expands long descriptions within their table rows.  
Database credentials live in a server-side file outside the public directory. The submission includes a sample configuration and SQL scripts for setting up a fresh database.
