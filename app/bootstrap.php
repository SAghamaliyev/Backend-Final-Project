<?php
declare(strict_types=1);

require __DIR__ . '/models.php';
require __DIR__ . '/TaskRepository.php';

function database(): PDO
{
    $config = is_file(__DIR__ . '/config.php') ? require __DIR__ . '/config.php' : [];
    $setting = static function (string $key, string $default) use ($config): string {
        $env = getenv('TASK_DB_' . strtoupper($key));
        return $env === false ? ($config[$key] ?? $default) : $env;
    };
    date_default_timezone_set(getenv('TASK_TIMEZONE') ?: ($config['timezone'] ?? 'Asia/Baku'));
    $connection = new PDO(
        sprintf(
            'mysql:host=%s;port=%s;dbname=%s;charset=utf8mb4',
            $setting('host', '127.0.0.1'),
            $setting('port', '3306'),
            $setting('database', 'task_manager')
        ),
        $setting('username', 'task_manager'),
        $setting('password', ''),
        [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_EMULATE_PREPARES => false,
         PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC]
    );
    $timeZone = new DateTimeZone(date_default_timezone_get());
    $connection->exec('SET time_zone = ' . $connection->quote((new DateTimeImmutable('now', $timeZone))->format('P')));
    return $connection;
}

function input(array $values, string $key, string $default = ''): string
{
    return is_string($values[$key] ?? null) ? trim($values[$key]) : $default;
}

function positiveId(string $value): ?int
{
    $id = filter_var($value, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 4294967295]]);
    return $id === false ? null : $id;
}

function validDate(string $value): bool
{
    if (!preg_match('/^[1-9][0-9]{3}-[0-9]{2}-[0-9]{2}$/D', $value)) {
        return false;
    }
    [$year, $month, $day] = explode('-', $value);
    return checkdate((int) $month, (int) $day, (int) $year);
}

function h(string|int|null $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function url(array $query = []): string
{
    return './' . ($query ? '?' . http_build_query($query, '', '&', PHP_QUERY_RFC3986) : '');
}

function redirect(array $query = []): never
{
    header('Location: ' . url($query), true, 303);
    exit;
}

function stop(int $code, string $message): never
{
    http_response_code($code);
    header('Content-Type: text/plain; charset=UTF-8');
    exit($message);
}
