<?php
declare(strict_types=1);

/**
 * Repdoc — shared session store.
 *
 * On the FlyPanel host each vhost's PHP keeps its OWN default
 * session.save_path, so a session created on repdoc.xyz is invisible on
 * tools.repdoc.xyz (and vice versa) even though the repdoc_sid cookie is
 * shared across .repdoc.xyz. Every entry point that starts the repdoc
 * session must therefore pin the same save path BEFORE session_start():
 * src/bootstrap.php (repdoc_session) and standalone starters such as
 * public/captcha.php, which deliberately mirrors the session setup
 * instead of loading the full bootstrap.
 *
 * Sessions live in love/sessions/ — web-denied by the root .htaccess —
 * auto-created with guards on first use. If the folder cannot be
 * created or written, the PHP default is kept as a fallback.
 */
if (!function_exists('repdoc_session_store_init')) {
    function repdoc_session_store_init(): void
    {
        static $done = false;
        if ($done) {
            return;
        }
        $done = true;

        $dir = dirname(__DIR__) . '/love/sessions';
        if (!is_dir($dir)) {
            @mkdir($dir, 0700, true);
            if (is_dir($dir)) {
                @file_put_contents($dir . '/.htaccess', "Require all denied\nDeny from all\n");
                @file_put_contents($dir . '/index.html', '');
            }
        }
        if (is_dir($dir) && is_writable($dir)) {
            @ini_set('session.save_path', $dir);
            @ini_set('session.gc_probability', '1');
            @ini_set('session.gc_divisor', '100');
            @ini_set('session.gc_maxlifetime', '86400');
        }
    }
}
