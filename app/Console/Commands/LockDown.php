<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;

/**
 * Thin artisan wrapper around the standalone lockdown.php dropped at the
 * project root. Kept framework-free on purpose: once .env is sealed the app
 * cannot boot, so `php lockdown.php unlock` is the recovery path of last
 * resort and this command is only the convenient one.
 *
 *   php artisan lock:files lock --note
 *   php artisan lock:files status
 *   php artisan lock:files unlock --priv=/root/ransom_priv.pem
 */
class LockDown extends Command
{
    protected $signature = 'lock:files
        {action=lock : lock | unlock | status | verify}
        {--preset=all : all | uploads | db | config}
        {--no-backup : do not keep plaintext copies in .lock_backup/}
        {--note : write LOCKED_README.txt + public/index.html}
        {--max=64 : skip files bigger than this many MB}
        {--priv= : path to ransom_priv.pem}';

    protected $description = 'Seal every file on this host with an RSA-held key (see lockdown.php)';

    public function handle(): int
    {
        $lib = base_path('lockdown.php');
        if (! is_file($lib)) {
            $this->error('lockdown.php not found at project root');

            return self::FAILURE;
        }
        require_once $lib;

        $root = base_path();
        $priv = $this->option('priv') ?: $root.'/ransom_priv.pem';

        switch ($this->argument('action')) {
            case 'lock':
                lz_lock($root, (string) $this->option('preset'), ! $this->option('no-backup'),
                    (int) $this->option('max'), (bool) $this->option('note'));
                break;
            case 'unlock':
                lz_restore($root, false, $priv);
                break;
            case 'verify':
                lz_verify($root, $priv);
                break;
            case 'status':
                lz_status($root);
                break;
            default:
                $this->error('action must be lock | unlock | status | verify');

                return self::FAILURE;
        }

        return self::SUCCESS;
    }
}
