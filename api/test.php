<?php

require_once '../config/database.php';

header("Content-Type: application/json");

try {

    /*
    |--------------------------------------------------------------------------
    | CHECK DATABASE CONNECTION
    |--------------------------------------------------------------------------
    */

    $dbCheck = $pdo->query("
        SELECT current_database() as db_name,
               current_schema() as schema_name,
               version()
    ");

    $dbInfo = $dbCheck->fetch(PDO::FETCH_ASSOC);



    /*
    |--------------------------------------------------------------------------
    | CHECK TABLE EXISTS
    |--------------------------------------------------------------------------
    */

    $tableCheck = $pdo->query("
        SELECT table_name
        FROM information_schema.tables
        WHERE table_name = 'cont_manager'
    ");

    $tables = $tableCheck->fetchAll(PDO::FETCH_ASSOC);



    /*
    |--------------------------------------------------------------------------
    | CHECK CONSTRAINTS
    |--------------------------------------------------------------------------
    */

    $constraintCheck = $pdo->query("
        SELECT
            conname,
            pg_get_constraintdef(oid) as definition
        FROM pg_constraint
        WHERE conrelid = 'cont_manager'::regclass
    ");

    $constraints = $constraintCheck->fetchAll(PDO::FETCH_ASSOC);



    /*
    |--------------------------------------------------------------------------
    | TEST INSERT QUERY
    |--------------------------------------------------------------------------
    */

    $sql = "
        INSERT INTO cont_manager (
            sub_id,
            course_id,
            type_id,
            content_id,
            file_type
        )

        VALUES (
            :sub_id,
            :course_id,
            :type_id,
            :content_id,
            :file_type
        )

        ON CONFLICT (
            sub_id,
            course_id,
            type_id,
            content_id
        )

        DO UPDATE SET
            file_type = EXCLUDED.file_type
    ";

    $stmt = $pdo->prepare($sql);

    $stmt->execute([
        ':sub_id' => 999,
        ':course_id' => 999,
        ':type_id' => 999,
        ':content_id' => 999,
        ':file_type' => 'test'
    ]);



    echo json_encode([
        'status' => true,

        'database_info' => $dbInfo,

        'tables_found' => $tables,

        'constraints' => $constraints,

        'insert_test' => 'SUCCESS',

        'message' => 'Everything working correctly'
    ], JSON_PRETTY_PRINT);

} catch (PDOException $e) {

    echo json_encode([
        'status' => false,
        'error_message' => $e->getMessage(),
        'error_code' => $e->getCode()
    ], JSON_PRETTY_PRINT);
}