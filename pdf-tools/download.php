<?php
declare(strict_types=1);

/**
 * Public Pdf Tools — result download. The job token in the URL is the
 * only credential (guests have no account); see pdf_pub_send_download().
 */

require_once dirname(__DIR__) . '/src/bootstrap.php';
require_once dirname(__DIR__) . '/src/pdf_tools.php';
require_once dirname(__DIR__) . '/src/pdf_tools_public.php';

pdf_pub_send_download(
    (string) ($_GET['job'] ?? ''),
    (string) ($_GET['t'] ?? '')
);
