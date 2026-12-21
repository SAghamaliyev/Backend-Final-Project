<?php
declare(strict_types=1);

require __DIR__ . '/../app/bootstrap.php';

header('Content-Type: text/html; charset=UTF-8');
header('X-Content-Type-Options: nosniff');
header('Content-Security-Policy: default-src \'self\'; base-uri \'none\'; form-action \'self\'; frame-ancestors \'none\'');
session_start([
    'use_strict_mode' => true,
    'cookie_httponly' => true,
    'cookie_samesite' => 'Lax',
    'cookie_secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
]);
$_SESSION['csrf'] ??= bin2hex(random_bytes(32));
$token = $_SESSION['csrf'];

$method = $_SERVER['REQUEST_METHOD'];
if (!in_array($method, ['GET', 'HEAD', 'POST'], true)) {
    header('Allow: GET, HEAD, POST');
    stop(405, 'Method not allowed.');
}

try {
    $db = database();
    $options = ['category' => Category::options($db), 'priority' => Priority::options($db),
        'status' => Status::options($db)];
    $repository = new TaskRepository($db);
    $filters = [
        'q' => mb_substr(mb_scrub(input($_GET, 'q'), 'UTF-8'), 0, 100, 'UTF-8'),
        'created_from' => input($_GET, 'created_from'),
        'created_through' => input($_GET, 'created_through'),
        'sort' => input($_GET, 'sort', 'deadline'),
        'view' => input($_GET, 'view') === 'archive' ? 'archive' : '',
    ];
    if (!isset(TaskRepository::SORTS[$filters['sort']])) {
        $filters['sort'] = 'deadline';
    }
    foreach ($options as $key => $choices) {
        $choice = positiveId(input($_GET, $key));
        $filters[$key] = $choice !== null && isset($choices[$choice]) ? (string) $choice : '';
    }
    $filterErrors = [];
    foreach (['created_from', 'created_through'] as $key) {
        if ($filters[$key] !== '' && !validDate($filters[$key])) {
            $filters[$key] = '';
            $filterErrors[] = 'Enter a valid creation date.';
        }
    }
    if ($filters['created_through'] !== '' && $filters['created_from'] > $filters['created_through']) {
        $filterErrors[] = 'The end date must be on or after the start date.';
    }

    $query = array_filter($filters, static fn (string $value): bool => $value !== '');
    $action = input($_GET, 'action');
    $id = positiveId(input($_GET, 'id'));
    $errors = [];
    $values = [];
    $messages = [
        'save' => 'Task saved.',
        'status' => 'Status updated.',
        'archive' => 'Task archived.',
        'restore' => 'Task restored.',
        'delete' => 'Task deleted.',
    ];

    if ($method === 'POST') {
        if (!hash_equals($token, input($_POST, 'csrf'))) {
            stop(403, 'The form expired. Reload the page and try again.');
        }
        $operation = input($_POST, 'operation');
        if (!isset($messages[$operation])) {
            stop(400, 'Unknown operation.');
        }
        if ($operation === 'save') {
            if (!in_array($action, ['new', 'edit'], true) || ($action === 'edit' && $id === null)) {
                stop(400, 'Invalid task form.');
            }
            [$task, $errors] = Task::validate($_POST, $options);
            if ($task === null) {
                http_response_code(422);
                $values = $_POST;
            } elseif (!$repository->save($task, $action === 'edit' ? $id : null, $options['status'][$task->status])) {
                stop(404, 'Task not found.');
            }
        } else {
            if ($id === null) {
                stop(404, 'Task not found.');
            }
            switch ($operation) {
                case 'status':
                    $status = positiveId(input($_POST, 'status'));
                    if ($status === null || !isset($options['status'][$status])) {
                        stop(422, 'Choose a valid status.');
                    }
                    $updated = $repository->changeStatus($id, $options['status'][$status]);
                    break;
                case 'archive':
                case 'restore':
                    $updated = $repository->archive($id, $operation === 'archive');
                    break;
                case 'delete':
                    $updated = $repository->delete($id);
                    break;
            }
            if (empty($updated)) {
                stop(404, 'Task not found.');
            }
        }
        if (!$errors) {
            $_SESSION['notice'] = $messages[$operation];
            redirect($query);
        }
    }

    $notice = $_SESSION['notice'] ?? '';
    unset($_SESSION['notice']);
    $today = date('Y-m-d');
    $isEditor = in_array($action, ['new', 'edit', 'delete'], true);
    if ($isEditor && !$errors) {
        if ($action === 'new') {
            $values = ['status' => array_key_first($options['status']), 'progress' => 0];
        } else {
            $values = $id === null ? null : $repository->find($id);
            if ($values === null) {
                stop(404, 'Task not found.');
            }
        }
    }
    if (!$isEditor) {
        [$tasks, $tags, $reports] = $repository->dashboard($filters, $options, $today);
        $total = array_sum($reports['status']);
        $completed = 0;
        $categoryTones = [
            'work' => 'work', 'sport' => 'sport', 'sports' => 'sport',
            'study' => 'study', 'studies' => 'study', 'home' => 'home',
        ];
        $priorityTones = ['high' => 'priority-high', 'medium' => 'priority-medium', 'low' => 'priority-low'];
        $statusTones = ['pending' => 'pending', 'in_progress' => 'in-progress', 'completed' => 'completed', 'cancelled' => 'cancelled'];
        foreach ($options['status'] as $status) {
            if ($status->code === 'completed') {
                $completed = $reports['status'][$status->id];
                break;
            }
        }
        $rate = $total > 0 ? (int) round($completed * 100 / $total) : 0;
    }
} catch (PDOException $error) {
    error_log($error->getMessage());
    stop(500, 'The task database is unavailable or the request could not be saved. Check the application configuration and server log.');
}

