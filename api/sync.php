// api/sync.php

<?php

require_once '../config/database.php';
require_once '../helpers/response.php';
require_once '../helpers/http-client.php';

header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: POST");
header("Content-Type: application/json");

/*
|--------------------------------------------------------------------------
| INPUT
|--------------------------------------------------------------------------
*/

$input = json_decode(file_get_contents("php://input"), true);

if (!$input) {
    jsonResponse(false, "Invalid JSON");
}

$subjectId = $input['subject_id'] ?? null;
$courseId  = $input['course_id'] ?? null;
$authToken = $input['auth_token'] ?? null;
$userId    = $input['user_id'] ?? null;
$appId     = $input['app_id'] ?? null;

$useProxy  = $input['proxy'] ?? false;

if (
    empty($subjectId) ||
    empty($courseId) ||
    empty($authToken)
) {
    jsonResponse(false, "Missing required fields");
}

/*
|--------------------------------------------------------------------------
| GET SUBFOLDER DATA
|--------------------------------------------------------------------------
*/

$stmt = $pdo->prepare("
    SELECT *
    FROM subfolder_data
    WHERE
        subject_id = :subject_id
    AND
        course_id = :course_id
");

$stmt->execute([
    ':subject_id' => $subjectId,
    ':course_id' => $courseId
]);

$rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

if (!$rows) {
    jsonResponse(false, "No folder data found");
}

/*
|--------------------------------------------------------------------------
| TYPES
|--------------------------------------------------------------------------
*/

$types = [
    'lec_id'     => 'lec',
    'not_id'     => 'notes',
    'dpp_id'     => 'dpp',
    'modu_id'    => 'modules',
    'rv_not_id'  => 'rv notes',
    'acp_id'     => 'acp',
    'wpp_id'     => 'wpp'
];

$totalInserted = 0;

/*
|--------------------------------------------------------------------------
| PROCESS
|--------------------------------------------------------------------------
*/

foreach ($rows as $row) {

    foreach ($types as $column => $fileType) {

        if (!empty($row[$column])) {

            $count = fetchAndInsert(
                $pdo,
                $row[$column],
                $subjectId,
                $courseId,
                $fileType,
                $authToken,
                $userId,
                $appId,
                $useProxy
            );

            $totalInserted += $count;
        }
    }
}

jsonResponse(true, "Sync completed", [
    'inserted' => $totalInserted
]);

/*
|--------------------------------------------------------------------------
| FUNCTION
|--------------------------------------------------------------------------
*/

function fetchAndInsert(
    $pdo,
    $folderId,
    $subjectId,
    $courseId,
    $fileType,
    $authToken,
    $userId,
    $appId,
    $useProxy
) {

    $url = "https://course.nexttoppers.com/course/all-content";

    $headers = [
        "accept: application/json",
        "authorization: Bearer " . $authToken,
        "app_id: " . $appId,
        "platform: 3",
        "user_id: " . $userId,
        "version: 1",
        "content-type: application/json"
    ];

    $payload = [
        "course_id" => (string)$courseId,
        "folder_id" => (string)$folderId,
        "page" => "1",
        "limit" => "50",
        "keyword" => "",
        "parent_course_id" => "0",
        "is_free" => ""
    ];

    $result = apiRequest(
        $pdo,
        "POST",
        $url,
        $headers,
        $payload,
        $useProxy
    );

    if (!$result['status']) {
        return 0;
    }

    $data = json_decode(
        $result['response'],
        true
    );

    if (
        !isset($data['data']) ||
        !is_array($data['data'])
    ) {
        return 0;
    }

    $count = 0;

    foreach ($data['data'] as $item) {

        if (
            !isset($item['parent_id']) ||
            !isset($item['entity_id'])
        ) {
            continue;
        }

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
            ':sub_id' => $subjectId,
            ':course_id' => $courseId,
            ':type_id' => $item['parent_id'],
            ':content_id' => $item['entity_id'],
            ':file_type' => $fileType
        ]);

        $count++;
    }

    return $count;
}