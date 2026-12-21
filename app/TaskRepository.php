<?php
declare(strict_types=1);

final class TaskRepository
{
    public const SORTS = [
        'deadline' => 'Due date (earliest first)',
        'newest' => 'Newest first',
        'priority' => 'Priority (highest first)',
        'title' => 'Title (A to Z)',
    ];

    private const ORDER_SQL = [
        'deadline' => 't.deadlineTask IS NULL, t.deadlineTask, t.idTask',
        'newest' => 't.createdTask DESC, t.idTask DESC',
        'priority' => 'p.sortOrder DESC, t.idTask',
        'title' => 't.titleTask, t.idTask',
    ];

    private const COLUMNS = [
        'category' => 'idCategory',
        'priority' => 'idPriority',
        'status' => 'idStatus',
    ];

    public function __construct(private readonly PDO $db) {}

    public function dashboard(array $filters, array $options, string $today): array
    {
        [$where, $params] = $this->scope($filters);
        $order = self::ORDER_SQL[$filters['sort']];
        $from = ' FROM tasks t
            JOIN categories c ON t.idCategory = c.idCategory
            JOIN priorities p ON t.idPriority = p.idPriority
            JOIN statuses s ON t.idStatus = s.idStatus';
        $tasks = $this->query(
            'SELECT t.idTask, t.titleTask, t.descriptionTask, t.deadlineTask, t.progressTask, t.archivedTask,
             t.idStatus, c.categoryName, p.priorityName, s.statusCode,
             (t.archivedTask IS NULL AND t.deadlineTask < ? AND s.statusCode NOT IN (\'completed\', \'cancelled\')) AS overdue'
            . $from . $where . ' ORDER BY ' . $order,
            [$today, ...$params]
        )->fetchAll(PDO::FETCH_UNIQUE | PDO::FETCH_ASSOC);

        $tags = $this->query(
            'SELECT t.idTask, g.tagName FROM tasks t JOIN tasks_tags tt ON tt.idTask = t.idTask
             JOIN tags g ON g.idTag = tt.idTag' . $where . ' ORDER BY g.tagName',
            $params
        )->fetchAll(PDO::FETCH_GROUP | PDO::FETCH_COLUMN);

        $reports = [];
        foreach (self::COLUMNS as $kind => $column) {
            $reports[$kind] = [];
            $counts = $this->query(
                "SELECT t.$column, COUNT(*) FROM tasks t" . $where . " GROUP BY t.$column",
                $params
            )->fetchAll(PDO::FETCH_KEY_PAIR);
            foreach ($options[$kind] as $id => $option) {
                $reports[$kind][$id] = (int) ($counts[$id] ?? 0);
            }
        }

        return [$tasks, $tags, $reports];
    }

    private function scope(array $filters): array
    {
        $conditions = [$filters['view'] === 'archive' ? 't.archivedTask IS NOT NULL' : 't.archivedTask IS NULL'];
        $params = [];
        foreach (self::COLUMNS as $key => $column) {
            if ($filters[$key] !== '') {
                $conditions[] = "t.$column = ?";
                $params[] = (int) $filters[$key];
            }
        }
        if ($filters['q'] !== '') {
            $conditions[] = '(LOCATE(?, t.titleTask) > 0 OR LOCATE(?, t.descriptionTask) > 0
                OR EXISTS (
                    SELECT 1 FROM tasks_tags linked
                    JOIN tags searchable_tag ON searchable_tag.idTag = linked.idTag
                    WHERE linked.idTask = t.idTask AND LOCATE(?, searchable_tag.tagName) > 0
                ))';
            $params[] = $filters['q'];
            $params[] = $filters['q'];
            $params[] = $filters['q'];
        }
        if ($filters['created_from'] !== '') {
            $conditions[] = 't.createdTask >= ?';
            $params[] = $filters['created_from'] . ' 00:00:00';
        }
        if ($filters['created_through'] !== '') {
            $conditions[] = 't.createdTask <= ?';
            $params[] = $filters['created_through'] . ' 23:59:59';
        }
        return [' WHERE ' . implode(' AND ', $conditions), $params];
    }

    public function find(int $id): ?array
    {
        $task = $this->query(
            'SELECT titleTask AS title, descriptionTask AS description, deadlineTask AS deadline,
                    idCategory AS category, idPriority AS priority, idStatus AS status, progressTask AS progress
             FROM tasks WHERE idTask = ?',
            [$id]
        )->fetch();
        if ($task === false) {
            return null;
        }
        $tags = $this->query(
            'SELECT g.tagName FROM tasks_tags tt JOIN tags g ON g.idTag = tt.idTag
             WHERE tt.idTask = ? ORDER BY g.tagName',
            [$id]
        )->fetchAll(PDO::FETCH_COLUMN);
        $task['tags'] = implode(', ', $tags);
        return $task;
    }

    public function save(Task $task, ?int $id, Status $status): bool
    {
        $progress = match ($status->code) {
            'completed' => 100,
            'pending' => 0,
            default => min($task->progress, 99),
        };
        $values = [$task->title, $task->description === '' ? null : $task->description,
            $task->deadline, $task->category, $task->priority, $task->status, $progress];
        $this->db->beginTransaction();
        try {
            if ($id === null) {
                $this->query(
                    'INSERT INTO tasks (titleTask, descriptionTask, deadlineTask, idCategory, idPriority, idStatus, progressTask)
                     VALUES (?, ?, ?, ?, ?, ?, ?)', $values
                );
                $id = (int) $this->db->lastInsertId();
            } else {
                if ($this->query('SELECT idTask FROM tasks WHERE idTask = ? FOR UPDATE', [$id])->fetchColumn() === false) {
                    $this->db->rollBack();
                    return false;
                }
                $this->query(
                    'UPDATE tasks SET titleTask = ?, descriptionTask = ?, deadlineTask = ?, idCategory = ?,
                     idPriority = ?, idStatus = ?, progressTask = ?, updatedTask = CURRENT_TIMESTAMP WHERE idTask = ?',
                    [...$values, $id]
                );
                $this->query('DELETE FROM tasks_tags WHERE idTask = ?', [$id]);
            }
            $tags = $task->tags;
            usort($tags, static fn (Tag $a, Tag $b): int => strcasecmp($a->name, $b->name));
            foreach ($tags as $tag) {
                $this->query(
                    'INSERT INTO tags (tagName) VALUES (?) ON DUPLICATE KEY UPDATE idTag = LAST_INSERT_ID(idTag)',
                    [$tag->name]
                );
                $tagId = (int) $this->db->lastInsertId();
                $this->query(
                    'INSERT INTO tasks_tags (idTask, idTag) VALUES (?, ?) ON DUPLICATE KEY UPDATE idTag = tasks_tags.idTag',
                    [$id, $tagId]
                );
            }
            $this->db->commit();
            return true;
        } catch (Throwable $error) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $error;
        }
    }

