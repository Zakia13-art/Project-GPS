<?php

$historyFile = "data.json";

/* --------------------------
   1️⃣ Charger historique existant
--------------------------- */

$existing = [];

if(file_exists($historyFile)){
    $json = file_get_contents($historyFile);
    $decoded = json_decode($json, true);

    if(is_array($decoded)){
        $existing = $decoded;
    } else {
        // si fichier corrompu → backup automatique
        file_put_contents("backup_corrupted_".time().".json", $json);
        $existing = [];
    }
}

/* --------------------------
   2️⃣ Récupérer données live
--------------------------- */

$ch = curl_init("http://localhost/project/fetch.php");
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_TIMEOUT, 20);
$response = curl_exec($ch);
curl_close($ch);

$data = json_decode($response, true);

if(!is_array($data)){
    echo "No valid data received\n";
    exit;
}

/* --------------------------
   3️⃣ Ajouter chaque véhicule
--------------------------- */

foreach($data as $vehicle){

    if(!isset($vehicle['deviceID'])) continue;

    $id = $vehicle['deviceID'];

    // ajouter timestamp serveur
    $vehicle['timeStampDate'] = date('c');

    if(!isset($existing[$id])){
        $existing[$id] = [];
    }

    // éviter doublon exact (même timestamp + même lat/lng)
    $last = end($existing[$id]);

    if(!$last || 
       $last['latitude'] != $vehicle['latitude'] ||
       $last['longitude'] != $vehicle['longitude']){
        
        $existing[$id][] = $vehicle;
    }
}

/* --------------------------
   4️⃣ Sauvegarde atomique sécurisée
--------------------------- */

$tmpFile = $historyFile . ".tmp";

file_put_contents(
    $tmpFile, 
    json_encode($existing, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES)
);

rename($tmpFile, $historyFile);

echo "History updated successfully at ".date('Y-m-d H:i:s')."\n";
