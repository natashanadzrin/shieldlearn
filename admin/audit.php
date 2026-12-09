<?php
// Module 8, Audit log: the SME Administrator views their own tenant's log.
declare(strict_types=1);
require __DIR__ . '/../includes/bootstrap.php';
require_role([ROLE_SME_ADMIN]);

// SECURITY (tenant separation): the tenant comes from the session and is always applied.
// There is no tenant filter on this page; a "tenant" value in the URL is ignored.
$filters = audit_filters($_GET);
$result  = audit_page($filters, current_tenant_id());

page_start('Audit log', 'audit', 'Logins and account changes in your organisation');
audit_view('admin/audit.php', $filters, $result, null);
page_end();
