<?php
declare(strict_types=1);

namespace ChatLab\Chatbot\Model;

use Magento\Framework\App\ResourceConnection;
use Magento\Framework\Stdlib\DateTime\DateTime;

class CustomerTokenStorage
{
    public const TTL_SECONDS = 900;
    private const TABLE = 'chatlab_customer_token';
    private const TOKEN_BYTES = 32;
    private const TOKEN_PATTERN = '/^[a-f0-9]{64}$/D';
    private const SESSION_ID_PATTERN = '/^[A-Za-z0-9._:-]{8,128}$/D';
    private const HASH_ALGORITHM = 'sha256';
    private const DATE_FORMAT = 'Y-m-d H:i:s';

    /**
     * @var ResourceConnection
     */
    private $resource;

    /**
     * @var DateTime
     */
    private $dateTime;

    /**
     * @param ResourceConnection $resource
     * @param DateTime $dateTime
     */
    public function __construct(ResourceConnection $resource, DateTime $dateTime)
    {
        $this->resource = $resource;
        $this->dateTime = $dateTime;
    }

    /**
     * Whether the value has the form of a ChatLab chat session ID.
     *
     * @param string $sessionId
     * @return bool
     */
    public function isValidSessionId(string $sessionId): bool
    {
        return preg_match(self::SESSION_ID_PATTERN, $sessionId) === 1;
    }

    /**
     * New token for the customer and chat session; only its hash is stored, expired tokens are removed.
     *
     * @param int $customerId
     * @param string $sessionId
     * @return string
     */
    public function issue(int $customerId, string $sessionId): string
    {
        $connection = $this->resource->getConnection();
        $table = $this->resource->getTableName(self::TABLE);
        $now = $this->dateTime->gmtTimestamp();
        $token = bin2hex(random_bytes(self::TOKEN_BYTES));
        $connection->delete($table, ['expires_at <= ?' => $this->formatTime($now)]);
        $connection->insert($table, [
            'token_hash' => hash(self::HASH_ALGORITHM, $token),
            'customer_id' => $customerId,
            'session_id' => $sessionId,
            'expires_at' => $this->formatTime($now + self::TTL_SECONDS),
        ]);
        return $token;
    }

    /**
     * Customer ID of an unexpired token issued for this chat session, null for any other token.
     *
     * @param string $token
     * @param string $sessionId
     * @return int|null
     */
    public function findCustomerId(string $token, string $sessionId): ?int
    {
        if (preg_match(self::TOKEN_PATTERN, $token) !== 1 || !$this->isValidSessionId($sessionId)) {
            return null;
        }
        $connection = $this->resource->getConnection();
        $row = $connection->fetchRow(
            $connection->select()
                ->from($this->resource->getTableName(self::TABLE), ['customer_id', 'session_id', 'expires_at'])
                ->where('token_hash = ?', hash(self::HASH_ALGORITHM, $token))
        );
        if (!$row
            || (string) $row['expires_at'] <= $this->formatTime($this->dateTime->gmtTimestamp())
            || !hash_equals((string) $row['session_id'], $sessionId)
        ) {
            return null;
        }
        return (int) $row['customer_id'];
    }

    /**
     * UTC time in the format of the expires_at column.
     *
     * @param int $timestamp
     * @return string
     */
    private function formatTime(int $timestamp): string
    {
        return gmdate(self::DATE_FORMAT, $timestamp);
    }
}
