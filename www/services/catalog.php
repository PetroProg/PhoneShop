<?php

function getCatalogProducts(PDO $db, array $query): array
{
    $sql = "SELECT
                t_produit.produit_id,
                t_produit.nom,
                t_produit.prix,
                t_produit.quantite AS quantite,
                t_image.url,
                MAX(v_storage.valeur) AS storage_value,
                GROUP_CONCAT(DISTINCT CASE WHEN a.nom = 'Color' THEN v.valeur END SEPARATOR ', ') AS colors_list,
                GROUP_CONCAT(DISTINCT CASE WHEN a.nom = 'Color' THEN v.valeur_id END SEPARATOR ', ') AS colors_ids
            FROM t_produit
            LEFT JOIN t_image ON t_produit.produit_id = t_image.produit_fk
            LEFT JOIN t_produit_attribut pa ON t_produit.produit_id = pa.produit_fk
            LEFT JOIN t_valeur v ON pa.valeur_fk = v.valeur_id
            LEFT JOIN t_attribut a ON v.attribut_fk = a.attribut_id AND a.nom = 'Color'
            LEFT JOIN t_produit_attribut pa_storage ON t_produit.produit_id = pa_storage.produit_fk
            LEFT JOIN t_valeur v_storage ON pa_storage.valeur_fk = v_storage.valeur_id AND v_storage.attribut_fk = 2";

    $conditions = ["1=1"];
    $params = [];

    $brandMap = [
        'iPhone' => 1,
        'Samsung' => 2,
        'Xiaomi' => 3,
        'Google' => 4,
        'OnePlus' => 5,
        'Nothing' => 6,
    ];

    $selectedBrands = [];
    foreach ($brandMap as $brandName => $brandId) {
        if (isset($query[$brandName])) {
            $selectedBrands[] = $brandId;
        }
    }

    if (!empty($selectedBrands)) {
        $placeholders = implode(',', array_fill(0, count($selectedBrands), '?'));
        $conditions[] = "t_produit.categorie_fk IN ($placeholders)";
        $params = array_merge($params, $selectedBrands);
    }

    if (isset($query['couleurs']) && is_array($query['couleurs']) && !empty($query['couleurs'])) {
        $selectedColors = $query['couleurs'];
        $colorPlaceholders = implode(',', array_fill(0, count($selectedColors), '?'));

        $conditions[] = "t_produit.produit_id IN (
            SELECT t_produit_attribut.produit_fk
            FROM t_produit_attribut
            INNER JOIN t_valeur ON t_produit_attribut.valeur_fk = t_valeur.valeur_id
            INNER JOIN t_attribut ON t_valeur.attribut_fk = t_attribut.attribut_id
            WHERE t_attribut.nom = 'Color' AND t_valeur.valeur IN ($colorPlaceholders)
        )";

        foreach ($selectedColors as $color) {
            $params[] = $color;
        }
    }

    $search = '';
    if (!empty($query['search'])) {
        $userInput = trim((string)$query['search']);
        $closestMatch = '';
        $highestSim = 0;

        foreach (array_keys($brandMap) as $brand) {
            similar_text(strtolower($userInput), strtolower($brand), $percent);
            if ($percent > $highestSim) {
                $highestSim = $percent;
                $closestMatch = $brand;
            }
        }

        if ($highestSim > 50 && isset($brandMap[$closestMatch])) {
            $search = $closestMatch;
            $selectedBrands[] = $brandMap[$closestMatch];
            $placeholders = implode(',', array_fill(0, count($selectedBrands), '?'));
            $conditions[] = "t_produit.categorie_fk IN ($placeholders)";
            $params = array_merge($params, $selectedBrands);
        } else {
            $conditions[] = "t_produit.nom LIKE ?";
            $params[] = "%" . $userInput . "%";
            $search = $userInput;
        }
    }

    if (isset($query['dispo'])) {
        switch ($query['dispo']) {
            case 'en_stock':
                $conditions[] = "t_produit.quantite > 5";
                break;
            case 'bientot':
                $conditions[] = "t_produit.quantite = 0";
                break;
            case 'epuise':
                $conditions[] = "t_produit.quantite > 0 AND t_produit.quantite < 5";
                break;
        }
    }

    if (isset($query['storage']) && is_array($query['storage']) && !empty($query['storage'])) {
        $selectedStorages = $query['storage'];
        $placeholders = implode(',', array_fill(0, count($selectedStorages), '?'));
        $conditions[] = "v_storage.valeur IN ($placeholders)";
        $params = array_merge($params, $selectedStorages);
    }

    if (isset($query['price_min']) && $query['price_min'] !== '') {
        $conditions[] = "t_produit.prix >= ?";
        $params[] = (float)$query['price_min'];
    }

    if (isset($query['price_max']) && $query['price_max'] !== '') {
        $conditions[] = "t_produit.prix <= ?";
        $params[] = (float)$query['price_max'];
    }

    if (!empty($conditions)) {
        $sql .= " WHERE " . implode(" AND ", $conditions);
    }

    $sql .= " GROUP BY t_produit.produit_id";
    $sql .= " ORDER BY CAST(MAX(v_storage.valeur) AS UNSIGNED) ASC, t_produit.nom ASC";

    $stmt = $db->prepare($sql);
    $stmt->execute($params);

    return [
        'products' => $stmt->fetchAll(PDO::FETCH_ASSOC),
        'search' => $search,
    ];
}
