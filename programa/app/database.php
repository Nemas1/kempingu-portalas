<?php

function db()
{
    static $connection;
    if (!$connection) {
        $connection = new PDO(
            'mysql:host=' .
                (getenv('DB_HOST') ?: 'db') .
                ';dbname=' .
                (getenv('DB_NAME') ?: 'kempingai') .
                ';charset=utf8mb4',
            getenv('DB_USER') ?: 'stud',
            getenv('DB_PASSWORD') ?: 'stud',
            [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES => false
            ]
        );
        $connection->exec("SET time_zone = '+00:00'");
        // Laukus užrakto reikia matyti kito kliento ką tik pateiktą rezervaciją.
        $connection->exec('SET SESSION TRANSACTION ISOLATION LEVEL READ COMMITTED');
    }
    return $connection;
}

function query($sql, $params = [])
{
    $statement = db()->prepare($sql);
    $statement->execute($params);
    return $statement;
}

function one($sql, $params = [])
{
    return query($sql, $params)->fetch() ?: null;
}

function rows($sql, $params = [])
{
    return query($sql, $params)->fetchAll();
}

// Visi veiksmo pakeitimai išsaugomi kartu. Klaidos atveju jie atšaukiami.
function transaction(callable $work)
{
    $connection = db();
    $connection->beginTransaction();
    try {
        $result = $work();
        $connection->commit();
        return $result;
    } catch (Throwable $error) {
        if ($connection->inTransaction()) {
            $connection->rollBack();
        }
        throw $error;
    }
}
