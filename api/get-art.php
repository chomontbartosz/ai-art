<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');

require_once '../config/database.php';

session_start();

try {
    $db = Database::getConnection();
    
    if (!isset($_GET['id']) || empty($_GET['id'])) {
        throw new Exception('Invalid art ID');
    }
    
    $artId = $_GET['id'];
    $userId = $_SESSION['user_id'] ?? 'anonymous';
    
    // Szukaj zarówno po generation_id (dla stringów art_...) jak i po numeric ID
    $stmt = $db->prepare("
    SELECT g.*, 
           g.likes_count as likes_count, 
           (SELECT COUNT(*) FROM art_likes WHERE art_id = g.generation_id AND user_id = ?) as user_liked
    FROM generated_arts g
    WHERE g.generation_id = ? OR g.generation_id = ?
    LIMIT 1
");
    // Próbujemy dwa razy - jako string i jako liczba (jeśli artId jest liczbą)
    $stmt->execute([$userId, $artId, is_numeric($artId) ? (int)$artId : $artId]);
    
    $art = $stmt->fetch();
    
    if (!$art) {
        // Spróbuj jeszcze raz - może generation_id jest liczbą w bazie?
        $stmt = $db->prepare("SELECT * FROM generated_arts WHERE generation_id = ?");
        $stmt->execute([$artId]);
        $art = $stmt->fetch();
        
        if (!$art) {
            throw new Exception('Art not found. ID: ' . htmlspecialchars($artId));
        }
        
        // Pobierz liczbę like'ów osobno
        $stmt = $db->prepare("SELECT COUNT(*) as likes_count FROM art_likes WHERE art_id = ?");
        $stmt->execute([$art['generation_id']]);
        $likes = $stmt->fetch();
        $art['likes_count'] = $likes['likes_count'] ?? 0;
    }
    
    echo json_encode([
        'success' => true,
        'art' => $art
    ]);
    
} catch (Exception $e) {
    error_log('Get art error: ' . $e->getMessage());
    http_response_code(404);
    echo json_encode([
        'success' => false,
        'error' => 'Artwork not found',
        'debug' => $e->getMessage()
    ]);
}
?>