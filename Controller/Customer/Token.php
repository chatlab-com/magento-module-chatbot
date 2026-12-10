<?php
declare(strict_types=1);

namespace ChatLab\Chatbot\Controller\Customer;

use ChatLab\Chatbot\Model\CustomerTokenStorage;
use Magento\Customer\Model\Session as CustomerSession;
use Magento\Framework\App\Action\HttpGetActionInterface;
use Magento\Framework\App\RequestInterface;
use Magento\Framework\Controller\Result\Json;
use Magento\Framework\Controller\Result\JsonFactory;

class Token implements HttpGetActionInterface
{
    private const SESSION_ID_PARAM = 'sessionId';
    private const HTTP_BAD_REQUEST = 400;

    /**
     * @var RequestInterface
     */
    private $request;

    /**
     * @var JsonFactory
     */
    private $jsonFactory;

    /**
     * @var CustomerSession
     */
    private $customerSession;

    /**
     * @var CustomerTokenStorage
     */
    private $tokenStorage;

    /**
     * @param RequestInterface $request
     * @param JsonFactory $jsonFactory
     * @param CustomerSession $customerSession
     * @param CustomerTokenStorage $tokenStorage
     */
    public function __construct(
        RequestInterface $request,
        JsonFactory $jsonFactory,
        CustomerSession $customerSession,
        CustomerTokenStorage $tokenStorage
    ) {
        $this->request = $request;
        $this->jsonFactory = $jsonFactory;
        $this->customerSession = $customerSession;
        $this->tokenStorage = $tokenStorage;
    }

    /**
     * Token that lets ChatLab recognise the signed-in customer in the given chat session.
     *
     * @return Json
     */
    public function execute()
    {
        $result = $this->jsonFactory->create();
        $result->setHeader('Cache-Control', 'no-store, private, max-age=0', true);
        $result->setHeader('Pragma', 'no-cache', true);
        $sessionId = $this->request->getParam(self::SESSION_ID_PARAM);
        if (!is_string($sessionId) || !$this->tokenStorage->isValidSessionId($sessionId)) {
            $result->setHttpResponseCode(self::HTTP_BAD_REQUEST);
            return $result->setData(['loggedIn' => false]);
        }
        if (!$this->customerSession->isLoggedIn()) {
            return $result->setData(['loggedIn' => false]);
        }
        return $result->setData([
            'loggedIn' => true,
            'token' => $this->tokenStorage->issue((int) $this->customerSession->getCustomerId(), $sessionId),
            'expiresIn' => CustomerTokenStorage::TTL_SECONDS,
        ]);
    }
}
