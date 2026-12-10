<?php
declare(strict_types=1);

namespace ChatLab\Chatbot\Test\Unit\ViewModel;

use ChatLab\Chatbot\ViewModel\Widget;
use Magento\Catalog\Helper\Data as CatalogHelper;
use Magento\Catalog\Model\Product;
use Magento\Framework\App\Config\ScopeConfigInterface;
use Magento\Framework\App\Request\Http as HttpRequest;
use Magento\Framework\Pricing\Amount\AmountInterface;
use Magento\Framework\Pricing\Price\PriceInterface;
use Magento\Framework\Pricing\PriceInfo\Base as PriceInfo;
use Magento\Store\Model\Store;
use Magento\Store\Model\StoreManagerInterface;
use PHPUnit\Framework\MockObject\Stub;
use PHPUnit\Framework\TestCase;

class WidgetTest extends TestCase
{
    private const API_KEY = '3a7cbe41-c0fc-473d-b276-133be8a99e11';
    private const SETTINGS = 'window.aichatbotApiKey="3a7cbe41-c0fc-473d-b276-133be8a99e11";'
        . 'window.aichatbotProviderId="f9e9c5e4-6d1a-4b8c-8d3f-3f9e9c5e46d1";';
    private const STORE_CUSTOMER = 'window.aichatbotStoreCustomer={platform:"magento",'
        . 'tokenUrl:"http://shop.test/chatlab/customer/token",get loggedIn(){try{'
        . 'var c=JSON.parse(window.localStorage.getItem("mage-cache-storage")||"{}").customer;'
        . 'return !!(c&&(c.firstname||c.fullname));}catch(e){return false;}}};';

    /**
     * @var ScopeConfigInterface&Stub
     */
    private $scopeConfig;

    /**
     * @var HttpRequest&Stub
     */
    private $request;

    /**
     * @var CatalogHelper&Stub
     */
    private $catalogHelper;

    /**
     * @var Widget
     */
    private $widget;

    protected function setUp(): void
    {
        $this->scopeConfig = $this->createStub(ScopeConfigInterface::class);
        $this->request = $this->createStub(HttpRequest::class);
        $this->catalogHelper = $this->createStub(CatalogHelper::class);
        $store = $this->createStub(Store::class);
        $store->method('getCurrentCurrencyCode')->willReturn('USD');
        $store->method('getUrl')->willReturnCallback(
            static fn (string $route, array $params): string => ($params['_secure'] ? 'https' : 'http')
                . '://shop.test/' . $route . $params['_direct']
        );
        $storeManager = $this->createStub(StoreManagerInterface::class);
        $storeManager->method('getStore')->willReturn($store);
        $this->widget = new Widget($this->scopeConfig, $storeManager, $this->request, $this->catalogHelper);
    }

    public function testActiveWhenEnabledWithKey(): void
    {
        $this->configure(true, self::API_KEY);

        $this->assertTrue($this->widget->isActive());
    }

    public function testInactiveWhenDisabled(): void
    {
        $this->configure(false, self::API_KEY);

        $this->assertFalse($this->widget->isActive());
    }

    public function testInactiveWithoutKey(): void
    {
        $this->configure(true, ' ');

        $this->assertFalse($this->widget->isActive());
    }

    public function testScriptHasNoPageContextOutsideProductPage(): void
    {
        $this->configure(true, self::API_KEY);
        $this->request->method('getFullActionName')->willReturn('cms_index_index');

        $this->assertSame(self::SETTINGS . self::STORE_CUSTOMER, $this->widget->getConfigScript());
    }

    public function testTokenUrlFollowsSchemeOfPage(): void
    {
        $this->configure(true, self::API_KEY);
        $this->request->method('isSecure')->willReturn(true);

        $this->assertStringContainsString(
            'tokenUrl:"https://shop.test/chatlab/customer/token"',
            $this->widget->getConfigScript()
        );
    }

