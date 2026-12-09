<?php
// Module 8, Audit log: the Platform Administrator views the log of the whole platform,
// and can narrow it to one SME or to platform actions (tenant and module changes).
declare(strict_types=1);
require __DIR__ . '/../includes/bootstrap.php';
require_role([ROLE_PLATFORM_ADMIN]);

$tenants = query('SELECT tenant_id, name FROM tenant ORDER BY name')->fetchAll(PDO::FETCH_KEY_PAIR);
$filters = audit_filters($_GET, $tenants); // an SME id must be one of the registered SMEs
$result  = audit_page($filters, null);

page_start('Audit log', 'audit', 'Everything recorded across ShieldLearn');
audit_view('platform/audit.php', $filters, $result, $tenants);
page_end();
