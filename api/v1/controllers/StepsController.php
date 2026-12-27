<?php
require_once __DIR__ . '/../services/ExternalDataService.php';
function api_steps_index($client) { api_external_list('steps', $client); }
