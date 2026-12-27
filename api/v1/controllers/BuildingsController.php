<?php
require_once __DIR__ . '/../services/ExternalDataService.php';
function api_buildings_index($client) { api_external_list('buildings', $client); }