    public function changeStatus(int $id, Status $status): bool
    {
        $statement = $this->query(
            "UPDATE tasks SET idStatus = ?, progressTask = CASE ?
             WHEN 'completed' THEN 100 WHEN 'pending' THEN 0 ELSE LEAST(progressTask, 99) END
             WHERE idTask = ?",
            [$status->id, $status->code, $id]
        );
        return $statement->rowCount() > 0 || $this->exists($id);
    }

    public function archive(int $id, bool $archive): bool
    {
        $value = $archive ? 'CURRENT_TIMESTAMP' : 'NULL';
        $condition = $archive ? 'IS NULL' : 'IS NOT NULL';
        $statement = $this->query("UPDATE tasks SET archivedTask = $value WHERE idTask = ? AND archivedTask $condition", [$id]);
        return $statement->rowCount() > 0 || $this->exists($id);
    }

    public function delete(int $id): bool
    {
        return $this->query('DELETE FROM tasks WHERE idTask = ?', [$id])->rowCount() > 0;
    }

    private function exists(int $id): bool
    {
        return $this->query('SELECT 1 FROM tasks WHERE idTask = ?', [$id])->fetchColumn() !== false;
    }

    private function query(string $sql, array $params): PDOStatement
    {
        $statement = $this->db->prepare($sql);
        $statement->execute($params);
        return $statement;
    }
}
