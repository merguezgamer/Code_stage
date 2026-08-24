<?php
// 1. INTERCEPTION DE LA SUPPRESSION
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'delete') {
    
    $eventId = $_POST['id'] ?? '';

    if (empty($eventId)) {
        echo json_encode(['status' => 'error', 'message' => 'ID de réservation manquant.']);
        exit;
    }

    // 🔑 RÉCUPÉRATION DE TON ACCESS TOKEN
    // (Assure-toi que ton code actuel a déjà défini $accessToken avant cette ligne, 
    // ou récupère-le ici via ta fonction habituelle)
    if (!isset($accessToken) || empty($accessToken)) {
        // Exemple si tu as une fonction : $accessToken = getOutlookAccessToken();
        echo json_encode(['status' => 'error', 'message' => 'Jeton de connexion Microsoft manquant.']);
        exit;
    }

    // 🌐 REQUÊTE API MICROSOFT GRAPH (DELETE)
    // On cible l'événement spécifique via son ID
    $url = "https://graph.microsoft.com/v1.0/me/events/" . urlencode($eventId);

    $ch = curl_init();
    curl_setopt($ch, CURLOPT_URL, $url);
    curl_setopt($ch, CURLOPT_CUSTOMREQUEST, "DELETE"); // Méthode HTTP DELETE
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_HTTPHEADER, [
        "Authorization: Bearer " . $accessToken,
        "Content-Type: application/json"
    ]);

    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE); // On récupère le code de réponse du serveur
    curl_close($ch);

    // 📊 VÉRIFICATION DE LA RÉPONSE
    // L'API Microsoft Graph renvoie TOUJOURS un code 204 s'il n'y a pas d'erreur (No Content)
    if ($httpCode === 204) {
        echo json_encode(['status' => 'success', 'message' => 'La réservation a bien été supprimée d\'Outlook.']);
    } else {
        // En cas d'erreur, on décode le message renvoyé par Microsoft pour comprendre le souci
        $errorData = json_decode($response, true);
        $errorMessage = $errorData['error']['message'] ?? 'Erreur inconnue de l\'API Graph';
        
        echo json_encode([
            'status' => 'error', 
            'message' => 'Échec Microsoft (Code ' . $httpCode . ') : ' . $errorMessage
        ]);
    }
    
    exit; // Stop net pour ne pas charger le reste du calendrier
}

// 2. LE RESTE DE TON CODE EXISTANT (Lecture des événements)
// ...