    public function testSignedInStateIsReadInBrowserNotRenderedInCachedPage(): void
    {
        $this->configure(true, self::API_KEY);

        $script = $this->widget->getConfigScript();

        $this->assertStringContainsString('get loggedIn(){', $script);
        $this->assertStringNotContainsString('loggedIn:', $script);
    }

    public function testScriptDescribesProductPage(): void
    {
        $this->configure(true, self::API_KEY);
        $this->request->method('getFullActionName')->willReturn('catalog_product_view');
        $this->catalogHelper->method('getProduct')->willReturn(
            $this->product('1', '24-MB01', 'Joust Duffle Bag', 29.0, 'https://shop.test/joust-duffle-bag.html')
        );

        $this->assertSame(
            self::SETTINGS . 'window.aichatbotPageContext={"type":"product","platform":"magento","productId":"1",'
            . '"sku":"24-MB01","name":"Joust Duffle Bag","price":"29.00","currency":"USD",'
            . '"url":"https://shop.test/joust-duffle-bag.html"};' . self::STORE_CUSTOMER,
            $this->widget->getConfigScript()
        );
    }

    public function testProductWithoutPriceHasNoPriceOrCurrency(): void
    {
        $this->configure(true, self::API_KEY);
        $this->request->method('getFullActionName')->willReturn('catalog_product_view');
        $this->catalogHelper->method('getProduct')->willReturn(
            $this->product('7', 'GIFT', 'Gift', 0.0, 'https://shop.test/gift.html')
        );

        $this->assertStringContainsString('"price":null,"currency":null', $this->widget->getConfigScript());
    }

    public function testProductTextCannotCloseTheScriptTag(): void
    {
        $this->configure(true, self::API_KEY);
        $this->request->method('getFullActionName')->willReturn('catalog_product_view');
        $this->catalogHelper->method('getProduct')->willReturn(
            $this->product('2', 'X&1', "Bag</script><script>alert('x')", 10.5, 'https://shop.test/bag.html')
        );

        $script = $this->widget->getConfigScript();

        $this->assertStringNotContainsString('</script>', $script);
        $this->assertStringContainsString(
            '"sku":"X\u00261","name":"Bag\u003C/script\u003E\u003Cscript\u003Ealert(\u0027x\u0027)"',
            $script
        );
    }

    public function testInvalidUtf8InProductNameKeepsScriptValid(): void
    {
        $this->configure(true, self::API_KEY);
        $this->request->method('getFullActionName')->willReturn('catalog_product_view');
        $this->catalogHelper->method('getProduct')->willReturn(
            $this->product('3', 'BAD', "Bag \xB1", 12.0, 'https://shop.test/bad.html')
        );

        $this->assertStringContainsString("\"name\":\"Bag \u{FFFD}\"", $this->widget->getConfigScript());
    }

    private function configure(bool $enabled, string $apiKey): void
    {
        $this->scopeConfig->method('isSetFlag')->willReturn($enabled);
        $this->scopeConfig->method('getValue')->willReturnMap([
            ['chatlab/widget/api_key', 'store', null, $apiKey],
        ]);
    }

    private function product(string $id, string $sku, string $name, float $price, string $url): Product
    {
        $amount = $this->createStub(AmountInterface::class);
        $amount->method('getValue')->willReturn($price);
        $finalPrice = $this->createStub(PriceInterface::class);
        $finalPrice->method('getAmount')->willReturn($amount);
        $priceInfo = $this->createStub(PriceInfo::class);
        $priceInfo->method('getPrice')->willReturnMap([['final_price', $finalPrice]]);
        $product = $this->createStub(Product::class);
        $product->method('getId')->willReturn($id);
        $product->method('getSku')->willReturn($sku);
        $product->method('getName')->willReturn($name);
        $product->method('getProductUrl')->willReturn($url);
        $product->method('getPriceInfo')->willReturn($priceInfo);
        return $product;
    }
}
