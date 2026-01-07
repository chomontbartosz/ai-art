<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST');

require_once '../config/database.php';
require_once '../lib/CloudflareAIManager.php';

session_start();

$input = json_decode(file_get_contents('php://input'), true);

if (!isset($input['prompt'])) {
    echo json_encode(['success' => false, 'error' => '❌ Brak opisu (prompt)']);
    exit;
}

$prompt = trim($input['prompt']);
$style = $input['style'] ?? 'digital art';

$startTime = microtime(true);

try {
    $db = Database::getConnection();
    $userId = $_SESSION['user_id'] ?? 'anonymous';
    $cfManager = new CloudflareAIManager();
    
    // 1. Sprawdź limit POPRAWNIE
    $today = date('Y-m-d');
    $stmt = $db->prepare("
        SELECT COUNT(*) as used_today,
               MAX(used_at) as last_used
        FROM api_usage 
        WHERE user_id = ? AND DATE(used_at) = ? AND service = 'cloudflare_ai'
    ");
    $stmt->execute([$userId, $today]);
    $limitResult = $stmt->fetch();
    
    $usedToday = $limitResult['used_today'] ?? 0;
    $dailyLimit = 10; // Nasz limit
    $lastUsed = $limitResult['last_used'] ?? null;
    
    // 2. Sprawdź czy przekroczono limit
    if ($usedToday >= $dailyLimit) {
        echo json_encode([
            'success' => false, 
            'error' => "⏳ Osiągnięto dzienny limit: {$usedToday}/{$dailyLimit} generacji."
        ]);
        exit;
    }
    
    // 3. Sprawdź minimalny odstęp (10 minut) - ale tylko jeśli już coś generował
    if ($lastUsed) {
        $lastTime = strtotime($lastUsed);
        $nextAvailable = $lastTime + (10 * 60); // +10 minut
        $secondsToWait = $nextAvailable - time();
        
        if ($secondsToWait > 0) {
            $minutes = ceil($secondsToWait / 60);
            echo json_encode([
                'success' => false, 
                'error' => "⏳ Wait {$minutes} mins before generating another image."
            ]);
            exit;
        }
    }
    
    // 4. Generuj i zapisz obraz
    $result = $cfManager->generateAndSaveImage($prompt, $style, $userId);
    
    // 5. Zarejestruj użycie API (ZAWSZE przed zapisem do generated_arts!)
    $stmt = $db->prepare("
        INSERT INTO api_usage (user_id, service, used_at) 
        VALUES (?, 'cloudflare_ai', NOW())
    ");
    $stmt->execute([$userId]);
    
    // 6. Zapisz do bazy danych
    $generationTime = round((microtime(true) - $startTime) * 1000);
    
    $userIp = $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
    $sessionId = session_id();
    
    $stmt = $db->prepare("
        INSERT INTO generated_arts 
        (generation_id, prompt, style, image_url, user_ip, session_id, user_id, generation_time, model_used, likes_count) 
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, 'cloudflare-sdxl', 0)
    ");
    
    $stmt->execute([
        $result['art_id'],
        $prompt,
        $style,
        $result['web_path'],
        $userIp,
        $sessionId,
        $userId,
        $generationTime
    ]);
    
    // 7. Zwróć sukces
    echo json_encode([
        'success' => true,
        'image_url' => $result['web_path'],
        'art_id_string' => $result['art_id'], // ID obrazka (pliku)
        'generation_id' => $result['art_id'], // dla kompatybilności
        'database_id' => $db->lastInsertId(), // ID z bazy danych
        'generation_time' => $generationTime,
        'prompt' => $prompt,
        'style' => $style,
        'message' => 'Your image is ready!',
        'limits' => [
            'used_today' => $usedToday + 1,
            'daily_limit' => $dailyLimit,
            'remaining' => $dailyLimit - ($usedToday + 1)
        ]
    ]);
    
} catch (Exception $e) {
    error_log('Generate error: ' . $e->getMessage());
    echo json_encode([
        'success' => false,
        'error' => '❌ ' . $e->getMessage()
    ]);
}
?>