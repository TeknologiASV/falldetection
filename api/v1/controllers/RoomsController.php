<?php
require_once __DIR__ . '/../services/ExternalDataService.php';
function api_rooms_index($client) { api_external_list('rooms', $client); }
