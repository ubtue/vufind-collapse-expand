<?php

namespace VuFindCollapseExpand\Config;

use Laminas\Http\Header\SetCookie;
use Laminas\Mvc\Application;
use Laminas\Session\Container as SessionContainer;

use function array_key_exists;
use function in_array;
use function iterator_to_array;

/**
 * Class for storing Collapse and Expand options
 * Provides methods to store and retrieve user settings
 * and to check whether Collapse and Expand is active by user during the session
 * Controlling Result is changed from Result Grouping to Collapse and Expand
 *
 * @package  VuFindCollapseExpand\Config
 * @author Steven Lolong <steven.lolong@uni-tuebingen.de>
 *
 */
class CollapseExpand
{
    protected $config;

    /**
     * @var SessionContainer
     */
    protected $container;

    protected $response;

    protected $cookie;

    protected ?Application $application;

    public function __construct(
        $config,
        SessionContainer $container,
        $response,
        $cookiedata,
        ?Application $application = null
    ) {
        $this->config = $config;
        $this->container = $container;
        $this->response = $response;
        $this->cookie = $cookiedata;
        $this->application = $application;
        $this->restoreFromCookie();
    }

    /**
     * Restore settings from cookie to session container
     */
    public function restoreFromCookie()
    {
        $collapseConfig = $this->getCollapseConfig();
        $expandConfig = $this->getExpandConfig();
        $configs = $collapseConfig + $expandConfig;
        foreach (array_keys($configs) as $key) {
            if (isset($this->cookie->{$key})) {
                $this->container->offsetSet($key, $this->cookie->{$key});
            }
        }
    }

    /**
     * @param $post
     *
     * @return array
     */
    public function store($post)
    {
        $params = $this->getCurrentSettings();

        foreach (array_keys($post) as $key) {
            if (array_key_exists($key, $params)) {
                $cookie = new SetCookie(
                    $key,
                    $post[$key],
                    time() + 14 * 24 * 60 * 60,
                    '/'
                );
                $header = $this->response->getHeaders();
                $header->addHeader($cookie);
                $this->container->offsetSet($key, $post[$key]);
                $params[$key] = $post[$key];
            }
        }
        return $params;
    }

    /**
     * Get current settings for both collapse and expand
     * @return array
     */
    public function getCurrentSettings(): array
    {
        $params = [];
        $collapseConfig = $this->getCurrentSettingsCollapse();
        $expandConfig = $this->getCurrentSettingsExpand();

        if ($this->container->offsetExists('collapse.enabled')) {
            $params['collapse.enabled'] = $this->container->offsetGet('collapse.enabled');
        } else {
            $params['collapse.enabled'] = $this->isEnabled() && $this->isActivatedByDefault();
        }

        $params += ($collapseConfig + $expandConfig);
        return $params;
    }

    /**
     * Get current settings for collapse
     * @return array
     */
    public function getCurrentSettingsCollapse(): array
    {
        $params = [];
        $collapseConfig = $this->getCollapseConfig();
        foreach ($collapseConfig as $key => $value) {
            $params[$key] = $this->container->offsetExists($key) ? $this->container->offsetGet($key) : $value;
        }
        return $params;
    }

    /**
     * Get current settings for expand
     * @return array
     */
    public function getCurrentSettingsExpand(): array
    {
        $params = [];
        $expandConfig = $this->getExpandConfig();
        foreach ($expandConfig as $key => $value) {
            $params[$key] = $this->container->offsetExists($key) ? $this->container->offsetGet($key) : $value;
        }
        return $params;
    }

    /**
     * Check if Collapse and Expand is activated by the user
     * @return bool
     */
    public function isActive(): bool
    {
        $conf = $this->getCurrentSettings();
        return $conf['collapse.enabled'];
    }

    /**
     * Check if Collapse and Expand may be applied to the current request.
     *
     * @return bool
     */
    public function isAllowedInSolrSearch(): bool
    {
        return $this->isEnabled() && $this->isActive() && $this->isRouteAllowed();
    }

    /**
     * Check if a route is allowed to use Collapse and Expand.
     *
     * @return bool
     */
    public function isRouteAllowed(): bool
    {
        $routeMatch = $this->application?->getMvcEvent()?->getRouteMatch();
        $routeName = $routeMatch?->getMatchedRouteName();
        $allowedRoutes = $this->config->get('allowedRoutes');
        if ($allowedRoutes instanceof \Traversable) {
            $allowedRoutes = iterator_to_array($allowedRoutes, false);
        }
        return in_array($routeName, $allowedRoutes, true);
    }

    /**
     * Check if default activation is set
     * Fallback to true
     * @return bool
     */
    public function isActivatedByDefault(): bool
    {
        return $this->config->get('activated_by_default') !== null
            ? (bool)$this->config->get('activated_by_default')
            : true;
    }

    /**
     * Check if Collapse and Expand is available in the configuration
     * @return bool
     */
    public function isEnabled(): bool
    {
        return $this->config->get('collapse.field') !== null;
    }

    /**
     * Get Collapse configuration from config file
     * @return array
     */
    public function getCollapseConfig(): array
    {
        $collapseConfig = [
            'collapse.field' => $this->config->get('collapse.field'),
            'collapse.min' => $this->config->get('collapse.min'),
            'collapse.max' => $this->config->get('collapse.max'),
            'collapse.sort' => $this->config->get('collapse.sort'),
            'collapse.nullPolicy' => $this->config->get('collapse.nullPolicy'),
            'collapse.hint' => $this->config->get('collapse.hint'),
            'collapse.size' => $this->config->get('collapse.size'),
            'collapse.collectElevatedDocsWhenCollapsing' => $this->config->get('collapse.collectElevatedDocsWhenCollapsing'),
        ];
        return $collapseConfig;
    }

    public function getExpandConfig(): array
    {
        $expandConfig = [
            'expand.field' => $this->config->get('expand.field'),
            'expand.rows' => $this->config->get('expand.rows') !== null ? $this->config->get('expand.rows') : 10, // set default 10 rows
            'expand.q' => $this->config->get('expand.q'),
            'expand.fq' => $this->config->get('expand.fq'),
            'expand.nullGroup' => $this->config->get('expand.nullGroup'),
        ];
        return $expandConfig;
    }

    public function getExpandField(): string
    {
        $currentSettings = $this->getCurrentSettingsExpand();
        return $currentSettings['expand.field'];
    }
}
