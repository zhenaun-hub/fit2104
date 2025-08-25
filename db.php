<?php
declare(strict_types=1);

function getPdoConnection(): PDO
{
    $databaseHost = 'localhost';
    $databasePort = '3306';
    $databaseName = 'assignment1';
    $databaseUser = 'fit2104'; 
    $databasePassword = 'password123'; // ideally this would be stored in environment variables but for the purposes of our assignment, I will just hardcode it

    $dataSourceName = sprintf(
        'mysql:host=%s;port=%s;dbname=%s;charset=utf8mb4',
        $databaseHost,
        $databasePort,
        $databaseName
    );

    $pdoOptions = [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ];

    return new PDO($dataSourceName, $databaseUser, $databasePassword, $pdoOptions);
}


