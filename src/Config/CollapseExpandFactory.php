<?php

namespace VuFindCollapseExpand\Config;

use Laminas\ServiceManager\Factory\FactoryInterface;
use Psr\Container\ContainerInterface;

/**
 * Factory for CollapseExpand
 * @package VuFindCollapseExpand\Config
 * @author Steven Lolong <steven.lolong@uni-tuebingen.de>
 */

class CollapseExpandFactory implements FactoryInterface
{
    public function __invoke(
        ContainerInterface $container,
        $requestedName,
        ?array $options = null
    ) {
        $config = $container->get(\VuFind\Config::class)->get('config')->get('CollapseExpand');
        $session = $container->get('ViewHelperManager')->get('session');
        $response = $container->get('Response');
        $cookieManager = $container->get('VuFind\CookieManager');
        return new CollapseExpand($config, $session, $response, $cookieManager);
    }
}
