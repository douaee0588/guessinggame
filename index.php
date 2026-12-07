<?php
declare(strict_types=1);
require_once __DIR__ . '/backend/business_publication.php';

// Historical home URL; the central controller enforces publication and lifecycle rules.
$_GET['business'] = business_site_legacy_workspaces_public_id();
require __DIR__ . '/site.php';
