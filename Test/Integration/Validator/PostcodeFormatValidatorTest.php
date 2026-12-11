<?php declare(strict_types=1);

namespace LokiCheckout\Fr\Test\Integration\Validator;

use Loki\Components\Component\ComponentInterface;
use Loki\Components\Config\XmlConfig;
use LokiCheckout\Core\Util\Component\AddressStateProvider;
use LokiCheckout\Core\Validator\Component\PostcodeFormatValidator;
use LokiCheckout\Core\ViewModel\State\AddressStateInterface;
use Magento\Directory\Model\Country\Postcode\ConfigInterface;
use Magento\Framework\View\Element\AbstractBlock;
use Magento\TestFramework\Fixture\AppArea;
use Magento\TestFramework\Helper\Bootstrap;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

#[AppArea('frontend')]
class PostcodeFormatValidatorTest extends TestCase
{
    /**
     * @dataProvider getBlockNames
     */
    #[DataProvider('getBlockNames')]
    public function testPostcodeValidatorIsAttached(string $blockName): void
    {
        $xmlConfig = Bootstrap::getObjectManager()->get(XmlConfig::class);
        $definitions = $xmlConfig->getComponentDefinitions();

        $this->assertArrayHasKey($blockName, $definitions);
        $this->assertContains('postcode', $definitions[$blockName]->getValidators());
    }

    /**
     * @dataProvider getValidPostcodes
     */
    #[DataProvider('getValidPostcodes')]
    public function testValidFrenchPostcodes(string $blockName, string $postcode): void
    {
        $result = $this->getValidator()->validate($postcode, $this->getComponent($blockName));
        $this->assertTrue($result);
    }

    /**
     * @dataProvider getInvalidPostcodes
     */
    #[DataProvider('getInvalidPostcodes')]
    public function testInvalidFrenchPostcodes(string $blockName, string $postcode): void
    {
        $result = $this->getValidator()->validate($postcode, $this->getComponent($blockName));
        $this->assertIsArray($result);
        $this->assertStringContainsString('needs to be in the format "12345"', (string)$result[0]);
    }

    public static function getBlockNames(): array
    {
        return [
            ['loki-checkout.shipping.address.postcode'],
            ['loki-checkout.billing.address.postcode'],
        ];
    }

    public static function getValidPostcodes(): array
    {
        return self::combine(['75001', '13008']);
    }

    public static function getInvalidPostcodes(): array
    {
        return self::combine(['ABCDE', '1234', '750011', '75 001', '75001<script>']);
    }

    private static function combine(array $postcodes): array
    {
        $data = [];
        foreach (self::getBlockNames() as [$blockName]) {
            foreach ($postcodes as $postcode) {
                $data[$blockName . ' ' . $postcode] = [$blockName, $postcode];
            }
        }

        return $data;
    }

    private function getComponent(string $blockName): ComponentInterface
    {
        $block = $this->createMock(AbstractBlock::class);
        $block->method('getNameInLayout')->willReturn($blockName);

        $component = $this->createMock(ComponentInterface::class);
        $component->method('getBlock')->willReturn($block);

        return $component;
    }

    private function getValidator(): PostcodeFormatValidator
    {
        $addressState = $this->createMock(AddressStateInterface::class);
        $addressState->method('get')->willReturn('FR');

        $addressStateProvider = $this->createMock(AddressStateProvider::class);
        $addressStateProvider->method('getAddressState')->willReturn($addressState);

        $postcodeConfig = Bootstrap::getObjectManager()->get(ConfigInterface::class);

        return new PostcodeFormatValidator($postcodeConfig, $addressStateProvider);
    }
}
