<?php

function getProxy($pdo)
{
    $stmt = $pdo->prepare("
        SELECT *
        FROM proxies
        WHERE is_active = true
        ORDER BY id ASC
        LIMIT 1
    ");

    $stmt->execute();

    return $stmt->fetch(PDO::FETCH_ASSOC);
}