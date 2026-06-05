<?php
require_once '../connexion/database.php';

error_reporting(E_ALL);
ini_set('display_errors', 0);

header('Content-Type: application/json');

$rawData = file_get_contents("php://input");
$body = json_decode($rawData, true);

if (!$body || !isset($body['criteria']) || !isset($body['newCriterion'])) {
    echo json_encode(["status" => "error", "message" => "Invalid JSON input"]);
    exit;
}

$criteria = $body['criteria'];
$newCriterion = $body['newCriterion']; // object like {"field": "rent_price_max", "value": 3000}

// Temp criteria for validation mapping
$tempCriteria = $criteria;
if ($newCriterion['field'] === 'amenities') {
    // Value is an array
    if (!isset($tempCriteria['amenities'])) {
        $tempCriteria['amenities'] = [];
    }
    // merge the new amenity if validating one by one, or array of them
    if (is_array($newCriterion['value'])) {
        $tempCriteria['amenities'] = array_merge($tempCriteria['amenities'], $newCriterion['value']);
    } else {
        $tempCriteria['amenities'][] = $newCriterion['value'];
    }
} else {
    $tempCriteria[$newCriterion['field']] = $newCriterion['value'];
}

try {
    // Build SQL COUNT dynamically
    $sql = "SELECT COUNT(DISTINCT p.id) as total 
            FROM properties p 
            WHERE 1=1";

    $params = [];

    // Mandatory constraints
    if (!empty($tempCriteria['property_type'])) {
        $sql .= " AND p.property_type = :property_type";
        $params[':property_type'] = $tempCriteria['property_type'];
    }

    if (!empty($tempCriteria['status'])) {
        $sql .= " AND p.status = :status";
        $params[':status'] = $tempCriteria['status'];
    }

    // Pricing conditions
    // Après (corrigé)
    if (isset($tempCriteria['rent_price_max']) && $tempCriteria['rent_price_max'] !== null && $tempCriteria['status'] === 'rent') {
        $sql .= " AND p.rent_price <= :rent_price_max";
        $params[':rent_price_max'] = $tempCriteria['rent_price_max'];
    }

    if (isset($tempCriteria['sale_price_max']) && $tempCriteria['sale_price_max'] !== null && $tempCriteria['status'] === 'sale') {
        $sql .= " AND p.sale_price <= :sale_price_max";
        $params[':sale_price_max'] = $tempCriteria['sale_price_max'];
    }

    // Min surface & rooms
    if (!empty($tempCriteria['surface_min'])) {
        $sql .= " AND p.surface >= :surface_min";
        $params[':surface_min'] = $tempCriteria['surface_min'];
    }

    if (!empty($tempCriteria['rooms_min'])) {
        $sql .= " AND p.rooms >= :rooms_min";
        $params[':rooms_min'] = $tempCriteria['rooms_min'];
    }

    // Optional conditions
    if (!empty($tempCriteria['furnished'])) {
        $furnished = strtolower($tempCriteria['furnished']);
        if ($furnished === 'oui' || $furnished === 'yes') {
            $sql .= " AND p.furnished = 'yes'";
        } else if ($furnished === 'non' || $furnished === 'no') {
            $sql .= " AND p.furnished = 'no'";
        }
    }

    if (!empty($tempCriteria['availability_after'])) {
        $sql .= " AND (p.availability IS NULL OR p.availability >= :availability_after)";
        $params[':availability_after'] = $tempCriteria['availability_after'];
    }

    // Amenities filtering
    if (!empty($tempCriteria['amenities']) && is_array($tempCriteria['amenities'])) {
        $amenityPlaceholders = [];
        foreach ($tempCriteria['amenities'] as $index => $amenity) {
            $key = ":amenity" . $index;
            $amenityPlaceholders[] = $key;
            $params[$key] = $amenity;
        }

        $placeholdersString = implode(",", $amenityPlaceholders);
        $totalAmenities = count($tempCriteria['amenities']);

        $sql .= " AND p.id IN (
            SELECT property_id 
            FROM property_amenities 
            WHERE amenity_name IN ($placeholdersString) 
            GROUP BY property_id 
            HAVING COUNT(DISTINCT amenity_name) = $totalAmenities
        )";
    }

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $result = $stmt->fetch(PDO::FETCH_ASSOC);
    $count = (int)$result['total'];

    // Validation Logic
    if ($count > 0) {
        echo json_encode(["status" => "success", "valid" => true]);
    } else {
        // Find blocking suggestion mapped to the rejected field
        $message = "Critère bloquant.";
        $suggestion = "Essayez de changer ce critère.";

        $field = $newCriterion['field'];
        if ($field === 'rent_price_max' || $field === 'sale_price_max') {
            $message = "Aucun logement ne correspond à ce budget.";
            $suggestion = "Suggestion : augmenter le budget ou changer de type de bien.";
        } else if ($field === 'rooms_min') {
            $message = "Aucun logement n'a au moins {$newCriterion['value']} chambres avec vos critères précédents.";
            $suggestion = "Suggestion : acceptez moins de chambres.";
        } else if ($field === 'surface_min') {
            $message = "Aucun logement n'a cette surface minimale.";
            $suggestion = "Suggestion : réduisez la surface demandée.";
        } else if ($field === 'amenities') {
            $message = "Ces commodités ne sont pas disponibles pour les biens correspondant.";
            $suggestion = "Suggestion : retirez certaines commodités.";
        }

        echo json_encode([
            "status" => "success",
            "valid" => false,
            "message" => $message,
            "suggestion" => $suggestion
        ]);
    }
} catch (PDOException $e) {
    echo json_encode(["status" => "error", "message" => "Erreur BDD: " . $e->getMessage()]);
}
