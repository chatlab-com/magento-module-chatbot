<?php
declare(strict_types=1);

namespace ChatLab\Chatbot\Model;

use ChatLab\Chatbot\Api\Data\VerifiedCustomerInterface;

class VerifiedCustomer implements VerifiedCustomerInterface
{
    /**
     * @var int
     */
    private $customerId;

    /**
     * @var string
     */
    private $email;

    /**
     * @var string
     */
    private $firstName;

    /**
     * @var string
     */
    private $lastName;

    /**
     * @var string
     */
    private $displayName;

    /**
     * @param int $customerId
     * @param string $email
     * @param string $firstName
     * @param string $lastName
     * @param string $displayName
     */
    public function __construct(
        int $customerId,
        string $email,
        string $firstName,
        string $lastName,
        string $displayName
    ) {
        $this->customerId = $customerId;
        $this->email = $email;
        $this->firstName = $firstName;
        $this->lastName = $lastName;
        $this->displayName = $displayName;
    }

    /**
     * @inheritdoc
     */
    public function getCustomerId(): int
    {
        return $this->customerId;
    }

    /**
     * @inheritdoc
     */
    public function getEmail(): string
    {
        return $this->email;
    }

    /**
     * @inheritdoc
     */
    public function getFirstName(): string
    {
        return $this->firstName;
    }

    /**
     * @inheritdoc
     */
    public function getLastName(): string
    {
        return $this->lastName;
    }

    /**
     * @inheritdoc
     */
    public function getDisplayName(): string
    {
        return $this->displayName;
    }
}
