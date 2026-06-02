<?php

namespace App\Services;

use Exception;

class ImapMailClient
{
    protected $stream = null;
    protected string $host;
    protected int $port;
    protected bool $ssl;
    protected string $email;
    protected string $password;
    protected string $currentFolder = 'INBOX';

    /**
     * Connect to the IMAP server.
     */
    public function connect(string $host, int $port, bool $ssl, string $email, string $password, string $folder = 'INBOX'): self
    {
        $this->host = $host;
        $this->port = $port;
        $this->ssl = $ssl;
        $this->email = $email;
        $this->password = $password;
        $this->currentFolder = $folder;

        $flags = $this->ssl 
            ? config('mailbridge.imap_flags_ssl', '/imap/ssl/novalidate-cert') 
            : config('mailbridge.imap_flags_non_ssl', '/imap/notls');

        // Clean flags to ensure correct slash prefixing
        if ($flags && $flags[0] !== '/') {
            $flags = '/' . $flags;
        }

        // Folder name needs modified UTF-7 encoding for IMAP server
        $encodedFolder = $this->encodeFolderName($folder);
        $connectionString = sprintf('{%s:%d%s}%s', $this->host, $this->port, $flags, $encodedFolder);

        // Set timeouts for connection and reading to avoid hanging on network drops
        if (function_exists('imap_timeout')) {
            imap_timeout(IMAP_OPENTIMEOUT, 30);
            imap_timeout(IMAP_READTIMEOUT, 30);
            imap_timeout(IMAP_WRITETIMEOUT, 30);
        }

        // Turn off PHP errors temporarily to catch connection failure clean
        $oldErrorReporting = error_reporting(0);
        
        try {
            $this->stream = imap_open($connectionString, $this->email, $this->password, OP_HALFOPEN);
            if ($this->stream && $folder !== '') {
                $reopened = imap_reopen($this->stream, $connectionString);
                if (!$reopened) {
                    $errors = imap_errors();
                    $errorMsg = is_array($errors) ? implode('; ', $errors) : 'Failed to reopen folder ' . $folder;
                    throw new Exception($errorMsg);
                }
            }
        } catch (Exception $e) {
            error_reporting($oldErrorReporting);
            $errors = imap_errors();
            $imapError = is_array($errors) ? implode('; ', $errors) : '';
            throw new Exception("IMAP Connection failed: " . $e->getMessage() . " (" . $imapError . ")");
        } finally {
            error_reporting($oldErrorReporting);
        }

        if (!$this->stream) {
            $errors = imap_errors();
            $errorMsg = is_array($errors) ? implode('; ', $errors) : 'Unknown IMAP connection error';
            throw new Exception("IMAP Connection failed: " . $errorMsg);
        }

        return $this;
    }

    /**
     * Reconnect to a different folder.
     */
    public function reconnect(string $folder): self
    {
        if (!$this->stream) {
            return $this->connect($this->host, $this->port, $this->ssl, $this->email, $this->password, $folder);
        }

        $flags = $this->ssl 
            ? config('mailbridge.imap_flags_ssl', '/imap/ssl/novalidate-cert') 
            : config('mailbridge.imap_flags_non_ssl', '/imap/notls');

        if ($flags && $flags[0] !== '/') {
            $flags = '/' . $flags;
        }

        $encodedFolder = $this->encodeFolderName($folder);
        $connectionString = sprintf('{%s:%d%s}%s', $this->host, $this->port, $flags, $encodedFolder);

        $oldErrorReporting = error_reporting(0);
        try {
            $reopened = imap_reopen($this->stream, $connectionString);
            if (!$reopened) {
                $errors = imap_errors();
                $errorMsg = is_array($errors) ? implode('; ', $errors) : 'Failed to reopen folder';
                throw new Exception($errorMsg);
            }
            $this->currentFolder = $folder;
        } catch (Exception $e) {
            error_reporting($oldErrorReporting);
            // If reopen fails, try fresh connect
            return $this->connect($this->host, $this->port, $this->ssl, $this->email, $this->password, $folder);
        } finally {
            error_reporting($oldErrorReporting);
        }

        return $this;
    }

    /**
     * List all folders/mailboxes on the server.
     */
    public function listFolders(): array
    {
        if (!$this->stream) {
            throw new Exception("IMAP stream not open.");
        }

        $flags = $this->ssl 
            ? config('mailbridge.imap_flags_ssl', '/imap/ssl/novalidate-cert') 
            : config('mailbridge.imap_flags_non_ssl', '/imap/notls');

        if ($flags && $flags[0] !== '/') {
            $flags = '/' . $flags;
        }

        $pattern = sprintf('{%s:%d%s}*', $this->host, $this->port, $flags);
        
        $list = imap_getmailboxes($this->stream, $pattern, '*');
        if (!is_array($list)) {
            $list = imap_list($this->stream, $pattern, '*');
            if (!is_array($list)) {
                return [];
            }
            // If plain list of strings
            $folders = [];
            foreach ($list as $item) {
                $decoded = $this->cleanFolderName($item);
                if ($decoded !== '') {
                    $folders[] = $decoded;
                }
            }
            return $folders;
        }

        $folders = [];
        foreach ($list as $item) {
            $decoded = $this->cleanFolderName($item->name);
            if ($decoded !== '') {
                $folders[] = $decoded;
            }
        }

        return $folders;
    }

    /**
     * Check if a folder exists.
     */
    public function folderExists(string $folder): bool
    {
        $folders = $this->listFolders();
        return in_array($folder, $folders, true);
    }

