<?php
declare(strict_types=1);

namespace ChatLab\Chatbot\ViewModel;

use Magento\Catalog\Helper\Data as CatalogHelper;
use Magento\Catalog\Model\Product;
use Magento\Catalog\Pricing\Price\FinalPrice;
use Magento\Framework\App\Config\ScopeConfigInterface;
use Magento\Framework\App\Request\Http as HttpRequest;
use Magento\Framework\View\Element\Block\ArgumentInterface;
use Magento\Store\Model\ScopeInterface;
use Magento\Store\Model\StoreManagerInterface;

class Widget implements ArgumentInterface
{
    public const PROVIDER_ID = 'f9e9c5e4-6d1a-4b8c-8d3f-3f9e9c5e46d1';
    private const XML_PATH_ENABLED = 'chatlab/widget/enabled';
    private const XML_PATH_API_KEY = 'chatlab/widget/api_key';
    private const XML_PATH_SCRIPT_URL = 'chatlab/widget/script_url';
    private const PRODUCT_PAGE_ACTION = 'catalog_product_view';
    private const PAGE_CONTEXT_TYPE_PRODUCT = 'product';
    private const PLATFORM = 'magento';
    private const CUSTOMER_TOKEN_PATH = 'chatlab/customer/token';
    private const LOGGED_IN_GETTER = 'get loggedIn(){try{'
        . 'var c=JSON.parse(window.localStorage.getItem("mage-cache-storage")||"{}").customer;'
        . 'return !!(c&&(c.firstname||c.fullname));'
        . '}catch(e){return false;}}';
    private const JSON_FLAGS = JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT
        | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE;

    /**
     * @var ScopeConfigInterface
     */
    private $scopeConfig;

    /**
     * @var StoreManagerInterface
     */
    private $storeManager;

    /**
     * @var HttpRequest
     */
    private $request;

    /**
     * @var CatalogHelper
     */
    private $catalogHelper;

    /**
     * @param ScopeConfigInterface $scopeConfig
     * @param StoreManagerInterface $storeManager
     * @param HttpRequest $request
     * @param CatalogHelper $catalogHelper
     */
    public function __construct(
        ScopeConfigInterface $scopeConfig,
        StoreManagerInterface $storeManager,
        HttpRequest $request,
        CatalogHelper $catalogHelper
    ) {
        $this->scopeConfig = $scopeConfig;
        $this->storeManager = $storeManager;
        $this->request = $request;
        $this->catalogHelper = $catalogHelper;
    }

    /**
     * Whether the widget is switched on and has an API key in the current store view.
     *
     * @return bool
     */
    public function isActive(): bool
    {
        return $this->scopeConfig->isSetFlag(self::XML_PATH_ENABLED, ScopeInterface::SCOPE_STORE)
            && $this->getApiKey() !== '';
    }

    /**
     * API key of the chatbot configured for the current store view.
     *
     * @return string
     */
    public function getApiKey(): string
    {
        return trim((string) $this->scopeConfig->getValue(self::XML_PATH_API_KEY, ScopeInterface::SCOPE_STORE));
    }

    /**
     * Address of the ChatLab loader script.
     *
     * @return string
     */
    public function getScriptUrl(): string
    {
        return (string) $this->scopeConfig->getValue(self::XML_PATH_SCRIPT_URL, ScopeInterface::SCOPE_STORE);
    }

    /**
     * Inline script with the widget settings, the store customer settings and, on a product page, the product shown.
     *
     * @return string
     */
    public function getConfigScript(): string
    {
        $script = 'window.aichatbotApiKey=' . json_encode($this->getApiKey(), self::JSON_FLAGS) . ';'
            . 'window.aichatbotProviderId=' . json_encode(self::PROVIDER_ID, self::JSON_FLAGS) . ';';
        $pageContext = $this->getProductPageContext();
        if ($pageContext !== null) {
            $script .= 'window.aichatbotPageContext=' . json_encode($pageContext, self::JSON_FLAGS) . ';';
        }
        return $script . $this->getStoreCustomerScript();
    }

    /**
     * Store customer settings; whether a customer is signed in is read in the browser, because the page is cached.
     *
     * @return string
     */
    private function getStoreCustomerScript(): string
    {
        $tokenUrl = $this->storeManager->getStore()->getUrl('', [
            '_direct' => self::CUSTOMER_TOKEN_PATH,
            '_secure' => $this->request->isSecure(),
        ]);
        return 'window.aichatbotStoreCustomer={'
            . 'platform:' . json_encode(self::PLATFORM, self::JSON_FLAGS) . ','
            . 'tokenUrl:' . json_encode((string) $tokenUrl, self::JSON_FLAGS) . ','
            . self::LOGGED_IN_GETTER
            . '};';
    }

    /**
     * Product of the current product page in the shape the ChatLab script reads.
     *
     * @return array|null
     */
    private function getProductPageContext(): ?array
    {
        if ($this->request->getFullActionName() !== self::PRODUCT_PAGE_ACTION) {
            return null;
        }
        $product = $this->catalogHelper->getProduct();
        if (!$product instanceof Product || !$product->getId()) {
            return null;
        }
        $price = $product->getPriceInfo()->getPrice(FinalPrice::PRICE_CODE)->getAmount()->getValue();
        return [
            'type' => self::PAGE_CONTEXT_TYPE_PRODUCT,
            'platform' => self::PLATFORM,
            'productId' => (string) $product->getId(),
            'sku' => (string) $product->getSku(),
            'name' => (string) $product->getName(),
            'price' => $price > 0 ? number_format((float) $price, 2, '.', '') : null,
            'currency' => $price > 0 ? (string) $this->storeManager->getStore()->getCurrentCurrencyCode() : null,
            'url' => (string) $product->getProductUrl(),
        ];
    }
}
