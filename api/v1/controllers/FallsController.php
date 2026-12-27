<?php
require_once __DIR__ . '/../services/ExternalDataService.php';
function api_falls_index($client) { api_external_list('falls', $client); }
