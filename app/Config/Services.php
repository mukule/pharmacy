<?php

namespace Config;

use App\Libraries\SaleService;
use App\Libraries\StockService;
use CodeIgniter\Config\BaseService;

class Services extends BaseService
{
    public static function stock(bool $getShared = true): StockService
    {
        if ($getShared) {
            return static::getSharedInstance('stock');
        }

        return new StockService();
    }

    public static function sales(bool $getShared = true): SaleService
    {
        if ($getShared) {
            return static::getSharedInstance('sales');
        }

        return new SaleService();
    }
}
