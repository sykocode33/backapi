// api/fetch-url.php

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

$courseId  = $input['course_id'] ?? null;
$authToken = $input['auth_token'] ?? null;
$userId    = $input['user_id'] ?? null;
$appId     = $input['app_id'] ?? null;

$useProxy  = $input['proxy'] ?? false;

if (
    empty($courseId) ||
    empty($authToken)
) {
    jsonResponse(false, "Missing required fields");
}

/*
|--------------------------------------------------------------------------
| GET PENDING CONTENT
|--------------------------------------------------------------------------
*/

$stmt = $pdo->prepare("
    SELECT *
    FROM cont_manager
    WHERE
        url_status = false
    AND
        course_id = :course_id
    ORDER BY id ASC
    LIMIT 50
");

$stmt->execute([
    ':course_id' => $courseId
]);

$rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

if (!$rows) {
    jsonResponse(true, "No pending content");
}

$totalUpdated = 0;

/*
|--------------------------------------------------------------------------
| PROCESS
|--------------------------------------------------------------------------
*/

foreach ($rows as $row) {

    $result = fetchContentDetails(
        $pdo,
        $row['content_id'],
        $courseId,
        $authToken,
        $userId,
        $appId,
        $useProxy
    );

    if (!$result) {
        continue;
    }

    $update = $pdo->prepare("
        UPDATE cont_manager
        SET
            title = :title,
            cont_url = :cont_url,
            url_status = true
        WHERE
            content_id = :content_id
        AND
            course_id = :course_id
    ");

    $update->execute([
        ':title' => $result['title'],
        ':cont_url' => $result['file_url'],
        ':content_id' => $row['content_id'],
        ':course_id' => $courseId
    ]);

    $totalUpdated++;
}

jsonResponse(true, "Fetch completed", [
    'updated' => $totalUpdated
]);

/*
|--------------------------------------------------------------------------
| FUNCTION
|--------------------------------------------------------------------------
*/

function fetchContentDetails(
    $pdo,
    $contentId,
    $courseId,
    $authToken,
    $userId,
    $appId,
    $useProxy
) {

    $url =
        "https://course.nexttoppers.com/course/content-details" .
        "?content_id=" . urlencode($contentId) .
        "&course_id=" . urlencode($courseId);

    $headers = [
        "accept: application/json",
        "authorization: Bearer " . $authToken,
        "app_id: " . $appId,
        "platform: 3",
        "user_id: " . $userId,
        "version: 1"
    ];

    $result = apiRequest(
        $pdo,
        "GET",
        $url,
        $headers,
        null,
        $useProxy
    );

    if (!$result['status']) {
        return false;
    }

    $data = json_decode(
        $result['response'],
        true
    );

    if (!isset($data['data'])) {
        return false;
    }

    return [
        'title' => $data['data']['title'] ?? '',
        'file_url' => $data['data']['file_url'] ?? ''
    ];
}