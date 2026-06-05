<?php
require_once '../connexion/database.php';

// Fix error reporting to parse JSON cleanly
error_reporting(E_ALL);
ini_set('display_errors', 0);

header('Content-Type: application/json');

// Get raw POST data
$rawData = file_get_contents("php://input");
$criteria = json_decode($rawData, true);

if (!$criteria) {
    echo json_encode(["status" => "error", "message" => "Invalid JSON input"]);
    exit;
}

try {
    // START BUILDING THE QUERY
    $sql = "SELECT p.*, pp.photo_path 
            FROM properties p 
            LEFT JOIN property_photos pp ON p.id = pp.property_id AND pp.is_main = 1 
            WHERE 1=1";
            
    $params = [];

    // Mandatory constraints
    if (!empty($criteria['property_type'])) {
        $sql .= " AND p.property_type = :property_type";
        $params[':property_type'] = $criteria['property_type'];
    }

    if (!empty($criteria['status'])) {
        $sql .= " AND p.status = :status";
        $params[':status'] = $criteria['status'];
    }

    // Pricing conditions
    if (!empty($criteria['rent_price_max']) && $criteria['status'] === 'rent') {
        $sql .= " AND p.rent_price <= :rent_price_max";
        $params[':rent_price_max'] = $criteria['rent_price_max'];
    }

    if (!empty($criteria['sale_price_max']) && $criteria['status'] === 'sale') {
        $sql .= " AND p.sale_price <= :sale_price_max";
        $params[':sale_price_max'] = $criteria['sale_price_max'];
    }

    // Min surface & rooms
    if (!empty($criteria['surface_min'])) {
        $sql .= " AND p.surface >= :surface_min";
        $params[':surface_min'] = $criteria['surface_min'];
    }

    if (!empty($criteria['rooms_min'])) {
        $sql .= " AND p.rooms >= :rooms_min";
        $params[':rooms_min'] = $criteria['rooms_min'];
    }
    
    // Optional conditions
    if (!empty($criteria['furnished'])) {
        $furnished = strtolower($criteria['furnished']);
        if ($furnished === 'oui' || $furnished === 'yes') {
            $sql .= " AND p.furnished = 'yes'";
        } else if ($furnished === 'non' || $furnished === 'no') {
            $sql .= " AND p.furnished = 'no'";
        }
    }

    if (!empty($criteria['availability_after'])) {
        $sql .= " AND (p.availability IS NULL OR p.availability >= :availability_after)";
        $params[':availability_after'] = $criteria['availability_after'];
    }

    // Amenities filtering using subquery counting matches
    if (!empty($criteria['amenities']) && is_array($criteria['amenities'])) {
        // Build placeholders like :amenity0, :amenity1
        $amenityPlaceholders = [];
        foreach ($criteria['amenities'] as $index => $amenity) {
            $key = ":amenity" . $index;
            $amenityPlaceholders[] = $key;
            $params[$key] = $amenity;
        }
        
        $placeholdersString = implode(",", $amenityPlaceholders);
        $totalAmenities = count($criteria['amenities']);
        
        $sql .= " AND p.id IN (
            SELECT property_id 
            FROM property_amenities 
            WHERE amenity_name IN ($placeholdersString) 
            GROUP BY property_id 
            HAVING COUNT(DISTINCT amenity_name) = $totalAmenities
        )";
    }

    $sql .= " ORDER BY p.date_ajout DESC LIMIT 5";

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $results = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Format the results for the chat
    $formattedResults = [];
    foreach ($results as $prop) {
        $price = '';
        if ($prop['status'] === 'rent') {
            $period = ($prop['rent_period'] === 'month') ? '/Mois' : '/Jour';
            $price = number_format($prop['rent_price'], 0, ',', ' ') . " MAD $period";
        } else {
            $price = number_format($prop['sale_price'], 0, ',', ' ') . " MAD";
        }
        
        $typeMap = [
            'apartment' => 'Appartement',
            'villa' => 'Villa',
            'riad' => 'Riad',
            'studio' => 'Studio'
        ];
        $displayType = $typeMap[$prop['property_type']] ?? $prop['property_type'];

        // Get amenities for display
        $stmtAmenities = $pdo->prepare("SELECT amenity_name FROM property_amenities WHERE property_id = ?");
        $stmtAmenities->execute([$prop['id']]);
        $propAmenities = $stmtAmenities->fetchAll(PDO::FETCH_COLUMN);
        // format amenities string
        $amenitiesDisplay = !empty($propAmenities) ? implode(', ', $propAmenities) : 'standard';

        $formattedResults[] = [
            'id' => $prop['id'],
            'type' => $displayType,
            'location' => $prop['location'],
            'status' => $prop['status'] === 'rent' ? 'À louer' : 'À vendre',
            'price' => $price,
            'surface' => $prop['surface'] . ' m²',
            'rooms' => $prop['rooms'],
            'bathrooms' => $prop['bathrooms'],
            'floor' => $prop['floor'],
            'furnished' => $prop['furnished'] === 'yes' ? 'Oui' : 'Non',
            'availability' => !empty($prop['availability']) ? $prop['availability'] : 'Immédiatement',
            'amenities' => $amenitiesDisplay,
            'image' => !empty($prop['photo_path']) ? '../uploads/' . $prop['photo_path'] : 'https://via.placeholder.com/400x300?text=No+Image'
        ];
    }

    $blocking = [];
    $suggestions = [];

    if (empty($formattedResults)) {
        // BaseSet: property_type + status
        $sqlBase = "SELECT * FROM properties WHERE property_type = :type AND status = :status";
        $stmtBase = $pdo->prepare($sqlBase);
        $stmtBase->execute([':type' => $criteria['property_type'], ':status' => $criteria['status']]);
        $baseSet = $stmtBase->fetchAll(PDO::FETCH_ASSOC);

        if (empty($baseSet)) {
            $blocking[] = "Type de logement non disponible";
            $suggestions[] = "Choisissez un autre type de logement.";
        } else {
            // Price
            if (!empty($criteria['rent_price_max']) && $criteria['status'] === 'rent') {
                $prices = array_filter(array_column($baseSet, 'rent_price'));
                $minPrice = !empty($prices) ? min($prices) : 0;
                if ($minPrice > 0 && $criteria['rent_price_max'] < $minPrice) {
                    $blocking[] = "Budget trop bas (minimum: $minPrice MAD)";
                    $suggestions[] = "Augmentez votre budget ou choisissez un autre type de logement.";
                }
            }
            if (!empty($criteria['sale_price_max']) && $criteria['status'] === 'sale') {
                $prices = array_filter(array_column($baseSet, 'sale_price'));
                $minPrice = !empty($prices) ? min($prices) : 0;
                if ($minPrice > 0 && $criteria['sale_price_max'] < $minPrice) {
                    $blocking[] = "Budget trop bas (minimum: $minPrice MAD)";
                    $suggestions[] = "Augmentez votre budget ou choisissez un autre type de logement.";
                }
            }
            // Surface
            if (!empty($criteria['surface_min'])) {
                $surfaces = array_filter(array_column($baseSet, 'surface'));
                $maxSurface = !empty($surfaces) ? max($surfaces) : 0;
                if ($maxSurface > 0 && $criteria['surface_min'] > $maxSurface) {
                    $blocking[] = "Surface de " . $criteria['surface_min'] . " m² non disponible";
                    $suggestions[] = "Acceptez une surface plus petite (maximum actuel: $maxSurface m²).";
                }
            }
            // Rooms
            if (!empty($criteria['rooms_min'])) {
                $rooms = array_filter(array_column($baseSet, 'rooms'));
                $maxRooms = !empty($rooms) ? max($rooms) : 0;
                if ($maxRooms > 0 && $criteria['rooms_min'] > $maxRooms) {
                    $blocking[] = $criteria['rooms_min'] . " chambres non disponibles";
                    $suggestions[] = "Acceptez moins de chambres (maximum actuel: $maxRooms).";
                }
            }
            // Furnished
            if (!empty($criteria['furnished'])) {
                $furnishedReq = strtolower($criteria['furnished']);
                $furnishedReqDb = ($furnishedReq === 'oui' || $furnishedReq === 'yes') ? 'yes' : 'no';
                $hasFurnished = false;
                foreach ($baseSet as $b) {
                    if ($b['furnished'] === $furnishedReqDb) $hasFurnished = true;
                }
                if (!$hasFurnished) {
                    $blocking[] = "Meublé ou disponibilité";
                    $suggestions[] = "Modifiez votre critère d'ameublement.";
                }
            }
            // Availability
            if (!empty($criteria['availability_after'])) {
                $hasAvail = false;
                foreach ($baseSet as $b) {
                    if (empty($b['availability']) || $b['availability'] >= $criteria['availability_after']) {
                        $hasAvail = true;
                    }
                }
                if (!$hasAvail) {
                    $blocking[] = "Meublé ou disponibilité";
                    $suggestions[] = "Modifiez votre date de disponibilité.";
                }
            }
            // Amenities
            if (!empty($criteria['amenities']) && is_array($criteria['amenities'])) {
                $baseIds = array_column($baseSet, 'id');
                if (!empty($baseIds)) {
                    $inQuery = implode(',', array_fill(0, count($baseIds), '?'));
                    $stmtAm = $pdo->prepare("SELECT DISTINCT amenity_name FROM property_amenities WHERE property_id IN ($inQuery)");
                    $stmtAm->execute($baseIds);
                    $availableAmenities = $stmtAm->fetchAll(PDO::FETCH_COLUMN);
                    
                    $missingAmenities = [];
                    foreach ($criteria['amenities'] as $am) {
                        if (!in_array($am, $availableAmenities)) {
                            $missingAmenities[] = $am;
                        }
                    }
                    if (!empty($missingAmenities)) {
                        foreach ($missingAmenities as $ma) {
                            $blocking[] = ucfirst($ma) . " non disponible";
                        }
                        $suggestions[] = "Retirez certaines commodités pour trouver un logement disponible.";
                    }
                } else {
                    $blocking[] = "Commodités non disponibles";
                    $suggestions[] = "Retirez certaines commodités pour trouver un logement disponible.";
                }
            }

            if (empty($blocking)) {
                $blocking[] = "Combinaison trop stricte";
                $suggestions[] = "Élargissez plusieurs critères (ex: moins de chambres ou plus de budget).";
            }
        }
        
        $suggestions = array_values(array_unique($suggestions));
    }

    echo json_encode([
        "status" => "success", 
        "data" => $formattedResults,
        "blocking" => $blocking,
        "suggestions" => $suggestions
    ]);

} catch (PDOException $e) {
    echo json_encode(["status" => "error", "message" => "Erreur BDD: " . $e->getMessage()]);
}