    /**
     * Create a folder on the server.
     */
    public function createFolder(string $folder): bool
    {
        if (!$this->stream) {
            throw new Exception("IMAP stream not open.");
        }

        $flags = $this->ssl 
            ? config('mailbridge.imap_flags_ssl', '/imap/ssl/novalidate-cert') 
            : config('mailbridge.imap_flags_non_ssl', '/imap/notls');

        if ($flags && $flags[0] !== '/') {
            $flags = '/' . $flags;
        }

        $encodedFolder = $this->encodeFolderName($folder);
        $mailbox = sprintf('{%s:%d%s}%s', $this->host, $this->port, $flags, $encodedFolder);

        $oldErrorReporting = error_reporting(0);
        try {
            $result = imap_createmailbox($this->stream, $mailbox);
            // Clear errors from stack
            imap_errors();
            return $result;
        } catch (Exception $e) {
            error_reporting($oldErrorReporting);
            return false;
        } finally {
            error_reporting($oldErrorReporting);
        }
    }

    /**
     * Get all message UIDs from a folder.
     */
    public function getMessageUids(string $folder): array
    {
        $this->reconnect($folder);

        $oldErrorReporting = error_reporting(0);
        try {
            $uids = imap_search($this->stream, 'ALL', SE_UID);
            imap_errors(); // Clear error buffer
            return is_array($uids) ? $uids : [];
        } catch (Exception $e) {
            error_reporting($oldErrorReporting);
            return [];
        } finally {
            error_reporting($oldErrorReporting);
        }
    }

    /**
     * Get Message-ID header from a message by UID.
     */
    public function getMessageIdByUid(string $uid): ?string
    {
        if (!$this->stream) {
            throw new Exception("IMAP stream not open.");
        }

        $oldErrorReporting = error_reporting(0);
        try {
            $header = imap_fetchheader($this->stream, $uid, FT_UID);
            imap_errors(); // clear buffer
            if (!$header) {
                return null;
            }

            // Extract Message-ID header case-insensitively
            if (preg_match('/^Message-ID:\s*(<[^>]+>)/mi', $header, $matches)) {
                return trim($matches[1]);
            }
        } catch (Exception $e) {
            // Ignore
        } finally {
            error_reporting($oldErrorReporting);
        }

        return null;
    }

    /**
     * Get complete raw email content (headers and body) by UID.
     */
    public function getRawMessageByUid(string $uid): string
    {
        if (!$this->stream) {
            throw new Exception("IMAP stream not open.");
        }

        $oldErrorReporting = error_reporting(0);
        try {
            // Retrieve entire RFC822 raw message source
            $raw = imap_fetchbody($this->stream, $uid, "", FT_UID | FT_PEEK);
            $errors = imap_errors(); // clear buffer
            
            if ($raw === false || $raw === '') {
                $errorMsg = is_array($errors) ? implode('; ', $errors) : 'No content retrieved';
                throw new Exception("Failed to fetch raw message: " . $errorMsg);
            }
            return $raw;
        } finally {
            error_reporting($oldErrorReporting);
        }
    }

    /**
     * Append a raw email message to a folder.
     */
    public function appendRawMessage(string $folder, string $rawMessage): bool
    {
        if (!$this->stream) {
            throw new Exception("IMAP stream not open.");
        }

        $flags = $this->ssl 
            ? config('mailbridge.imap_flags_ssl', '/imap/ssl/novalidate-cert') 
            : config('mailbridge.imap_flags_non_ssl', '/imap/notls');

        if ($flags && $flags[0] !== '/') {
            $flags = '/' . $flags;
        }

        $encodedFolder = $this->encodeFolderName($folder);
        $mailbox = sprintf('{%s:%d%s}%s', $this->host, $this->port, $flags, $encodedFolder);

        $oldErrorReporting = error_reporting(0);
        try {
            $result = imap_append($this->stream, $mailbox, $rawMessage);
            $errors = imap_errors(); // clear buffer
            
            if (!$result) {
                $errorMsg = is_array($errors) ? implode('; ', $errors) : 'Unknown append error';
                throw new Exception("imap_append failed: " . $errorMsg);
            }
            return $result;
        } catch (Exception $e) {
            error_reporting($oldErrorReporting);
            throw new Exception("Append message failed: " . $e->getMessage());
        } finally {
            error_reporting($oldErrorReporting);
        }
    }

    /**
     * Close the connection.
     */
    public function close(): void
    {
        if ($this->stream) {
            $oldErrorReporting = error_reporting(0);
            try {
                imap_close($this->stream, CL_EXPUNGE);
                imap_errors(); // clean error buffer
            } catch (Exception $e) {
                // Ignore
            } finally {
                error_reporting($oldErrorReporting);
                $this->stream = null;
            }
        }
    }

    /**
     * Clean full mailbox path (remove host/flags prefix) and decode UTF-7.
     */
    protected function cleanFolderName(string $mailboxName): string
    {
        // Strip out the server prefix like {mail.domain.com:993/imap/ssl}
        if (preg_match('/^\{[^}]+\}(.*)$/', $mailboxName, $matches)) {
            $folder = $matches[1];
        } else {
            $folder = $mailboxName;
        }

        // Decode from modified UTF-7 (imap_utf7_decode is standard in PHP)
        if (function_exists('imap_utf7_decode')) {
            $folder = imap_utf7_decode($folder);
        }

        return $folder;
    }

    /**
     * Encode folder name to modified UTF-7 if required.
     */
    protected function encodeFolderName(string $folderName): string
    {
        if (function_exists('imap_utf7_encode')) {
            return imap_utf7_encode($folderName);
        }
        return $folderName;
    }

    public function __destruct()
    {
        $this->close();
    }
}
