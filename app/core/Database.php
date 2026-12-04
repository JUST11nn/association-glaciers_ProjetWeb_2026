<?php
final class Database {
    public static function connect(): PDO {
        $file = dirname(__DIR__, 2).'/config/database.local.php';
        $config = is_file($file) ? require $file : null;
        if ($config === null) {
            $local = in_array($_SERVER['REMOTE_ADDR'] ?? '', ['127.0.0.1','::1'], true);
            if (!$local) throw new RuntimeException('Configuration de la base de données absente.');
            $config = require dirname(__DIR__, 2).'/config/database.example.php';
        }
        return new PDO('mysql:host='.$config['host'].';port='.$config['port'].';dbname='.$config['name'].';charset=utf8mb4', $config['user'], $config['password'], [PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION,PDO::ATTR_DEFAULT_FETCH_MODE=>PDO::FETCH_ASSOC,PDO::ATTR_EMULATE_PREPARES=>false]);
    }
}
