<?php

namespace App\Log;

use CodeIgniter\Log\Handlers\BaseHandler;
use Throwable;

class ErrorEmailHandler extends BaseHandler
{
    private static bool $sending = false;

    public function handle($level, $message): bool
    {
        if (self::$sending) {
            return true;
        }

        self::$sending = true;

        try {
            $email = service('email', null, false);
            $email->setTo('hallo@adlix.de');
            $email->setSubject('IFR Award application error');
            $email->setMailType('text');
            $email->setMessage(strtoupper($level) . "\n\n" . $message);

            if (! $email->send()) {
                error_log('Could not send IFR Award error notification.');
            }
        } catch (Throwable $exception) {
            error_log('Could not send IFR Award error notification: ' . $exception->getMessage());
        } finally {
            self::$sending = false;
        }

        return true;
    }
}