function selectOptions(array $choices, int|string|null $selected, ?string $placeholder = null): void
{
    if ($placeholder !== null) {
        ?><option value=""><?= h($placeholder) ?></option><?php
    }
    foreach ($choices as $value => $option) {
        $label = $option instanceof Lookup ? $option->name : $option;
        ?><option value="<?= h($value) ?>"<?= (string) $value === (string) $selected ? ' selected' : '' ?>><?= h($label) ?></option><?php
    }
}

$formTitle = match ($action) {
    'new' => 'New task',
    'edit' => 'Edit task',
    'delete' => 'Delete task',
    default => 'Task overview',
};
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= h($formTitle) ?> | Task Manager</title>
  <link rel="stylesheet" href="styles.css">
  <script src="task-descriptions.js" defer></script>
</head>
<body>
  <header class="site-header">
    <div class="site-nav">
      <a class="brand" href="./"><img src="task-manager.png" width="36" height="36" alt=""> Task Manager</a>
      <nav aria-label="Main navigation">
        <a href="<?= h(url(array_diff_key($query, ['view' => true]))) ?>#tasks">Tasks</a>
        <a href="<?= h(url($query)) ?>#reports">Reports</a>
        <a href="<?= h(url(['view' => 'archive'])) ?>">Archive</a>
      </nav>
    </div>
  </header>

  <main>
  <?php if ($isEditor): ?>
    <header class="page-header"><h1><?= h($formTitle) ?></h1></header>
    <section class="panel editor" aria-label="<?= h($formTitle) ?>">
    <?php if ($errors): ?>
      <ul class="feedback error" role="alert">
      <?php foreach ($errors as $error): ?><li><?= h($error) ?></li><?php endforeach; ?>
      </ul>
    <?php endif; ?>
    <?php if ($action === 'delete'): ?>
      <p>Delete <strong><?= h($values['title']) ?></strong> permanently?</p>
    <?php endif; ?>
      <form method="post" action="<?= h(url($query + ['action' => $action, 'id' => $id])) ?>">
        <input type="hidden" name="csrf" value="<?= h($token) ?>">
        <input type="hidden" name="operation" value="<?= $action === 'delete' ? 'delete' : 'save' ?>">
      <?php if ($action !== 'delete'): ?>
        <div class="task-fields">
          <label class="full">Title <input name="title" maxlength="100" required value="<?= h(input($values, 'title')) ?>" autofocus></label>
          <label class="full">Description <textarea name="description" maxlength="5000" rows="3"><?= h(input($values, 'description')) ?></textarea></label>
        <?php foreach ($options as $kind => $choices): ?>
          <label><?= h(ucfirst($kind)) ?>
            <select name="<?= h($kind) ?>" required><?php selectOptions($choices, is_scalar($values[$kind] ?? null) ? (string) $values[$kind] : '', 'Choose ' . $kind); ?></select>
          </label>
        <?php endforeach; ?>
          <label>Due date <input name="deadline" type="date" value="<?= h(input($values, 'deadline')) ?>"></label>
          <label>Progress (%) <input name="progress" type="number" min="0" max="100" value="<?= h(is_scalar($values['progress'] ?? null) ? (string) $values['progress'] : '') ?>" aria-describedby="progress-help" required><small id="progress-help">Pending uses 0%. Completed uses 100%.</small></label>
          <label class="full">Tags <input name="tags" maxlength="550" placeholder="important, urgent" aria-describedby="tags-help" value="<?= h(input($values, 'tags')) ?>"><small id="tags-help">Separate up to <?= Tag::MAX_PER_TASK ?> tags with commas.</small></label>
        </div>
      <?php endif; ?>
        <div class="dialog-actions">
          <a class="button" href="<?= h(url($query)) ?>#tasks">Cancel</a>
          <button class="<?= $action === 'delete' ? 'danger' : 'primary' ?>"><?= $action === 'delete' ? 'Delete task' : 'Save task' ?></button>
        </div>
      </form>
    </section>
  <?php else: ?>
    <header class="page-header">
      <div><h1><?= $filters['view'] === 'archive' ? 'Archived tasks' : 'Task overview' ?></h1></div>
      <a class="button primary" href="<?= h(url(array_diff_key($query, ['view' => '']) + ['action' => 'new'])) ?>">+ New task</a>
    </header>
    <?php if ($notice !== ''): ?><p class="feedback" role="status"><?= h($notice) ?></p><?php endif; ?>

    <section class="panel filter-panel" id="filters" aria-labelledby="filters-heading">
      <h2 id="filters-heading">Search and filters</h2>
      <form class="filters" method="get" action="./#filters" role="search" aria-label="Task filters">
      <?php if ($filters['view'] === 'archive'): ?><input type="hidden" name="view" value="archive"><?php endif; ?>
        <label class="search">Search <input type="search" name="q" maxlength="100" placeholder="Title, description or tag" value="<?= h($filters['q']) ?>"></label>
      <?php foreach ($options as $kind => $choices): ?>
        <label><?= h(ucfirst($kind)) ?>
          <select name="<?= h($kind) ?>"><?php selectOptions($choices, $filters[$kind], 'All'); ?></select>
        </label>
      <?php endforeach; ?>
        <label>Created from <input type="text" name="created_from" placeholder="YYYY-MM-DD" maxlength="10" pattern="[0-9]{4}-[0-9]{2}-[0-9]{2}" title="Use YYYY-MM-DD" value="<?= h($filters['created_from']) ?>"></label>
        <label>Created through <input type="text" name="created_through" placeholder="YYYY-MM-DD" maxlength="10" pattern="[0-9]{4}-[0-9]{2}-[0-9]{2}" title="Use YYYY-MM-DD" value="<?= h($filters['created_through']) ?>"></label>
        <label class="sort">Sort by <select name="sort"><?php selectOptions(TaskRepository::SORTS, $filters['sort']); ?></select></label>
        <div class="filter-actions"><button type="submit">Apply filters</button><a href="<?= h(url(array_intersect_key($query, ['view' => true]))) ?>#filters">Reset</a></div>
      </form>
      <?php foreach ($filterErrors as $error): ?><p class="feedback error" role="alert"><?= h($error) ?></p><?php endforeach; ?>
    </section>

    <section class="panel" id="tasks" aria-labelledby="tasks-heading">
      <div class="section-header"><h2 id="tasks-heading">Tasks</h2></div>
      <dl class="metrics" aria-label="Task totals">
        <div><dt>Total</dt><dd><?= $total ?></dd></div>
      <?php foreach ($options['status'] as $status): ?>
        <div><dt><span class="dot <?= h($statusTones[$status->code] ?? '') ?>"></span><?= h($status->name) ?></dt><dd><?= $reports['status'][$status->id] ?></dd></div>
      <?php endforeach; ?>
      </dl>
      <p class="table-hint">Scroll the table to see all columns.</p>
      <div class="table-scroll" role="region" aria-label="Tasks table" tabindex="0">
        <table>
          <thead><tr><th scope="col">Task</th><th scope="col" class="category-column">Category</th><th scope="col" class="tags-column">Tags</th><th scope="col" class="priority-column">Priority</th><th scope="col" class="status-column">Status</th><th scope="col" class="date-column">Due date</th><th scope="col" class="progress-column">Progress</th><th scope="col" class="actions-column">Actions</th></tr></thead>
          <tbody>
          <?php if (!$tasks): ?><tr><td colspan="8">No tasks match this view.</td></tr><?php endif; ?>
          <?php foreach ($tasks as $taskId => $row): ?>
            <tr class="<?= h($priorityTones[strtolower($row['priorityName'])] ?? '') ?><?= $row['statusCode'] === 'cancelled' ? ' is-cancelled' : '' ?>">
              <th scope="row"><?= h($row['titleTask']) ?>
              <?php if ($row['descriptionTask'] !== null): ?><span class="task-description"><?= h($row['descriptionTask']) ?></span><?php endif; ?>
              </th>
              <td><span class="category-pill <?= h($categoryTones[strtolower($row['categoryName'])] ?? '') ?>"><?= h($row['categoryName']) ?></span></td>
              <td class="task-tags">
              <?php if (empty($tags[$taskId])): ?>—
              <?php else: ?>
                <ul class="tag-list">
                <?php foreach (array_slice($tags[$taskId], 0, Tag::MAX_PER_TASK) as $tag): ?>
                  <li class="tag-pill" title="<?= h($tag) ?>"><?= h($tag) ?></li>
                <?php endforeach; ?>
                </ul>
              <?php endif; ?>
              </td>
              <td><span class="badge"><?= h($row['priorityName']) ?></span></td>
              <td>
                <form class="inline-form" method="post" action="<?= h(url($query + ['id' => $taskId])) ?>">
                  <input type="hidden" name="csrf" value="<?= h($token) ?>">
                  <input type="hidden" name="operation" value="status">
                  <select name="status" class="status-control <?= h($statusTones[$row['statusCode']] ?? '') ?>" aria-label="Status for <?= h($row['titleTask']) ?>"><?php selectOptions($options['status'], $row['idStatus']); ?></select>
                  <button class="compact" aria-label="Save status for <?= h($row['titleTask']) ?>">Save</button>
                </form>
              </td>
              <td>
              <?php if ($row['deadlineTask'] === null): ?>—
              <?php else: ?>
                <time datetime="<?= h($row['deadlineTask']) ?>"><?= h($row['deadlineTask']) ?></time>
                <?php if ($row['overdue']): ?><span class="overdue">Overdue</span><?php endif; ?>
              <?php endif; ?>
              </td>
              <td><?= (int) $row['progressTask'] ?>%</td>
              <td class="task-actions">
                <div class="action-stack">
                  <a class="button compact" href="<?= h(url($query + ['action' => 'edit', 'id' => $taskId])) ?>" aria-label="Edit <?= h($row['titleTask']) ?>">Edit</a>
                  <form method="post" action="<?= h(url($query + ['id' => $taskId])) ?>">
                    <input type="hidden" name="csrf" value="<?= h($token) ?>">
                    <button class="compact" name="operation" value="<?= $row['archivedTask'] ? 'restore' : 'archive' ?>"><?= $row['archivedTask'] ? 'Restore' : 'Archive' ?></button>
                  </form>
                  <a class="button compact" href="<?= h(url($query + ['action' => 'delete', 'id' => $taskId])) ?>" aria-label="Delete <?= h($row['titleTask']) ?>">Delete</a>
                </div>
              </td>
            </tr>
          <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </section>

    <section id="reports" aria-labelledby="reports-heading">
      <div class="section-header">
        <h2 id="reports-heading">Reports</h2>
        <p>Completion rate <strong><?= $rate ?>%</strong></p>
      </div>
      <div class="charts">
      <?php foreach (['status', 'priority', 'category'] as $kind): ?>
        <section class="panel chart" aria-labelledby="<?= h($kind) ?>-chart">
          <h3 id="<?= h($kind) ?>-chart">Tasks by <?= h($kind) ?></h3>
          <ul>
          <?php foreach ($options[$kind] as $option): $count = $reports[$kind][$option->id]; ?>
            <li class="<?= $kind === 'priority' ? h($priorityTones[strtolower($option->name)] ?? '') : '' ?>">
              <span><?= h($option->name) ?></span><span><?= $count ?></span>
              <meter aria-label="<?= h($option->name) ?>, <?= $count ?> of <?= $total ?> tasks" max="<?= max(1, $total) ?>" value="<?= $count ?>"></meter>
            </li>
          <?php endforeach; ?>
          </ul>
        </section>
      <?php endforeach; ?>
      </div>
    </section>
  <?php endif; ?>
  </main>
</body>
</html>
