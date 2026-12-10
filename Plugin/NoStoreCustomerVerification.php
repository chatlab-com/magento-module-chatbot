<?php
declare(strict_types=1);

namespace ChatLab\Chatbot\Plugin;

use ChatLab\Chatbot\Api\CustomerTokenVerifierInterface;
use Magento\Framework\Webapi\Rest\Response;

class NoStoreCustomerVerification
{
    private const CACHE_CONTROL = 'no-store, private';

    /**
     * @var Response
     */
    private $response;

    /**
     * @param Response $response
     */
    public function __construct(Response $response)
    {
        $this->response = $response;
    }

    /**
     * Keep the customer data of the answer out of every cache.
     *
     * @param CustomerTokenVerifierInterface $subject
     * @return null
     * @SuppressWarnings(PHPMD.UnusedFormalParameter)
     */
    public function beforeVerify(CustomerTokenVerifierInterface $subject)
    {
        $this->response->setHeader('Cache-Control', self::CACHE_CONTROL, true);
        return null;
    }
}
