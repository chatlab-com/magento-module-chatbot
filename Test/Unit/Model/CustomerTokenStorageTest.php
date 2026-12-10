<?php
declare(strict_types=1);

namespace ChatLab\Chatbot\Test\Unit\Model;

use ChatLab\Chatbot\Model\CustomerTokenStorage;
use Magento\Framework\App\ResourceConnection;
use Magento\Framework\DB\Adapter\AdapterInterface;
use Magento\Framework\DB\Select;
use Magento\Framework\Stdlib\DateTime\DateTime;
use PHPUnit\Framework\Attributes\AllowMockObjectsWithoutExpectations;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;

#[AllowMockObjectsWithoutExpectations]
class CustomerTokenStorageTest extends TestCase
{
    private const NOW = 1796774400;
    private const TABLE = 'm2_chatlab_customer_token';
    private const SESSION_ID = 'cs_7f3a9c21-4b0e';
    private const TOKEN = '9b2f0c6e1d4a8b7c3e5f60718293a4b5c6d7e8f9012345678abcdef012345678';
    private const TOKEN_HASH = '3957aa71496bc8b6737fcd8e9555a3d16e3e866ac8d138830592a95856ce84e1';

    /**
     * @var AdapterInterface&MockObject
     */
    private $connection;

    /**
     * @var ResourceConnection&MockObject
     */
    private $resource;

    /**
     * @var CustomerTokenStorage
     */
    private $storage;

    protected function setUp(): void
    {
        $this->connection = $this->createMock(AdapterInterface::class);
        $this->resource = $this->createMock(ResourceConnection::class);
        $this->resource->method('getConnection')->willReturn($this->connection);
        $this->resource->method('getTableName')->willReturnMap([['chatlab_customer_token', 'default', self::TABLE]]);
        $dateTime = $this->createStub(DateTime::class);
        $dateTime->method('gmtTimestamp')->willReturn(self::NOW);
        $this->storage = new CustomerTokenStorage($this->resource, $dateTime);
    }

    public function testIssueStoresOnlyHashOfTokenForFifteenMinutes(): void
    {
        $inserted = [];
        $this->connection->expects($this->once())->method('insert')->willReturnCallback(
            static function (string $table, array $row) use (&$inserted): int {
                $inserted[$table] = $row;
                return 1;
            }
        );

        $token = $this->storage->issue(42, self::SESSION_ID);

        $this->assertMatchesRegularExpression('/^[a-f0-9]{64}$/', $token);
        $this->assertSame(
            [
                self::TABLE => [
                    'token_hash' => hash('sha256', $token),
                    'customer_id' => 42,
                    'session_id' => self::SESSION_ID,
                    'expires_at' => '2026-12-09 00:15:00',
                ],
            ],
            $inserted
        );
    }

    public function testIssueRemovesExpiredTokens(): void
    {
        $this->connection->expects($this->once())->method('delete')
            ->with(self::TABLE, ['expires_at <= ?' => '2026-12-09 00:00:00']);

        $this->storage->issue(42, self::SESSION_ID);
    }

    public function testIssueGivesNewTokenEachTime(): void
    {
        $this->assertNotSame(
            $this->storage->issue(42, self::SESSION_ID),
            $this->storage->issue(42, self::SESSION_ID)
        );
    }

    public function testFindsCustomerOfTokenIssuedForSession(): void
    {
        $this->storedRow(
            ['customer_id' => '42', 'session_id' => self::SESSION_ID, 'expires_at' => '2026-12-09 00:00:01']
        );

        $this->assertSame(42, $this->storage->findCustomerId(self::TOKEN, self::SESSION_ID));
    }

    public function testRefusesTokenIssuedForOtherSession(): void
    {
        $this->storedRow(
            ['customer_id' => '42', 'session_id' => 'cs_other-session', 'expires_at' => '2026-12-09 00:10:00']
        );

        $this->assertNull($this->storage->findCustomerId(self::TOKEN, self::SESSION_ID));
    }

    public function testRefusesExpiredToken(): void
    {
        $this->storedRow(
            ['customer_id' => '42', 'session_id' => self::SESSION_ID, 'expires_at' => '2026-12-09 00:00:00']
        );

        $this->assertNull($this->storage->findCustomerId(self::TOKEN, self::SESSION_ID));
    }

    public function testRefusesUnknownToken(): void
    {
        $this->storedRow(false);

        $this->assertNull($this->storage->findCustomerId(self::TOKEN, self::SESSION_ID));
    }

    #[DataProvider('invalidTokens')]
    public function testRefusesTokenOfWrongFormatWithoutQuery(string $token): void
    {
        $this->resource->expects($this->never())->method('getConnection');

        $this->assertNull($this->storage->findCustomerId($token, self::SESSION_ID));
    }

    public static function invalidTokens(): array
    {
        return [
            'empty' => [''],
            'too short' => [substr(self::TOKEN, 1)],
            'too long' => [self::TOKEN . 'a'],
            'upper case' => [strtoupper(self::TOKEN)],
            'not hex' => [str_repeat('g', 64)],
            'sql' => ["' OR '1'='1"],
        ];
    }

    #[DataProvider('invalidSessionIds')]
    public function testRefusesSessionIdOfWrongFormat(string $sessionId): void
    {
        $this->resource->expects($this->never())->method('getConnection');

        $this->assertFalse($this->storage->isValidSessionId($sessionId));
        $this->assertNull($this->storage->findCustomerId(self::TOKEN, $sessionId));
    }

    public static function invalidSessionIds(): array
    {
        return [
            'empty' => [''],
            'too short' => ['abc1234'],
            'too long' => [str_repeat('a', 129)],
            'space' => ['session id 1'],
            'slash' => ['session/../1'],
            'new line' => ["session-123\n"],
        ];
    }

    public function testAcceptsSessionIdOfChatLabFormat(): void
    {
        $this->assertTrue($this->storage->isValidSessionId('a1B2.c3:d4_e5-f6'));
        $this->assertTrue($this->storage->isValidSessionId(str_repeat('a', 128)));
    }

    /**
     * @param array|false $row
     */
    private function storedRow($row): void
    {
        $select = $this->createMock(Select::class);
        $select->method('from')
            ->with(self::TABLE, ['customer_id', 'session_id', 'expires_at'])
            ->willReturnSelf();
        $select->expects($this->once())->method('where')
            ->with('token_hash = ?', self::TOKEN_HASH)
            ->willReturnSelf();
        $this->connection->method('select')->willReturn($select);
        $this->connection->method('fetchRow')->with($select)->willReturn($row);
    }
}
