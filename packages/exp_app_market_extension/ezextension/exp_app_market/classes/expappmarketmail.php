<?php
/**
 * File containing the expAppMarketMail, expAppMarketQueueHandler and expAppMarketSupport classes.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x. All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package exp_app_market
 */

/**
 * The store's mail (receipts, license keys, renewal reminders, refund news), table expmkt_mail. [Mail] Transport:
 *
 *   expqueue   the default (final 15): a job appmarket.mail of extension/expqueue sends it, with retries; the job's
 *              payload carries only the mail's id, so no key ever shows on the queue's pages
 *   site       the site's normal mail transport, at once
 *
 * A sensitive mail (one with a license key) loses its body once it is sent; until then it is only in this table.
 */
class expAppMarketMail extends expAppMarketObject
{
    /** @var array[]|null the tests collect mail here instead of sending */
    public static $sent = null;

    public static function definition()
    {
        return self::tableDefinition( 'expmkt_mail', __CLASS__ );
    }

    public static function send( $to, $subject, $body, $sensitive = false )
    {
        if ( !filter_var( (string) $to, FILTER_VALIDATE_EMAIL ) )
            return null;
        $mail = new self( array( 'recipient' => (string) $to, 'subject' => mb_substr( (string) $subject, 0, 255 ), 'body' => (string) $body,
                                 'is_sensitive' => $sensitive ? 1 : 0, 'state' => 'queued' ) );
        $mail->save();
        $transport = strtolower( (string) expAppMarket::setting( 'Mail', 'Transport', 'expqueue' ) );
        if ( $transport === 'expqueue' && class_exists( 'expQueue' ) )
        {
            try
            {
                $job = expQueue::enqueue( 'appmarket.mail', array( 'mail' => (int) $mail->attribute( 'id' ) ),
                                          array( 'idempotency_key' => 'appmarket-mail-' . (int) $mail->attribute( 'id' ) ) );
                $mail->setAttribute( 'job_id', (int) $job->attribute( 'id' ) );
                $mail->save();
                return $mail;
            }
            catch ( Exception $e )
            {
                eZDebug::writeWarning( 'exp_app_market: the mail queue refused the job, sending directly: ' . $e->getMessage(), __METHOD__ );
            }
        }
        $mail->deliver();
        return $mail;
    }

    /** Sends the mail now. @return bool */
    public function deliver()
    {
        if ( $this->attribute( 'state' ) === 'sent' )
            return true;
        $this->setAttribute( 'attempts', (int) $this->attribute( 'attempts' ) + 1 );
        $ok = false;
        $error = '';
        if ( is_array( self::$sent ) )
        {
            self::$sent[] = array( 'to' => $this->attribute( 'recipient' ), 'subject' => $this->attribute( 'subject' ), 'body' => $this->attribute( 'body' ) );
            $ok = true;
        }
        else
        {
            $ini = eZINI::instance();
            $mail = new eZMail();
            $sender = (string) expAppMarket::setting( 'Mail', 'Sender', '' );
            if ( $sender === '' )
                $sender = $ini->variable( 'MailSettings', 'EmailSender' ) ?: $ini->variable( 'MailSettings', 'AdminEmail' );
            $mail->setSender( $sender, expAppMarket::storeName() );
            $mail->setReceiver( (string) $this->attribute( 'recipient' ) );
            $mail->setSubject( (string) $this->attribute( 'subject' ) );
            $mail->setBody( (string) $this->attribute( 'body' ) );
            $ok = (bool) eZMailTransport::send( $mail );
            if ( !$ok )
                $error = 'the mail transport refused the mail';
        }
        $this->setAttribute( 'state', $ok ? 'sent' : 'failed' );
        $this->setAttribute( 'last_error', $error );
        if ( $ok )
        {
            $this->setAttribute( 'sent', expAppMarket::now() );
            if ( (int) $this->attribute( 'is_sensitive' ) )
                $this->setAttribute( 'body', '(removed after sending: it held a license key)' );
        }
        $this->save();
        return $ok;
    }
}

/**
 * appmarket.mail: sends one mail of the outbox (expqueue retries a failure).
 */
