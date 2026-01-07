<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST');
header('Access-Control-Allow-Headers: Content-Type');

$basePath = dirname(dirname(__FILE__));
require_once $basePath . '/config/database.php';

session_start();

$input = json_decode(file_get_contents('php://input'), true);

if (!$input || !isset($input['art_id']) || !isset($input['action'])) {
    http_response_code(400);
    echo json_encode(['success' => false, 'error' => 'Invalid request']);
    exit;
}

$artId = $input['art_id'];
$action = $input['action']; // 'like' or 'unlike'
$userId = $input['user_id'] ?? ($_SESSION['user_id'] ?? 'anonymous');
$sessionId = session_id();

$isPlaceholder = strpos($artId, 'placeholder') !== false;

try {
    $db = Database::getConnection();
    
    if ($isPlaceholder) {
        srand(crc32($artId));
        $baseCount = rand(20, 80);
        $likesCount = $action === 'like' ? $baseCount + 1 : max(20, $baseCount - 1);
        
        echo json_encode([
            'success' => true,
            'action' => $action,
            'likes_count' => $likesCount,
            'art_id' => $artId,
            'user_liked' => $action === 'like',
            'message' => 'Placeholder like recorded'
        ]);
        exit;
    }
    
    $stmt = $db->prepare("SELECT generation_id, likes_count FROM generated_arts WHERE generation_id = ?");
    $stmt->execute([$artId]);
    $art = $stmt->fetch();
    
    if (!$art) {
        http_response_code(404);
        echo json_encode(['success' => false, 'error' => 'Art not found']);
        exit;
    }
    
    $stmt = $db->prepare("SELECT 1 FROM art_likes WHERE art_id = ? AND user_id = ?");
    $stmt->execute([$artId, $userId]);
    $alreadyLiked = (bool)$stmt->fetch();
    
    $changed = false;
    
    if ($action === 'like' && !$alreadyLiked) {
        $stmt = $db->prepare("INSERT INTO art_likes (art_id, user_id, session_id) VALUES (?, ?, ?)");
        $stmt->execute([$artId, $userId, $sessionId]);
        $changed = true;
        
    } elseif ($action === 'unlike' && $alreadyLiked) {
        $stmt = $db->prepare("DELETE FROM art_likes WHERE art_id = ? AND user_id = ?");
        $stmt->execute([$artId, $userId]);
        $changed = true;
    }
    
    if ($changed) {
        if ($action === 'like') {
            $stmt = $db->prepare("UPDATE generated_arts SET likes_count = likes_count + 1 WHERE generation_id = ?");
        } else {
            $stmt = $db->prepare("UPDATE generated_arts SET likes_count = GREATEST(0, likes_count - 1) WHERE generation_id = ?");
        }
        $stmt->execute([$artId]);
    }
    
    $stmt = $db->prepare("SELECT likes_count FROM generated_arts WHERE generation_id = ?");
    $stmt->execute([$artId]);
    $updatedArt = $stmt->fetch();
    
    $stmt = $db->prepare("SELECT 1 FROM art_likes WHERE art_id = ? AND user_id = ?");
    $stmt->execute([$artId, $userId]);
    $userCurrentlyLikes = (bool)$stmt->fetch();
    
    echo json_encode([
        'success' => true,
        'action' => $action,
        'likes_count' => $updatedArt['likes_count'],
        'art_id' => $artId,
        'user_liked' => $userCurrentlyLikes,
        'changed' => $changed,
        'message' => $action === 'like' ? 'Polubiono dzieło' : 'Cofnięto polubienie'
    ]);
    
} catch (Exception $e) {
    error_log('Like error: ' . $e->getMessage());
    http_response_code(500);
    echo json_encode([
        'success' => false, 
        'error' => 'Database error',
        'debug' => $e->getMessage()
    ]);
}
?>