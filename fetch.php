<?php
header("Content-Type: application/json");

$accountID = "alaoui";
$deviceIDs = ['5977125','5976313','5977223','5976549','5977127','1101584482','1102678968','1102688072'];

$allData = [];

foreach($deviceIDs as $cid){

    $url = "https://gis3-app.geo4net.com/geo4netMobile/get_position.php?accountID=$accountID&CID=$cid";

    $ch = curl_init($url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_TIMEOUT, 15);
    $response = curl_exec($ch);

    if(curl_errno($ch)){
        curl_close($ch);
        continue; // ignore device si erreur
    }

    curl_close($ch);

    $data = json_decode($response,true);

    if(isset($data['success']) && $data['success']==1 && isset($data['position'])){
        foreach($data['position'] as $vehicle){
            if(isset($vehicle['latitude']) && isset($vehicle['longitude'])){
                $vehicle['deviceID'] = $cid;
                $allData[] = $vehicle;
            }
        }
    }
}

echo json_encode($allData, JSON_UNESCAPED_SLASHES);
