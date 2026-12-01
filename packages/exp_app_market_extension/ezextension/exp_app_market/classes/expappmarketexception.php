<?php
/**
 * File containing the expAppMarketException class.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x. All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package exp_app_market
 */

/**
 * A failure the market can tell its user about (the message is shown as it is; never a secret in it). The code is an
 * HTTP status for the API and webhook views (400 when none).
 */
class expAppMarketException extends RuntimeException
{
    public function status()
    {
        $code = (int) $this->getCode();
        return $code >= 400 && $code < 600 ? $code : 400;
    }
}
