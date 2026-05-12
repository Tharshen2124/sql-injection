<?php

require_once 'Logger.php';

class Database
{
    public $connection;
    private Logger $logger;

    public function __construct($config, $username = 'root', $password = '')
    {
        $this->logger = Logger::getInstance();
        
        $dsn = 'mysql:' . http_build_query($config, '', ';');

        try {
            $this->connection = new PDO($dsn, $username, $password, [
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            ]);
            
            $this->logger->enrich([
                'database' => [
                    'connected' => true,
                    'host' => $config['host'] ?? 'unknown',
                    'dbname' => $config['dbname'] ?? 'unknown',
                ],
            ]);
            
            $this->logger->info('database_connected');
        } catch (PDOException $e) {
            $this->logger->error('database_connection_failed', $e, [
                'database' => [
                    'connected' => false,
                    'host' => $config['host'] ?? 'unknown',
                    'dbname' => $config['dbname'] ?? 'unknown',
                ],
            ]);
            throw $e;
        }
    }

    public function query($query, $params = [])
    {
        $startTime = microtime(true);
        
        try {
            $statement = $this->connection->prepare($query);
            $statement->execute($params);
            
            $durationMs = round((microtime(true) - $startTime) * 1000, 3);
            
            $this->logger->enrich([
                'database' => [
                    'query' => $query,
                    'duration_ms' => $durationMs,
                    'rows_affected' => $statement->rowCount(),
                ],
            ]);
            
            $this->logger->info('database_query_executed');
            
            return $statement;
        } catch (PDOException $e) {
            $durationMs = round((microtime(true) - $startTime) * 1000, 3);
            
            // Log the error with full context - do not include actual parameter values 
            // to avoid logging PII (use parameter count instead)
            $this->logger->error('database_query_failed', $e, [
                'database' => [
                    'query' => $query,
                    'duration_ms' => $durationMs,
                    'param_count' => count($params),
                ],
            ]);
            
            throw $e;
        }
    }
}
