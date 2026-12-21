<?php
declare(strict_types=1);

abstract class Lookup
{
    public function __construct(public readonly int $id, public readonly string $name) {}

    public static function options(PDO $db): array
    {
        $options = [];
        foreach ($db->query(static::OPTIONS_SQL) as $row) {
            $id = (int) $row['id'];
            $options[$id] = static::fromRow($id, $row);
        }
        return $options;
    }

    protected const OPTIONS_SQL = '';

    protected static function fromRow(int $id, array $row): static
    {
        return new static($id, $row['name']);
    }
}

final class Category extends Lookup
{
    protected const OPTIONS_SQL = 'SELECT idCategory AS id, categoryName AS name FROM categories ORDER BY categoryName';
}

final class Priority extends Lookup
{
    protected const OPTIONS_SQL = 'SELECT idPriority AS id, priorityName AS name FROM priorities ORDER BY sortOrder';
}

final class Status extends Lookup
{
    protected const OPTIONS_SQL = 'SELECT idStatus AS id, statusName AS name, statusCode AS code FROM statuses ORDER BY idStatus';

    public function __construct(int $id, string $name, public readonly string $code)
    {
        parent::__construct($id, $name);
    }

    protected static function fromRow(int $id, array $row): static
    {
        return new self($id, $row['name'], $row['code']);
    }
}

final class Tag
{
    public const MAX_PER_TASK = 4;

    public function __construct(public readonly string $name) {}

    public static function fromText(string $text): array
    {
        $tags = [];
        foreach (explode(',', $text) as $name) {
            $name = trim($name);
            if ($name !== '') {
                $tags[$name] = new self($name);
            }
        }
        return array_values($tags);
    }
}

final class Task
{
    public function __construct(
        public readonly string $title,
        public readonly string $description,
        public readonly ?string $deadline,
        public readonly int $category,
        public readonly int $priority,
        public readonly int $status,
        public readonly int $progress,
        public readonly array $tags
    ) {}

    public static function validate(array $values, array $options): array
    {
        $errors = [];
        $title = input($values, 'title');
        $description = input($values, 'description');
        $deadline = input($values, 'deadline');
        $category = positiveId(input($values, 'category'));
        $priority = positiveId(input($values, 'priority'));
        $status = positiveId(input($values, 'status'));
        $progress = filter_var(input($values, 'progress'), FILTER_VALIDATE_INT,
            ['options' => ['min_range' => 0, 'max_range' => 100]]);
        $tagText = input($values, 'tags');
        $tags = Tag::fromText($tagText);

        if ($title === '' || !mb_check_encoding($title, 'UTF-8') || mb_strlen($title, 'UTF-8') > 100) {
            $errors[] = 'Enter a title of 1 to 100 characters.';
        }
        if (!mb_check_encoding($description, 'UTF-8') || mb_strlen($description, 'UTF-8') > 5000) {
            $errors[] = 'Limit the description to 5,000 characters.';
        }
        if ($deadline !== '' && !validDate($deadline)) {
            $errors[] = 'Enter a valid due date.';
        }
        foreach (['category' => $category, 'priority' => $priority, 'status' => $status] as $field => $id) {
            if ($id === null || !isset($options[$field][$id])) {
                $errors[] = 'Choose a valid ' . $field . '.';
            }
        }
        if ($progress === false) {
            $errors[] = 'Enter a whole completion percentage from 0 to 100.';
        }
        if (!mb_check_encoding($tagText, 'UTF-8') || count($tags) > Tag::MAX_PER_TASK
            || array_filter($tags, static fn (Tag $tag): bool => mb_strlen($tag->name, 'UTF-8') > 50)) {
            $errors[] = 'Use up to ' . Tag::MAX_PER_TASK . ' tags, each with at most 50 characters.';
        }
        return $errors ? [null, $errors] : [
            new self($title, $description, $deadline === '' ? null : $deadline, $category, $priority, $status, $progress, $tags),
            [],
        ];
    }
}
