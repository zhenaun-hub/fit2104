<?php
$user = requireAdmin();
declare(strict_types=1);
error_reporting(E_ALL);
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);

require __DIR__ . '/db.php';

function escapeHtml(string $value): string
{
    return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); // htmlspecialchars is used to escape HTML characters in the value
}

function quoteIdentifier(string $identifier): string
{
    return '`' . str_replace('`', '``', $identifier) . '`'; // quoteIdentifier is used to escape backticks in the identifier
}

function fetchTableNames(PDO $pdo): array
{
    $sql = 'SELECT TABLE_NAME FROM INFORMATION_SCHEMA.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_TYPE = "BASE TABLE" ORDER BY TABLE_NAME'; // fetchTableNames is used to fetch the table names from the database (so if i change it later, it will be updated)
    return $pdo->query($sql)->fetchAll(PDO::FETCH_COLUMN);
}

function fetchColumnNames(PDO $pdo, string $tableName): array
{
    $query = 'SELECT COLUMN_NAME FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = :table ORDER BY ORDINAL_POSITION'; // fetchColumnNames is used to fetch the column names from the database (so if i change it later, it also updates)
    $stmt = $pdo->prepare($query);
    $stmt->execute([':table' => $tableName]);
    return $stmt->fetchAll(PDO::FETCH_COLUMN);
}

function fetchAllRows(PDO $pdo, string $tableName): array
{
    $stmt = $pdo->query('SELECT * FROM ' . quoteIdentifier($tableName)); // same thing as above, but for rows
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

try {
    $pdo = getPdoConnection();
    $pdo->query('SET NAMES utf8mb4'); // set the charset to utf8mb4 (which is the default charset for MySQL)

    $tableNames = fetchTableNames($pdo); // fetch the table names from the database
} catch (Throwable $e) {
    http_response_code(500);
    echo '<h1>Database connection failed</h1>'; // if the database connection fails, display an error message
    echo '<pre>' . escapeHtml($e->getMessage()) . '</pre>';
    exit;
}

?><!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Database Dump</title>
    <style> <!-- this are the styles for the page -->
        body { font-family: system-ui, -apple-system, Segoe UI, Roboto, Helvetica, Arial, sans-serif; margin: 24px; }
        h1 { margin-top: 0; }
        h2 { margin-top: 32px; }
        table { border-collapse: collapse; width: 100%; margin-top: 8px; }
        th, td { border: 1px solid #ddd; padding: 8px; vertical-align: top; }
        th { background: #f5f5f5; text-align: left; position: sticky; top: 0; }
        caption { text-align: left; font-weight: 600; margin-bottom: 8px; }
        .empty { color: #777; font-style: italic; }
        code { white-space: pre-wrap; }
    </style>
    <script>
        function toggle(id){ // toggle is used to show and hide the schema
            var el = document.getElementById(id);
            if(!el) return;
            el.style.display = el.style.display === 'none' ? '' : 'none'; // if the element is hidden, show it, otherwise hide it
        }
    </script>
    </head>
<body>
<h1>Database Tables</h1>
<?php if (empty($tableNames)): ?>
    <p class="empty">No tables found in the current database.</p> <!-- if there are no tables, display a message -->
<?php else: ?>
    <ul>
        <?php foreach ($tableNames as $t): ?>
            <li><a href="#<?= escapeHtml($t) ?>"><?= escapeHtml($t) ?></a></li> <!-- display the table names -->
        <?php endforeach; ?>
    </ul>
    <?php foreach ($tableNames as $tableName): ?>
        <?php
        $columnNames = fetchColumnNames($pdo, $tableName); // fetch the column names from the database
        $rows = fetchAllRows($pdo, $tableName); // fetch the rows from the database
        $rowCount = count($rows); // count the number of rows
        $sectionId = $tableName; // set the section id to the table name
        ?>
        <h2 id="<?= escapeHtml($sectionId) ?>"><?= escapeHtml($tableName) ?> (<?= $rowCount ?> rows)</h2> <!-- display the table name and the number of rows -->
        <?php if ($rowCount === 0): ?>
            <p class="empty">Table is empty.</p> <!-- if the table is empty, display a message -->
        <?php else: ?>
            <div style="overflow:auto; max-width:100%"> <!-- display the table -->
                <table>
                    <thead>
                    <tr> <!-- display the column names -->
                        <?php foreach ($columnNames as $col): ?>
                            <th><?= escapeHtml($col) ?></th> <!-- display the column names -->
                        <?php endforeach; ?>
                    </tr>
                    </thead>
                    <tbody>
                    <?php foreach ($rows as $row): ?>
                        <tr> <!-- display the rows -->
                            <?php foreach ($columnNames as $col): ?>
                                <td><?php
                                    $value = array_key_exists($col, $row) ? $row[$col] : null;
                                    if ($value === null) {
                                        echo '<span class="empty">NULL</span>'; // if the value is null, display a message
                                    } elseif (is_scalar($value)) {
                                        echo escapeHtml((string)$value); // if the value is a scalar (like the type of the value), display the value
                                    } else {
                                        echo '<code>' . escapeHtml(json_encode($value, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)) . '</code>';
                                    }
                                ?></td>
                            <?php endforeach; ?>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
        <p><a href="#top" onclick="toggle('desc-<?= escapeHtml($sectionId) ?>'); return false;">Toggle schema</a></p> <!-- toggle the schema -->
        <?php
        $descStmt = $pdo->query('DESCRIBE ' . quoteIdentifier($tableName));
        $desc = $descStmt->fetchAll(PDO::FETCH_ASSOC);
        ?>
        <div id="desc-<?= escapeHtml($sectionId) ?>" style="display:none"> <!-- display the schema -->
            <table>
                <thead>
                <tr>
                    <?php foreach (array_keys($desc[0] ?? ['Field' => '', 'Type' => '', 'Null' => '', 'Key' => '', 'Default' => '', 'Extra' => '']) as $k): ?>
                        <th><?= escapeHtml($k) ?></th> <!-- display the column names -->
                    <?php endforeach; ?>
                </tr>
                </thead>
                <tbody>
                <?php foreach ($desc as $d): ?>
                    <tr>
                        <?php foreach ($d as $v): ?>
                            <td><?= escapeHtml((string)($v === null ? 'NULL' : $v)) ?></td> <!-- display the values -->
                        <?php endforeach; ?>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endforeach; ?>
<?php endif; ?>
</body>
</html>


