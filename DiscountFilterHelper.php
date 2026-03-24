<?php
use Bitrix\Main\Loader;
use Bitrix\Main\Cache;
use Bitrix\Catalog\Product\Discount;
use Bitrix\Catalog\Product\Sku;

class DiscountFilterHelper
{
    /**
     * Получение ID товаров со скидками
     * @param bool $useCache Использовать кэширование
     * @param int $cacheTime Время кэширования в секундах
     * @return array
     */
    public static function getDiscountProductIds($useCache = true, $cacheTime = 3600)
    {
        if (!Loader::includeModule('catalog')) {
            return [];
        }

        if ($useCache) {
            $cache = Cache::createInstance();
            $cacheKey = 'discount_filter_ids_v2';
            $cacheDir = '/discount_filter/';

            if ($cache->initCache($cacheTime, $cacheKey, $cacheDir)) {
                return $cache->getVars();
            }

            $cache->startDataCache();
            $result = self::calculateDiscountProductIds();
            $cache->endDataCache($result);
            return $result;
        }

        return self::calculateDiscountProductIds();
    }

    /**
     * Расчет ID товаров со скидками
     * @return array
     */
    private static function calculateDiscountProductIds()
    {
        // Получаем товары со скидками штатным методом
        $productIds = Discount::getProductsWithDiscount();

        if (empty($productIds)) {
            return [];
        }

        // Добавляем родительские товары для SKU
        $finalIds = $productIds;

        foreach ($productIds as $id) {
            $id = (int)$id;
            if ($id <= 0) continue;

            // Получаем родительский товар
            $parent = self::getParentProduct($id);
            if ($parent && !in_array($parent, $finalIds)) {
                $finalIds[] = $parent;
            }
        }

        // Очищаем массив: убираем дубли и пустые значения
        return array_values(array_unique(array_filter($finalIds, 'intval')));
    }

    /**
     * Получение родительского товара для SKU
     * @param int $productId
     * @return int|null
     */
    private static function getParentProduct($productId)
    {
        // Современный метод
        $parent = Sku::getParent($productId);
        if ($parent && isset($parent['ID'])) {
            return (int)$parent['ID'];
        }

        // Fallback для старых версий
        $parentInfo = \CCatalogSku::GetProductInfo($productId);
        if ($parentInfo && isset($parentInfo['ID'])) {
            return (int)$parentInfo['ID'];
        }

        return null;
    }

    /**
     * Очистка кэша
     */
    public static function clearCache()
    {
        $cache = Cache::createInstance();
        $cache->clean('/discount_filter/');
    }
}
