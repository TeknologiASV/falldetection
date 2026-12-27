<?php
require_once __DIR__ . '/../services/ExternalDataService.php';
function api_floors_index($client) { api_external_list('floors', $client); }
