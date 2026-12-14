<?php

namespace Modules\Wiki\Support;

/**
 * Named provider config + service-account key on a FreeScout mailbox.
 * Reuses TeamConnection meta shape and validation.
 */
class MailboxConnection
{
    /**
     * @param int $id
     * @return \App\Mailbox|null
     */
    public static function find($id)
    {
        $id = (int) $id;
        if ($id <= 0 || !class_exists('\App\Mailbox')) {
            return null;
        }

        return \App\Mailbox::find($id);
    }

    /**
     * @param \App\Mailbox|null $mailbox
     * @return array|null
     */
    public static function get($mailbox)
    {
        return TeamConnection::get($mailbox);
    }

    /**
     * @param \App\Mailbox $mailbox
     * @param array $data
     * @return true|string
     */
    public static function save($mailbox, #[\SensitiveParameter] array $data)
    {
        return TeamConnection::save($mailbox, $data);
    }

    /**
     * @param \App\Mailbox|null $mailbox
     * @return bool
     */
    public static function clear($mailbox)
    {
        return TeamConnection::clear($mailbox);
    }

    /**
     * @param array|null $connection
     * @return array|null
     */
    public static function publicView(#[\SensitiveParameter] $connection)
    {
        return TeamConnection::publicView($connection);
    }
}
