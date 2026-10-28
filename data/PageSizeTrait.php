<?php

namespace portalium\data;

use Yii;
use yii\data\Pagination;
use yii\rest\Controller as RestController;
use yii\web\Request;

/**
 * Sets the page size of a data provider in this order:
 * the value in the URL, the value the user chose for this list before,
 * the value given by the controller, the `theme::page_size` setting.
 */
trait PageSizeTrait
{
    /**
     * @var string|null session key suffix for the remembered page size.
     * Lists sharing the same key share the user's choice. Defaults to the current route.
     */
    public $pageSizeKey;

    /**
     * @var int upper page size limit, used when the pagination keeps Yii's default limit.
     */
    public $maxPageSize = 100;

    protected function applyPageSize()
    {
        $pagination = $this->getPagination();
        if ($pagination === false) {
            return;
        }

        if ($pagination->pageSizeLimit === [1, 50]) {
            $pagination->pageSizeLimit = [1, $this->maxPageSize];
        }

        $request = Yii::$app->getRequest();
        $params = $pagination->params;
        if ($params === null) {
            $params = $request instanceof Request ? $request->getQueryParams() : [];
        }

        $session = $this->getPageSizeSession();
        $sessionKey = 'theme::page_size::' . $this->getPageSizeKey() . '::' . $pagination->pageSizeParam;

        $requested = $this->normalizePageSize($params[$pagination->pageSizeParam] ?? null);
        if ($requested !== null && empty($pagination->pageSizeLimit)) {
            // setPageSize() clamps only when a limit is set
            $requested = min($requested, $this->maxPageSize);
        }
        if ($requested !== null) {
            $pagination->setPageSize($requested, true);
            if ($session !== null) {
                $session->set($sessionKey, $pagination->getPageSize());
            }
            return;
        }

        $stored = $session !== null ? $this->normalizePageSize($session->get($sessionKey)) : null;
        if ($stored !== null) {
            $pagination->setPageSize($stored, true);
            return;
        }

        if ($this->hasConfiguredPageSize($pagination)) {
            return;
        }

        $default = Yii::$app->has('setting')
            ? $this->normalizePageSize(Yii::$app->setting->getValue('theme::page_size'))
            : null;
        $pagination->setPageSize($default ?? $pagination->defaultPageSize, true);
    }

    /**
     * @param mixed $value
     * @return int|null positive integer, or null when the value is not a valid page size
     */
    protected function normalizePageSize($value)
    {
        if (is_int($value)) {
            return $value >= 1 ? $value : null;
        }
        if (!is_string($value) || !ctype_digit($value)) {
            return null;
        }

        $value = (int) $value;
        return $value >= 1 ? $value : null;
    }

    /**
     * REST requests do not keep the page size in the session.
     * @return \yii\web\Session|null
     */
    protected function getPageSizeSession()
    {
        if (!Yii::$app->has('session') || Yii::$app->controller instanceof RestController) {
            return null;
        }

        return Yii::$app->getSession();
    }

    protected function getPageSizeKey()
    {
        if ($this->pageSizeKey !== null) {
            return $this->pageSizeKey;
        }

        return Yii::$app->controller !== null ? Yii::$app->controller->getRoute() : '';
    }

    /**
     * Whether the page size was set by the code that built the provider
     * (`'pagination' => ['pageSize' => ...]` or `$provider->pagination->pageSize = ...`).
     * Reading `$pagination->pageSize` or `->page` before the models are prepared also fills it,
     * and the setting default is then skipped for that provider.
     */
    protected function hasConfiguredPageSize(Pagination $pagination)
    {
        $reader = \Closure::bind(function () {
            return $this->_pageSize;
        }, $pagination, Pagination::class);

        return $reader() !== null;
    }
}
