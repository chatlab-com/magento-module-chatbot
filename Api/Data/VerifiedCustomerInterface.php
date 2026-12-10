<?php
declare(strict_types=1);

namespace ChatLab\Chatbot\Api\Data;

interface VerifiedCustomerInterface
{
    /**
     * Customer ID.
     *
     * @return int
     */
    public function getCustomerId(): int;

    /**
     * Customer e-mail.
     *
     * @return string
     */
    public function getEmail(): string;

    /**
     * Customer first name.
     *
     * @return string
     */
    public function getFirstName(): string;

    /**
     * Customer last name.
     *
     * @return string
     */
    public function getLastName(): string;

    /**
     * Customer name as the store shows it.
     *
     * @return string
     */
    public function getDisplayName(): string;
}