class expAppMarketQueueHandler extends expQueueHandlerBase
{
    public function validate( array $payload )
    {
        return empty( $payload['mail'] ) ? 'mail (the id of the mail) is required' : null;
    }

    public function run( expQueueJob $job, expQueueContext $context )
    {
        $payload = $job->payloadArray();
        $mail = expAppMarketMail::fetch( (int) $payload['mail'] );
        if ( !$mail )
            return array( 'ok' => true, 'skipped' => 'the mail is gone' );
        if ( !$mail->deliver() )
            throw new expQueueRetryableException( 'The mail was not sent: ' . $mail->attribute( 'last_error' ) );
        return array( 'ok' => true, 'mail' => (int) $mail->attribute( 'id' ) );
    }

    public function describe( expQueueJob $job )
    {
        $payload = $job->payloadArray();
        return 'App Market: mail ' . (int) ( $payload['mail'] ?? 0 );
    }
}

/**
 * Support of the store (decision 12, follow-up 18): each store runs its own ticketsystem, and sellers answer their own
 * queues there; mail to the seller; the Katalyst client area links to the same tickets. Without ticketsystem the
 * market still mails.
 */
class expAppMarketSupport
{
    protected static function auto()
    {
        if ( !expAppMarket::booted() || !class_exists( 'ticketsystemAutoTicket' ) )
            return null;
        $auto = new ticketsystemAutoTicket();
        return $auto->enabled() ? $auto : null;
    }

    /** @return int the ticket id of a refund request (a customer ticket of the buyer), 0 without ticketsystem */
    public static function refundTicket( expAppMarketRefund $refund, expAppMarketPurchase $purchase )
    {
        $auto = self::auto();
        if ( !$auto || !class_exists( 'ticketsystemAccount' ) )
            return 0;
        $buyer = (int) $purchase->attribute( 'buyer_id' );
        $account = ( new ticketsystemAccount() )->keyFor( $buyer );
        $app = $purchase->app();
        $r = $auto->raiseForCustomer( 'appmarket-refund-' . (int) $refund->attribute( 'id' ), $buyer, $account,
                                      'Refund request: ' . ( $app ? $app->attribute( 'title' ) : 'purchase ' . (int) $purchase->attribute( 'id' ) ),
                                      'Reason: ' . $refund->attribute( 'reason_type' ) . "\n\n" . $refund->attribute( 'reason' )
                                      . "\n\nThe seller answers within " . expAppMarket::sellerRefundDays() . ' days; after that the store decides.' );
        return !empty( $r['ticket'] ) ? (int) $r['ticket']->attribute( 'id' ) : 0;
    }

    /** An internal ticket for the store's staff (the review queue, escalated refunds, crypto refunds to send). */
    public static function staffTicket( $key, $subject, $body )
    {
        $auto = self::auto();
        if ( !$auto )
            return 0;
        $r = $auto->raise( $key, $subject, $body, array( 'category' => (string) expAppMarket::setting( 'Support', 'StaffQueue', '' ) ) );
        return !empty( $r['ticket'] ) ? (int) $r['ticket']->attribute( 'id' ) : 0;
    }

    public static function userEmail( $userID )
    {
        if ( !expAppMarket::booted() )
            return '';
        $user = eZUser::fetch( (int) $userID );
        return $user ? (string) $user->attribute( 'email' ) : '';
    }

    public static function notifyBuyer( $userID, $subject, $body, $sensitive = false )
    {
        return expAppMarketMail::send( self::userEmail( $userID ), expAppMarket::storeName() . ': ' . $subject, $body, $sensitive );
    }

    public static function notifySeller( expAppMarketPurchase $purchase, $subject, $body )
    {
        $seller = expAppMarketSeller::fetch( (int) $purchase->attribute( 'seller_id' ) );
        if ( !$seller )
            return null;
        $to = (string) $seller->attribute( 'email' ) ?: self::userEmail( (int) $seller->attribute( 'user_id' ) );
        return expAppMarketMail::send( $to, expAppMarket::storeName() . ': ' . $subject, $body );
    }
}
